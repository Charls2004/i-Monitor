<?php

namespace App\Http\Controllers;

use App\Exports\JobOrderRequestExport;
use App\Models\ActivityLog;
use App\Models\DefectReport;
use App\Models\DriverVehicleAssignment;
use App\Models\Maintenance;
use App\Models\Notification;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Facades\Excel;

class DefectReportController extends Controller
{
    /* ══════════════════════════════════════════════════════
     *  DRIVER & DEPARTMENT HEAD — defects list & submissions
     * ══════════════════════════════════════════════════════ */

    /**
     * Driver & Department Head: defects list + modal support.
     */
    public function index(Request $request)
    {
        $user = auth()->user();

        // Enforce Driver or Department Head authorization
        if (!in_array($user->role, ['driver', 'department_head'])) {
            abort(403, 'Unauthorized action.');
        }

        $isDepartmentHead = ($user->role === 'department_head');
        $departmentDrivers = collect();
        $driverVehicleMap = [];

        if ($isDepartmentHead) {
            $departmentDrivers = User::where('department', $user->department)
                ->where('role', 'driver')
                ->where('is_active', true)
                ->orderBy('name')
                ->with(['driverVehicleAssignments.vehicle'])
                ->get();

            $departmentVehicles = Vehicle::where('department', $user->department)
                ->orderBy('plate_number')
                ->get();

            $myVehicles = $departmentVehicles;

            foreach ($departmentDrivers as $d) {
                $vIds = $d->driverVehicleAssignments->pluck('vehicle_id')->toArray();
                $dVehi = $departmentVehicles->whereIn('vehicle_id', $vIds)->values();
                $driverVehicleMap[$d->user_id] = $dVehi->map(fn($v) => [
                    'vehicle_id'   => $v->vehicle_id,
                    'plate_number' => $v->plate_number,
                    'display'      => $v->display_identifier ?? $v->plate_number,
                ])->toArray();
            }

            $driverUserIds = User::where('department', $user->department)
                ->where('role', 'driver')
                ->pluck('user_id')
                ->toArray();
            $driverUserIds[] = $user->user_id;

            $baseQuery = DefectReport::with(['vehicle', 'reporter', 'creator', 'items'])
                ->where(function ($q) use ($driverUserIds, $user) {
                    $q->whereIn('reported_by', $driverUserIds)
                      ->orWhere('department', $user->department);
                })
                ->where('is_archived', false);

            $allReports = (clone $baseQuery)
                ->orderByRaw("CASE WHEN status = 'pending_approval' THEN 0 ELSE 1 END")
                ->orderByDesc('defect_date')
                ->orderByDesc('created_at')
                ->get();

            $pendingCount = $allReports->where('status', 'pending_approval')->count();
            $inProgressCount = $allReports->whereIn('status', ['awaiting_signature', 'signature_received'])->count();
            $completedCount = $allReports->whereIn('status', ['maintenance_created', 'rejected'])->count();
            $allCount = $allReports->count();

            $filter = $request->input('filter', 'all');
            $myReports = match ($filter) {
                'pending'     => $allReports->where('status', 'pending_approval')->values(),
                'in_progress' => $allReports->whereIn('status', ['awaiting_signature', 'signature_received'])->values(),
                'completed'   => $allReports->whereIn('status', ['maintenance_created', 'rejected'])->values(),
                default       => $allReports,
            };
        } else {
            $myVehicleIds = DriverVehicleAssignment::where('user_id', $user->user_id)
                ->pluck('vehicle_id')
                ->toArray();

            $myVehicles = Vehicle::whereIn('vehicle_id', $myVehicleIds)
                ->orderBy('plate_number')
                ->get();

            $myReports = DefectReport::with(['vehicle', 'reporter', 'creator', 'items'])
                ->where('reported_by', $user->user_id)
                ->where('is_archived', false)
                ->orderByDesc('created_at')
                ->get();

            $pendingCount = $myReports->where('status', 'pending_approval')->count();
            $inProgressCount = $myReports->whereIn('status', ['awaiting_signature', 'signature_received'])->count();
            $completedCount = $myReports->whereIn('status', ['maintenance_created', 'rejected'])->count();
            $allCount = $myReports->count();
            $filter = 'all';
        }

        if ($request->ajax() && $request->has('table_only')) {
            return view('driver.defects._table_body', compact('myReports', 'isDepartmentHead'))->render();
        }

        return view('driver.defects.index', [
            'myVehicles'         => $myVehicles,
            'myReports'          => $myReports,
            'isDepartmentHead'   => $isDepartmentHead,
            'departmentDrivers'  => $departmentDrivers,
            'driverVehicleMap'   => $driverVehicleMap,
            'pendingCount'       => $pendingCount,
            'inProgressCount'    => $inProgressCount,
            'completedCount'     => $completedCount,
            'allCount'           => $allCount,
            'currentFilter'      => $filter,
            'isArchiveView'      => false,
        ]);
    }

