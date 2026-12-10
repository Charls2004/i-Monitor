<?php

namespace Tests\Unit;

use App\Exports\MaintenanceLogsExport;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Excel as ExcelWriter;
use Maatwebsite\Excel\Facades\Excel;
use Maatwebsite\Excel\Events\AfterSheet;
use Maatwebsite\Excel\Sheet;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use Tests\TestCase;

class MaintenanceLogsExportTest extends TestCase
{
    public function test_it_builds_the_required_multi_item_maintenance_log_workbook(): void
    {
        $rows = new Collection([
            $this->row('MRF-0010', 'PAID', 'Brake pads', 100, null),
            $this->row('', 'PAID', 'Brake fluid', 50, null),
            $this->row('', 'PAID', 'Labor', 150, 300),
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

        $export = new MaintenanceLogsExport($rows, 'YEAR 2026', Carbon::parse('2026-11-22'));
        $spreadsheet = new Spreadsheet;
        $export->registerEvents()[AfterSheet::class](new AfterSheet(new Sheet($spreadsheet->getActiveSheet()), $export));
        $sheet = $spreadsheet->getActiveSheet();

        $this->assertSame('SEVERITY', $sheet->getCell('B4')->getValue());
        $this->assertSame('MEDIUM', $sheet->getCell('B5')->getValue());
        $this->assertSame('MRF-0010', $sheet->getCell('A5')->getValue());
        $this->assertNull($sheet->getCell('A6')->getValue());
        $this->assertNull($sheet->getCell('A7')->getValue());
        $this->assertSame('MRF-0011', $sheet->getCell('A8')->getValue());
        $this->assertSame(300.0, $sheet->getCell('H9')->getCalculatedValue());
        $this->assertSame(300.0, $sheet->getCell('I9')->getCalculatedValue());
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
            'severity' => 'MEDIUM',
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
