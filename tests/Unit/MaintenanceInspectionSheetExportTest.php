<?php

namespace Tests\Unit;

use App\Exports\MaintenanceInspectionSheetExport;
use App\Models\Maintenance;
use App\Models\MaintenancePart;
use App\Models\Vehicle;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Excel as ExcelWriter;
use Maatwebsite\Excel\Facades\Excel;
use PhpOffice\PhpSpreadsheet\Shared\Date;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Font;
use PhpOffice\PhpSpreadsheet\Worksheet\PageSetup;
use ReflectionMethod;
use Tests\TestCase;

class MaintenanceInspectionSheetExportTest extends TestCase
{
    public function test_it_builds_the_pre_inspection_form_from_confirmed_payment_parts(): void
    {
        $export = new MaintenanceInspectionSheetExport(
            $this->makeMaintenance(),
            'pre_inspection',
            'Pre-Maintenance',
        );
        $spreadsheet = new Spreadsheet;
        $buildSheet = new ReflectionMethod($export, 'buildPreInspectionSheet');
        $buildSheet->invoke($export, $spreadsheet->getActiveSheet());
        $sheet = $spreadsheet->getActiveSheet();

        $this->assertSame('MANAGEMENT PRE-INSPECTION REPORT', $sheet->getCell('A7')->getValue());
        $this->assertSame(Font::UNDERLINE_SINGLE, $sheet->getStyle('A7')->getFont()->getUnderline());
        $finding = $sheet->getCell('A10')->getValue();
        $this->assertStringContainsString('Finding: The mechanic assigned', $finding->getPlainText());
        $this->assertSame('Arial', $finding->getRichTextElements()[1]->getFont()->getName());
        $this->assertSame('Pickup Toyota Plate# PTV 3', $sheet->getCell('D8')->getValue());
        $this->assertSame('MODEL/MAKE/TYPE', $sheet->getCell('A9')->getValue());
        $this->assertSame('Toyota / Hilux / Pickup', $sheet->getCell('D9')->getValue());
        $this->assertContains('D8:J8', array_values($sheet->getMergeCells()));
        $this->assertContains('D9:J9', array_values($sheet->getMergeCells()));
        $this->assertSame('October 19, 2026', Date::excelToDateTimeObject($sheet->getCell('J7')->getValue())->format('F j, Y'));
        $this->assertSame('4pcs Tires, 195R15, GT', $sheet->getCell('A15')->getValue());
        $this->assertCount(1, $sheet->getDrawingCollection());
        $this->assertSame('A1:J42', $sheet->getPageSetup()->getPrintArea());
        $this->assertSame(PageSetup::ORIENTATION_PORTRAIT, $sheet->getPageSetup()->getOrientation());
        $this->assertSame(PageSetup::PAPERSIZE_LETTER, $sheet->getPageSetup()->getPaperSize());
    }

    public function test_it_serializes_the_inspection_forms_as_xlsx(): void
    {
        foreach ([
            ['pre_inspection', 'Pre-Maintenance'],
            ['post_inspection', 'Post-Maintenance'],
            ['waste_material', 'Waste Material'],
            ['equipment_ledger', 'Equipment Ledger'],
        ] as [$reportKey, $reportLabel]) {
            $contents = Excel::raw(
                new MaintenanceInspectionSheetExport(
                    $this->makeMaintenance($reportKey === 'post_inspection'),
                    $reportKey,
                    $reportLabel,
                ),
                ExcelWriter::XLSX,
            );

            $this->assertStringStartsWith("PK\x03\x04", $contents);
        }
    }

