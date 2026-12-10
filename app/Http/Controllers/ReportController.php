<?php

namespace App\Http\Controllers;

use App\Exports\GenericReportExport;
use App\Exports\DriverReportExport;
use App\Exports\MaintenanceLogsExport;
use App\Exports\MultiReportExport;
use App\Exports\ReportConfig;
use App\Exports\VehicleListWorkbook;
use App\Models\Expense;
use App\Models\FuelReceipt;
use App\Models\Insurance;
use App\Models\Maintenance;
use App\Models\Registration;
use App\Models\Vehicle;
use Illuminate\Http\Request;
use Barryvdh\DomPDF\Facade\Pdf;
use Maatwebsite\Excel\Facades\Excel;
use Illuminate\Support\Collection;

class ReportController extends Controller
{
    public function index(Request $request)
    {
        $overviewPeriod = $this->validatedPeriod($request->query('overview_period', 'yearly'));

        return view('reports.index', [
            'overviewPeriod' => $overviewPeriod,
            'overview' => $request->user()->hasRole('admin')
                ? $this->generalizedOverview($overviewPeriod)
                : null,
        ]);
    }

    public function generalizedPdf(Request $request)
    {
        abort_unless($request->user()->hasRole('admin'), 403);

        $period = $this->validatedPeriod($request->query('period', 'yearly'));
        $overview = $this->generalizedOverview($period);

        return Pdf::loadView('reports.generalized-pdf', compact('overview', 'period'))
            ->setPaper('a4', 'landscape')
            ->download("generalized_fleet_{$period}_report.pdf");
    }

    public function export(string $type)
    {
        $period = request('period', in_array($type, ['driver', 'insurance_due'], true) ? 'quarterly' : 'yearly');
        $category = request('category', 'all');
        $sort = request('sort', 'file_no');

        $this->checkRole($type);

        if (in_array($type, ['driver', 'insurance_due'], true)) {
            $period = $this->driverPeriod($period);
            $dueType = $type === 'insurance_due' ? 'insurance' : 'registration';

            return Excel::download(
                new DriverReportExport($this->driverReportRows($period, $dueType), $this->driverPeriodLabel($period), $dueType),
                "{$type}_{$period}_report.xlsx"
            );
        }

        if ($type === 'maintenance') {
            $rows = $this->maintenanceLogRows($period, request()->boolean('include_unpaid', true));

            return Excel::download(
                new MaintenanceLogsExport($rows, $this->maintenancePeriodLabel($period), now()),
                "maintenance_{$period}_report.xlsx"
            );
        }

        if ($type === 'all') {
            $data = [];
            $types = ['vehicle', 'registration', 'insurance', 'maintenance', 'expense'];
            foreach ($types as $t) {
                // If the user doesn't have access, skip
                $user = auth()->user();
                if ($user->hasRole('staff1') && !in_array($t, ['vehicle', 'registration', 'insurance'], true)) continue;
                if ($user->hasRole('staff2') && !in_array($t, ['vehicle', 'maintenance', 'expense'], true)) continue;

                $config = ReportConfig::for($t, $category);
                $rows = $this->getDataFor($t, $period, $category, $sort);
                $data[$t] = collect(['headings' => $config['headings'], 'rows' => $rows->map(fn($r, $idx) => $this->formatRow($r, $config, $idx))]);
            }

            return Excel::download(
                new MultiReportExport($data),
                "full_fleet_{$period}_report.xlsx"
            );
        }

        $config = ReportConfig::for($type, $category);
        $rows = $this->getDataFor($type, $period, $category, $sort);
        
        if ($type === 'vehicle') {
            $vehicleRows = $rows->groupBy('vehicle_type')->map(function (Collection $group, string $vehicleType) use ($config) {
                $groupConfig = $config['groups'][$vehicleType === 'floater' ? 'heavy' : $vehicleType] ?? $config;
                if (!isset($groupConfig['columns'])) {
                    return [];
                }

                return $group->values()->map(function (Vehicle $vehicle, int $index) use ($groupConfig) {
                    $row = $this->formatRow($vehicle, $groupConfig, $index);
                    $row[0] = $vehicle->file_no;

                    return $row;
                })->all();
            });

            return response()->streamDownload(
                fn () => (new VehicleListWorkbook)->write($vehicleRows, $category, now(), 'php://output'),
                "vehicle_{$period}_report.xlsx",
                ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'],
            );
        }

        $formattedRows = collect($rows)->map(fn($row, $idx) => collect($this->formatRow($row, $config, $idx)));

        return Excel::download(
            new GenericReportExport($formattedRows, $config),
            "{$type}_{$period}_report.xlsx"
        );
    }

