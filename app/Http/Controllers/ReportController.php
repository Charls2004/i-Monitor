<?php

namespace App\Http\Controllers;

use App\Exports\GenericReportExport;
use App\Exports\MultiReportExport;
use App\Exports\ReportConfig;
use App\Models\Expense;
use App\Models\Insurance;
use App\Models\Maintenance;
use App\Models\Registration;
use App\Models\Vehicle;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;
use Illuminate\Support\Collection;

class ReportController extends Controller
{
    public function index()
    {
        return view('reports.index');
    }

    public function export(string $type)
    {
        $period = request('period', 'yearly');
        $category = request('category', 'all');
        $sort = request('sort', 'file_no');

        $this->checkRole($type);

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
        
        if (isset($config['grouped']) && $config['grouped']) {
            $formattedRows = collect();
            // Determine which groups to process based on selected category
            $groupMap = [
                'motorcycle' => 'motorcycle',
                'four_wheels' => 'four_wheels',
                'floater' => 'heavy',
                'all' => ['motorcycle', 'four_wheels', 'heavy'],
            ];
            $selected = $groupMap[$category] ?? $groupMap['all'];
            $selected = is_array($selected) ? $selected : [$selected];
            foreach ($selected as $gKey) {
                $groupConfig = $config['groups'][$gKey];
                // Filter rows for this group
                $groupRows = match ($gKey) {
                    'motorcycle' => $rows->filter(fn($r) => $r->vehicle_type === 'motorcycle'),
                    'four_wheels' => $rows->filter(fn($r) => $r->vehicle_type === 'four_wheels'),
                    'heavy' => $rows->filter(fn($r) => $r->vehicle_type === 'floater'),
                };
                $formattedRows->push(collect([$groupConfig['title']]));
                $formattedRows->push(collect($groupConfig['headings']));
                $groupRows->values()->each(function($row, $idx) use ($formattedRows, $groupConfig) {
                    $formattedRows->push(collect($this->formatRow($row, $groupConfig, $idx)));
                });
                // Add blank separator except after last group
                if ($gKey !== end($selected)) {
                    $formattedRows->push(collect(['']));
                }
            }
            $config['headings'] = [];
        } else {
            $formattedRows = collect($rows)->map(fn($row, $idx) => collect($this->formatRow($row, $config, $idx)));
        }

        return Excel::download(
            new GenericReportExport($formattedRows, $config),
            "{$type}_{$period}_report.xlsx"
        );
    }

    public function preview(string $type)
    {
        $period = request('period', 'yearly');
        $category = request('category', 'all');
        $sort = request('sort', 'file_no');

        $this->checkRole($type);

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
            'fileNoColumn' => ($config['type'] ?? null) === 'vehicle',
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
                $allowed = ['vehicle', 'registration', 'insurance', 'maintenance', 'expense', 'all'];
        abort_unless(in_array($type, $allowed, true), 404);

        $user = auth()->user();
        if ($user->hasRole('admin')) return;

        if ($type === 'all') {
            abort(403, 'Unauthorized access to full report.');
        }

        if ($user->hasRole('staff1')) {
            // Staff1 can access vehicle list, registrations, insurance, and expense reports
            abort_unless(in_array($type, ['vehicle', 'registration', 'insurance', 'expense'], true), 403, 'Unauthorized');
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
            } elseif ($column === 'vehicle_id' && isset($row->vehicle)) {
                $flat[] = $row->vehicle->plate_number;
            } elseif ($config['type'] === 'expense') {
                $m = $row->maintenance;
                $v = $m ? $m->vehicle : null;
                $val = match ($column) {
                    'vehicle' => $v ? ucfirst(str_replace('_', ' ', $v->vehicle_type)) : '',
                    'plate_or_serial' => $v ? ($v->vehicle_type === 'floater' ? trim($v->specifications) : $v->plate_number) : '',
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
                    'serial_engine' => trim($row->specifications) ?: 'N/A',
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
