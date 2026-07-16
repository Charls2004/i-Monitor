<?php

namespace App\Http\Controllers;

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

        // All plates/identifiers from the staff's managed assets
        $managedAssets = $user->managedFuelAssets()
            ->get()
            ->sortBy(fn ($v) => $v->fuel_identifier)
            ->values();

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

        $recentSlips = FuelWithdrawalSlip::latest()->limit(50)->get();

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
            'charged_to'  => ['nullable', 'string', 'max:255'],
            'driver_name' => ['nullable', 'string', 'max:255'],
            'plate_number'=> ['nullable', 'string', 'max:255'],
            'approved_by' => ['nullable', 'string', 'max:255'],
            'quantity'    => ['nullable', 'numeric', 'min:0'],
            'unit'        => ['nullable', 'string', 'max:100'],
            'particulars' => ['nullable', 'string', 'max:255'],
        ]);

        $slip = FuelWithdrawalSlip::create([
            ...$validated,
            'issued_by' => $request->user()->name,
        ]);

        $this->logFuelActivity(
            'withdrawal_slip_create',
            "Created withdrawal slip #{$slip->slip_number}"
        );

        if ($request->has('print')) {
            return redirect()->route('fuel.withdrawal-slip.print', $slip->fuel_withdrawal_slip_id)
                ->with('success', 'Withdrawal slip saved. Ready to print.');
        }

        return redirect()->route('fuel.withdrawal-slip.index')
            ->with('success', 'Withdrawal slip saved successfully.');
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
}
