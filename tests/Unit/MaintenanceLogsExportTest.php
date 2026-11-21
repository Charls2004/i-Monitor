<?php

namespace Tests\Unit;

use App\Exports\MaintenanceLogsExport;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Excel as ExcelWriter;
use Maatwebsite\Excel\Facades\Excel;
use Tests\TestCase;

class MaintenanceLogsExportTest extends TestCase
{
    public function test_it_builds_the_required_multi_item_maintenance_log_workbook(): void
    {
        $rows = new Collection([
            $this->row('MRF-0010', 'PAID', 'Brake pads', 100, null),
            $this->row('MRF-0010', 'PAID', 'Brake fluid', 50, null),
            $this->row('MRF-0010', 'PAID', 'Labor', 150, 300),
            $this->row('MRF-0011', 'UNPAID', 'Tire', 0, 0, Carbon::parse('2026-11-21')),
        ]);

        $contents = Excel::raw(
            new MaintenanceLogsExport($rows, 'YEAR 2026', Carbon::parse('2026-11-22')),
            ExcelWriter::XLSX,
        );
        $this->assertStringStartsWith("PK\x03\x04", $contents);
        $this->assertSame('maintenance logs', (new MaintenanceLogsExport(
            $rows,
            'YEAR 2026',
            Carbon::parse('2026-11-22'),
        ))->title());
    }

    private function row(
        string $reference,
        string $status,
        string $description,
        float $itemCost,
        ?float $requestTotal,
        ?Carbon $date = null,
    ): array {
        return [
            'request_key' => $reference,
            'reference' => $reference,
            'type' => 'DEFECT',
            'plate_number' => 'TEST-001',
            'driver' => 'TEST DRIVER - HR',
            'description' => $description,
            'date' => $date ?? Carbon::parse('2026-11-20'),
            'status' => $status,
            'item_cost' => $itemCost,
            'request_total' => $requestTotal,
        ];
    }
}
