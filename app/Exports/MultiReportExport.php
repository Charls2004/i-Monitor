<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\WithMultipleSheets;

class MultiReportExport implements WithMultipleSheets
{
    public function __construct(
        private readonly array $data
    ) {}

    public function sheets(): array
    {
        $sheets = [];
        foreach ($this->data as $type => $rows) {
            $config = ReportConfig::for($type);
            $config['type'] = $type;
            $sheets[] = new GenericReportExport($rows, $config);
        }
        return $sheets;
    }
}
