<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Rules\UniqueUserEmail;
use App\Services\VehicleAssignmentService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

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
        $existingAccount = null;
        if ($request->session()->get('errors')?->has('email') && $email = $request->session()->getOldInput('email')) {
            $existingAccount = User::query()
                ->whereRaw('LOWER(email) = ?', [mb_strtolower(trim($email), 'UTF-8')])
                ->first();
        }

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
            'existingAccount' => $existingAccount,
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', new UniqueUserEmail],
            'role' => ['required', 'in:'.self::ROLES],
        ]);

        $temporaryPassword = temporary_password();

        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => Hash::make($temporaryPassword),
            'role' => $validated['role'],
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
            'email' => ['required', 'email', 'max:255', new UniqueUserEmail($user->user_id)],
            'role' => ['required', 'in:'.self::ROLES],
            'password' => ['nullable', 'string', 'min:8'],
        ]);

        abort_if(
            $request->user()->is($user) && $validated['role'] !== $user->role,
            403,
            'You cannot change your own role.'
        );

        $user->name = $validated['name'];
        $user->email = $validated['email'];
        $user->role = $validated['role'];
        if ($user->role !== 'admin') {
            $user->department = null;
            $user->department_id = null;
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
            return back()->withErrors(['You cannot change your own OIC assignment.']);
        }

        $user->is_active = ! $user->is_active;
        $user->save();

        $status = $user->is_active ? 'assigned as OIC' : 'removed from the OIC assignment';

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
