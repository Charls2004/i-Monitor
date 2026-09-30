<?php

namespace App\Http\Controllers;

use App\Models\DefectReport;
use App\Models\Vehicle;
use App\Models\Notification;
use App\Models\User;
use Illuminate\Http\Request;

class DepartmentHeadDefectController extends Controller
{
    public function index(Request $request)
    {
        $head = auth()->user();

        // Get all drivers in the same department
        $driverIds = User::where('department', $head->department)
            ->where('role', 'driver')
            ->pluck('user_id')
            ->toArray();

        // Include department head's own reports as well
        $driverIds[] = $head->user_id;

        // Get pending reports
        $pendingReports = DefectReport::with(['vehicle', 'reporter'])
            ->whereIn('reported_by', $driverIds)
            ->where('status', 'pending_approval')
            ->where('is_archived', false)
            ->orderByDesc('created_at')
            ->get();

        // Get reports they already approved/declined (for history)
        $historyReports = DefectReport::with(['vehicle', 'reporter'])
            ->whereIn('reported_by', $driverIds)
            ->whereIn('status', ['awaiting_signature', 'signature_received', 'maintenance_created', 'rejected'])
            ->where('is_archived', false)
            ->orderByDesc('created_at')
            ->get();

        // Get vehicles in their department
        $departmentVehicles = Vehicle::where('department', $head->department)
            ->orderBy('plate_number')
            ->get();

        return view('department_head.defects.index', [
            'pendingReports' => $pendingReports,
            'historyReports' => $historyReports,
            'departmentVehicles' => $departmentVehicles,
        ]);
    }

    public function approve(DefectReport $defect)
    {
        $head = auth()->user();

        $driver = $defect->reporter;
        if (!$driver || $driver->department !== $head->department) {
            abort(403, 'Unauthorized action.');
        }

        if (!$defect->isPendingApproval()) {
            return back()->with('error', 'This report cannot be approved right now.');
        }

        $defect->update([
            'status' => 'awaiting_signature',
            'approved_by' => $head->user_id,
            'dept_head_approved_at' => now(),
        ]);

        $this->notifyStaff(
            "New defect report ({$defect->ref_number}) approved for vehicle " .
            ($defect->vehicle->display_identifier ?? '—') .
            ". Awaiting maintenance processing.",
            $defect->vehicle_id
        );

        Notification::create([
            'user_id'    => $defect->reported_by,
            'vehicle_id' => $defect->vehicle_id,
            'title'      => 'Defect Report Approved',
            'message'    => "Your defect report ({$defect->ref_number}) has been approved by your department head and sent to maintenance staff.",
            'sent_at'    => now(),
        ]);

        return back()->with('success', "Report {$defect->ref_number} approved successfully. It has been forwarded to maintenance staff.");
    }

    public function decline(Request $request, DefectReport $defect)
    {
        $head = auth()->user();

        $driver = $defect->reporter;
        if (!$driver || $driver->department !== $head->department) {
            abort(403, 'Unauthorized action.');
        }

        $validated = $request->validate([
            'feedback' => ['required', 'string', 'max:1000'],
        ]);

        $defect->update([
            'status'   => 'rejected',
            'feedback' => $validated['feedback'],
        ]);

        Notification::create([
            'user_id'    => $defect->reported_by,
            'vehicle_id' => $defect->vehicle_id,
            'title'      => 'Defect Report Declined',
            'message'    => "Your defect report ({$defect->ref_number}) was declined by your department head. Reason: {$validated['feedback']}",
            'sent_at'    => now(),
        ]);

        return back()->with('success', "Report {$defect->ref_number} has been declined with feedback.");
    }

    public function edit(DefectReport $defect)
    {
        $head = auth()->user();

        $driver = $defect->reporter;
        if (!$driver || $driver->department !== $head->department) {
            abort(403, 'Unauthorized action.');
        }

        if (!$defect->isPendingApproval()) {
            abort(403, 'Approved or processed defect reports cannot be edited.');
        }

        $departmentVehicles = Vehicle::where('department', $head->department)
            ->orderBy('plate_number')
            ->get();

        return view('department_head.defects.edit', [
            'defect' => $defect,
            'departmentVehicles' => $departmentVehicles,
        ]);
    }

    public function update(Request $request, DefectReport $defect)
    {
        $head = auth()->user();

        $driver = $defect->reporter;
        if (!$driver || $driver->department !== $head->department) {
            abort(403, 'Unauthorized action.');
        }

        if (!$defect->isPendingApproval()) {
            if ($request->wantsJson() || $request->ajax()) {
                return response()->json(['message' => 'Approved or processed defect reports cannot be edited.'], 403);
            }
            abort(403, 'Approved or processed defect reports cannot be edited.');
        }

        $departmentVehicleIds = Vehicle::where('department', $head->department)
            ->pluck('vehicle_id')
            ->toArray();

        $validated = $request->validate([
            'vehicle_id'  => ['required', 'integer', 'in:' . implode(',', $departmentVehicleIds ?: [0])],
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

        return redirect()->route('department-head.defects.index')
            ->with('success', "Defect report {$defect->ref_number} updated successfully.");
    }

    public function reject(DefectReport $defect)
    {
        return $this->decline(request(), $defect);
    }

    public function store(Request $request)
    {
        $head = $request->user();

        $departmentVehicleIds = Vehicle::where('department', $head->department)
            ->pluck('vehicle_id')
            ->toArray();

        $validated = $request->validate([
            'vehicle_id'  => ['required', 'integer', 'in:' . implode(',', $departmentVehicleIds ?: [0])],
            'defect_date' => ['required', 'date', 'before_or_equal:today'],
            'severity'    => ['required', 'in:minor,moderate,critical'],
            'description' => ['required', 'string', 'max:2000'],
        ]);

        $report = DefectReport::create([
            ...$validated,
            'reported_by' => $head->user_id,
            'status'      => 'awaiting_signature',
            'approved_by' => $head->user_id,
            'dept_head_approved_at' => now(),
        ]);

        $targetDriverId = $request->input('driver_id');
        if ($targetDriverId && (int) $targetDriverId !== (int) $head->user_id) {
            $targetDriver = User::find($targetDriverId);
            if ($targetDriver) {
                $refNo = str_starts_with($report->ref_number, '#') ? $report->ref_number : ('#' . $report->ref_number);
                $vehicleIdent = $report->vehicle->display_identifier ?? 'vehicle';
                Notification::create([
                    'user_id'     => $targetDriver->user_id,
                    'vehicle_id'  => $report->vehicle_id,
                    'title'       => 'Defect Request Filed for You',
                    'message'     => "A defect request {$refNo} for vehicle {$vehicleIdent} was filed for you by {$head->name} (Department Head).",
                    'expiry_type' => 'defect_request_created',
                    'is_read'     => false,
                    'sent_at'     => now(),
                ]);
            }
        }

        $this->notifyStaff(
            "New defect report ({$report->ref_number}) filed and approved for vehicle " .
            ($report->vehicle->display_identifier ?? '—') .
            " by Department Head {$head->name}.",
            $report->vehicle_id
        );

        return redirect()->route('department-head.defects.index')
            ->with('success', "Report {$report->ref_number} submitted and auto-approved.");
    }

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
