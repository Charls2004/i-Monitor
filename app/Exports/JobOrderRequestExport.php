<?php

namespace App\Exports;

use App\Models\DefectReport;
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
    private const MINIMUM_ITEM_ROWS = 14;

    // Short bond / Letter (8.5 x 11 in). Alternatives: Legal for long bond (8.5 x 13 in), A4 for ISO A4.
    private const PAPER_SIZE = PageSetup::PAPERSIZE_LETTER;

    public function __construct(
        private readonly DefectReport $defect,
    ) {
        $this->defect->loadMissing(['vehicle', 'reporter', 'items']);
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
        $itemEndRow = 10 + $itemRowCount;
        $rowOffset = $itemRowCount - self::MINIMUM_ITEM_ROWS;
        $recommendationRow = 26 + $rowOffset;
        $recommendationTextStartRow = 27 + $rowOffset;
        $recommendationTextEndRow = 28 + $rowOffset;
        $notesStartRow = 29 + $rowOffset;
        $notesEndRow = 30 + $rowOffset;
        $approvedByRow = 32 + $rowOffset;
        $signatureNameRow = 34 + $rowOffset;
        $signatureTitleRow = 35 + $rowOffset;
        $formBottomRow = $signatureTitleRow + 2;

        $sheet->setTitle($this->title());
        $sheet->setShowGridlines(false);
        $sheet->getProtection()->setSheet(false);

        $sheet->getParent()->getDefaultStyle()->getFont()
            ->setName('Arial')
            ->setSize(10);

        $sheet->getColumnDimension('A')->setWidth(12);
        $sheet->getColumnDimension('B')->setWidth(11);
        $sheet->getColumnDimension('C')->setWidth(42);
        $sheet->getColumnDimension('D')->setWidth(17);
        $sheet->getColumnDimension('E')->setWidth(22);

        foreach ([1, 2, 3, 4, 5] as $row) {
            $sheet->mergeCells("A{$row}:E{$row}");
        }

        $this->setText($sheet, 'A1', 'Republic of the Philippines');
        $this->setText($sheet, 'A2', 'Province of Davao del Norte');
        $this->setText($sheet, 'A3', 'Municipality of Carmen');
        if ($this->defect->isRevised()) {
            $this->setText($sheet, 'A4', 'Edited after decline: print a new copy for signature');
        }
        $this->setText(
            $sheet,
            'A5',
            'JOB ORDER REQUEST FOR THE REPAIR AND MAINTENANCE OF EQUIPMENT, VEHICLES AND BUILDING OF THE LGU'
        );

        $sheet->mergeCells('A7:B7');
        $sheet->mergeCells('C7:D7');
        $sheet->mergeCells('A8:B8');
        $sheet->mergeCells('C8:D8');

        $this->setText($sheet, 'A7', 'OFFICE/DEPARTMENT');
        $this->setText($sheet, 'A8', 'DESCRIPTION/KIND');
        $this->setText($sheet, 'E7', 'DATE');
        // C7:D7 intentionally remains empty so the office can complete it manually.
        // C8:D8 intentionally remains empty so the office can complete it manually.

        if ($this->defect->defect_date) {
            $sheet->setCellValue('E8', Date::PHPToExcel($this->defect->defect_date));
            $sheet->getStyle('E8')->getNumberFormat()->setFormatCode('mmmm d, yyyy');
        }

        $headers = ['QUANTITY', 'UNIT', 'PARTICULARS', 'ESTIMATED COST', 'REMARKS'];
        foreach ($headers as $columnIndex => $header) {
            $this->setText($sheet, chr(ord('A') + $columnIndex).'10', $header);
        }

        foreach ($items as $index => $item) {
            $row = 11 + $index;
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
        $sheet->mergeCells("A{$recommendationTextStartRow}:E{$recommendationTextEndRow}");
        $sheet->mergeCells("A{$notesStartRow}:E{$notesEndRow}");

        $this->setText($sheet, "A{$recommendationRow}", 'RECOMMENDATION:');
        $recommendation = 'I recommend for the immediate replacement of the above listed spare parts of assets to have worn-out due to fair wear and tear.';
        $this->setText($sheet, "A{$recommendationTextStartRow}", $recommendation);

        $notes = trim((string) $this->defect->additional_notes);
        if ($notes !== '') {
            $this->setText($sheet, "A{$notesStartRow}", $notes);
        }

        $this->setText($sheet, "E{$approvedByRow}", 'Approved by:');
        $this->setText(
            $sheet,
            "B{$signatureNameRow}",
            mb_strtoupper((string) ($this->defect->reporter?->name ?? ''), 'UTF-8')
        );
        $this->setText($sheet, "B{$signatureTitleRow}", 'DRIVER');
        // E34/E35 (shifted when extra item rows exist) intentionally remain empty for manual completion.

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
            ->setSize(10);
        $sheet->getStyle("A1:E{$formBottomRow}")->getAlignment()
            ->setVertical(Alignment::VERTICAL_CENTER);
        $sheet->getStyle("A1:E{$formBottomRow}")->getBorders()->getOutline()
            ->setBorderStyle(Border::BORDER_THIN);

        $sheet->getStyle('A1:E3')->getAlignment()
            ->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $sheet->getStyle('A4:E4')->getAlignment()
            ->setHorizontal(Alignment::HORIZONTAL_CENTER);
        if ($this->defect->isRevised()) {
            $sheet->getStyle('A4:E4')->getFont()->setBold(true)->getColor()->setARGB('FF92400E');
        }
        $sheet->getStyle('A5:E5')->getAlignment()
            ->setHorizontal(Alignment::HORIZONTAL_CENTER)
            ->setWrapText(true);
        $sheet->getStyle('A5:E5')->getFont()->setBold(true);

        $sheet->getStyle('A7:B8')->getFont()->setBold(true);
        $sheet->getStyle('A7:B8')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT);
        $sheet->getStyle('C7:D8')->getAlignment()
            ->setHorizontal(Alignment::HORIZONTAL_LEFT)
            ->setWrapText(true);
        $sheet->getStyle('C7:D7')->getBorders()->getBottom()
            ->setBorderStyle(Border::BORDER_THIN);
        $sheet->getStyle('C8:D8')->getBorders()->getBottom()
            ->setBorderStyle(Border::BORDER_THIN);
        $sheet->getStyle('E7:E8')->getBorders()->getAllBorders()
            ->setBorderStyle(Border::BORDER_THIN);
        $sheet->getStyle('E7:E8')->getAlignment()
            ->setHorizontal(Alignment::HORIZONTAL_CENTER)
            ->setWrapText(true);
        $sheet->getStyle('E7')->getFont()->setBold(true);

        $sheet->getStyle("A10:E{$itemEndRow}")->getBorders()->getAllBorders()
            ->setBorderStyle(Border::BORDER_THIN);
        $sheet->getStyle('A10:E10')->getFont()->setBold(true);
        $sheet->getStyle('A10:E10')->getAlignment()
            ->setHorizontal(Alignment::HORIZONTAL_CENTER)
            ->setWrapText(true);
        $sheet->getStyle("A11:B{$itemEndRow}")->getAlignment()
            ->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $sheet->getStyle("C11:C{$itemEndRow}")->getAlignment()
            ->setHorizontal(Alignment::HORIZONTAL_LEFT)
            ->setVertical(Alignment::VERTICAL_TOP)
            ->setWrapText(true);
        $sheet->getStyle("D11:D{$itemEndRow}")->getAlignment()
            ->setHorizontal(Alignment::HORIZONTAL_RIGHT);
        $sheet->getStyle("D11:D{$itemEndRow}")->getNumberFormat()
            ->setFormatCode('#,##0.00');
        $sheet->getStyle("E11:E{$itemEndRow}")->getAlignment()
            ->setHorizontal(Alignment::HORIZONTAL_LEFT)
            ->setVertical(Alignment::VERTICAL_TOP)
            ->setWrapText(true);

        $sheet->getStyle("A{$recommendationRow}:E{$recommendationRow}")->getFont()->setBold(true);
        $sheet->getStyle("A{$recommendationTextStartRow}:E{$recommendationTextEndRow}")->getAlignment()
            ->setHorizontal(Alignment::HORIZONTAL_LEFT)
            ->setVertical(Alignment::VERTICAL_TOP)
            ->setWrapText(true);
        $sheet->getStyle("A{$notesStartRow}:E{$notesEndRow}")->getAlignment()
            ->setHorizontal(Alignment::HORIZONTAL_LEFT)
            ->setVertical(Alignment::VERTICAL_TOP)
            ->setWrapText(true);

        $sheet->getStyle("B{$signatureNameRow}:B{$signatureTitleRow}")->getAlignment()
            ->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $sheet->getStyle("B{$signatureNameRow}:B{$signatureTitleRow}")->getFont()->setBold(true);
        $sheet->getStyle("E{$approvedByRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT);

        $sheet->getRowDimension(1)->setRowHeight(15);
        $sheet->getRowDimension(2)->setRowHeight(15);
        $sheet->getRowDimension(3)->setRowHeight(15);
        $sheet->getRowDimension(4)->setRowHeight($this->defect->isRevised() ? 20 : 8);
        $sheet->getRowDimension(5)->setRowHeight(30);
        $sheet->getRowDimension(6)->setRowHeight(8);
        $sheet->getRowDimension(7)->setRowHeight(22);
        $sheet->getRowDimension(8)->setRowHeight(22);
        $sheet->getRowDimension(9)->setRowHeight(8);
        $sheet->getRowDimension(10)->setRowHeight(28);

        for ($row = 11; $row <= $itemEndRow; $row++) {
            if ($sheet->getRowDimension($row)->getRowHeight() < 0) {
                $sheet->getRowDimension($row)->setRowHeight(20);
            }
        }

        $sheet->getRowDimension($recommendationRow)->setRowHeight(20);
        $recommendationHeight = $this->wrappedHeight(
            'I recommend for the immediate replacement of the above listed spare parts of assets to have worn-out due to fair wear and tear.',
            105,
        );
        $sheet->getRowDimension($recommendationTextStartRow)->setRowHeight($recommendationHeight / 2);
        $sheet->getRowDimension($recommendationTextEndRow)->setRowHeight($recommendationHeight / 2);

        $notesHeight = max(34, $this->wrappedHeight((string) $this->defect->additional_notes, 105));
        $sheet->getRowDimension($notesStartRow)->setRowHeight($notesHeight / 2);
        $sheet->getRowDimension($notesEndRow)->setRowHeight($notesHeight / 2);
        $sheet->getRowDimension($approvedByRow)->setRowHeight(20);
        $sheet->getRowDimension($signatureNameRow)->setRowHeight(20);
        $sheet->getRowDimension($signatureTitleRow)->setRowHeight(20);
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
        $particularLines = $this->wrappedLineCount($particulars, 45);
        $remarksLines = $this->wrappedLineCount($remarks, 22);

        return min(409, max(20, max($particularLines, $remarksLines) * 15));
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

    private function setText(Worksheet $sheet, string $cell, string $value): void
    {
        $sheet->setCellValueExplicit($cell, $value, DataType::TYPE_STRING);
    }
}
