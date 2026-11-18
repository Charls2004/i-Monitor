<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

use App\Models\Vehicle;

class DepartmentUserManagementController extends Controller
{
    private const ROLES = 'department_head';

    public function index(Request $request)
    {
        // Show pure department_head accounts AND admin accounts that have been
        // linked with the department_head secondary role (dual-role accounts).
        $query = User::where(function ($q) {
            $q->where('role', 'department_head')
              ->orWhere(function ($q2) {
                  $q2->where('role', 'admin')
                     ->where('secondary_role', 'department_head');
              });
        });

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

        $users = $query->get();

        // Get all vehicles grouped by department or assigned user for quick display
        $allVehicles = Vehicle::orderBy('vehicle_type', 'asc')->orderBy('plate_number', 'asc')->get();

        return view('department_users.index', [
            'users'       => $users,
            'search'      => $search ?? '',
            'sort'        => $sort,
            'departments' => User::whereNotNull('department')->where('department', '!=', '')->pluck('department')->unique()->sort()->values(),
            'allVehicles' => $allVehicles,
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name'       => ['required', 'string', 'max:255'],
            'email'      => ['required', 'email', 'max:255'],
            'role'       => ['required', 'in:' . self::ROLES],
            'department' => ['required', 'string', 'max:255'],
        ]);

        $existingUser = User::where('email', $validated['email'])->first();

        if ($existingUser) {
            // Only admin↔department_head linking is allowed.
            if ($existingUser->role !== 'admin') {
                return back()
                    ->withErrors(['email' => 'This email already belongs to another account type. Only Administrator accounts can be linked to a Department Head role.'])
                    ->withInput();
            }

            // Already a dual-role account — nothing to do.
            if ($existingUser->secondary_role === 'department_head') {
                return back()
                    ->withErrors(['email' => 'This administrator account already has a Department Head role linked.'])
                    ->withInput();
            }

            // Link the department_head role to the existing admin account.
            $existingUser->secondary_role = 'department_head';
            $existingUser->department     = $validated['department'];
            $existingUser->save();

            \App\Services\VehicleAssignmentService::syncAssignmentsForUser($existingUser);

            ActivityLog::create([
                'user_id'     => auth()->id(),
                'action'      => 'department_head_role_linked',
                'description' => "Linked Department Head role (department: {$validated['department']}) to existing administrator account {$existingUser->email}.",
            ]);

            return back()->with(
                'success',
                "The Administrator account {$existingUser->email} now also has the Department Head role for the {$validated['department']} department. No new account was created and no email was sent."
            );
        }

        // Brand-new account — create it as before.
        $temporaryPassword = temporary_password();

        $user = User::create([
            'name'                 => $validated['name'],
            'email'                => $validated['email'],
            'password'             => Hash::make($temporaryPassword),
            'role'                 => $validated['role'],
            'department'           => $validated['department'],
            'must_change_password' => true,
            'temporary_password_expires_at' => now()->addDay(),
            'is_active'            => true,
        ]);

        \App\Services\VehicleAssignmentService::syncAssignmentsForUser($user);

        if (! send_temporary_password_mail($user->email, $temporaryPassword, 'new_account')) {
            return back()->with(
                'error',
                'User was created, but the welcome email could not be sent. Check MAIL_* settings in .env, then use Forgot Password for this user.'
            );
        }

        return back()->with('success', 'User created successfully. A temporary password has been emailed to them.');
    }

    /**
     * Return true if the given user record is managed from this page:
     * either a pure department_head, or an admin who has the department_head
     * secondary role (dual-role account).
     */
    private function isDeptHeadRecord(User $user): bool
    {
        return $user->role === 'department_head'
            || ($user->role === 'admin' && $user->secondary_role === 'department_head');
    }

    public function edit(User $department_user)
    {
        if (! $this->isDeptHeadRecord($department_user)) {
            abort(403, 'Unauthorized action.');
        }
        return view('department_users.edit', [
            'user'        => $department_user,
            'departments' => User::whereNotNull('department')->where('department', '!=', '')->pluck('department')->unique()->sort()->values(),
        ]);
    }

    public function update(Request $request, User $department_user)
    {
        if (! $this->isDeptHeadRecord($department_user)) {
            abort(403, 'Unauthorized action.');
        }

        $validated = $request->validate([
            'name'       => ['required', 'string', 'max:255'],
            'email'      => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($department_user->user_id, 'user_id')],
            'role'       => ['required', 'in:' . self::ROLES],
            'department' => ['required', 'string', 'max:255'],
            'password'   => ['nullable', 'string', 'min:8'],
            'is_active'  => ['sometimes', 'in:0,1'],
        ]);

        // For dual-role accounts, preserve the primary admin role.
        if ($department_user->role !== 'admin') {
            $department_user->role = $validated['role'];
        }

        $department_user->name       = $validated['name'];
        $department_user->email      = $validated['email'];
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

        \App\Services\VehicleAssignmentService::syncAssignmentsForUser($department_user);

        return redirect()->route('department-users.index')->with('success', 'User updated successfully.');
    }

    public function toggleActive(User $department_user)
    {
        if (! $this->isDeptHeadRecord($department_user)) {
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
        if (! $this->isDeptHeadRecord($department_user)) {
            abort(403, 'Unauthorized action.');
        }

        if (auth()->id() === $department_user->user_id) {
            return back()->withErrors(['You cannot delete your own account.']);
        }

        // For dual-role accounts, only unlink the dept_head role; never delete the admin account.
        if ($department_user->role === 'admin' && $department_user->secondary_role === 'department_head') {
            $department_user->secondary_role = null;
            $department_user->department     = null;
            $department_user->save();

            ActivityLog::create([
                'user_id'     => auth()->id(),
                'action'      => 'department_head_role_unlinked',
                'description' => "Unlinked Department Head role from administrator account {$department_user->email}. The Administrator account was kept.",
            ]);

            return back()->with('success', 'The Department Head role has been removed. The Administrator account was preserved.');
        }

        $department_user->delete();

        return back()->with('success', 'User deleted successfully.');
    }

    public function assignVehicle(Request $request)
    {
        $validated = $request->validate([
            'vehicle_id' => ['required', 'exists:vehicles,vehicle_id'],
            'department' => ['required', 'string', 'max:255'],
        ]);

        $vehicle = Vehicle::findOrFail($validated['vehicle_id']);
        $oldDepartment = $vehicle->assigned_to ?: $vehicle->department;
        $vehicle->update([
            'assigned_to' => $validated['department'],
            'department' => $validated['department'],
        ]);

        \App\Services\VehicleAssignmentService::syncAssignmentsForVehicle($vehicle, $oldDepartment);

        return back()->with('success', "Vehicle {$vehicle->vehicle_display_identifier} assigned to {$validated['department']} department.");
    }

    public function removeVehicle(Vehicle $vehicle)
    {
        $oldDepartment = $vehicle->assigned_to ?: $vehicle->department;
        $vehicle->update([
            'assigned_to' => '',
            'department' => null,
        ]);

        \App\Services\VehicleAssignmentService::syncAssignmentsForVehicle($vehicle, $oldDepartment);

        return back()->with('success', "Vehicle {$vehicle->vehicle_display_identifier} removed from {$oldDepartment} department.");
    }
}
