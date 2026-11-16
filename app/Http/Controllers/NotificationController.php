<?php

namespace App\Http\Controllers;

use App\Models\DefectReport;
use App\Models\FuelWithdrawalSlip;
use App\Models\Notification;
use App\Models\User;
use App\Models\Vehicle;
use App\Services\ExpiryReminderService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class NotificationController extends Controller
{
    public function __construct(private readonly ExpiryReminderService $expiryReminders) {}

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
                ->where('is_read', false)
                ->with(['vehicle', 'defectReport', 'withdrawalSlip'])
                ->orderBy('created_at', 'desc')
                ->get();

            $unreadCount = Notification::where('user_id', Auth::id())
                ->where('is_read', false)
                ->count();

            return view('notifications.index', [
                'driverNotifications' => $driverNotifications,
                'unreadCount' => $unreadCount,
            ]);
        }

        if (Auth::user()->hasRole('department_head')) {
            $notifications = $this->departmentHeadUnreadQuery(Auth::user())
                ->with(['vehicle', 'defectReport', 'withdrawalSlip'])
                ->orderBy('created_at', 'desc')
                ->get();

            $unreadCount = $notifications->count();

            return view('notifications.index', [
                'notifications' => $notifications,
                'unreadCount' => $unreadCount,
            ]);
        }

        if (Auth::user()->hasAnyRole(['staff2', 'admin', 'fuel_staff'])) {
            $notifications = Notification::where('user_id', Auth::id())
                ->where('is_read', false)
                ->with('vehicle')
                ->orderByDesc('created_at')
                ->get();

            return view('notifications.index', [
                'driverNotifications' => $notifications,
                'unreadCount' => $notifications->count(),
            ]);
        }

        if (Auth::user()->hasRole('staff1')) {
            $this->expiryReminders->syncForUser(Auth::user());
        }

        $baseQuery = Notification::where('user_id', Auth::id())
            ->whereIn('expiry_type', ExpiryReminderService::TYPES)
            ->orderBy('due_date', 'asc');

        if (! Auth::user()->hasRole('staff1')) {
            $baseQuery->where('is_read', false);
        }

        $registrationNotifications = (clone $baseQuery)
            ->where('expiry_type', 'registration')
            ->with('vehicle')
            ->get();

        $insuranceNotifications = (clone $baseQuery)
            ->where('expiry_type', 'insurance')
            ->with('vehicle')
            ->get();

        // Non-expiry alerts remain available to the roles that use them, but are
        // deliberately excluded from the Staff 1 reminder tables and counts.
        $notifications = Notification::where('user_id', Auth::id())
            ->where('is_read', false)
            ->where('expiry_type', 'unserviceable')
            ->with('vehicle')
            ->orderBy('created_at', 'desc')
            ->get();

        if (Auth::user()->hasRole('staff1')) {
            $notifications = collect();
        }

        $unreadCount = Auth::user()->hasRole('staff1')
            ? $this->activeReminderQuery()->count()
            : Notification::where('user_id', Auth::id())->where('is_read', false)->count();

        return view('notifications.index', [
            'registrationNotifications' => $registrationNotifications,
            'insuranceNotifications' => $insuranceNotifications,
            'notifications' => $notifications,
            'unreadCount' => $unreadCount,
        ]);
    }

    public function unreadCount()
    {
        if (Auth::user()->hasRole('staff1')) {
            $this->expiryReminders->syncForUser(Auth::user());
        }

        $count = Auth::user()->hasRole('staff1')
            ? $this->activeReminderQuery()->count()
            : (Auth::user()->hasRole('department_head')
                ? $this->departmentHeadUnreadQuery(Auth::user())->count()
                : $this->unreadQuery()->count());

        return response()->json(['count' => $count]);
    }

    public function markAllRead(Request $request)
    {
        if (Auth::user()->hasRole('staff1')) {
            $this->expiryReminders->syncForUser(Auth::user());

            return back();
        }

        $query = Auth::user()->hasRole('department_head')
            ? $this->departmentHeadUnreadQuery(Auth::user())
            : $this->unreadQuery();
        $query->update(['is_read' => true]);

        if ($request->expectsJson()) {
            return response()->json(['count' => 0]);
        }

        return back()->with('success', 'All notifications have been marked as read.');
    }

    public function markRead(Request $request, Notification $notification)
    {
        if ((int) $notification->user_id !== (int) auth()->user()->user_id) {
            abort(403, 'Unauthorized');
        }

        $redirectUrl = $request->boolean('follow')
            ? $this->driverFeedbackUrl($notification)
            : null;

        $notification->is_read = true;
        $notification->save();

        if ($request->expectsJson()) {
            return response()->json([
                'count' => auth()->user()->hasRole('department_head')
                    ? $this->departmentHeadUnreadQuery(auth()->user())->count()
                    : $this->unreadQuery()->count(),
                'redirect_url' => $redirectUrl,
            ]);
        }

        if ($redirectUrl) {
            return redirect()->to($redirectUrl);
        }

        if (auth()->user()->hasAnyRole(['driver', 'department_head'])) {
            if ($notification->expiry_type === 'withdrawal_slip_created') {
                return redirect()->route('fuel.withdrawal-slip.index');
            }
        }

        // Defect notifications link to a page permitted for the recipient's role.
        if (in_array($notification->expiry_type, ['defect_request_created', 'defect_report_created']) ||
            str_contains($notification->title, 'Defect') ||
            str_contains($notification->message, 'MRF-')) {

            if (preg_match('/MRF-?(\d+)/i', $notification->message.' '.$notification->title, $matches)) {
                $mrfNum = (int) $matches[1];
                $defect = DefectReport::where('defect_report_id', $mrfNum)->first();
                if ($defect && auth()->user()->hasAnyRole(['driver', 'department_head'])) {
                    return redirect()->route('driver.defects.index', ['view' => $defect->defect_report_id]);
                }
            }

            if (auth()->user()->hasAnyRole(['staff2', 'admin'])) {
                return redirect()->route('maintenance.defect-requests');
            }

            if (auth()->user()->hasAnyRole(['driver', 'department_head'])) {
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

        if (! in_array($notification->expiry_type, ['registration', 'insurance'], true)) {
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
        $this->expiryReminders->syncForUsers(User::whereIn('role', ['admin', 'staff1'])->get());
    }

    private function unreadQuery()
    {
        return Notification::where('user_id', Auth::id())->where('is_read', false);
    }

    private function departmentHeadUnreadQuery(User $user)
    {
        return Notification::query()
            ->where('user_id', $user->user_id)
            ->where('is_read', false)
            ->where(function ($query) use ($user): void {
                $query->whereHas('withdrawalSlip', function ($slips) use ($user): void {
                    $slips->where(function ($departmentQuery) use ($user): void {
                        $departmentQuery->where('requesting_department_id', $user->department_id)
                            ->orWhere('driver_home_department_id', $user->department_id);
                    });
                })->orWhereHas('defectReport', function ($defects) use ($user): void {
                    $defects->where(function ($departmentQuery) use ($user): void {
                        $departmentQuery->where('department', $user->department)
                            ->orWhereHas('reporter', fn ($reporter) => $reporter->where('department_id', $user->department_id));
                    });
                })->orWhereHas('vehicle', function ($vehicles) use ($user): void {
                    $vehicles->whereRaw('LOWER(TRIM(department)) = ?', [mb_strtolower(trim((string) $user->department))]);
                });
            });
    }

    private function driverFeedbackUrl(Notification $notification): ?string
    {
        $user = auth()->user();

        if (! $user->hasRole('driver')) {
            return null;
        }

        if ($notification->expiry_type === 'defect_declined' && $notification->defect_report_id) {
            $defect = DefectReport::query()
                ->whereKey($notification->defect_report_id)
                ->where('reported_by', $user->user_id)
                ->first();

            abort_unless($defect, 403, 'You cannot view this defect request.');

            return route('driver.defects.index', ['view' => $defect->defect_report_id]);
        }

        if ($notification->expiry_type === 'fuel_declined' && $notification->fuel_withdrawal_slip_id) {
            $slip = FuelWithdrawalSlip::query()
                ->whereKey($notification->fuel_withdrawal_slip_id)
                ->where('user_id', $user->user_id)
                ->first();

            abort_unless($slip, 403, 'You cannot view this withdrawal slip.');

            return route('fuel.withdrawal-slip.index', ['ws_search' => $slip->slip_number]);
        }

        return null;
    }

    private function activeReminderQuery()
    {
        return Notification::where('user_id', Auth::id())
            ->whereIn('expiry_type', ExpiryReminderService::TYPES);
    }
}
