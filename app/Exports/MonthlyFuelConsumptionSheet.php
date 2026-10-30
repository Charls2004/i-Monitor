<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\PageSetup;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class MonthlyFuelConsumptionSheet implements FromArray, WithEvents, WithTitle
{
    private const FIRST_MONTH_COLUMN = 'C';

    private const LAST_MONTH_COLUMN = 'N';

    // Long bond / Folio (8.5 x 13 in). Alternatives: Letter, A4, or switch to landscape orientation.
    private const LONG_BOND_PAPER_SIZE = PageSetup::PAPERSIZE_FOLIO;

    /** @param  array<string, mixed>  $report */
    public function __construct(
        private readonly array $report,
        private readonly string $metric,
    ) {
    }

    public function array(): array
    {
        return [[]];
    }

    public function title(): string
    {
        return $this->metric === 'liters' ? 'Fuel Liters' : 'Fuel Cost (PHP)';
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
        $sheet->setTitle($this->title());
        $sheet->setShowGridlines(false);
        $sheet->getProtection()->setSheet(false);
        $sheet->getParent()->getDefaultStyle()->getFont()->setName('Arial')->setSize(10);

        $sheet->getColumnDimension('A')->setWidth(34);
        $sheet->getColumnDimension('B')->setWidth(9);
        foreach (range('C', 'N') as $column) {
            $sheet->getColumnDimension($column)->setWidth(13);
        }

        $sheet->mergeCells('A3:N3');
        $sheet->mergeCells('A4:N4');
        $this->setText($sheet, 'A3', $this->report['title']);
        if ($this->metric === 'liters') {
            $this->setText($sheet, 'A4', 'LITERS');
        }

        $headers = [
            'VEHICLE PLATE NO.', 'UNIT', 'JAN', 'FEB', 'MARCH', 'APRIL', 'MAY', 'JUNE',
            'JULY', 'AUGUST', 'SEPTEMBER', 'OCTOBER', 'NOVEMBER', 'DECEMBER',
        ];
        foreach ($headers as $index => $header) {
            $this->setText($sheet, $this->column($index + 1).'5', $header);
        }

        $row = 6;
        $firstDetailRow = $row;
        foreach ($this->report['categories'] as $category) {
            $sheet->mergeCells("A{$row}:N{$row}");
            $this->setText($sheet, "A{$row}", mb_strtoupper($category['name']));
            $sheet->getStyle("A{$row}:N{$row}")->getFill()
                ->setFillType(Fill::FILL_SOLID)
                ->getStartColor()->setARGB('FFF2DF00');
            $sheet->getStyle("A{$row}:N{$row}")->getFont()->setBold(true);
            $row++;

            foreach ($category['assets'] as $index => $asset) {
                $label = ($index + 1).'. '.$asset['identifier'];
                if ($asset['descriptor'] && ! str_contains(mb_strtolower($label), mb_strtolower($asset['descriptor']))) {
                    $label .= ' '.$asset['descriptor'];
                }

                $this->setText($sheet, "A{$row}", $label);
                $this->setText($sheet, "B{$row}", 'LTRS');

                foreach (range(1, 12) as $month) {
                    $value = $asset['months'][$month][$this->metric] ?? null;
                    if ($value !== null) {
                        $sheet->setCellValue($this->column($month + 2).$row, (float) $value);
                    }
                }
                $row++;
            }
        }

        $lastDetailRow = max($firstDetailRow, $row - 1);
        $totalRow = $row;
        $this->setText($sheet, "A{$totalRow}", 'TOTAL');
        $sheet->mergeCells("A{$totalRow}:B{$totalRow}");
        foreach (range('C', 'N') as $column) {
            $formula = $this->report['categories'] === []
                ? '=SUM(0)'
                : "=SUM({$column}{$firstDetailRow}:{$column}{$lastDetailRow})";
            $sheet->setCellValue("{$column}{$totalRow}", $formula);
        }

        $grandTotalRow = $totalRow + 2;
        $sheet->mergeCells("A{$grandTotalRow}:M{$grandTotalRow}");
        $grandLabel = $this->metric === 'liters'
            ? "GRAND TOTAL OF LITERS AS OF JAN TO {$this->report['last_month_label']} {$this->report['year_label']}"
            : "GRAND TOTAL AMOUNT AS OF JAN TO {$this->report['last_month_label']} {$this->report['year_label']}";
        $this->setText($sheet, "A{$grandTotalRow}", $grandLabel);
        $sheet->setCellValue("N{$grandTotalRow}", "=SUM(C{$totalRow}:N{$totalRow})");

        $signatureLabelRow = $grandTotalRow + 4;
        $signatureNameRow = $signatureLabelRow + 3;
        $signatureTitleRow = $signatureNameRow + 1;
        $this->setText($sheet, "A{$signatureLabelRow}", 'Prepared by:');
        $this->setText($sheet, "J{$signatureLabelRow}", 'Approve By:');
        $sheet->mergeCells("A{$signatureNameRow}:D{$signatureNameRow}");
        $sheet->mergeCells("A{$signatureTitleRow}:D{$signatureTitleRow}");
        $sheet->mergeCells("J{$signatureNameRow}:N{$signatureNameRow}");
        $this->setText($sheet, "A{$signatureNameRow}", (string) config('fuel_reports.prepared_by.name'));
        $this->setText($sheet, "A{$signatureTitleRow}", (string) config('fuel_reports.prepared_by.title'));
        $this->setText($sheet, "J{$signatureNameRow}", (string) config('fuel_reports.approved_by.name'));

        $this->applyStyles($sheet, $totalRow, $grandTotalRow, $signatureNameRow, $signatureTitleRow);
        $this->applyPrintSetup($sheet, $signatureTitleRow);
    }

    private function applyStyles(
        Worksheet $sheet,
        int $totalRow,
        int $grandTotalRow,
        int $signatureNameRow,
        int $signatureTitleRow,
    ): void {
        $sheet->getStyle("A1:N{$signatureTitleRow}")->getFont()->setName('Arial')->setSize(10);
        $sheet->getStyle("A1:N{$totalRow}")->getBorders()->getAllBorders()
            ->setBorderStyle(Border::BORDER_THIN)
            ->getColor()->setARGB('FF4B5563');
        $sheet->getStyle('A3:N3')->getFill()
            ->setFillType(Fill::FILL_SOLID)
            ->getStartColor()->setARGB('FFF2DF00');
        $sheet->getStyle('A3:N3')->getFont()->setBold(true)->setSize(12);
        $sheet->getStyle('A3:N5')->getAlignment()
            ->setHorizontal(Alignment::HORIZONTAL_CENTER)
            ->setVertical(Alignment::VERTICAL_CENTER);
        $sheet->getStyle('A5:N5')->getFont()->setBold(true);
        $sheet->getStyle('A5:N5')->getAlignment()->setWrapText(true);
        $sheet->getStyle("A6:A{$totalRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT);
        $sheet->getStyle("B6:B{$totalRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $sheet->getStyle("C6:N{$totalRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
        $sheet->getStyle("C6:N{$totalRow}")->getNumberFormat()->setFormatCode('#,##0.00');
        $sheet->getStyle("A{$totalRow}:N{$totalRow}")->getFont()->setBold(true);
        $sheet->getStyle("A{$grandTotalRow}:N{$grandTotalRow}")->getFont()
            ->setBold(true)
            ->getColor()->setARGB('FFC00000');
        $sheet->getStyle("N{$grandTotalRow}")->getNumberFormat()->setFormatCode('#,##0.00');
        $sheet->getStyle("A{$signatureNameRow}:D{$signatureTitleRow}")->getAlignment()
            ->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $sheet->getStyle("J{$signatureNameRow}:N{$signatureNameRow}")->getAlignment()
            ->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $sheet->getStyle("A{$signatureNameRow}:N{$signatureNameRow}")->getFont()->setBold(true);

        $sheet->getRowDimension(1)->setRowHeight(18);
        $sheet->getRowDimension(2)->setRowHeight(18);
        $sheet->getRowDimension(3)->setRowHeight(24);
        $sheet->getRowDimension(4)->setRowHeight(19);
        $sheet->getRowDimension(5)->setRowHeight(28);
        $sheet->freezePane('C6');
    }

    private function applyPrintSetup(Worksheet $sheet, int $lastRow): void
    {
        $sheet->getPageSetup()
            ->setOrientation(PageSetup::ORIENTATION_PORTRAIT)
            ->setPaperSize(self::LONG_BOND_PAPER_SIZE)
            ->setFitToPage(true)
            ->setFitToWidth(1)
            ->setFitToHeight(0)
            ->setHorizontalCentered(true)
            ->setRowsToRepeatAtTopByStartAndEnd(3, 5)
            ->setPrintArea("A1:N{$lastRow}");

        $sheet->getPageMargins()
            ->setTop(0.25)
            ->setRight(0.25)
            ->setBottom(0.25)
            ->setLeft(0.25)
            ->setHeader(0.1)
            ->setFooter(0.1);
        $sheet->setPrintGridlines(false);
    }

    private function setText(Worksheet $sheet, string $cell, string $value): void
    {
        if (preg_match('/^[=+\-@]/u', $value) === 1) {
            $value = "'".$value;
        }

        $sheet->setCellValueExplicit($cell, $value, DataType::TYPE_STRING);
    }

    private function column(int $index): string
    {
        return chr(ord('A') + $index - 1);
    }
}
