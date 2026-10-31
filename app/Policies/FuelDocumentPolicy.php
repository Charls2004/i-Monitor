<?php

namespace App\Policies;

use App\Models\FuelDocument;
use App\Models\User;

class FuelDocumentPolicy
{
    public function view(User $user, FuelDocument $fuelDocument): bool
    {
        if ($user->hasRole('admin')) {
            return true;
        }

        if ($user->hasRole('driver')) {
            return (int) $fuelDocument->user_id === (int) $user->user_id;
        }

        if ($user->hasRole('department_head')) {
            $fuelDocument->loadMissing('vehicle');

            return $fuelDocument->vehicle
                && filled($user->department)
                && $fuelDocument->vehicle->department === $user->department;
        }

        if ($user->hasRole('fuel_staff')) {
            return $user->managedFuelAssets()
                ->where('vehicles.vehicle_id', $fuelDocument->vehicle_id)
                ->exists();
        }

        return false;
    }

    public function download(User $user, FuelDocument $fuelDocument): bool
    {
        return $this->view($user, $fuelDocument);
    }
}
