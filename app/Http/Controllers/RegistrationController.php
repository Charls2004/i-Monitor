<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Expense;
use App\Models\Registration;
use App\Models\Vehicle;
use App\Services\VehicleDocumentService;
use Illuminate\Http\Request;

class RegistrationController extends Controller
{
    private const REGISTRATION_DOCUMENTS = [
        'registration_document' => 'registration_document',
    ];

    public function __construct(private VehicleDocumentService $vehicleDocuments)
    {
    }

    public function index(Request $request)
    {
        $search = $request->input('search');
        $sort = $request->input('sort', 'plate_number');

        $vehiclesQuery = Vehicle::query()
            ->where('vehicle_type', '!=', 'floater')
            ->with(['documents', 'latestRegistration']);

        if ($search) {
            $vehiclesQuery->where(function ($q) use ($search) {
                $q->where('plate_number', 'like', "%{$search}%")
                    ->orWhere('vehicle_id', $search);
            });
        }

        if ($sort === 'expiry_date') {
            $vehicles = $vehiclesQuery->get()->sortBy(fn($v) => optional($v->latestRegistration)->expiry_date);
        } elseif ($sort === 'registration_number' || $sort === 'or_number' || $sort === 'cr_number') {
            $vehicles = $vehiclesQuery->get()->sortBy(fn($v) => optional($v->latestRegistration)->or_number);
        } else {
            $vehicles = $vehiclesQuery->orderBy('plate_number')->get();
        }

        return view('registrations.index', [
            'vehicles' => $vehicles,
            'search' => $search ?? '',
            'sort' => $sort,
        ]);
    }

    public function edit(Registration $registration)
    {
        $registration->load(['vehicle.documents']);

        return view('registrations.edit', compact('registration'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'vehicle_id' => ['required', 'exists:vehicles,vehicle_id'],
            'registration_number' => ['required', 'string', 'max:255'],
            'issue_date' => ['required', 'date'],
            'expiry_date' => ['required', 'date', 'after:issue_date'],
            'amount' => ['required', 'numeric', 'min:0'],
            'registration_document' => ['nullable', 'file', 'mimes:jpg,jpeg,png,gif,webp,pdf', 'max:5120'],
        ]);

        $vehicle = Vehicle::findOrFail($validated['vehicle_id']);
        if ($vehicle->vehicle_type === 'floater') {
            return back()->withErrors(['Floaters do not require registration.']);
        }

        $registration = Registration::create([
            'vehicle_id' => $validated['vehicle_id'],
            'or_number' => $validated['registration_number'],
            'cr_number' => $validated['registration_number'],
            'issue_date' => $validated['issue_date'],
            'expiry_date' => $validated['expiry_date'],
            'amount' => $validated['amount'],
        ]);

        // Upload registration document as both or_document and cr_document
        if ($request->hasFile('registration_document')) {
            $file = $request->file('registration_document');
            $this->vehicleDocuments->upload($vehicle->vehicle_id, 'or_document', $file);
            // Store same path for CR
            $path = $vehicle->documents->where('document_type', 'or_document')->sortByDesc('document_id')->first()?->file_path;
            if ($path) {
                \App\Models\Document::create([
                    'vehicle_id' => $vehicle->vehicle_id,
                    'document_type' => 'cr_document',
                    'file_path' => $path,
                ]);
            }
        }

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

        return back()->with('success', 'Registration and documents saved.');
    }

    public function update(Request $request, Registration $registration)
    {
        $validated = $request->validate([
            'registration_number' => ['required', 'string', 'max:255'],
            'issue_date' => ['required', 'date'],
            'expiry_date' => ['required', 'date', 'after:issue_date'],
            'amount' => ['required', 'numeric', 'min:0'],
            'registration_document' => ['nullable', 'file', 'mimes:jpg,jpeg,png,gif,webp,pdf', 'max:5120'],
        ]);

        $registration->update([
            'or_number' => $validated['registration_number'],
            'cr_number' => $validated['registration_number'],
            'issue_date' => $validated['issue_date'],
            'expiry_date' => $validated['expiry_date'],
            'amount' => $validated['amount'],
        ]);

        // Upload registration document as both or_document and cr_document
        if ($request->hasFile('registration_document')) {
            $file = $request->file('registration_document');
            $this->vehicleDocuments->upload($registration->vehicle_id, 'or_document', $file);
            $path = \App\Models\Document::where('vehicle_id', $registration->vehicle_id)
                ->where('document_type', 'or_document')
                ->orderByDesc('document_id')
                ->first()?->file_path;
            if ($path) {
                $existing = \App\Models\Document::where('vehicle_id', $registration->vehicle_id)
                    ->where('document_type', 'cr_document')
                    ->first();
                if ($existing) {
                    \Illuminate\Support\Facades\Storage::disk('public')->delete($existing->file_path);
                    $existing->delete();
                }
                \App\Models\Document::create([
                    'vehicle_id' => $registration->vehicle_id,
                    'document_type' => 'cr_document',
                    'file_path' => $path,
                ]);
            }
        }

        return back()->with('success', 'Registration updated.');
    }

    public function destroy(Registration $registration)
    {
        $registration->delete();

        return back()->with('success', 'Registration deleted.');
    }
}