    public function preview(string $type)
    {
        $period = request('period', in_array($type, ['driver', 'insurance_due'], true) ? 'quarterly' : 'yearly');
        $category = request('category', 'all');
        $sort = request('sort', 'file_no');

        $this->checkRole($type);

        if (in_array($type, ['driver', 'insurance_due'], true)) {
            $dueType = $type === 'insurance_due' ? 'insurance' : 'registration';
            $rows = $this->driverReportRows($this->driverPeriod($period), $dueType);

            return response()->json([
                'fileNoColumn' => false,
                'headings' => ['No.', 'Type of Vehicles', 'Plate No.', $dueType === 'insurance' ? 'Insurance Due' : 'Registration Due', 'Assigned To', 'Remarks'],
                'rows' => $rows->take(5)->map(fn (array $row) => array_slice($row, 0, 6))->values(),
                'totals' => [
                    'vehicles' => $rows->pluck('vehicle_id')->unique()->count(),
                    'records' => $rows->count(),
                    'renewed' => $rows->where('renewed', true)->count(),
                    'due' => $rows->where('due', true)->count(),
                ],
            ]);
        }

        if ($type === 'maintenance') {
            $rows = $this->maintenanceLogRows($period, request()->boolean('include_unpaid', true));

            return response()->json([
                'fileNoColumn' => false,
                'headings' => ['REFERENCE NO.', 'SEVERITY', 'PLATE NUMBER', 'DRIVER', 'DESCRIPTION', 'DATE', 'STATUS', 'ITEM COST', 'REQUEST TOTAL'],
                'rows' => $rows->take(5)->map(fn (array $row) => [
                    $row['reference'],
                    $row['severity'],
                    $row['plate_number'],
                    $row['driver'],
                    $row['description'],
                    $row['date']->format('Y-m-d'),
                    $row['status'],
                    number_format((float) $row['item_cost'], 2, '.', ','),
                    $row['request_total'] === null ? '' : number_format((float) $row['request_total'], 2, '.', ','),
                ])->values(),
            ]);
        }

        if ($type === 'all') {
            $type = 'vehicle';
        }

        $config = ReportConfig::for($type, $category);
        $rows = $this->getDataFor($type, $period, $category, $sort);
        
        if (isset($config['grouped']) && $config['grouped']) {
            $groupMap = [
                'motorcycle' => 'motorcycle',
                'four_wheels' => 'four_wheels',
                'floater' => 'heavy',
                'all' => ['motorcycle', 'four_wheels', 'heavy'],
            ];
            $selected = $groupMap[$category] ?? $groupMap['all'];
            $selected = is_array($selected) ? $selected : [$selected];
            $groupsData = [];
            foreach ($selected as $gKey) {
                $groupConfig = $config['groups'][$gKey];
                $groupRows = match ($gKey) {
                    'motorcycle' => $rows->filter(fn($r) => $r->vehicle_type === 'motorcycle')->take(5),
                    'four_wheels' => $rows->filter(fn($r) => $r->vehicle_type === 'four_wheels')->take(5),
                    'heavy' => $rows->filter(fn($r) => $r->vehicle_type === 'floater')->take(5),
                };
                $formatted = $groupRows->values()->map(fn($row, $idx) => $this->formatRow($row, $groupConfig, $idx));
                $groupsData[] = [
                    'title' => $groupConfig['title'],
                    'headings' => $groupConfig['headings'],
                    'rows' => $formatted,
                ];
            }
            return response()->json([
                'grouped' => true,
                'fileNoColumn' => true,
                'groups' => $groupsData,
            ]);
        }
        
        $formattedRows = $rows->take(5)->values()->map(fn($row, $idx) => $this->formatRow($row, $config, $idx));
        
        return response()->json([
            'fileNoColumn' => in_array($config['type'] ?? null, ['vehicle', 'registration', 'insurance'], true),
            'headings' => $config['headings'],
            'rows' => $formattedRows,
        ]);
    }

