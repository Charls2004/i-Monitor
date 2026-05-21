<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Document;
use App\Models\Expense;
use App\Models\Insurance;
use App\Models\Registration;
use App\Models\Vehicle;
use App\Services\VehicleQrService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class VehicleController extends Controller
{
    public function __construct(private VehicleQrService $vehicleQrService)
    {
    }

    public function index(Request $request)
    {
        $query = Vehicle::with(['registrations', 'insurances']);
        
        if ($search = $request->input('search')) {
            $query->where('plate_number', 'like', "%{$search}%")
                  ->orWhere('id', $search);
        }

        $sort = $request->input('sort', 'latest');
        $vehicles = match($sort) {
            'plate_number' => $query->orderBy('plate_number')->get(),
            'vehicle_type' => $query->orderBy('vehicle_type')->get(),
            'assigned_to' => $query->orderBy('assigned_to')->get(),
            default => $query->latest()->get()
        };

        if ($sort === 'registration') {
            $vehicles = $vehicles->sortByDesc(fn($v) => optional($v->registrations->last())->expiry_date);
        } elseif ($sort === 'insurance') {
            $vehicles = $vehicles->sortByDesc(fn($v) => optional($v->insurances->last())->expiry_date);
        }

        $vehicles->each(fn (Vehicle $vehicle) => $this->vehicleQrService->ensureFor($vehicle));

        return view('vehicles.index', [
            'vehicles' => $vehicles,
            'search' => $search,
            'sort' => $sort,
        ]);
    }

    public function edit(Vehicle $vehicle)
    {
        return view('vehicles.edit', compact('vehicle'));
    }

    public function scanner()
    {
        return view('scanner.index');
    }

    public function store(Request $request)
    {
        if ($request->filled('registration_expiry_date') && ! $request->filled('registration_issue_date')) {
            $request->merge(['registration_issue_date' => now()->toDateString()]);
        }

        if ($request->filled('insurance_expiry_date') && ! $request->filled('insurance_issue_date')) {
            $request->merge(['insurance_issue_date' => now()->toDateString()]);
        }

        $validated = $request->validate([
            'plate_number' => ['required', 'string', 'max:255', 'unique:vehicles,plate_number'],
            'vehicle_type' => ['required', 'in:motorcycle,four_wheels,floater'],
            'classification_model' => ['required', 'string', 'max:255'],
            'assigned_to' => ['required', 'string', 'max:255'],
            'specifications' => ['nullable', 'string'],
            'status' => ['required', 'in:serviceable,unserviceable'],
            'vehicle_image' => ['nullable', 'image', 'max:2048'],
            'or_document' => ['nullable', 'file', 'max:2048'],
            'cr_document' => ['nullable', 'file', 'max:2048'],
            'lto_document' => ['nullable', 'file', 'max:2048'],
            'insurance_document' => ['nullable', 'file', 'max:2048'],
            'registration_issue_date' => ['nullable', 'date'],
            'registration_expiry_date' => ['nullable', 'date', 'after:registration_issue_date'],
            'insurance_issue_date' => ['nullable', 'date'],
            'insurance_expiry_date' => ['nullable', 'date', 'after:insurance_issue_date'],
        ]);

        if ($request->filled('registration_expiry_date') && $validated['vehicle_type'] === 'floater') {
            return back()
                ->withErrors(['registration_expiry_date' => 'Floaters do not require LTO registration.'])
                ->withInput();
        }

        $vehiclePayload = collect($validated)->only([
            'plate_number',
            'vehicle_type',
            'classification_model',
            'assigned_to',
            'specifications',
            'status',
        ])->all();

        if ($request->hasFile('vehicle_image')) {
            $vehiclePayload['image_path'] = $request->file('vehicle_image')->store('vehicles', 'public');
        }

        $vehicle = Vehicle::create($vehiclePayload);

        $docTypes = ['or_document', 'cr_document', 'lto_document', 'insurance_document'];
        foreach ($docTypes as $docType) {
            if ($request->hasFile($docType)) {
                $path = $request->file($docType)->store('documents', 'public');
                Document::create([
                    'vehicle_id' => $vehicle->id,
                    'document_type' => $docType,
                    'file_path' => $path,
                ]);
            }
        }

        if ($vehicle->vehicle_type !== 'floater' && $request->filled('registration_expiry_date')) {
            $issueDate = $request->input('registration_issue_date', now()->toDateString());
            $registration = Registration::create([
                'vehicle_id' => $vehicle->id,
                'or_number' => 'PENDING',
                'cr_number' => 'PENDING',
                'issue_date' => $issueDate,
                'expiry_date' => $request->input('registration_expiry_date'),
                'amount' => 0,
            ]);
            Expense::create([
                'vehicle_id' => $vehicle->id,
                'category' => 'registration',
                'amount' => $registration->amount,
                'expense_date' => $registration->issue_date,
                'remarks' => 'Registration expense (added with vehicle)',
            ]);
        }

        if ($request->filled('insurance_expiry_date')) {
            $issueDate = $request->input('insurance_issue_date', now()->toDateString());
            $insurance = Insurance::create([
                'vehicle_id' => $vehicle->id,
                'provider' => 'PENDING',
                'policy_number' => 'PENDING',
                'issue_date' => $issueDate,
                'expiry_date' => $request->input('insurance_expiry_date'),
                'amount' => 0,
            ]);
            Expense::create([
                'vehicle_id' => $vehicle->id,
                'category' => 'insurance',
                'amount' => $insurance->amount,
                'expense_date' => $insurance->issue_date,
                'remarks' => 'Insurance expense (added with vehicle)',
            ]);
        }

        $this->vehicleQrService->generateFor($vehicle);

        ActivityLog::create([
            'user_id' => auth()->id(),
            'action' => 'vehicle_create',
            'description' => "Vehicle {$vehicle->plate_number} created.",
        ]);

        return back()->with('success', 'Vehicle added successfully.');
    }

    public function show(Vehicle $vehicle)
    {
        $vehicle->load(['registrations', 'insurances', 'maintenances.parts', 'documents']);
        $this->vehicleQrService->ensureFor($vehicle);
        if (auth()->check()) {
            return view('vehicles.show', compact('vehicle'));
        }

        return view('vehicles.public-profile', compact('vehicle'));
    }

    public function downloadQr(Vehicle $vehicle)
    {
        $this->vehicleQrService->ensureFor($vehicle);

        if (! $vehicle->qr_code_path || ! Storage::disk('public')->exists($vehicle->qr_code_path)) {
            abort(404);
        }

        $filename = preg_replace('/[^A-Za-z0-9_-]+/', '-', $vehicle->plate_number).'-qr.png';

        return Storage::disk('public')->download($vehicle->qr_code_path, $filename);
    }

    public function update(Request $request, Vehicle $vehicle)
    {
        $validated = $request->validate([
            'plate_number' => ['required', 'string', 'max:255', 'unique:vehicles,plate_number,'.$vehicle->id],
            'vehicle_type' => ['required', 'in:motorcycle,four_wheels,floater'],
            'classification_model' => ['required', 'string', 'max:255'],
            'assigned_to' => ['required', 'string', 'max:255'],
            'specifications' => ['nullable', 'string'],
            'status' => ['required', 'in:serviceable,unserviceable'],
            'vehicle_image' => ['nullable', 'image', 'max:2048'],
            'or_document' => ['nullable', 'file', 'max:2048'],
            'cr_document' => ['nullable', 'file', 'max:2048'],
            'lto_document' => ['nullable', 'file', 'max:2048'],
            'insurance_document' => ['nullable', 'file', 'max:2048'],
        ]);

        $updatePayload = collect($validated)->only([
            'plate_number',
            'vehicle_type',
            'classification_model',
            'assigned_to',
            'specifications',
            'status',
        ])->all();

        if ($request->hasFile('vehicle_image')) {
            if ($vehicle->image_path) {
                Storage::disk('public')->delete($vehicle->image_path);
            }
            $updatePayload['image_path'] = $request->file('vehicle_image')->store('vehicles', 'public');
        }

        $vehicle->update($updatePayload);
        
        $docTypes = ['or_document', 'cr_document', 'lto_document', 'insurance_document'];
        foreach ($docTypes as $docType) {
            if ($request->hasFile($docType)) {
                $path = $request->file($docType)->store('documents', 'public');
                // You could optionally delete the old document here if needed
                Document::create([
                    'vehicle_id' => $vehicle->id,
                    'document_type' => $docType,
                    'file_path' => $path,
                ]);
            }
        }

        $this->vehicleQrService->generateFor($vehicle);

        ActivityLog::create([
            'user_id' => auth()->id(),
            'action' => 'vehicle_update',
            'description' => "Vehicle {$vehicle->plate_number} updated.",
        ]);

        return back()->with('success', 'Vehicle updated successfully.');
    }

    public function markUnserviceable(Vehicle $vehicle)
    {
        if ($vehicle->status === 'unserviceable') {
            return back()->with('success', "{$vehicle->plate_number} is already marked unserviceable.");
        }

        $vehicle->update(['status' => 'unserviceable']);

        ActivityLog::create([
            'user_id' => auth()->id(),
            'action' => 'vehicle_status_change',
            'description' => "Vehicle {$vehicle->plate_number} marked unserviceable.",
        ]);

        return back()->with('success', "{$vehicle->plate_number} marked as unserviceable.");
    }

    public function markServiceable(Vehicle $vehicle)
    {
        if ($vehicle->status === 'serviceable') {
            return back()->with('success', "{$vehicle->plate_number} is already marked serviceable.");
        }

        $vehicle->update(['status' => 'serviceable']);

        ActivityLog::create([
            'user_id' => auth()->id(),
            'action' => 'vehicle_status_change',
            'description' => "Vehicle {$vehicle->plate_number} marked serviceable.",
        ]);

        return back()->with('success', "{$vehicle->plate_number} marked as serviceable.");
    }

    public function destroy(Vehicle $vehicle)
    {
        if ($vehicle->qr_code_path) {
            Storage::disk('public')->delete($vehicle->qr_code_path);
        }

        $plate = $vehicle->plate_number;
        $vehicle->delete();

        ActivityLog::create([
            'user_id' => auth()->id(),
            'action' => 'vehicle_delete',
            'description' => "Vehicle {$plate} deleted.",
        ]);

        return back()->with('success', 'Vehicle deleted.');
    }

}
