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

        // Get pending reports
        $pendingReports = DefectReport::with(['vehicle', 'reporter'])
            ->whereIn('reported_by', $driverIds)
            ->where('status', 'pending_approval')
            ->where('is_archived', false)
            ->orderByDesc('created_at')
            ->get();

        // Get reports they already approved/rejected (for history)
        $historyReports = DefectReport::with(['vehicle', 'reporter'])
            ->whereIn('reported_by', $driverIds)
            ->whereIn('status', ['awaiting_signature', 'signature_received', 'maintenance_created', 'rejected'])
            ->where('is_archived', false)
            ->orderByDesc('created_at')
            ->get();

        // Get vehicles in their department for filing on behalf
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

        // Ensure this report belongs to a driver in their department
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
        ]);

        // Notify Staff
        $this->notifyStaff(
            "New defect report ({$defect->ref_number}) approved for vehicle " .
            ($defect->vehicle->display_identifier ?? '—') .
            ". Awaiting signed copy.",
            $defect->vehicle_id
        );

        // Notify Driver
        Notification::create([
            'user_id'    => $defect->reported_by,
            'vehicle_id' => $defect->vehicle_id,
            'title'      => 'Defect Report Approved',
            'message'    => "Your defect report ({$defect->ref_number}) has been approved by your department head.",
            'sent_at'    => now(),
        ]);

        return back()->with('success', "Report {$defect->ref_number} approved successfully. It has been forwarded to maintenance staff.");
    }

    public function reject(DefectReport $defect)
    {
        $head = auth()->user();

        $driver = $defect->reporter;
        if (!$driver || $driver->department !== $head->department) {
            abort(403, 'Unauthorized action.');
        }

        if (!$defect->isPendingApproval()) {
            return back()->with('error', 'This report cannot be rejected right now.');
        }

        $defect->update([
            'status' => 'rejected',
        ]);

        // Notify Driver
        Notification::create([
            'user_id'    => $defect->reported_by,
            'vehicle_id' => $defect->vehicle_id,
            'title'      => 'Defect Report Rejected',
            'message'    => "Your defect report ({$defect->ref_number}) was rejected by your department head.",
            'sent_at'    => now(),
        ]);

        return back()->with('success', "Report {$defect->ref_number} has been rejected.");
    }

    public function store(Request $request)
    {
        $head = $request->user();

        // Get department vehicles
        $departmentVehicleIds = Vehicle::where('department', $head->department)
            ->pluck('vehicle_id')
            ->toArray();

        $validated = $request->validate([
            'vehicle_id'  => ['required', 'integer', 'in:' . implode(',', $departmentVehicleIds ?: [0])],
            'defect_date' => ['required', 'date', 'before_or_equal:today'],
            'severity'    => ['required', 'in:minor,moderate,critical'],
            'description' => ['required', 'string', 'max:2000'],
        ]);

        // Filed by department head on behalf of a driver or just for their department
        // Auto-approve it immediately
        $report = DefectReport::create([
            ...$validated,
            'reported_by' => $head->user_id, // Head is reporting it themselves
            'status'      => 'awaiting_signature', // Skip approval
            'approved_by' => $head->user_id, // They approved it themselves
        ]);

        $this->notifyStaff(
            "New defect report ({$report->ref_number}) filed and approved for vehicle " .
            ($report->vehicle->display_identifier ?? '—') .
            " by Department Head {$head->name}. Awaiting signed copy.",
            $report->vehicle_id
        );

        return redirect()->route('department-head.defects.index')
            ->with('success', "Report {$report->ref_number} submitted and auto-approved. Please print the request form and sign it.");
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
