<?php

namespace App\Exports;

use Carbon\CarbonInterface;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Shared\Date;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\PageSetup;

class MaintenanceLogsExport implements FromArray, WithEvents, WithTitle
{
    public function __construct(
        private readonly Collection $rows,
        private readonly string $periodLabel,
        private readonly CarbonInterface $generatedAt,
    ) {
    }

    public function array(): array
    {
        return [];
    }

    public function title(): string
    {
        return 'maintenance logs';
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event): void {
                $sheet = $event->sheet->getDelegate();
                $headings = ['REFERENCE NO.', 'SEVERITY', 'PLATE NUMBER', 'DRIVER', 'DESCRIPTION', 'DATE', 'STATUS', 'ITEM COST', 'REQUEST TOTAL'];

                $sheet->mergeCells('A1:I1');
                $sheet->mergeCells('A2:I2');
                $sheet->mergeCells('A3:I3');
                $sheet->setCellValue('A1', 'MAINTENANCE AND DEFECT REQUEST LOGS');
                $sheet->setCellValue('A2', 'LIST OF PAID AND UNPAID REQUESTS '.$this->periodLabel);
                $sheet->setCellValue('A3', 'AS OF '.strtoupper($this->generatedAt->format('F j, Y')));
                $sheet->fromArray($headings, null, 'A4');

                $rowNumber = 5;
                foreach ($this->rows as $row) {
                    if ($row['reference'] !== '') {
                        $sheet->setCellValueExplicit("A{$rowNumber}", (string) $row['reference'], DataType::TYPE_STRING);
                    }
                    $sheet->setCellValue("B{$rowNumber}", $row['severity']);
                    $sheet->setCellValue("C{$rowNumber}", $row['plate_number']);
                    $sheet->setCellValue("D{$rowNumber}", $row['driver']);
                    $sheet->setCellValue("E{$rowNumber}", $row['description']);
                    $sheet->setCellValue("F{$rowNumber}", Date::dateTimeToExcel($row['date']));
                    $sheet->setCellValue("G{$rowNumber}", $row['status']);
                    $sheet->setCellValue("H{$rowNumber}", (float) $row['item_cost']);
                    if ($row['request_total'] !== null) {
                        $sheet->setCellValue("I{$rowNumber}", (float) $row['request_total']);
                        $sheet->getStyle("I{$rowNumber}")->getFont()->setBold(true);
                    }
                    $rowNumber++;
                }

                $grandTotalRow = $rowNumber;
                $lastDataRow = $grandTotalRow - 1;
                $sheet->setCellValue("E{$grandTotalRow}", 'GRAND TOTAL');
                $sheet->setCellValue("H{$grandTotalRow}", $lastDataRow >= 5 ? "=SUM(H5:H{$lastDataRow})" : 0);
                $sheet->setCellValue("I{$grandTotalRow}", $lastDataRow >= 5 ? "=SUM(I5:I{$lastDataRow})" : 0);

                $sheet->getParent()->getDefaultStyle()->getFont()->setName('Calibri')->setSize(11);
                $sheet->getStyle('A1:I3')->getFont()->setBold(true);
                $sheet->getStyle('A1:I3')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $sheet->getStyle('A1')->getFont()->getColor()->setARGB('FFFF0000');

                $sheet->getRowDimension(4)->setRowHeight(35.5);
                $sheet->getStyle('A4:I4')->applyFromArray([
                    'font' => ['bold' => true],
                    'alignment' => [
                        'horizontal' => Alignment::HORIZONTAL_CENTER,
                        'vertical' => Alignment::VERTICAL_CENTER,
                        'wrapText' => true,
                    ],
                    'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => 'FFFBE5D6']],
                ]);

                $border = ['borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]]];
                $sheet->getStyle("A4:I{$grandTotalRow}")->applyFromArray($border);
                if ($lastDataRow >= 5) {
                    $sheet->getStyle("A5:I{$lastDataRow}")->getAlignment()
                        ->setHorizontal(Alignment::HORIZONTAL_CENTER)
                        ->setVertical(Alignment::VERTICAL_CENTER);
                    $sheet->getStyle("D5:E{$lastDataRow}")->getAlignment()
                        ->setHorizontal(Alignment::HORIZONTAL_LEFT)
                        ->setWrapText(true);
                    $sheet->getStyle("F5:F{$lastDataRow}")->getNumberFormat()->setFormatCode('yyyy-mm-dd');
                    $sheet->getStyle("H5:I{$lastDataRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
                    $sheet->getStyle("H5:I{$lastDataRow}")->getNumberFormat()->setFormatCode('#,##0.00');
                }

                $sheet->getStyle("E{$grandTotalRow}:I{$grandTotalRow}")->getFont()->setBold(true);
                $sheet->getStyle("E{$grandTotalRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
                $sheet->getStyle("H{$grandTotalRow}:I{$grandTotalRow}")->getNumberFormat()->setFormatCode('#,##0.00');

                foreach (['A' => 14, 'B' => 14, 'C' => 18, 'D' => 26, 'E' => 40, 'F' => 14, 'G' => 12, 'H' => 14, 'I' => 16] as $column => $width) {
                    $sheet->getColumnDimension($column)->setWidth($width);
                }

                $sheet->getPageSetup()
                    ->setPaperSize(PageSetup::PAPERSIZE_LEGAL)
                    ->setOrientation(PageSetup::ORIENTATION_LANDSCAPE);
                $sheet->getPageMargins()
                    ->setLeft(0.7)->setRight(0.7)
                    ->setTop(0.75)->setBottom(0.75)
                    ->setHeader(0.3)->setFooter(0.3);
                $sheet->getHeaderFooter()->setOddFooter('&LPrepared by:');
            },
        ];
    }
}
