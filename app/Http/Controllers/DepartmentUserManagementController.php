<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Mail\TemporaryPasswordMail;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class DepartmentUserManagementController extends Controller
{
    private const ROLES = 'department_head,driver';

    public function index(Request $request)
    {
        $query = User::whereIn('role', ['department_head', 'driver']);

        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('department', 'like', "%{$search}%")
                    ->orWhere('role', 'like', "%{$search}%");
            });
        }

        $sort = $request->input('sort', 'name_asc');
        $query = match ($sort) {
            'name_desc' => $query->orderBy('name', 'desc'),
            'email_asc' => $query->orderBy('email', 'asc'),
            'email_desc' => $query->orderBy('email', 'desc'),
            'role' => $query->orderBy('role', 'asc'),
            'department_asc' => $query->orderBy('department', 'asc'),
            'department_desc' => $query->orderBy('department', 'desc'),
            default => $query->orderBy('name', 'asc'),
        };

        return view('department_users.index', [
            'users' => $query->get(),
            'search' => $search ?? '',
            'sort' => $sort,
            'departments' => User::whereNotNull('department')->where('department', '!=', '')->pluck('department')->unique()->sort()->values(),
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'role' => ['required', 'in:' . self::ROLES],
            'department' => ['required', 'string', 'max:255'],
        ]);

        $temporaryPassword = Str::random(8);

        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => Hash::make($temporaryPassword),
            'role' => $validated['role'],
            'department' => $validated['department'],
            'must_change_password' => true,
            'is_active' => true,
        ]);

        Mail::to($user->email)->send(new TemporaryPasswordMail($temporaryPassword, 'new_account'));

        return back()->with('success', 'User created successfully. A temporary password has been emailed to them.');
    }

    public function edit(User $department_user)
    {
        if (!in_array($department_user->role, ['department_head', 'driver'])) {
            abort(403, 'Unauthorized action.');
        }
        return view('department_users.edit', [
            'user' => $department_user,
            'departments' => User::whereNotNull('department')->where('department', '!=', '')->pluck('department')->unique()->sort()->values(),
        ]);
    }

    public function update(Request $request, User $department_user)
    {
        if (!in_array($department_user->role, ['department_head', 'driver'])) {
            abort(403, 'Unauthorized action.');
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($department_user->user_id, 'user_id')],
            'role' => ['required', 'in:' . self::ROLES],
            'department' => ['required', 'string', 'max:255'],
            'password' => ['nullable', 'string', 'min:8'],
            'is_active' => ['sometimes', 'in:0,1'],
        ]);

        $department_user->name = $validated['name'];
        $department_user->email = $validated['email'];
        $department_user->role = $validated['role'];
        $department_user->department = $validated['department'];

        if (array_key_exists('is_active', $validated)) {
            $department_user->is_active = (bool) $validated['is_active'];
        }

        if (! empty($validated['password'])) {
            $department_user->password = Hash::make($validated['password']);
            if (auth()->id() !== $department_user->user_id) {
                $department_user->must_change_password = true;
            }
        }

        $department_user->save();

        return redirect()->route('department-users.index')->with('success', 'User updated successfully.');
    }

    public function toggleActive(User $department_user)
    {
        if (!in_array($department_user->role, ['department_head', 'driver'])) {
            abort(403, 'Unauthorized action.');
        }

        if (auth()->id() === $department_user->user_id) {
            return back()->withErrors(['You cannot deactivate your own account.']);
        }

        $department_user->is_active = ! $department_user->is_active;
        $department_user->save();

        $status = $department_user->is_active ? 'activated' : 'deactivated';

        return back()->with('success', "User {$department_user->name} has been {$status}.");
    }

    public function destroy(User $department_user)
    {
        if (!in_array($department_user->role, ['department_head', 'driver'])) {
            abort(403, 'Unauthorized action.');
        }

        if (auth()->id() === $department_user->user_id) {
            return back()->withErrors(['You cannot delete your own account.']);
        }

        $department_user->delete();

        return back()->with('success', 'User deleted successfully.');
    }
}