    private function getDataFor(string $type, string $period, string $category = 'all', string $sort = 'file_no'): Collection
    {
        $dateFilter = function ($query) use ($period): void {
            if ($period === 'all') {
                return;
            } elseif ($period === 'monthly') {
                $query->whereMonth('created_at', now()->month)->whereYear('created_at', now()->year);
            } elseif ($period === 'quarterly') {
                $query->whereBetween('created_at', [now()->startOfQuarter(), now()->endOfQuarter()]);
            } else {
                $query->whereYear('created_at', now()->year);
            }
        };

        if ($type === 'expense') {
            return \App\Models\MaintenancePart::with('maintenance.vehicle')
                ->whereHas('maintenance', function($q) use ($dateFilter) {
                    $dateFilter($q);
                })
                ->get();
        }

        $query = match ($type) {
            'vehicle' => Vehicle::with(['latestRegistration', 'latestInsurance']),
            'registration' => Registration::with('vehicle'),
            'insurance' => Insurance::with('vehicle'),
            'maintenance' => Maintenance::with('vehicle'),
            default => collect(),
        };

        if ($type === 'vehicle' && ! request()->boolean('include_unserviceable')) {
            $query->where('status', '!=', 'unserviceable');
        }

        if ($type === 'vehicle' && $category !== 'all') {
            if ($category === 'motorcycle') $query->where('vehicle_type', 'motorcycle');
            if ($category === 'four_wheels') $query->where('vehicle_type', 'four_wheels');
            if ($category === 'floater') $query->where('vehicle_type', 'floater');
        }

        if (is_object($query) && method_exists($query, 'tap')) {
            $query->tap($dateFilter);
            $rows = collect($query->get());

            if ($type === 'vehicle') {
                return $this->sortVehicleRows($rows, $sort);
            }

            return $rows;
        }

        return collect();
    }

    private function maintenanceLogRows(string $period, bool $includeUnpaid): Collection
    {
        $query = Maintenance::with(['vehicle', 'parts', 'defectReport.reporter', 'defectReport.items', 'requestedBy']);

        if (! $includeUnpaid) {
            $query->where('is_paid', true);
        }

        $this->applyMaintenancePeriod($query, $period);

        $previousRequest = null;

        return $query->get()->flatMap(function (Maintenance $maintenance): array {
            $defect = $maintenance->defectReport;
            $driver = $defect?->reporter
                ?? ($maintenance->requestedBy?->hasRole('driver') ? $maintenance->requestedBy : null);
            $date = $defect?->defect_date ?? $maintenance->maintenance_date;
            $base = [
                'request_key' => $maintenance->maintenance_id,
                'reference' => $defect?->ref_number ?? 'Manual',
                'severity' => $defect ? strtoupper($defect->severity_label) : '',
                'plate_number' => $maintenance->vehicle?->vehicle_display_identifier ?? '',
                'driver' => $driver ? $driver->name.' - '.($driver->department ?: 'No Department') : '',
                'date' => $date,
                'status' => $maintenance->is_paid ? 'PAID' : 'UNPAID',
            ];

            if ($maintenance->is_paid && $maintenance->parts->isNotEmpty()) {
                $items = $maintenance->parts->map(fn ($part) => [
                    'description' => (string) $part->part_name,
                    'item_cost' => (float) $part->cost,
                ])->values();
            } elseif (! $maintenance->is_paid && $defect?->items->isNotEmpty()) {
                $items = $defect->items->map(fn ($item) => [
                    'description' => (string) $item->particulars,
                    'item_cost' => 0.0,
                ])->values();
            } else {
                $items = collect([[
                    'description' => (string) ($maintenance->description ?? ''),
                    'item_cost' => $maintenance->is_paid ? (float) $maintenance->total_cost : 0.0,
                ]]);
            }

            return $items->map(function (array $item, int $index) use ($base, $items, $maintenance): array {
                return $base + $item + [
                    'request_total' => $index === $items->count() - 1 ? (float) $maintenance->total_cost : null,
                ];
            })->all();
        })->sort(function (array $left, array $right): int {
            return strnatcasecmp($left['plate_number'], $right['plate_number'])
                ?: ($left['date']->getTimestamp() <=> $right['date']->getTimestamp())
                ?: strnatcasecmp($left['reference'], $right['reference'])
                ?: ($left['request_key'] <=> $right['request_key']);
        })->values()->map(function (array $row, int $index) use (&$previousRequest): array {
            if ($index > 0 && $row['request_key'] === $previousRequest) {
                $row['reference'] = '';
            }
            $previousRequest = $row['request_key'];

            return $row;
        });
    }

