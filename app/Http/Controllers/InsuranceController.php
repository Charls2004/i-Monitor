<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Expense;
use App\Models\Insurance;
use App\Models\Vehicle;
use App\Services\VehicleDocumentService;
use Illuminate\Http\Request;

class InsuranceController extends Controller
{
    private const INSURANCE_DOCUMENTS = [
        'insurance_document' => 'insurance_document',
    ];

    public function __construct(private VehicleDocumentService $vehicleDocuments)
    {
    }

    public function index(Request $request)
    {
        $search = $request->input('search');
        $sort = $request->input('sort', 'plate_number');

        $vehiclesQuery = Vehicle::query()
            ->with(['documents', 'latestInsurance']);

        if ($search) {
            $vehiclesQuery->where(function ($q) use ($search) {
                $q->where('plate_number', 'like', "%{$search}%")
                    ->orWhere('vehicle_id', $search);
            });
        }

        if ($sort === 'expiry_date') {
            $vehicles = $vehiclesQuery->get()->sortBy(fn($v) => optional($v->latestInsurance)->expiry_date);
        } elseif ($sort === 'provider') {
            $vehicles = $vehiclesQuery->get()->sortBy(fn($v) => optional($v->latestInsurance)->provider);
        } elseif ($sort === 'policy_number') {
            $vehicles = $vehiclesQuery->get()->sortBy(fn($v) => optional($v->latestInsurance)->policy_number);
        } else {
            $vehicles = $vehiclesQuery->orderBy('plate_number')->get();
        }

        return view('insurances.index', [
            'vehicles' => $vehicles,
            'search' => $search ?? '',
            'sort' => $sort,
        ]);
    }

    public function edit(Insurance $insurance)
    {
        $insurance->load(['vehicle.documents']);

        return view('insurances.edit', compact('insurance'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'vehicle_id' => ['required', 'exists:vehicles,vehicle_id'],
            'provider' => ['required', 'string', 'max:255'],
            'policy_number' => ['required', 'string', 'max:255'],
            'issue_date' => ['required', 'date'],
            'expiry_date' => ['required', 'date', 'after:issue_date'],
            'amount' => ['required', 'numeric', 'min:0'],
            'insurance_document' => ['nullable', 'file', 'mimes:jpg,jpeg,png,gif,webp,pdf', 'max:5120'],
        ]);

        $insurance = Insurance::create(collect($validated)->only([
            'vehicle_id', 'provider', 'policy_number', 'issue_date', 'expiry_date', 'amount',
        ])->all());

        $this->vehicleDocuments->uploadFromRequest($request, $insurance->vehicle_id, self::INSURANCE_DOCUMENTS);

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
            'description' => "Insurance record #{$insurance->insurance_id} created.",
        ]);

        return back()->with('success', 'Insurance and document saved.');
    }

    public function update(Request $request, Insurance $insurance)
    {
        $validated = $request->validate([
            'provider' => ['required', 'string', 'max:255'],
            'policy_number' => ['required', 'string', 'max:255'],
            'issue_date' => ['required', 'date'],
            'expiry_date' => ['required', 'date', 'after:issue_date'],
            'amount' => ['required', 'numeric', 'min:0'],
            'insurance_document' => ['nullable', 'file', 'mimes:jpg,jpeg,png,gif,webp,pdf', 'max:5120'],
        ]);

        $insurance->update(collect($validated)->only([
            'provider', 'policy_number', 'issue_date', 'expiry_date', 'amount',
        ])->all());

        $this->vehicleDocuments->uploadFromRequest($request, $insurance->vehicle_id, self::INSURANCE_DOCUMENTS);

        return back()->with('success', 'Insurance updated.');
    }

    public function destroy(Insurance $insurance)
    {
        $insurance->delete();

        return back()->with('success', 'Insurance deleted.');
    }
}
