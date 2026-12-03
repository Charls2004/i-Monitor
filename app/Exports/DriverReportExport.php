<?php

namespace App\Exports;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\PageSetup;

class DriverReportExport implements FromArray, WithEvents, WithTitle
{
    public function __construct(
        private readonly Collection $rows,
        private readonly string $periodLabel,
        private readonly string $dueType = 'registration',
    )
    {
    }

    public function array(): array
    {
        return [];
    }

    public function title(): string
    {
        return $this->dueType === 'insurance' ? 'Insurance Due Report' : 'Registration Due Report';
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event): void {
                $sheet = $event->sheet->getDelegate();
                $sheet->mergeCells('A1:H1');
                $sheet->setCellValue('A1', $this->periodLabel.' REPORT OF MOTOR VEHICLES');
                $sheet->fromArray(['No.', 'Type of Vehicles', 'Plate No.', $this->dueType === 'insurance' ? 'Insurance Due' : 'Registration Due', 'Assigned To', 'Remarks', 'Status', 'Issue / Renewal Date'], null, 'A3');

                foreach ($this->rows as $index => $row) {
                    $sheet->fromArray(array_slice($row, 0, 8), null, 'A'.($index + 4));
                }

                $lastRow = $this->rows->count() + 3;
                $summaryRow = $lastRow + 2;
                $renewed = $this->rows->where('renewed', true)->count();
                $due = $this->rows->where('due', true)->count();
                $sheet->setCellValue("E{$summaryRow}", 'Total of Vehicles');
                $sheet->setCellValue("F{$summaryRow}", $this->rows->pluck('vehicle_id')->unique()->count());
                $sheet->setCellValue('E'.($summaryRow + 1), 'Total document records');
                $sheet->setCellValue('F'.($summaryRow + 1), $this->rows->count());
                $sheet->setCellValue('E'.($summaryRow + 2), 'Issued / renewed records');
                $sheet->setCellValue('F'.($summaryRow + 2), $renewed);
                $sheet->setCellValue('E'.($summaryRow + 3), 'Expiring / expired records');
                $sheet->setCellValue('F'.($summaryRow + 3), $due);
                $noteRow = $summaryRow + 5;
                $sheet->mergeCells("A{$noteRow}:H{$noteRow}");
                $sheet->setCellValue("A{$noteRow}", 'One row per document record. A record may be issued and expiring in the same period; status is as of the report date.');
                $sheet->getStyle("A{$noteRow}")->getAlignment()->setWrapText(true);
                $sheet->getRowDimension($noteRow)->setRowHeight(30);

                $sheet->getStyle('A1:H1')->getFont()->setBold(true)->setSize(16);
                $sheet->getStyle('A1:H1')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $sheet->getStyle('A3:H3')->applyFromArray([
                    'font' => ['bold' => true],
                    'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => 'FFD9EAF7']],
                    'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
                ]);
                $sheet->getStyle('A3:H'.max(3, $lastRow))->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);
                $sheet->getStyle("E{$summaryRow}:F".($summaryRow + 3))->getFont()->setBold(true);
                foreach (['A' => 8, 'B' => 26, 'C' => 18, 'D' => 20, 'E' => 28, 'F' => 32, 'G' => 22, 'H' => 24] as $column => $width) {
                    $sheet->getColumnDimension($column)->setWidth($width);
                }
                $sheet->getStyle('B4:H'.max(4, $lastRow))->getAlignment()->setWrapText(true);
                $sheet->getPageSetup()->setOrientation(PageSetup::ORIENTATION_LANDSCAPE);
                $sheet->getPageSetup()->setFitToWidth(1);
                $sheet->getPageSetup()->setFitToHeight(0);
                $sheet->getPageSetup()->setPrintArea('A1:H'.$noteRow);
            },
        ];
    }
}