    public function test_it_builds_the_equipment_ledger_from_confirmed_payment_parts(): void
    {
        $export = new MaintenanceInspectionSheetExport(
            $this->makeMaintenance(),
            'equipment_ledger',
            'Equipment Ledger',
        );
        $spreadsheet = new Spreadsheet;
        $buildSheet = new ReflectionMethod($export, 'buildEquipmentLedgerSheet');
        $buildSheet->invoke($export, $spreadsheet->getActiveSheet());
        $sheet = $spreadsheet->getActiveSheet();

        $this->assertSame('EQUIPMENT LEDGER', $sheet->getCell('A5')->getValue());
        $this->assertSame('LGU Vehicles', $sheet->getCell('C8')->getValue());
        $this->assertTrue($sheet->getStyle('C8')->getFont()->getBold());
        $this->assertSame(Font::UNDERLINE_SINGLE, $sheet->getStyle('C8')->getFont()->getUnderline());
        $this->assertSame("Plate NO.\nPickup", $sheet->getCell('G8')->getValue());
        $this->assertNull($sheet->getCell('A11')->getValue());
        $this->assertNull($sheet->getCell('B11')->getValue());
        $this->assertNull($sheet->getCell('C11')->getValue());
        $this->assertSame(5000.0, $sheet->getCell('D11')->getValue());
        $this->assertSame(4, $sheet->getCell('E11')->getValue());
        $this->assertSame('Tires, 195R15, GT', $sheet->getCell('F11')->getValue());
        $this->assertSame(20000.0, $sheet->getCell('H11')->getValue());
        $this->assertSame('Total', $sheet->getCell('A29')->getValue());
        $this->assertSame(20000.0, $sheet->getCell('H29')->getValue());
        $this->assertSame('#,##0.00', $sheet->getStyle('D11')->getNumberFormat()->getFormatCode());
        $this->assertSame('#,##0.00', $sheet->getStyle('H29')->getNumberFormat()->getFormatCode());
        $this->assertSame(Font::UNDERLINE_SINGLE, $sheet->getStyle('A31')->getFont()->getUnderline());
        $this->assertSame(Border::BORDER_NONE, $sheet->getStyle('A31')->getBorders()->getBottom()->getBorderStyle());
        $this->assertSame('A1:H33', $sheet->getPageSetup()->getPrintArea());
        $this->assertSame(PageSetup::ORIENTATION_PORTRAIT, $sheet->getPageSetup()->getOrientation());
        $this->assertSame(PageSetup::PAPERSIZE_LETTER, $sheet->getPageSetup()->getPaperSize());
    }

    public function test_it_builds_the_waste_material_form_from_confirmed_payment_parts(): void
    {
        $export = new MaintenanceInspectionSheetExport(
            $this->makeMaintenance(),
            'waste_material',
            'Waste Material',
        );
        $spreadsheet = new Spreadsheet;
        $buildSheet = new ReflectionMethod($export, 'buildWasteMaterialSheet');
        $buildSheet->invoke($export, $spreadsheet->getActiveSheet());
        $sheet = $spreadsheet->getActiveSheet();

        $this->assertSame('REPORT OF WASTE MATERIALS', $sheet->getCell('A4')->getValue());
        $this->assertSame('October 19, 2026', Date::excelToDateTimeObject($sheet->getCell('G6')->getValue())->format('F j, Y'));
        $this->assertSame('1', $sheet->getCell('A9')->getValue());
        $this->assertSame(4, $sheet->getCell('B9')->getValue());
        $this->assertSame('pcs', $sheet->getCell('C9')->getValue());
        $this->assertSame('Tires, 195R15, GT', $sheet->getCell('D9')->getValue());
        $this->assertSame(20000.0, $sheet->getCell('H9')->getValue());
        $this->assertSame('#,##0.00', $sheet->getStyle('H9')->getNumberFormat()->getFormatCode());
        $this->assertSame('CERTIFICATE OF INSPECTION', $sheet->getCell('A23')->getValue());
        $this->assertSame('Item', $sheet->getCell('B29')->getValue());
        $this->assertSame('x', $sheet->getCell('C29')->getValue());
        $this->assertSame('Transferred without cost to', $sheet->getCell('E29')->getValue());
        $this->assertSame(Border::BORDER_THIN, $sheet->getStyle('C29')->getBorders()->getBottom()->getBorderStyle());
        $this->assertSame(Border::BORDER_NONE, $sheet->getStyle('E29')->getBorders()->getBottom()->getBorderStyle());
        $this->assertSame('A1:H36', $sheet->getPageSetup()->getPrintArea());
        $this->assertSame(PageSetup::ORIENTATION_PORTRAIT, $sheet->getPageSetup()->getOrientation());
        $this->assertSame(PageSetup::PAPERSIZE_LETTER, $sheet->getPageSetup()->getPaperSize());
    }

