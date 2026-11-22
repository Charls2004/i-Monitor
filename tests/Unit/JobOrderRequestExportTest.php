<?php

namespace Tests\Unit;

use App\Exports\JobOrderRequestExport;
use App\Models\DefectItem;
use App\Models\DefectReport;
use App\Models\User;
use App\Models\Vehicle;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Excel as ExcelWriter;
use Maatwebsite\Excel\Facades\Excel;
use PhpOffice\PhpSpreadsheet\Shared\Date;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Worksheet\PageSetup;
use ReflectionMethod;
use Tests\TestCase;

class JobOrderRequestExportTest extends TestCase
{
    public function test_it_builds_the_job_order_layout_and_preserves_blank_costs(): void
    {
        $defect = $this->makeDefect(collect([
            new DefectItem([
                'quantity' => 2,
                'unit' => 'pc',
                'particulars' => 'Front tire 185/65 R15',
                'estimated_cost' => null,
                'remarks' => 'Replacement',
            ]),
        ]));

        $spreadsheet = $this->loadExport($defect);
        $sheet = $spreadsheet->getSheetByName('Job Order Request');

        $this->assertNotNull($sheet);
        $this->assertSame('Republic of the Philippines', $sheet->getCell('A1')->getValue());
        $this->assertSame(
            'JOB ORDER REQUEST FOR THE REPAIR AND MAINTENANCE OF',
            $sheet->getCell('A5')->getValue()
        );
        $this->assertSame('EQUIPMENT, VEHICLES AND BUILDING OF THE LGU', $sheet->getCell('A6')->getValue());
        $this->assertSame('HR', $sheet->getCell('C8')->getValue());
        $this->assertSame('VEHICLE/PLATE', $sheet->getCell('A9')->getValue());
        $this->assertSame('1101-00000679267', $sheet->getCell('C9')->getValue());
        $this->assertSame('October 16, 2026', Date::excelToDateTimeObject($sheet->getCell('E8')->getValue())->format('F j, Y'));
        $this->assertSame('DATE', $sheet->getCell('E9')->getValue());
        $this->assertSame(Border::BORDER_NONE, $sheet->getStyle('E8')->getBorders()->getTop()->getBorderStyle());
        $this->assertSame(Border::BORDER_NONE, $sheet->getStyle('E8')->getBorders()->getLeft()->getBorderStyle());
        $this->assertSame(Border::BORDER_THIN, $sheet->getStyle('E8')->getBorders()->getRight()->getBorderStyle());
        $this->assertSame(Border::BORDER_THIN, $sheet->getStyle('E9')->getBorders()->getTop()->getBorderStyle());
        $this->assertSame(Border::BORDER_NONE, $sheet->getStyle('E9')->getBorders()->getBottom()->getBorderStyle());
        $this->assertSame(Border::BORDER_NONE, $sheet->getStyle('E9')->getBorders()->getLeft()->getBorderStyle());
        $this->assertSame(Border::BORDER_THIN, $sheet->getStyle('E9')->getBorders()->getRight()->getBorderStyle());
        $this->assertFalse($sheet->getStyle('A8')->getFont()->getBold());
        $this->assertFalse($sheet->getStyle('A9')->getFont()->getBold());
        $this->assertFalse($sheet->getStyle('E9')->getFont()->getBold());
        $this->assertSame(Border::BORDER_NONE, $sheet->getStyle('D8')->getBorders()->getBottom()->getBorderStyle());
        $this->assertSame(Border::BORDER_NONE, $sheet->getStyle('D9')->getBorders()->getBottom()->getBorderStyle());
        $this->assertSame(2, $sheet->getCell('A12')->getValue());
        $this->assertSame('pc', $sheet->getCell('B12')->getValue());
        $this->assertSame('Front tire 185/65 R15', $sheet->getCell('C12')->getValue());
        $this->assertNull($sheet->getCell('D12')->getValue());
        $this->assertSame('Replacement', $sheet->getCell('E12')->getValue());
        $this->assertSame('JUAN DELA CRUZ', $sheet->getCell('A27')->getValue());
        $this->assertSame('DRIVER', $sheet->getCell('A28')->getValue());
        $this->assertSame('MARIA SANTOS', $sheet->getCell('D27')->getValue());
        $this->assertSame('MGDH I-GSO', $sheet->getCell('D28')->getValue());
        $this->assertSame('A1:E29', $sheet->getPageSetup()->getPrintArea());
        $this->assertSame('RECOMMENDATION:', $sheet->getCell('A20')->getValue());
        $this->assertSame(
            'I recommend for the immediate replacement of the above listed spare parts of',
            $sheet->getCell('A21')->getValue()
        );
        $this->assertSame('assets to have worn-out due to fair wear and tear.', $sheet->getCell('A22')->getValue());
        $this->assertFalse($sheet->getStyle('A20')->getFont()->getBold());
        $this->assertTrue($sheet->getStyle('A27')->getFont()->getBold());
        $this->assertSame(Border::BORDER_THIN, $sheet->getStyle('A1')->getBorders()->getTop()->getBorderStyle());
        $this->assertSame(Border::BORDER_THIN, $sheet->getStyle('A1')->getBorders()->getLeft()->getBorderStyle());
        $this->assertSame(Border::BORDER_THIN, $sheet->getStyle('E29')->getBorders()->getRight()->getBorderStyle());
        $this->assertSame(Border::BORDER_THIN, $sheet->getStyle('A29')->getBorders()->getBottom()->getBorderStyle());
        $this->assertSame(PageSetup::ORIENTATION_PORTRAIT, $sheet->getPageSetup()->getOrientation());
        $this->assertSame(PageSetup::PAPERSIZE_A4, $sheet->getPageSetup()->getPaperSize());
        $this->assertSame(1, $sheet->getPageSetup()->getFitToWidth());
        $this->assertSame(0, $sheet->getPageSetup()->getFitToHeight());
        $this->assertFalse($sheet->getProtection()->getSheet());
        $this->assertSame('#,##0.00', $sheet->getStyle('D12')->getNumberFormat()->getFormatCode());
    }

