<?php

namespace App\Http\Controllers;

use App\Http\Controllers\NotificationController;
use App\Models\Expense;
use App\Models\Notification;
use App\Models\Vehicle;
use App\Models\Insurance;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index(Request $request): \Illuminate\View\View
    {
        (new NotificationController())->generateDueNotifications();

        $user = $request->user();

        $vehicles = Vehicle::with(['registrations', 'insurances'])
            ->where('status', 'serviceable')
            ->orderBy('plate_number')
            ->get();

        // Maintenance staff (staff2) + admin
        $pendingMaintenances = $user->hasAnyRole(['admin', 'staff2'])
            ? \App\Models\Maintenance::with('vehicle')->where('is_paid', false)->whereNull('archived_at')->latest()->get()
            : collect();

        // Registration staff (staff1) + admin: expiring registrations within 30 days
        $expiringRegistrations = $user->hasAnyRole(['admin', 'staff1'])
            ? \App\Models\Registration::with('vehicle')
                ->whereIn('registration_id', function ($query) {
                    $query->selectRaw('MAX(registration_id)')->from('registrations')->groupBy('vehicle_id');
                })
                ->whereDate('expiry_date', '<=', now()->addDays(30))
                ->orderBy('expiry_date')
                ->get()
            : collect();

        // Registration staff (staff1) + admin: expiring insurances within 30 days
        $expiringInsurances = $user->hasAnyRole(['admin', 'staff1'])
            ? \App\Models\Insurance::with('vehicle')
                ->whereIn('insurance_id', function ($query) {
                    $query->selectRaw('MAX(insurance_id)')->from('insurances')->groupBy('vehicle_id');
                })
                ->whereDate('expiry_date', '<=', now()->addDays(30))
                ->orderBy('expiry_date')
                ->get()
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
                    'month' => date('M Y', strtotime($e->month . '-01')),
                    'staff1' => (float) $e->staff1,
                    'staff2' => (float) $e->staff2,
                ];
            })->values()->toArray();
        }

        return view('dashboard.index', [
            'user'                  => $user,
            'totalVehicles'         => Vehicle::count(),
            'serviceableVehicles'   => Vehicle::where('status', 'serviceable')->count(),
            'unserviceableVehicles' => Vehicle::where('status', 'unserviceable')->count(),
            'totalExpenses'         => Expense::sum('amount'),
            'unreadNotifications'   => Notification::where('is_read', false)->count(),
            'vehicles'              => $vehicles,
            'pendingMaintenances'   => $pendingMaintenances,
            'expiringRegistrations' => $expiringRegistrations,
            'expiringInsurances'    => $expiringInsurances,
            'monthlyExpenses'       => $monthlyExpenses,
        ]);
    }
}
