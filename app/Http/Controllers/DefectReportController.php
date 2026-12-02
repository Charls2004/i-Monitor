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
use App\Services\DefectMaintenanceService;
use App\Services\DefectWorkflowNotificationService;
use App\Services\RequestEditedNotificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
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
        if (! $user->hasAnyRole(['driver', 'department_head'])) {
            abort(403, 'Unauthorized action.');
        }

        $isDepartmentHead = ($user->hasRole('department_head'));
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
                ->where('status', 'serviceable')
                ->orderBy('plate_number')
                ->get();

            $myVehicles = $departmentVehicles;

            foreach ($departmentDrivers as $d) {
                $vIds = $d->driverVehicleAssignments->pluck('vehicle_id')->toArray();
                $dVehi = $departmentVehicles->whereIn('vehicle_id', $vIds)->values();
                $driverVehicleMap[$d->user_id] = $dVehi->map(fn ($v) => [
                    'vehicle_id' => $v->vehicle_id,
                    'plate_number' => $v->plate_number,
                    'display' => $v->display_identifier ?? $v->plate_number,
                    'identifier' => $v->vehicle_display_identifier,
                    'serial_number' => $v->serial_number,
                    'engine_number' => $v->engine_number,
                    'model' => $v->model ?? $v->classification_model,
                    'type' => $v->specific_vehicle_type ?: ucwords(str_replace('_', ' ', (string) $v->vehicle_type)),
                ])->toArray();
            }

            $driverUserIds = User::where('department', $user->department)
                ->where('role', 'driver')
                ->pluck('user_id')
                ->toArray();
            $driverUserIds[] = $user->user_id;

            $baseQuery = DefectReport::with(['vehicle', 'reporter', 'creator', 'items', 'maintenance'])
                ->where(function ($q) use ($driverUserIds, $user) {
                    $q->whereIn('reported_by', $driverUserIds)
                        ->orWhere('department', $user->department);
                })
                ->where('is_archived', false);

        } else {
            $myVehicleIds = DriverVehicleAssignment::where('user_id', $user->user_id)
                ->pluck('vehicle_id')
                ->toArray();

            $myVehicles = Vehicle::whereIn('vehicle_id', $myVehicleIds)
                ->where('status', 'serviceable')
                ->orderBy('plate_number')
                ->get();

            $baseQuery = DefectReport::with(['vehicle', 'reporter', 'creator', 'items', 'maintenance'])
                ->where('reported_by', $user->user_id)
                ->where('is_archived', false);
        }

        $pendingCount = (clone $baseQuery)->where('status', 'pending_approval')->count();
        $inProgressCount = (clone $baseQuery)->where('status', 'awaiting_signature')->count();
        $completedCount = (clone $baseQuery)->where('status', 'maintenance_created')->count();
        $declinedCount = (clone $baseQuery)->where('status', 'rejected')->count();
        $retractedCount = (clone $baseQuery)->where('status', 'retracted')->count();
        $allCount = (clone $baseQuery)->count();

        $filter = in_array($request->input('filter'), ['pending', 'in_progress', 'completed', 'declined', 'retracted'], true)
            ? $request->input('filter')
            : 'all';
        $severity = in_array($request->input('severity'), ['low', 'medium', 'critical'], true)
            ? $request->input('severity')
            : '';
        $search = trim((string) $request->input('search', ''));

        match ($filter) {
            'pending' => $baseQuery->where('status', 'pending_approval'),
            'in_progress' => $baseQuery->where('status', 'awaiting_signature'),
            'completed' => $baseQuery->where('status', 'maintenance_created'),
            'declined' => $baseQuery->where('status', 'rejected'),
            'retracted' => $baseQuery->where('status', 'retracted'),
            default => null,
        };

        match ($severity) {
            'low' => $baseQuery->whereIn('severity', ['low', 'minor']),
            'medium' => $baseQuery->whereIn('severity', ['medium', 'moderate', 'major']),
            'critical' => $baseQuery->whereIn('severity', ['critical', 'high']),
            default => null,
        };

        if ($search !== '') {
            $referenceId = preg_match('/^(?:MRF-?)?0*(\d+)$/i', $search, $matches)
                ? (int) $matches[1]
                : null;

            $baseQuery->where(function ($query) use ($search, $referenceId): void {
                $query->whereHas('vehicle', function ($vehicleQuery) use ($search): void {
                    $vehicleQuery->where('plate_number', 'like', "%{$search}%");
                });

                if ($referenceId !== null) {
                    $query->orWhere('defect_report_id', $referenceId);
                }
            });
        }

        $myReports = $baseQuery
            ->orderByRaw("CASE WHEN status = 'pending_approval' THEN 0 ELSE 1 END")
            ->orderByDesc('defect_date')
            ->orderByDesc('created_at')
            ->get();

        if ($request->ajax() && $request->has('table_only')) {
            return view('driver.defects._table_body', compact('myReports', 'isDepartmentHead'))->render();
        }

        return view('driver.defects.index', [
            'myVehicles' => $myVehicles,
            'myReports' => $myReports,
            'isDepartmentHead' => $isDepartmentHead,
            'departmentDrivers' => $departmentDrivers,
            'driverVehicleMap' => $driverVehicleMap,
            'pendingCount' => $pendingCount,
            'inProgressCount' => $inProgressCount,
            'completedCount' => $completedCount,
            'declinedCount' => $declinedCount,
            'retractedCount' => $retractedCount,
            'allCount' => $allCount,
            'currentFilter' => $filter,
            'severityFilter' => $severity,
            'search' => $search,
            'isArchiveView' => false,
        ]);
    }

    /**
     * Endpoint to fetch vehicles assigned to a specific driver.
     */
    public function driverVehicles(User $driver)
    {
        $user = auth()->user();

        if ($user->hasRole('driver') && (int) $driver->user_id !== (int) $user->user_id) {
            return response()->json(['error' => 'Drivers may access only their own assigned vehicles.'], 403);
        }

        if ($user->hasRole('department_head') && $driver->department !== $user->department) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        if ($driver->role !== 'driver') {
            return response()->json(['error' => 'User is not a driver.'], 422);
        }

        $vIds = DriverVehicleAssignment::where('user_id', $driver->user_id)
            ->pluck('vehicle_id')
            ->toArray();

        $vehicles = Vehicle::whereIn('vehicle_id', $vIds)
            ->where('status', 'serviceable')
            ->orderBy('plate_number')
            ->get()
            ->map(fn ($v) => [
                'vehicle_id' => $v->vehicle_id,
                'plate_number' => $v->plate_number,
                'display' => $v->display_identifier ?? $v->plate_number,
                'identifier' => $v->vehicle_display_identifier,
                'serial_number' => $v->serial_number,
                'engine_number' => $v->engine_number,
                'model' => $v->model ?? $v->classification_model ?? '',
                'type' => $v->specific_vehicle_type ?: ucwords(str_replace('_', ' ', (string) $v->vehicle_type)),
            ]);

        return response()->json($vehicles);
    }

    /**
     * Driver: view archived reports.
     */
    public function archivedList(Request $request)
    {
        $user = $request->user();

        $query = DefectReport::with(['vehicle', 'reporter', 'items', 'maintenance'])
            ->where('is_archived', true);

        if ($user->hasRole('department_head')) {
            $query->where(function ($departmentQuery) use ($user): void {
                $departmentQuery->where('department', $user->department)
                    ->orWhereHas('reporter', fn ($reporterQuery) => $reporterQuery
                        ->where('department', $user->department));
            });
        } else {
            $query->where('reported_by', $user->user_id);
        }

        $myReports = $query
            ->orderByDesc('created_at')
            ->get();

        return view('driver.defects.archived', [
            'myReports' => $myReports,
            'isDepartmentHead' => $user->hasRole('department_head'),
        ]);
    }

    /**
     * Driver: archive a defect report.
     */
    public function archive(DefectReport $defect)
    {
        if (! $defect->canBeArchivedBy(auth()->user())) {
            abort(403);
        }

        $defect->update(['is_archived' => true]);

        return back()->with('success', "Report {$defect->ref_number} archived successfully.");
    }

    /**
     * Driver & Department Head: restore an archived defect report.
     */
    public function restore(DefectReport $defect)
    {
        if (! $defect->canBeRestoredBy(auth()->user())) {
            abort(403);
        }

        $defect->update(['is_archived' => false]);

        return back()->with('success', "Report {$defect->ref_number} restored successfully.");
    }

    /**
     * Driver & Department Head: save new defect report with items.
     */
    public function store(Request $request)
    {
        $user = $request->user();

        // Enforce Driver or Department Head authorization
        if (! $user->hasAnyRole(['driver', 'department_head'])) {
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json(['success' => false, 'message' => 'Unauthorized action.'], 403);
            }
            abort(403, 'Unauthorized action.');
        }

        if ($user->hasRole('department_head')) {
            $driverId = $request->input('driver_id');
            if (! $driverId) {
                return response()->json(['success' => false, 'message' => 'Please select a driver.'], 422);
            }

            $driver = User::where('user_id', $driverId)->first();
            if (! $driver || $driver->role !== 'driver' || $driver->department !== $user->department) {
                return response()->json([
                    'success' => false,
                    'message' => 'The selected driver is invalid or does not belong to your department.',
                ], 422);
            }

            if (! $driver->is_active) {
                return response()->json([
                    'success' => false,
                    'message' => 'The selected driver account is deactivated and cannot have requests filed under their name.',
                ], 422);
            }

            $allowedVehicleIds = DriverVehicleAssignment::where('user_id', $driver->user_id)
                ->pluck('vehicle_id')
                ->toArray();

            if (empty($allowedVehicleIds)) {
                return response()->json([
                    'success' => false,
                    'message' => 'This driver has no assigned vehicle.',
                ], 422);
            }
        } else {
            $driver = $user;
            $allowedVehicleIds = DriverVehicleAssignment::where('user_id', $driver->user_id)
                ->pluck('vehicle_id')
                ->toArray();
        }

        $validated = $request->validate([
            'vehicle_id' => ['required', 'integer', 'in:'.implode(',', $allowedVehicleIds ?: [0]), Rule::exists('vehicles', 'vehicle_id')->where('status', 'serviceable')],
            'defect_date' => ['required', 'date', 'before_or_equal:today'],
            'severity' => ['required', 'in:low,medium,high,critical,minor,moderate'],
            'evidence_image' => [Rule::requiredIf(in_array($request->input('severity'), ['critical', 'high'], true)), 'nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'description' => ['nullable', 'string', 'max:2000'],
            'additional_notes' => ['nullable', 'string', 'max:2000'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.quantity' => ['required', 'integer', 'min:1'],
            'items.*.unit' => ['required', 'string', 'max:50'],
            'items.*.particulars' => ['required', 'string', 'max:1000'],
            'items.*.estimated_cost' => ['nullable', 'numeric', 'min:0'],
            'items.*.remarks' => ['required', 'string', 'max:1000'],
        ]);

        $evidencePath = $request->file('evidence_image')?->store('defect-evidence', 'local');
        try {
        $report = DB::transaction(function () use ($user, $driver, $validated, $evidencePath) {
            $isOnBehalf = ($user->hasRole('department_head'));
            $status = $isOnBehalf ? 'awaiting_signature' : 'pending_approval';

            $report = DefectReport::create([
                'vehicle_id' => $validated['vehicle_id'],
                'reported_by' => $driver->user_id,
                'created_by' => $user->user_id,
                'created_by_role' => $user->role,
                'is_on_behalf' => $isOnBehalf,
                'department' => $driver->department,
                'defect_date' => $validated['defect_date'],
                'severity' => $validated['severity'],
                'evidence_image_path' => $evidencePath,
                'description' => $validated['description'] ?? null,
                'additional_notes' => $validated['additional_notes'] ?? null,
                'status' => $status,
                'approved_by' => $isOnBehalf ? $user->user_id : null,
                'dept_head_approved_at' => $isOnBehalf ? now() : null,
                'department_head_name' => $isOnBehalf ? $user->name : null,
            ]);

            // Create child items
            foreach ($validated['items'] as $item) {
                $report->items()->create([
                    'quantity' => $item['quantity'],
                    'unit' => trim($item['unit']),
                    'particulars' => trim($item['particulars']),
                    'estimated_cost' => (isset($item['estimated_cost']) && $item['estimated_cost'] !== '') ? $item['estimated_cost'] : null,
                    'remarks' => trim($item['remarks']),
                ]);
            }

            $refNo = $report->ref_number;
            $vehicleIdent = $report->vehicle->vehicle_display_identifier ?? 'vehicle';

            if ($isOnBehalf) {
                // Auto-send notification to selected driver:
                // "Department Head [name] created defect request [MRF-xxxx] for your vehicle [plate] under your name."
                Notification::create([
                    'user_id' => $driver->user_id,
                    'vehicle_id' => $report->vehicle_id,
                    'title' => 'Defect Request Created for You',
                    'message' => "Department Head {$user->name} created defect request {$refNo} for your vehicle {$vehicleIdent} under your name.",
                    'expiry_type' => 'defect_request_created',
                    'is_read' => false,
                    'sent_at' => now(),
                ]);

                // Auto-approved, send straight to Staff
                $staffUsers = User::whereIn('role', ['staff2', 'admin'])->get();
                foreach ($staffUsers as $staff) {
                    Notification::create([
                        'user_id' => $staff->user_id,
                        'vehicle_id' => $report->vehicle_id,
                        'title' => 'Defect Report Update',
                        'message' => "New defect report ({$report->ref_number}) filed and approved for vehicle {$vehicleIdent} by Department Head {$user->name}.",
                        'sent_at' => now(),
                    ]);
                }
            } else {
                // Driver filed -> notify Department Head
                $deptHeads = User::where('role', 'department_head')
                    ->where('department', $driver->department)
                    ->get();
                foreach ($deptHeads as $head) {
                    Notification::create([
                        'user_id' => $head->user_id,
                        'vehicle_id' => $report->vehicle_id,
                        'title' => 'New Defect Report Pending Approval',
                        'message' => "New defect report ({$report->ref_number}) filed for vehicle {$vehicleIdent} by {$driver->name}. Requires your approval.",
                        'sent_at' => now(),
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
        } catch (\Throwable $exception) {
            if ($evidencePath) Storage::disk('local')->delete($evidencePath);
            throw $exception;
        }

        // AJAX response
        if ($request->expectsJson() || $request->ajax()) {
            $isDepartmentHead = ($user->hasRole('department_head'));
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
                'success' => true,
                'message' => $user->role === 'department_head' ? 'Defect report submitted and auto-approved' : 'Defect report submitted',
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

        $canEdit = ($user->hasRole('driver') && $defect->reported_by === $user->user_id)
            || ($user->hasRole('department_head') && ($defect->department === $user->department || ($defect->reporter && $defect->reporter->department === $user->department)));

        if (! $canEdit) {
            if ($request->wantsJson() || $request->ajax()) {
                return response()->json(['success' => false, 'message' => 'Unauthorized action.'], 403);
            }
            abort(403, 'Unauthorized action.');
        }

        if (! $defect->isEditableBy($user)) {
            if ($request->wantsJson() || $request->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => 'This defect request can no longer be edited.',
                ], 403);
            }

            return redirect()->route('driver.defects.index')
                ->with('error', 'This defect request can no longer be edited.');
        }

        // Concurrency check
        if ($request->filled('opened_updated_at') && ! $request->boolean('confirm_overwrite')) {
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
        if ($user->hasRole('department_head')) {
            $deptVehicles = Vehicle::where('department', $user->department)->pluck('vehicle_id')->toArray();
            $driverAssigned = DriverVehicleAssignment::where('user_id', $defect->reported_by)->pluck('vehicle_id')->toArray();
            $allowedVehicleIds = array_values(array_unique(array_merge($allowedVehicleIds, $deptVehicles, $driverAssigned)));
        } else {
            $driverAssigned = DriverVehicleAssignment::where('user_id', $user->user_id)->pluck('vehicle_id')->toArray();
            $allowedVehicleIds = array_values(array_unique(array_merge($allowedVehicleIds, $driverAssigned)));
        }

        $validated = $request->validate([
            'vehicle_id' => ['required', 'integer', 'in:'.implode(',', $allowedVehicleIds ?: [0]), Rule::exists('vehicles', 'vehicle_id')->where('status', 'serviceable')],
            'severity' => ['required', 'in:low,medium,high,critical,minor,moderate'],
            'evidence_image' => [Rule::requiredIf(in_array($request->input('severity'), ['critical', 'high'], true) && ! $defect->evidence_image_path), 'nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'description' => ['nullable', 'string', 'max:2000'],
            'additional_notes' => ['nullable', 'string', 'max:2000'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.quantity' => ['required', 'integer', 'min:1'],
            'items.*.unit' => ['required', 'string', 'max:50'],
            'items.*.particulars' => ['required', 'string', 'max:1000'],
            'items.*.estimated_cost' => ['nullable', 'numeric', 'min:0'],
            'items.*.remarks' => ['required', 'string', 'max:1000'],
            'resubmit_declined' => ['sometimes', 'boolean'],
        ]);

        $requestedDeclinedResubmission = $request->boolean('resubmit_declined');

        $evidencePath = $request->file('evidence_image')?->store('defect-evidence', 'local');
        try {
        [$updatedDefect, $wasDeclinedResubmission] = DB::transaction(function () use ($defect, $validated, $user, $requestedDeclinedResubmission, $evidencePath) {
            $lockedDefect = DefectReport::query()
                ->whereKey($defect->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            $isDeclinedResubmission = $lockedDefect->isDeclined();

            if ($requestedDeclinedResubmission && ! $isDeclinedResubmission) {
                throw ValidationException::withMessages([
                    'status' => 'This declined defect request has already been resubmitted or reviewed.',
                ]);
            }

            if (! $lockedDefect->isEditableBy($user) && ! $isDeclinedResubmission) {
                throw ValidationException::withMessages([
                    'status' => 'This defect request can no longer be edited.',
                ]);
            }

            if ($isDeclinedResubmission && ! $requestedDeclinedResubmission) {
                throw ValidationException::withMessages([
                    'status' => 'Use the declined-request resubmission action to edit this request.',
                ]);
            }

            $this->authorizeDefectEditor($lockedDefect, $user);

            if ($isDeclinedResubmission && $this->hasMaintenanceRecord($lockedDefect)) {
                throw ValidationException::withMessages([
                    'status' => 'This declined request is linked to maintenance and cannot be resubmitted.',
                ]);
            }

            $original = $lockedDefect->getOriginal();
            $oldItems = $lockedDefect->items()->get()->toArray();

            $updateData = [
                'vehicle_id' => $validated['vehicle_id'],
                'severity' => $validated['severity'],
                'description' => $validated['description'] ?? null,
                'additional_notes' => $validated['additional_notes'] ?? null,
            ];
            if ($evidencePath) $updateData['evidence_image_path'] = $evidencePath;

            if ($isDeclinedResubmission) {
                $isDepartmentHead = $user->hasRole('department_head');
                $updateData += [
                    'status' => $isDepartmentHead ? 'awaiting_signature' : 'pending_approval',
                    'resubmitted_at' => now(),
                    'revision_count' => ((int) $lockedDefect->revision_count) + 1,
                    'signed_confirmed_by' => null,
                    'signed_confirmed_at' => null,
                    'maintenance_id' => null,
                    'approved_by' => $isDepartmentHead ? $user->user_id : null,
                    'dept_head_approved_at' => $isDepartmentHead ? now() : null,
                    'department_head_name' => $isDepartmentHead ? $user->name : null,
                ];
            }

            $lockedDefect->update($updateData);

            $lockedDefect->items()->delete();
            foreach ($validated['items'] as $item) {
                $lockedDefect->items()->create([
                    'quantity' => $item['quantity'],
                    'unit' => trim($item['unit']),
                    'particulars' => trim($item['particulars']),
                    'estimated_cost' => (isset($item['estimated_cost']) && $item['estimated_cost'] !== '') ? $item['estimated_cost'] : null,
                    'remarks' => trim($item['remarks']),
                ]);
            }

            app(RequestEditedNotificationService::class)->notifyDefect(
                $lockedDefect,
                $user,
                $original,
                $oldItems,
                $validated['items'],
            );

            return [$lockedDefect->fresh(['vehicle', 'reporter', 'items']), $isDeclinedResubmission];
        });
        } catch (\Throwable $exception) {
            if ($evidencePath) Storage::disk('local')->delete($evidencePath);
            throw $exception;
        }
        if ($evidencePath && $defect->evidence_image_path) {
            Storage::disk('local')->delete($defect->evidence_image_path);
        }

        if ($wasDeclinedResubmission && $user->hasRole('department_head')) {
            app(DefectWorkflowNotificationService::class)->notifyReadyForStaff($updatedDefect, $user);
        }

        $defect = $updatedDefect;

        if ($request->wantsJson() || $request->ajax()) {
            $isDepartmentHead = ($user->hasRole('department_head'));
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
                'success' => true,
                'message' => $wasDeclinedResubmission ? 'Defect report corrected and resubmitted' : 'Defect report updated',
                'defect' => $defect,
                'ref_number' => $defect->ref_number,
                'table_html' => view('driver.defects._table_body', compact('myReports', 'isDepartmentHead'))->render(),
            ]);
        }

        return redirect()->route('driver.defects.index')
            ->with('success', $wasDeclinedResubmission ? 'Defect report corrected and resubmitted.' : 'Defect report updated');
    }

    /**
     * Driver: retract a pending defect report while preserving its audit history.
     */
    public function reject(Request $request, DefectReport $defect)
    {
        $user = auth()->user();

        if (! $user->hasRole('driver') || (int) $defect->reported_by !== (int) $user->user_id) {
            abort(403, 'Unauthorized action.');
        }

        if (! $defect->isPendingApproval()) {
            if ($request->wantsJson() || $request->ajax()) {
                return response()->json(['message' => 'Only requests pending department-head approval may be retracted.'], 422);
            }

            return redirect()->route('driver.defects.index')
                ->withErrors(['status' => 'Only requests pending department-head approval may be retracted.']);
        }

        $validated = $request->validate([
            'feedback' => ['required', 'string', 'min:3', 'max:500'],
        ]);

        $feedback = trim($validated['feedback']);
        $refNumber = $defect->ref_number;
        $defect = DB::transaction(function () use ($defect, $feedback, $user) {
            $lockedDefect = DefectReport::query()
                ->whereKey($defect->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            abort_unless(
                (int) $lockedDefect->reported_by === (int) $user->user_id,
                403,
                'Unauthorized action.'
            );

            if (! $lockedDefect->isPendingApproval()) {
                throw ValidationException::withMessages([
                    'status' => 'Only requests pending department-head approval may be retracted.',
                ]);
            }

            $lockedDefect->update([
                'status' => 'retracted',
                'feedback' => $feedback,
                'retracted_by' => $user->user_id,
                'retracted_at' => now(),
            ]);

            return $lockedDefect;
        });

        if ($request->wantsJson() || $request->ajax()) {
            $isDepartmentHead = ($user->hasRole('department_head'));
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
                'success' => true,
                'message' => "Report {$refNumber} has been retracted.",
                'table_html' => view('driver.defects._table_body', compact('myReports', 'isDepartmentHead'))->render(),
            ]);
        }

        return redirect()->route('driver.defects.index')
            ->with('success', "Report {$refNumber} has been retracted.");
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
            'creator',
            'confirmedBy',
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
        if ($user->hasRole('driver') && $defect->reported_by !== $user->user_id) {
            abort(403, 'Unauthorized action.');
        }

        if ($user->hasRole('department_head')) {
            $sameDepartment = $defect->department === $user->department
                || $defect->reporter?->department === $user->department;

            abort_unless($sameDepartment, 403, 'Unauthorized action.');
        }

        $defect->load(['vehicle', 'reporter', 'creator', 'items', 'maintenance']);

        $data = $defect->toArray();
        $data['ref_number'] = $defect->ref_number;
        $data['date_display'] = $defect->defect_date ? $defect->defect_date->format('M d, Y') : '—';
        $data['driver_name'] = $defect->reporter->name ?? '—';
        $data['vehicle_display'] = $defect->vehicle->vehicle_display_identifier ?? '—';
        $data['creator_name'] = $defect->creator->name ?? null;
        $data['is_on_behalf'] = (bool) $defect->is_on_behalf;
        $data['evidence_image_url'] = $defect->evidence_image_path ? route('defects.evidence-image', $defect) : null;
        $data['display_status'] = $defect->status === 'awaiting_signature'
            ? __('statuses.staff_approval')
            : ($defect->status === 'maintenance_created' && $defect->maintenance
                ? ($defect->maintenance->is_paid ? 'Paid' : 'Unpaid')
                : ($defect->status === 'maintenance_created' ? 'Maintenance Created' : null));

        return response()->json($data);
    }

    public function evidenceImage(DefectReport $defect)
    {
        $user = auth()->user();
        if ($user->hasRole('driver')) {
            abort_unless((int) $defect->reported_by === (int) $user->user_id, 403);
        } elseif ($user->hasRole('department_head')) {
            abort_unless($defect->department === $user->department
                || $defect->reporter?->department === $user->department, 403);
        } else {
            abort_unless($user->hasAnyRole(['admin', 'staff2']), 403);
        }

        abort_unless($defect->evidence_image_path
            && Storage::disk('local')->exists($defect->evidence_image_path), 404);

        return Storage::disk('local')->response($defect->evidence_image_path, null, [
            'Content-Security-Policy' => "default-src 'none'; sandbox",
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    /* ══════════════════════════════════════════════════════
     *  STAFF2 — two-queue view
     * ══════════════════════════════════════════════════════ */

    public function staffIndex(Request $request)
    {
        $sortOptions = [
            'oldest' => 'Reference no. (low to high)',
            'newest' => 'Reference no. (high to low)',
            'severity_high' => 'Highest severity first',
            'severity_low' => 'Lowest severity first',
            'driver' => 'Driver (A–Z)',
            'vehicle' => 'Vehicle (A–Z)',
        ];
        $sort = $request->query('sort');
        $sort = is_string($sort) && isset($sortOptions[$sort]) ? $sort : 'oldest';
        $search = $request->query('search');
        $search = is_string($search) ? trim($search) : '';

        $query = DefectReport::with(['vehicle', 'reporter', 'items'])
            ->whereIn('status', ['awaiting_signature', 'rejected']);

        if ($search !== '') {
            $referenceId = preg_match('/^(?:MRF-?)?0*(\d+)$/i', $search, $matches)
                ? (int) $matches[1]
                : null;
            $pattern = "%{$search}%";
            $vehicleSearch = preg_replace('/^(?:SN|Engine):\s*/i', '', $search);
            $vehiclePattern = $vehicleSearch === '' ? $pattern : "%{$vehicleSearch}%";

            $query->where(function ($query) use ($pattern, $vehiclePattern, $referenceId): void {
                $query->whereLike('description', $pattern)
                    ->orWhereLike('department', $pattern)
                    ->orWhereHas('reporter', fn ($driver) => $driver->whereLike('name', $pattern)->orWhereLike('department', $pattern))
                    ->orWhereHas('vehicle', fn ($vehicle) => $vehicle
                        ->whereLike('plate_number', $vehiclePattern)
                        ->orWhereLike('serial_number', $vehiclePattern)
                        ->orWhereLike('engine_number', $vehiclePattern)
                        ->orWhereLike('file_no', $vehiclePattern))
                    ->orWhereHas('items', fn ($item) => $item->whereLike('particulars', $pattern));

                if ($referenceId !== null) {
                    $query->orWhere('defect_report_id', $referenceId);
                }
            });
        }

        $direction = $sort === 'newest' ? 'desc' : 'asc';
        $reports = $query->orderBy('defect_report_id', $direction)->get();
        $reports = match ($sort) {
            'severity_high', 'severity_low' => $reports->sortBy(fn (DefectReport $report) => match ($report->severity) {
                'critical' => 4,
                'high', 'major' => 3,
                'medium', 'moderate' => 2,
                default => 1,
            }, SORT_REGULAR, $sort === 'severity_high'),
            'driver' => $reports->sortBy(fn (DefectReport $report) => $report->reporter?->name ?? '', SORT_NATURAL | SORT_FLAG_CASE),
            'vehicle' => $reports->sortBy(fn (DefectReport $report) => $report->vehicle?->vehicle_display_identifier ?? '', SORT_NATURAL | SORT_FLAG_CASE),
            default => $reports,
        };

        [$activeRequests, $declinedRequests] = $reports->partition('status', 'awaiting_signature');

        return view('maintenance.defect-requests', [
            'activeRequests' => $activeRequests->values(),
            'declinedRequests' => $declinedRequests->values(),
            'search' => $search,
            'sort' => $sort,
            'sortOptions' => $sortOptions,
        ]);
    }

    /**
     * Maintenance staff and administrators can file and approve a report on behalf of a driver.
     */
    public function adminStore(Request $request, DefectMaintenanceService $defectMaintenance)
    {
        $validated = $request->validate([
            'department_head_id' => ['required', 'integer', 'exists:users,user_id'],
            'driver_id' => ['required', 'integer', 'exists:users,user_id'],
            'vehicle_id' => ['required', 'integer', Rule::exists('vehicles', 'vehicle_id')->where('status', 'serviceable')],
            'defect_date' => ['required', 'date', 'before_or_equal:today'],
            'severity' => ['required', 'in:low,medium,high,critical,minor,moderate'],
            'evidence_image' => [Rule::requiredIf(in_array($request->input('severity'), ['critical', 'high'], true)), 'nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'description' => ['nullable', 'string', 'max:2000'],
            'additional_notes' => ['nullable', 'string', 'max:2000'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.quantity' => ['required', 'integer', 'min:1'],
            'items.*.unit' => ['required', 'string', 'max:50'],
            'items.*.particulars' => ['required', 'string', 'max:1000'],
            'items.*.estimated_cost' => ['nullable', 'numeric', 'min:0'],
            'items.*.remarks' => ['required', 'string', 'max:1000'],
        ]);

        $staff = $request->user();
        $head = User::where('user_id', $validated['department_head_id'])
            ->where('role', 'department_head')
            ->where('is_active', true)
            ->first();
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

        $evidencePath = $request->file('evidence_image')?->store('defect-evidence', 'local');
        try {
        $report = DB::transaction(function () use ($validated, $staff, $head, $driver, $defectMaintenance, $evidencePath) {
            $report = DefectReport::create([
                'vehicle_id' => $validated['vehicle_id'],
                'reported_by' => $driver->user_id,
                'created_by' => $staff->user_id,
                'created_by_role' => $staff->currentRole(),
                'is_on_behalf' => true,
                'department' => $driver->department,
                'defect_date' => $validated['defect_date'],
                'severity' => $validated['severity'],
                'evidence_image_path' => $evidencePath,
                'description' => $validated['description'] ?? null,
                'additional_notes' => $validated['additional_notes'] ?? null,
                'status' => 'maintenance_created',
                'approved_by' => $head->user_id,
                'dept_head_approved_at' => now(),
                'department_head_name' => $head->name,
            ]);

            foreach ($validated['items'] as $item) {
                $report->items()->create([
                    'quantity' => $item['quantity'],
                    'unit' => trim($item['unit']),
                    'particulars' => trim($item['particulars']),
                    'estimated_cost' => filled($item['estimated_cost'] ?? null) ? $item['estimated_cost'] : null,
                    'remarks' => trim($item['remarks']),
                ]);
            }

            $defectMaintenance->start($report, $staff->user_id);

            $vehicle = $report->vehicle->vehicle_display_identifier ?? 'vehicle';
            foreach ([$head->user_id, $driver->user_id] as $recipientId) {
                Notification::create([
                    'user_id' => $recipientId,
                    'vehicle_id' => $report->vehicle_id,
                    'defect_report_id' => $report->defect_report_id,
                    'title' => 'Defect Request Created on Your Behalf',
                    'message' => "{$staff->name} filed and approved defect request {$report->ref_number} for Driver {$driver->name} and {$vehicle}. It was added to Maintenance as Unpaid.",
                    'expiry_type' => 'defect_request_created',
                    'is_read' => false,
                    'sent_at' => now(),
                ]);
            }

            return $report;
        });
        } catch (\Throwable $exception) {
            if ($evidencePath) Storage::disk('local')->delete($evidencePath);
            throw $exception;
        }

        return redirect()->route('maintenance.index')
            ->with('success', "Report {$report->ref_number} was approved and added to Maintenance as Unpaid.")
            ->with('job_order_download_url', route('defects.print-form', $report));
    }

    /**
     * Admin: update a defect report. Blocks editing if already confirmed/maintenance-created.
     */
    public function adminUpdate(Request $request, DefectReport $defect)
    {
        if (in_array($defect->status, ['maintenance_created', 'rejected', 'retracted'], true)) {
            if ($request->wantsJson() || $request->ajax()) {
                return response()->json(['message' => 'This report has already been processed and cannot be edited.'], 403);
            }
            abort(403, 'This report has already been processed and cannot be edited.');
        }

        $validated = $request->validate([
            'severity' => ['required', 'in:low,medium,minor,moderate,high,critical'],
            'evidence_image' => [Rule::requiredIf(in_array($request->input('severity'), ['critical', 'high'], true) && ! $defect->evidence_image_path), 'nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'description' => ['nullable', 'string', 'max:2000'],
        ]);

        // An empty optional description keeps the existing value for compatibility
        // with installations where this legacy column is still NOT NULL.
        if (! filled($validated['description'] ?? null)) {
            unset($validated['description']);
        }
        unset($validated['evidence_image']);
        $evidencePath = $request->file('evidence_image')?->store('defect-evidence', 'local');
        if ($evidencePath) $validated['evidence_image_path'] = $evidencePath;

        try {
        DB::transaction(function () use ($defect, $validated, $request): void {
            $lockedDefect = DefectReport::query()
                ->whereKey($defect->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if (in_array($lockedDefect->status, ['maintenance_created', 'rejected', 'retracted'], true)) {
                throw ValidationException::withMessages([
                    'status' => 'This report has already been processed and cannot be edited.',
                ]);
            }

            $original = $lockedDefect->getOriginal();
            $lockedDefect->update($validated);
            app(RequestEditedNotificationService::class)->notifyDefect($lockedDefect, $request->user(), $original);
        });
        } catch (\Throwable $exception) {
            if ($evidencePath) Storage::disk('local')->delete($evidencePath);
            throw $exception;
        }
        if ($evidencePath && $defect->evidence_image_path) Storage::disk('local')->delete($defect->evidence_image_path);

        $defect->refresh();

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => "Defect report {$defect->ref_number} updated successfully.",
                'defect' => $defect->fresh(['vehicle', 'reporter']),
            ]);
        }

        return redirect()->route('maintenance.defect-requests')
            ->with('success', "Defect report {$defect->ref_number} updated successfully.");
    }

    /**
     * Approve a queued defect and start maintenance.
     */
    public function confirmSigned(DefectReport $defect, DefectMaintenanceService $defectMaintenance)
    {
        $defect = DB::transaction(function () use ($defect, $defectMaintenance) {
            $lockedDefect = DefectReport::query()
                ->whereKey($defect->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if (! $lockedDefect->isAwaitingSignature()) {
                throw ValidationException::withMessages([
                    'status' => 'Only requests awaiting staff approval may be approved.',
                ]);
            }

            $defectMaintenance->start($lockedDefect, auth()->id());

            return $lockedDefect;
        });

        $vehicleIdentifier = $defect->vehicle->vehicle_display_identifier ?? 'unknown vehicle';

        ActivityLog::create([
            'user_id' => auth()->id(),
            'action' => 'defect_signed_request_confirmed',
            'description' => "Approved defect request {$defect->ref_number} for vehicle {$vehicleIdentifier}.",
        ]);

        // Notify the driver
        Notification::create([
            'user_id' => $defect->reported_by,
            'vehicle_id' => $defect->vehicle_id,
            'title' => 'Maintenance Started',
            'message' => "Maintenance staff approved your request ({$defect->ref_number}) and created an Unpaid maintenance record for vehicle ".
                            ($defect->vehicle->vehicle_display_identifier ?? '—').
                            '.',
            'sent_at' => now(),
        ]);

        return back()
            ->with('success', "Report {$defect->ref_number} confirmed. A maintenance record has been automatically created.")
            ->with('job_order_download_url', route('defects.print-form', $defect));
    }

    /**
     * Staff2 / Admin: edit defect request details.
     */
    public function staffEdit(DefectReport $defect)
    {
        abort_unless($defect->isAwaitingSignature(), 409, 'Only requests awaiting staff approval may be edited by maintenance staff.');

        return view('maintenance.defect-edit', [
            'defect' => $defect,
        ]);
    }

    /**
     * Staff2 / Admin: update defect request details.
     */
    public function staffUpdate(Request $request, DefectReport $defect)
    {
        if (! $defect->isAwaitingSignature()) {
            throw ValidationException::withMessages(['status' => 'Only requests awaiting staff approval may be edited by maintenance staff.']);
        }
        $validated = $request->validate([
            'severity' => ['required', 'in:low,medium,minor,moderate,critical'],
            'evidence_image' => [Rule::requiredIf($request->input('severity') === 'critical' && ! $defect->evidence_image_path), 'nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'description' => ['nullable', 'string', 'max:2000'],
        ]);

        // An empty optional description keeps the existing value for compatibility
        // with installations where this legacy column is still NOT NULL.
        if (! filled($validated['description'] ?? null)) {
            unset($validated['description']);
        }
        unset($validated['evidence_image']);
        $evidencePath = $request->file('evidence_image')?->store('defect-evidence', 'local');
        if ($evidencePath) $validated['evidence_image_path'] = $evidencePath;

        try {
        DB::transaction(function () use ($defect, $validated, $request): void {
            $lockedDefect = DefectReport::query()
                ->whereKey($defect->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if (! $lockedDefect->isAwaitingSignature()) {
                throw ValidationException::withMessages([
                    'status' => 'Only requests awaiting staff approval may be edited by maintenance staff.',
                ]);
            }

            $original = $lockedDefect->getOriginal();
            $lockedDefect->update($validated);
            app(RequestEditedNotificationService::class)->notifyDefect($lockedDefect, $request->user(), $original);
        });
        } catch (\Throwable $exception) {
            if ($evidencePath) Storage::disk('local')->delete($evidencePath);
            throw $exception;
        }
        if ($evidencePath && $defect->evidence_image_path) Storage::disk('local')->delete($defect->evidence_image_path);

        return redirect()->route('maintenance.defect-requests')
            ->with('success', "Defect report {$defect->ref_number} updated successfully.");
    }

    /**
     * Staff2 / Admin: decline defect request with required feedback.
     */
    public function staffDecline(Request $request, DefectReport $defect)
    {
        $request->merge(['feedback' => trim((string) $request->input('feedback'))]);
        $validated = $request->validate([
            'feedback' => ['required', 'string', 'min:5', 'max:500'],
        ]);

        $feedback = $validated['feedback'];
        $decliner = $request->user();

        $defect = DB::transaction(function () use ($defect, $feedback, $decliner) {
            $lockedDefect = DefectReport::query()
                ->whereKey($defect->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if (! $lockedDefect->isAwaitingSignature()) {
                throw ValidationException::withMessages([
                    'status' => 'Maintenance staff may decline only requests awaiting staff approval.',
                ]);
            }

            if ($this->hasMaintenanceRecord($lockedDefect)) {
                throw ValidationException::withMessages([
                    'status' => 'A request linked to maintenance cannot be declined.',
                ]);
            }

            $lockedDefect->update([
                'status' => 'rejected',
                'feedback' => $feedback,
                'declined_by' => $decliner->user_id,
                'declined_by_role' => $decliner->currentRole(),
                'declined_at' => now(),
                'resubmitted_at' => null,
            ]);

            return $lockedDefect;
        });

        app(DefectWorkflowNotificationService::class)->notifyDeclined($defect, $decliner, $feedback);

        ActivityLog::create([
            'user_id' => $decliner->user_id,
            'action' => 'defect_report_declined_by_maintenance',
            'description' => "Declined defect request {$defect->ref_number} for vehicle ".($defect->vehicle->vehicle_display_identifier ?? 'unknown vehicle').'.',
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

        abort_unless(
            $defect->isMaintenanceCreated(),
            403,
            'The job order can only be downloaded after maintenance staff approval.'
        );

        if ($user->hasRole('driver')) {
            abort_unless($defect->reported_by === $user->user_id, 403, 'Unauthorized action.');

            return;
        }

        if ($user->hasRole('department_head')) {
            $sameDepartment = $defect->department === $user->department
                || $defect->reporter?->department === $user->department;

            abort_unless($sameDepartment, 403, 'Unauthorized action.');

            return;
        }

        if (in_array($user->role, ['staff2', 'admin'], true)) {
            return;
        }

        abort(403, 'Unauthorized action.');
    }

    private function authorizeDefectEditor(DefectReport $defect, User $user): void
    {
        if ($user->hasRole('driver')) {
            abort_unless((int) $defect->reported_by === (int) $user->user_id, 403, 'Unauthorized action.');

            return;
        }

        if ($user->hasRole('department_head')) {
            $sameDepartment = $defect->department === $user->department
                || $defect->reporter?->department === $user->department;
            abort_unless($sameDepartment, 403, 'Unauthorized action.');

            return;
        }

        abort(403, 'Staff and administrators cannot edit declined defect requests.');
    }

    private function hasMaintenanceRecord(DefectReport $defect): bool
    {
        return $defect->maintenance_id !== null
            || Maintenance::query()->where('defect_report_id', $defect->defect_report_id)->exists();
    }

}
