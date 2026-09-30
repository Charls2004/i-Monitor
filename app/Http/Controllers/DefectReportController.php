<?php

namespace App\Http\Controllers;

use App\Models\DefectReport;
use App\Models\DriverVehicleAssignment;
use App\Models\Maintenance;
use App\Models\Notification;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Http\Request;

class DefectReportController extends Controller
{
    /* ══════════════════════════════════════════════════════
     *  DRIVER — submit & manage their own reports
     * ══════════════════════════════════════════════════════ */

    /**
     * Driver: form (left panel) + my reports table (right panel).
     */
    public function index(Request $request)
    {
        $driver = auth()->user();

        // Only show vehicles in the driver's personal asset list
        $myVehicleIds = DriverVehicleAssignment::where('user_id', $driver->user_id)
            ->pluck('vehicle_id')
            ->toArray();

        $myVehicles = Vehicle::whereIn('vehicle_id', $myVehicleIds)
            ->orderBy('plate_number')
            ->get();

        $myReports = DefectReport::with('vehicle')
            ->where('reported_by', $driver->user_id)
            ->where('is_archived', false)
            ->orderByDesc('created_at')
            ->get();

        return view('driver.defects.index', [
            'myVehicles' => $myVehicles,
            'myReports'  => $myReports,
            'isArchiveView' => false,
        ]);
    }

    /**
     * Driver: view archived reports.
     */
    public function archivedList(Request $request)
    {
        $driver = auth()->user();

        $myReports = DefectReport::with('vehicle')
            ->where('reported_by', $driver->user_id)
            ->where('is_archived', true)
            ->orderByDesc('created_at')
            ->get();

        // We can reuse the same view, but with no form on the left, or just pass a flag
        return view('driver.defects.archived', [
            'myReports' => $myReports,
        ]);
    }

    /**
     * Driver: archive a defect report.
     */
    public function archive(DefectReport $defect)
    {
        if ($defect->reported_by !== auth()->id()) {
            abort(403);
        }

        $defect->update(['is_archived' => true]);

        return back()->with('success', "Report {$defect->ref_number} archived successfully.");
    }

    /**
     * Driver: save new defect report.
     */
    public function store(Request $request)
    {
        $driver = $request->user();

        // Confirm the chosen vehicle is in the driver's asset list
        $myVehicleIds = DriverVehicleAssignment::where('user_id', $driver->user_id)
            ->pluck('vehicle_id')
            ->toArray();

        $validated = $request->validate([
            'vehicle_id'           => ['required', 'integer', 'in:' . implode(',', $myVehicleIds ?: [0])],
            'defect_date'          => ['required', 'date', 'before_or_equal:today'],
            'severity'             => ['required', 'in:minor,moderate,critical'],
            'description'          => ['required', 'string', 'max:2000'],
        ]);

        $report = DefectReport::create([
            ...$validated,
            'reported_by' => $driver->user_id,
            'status'      => 'pending_approval',
        ]);

        // Notify Driver if report was filed on their behalf by someone else
        if ((int) $user->user_id !== (int) $driver->user_id) {
            $creatorRoleLabel = match ($user->role) {
                'admin' => 'Administrator',
                'department_head' => 'Department Head',
                'staff1', 'fuel_staff' => 'Fuel Staff',
                'staff2' => 'Maintenance Staff',
                default => ucfirst(str_replace('_', ' ', $user->role)),
            };
            $refNo = str_starts_with($report->ref_number, '#') ? $report->ref_number : ('#' . $report->ref_number);
            $vehicleIdent = $report->vehicle->display_identifier ?? 'vehicle';

            Notification::create([
                'user_id'     => $driver->user_id,
                'vehicle_id'  => $report->vehicle_id,
                'title'       => 'Defect Request Filed for You',
                'message'     => "A defect request {$refNo} for vehicle {$vehicleIdent} was filed for you by {$user->name} ({$creatorRoleLabel}).",
                'expiry_type' => 'defect_request_created',
                'is_read'     => false,
                'sent_at'     => now(),
            ]);
        }

        // Notify Department Head
        $deptHeads = User::where('role', 'department_head')
            ->where('department', $driver->department)
            ->get();
            
        foreach ($deptHeads as $head) {
            Notification::create([
                'user_id'    => $head->user_id,
                'vehicle_id' => $report->vehicle_id,
                'title'      => 'New Defect Report Pending Approval',
                'message'    => "New defect report ({$report->ref_number}) filed for vehicle " .
                                ($report->vehicle->display_identifier ?? '—') .
                                " by {$driver->name}. Requires your approval.",
                'sent_at'    => now(),
            ]);
        }

        return redirect()->route('driver.defects.index')
            ->with('success', "Report {$report->ref_number} submitted and is pending approval from your department head.");
    }

