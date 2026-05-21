<?php

namespace App\Exports;

use App\Models\Maintenance;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithTitle;

class MaintenanceInspectionSheetExport implements FromCollection, WithTitle
{
    public function __construct(
        private readonly Maintenance $maintenance,
        private readonly string $reportKey,
        private readonly string $reportLabel,
    ) {
    }

    public function collection(): Collection
    {
        $vehicle = $this->maintenance->vehicle;
        $rows = collect([
            ['Field', 'Value'],
            ['Report Type', $this->reportLabel],
            ['Plate Number', $vehicle?->plate_number ?? '—'],
            ['Vehicle Type', $vehicle ? ucfirst(str_replace('_', ' ', $vehicle->vehicle_type)) : '—'],
            ['Classification / Model', $vehicle?->classification_model ?? '—'],
            ['Assigned To', $vehicle?->assigned_to ?? '—'],
            ['Service Date', $this->maintenance->maintenance_date?->format('M d, Y') ?? '—'],
            ['Description', $this->maintenance->description],
            ['Total Cost (PHP)', number_format((float) $this->maintenance->total_cost, 2)],
            ['Payment Status', $this->maintenance->is_paid ? 'Paid' : 'Unpaid'],
            ['Work Status', $this->maintenance->is_done ? 'Done' : 'In progress'],
        ]);

        if ($this->maintenance->parts->isNotEmpty()) {
            $rows->push(['', '']);
            $rows->push(['Part Name', 'Quantity', 'Unit Cost (PHP)', 'Line Total (PHP)']);
            foreach ($this->maintenance->parts as $part) {
                $qty = (int) $part->quantity;
                $cost = (float) $part->cost;
                $rows->push([
                    $part->part_name,
                    $qty,
                    number_format($cost, 2),
                    number_format($qty * $cost, 2),
                ]);
            }
        }

        return $rows;
    }

    public function title(): string
    {
        return ReportConfig::maintenanceSheetTitle($this->reportKey);
    }
}
