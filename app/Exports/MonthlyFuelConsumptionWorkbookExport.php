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
        ];
    }
}
