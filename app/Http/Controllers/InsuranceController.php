<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Expense;
use App\Models\Insurance;
use App\Models\Vehicle;
use Illuminate\Http\Request;

class InsuranceController extends Controller
{
    public function index(Request $request)
    {
        $query = Insurance::with('vehicle')->latest();
        if ($search = $request->input('search')) {
            $query->whereHas('vehicle', function($q) use ($search) {
                $q->where('plate_number', 'like', "%{$search}%")
                  ->orWhere('id', $search);
            });
        }

        return view('insurances.index', [
            'insurances' => $query->get(),
            'vehicles' => Vehicle::orderBy('plate_number')->get(),
            'search' => $search ?? '',
        ]);
    }

    public function edit(Insurance $insurance)
    {
        return view('insurances.edit', compact('insurance'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'vehicle_id' => ['required', 'exists:vehicles,id'],
            'provider' => ['required', 'string', 'max:255'],
            'policy_number' => ['required', 'string', 'max:255'],
            'issue_date' => ['required', 'date'],
            'expiry_date' => ['required', 'date', 'after:issue_date'],
            'amount' => ['required', 'numeric', 'min:0'],
        ]);

        $insurance = Insurance::create($validated);
        Expense::create([
            'vehicle_id' => $insurance->vehicle_id,
            'category' => 'insurance',
            'amount' => $insurance->amount,
            'expense_date' => $insurance->issue_date,
            'remarks' => 'Insurance expense',
        ]);
        ActivityLog::create([
            'user_id' => auth()->id(),
            'action' => 'insurance_create',
            'description' => "Insurance record #{$insurance->id} created.",
        ]);

        return back()->with('success', 'Insurance saved.');
    }

    public function update(Request $request, Insurance $insurance)
    {
        $validated = $request->validate([
            'provider' => ['required', 'string', 'max:255'],
            'policy_number' => ['required', 'string', 'max:255'],
            'issue_date' => ['required', 'date'],
            'expiry_date' => ['required', 'date', 'after:issue_date'],
            'amount' => ['required', 'numeric', 'min:0'],
        ]);

        $insurance->update($validated);
        return back()->with('success', 'Insurance updated.');
    }

    public function destroy(Insurance $insurance)
    {
        $insurance->delete();
        return back()->with('success', 'Insurance deleted.');
    }
}
