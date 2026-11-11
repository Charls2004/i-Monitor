<?php

namespace App\Http\Controllers;

use App\Models\Expense;
use App\Models\FuelRecord;
use App\Models\FuelWithdrawalSlip;
use App\Models\Insurance;
use App\Models\Maintenance;
use App\Models\Notification;
use App\Models\Registration;
use App\Models\User;
use App\Models\Vehicle;
use App\Services\ExpiryReminderService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(private readonly ExpiryReminderService $expiryReminders) {}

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

        // Fuel stats for Admin
        $totalFuelExpenses = FuelRecord::where('is_archived', false)->sum('expense_amount');
        $totalFuelLiters = FuelRecord::where('is_archived', false)->sum('liters');
        $pendingFuelSlips = $user->hasRole('admin')
            ? FuelWithdrawalSlip::with('creator')->where('is_archived', false)->where('status', 'pending')->latest('created_at')->get()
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

        // Staff & Fuel expense comparison totals
        $staff1Total = Expense::whereIn('category', ['registration', 'insurance'])->sum('amount');
        $staff2Total = Expense::where('category', 'maintenance')->sum('amount');
        $staffExpenseComparison = [
            ['staff' => 'Registration & Insurance', 'amount' => (float) $staff1Total],
            ['staff' => 'Maintenance', 'amount' => (float) $staff2Total],
            ['staff' => 'Fuel Management', 'amount' => (float) $totalFuelExpenses],
        ];

        // Registry cost breakdown for staff1 donut chart
        $regFees = Expense::where('category', 'registration')->sum('amount');
        $insPremiums = Expense::where('category', 'insurance')->sum('amount');
        $registryCostBreakdown = [
            ['label' => 'Registration Fees',   'amount' => (float) $regFees],
            ['label' => 'Insurance Premiums',  'amount' => (float) $insPremiums],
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

        // Recent Activity Feed compilation
        $recentActivityFeed = collect();
        foreach ($recentFuelRecords as $fuel) {
            $recentActivityFeed->push([
                'type' => 'fuel',
                'title' => 'Fuel Issued: '.($fuel->vehicle->display_identifier ?? 'Asset'),
                'subtitle' => number_format($fuel->liters, 1).'L • ₱'.number_format($fuel->expense_amount, 2).' by '.($fuel->user->name ?? 'Staff'),
                'timestamp' => $fuel->transaction_date ? Carbon::parse($fuel->transaction_date) : $fuel->created_at,
                'badge' => ucfirst($fuel->approval_status ?? 'Approved'),
                'badge_color' => ($fuel->approval_status === 'approved' ? 'emerald' : 'amber'),
            ]);
        }
        foreach ($pendingMaintenances as $maint) {
            $recentActivityFeed->push([
                'type' => 'maintenance',
                'title' => 'Maintenance Request: '.($maint->vehicle->display_identifier ?? 'Vehicle'),
                'subtitle' => Str::limit($maint->description ?? 'For Repair', 45),
                'timestamp' => $maint->created_at,
                'badge' => 'For Repair',
                'badge_color' => 'amber',
            ]);
        }
        $recentActivityFeed = $recentActivityFeed->sortByDesc('timestamp')->take(6)->values();

        return view('dashboard.index', [
            'user' => $user,
            'lastUpdated' => $lastUpdated,
            'totalVehicles' => Vehicle::where('vehicle_type', '!=', 'machinery')->count(),
            'serviceableVehicles' => Vehicle::where('vehicle_type', '!=', 'machinery')->where('status', 'serviceable')->count(),
            'unserviceableVehicles' => Vehicle::where('vehicle_type', '!=', 'machinery')->where('status', 'unserviceable')->count(),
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
            'staffExpenseComparison' => $staffExpenseComparison,
            'monthlyActivity' => $monthlyActivity,
            'monthlyExpenses' => $monthlyExpenses,
            'currentMonth' => $currentMonth,
            'currentYear' => $currentYear,
            'registryCostBreakdown' => $registryCostBreakdown,
        ]);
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
