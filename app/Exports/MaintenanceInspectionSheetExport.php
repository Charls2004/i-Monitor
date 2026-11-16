<?php

namespace App\Exports;

use App\Models\Maintenance;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\RichText\RichText;
use PhpOffice\PhpSpreadsheet\Shared\Date;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Drawing;
use PhpOffice\PhpSpreadsheet\Worksheet\PageSetup;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class MaintenanceInspectionSheetExport implements FromCollection, WithEvents, WithTitle
{
    private const PRE_INSPECTION_MINIMUM_ITEM_ROWS = 17;

    private const POST_INSPECTION_MINIMUM_ITEM_ROWS = 12;

    private const WASTE_MATERIAL_MINIMUM_ITEM_ROWS = 11;

    private const EQUIPMENT_LEDGER_MINIMUM_ITEM_ROWS = 18;

    public function __construct(
        private readonly Maintenance $maintenance,
        private readonly string $reportKey,
        private readonly string $reportLabel,
    ) {
        $this->maintenance->loadMissing(['vehicle', 'parts']);
    }

    public function collection(): Collection
    {
        if (in_array($this->reportKey, ['pre_inspection', 'post_inspection', 'waste_material', 'equipment_ledger'], true)) {
            return collect([[]]);
        }

        $vehicle = $this->maintenance->vehicle;
        $rows = collect([
            ['Field', 'Value'],
            ['Report Type', $this->reportLabel],
            ['Vehicle Identifier', $vehicle?->vehicle_display_identifier ?? '—'],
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

    public function registerEvents(): array
    {
        if (! in_array($this->reportKey, ['pre_inspection', 'post_inspection', 'waste_material', 'equipment_ledger'], true)) {
            return [];
        }

        return [
            AfterSheet::class => function (AfterSheet $event): void {
                if ($this->reportKey === 'pre_inspection') {
                    $this->buildPreInspectionSheet($event->sheet->getDelegate());

                    return;
                }

                if ($this->reportKey === 'post_inspection') {
                    $this->buildPostInspectionSheet($event->sheet->getDelegate());

                    return;
                }

                if ($this->reportKey === 'waste_material') {
                    $this->buildWasteMaterialSheet($event->sheet->getDelegate());

                    return;
                }

                $this->buildEquipmentLedgerSheet($event->sheet->getDelegate());
            },
        ];
    }

    public function title(): string
    {
        return ReportConfig::maintenanceSheetTitle($this->reportKey);
    }

    private function buildPreInspectionSheet(Worksheet $sheet): void
    {
        $parts = $this->maintenance->parts->sortBy('part_id')->values();
        $itemRowCount = max(self::PRE_INSPECTION_MINIMUM_ITEM_ROWS, $parts->count());
        $rowOffset = $itemRowCount - self::PRE_INSPECTION_MINIMUM_ITEM_ROWS;
        $itemStartRow = 15;
        $itemEndRow = $itemStartRow + $itemRowCount - 1;
        $recommendationStartRow = 33 + $rowOffset;
        $recommendationEndRow = 34 + $rowOffset;
        $certificationStartRow = 35 + $rowOffset;
        $certificationEndRow = 36 + $rowOffset;
        $preparedLabelRow = 38 + $rowOffset;
        $signatureRow = 40 + $rowOffset;
        $positionRow = 41 + $rowOffset;
        $formBottomRow = 42 + $rowOffset;

        $sheet->setTitle($this->title());
        $sheet->setShowGridlines(false);
        $sheet->getParent()->getDefaultStyle()->getFont()->setName('Arial')->setSize(9);

        foreach (range('A', 'J') as $column) {
            $sheet->getColumnDimension($column)->setWidth(9.2);
        }

        $sheet->getColumnDimension('A')->setWidth(10);
        $sheet->getColumnDimension('J')->setWidth(10);

        foreach ([1, 2, 3, 4] as $row) {
            $sheet->mergeCells("C{$row}:H{$row}");
        }
        $sheet->mergeCells('A6:J6');
        $sheet->mergeCells('A7:H7');
        $sheet->mergeCells('A8:C8');
        $sheet->mergeCells('D8:J8');
        $sheet->mergeCells('A9:C9');
        $sheet->mergeCells('D9:J9');
        $sheet->mergeCells('A10:J13');

        for ($row = $itemStartRow; $row <= $itemEndRow; $row++) {
            $sheet->mergeCells("A{$row}:J{$row}");
        }

        $sheet->mergeCells("A{$recommendationStartRow}:J{$recommendationEndRow}");
        $sheet->mergeCells("A{$certificationStartRow}:J{$certificationEndRow}");
        $sheet->mergeCells("G{$preparedLabelRow}:J{$preparedLabelRow}");
        $sheet->mergeCells("A{$signatureRow}:D{$signatureRow}");
        $sheet->mergeCells("G{$signatureRow}:J{$signatureRow}");
        $sheet->mergeCells("A{$positionRow}:D{$positionRow}");
        $sheet->mergeCells("G{$positionRow}:J{$positionRow}");

        $this->setText($sheet, 'C1', 'REPUBLIC OF THE PHILIPPINES');
        $this->setText($sheet, 'C2', 'Province of Davao del Norte');
        $this->setText($sheet, 'C3', 'Municipality of Carmen');
        $this->setText($sheet, 'C4', '-o0o-');
        $this->setText($sheet, 'A6', 'MOTORPOOL SECTION');
        $this->setText($sheet, 'A7', 'MANAGEMENT PRE-INSPECTION REPORT');
        $this->setText($sheet, 'I7', 'Date:');
        $this->setText($sheet, 'A8', 'VEHICLE/EQUIPMENT/PLATE NO.');
        $this->setText($sheet, 'D8', $this->vehicleDescriptionWithPlate());
        $this->setText($sheet, 'A9', 'MODEL/MAKE/TYPE');
        $this->setText($sheet, 'D9', $this->vehicleModelMakeType());

        if ($this->maintenance->maintenance_date) {
            $sheet->setCellValue('J7', Date::PHPToExcel($this->maintenance->maintenance_date));
            $sheet->getStyle('J7')->getNumberFormat()->setFormatCode('mm/dd/yyyy');
        }

        $finding = 'The mechanic assigned to troubleshoot the unit confirmed that there is a need for immediate replacement and that, if not replaced, it will incur additional damage affecting the engine and underchassis.';
        $this->setUnderlinedLabelText($sheet, 'A10', 'Finding:', $finding);

        foreach ($parts as $index => $part) {
            $row = $itemStartRow + $index;
            $quantity = max(1, (int) $part->quantity);
            $unit = $quantity === 1 ? 'pc' : 'pcs';
            $this->setText($sheet, "A{$row}", "{$quantity}{$unit} ".trim((string) $part->part_name));
        }

        $recommendation = 'I recommend that the spare parts listed above should be purchased immediately so that the unit can be utilized in the ongoing project.';
        $certification = 'I further certify that the parts for replacement were due to fair wear and tear and not due to the negligence of the driver/operator of the unit.';
        $this->setText($sheet, "A{$recommendationStartRow}", $recommendation);
        $this->setText($sheet, "A{$certificationStartRow}", $certification);
        $this->setText($sheet, "G{$preparedLabelRow}", 'Prepared by:');
        $this->setText($sheet, "G{$signatureRow}", 'ANGELITO F. BALLENAS');
        $this->setText($sheet, "A{$positionRow}", 'Driver');
        $this->setText($sheet, "G{$positionRow}", 'Motorpool - Incharge');

        $this->addLogo($sheet);
        $this->stylePreInspectionSheet(
            $sheet,
            $itemStartRow,
            $itemEndRow,
            $recommendationStartRow,
            $recommendationEndRow,
            $certificationStartRow,
            $certificationEndRow,
            $preparedLabelRow,
            $signatureRow,
            $positionRow,
            $formBottomRow,
        );
    }

    private function buildPostInspectionSheet(Worksheet $sheet): void
    {
        $parts = $this->maintenance->parts->sortBy('part_id')->values();
        $itemRowCount = max(self::POST_INSPECTION_MINIMUM_ITEM_ROWS, $parts->count());
        $rowOffset = $itemRowCount - self::POST_INSPECTION_MINIMUM_ITEM_ROWS;
        $itemStartRow = 18;
        $itemEndRow = $itemStartRow + $itemRowCount - 1;
        $justificationLabelRow = 31 + $rowOffset;
        $justificationStartRow = 32 + $rowOffset;
        $justificationEndRow = 35 + $rowOffset;
        $confirmedLabelRow = 36 + $rowOffset;
        $signatureRow = 39 + $rowOffset;
        $positionRow = 40 + $rowOffset;
        $formBottomRow = 42 + $rowOffset;

        $sheet->setTitle($this->title());
        $sheet->setShowGridlines(false);
        $sheet->getParent()->getDefaultStyle()->getFont()->setName('Arial')->setSize(9);

        foreach (range('A', 'J') as $column) {
            $sheet->getColumnDimension($column)->setWidth(9.2);
        }
        $sheet->getColumnDimension('A')->setWidth(10);
        $sheet->getColumnDimension('J')->setWidth(10);

        foreach ([1, 2, 3, 4] as $row) {
            $sheet->mergeCells("C{$row}:H{$row}");
        }
        $sheet->mergeCells('A6:J6');
        $sheet->mergeCells('A7:H7');
        $sheet->mergeCells('A8:J8');
        $sheet->mergeCells('A9:C9');
        $sheet->mergeCells('D9:J9');
        $sheet->mergeCells('A10:C10');
        $sheet->mergeCells('D10:J10');
        $sheet->mergeCells('A11:C11');
        $sheet->mergeCells('D11:J11');
        $sheet->mergeCells('A12:J15');
        $sheet->mergeCells('A16:J16');

        for ($row = $itemStartRow; $row <= $itemEndRow; $row++) {
            $sheet->mergeCells("A{$row}:J{$row}");
        }

        $sheet->mergeCells("A{$justificationLabelRow}:J{$justificationLabelRow}");
        $sheet->mergeCells("A{$justificationStartRow}:J{$justificationEndRow}");
        $sheet->mergeCells("G{$confirmedLabelRow}:J{$confirmedLabelRow}");
        $sheet->mergeCells("A{$signatureRow}:D{$signatureRow}");
        $sheet->mergeCells("G{$signatureRow}:J{$signatureRow}");
        $sheet->mergeCells("A{$positionRow}:D{$positionRow}");
        $sheet->mergeCells("G{$positionRow}:J{$positionRow}");

        $this->setText($sheet, 'C1', 'REPUBLIC OF THE PHILIPPINES');
        $this->setText($sheet, 'C2', 'Province of Davao del Norte');
        $this->setText($sheet, 'C3', 'Municipality of Carmen');
        $this->setText($sheet, 'C4', '-o0o-');
        $this->setText($sheet, 'A6', 'MOTORPOOL SECTION');
        $this->setText($sheet, 'I7', 'Date:');
        $this->setText($sheet, 'A8', 'MANAGEMENT POST-INSPECTION REPORT');
        $this->setText($sheet, 'A9', 'VEHICLE/EQUIPMENT/PLATE NO.');
        $this->setText($sheet, 'D9', $this->vehicleDescriptionWithPlate());
        $this->setText($sheet, 'A10', 'MODEL/MAKE/TYPE');
        $this->setText($sheet, 'D10', $this->vehicleModelMakeType());
        $this->setText($sheet, 'A11', 'DETAILED AT:');
        $this->setText($sheet, 'D11', 'MO');

        if ($this->maintenance->maintenance_date) {
            $sheet->setCellValue('J7', Date::PHPToExcel($this->maintenance->maintenance_date));
            $sheet->getStyle('J7')->getNumberFormat()->setFormatCode('mm/dd/yyyy');
        }

        $finding = 'The motorpool mechanic assigned to replace and install the spare parts confirmed that the unit has been restored to its normal capability, is functioning well, and is ready to be utilized.';
        $this->setUnderlinedLabelText($sheet, 'A12', 'Finding:', $finding);
        $this->setText($sheet, 'A16', 'Spareparts/parts that have been restored/reinstated/replace/changed:');

        foreach ($parts as $index => $part) {
            $row = $itemStartRow + $index;
            $quantity = max(1, (int) $part->quantity);
            $unit = $quantity === 1 ? 'pc' : 'pcs';
            $this->setText($sheet, "A{$row}", "{$quantity} {$unit} ".trim((string) $part->part_name));
        }

        $this->setText($sheet, "A{$justificationLabelRow}", 'Justification: by the Motor Pool In-charge');
        $justification = 'I have justified that the units that underwent repair and spare parts replacement are all in order and restored to usability, and are now ready for utilization and in good running condition.';
        $this->setText($sheet, "A{$justificationStartRow}", $justification);
        $this->setText($sheet, "G{$confirmedLabelRow}", 'Confirmed by:');
        $this->setText($sheet, "G{$signatureRow}", 'ANGELITO F. BALLENAS');
        $this->setText($sheet, "A{$positionRow}", 'DRIVER');
        $this->setText($sheet, "G{$positionRow}", 'Motorpool-Incharge');

        $this->addLogo($sheet);
        $this->stylePostInspectionSheet(
            $sheet,
            $itemStartRow,
            $itemEndRow,
            $justificationLabelRow,
            $justificationStartRow,
            $justificationEndRow,
            $confirmedLabelRow,
            $signatureRow,
            $positionRow,
            $formBottomRow,
        );
    }

    private function stylePostInspectionSheet(
        Worksheet $sheet,
        int $itemStartRow,
        int $itemEndRow,
        int $justificationLabelRow,
        int $justificationStartRow,
        int $justificationEndRow,
        int $confirmedLabelRow,
        int $signatureRow,
        int $positionRow,
        int $formBottomRow,
    ): void {
        $sheet->getStyle("A1:J{$formBottomRow}")->getFont()->setName('Arial')->setSize(9);
        $sheet->getStyle("A1:J{$formBottomRow}")->getAlignment()->setVertical(Alignment::VERTICAL_CENTER);
        $sheet->getStyle("A1:J{$formBottomRow}")->getBorders()->getOutline()->setBorderStyle(Border::BORDER_MEDIUM);

        $sheet->getStyle('C1:H4')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $sheet->getStyle('C1:H1')->getFont()->setSize(8);
        $sheet->getStyle('C2:H3')->getFont()->setSize(9);
        $sheet->getStyle('A6:J8')->getFont()->setBold(true)->setSize(10);
        $sheet->getStyle('A6:J8')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $sheet->getStyle('A8:J8')->getFont()->setUnderline(true);
        $sheet->getStyle('I7:J7')->getFont()->setBold(false)->setSize(8);
        $sheet->getStyle('I7:J7')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT);

        $sheet->getStyle('A9:C11')->getFont()->setBold(true)->setSize(8);
        $sheet->getStyle('A9:C11')->getFont()->setUnderline(true);
        $sheet->getStyle('A9:C11')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT)->setWrapText(true);
        $sheet->getStyle('D9:J11')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT)->setWrapText(true);
        $sheet->getStyle('D9:J11')->getBorders()->getBottom()->setBorderStyle(Border::BORDER_THIN);

        $sheet->getStyle('A12:J15')->getAlignment()
            ->setHorizontal(Alignment::HORIZONTAL_LEFT)
            ->setVertical(Alignment::VERTICAL_TOP)
            ->setWrapText(true);
        $sheet->getStyle('A16:J16')->getFont()->setBold(true)->setUnderline(true);
        $sheet->getStyle("A{$itemStartRow}:J{$itemEndRow}")->getAlignment()
            ->setHorizontal(Alignment::HORIZONTAL_LEFT)
            ->setVertical(Alignment::VERTICAL_TOP)
            ->setWrapText(true);

        $sheet->getStyle("A{$justificationLabelRow}:J{$justificationLabelRow}")->getFont()->setBold(true)->setUnderline(true);
        $sheet->getStyle("A{$justificationStartRow}:J{$justificationEndRow}")->getAlignment()
            ->setHorizontal(Alignment::HORIZONTAL_CENTER)
            ->setVertical(Alignment::VERTICAL_CENTER)
            ->setWrapText(true);
        $sheet->getStyle("G{$confirmedLabelRow}:J{$confirmedLabelRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT);
        $sheet->getStyle("A{$signatureRow}:J{$positionRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $sheet->getStyle("G{$signatureRow}:J{$signatureRow}")->getFont()->setBold(true)->setUnderline(true);
        $sheet->getStyle("A{$positionRow}:D{$positionRow}")->getFont()->setBold(true)->setUnderline(true);

        foreach ([1, 2, 3, 4] as $row) {
            $sheet->getRowDimension($row)->setRowHeight(14);
        }
        $sheet->getRowDimension(5)->setRowHeight(8);
        $sheet->getRowDimension(6)->setRowHeight(20);
        $sheet->getRowDimension(7)->setRowHeight(18);
        $sheet->getRowDimension(8)->setRowHeight(20);
        foreach (range(9, 11) as $row) {
            $sheet->getRowDimension($row)->setRowHeight(18);
        }
        foreach (range(12, 15) as $row) {
            $sheet->getRowDimension($row)->setRowHeight(15);
        }
        $sheet->getRowDimension(16)->setRowHeight(20);
        $sheet->getRowDimension(17)->setRowHeight(8);
        for ($row = $itemStartRow; $row <= $itemEndRow; $row++) {
            $sheet->getRowDimension($row)->setRowHeight(15);
        }
        $sheet->getRowDimension($justificationLabelRow)->setRowHeight(20);
        foreach (range($justificationStartRow, $justificationEndRow) as $row) {
            $sheet->getRowDimension($row)->setRowHeight(15);
        }
        $sheet->getRowDimension($confirmedLabelRow)->setRowHeight(18);
        $sheet->getRowDimension($signatureRow)->setRowHeight(20);
        $sheet->getRowDimension($positionRow)->setRowHeight(18);

        $this->applyPrintSetup($sheet, $formBottomRow);
    }

    private function buildWasteMaterialSheet(Worksheet $sheet): void
    {
        $parts = $this->maintenance->parts->sortBy('part_id')->values();
        $itemRowCount = max(self::WASTE_MATERIAL_MINIMUM_ITEM_ROWS, $parts->count());
        $rowOffset = $itemRowCount - self::WASTE_MATERIAL_MINIMUM_ITEM_ROWS;
        $itemStartRow = 9;
        $itemEndRow = $itemStartRow + $itemRowCount - 1;
        $propertyOfficerLabelRow = 20 + $rowOffset;
        $propertyOfficerNameRow = 21 + $rowOffset;
        $propertyOfficerPositionRow = 22 + $rowOffset;
        $certificateRow = 23 + $rowOffset;
        $certificationTextRow = 24 + $rowOffset;
        $disposalStartRow = 26 + $rowOffset;
        $inspectorLabelRow = 31 + $rowOffset;
        $signatureNameRow = 34 + $rowOffset;
        $signaturePositionRow = 35 + $rowOffset;
        $formBottomRow = 36 + $rowOffset;

        $sheet->setTitle($this->title());
        $sheet->setShowGridlines(false);
        $sheet->getParent()->getDefaultStyle()->getFont()->setName('Arial')->setSize(9);

        $widths = [
            'A' => 8,
            'B' => 8,
            'C' => 9,
            'D' => 19,
            'E' => 19,
            'F' => 17,
            'G' => 11,
            'H' => 17,
        ];
        foreach ($widths as $column => $width) {
            $sheet->getColumnDimension($column)->setWidth($width);
        }

        $sheet->mergeCells('A1:D1');
        $sheet->mergeCells('G1:H1');
        $sheet->mergeCells('A2:D2');
        $sheet->mergeCells('A4:H4');
        $sheet->mergeCells('A5:C5');
        $sheet->mergeCells('D5:F5');
        $sheet->mergeCells('G5:H5');
        $sheet->mergeCells('A6:C6');
        $sheet->mergeCells('D6:F6');
        $sheet->mergeCells('G6:H6');
        $sheet->mergeCells('A7:F7');
        $sheet->mergeCells('G7:H7');
        $sheet->mergeCells('D8:F8');

        for ($row = $itemStartRow; $row <= $itemEndRow; $row++) {
            $sheet->mergeCells("D{$row}:F{$row}");
        }

        $sheet->mergeCells("A{$propertyOfficerLabelRow}:H{$propertyOfficerLabelRow}");
        $sheet->mergeCells("A{$propertyOfficerNameRow}:H{$propertyOfficerNameRow}");
        $sheet->mergeCells("A{$propertyOfficerPositionRow}:H{$propertyOfficerPositionRow}");
        $sheet->mergeCells("A{$certificateRow}:H{$certificateRow}");
        $sheet->mergeCells("A{$certificationTextRow}:H{$certificationTextRow}");

        for ($row = $disposalStartRow; $row <= $disposalStartRow + 4; $row++) {
            $sheet->mergeCells("C{$row}:D{$row}");
            $sheet->mergeCells("E{$row}:H{$row}");
        }

        $sheet->mergeCells("A{$inspectorLabelRow}:D{$inspectorLabelRow}");
        $sheet->mergeCells("E{$inspectorLabelRow}:H{$inspectorLabelRow}");
        $sheet->mergeCells("A{$signatureNameRow}:D{$signatureNameRow}");
        $sheet->mergeCells("E{$signatureNameRow}:H{$signatureNameRow}");
        $sheet->mergeCells("A{$signaturePositionRow}:D{$signaturePositionRow}");
        $sheet->mergeCells("E{$signaturePositionRow}:H{$signaturePositionRow}");

        $this->setText($sheet, 'A1', 'GAAM Vol. II');
        $this->setText($sheet, 'G1', 'Appendix 22');
        $this->setText($sheet, 'A2', 'Revised January 1992');
        $this->setText($sheet, 'A4', 'REPORT OF WASTE MATERIALS');
        $this->setText($sheet, 'A5', 'Office/Agency');
        $this->setText($sheet, 'D5', 'Place of Storage');
        $this->setText($sheet, 'G5', 'Date');
        $this->setText($sheet, 'A6', 'MO');
        $this->setText($sheet, 'D6', 'Mun. Bodega');
        $this->setText($sheet, 'G7', 'RECORD OF SALES');
        $this->setText($sheet, 'A8', 'ITEM');
        $this->setText($sheet, 'B8', 'Qty');
        $this->setText($sheet, 'C8', 'UNIT');
        $this->setText($sheet, 'D8', 'NAME AND DESCRIPTION');
        $this->setText($sheet, 'G8', 'D.R. NO.');
        $this->setText($sheet, 'H8', 'Amount');

        if ($this->maintenance->maintenance_date) {
            $sheet->setCellValue('G6', Date::PHPToExcel($this->maintenance->maintenance_date));
            $sheet->getStyle('G6')->getNumberFormat()->setFormatCode('dd-mmm-yy');
        }

        foreach ($parts as $index => $part) {
            $row = $itemStartRow + $index;
            $quantity = max(1, (int) $part->quantity);
            $this->setText($sheet, "A{$row}", (string) ($index + 1));
            $sheet->setCellValue("B{$row}", $quantity);
            $this->setText($sheet, "C{$row}", $quantity === 1 ? 'pc' : 'pcs');
            $this->setText($sheet, "D{$row}", trim((string) $part->part_name));
            $sheet->setCellValue("H{$row}", (float) $part->cost);
        }

        $this->setText($sheet, "A{$propertyOfficerLabelRow}", 'Property Officer (Name & Signature)');
        $this->setText($sheet, "A{$propertyOfficerNameRow}", 'GERALDINE A. MEJORADA');
        $this->setText($sheet, "A{$propertyOfficerPositionRow}", 'General Services Officer');
        $this->setText($sheet, "A{$certificateRow}", 'CERTIFICATE OF INSPECTION');
        $this->setText($sheet, "A{$certificationTextRow}", 'I hereby certify that this property was disposed of as follows:');

        $disposalOptions = [
            'Destroyed',
            'Sold at private sale',
            'Sold at public auction',
            'Transferred without cost to',
            'Continued in Service',
        ];
        foreach ($disposalOptions as $index => $option) {
            $row = $disposalStartRow + $index;
            $this->setText($sheet, "B{$row}", 'Item');
            $this->setText($sheet, "C{$row}", $index === 3 ? 'x' : '');
            $this->setText($sheet, "E{$row}", $option);
        }

        $this->setText($sheet, "A{$inspectorLabelRow}", 'Property Inspector: (Name & Signature)');
        $this->setText($sheet, "E{$inspectorLabelRow}", 'Witness to disposition:');
        $this->setText($sheet, "A{$signatureNameRow}", 'GERALDINE A. MEJORADA');
        $this->setText($sheet, "E{$signatureNameRow}", 'ANGELITO F. BALLENAS');
        $this->setText($sheet, "A{$signaturePositionRow}", 'MGDH-I-GSO');
        $this->setText($sheet, "E{$signaturePositionRow}", 'Motorpool Incharge');

        $this->styleWasteMaterialSheet(
            $sheet,
            $itemStartRow,
            $itemEndRow,
            $propertyOfficerLabelRow,
            $propertyOfficerNameRow,
            $propertyOfficerPositionRow,
            $certificateRow,
            $certificationTextRow,
            $disposalStartRow,
            $inspectorLabelRow,
            $signatureNameRow,
            $signaturePositionRow,
            $formBottomRow,
        );
    }

    private function styleWasteMaterialSheet(
        Worksheet $sheet,
        int $itemStartRow,
        int $itemEndRow,
        int $propertyOfficerLabelRow,
        int $propertyOfficerNameRow,
        int $propertyOfficerPositionRow,
        int $certificateRow,
        int $certificationTextRow,
        int $disposalStartRow,
        int $inspectorLabelRow,
        int $signatureNameRow,
        int $signaturePositionRow,
        int $formBottomRow,
    ): void {
        $sheet->getStyle("A1:H{$formBottomRow}")->getFont()->setName('Arial')->setSize(9);
        $sheet->getStyle("A1:H{$formBottomRow}")->getAlignment()->setVertical(Alignment::VERTICAL_CENTER);
        $sheet->getStyle("A1:H{$formBottomRow}")->getBorders()->getOutline()->setBorderStyle(Border::BORDER_MEDIUM);

        $sheet->getStyle('G1:H1')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $sheet->getStyle('A4:H4')->getFont()->setBold(true)->setSize(11);
        $sheet->getStyle('A4:H4')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $sheet->getStyle('A4:H4')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('FFD9D9D9');
        $sheet->getStyle('A5:H8')->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);
        $sheet->getStyle('A5:H8')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER)->setWrapText(true);
        $sheet->getStyle('A5:H5')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT);
        $sheet->getStyle('A8:H8')->getFont()->setSize(8);
        $sheet->getStyle("A{$itemStartRow}:H{$itemEndRow}")->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);
        $sheet->getStyle("A{$itemStartRow}:C{$itemEndRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $sheet->getStyle("D{$itemStartRow}:F{$itemEndRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT)->setWrapText(true);
        $sheet->getStyle("H{$itemStartRow}:H{$itemEndRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
        $sheet->getStyle("H{$itemStartRow}:H{$itemEndRow}")->getNumberFormat()->setFormatCode('#,##0.00');

        $sheet->getStyle("A{$propertyOfficerLabelRow}:H{$propertyOfficerPositionRow}")->getBorders()->getOutline()->setBorderStyle(Border::BORDER_THIN);
        $sheet->getStyle("A{$propertyOfficerNameRow}:H{$propertyOfficerPositionRow}")->getFont()->setBold(true);
        $sheet->getStyle("A{$propertyOfficerNameRow}:H{$propertyOfficerPositionRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $sheet->getStyle("A{$certificateRow}:H{$certificateRow}")->getFont()->setBold(true)->setSize(11);
        $sheet->getStyle("A{$certificateRow}:H{$certificateRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $sheet->getStyle("A{$certificateRow}:H{$certificateRow}")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('FFD9D9D9');
        $sheet->getStyle("A{$certificationTextRow}:H{$certificationTextRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT);

        for ($row = $disposalStartRow; $row <= $disposalStartRow + 4; $row++) {
            $sheet->getStyle("C{$row}:D{$row}")->getBorders()->getBottom()->setBorderStyle(Border::BORDER_THIN);
            $sheet->getStyle("C{$row}:D{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        }

        $sheet->getStyle("A{$inspectorLabelRow}:H{$formBottomRow}")->getBorders()->getOutline()->setBorderStyle(Border::BORDER_THIN);
        $sheet->getStyle("A{$inspectorLabelRow}:D{$inspectorLabelRow}")->getBorders()->getRight()->setBorderStyle(Border::BORDER_THIN);
        $sheet->getStyle("A{$signatureNameRow}:H{$signaturePositionRow}")->getFont()->setBold(true);
        $sheet->getStyle("A{$signatureNameRow}:H{$signaturePositionRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $sheet->getStyle("A{$propertyOfficerNameRow}:H{$propertyOfficerNameRow}")->getFont()->setUnderline(true);
        $sheet->getStyle("A{$signatureNameRow}:H{$signatureNameRow}")->getFont()->setUnderline(true);

        $sheet->getRowDimension(1)->setRowHeight(16);
        $sheet->getRowDimension(2)->setRowHeight(16);
        $sheet->getRowDimension(3)->setRowHeight(8);
        $sheet->getRowDimension(4)->setRowHeight(20);
        foreach (range(5, 8) as $row) {
            $sheet->getRowDimension($row)->setRowHeight(18);
        }
        for ($row = $itemStartRow; $row <= $itemEndRow; $row++) {
            $sheet->getRowDimension($row)->setRowHeight(19);
        }
        $sheet->getRowDimension($propertyOfficerLabelRow)->setRowHeight(18);
        $sheet->getRowDimension($propertyOfficerNameRow)->setRowHeight(18);
        $sheet->getRowDimension($propertyOfficerPositionRow)->setRowHeight(18);
        $sheet->getRowDimension($certificateRow)->setRowHeight(20);
        $sheet->getRowDimension($certificationTextRow)->setRowHeight(24);
        foreach (range($disposalStartRow, $disposalStartRow + 4) as $row) {
            $sheet->getRowDimension($row)->setRowHeight(18);
        }
        $sheet->getRowDimension($inspectorLabelRow)->setRowHeight(20);
        $sheet->getRowDimension($signatureNameRow)->setRowHeight(20);
        $sheet->getRowDimension($signaturePositionRow)->setRowHeight(18);

        $sheet->getPageSetup()
            ->setOrientation(PageSetup::ORIENTATION_PORTRAIT)
            ->setPaperSize(PageSetup::PAPERSIZE_LETTER)
            ->setFitToPage(true)
            ->setFitToWidth(1)
            ->setFitToHeight(1)
            ->setHorizontalCentered(true)
            ->setPrintArea("A1:H{$formBottomRow}");
        $sheet->getPageMargins()
            ->setTop(0.2)
            ->setRight(0.2)
            ->setBottom(0.2)
            ->setLeft(0.2)
            ->setHeader(0.1)
            ->setFooter(0.1);
        $sheet->setPrintGridlines(false);
    }

    private function buildEquipmentLedgerSheet(Worksheet $sheet): void
    {
        $parts = $this->maintenance->parts->sortBy('part_id')->values();
        $itemRowCount = max(self::EQUIPMENT_LEDGER_MINIMUM_ITEM_ROWS, $parts->count());
        $rowOffset = $itemRowCount - self::EQUIPMENT_LEDGER_MINIMUM_ITEM_ROWS;
        $itemStartRow = 11;
        $itemEndRow = $itemStartRow + $itemRowCount - 1;
        $totalRow = 29 + $rowOffset;
        $signatureNameRow = 31 + $rowOffset;
        $signaturePositionRow = 32 + $rowOffset;
        $formBottomRow = 33 + $rowOffset;

        $sheet->setTitle($this->title());
        $sheet->setShowGridlines(false);
        $sheet->getParent()->getDefaultStyle()->getFont()->setName('Arial')->setSize(9);

        $widths = [
            'A' => 9,
            'B' => 12,
            'C' => 14,
            'D' => 15,
            'E' => 10,
            'F' => 23,
            'G' => 23,
            'H' => 16,
        ];
        foreach ($widths as $column => $width) {
            $sheet->getColumnDimension($column)->setWidth($width);
        }

        foreach (range(1, 6) as $row) {
            $sheet->mergeCells("A{$row}:H{$row}");
        }
        $sheet->mergeCells('A8:B9');
        $sheet->mergeCells('C8:D9');
        $sheet->mergeCells('E8:F9');
        $sheet->mergeCells('G8:H9');
        $sheet->mergeCells('F10:G10');

        for ($row = $itemStartRow; $row <= $itemEndRow; $row++) {
            $sheet->mergeCells("F{$row}:G{$row}");
        }

        $sheet->mergeCells("A{$totalRow}:G{$totalRow}");
        $sheet->mergeCells("A{$signatureNameRow}:D{$signatureNameRow}");
        $sheet->mergeCells("E{$signatureNameRow}:H{$signatureNameRow}");
        $sheet->mergeCells("A{$signaturePositionRow}:D{$signaturePositionRow}");
        $sheet->mergeCells("E{$signaturePositionRow}:H{$signaturePositionRow}");

        $year = $this->maintenance->maintenance_date?->format('Y') ?? now()->format('Y');
        $this->setText($sheet, 'A1', 'Republic of the Philippines');
        $this->setText($sheet, 'A2', 'Province of Davao del Norte');
        $this->setText($sheet, 'A3', 'Municipality of Carmen');
        $this->setText($sheet, 'A4', "CY-{$year}");
        $this->setText($sheet, 'A5', 'EQUIPMENT LEDGER');
        $this->setText($sheet, 'A6', 'Repair & Maintenance - Spareparts');
        $this->setText($sheet, 'A8', 'Type of Vehicle:');
        $this->setText($sheet, 'C8', 'LGU Vehicles');
        $this->setText($sheet, 'E8', 'Description:');
        $this->setText($sheet, 'G8', "Plate NO.\n{$this->specificVehicleType()}");

        $this->setText($sheet, 'A10', 'DV No.');
        $this->setText($sheet, 'B10', 'Date');
        $this->setText($sheet, 'C10', 'Invoice No.');
        $this->setText($sheet, 'D10', 'Unit Cost');
        $this->setText($sheet, 'E10', 'Quantity');
        $this->setText($sheet, 'F10', 'Particular');
        $this->setText($sheet, 'H10', 'Amount');

        foreach ($parts as $index => $part) {
            $row = $itemStartRow + $index;
            $quantity = max(1, (int) $part->quantity);
            $amount = (float) $part->cost;
            $sheet->setCellValue("D{$row}", round($amount / $quantity, 2));
            $sheet->setCellValue("E{$row}", $quantity);
            $this->setText($sheet, "F{$row}", trim((string) $part->part_name));
            $sheet->setCellValue("H{$row}", $amount);
        }

        $total = round((float) $parts->sum(fn ($part) => (float) $part->cost), 2);
        $this->setText($sheet, "A{$totalRow}", 'Total');
        $sheet->setCellValue("H{$totalRow}", $total);
        $this->setText($sheet, "A{$signatureNameRow}", 'GERALDINE A. MEJORADA');
        $this->setText($sheet, "E{$signatureNameRow}", 'ANGELITO F. BALLENAS');
        $this->setText($sheet, "A{$signaturePositionRow}", 'MGDH I - GSO');
        $this->setText($sheet, "E{$signaturePositionRow}", 'Motorpool- Incharge');

        $this->styleEquipmentLedgerSheet(
            $sheet,
            $itemStartRow,
            $itemEndRow,
            $totalRow,
            $signatureNameRow,
            $signaturePositionRow,
            $formBottomRow,
        );
    }

    private function styleEquipmentLedgerSheet(
        Worksheet $sheet,
        int $itemStartRow,
        int $itemEndRow,
        int $totalRow,
        int $signatureNameRow,
        int $signaturePositionRow,
        int $formBottomRow,
    ): void {
        $sheet->getStyle("A1:H{$formBottomRow}")->getFont()->setName('Arial')->setSize(9);
        $sheet->getStyle("A1:H{$formBottomRow}")->getAlignment()->setVertical(Alignment::VERTICAL_CENTER);
        $sheet->getStyle("A1:H{$formBottomRow}")->getBorders()->getOutline()->setBorderStyle(Border::BORDER_MEDIUM);

        $sheet->getStyle('A1:H6')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $sheet->getStyle('A5:H6')->getFont()->setBold(true)->setUnderline(true);
        $sheet->getStyle('A4:H4')->getFont()->setUnderline(true);
        $sheet->getStyle('A5:H5')->getFont()->setSize(10);
        $sheet->getStyle('A8:H9')->getAlignment()->setWrapText(true);
        foreach (['A8:B9', 'C8:D9', 'E8:F9', 'G8:H9'] as $range) {
            $sheet->getStyle($range)->getBorders()->getOutline()->setBorderStyle(Border::BORDER_THIN);
        }
        $sheet->getStyle('A8:B9')->getFont()->setBold(true);
        $sheet->getStyle('C8:D9')->getFont()->setBold(true)->setUnderline(true);
        $sheet->getStyle('E8:F9')->getFont()->setBold(true);
        $sheet->getStyle('G8:H9')->getFont()->setBold(true)->setSize(9);
        $sheet->getStyle('A8:H9')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

        $sheet->getStyle("A10:H{$itemEndRow}")->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);
        $sheet->getStyle('A10:H10')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER)->setWrapText(true);
        $sheet->getStyle('A10:H10')->getFont()->setSize(8);
        $sheet->getStyle("D{$itemStartRow}:D{$itemEndRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
        $sheet->getStyle("E{$itemStartRow}:E{$itemEndRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $sheet->getStyle("F{$itemStartRow}:G{$itemEndRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT)->setWrapText(true);
        $sheet->getStyle("H{$itemStartRow}:H{$itemEndRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
        $sheet->getStyle("D{$itemStartRow}:D{$itemEndRow}")->getNumberFormat()->setFormatCode('#,##0.00');
        $sheet->getStyle("H{$itemStartRow}:H{$itemEndRow}")->getNumberFormat()->setFormatCode('#,##0.00');

        $sheet->getStyle("A{$totalRow}:H{$totalRow}")->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);
        $sheet->getStyle("A{$totalRow}:G{$totalRow}")->getFont()->setBold(true);
        $sheet->getStyle("A{$totalRow}:G{$totalRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
        $sheet->getStyle("H{$totalRow}")->getFont()->setBold(true);
        $sheet->getStyle("H{$totalRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
        $sheet->getStyle("H{$totalRow}")->getNumberFormat()->setFormatCode('#,##0.00');

        $sheet->getStyle("A{$signatureNameRow}:H{$signaturePositionRow}")->getFont()->setBold(true);
        $sheet->getStyle("A{$signatureNameRow}:H{$signaturePositionRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $sheet->getStyle("A{$signatureNameRow}:H{$signatureNameRow}")->getFont()->setUnderline(true);

        foreach (range(1, 4) as $row) {
            $sheet->getRowDimension($row)->setRowHeight(15);
        }
        $sheet->getRowDimension(5)->setRowHeight(19);
        $sheet->getRowDimension(6)->setRowHeight(19);
        $sheet->getRowDimension(7)->setRowHeight(8);
        $sheet->getRowDimension(8)->setRowHeight(23);
        $sheet->getRowDimension(9)->setRowHeight(23);
        $sheet->getRowDimension(10)->setRowHeight(20);
        for ($row = $itemStartRow; $row <= $itemEndRow; $row++) {
            $sheet->getRowDimension($row)->setRowHeight(19);
        }
        $sheet->getRowDimension($totalRow)->setRowHeight(20);
        $sheet->getRowDimension($signatureNameRow)->setRowHeight(22);
        $sheet->getRowDimension($signaturePositionRow)->setRowHeight(18);

        $sheet->getPageSetup()
            ->setOrientation(PageSetup::ORIENTATION_PORTRAIT)
            ->setPaperSize(PageSetup::PAPERSIZE_LETTER)
            ->setFitToPage(true)
            ->setFitToWidth(1)
            ->setFitToHeight(1)
            ->setHorizontalCentered(true)
            ->setPrintArea("A1:H{$formBottomRow}");
        $sheet->getPageMargins()
            ->setTop(0.2)
            ->setRight(0.2)
            ->setBottom(0.2)
            ->setLeft(0.2)
            ->setHeader(0.1)
            ->setFooter(0.1);
        $sheet->setPrintGridlines(false);
    }

    private function stylePreInspectionSheet(
        Worksheet $sheet,
        int $itemStartRow,
        int $itemEndRow,
        int $recommendationStartRow,
        int $recommendationEndRow,
        int $certificationStartRow,
        int $certificationEndRow,
        int $preparedLabelRow,
        int $signatureRow,
        int $positionRow,
        int $formBottomRow,
    ): void {
        $sheet->getStyle("A1:J{$formBottomRow}")->getFont()->setName('Arial')->setSize(9);
        $sheet->getStyle("A1:J{$formBottomRow}")->getAlignment()->setVertical(Alignment::VERTICAL_CENTER);
        $sheet->getStyle("A1:J{$formBottomRow}")->getBorders()->getOutline()->setBorderStyle(Border::BORDER_MEDIUM);

        $sheet->getStyle('C1:H4')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $sheet->getStyle('C1:H1')->getFont()->setSize(8);
        $sheet->getStyle('C2:H3')->getFont()->setSize(9);
        $sheet->getStyle('A6:J7')->getFont()->setBold(true)->setSize(10);
        $sheet->getStyle('A6:J7')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $sheet->getStyle('A7:H7')->getFont()->setUnderline(true);
        $sheet->getStyle('I7:J7')->getFont()->setBold(false)->setSize(8);
        $sheet->getStyle('I7:J7')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT);

        $sheet->getStyle('A8:C9')->getFont()->setBold(true)->setSize(8)->setUnderline(true);
        $sheet->getStyle('A8:C9')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT)->setWrapText(true);
        $sheet->getStyle('D8:J9')->getFont()->setBold(false)->setSize(9)->setUnderline(true);
        $sheet->getStyle('D8:J9')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT)->setWrapText(true);

        $sheet->getStyle('A10:J13')->getAlignment()
            ->setHorizontal(Alignment::HORIZONTAL_LEFT)
            ->setVertical(Alignment::VERTICAL_TOP)
            ->setWrapText(true);
        $sheet->getStyle('A10:J13')->getFont()->setSize(9);

        $sheet->getStyle("A{$itemStartRow}:J{$itemEndRow}")->getAlignment()
            ->setHorizontal(Alignment::HORIZONTAL_LEFT)
            ->setVertical(Alignment::VERTICAL_TOP)
            ->setWrapText(true);

        foreach ([
            "A{$recommendationStartRow}:J{$recommendationEndRow}",
            "A{$certificationStartRow}:J{$certificationEndRow}",
        ] as $range) {
            $sheet->getStyle($range)->getFont()->setBold(true)->setSize(8);
            $sheet->getStyle($range)->getAlignment()
                ->setHorizontal(Alignment::HORIZONTAL_CENTER)
                ->setVertical(Alignment::VERTICAL_CENTER)
                ->setWrapText(true);
        }

        $sheet->getStyle("G{$preparedLabelRow}:J{$preparedLabelRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT);
        $sheet->getStyle("A{$signatureRow}:D{$signatureRow}")->getBorders()->getBottom()->setBorderStyle(Border::BORDER_THIN);
        $sheet->getStyle("A{$signatureRow}:J{$positionRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $sheet->getStyle("G{$signatureRow}:J{$signatureRow}")->getFont()->setBold(true)->setUnderline(true);
        $sheet->getStyle("A{$positionRow}:D{$positionRow}")->getFont()->setUnderline(true);

        foreach ([1, 2, 3, 4] as $row) {
            $sheet->getRowDimension($row)->setRowHeight(14);
        }
        $sheet->getRowDimension(5)->setRowHeight(8);
        $sheet->getRowDimension(6)->setRowHeight(20);
        $sheet->getRowDimension(7)->setRowHeight(19);
        $sheet->getRowDimension(8)->setRowHeight(18);
        $sheet->getRowDimension(9)->setRowHeight(18);
        foreach (range(10, 13) as $row) {
            $sheet->getRowDimension($row)->setRowHeight(15);
        }
        $sheet->getRowDimension(14)->setRowHeight(8);
        for ($row = $itemStartRow; $row <= $itemEndRow; $row++) {
            $sheet->getRowDimension($row)->setRowHeight(15);
        }
        $sheet->getRowDimension($recommendationStartRow)->setRowHeight(17);
        $sheet->getRowDimension($recommendationEndRow)->setRowHeight(17);
        $sheet->getRowDimension($certificationStartRow)->setRowHeight(17);
        $sheet->getRowDimension($certificationEndRow)->setRowHeight(17);
        $sheet->getRowDimension($preparedLabelRow)->setRowHeight(18);
        $sheet->getRowDimension($signatureRow)->setRowHeight(20);
        $sheet->getRowDimension($positionRow)->setRowHeight(18);

        $sheet->getPageSetup()
            ->setOrientation(PageSetup::ORIENTATION_PORTRAIT)
            ->setPaperSize(PageSetup::PAPERSIZE_LETTER)
            ->setFitToPage(true)
            ->setFitToWidth(1)
            ->setFitToHeight(1)
            ->setHorizontalCentered(true)
            ->setPrintArea("A1:J{$formBottomRow}");
        $sheet->getPageMargins()
            ->setTop(0.2)
            ->setRight(0.2)
            ->setBottom(0.2)
            ->setLeft(0.2)
            ->setHeader(0.1)
            ->setFooter(0.1);
        $sheet->setPrintGridlines(false);
    }

    private function addLogo(Worksheet $sheet): void
    {
        $logoPath = base_path('main-report.png');
        if (! is_file($logoPath)) {
            return;
        }

        $drawing = new Drawing;
        $drawing->setName('Municipality of Carmen logo');
        $drawing->setDescription('Municipality of Carmen official seal');
        $drawing->setPath($logoPath);
        $drawing->setHeight(72);
        $drawing->setCoordinates('A1');
        $drawing->setOffsetX(8);
        $drawing->setOffsetY(3);
        $drawing->setWorksheet($sheet);
    }

    private function applyPrintSetup(Worksheet $sheet, int $formBottomRow): void
    {
        $sheet->getPageSetup()
            ->setOrientation(PageSetup::ORIENTATION_PORTRAIT)
            ->setPaperSize(PageSetup::PAPERSIZE_LETTER)
            ->setFitToPage(true)
            ->setFitToWidth(1)
            ->setFitToHeight(1)
            ->setHorizontalCentered(true)
            ->setPrintArea("A1:J{$formBottomRow}");
        $sheet->getPageMargins()
            ->setTop(0.2)
            ->setRight(0.2)
            ->setBottom(0.2)
            ->setLeft(0.2)
            ->setHeader(0.1)
            ->setFooter(0.1);
        $sheet->setPrintGridlines(false);
    }

    private function vehicleDescriptionWithPlate(): string
    {
        $vehicle = $this->maintenance->vehicle;
        if (! $vehicle) {
            return '';
        }

        $description = collect([
            $vehicle->specific_vehicle_type ?: str_replace('_', ' ', (string) $vehicle->vehicle_type),
            $vehicle->brand,
        ])->filter(fn ($value) => filled($value))
            ->unique(fn ($value) => mb_strtolower(trim((string) $value), 'UTF-8'))
            ->implode(' ');
        $plate = trim((string) $vehicle->vehicle_display_identifier);

        return trim(ucwords($description).($plate !== '' ? " Plate# {$plate}" : ''));
    }

    private function specificVehicleType(): string
    {
        $vehicle = $this->maintenance->vehicle;
        if (! $vehicle) {
            return '';
        }

        $specificType = trim((string) $vehicle->specific_vehicle_type);

        return $specificType !== ''
            ? $specificType
            : ucwords(str_replace('_', ' ', (string) $vehicle->vehicle_type));
    }

    private function vehicleModelMakeType(): string
    {
        $vehicle = $this->maintenance->vehicle;
        if (! $vehicle) {
            return '';
        }

        return collect([
            $vehicle->brand,
            $vehicle->model,
            $vehicle->classification_model,
            $vehicle->specific_vehicle_type,
        ])->filter(fn ($value) => filled($value))
            ->unique(fn ($value) => mb_strtolower(trim((string) $value), 'UTF-8'))
            ->implode(' / ');
    }

    private function setUnderlinedLabelText(Worksheet $sheet, string $cell, string $label, string $text): void
    {
        $richText = new RichText;
        $labelRun = $richText->createTextRun($label);
        $labelRun->getFont()->setName('Arial')->setSize(9)->setUnderline(true);
        $textRun = $richText->createTextRun(" {$text}");
        $textRun->getFont()->setName('Arial')->setSize(9);
        $sheet->setCellValue($cell, $richText);
    }

    private function setText(Worksheet $sheet, string $cell, string $value): void
    {
        $sheet->setCellValueExplicit($cell, $value, DataType::TYPE_STRING);
    }
}