    public function test_it_adds_item_rows_and_moves_the_lower_blocks_for_twenty_items(): void
    {
        $items = collect(range(1, 20))->map(function (int $index): DefectItem {
            return new DefectItem([
                'quantity' => $index,
                'unit' => $index === 20 ? 'bundle' : 'pc',
                'particulars' => $index === 20
                    ? str_repeat('Long replacement part description ', 8)
                    : "Part {$index}",
                'estimated_cost' => $index === 20 ? '1234.50' : null,
                'remarks' => "Remark {$index}",
            ]);
        });

        $defect = $this->makeDefect($items);
        $defect->additional_notes = 'Install the listed parts after inspection.';

        $spreadsheet = $this->loadExport($defect);
        $sheet = $spreadsheet->getSheetByName('Job Order Request');

        $this->assertNotNull($sheet);
        $this->assertSame(20, $sheet->getCell('A31')->getValue());
        $this->assertSame('bundle', $sheet->getCell('B31')->getValue());
        $this->assertSame(1234.5, $sheet->getCell('D31')->getValue());
        $this->assertGreaterThan(16, $sheet->getRowDimension(31)->getRowHeight());
        $this->assertSame('RECOMMENDATION:', $sheet->getCell('A32')->getValue());
        $this->assertNull($sheet->getCell('A35')->getValue());
        $this->assertSame('Recommended by:', $sheet->getCell('D37')->getValue());
        $this->assertSame('JUAN DELA CRUZ', $sheet->getCell('A39')->getValue());
        $this->assertSame('DRIVER', $sheet->getCell('A40')->getValue());
        $this->assertSame('MARIA SANTOS', $sheet->getCell('D39')->getValue());
        $this->assertSame('MGDH I-GSO', $sheet->getCell('D40')->getValue());
        $this->assertSame('A1:E41', $sheet->getPageSetup()->getPrintArea());
        $this->assertSame(Border::BORDER_THIN, $sheet->getStyle('A41')->getBorders()->getBottom()->getBorderStyle());
        $this->assertContains('A35:E36', array_values($sheet->getMergeCells()));
    }

    public function test_it_excludes_defect_descriptions_and_notes_but_identifies_the_vehicle(): void
    {
        $defect = $this->makeDefect(collect());
        $defect->description = 'Test update by DH';
        $defect->additional_notes = 'Additional inspection note';

        $spreadsheet = $this->loadExport($defect);
        $sheet = $spreadsheet->getSheetByName('Job Order Request');

        $this->assertNotNull($sheet);
        $this->assertSame('VEHICLE/PLATE', $sheet->getCell('A9')->getValue());
        $this->assertSame('1101-00000679267', $sheet->getCell('C9')->getValue());
        $this->assertNull($sheet->getCell('A23')->getValue());
        $exportedText = json_encode($sheet->toArray());
        $this->assertStringNotContainsString('Test update by DH', $exportedText);
        $this->assertStringNotContainsString('Additional inspection note', $exportedText);
    }

    public function test_revised_request_does_not_print_an_internal_revision_notice(): void
    {
        $defect = $this->makeDefect(collect());
        $defect->resubmitted_at = Carbon::parse('2026-11-12 09:00:00');

        $sheet = $this->loadExport($defect)->getSheetByName('Job Order Request');

        $this->assertNull($sheet->getCell('A4')->getValue());
        $this->assertEquals(6, $sheet->getRowDimension(4)->getRowHeight());
    }

    public function test_it_serializes_as_an_xlsx_file(): void
    {
        $contents = Excel::raw(
            new JobOrderRequestExport($this->makeDefect(collect())),
            ExcelWriter::XLSX
        );

        $this->assertStringStartsWith("PK\x03\x04", $contents);
    }

    /** @param Collection<int, DefectItem> $items */
    private function makeDefect(Collection $items): DefectReport
    {
        $driver = new User(['name' => 'Juan Dela Cruz']);
        $driver->setAttribute('user_id', 10);

        $maintenanceStaff = new User(['name' => 'Maria Santos', 'role' => 'staff2']);
        $maintenanceStaff->setAttribute('user_id', 11);

        $vehicle = new Vehicle([
            'plate_number' => '1101-00000679267',
            'classification_model' => 'Bajaj L5',
            'vehicle_type' => 'motorcycle',
        ]);
        $vehicle->setAttribute('vehicle_id', 20);

        $defect = new DefectReport([
            'description' => 'Replace worn front tire',
            'additional_notes' => null,
            'defect_date' => Carbon::parse('2026-10-16'),
            'department' => 'HR',
            'status' => 'awaiting_signature',
        ]);
        $defect->setAttribute('defect_report_id', 4);
        $defect->setRelation('vehicle', $vehicle);
        $defect->setRelation('reporter', $driver);
        $defect->setRelation('creator', null);
        $defect->setRelation('confirmedBy', $maintenanceStaff);

        foreach ($items as $index => $item) {
            $item->setAttribute('defect_item_id', $index + 1);
        }
        $defect->setRelation('items', $items);

        return $defect;
    }

    private function loadExport(DefectReport $defect): Spreadsheet
    {
        $spreadsheet = new Spreadsheet;
        $export = new JobOrderRequestExport($defect);
        $buildSheet = new ReflectionMethod($export, 'buildSheet');
        $buildSheet->invoke($export, $spreadsheet->getActiveSheet());

        return $spreadsheet;
    }
}
