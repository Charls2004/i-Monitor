<?php

namespace App\Http\Controllers;

use App\Models\FuelRecord;
use App\Models\FuelWithdrawalSlip;
use App\Models\DefectReport;
use App\Models\Vehicle;
use App\Services\SidebarCounts;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class FuelDashboardController extends FuelController
{
    public function index(Request $request)
    {
        $user = $request->user();
        
        $currentYear = (int) $request->input('year', now()->format('Y'));
        $currentMonth = (int) $request->input('month', now()->format('n'));

        $isDepartmentHead = $user->hasRole('department_head');
        $isDriver = $user->hasRole('driver');
        $managedAssets = $isDepartmentHead
            ? Vehicle::where('department', $user->department)->orderBy('plate_number')->get()
            : ($isDriver ? $user->assignedVehicles()->orderBy('plate_number')->get() : $user->managedFuelAssets()->get());
        $managedVehiclesCount = $managedAssets->filter(fn($a) => !$a->isMachinery())->count();
        $managedMachineryCount = $managedAssets->filter(fn($a) => $a->isMachinery())->count();
        $serviceableAssignedVehiclesCount = $managedAssets
            ->filter(fn (Vehicle $vehicle) => $vehicle->status === 'serviceable')
            ->count();

        $categoryCounts = $managedAssets->groupBy('fuel_service_category')
            ->map(fn($group) => $group->count());

        $monthlyRecords = FuelRecord::with(['documents', 'vehicle'])
            ->where('user_id', $user->user_id)
            ->where('record_year', $currentYear)
            ->where('record_month', $currentMonth)
            ->where('is_archived', false)
            ->get();

        $litersIssued = $user->hasRole('fuel_staff')
            ? FuelWithdrawalSlip::query()->standalone()->where('status', 'approved')->whereNotNull('quantity')->sum('quantity')
            : FuelWithdrawalSlip::query()->standalone()->active()->where('status', 'approved')
                ->whereYear('date', $currentYear)->whereMonth('date', $currentMonth)
                ->when($isDepartmentHead, fn ($query) => $query->where(function ($scope) use ($user): void {
                    $scope->where('requesting_department_id', $user->department_id)
                        ->orWhere('driver_home_department_id', $user->department_id);
                }))
                ->when(! $isDepartmentHead, fn ($query) => $query->where('user_id', $user->user_id))
                ->sum('quantity');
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

        $pendingDefectCount = 0;
        $pendingFuelCount = 0;
        $recentRequests = new LengthAwarePaginator([], 0, 10, 1, [
            'path' => $request->url(), 'pageName' => 'requests_page',
        ]);
        if ($user->hasRole('fuel_staff')) {
            $pendingFuelCount = app(SidebarCounts::class)->actionableWithdrawalSlipsQuery($user)->count();
        }
        if ($isDepartmentHead || $isDriver) {
            $defects = DefectReport::with('vehicle')->where('is_archived', false)
                ->when($isDepartmentHead, fn ($query) => $query->where('department', $user->department))
                ->when($isDriver, fn ($query) => $query->where('reported_by', $user->user_id));
            $pendingDefectCount = (clone $defects)
                ->where('status', 'pending_approval')->count();
            $departmentSlips = FuelWithdrawalSlip::query()->standalone()->active()
                ->with(['homeDepartment', 'requestingDepartment', 'creator'])
                ->when($isDepartmentHead, fn ($query) => $query->where(function ($scope) use ($user): void {
                    $scope->where('requesting_department_id', $user->department_id)
                        ->orWhere('driver_home_department_id', $user->department_id);
                }))
                ->when($isDriver, fn ($query) => $query->where('user_id', $user->user_id));
            $pendingFuelCount = (clone $departmentSlips)->whereIn('status', ['pending', 'pending_dept_head', 'pending_staff'])->count();
            $requestIndex = (clone $departmentSlips)->reorder()->selectRaw("fuel_withdrawal_slip_id as request_id, created_at, 'fuel' as request_type")
                ->unionAll((clone $defects)->reorder()->selectRaw("defect_report_id as request_id, created_at, 'defect' as request_type"));
            $recentRequests = DB::query()->fromSub($requestIndex, 'dashboard_requests')
                ->orderByDesc('created_at')->orderBy('request_type')->orderByDesc('request_id')
                ->paginate(10, ['*'], 'requests_page')->withQueryString()->fragment('department-requests');
            $requestRows = $recentRequests->getCollection();
            $slipsById = (clone $departmentSlips)->whereKey($requestRows->where('request_type', 'fuel')->pluck('request_id'))->get()->keyBy('fuel_withdrawal_slip_id');
            $defectsById = (clone $defects)->whereKey($requestRows->where('request_type', 'defect')->pluck('request_id'))->get()->keyBy('defect_report_id');
            $recentRequests->setCollection($requestRows->map(function ($row) use ($slipsById, $defectsById, $user): array {
                if ($row->request_type === 'fuel') {
                    $slip = $slipsById->get($row->request_id);
                    return [
                        'type' => 'Fuel request', 'date' => $slip->created_at, 'vehicle' => $slip->plate_number,
                        'status' => str_replace('_', ' ', $slip->status),
                        'external' => $slip->created_by_role === 'department_head'
                            && (int) $slip->driver_home_department_id === (int) $user->department_id
                            && (int) $slip->requesting_department_id !== (int) $user->department_id,
                        'requested_by' => $slip->requestingDepartment?->name,
                    ];
                }
                $defect = $defectsById->get($row->request_id);
                return [
                    'type' => 'Defect request', 'date' => $defect->created_at, 'vehicle' => $defect->vehicle?->vehicle_display_identifier,
                    'status' => str_replace('_', ' ', $defect->status), 'external' => false, 'requested_by' => null,
                ];
            }));
        }

        $vehiclesPage = LengthAwarePaginator::resolveCurrentPage('vehicles_page');
        $assignedVehicles = new LengthAwarePaginator(
            $managedAssets->forPage($vehiclesPage, 10)->values(), $managedAssets->count(), 10, $vehiclesPage,
            ['path' => $request->url(), 'pageName' => 'vehicles_page'],
        );
        $assignedVehicles->withQueryString()->fragment('department-vehicles');

        return view('fuel.dashboard', [
            'managedAssets' => $managedAssets,
            'assignedVehicles' => $assignedVehicles,
            'serviceableAssignedVehiclesCount' => $serviceableAssignedVehiclesCount,
            'managedVehiclesCount' => $managedVehiclesCount,
            'managedMachineryCount' => $managedMachineryCount,
            'categoryCounts' => $categoryCounts,
            'litersIssued' => $litersIssued,
            'transactionCount' => $transactionCount,
            'recentRecords' => $recentRecords,
            'pendingDefectCount' => $pendingDefectCount,
            'pendingFuelCount' => $pendingFuelCount,
            'recentRequests' => $recentRequests,
            'isDepartmentHead' => $isDepartmentHead,
            'isDriver' => $isDriver,
            'currentYear' => $currentYear,
            'currentMonth' => $currentMonth,
        ]);
    }
}
