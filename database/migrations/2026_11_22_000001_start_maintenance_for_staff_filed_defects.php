<?php

use App\Models\DefectReport;
use App\Services\DefectMaintenanceService;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $pendingReports = DefectReport::query()
            ->where('status', 'awaiting_signature')
            ->whereIn('created_by_role', ['admin', 'staff2'])
            ->where('is_on_behalf', true)
            ->where('is_archived', false)
            ->whereNull('resubmitted_at')
            ->whereNull('maintenance_id');
        $defectMaintenance = app(DefectMaintenanceService::class);

        $pendingReports->eachById(function (DefectReport $report) use ($pendingReports, $defectMaintenance): void {
            DB::transaction(function () use ($pendingReports, $defectMaintenance, $report): void {
                $queuedReport = (clone $pendingReports)->lockForUpdate()->find($report->getKey());

                if ($queuedReport) {
                    $defectMaintenance->start($queuedReport, $queuedReport->creator?->user_id);
                }
            });
        });
    }

    public function down(): void
    {
        // Preserve maintenance records and subsequent work recorded against them.
    }
};
