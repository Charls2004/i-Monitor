<?php

namespace App\Exports;

use App\Models\DefectReport;
use App\Models\User;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Shared\Date;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Worksheet\PageSetup;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class JobOrderRequestExport implements FromArray, WithEvents, WithTitle
{
    private const MINIMUM_ITEM_ROWS = 8;

    private const PAPER_SIZE = PageSetup::PAPERSIZE_A4;

    public function __construct(
        private readonly DefectReport $defect,
    ) {
        $this->defect->loadMissing(['vehicle', 'reporter', 'creator', 'confirmedBy', 'items']);
    }

    public function array(): array
    {
        return [[]];
    }

    public function title(): string
    {
        return 'Job Order Request';
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event): void {
                $this->buildSheet($event->sheet->getDelegate());
            },
        ];
    }

    private function buildSheet(Worksheet $sheet): void
    {
        $items = $this->defect->items
            ->sortBy('defect_item_id')
            ->values();

        $itemRowCount = max(self::MINIMUM_ITEM_ROWS, $items->count());
        $itemEndRow = 11 + $itemRowCount;
        $rowOffset = $itemRowCount - self::MINIMUM_ITEM_ROWS;
        $recommendationRow = 20 + $rowOffset;
        $recommendationTextStartRow = 21 + $rowOffset;
        $recommendationTextEndRow = 22 + $rowOffset;
        $notesStartRow = 23 + $rowOffset;
        $notesEndRow = 24 + $rowOffset;
        $approvedByRow = 25 + $rowOffset;
        $signatureNameRow = 27 + $rowOffset;
        $signatureTitleRow = 28 + $rowOffset;
        $formBottomRow = $signatureTitleRow + 1;

        $sheet->setTitle($this->title());
        $sheet->setShowGridlines(false);
        $sheet->getProtection()->setSheet(false);

        $sheet->getParent()->getDefaultStyle()->getFont()
            ->setName('Arial')
            ->setSize(7);

        $sheet->getColumnDimension('A')->setWidth(12);
        $sheet->getColumnDimension('B')->setWidth(11);
        $sheet->getColumnDimension('C')->setWidth(42);
        $sheet->getColumnDimension('D')->setWidth(17);
        $sheet->getColumnDimension('E')->setWidth(22);

        foreach ([1, 2, 3, 4, 5, 6] as $row) {
            $sheet->mergeCells("A{$row}:E{$row}");
        }

        $this->setText($sheet, 'A1', 'Republic of the Philippines');
        $this->setText($sheet, 'A2', 'Province of Davao del Norte');
        $this->setText($sheet, 'A3', 'Municipality of Carmen');
        $this->setText(
            $sheet,
            'A5',
            'JOB ORDER REQUEST FOR THE REPAIR AND MAINTENANCE OF'
        );
        $this->setText($sheet, 'A6', 'EQUIPMENT, VEHICLES AND BUILDING OF THE LGU');

        $sheet->mergeCells('A8:B8');
        $sheet->mergeCells('A9:B9');

        $this->setText($sheet, 'A8', 'OFFICE/DEPARTMENT');
        $this->setText($sheet, 'A9', 'DESCRIPTION/KIND');
        $department = trim((string) (
            $this->defect->department
            ?: $this->defect->reporter?->department
            ?: $this->defect->vehicle?->department
        ));
        $this->setText($sheet, 'C8', mb_strtoupper($department, 'UTF-8'));
        $this->setText($sheet, 'C9', (string) ($this->defect->vehicle?->plate_number ?? ''));
        $this->setText($sheet, 'E9', 'DATE');

        if ($this->defect->defect_date) {
            $sheet->setCellValue('E8', Date::PHPToExcel($this->defect->defect_date));
            $sheet->getStyle('E8')->getNumberFormat()->setFormatCode('mmmm d, yyyy');
        }

        $headers = ['QUANTITY', 'UNIT', 'PARTICULARS', 'EST.COST', 'REMARKS'];
        foreach ($headers as $columnIndex => $header) {
            $this->setText($sheet, chr(ord('A') + $columnIndex).'11', $header);
        }

        foreach ($items as $index => $item) {
            $row = 12 + $index;
            $sheet->setCellValue("A{$row}", (int) $item->quantity);
            $this->setText($sheet, "B{$row}", (string) $item->unit);
            $this->setText($sheet, "C{$row}", (string) $item->particulars);

            if ($item->estimated_cost !== null && $item->estimated_cost !== '') {
                $sheet->setCellValue("D{$row}", (float) $item->estimated_cost);
            }

            $this->setText($sheet, "E{$row}", (string) $item->remarks);
            $sheet->getRowDimension($row)->setRowHeight($this->itemRowHeight(
                (string) $item->particulars,
                (string) $item->remarks,
            ));
        }

        $sheet->mergeCells("A{$recommendationRow}:E{$recommendationRow}");
        $sheet->mergeCells("A{$recommendationTextStartRow}:E{$recommendationTextStartRow}");
        $sheet->mergeCells("A{$recommendationTextEndRow}:E{$recommendationTextEndRow}");
        $sheet->mergeCells("A{$notesStartRow}:E{$notesEndRow}");

        $this->setText($sheet, "A{$recommendationRow}", 'RECOMMENDATION:');
        $this->setText(
            $sheet,
            "A{$recommendationTextStartRow}",
            'I recommend for the immediate replacement of the above listed spare parts of'
        );
        $this->setText(
            $sheet,
            "A{$recommendationTextEndRow}",
            'assets to have worn-out due to fair wear and tear.'
        );

        $notes = trim((string) $this->defect->additional_notes);
        if ($notes !== '') {
            $this->setText($sheet, "A{$notesStartRow}", $notes);
        }

        $sheet->mergeCells("A{$signatureNameRow}:C{$signatureNameRow}");
        $sheet->mergeCells("A{$signatureTitleRow}:C{$signatureTitleRow}");
        $sheet->mergeCells("D{$approvedByRow}:E{$approvedByRow}");
        $sheet->mergeCells("D{$signatureNameRow}:E{$signatureNameRow}");
        $sheet->mergeCells("D{$signatureTitleRow}:E{$signatureTitleRow}");

        $this->setText($sheet, "D{$approvedByRow}", 'Recommended by:');
        $this->setText(
            $sheet,
            "A{$signatureNameRow}",
            mb_strtoupper((string) ($this->defect->reporter?->name ?? ''), 'UTF-8')
        );
        $this->setText($sheet, "A{$signatureTitleRow}", 'DRIVER');

        $maintenanceStaffName = $this->maintenanceStaffName();
        if ($maintenanceStaffName !== '') {
            $this->setText(
                $sheet,
                "D{$signatureNameRow}",
                mb_strtoupper($maintenanceStaffName, 'UTF-8')
            );
            $this->setText($sheet, "D{$signatureTitleRow}", 'MGDH I-GSO');
        }

        $this->applyStyles(
            $sheet,
            $itemEndRow,
            $recommendationRow,
            $recommendationTextStartRow,
            $recommendationTextEndRow,
            $notesStartRow,
            $notesEndRow,
            $approvedByRow,
            $signatureNameRow,
            $signatureTitleRow,
            $formBottomRow,
        );

        $this->applyPrintSetup($sheet, $formBottomRow);
    }

    private function applyStyles(
        Worksheet $sheet,
        int $itemEndRow,
        int $recommendationRow,
        int $recommendationTextStartRow,
        int $recommendationTextEndRow,
        int $notesStartRow,
        int $notesEndRow,
        int $approvedByRow,
        int $signatureNameRow,
        int $signatureTitleRow,
        int $formBottomRow,
    ): void {
        $sheet->getStyle("A1:E{$formBottomRow}")->getFont()
            ->setName('Arial')
            ->setSize(7);
        $sheet->getStyle("A1:E{$formBottomRow}")->getAlignment()
            ->setVertical(Alignment::VERTICAL_CENTER);
        $sheet->getStyle("A1:E{$formBottomRow}")->getBorders()->getOutline()
            ->setBorderStyle(Border::BORDER_THIN);

        $sheet->getStyle('A1:E3')->getAlignment()
            ->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $sheet->getStyle('A1:E3')->getFont()
            ->setSize(7)
            ->setItalic(true);
        $sheet->getStyle('A4:E4')->getAlignment()
            ->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $sheet->getStyle('A5:E6')->getAlignment()
            ->setHorizontal(Alignment::HORIZONTAL_CENTER)
            ->setWrapText(true);
        $sheet->getStyle('A5:E6')->getFont()->setBold(true)->setSize(9);

        $sheet->getStyle('A8:B9')->getFont()->setBold(false);
        $sheet->getStyle('A8:B9')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT);
        $sheet->getStyle('C8:C9')->getAlignment()
            ->setHorizontal(Alignment::HORIZONTAL_LEFT)
            ->setWrapText(true);
        $sheet->getStyle('C8')->getBorders()->getBottom()
            ->setBorderStyle(Border::BORDER_THIN);
        $sheet->getStyle('C8')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $sheet->getStyle('C8')->getFont()->setBold(true);
        $sheet->getStyle('C9')->getBorders()->getBottom()
            ->setBorderStyle(Border::BORDER_THIN);
        $sheet->getStyle('C9')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $sheet->getStyle('C9')->getFont()->setBold(true);
        $sheet->getStyle('E8:E9')->getBorders()->getAllBorders()
            ->setBorderStyle(Border::BORDER_NONE);
        $sheet->getStyle('E8:E9')->getBorders()->getRight()
            ->setBorderStyle(Border::BORDER_THIN);
        $sheet->getStyle('E9')->getBorders()->getTop()
            ->setBorderStyle(Border::BORDER_THIN);
        $sheet->getStyle('E8:E9')->getAlignment()
            ->setHorizontal(Alignment::HORIZONTAL_CENTER)
            ->setWrapText(true);
        $sheet->getStyle('E9')->getFont()->setBold(false);

        $sheet->getStyle("A11:E{$itemEndRow}")->getBorders()->getAllBorders()
            ->setBorderStyle(Border::BORDER_THIN);
        $sheet->getStyle('A11:E11')->getFont()->setBold(true)->setItalic(true);
        $sheet->getStyle('A11:E11')->getAlignment()
            ->setHorizontal(Alignment::HORIZONTAL_CENTER)
            ->setWrapText(true);
        $sheet->getStyle("A12:B{$itemEndRow}")->getAlignment()
            ->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $sheet->getStyle("C12:C{$itemEndRow}")->getAlignment()
            ->setHorizontal(Alignment::HORIZONTAL_LEFT)
            ->setVertical(Alignment::VERTICAL_TOP)
            ->setWrapText(true);
        $sheet->getStyle("D12:D{$itemEndRow}")->getAlignment()
            ->setHorizontal(Alignment::HORIZONTAL_RIGHT);
        $sheet->getStyle("D12:D{$itemEndRow}")->getNumberFormat()
            ->setFormatCode('#,##0.00');
        $sheet->getStyle("E12:E{$itemEndRow}")->getAlignment()
            ->setHorizontal(Alignment::HORIZONTAL_LEFT)
            ->setVertical(Alignment::VERTICAL_TOP)
            ->setWrapText(true);

        $sheet->getStyle("A{$recommendationRow}:E{$recommendationRow}")->getFont()->setBold(false);
        $sheet->getStyle("A{$recommendationTextStartRow}:E{$recommendationTextEndRow}")->getAlignment()
            ->setHorizontal(Alignment::HORIZONTAL_CENTER)
            ->setVertical(Alignment::VERTICAL_TOP)
            ->setWrapText(true);
        $sheet->getStyle("A{$recommendationTextStartRow}:E{$recommendationTextEndRow}")->getFont()
            ->setSize(8);
        $sheet->getStyle("A{$notesStartRow}:E{$notesEndRow}")->getAlignment()
            ->setHorizontal(Alignment::HORIZONTAL_LEFT)
            ->setVertical(Alignment::VERTICAL_TOP)
            ->setWrapText(true);

        $sheet->getStyle("A{$signatureNameRow}:C{$signatureTitleRow}")->getAlignment()
            ->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $sheet->getStyle("A{$signatureNameRow}:C{$signatureTitleRow}")->getFont()->setBold(true);
        $sheet->getStyle("D{$approvedByRow}:E{$approvedByRow}")->getAlignment()
            ->setHorizontal(Alignment::HORIZONTAL_LEFT);
        $sheet->getStyle("D{$signatureNameRow}:E{$signatureTitleRow}")->getAlignment()
            ->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $sheet->getStyle("D{$signatureNameRow}:E{$signatureNameRow}")->getFont()
            ->setBold(true)
            ->setUnderline(true);

        $sheet->getRowDimension(1)->setRowHeight(12);
        $sheet->getRowDimension(2)->setRowHeight(12);
        $sheet->getRowDimension(3)->setRowHeight(12);
        $sheet->getRowDimension(4)->setRowHeight(6);
        $sheet->getRowDimension(5)->setRowHeight(12);
        $sheet->getRowDimension(6)->setRowHeight(12);
        $sheet->getRowDimension(7)->setRowHeight(6);
        $sheet->getRowDimension(8)->setRowHeight(18);
        $sheet->getRowDimension(9)->setRowHeight(18);
        $sheet->getRowDimension(10)->setRowHeight(6);
        $sheet->getRowDimension(11)->setRowHeight(18);

        for ($row = 12; $row <= $itemEndRow; $row++) {
            if ($sheet->getRowDimension($row)->getRowHeight() < 0) {
                $sheet->getRowDimension($row)->setRowHeight(16);
            }
        }

        $sheet->getRowDimension($recommendationRow)->setRowHeight(20);
        $sheet->getRowDimension($recommendationTextStartRow)->setRowHeight(15);
        $sheet->getRowDimension($recommendationTextEndRow)->setRowHeight(15);

        $notesHeight = max(34, $this->wrappedHeight((string) $this->defect->additional_notes, 105));
        $sheet->getRowDimension($notesStartRow)->setRowHeight($notesHeight / 2);
        $sheet->getRowDimension($notesEndRow)->setRowHeight($notesHeight / 2);
        $sheet->getRowDimension($approvedByRow)->setRowHeight(16);
        $sheet->getRowDimension($signatureNameRow)->setRowHeight(16);
        $sheet->getRowDimension($signatureTitleRow)->setRowHeight(16);
    }

    private function applyPrintSetup(Worksheet $sheet, int $formBottomRow): void
    {
        $sheet->getPageSetup()
            ->setOrientation(PageSetup::ORIENTATION_PORTRAIT)
            ->setPaperSize(self::PAPER_SIZE)
            ->setFitToPage(true)
            ->setFitToWidth(1)
            ->setFitToHeight(0)
            ->setHorizontalCentered(true)
            ->setPrintArea("A1:E{$formBottomRow}");

        $sheet->getPageMargins()
            ->setTop(0.25)
            ->setRight(0.25)
            ->setBottom(0.25)
            ->setLeft(0.25)
            ->setHeader(0.1)
            ->setFooter(0.1);

        $sheet->setPrintGridlines(false);
    }

    private function itemRowHeight(string $particulars, string $remarks): float
    {
        $particularLines = $this->wrappedLineCount($particulars, 55);
        $remarksLines = $this->wrappedLineCount($remarks, 22);

        return min(409, max(16, max($particularLines, $remarksLines) * 12));
    }

    private function wrappedHeight(string $value, int $charactersPerLine): float
    {
        return min(409, max(20, $this->wrappedLineCount($value, $charactersPerLine) * 15));
    }

    private function wrappedLineCount(string $value, int $charactersPerLine): int
    {
        $lines = preg_split('/\R/u', $value) ?: [''];
        $count = 0;

        foreach ($lines as $line) {
            $count += max(1, (int) ceil(mb_strlen($line, 'UTF-8') / $charactersPerLine));
        }

        return max(1, $count);
    }

    private function maintenanceStaffName(): string
    {
        $confirmedBy = $this->defect->confirmedBy;
        if ($confirmedBy?->role === 'staff2') {
            return trim((string) $confirmedBy->name);
        }

        $creator = $this->defect->creator;
        if ($this->defect->created_by_role === 'staff2' && $creator?->role === 'staff2') {
            return trim((string) $creator->name);
        }

        $currentUser = auth()->user();
        if ($currentUser?->role === 'staff2') {
            return trim((string) $currentUser->name);
        }

        return trim((string) (User::query()
            ->where('role', 'staff2')
            ->where('is_active', true)
            ->orderBy('user_id')
            ->value('name') ?? ''));
    }

    private function setText(Worksheet $sheet, string $cell, string $value): void
    {
        $sheet->setCellValueExplicit($cell, $value, DataType::TYPE_STRING);
    }
}