    /**
     * Driver: edit form — only while awaiting_signature.
     */
    public function edit(DefectReport $defect)
    {
        $driver = auth()->user();

        if (! $defect->isEditableBy($driver)) {
            return redirect()->route('driver.defects.index')
                ->with('error', 'This report is locked. It has already been approved by your department head.');
        }

        $myVehicleIds = DriverVehicleAssignment::where('user_id', $driver->user_id)
            ->pluck('vehicle_id')
            ->toArray();

        $myVehicles = Vehicle::whereIn('vehicle_id', $myVehicleIds)
            ->orderBy('plate_number')
            ->get();

        return view('driver.defects.edit', [
            'defect'     => $defect,
            'myVehicles' => $myVehicles,
        ]);
    }

    /**
     * Driver: save edits — only while awaiting_signature.
     */
    public function update(Request $request, DefectReport $defect)
    {
        $driver = $request->user();

        if (! $defect->isEditableBy($driver)) {
            return redirect()->route('driver.defects.index')
                ->with('error', 'This report is locked and cannot be edited.');
        }

        $myVehicleIds = DriverVehicleAssignment::where('user_id', $driver->user_id)
            ->pluck('vehicle_id')
            ->toArray();

        $validated = $request->validate([
            'vehicle_id'           => ['required', 'integer', 'in:' . implode(',', $myVehicleIds ?: [0])],
            'defect_date'          => ['required', 'date', 'before_or_equal:today'],
            'severity'             => ['required', 'in:minor,moderate,critical'],
            'description'          => ['required', 'string', 'max:2000'],
        ]);

        $defect->update($validated);

        return redirect()->route('driver.defects.index')
            ->with('success', "Report {$defect->ref_number} updated successfully.");
    }

    /**
     * Driver: reject (permanently delete) their own report while awaiting_signature.
     */
    public function reject(DefectReport $defect)
    {
        $driver = auth()->user();

        if (! $defect->isEditableBy($driver)) {
            return redirect()->route('driver.defects.index')
                ->with('error', 'This report cannot be rejected — the signed copy has already been received.');
        }

        $refNumber  = $defect->ref_number;
        $vehicleId  = $defect->vehicle_id;
        $identifier = $defect->vehicle->display_identifier ?? '—';

        $defect->delete();

        return redirect()->route('driver.defects.index')
            ->with('success', "Report {$refNumber} has been rejected and removed.");
    }

    /* ══════════════════════════════════════════════════════
     *  PRINTABLE FORM — driver + staff2 + admin
     * ══════════════════════════════════════════════════════ */

    public function printForm(DefectReport $defect)
    {
        $defect->load('vehicle', 'reporter', 'approvedBy');
        return view('defects.request-form', ['report' => $defect]);
    }

    /* ══════════════════════════════════════════════════════
     *  STAFF2 — two-queue view
     * ══════════════════════════════════════════════════════ */

    /**
     * Staff2 / Admin: show active (awaiting_signature) queue only.
     */
    public function staffIndex()
    {
        // Active: awaiting signature only
        $activeRequests = DefectReport::with(['vehicle', 'reporter', 'confirmedBy'])
            ->where('status', 'awaiting_signature')
            ->orderByDesc('created_at')
            ->get();

        // All vehicles needed by the edit-in-modal form
        $allVehicles = Vehicle::orderBy('plate_number')->get();

        return view('maintenance.defect-requests', compact(
            'activeRequests', 'allVehicles'
        ));
    }

    /**
     * Admin: file a defect report — disabled (filing is done on the DH page).
     */
    public function adminStore(Request $request)
    {
        abort(403, 'Filing defect reports from the maintenance page is not permitted.');

        $allVehicleIds = Vehicle::pluck('vehicle_id')->toArray();

        $validated = $request->validate([
            'driver_id'   => ['required', 'integer', 'exists:users,user_id'],
            'vehicle_id'  => ['required', 'integer', 'in:' . implode(',', $allVehicleIds ?: [0])],
            'defect_date' => ['required', 'date', 'before_or_equal:today'],
            'severity'    => ['required', 'in:minor,moderate,critical'],
            'description' => ['required', 'string', 'max:2000'],
        ]);

        $driver = User::findOrFail($validated['driver_id']);

        $report = DefectReport::create([
            'vehicle_id'            => $validated['vehicle_id'],
            'reported_by'           => $driver->user_id,
            'defect_date'           => $validated['defect_date'],
            'severity'              => $validated['severity'],
            'description'           => $validated['description'],
            'status'                => 'awaiting_signature',
            'approved_by'           => $admin->user_id,
            'dept_head_approved_at' => now(),
        ]);

        $this->notifyStaff(
            "New defect report ({$report->ref_number}) filed by Admin {$admin->name} for driver {$driver->name}, vehicle " .
            ($report->vehicle->display_identifier ?? '—') . ".",
            $report->vehicle_id
        );

        return redirect()->route('maintenance.defect-requests')
            ->with('success', "Report {$report->ref_number} submitted and auto-approved.");
    }

