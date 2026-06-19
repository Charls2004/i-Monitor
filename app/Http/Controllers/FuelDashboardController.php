<?php

namespace App\Http\Controllers;

use App\Models\FuelRecord;
use Illuminate\Http\Request;

class FuelDashboardController extends FuelController
{
    public function index(Request $request)
    {
        $user = $request->user();
        
        $currentYear = (int) $request->input('year', now()->format('Y'));
        $currentMonth = (int) $request->input('month', now()->format('n'));

        $managedAssets = $user->managedFuelAssets()->get();
        $managedVehiclesCount = $managedAssets->filter(fn($a) => !$a->isMachinery())->count();
        $managedMachineryCount = $managedAssets->filter(fn($a) => $a->isMachinery())->count();

        $categoryCounts = $managedAssets->groupBy('fuel_service_category')
            ->map(fn($group) => $group->count());

        $monthlyRecords = FuelRecord::with(['documents', 'vehicle'])
            ->where('user_id', $user->user_id)
            ->where('record_year', $currentYear)
            ->where('record_month', $currentMonth)
            ->where('is_archived', false)
            ->get();

        $monthlyLiters = $monthlyRecords->sum('liters');
        $monthlyExpense = $monthlyRecords->sum('expense_amount');
        $transactionCount = $monthlyRecords->count();
        
        $completeCount = $monthlyRecords->filter(fn($r) => $r->record_status === 'Complete')->count();
        $incompleteCount = $monthlyRecords->filter(fn($r) => $r->record_status !== 'Complete')->count();

        $recentRecords = FuelRecord::with('vehicle')
            ->where('user_id', $user->user_id)
            ->where('is_archived', false)
            ->orderByDesc('created_at')
            ->limit(5)
            ->get();

        return view('fuel.dashboard', [
            'managedVehiclesCount' => $managedVehiclesCount,
            'managedMachineryCount' => $managedMachineryCount,
            'categoryCounts' => $categoryCounts,
            'monthlyLiters' => $monthlyLiters,
            'monthlyExpense' => $monthlyExpense,
            'transactionCount' => $transactionCount,
            'completeCount' => $completeCount,
            'incompleteCount' => $incompleteCount,
            'recentRecords' => $recentRecords,
            'currentYear' => $currentYear,
            'currentMonth' => $currentMonth,
        ]);
    }
}
