<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AdminUserController extends Controller
{
    public function index(Request $request): View
    {
        $query = User::query();

        if ($request->filled('search')) {
            $s = $request->input('search');
            $query->where(function ($q) use ($s) {
                $q->where('name', 'like', "%{$s}%")
                    ->orWhere('email', 'like', "%{$s}%")
                    ->orWhere('student_id', 'like', "%{$s}%");
            });
        }

        if ($request->filled('role')) {
            $query->where('role', $request->input('role'));
        }

        if ($request->input('status') === 'suspended') {
            $query->where('is_suspended', true);
        } elseif ($request->input('status') === 'active') {
            $query->where('is_suspended', false);
        }

        $users = $query->orderByDesc('is_suspended')->orderBy('role')->orderBy('name')->get();

        $stats = [
            'total' => User::count(),
            'active' => User::where('is_suspended', false)->count(),
            'suspended' => User::where('is_suspended', true)->count(),
            'violations' => User::sum('violation_count'),
        ];

        return view('admin.users', compact('users', 'stats'));
    }

    public function suspend(Request $request, User $user): RedirectResponse
    {
        if ($user->id === $request->user()->id) {
            return back()->withErrors(['error' => 'Self-suspension is blocked by governance policy.']);
        }

        $v = $request->validate([
            'flag_reason' => ['required', 'string', 'min:5', 'max:255'],
        ]);

        $user->update([
            'is_suspended' => true,
            'flag_reason' => $v['flag_reason'],
            'violation_count' => $user->violation_count + 1,
            'suspended_at' => now(),
        ]);

        return redirect()->route('admin.users.index')->with('success', "Account {$user->name} suspended (Violation #{$user->violation_count}).");
    }

    public function restore(User $user): RedirectResponse
    {
        $user->update([
            'is_suspended' => false,
            'flag_reason' => null,
            'suspended_at' => null,
        ]);

        return redirect()->route('admin.users.index')->with('success', "Account {$user->name} restored to active standing.");
    }
}
