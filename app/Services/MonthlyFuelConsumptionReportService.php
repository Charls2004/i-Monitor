<?php

namespace App\Services;

use App\Models\User;
use App\Models\Vehicle;
use App\Support\FuelServiceCategories;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\JoinClause;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class MonthlyFuelConsumptionReportService
{
    /**
     * Build the monthly matrix used by both the web preview and Excel export.
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function build(User $user, array $filters = []): array
    {
        $filters = $this->normalizeFilters($filters);
        $rows = $this->aggregateQuery($user, $filters)->get();

        $categories = $rows
            ->groupBy(fn ($row): string => $this->categoryName($row->fuel_service_category))
            ->map(function (Collection $categoryRows, string $categoryName): array {
                $assets = $categoryRows
                    ->groupBy('vehicle_id')
                    ->map(function (Collection $assetRows): array {
                        $first = $assetRows->first();
                        $months = array_fill(1, 12, null);

                        foreach ($assetRows as $row) {
                            $month = (int) $row->report_month;
                            if ($month < 1 || $month > 12 || (int) $row->transaction_count === 0) {
                                continue;
                            }
                            $months[$month] = [
                                'liters' => (float) $row->liters_total,
                                'cost' => (float) $row->expense_total,
                            ];
                        }

                        return [
                            'vehicle_id' => (int) $first->vehicle_id,
                            'identifier' => $this->assetIdentifier($first),
                            'descriptor' => $this->assetDescriptor($first),
                            'months' => $months,
                        ];
                    })
                    ->sortBy(fn (array $asset): string => mb_strtolower($asset['identifier']))
                    ->values()
                    ->all();

                return [
                    'name' => $categoryName,
                    'assets' => $assets,
                ];
            })
            ->sortBy(fn (array $category): string => $this->categorySortKey($category['name']))
            ->values()
            ->all();

        $monthTotals = array_fill(1, 12, ['liters' => null, 'cost' => null]);
        foreach ($rows->groupBy('report_month') as $month => $monthRows) {
            if ((int) $month < 1 || (int) $month > 12 || (int) $monthRows->sum('transaction_count') === 0) {
                continue;
            }
            $monthTotals[(int) $month] = [
                'liters' => (float) $monthRows->sum('liters_total'),
                'cost' => (float) $monthRows->sum('expense_total'),
            ];
        }

        $liters = (float) $rows->sum('liters_total');
        $expense = (float) $rows->sum('expense_total');
        $count = (int) $rows->sum('transaction_count');
        $completeCount = (int) $rows->sum('complete_count');

        $departmentBreakdowns = $this->departmentBreakdowns($user, $filters);

        return [
            'filters' => $filters,
            'categories' => $categories,
            'month_totals' => $monthTotals,
            'totals' => [
                'liters' => $liters,
                'expense' => $expense,
                'count' => $count,
                'avg_price' => $liters > 0 ? round($expense / $liters, 2) : 0.0,
                'complete_count' => $completeCount,
                'incomplete_count' => $count - $completeCount,
            ],
            'title' => $this->title($filters),
            'year_label' => $this->yearLabel($filters),
            'last_month_label' => $this->lastMonthLabel($monthTotals),
            'has_uncategorized' => collect($categories)->contains(
                fn (array $category): bool => $category['name'] === 'UNCATEGORIZED'
            ),
            ...$departmentBreakdowns,
        ];
    }

    private function departmentBreakdowns(User $user, array $filters): array
    {
        $base = DB::table('fuel_records')
            ->leftJoin('fuel_withdrawal_slips', 'fuel_withdrawal_slips.fuel_withdrawal_slip_id', '=', 'fuel_records.slip_id')
            ->leftJoin('departments as requesting_departments', 'requesting_departments.department_id', '=', 'fuel_withdrawal_slips.requesting_department_id')
            ->leftJoin('departments as home_departments', 'home_departments.department_id', '=', 'fuel_withdrawal_slips.driver_home_department_id')
            ->where('fuel_records.user_id', $user->user_id)->where('fuel_records.is_archived', false);

        if (! $filters['has_date_range']) {
            if ($filters['year']) $base->where('fuel_records.record_year', $filters['year']);
            if ($filters['month']) $base->where('fuel_records.record_month', $filters['month']);
        }
        if ($filters['start_date']) $base->where('fuel_records.transaction_date', '>=', $filters['start_date']);
        if ($filters['end_date']) $base->where('fuel_records.transaction_date', '<=', $filters['end_date']);

        $group = function ($query, string $expression): array {
            return $query->selectRaw("COALESCE({$expression}, 'UNRESOLVED') as label")
                ->selectRaw('COUNT(fuel_records.fuel_record_id) as activity_count')
                ->selectRaw('COALESCE(SUM(fuel_records.expense_amount), 0) as cost')
                ->groupByRaw($expression)->orderBy('label')->get()
                ->map(fn ($row) => ['label' => $row->label, 'activity_count' => (int) $row->activity_count, 'cost' => (float) $row->cost])->all();
        };

        return [
            'cost_by_charged_to' => $group(clone $base, 'fuel_records.charged_to'),
            'activity_by_requesting_department' => $group(clone $base, 'requesting_departments.name'),
            'driver_lending_by_home_department' => $group(clone $base, 'home_departments.name'),
        ];
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function normalizeFilters(array $filters): array
    {
        $yearValue = $filters['year'] ?? now()->year;
        $year = is_numeric($yearValue) && (int) $yearValue >= 2000 && (int) $yearValue <= 2100
            ? (int) $yearValue
            : null;
        $month = is_numeric($filters['month'] ?? null) && (int) $filters['month'] >= 1 && (int) $filters['month'] <= 12
            ? (int) $filters['month']
            : null;

        $startDate = $this->dateOrNull($filters['start_date'] ?? null);
        $endDate = $this->dateOrNull($filters['end_date'] ?? null);

        return [
            'year' => $year,
            'month' => $month,
            'category' => trim((string) ($filters['category'] ?? '')) ?: null,
            'type' => in_array($filters['type'] ?? null, ['vehicle', 'machinery'], true)
                ? $filters['type']
                : null,
            'start_date' => $startDate,
            'end_date' => $endDate,
            'has_date_range' => $startDate !== null || $endDate !== null,
        ];
    }

    /**
     * Start from every asset managed by the current user, then left-join the
     * matching report records. This keeps assets with no usage in the matrix.
     * Records remain user-owned and non-archived; approval status is unchanged.
     *
     * @param  array<string, mixed>  $filters
     */
    private function aggregateQuery(User $user, array $filters): Builder
    {
        $query = Vehicle::query()
            ->join('fuel_staff_assets', function (JoinClause $join) use ($user): void {
                $join->on('fuel_staff_assets.vehicle_id', '=', 'vehicles.vehicle_id')
                    ->where('fuel_staff_assets.user_id', '=', $user->user_id);
            })
            ->leftJoin('fuel_records', function (JoinClause $join) use ($user, $filters): void {
                $join->on('fuel_records.vehicle_id', '=', 'vehicles.vehicle_id')
                    ->where('fuel_records.user_id', '=', $user->user_id)
                    ->where('fuel_records.is_archived', '=', false);

                if (! $filters['has_date_range']) {
                    if ($filters['year']) {
                        $join->where('fuel_records.record_year', '=', $filters['year']);
                    }
                    if ($filters['month']) {
                        $join->where('fuel_records.record_month', '=', $filters['month']);
                    }
                }

                if ($filters['start_date']) {
                    $join->where('fuel_records.transaction_date', '>=', $filters['start_date']);
                }
                if ($filters['end_date']) {
                    $join->where('fuel_records.transaction_date', '<=', $filters['end_date']);
                }
            });

        if ($filters['category']) {
            $query->where('vehicles.fuel_service_category', $filters['category']);
        }

        if ($filters['type'] === 'machinery') {
            $query->where(function (Builder $builder): void {
                $builder->where('vehicles.fuel_service_category', FuelServiceCategories::MACHINERY)
                    ->orWhere('vehicles.vehicle_type', 'floater');
            });
        } elseif ($filters['type'] === 'vehicle') {
            $query->where('vehicles.fuel_service_category', '!=', FuelServiceCategories::MACHINERY)
                ->where('vehicles.vehicle_type', '!=', 'floater');
        }

        return $query
            ->select([
                'vehicles.vehicle_id',
                'vehicles.fuel_service_category',
                'vehicles.vehicle_type',
                'vehicles.plate_number',
                'vehicles.engine_number',
                'vehicles.serial_number',
                'vehicles.body_number',
                'vehicles.specifications',
                'vehicles.classification_model',
                'fuel_records.record_month as report_month',
            ])
            ->selectRaw('COALESCE(SUM(fuel_records.liters), 0) as liters_total')
            ->selectRaw('COALESCE(SUM(fuel_records.expense_amount), 0) as expense_total')
            ->selectRaw('COUNT(fuel_records.fuel_record_id) as transaction_count')
            ->selectRaw('SUM(CASE WHEN fuel_records.liters > 0 AND fuel_records.vehicle_id IS NOT NULL THEN 1 ELSE 0 END) as complete_count')
            ->groupBy([
                'vehicles.vehicle_id',
                'vehicles.fuel_service_category',
                'vehicles.vehicle_type',
                'vehicles.plate_number',
                'vehicles.engine_number',
                'vehicles.serial_number',
                'vehicles.body_number',
                'vehicles.specifications',
                'vehicles.classification_model',
                'fuel_records.record_month',
            ])
            ->orderBy('vehicles.vehicle_id')
            ->orderBy('fuel_records.record_month');
    }

    private function dateOrNull(mixed $value): ?string
    {
        if (! is_string($value) || trim($value) === '') {
            return null;
        }

        try {
            return CarbonImmutable::createFromFormat('Y-m-d', $value)->format('Y-m-d');
        } catch (\Throwable) {
            return null;
        }
    }

    private function categoryName(?string $category): string
    {
        return trim((string) $category) !== '' ? trim((string) $category) : 'UNCATEGORIZED';
    }

    private function categorySortKey(string $category): string
    {
        $knownOrder = array_flip(FuelServiceCategories::all());
        if (isset($knownOrder[$category])) {
            return sprintf('0-%02d', $knownOrder[$category]);
        }

        if ($category === 'UNCATEGORIZED') {
            return '2-zzzz';
        }

        return '1-'.mb_strtolower($category);
    }

    private function assetIdentifier(object $row): string
    {
        foreach (['plate_number', 'engine_number', 'serial_number', 'body_number'] as $field) {
            $value = trim((string) ($row->{$field} ?? ''));
            if ($value !== '') {
                return $value;
            }
        }

        if (($row->vehicle_type ?? null) === 'floater') {
            $parts = array_values(array_filter(array_map('trim', explode(',', (string) $row->specifications))));
            if ($parts !== []) {
                return $parts[0];
            }
        }

        return 'Asset #'.(int) $row->vehicle_id;
    }

    private function assetDescriptor(object $row): ?string
    {
        $descriptor = trim((string) ($row->classification_model ?? ''));

        return $descriptor !== '' ? $descriptor : null;
    }

    /** @param  array<string, mixed>  $filters */
    private function title(array $filters): string
    {
        $title = 'MONTHLY FUEL CONSUMPTION PER VEHICLE '.$this->yearLabel($filters);

        if ($filters['has_date_range']) {
            $start = $filters['start_date']
                ? CarbonImmutable::parse($filters['start_date'])->format('M d')
                : 'Beginning';
            $end = $filters['end_date']
                ? CarbonImmutable::parse($filters['end_date'])->format('M d')
                : 'Present';
            $title .= " ({$start} - {$end})";
        }

        return $title;
    }

    /** @param  array<string, mixed>  $filters */
    private function yearLabel(array $filters): string
    {
        if ($filters['has_date_range']) {
            $years = collect([$filters['start_date'], $filters['end_date']])
                ->filter()
                ->map(fn (string $date): int => (int) substr($date, 0, 4))
                ->unique()
                ->values();

            if ($years->count() === 1) {
                return (string) $years->first();
            }
            if ($years->count() === 2) {
                return $years->min().'-'.$years->max();
            }
        }

        return $filters['year'] ? (string) $filters['year'] : 'ALL YEARS';
    }

    /** @param  array<int, array{liters: ?float, cost: ?float}>  $monthTotals */
    private function lastMonthLabel(array $monthTotals): string
    {
        for ($month = 12; $month >= 1; $month--) {
            if ($monthTotals[$month]['liters'] !== null || $monthTotals[$month]['cost'] !== null) {
                return strtoupper(CarbonImmutable::create(2000, $month, 1)->format('M'));
            }
        }

        return 'DEC';
    }
}