    private function applyMaintenancePeriod($query, string $period): void
    {
        $period = $this->validatedPeriod($period);
        if ($period === 'all') {
            return;
        }

        $start = match ($period) {
            'monthly' => now()->startOfMonth(),
            'quarterly' => now()->startOfQuarter(),
            default => now()->startOfYear(),
        };
        $end = match ($period) {
            'monthly' => now()->endOfMonth(),
            'quarterly' => now()->endOfQuarter(),
            default => now()->endOfYear(),
        };

        $query->where(function ($dateQuery) use ($start, $end): void {
            $dateQuery->whereHas('defectReport', fn ($defectQuery) => $defectQuery->whereBetween('defect_date', [$start, $end]))
                ->orWhere(function ($manualQuery) use ($start, $end): void {
                    $manualQuery->whereDoesntHave('defectReport')
                        ->whereBetween('maintenance_date', [$start, $end]);
                });
        });
    }

    private function maintenancePeriodLabel(string $period): string
    {
        return match ($this->validatedPeriod($period)) {
            'monthly' => 'MONTH '.strtoupper(now()->format('F Y')),
            'quarterly' => 'QUARTER '.now()->quarter.' YEAR '.now()->year,
            'yearly' => 'YEAR '.now()->year,
            default => 'ALL TIME',
        };
    }

    private function validatedPeriod(string $period): string
    {
        return in_array($period, ['monthly', 'quarterly', 'yearly', 'all'], true)
            ? $period
            : 'yearly';
    }

    private function driverPeriod(string $period): string
    {
        return in_array($period, ['monthly', 'quarterly', 'yearly'], true) ? $period : 'quarterly';
    }

    private function driverPeriodLabel(string $period): string
    {
        return match ($period) {
            'monthly' => 'MONTHLY — '.strtoupper(now()->format('F Y')),
            'yearly' => 'YEARLY — '.now()->year,
            default => 'QUARTERLY — Q'.now()->quarter.' '.now()->year,
        };
    }

