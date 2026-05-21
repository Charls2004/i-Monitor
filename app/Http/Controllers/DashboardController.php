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

        $vehicles = Vehicle::with(['registrations', 'insurances'])->orderBy('plate_number')->get();

        // Maintenance staff (staff2) + admin
        $pendingMaintenances = $user->hasAnyRole(['admin', 'staff2'])
            ? \App\Models\Maintenance::with('vehicle')->where('is_paid', false)->latest()->get()
            : collect();

        // Registration staff (staff1) + admin: expiring registrations within 30 days
        $expiringRegistrations = $user->hasAnyRole(['admin', 'staff1'])
            ? \App\Models\Registration::with('vehicle')
                ->whereDate('expiry_date', '<=', now()->addDays(30))
                ->orderBy('expiry_date')
                ->get()
            : collect();

        // Registration staff (staff1) + admin: expiring insurances within 30 days
        $expiringInsurances = $user->hasAnyRole(['admin', 'staff1'])
            ? \App\Models\Insurance::with('vehicle')
                ->whereDate('expiry_date', '<=', now()->addDays(30))
                ->orderBy('expiry_date')
                ->get()
            : collect();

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
        ]);
    }
}
