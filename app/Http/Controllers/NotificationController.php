<?php

namespace App\Http\Controllers;

use App\Models\Insurance;
use App\Models\Notification;
use App\Models\Registration;
use App\Models\Vehicle;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class NotificationController extends Controller
{
    public function index()
    {
        // Auto-dismiss notifications whose vehicle has been deleted
        Notification::where('user_id', Auth::id())
            ->where('is_read', false)
            ->whereNotNull('vehicle_id')
            ->whereDoesntHave('vehicle')
            ->update(['is_read' => true]);

        if (Auth::user()->hasRole('driver')) {
            $driverNotifications = Notification::where('user_id', Auth::id())
                ->where(function ($query) {
                    $query->where('is_read', false)
                          ->orWhere('updated_at', '>=', now()->subDay());
                })
                ->with('vehicle')
                ->orderBy('created_at', 'desc')
                ->get();

            $unreadCount = Notification::where('user_id', Auth::id())
                ->where('is_read', false)
                ->count();

            return view('notifications.index', [
                'driverNotifications' => $driverNotifications,
                'unreadCount'         => $unreadCount,
            ]);
        }

        if (Auth::user()->hasRole('department_head')) {
            $notifications = Notification::where('user_id', Auth::id())
                ->where('is_read', false)
                ->with('vehicle')
                ->orderBy('created_at', 'desc')
                ->get();

            $unreadCount = Notification::where('user_id', Auth::id())
                ->where('is_read', false)
                ->count();

            return view('notifications.index', [
                'notifications' => $notifications,
                'unreadCount'   => $unreadCount,
            ]);
        }

        $baseQuery = Notification::where('user_id', Auth::id())
            ->where('is_read', false)
            ->orderBy('due_date', 'asc');

        $registrationNotifications = (clone $baseQuery)
            ->where('expiry_type', 'registration')
            ->with('vehicle')
            ->get();

        $insuranceNotifications = (clone $baseQuery)
            ->where('expiry_type', 'insurance')
            ->with('vehicle')
            ->get();

        // For fuel_staff and other types, keep a flat list (only unserviceable alerts for fuel staff)
        $notifications = Notification::where('user_id', Auth::id())
            ->where('is_read', false)
            ->where('expiry_type', 'unserviceable')
            ->with('vehicle')
            ->orderBy('created_at', 'desc')
            ->get();

        $unreadCount = Notification::where('user_id', Auth::id())
            ->where('is_read', false)
            ->count();

        return view('notifications.index', [
            'registrationNotifications' => $registrationNotifications,
            'insuranceNotifications'    => $insuranceNotifications,
            'notifications'             => $notifications,
            'unreadCount'               => $unreadCount,
        ]);
    }

    public function unreadCount()
    {
        $count = Notification::where('user_id', Auth::id())
            ->where('is_read', false)
            ->count();

        return response()->json(['count' => $count]);
    }

    public function markAllRead()
    {
        Notification::where('user_id', Auth::id())
            ->where('is_read', false)
            ->update(['is_read' => true]);

        return back()->with('success', 'All notifications have been marked as read.');
    }

    public function markRead(Notification $notification)
    {
        if ((int) $notification->user_id !== (int) auth()->user()->user_id) {
            abort(403, 'Unauthorized');
        }

        $notification->is_read = true;
        $notification->save();

        if (auth()->user()->hasRole('driver', 'department_head')) {
            if ($notification->expiry_type === 'withdrawal_slip_created') {
                return redirect()->route('fuel.withdrawal-slip.index');
            }

            // Check if this is a defect report notification
            if (in_array($notification->expiry_type, ['defect_request_created', 'defect_report_created']) ||
                str_contains($notification->title, 'Defect') ||
                str_contains($notification->message, 'MRF-')) {

                if (preg_match('/MRF-?(\d+)/i', $notification->message . ' ' . $notification->title, $matches)) {
                    $mrfNum = (int) $matches[1];
                    $defect = \App\Models\DefectReport::where('defect_report_id', $mrfNum)->first();
                    if ($defect) {
                        return redirect()->route('driver.defects.index', ['view' => $defect->defect_report_id]);
                    }
                }
                return redirect()->route('driver.defects.index');
            }
        }

        return back()->with('success', 'Notification marked as read.');
    }

    public function updateDocument(Notification $notification)
    {
        if (auth()->user()->hasRole('driver')) {
            abort(403, 'Drivers are not permitted to access vehicle document updates.');
        }

        if ((int) $notification->user_id !== (int) auth()->user()->user_id) {
            abort(403, 'Unauthorized');
        }

        if (!in_array($notification->expiry_type, ['registration', 'insurance'], true)) {
            return back()->with('error', 'This notification does not have a matching vehicle document update.');
        }

        if (! $notification->vehicle_id) {
            return back()->with('error', 'This notification is missing a related vehicle.');
        }

        $vehicle = Vehicle::find($notification->vehicle_id);

        if (! $vehicle) {
            return back()->with('error', 'The related vehicle could not be found.');
        }

        if ($notification->expiry_type === 'registration') {
            return redirect()->route('vehicle-documents.index', [
                'type' => 'registration',
                'vehicle_id' => $vehicle->vehicle_id,
            ]);
        }

        return redirect()->route('vehicle-documents.index', [
            'type' => 'insurance',
            'vehicle_id' => $vehicle->vehicle_id,
        ]);
    }

    public function generateDueNotifications(): void
    {
        $today = Carbon::today();
        $thirtyDaysLater = Carbon::today()->addDays(30);
        $targetUsers = \App\Models\User::whereIn('role', ['admin', 'staff1'])->get();

        if ($targetUsers->isEmpty()) return;

        $dueRegistrations = Registration::with('vehicle')
            ->whereHas('vehicle', function ($query) {
                $query->where('vehicle_type', '!=', 'floater');
            })
            ->whereIn('registration_id', function ($query) {
                $query->selectRaw('MAX(registration_id)')->from('registrations')->groupBy('vehicle_id');
            })
            ->whereDate('expiry_date', '>=', $today)
            ->whereDate('expiry_date', '<=', $thirtyDaysLater)
            ->get();

        foreach ($dueRegistrations as $registration) {
            $plate = $registration->vehicle?->plate_number ?? ('Vehicle ID ' . $registration->vehicle_id);
            $expiry = $registration->expiry_date instanceof \Carbon\Carbon ? $registration->expiry_date->toDateString() : $registration->expiry_date;

            foreach ($targetUsers as $user) {
                Notification::firstOrCreate(
                    [
                        'user_id' => $user->user_id,
                        'vehicle_id' => $registration->vehicle_id,
                        'expiry_type' => 'registration',
                        'due_date' => $expiry,
                    ],
                    [
                        'title' => 'Registration Expiring Soon',
                        'message' => "The registration (LTO) for vehicle <strong>{$plate}</strong> will expire on <strong>{$expiry}</strong>.",
                        'is_read' => false,
                        'sent_at' => now(),
                    ]
                );
            }
        }

        $dueInsurances = Insurance::with('vehicle')
            ->whereIn('insurance_id', function ($query) {
                $query->selectRaw('MAX(insurance_id)')->from('insurances')->groupBy('vehicle_id');
            })
            ->whereDate('expiry_date', '>=', $today)
            ->whereDate('expiry_date', '<=', $thirtyDaysLater)
            ->get();

        foreach ($dueInsurances as $insurance) {
            $plate = $insurance->vehicle?->plate_number ?? ('Vehicle ID ' . $insurance->vehicle_id);
            $expiry = $insurance->expiry_date instanceof \Carbon\Carbon ? $insurance->expiry_date->toDateString() : $insurance->expiry_date;

            foreach ($targetUsers as $user) {
                Notification::firstOrCreate(
                    [
                        'user_id' => $user->user_id,
                        'vehicle_id' => $insurance->vehicle_id,
                        'expiry_type' => 'insurance',
                        'due_date' => $expiry,
                    ],
                    [
                        'title' => 'Insurance Expiring Soon',
                        'message' => "The insurance policy (<strong>" . ($insurance->policy_number ?? 'N/A') . "</strong>) for vehicle <strong>{$plate}</strong> will expire on <strong>{$expiry}</strong>.",
                        'is_read' => false,
                        'sent_at' => now(),
                    ]
                );
            }
        }
    }
}
