<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\DefectReport;
use App\Models\Vehicle;
use App\Models\Notification;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class DepartmentHeadDefectController extends Controller
{
    public function index(Request $request)
    {
        return redirect()->route('driver.defects.index', $request->query());
    }

    public function approve(DefectReport $defect)
    {
        $head = auth()->user();

        $driver = $defect->reporter;
        if (!$driver || $driver->department !== $head->department) {
            abort(403, 'Unauthorized action.');
        }

        // Phase 4: Self-approval prevention. A dual-role user acting as
        // Department Head must not approve a report they filed themselves.
        if ((int) $defect->reported_by === (int) $head->user_id) {
            return redirect()->route('driver.defects.index')
                ->with('error', 'You cannot approve a defect report that you submitted yourself.');
        }

        if (!$defect->isPendingApproval()) {
            return redirect()->route('driver.defects.index')->with('error', 'This report cannot be approved right now.');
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

        ActivityLog::create([
            'user_id' => $head->user_id,
            'action' => 'defect_report_approved',
            'description' => "Approved defect request {$defect->ref_number} for vehicle " . ($defect->vehicle->display_identifier ?? 'unknown vehicle') . '.',
        ]);

        return redirect()->route('driver.defects.index')->with('success', "Report {$defect->ref_number} approved successfully. It has been forwarded to maintenance staff.");
    }

    public function decline(Request $request, DefectReport $defect)
    {
        $head = auth()->user();

        $validated = $request->validate([
            'feedback' => ['required', 'string', 'min:3', 'max:500'],
        ]);

        $feedback = trim($validated['feedback']);

        $defect = DB::transaction(function () use ($defect, $feedback, $head) {
            $lockedDefect = DefectReport::query()
                ->whereKey($defect->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            $driver = $lockedDefect->reporter;
            if (! $driver || $driver->department !== $head->department) {
                abort(403, 'Unauthorized action.');
            }

            if (! $lockedDefect->isPendingApproval()) {
                throw ValidationException::withMessages([
                    'status' => 'Department heads may decline only requests pending their approval.',
                ]);
            }

            $lockedDefect->update([
                'status' => 'rejected',
                'feedback' => $feedback,
            ]);

            return $lockedDefect;
        });

        Notification::create([
            'user_id'    => $defect->reported_by,
            'vehicle_id' => $defect->vehicle_id,
            'defect_report_id' => $defect->defect_report_id,
            'expiry_type' => 'defect_declined',
            'title'      => 'Defect Report Declined',
            'message'    => "Your defect report ({$defect->ref_number}) was declined by your department head. Reason: {$feedback}",
            'sent_at'    => now(),
        ]);

        ActivityLog::create([
            'user_id' => $head->user_id,
            'action' => 'defect_report_declined_by_department_head',
            'description' => "Declined defect request {$defect->ref_number} for vehicle " . ($defect->vehicle->display_identifier ?? 'unknown vehicle') . '.',
        ]);

        if ($request->wantsJson() || $request->ajax()) {
            $isDepartmentHead = true;
            $driverUserIds = User::where('department', $head->department)
                ->where('role', 'driver')
                ->pluck('user_id')
                ->toArray();
            $driverUserIds[] = $head->user_id;

            $myReports = DefectReport::with(['vehicle', 'reporter', 'creator', 'items'])
                ->where(function ($q) use ($driverUserIds, $head) {
                    $q->whereIn('reported_by', $driverUserIds)
                      ->orWhere('department', $head->department);
                })
                ->where('is_archived', false)
                ->orderByRaw("CASE WHEN status = 'pending_approval' THEN 0 ELSE 1 END")
                ->orderByDesc('defect_date')
                ->orderByDesc('created_at')
                ->get();

            return response()->json([
                'success'    => true,
                'message'    => "Report {$defect->ref_number} has been declined with feedback.",
                'table_html' => view('driver.defects._table_body', compact('myReports', 'isDepartmentHead'))->render(),
            ]);
        }

        return redirect()->route('driver.defects.index')->with('success', "Report {$defect->ref_number} has been declined with feedback.");
    }

    public function edit(DefectReport $defect)
    {
        $head = auth()->user();

        $driver = $defect->reporter;
        if (! $driver || $driver->department !== $head->department) {
            abort(403, 'Unauthorized action.');
        }

        if (!$defect->isPendingApproval()) {
            abort(403, 'Approved or processed defect reports cannot be edited.');
        }

        return redirect()->route('driver.defects.index', ['edit' => $defect->defect_report_id]);
    }

    public function update(Request $request, DefectReport $defect)
    {
        $head = auth()->user();

        $driver = $defect->reporter;
        if (! $driver || $driver->department !== $head->department) {
            abort(403, 'Unauthorized action.');
        }

        if (!$defect->isPendingApproval()) {
            if ($request->wantsJson() || $request->ajax()) {
                return response()->json(['message' => 'Approved or processed defect reports cannot be edited.'], 403);
            }
            abort(403, 'Approved or processed defect reports cannot be edited.');
        }

        // Concurrency check: warn if modified by someone else after modal was opened
        if ($request->filled('opened_updated_at') && !$request->boolean('confirm_overwrite')) {
            $clientTime = strtotime($request->input('opened_updated_at'));
            $serverTime = $defect->updated_at ? $defect->updated_at->timestamp : 0;
            if ($clientTime && $serverTime > $clientTime) {
                return response()->json([
                    'concurrency_conflict' => true,
                    'message' => 'This request was modified by someone else since you opened it. Overwrite changes with your version?',
                ], 409);
            }
        }

        $departmentVehicleIds = Vehicle::where('department', $head->department)
            ->pluck('vehicle_id')
            ->toArray();

        $validated = $request->validate([
            'vehicle_id'              => ['required', 'integer', 'in:' . implode(',', $departmentVehicleIds ?: [0])],
            'defect_date'             => ['required', 'date', 'before_or_equal:today'],
            'severity'                => ['required', 'in:low,medium,high,critical,minor,moderate'],
            'description'             => ['nullable', 'string', 'max:2000'],
            'additional_notes'        => ['nullable', 'string', 'max:2000'],
            'items'                   => ['required', 'array', 'min:1'],
            'items.*.quantity'        => ['required', 'integer', 'min:1'],
            'items.*.unit'            => ['required', 'string', 'max:50'],
            'items.*.particulars'     => ['required', 'string', 'max:1000'],
            'items.*.estimated_cost'  => ['nullable', 'numeric', 'min:0'],
            'items.*.remarks'         => ['required', 'string', 'max:1000'],
        ]);

        DB::transaction(function () use ($defect, $validated) {
            // Keep the SAME MRF number and SAME status ("pending_approval" stays as is)
            $defect->update([
                'vehicle_id'       => $validated['vehicle_id'],
                'defect_date'      => $validated['defect_date'],
                'severity'         => $validated['severity'],
                'description'      => $validated['description'] ?? null,
                'additional_notes' => $validated['additional_notes'] ?? null,
            ]);

            // Replace child items
            $defect->items()->delete();
            foreach ($validated['items'] as $item) {
                $defect->items()->create([
                    'quantity'       => $item['quantity'],
                    'unit'           => trim($item['unit']),
                    'particulars'    => trim($item['particulars']),
                    'estimated_cost' => (isset($item['estimated_cost']) && $item['estimated_cost'] !== '') ? $item['estimated_cost'] : null,
                    'remarks'        => trim($item['remarks']),
                ]);
            }
        });

        $defect->load(['vehicle', 'reporter', 'items']);

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success'    => true,
                'message'    => "Defect report updated",
                'defect'     => $defect,
                'ref_number' => $defect->ref_number,
            ]);
        }

        return redirect()->route('driver.defects.index')
            ->with('success', "Defect report updated");
    }

    public function reject(DefectReport $defect)
    {
        return $this->decline(request(), $defect);
    }

    public function show(DefectReport $defect)
    {
        $head = auth()->user();
        $driver = $defect->reporter;
        if (! $driver || $driver->department !== $head->department) {
            abort(403, 'Unauthorized action.');
        }

        $defect->load(['vehicle', 'reporter', 'creator', 'items']);

        $data = $defect->toArray();
        $data['ref_number'] = $defect->ref_number;
        $data['date_display'] = $defect->defect_date ? $defect->defect_date->format('M d, Y') : '—';
        $data['driver_name'] = $defect->reporter->name ?? '—';
        $data['vehicle_display'] = $defect->vehicle->display_identifier ?? ($defect->vehicle->plate_number ?? '—');
        $data['creator_name'] = $defect->creator->name ?? null;
        $data['is_on_behalf'] = (bool) $defect->is_on_behalf;

        return response()->json($data);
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
