<?php

namespace App\Exports;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\WithCustomValueBinder;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Cell\Cell;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Cell\DefaultValueBinder;

class GenericReportExport extends DefaultValueBinder implements FromCollection, WithCustomValueBinder, WithHeadings, WithTitle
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

    public function bindValue(Cell $cell, $value): bool
    {
        if (($this->config['type'] ?? null) === 'vehicle' && $cell->getColumn() === 'A') {
            $cell->setValueExplicit((string) $value, DataType::TYPE_STRING);

            return true;
        }

        return parent::bindValue($cell, $value);
    }
}
