<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\UserFlag;
use App\Services\AuditLogger;
use App\Services\TrustScoreService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

// F5: suspension (Sprint 1, Habib) + flag queue with automatic suspension
class AdminUserController extends Controller
{
    // open flags weigh low 1, medium 2, high 3; at 5 or more the account is suspended automatically
    public const AUTO_SUSPEND_WEIGHT = 5;

    public const SEVERITY_WEIGHTS = [
        'low' => 1,
        'medium' => 2,
        'high' => 3,
    ];

    public function index(Request $request): View
    {
        $query = User::query();

        $rawSearch = $request->input('search');
        if (is_string($rawSearch) && trim($rawSearch) !== '') {
            $s = mb_substr(trim($rawSearch), 0, 100);
            $escaped = str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $s);
            $like = "%{$escaped}%";
            $query->where(function ($q) use ($like) {
                $q->whereRaw("name like ? escape '!'", [$like])
                    ->orWhereRaw("email like ? escape '!'", [$like])
                    ->orWhereRaw("student_id like ? escape '!'", [$like]);
            });
        }

        $rawRole = $request->input('role');
        if (is_string($rawRole) && trim($rawRole) !== '') {
            $query->where('role', trim($rawRole));
        }

        $rawStatus = $request->input('status');
        if ($rawStatus === 'suspended') {
            $query->where('is_suspended', true);
        } elseif ($rawStatus === 'active') {
            $query->where('is_suspended', false);
        }

        $users = $query->withCount(['flags as open_flags' => fn ($q) => $q->where('status', 'open')])
            ->orderByDesc('is_suspended')
            ->orderBy('role')
            ->orderBy('name')
            ->orderBy('id')
            ->get();

        $stats = [
            'total' => User::count(),
            'active' => User::where('is_suspended', false)->count(),
            'suspended' => User::where('is_suspended', true)->count(),
            'violations' => (int) User::sum('violation_count'),
        ];

        $flags = UserFlag::with(['user', 'flagger'])
            ->where('status', 'open')
            ->latest()
            ->orderByDesc('id')
            ->get();

