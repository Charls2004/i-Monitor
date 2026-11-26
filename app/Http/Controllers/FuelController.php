<?php

namespace App\Http\Controllers;

use App\Models\FuelRecord;
use App\Models\FuelWithdrawalSlip;
use App\Models\Vehicle;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

abstract class FuelController extends Controller
{
    protected function managedVehicleIds(Request $request): array
    {
        if ($request->user()->hasRole('admin')) {
            return Vehicle::has('managingFuelStaff')
                ->pluck('vehicles.vehicle_id')
                ->all();
        }

        if ($request->user()->hasRole('driver')) {
            return Vehicle::has('managingFuelStaff')
                ->pluck('vehicles.vehicle_id')
                ->all();
        }

        if ($request->user()->hasRole('department_head')) {
            return Vehicle::where('department', $request->user()->department)
                ->pluck('vehicle_id')
                ->all();
        }

        return $request->user()
            ->managedFuelAssets()
            ->pluck('vehicles.vehicle_id')
            ->all();
    }

    protected function ensureManagesVehicle(Request $request, int $vehicleId): void
    {
        if ($request->user()->hasRole('admin')) {
            return;
        }

        abort_unless(
            in_array($vehicleId, $this->managedVehicleIds($request), true),
            403,
            'You are not authorized to access this asset.'
        );
    }

    protected function ensureOwnsFuelRecord(Request $request, FuelRecord $fuelRecord): void
    {
        if ($request->user()->hasRole('admin')) {
            return;
        }

        // Fuel staff can access records for vehicles they manage
        if ($request->user()->hasRole('fuel_staff')) {
            $this->ensureManagesVehicle($request, $fuelRecord->vehicle_id);
            return;
        }

        if ($request->user()->hasRole('department_head')) {
            $deptUserIds = \App\Models\User::where('department', $request->user()->department)->pluck('user_id')->all();
            $belongsToDepartment = in_array($fuelRecord->user_id, $deptUserIds, true)
                || ($request->user()->department_id
                    && (int) $fuelRecord->sourceSlip?->requesting_department_id === (int) $request->user()->department_id);
            abort_unless(
                $belongsToDepartment,
                403,
                'You are not authorized to access this fuel record.'
            );
            return;
        }

        abort_unless(
            $fuelRecord->user_id === $request->user()->user_id,
            403,
            'You are not authorized to access this fuel record.'
        );
    }

    protected function logFuelActivity(string $action, string $description): void
    {
        \App\Models\ActivityLog::create([
            'user_id' => auth()->id(),
            'action' => $action,
            'description' => $description,
        ]);
    }

    /**
     * @return \Illuminate\Database\Eloquent\Builder<Vehicle>
     */
    protected function managedVehiclesQuery(Request $request)
    {
        return Vehicle::query()
            ->whereIn('vehicle_id', $this->managedVehicleIds($request));
    }

    protected function ensureCanAccessWithdrawalSlip(Request $request, FuelWithdrawalSlip $slip): void
    {
        $user = $request->user();
        Gate::authorize('view', $slip);

        if ($user->hasAnyRole(['admin', 'fuel_staff'])) {
            return;
        }

        if ($user->hasRole('driver')) {
            $slip->loadMissing(['creator', 'homeDepartment']);
            $belongsToDriverDepartment = $user->department_id
                ? (int) ($slip->driver_home_department_id ?: $slip->creator?->department_id) === (int) $user->department_id
                : strcasecmp(trim((string) ($slip->homeDepartment?->name ?: $slip->creator?->department)), trim((string) $user->department)) === 0;

            abort_unless(
                (int) $slip->user_id === (int) $user->user_id && $belongsToDriverDepartment,
                403,
                'You are not authorized to access this withdrawal slip.'
            );

            return;
        }

        if ($user->hasRole('department_head')) {
            $slip->loadMissing('creator');
            $requestingDepartmentId = $slip->requesting_department_id ?: $slip->creator?->department_id;
            abort_unless(
                (int) $slip->created_by === (int) $user->user_id
                    || (int) $requestingDepartmentId === (int) $user->department_id,
                403,
                'You are not authorized to access this withdrawal slip.'
            );

            return;
        }

        abort(403, 'You are not authorized to access this withdrawal slip.');
    }
}
