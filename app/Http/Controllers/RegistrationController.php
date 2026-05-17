<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Expense;
use App\Models\Registration;
use App\Models\Vehicle;
use Illuminate\Http\Request;

class RegistrationController extends Controller
{
    public function index(Request $request)
    {
        $query = Registration::with('vehicle')->latest();
        if ($search = $request->input('search')) {
            $query->whereHas('vehicle', function($q) use ($search) {
                $q->where('plate_number', 'like', "%{$search}%")
                  ->orWhere('id', $search);
            });
        }

        return view('registrations.index', [
            'registrations' => $query->get(),
            'vehicles' => Vehicle::where('vehicle_type', '!=', 'floater')->orderBy('plate_number')->get(),
            'search' => $search ?? '',
        ]);
    }

    public function edit(Registration $registration)
    {
        return view('registrations.edit', compact('registration'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'vehicle_id' => ['required', 'exists:vehicles,id'],
            'or_number' => ['required', 'string', 'max:255'],
            'cr_number' => ['required', 'string', 'max:255'],
            'issue_date' => ['required', 'date'],
            'expiry_date' => ['required', 'date', 'after:issue_date'],
            'amount' => ['required', 'numeric', 'min:0'],
        ]);

        $vehicle = Vehicle::findOrFail($validated['vehicle_id']);
        if ($vehicle->vehicle_type === 'floater') {
            return back()->withErrors(['Floaters do not require registration.']);
        }

        $registration = Registration::create($validated);
        Expense::create([
            'vehicle_id' => $registration->vehicle_id,
            'category' => 'registration',
            'amount' => $registration->amount,
            'expense_date' => $registration->issue_date,
            'remarks' => 'Registration expense',
        ]);
        ActivityLog::create([
            'user_id' => auth()->id(),
            'action' => 'registration_create',
            'description' => "Registration saved for {$vehicle->plate_number}.",
        ]);

        return back()->with('success', 'Registration saved.');
    }

    public function update(Request $request, Registration $registration)
    {
        $validated = $request->validate([
            'or_number' => ['required', 'string', 'max:255'],
            'cr_number' => ['required', 'string', 'max:255'],
            'issue_date' => ['required', 'date'],
            'expiry_date' => ['required', 'date', 'after:issue_date'],
            'amount' => ['required', 'numeric', 'min:0'],
        ]);

        $registration->update($validated);

        return back()->with('success', 'Registration updated.');
    }

    public function destroy(Registration $registration)
    {
        $registration->delete();
        return back()->with('success', 'Registration deleted.');
    }
}