        return view('admin.users', compact('users', 'stats', 'flags'));
    }

    public function suspend(Request $request, User $user): RedirectResponse
    {
        $actorId = (int) $request->user()->id;
        if ((int) $user->id === $actorId) {
            return back()->withErrors(['error' => 'Self-suspension is blocked by governance policy.']);
        }
        $v = $request->validate([
            'flag_reason' => ['required', 'string', 'min:5', 'max:255'],
        ]);
        $reason = trim($v['flag_reason']);
        if (mb_strlen($reason) < 5) {
            return back()->withInput()->withErrors(['flag_reason' => 'Suspension reason must be at least 5 characters.']);
        }

        $error = null;
        $userName = null;
        $violations = 0;

        DB::transaction(function () use ($user, $actorId, $reason, &$error, &$userName, &$violations) {
            $locked = User::whereKey($user->id)->lockForUpdate()->firstOrFail();
            if ((int) $locked->id === $actorId) {
                $error = ['error' => 'Self-suspension is blocked by governance policy.'];
                return;
            }
            if ($locked->is_suspended) {
                $error = ['error' => "Account {$locked->name} is already suspended."];
                return;
            }
            if ($locked->isAdmin() && User::where('role', 'admin')->where('is_suspended', false)->lockForUpdate()->count() <= 1) {
                $error = ['error' => 'Cannot suspend the last active admin account.'];
                return;
            }
            self::doSuspend($locked, $reason);
            $userName = $locked->name;
            $violations = (int) $locked->violation_count;
        });

        if ($error !== null) {
            return back()->withInput()->withErrors($error);
        }
        return redirect()->route('admin.users.index')->with('success', "Account {$userName} suspended (Violation #{$violations}).");
    }

    public static function doSuspend(User $user, string $reason): void
    {
        $trimmed = trim($reason);
        $cleanReason = mb_substr($trimmed !== '' ? $trimmed : 'Suspended by admin', 0, 255);

        DB::transaction(function () use ($user, $cleanReason) {
            $locked = User::whereKey($user->id)->lockForUpdate()->firstOrFail();
            if ($locked->is_suspended) {
                $user->setRawAttributes($locked->getAttributes(), true);
                return;
            }
            $locked->update([
                'is_suspended' => true,
                'flag_reason' => $cleanReason,
                'violation_count' => (int) $locked->violation_count + 1,
                'suspended_at' => now(),
            ]);
            TrustScoreService::recompute($locked, 'suspended');
            AuditLogger::record('user.suspended', $locked, ['reason' => $cleanReason]);
            $user->setRawAttributes($locked->getAttributes(), true);
        });
    }

    public function restore(User $user): RedirectResponse
    {
        $error = null;
        $userName = null;

        DB::transaction(function () use ($user, &$error, &$userName) {
            $locked = User::whereKey($user->id)->lockForUpdate()->firstOrFail();
            if (!$locked->is_suspended) {
                $error = ['error' => "Account {$locked->name} is not currently suspended."];
                return;
            }
            $locked->update([
                'is_suspended' => false,
                'flag_reason' => null,
                'suspended_at' => null,
            ]);
            AuditLogger::record('user.restored', $locked);
            $userName = $locked->name;
        });

        if ($error !== null) {
            return redirect()->route('admin.users.index')->withErrors($error);
        }
        return redirect()->route('admin.users.index')->with('success', "Account {$userName} restored to active standing.");
    }

    public function flag(Request $request, User $user): RedirectResponse
    {
        $v = $request->validate([
            'reason' => ['required', 'string', 'min:5', 'max:255'],
            'severity' => ['required', 'in:low,medium,high'],
        ]);
        $reason = trim($v['reason']);
        if (mb_strlen($reason) < 5) {
            return back()->withInput()->withErrors(['reason' => 'Flag reason must be at least 5 characters.']);
        }
        $msg = self::addFlag($user, $reason, $v['severity'], 'manual', (int) $request->user()->id);
        return back()->with('success', $msg);
    }

    public static function addFlag(User $user, string $reason, string $severity, string $source, ?int $by = null): string
    {
        if (!array_key_exists($severity, self::SEVERITY_WEIGHTS)) {
            throw new \InvalidArgumentException("Invalid flag severity: {$severity}.");
        }
        $trimmedReason = trim($reason);
        $cleanReason = mb_substr($trimmedReason !== '' ? $trimmedReason : 'Flagged by system', 0, 255);
        $trimmedSource = trim($source);
        $cleanSource = mb_substr($trimmedSource !== '' ? $trimmedSource : 'manual', 0, 50);

        return DB::transaction(function () use ($user, $cleanReason, $severity, $cleanSource, $by) {
            $locked = User::whereKey($user->id)->lockForUpdate()->firstOrFail();
            $locked->flags()->create([
                'reason' => $cleanReason,
                'severity' => $severity,
                'source' => $cleanSource,
                'flagged_by' => $by,
            ]);
            AuditLogger::record('user.flagged', $locked, ['severity' => $severity, 'source' => $cleanSource]);

            $weight = (int) $locked->flags()
                ->where('status', 'open')
                ->lockForUpdate()
                ->get(['id', 'severity'])
                ->sum(fn ($f) => self::SEVERITY_WEIGHTS[$f->severity] ?? 0);

            if ($weight >= self::AUTO_SUSPEND_WEIGHT && !$locked->is_suspended && !$locked->isAdmin()) {
                self::doSuspend($locked, "Automatic: open flags reached weight {$weight}");
                $locked->flags()->where('status', 'open')->update(['status' => 'actioned']);
                $user->setRawAttributes($locked->getAttributes(), true);
                return "{$locked->name} flagged. Flag weight {$weight} reached the limit, account suspended automatically.";
            }

            $user->setRawAttributes($locked->getAttributes(), true);
            return "{$locked->name} flagged (open flag weight {$weight}/" . self::AUTO_SUSPEND_WEIGHT . ').';
        });
    }

    public function resolveFlag(Request $request, UserFlag $flag): RedirectResponse
    {
        $v = $request->validate(['status' => ['required', 'in:actioned,dismissed']]);

        $error = null;
        DB::transaction(function () use ($flag, $v, &$error) {
            $locked = UserFlag::with('user')->whereKey($flag->id)->lockForUpdate()->firstOrFail();
            if ($locked->status !== 'open') {
                $error = ['status' => "Flag is already {$locked->status}."];
                return;
            }
            $locked->update(['status' => $v['status']]);
            AuditLogger::record('flag.' . $v['status'], $locked->user);
        });

        if ($error !== null) {
            return back()->withErrors($error);
        }
        return back()->with('success', 'Flag ' . $v['status'] . '.');
    }
}