    /**
     * Admin: update a defect report. Blocks editing if already confirmed/maintenance-created.
     */
    public function adminUpdate(Request $request, DefectReport $defect)
    {
        if (in_array($defect->status, ['maintenance_created', 'rejected'], true)) {
            if ($request->wantsJson() || $request->ajax()) {
                return response()->json(['message' => 'This report has already been processed and cannot be edited.'], 403);
            }
            abort(403, 'This report has already been processed and cannot be edited.');
        }

        $allVehicleIds = Vehicle::pluck('vehicle_id')->toArray();

        $validated = $request->validate([
            'vehicle_id'  => ['required', 'integer', 'in:' . implode(',', $allVehicleIds ?: [0])],
            'defect_date' => ['required', 'date', 'before_or_equal:today'],
            'severity'    => ['required', 'in:minor,moderate,critical'],
            'description' => ['required', 'string', 'max:2000'],
        ]);

        $defect->update($validated);

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => "Defect report {$defect->ref_number} updated successfully.",
                'defect'  => $defect->fresh(['vehicle', 'reporter']),
            ]);
        }

        return redirect()->route('maintenance.defect-requests')
            ->with('success', "Defect report {$defect->ref_number} updated successfully.");
    }

    /**
     * Staff2: confirm they have physically received the signed paper.
     * Moves report from Queue 1 → Queue 2. Irreversible.
     */
    public function confirmSigned(DefectReport $defect)
    {
        if (! $defect->isAwaitingSignature()) {
            return back()->with('error', 'This report has already been confirmed.');
        }

        // Automatically create the maintenance record
        $maintenance = \App\Models\Maintenance::create([
            'vehicle_id'       => $defect->vehicle_id,
            'requested_by'     => $defect->reported_by,
            'description'      => $defect->description,
            'maintenance_date' => now(),
            'is_done'          => false,
            'is_paid'          => false,
        ]);

        // Update the defect report status to maintenance_created
        $defect->update([
            'status'               => 'maintenance_created',
            'signed_confirmed_by'  => auth()->id(),
            'signed_confirmed_at'  => now(),
            'maintenance_id'       => $maintenance->maintenance_id,
        ]);

        // Notify the driver
        Notification::create([
            'user_id'    => $defect->reported_by,
            'vehicle_id' => $defect->vehicle_id,
            'title'      => 'Maintenance Started',
            'message'    => "Maintenance staff has received your signed request ({$defect->ref_number}) and the maintenance record has been created for vehicle " .
                            ($defect->vehicle->display_identifier ?? '—') .
                            ".",
            'sent_at'    => now(),
        ]);

        return back()->with('success', "Report {$defect->ref_number} confirmed. A maintenance record has been automatically created.");
    }

    /**
     * Staff2 / Admin: edit defect request details.
     */
    public function staffEdit(DefectReport $defect)
    {
        $vehicles = Vehicle::orderBy('plate_number')->get();
        return view('maintenance.defect-edit', [
            'defect'   => $defect,
            'vehicles' => $vehicles,
        ]);
    }

    /**
     * Staff2 / Admin: update defect request details.
     */
    public function staffUpdate(Request $request, DefectReport $defect)
    {
        $validated = $request->validate([
            'vehicle_id'  => ['required', 'integer', 'exists:vehicles,vehicle_id'],
            'defect_date' => ['required', 'date', 'before_or_equal:today'],
            'severity'    => ['required', 'in:minor,moderate,critical'],
            'description' => ['required', 'string', 'max:2000'],
        ]);

        $defect->update($validated);

        return redirect()->route('maintenance.defect-requests')
            ->with('success', "Defect report {$defect->ref_number} updated successfully.");
    }

    /**
     * Staff2 / Admin: decline defect request with required feedback.
     */
    public function staffDecline(Request $request, DefectReport $defect)
    {
        $validated = $request->validate([
            'feedback' => ['required', 'string', 'max:1000'],
        ]);

        $defect->update([
            'status'   => 'rejected',
            'feedback' => $validated['feedback'],
        ]);

        // Notify Driver
        Notification::create([
            'user_id'    => $defect->reported_by,
            'vehicle_id' => $defect->vehicle_id,
            'title'      => 'Defect Report Declined by Maintenance Staff',
            'message'    => "Your defect report ({$defect->ref_number}) was declined by maintenance staff. Feedback: {$validated['feedback']}",
            'sent_at'    => now(),
        ]);

        return back()->with('success', "Report {$defect->ref_number} declined with feedback.");
    }

    /* ══════════════════════════════════════════════════════
     *  PRIVATE HELPERS
     * ══════════════════════════════════════════════════════ */

    private function notifyStaff(string $message, ?int $vehicleId): void
    {
        $staffUsers = User::whereIn('role', ['staff2', 'admin'])->get();

        foreach ($staffUsers as $staff) {
            Notification::create([
                'user_id'    => $staff->user_id,
                'vehicle_id' => $vehicleId,
                'title'      => 'Defect Report Update',
                'message'    => $message,
                'sent_at'    => now(),
            ]);
        }
    }
}
