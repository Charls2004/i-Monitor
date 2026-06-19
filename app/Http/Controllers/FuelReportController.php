<?php

namespace App\Http\Controllers;

use App\Models\FuelRecord;
use App\Support\FuelServiceCategories;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\StreamedResponse;

class FuelReportController extends FuelController
{
    public function index(Request $request)
    {
        $user = $request->user();
        $year = (int) $request->input('year', now()->year);
        $month = $request->input('month');
        $category = $request->input('category');
        $type = $request->input('type'); // 'vehicle' or 'machinery'
        $startDate = $request->input('start_date');
        $endDate = $request->input('end_date');

        $query = FuelRecord::with(['vehicle', 'documents'])
            ->where('user_id', $user->user_id)
            ->where('is_archived', false);

        if ($year && !$startDate && !$endDate) {
            $query->where('record_year', $year);
        }

        if ($month && !$startDate && !$endDate) {
            $query->where('record_month', (int) $month);
        }
        
        if ($startDate) $query->where('transaction_date', '>=', $startDate);
        if ($endDate) $query->where('transaction_date', '<=', $endDate);

        if ($category || $type) {
            $query->whereHas('vehicle', function($q) use ($category, $type) {
                if ($category) $q->where('fuel_service_category', $category);
                if ($type === 'machinery') {
                    $q->where(function($sq) {
                        $sq->where('fuel_service_category', 'Machinery')->orWhere('vehicle_type', 'floater');
                    });
                } elseif ($type === 'vehicle') {
                    $q->where('fuel_service_category', '!=', 'Machinery')->where('vehicle_type', '!=', 'floater');
                }
            });
        }

        $records = $query->get();

        // Group by Category -> Vehicle -> Period
        $grouped = $records->groupBy(function($r) {
            return $r->vehicle?->fuel_service_category ?? 'Uncategorized';
        })->map(function($categoryGroup) {
            return $categoryGroup->groupBy(function($r) {
                return $r->vehicle_id;
            })->map(function($vehicleGroup) {
                $vehicle = $vehicleGroup->first()->vehicle;
                $liters = $vehicleGroup->sum('liters');
                $expense = $vehicleGroup->sum('expense_amount');
                $completeCount = $vehicleGroup->filter(fn($r) => $r->record_status === 'Complete')->count();
                
                return [
                    'vehicle' => $vehicle,
                    'count' => $vehicleGroup->count(),
                    'liters' => $liters,
                    'expense' => $expense,
                    'avg_price' => $liters > 0 ? round($expense / $liters, 2) : 0,
                    'complete_count' => $completeCount,
                    'incomplete_count' => $vehicleGroup->count() - $completeCount,
                ];
            });
        })->sortKeys();
        
        $totals = [
            'liters' => $records->sum('liters'),
            'expense' => $records->sum('expense_amount'),
            'count' => $records->count(),
            'avg_price' => $records->sum('liters') > 0 ? round($records->sum('expense_amount') / $records->sum('liters'), 2) : 0,
            'complete_count' => $records->filter(fn($r) => $r->record_status === 'Complete')->count(),
            'incomplete_count' => $records->filter(fn($r) => $r->record_status !== 'Complete')->count(),
        ];

        $managedVehicles = $user->managedFuelAssets()->get();
        $categories = $managedVehicles->pluck('fuel_service_category')->filter()->unique();

        return view('fuel.reports.index', [
            'grouped' => $grouped,
            'totals' => $totals,
            'year' => $year,
            'month' => $month,
            'category' => $category,
            'type' => $type,
            'startDate' => $startDate,
            'endDate' => $endDate,
            'categories' => $categories,
        ]);
    }

    public function export(Request $request): StreamedResponse
    {
        $user = $request->user();
        $year = (int) $request->input('year', now()->year);
        $month = $request->input('month');
        $category = $request->input('category');
        $type = $request->input('type');
        $startDate = $request->input('start_date');
        $endDate = $request->input('end_date');

        $query = FuelRecord::with(['vehicle', 'documents', 'receipt', 'withdrawalSlip', 'tripTicket'])
            ->where('user_id', $user->user_id)
            ->where('is_archived', false);

        if ($year && !$startDate && !$endDate) $query->where('record_year', $year);
        if ($month && !$startDate && !$endDate) $query->where('record_month', (int) $month);
        if ($startDate) $query->where('transaction_date', '>=', $startDate);
        if ($endDate) $query->where('transaction_date', '<=', $endDate);
        
        if ($category || $type) {
            $query->whereHas('vehicle', function($q) use ($category, $type) {
                if ($category) $q->where('fuel_service_category', $category);
                if ($type === 'machinery') {
                    $q->where(function($sq) {
                        $sq->where('fuel_service_category', 'Machinery')->orWhere('vehicle_type', 'floater');
                    });
                } elseif ($type === 'vehicle') {
                    $q->where('fuel_service_category', '!=', 'Machinery')->where('vehicle_type', '!=', 'floater');
                }
            });
        }

        $records = $query->orderBy('transaction_date')->get();
        $filename = 'fuel_report_' . date('Ymd_His') . '.csv';

        return response()->streamDownload(function () use ($records) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, [
                'Date', 'Period', 'Asset Identifier', 'Category', 'Driver', 
                'Liters', 'Expense (PHP)', 'Price/L', 'Overall Status', 
                'Receipt Status', 'Receipt Ref', 'Withdrawal Slip Status', 'Slip Number', 
                'Trip Ticket Status', 'Particulars', 'Notes'
            ]);

            foreach ($records as $record) {
                $hasReceipt = $record->receipt !== null ? 'Yes' : 'No';
                $hasSlip = $record->withdrawalSlip !== null ? 'Yes' : 'No';
                $hasTrip = $record->tripTicket !== null ? 'Yes' : 'No';
                
                fputcsv($handle, [
                    $record->transaction_date ? $record->transaction_date->format('Y-m-d') : 'N/A',
                    $record->period_label,
                    $record->vehicle?->fuel_identifier ?? 'N/A',
                    $record->vehicle?->fuel_service_category ?? 'N/A',
                    $record->driver_name,
                    $record->liters,
                    $record->expense_amount,
                    $record->price_per_liter,
                    $record->record_status,
                    $hasReceipt,
                    $record->receipt?->receipt_reference,
                    $hasSlip,
                    $record->withdrawalSlip?->slip_number,
                    $hasTrip,
                    $record->particulars,
                    $record->notes,
                ]);
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv',
        ]);
    }
}
