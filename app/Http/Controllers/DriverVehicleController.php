<?php

namespace App\Http\Controllers;

use App\Models\Vehicle;
use App\Models\DriverVehicleAssignment;
use Illuminate\Http\Request;

class DriverVehicleController extends Controller
{
    /**
     * Show the driver's self-service vehicle asset management page.
     * Left panel: my assigned vehicles. Right panel: all vehicles.
     */
    public function index(Request $request)
    {
        $driver = auth()->user();

        \App\Services\VehicleAssignmentService::syncAssignmentsForUser($driver);

        $myVehicleIds = DriverVehicleAssignment::where('user_id', $driver->user_id)
            ->pluck('vehicle_id')
            ->toArray();

        $myVehicles = Vehicle::whereIn('vehicle_id', $myVehicleIds)
            ->orderBy('plate_number')
            ->get();

        $allVehicles = Vehicle::whereNotIn('vehicle_type', ['machinery', 'floater'])
            ->where(function($q) {
                $q->whereNull('fuel_service_category')
                  ->orWhere('fuel_service_category', '!=', 'Machinery');
            })
            ->whereDoesntHave('createdByUser', function($q) {
                $q->where('role', 'fuel_staff');
            })
            ->orderBy('plate_number')
            ->get();

        return view('driver.my-vehicles', [
            'myVehicles'   => $myVehicles,
            'allVehicles'  => $allVehicles,
            'myVehicleIds' => $myVehicleIds,
        ]);
    }

    /**
     * Driver adds a vehicle to their personal asset list.
     */
    public function add(Request $request, Vehicle $vehicle)
    {
        $driver = auth()->user();

        // Idempotent — silently skip if already assigned
        DriverVehicleAssignment::firstOrCreate([
            'user_id'    => $driver->user_id,
            'vehicle_id' => $vehicle->vehicle_id,
        ]);

        return back()->with('success', "Vehicle {$vehicle->display_identifier} added to your assets.");
    }

    /**
     * Driver adds multiple vehicles to their personal asset list at once.
     */
    public function addBulk(Request $request)
    {
        $driver = auth()->user();

        $ids = $request->input('vehicle_ids', []);

        if (empty($ids)) {
            return back()->with('error', 'No vehicles selected.');
        }

        $added = 0;
        foreach ($ids as $vehicleId) {
            $vehicle = Vehicle::find($vehicleId);
            if (!$vehicle) continue;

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
            : 'Selected vehicles were already in your list.';


        return back()->with('success', $msg);
    }

    /**
     * Driver removes a vehicle from their personal asset list.
     * The vehicle itself is NOT deleted.
     */
    public function remove(Request $request, Vehicle $vehicle)
    {
        $driver = auth()->user();

        DriverVehicleAssignment::where('user_id', $driver->user_id)
            ->where('vehicle_id', $vehicle->vehicle_id)
            ->delete();

        return back()->with('success', "Vehicle {$vehicle->display_identifier} removed from your assets.");
    }
}
