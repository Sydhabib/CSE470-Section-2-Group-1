<?php

namespace App\Http\Controllers;

use App\Models\RolePermission;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\LedgerService;
use App\Services\TrustScoreService;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

// F2 digital ID pipeline, F3 RBAC matrix, F4 trust engine
class AccountController extends Controller
{
    public function show(Request $request): View
    {
        $user = $request->user();
        $trust = TrustScoreService::breakdown($user);
        $wallet = LedgerService::wallet($user);
        return view('account.show', compact('user', 'trust', 'wallet'));
    }
    public function showId(Request $request): View
    {
        $user = $request->user();
        return view('account.id', [
            'user' => $user,
            'idHint' => match ($user->role) {
                'student', 'tutor' => '8 digits (e.g. 22201756)',
                'faculty' => '2–5 uppercase letters (e.g. NIS)',
                'driver' => 'DRV- followed by 3–5 digits (e.g. DRV-123)',
                default => 'Institutional staff/admin ID',
            },
            'idExample' => match ($user->role) {
                'student', 'tutor' => '22201756',
                'faculty' => 'NIS',
                'driver' => 'DRV-123',
                default => 'ADMIN-01',
            },
        ]);
    }

    // ---------- F2 ----------
    public const ID_PATTERNS = [
        'student' => '/^\d{8}$/',        // BRAC University student ID, 8 digits
        'tutor' => '/^\d{8}$/',
        'faculty' => '/^[A-Z]{2,5}$/',   // faculty initials, e.g. NIS
        'driver' => '/^DRV-\d{3,5}$/',
    ];

