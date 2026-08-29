<?php

namespace App\Http\Controllers;

use App\Models\DriverVehicleAssignment;
use App\Models\FuelWithdrawalSlip;
use App\Models\Vehicle;
use Illuminate\Http\Request;

class WithdrawalSlipController extends FuelController
{
    /**
     * Show the withdrawal slip form.
     */
    public function index(Request $request)
    {
        $user = $request->user();

        // For drivers: only show vehicles they have personally added/assigned to themselves.
        // For fuel_staff: show only their managed assets.
        if ($user->hasRole('driver')) {
            $myVehicleIds = DriverVehicleAssignment::where('user_id', $user->user_id)
                ->pluck('vehicle_id')
                ->toArray();

            $managedAssets = Vehicle::whereIn('vehicle_id', $myVehicleIds)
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

        // Get all saved options for dropdowns (from previous slips)
        $savedChargedTo = FuelWithdrawalSlip::whereNotNull('charged_to')
            ->distinct()->pluck('charged_to')->filter()->unique()->values()->toArray();
        $savedDrivers = FuelWithdrawalSlip::whereNotNull('driver_name')
            ->distinct()->pluck('driver_name')->filter()->unique()->values()->toArray();
        $savedUnits = FuelWithdrawalSlip::whereNotNull('unit')
            ->distinct()->pluck('unit')->filter()->unique()->values()->toArray();
        $savedParticulars = FuelWithdrawalSlip::whereNotNull('particulars')
            ->distinct()->pluck('particulars')->filter()->unique()->values()->toArray();

        // Merge defaults into saved lists
        $chargedToOptions = collect(array_merge(['M.O'], $savedChargedTo))->unique()->sort()->values()->toArray();
        $unitOptions      = collect(array_merge(['LITERS'], $savedUnits))->unique()->sort()->values()->toArray();
        $particularsOptions = collect(array_merge(['XCS'], $savedParticulars))->unique()->sort()->values()->toArray();
        $driverOptions    = collect($savedDrivers)->unique()->sort()->values()->toArray();

        $search = $request->input('ws_search', '');
        $sort   = $request->input('ws_sort', 'latest');

        $query = FuelWithdrawalSlip::query()->standalone()->active()->with('fuelRecord');

        if ($user->hasRole('driver')) {
            $query->where('user_id', $user->user_id);
        } elseif ($user->hasRole('fuel_staff')) {
            $query->where('status', 'pending');
            $query->where(function($q) {
                $q->whereHas('creator', function ($q2) {
                    $q2->where('role', 'driver');
                })->orWhereNull('user_id');
            });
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

        $isFuelStaff = $request->user()->hasRole('fuel_staff');

        $slip = FuelWithdrawalSlip::create([
            ...$validated,
            'issued_by' => $request->user()->name,
            'user_id'   => $request->user()->user_id,
            'status'    => $isFuelStaff ? 'approved' : 'pending',
        ]);

        $this->logFuelActivity(
            'withdrawal_slip_create',
            "Created withdrawal slip #{$slip->slip_number}"
        );

        if ($request->has('print') && $slip->isApproved()) {
            return redirect()->route('fuel.withdrawal-slip.print', $slip->fuel_withdrawal_slip_id)
                ->with('success', 'Withdrawal slip saved. Ready to print.');
        }

        $message = $slip->isPending() 
            ? 'Withdrawal slip requested successfully. Awaiting approval.' 
            : 'Withdrawal slip saved successfully.';

        return redirect()->route('fuel.withdrawal-slip.index')
            ->with('success', $message);
    }

    /**
     * Show a slip for review by Fuel Staff before approval.
     */
    public function review(Request $request, FuelWithdrawalSlip $withdrawalSlip)
    {
        return view('fuel.withdrawal-slip.review', [
            'slip' => $withdrawalSlip->load('creator'),
        ]);
    }

    /**
     * Approve a pending withdrawal slip.
     */
    public function approve(Request $request, FuelWithdrawalSlip $withdrawalSlip)
    {
        if (!$withdrawalSlip->isPending()) {
            return redirect()->route('fuel.withdrawal-slip.index')
                ->with('error', 'This slip has already been approved.');
        }

        $withdrawalSlip->update([
            'status' => 'approved',
            'approved_by' => $request->user()->name,
        ]);

        $slipNumber = $withdrawalSlip->slip_number ?? $withdrawalSlip->fuel_withdrawal_slip_id;
        $this->logFuelActivity(
            'withdrawal_slip_approve',
            "Approved withdrawal slip #{$slipNumber}"
        );

        return redirect()->route('fuel.withdrawal-slip.index')
            ->with('success', "Withdrawal slip #{$slipNumber} has been approved.");
    }

    /**
     * Show a saved slip for printing.
     */
    public function print(Request $request, FuelWithdrawalSlip $withdrawalSlip)
    {
        return view('fuel.withdrawal-slip.print', [
            'slip' => $withdrawalSlip,
        ]);
    }

    /**
     * Delete a withdrawal slip (only if not yet used in a fuel record).
     */
    public function destroy(Request $request, FuelWithdrawalSlip $withdrawalSlip)
    {
        if ($withdrawalSlip->isUsedInRecord()) {
            return redirect()->route('fuel.withdrawal-slip.index')
                ->with('error', 'Cannot delete a slip that has already been used in a fuel record.');
        }

        $slipNumber = $withdrawalSlip->slip_number ?? $withdrawalSlip->fuel_withdrawal_slip_id;

        $withdrawalSlip->delete();

        $this->logFuelActivity(
            'withdrawal_slip_delete',
            "Deleted withdrawal slip #{$slipNumber}"
        );

        return redirect()->route('fuel.withdrawal-slip.index')
            ->with('success', "Withdrawal slip #{$slipNumber} has been deleted.");
    }

    /**
     * Archive a withdrawal slip.
     */
    public function archive(Request $request, FuelWithdrawalSlip $withdrawalSlip)
    {
        if (!$withdrawalSlip->isUsedInRecord()) {
            return redirect()->back()
                ->with('error', 'Cannot archive a slip that has not been used in a fuel record yet.');
        }

        $withdrawalSlip->update(['is_archived' => true]);

        $slipNumber = $withdrawalSlip->slip_number ?? $withdrawalSlip->fuel_withdrawal_slip_id;
        $this->logFuelActivity(
            'withdrawal_slip_archive',
            "Archived withdrawal slip #{$slipNumber}"
        );

        return redirect()->back()
            ->with('success', "Withdrawal slip #{$slipNumber} has been archived.");
    }

    /**
     * Show archived withdrawal slips.
     */
    public function archived(Request $request)
    {
        $search = $request->input('ws_search', '');
        $sort   = $request->input('ws_sort', 'latest');

        $query = FuelWithdrawalSlip::query()->standalone()->archived()->with('fuelRecord');

        $user = $request->user();
        if ($user->hasRole('driver')) {
            $query->where('user_id', $user->user_id);
        } elseif ($user->hasRole('fuel_staff')) {
            $query->where(function($q) {
                $q->whereHas('creator', function ($q2) {
                    $q2->where('role', 'driver');
                })->orWhereNull('user_id');
            });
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

    /**
     * Show approved withdrawal slips.
     */
    public function approved(Request $request)
    {
        $search = $request->input('ws_search', '');
        $sort   = $request->input('ws_sort', 'latest');

        $query = FuelWithdrawalSlip::query()->standalone()->active()->where('status', 'approved')->with('fuelRecord');

        $user = $request->user();
        if ($user->hasRole('driver')) {
            $query->where('user_id', $user->user_id);
        } elseif ($user->hasRole('fuel_staff')) {
            $query->where(function($q) {
                $q->whereHas('creator', function ($q2) {
                    $q2->where('role', 'driver');
                })->orWhereNull('user_id');
            });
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
