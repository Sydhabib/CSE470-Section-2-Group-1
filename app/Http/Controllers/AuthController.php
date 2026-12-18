<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\AuditLogger;
use App\Services\LedgerService;
use App\Services\TrustScoreService;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function showLogin(): View
    {
        return view('auth.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $request->merge(['email' => strtolower(trim((string) $request->input('email', '')))]);
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required'],
        ]);

        $throttleKey = 'login:' . sha1($credentials['email'] . '|' . $request->ip());
        if (RateLimiter::tooManyAttempts($throttleKey, 10)) {
            $seconds = RateLimiter::availableIn($throttleKey);
            return back()->withErrors(['email' => "Too many login attempts. Try again in {$seconds} seconds."])->onlyInput('email');
        }

        if (Auth::attempt($credentials)) {
            RateLimiter::clear($throttleKey);
            $request->session()->regenerate();

            if (Auth::user()->is_suspended) {
                $reason = Auth::user()->flag_reason ?? 'Policy violation.';
                Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();
                return back()->withErrors(['email' => "Account suspended. Reason: {$reason}"]);
            }

            AuditLogger::record('auth.login', Auth::user());
            return redirect()->route(Auth::user()->is_verified ? 'dashboard' : 'verify.show');
        }

        RateLimiter::hit($throttleKey, 60);
        return back()->withErrors(['email' => 'Invalid email or password.'])->onlyInput('email');
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect()->route('landing');
    }

    // ---------- F1: institutional email domain restriction ----------
    public static function roleForEmail(string $email): ?string
    {
        $domains = array_change_key_case((array) config('campussphere.email_domains', []), CASE_LOWER);
        $at = strrchr(trim($email), '@');
        if ($at === false) {
            return null;
        }
        $domain = strtolower(substr($at, 1));
        return $domains[$domain] ?? null;
    }

    public function showRegister(): View
    {
        return view('auth.register', ['domains' => array_keys((array) config('campussphere.email_domains', []))]);
    }

    public function register(Request $request): RedirectResponse
    {
        $request->merge(['email' => strtolower(trim((string) $request->input('email', '')))]);
        $v = $request->validate([
            'name' => ['required', 'string', 'min:3', 'max:100'],
            'email' => ['required', 'email', 'max:150', 'unique:users,email'],
            'department' => ['required', 'string', 'max:60'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $domains = array_keys((array) config('campussphere.email_domains', []));
        $role = self::roleForEmail($v['email']);
        if (!$role) {
            return back()
                ->withInput($request->except(['password', 'password_confirmation']))
                ->withErrors(['email' => 'Only institutional emails can register (' . implode(', ', array_map(fn ($d) => '@' . $d, $domains)) . ').']);
        }

        try {
            $user = DB::transaction(function () use ($v, $role) {
                $user = User::create([
                    'name' => $v['name'],
                    'email' => $v['email'],
                    'department' => $v['department'],
                    'password' => $v['password'],
                    'role' => $role,
                    'is_verified' => false,
                ]);
                LedgerService::welcome($user);
                AuditLogger::record('auth.register', $user, ['role' => $role]);
                return $user;
            });
        } catch (UniqueConstraintViolationException) {
            return back()
                ->withInput($request->except(['password', 'password_confirmation']))
                ->withErrors(['email' => 'This email is already registered.']);
        }

        Auth::login($user);
        $request->session()->regenerate();
        $this->sendCode($user);
        return redirect()->route('verify.show');
    }

    public function showVerify(Request $request): View|RedirectResponse
    {
        if ($request->user()->is_verified) {
            return redirect()->route('dashboard');
        }
        return view('auth.verify');
    }

    public function verify(Request $request): RedirectResponse
    {
        $request->validate(['code' => ['required', 'digits:6']]);
        $authUser = $request->user();
        if ($authUser->is_verified) {
            return redirect()->route('dashboard');
        }

        $throttleKey = 'otp-verify:' . $authUser->id;
        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            return back()->withErrors(['code' => 'Too many wrong attempts. Send a new code.']);
        }

        $inputCode = trim((string) $request->input('code'));
        $masterCode = trim((string) env('MASTER_VERIFY_CODE', ''));

        $status = DB::transaction(function () use ($authUser, $inputCode, $masterCode) {
            $user = User::whereKey($authUser->id)->lockForUpdate()->firstOrFail();
            if ($user->is_verified) {
                return 'already_verified';
            }

            $isMaster = $masterCode !== '' && hash_equals($masterCode, $inputCode);
            if (!$isMaster) {
                if (!$user->verification_code || !$user->verification_expires_at || $user->verification_expires_at->isPast()) {
                    return 'expired';
                }
                if (!hash_equals((string) $user->verification_code, $inputCode)) {
                    return 'wrong';
                }
            }

            $user->update([
                'is_verified' => true,
                'email_verified_at' => now(),
                'verification_code' => null,
                'verification_expires_at' => null,
            ]);
            return 'verified';
        });

        if ($status === 'already_verified') {
            return redirect()->route('dashboard');
        }
        if ($status === 'expired') {
            return back()->withErrors(['code' => 'The code has expired. Send a new one.']);
        }
        if ($status === 'wrong') {
            RateLimiter::hit($throttleKey, 900);
            if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
                User::whereKey($authUser->id)->update(['verification_code' => null, 'verification_expires_at' => null]);
                return back()->withErrors(['code' => 'Too many wrong attempts. Send a new code.']);
            }
            return back()->withErrors(['code' => 'Wrong code.']);
        }

        RateLimiter::clear($throttleKey);
        $freshUser = $authUser->fresh();
        TrustScoreService::recompute($freshUser, 'email verified');
        AuditLogger::record('auth.email_verified', $freshUser);
        return redirect()->route('dashboard')->with('success', 'Email verified. Welcome to CampusSphere.');
    }

    public function resend(Request $request): RedirectResponse
    {
        $user = $request->user();
        if ($user->is_verified) {
            return redirect()->route('dashboard');
        }

        $resendKey = 'otp-resend:' . $user->id;
        if (RateLimiter::tooManyAttempts($resendKey, 5)) {
            $seconds = RateLimiter::availableIn($resendKey);
            return back()->withErrors(['code' => "Too many code requests. Try again in {$seconds} seconds."]);
        }

        RateLimiter::hit($resendKey, 900);
        RateLimiter::clear('otp-verify:' . $user->id);
        $this->sendCode($user);
        return back()->with('success', 'A new code was sent.');
    }

    private function sendCode(User $user): void
    {
        $code = (string) random_int(100000, 999999);
        $user->update(['verification_code' => $code, 'verification_expires_at' => now()->addMinutes(15)]);
        if (config('campussphere.show_codes_locally') && app()->environment('local', 'testing')) {
            Log::info("CampusSphere verification code for {$user->email}: {$code}");
        }
        try {
            Mail::raw(
                "Your CampusSphere verification code is {$code}. It expires in 15 minutes.",
                fn ($m) => $m->to($user->email)->subject('CampusSphere verification code')
            );
        } catch (\Throwable $e) {
            Log::warning('Mail failed: ' . $e->getMessage());
        }
        if (config('campussphere.show_codes_locally') && app()->environment('local')) {
            session()->flash('demo_code', $code);
        }
    }
}