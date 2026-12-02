<?php

namespace App\Services;

use App\Models\DriverVehicleAssignment;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Support\Facades\DB;

class VehicleAssignmentService
{
    /**
     * Automatically sync driver vehicle assignments when a vehicle is created or updated.
     * If matching users exist (by department or name), assign the vehicle to them.
     * If no matching user exists, the vehicle is still saved normally.
     */
    public static function syncAssignmentsForVehicle(Vehicle $vehicle, ?string $oldAssignedTo = null): void
    {
        $assignedTo = trim((string) $vehicle->assigned_to);
        $department = trim((string) $vehicle->department);

        $oldTarget = $oldAssignedTo !== null ? trim(strtolower($oldAssignedTo)) : null;
        $newTarget = strtolower($assignedTo);
        $newDeptTarget = strtolower($department);

        // If assigned_to changed, remove assignments for users matching old target
        // who do not match the new target or department.
        if ($oldTarget !== null && $oldTarget !== '' && $oldTarget !== $newTarget && $oldTarget !== $newDeptTarget) {
            $oldUserIds = User::where('role', 'driver')->where(function ($q) use ($oldTarget) {
                $q->whereRaw('LOWER(TRIM(department)) = ?', [$oldTarget])
                  ->orWhereRaw('LOWER(TRIM(name)) = ?', [$oldTarget]);
            })->pluck('user_id')->toArray();

            if (! empty($oldUserIds)) {
                DriverVehicleAssignment::whereIn('user_id', $oldUserIds)
                    ->where('vehicle_id', $vehicle->vehicle_id)
                    ->where('source', 'auto')
                    ->delete();
            }
        }

        if ($assignedTo === '' && $department === '') {
            return;
        }

        // Find users whose department or name matches assigned_to or department
        $matchingUserIds = User::where('role', 'driver')->where(function ($q) use ($newTarget, $newDeptTarget) {
            if ($newTarget !== '') {
                $q->whereRaw('LOWER(TRIM(department)) = ?', [$newTarget])
                  ->orWhereRaw('LOWER(TRIM(name)) = ?', [$newTarget]);
            }
            if ($newDeptTarget !== '') {
                $q->orWhereRaw('LOWER(TRIM(department)) = ?', [$newDeptTarget])
                  ->orWhereRaw('LOWER(TRIM(name)) = ?', [$newDeptTarget]);
            }
        })->pluck('user_id')->toArray();

        foreach ($matchingUserIds as $userId) {
            if (self::wasManuallyUnassigned($userId, $vehicle->vehicle_id)) {
                continue;
            }
            DriverVehicleAssignment::firstOrCreate([
                'user_id'    => $userId,
                'vehicle_id' => $vehicle->vehicle_id,
            ], ['source' => 'auto']);
        }
    }

    /**
     * Sync assignments for a specific user based on their department and name.
     * Assigns existing vehicles whose assigned_to or department matches the user's department or name.
     */
    public static function syncAssignmentsForUser(User $user): void
    {
        if ($user->role !== 'driver') {
            return;
        }

        $userDept = trim((string) $user->department);
        $userName = trim((string) $user->name);

        if ($userDept === '' && $userName === '') {
            return;
        }

        $deptLower = strtolower($userDept);
        $nameLower = strtolower($userName);

        $matchingVehicleIds = Vehicle::where(function ($q) use ($deptLower, $nameLower) {
            if ($deptLower !== '') {
                $q->whereRaw('LOWER(TRIM(assigned_to)) = ?', [$deptLower])
                  ->orWhereRaw('LOWER(TRIM(department)) = ?', [$deptLower]);
            }
            if ($nameLower !== '') {
                $q->orWhereRaw('LOWER(TRIM(assigned_to)) = ?', [$nameLower])
                  ->orWhereRaw('LOWER(TRIM(department)) = ?', [$nameLower]);
            }
        })->pluck('vehicle_id')->toArray();

        foreach ($matchingVehicleIds as $vehicleId) {
            if (self::wasManuallyUnassigned($user->user_id, $vehicleId)) {
                continue;
            }
            DriverVehicleAssignment::firstOrCreate([
                'user_id'    => $user->user_id,
                'vehicle_id' => $vehicleId,
            ], ['source' => 'auto']);
        }
    }

    private static function wasManuallyUnassigned(int $userId, int $vehicleId): bool
    {
        return DB::table('driver_vehicle_unassignments')
            ->where('user_id', $userId)
            ->where('vehicle_id', $vehicleId)
            ->exists();
    }
}
