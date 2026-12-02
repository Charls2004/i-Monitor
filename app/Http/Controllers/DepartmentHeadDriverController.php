<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Vehicle;
use App\Models\DriverVehicleAssignment;
use App\Rules\UniqueUserEmail;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;

class DepartmentHeadDriverController extends Controller
{
    /**
     * Only department heads who share the same department as the driver may manage that driver.
     */
    private function authorizeDriver(User $driver): void
    {
        $head = auth()->user();

        if ($driver->role !== 'driver') {
            abort(403, 'Unauthorized action.');
        }

        if ($driver->department !== $head->department) {
            abort(403, 'You can only manage drivers in your own department.');
        }
    }

    public function index(Request $request)
    {
        $head = auth()->user();
        $existingDriver = null;
        if ($request->session()->get('errors')?->has('email') && $email = $request->session()->getOldInput('email')) {
            $existingDriver = User::query()
                ->where('role', 'driver')
                ->where('department_id', $head->department_id)
                ->whereRaw('LOWER(email) = ?', [mb_strtolower(trim($email), 'UTF-8')])
                ->first();
        }

        $query = User::with('assignedVehicles')->where('role', 'driver')
            ->where('department', $head->department);

        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
            });
        }

        $sort = $request->input('sort', 'name_asc');
        $query = match ($sort) {
            'name_desc' => $query->orderBy('name', 'desc'),
            'email_asc'  => $query->orderBy('email', 'asc'),
            'email_desc' => $query->orderBy('email', 'desc'),
            default      => $query->orderBy('name', 'asc'),
        };

        return view('department_head.drivers.index', [
            'drivers'    => $query->get(),
            'search'     => $search ?? '',
            'sort'       => $sort,
            'department' => $head->department,
            'departmentVehicles' => Vehicle::query()
                ->whereRaw('LOWER(TRIM(department)) = ?', [mb_strtolower(trim((string) $head->department))])
                ->orderBy('plate_number')->get(),
            'existingDriver' => $existingDriver,
        ]);
    }

    public function store(Request $request)
    {
        $head = auth()->user();

        $validated = $request->validate([
            'name'  => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', new UniqueUserEmail],
        ]);

        $temporaryPassword = temporary_password();

        $user = User::create([
            'name'                 => $validated['name'],
            'email'                => $validated['email'],
            'password'             => Hash::make($temporaryPassword),
            'role'                 => 'driver',
            'department'           => $head->department,
            'must_change_password' => true,
            'temporary_password_expires_at' => now()->addDay(),
            'is_active'            => true,
        ]);

        \App\Services\VehicleAssignmentService::syncAssignmentsForUser($user);

        if (! send_temporary_password_mail($user->email, $temporaryPassword, 'new_account')) {
            return back()->with(
                'error',
                'Driver was created, but the welcome email could not be sent. Check MAIL_* settings in .env, then use Forgot Password for this user.'
            );
        }

        return back()->with('success', 'Driver created successfully. A temporary password has been emailed to them.');
    }

    public function edit(User $driver)
    {
        $this->authorizeDriver($driver);

        return view('department_head.drivers.edit', [
            'driver'     => $driver,
            'department' => auth()->user()->department,
        ]);
    }

    public function vehicles(User $driver)
    {
        $this->authorizeDriver($driver);

        $assignedVehicles = $driver->assignedVehicles()->orderBy('plate_number')->get();
        $availableVehicles = Vehicle::query()
            ->whereRaw('LOWER(TRIM(department)) = ?', [mb_strtolower(trim(auth()->user()->department))])
            ->whereNotIn('vehicle_id', $assignedVehicles->pluck('vehicle_id'))
            ->orderBy('plate_number')
            ->get();

        return view('department_head.drivers.vehicles', compact('driver', 'assignedVehicles', 'availableVehicles'));
    }

    public function assignVehicle(Request $request, User $driver)
    {
        $this->authorizeDriver($driver);
        $validated = $request->validate(['vehicle_id' => ['required', 'integer', 'exists:vehicles,vehicle_id']]);
        $vehicle = Vehicle::findOrFail($validated['vehicle_id']);
        $this->authorizeVehicle($vehicle);

        if (DriverVehicleAssignment::where('user_id', $driver->user_id)->where('vehicle_id', $vehicle->vehicle_id)->exists()) {
            return back()->with('error', 'This vehicle is already assigned to the driver.');
        }

        DB::transaction(function () use ($driver, $vehicle): void {
            DB::table('driver_vehicle_unassignments')
                ->where('user_id', $driver->user_id)->where('vehicle_id', $vehicle->vehicle_id)->delete();
            DriverVehicleAssignment::firstOrCreate(
                ['user_id' => $driver->user_id, 'vehicle_id' => $vehicle->vehicle_id],
                ['source' => 'manual'],
            );
        });

        return back()->with('success', "Vehicle {$vehicle->vehicle_display_identifier} assigned to {$driver->name}.");
    }

    public function unassignVehicle(User $driver, Vehicle $vehicle)
    {
        $this->authorizeDriver($driver);
        $this->authorizeVehicle($vehicle);

        if (! DriverVehicleAssignment::where('user_id', $driver->user_id)->where('vehicle_id', $vehicle->vehicle_id)->exists()) {
            return back()->with('error', 'This vehicle is not assigned to the driver.');
        }

        DB::transaction(function () use ($driver, $vehicle): void {
            DB::table('driver_vehicle_unassignments')->updateOrInsert(
                ['user_id' => $driver->user_id, 'vehicle_id' => $vehicle->vehicle_id],
                ['updated_at' => now(), 'created_at' => now()],
            );
            DriverVehicleAssignment::where('user_id', $driver->user_id)
                ->where('vehicle_id', $vehicle->vehicle_id)->delete();
        });

        return back()->with('success', "Vehicle {$vehicle->vehicle_display_identifier} unassigned from {$driver->name}.");
    }

    private function authorizeVehicle(Vehicle $vehicle): void
    {
        abort_unless(
            filled($vehicle->department)
                && mb_strtolower(trim($vehicle->department)) === mb_strtolower(trim((string) auth()->user()->department)),
            403,
            'You can only assign vehicles belonging to your department.',
        );
    }

    public function update(Request $request, User $driver)
    {
        $this->authorizeDriver($driver);

        $validated = $request->validate([
            'name'      => ['required', 'string', 'max:255'],
            'email'     => ['required', 'email', 'max:255', new UniqueUserEmail($driver->user_id)],
            'password'  => ['nullable', 'string', 'min:8'],
            'is_active' => ['sometimes', 'in:0,1'],
        ]);

        $driver->name  = $validated['name'];
        $driver->email = $validated['email'];

        if (array_key_exists('is_active', $validated)) {
            $driver->is_active = (bool) $validated['is_active'];
        }

        if (! empty($validated['password'])) {
            $driver->password             = Hash::make($validated['password']);
            $driver->must_change_password = true;
        }

        $driver->save();

        \App\Services\VehicleAssignmentService::syncAssignmentsForUser($driver);

        return redirect()->route('department-head.drivers.index')->with('success', 'Driver updated successfully.');
    }

    public function toggleActive(User $driver)
    {
        $this->authorizeDriver($driver);

        $driver->is_active = ! $driver->is_active;
        $driver->save();

        $status = $driver->is_active ? 'activated' : 'deactivated';

        return back()->with('success', "Driver {$driver->name} has been {$status}.");
    }

    public function destroy(User $driver)
    {
        $this->authorizeDriver($driver);

        $driver->delete();

        return back()->with('success', 'Driver deleted successfully.');
    }
}
