<?php

namespace App\Http\Controllers;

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

        if ($type === 'all') {
            $data = [];
            $types = ['vehicle', 'registration', 'insurance', 'maintenance', 'expense'];
            foreach ($types as $t) {
                $data[$t] = $this->getDataFor($t, $period);
            }

            return Excel::download(
                new MultiReportExport($data),
                "full_fleet_{$period}_report.xlsx"
            );
        }

        $allowed = ['vehicle', 'registration', 'insurance', 'maintenance', 'expense'];
        abort_unless(in_array($type, $allowed, true), 404);

        $config = ReportConfig::for($type);
        $rows = $this->getDataFor($type, $period);

        return Excel::download(
            new GenericReportExport($rows, $config),
            "{$type}_{$period}_report.xlsx"
        );
    }

    public function preview(string $type)
    {
        $allowed = ['vehicle', 'registration', 'insurance', 'maintenance', 'expense', 'all'];
        abort_unless(in_array($type, $allowed, true), 404);

        $period = request('period', 'yearly');
        
        if ($type === 'all') {
            // Preview just the vehicles for "All Types"
            $type = 'vehicle';
        }

        $config = ReportConfig::for($type);
        $rows = $this->getDataFor($type, $period)->take(5);

        $formattedRows = $rows->map(function ($row) use ($config) {
            $flat = [];
            foreach ($config['columns'] as $column) {
                if ($column === 'vehicle_id' && isset($row->vehicle)) {
                    $flat[] = $row->vehicle->plate_number;
                } else {
                    $val = $row->{$column} ?? '';
                    if ($val instanceof \DateTime) {
                        $val = $val->format('Y-m-d');
                    }
                    $flat[] = $val;
                }
            }
            return $flat;
        });

        return response()->json([
            'headings' => $config['headings'],
            'rows' => $formattedRows
        ]);
    }

    private function getDataFor(string $type, string $period): Collection
    {
        $config = ReportConfig::for($type);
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

        return match ($type) {
            'vehicle' => Vehicle::query()->tap($dateFilter)->get(),
            'registration' => Registration::with('vehicle')->tap($dateFilter)->get(),
            'insurance' => Insurance::with('vehicle')->tap($dateFilter)->get(),
            'maintenance' => Maintenance::with('vehicle')->tap($dateFilter)->get(),
            'expense' => Expense::with('vehicle')->tap($dateFilter)->get(),
        };
    }
}
