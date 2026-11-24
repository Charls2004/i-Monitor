<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\DefectReport;
use App\Models\Maintenance;

class DefectMaintenanceService
{
    public function __construct(private readonly MaintenanceRepairRemarkService $repairRemarks) {}

    // The caller keeps this transition in the report's transaction.
    public function start(DefectReport $defect, ?int $approvedBy): void
    {
        $description = trim((string) $defect->description);

        if ($description === '') {
            $description = $defect->items()
                ->orderBy('defect_item_id')
                ->pluck('particulars')
                ->map(fn ($particular) => trim((string) $particular))
                ->filter()
                ->implode(', ');
        }

        $maintenance = Maintenance::firstOrCreate(
            ['defect_report_id' => $defect->defect_report_id],
            [
                'vehicle_id' => $defect->vehicle_id,
                'requested_by' => $defect->reported_by,
                'description' => $description === '' ? "Maintenance request {$defect->ref_number}" : $description,
                'maintenance_date' => now(),
                'is_done' => false,
                'is_paid' => false,
            ],
        );

        if ($maintenance->wasRecentlyCreated) {
            $this->repairRemarks->add($maintenance, $approvedBy);
        }

        $defect->update([
            'status' => 'maintenance_created',
            'signed_confirmed_by' => $approvedBy,
            'signed_confirmed_at' => now(),
            'maintenance_id' => $maintenance->maintenance_id,
            'resubmitted_at' => null,
        ]);

        if ($maintenance->wasRecentlyCreated) {
            $vehicleIdentifier = $defect->vehicle?->vehicle_display_identifier ?? 'unknown vehicle';

            ActivityLog::create([
                'user_id' => $approvedBy,
                'action' => 'maintenance_created_from_defect',
                'description' => "Created maintenance #{$maintenance->maintenance_id} from defect request {$defect->ref_number} for vehicle {$vehicleIdentifier}.",
            ]);
        }
    }
}