    private function driverReportRows(string $period, string $dueType = 'registration'): Collection
    {
        $now = now();
        $start = match ($period) {
            'monthly' => $now->copy()->startOfMonth(),
            'yearly' => $now->copy()->startOfYear(),
            default => $now->copy()->startOfQuarter(),
        };
        $end = match ($period) {
            'monthly' => $now->copy()->endOfMonth(),
            'yearly' => $now->copy()->endOfYear(),
            default => $now->copy()->endOfQuarter(),
        };

        $model = $dueType === 'insurance' ? Insurance::class : Registration::class;
        $relation = $dueType === 'insurance' ? 'insurances' : 'registrations';
        $primaryKey = (new $model)->getKeyName();

        return $model::with(['vehicle' => fn ($query) => $query->withCount($relation)])
            ->whereHas('vehicle')
            ->whereIn($primaryKey, $model::selectRaw("MAX({$primaryKey})")->groupBy('vehicle_id'))
            ->where(function ($query) use ($start, $end) {
                $query->whereBetween('expiry_date', [$start->toDateString(), $end->toDateString()])
                    ->orWhereBetween('issue_date', [$start->toDateString(), $end->toDateString()]);
            })
            ->orderBy('vehicle_id')
            ->orderBy('issue_date')
            ->orderBy((new $model)->getKeyName())
            ->get()
            ->values()
            ->map(function ($policy, int $index) use ($start, $end, $now, $relation): array {
                $vehicle = $policy->vehicle;
                $issueDate = $policy->issue_date ? \Carbon\Carbon::parse($policy->issue_date) : null;
                $expiryDate = $policy->expiry_date ? \Carbon\Carbon::parse($policy->expiry_date) : null;
                $renewed = $issueDate?->between($start, $end, true) ?? false;
                $due = $expiryDate?->between($start, $end, true) ?? false;
                $status = 'To be renewed';
                if ($expiryDate && $expiryDate->lt($now->copy()->startOfDay())) {
                    $status = 'Expired';
                } elseif (! $due && $vehicle->{$relation . '_count'} > 1 && $issueDate && $issueDate->lte($now)) {
                    $status = 'Renewed (' . $issueDate->format('Y-m-d') . ')';
                }
                $remarks = trim((string) $vehicle->remarks);

                return [
                    $index + 1,
                    $vehicle->specific_vehicle_type ?: '',
                    $vehicle->plate_number ?: '',
                    $expiryDate?->format('Y-m-d') ?? '',
                    $vehicle->assigned_to ?: '',
                    $remarks !== '' ? $remarks . '; ' . $status : $status,
                    'vehicle_id' => $vehicle->vehicle_id,
                    'renewed' => $renewed,
                    'due' => $due,
                ];
            });
    }

