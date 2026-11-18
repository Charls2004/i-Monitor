<?php

namespace App\Http\Controllers;

use App\Models\Document;
use App\Models\DriverVehicleAssignment;
use App\Models\FuelWithdrawalSlip;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

class DriverVehicleController extends Controller
{
    /**
     * Show the driver's self-service vehicle asset management page.
     * Left panel: my assigned vehicles. Right panel: all vehicles.
     */
    public function index(Request $request)
    {
        $user = $request->user();
        $myVehicles = $this->departmentVehiclesQuery($user)
            ->orderBy('plate_number')
            ->get();

        return view('driver.my-vehicles', [
            'myVehicles' => $myVehicles,
        ]);
    }

    public function show(Request $request, Vehicle $vehicle)
    {
        abort_unless(
            $this->vehicleBelongsToDepartment($request->user(), $vehicle),
            403,
            'You can only view vehicles assigned to your department.'
        );

        $vehicle->load(['registrations', 'insurances', 'maintenances.parts', 'documents']);
        $maintenanceIds = $vehicle->maintenances->pluck('maintenance_id');
        $profileDocuments = Document::where(function ($query) use ($vehicle, $maintenanceIds) {
                $query->where('vehicle_id', $vehicle->vehicle_id);
                if ($maintenanceIds->isNotEmpty()) {
                    $query->orWhereIn('maintenance_id', $maintenanceIds);
                }
            })
            ->orderByDesc('updated_at')
            ->orderByDesc('created_at')
            ->orderByDesc('document_id')
            ->get()
            ->groupBy('document_type')
            ->map(fn ($group) => $group->first())
            ->reject(fn ($document) => $document->document_type === 'insurance_document')
            ->sortByDesc(fn ($document) => $document->updated_at ?? $document->created_at)
            ->values();

        $withdrawalSlips = $this->withdrawalSlipsForVehicle($vehicle);

        return view('vehicles.show', compact('vehicle', 'profileDocuments', 'withdrawalSlips'));
    }

    /**
     * Driver adds a vehicle to their personal asset list.
     */
    public function add(Request $request, Vehicle $vehicle)
    {
        $driver = auth()->user();

        abort_if($driver->hasRole('driver'), 403, 'Drivers are not allowed to add or remove vehicles.');

        abort_unless(
            $this->driverCanAssignVehicle($driver, $vehicle),
            403,
            'You can only add vehicles assigned to your department.'
        );

        DriverVehicleAssignment::firstOrCreate([
            'user_id'    => $driver->user_id,
            'vehicle_id' => $vehicle->vehicle_id,
        ]);

        return back()->with('success', "Vehicle {$vehicle->vehicle_display_identifier} added to your assets.");
    }

    /**
     * Driver adds multiple vehicles to their personal asset list at once.
     */
    public function addBulk(Request $request)
    {
        $driver = auth()->user();

        abort_if($driver->hasRole('driver'), 403, 'Drivers are not allowed to add or remove vehicles.');

        $ids = $request->input('vehicle_ids', []);

        if (empty($ids)) {
            return back()->with('error', 'No vehicles selected.');
        }

        $added = 0;
        foreach ($ids as $vehicleId) {
            $vehicle = Vehicle::find($vehicleId);
            if (! $vehicle || ! $this->driverCanAssignVehicle($driver, $vehicle)) {
                continue;
            }

            $result = DriverVehicleAssignment::firstOrCreate([
                'user_id'    => $driver->user_id,
                'vehicle_id' => $vehicle->vehicle_id,
            ]);

            if ($result->wasRecentlyCreated) {
                $added++;
            }
        }

        $msg = $added > 0
            ? "{$added} vehicle(s) added to your assets."
            : 'Selected vehicles were already in your list or are not in your department.';

        return back()->with('success', $msg);
    }

    /**
     * Driver removes a vehicle from their personal asset list.
     * The vehicle itself is NOT deleted.
     */
    public function remove(Request $request, Vehicle $vehicle)
    {
        $driver = auth()->user();

        abort_if($driver->hasRole('driver'), 403, 'Drivers are not allowed to add or remove vehicles.');

        DriverVehicleAssignment::where('user_id', $driver->user_id)
            ->where('vehicle_id', $vehicle->vehicle_id)
            ->delete();

        return back()->with('success', "Vehicle {$vehicle->vehicle_display_identifier} removed from your assets.");
    }

    private function assignableVehiclesQuery(User $driver): Builder
    {
        $query = Vehicle::whereNotIn('vehicle_type', ['machinery', 'floater'])
            ->where(function ($q) {
                $q->whereNull('fuel_service_category')
                    ->orWhere('fuel_service_category', '!=', 'Machinery');
            })
            ->whereDoesntHave('createdByUser', function ($q) {
                $q->where('role', 'fuel_staff');
            });

        if ($driver->department) {
            $department = $driver->department;
            $query->where(function ($q) use ($department) {
                $q->where('department', $department)
                    ->orWhere('assigned_to', $department);
            });
        } else {
            $query->whereRaw('1 = 0');
        }

        return $query;
    }

    private function departmentVehiclesQuery(User $user): Builder
    {
        if (! filled($user->department)) {
            return Vehicle::query()->whereRaw('1 = 0');
        }

        $department = mb_strtolower(trim($user->department));

        return Vehicle::query()->where(function (Builder $query) use ($department): void {
            $query->whereRaw('LOWER(TRIM(department)) = ?', [$department])
                ->orWhereRaw('LOWER(TRIM(assigned_to)) = ?', [$department]);
        });
    }

    private function vehicleBelongsToDepartment(User $user, Vehicle $vehicle): bool
    {
        if (! filled($user->department)) {
            return false;
        }

        $department = mb_strtolower(trim($user->department));

        return mb_strtolower(trim((string) $vehicle->department)) === $department
            || mb_strtolower(trim((string) $vehicle->assigned_to)) === $department;
    }

    private function withdrawalSlipsForVehicle(Vehicle $vehicle)
    {
        $identifiers = collect([
            $vehicle->plate_number,
            $vehicle->body_number,
            $vehicle->serial_number,
            $vehicle->engine_number,
        ])->filter()->map(fn ($value) => trim((string) $value))->unique()->values();

        if ($identifiers->isEmpty()) {
            return collect();
        }

        return FuelWithdrawalSlip::query()
            ->standalone()
            ->where('status', 'approved')
            ->whereIn('plate_number', $identifiers)
            ->with(['creator', 'homeDepartment', 'requestingDepartment'])
            ->latest('date')
            ->latest('fuel_withdrawal_slip_id')
            ->get();
    }

    private function driverCanAssignVehicle(User $driver, Vehicle $vehicle): bool
    {
        if (! $driver->department) {
            return false;
        }

        if (in_array($vehicle->vehicle_type, ['machinery', 'floater'], true)) {
            return false;
        }

        if ($vehicle->fuel_service_category === 'Machinery') {
            return false;
        }

        if ($vehicle->createdByUser && $vehicle->createdByUser->role === 'fuel_staff') {
            return false;
        }

        return $vehicle->department === $driver->department
            || $vehicle->assigned_to === $driver->department;
    }
}
