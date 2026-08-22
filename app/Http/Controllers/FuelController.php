<?php

namespace App\Http\Controllers;

use App\Models\FuelRecord;
use App\Models\Vehicle;
use Illuminate\Http\Request;

abstract class FuelController extends Controller
{
    protected function managedVehicleIds(Request $request): array
    {
        if ($request->user()->hasRole('driver')) {
            return Vehicle::has('managingFuelStaff')
                ->pluck('vehicles.vehicle_id')
                ->all();
        }

        return $request->user()
            ->managedFuelAssets()
            ->pluck('vehicles.vehicle_id')
            ->all();
    }

    protected function ensureManagesVehicle(Request $request, int $vehicleId): void
    {
        abort_unless(
            in_array($vehicleId, $this->managedVehicleIds($request), true),
            403,
            'You are not authorized to access this asset.'
        );
    }

    protected function ensureOwnsFuelRecord(Request $request, FuelRecord $fuelRecord): void
    {
        // Fuel staff can access records for vehicles they manage
        if ($request->user()->hasRole('fuel_staff')) {
            $this->ensureManagesVehicle($request, $fuelRecord->vehicle_id);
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
}