    private function generalizedOverview(string $period): array
    {
        $now = now();
        $periodStart = match ($period) {
            'monthly' => $now->copy()->startOfMonth(),
            'quarterly' => $now->copy()->startOfQuarter(),
            'yearly' => $now->copy()->startOfYear(),
            default => null,
        };
        $periodEnd = $periodStart ? $now->copy()->endOfDay() : null;

        $vehicles = Vehicle::with(['latestRegistration', 'latestInsurance'])->get();
        $maintenanceQuery = Maintenance::query();
        $fuelReceiptQuery = FuelReceipt::query();

        if ($periodStart) {
            $maintenanceQuery->whereBetween('maintenance_date', [$periodStart, $periodEnd]);
            $fuelReceiptQuery->whereBetween('receipt_date', [$periodStart, $periodEnd]);
        }

        $maintenances = $maintenanceQuery->get();
        $fuelReceipts = $fuelReceiptQuery->get();
        $trendStart = $now->copy()->subMonths(5)->startOfMonth();
        $trendMaintenances = Maintenance::whereBetween('maintenance_date', [$trendStart, $now->copy()->endOfDay()])->get();
        $trendFuelReceipts = FuelReceipt::whereBetween('receipt_date', [$trendStart, $now->copy()->endOfDay()])->get();
        $dueLimit = $now->copy()->addMonth()->endOfDay();

        $registrationExpired = $vehicles->filter(fn (Vehicle $vehicle) =>
            $vehicle->latestRegistration?->expiry_date
            && \Carbon\Carbon::parse($vehicle->latestRegistration->expiry_date)->lt($now)
        )->count();
        $registrationDueSoon = $vehicles->filter(fn (Vehicle $vehicle) =>
            $vehicle->latestRegistration?->expiry_date
            && \Carbon\Carbon::parse($vehicle->latestRegistration->expiry_date)->between($now, $dueLimit)
        )->count();
        $insuranceExpired = $vehicles->filter(fn (Vehicle $vehicle) =>
            $vehicle->latestInsurance?->expiry_date
            && \Carbon\Carbon::parse($vehicle->latestInsurance->expiry_date)->lt($now)
        )->count();
        $insuranceDueSoon = $vehicles->filter(fn (Vehicle $vehicle) =>
            $vehicle->latestInsurance?->expiry_date
            && \Carbon\Carbon::parse($vehicle->latestInsurance->expiry_date)->between($now, $dueLimit)
        )->count();

        $vehicleTypes = collect([
            'Motorcycles' => $vehicles->where('vehicle_type', 'motorcycle')->count(),
            'Four-wheel' => $vehicles->where('vehicle_type', 'four_wheels')->count(),
            'Heavy equipment' => $vehicles->where('vehicle_type', 'floater')->count(),
        ]);
        $typeMaximum = max(1, (int) $vehicleTypes->max());

        $departments = $vehicles
            ->groupBy(fn (Vehicle $vehicle) => $vehicle->assigned_to ?: $vehicle->department ?: 'Unassigned')
            ->map->count()
            ->sortDesc()
            ->take(5);
        $departmentMaximum = max(1, (int) $departments->max());

        $months = collect(range(5, 0))->map(function (int $offset) use ($now, $trendMaintenances, $trendFuelReceipts) {
            $month = $now->copy()->subMonths($offset);
            $maintenanceCost = $trendMaintenances
                ->filter(fn (Maintenance $item) => $item->maintenance_date?->isSameMonth($month))
                ->sum('total_cost');
            $fuelCost = $trendFuelReceipts
                ->filter(fn (FuelReceipt $item) => $item->receipt_date?->isSameMonth($month))
                ->sum('amount');

            return [
                'label' => $month->format('M'),
                'maintenance' => (float) $maintenanceCost,
                'fuel' => (float) $fuelCost,
            ];
        });
        $trendMaximum = max(1, (float) $months->max(fn (array $month) => max($month['maintenance'], $month['fuel'])));

        return [
            'generatedAt' => $now,
            'periodLabel' => match ($period) {
                'monthly' => $now->format('F Y'),
                'quarterly' => 'Q'.$now->quarter.' '.$now->year,
                'yearly' => (string) $now->year,
                default => 'All time',
            },
            'fleet' => [
                'total' => $vehicles->count(),
                'serviceable' => $vehicles->where('status', 'serviceable')->count(),
                'unserviceable' => $vehicles->where('status', 'unserviceable')->count(),
            ],
            'maintenance' => [
                'total' => $maintenances->count(),
                'completed' => $maintenances->where('is_done', true)->count(),
                'unpaid' => $maintenances->where('is_paid', false)->count(),
                'cost' => (float) $maintenances->sum('total_cost'),
            ],
            'fuel' => [
                'liters' => (float) $fuelReceipts->sum('liters'),
                'cost' => (float) $fuelReceipts->sum('amount'),
            ],
            'compliance' => [
                'registrationExpired' => $registrationExpired,
                'registrationDueSoon' => $registrationDueSoon,
                'insuranceExpired' => $insuranceExpired,
                'insuranceDueSoon' => $insuranceDueSoon,
            ],
            'vehicleTypes' => $vehicleTypes->map(fn (int $count) => [
                'count' => $count,
                'percent' => round(($count / $typeMaximum) * 100, 1),
            ]),
            'departments' => $departments->map(fn (int $count) => [
                'count' => $count,
                'percent' => round(($count / $departmentMaximum) * 100, 1),
            ]),
            'monthlyTrend' => $months->map(fn (array $month) => $month + [
                'maintenancePercent' => round(($month['maintenance'] / $trendMaximum) * 100, 1),
                'fuelPercent' => round(($month['fuel'] / $trendMaximum) * 100, 1),
            ]),
        ];
    }

    private function sortVehicleRows(Collection $rows, string $sort): Collection
    {
        $allowedSorts = [
            'model',
            'plate_number',
            'file_no',
            'registration_due',
            'insurance_due',
            'office_department',
        ];
        $sort = in_array($sort, $allowedSorts, true) ? $sort : 'file_no';

        return $rows->sort(function (Vehicle $left, Vehicle $right) use ($sort): int {
            $leftValue = $this->vehicleSortValue($left, $sort);
            $rightValue = $this->vehicleSortValue($right, $sort);

            if (blank($leftValue) && ! blank($rightValue)) {
                return 1;
            }

            if (! blank($leftValue) && blank($rightValue)) {
                return -1;
            }

            $comparison = strnatcasecmp((string) $leftValue, (string) $rightValue);

            return $comparison !== 0
                ? $comparison
                : $left->vehicle_id <=> $right->vehicle_id;
        })->values();
    }

