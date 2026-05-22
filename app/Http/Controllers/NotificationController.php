<?php

namespace App\Http\Controllers;

use App\Models\Insurance;
use App\Models\Notification;
use App\Models\Registration;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class NotificationController extends Controller
{
    public function index()
    {
        $notifications = Notification::where('user_id', Auth::id())
            ->orderBy('is_read', 'asc')
            ->orderBy('created_at', 'desc')
            ->paginate(15);

        return view('notifications.index', [
            'notifications' => $notifications,
        ]);
    }

    public function unreadCount()
    {
        $count = Notification::where('user_id', Auth::id())
            ->where('is_read', false)
            ->count();

        return response()->json(['count' => $count]);
    }

    public function markRead(Notification $notification)
    {
        if ($notification->user_id !== Auth::id()) {
            abort(403, 'Unauthorized');
        }

        $notification->is_read = true;
        $notification->save();

        return back()->with('success', 'Notification marked as read.');
    }

    public function generateDueNotifications(): void
    {
        $cutoff = Carbon::today()->addMonth();

        $dueRegistrations = Registration::with('vehicle')
            ->whereDate('expiry_date', '<=', $cutoff)
            ->get();

        foreach ($dueRegistrations as $registration) {
            Notification::firstOrCreate(
                [
                    'vehicle_id' => $registration->vehicle_id,
                    'title' => 'Registration Due',
                    'message' => "Registration for {$registration->vehicle->plate_number} expires on {$registration->expiry_date}.",
                ],
                ['is_read' => false]
            );
        }

        $dueInsurances = Insurance::with('vehicle')
            ->whereDate('expiry_date', '<=', $cutoff)
            ->get();

        foreach ($dueInsurances as $insurance) {
            Notification::firstOrCreate(
                [
                    'vehicle_id' => $insurance->vehicle_id,
                    'title' => 'Insurance Due',
                    'message' => "Insurance for {$insurance->vehicle->plate_number} expires on {$insurance->expiry_date}.",
                ],
                ['is_read' => false]
            );
        }
    }
}

