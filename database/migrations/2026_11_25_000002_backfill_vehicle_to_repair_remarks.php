<?php

use App\Models\ActivityLog;
use App\Models\Maintenance;
use App\Models\Vehicle;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

return new class extends Migration {
    public function up(): void
    {
        $added = 0;
        $removed = 0;

        Vehicle::query()->select(['vehicle_id', 'remarks'])->withExists(['openRepairs as has_open_repair'])
            ->chunkById(100, function ($vehicles) use (&$added, &$removed): void {
                foreach ($vehicles as $vehicle) {
                    if (($vehicle->has_open_repair && $vehicle->remarks === 'To Repair')
                        || (! $vehicle->has_open_repair && $vehicle->remarks !== 'To Repair')) {
                        continue;
                    }

                    $change = DB::transaction(function () use ($vehicle): ?string {
                        $locked = Vehicle::query()->whereKey($vehicle->vehicle_id)->lockForUpdate()->firstOrFail();
                        $openRepair = $locked->openRepairs()->orderBy('maintenance_id')->first();
                        if ($openRepair && $locked->remarks !== 'To Repair') {
                            $locked->update(['remarks' => 'To Repair']);
                            ActivityLog::create([
                                'user_id' => null,
                                'action' => 'vehicle_marked_to_repair',
                                'description' => "Backfilled To Repair remark for vehicle #{$locked->vehicle_id} from maintenance #{$openRepair->maintenance_id}.",
                            ]);
                            return 'added';
                        }
                        if (! $openRepair && $locked->remarks === 'To Repair') {
                            $lastMaintenanceId = Maintenance::query()->where('vehicle_id', $locked->vehicle_id)
                                ->latest('maintenance_id')->value('maintenance_id');
                            $locked->update(['remarks' => null]);
                            ActivityLog::create([
                                'user_id' => null,
                                'action' => 'vehicle_to_repair_cleared',
                                'description' => "Cleared stale To Repair remark for vehicle #{$locked->vehicle_id} during backfill; last maintenance #".($lastMaintenanceId ?? 'none').'.',
                            ]);
                            return 'removed';
                        }

                        return null;
                    });

                    if ($change === 'added') $added++;
                    if ($change === 'removed') $removed++;
                }
            });

        Log::info('Vehicle To Repair backfill completed', ['added' => $added, 'removed' => $removed]);
    }

    public function down(): void
    {
        // Preserve corrected vehicle remarks and audit history.
    }
};
