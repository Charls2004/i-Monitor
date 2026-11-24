<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Expense;
use App\Models\Registration;
use App\Models\Insurance;
use App\Models\Vehicle;
use App\Models\Document;
use App\Services\VehicleDocumentService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Unique;

class VehicleDocumentController extends Controller
{
    private const REGISTRATION_DOCUMENTS = [
        'registration_document' => 'registration_document',
    ];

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
        $type = $request->input('type', 'registration'); // registration or insurance
        $selectedVehicleId = $request->input('vehicle_id');

        if (!in_array($type, ['registration', 'insurance'])) {
            $type = 'registration';
        }

        // Get vehicles for dropdown select lists (exclude machinery — managed by Fuel Staff only)
        $vehicles = Vehicle::with(['latestRegistration', 'latestInsurance'])
            ->where('vehicle_type', '!=', 'machinery')
            ->orderBy('plate_number')
            ->get();

        $merged = collect();

        if ($type === 'registration') {
            // Get latest registration record per vehicle (excluding floaters and machinery)
            $latestRegistrationIds = Registration::selectRaw('MAX(registration_id) as registration_id')
                ->whereHas('vehicle', function ($q) {
                    $q->whereNotIn('vehicle_type', ['floater', 'machinery']);
                })
                ->groupBy('vehicle_id')
                ->pluck('registration_id');

            $registrationsQuery = Registration::with(['vehicle.documents'])
                ->whereIn('registration_id', $latestRegistrationIds)
                ->whereHas('vehicle', function ($q) {
                    $q->whereNotIn('vehicle_type', ['floater', 'machinery']);
                });

            if ($search) {
                $registrationsQuery->where(function ($query) use ($search) {
                    $query->whereHas('vehicle', function ($q) use ($search) {
                        $q->where('plate_number', 'like', "%{$search}%")
                          ->orWhere('specifications', 'like', "%{$search}%")
                          ->orWhere('specific_vehicle_type', 'like', "%{$search}%")
                          ->orWhere('classification_model', 'like', "%{$search}%");
                    })
                    ->orWhere('or_number', 'like', "%{$search}%")
                    ->orWhere('cr_number', 'like', "%{$search}%");
                });
            }

            $merged = $registrationsQuery->get()->map(function ($reg) {
                $reg->doc_type = 'Registration';
                $reg->doc_id = 'registration_' . $reg->registration_id;
                $reg->ref_number = $reg->or_number;
                if ($reg->or_number === $reg->cr_number) {
                    $reg->details = 'OR/CR: ' . $reg->or_number;
                } else {
                    $reg->details = 'OR No: ' . $reg->or_number . ' | CR No: ' . $reg->cr_number;
                }
                return $reg;
            });
        } else {
            // Get latest insurance record per vehicle
            $latestInsuranceIds = Insurance::selectRaw('MAX(insurance_id) as insurance_id')
                ->groupBy('vehicle_id')
                ->pluck('insurance_id');

            $insurancesQuery = Insurance::with(['vehicle.documents'])
                ->whereIn('insurance_id', $latestInsuranceIds)
                ->whereHas('vehicle', function ($q) {
                    $q->where('vehicle_type', '!=', 'machinery');
                });

            if ($search) {
                $insurancesQuery->where(function ($query) use ($search) {
                    $query->whereHas('vehicle', function ($q) use ($search) {
                        $q->where('plate_number', 'like', "%{$search}%")
                          ->orWhere('specifications', 'like', "%{$search}%")
                          ->orWhere('specific_vehicle_type', 'like', "%{$search}%")
                          ->orWhere('classification_model', 'like', "%{$search}%");
                    })
                    ->orWhere('provider', 'like', "%{$search}%")
                    ->orWhere('policy_number', 'like', "%{$search}%");
                });
            }

            $merged = $insurancesQuery->get()->map(function ($ins) {
                $ins->doc_type = 'Insurance';
                $ins->doc_id = 'insurance_' . $ins->insurance_id;
                $ins->ref_number = $ins->policy_number;
                $ins->details = $ins->provider . ' (Policy: ' . $ins->policy_number . ')';
                return $ins;
            });
        }

        // Sorting
        if ($sort === 'expiry_date') {
            $merged = $merged->sortBy(fn($item) => $item->expiry_date);
        } elseif ($sort === 'amount') {
            $merged = $merged->sortByDesc(fn($item) => $item->amount);
        } else {
            // Default sort: plate number
            $merged = $merged->sortBy(fn($item) => $item->vehicle->plate_number ?? '');
        }

