<?php

namespace App\Http\Controllers;

use App\Models\DriverVehicleAssignment;
use App\Models\FuelWithdrawalSlip;
use App\Models\Notification;
use App\Models\User;
use App\Models\Vehicle;
use App\Services\RequestEditedNotificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class WithdrawalSlipController extends FuelController
{
    /**
     * Return the vehicles assigned to a given driver (for AJAX).
     */
    public function driverVehicles(Request $request, User $driver)
    {
        $user = $request->user();

        // Only dept head / admin / fuel_staff may call this
        if (! $user->hasAnyRole(['department_head', 'admin', 'fuel_staff'])) {
            abort(403);
        }

        // Dept head can only look up drivers in their own department
        if ($user->hasRole('department_head') && $driver->department !== $user->department) {
            abort(403);
        }

        if ($driver->role !== 'driver') {
            abort(422, 'User is not a driver.');
        }

        $vehicleIds = DriverVehicleAssignment::where('user_id', $driver->user_id)
            ->pluck('vehicle_id')
            ->toArray();

        $vehicles = Vehicle::whereIn('vehicle_id', $vehicleIds)
            ->orderBy('plate_number')
            ->get(['vehicle_id', 'plate_number', 'engine_number', 'chassis_number', 'body_number'])
            ->map(fn($v) => [
                'id'         => $v->vehicle_id,
                'identifier' => $v->fuel_identifier ?? $v->plate_number ?? $v->engine_number ?? $v->chassis_number ?? 'Vehicle #'.$v->vehicle_id,
            ]);

        return response()->json($vehicles);
    }
    /**
     * Show the withdrawal slip form and list.
     */
    public function index(Request $request)
    {
        $user = $request->user();

        if ($user->hasRole('driver')) {
            $myVehicleIds = DriverVehicleAssignment::where('user_id', $user->user_id)
                ->pluck('vehicle_id')
                ->toArray();

            $managedAssets = Vehicle::whereIn('vehicle_id', $myVehicleIds)
                ->orderBy('plate_number')
                ->get();
        } elseif ($user->hasRole('department_head')) {
            $managedAssets = Vehicle::where('department', $user->department)
                ->orderBy('plate_number')
                ->get();
        } else {
            $managedAssets = $user->managedFuelAssets()
                ->get()
                ->sortBy(fn ($v) => $v->fuel_identifier)
                ->values();
        }

        // Auto-generate next slip number
        $lastSlip = FuelWithdrawalSlip::whereNotNull('slip_number')
            ->orderByDesc('fuel_withdrawal_slip_id')
            ->first();

        $nextSlipNumber = 1;
        if ($lastSlip && is_numeric($lastSlip->slip_number)) {
            $nextSlipNumber = (int) $lastSlip->slip_number + 1;
        }

        // Dropdown options
        $savedChargedTo = FuelWithdrawalSlip::whereNotNull('charged_to')
            ->distinct()->pluck('charged_to')->filter()->unique()->values()->toArray();
        $savedDrivers = FuelWithdrawalSlip::whereNotNull('driver_name')
            ->distinct()->pluck('driver_name')->filter()->unique()->values()->toArray();
        $savedUnits = FuelWithdrawalSlip::whereNotNull('unit')
            ->distinct()->pluck('unit')->filter()->unique()->values()->toArray();
        $savedParticulars = FuelWithdrawalSlip::whereNotNull('particulars')
            ->distinct()->pluck('particulars')->filter()->unique()->values()->toArray();

        $chargedToOptions   = collect(array_merge(['M.O'], $savedChargedTo))->unique()->sort()->values()->toArray();
        $unitOptions        = collect(array_merge(['LITERS'], $savedUnits))->unique()->sort()->values()->toArray();
        $particularsOptions = collect(array_merge(['XCS'], $savedParticulars))->unique()->sort()->values()->toArray();
        $driverOptions      = collect($savedDrivers)->unique()->sort()->values()->toArray();

        $search = $request->input('ws_search', '');
        $sort   = $request->input('ws_sort', 'latest');

        $query = FuelWithdrawalSlip::query()->standalone()->active()->with(['fuelRecord', 'creator', 'departmentHead', 'createdBy']);

        if ($user->hasRole('driver')) {
            $query->where('user_id', $user->user_id);
        } elseif ($user->hasRole('department_head')) {
            $deptUserIds = User::where('department', $user->department)->pluck('user_id')->toArray();
            $query->whereIn('user_id', $deptUserIds);
        }

        if (filled($search)) {
            $query->where(function ($q) use ($search) {
                $q->where('driver_name',  'like', "%{$search}%")
                  ->orWhere('plate_number', 'like', "%{$search}%")
                  ->orWhere('slip_number',  'like', "%{$search}%");
            });
        }

        match ($sort) {
            'oldest'      => $query->oldest(),
            'slip_number' => $query->orderBy('slip_number'),
            'driver'      => $query->orderBy('driver_name'),
            default       => $query->latest(),
        };

        $recentSlips = $query->paginate(20)->withQueryString();

        // Drivers list for the "New Slip" modal (non-driver roles only)
        $selectableDrivers = collect();
        $selectableDepartmentHeads = collect();
        if ($user->hasRole('department_head')) {
            $selectableDrivers = User::where('role', 'driver')
                ->where('department', $user->department)
                ->where('is_active', true)
                ->orderBy('name')
                ->get(['user_id', 'name', 'department']);
        } elseif ($user->hasAnyRole(['admin', 'fuel_staff'])) {
            $selectableDrivers = User::where('role', 'driver')
                ->where('is_active', true)
                ->orderBy('name')
                ->get(['user_id', 'name', 'department']);
        }

        $selectableDepartmentHeads = User::query()
            ->where('is_active', true)
            ->where(function ($query): void {
                $query->where('role', 'department_head')
                    ->orWhere('secondary_role', 'department_head');
            })
            ->when(
                $user->hasAnyRole(['driver', 'department_head']),
                fn ($query) => $query->where('department', $user->department),
            )
            ->orderBy('department')->orderBy('name')
            ->get(['user_id', 'name', 'department']);

        $departmentHeadMap = $selectableDepartmentHeads
            ->groupBy('department')
            ->map(fn ($heads) => $heads->map(fn (User $head) => [
                'user_id' => $head->user_id,
                'name' => $head->name,
                'department' => $head->department,
            ])->values()->all());
        $driverDepartmentMap = $selectableDrivers->pluck('department', 'user_id');

        return view('fuel.withdrawal-slip.index', [
            'managedAssets'       => $managedAssets,
            'nextSlipNumber'      => str_pad($nextSlipNumber, 4, '0', STR_PAD_LEFT),
            'chargedToOptions'    => $chargedToOptions,
            'driverOptions'       => $driverOptions,
            'unitOptions'         => $unitOptions,
            'particularsOptions'  => $particularsOptions,
            'recentSlips'         => $recentSlips,
            'staffName'           => $user->name,
            'today'               => now()->format('Y-m-d'),
            'wsSearch'            => $search,
            'wsSort'              => $sort,
            'selectableDrivers'   => $selectableDrivers,
            'selectableDepartmentHeads' => $selectableDepartmentHeads,
            'departmentHeadMap'   => $departmentHeadMap,
            'driverDepartmentMap' => $driverDepartmentMap,
        ]);
    }

    /**
     * Save a withdrawal slip.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'slip_number' => ['nullable', 'string', 'max:50'],
            'date'        => ['required', 'date'],
            'charged_to'  => ['required', 'string', 'max:255'],
            'driver_name' => ['required', 'string', 'max:255'],
            'plate_number'=> ['required', 'string', 'max:255'],
            'approved_by' => ['nullable', 'string', 'max:255'],
            'quantity'    => ['required', 'numeric', 'min:0.01'],
            'unit'        => ['required', 'string', 'max:100'],
            'particulars' => ['required', 'string', 'max:255'],
            'purpose'     => ['nullable', 'string', 'max:1000'],
            'driver_id'   => ['nullable', 'integer', 'exists:users,user_id'],
            'department_head_id' => ['nullable', 'integer', 'exists:users,user_id'],
        ]);

        $user = $request->user();
        $targetDriver = $user->hasRole('driver') ? $user : null;

        if (! $user->hasRole('driver')) {
            $targetDriver = User::where('user_id', $validated['driver_id'] ?? null)
                ->where('role', 'driver')->where('is_active', true)->first();

            if (! $targetDriver) {
                return back()->withInput()->withErrors(['driver_id' => 'Please select an active driver.']);
            }

            if ($user->hasRole('department_head') && $targetDriver->department !== $user->department) {
                throw ValidationException::withMessages([
                    'driver_id' => 'Select a driver from your own department.',
                ]);
            }
        }

        $validated['driver_name'] = $targetDriver->name;
        $creatorRole = $user->currentRole();
        $headIsLocked = in_array($creatorRole, ['driver', 'department_head'], true);
        $selectedHead = $this->resolveDepartmentHead(
            $targetDriver->department,
            null,
            $validated['department_head_id'] ?? null,
            ! $headIsLocked && $user->hasAnyRole(['admin', 'fuel_staff']),
        );

        if ($user->hasAnyRole(['admin', 'fuel_staff'])) {
            $assignedVehicleIds = DriverVehicleAssignment::where('user_id', $targetDriver->user_id)
                ->pluck('vehicle_id');
            $plateIsAssigned = Vehicle::whereIn('vehicle_id', $assignedVehicleIds)
                ->get()->contains(fn (Vehicle $vehicle) => $vehicle->fuel_identifier === $validated['plate_number']);

            if (! $plateIsAssigned) {
                return back()->withInput()->withErrors(['plate_number' => 'Select a vehicle assigned to the selected driver.']);
            }
        }

        if ($user->hasRole('driver')) {
            $status = 'pending_dept_head';
        } elseif ($user->hasRole('department_head')) {
            $status = 'pending_staff';
        } else {
            $status = 'approved';
        }

        $slip = FuelWithdrawalSlip::create([
            ...$validated,
            'issued_by' => $user->name,
            'user_id'   => $targetDriver?->user_id ?? $user->user_id,
            'dept_head_id' => $selectedHead?->user_id,
            'created_by' => $user->user_id,
            'created_by_role' => $creatorRole,
            'status'    => $status,
        ]);

        $this->logFuelActivity(
            'withdrawal_slip_create',
            "Created withdrawal slip #{$slip->slip_number}"
        );

        // Notify Department Head if filed by Driver
        if ($status === 'pending_dept_head') {
            $deptHeads = User::where('role', 'department_head')
                ->where('department', $user->department)
                ->get();

            foreach ($deptHeads as $head) {
                Notification::create([
                    'user_id' => $head->user_id,
                    'title'   => 'New Withdrawal Slip Pending Approval',
                    'message' => "Driver {$user->name} requested withdrawal slip #{$slip->slip_number} for {$slip->plate_number}. Requires your approval.",
                    'sent_at' => now(),
                ]);
            }

            $message = 'Withdrawal slip submitted to your Department Head for approval.';
        } elseif ($status === 'pending_staff') {
            $fuelStaffs = User::where('role', 'fuel_staff')->get();
            foreach ($fuelStaffs as $fs) {
                Notification::create([
                    'user_id' => $fs->user_id,
                    'title'   => 'Withdrawal Slip Approved by Department Head',
                    'message' => "Withdrawal slip #{$slip->slip_number} for {$slip->plate_number} requires fuel staff approval.",
                    'sent_at' => now(),
                ]);
            }

            // Also notify the driver (found by driver_name) if slip was created by someone else
            $targetDriver = User::where('role', 'driver')
                ->where('name', $validated['driver_name'])
                ->first();

            if ($targetDriver && (int) $targetDriver->user_id !== (int) $user->user_id) {
                $creatorRoleLabel = match ($user->role) {
                    'admin' => 'Administrator',
                    'department_head' => 'Department Head',
                    'staff1', 'fuel_staff' => 'Fuel Staff',
                    'staff2' => 'Maintenance Staff',
                    default => ucfirst(str_replace('_', ' ', $user->role)),
                };
                $rawSlipNo = $slip->slip_number ?: sprintf('%04d', $slip->fuel_withdrawal_slip_id);
                $slipNo = str_starts_with($rawSlipNo, '#') ? $rawSlipNo : ('#' . $rawSlipNo);
                $qtyStr = number_format((float) $slip->quantity, 2);

                Notification::create([
                    'user_id'     => $targetDriver->user_id,
                    'vehicle_id'  => null,
                    'title'       => 'Withdrawal Slip Created for You',
                    'message'     => "A withdrawal slip {$slipNo} ({$qtyStr} {$slip->unit}) was created for you by {$user->name} ({$creatorRoleLabel}).",
                    'expiry_type' => 'withdrawal_slip_created',
                    'is_read'     => false,
                    'sent_at'     => now(),
                ]);
            }

            $message = 'Withdrawal slip submitted to Fuel Staff for approval.';
        } else {
            // Approved immediately (admin / fuel_staff)
            // Notify driver if slip is filed on their behalf by someone else
            $targetDriver = User::where('role', 'driver')
                ->where('name', $validated['driver_name'])
                ->first();

            if ($targetDriver && (int) $targetDriver->user_id !== (int) $user->user_id) {
                $creatorRoleLabel = match ($user->role) {
                    'admin' => 'Administrator',
                    'department_head' => 'Department Head',
                    'staff1', 'fuel_staff' => 'Fuel Staff',
                    'staff2' => 'Maintenance Staff',
                    default => ucfirst(str_replace('_', ' ', $user->role)),
                };
                $rawSlipNo = $slip->slip_number ?: sprintf('%04d', $slip->fuel_withdrawal_slip_id);
                $slipNo = str_starts_with($rawSlipNo, '#') ? $rawSlipNo : ('#' . $rawSlipNo);
                $qtyStr = number_format((float) $slip->quantity, 2);

                Notification::create([
                    'user_id'     => $targetDriver->user_id,
                    'vehicle_id'  => null,
                    'title'       => 'Withdrawal Slip Created for You',
                    'message'     => "A withdrawal slip {$slipNo} ({$qtyStr} {$slip->unit}) was created for you by {$user->name} ({$creatorRoleLabel}).",
                    'expiry_type' => 'withdrawal_slip_created',
                    'is_read'     => false,
                    'sent_at'     => now(),
                ]);
            }

            if ($selectedHead) {
                $rawSlipNo = $slip->slip_number ?: sprintf('%04d', $slip->fuel_withdrawal_slip_id);
                $slipNo = str_starts_with($rawSlipNo, '#') ? $rawSlipNo : ('#' . $rawSlipNo);
                Notification::create([
                    'user_id'     => $selectedHead->user_id,
                    'title'       => 'Withdrawal Slip Created on Your Behalf',
                    'message'     => "Fuel Staff {$user->name} created withdrawal slip {$slipNo} for Driver {$targetDriver->name} and vehicle {$slip->plate_number} on your behalf.",
                    'expiry_type' => 'withdrawal_slip_created',
                    'is_read'     => false,
                    'sent_at'     => now(),
                ]);
            }

            $message = 'Withdrawal slip created and approved.';
        }

        if ($request->has('print') && $slip->isApproved()) {
            return redirect()->route('fuel.withdrawal-slip.print', $slip->fuel_withdrawal_slip_id)
                ->with('success', 'Withdrawal slip saved. Ready to print.');
        }

        return redirect()->route('fuel.withdrawal-slip.index')->with('success', $message);
    }

    /**
     * Department Head approves a withdrawal slip.
     */
    public function deptHeadApprove(Request $request, FuelWithdrawalSlip $withdrawalSlip)
    {
        $user = $request->user();

        if (! $user->hasAnyRole(['department_head', 'admin'])) {
            abort(403, 'Unauthorized action.');
        }

        if (! $user->hasRole('admin')) {
            $this->ensureCanAccessWithdrawalSlip($request, $withdrawalSlip);
            abort_unless(
                $withdrawalSlip->isPendingDeptHead(),
                422,
                'This withdrawal slip is not awaiting department head approval.'
            );

            // Phase 4: Self-approval prevention. A dual-role user acting as
            // Department Head must not approve a slip they filed themselves.
            if ((int) $withdrawalSlip->user_id === (int) $user->user_id) {
                abort(403, 'You cannot approve a withdrawal slip that you created yourself.');
            }
        }

        $withdrawalSlip->update([
            'status'                => 'pending_staff',
            'dept_head_id'          => $user->user_id,
            'dept_head_approved_at' => now(),
            'resubmitted_at'        => null,
        ]);

        // Notify Fuel Staff
        $fuelStaffs = User::whereIn('role', ['fuel_staff', 'admin'])->get();
        foreach ($fuelStaffs as $fs) {
            Notification::create([
                'user_id' => $fs->user_id,
                'title'   => 'Withdrawal Slip Approved by Department Head',
                'message' => "Withdrawal slip #{$withdrawalSlip->slip_number} for {$withdrawalSlip->plate_number} was approved by Department Head {$user->name}. Awaiting Fuel Staff approval.",
                'sent_at' => now(),
            ]);
        }

        // Notify Driver
        if ($withdrawalSlip->user_id) {
            Notification::create([
                'user_id' => $withdrawalSlip->user_id,
                'title'   => 'Withdrawal Slip Approved by Department Head',
                'message' => "Your withdrawal slip #{$withdrawalSlip->slip_number} was approved by your department head and forwarded to Fuel Staff.",
                'sent_at' => now(),
            ]);
        }

        $slipNumber = $withdrawalSlip->slip_number ?? $withdrawalSlip->fuel_withdrawal_slip_id;
        $this->logFuelActivity('withdrawal_slip_dept_approve', "Department Head approved withdrawal slip #{$slipNumber}");

        return back()->with('success', "Withdrawal slip #{$slipNumber} approved and forwarded to Fuel Staff.");
    }

    /**
     * Fuel Staff approves a pending withdrawal slip.
     */
    public function approve(Request $request, FuelWithdrawalSlip $withdrawalSlip)
    {
        $user = $request->user();

        if (! $user->hasAnyRole(['fuel_staff', 'admin'])) {
            abort(403, 'Unauthorized action.');
        }

        abort_unless(
            $withdrawalSlip->isPendingStaff(),
            422,
            'This withdrawal slip is not awaiting fuel staff approval.'
        );

        $withdrawalSlip->update([
            'status'      => 'approved',
            'approved_by' => $user->name,
            'resubmitted_at' => null,
        ]);

        if ($withdrawalSlip->user_id) {
            Notification::create([
                'user_id' => $withdrawalSlip->user_id,
                'title'   => 'Withdrawal Slip Final Approval',
                'message' => "Your withdrawal slip #{$withdrawalSlip->slip_number} has been fully approved by Fuel Staff.",
                'sent_at' => now(),
            ]);
        }

        $slipNumber = $withdrawalSlip->slip_number ?? $withdrawalSlip->fuel_withdrawal_slip_id;
        $this->logFuelActivity('withdrawal_slip_approve', "Approved withdrawal slip #{$slipNumber}");

        return redirect()->route('fuel.withdrawal-slip.index')
            ->with('success', "Withdrawal slip #{$slipNumber} has been approved.");
    }

    /**
     * Decline a withdrawal slip with required feedback.
     */
    public function decline(Request $request, FuelWithdrawalSlip $withdrawalSlip)
    {
        $user = $request->user();

        if (! $user->hasAnyRole(['department_head', 'fuel_staff', 'admin'])) {
            abort(403, 'Unauthorized action.');
        }

        $validated = $request->validate([
            'feedback' => ['required', 'string', 'max:1000'],
        ]);

        DB::transaction(function () use ($request, $user, $validated, $withdrawalSlip): void {
            $lockedSlip = FuelWithdrawalSlip::query()
                ->whereKey($withdrawalSlip->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if ($user->hasRole('department_head')) {
                $this->ensureCanAccessWithdrawalSlip($request, $lockedSlip);
                abort_unless(
                    $lockedSlip->isPendingDeptHead(),
                    422,
                    'This withdrawal slip cannot be declined at this stage.'
                );
            } else {
                abort_unless(
                    $lockedSlip->isPendingStaff(),
                    422,
                    'This withdrawal slip cannot be declined at this stage.'
                );
            }

            $lockedSlip->update([
                'status' => 'declined',
                'feedback' => $validated['feedback'],
                'declined_by' => $user->user_id,
                'declined_by_role' => $user->currentRole(),
                'declined_at' => now(),
                'resubmitted_at' => null,
            ]);
        });

        $withdrawalSlip->refresh();

        if ($withdrawalSlip->user_id) {
            Notification::create([
                'user_id' => $withdrawalSlip->user_id,
                'fuel_withdrawal_slip_id' => $withdrawalSlip->fuel_withdrawal_slip_id,
                'expiry_type' => 'fuel_declined',
                'title'   => 'Withdrawal Slip Declined',
                'message' => "Your withdrawal slip #{$withdrawalSlip->slip_number} was declined by {$user->name}. Feedback: {$validated['feedback']}",
                'sent_at' => now(),
            ]);
        }

        $slipNumber = $withdrawalSlip->slip_number ?? $withdrawalSlip->fuel_withdrawal_slip_id;
        $this->logFuelActivity('withdrawal_slip_decline', "Declined withdrawal slip #{$slipNumber}");

        return back()->with('success', "Withdrawal slip #{$slipNumber} declined with feedback provided.");
    }

    /**
     * Edit form / data for a withdrawal slip.
     */
    public function edit(Request $request, FuelWithdrawalSlip $withdrawalSlip)
    {
        $this->ensureCanAccessWithdrawalSlip($request, $withdrawalSlip);

        if ($withdrawalSlip->isApproved() || $withdrawalSlip->status === 'approved') {
            abort(403, 'Approved withdrawal slips cannot be edited.');
        }

        if ($withdrawalSlip->isDeclined()) {
            $this->ensureCanResubmitDeclinedSlip($request, $withdrawalSlip);
        }

        return view('fuel.withdrawal-slip.edit', [
            'slip' => $withdrawalSlip,
        ]);
    }

    /**
     * Update withdrawal slip details.
     */
    public function update(Request $request, FuelWithdrawalSlip $withdrawalSlip)
    {
        $this->ensureCanAccessWithdrawalSlip($request, $withdrawalSlip);

        if ($withdrawalSlip->isApproved() || $withdrawalSlip->status === 'approved') {
            if ($request->wantsJson() || $request->ajax()) {
                return response()->json(['message' => 'Approved withdrawal slips cannot be edited.'], 403);
            }
            abort(403, 'Approved withdrawal slips cannot be edited.');
        }

        if ($withdrawalSlip->isDeclined()) {
            $this->ensureCanResubmitDeclinedSlip($request, $withdrawalSlip);
        }

        $validated = $request->validate([
            'slip_number' => ['nullable', 'string', 'max:50'],
            'date'        => ['required', 'date'],
            'charged_to'  => ['required', 'string', 'max:255'],
            'driver_name' => ['required', 'string', 'max:255'],
            'plate_number'=> ['required', 'string', 'max:255'],
            'approved_by' => ['nullable', 'string', 'max:255'],
            'quantity'    => ['required', 'numeric', 'min:0.01'],
            'unit'        => ['required', 'string', 'max:100'],
            'particulars' => ['required', 'string', 'max:255'],
            'purpose'     => ['nullable', 'string', 'max:1000'],
            'driver_id'   => ['nullable', 'integer', 'exists:users,user_id'],
            'department_head_id' => ['nullable', 'integer', 'exists:users,user_id'],
            'resubmit_declined' => ['sometimes', 'boolean'],
        ]);

        $requestedDeclinedResubmission = $request->boolean('resubmit_declined');

        DB::transaction(function () use ($withdrawalSlip, $validated, $request, $requestedDeclinedResubmission): void {
            $lockedSlip = FuelWithdrawalSlip::query()
                ->whereKey($withdrawalSlip->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedSlip->isApproved()) {
                abort(403, 'Approved withdrawal slips cannot be edited.');
            }

            $user = $request->user();
            $isDeclinedResubmission = $lockedSlip->isDeclined();

            if (($requestedDeclinedResubmission || $withdrawalSlip->isDeclined()) && ! $isDeclinedResubmission) {
                throw ValidationException::withMessages([
                    'status' => 'This declined withdrawal slip has already been resubmitted.',
                ]);
            }

            if ($isDeclinedResubmission) {
                $this->ensureCanResubmitDeclinedSlip($request, $lockedSlip);
            }

            $targetDriver = $lockedSlip->creator;

            if ($isDeclinedResubmission || $user->hasRole('driver')) {
                $targetDriver = $lockedSlip->creator;
            } elseif ($validated['driver_id'] ?? null) {
                $targetDriver = User::query()
                    ->whereKey($validated['driver_id'])
                    ->where('role', 'driver')
                    ->where('is_active', true)
                    ->first();

                if (! $targetDriver) {
                    throw ValidationException::withMessages(['driver_id' => 'Select an active driver.']);
                }

                if ($user->hasRole('department_head') && $targetDriver->department !== $user->department) {
                    throw ValidationException::withMessages(['driver_id' => 'Select a driver from your own department.']);
                }
            }

            if (! $targetDriver) {
                throw ValidationException::withMessages(['driver_id' => 'The request owner could not be determined.']);
            }

            $viewerMayChooseHead = ! $lockedSlip->isDepartmentHeadLocked()
                && $user->hasAnyRole(['admin', 'fuel_staff']);
            $selectedHead = $this->resolveDepartmentHead(
                $targetDriver->department,
                $lockedSlip->dept_head_id,
                $validated['department_head_id'] ?? null,
                $viewerMayChooseHead,
            );

            $original = $lockedSlip->getOriginal();
            $updateData = collect($validated)->except(['driver_id', 'department_head_id', 'resubmit_declined'])->all();
            $updateData['user_id'] = $targetDriver->user_id;
            $updateData['driver_name'] = $targetDriver->name;
            $updateData['dept_head_id'] = $selectedHead->user_id;

            if ($isDeclinedResubmission) {
                $updateData['slip_number'] = $lockedSlip->slip_number;
                $updateData['status'] = $user->hasRole('department_head')
                    ? 'pending_staff'
                    : 'pending_dept_head';
                $updateData['resubmitted_at'] = now();
                $updateData['revision_count'] = $lockedSlip->revision_count + 1;
                $updateData['approved_by'] = null;

                if ($user->hasRole('department_head')) {
                    $updateData['dept_head_id'] = $user->user_id;
                    $updateData['dept_head_approved_at'] = now();
                } else {
                    $updateData['dept_head_approved_at'] = null;
                }
            }

            $lockedSlip->update($updateData);
            $lockedSlip->unsetRelation('creator');
            app(RequestEditedNotificationService::class)->notifyFuel($lockedSlip, $request->user(), $original);
        });

        $withdrawalSlip->refresh();

        $slipNumber = $withdrawalSlip->slip_number ?? $withdrawalSlip->fuel_withdrawal_slip_id;
        $this->logFuelActivity('withdrawal_slip_update', "Updated withdrawal slip #{$slipNumber}");

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => "Withdrawal slip #{$slipNumber} updated.",
                'slip'    => $withdrawalSlip->fresh(),
            ]);
        }

        return redirect()->route('fuel.withdrawal-slip.index')->with('success', "Withdrawal slip #{$slipNumber} updated.");
    }

    private function ensureCanResubmitDeclinedSlip(Request $request, FuelWithdrawalSlip $slip): void
    {
        $user = $request->user();

        if (! $user->hasAnyRole(['driver', 'department_head'])) {
            abort(403, 'Only the owning driver or their department head may edit a declined withdrawal slip.');
        }

        $this->ensureCanAccessWithdrawalSlip($request, $slip);
    }

    private function resolveDepartmentHead(
        ?string $department,
        ?int $savedHeadId,
        ?int $submittedHeadId,
        bool $mayChoose,
    ): User {
        if (! $department) {
            throw ValidationException::withMessages([
                'department_head_id' => 'The selected driver does not have a department.',
            ]);
        }

        $headQuery = User::query()
            ->where('department', $department)
            ->where(function ($query): void {
                $query->where('role', 'department_head')
                    ->orWhere('secondary_role', 'department_head');
            });

        if ($mayChoose && $submittedHeadId) {
            $submitted = (clone $headQuery)
                ->where('is_active', true)
                ->whereKey($submittedHeadId)
                ->first();

            if (! $submitted) {
                throw ValidationException::withMessages([
                    'department_head_id' => 'The selected department head does not belong to the request department.',
                ]);
            }

            return $submitted;
        }

        if ($savedHeadId) {
            $saved = (clone $headQuery)->whereKey($savedHeadId)->first();
            if ($saved) {
                return $saved;
            }
        }

        $firstActive = (clone $headQuery)
            ->where('is_active', true)
            ->orderBy('name')
            ->first();

        if (! $firstActive) {
            throw ValidationException::withMessages([
                'department_head_id' => "No department head is assigned to {$department}.",
            ]);
        }

        return $firstActive;
    }

    public function review(Request $request, FuelWithdrawalSlip $withdrawalSlip)
    {
        $this->ensureCanAccessWithdrawalSlip($request, $withdrawalSlip);

        return view('fuel.withdrawal-slip.review', [
            'slip' => $withdrawalSlip->load(['creator', 'departmentHead']),
        ]);
    }

    public function print(Request $request, FuelWithdrawalSlip $withdrawalSlip)
    {
        $this->ensureCanAccessWithdrawalSlip($request, $withdrawalSlip);

        return view('fuel.withdrawal-slip.print', [
            'slip' => $withdrawalSlip,
        ]);
    }

    public function destroy(Request $request, FuelWithdrawalSlip $withdrawalSlip)
    {
        $this->ensureCanAccessWithdrawalSlip($request, $withdrawalSlip);

        if ($withdrawalSlip->isUsedInRecord()) {
            return redirect()->route('fuel.withdrawal-slip.index')
                ->with('error', 'Cannot delete a slip that has already been used in a fuel record.');
        }

        $slipNumber = $withdrawalSlip->slip_number ?? $withdrawalSlip->fuel_withdrawal_slip_id;
        $withdrawalSlip->delete();

        $this->logFuelActivity('withdrawal_slip_delete', "Deleted withdrawal slip #{$slipNumber}");

        return redirect()->route('fuel.withdrawal-slip.index')
            ->with('success', "Withdrawal slip #{$slipNumber} has been deleted.");
    }

    public function archive(Request $request, FuelWithdrawalSlip $withdrawalSlip)
    {
        $this->ensureCanAccessWithdrawalSlip($request, $withdrawalSlip);

        $withdrawalSlip->update(['is_archived' => true]);

        $slipNumber = $withdrawalSlip->slip_number ?? $withdrawalSlip->fuel_withdrawal_slip_id;
        $this->logFuelActivity('withdrawal_slip_archive', "Archived withdrawal slip #{$slipNumber}");

        return redirect()->back()
            ->with('success', "Withdrawal slip #{$slipNumber} has been archived.");
    }

    public function archived(Request $request)
    {
        $search = $request->input('ws_search', '');
        $sort   = $request->input('ws_sort', 'latest');

        $query = FuelWithdrawalSlip::query()->standalone()->archived()->with(['fuelRecord', 'creator']);

        $user = $request->user();
        if ($user->hasRole('driver')) {
            $query->where('user_id', $user->user_id);
        } elseif ($user->hasRole('department_head')) {
            $deptUserIds = User::where('department', $user->department)->pluck('user_id')->toArray();
            $query->whereIn('user_id', $deptUserIds);
        }

        if (filled($search)) {
            $query->where(function ($q) use ($search) {
                $q->where('driver_name',  'like', "%{$search}%")
                  ->orWhere('plate_number', 'like', "%{$search}%")
                  ->orWhere('slip_number',  'like', "%{$search}%");
            });
        }

        match ($sort) {
            'oldest'      => $query->oldest(),
            'slip_number' => $query->orderBy('slip_number'),
            'driver'      => $query->orderBy('driver_name'),
            default       => $query->latest(),
        };

        $archivedSlips = $query->paginate(20)->withQueryString();

        return view('fuel.withdrawal-slip.archived', [
            'archivedSlips' => $archivedSlips,
            'wsSearch'      => $search,
            'wsSort'        => $sort,
        ]);
    }

    public function approved(Request $request)
    {
        $search = $request->input('ws_search', '');
        $sort   = $request->input('ws_sort', 'latest');

        $query = FuelWithdrawalSlip::query()->standalone()->active()->where('status', 'approved')->with(['fuelRecord', 'creator']);

        $user = $request->user();
        if ($user->hasRole('driver')) {
            $query->where('user_id', $user->user_id);
        } elseif ($user->hasRole('department_head')) {
            $deptUserIds = User::where('department', $user->department)->pluck('user_id')->toArray();
            $query->whereIn('user_id', $deptUserIds);
        }

        if (filled($search)) {
            $query->where(function ($q) use ($search) {
                $q->where('driver_name',  'like', "%{$search}%")
                  ->orWhere('plate_number', 'like', "%{$search}%")
                  ->orWhere('slip_number',  'like', "%{$search}%");
            });
        }

        match ($sort) {
            'oldest'      => $query->oldest(),
            'slip_number' => $query->orderBy('slip_number'),
            'driver'      => $query->orderBy('driver_name'),
            default       => $query->latest(),
        };

        $approvedSlips = $query->paginate(20)->withQueryString();

        return view('fuel.withdrawal-slip.approved', [
            'approvedSlips' => $approvedSlips,
            'wsSearch'      => $search,
            'wsSort'        => $sort,
        ]);
    }
}
