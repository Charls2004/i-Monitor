<?php

namespace Tests\Unit;

use App\Exports\GenericReportExport;
use Illuminate\Support\Collection;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PHPUnit\Framework\TestCase;

class GenericReportExportTest extends TestCase
{
    public function test_vehicle_file_number_is_bound_as_text(): void
    {
        $export = new GenericReportExport(new Collection(), ['type' => 'vehicle', 'headings' => []]);
        $spreadsheet = new Spreadsheet();
        $cell = $spreadsheet->getActiveSheet()->getCell('A1');

        $export->bindValue($cell, '0012');

        $this->assertSame('0012', $cell->getValue());
        $this->assertSame(DataType::TYPE_STRING, $cell->getDataType());
    }
}
