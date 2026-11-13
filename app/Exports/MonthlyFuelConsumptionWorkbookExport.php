<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\WithMultipleSheets;

class MonthlyFuelConsumptionWorkbookExport implements WithMultipleSheets
{
    /** @param  array<string, mixed>  $report */
    public function __construct(private readonly array $report)
    {
    }

    public function sheets(): array
    {
        return [
            new MonthlyFuelConsumptionSheet($this->report, 'liters'),
            new MonthlyFuelConsumptionSheet($this->report, 'cost'),
            new FuelDepartmentSummarySheet('Cost by Charged To', $this->report['cost_by_charged_to'] ?? []),
            new FuelDepartmentSummarySheet('Requesting Dept Activity', $this->report['activity_by_requesting_department'] ?? []),
            new FuelDepartmentSummarySheet('Driver Lending', $this->report['driver_lending_by_home_department'] ?? []),
        ];
    }
}
