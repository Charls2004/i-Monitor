<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithTitle;

class FuelDepartmentSummarySheet implements FromArray, WithTitle
{
    public function __construct(private readonly string $title, private readonly array $rows) {}

    public function array(): array
    {
        return array_merge([['Group', 'Activity Count', 'Fuel Cost (PHP)']], array_map(
            fn ($row) => [$row['label'], $row['activity_count'], $row['cost']], $this->rows
        ));
    }

    public function title(): string
    {
        return mb_substr($this->title, 0, 31);
    }
}