    private function vehicleSortValue(Vehicle $vehicle, string $sort): mixed
    {
        return match ($sort) {
            'model' => $vehicle->classification_model,
            'plate_number' => $vehicle->plate_number,
            'registration_due' => optional($vehicle->latestRegistration)->expiry_date,
            'insurance_due' => optional($vehicle->latestInsurance)->expiry_date,
            'office_department' => $vehicle->assigned_to ?: $vehicle->department,
            default => $vehicle->file_no,
        };
    }

    private function checkRole(string $type)
    {
        $allowed = ['vehicle', 'driver', 'insurance_due', 'registration', 'insurance', 'maintenance', 'expense', 'all'];
        abort_unless(in_array($type, $allowed, true), 404);

        $user = auth()->user();
        if (in_array($type, ['driver', 'insurance_due'], true)) {
            abort_unless($user->hasRole('staff1'), 403, 'Unauthorized');
        }
        if ($user->hasRole('admin')) return;

        if ($type === 'all') {
            abort(403, 'Unauthorized access to full report.');
        }

        if ($user->hasRole('staff1')) {
            // Staff1 handles vehicle, registration, and insurance reports.
            abort_unless(in_array($type, ['vehicle', 'driver', 'insurance_due', 'registration', 'insurance'], true), 403, 'Unauthorized');
        }

        if ($user->hasRole('staff2')) {
            // Staff2 can access maintenance logs and expense reports only
            abort_unless(in_array($type, ['maintenance', 'expense'], true), 403, 'Unauthorized');
        }
    }

    private function formatRow($row, array $config, int $idx): array
    {
        $flat = [];
        foreach ($config['columns'] as $column) {
            if ($column === 'index') {
                $flat[] = $idx + 1;
            } elseif ($column === 'file_no' && in_array($config['type'], ['registration', 'insurance'], true)) {
                $fileNo = $row->vehicle?->file_no;
                $flat[] = filled($fileNo) ? (string) $fileNo : '-';
            } elseif ($column === 'vehicle_id' && isset($row->vehicle)) {
                $flat[] = $row->vehicle->vehicle_display_identifier;
            } elseif ($config['type'] === 'expense') {
                $m = $row->maintenance;
                $v = $m ? $m->vehicle : null;
                $val = match ($column) {
                    'vehicle' => $v ? ucfirst(str_replace('_', ' ', $v->vehicle_type)) : '',
                    'plate_or_serial' => $v?->vehicle_display_identifier ?? '',
                    'maintenance_activity' => $m ? $m->description : '',
                    'part_name' => $row->part_name,
                    'quantity' => $row->quantity,
                    'cost' => $row->cost,
                    'total_cost' => $row->quantity * $row->cost,
                    'is_paid' => $m ? ($m->is_paid ? 'Paid' : 'Pending') : '',
                    'maintenance_date' => $m && $m->maintenance_date ? $m->maintenance_date->format('Y-m-d') : '',
                    default => '',
                };
                $flat[] = $val;
            } elseif (isset($config['type']) && $config['type'] === 'vehicle') {
                $val = match ($column) {
                    'file_no' => filled($row->file_no) ? (string) $row->file_no : '-',
                    'reg_issue_date' => optional($row->latestRegistration)->issue_date ? \Carbon\Carbon::parse($row->latestRegistration->issue_date)->format('Y-m-d') : '',
                    'reg_expiry_date' => optional($row->latestRegistration)->expiry_date ? \Carbon\Carbon::parse($row->latestRegistration->expiry_date)->format('Y-m-d') : '',
                    'ins_expiry_date' => optional($row->latestInsurance)->expiry_date ? \Carbon\Carbon::parse($row->latestInsurance->expiry_date)->format('Y-m-d') : '',
                    'plate_number' => $row->plate_number,
                    'serial_engine' => $row->serial_or_engine_identifier,
                    'remarks' => $row->status === 'unserviceable' ? 'Unserviceable' : ($row->remarks ?: ''),
                    default => $row->{$column} ?? '',
                };
                $flat[] = $val instanceof \DateTime ? $val->format('Y-m-d') : $val;
            } else {
                $val = $row->{$column} ?? '';
                $flat[] = $val instanceof \DateTime ? $val->format('Y-m-d') : $val;
            }
        }
        return $flat;
    }
}
