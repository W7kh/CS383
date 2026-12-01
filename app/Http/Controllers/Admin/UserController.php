<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Admin user management and role assignment - resource controller without show() [Course].
 */
class UserController extends Controller
{
    public function index(Request $request)
    {
        $query = User::query();

        if ($request->filled('role')) {
            $query->where('role', $request->input('role'));
        }

        if ($request->filled('search')) {
            $search = $request->input('search');
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")->orWhere('email', 'like', "%{$search}%");
            });
        }

        $users = $query->withCount('bookings')->latest()->paginate(10)->withQueryString();

        return view('admin.users.index', compact('users'));
    }

    public function create()
    {
        return view('admin.users.create');
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:20'],
            'role' => ['required', 'in:admin,agent,customer'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        // role is not mass-assignable, so it is set explicitly (only admins reach this code).
        $user = new User($data);
        $user->role = $data['role'];
        $user->save();

        ActivityLog::record('user.created', "Created {$user->role} account {$user->email}");

        return redirect()->route('admin.users.index')->with('success', __('messages.flash.created'));
    }

    public function edit(User $user)
    {
        return view('admin.users.edit', compact('user'));
    }

    public function update(Request $request, User $user)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'phone' => ['nullable', 'string', 'max:20'],
            'role' => ['required', 'in:admin,agent,customer'],
            'password' => ['nullable', 'string', 'min:8', 'confirmed'],   // empty = keep current password
        ]);

        // An admin cannot remove their own admin role (would lock themselves out).
        if ($user->id === auth()->id() && $data['role'] !== 'admin') {
            return back()->withInput()->with('error', __('messages.users.cannot_demote_self'));
        }

        if (empty($data['password'])) {
            unset($data['password']);
        }

        $oldRole = $user->role;
        $user->fill($data);
        $user->role = $data['role'];
        $user->save();

        ActivityLog::record('user.updated', "Updated account {$user->email}".($oldRole !== $user->role ? " (role {$oldRole} -> {$user->role})" : ''));

        return redirect()->route('admin.users.index')->with('success', __('messages.flash.updated'));
    }

    // Soft delete: bookings and payments of this user are kept.
    public function destroy(User $user)
    {
        if ($user->id === auth()->id()) {
            return back()->with('error', __('messages.users.cannot_delete_self'));
        }

        $user->delete();
        ActivityLog::record('user.deleted', "Deleted account {$user->email}");

        return redirect()->route('admin.users.index')->with('success', __('messages.flash.deleted'));
    }
}
