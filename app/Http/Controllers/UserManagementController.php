<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\VehicleAssignmentService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class UserManagementController extends Controller
{
    private const ROLES = 'admin,staff1,staff2,fuel_staff';

    private function ensureAdminMayManage(User $user): void
    {
        if ($user->role === 'driver') {
            abort(403, 'Driver accounts can only be managed by their assigned department head.');
        }
    }

    public function index(Request $request)
    {
        $query = User::whereNotIn('role', ['department_head', 'driver']);

        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('role', 'like', "%{$search}%");
            });
        }

        $sort = $request->input('sort', 'name_asc');
        $query = match ($sort) {
            'name_desc' => $query->orderBy('name', 'desc'),
            'email_asc' => $query->orderBy('email', 'asc'),
            'email_desc' => $query->orderBy('email', 'desc'),
            'role' => $query->orderBy('role', 'asc'),
            default => $query->orderBy('name', 'asc'),
        };

        return view('users.index', [
            'users' => $query->get(),
            'search' => $search ?? '',
            'sort' => $sort,
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'role' => ['required', 'in:'.self::ROLES],
        ]);

        $temporaryPassword = temporary_password();

        $isAdmin = $validated['role'] === 'admin';
        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => Hash::make($temporaryPassword),
            'role' => $validated['role'],
            'secondary_role' => $isAdmin ? 'department_head' : null,
            'department' => $isAdmin ? 'GSO' : null,
            'must_change_password' => true,
            'temporary_password_expires_at' => now()->addDay(),
            'is_active' => true,
        ]);

        VehicleAssignmentService::syncAssignmentsForUser($user);

        if (! send_temporary_password_mail($user->email, $temporaryPassword, 'new_account')) {
            return back()->with(
                'error',
                'User was created, but the welcome email could not be sent. Check MAIL_* settings in .env, then use Forgot Password for this user.'
            );
        }

        return back()->with('success', 'User created successfully. A temporary password has been emailed to them.');
    }

    public function edit(User $user)
    {
        $this->ensureAdminMayManage($user);

        if ($user->role === 'department_head') {
            return redirect()->route('department-users.edit', $user);
        }

        return view('users.edit', compact('user'));
    }

    public function update(Request $request, User $user)
    {
        $this->ensureAdminMayManage($user);

        if ($user->role === 'department_head') {
            return redirect()->route('department-users.edit', $user);
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->user_id, 'user_id')],
            'role' => ['required', 'in:'.self::ROLES],
            'password' => ['nullable', 'string', 'min:8'],
            'is_active' => ['sometimes', 'in:0,1'],
        ]);

        $user->name = $validated['name'];
        $user->email = $validated['email'];
        $user->role = $validated['role'];
        if ($validated['role'] === 'admin') {
            $user->secondary_role = 'department_head';
            $user->department = 'GSO';
        } elseif ($user->role !== 'admin') {
            $user->secondary_role = null;
            $user->department = null;
            $user->department_id = null;
        }

        if (array_key_exists('is_active', $validated)) {
            $user->is_active = (bool) $validated['is_active'];
        }

        if (! empty($validated['password'])) {
            $user->password = Hash::make($validated['password']);
            if (auth()->id() !== $user->user_id) {
                $user->must_change_password = true;
            }
        }

        $user->save();

        VehicleAssignmentService::syncAssignmentsForUser($user);

        return redirect()->route('users.index')->with('success', 'User updated successfully.');
    }

    public function toggleActive(User $user)
    {
        $this->ensureAdminMayManage($user);

        if (auth()->id() === $user->user_id) {
            return back()->withErrors(['You cannot deactivate your own account.']);
        }

        $user->is_active = ! $user->is_active;
        $user->save();

        $status = $user->is_active ? 'activated' : 'deactivated';

        return back()->with('success', "User {$user->name} has been {$status}.");
    }

    public function destroy(User $user)
    {
        $this->ensureAdminMayManage($user);

        if (auth()->id() === $user->user_id) {
            return back()->withErrors(['You cannot delete your own account.']);
        }

        $user->delete();

        return back()->with('success', 'User deleted successfully.');
    }
}
