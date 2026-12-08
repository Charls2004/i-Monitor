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
use Illuminate\Support\Str;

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
                ->with(['vehicle', 'withdrawalSlip'])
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

    public function dropdown()
    {
        $user = Auth::user();
        if ($user->hasRole('staff1')) {
            $this->expiryReminders->syncForUser($user);
        }

        $query = Notification::query()->where('user_id', $user->user_id)
            ->where(function ($query): void {
                $query->whereNull('vehicle_id')->orWhereHas('vehicle');
            });

        if ($user->hasRole('department_head')) {
            $query->forDepartmentHead($user);
        } elseif ($user->hasRole('staff1')) {
            $query->whereIn('expiry_type', ExpiryReminderService::TYPES);
        }

        $count = (clone $query)->where('is_read', false)->count();
        $items = $query->with([
            'vehicle', 'defectReport.vehicle',
            'withdrawalSlip.vehicle', 'withdrawalSlip.requestingDepartment', 'withdrawalSlip.vehicleDepartment',
        ])->latest('created_at')->latest('notification_id')->limit(5)->get()
            ->map(fn (Notification $notification) => $this->dropdownItem($notification));

        return response()->json(['count' => $count, 'items' => $items]);
    }

    private function dropdownItem(Notification $notification): array
    {
        $slip = $notification->withdrawalSlip;
        if ($slip) {
            $status = match ($slip->status) {
                'pending', 'pending_dept_head' => 'Pending Department Approval',
                'pending_staff' => 'Pending Approval',
                'approved' => 'Approved',
                'declined', 'rejected' => 'Declined',
                default => Str::headline((string) $slip->status),
            };
            $slipNumber = ltrim((string) ($slip->slip_number ?: $slip->getKey()), '#');
            $title = 'Withdrawal Slip #'.$slipNumber.' - '.$status;
            if ($notification->title === "Driver's Trip Ticket Uses Your Department Vehicle") {
                $title = 'Your Department Vehicle Requested - Ticket #'.$slipNumber.' - '.$status;
            }
            $vehicle = $slip->vehicle?->vehicle_display_identifier ?: $slip->plate_number;
            $departments = array_values(array_filter([
                $slip->requestingDepartment?->name,
                $slip->vehicleDepartment?->name,
            ]));
            $message = collect([
                $vehicle ? 'Vehicle: '.$vehicle : null,
                count($departments) === 2 ? implode(' → ', $departments) : ($departments[0] ?? null),
            ])->filter()->join(' · ');
        } elseif ($notification->defectReport) {
            $defect = $notification->defectReport;
            $title = 'Maintenance Request '.$defect->ref_number.' - '.Str::headline((string) $defect->status);
            $message = $defect->vehicle?->vehicle_display_identifier
                ? 'Vehicle: '.$defect->vehicle->vehicle_display_identifier : '';
        } else {
            $title = Str::limit(strip_tags((string) $notification->title), 90);
            $message = $notification->vehicle?->vehicle_display_identifier
                ? 'Vehicle: '.$notification->vehicle->vehicle_display_identifier : '';
            if ($notification->due_date) {
                $message .= ($message ? ' · ' : '').'Due: '.\Carbon\Carbon::parse($notification->due_date)->format('M d, Y');
            }
        }

        return [
            'id' => $notification->getKey(),
            'title' => $title,
            'message' => $message,
            'time' => $notification->created_at?->format('M d, g:i A') ?? '',
            'is_read' => $notification->is_read,
            'read_url' => route('notifications.read', $notification),
            'details_url' => route('notifications.details', $notification),
        ];
    }

    public function details(Notification $notification): \Illuminate\Http\JsonResponse
    {
        $user = Auth::user();
        abort_unless((int) $notification->user_id === (int) $user->user_id, 403);
        if ($user->hasRole('department_head')) {
            abort_unless(Notification::whereKey($notification->getKey())->forDepartmentHead($user)->exists(), 403);
        }

        $notification->loadMissing(['withdrawalSlip.createdBy', 'withdrawalSlip.creator', 'withdrawalSlip.homeDepartment',
            'withdrawalSlip.requestingDepartment', 'withdrawalSlip.vehicleDepartment', 'defectReport.vehicle', 'vehicle']);
        $data = $notification->data ?? [];
        $details = is_array($data['details'] ?? null) ? $data['details'] : [];
        if ($slip = $notification->withdrawalSlip) {
            $details += [
                'slip_number' => $slip->slip_number, 'creator' => $slip->createdBy?->name,
                'creator_department' => $slip->createdBy?->department, 'driver' => $slip->driver_name,
                'home_department' => $slip->homeDepartment?->name, 'requesting_department' => $slip->requestingDepartment?->name,
                'vehicle' => $slip->plate_number, 'vehicle_department' => $slip->vehicleDepartment?->name,
                'passenger_name' => $slip->passenger_name, 'destinations' => $slip->destinations,
                'purpose' => $slip->purpose, 'quantity' => $slip->quantity !== null ? $slip->quantity.' '.$slip->unit : null,
                'charged_to' => $slip->charged_to, 'status' => $slip->status,
            ];
        } elseif ($defect = $notification->defectReport) {
            $details += ['reference' => $defect->ref_number, 'vehicle' => $defect->vehicle?->vehicle_display_identifier,
                'description' => $defect->description, 'status' => $defect->status];
        } elseif ($notification->vehicle) {
            $details += ['vehicle' => $notification->vehicle->vehicle_display_identifier];
        }

        $fields = [];
        foreach ([
            'slip_number' => 'Trip ticket', 'reference' => 'Request reference', 'creator' => 'Created by',
            'creator_department' => 'Creator department', 'driver' => 'Driver', 'home_department' => 'Driver department',
            'requesting_department' => 'Requesting department', 'vehicle' => 'Vehicle', 'vehicle_department' => 'Vehicle department',
            'passenger_name' => 'Authorized passenger', 'destinations' => 'Places to visit', 'purpose' => 'Purpose',
            'description' => 'Description', 'quantity' => 'Quantity', 'charged_to' => 'Charged to', 'status' => 'Status',
        ] as $key => $label) {
            if (is_scalar($details[$key] ?? null) && filled($details[$key])) {
                $value = (string) $details[$key];
                if ($key === 'status') {
                    $value = $value === 'pending_staff' ? 'Pending for Withdrawal Slip' : Str::headline($value);
                }
                $fields[] = ['label' => $label, 'value' => $value];
            }
        }
        foreach (is_array($data['changes'] ?? null) ? $data['changes'] : [] as $change) {
            if (is_array($change) && is_scalar($change['label'] ?? null)
                && is_scalar($change['old'] ?? null) && is_scalar($change['new'] ?? null)) {
                $fields[] = ['label' => (string) $change['label'], 'value' => $change['old'].' → '.$change['new']];
            }
        }

        return response()->json([
            'id' => $notification->getKey(), 'title' => $notification->title,
            'time' => $notification->created_at?->format('M d, Y g:i A'),
            'message' => preg_replace('/\bpending_staff\b/i', 'Pending for Withdrawal Slip',
                html_entity_decode(strip_tags((string) $notification->message), ENT_QUOTES | ENT_HTML5, 'UTF-8')),
            'fields' => $fields,
        ])->header('Cache-Control', 'private, no-store');
    }

    public function markAllRead(Request $request)
    {
        if (Auth::user()->hasRole('staff1')) {
            $this->expiryReminders->syncForUser(Auth::user());

            if ($request->expectsJson()) {
                $this->activeReminderQuery()->where('is_read', false)->update(['is_read' => true]);

                return response()->json(['count' => 0]);
            }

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

        $redirectUrl = null;
        if ($request->boolean('follow')) {
            $redirectUrl = $this->driverFeedbackUrl($notification);

            $slip = $notification->withdrawalSlip;
            if (! $redirectUrl
                && auth()->user()->hasAnyRole(['admin', 'fuel_staff'])
                && $slip?->isPendingStaff()) {
                $redirectUrl = $this->isFuelStaffApprovalNotification($notification, $slip)
                    ? route('fuel.withdrawal-slip.index', ['ws_status' => 'pending_staff'])
                    : route('fuel.withdrawal-slip.review', $slip);
            }

            $redirectUrl ??= $this->dropdownDestination($notification);
        }

        $notification->is_read = true;
        $notification->save();

        if ($request->expectsJson()) {
            return response()->json([
                'count' => auth()->user()->hasRole('department_head')
                    ? $this->departmentHeadUnreadQuery(auth()->user())->count()
                    : (auth()->user()->hasRole('staff1')
                        ? $this->activeReminderQuery()->where('is_read', false)->count()
                        : $this->unreadQuery()->count()),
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
        return Notification::query()->unreadForDepartmentHead($user);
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

            return route('fuel.withdrawal-slip.index', [
                'ws_status' => 'declined',
                'ws_search' => $slip->slip_number,
            ]);
        }

        return null;
    }

    private function isFuelStaffApprovalNotification(Notification $notification, FuelWithdrawalSlip $slip): bool
    {
        if ($notification->expiry_type !== 'fuel_workflow') {
            return false;
        }

        $eventKey = (string) $notification->event_key;
        $prefix = 'fuel:'.$slip->getKey().':';

        return str_starts_with($eventKey, $prefix.'stage_one_approved_r')
            || ($eventKey === $prefix.'created' && $slip->created_by_role === 'department_head')
            || in_array($notification->title, [
                'Withdrawal Slip Pending Fuel Staff Approval',
                'Withdrawal Slip Approved by Department Head',
            ], true);
    }

    private function dropdownDestination(Notification $notification): string
    {
        $user = auth()->user();
        if ($notification->withdrawalSlip) {
            $slip = $notification->withdrawalSlip;
            if ($user->hasRole('department_head')
                && $user->department_id
                && (int) $slip->vehicle_department_id === (int) $user->department_id
                && (int) $slip->requesting_department_id !== (int) $user->department_id
                && $slip->vehicle_id) {
                return route('vehicle.profile', $slip->vehicle_id);
            }
            if ($user->hasAnyRole(['admin', 'fuel_staff']) && $slip->isApproved()) {
                return route('fuel.withdrawal-slip.approved', [
                    'ws_search' => $slip->slip_number,
                ]);
            }

            $status = $slip->isApproved() ? 'approved'
                : ($slip->isDeclined() ? 'declined'
                    : ($user->hasRole('admin') && $slip->isPendingDeptHead() ? 'pending_dept_head' : 'pending_staff'));

            return route('fuel.withdrawal-slip.index', [
                'ws_status' => $status,
                'ws_search' => $slip->slip_number,
            ]);
        }

        if ($notification->defectReport) {
            return $user->hasAnyRole(['staff2', 'admin'])
                ? route('maintenance.defect-requests', ['search' => $notification->defectReport->ref_number])
                : route('driver.defects.index', ['view' => $notification->defectReport->getKey()]);
        }

        if ($notification->vehicle_id && $user->hasAnyRole(['admin', 'staff1'])) {
            return route('vehicle.profile', $notification->vehicle_id);
        }

        return route('notifications.index');
    }

    private function activeReminderQuery()
    {
        return Notification::where('user_id', Auth::id())
            ->whereIn('expiry_type', ExpiryReminderService::TYPES);
    }
}
