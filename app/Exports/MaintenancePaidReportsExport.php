<?php

namespace App\Exports;

use App\Models\Maintenance;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;

class MaintenancePaidReportsExport implements WithMultipleSheets
{
    public function __construct(
        private readonly Maintenance $maintenance,
    ) {
        $this->maintenance->loadMissing(['vehicle', 'parts']);
    }

    public function sheets(): array
    {
        $sheets = [];

        foreach (ReportConfig::maintenanceInspectionTypes() as $key => $label) {
            $sheets[] = new MaintenanceInspectionSheetExport($this->maintenance, $key, $label);
        }

        return $sheets;
    }
}