    /**
     * Endpoint to fetch vehicles assigned to a specific driver.
     */
    public function driverVehicles(User $driver)
    {
        $user = auth()->user();

        if ($user->role === 'department_head' && $driver->department !== $user->department) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        if ($driver->role !== 'driver') {
            return response()->json(['error' => 'User is not a driver.'], 422);
        }

        $vIds = DriverVehicleAssignment::where('user_id', $driver->user_id)
            ->pluck('vehicle_id')
            ->toArray();

        $vehicles = Vehicle::whereIn('vehicle_id', $vIds)
            ->orderBy('plate_number')
            ->get()
            ->map(fn($v) => [
                'vehicle_id'   => $v->vehicle_id,
                'plate_number' => $v->plate_number,
                'display'      => $v->display_identifier ?? $v->plate_number,
                'model'        => $v->model ?? $v->classification_model ?? '',
            ]);

        return response()->json($vehicles);
    }

    /**
     * Driver: view archived reports.
     */
    public function archivedList(Request $request)
    {
        $driver = auth()->user();

        $myReports = DefectReport::with(['vehicle', 'items'])
            ->where('reported_by', $driver->user_id)
            ->where('is_archived', true)
            ->orderByDesc('created_at')
            ->get();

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
     * Driver & Department Head: save new defect report with items.
     */
    public function store(Request $request)
    {
        $user = $request->user();

        // Enforce Driver or Department Head authorization
        if (!in_array($user->role, ['driver', 'department_head'])) {
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json(['success' => false, 'message' => 'Unauthorized action.'], 403);
            }
            abort(403, 'Unauthorized action.');
        }

        if ($user->role === 'department_head') {
            $driverId = $request->input('driver_id');
            if (!$driverId) {
                return response()->json(['success' => false, 'message' => 'Please select a driver.'], 422);
            }

            $driver = User::where('user_id', $driverId)->first();
            if (!$driver || $driver->role !== 'driver' || $driver->department !== $user->department) {
                return response()->json([
                    'success' => false,
                    'message' => 'The selected driver is invalid or does not belong to your department.'
                ], 422);
            }

            if (!$driver->is_active) {
                return response()->json([
                    'success' => false,
                    'message' => 'The selected driver account is deactivated and cannot have requests filed under their name.'
                ], 422);
            }

            $allowedVehicleIds = DriverVehicleAssignment::where('user_id', $driver->user_id)
                ->pluck('vehicle_id')
                ->toArray();

            if (empty($allowedVehicleIds)) {
                return response()->json([
                    'success' => false,
                    'message' => 'This driver has no assigned vehicle.'
                ], 422);
            }
        } else {
            $driver = $user;
            $allowedVehicleIds = DriverVehicleAssignment::where('user_id', $driver->user_id)
                ->pluck('vehicle_id')
                ->toArray();
        }

        $validated = $request->validate([
            'vehicle_id'              => ['required', 'integer', 'in:' . implode(',', $allowedVehicleIds ?: [0])],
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

        $report = DB::transaction(function () use ($user, $driver, $validated) {
            $isOnBehalf = ($user->role === 'department_head');
            $status = $isOnBehalf ? 'awaiting_signature' : 'pending_approval';

            $report = DefectReport::create([
                'vehicle_id'            => $validated['vehicle_id'],
                'reported_by'           => $driver->user_id,
                'created_by'            => $user->user_id,
                'created_by_role'       => $user->role,
                'is_on_behalf'          => $isOnBehalf,
                'department'            => $driver->department,
                'defect_date'           => $validated['defect_date'],
                'severity'              => $validated['severity'],
                'description'           => $validated['description'] ?? null,
                'additional_notes'      => $validated['additional_notes'] ?? null,
                'status'                => $status,
                'approved_by'           => $isOnBehalf ? $user->user_id : null,
                'dept_head_approved_at' => $isOnBehalf ? now() : null,
                'department_head_name'  => $isOnBehalf ? $user->name : null,
            ]);

            // Create child items
            foreach ($validated['items'] as $item) {
                $report->items()->create([
                    'quantity'       => $item['quantity'],
                    'unit'           => trim($item['unit']),
                    'particulars'    => trim($item['particulars']),
                    'estimated_cost' => (isset($item['estimated_cost']) && $item['estimated_cost'] !== '') ? $item['estimated_cost'] : null,
                    'remarks'        => trim($item['remarks']),
                ]);
            }

            $refNo = $report->ref_number;
            $vehicleIdent = $report->vehicle->display_identifier ?? $report->vehicle->plate_number ?? 'vehicle';

            if ($isOnBehalf) {
                // Auto-send notification to selected driver:
                // "Department Head [name] created defect request [MRF-xxxx] for your vehicle [plate] under your name."
                Notification::create([
                    'user_id'     => $driver->user_id,
                    'vehicle_id'  => $report->vehicle_id,
                    'title'       => 'Defect Request Created for You',
                    'message'     => "Department Head {$user->name} created defect request {$refNo} for your vehicle {$vehicleIdent} under your name.",
                    'expiry_type' => 'defect_request_created',
                    'is_read'     => false,
                    'sent_at'     => now(),
                ]);

                // Auto-approved, send straight to Staff
                $staffUsers = User::whereIn('role', ['staff2', 'admin'])->get();
                foreach ($staffUsers as $staff) {
                    Notification::create([
                        'user_id'    => $staff->user_id,
                        'vehicle_id' => $report->vehicle_id,
                        'title'      => 'Defect Report Update',
                        'message'    => "New defect report ({$report->ref_number}) filed and approved for vehicle {$vehicleIdent} by Department Head {$user->name}.",
                        'sent_at'    => now(),
                    ]);
                }
            } else {
                // Driver filed -> notify Department Head
                $deptHeads = User::where('role', 'department_head')
                    ->where('department', $driver->department)
                    ->get();
                foreach ($deptHeads as $head) {
                    Notification::create([
                        'user_id'    => $head->user_id,
                        'vehicle_id' => $report->vehicle_id,
                        'title'      => 'New Defect Report Pending Approval',
                        'message'    => "New defect report ({$report->ref_number}) filed for vehicle {$vehicleIdent} by {$driver->name}. Requires your approval.",
                        'sent_at'    => now(),
                    ]);
                }
            }

            ActivityLog::create([
                'user_id' => $user->user_id,
                'action' => 'defect_report_submitted',
                'description' => "Submitted defect request {$refNo} for vehicle {$vehicleIdent}.",
            ]);

            if ($isOnBehalf) {
                ActivityLog::create([
                    'user_id' => $user->user_id,
                    'action' => 'defect_report_approved',
                    'description' => "Approved defect request {$refNo} for vehicle {$vehicleIdent} when filing on behalf of the driver.",
                ]);
            }

            return $report;
        });

        // AJAX response
        if ($request->expectsJson() || $request->ajax()) {
            $isDepartmentHead = ($user->role === 'department_head');
            if ($isDepartmentHead) {
                $driverUserIds = User::where('department', $user->department)
                    ->where('role', 'driver')
                    ->pluck('user_id')
                    ->toArray();
                $driverUserIds[] = $user->user_id;

                $myReports = DefectReport::with(['vehicle', 'reporter', 'creator', 'items'])
                    ->where(function ($q) use ($driverUserIds, $user) {
                        $q->whereIn('reported_by', $driverUserIds)
                          ->orWhere('department', $user->department);
                    })
                    ->where('is_archived', false)
                    ->orderByRaw("CASE WHEN status = 'pending_approval' THEN 0 ELSE 1 END")
                    ->orderByDesc('defect_date')
                    ->orderByDesc('created_at')
                    ->get();
            } else {
                $myReports = DefectReport::with(['vehicle', 'reporter', 'creator', 'items'])
                    ->where('reported_by', $driver->user_id)
                    ->where('is_archived', false)
                    ->orderByDesc('created_at')
                    ->get();
            }

            return response()->json([
                'success'    => true,
                'message'    => $user->role === 'department_head' ? 'Defect report submitted and auto-approved' : 'Defect report submitted',
                'ref_number' => $report->ref_number,
                'table_html' => view('driver.defects._table_body', compact('myReports', 'isDepartmentHead'))->render(),
            ]);
        }

        return redirect()->route('driver.defects.index')
            ->with('success', 'Defect report submitted');
    }

    /**
     * Driver: edit route — redirects to defects list with ?edit={id} to open modal.
     */
    public function edit(DefectReport $defect)
    {
        $driver = auth()->user();

        if (! $defect->isEditableBy($driver)) {
            return redirect()->route('driver.defects.index')
                ->with('error', 'This report was already approved and can no longer be edited.');
        }

        return redirect()->route('driver.defects.index', ['edit' => $defect->defect_report_id]);
    }

    /**
     * Driver: save edits via Report Defect modal (Edit Mode).
     */
    public function update(Request $request, DefectReport $defect)
    {
        $user = $request->user() ?: auth()->user();

        if (! $user) {
            abort(401, 'Unauthenticated.');
        }

        $canEdit = ($defect->reported_by === $user->user_id)
            || ($user->role === 'department_head' && ($defect->department === $user->department || ($defect->reporter && $defect->reporter->department === $user->department)));

        if (! $canEdit) {
            if ($request->wantsJson() || $request->ajax()) {
                return response()->json(['success' => false, 'message' => 'Unauthorized action.'], 403);
            }
            abort(403, 'Unauthorized action.');
        }

        if (! $defect->isPendingApproval()) {
            if ($request->wantsJson() || $request->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => 'This report was already approved and can no longer be edited.'
                ], 403);
            }
            return redirect()->route('driver.defects.index')
                ->with('error', 'This report was already approved and can no longer be edited.');
        }

        // Concurrency check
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

        // Allowed vehicles: include current defect vehicle, driver assigned vehicles, and dept vehicles
        $allowedVehicleIds = [$defect->vehicle_id];
        if ($user->role === 'department_head') {
            $deptVehicles = Vehicle::where('department', $user->department)->pluck('vehicle_id')->toArray();
            $driverAssigned = DriverVehicleAssignment::where('user_id', $defect->reported_by)->pluck('vehicle_id')->toArray();
            $allowedVehicleIds = array_values(array_unique(array_merge($allowedVehicleIds, $deptVehicles, $driverAssigned)));
        } else {
            $driverAssigned = DriverVehicleAssignment::where('user_id', $user->user_id)->pluck('vehicle_id')->toArray();
            $allowedVehicleIds = array_values(array_unique(array_merge($allowedVehicleIds, $driverAssigned)));
        }

        $validated = $request->validate([
            'vehicle_id'             => ['required', 'integer', 'in:' . implode(',', $allowedVehicleIds ?: [0])],
            'defect_date'            => ['required', 'date', 'before_or_equal:today'],
            'severity'               => ['required', 'in:low,medium,high,critical,minor,moderate'],
            'description'            => ['nullable', 'string', 'max:2000'],
            'additional_notes'       => ['nullable', 'string', 'max:2000'],
            'items'                  => ['required', 'array', 'min:1'],
            'items.*.quantity'       => ['required', 'integer', 'min:1'],
            'items.*.unit'           => ['required', 'string', 'max:50'],
            'items.*.particulars'    => ['required', 'string', 'max:1000'],
            'items.*.estimated_cost' => ['nullable', 'numeric', 'min:0'],
            'items.*.remarks'        => ['required', 'string', 'max:1000'],
        ]);

        \Illuminate\Support\Facades\DB::transaction(function () use ($defect, $validated) {
            $defect->update([
                'vehicle_id'       => $validated['vehicle_id'],
                'defect_date'      => $validated['defect_date'],
                'severity'         => $validated['severity'],
                'description'      => $validated['description'] ?? null,
                'additional_notes' => $validated['additional_notes'] ?? null,
            ]);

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
            $isDepartmentHead = ($user->role === 'department_head');
            if ($isDepartmentHead) {
                $driverUserIds = User::where('department', $user->department)
                    ->where('role', 'driver')
                    ->pluck('user_id')
                    ->toArray();
                $driverUserIds[] = $user->user_id;

                $myReports = DefectReport::with(['vehicle', 'reporter', 'creator', 'items'])
                    ->where(function ($q) use ($driverUserIds, $user) {
                        $q->whereIn('reported_by', $driverUserIds)
                          ->orWhere('department', $user->department);
                    })
                    ->where('is_archived', false)
                    ->orderByRaw("CASE WHEN status = 'pending_approval' THEN 0 ELSE 1 END")
                    ->orderByDesc('defect_date')
                    ->orderByDesc('created_at')
                    ->get();
            } else {
                $myReports = DefectReport::with(['vehicle', 'reporter', 'creator', 'items'])
                    ->where('reported_by', $user->user_id)
                    ->where('is_archived', false)
                    ->orderByDesc('created_at')
                    ->get();
            }

            return response()->json([
                'success'    => true,
                'message'    => 'Defect report updated',
                'defect'     => $defect,
                'ref_number' => $defect->ref_number,
                'table_html' => view('driver.defects._table_body', compact('myReports', 'isDepartmentHead'))->render(),
            ]);
        }

        return redirect()->route('driver.defects.index')
            ->with('success', 'Defect report updated');
    }

    /**
     * Driver / Dept Head: reject (delete) defect report with required feedback / reason.
     */
    public function reject(Request $request, DefectReport $defect)
    {
        $user = auth()->user();

        if (! $defect->isEditableBy($user)) {
            if ($request->wantsJson() || $request->ajax()) {
                return response()->json(['message' => 'This report cannot be rejected — it is not pending approval or you lack permission.'], 403);
            }
            return redirect()->route('driver.defects.index')
                ->with('error', 'This report cannot be rejected — it is not pending approval or you lack permission.');
        }

        $validated = $request->validate([
            'feedback' => ['required', 'string', 'min:3', 'max:500'],
        ]);

        $feedback   = trim($validated['feedback']);
        $refNumber  = $defect->ref_number;
        $vehicleId  = $defect->vehicle_id;
        $identifier = $defect->vehicle->display_identifier ?? '—';

        // Save feedback reason before deletion
        $defect->update(['feedback' => $feedback]);
        $defect->delete();

        if ($request->wantsJson() || $request->ajax()) {
            $isDepartmentHead = ($user->role === 'department_head');
            if ($isDepartmentHead) {
                $driverUserIds = User::where('department', $user->department)
                    ->where('role', 'driver')
                    ->pluck('user_id')
                    ->toArray();
                $driverUserIds[] = $user->user_id;

                $myReports = DefectReport::with(['vehicle', 'reporter', 'creator', 'items'])
                    ->where(function ($q) use ($driverUserIds, $user) {
                        $q->whereIn('reported_by', $driverUserIds)
                          ->orWhere('department', $user->department);
                    })
                    ->where('is_archived', false)
                    ->orderByRaw("CASE WHEN status = 'pending_approval' THEN 0 ELSE 1 END")
                    ->orderByDesc('defect_date')
                    ->orderByDesc('created_at')
                    ->get();
            } else {
                $myReports = DefectReport::with(['vehicle', 'reporter', 'creator', 'items'])
                    ->where('reported_by', $user->user_id)
                    ->where('is_archived', false)
                    ->orderByDesc('created_at')
                    ->get();
            }

            return response()->json([
                'success'    => true,
                'message'    => "Report {$refNumber} has been rejected and removed.",
                'table_html' => view('driver.defects._table_body', compact('myReports', 'isDepartmentHead'))->render(),
            ]);
        }

        return redirect()->route('driver.defects.index')
            ->with('success', "Report {$refNumber} has been rejected and removed.");
    }

    /* ══════════════════════════════════════════════════════
     *  JOB ORDER REQUEST DOWNLOAD
     * ══════════════════════════════════════════════════════ */

    public function printForm(DefectReport $defect)
    {
        $this->authorizeJobOrderDownload($defect);

        $defect->load([
            'vehicle',
            'reporter',
            'items' => fn ($query) => $query->orderBy('defect_item_id'),
        ]);

        return Excel::download(
            new JobOrderRequestExport($defect),
            "{$defect->ref_number}_Job-Order-Request.xlsx"
        );
    }

    public function show(DefectReport $defect)
    {
        $user = auth()->user();
        if ($user->role === 'driver' && $defect->reported_by !== $user->user_id) {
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

    /* ══════════════════════════════════════════════════════
     *  STAFF2 — two-queue view
     * ══════════════════════════════════════════════════════ */

    /**
     * Staff2 / Admin: show active (awaiting_signature) queue only.
     */
    public function staffIndex()
    {
        // Active: awaiting signature only
        $activeRequests = DefectReport::with(['vehicle', 'reporter', 'confirmedBy', 'items'])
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
        $validated = $request->validate([
            'department_head_id'      => ['required', 'integer', 'exists:users,user_id'],
            'driver_id'               => ['required', 'integer', 'exists:users,user_id'],
            'vehicle_id'              => ['required', 'integer', 'exists:vehicles,vehicle_id'],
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

        $staff = $request->user();
        $head = User::where('user_id', $validated['department_head_id'])
            ->where('role', 'department_head')->where('is_active', true)->first();
        $driver = User::where('user_id', $validated['driver_id'])
            ->where('role', 'driver')->where('is_active', true)->first();

        if (! $head || ! $driver || $head->department !== $driver->department) {
            return back()->withInput()->withErrors([
                'driver_id' => 'Select a driver who belongs to the selected department head.',
            ]);
        }

        if (! DriverVehicleAssignment::where('user_id', $driver->user_id)
            ->where('vehicle_id', $validated['vehicle_id'])->exists()) {
            return back()->withInput()->withErrors([
                'vehicle_id' => 'Select a vehicle assigned to the selected driver.',
            ]);
        }

        $report = DB::transaction(function () use ($validated, $staff, $head, $driver) {
            $report = DefectReport::create([
                'vehicle_id'            => $validated['vehicle_id'],
                'reported_by'           => $driver->user_id,
                'created_by'            => $staff->user_id,
                'created_by_role'       => $staff->role,
                'is_on_behalf'          => true,
                'department'            => $driver->department,
                'defect_date'           => $validated['defect_date'],
                'severity'              => $validated['severity'],
                'description'           => $validated['description'] ?? null,
                'additional_notes'      => $validated['additional_notes'] ?? null,
                'status'                => 'awaiting_signature',
                'approved_by'           => $head->user_id,
                'dept_head_approved_at' => now(),
                'department_head_name'  => $head->name,
            ]);

            foreach ($validated['items'] as $item) {
                $report->items()->create([
                    'quantity'       => $item['quantity'],
                    'unit'           => trim($item['unit']),
                    'particulars'    => trim($item['particulars']),
                    'estimated_cost' => filled($item['estimated_cost'] ?? null) ? $item['estimated_cost'] : null,
                    'remarks'        => trim($item['remarks']),
                ]);
            }

            $vehicle = $report->vehicle->display_identifier ?? $report->vehicle->plate_number ?? 'vehicle';
            Notification::create([
                'user_id'     => $head->user_id,
                'vehicle_id'  => $report->vehicle_id,
                'title'       => 'Defect Request Created on Your Behalf',
                'message'     => "Maintenance Staff {$staff->name} created defect request {$report->ref_number} for Driver {$driver->name} and {$vehicle} on your behalf. Driver and department-head approval were recorded automatically; it is awaiting maintenance processing.",
                'expiry_type' => 'defect_request_created',
                'is_read'     => false,
                'sent_at'     => now(),
            ]);

            Notification::create([
                'user_id'     => $driver->user_id,
                'vehicle_id'  => $report->vehicle_id,
                'title'       => 'Defect Request Created on Your Behalf',
                'message'     => "Maintenance Staff {$staff->name} created defect request {$report->ref_number} for {$vehicle} under your name. Driver and Department Head {$head->name}'s approval were recorded automatically; it is awaiting maintenance processing.",
                'expiry_type' => 'defect_request_created',
                'is_read'     => false,
                'sent_at'     => now(),
            ]);

            return $report;
        });

        return redirect()->route('maintenance.index')
            ->with('success', "Report {$report->ref_number} created with driver and department-head approval. It is awaiting maintenance processing.");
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

        $maintenance = DB::transaction(function () use ($defect) {
            $description = trim((string) $defect->description);

            if ($description === '') {
                $description = $defect->items()
                    ->pluck('particulars')
                    ->map(fn ($particular) => trim((string) $particular))
                    ->filter()
                    ->implode(', ');
            }

            if ($description === '') {
                $description = "Maintenance request {$defect->ref_number}";
            }

            $maintenance = Maintenance::create([
                'vehicle_id'       => $defect->vehicle_id,
                'requested_by'     => $defect->reported_by,
                'description'      => $description,
                'maintenance_date' => now(),
                'is_done'          => false,
                'is_paid'          => false,
            ]);

            $defect->update([
                'status'              => 'maintenance_created',
                'signed_confirmed_by' => auth()->id(),
                'signed_confirmed_at' => now(),
                'maintenance_id'      => $maintenance->maintenance_id,
            ]);

            return $maintenance;
        });

        $vehicleIdentifier = $defect->vehicle->display_identifier ?? 'unknown vehicle';

        ActivityLog::create([
            'user_id' => auth()->id(),
            'action' => 'defect_signed_request_confirmed',
            'description' => "Confirmed receipt of the signed hard-copy request {$defect->ref_number} for vehicle {$vehicleIdentifier}.",
        ]);

        ActivityLog::create([
            'user_id' => auth()->id(),
            'action' => 'maintenance_created_from_defect',
            'description' => "Created maintenance #{$maintenance->maintenance_id} from defect request {$defect->ref_number} for vehicle {$vehicleIdentifier}.",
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
            'feedback' => ['required', 'string', 'min:3', 'max:500'],
        ]);

        $feedback = trim($validated['feedback']);

        $defect->update([
            'status'   => 'rejected',
            'feedback' => $feedback,
        ]);

        // Notify Driver
        Notification::create([
            'user_id'    => $defect->reported_by,
            'vehicle_id' => $defect->vehicle_id,
            'title'      => 'Defect Report Declined by Maintenance Staff',
            'message'    => "Your defect report ({$defect->ref_number}) was declined by maintenance staff. Feedback: {$feedback}",
            'sent_at'    => now(),
        ]);

        ActivityLog::create([
            'user_id' => auth()->id(),
            'action' => 'defect_report_declined_by_maintenance',
            'description' => "Declined defect request {$defect->ref_number} for vehicle " . ($defect->vehicle->display_identifier ?? 'unknown vehicle') . '.',
        ]);

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => "Report {$defect->ref_number} declined with feedback.",
            ]);
        }

        return back()->with('success', "Report {$defect->ref_number} declined with feedback.");
    }

    /* ══════════════════════════════════════════════════════
     *  PRIVATE HELPERS
     * ══════════════════════════════════════════════════════ */

    private function authorizeJobOrderDownload(DefectReport $defect): void
    {
        $user = auth()->user();

        if (! $user) {
            abort(401, 'Unauthenticated.');
        }

        if ($user->role === 'driver') {
            abort_unless($defect->reported_by === $user->user_id, 403, 'Unauthorized action.');

            return;
        }

        if ($user->role === 'department_head') {
            $ownsRequest = $defect->reported_by === $user->user_id;
            $sameDepartment = $defect->department === $user->department
                || $defect->reporter?->department === $user->department;

            abort_unless($ownsRequest || $sameDepartment, 403, 'Unauthorized action.');

            return;
        }

        if (in_array($user->role, ['staff2', 'admin'], true)) {
            abort_unless(
                in_array($defect->status, ['awaiting_signature', 'signature_received', 'maintenance_created'], true),
                403,
                'Only approved defect requests can be downloaded.'
            );

            return;
        }

        abort(403, 'Unauthorized action.');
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
