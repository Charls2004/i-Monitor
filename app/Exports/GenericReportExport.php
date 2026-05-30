<?php

namespace App\Exports;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithTitle;

class GenericReportExport implements FromCollection, WithHeadings, WithTitle
{
    public function __construct(
        private readonly Collection $rows,
        private readonly array $config
    ) {
    }

    public function collection(): Collection
    {
        return $this->rows;
    }

    public function headings(): array
    {
        return $this->config['headings'];
    }

    public function title(): string
    {
        return ucfirst($this->config['type'] ?? 'Report');
    }
}
