<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\Maintenance;
use App\Models\Vehicle;

class MaintenanceRepairRemarkService
{
    public function add(Maintenance $maintenance, ?int $actorId): void
    {
        $this->sync($maintenance, $actorId);
    }

    public function clearIfFinished(Maintenance $maintenance, ?int $actorId): void
    {
        $this->sync($maintenance, $actorId);
    }

    private function sync(Maintenance $maintenance, ?int $actorId): void
    {
        $vehicle = Vehicle::query()->whereKey($maintenance->vehicle_id)->lockForUpdate()->firstOrFail();
        $hasOpenRepair = Maintenance::query()
            ->where('vehicle_id', $maintenance->vehicle_id)
            ->where('is_paid', false)
            ->whereNull('repaired_at')
            ->whereNull('archived_at')
            ->exists();

        if ($hasOpenRepair && $vehicle->remarks !== 'To Repair') {
            $vehicle->update(['remarks' => 'To Repair']);
            $this->log('vehicle_marked_to_repair', 'Added To Repair', $maintenance, $actorId);
        } elseif (! $hasOpenRepair && $vehicle->remarks === 'To Repair') {
            $vehicle->update(['remarks' => null]);
            $this->log('vehicle_to_repair_cleared', 'Removed To Repair', $maintenance, $actorId);
        }
    }

    private function log(string $action, string $change, Maintenance $maintenance, ?int $actorId): void
    {
        ActivityLog::create([
            'user_id' => $actorId,
            'action' => $action,
            'description' => "{$change} remark for vehicle #{$maintenance->vehicle_id} from maintenance #{$maintenance->maintenance_id}.",
        ]);
    }
}
