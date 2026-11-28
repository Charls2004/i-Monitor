<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Rules\UniqueUserEmail;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

use App\Models\Vehicle;
use App\Services\DepartmentOptionDirectory;

class DepartmentUserManagementController extends Controller
{
    private const ROLES = 'department_head';

    public function index(Request $request)
    {
        $existingAccount = null;
        if ($request->session()->get('errors')?->has('email') && $email = $request->session()->getOldInput('email')) {
            $existingAccount = User::query()
                ->whereRaw('LOWER(email) = ?', [mb_strtolower(trim($email), 'UTF-8')])
                ->first();
        }

        $query = User::where('role', 'department_head');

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
            'departments' => app(DepartmentOptionDirectory::class)->all(),
            'allVehicles' => $allVehicles,
            'existingAccount' => $existingAccount,
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name'       => ['required', 'string', 'max:255'],
            'email'      => ['required', 'email', 'max:255', new UniqueUserEmail],
            'role'       => ['required', 'in:' . self::ROLES],
            'department' => ['required', 'string', 'max:255'],
        ]);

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

    private function isDeptHeadRecord(User $user): bool
    {
        return $user->role === 'department_head';
    }

    public function edit(User $department_user)
    {
        if (! $this->isDeptHeadRecord($department_user)) {
            abort(403, 'Unauthorized action.');
        }
        return view('department_users.edit', [
            'user'        => $department_user,
            'departments' => app(DepartmentOptionDirectory::class)->all(),
        ]);
    }

    public function update(Request $request, User $department_user)
    {
        if (! $this->isDeptHeadRecord($department_user)) {
            abort(403, 'Unauthorized action.');
        }

        $validated = $request->validate([
            'name'       => ['required', 'string', 'max:255'],
            'email'      => ['required', 'email', 'max:255', new UniqueUserEmail($department_user->user_id)],
            'role'       => ['required', 'in:' . self::ROLES],
            'department' => ['required', 'string', 'max:255'],
            'password'   => ['nullable', 'string', 'min:8'],
            'is_active'  => ['sometimes', 'in:0,1'],
        ]);

        $department_user->role = $validated['role'];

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
