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
            'department_head_name' => ['required', 'string', 'max:255'],
        ]);

        // Force ALL CAPS on department head name
        $validated['department_head_name'] = strtoupper($validated['department_head_name']);

        $report = DefectReport::create([
            ...$validated,
            'reported_by' => $driver->user_id,
            'status'      => 'awaiting_signature',
        ]);

        // Notify all staff2 + admin
        $this->notifyStaff(
            "New defect report ({$report->ref_number}) filed for vehicle " .
            ($report->vehicle->display_identifier ?? '—') .
            " by {$driver->name}. Awaiting signed copy.",
            $report->vehicle_id
        );

        return redirect()->route('driver.defects.index')
            ->with('success', "Report {$report->ref_number} submitted. Please print the request form and have it signed by your department head.");
    }

    /**
     * Driver: edit form — only while awaiting_signature.
     */
    public function edit(DefectReport $defect)
    {
        $driver = auth()->user();

        if (! $defect->isEditableBy($driver)) {
            return redirect()->route('driver.defects.index')
                ->with('error', 'This report is locked. The signed copy has already been received by maintenance staff.');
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
            'department_head_name' => ['required', 'string', 'max:255'],
        ]);

        $validated['department_head_name'] = strtoupper($validated['department_head_name']);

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

        // Notify staff2 + admin so it disappears from their queue too
        $this->notifyStaff(
            "Defect report {$refNumber} for vehicle {$identifier} has been withdrawn by {$driver->name}.",
            $vehicleId
        );

        return redirect()->route('driver.defects.index')
            ->with('success', "Report {$refNumber} has been rejected and removed.");
    }

    /* ══════════════════════════════════════════════════════
     *  PRINTABLE FORM — driver + staff2 + admin
     * ══════════════════════════════════════════════════════ */

    public function printForm(DefectReport $defect)
    {
        $defect->load('vehicle', 'reporter');
        return view('defects.request-form', ['report' => $defect]);
    }

    /* ══════════════════════════════════════════════════════
     *  STAFF2 — two-queue view
     * ══════════════════════════════════════════════════════ */

    /**
     * Staff2: show Queue 1 (awaiting_signature) + Queue 2 (signature_received).
     */
    public function staffIndex()
    {
        $requests = DefectReport::with(['vehicle', 'reporter', 'confirmedBy'])
            ->whereIn('status', ['awaiting_signature', 'signature_received'])
            ->orderByRaw("FIELD(status, 'signature_received', 'awaiting_signature')")
            ->orderByDesc('created_at')
            ->get();

        return view('maintenance.defect-requests', compact('requests'));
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