        return view('vehicle-documents.index', [
            'documents' => $merged,
            'vehicles' => $vehicles,
            'search' => $search ?? '',
            'sort' => $sort,
            'type' => $type,
            'selectedVehicleId' => $selectedVehicleId,
        ]);
    }

    public function storeRegistration(Request $request)
    {
        $this->normalizeDocumentIdentifiers($request);
        $vehicleId = (int) $request->input('vehicle_id');

        $validated = $request->validate([
            'vehicle_id' => ['required', 'exists:vehicles,vehicle_id'],
            'or_number' => ['required', 'string', 'max:255', $this->uniqueToOtherVehicles('registrations', 'or_number', $vehicleId)],
            'cr_number' => ['required', 'string', 'max:255', $this->uniqueToOtherVehicles('registrations', 'cr_number', $vehicleId)],
            'issue_date' => ['required', 'date'],
            'expiry_date' => ['required', 'date', 'after:issue_date'],
            'amount' => ['sometimes', 'numeric', 'min:0'],
            'or_document' => ['required', 'file', 'mimes:jpg,jpeg,png', 'max:5120'],
            'cr_document' => ['nullable', 'file', 'mimes:jpg,jpeg,png', 'max:5120'],
        ], [
            'or_document.required' => 'The OR (Official Receipt) image is required.',
            'or_document.mimes' => 'The OR image must be a valid image file (JPG, JPEG, or PNG). PDFs are not allowed.',
            'or_document.max' => 'The OR image may not be greater than 5MB.',
            'cr_document.mimes' => 'The CR image must be a valid image file (JPG, JPEG, or PNG). PDFs are not allowed.',
            'cr_document.max' => 'The CR image may not be greater than 5MB.',
            'expiry_date.after' => 'The expiry date must be a date after the issue date.',
            'or_number.unique' => 'This OR number is already assigned to another vehicle.',
            'cr_number.unique' => 'This CR number is already assigned to another vehicle.',
        ]);

        $vehicle = Vehicle::findOrFail($validated['vehicle_id']);
        if ($vehicle->vehicle_type === 'floater' || $vehicle->vehicle_type === 'machinery') {
            return back()->withErrors(['vehicle_id' => 'Floater / heavy equipment vehicles do not require registration and cannot be registered.'])->withInput();
        }

        DB::transaction(function () use ($validated, $vehicle, $request) {
            $registration = Registration::create([
                'vehicle_id' => $validated['vehicle_id'],
                'or_number' => $validated['or_number'],
                'cr_number' => $validated['cr_number'],
                'issue_date' => $validated['issue_date'],
                'expiry_date' => $validated['expiry_date'],
                'amount' => $validated['amount'] ?? 0,
            ]);

            $vehicle->touch();

            if ($request->hasFile('or_document')) {
                $this->vehicleDocuments->upload($vehicle->vehicle_id, 'or_document', $request->file('or_document'));
            }

            if ($request->hasFile('cr_document')) {
                $this->vehicleDocuments->upload($vehicle->vehicle_id, 'cr_document', $request->file('cr_document'));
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
        });

        \Illuminate\Support\Facades\Artisan::call('check:expirations');

        return back()->with('success', 'Registration and documents saved.');
    }

    public function editRegistration(Registration $registration)
    {
        $registration->load(['vehicle.documents']);
        return view('vehicle-documents.edit-registration', compact('registration'));
    }

    public function updateRegistration(Request $request, Registration $registration)
    {
        $this->normalizeDocumentIdentifiers($request);

        $validated = $request->validate([
            'or_number' => ['required', 'string', 'max:255', $this->uniqueToOtherVehicles('registrations', 'or_number', $registration->vehicle_id)],
            'cr_number' => ['required', 'string', 'max:255', $this->uniqueToOtherVehicles('registrations', 'cr_number', $registration->vehicle_id)],
            'issue_date' => ['required', 'date'],
            'expiry_date' => ['required', 'date', 'after:issue_date'],
            'amount' => ['required', 'numeric', 'min:0'],
            'or_document' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
            'cr_document' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
        ], [
            'or_number.unique' => 'This OR number is already assigned to another vehicle.',
            'cr_number.unique' => 'This CR number is already assigned to another vehicle.',
        ]);

        $registration->update([
            'or_number' => $validated['or_number'],
            'cr_number' => $validated['cr_number'],
            'issue_date' => $validated['issue_date'],
            'expiry_date' => $validated['expiry_date'],
            'amount' => $validated['amount'],
        ]);

        if ($request->hasFile('or_document')) {
            $this->vehicleDocuments->upload($registration->vehicle_id, 'or_document', $request->file('or_document'));
        }

        if ($request->hasFile('cr_document')) {
            $this->vehicleDocuments->upload($registration->vehicle_id, 'cr_document', $request->file('cr_document'));
        }

        \Illuminate\Support\Facades\Artisan::call('check:expirations');

        return redirect()->route('vehicle-documents.index')->with('success', 'Registration updated.');
    }

    public function destroyRegistration(Registration $registration)
    {
        $registration->delete();
        return back()->with('success', 'Registration deleted.');
    }

    public function storeInsurance(Request $request)
    {
        $this->normalizeDocumentIdentifiers($request);
        $vehicleId = (int) $request->input('vehicle_id');

        $validated = $request->validate([
            'vehicle_id' => ['required', 'exists:vehicles,vehicle_id'],
            'provider' => ['required', 'string', 'max:255'],
            'policy_number' => ['required', 'string', 'max:255', $this->uniqueToOtherVehicles('insurances', 'policy_number', $vehicleId)],
            'issue_date' => ['required', 'date'],
            'expiry_date' => ['required', 'date', 'after:issue_date'],
            'amount' => ['sometimes', 'numeric', 'min:0'],
            'insurance_document' => ['required', 'file', 'mimes:jpg,jpeg,png', 'max:5120'],
        ], [
            'insurance_document.required' => 'The insurance policy document image is required.',
            'insurance_document.mimes' => 'The insurance document must be a valid image file (JPG, JPEG, or PNG). PDFs are not allowed.',
            'insurance_document.max' => 'The insurance document must not exceed 5MB.',
            'expiry_date.after' => 'The expiry date must be a date after the issue date.',
            'policy_number.unique' => 'This policy number is already assigned to another vehicle.',
        ]);

        $vehicle = Vehicle::findOrFail($validated['vehicle_id']);

        DB::transaction(function () use ($validated, $vehicle, $request) {
            $insurance = Insurance::create([
                'vehicle_id' => $validated['vehicle_id'],
                'provider' => $validated['provider'],
                'policy_number' => $validated['policy_number'],
                'issue_date' => $validated['issue_date'],
                'expiry_date' => $validated['expiry_date'],
                'amount' => $validated['amount'] ?? 0,
            ]);

            $vehicle->touch();

            if ($request->hasFile('insurance_document')) {
                $this->vehicleDocuments->upload($vehicle->vehicle_id, 'insurance_document', $request->file('insurance_document'));
            }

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
                'description' => "Insurance saved for {$vehicle->plate_number} (Policy: {$insurance->policy_number}).",
            ]);
        });

        \Illuminate\Support\Facades\Artisan::call('check:expirations');

        return back()->with('success', 'Insurance and document saved.');
    }

    public function editInsurance(Insurance $insurance)
    {
        $insurance->load(['vehicle.documents']);
        return view('vehicle-documents.edit-insurance', compact('insurance'));
    }

    public function updateInsurance(Request $request, Insurance $insurance)
    {
        $this->normalizeDocumentIdentifiers($request);

        $validated = $request->validate([
            'provider' => ['required', 'string', 'max:255'],
            'policy_number' => ['required', 'string', 'max:255', $this->uniqueToOtherVehicles('insurances', 'policy_number', $insurance->vehicle_id)],
            'issue_date' => ['required', 'date'],
            'expiry_date' => ['required', 'date', 'after:issue_date'],
            'amount' => ['required', 'numeric', 'min:0'],
            'insurance_document' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
        ], [
            'policy_number.unique' => 'This policy number is already assigned to another vehicle.',
        ]);

        $insurance->update(collect($validated)->only([
            'provider', 'policy_number', 'issue_date', 'expiry_date', 'amount',
        ])->all());

        $this->vehicleDocuments->uploadFromRequest($request, $insurance->vehicle_id, self::INSURANCE_DOCUMENTS);

        \Illuminate\Support\Facades\Artisan::call('check:expirations');

        return redirect()->route('vehicle-documents.index')->with('success', 'Insurance updated.');
    }

    public function destroyInsurance(Insurance $insurance)
    {
        $insurance->delete();
        return back()->with('success', 'Insurance deleted.');
    }

    private function normalizeDocumentIdentifiers(Request $request): void
    {
        $identifiers = collect(['or_number', 'cr_number', 'policy_number'])
            ->filter(fn (string $field) => $request->exists($field))
            ->mapWithKeys(function (string $field) use ($request): array {
                $value = preg_replace('/\s+/', ' ', trim((string) $request->input($field)));

                return [$field => $value !== '' ? mb_strtoupper($value) : null];
            })
            ->all();

        $request->merge($identifiers);
    }

    private function uniqueToOtherVehicles(string $table, string $column, int $vehicleId): Unique
    {
        return Rule::unique($table, $column)
            ->where(fn ($query) => $query->where('vehicle_id', '!=', $vehicleId));
    }
}
