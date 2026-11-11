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
            'JOB ORDER REQUEST FOR THE REPAIR AND MAINTENANCE OF EQUIPMENT, VEHICLES AND BUILDING OF THE LGU',
            $sheet->getCell('A5')->getValue()
        );
        $this->assertNull($sheet->getCell('C7')->getValue());
        $this->assertNull($sheet->getCell('C8')->getValue());
        $this->assertSame('October 16, 2026', Date::excelToDateTimeObject($sheet->getCell('E8')->getValue())->format('F j, Y'));
        $this->assertSame(2, $sheet->getCell('A11')->getValue());
        $this->assertSame('pc', $sheet->getCell('B11')->getValue());
        $this->assertSame('Front tire 185/65 R15', $sheet->getCell('C11')->getValue());
        $this->assertNull($sheet->getCell('D11')->getValue());
        $this->assertSame('Replacement', $sheet->getCell('E11')->getValue());
        $this->assertSame('JUAN DELA CRUZ', $sheet->getCell('B34')->getValue());
        $this->assertSame('DRIVER', $sheet->getCell('B35')->getValue());
        $this->assertNull($sheet->getCell('E34')->getValue());
        $this->assertNull($sheet->getCell('E35')->getValue());
        $this->assertSame('A1:E37', $sheet->getPageSetup()->getPrintArea());
        $this->assertSame(Border::BORDER_THIN, $sheet->getStyle('A1')->getBorders()->getTop()->getBorderStyle());
        $this->assertSame(Border::BORDER_THIN, $sheet->getStyle('A1')->getBorders()->getLeft()->getBorderStyle());
        $this->assertSame(Border::BORDER_THIN, $sheet->getStyle('E37')->getBorders()->getRight()->getBorderStyle());
        $this->assertSame(Border::BORDER_THIN, $sheet->getStyle('A37')->getBorders()->getBottom()->getBorderStyle());
        $this->assertSame(PageSetup::ORIENTATION_PORTRAIT, $sheet->getPageSetup()->getOrientation());
        $this->assertSame(PageSetup::PAPERSIZE_LETTER, $sheet->getPageSetup()->getPaperSize());
        $this->assertSame(1, $sheet->getPageSetup()->getFitToWidth());
        $this->assertSame(0, $sheet->getPageSetup()->getFitToHeight());
        $this->assertFalse($sheet->getProtection()->getSheet());
        $this->assertSame('#,##0.00', $sheet->getStyle('D11')->getNumberFormat()->getFormatCode());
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
        $this->assertSame(20, $sheet->getCell('A30')->getValue());
        $this->assertSame('bundle', $sheet->getCell('B30')->getValue());
        $this->assertSame(1234.5, $sheet->getCell('D30')->getValue());
        $this->assertGreaterThan(20, $sheet->getRowDimension(30)->getRowHeight());
        $this->assertSame('RECOMMENDATION:', $sheet->getCell('A32')->getValue());
        $this->assertSame('Install the listed parts after inspection.', $sheet->getCell('A35')->getValue());
        $this->assertSame('Approved by:', $sheet->getCell('E38')->getValue());
        $this->assertSame('JUAN DELA CRUZ', $sheet->getCell('B40')->getValue());
        $this->assertNull($sheet->getCell('E40')->getValue());
        $this->assertNull($sheet->getCell('E41')->getValue());
        $this->assertSame('A1:E43', $sheet->getPageSetup()->getPrintArea());
        $this->assertSame(Border::BORDER_THIN, $sheet->getStyle('A43')->getBorders()->getBottom()->getBorderStyle());
        $this->assertContains('A35:E36', array_values($sheet->getMergeCells()));
    }

    public function test_it_keeps_description_kind_blank_even_when_the_request_has_a_description(): void
    {
        $defect = $this->makeDefect(collect());
        $defect->description = 'Test update by DH';

        $spreadsheet = $this->loadExport($defect);
        $sheet = $spreadsheet->getSheetByName('Job Order Request');

        $this->assertNotNull($sheet);
        $this->assertNull($sheet->getCell('C8')->getValue());
    }

    public function test_revised_request_prints_a_new_signature_copy_notice(): void
    {
        $defect = $this->makeDefect(collect());
        $defect->resubmitted_at = Carbon::parse('2026-11-12 09:00:00');

        $sheet = $this->loadExport($defect)->getSheetByName('Job Order Request');

        $this->assertSame('Edited after decline: print a new copy for signature', $sheet->getCell('A4')->getValue());
        $this->assertEquals(20, $sheet->getRowDimension(4)->getRowHeight());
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
            'status' => 'awaiting_signature',
        ]);
        $defect->setAttribute('defect_report_id', 4);
        $defect->setRelation('vehicle', $vehicle);
        $defect->setRelation('reporter', $driver);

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
