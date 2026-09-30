<?php

namespace App\Http\Controllers;

use App\Models\DriverVehicleAssignment;
use App\Models\FuelWithdrawalSlip;
use App\Models\Notification;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Http\Request;

class WithdrawalSlipController extends FuelController
{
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

        $query = FuelWithdrawalSlip::query()->standalone()->active()->with(['fuelRecord', 'creator', 'departmentHead']);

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

        $recentSlips = $query->limit(100)->get();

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
        ]);

        $user = $request->user();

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
            'user_id'   => $user->user_id,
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
            $message = 'Withdrawal slip submitted to Fuel Staff for approval.';
        } else {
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

        if (! in_array($user->role, ['department_head', 'admin'], true)) {
            abort(403, 'Unauthorized action.');
        }

        if (! $user->hasRole('admin')) {
            $this->ensureCanAccessWithdrawalSlip($request, $withdrawalSlip);
            abort_unless(
                $withdrawalSlip->isPendingDeptHead(),
                422,
                'This withdrawal slip is not awaiting department head approval.'
            );
        }

        $withdrawalSlip->update([
            'status'                => 'pending_staff',
            'dept_head_id'          => $user->user_id,
            'dept_head_approved_at' => now(),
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

        if (! in_array($user->role, ['fuel_staff', 'admin'], true)) {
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

        if (! in_array($user->role, ['department_head', 'fuel_staff', 'admin'], true)) {
            abort(403, 'Unauthorized action.');
        }

        if ($user->hasRole('department_head')) {
            $this->ensureCanAccessWithdrawalSlip($request, $withdrawalSlip);
            abort_unless(
                $withdrawalSlip->isPendingDeptHead(),
                422,
                'This withdrawal slip cannot be declined at this stage.'
            );
        } elseif ($user->hasRole('fuel_staff')) {
            abort_unless(
                $withdrawalSlip->isPendingStaff(),
                422,
                'This withdrawal slip cannot be declined at this stage.'
            );
        }

        $validated = $request->validate([
            'feedback' => ['required', 'string', 'max:1000'],
        ]);

        $withdrawalSlip->update([
            'status'   => 'declined',
            'feedback' => $validated['feedback'],
        ]);

        if ($withdrawalSlip->user_id) {
            Notification::create([
                'user_id' => $withdrawalSlip->user_id,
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
        ]);

        $withdrawalSlip->update($validated);

        $slipNumber = $withdrawalSlip->slip_number ?? $withdrawalSlip->fuel_withdrawal_slip_id;
        $this->logFuelActivity('withdrawal_slip_update', "Updated withdrawal slip #{$slipNumber}");

        return redirect()->route('fuel.withdrawal-slip.index')->with('success', "Withdrawal slip #{$slipNumber} updated.");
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

        if (! $withdrawalSlip->isUsedInRecord()) {
            return redirect()->back()
                ->with('error', 'Cannot archive a slip that has not been used in a fuel record yet.');
        }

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

        $archivedSlips = $query->limit(100)->get();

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

        $approvedSlips = $query->limit(100)->get();

        return view('fuel.withdrawal-slip.approved', [
            'approvedSlips' => $approvedSlips,
            'wsSearch'      => $search,
            'wsSort'        => $sort,
        ]);
    }
}
