<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Expense;
use App\Models\FuelRecord;
use App\Models\Insurance;
use App\Models\Maintenance;
use App\Models\Notification;
use App\Models\Registration;
use App\Models\User;
use App\Models\Vehicle;
use App\Services\ExpiryReminderService;
use App\Services\SidebarCounts;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(
        private readonly ExpiryReminderService $expiryReminders,
        private readonly SidebarCounts $sidebarCounts,
    ) {}

    public function index(Request $request): View|RedirectResponse
    {
        $user = $request->user();

        if ($user->hasAnyRole(['fuel_staff', 'driver', 'department_head'])) {
            return redirect()->route('fuel.dashboard');
        }

        $currentYear = (int) $request->input('year', now()->format('Y'));
        $currentMonth = (int) $request->input('month', now()->format('n'));

        $this->expiryReminders->syncForUsers(User::whereIn('role', ['admin', 'staff1'])->get());

        $vehicles = Vehicle::with(['registrations', 'insurances'])
            ->where('status', 'serviceable')
            ->where('vehicle_type', '!=', 'machinery') // Machinery is Fuel Staff only
            ->orderBy('plate_number')
            ->get();

        // Maintenance staff (staff2) + admin
        $pendingMaintenances = $user->hasAnyRole(['admin', 'staff2'])
            ? Maintenance::with('vehicle')->where('is_paid', false)->whereNull('archived_at')->latest()->get()
            : collect();

        $today = Carbon::today();
        $thirtyDaysLater = Carbon::today()->addDays(30);

        // Registration staff (staff1) + admin: expiring registrations within 30 days
        $expiringRegistrations = $user->hasAnyRole(['admin', 'staff1'])
            ? Registration::with('vehicle')
                ->whereHas('vehicle', function ($query) {
                    $query->where('vehicle_type', '!=', 'floater');
                })
                ->whereIn('registration_id', function ($query) {
                    $query->selectRaw('MAX(registration_id)')->from('registrations')->groupBy('vehicle_id');
                })
                ->whereDate('expiry_date', '>=', $today)
                ->whereDate('expiry_date', '<=', $thirtyDaysLater)
                ->orderBy('expiry_date')
                ->get()
            : collect();

        // Registration staff (staff1) + admin: expiring insurances within 30 days
        $expiringInsurances = $user->hasAnyRole(['admin', 'staff1'])
            ? Insurance::with('vehicle')
                ->whereIn('insurance_id', function ($query) {
                    $query->selectRaw('MAX(insurance_id)')->from('insurances')->groupBy('vehicle_id');
                })
                ->whereDate('expiry_date', '>=', $today)
                ->whereDate('expiry_date', '<=', $thirtyDaysLater)
                ->orderBy('expiry_date')
                ->get()
            : collect();

        $expiredRegistrationsCount = $user->hasAnyRole(['admin', 'staff1'])
            ? Registration::query()
                ->whereHas('vehicle', function ($query) {
                    $query->where('vehicle_type', '!=', 'floater');
                })
                ->whereIn('registration_id', function ($query) {
                    $query->selectRaw('MAX(registration_id)')->from('registrations')->groupBy('vehicle_id');
                })
                ->whereDate('expiry_date', '<', $today)
                ->count()
            : 0;

        $expiredInsurancesCount = $user->hasAnyRole(['admin', 'staff1'])
            ? Insurance::query()
                ->whereIn('insurance_id', function ($query) {
                    $query->selectRaw('MAX(insurance_id)')->from('insurances')->groupBy('vehicle_id');
                })
                ->whereDate('expiry_date', '<', $today)
                ->count()
            : 0;

        // Fuel stats for Admin
        $totalFuelExpenses = FuelRecord::where('is_archived', false)->sum('expense_amount');
        $totalFuelLiters = FuelRecord::where('is_archived', false)->sum('liters');
        $pendingFuelSlips = $user->hasRole('admin')
            ? $this->sidebarCounts->actionableWithdrawalSlipsQuery($user)
                ->with('creator')
                ->latest('created_at')
                ->get()
            : collect();

        $recentFuelRecords = $user->hasRole('admin')
            ? FuelRecord::with(['vehicle', 'user'])->where('is_archived', false)->orderByDesc('transaction_date')->orderByDesc('created_at')->limit(5)->get()
            : collect();

        // Expenses for graphs (Admin)
        $monthlyExpenses = [];
        if ($user->hasRole('admin')) {
            $expenses = Expense::selectRaw('
                DATE_FORMAT(expense_date, "%Y-%m") as month,
                SUM(CASE WHEN category IN ("registration", "insurance") THEN amount ELSE 0 END) as staff1,
                SUM(CASE WHEN category = "maintenance" THEN amount ELSE 0 END) as staff2
            ')
                ->groupBy('month')
                ->orderBy('month', 'asc')
                ->limit(12)
                ->get();

            $monthlyExpenses = $expenses->map(function ($e) {
                return [
                    'month' => date('M Y', strtotime($e->month.'-01')),
                    'staff1' => (float) $e->staff1,
                    'staff2' => (float) $e->staff2,
                ];
            })->values()->toArray();
        }

        // Maintenance and fuel expense comparison totals
        $staff2Total = Expense::where('category', 'maintenance')->sum('amount');
        $staffExpenseComparison = [
            ['staff' => 'Maintenance', 'amount' => (float) $staff2Total],
            ['staff' => 'Fuel Management', 'amount' => (float) $totalFuelExpenses],
        ];

        // Monthly vehicle & fuel activity summary for current year
        $currentYear = now()->year;
        $months = collect(range(1, 12))->mapWithKeys(function ($m) use ($currentYear) {
            return [sprintf('%02d', $m) => ['month' => date('M Y', mktime(0, 0, 0, $m, 1, $currentYear)), 'registration' => 0, 'insurance' => 0, 'maintenance' => 0, 'fuel' => 0]];
        });
        // Registrations completed per month
        Registration::selectRaw('MONTH(created_at) as m, COUNT(*) as cnt')
            ->whereYear('created_at', $currentYear)
            ->groupBy('m')
            ->get()
            ->each(function ($r) use (&$months) {
                $key = sprintf('%02d', $r->m);
                if ($months->has($key)) {
                    $months->put($key, array_merge($months->get($key), ['registration' => $r->cnt]));
                }
            });
        // Insurances completed per month
        Insurance::selectRaw('MONTH(created_at) as m, COUNT(*) as cnt')
            ->whereYear('created_at', $currentYear)
            ->groupBy('m')
            ->get()
            ->each(function ($i) use (&$months) {
                $key = sprintf('%02d', $i->m);
                if ($months->has($key)) {
                    $months->put($key, array_merge($months->get($key), ['insurance' => $i->cnt]));
                }
            });
        // Maintenance completed per month (is_paid true)
        Maintenance::where('is_paid', true)
            ->selectRaw('MONTH(created_at) as m, COUNT(*) as cnt')
            ->whereYear('created_at', $currentYear)
            ->groupBy('m')
            ->get()
            ->each(function ($m) use (&$months) {
                $key = sprintf('%02d', $m->m);
                if ($months->has($key)) {
                    $months->put($key, array_merge($months->get($key), ['maintenance' => $m->cnt]));
                }
            });
        // Fuel records per month
        FuelRecord::where('is_archived', false)
            ->whereNotNull('transaction_date')
            ->selectRaw('MONTH(transaction_date) as m, COUNT(*) as cnt')
            ->whereYear('transaction_date', $currentYear)
            ->groupBy('m')
            ->get()
            ->each(function ($f) use (&$months) {
                $key = sprintf('%02d', $f->m);
                if ($months->has($key)) {
                    $months->put($key, array_merge($months->get($key), ['fuel' => $f->cnt]));
                }
            });

        $monthlyActivity = $months->values()->map(function ($item) {
            return [
                'month' => $item['month'],
                'registration' => $item['registration'],
                'insurance' => $item['insurance'],
                'maintenance' => $item['maintenance'],
                'fuel' => $item['fuel'],
            ];
        })->toArray();

        $combinedTotalExpenses = Expense::sum('amount') + $totalFuelExpenses;
        $lastUpdated = now()->format('Y-m-d H:i:s');

        // Use the same source as the full Activity Logs screen so every logged
        // system action can appear in the dashboard feed.
        $recentActivityFeed = ActivityLog::query()
            ->with('user')
            ->latest('created_at')
            ->latest('activity_id')
            ->limit(6)
            ->get()
            ->map(function (ActivityLog $activity): array {
                $normalizedAction = Str::lower($activity->action);
                $type = Str::contains($normalizedAction, ['fuel', 'withdrawal'])
                    ? 'fuel'
                    : (Str::contains($normalizedAction, 'maintenance') ? 'maintenance' : 'activity');

                return [
                    'type' => $type,
                    'title' => Str::headline($activity->action),
                    'subtitle' => Str::limit($activity->description ?: 'System activity recorded.', 80),
                    'timestamp' => $activity->created_at,
                    'badge' => Str::headline($activity->user?->currentRole() ?? 'System'),
                    'badge_color' => $type === 'fuel' ? 'emerald' : 'amber',
                ];
            });

        return view('dashboard.index', [
            'user' => $user,
            'lastUpdated' => $lastUpdated,
            'totalVehicles' => Vehicle::where('vehicle_type', '!=', 'machinery')->count(),
            'serviceableVehicles' => Vehicle::where('vehicle_type', '!=', 'machinery')->where('status', 'serviceable')->count(),
            'unserviceableVehicles' => Vehicle::where('vehicle_type', '!=', 'machinery')->where('status', 'unserviceable')->count(),
            'paidMaintenanceTotal' => (float) Maintenance::where('is_paid', true)->sum('total_cost'),
            'totalExpenses' => $combinedTotalExpenses,
            'totalFuelExpenses' => $totalFuelExpenses,
            'totalFuelLiters' => $totalFuelLiters,
            'pendingFuelSlips' => $pendingFuelSlips,
            'recentFuelRecords' => $recentFuelRecords,
            'recentActivityFeed' => $recentActivityFeed,
            'unreadNotifications' => Notification::where('is_read', false)->count(),
            'vehicles' => $vehicles,
            'pendingMaintenances' => $pendingMaintenances,
            'expiringRegistrations' => $expiringRegistrations,
            'expiringInsurances' => $expiringInsurances,
            'expiredRegistrationsCount' => $expiredRegistrationsCount,
            'expiredInsurancesCount' => $expiredInsurancesCount,
            'staffExpenseComparison' => $staffExpenseComparison,
            'monthlyActivity' => $monthlyActivity,
            'monthlyExpenses' => $monthlyExpenses,
            'currentMonth' => $currentMonth,
            'currentYear' => $currentYear,
            'dashboardVersion' => $this->dashboardVersion(),
        ]);
    }

    public function version(Request $request)
    {
        abort_if($request->user()->hasAnyRole(['fuel_staff', 'driver', 'department_head']), 403);

        return response()->json(['version' => $this->dashboardVersion()])
            ->header('Cache-Control', 'private, no-store');
    }

    private function dashboardVersion(): string
    {
        $tables = [
            'vehicles', 'registrations', 'insurances', 'maintenances',
            'maintenance_parts', 'fuel_records', 'fuel_withdrawal_slips',
            'expenses', 'notifications', 'activity_logs',
        ];

        $state = [];
        foreach ($tables as $table) {
            $row = DB::table($table)->selectRaw('COUNT(*) as total, MAX(updated_at) as latest')->first();
            $state[] = [$table, $row->total, $row->latest];
        }

        return hash('sha256', json_encode($state));
    }

    public function updateDocument(Request $request, string $type, string $vehicleId)
    {
        $user = $request->user();

        if (! $user || ! $user->hasAnyRole(['admin', 'staff1'])) {
            return redirect()
                ->route('dashboard')
                ->with('error', 'You are not authorized to update vehicle documents.');
        }

        if (! in_array($type, ['registration', 'insurance'], true)) {
            return redirect()
                ->route('dashboard')
                ->with('error', 'This dashboard alert does not have a matching vehicle document update.');
        }

        if (! ctype_digit($vehicleId)) {
            return redirect()
                ->route('dashboard')
                ->with('error', 'The related vehicle could not be found.');
        }

        $vehicle = Vehicle::find((int) $vehicleId);

        if (! $vehicle) {
            return redirect()
                ->route('dashboard')
                ->with('error', 'The related vehicle could not be found.');
        }

        return redirect()->route('vehicle-documents.index', [
            'type' => $type,
            'vehicle_id' => $vehicle->vehicle_id,
        ]);
    }
}
