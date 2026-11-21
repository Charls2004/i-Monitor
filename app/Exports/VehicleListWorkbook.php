<?php

namespace App\Exports;

use DateTimeInterface;
use Illuminate\Support\Collection;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Reader\Xlsx as XlsxReader;
use PhpOffice\PhpSpreadsheet\Shared\Date;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\PageSetup;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class VehicleListWorkbook
{
    private const SHEETS = [
        'motorcycle' => 'motorcycle',
        'four_wheels' => 'fourwheel',
        'floater' => 'heavy eqipment',
    ];

    public function write(Collection $rows, string $category, DateTimeInterface $generatedAt, string $destination): void
    {
        $book = (new XlsxReader)->load(resource_path('exports/vehicle_list_report.xlsx'));
        $book->getDefaultStyle()->getFont()->setName('Calibri')->setSize(11);

        foreach (self::SHEETS as $type => $name) {
            $sheet = $book->getSheetByName($name);
            if (isset(self::SHEETS[$category]) && $type !== $category) {
                $book->removeSheetByIndex($book->getIndex($sheet));
                continue;
            }

            $this->fillSheet($sheet, $rows->get($type, []), $type, $generatedAt);
        }

        $book->setActiveSheetIndex(0);
        (new Xlsx($book))->save($destination);
    }

    private function fillSheet(Worksheet $sheet, array $rows, string $type, DateTimeInterface $generatedAt): void
    {
        $heavy = $type === 'floater';
        $header = $heavy ? 2 : 4;
        $lastColumn = $heavy ? 'E' : 'I';
        $border = $heavy ? Border::BORDER_MEDIUM : Border::BORDER_THIN;
        $dateColumns = $heavy ? ['E'] : ['E', 'F', 'H'];

        // Discard sample records and their preformatted rows from the template.
        if ($sheet->getHighestRow() > $header) {
            $sheet->removeRow($header + 1, $sheet->getHighestRow() - $header);
        }

        $widths = $heavy
            ? ['B' => 26.63, 'C' => 11.36, 'D' => 20.91, 'E' => 16.45]
            : array_combine(range('A', 'I'), [$type === 'motorcycle' ? 5.09 : 6.73, 18.73, 15, 14, 23.18, 19.09, 27.09, 19.27, 11.91]);
        foreach ($widths as $column => $width) {
            $sheet->getColumnDimension($column)->setWidth($width);
        }

        $page = $sheet->getPageSetup();
        $page->setPaperSize(PageSetup::PAPERSIZE_LEGAL)
            ->setOrientation($heavy ? PageSetup::ORIENTATION_PORTRAIT : PageSetup::ORIENTATION_LANDSCAPE);
        $margins = $sheet->getPageMargins();
        $margins->setLeft(0.7)->setRight(0.7)->setTop(0.75)->setBottom(0.75)->setHeader(0.3)->setFooter(0.3);
        $sheet->getHeaderFooter()->setOddFooter('&L&"Calibri,Regular"&11Prepared by:');
        $sheet->setSelectedCells('A1');

        if ($heavy) {
            $sheet->getRowDimension(1)->setRowHeight(15);
            $sheet->getStyle('A1:E1')->getBorders()->getOutline()->setBorderStyle($border);
        } else {
            $sheet->setCellValue('A3', 'AS OF '.strtoupper($generatedAt->format('F j, Y')));
            $sheet->setCellValue('H4', 'INSURANCE DURE');
            if ($type === 'four_wheels') {
                $sheet->setCellValue('C4', 'TYPE OF FOUR-WHEEL VEHICLE');
            }
            $sheet->getStyle('A1')->getFont()->getColor()->setRGB('FF0000');
        }

        $sheet->getStyle("A1:{$lastColumn}".($header - 1))->getFont()->setBold(true);
        $sheet->getRowDimension($header)->setRowHeight($heavy ? 29.5 : 35.5);
        $headerStyle = $sheet->getStyle("A{$header}:{$lastColumn}{$header}");
        $headerStyle->getFont()->setBold(!$heavy);
        $headerStyle->getAlignment()->setWrapText(true);
        $headerStyle->getFill()->setFillType($heavy ? Fill::FILL_NONE : Fill::FILL_SOLID);
        if (!$heavy) {
            $headerStyle->getFill()->getStartColor()->setRGB('FBE5D6');
        }

        $lastRow = $header + count($rows);
        $sheet->getStyle("A1:{$lastColumn}{$lastRow}")->applyFromArray([
            'font' => ['name' => 'Calibri', 'size' => 11],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_CENTER,
                'vertical' => Alignment::VERTICAL_CENTER,
            ],
        ]);
        $sheet->getStyle("A{$header}:{$lastColumn}{$lastRow}")->getBorders()->getAllBorders()->setBorderStyle($border);
        $page->setPrintArea("A1:{$lastColumn}{$lastRow}");

        foreach ($rows as $index => $values) {
            $row = $header + 1 + $index;
            foreach ($values as $offset => $value) {
                if ($value === null || $value === '') {
                    continue;
                }

                $column = Coordinate::stringFromColumnIndex($offset + 1);
                $cell = $column.$row;
                if (in_array($column, $dateColumns, true)) {
                    $sheet->setCellValueExplicit($cell, Date::stringToExcel($value), DataType::TYPE_NUMERIC);
                    $sheet->getStyle($cell)->getNumberFormat()->setFormatCode('yyyy-mm-dd');
                } else {
                    $sheet->setCellValueExplicit($cell, (string) $value, DataType::TYPE_STRING);
                    if ($column === 'A') {
                        $sheet->getStyle($cell)->getNumberFormat()->setFormatCode('@');
                    }
                }
            }
        }
    }
}