    public function submitId(Request $request): RedirectResponse
    {
        $user = $request->user();
        $v = $request->validate([
            'student_id' => ['required', 'string', 'max:30'],
            'id_card' => ['required', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:4096'],
        ]);
        $idNo = strtoupper(trim($v['student_id']));
        // stage 1: format check for the role
        $pattern = self::ID_PATTERNS[$user->role] ?? '/^.+$/';
        if (!preg_match($pattern, $idNo)) {
            return back()->withInput($request->only('student_id'))->withErrors(['student_id' => "ID format is not valid for a {$user->role} account."]);
        }
        // stage 2: pre-check ID number uniqueness
        if (User::where('student_id', $idNo)->where('id', '!=', $user->id)->exists()) {
            return back()->withInput($request->only('student_id'))->withErrors(['student_id' => 'This ID number is already linked to another account.']);
        }
        // stage 3: pre-check card image hash uniqueness
        $file = $request->file('id_card');
        $realPath = $file->getRealPath();
        $hash = $realPath ? hash_file('sha256', $realPath) : false;
        if ($hash === false) {
            return back()->withInput($request->only('student_id'))->withErrors(['id_card' => 'Could not read the uploaded file. Please try again.']);
        }
        if (User::where('id_document_hash', $hash)->where('id', '!=', $user->id)->exists()) {
            return back()->withInput($request->only('student_id'))->withErrors(['id_card' => 'This ID card image was already used by another account.']);
        }

        $newPath = $file->store('id_cards', 'local');
        if (!$newPath) {
            return back()->withInput($request->only('student_id'))->withErrors(['id_card' => 'Failed to store the ID card file. Please try again.']);
        }

        $error = null;
        $oldPath = null;
        try {
            DB::transaction(function () use ($user, $idNo, $hash, $newPath, &$error, &$oldPath) {
                $locked = User::whereKey($user->id)->lockForUpdate()->firstOrFail();
                if (User::where('student_id', $idNo)->where('id', '!=', $locked->id)->lockForUpdate()->exists()) {
                    $error = ['student_id' => 'This ID number is already linked to another account.'];
                    return;
                }
                if (User::where('id_document_hash', $hash)->where('id', '!=', $locked->id)->lockForUpdate()->exists()) {
                    $error = ['id_card' => 'This ID card image was already used by another account.'];
                    return;
                }
                $oldPath = $locked->id_document_path;
                $locked->update([
                    'student_id' => $idNo,
                    'id_document_path' => $newPath,
                    'id_document_hash' => $hash,
                    'id_status' => 'pending',
                    'id_review_note' => null,
                ]);
                AuditLogger::record('id.submitted', $locked, ['id' => $idNo]);
            });
        } catch (UniqueConstraintViolationException) {
            Storage::disk('local')->delete($newPath);
            return back()->withInput($request->only('student_id'))->withErrors(['student_id' => 'This ID number or card image is already linked to another account.']);
        } catch (\Throwable $e) {
            Storage::disk('local')->delete($newPath);
            throw $e;
        }

        if ($error !== null) {
            Storage::disk('local')->delete($newPath);
            return back()->withInput($request->only('student_id'))->withErrors($error);
        }

        if (
            is_string($oldPath)
            && $oldPath !== $newPath
            && str_starts_with($oldPath, 'id_cards/')
            && !str_contains($oldPath, '..')
            && !str_contains($oldPath, '\\')
        ) {
            Storage::disk('local')->delete($oldPath);
        }

        // stage 4: admin review (queue below)
        return back()->with('success', 'ID submitted. It passed the automatic checks and is waiting for admin review.');
    }

    public function idQueue(): View
    {
        $pending = User::where('id_status', 'pending')->orderBy('updated_at')->orderBy('id')->get();
        $recent = User::whereIn('id_status', ['approved', 'rejected'])->latest('updated_at')->limit(15)->get();
        return view('account.id_queue', compact('pending', 'recent'));
    }

    public function idDocument(Request $request, User $user)
    {
        $actor = $request->user();
        abort_unless($actor && ($actor->isAdmin() || (int) $actor->id === (int) $user->id), 403);
        $path = $user->id_document_path;
        abort_unless(
            is_string($path)
            && $path !== ''
            && !str_starts_with($path, '/')
            && !str_contains($path, '..')
            && !str_contains($path, '\\')
            && Storage::disk('local')->exists($path),
            404
        );
        return Storage::disk('local')->response($path, null, [
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    public function reviewId(Request $request, User $user): RedirectResponse
    {
        $v = $request->validate([
            'decision' => ['required', 'in:approved,rejected'],
            'note' => ['nullable', 'string', 'max:200'],
        ]);

        $error = null;
        $userName = null;
        DB::transaction(function () use ($request, $user, $v, &$error, &$userName) {
            $locked = User::whereKey($user->id)->lockForUpdate()->firstOrFail();
            if ((int) $locked->id === (int) $request->user()->id) {
                $error = ['decision' => 'You cannot review your own ID.'];
                return;
            }
            if ($locked->id_status !== 'pending') {
                $error = ['decision' => "Cannot review {$locked->name}: ID status is {$locked->id_status}."];
                return;
            }
            $locked->update([
                'id_status' => $v['decision'],
                'id_review_note' => $v['note'] ?? null,
                'id_reviewed_by' => $request->user()->id,
            ]);
            TrustScoreService::recompute($locked, 'ID ' . $v['decision']);
            AuditLogger::record('id.' . $v['decision'], $locked, ['note' => $v['note'] ?? null]);
            $userName = $locked->name;
        });

        if ($error !== null) {
            return back()->withErrors($error);
        }
        return back()->with('success', "{$userName}'s ID {$v['decision']}.");
    }

    // ---------- F3 ----------
    public function permissions(): View
    {
        $matrix = RolePermission::get()->groupBy('role')->map(fn ($g) => $g->pluck('permission')->all());
        $roles = array_values(array_diff((array) config('campussphere.roles', []), ['admin']));
        return view('account.permissions', [
            'matrix' => $matrix,
            'roles' => $roles,
            'groups' => (array) config('campussphere.permissions', []),
        ]);
    }

    public function savePermissions(Request $request): RedirectResponse
    {
        $grid = $request->input('grid', []);
        if (!is_array($grid)) {
            return back()->withErrors(['grid' => 'Invalid permission matrix payload.']);
        }
        $roles = array_values(array_diff((array) config('campussphere.roles', []), ['admin']));
        $all = collect((array) config('campussphere.permissions', []))->flatMap(fn ($g) => array_keys((array) $g))->all();

        $count = DB::transaction(function () use ($grid, $roles, $all) {
            RolePermission::whereIn('role', $roles)->delete();
            $grants = 0;
            foreach ($roles as $role) {
                $rolePerms = $grid[$role] ?? [];
                if (!is_array($rolePerms)) {
                    continue;
                }
                foreach ($rolePerms as $perm => $on) {
                    if (is_string($perm) && in_array($perm, $all, true) && is_scalar($on) && filter_var($on, FILTER_VALIDATE_BOOLEAN)) {
                        RolePermission::create(['role' => $role, 'permission' => $perm]);
                        $grants++;
                    }
                }
            }
            AuditLogger::record('rbac.matrix_saved', null, ['grants' => $grants]);
            return $grants;
        });

        return back()->with('success', "Permission matrix saved ({$count} grants).");
    }

    public function changeRole(Request $request, User $user): RedirectResponse
    {
        $v = $request->validate([
            'role' => ['required', Rule::in((array) config('campussphere.roles', []))],
        ]);
        if ((int) $user->id === (int) $request->user()->id) {
            return back()->withErrors(['role' => 'You cannot change your own role.']);
        }

        $error = null;
        $userName = null;
        $changed = false;
        DB::transaction(function () use ($user, $v, &$error, &$userName, &$changed) {
            $locked = User::whereKey($user->id)->lockForUpdate()->firstOrFail();
            $userName = $locked->name;
            if ($locked->role === $v['role']) {
                return;
            }
            if ($locked->role === 'admin' && $v['role'] !== 'admin' && User::where('role', 'admin')->lockForUpdate()->count() <= 1) {
                $error = ['role' => 'Cannot change the role of the last admin account.'];
                return;
            }
            $old = $locked->role;
            $locked->update(['role' => $v['role']]);
            AuditLogger::record('rbac.role_changed', $locked, ['from' => $old, 'to' => $v['role']]);
            $changed = true;
        });

        if ($error !== null) {
            return back()->withErrors($error);
        }
        if (!$changed) {
            return back()->with('success', "{$userName} is already {$v['role']}.");
        }
        return back()->with('success', "{$userName} is now {$v['role']}.");
    }

    // ---------- F4 ----------
    public function trust(Request $request): View
    {
        $user = $request->user();
        $trust = TrustScoreService::breakdown($user);
        $leaders = User::where('role', '!=', 'admin')->orderByDesc('trust_score')->limit(15)->get();
        $events = $user->trustEvents()->limit(15)->get();
        return view('account.trust', compact('user', 'trust', 'leaders', 'events'));
    }

    public function recomputeTrust(): RedirectResponse
    {
        $n = 0;
        User::orderBy('id')->chunkById(100, function ($users) use (&$n) {
            foreach ($users as $u) {
                TrustScoreService::recompute($u, 'bulk recalculation');
                $n++;
            }
        });
        AuditLogger::record('trust.recomputed', null, ['users' => $n]);
        return back()->with('success', "Trust scores recalculated for {$n} users.");
    }
}