    public function test_it_builds_the_post_inspection_form_from_confirmed_payment_parts(): void
    {
        $export = new MaintenanceInspectionSheetExport(
            $this->makeMaintenance(true),
            'post_inspection',
            'Post-Maintenance',
        );
        $spreadsheet = new Spreadsheet;
        $buildSheet = new ReflectionMethod($export, 'buildPostInspectionSheet');
        $buildSheet->invoke($export, $spreadsheet->getActiveSheet());
        $sheet = $spreadsheet->getActiveSheet();

        $this->assertSame('MANAGEMENT POST-INSPECTION REPORT', $sheet->getCell('A8')->getValue());
        $this->assertSame(Font::UNDERLINE_SINGLE, $sheet->getStyle('A8')->getFont()->getUnderline());
        $finding = $sheet->getCell('A12')->getValue();
        $this->assertStringContainsString('Finding: The motorpool mechanic assigned', $finding->getPlainText());
        $this->assertSame('Arial', $finding->getRichTextElements()[0]->getFont()->getName());
        $this->assertSame('Arial', $finding->getRichTextElements()[1]->getFont()->getName());
        $this->assertSame('Spareparts/parts that have been restored/reinstated/replace/changed:', $sheet->getCell('A16')->getValue());
        $this->assertSame('Pickup Toyota Plate# PTV 3', $sheet->getCell('D9')->getValue());
        $this->assertSame('Toyota / Hilux / Pickup', $sheet->getCell('D10')->getValue());
        $this->assertSame('1 pc Battery', $sheet->getCell('A18')->getValue());
        $this->assertSame('2 pcs Front Bearing', $sheet->getCell('A19')->getValue());
        $this->assertSame(Border::BORDER_NONE, $sheet->getStyle('A39')->getBorders()->getBottom()->getBorderStyle());
        $this->assertCount(1, $sheet->getDrawingCollection());
        $this->assertSame('A1:J42', $sheet->getPageSetup()->getPrintArea());
        $this->assertSame(PageSetup::ORIENTATION_PORTRAIT, $sheet->getPageSetup()->getOrientation());
        $this->assertSame(PageSetup::PAPERSIZE_LETTER, $sheet->getPageSetup()->getPaperSize());
    }

    private function makeMaintenance(bool $postInspection = false): Maintenance
    {
        $vehicle = new Vehicle([
            'plate_number' => 'PTV 3',
            'brand' => 'Toyota',
            'model' => 'Hilux',
            'classification_model' => 'Toyota',
            'specific_vehicle_type' => 'Pickup',
            'vehicle_type' => 'four_wheels',
        ]);
        $vehicle->setAttribute('vehicle_id', 3);

        $parts = $postInspection
            ? collect([
                new MaintenancePart([
                    'part_name' => 'Battery',
                    'quantity' => 1,
                    'cost' => 8000,
                ]),
                new MaintenancePart([
                    'part_name' => 'Front Bearing',
                    'quantity' => 2,
                    'cost' => 12000,
                ]),
            ])
            : collect([
                new MaintenancePart([
                    'part_name' => 'Tires, 195R15, GT',
                    'quantity' => 4,
                    'cost' => 20000,
                ]),
            ]);
        foreach ($parts as $index => $part) {
            $part->setAttribute('part_id', $index + 1);
        }

        $maintenance = new Maintenance([
            'description' => 'Replace worn tires',
            'maintenance_date' => Carbon::parse('2026-10-19'),
            'total_cost' => 20000,
            'is_done' => true,
            'is_paid' => true,
        ]);
        $maintenance->setAttribute('maintenance_id', 10);
        $maintenance->setRelation('vehicle', $vehicle);
        $maintenance->setRelation('parts', new Collection($parts));

        return $maintenance;
    }
}
