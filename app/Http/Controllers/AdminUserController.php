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
            $search = $request->input('search');
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%")
                  ->orWhere('student_id', 'like', "%{$search}%");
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

        $users = $query->orderBy('role')->orderBy('name')->get();

        return view('admin.users', compact('users'));
    }

    public function suspend(Request $request, User $user): RedirectResponse
    {
        if ($user->id === $request->user()->id) {
            return back()->withErrors(['error' => 'You cannot suspend your own admin account.']);
        }

        $validated = $request->validate([
            'flag_reason' => ['required', 'string', 'min:5', 'max:255'],
        ]);

        $user->update([
            'is_suspended' => true,
            'flag_reason' => $validated['flag_reason'],
        ]);

        return redirect()->route('admin.users.index')->with('success', "Account {$user->name} has been suspended.");
    }

    public function restore(User $user): RedirectResponse
    {
        $user->update([
            'is_suspended' => false,
            'flag_reason' => null,
        ]);

        return redirect()->route('admin.users.index')->with('success', "Account {$user->name} has been restored.");
    }
}
