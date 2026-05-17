<?php

namespace App\Http\Controllers;

use App\Http\Controllers\NotificationController;
use App\Models\Expense;
use App\Models\Notification;
use App\Models\Vehicle;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index(Request $request): \Illuminate\View\View
    {
        (new NotificationController())->generateDueNotifications();

        $monthlyRenewals = DB::table('registrations')
            ->selectRaw('MONTH(issue_date) as month, COUNT(*) as total')
            ->groupBy('month')
            ->pluck('total', 'month')
            ->toArray();

        $vehicles = Vehicle::with(['registrations', 'insurances'])->orderBy('plate_number')->get();

        return view('dashboard.index', [
            'user' => $request->user(),
            'totalVehicles' => Vehicle::count(),
            'serviceableVehicles' => Vehicle::where('status', 'serviceable')->count(),
            'unserviceableVehicles' => Vehicle::where('status', 'unserviceable')->count(),
            'totalExpenses' => Expense::sum('amount'),
            'monthlyRenewals' => $monthlyRenewals,
            'unreadNotifications' => Notification::where('is_read', false)->count(),
            'vehicles' => $vehicles,
            'pendingMaintenances' => $request->user()->hasAnyRole(['admin', 'staff2']) 
                ? \App\Models\Maintenance::with('vehicle')->where('is_paid', false)->latest()->get()
                : collect(),
        ]);
    }
}
