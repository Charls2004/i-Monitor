<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Document;
use App\Models\FuelWithdrawalSlip;
use App\Models\Insurance;
use App\Models\Registration;
use App\Models\Vehicle;
use App\Models\VehicleFormOption;
use App\Services\VehicleQrService;
use App\Services\VehicleRegistrationCompleteness;
use App\Services\DepartmentOptionDirectory;
use App\Services\VehicleFileNumberSuggester;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class VehicleController extends Controller
{
    public function __construct(private VehicleQrService $vehicleQrService)
    {
    }

    public function index(Request $request)
    {
        $query = Vehicle::with(['registrations', 'insurances', 'latestRegistration', 'latestInsurance', 'documents'])
            ->withExists(['openRepairs as has_open_repair'])
            ->where('status', 'serviceable')
            ->where('vehicle_type', '!=', 'machinery'); // Machinery is managed exclusively by Fuel Staff
        
        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('file_no', 'like', "%{$search}%")
                  ->orWhere('plate_number', 'like', "%{$search}%")
                  ->orWhere('vehicle_type', 'like', "%{$search}%")
                  ->orWhere('specific_vehicle_type', 'like', "%{$search}%")
                  ->orWhere('classification_model', 'like', "%{$search}%")
                  ->orWhere('assigned_to', 'like', "%{$search}%")
                  ->orWhere('engine_number', 'like', "%{$search}%")
                  ->orWhere('chassis_number', 'like', "%{$search}%")
                  ->orWhere('remarks', 'like', "%{$search}%")
                  ->orWhere('color', 'like', "%{$search}%")
                  ->orWhere('vehicle_id', $search)
                  ->orWhereHas('latestInsurance', function ($iq) use ($search) {
                      $iq->where('provider', 'like', "%{$search}%")
                         ->orWhere('policy_number', 'like', "%{$search}%");
                  });
            });
        }

        $sort = $request->input('sort', 'latest');
        $vehicleTypeFilter = $request->input('vehicle_type_filter');
        $documentStatusFilter = $request->input('document_status');

        // Apply vehicle type filter universally across all sort modes
        if ($vehicleTypeFilter) {
            $query->where('vehicle_type', $vehicleTypeFilter);
        }

        if ($documentStatusFilter === 'expired_registration') {
            $query->where('vehicle_type', '!=', 'floater')
                ->whereHas('latestRegistration', fn (Builder $registrationQuery) =>
                    $registrationQuery->whereDate('expiry_date', '<', today())
                );
        } elseif ($documentStatusFilter === 'expired_insurance') {
            $query->whereHas('latestInsurance', fn (Builder $insuranceQuery) =>
                $insuranceQuery->whereDate('expiry_date', '<', today())
            );
        }

        $incompleteOnly = $request->boolean('incomplete_only');
        if ($incompleteOnly) {
            $ids = (clone $query)->get()->filter(fn (Vehicle $vehicle) => ! VehicleRegistrationCompleteness::assess($vehicle)['is_complete'])->modelKeys();
            $query->whereKey($ids);
        }

        $vehicleCategories = [
            'motorcycle' => 'Motorcycle',
            'four_wheels' => 'Four-Wheel',
            'floater' => 'Floater / Heavy Equipment',
        ];
        $category = $request->input('category', 'all');
        if (! is_string($category) || ! array_key_exists($category, $vehicleCategories)) {
            $category = 'all';
        }

        // Count the current filters before applying the selected category.
        $categoryCounts = (clone $query)->reorder()->select('vehicle_type')
            ->selectRaw('COUNT(*) as category_count')->groupBy('vehicle_type')
            ->pluck('category_count', 'vehicle_type')->map(fn ($count) => (int) $count)->all();
        $categoryCounts['all'] = array_sum($categoryCounts);

        if ($category !== 'all') {
            $query->where('vehicle_type', $category);
        }

        $this->applyVehicleSort($query, $sort);
        $vehicles = $query->paginate(10)->withQueryString();

        $vehicles->each(fn (Vehicle $vehicle) => $this->vehicleQrService->ensureFor($vehicle));

        return view('vehicles.index', [
            'vehicles' => $vehicles,
            'activeVehicles' => $vehicles,
            'archivedVehicles' => collect(),
            'search' => $search,
            'sort' => $sort,
            'vehicleTypeFilter' => $vehicleTypeFilter,
            'category' => $category,
            'categoryCounts' => $categoryCounts,
            'vehicleCategories' => $vehicleCategories,
            'documentStatusFilter' => $documentStatusFilter,
            'incompleteOnly' => $incompleteOnly,
            'vehicleFormOptions' => $this->getVehicleFormOptions(),
            'vehicleCompletenessChecks' => \App\Services\VehicleRegistrationCompleteness::checkDefinitions(),
            'vehicleCompletenessFloaterExcluded' => \App\Services\VehicleRegistrationCompleteness::FLOATER_EXCLUDED_KEYS,
        ]);
    }

    public function archived(Request $request)
    {
        $query = Vehicle::with(['registrations', 'insurances', 'latestRegistration', 'latestInsurance', 'documents'])
            ->withExists(['openRepairs as has_open_repair'])
            ->with('latestStatusHistory')
            ->where('status', 'unserviceable')
            ->where('vehicle_type', '!=', 'machinery'); // Machinery is Fuel Staff only
        
        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('file_no', 'like', "%{$search}%")
                  ->orWhere('plate_number', 'like', "%{$search}%")
                  ->orWhere('vehicle_type', 'like', "%{$search}%")
                  ->orWhere('specific_vehicle_type', 'like', "%{$search}%")
                  ->orWhere('classification_model', 'like', "%{$search}%")
                  ->orWhere('assigned_to', 'like', "%{$search}%")
                  ->orWhere('engine_number', 'like', "%{$search}%")
                  ->orWhere('chassis_number', 'like', "%{$search}%")
                  ->orWhere('remarks', 'like', "%{$search}%")
                  ->orWhere('color', 'like', "%{$search}%")
                  ->orWhere('vehicle_id', $search)
                  ->orWhereHas('latestInsurance', function ($iq) use ($search) {
                      $iq->where('provider', 'like', "%{$search}%")
                         ->orWhere('policy_number', 'like', "%{$search}%");
                  });
            });
        }

        $sort = $request->input('sort', 'latest');
        $vehicleTypeFilter = $request->input('vehicle_type_filter');

        // Apply vehicle type filter universally across all sort modes
        if ($vehicleTypeFilter) {
            $query->where('vehicle_type', $vehicleTypeFilter);
        }

        $incompleteOnly = $request->boolean('incomplete_only');
        if ($incompleteOnly) {
            $ids = (clone $query)->get()->filter(fn (Vehicle $vehicle) => ! VehicleRegistrationCompleteness::assess($vehicle)['is_complete'])->modelKeys();
            $query->whereKey($ids);
        }

        $this->applyVehicleSort($query, $sort);
        $vehicles = $query->paginate(20)->withQueryString();

        $vehicles->each(fn (Vehicle $vehicle) => $this->vehicleQrService->ensureFor($vehicle));

        return view('vehicles.archived', [
            'vehicles' => $vehicles,
            'archivedVehicles' => $vehicles,
            'search' => $search,
            'sort' => $sort,
            'vehicleTypeFilter' => $vehicleTypeFilter,
            'incompleteOnly' => $incompleteOnly,
            'vehicleCompletenessChecks' => \App\Services\VehicleRegistrationCompleteness::checkDefinitions(),
            'vehicleCompletenessFloaterExcluded' => \App\Services\VehicleRegistrationCompleteness::FLOATER_EXCLUDED_KEYS,
        ]);
    }

    public function fileNoSuggestion(VehicleFileNumberSuggester $suggester): \Illuminate\Http\JsonResponse
    {
        $lastFileNo = $suggester->latestFileNo();

        return response()->json([
            'last_file_no' => $lastFileNo,
            'suggested_file_no' => $lastFileNo === null ? null : $suggester->nextAvailableAfter($lastFileNo),
        ])->header('Cache-Control', 'private, no-store');
    }

    public function printAllQrCodes(): \Illuminate\Http\Response
    {
        $disk = Storage::disk('public');
        $qrVehicles = Vehicle::query()
            ->where('vehicle_type', '!=', 'machinery')
            ->orderBy('file_no')
            ->orderBy('vehicle_id')
            ->get()
            ->map(function (Vehicle $vehicle) use ($disk): array {
                $path = $this->vehicleQrService->ensureFor($vehicle);

                return [
                    'identifier' => $vehicle->vehicle_display_identifier,
                    'qr_data' => 'data:image/png;base64,'.base64_encode($disk->get($path)),
                ];
            });

        return response()->view('vehicles.print-all-qr', compact('qrVehicles'))
            ->header('Cache-Control', 'private, no-store');
    }

    public function edit(Vehicle $vehicle)
    {
        return view('vehicles.edit', [
            'vehicle' => $vehicle,
            'vehicleFormOptions' => $this->getVehicleFormOptions(),
            'missingVehicleFields' => collect(VehicleRegistrationCompleteness::assess($vehicle)['missing'])->pluck('key')->all(),
        ]);
    }

    private function applyVehicleSort(Builder $query, string $sort): void
    {
        match ($sort) {
            'file_no' => $query
                ->orderByRaw("LOWER(SUBSTR(file_no, 1, INSTR(file_no, '-'))) ASC")
                ->orderByRaw('LENGTH(file_no) ASC')
                ->orderByRaw('LOWER(file_no) ASC'),
            'plate_number' => $query->orderBy('plate_number'),
            'vehicle_type' => $query->orderBy('vehicle_type'),
            'classification_model' => $query->orderBy('classification_model'),
            'assigned_to' => $query->orderBy('assigned_to'),
            'registration' => $query->orderByDesc(
                Registration::select('expiry_date')
                    ->whereColumn('registrations.vehicle_id', 'vehicles.vehicle_id')
                    ->latest('registration_id')
                    ->limit(1)
            ),
            'insurance' => $query->orderByDesc(
                Insurance::select('expiry_date')
                    ->whereColumn('insurances.vehicle_id', 'vehicles.vehicle_id')
                    ->latest('insurance_id')
                    ->limit(1)
            ),
            default => $query->latest(),
        };

        $query->orderBy('vehicle_id');
    }

    public function scanner()
    {
        return view('scanner.index');
    }

    public function store(Request $request)
    {
        $this->normalizeVehicleFormOptionInputs($request);

        if ($request->filled('registration_expiry_date') && ! $request->filled('registration_issue_date')) {
            $request->merge(['registration_issue_date' => now()->toDateString()]);
        }

        if ($request->filled('insurance_expiry_date') && ! $request->filled('insurance_issue_date')) {
            $request->merge(['insurance_issue_date' => now()->toDateString()]);
        }

        $request->merge([
            'department' => $request->input('assigned_to'),
        ]);

        $isFloater = $request->input('vehicle_type') === 'floater';

        if ($isFloater) {
            $plateFallback = $request->input('chassis_number') ?: $request->input('engine_number');
            if ($plateFallback) {
                $request->merge(['plate_number' => $plateFallback]);
            }
        }

        $validated = $request->validate([
            'file_no' => ['required', 'string', 'max:255', 'unique:vehicles,file_no'],
            'plate_number' => [Rule::requiredIf(! $isFloater), 'nullable', 'string', 'max:255', 'unique:vehicles,plate_number'],
            'vehicle_type' => ['required', 'in:motorcycle,four_wheels,floater'],
            'specific_vehicle_type' => ['required', 'string', 'max:255'],
            'classification_model' => ['required', 'string', 'max:255'],
            'assigned_to' => ['required', 'string', 'max:255'],
            'specifications' => ['nullable', 'string'],
            'engine_number' => ['required', 'string', 'max:255', Rule::unique('vehicles', 'engine_number')],
            'chassis_number' => ['required', 'string', 'max:255', Rule::unique('vehicles', 'chassis_number')],
            'department' => ['nullable', 'string', 'max:255'],
            'color' => ['required', 'string', 'max:255'],
            'status' => ['required', 'in:serviceable,unserviceable'],
            'remarks' => ['nullable', 'string', 'max:255'],
            'vehicle_image' => ['required', 'file', 'mimes:jpg,jpeg,png,gif,webp', 'max:5120'],
            'or_document'   => [Rule::requiredIf(! $isFloater), 'nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
            'cr_document'   => [Rule::requiredIf(! $isFloater), 'nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
            'insurance_document' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
            'insurance_provider' => ['nullable', 'string', 'max:255'],
            'insurance_policy_number' => ['nullable', 'string', 'max:255', Rule::unique('insurances', 'policy_number')],
            'or_number' => [Rule::requiredIf(! $isFloater), 'nullable', 'string', 'max:255', Rule::unique('registrations', 'or_number')],
            'cr_number' => [Rule::requiredIf(! $isFloater), 'nullable', 'string', 'max:255', Rule::unique('registrations', 'cr_number')],
            'registration_issue_date' => [Rule::requiredIf(! $isFloater), 'nullable', 'date'],
            'registration_expiry_date' => [Rule::requiredIf(! $isFloater), 'nullable', 'date', 'after:registration_issue_date'],
            'insurance_issue_date' => ['nullable', 'date'],
            'insurance_expiry_date' => ['nullable', 'date', 'after:insurance_issue_date'],
        ], array_merge($this->vehicleIdentifierValidationMessages(), [
            'file_no.unique' => $this->fileNoDuplicateMessage($request->input('file_no')),
        ]));

        if ($request->filled('registration_expiry_date') && $validated['vehicle_type'] === 'floater') {
            return back()
                ->withErrors(['registration_expiry_date' => 'Floaters do not require LTO registration.'])
                ->withInput();
        }

        $vehiclePayload = collect($validated)->only([
            'file_no',
            'plate_number',
            'vehicle_type',
            'specific_vehicle_type',
            'classification_model',
            'assigned_to',
            'specifications',
            'engine_number',
            'chassis_number',
            'department',
            'color',
            'status',
            'remarks',
        ])->all();

        if ($request->hasFile('vehicle_image')) {
            $vehiclePayload['image_path'] = $request->file('vehicle_image')->store('vehicles', 'public');
        }

        try {
            $vehicle = Vehicle::create($vehiclePayload);
        } catch (QueryException $exception) {
            if (isset($vehiclePayload['image_path'])) {
                Storage::disk('public')->delete($vehiclePayload['image_path']);
            }
            if (is_string($validated['file_no']) && Vehicle::query()->where('file_no', $validated['file_no'])->exists()) {
                throw ValidationException::withMessages([
                    'file_no' => $this->fileNoDuplicateMessage($validated['file_no']),
                ]);
            }
            throw $exception;
        }

        // Handle combined registration documents (saves as both OR and CR)
        if ($request->hasFile('or_document')) {
            $orPath = $request->file('or_document')->store('documents', 'local');
            Document::create([
                'vehicle_id' => $vehicle->vehicle_id,
                'document_type' => 'or_document',
                'file_path' => $orPath,
            ]);
        }
        if ($request->hasFile('cr_document')) {
            $crPath = $request->file('cr_document')->store('documents', 'local');
            Document::create([
                'vehicle_id' => $vehicle->vehicle_id,
                'document_type' => 'cr_document',
                'file_path' => $crPath,
            ]);
        }
        if ($request->hasFile('insurance_document')) {
            $path = $request->file('insurance_document')->store('documents', 'local');
            Document::create([
                'vehicle_id' => $vehicle->vehicle_id,
                'document_type' => 'insurance_document',
                'file_path' => $path,
            ]);
        }

        if ($vehicle->vehicle_type !== 'floater') {
            $issueDate = $request->input('registration_issue_date', now()->toDateString());
            Registration::create([
                'vehicle_id'  => $vehicle->vehicle_id,
                'or_number'   => $request->input('or_number'),
                'cr_number'   => $request->input('cr_number'),
                'issue_date'  => $issueDate,
                'expiry_date' => $request->input('registration_expiry_date'),
                'amount'      => 0,
            ]);
        }

        if ($request->filled('insurance_expiry_date')) {
            $issueDate = $request->input('insurance_issue_date', now()->toDateString());
            Insurance::create([
                'vehicle_id' => $vehicle->vehicle_id,
                'provider' => $request->input('insurance_provider') ?: 'PENDING',
                'policy_number' => $request->input('insurance_policy_number') ?: 'PENDING',
                'issue_date' => $issueDate,
                'expiry_date' => $request->input('insurance_expiry_date'),
                'amount' => 0,
            ]);
        }

        $this->vehicleQrService->generateFor($vehicle);

        \App\Services\VehicleAssignmentService::syncAssignmentsForVehicle($vehicle);

        ActivityLog::create([
            'user_id' => auth()->id(),
            'action' => 'vehicle_create',
            'description' => "Vehicle {$vehicle->plate_number} created.",
        ]);

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => 'Vehicle added successfully.',
                'vehicle_id' => $vehicle->vehicle_id,
            ]);
        }

        return back()->with('success', 'Vehicle added successfully.');
    }

    public function show(Vehicle $vehicle)
    {
        $vehicle->load(['registrations', 'insurances', 'latestRegistration', 'latestInsurance', 'maintenances.parts', 'fuelRecords', 'documents', 'statusHistories.user', 'latestStatusHistory.user']);
        $completeness = auth()->user()->hasAnyRole(['admin', 'staff1']) ? VehicleRegistrationCompleteness::assess($vehicle) : null;
        $this->vehicleQrService->ensureFor($vehicle);

        $maintenanceIds = $vehicle->maintenances->pluck('maintenance_id');
        $profileDocuments = auth()->user()->hasAnyRole(['admin', 'staff1']) ? Document::where(function ($query) use ($vehicle, $maintenanceIds) {
                $query->where('vehicle_id', $vehicle->vehicle_id);
                if ($maintenanceIds->isNotEmpty()) {
                    $query->orWhereIn('maintenance_id', $maintenanceIds);
                }
            })
            ->orderBy('updated_at', 'desc')
            ->orderBy('created_at', 'desc')
            ->orderBy('document_id', 'desc')
            ->get()
            ->groupBy('document_type')
            ->map(fn($group) => $group->first())
            ->sortByDesc(fn($doc) => $doc->updated_at ?? $doc->created_at)
            ->values() : collect();

        $withdrawalSlips = $this->withdrawalSlipsForVehicle($vehicle);

        return view('vehicles.show', compact('vehicle', 'profileDocuments', 'withdrawalSlips', 'completeness'));
    }

    private function withdrawalSlipsForVehicle(Vehicle $vehicle)
    {
        $identifiers = collect([
            $vehicle->plate_number,
            $vehicle->body_number,
            $vehicle->serial_number,
            $vehicle->engine_number,
        ])->filter()->map(fn ($value) => trim((string) $value))->unique()->values();

        if ($identifiers->isEmpty()) {
            return collect();
        }

        return FuelWithdrawalSlip::query()
            ->standalone()
            ->where('status', 'approved')
            ->whereIn('plate_number', $identifiers)
            ->with(['creator', 'homeDepartment', 'requestingDepartment'])
            ->latest('date')
            ->latest('fuel_withdrawal_slip_id')
            ->get();
    }

    public function downloadQr(Request $request, Vehicle $vehicle)
    {
        $format = $request->validate(['format' => ['nullable', 'in:png,jpg,jpeg,pdf']])['format'] ?? 'jpeg';
        $this->vehicleQrService->ensureFor($vehicle);

        if (! $vehicle->qr_code_path || ! Storage::disk('public')->exists($vehicle->qr_code_path)) {
            abort(404);
        }

        $identifier = preg_replace('/[^A-Za-z0-9_-]+/', '-', (string) $vehicle->plate_number);
        $filename = (trim($identifier, '-') ?: 'vehicle-'.$vehicle->vehicle_id).'-qr';
        if ($format === 'png') {
            return Storage::disk('public')->download($vehicle->qr_code_path, $filename.'.png', ['Content-Type' => 'image/png']);
        }

        $png = Storage::disk('public')->get($vehicle->qr_code_path);
        if ($format === 'pdf') {
            return Pdf::loadView('vehicles.qr-pdf', [
                'identifier' => $vehicle->vehicle_display_identifier,
                'qrImage' => base64_encode($png),
            ])->setPaper('a4')->download($filename.'.pdf');
        }

        $source = imagecreatefromstring($png);
        abort_unless($source !== false, 500, 'Unable to read the QR image.');
        $image = imagecreatetruecolor(imagesx($source), imagesy($source));
        $white = imagecolorallocate($image, 255, 255, 255);
        imagefill($image, 0, 0, $white);
        imagecopy($image, $source, 0, 0, 0, 0, imagesx($source), imagesy($source));
        ob_start();
        imagejpeg($image, null, 95);
        $jpeg = ob_get_clean();
        imagedestroy($image);
        imagedestroy($source);

        return response($jpeg, 200, [
            'Content-Type' => 'image/jpeg',
            'Content-Disposition' => 'attachment; filename="'.$filename.'.jpg"',
        ]);
    }

    public function update(Request $request, Vehicle $vehicle)
    {
        $this->normalizeVehicleFormOptionInputs($request);

        $request->merge([
            'department' => $request->input('assigned_to'),
        ]);

        $isFloater = $request->input('vehicle_type') === 'floater';

        if ($isFloater) {
            $plateFallback = $request->input('chassis_number') ?: $request->input('engine_number');
            if ($plateFallback) {
                $request->merge(['plate_number' => $plateFallback]);
            }
        }

        $validated = $request->validate([
            'file_no' => ['required', 'string', 'max:255', 'unique:vehicles,file_no,'.$vehicle->vehicle_id.',vehicle_id'],
            'plate_number' => [Rule::requiredIf(! $isFloater), 'nullable', 'string', 'max:255', 'unique:vehicles,plate_number,'.$vehicle->vehicle_id.',vehicle_id'],
            'vehicle_type' => ['required', 'in:motorcycle,four_wheels,floater'],
            'specific_vehicle_type' => ['required', 'string', 'max:255'],
            'classification_model' => ['required', 'string', 'max:255'],
            'assigned_to' => ['required', 'string', 'max:255'],
            'specifications' => ['nullable', 'string'],
            'engine_number' => ['required', 'string', 'max:255', Rule::unique('vehicles', 'engine_number')->ignore($vehicle->vehicle_id, 'vehicle_id')],
            'chassis_number' => ['required', 'string', 'max:255', Rule::unique('vehicles', 'chassis_number')->ignore($vehicle->vehicle_id, 'vehicle_id')],
            'department' => ['nullable', 'string', 'max:255'],
            'color' => ['required', 'string', 'max:255'],
            'status' => ['required', Rule::in([$vehicle->status])],
            'remarks' => ['nullable', 'string', 'max:255'],
            'vehicle_image' => ['nullable', 'image', 'max:2048'],
            'or_document' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:2048'],
            'cr_document' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:2048'],
            'insurance_document' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:2048'],
            'or_number' => [
                Rule::requiredIf(! $isFloater),
                'nullable',
                'string',
                'max:255',
                Rule::unique('registrations', 'or_number')->where(fn ($query) => $query->where('vehicle_id', '!=', $vehicle->vehicle_id)),
            ],
            'cr_number' => [
                Rule::requiredIf(! $isFloater),
                'nullable',
                'string',
                'max:255',
                Rule::unique('registrations', 'cr_number')->where(fn ($query) => $query->where('vehicle_id', '!=', $vehicle->vehicle_id)),
            ],
            'registration_issue_date' => [Rule::requiredIf(! $isFloater), 'nullable', 'date'],
            'registration_expiry_date' => [Rule::requiredIf(! $isFloater), 'nullable', 'date', 'after:registration_issue_date'],
            'insurance_provider' => ['nullable', 'string', 'max:255'],
            'insurance_policy_number' => [
                'nullable',
                'string',
                'max:255',
                Rule::unique('insurances', 'policy_number')->where(fn ($query) => $query->where('vehicle_id', '!=', $vehicle->vehicle_id)),
            ],
            'insurance_issue_date' => ['nullable', 'date'],
            'insurance_expiry_date' => ['nullable', 'date', 'after:insurance_issue_date'],
        ], $this->vehicleIdentifierValidationMessages());

        if ($request->filled('registration_expiry_date') && $validated['vehicle_type'] === 'floater') {
            return back()
                ->withErrors(['registration_expiry_date' => 'Floaters do not require LTO registration.'])
                ->withInput();
        }

        $updatePayload = collect($validated)->only([
            'file_no',
            'plate_number',
            'vehicle_type',
            'specific_vehicle_type',
            'classification_model',
            'assigned_to',
            'specifications',
            'engine_number',
            'chassis_number',
            'department',
            'color',
            'status',
            'remarks',
        ])->all();

        // Only Admin can assign/change vehicle department
        if (! $request->user()->hasRole('admin')) {
            $updatePayload['assigned_to'] = $vehicle->assigned_to;
            $updatePayload['department']  = $vehicle->department;
        }

        if ($request->hasFile('vehicle_image')) {
            if ($vehicle->image_path) {
                Storage::disk('public')->delete($vehicle->image_path);
            }
            $updatePayload['image_path'] = $request->file('vehicle_image')->store('vehicles', 'public');
        }

        $oldAssignedTo = $vehicle->assigned_to;

        $vehicle->update($updatePayload);

        \App\Services\VehicleAssignmentService::syncAssignmentsForVehicle($vehicle, $oldAssignedTo);

        // Handle combined registration documents (saves as both OR and CR)
        if ($request->hasFile('or_document')) {
            $orPath = $request->file('or_document')->store('documents', 'local');
            Document::create([
                'vehicle_id' => $vehicle->vehicle_id,
                'document_type' => 'or_document',
                'file_path' => $orPath,
            ]);
        }
        if ($request->hasFile('cr_document')) {
            $crPath = $request->file('cr_document')->store('documents', 'local');
            Document::create([
                'vehicle_id' => $vehicle->vehicle_id,
                'document_type' => 'cr_document',
                'file_path' => $crPath,
            ]);
        }
        // Handle other documents (insurance, LTO, etc.)
        $otherDocTypes = ['lto_document', 'insurance_document'];
        foreach ($otherDocTypes as $docType) {
            if ($request->hasFile($docType)) {
                $path = $request->file($docType)->store('documents', 'local');
                Document::create([
                    'vehicle_id' => $vehicle->vehicle_id,
                    'document_type' => $docType,
                    'file_path' => $path,
                ]);
            }
        }

        $this->vehicleQrService->generateFor($vehicle);

        if ($vehicle->vehicle_type !== 'floater' && $request->filled('registration_expiry_date')) {
            $reg = $vehicle->latestRegistration ?: new Registration(['vehicle_id' => $vehicle->vehicle_id, 'amount' => 0]);
            $reg->or_number  = $request->input('or_number');
            $reg->cr_number  = $request->input('cr_number');
            $reg->issue_date = $request->input('registration_issue_date', now()->toDateString());
            $reg->expiry_date = $request->input('registration_expiry_date');
            $reg->save();
        }

        if ($request->filled('insurance_expiry_date')) {
            $ins = $vehicle->latestInsurance ?: new Insurance(['vehicle_id' => $vehicle->vehicle_id, 'amount' => 0]);
            $ins->provider = $request->input('insurance_provider') ?: 'PENDING';
            $ins->policy_number = $request->input('insurance_policy_number') ?: 'PENDING';
            $ins->issue_date = $request->input('insurance_issue_date', now()->toDateString());
            $ins->expiry_date = $request->input('insurance_expiry_date');
            $ins->save();
        }

        ActivityLog::create([
            'user_id' => auth()->id(),
            'action' => 'vehicle_update',
            'description' => "Vehicle {$vehicle->plate_number} updated.",
        ]);

        return back()->with('success', 'Vehicle updated successfully.');
    }

    public function markUnserviceable(Request $request, Vehicle $vehicle)
    {
        return $this->changeServiceStatus($request, $vehicle, 'unserviceable');
    }

    /**
     * Notify assigned fuel_staff users that a vehicle has been marked unserviceable
     * and remove it from their managed assets.
     */
    private function notifyAndRemoveFuelStaff(Vehicle $vehicle): void
    {
        $fuelStaffUserIds = \App\Models\FuelStaffAsset::where('vehicle_id', $vehicle->vehicle_id)->pluck('user_id');
        if ($fuelStaffUserIds->isEmpty()) return;

        // Do not remove from fuel staff assignments so fuel staff can still see it in their unserviceable tab
        // \App\Models\FuelStaffAsset::where('vehicle_id', $vehicle->vehicle_id)->delete();

        $markedBy  = auth()->user()->name ?? 'Staff';
        $category  = $vehicle->fuel_service_category ?: 'N/A';
        $title     = 'Managed Asset Unserviceable';

        $message = "Has been marked as <strong>unserviceable</strong> by <strong>{$markedBy}</strong>."
            . ($category !== 'N/A' ? " (Category: <strong>{$category}</strong>)" : '');

        // Mark previous unread unserviceable alerts for this vehicle as read to avoid clutter
        \App\Models\Notification::where('vehicle_id', $vehicle->vehicle_id)
            ->where('expiry_type', 'unserviceable')
            ->where('is_read', false)
            ->update(['is_read' => true]);

        foreach ($fuelStaffUserIds as $userId) {
            \App\Models\Notification::create([
                'user_id'    => $userId,
                'vehicle_id' => $vehicle->vehicle_id,
                'title'      => $title,
                'message'    => $message,
                'expiry_type'=> 'unserviceable',
                'is_read'    => false,
                'sent_at'    => now(),
            ]);
        }
    }

    private function notifyDepartmentHeadUnserviceable(Vehicle $vehicle): void
    {
        if (empty($vehicle->department)) return;

        $deptHeads = \App\Models\User::where('role', 'department_head')
            ->where('department', $vehicle->department)
            ->get();

        if ($deptHeads->isEmpty()) return;

        $markedBy = auth()->user()->name ?? 'Staff';
        $title    = 'Department Vehicle Unserviceable';
        $message  = "Vehicle <strong>{$vehicle->vehicle_display_identifier}</strong> belonging to your department (<strong>{$vehicle->department}</strong>) has been marked as <strong>unserviceable</strong> by <strong>{$markedBy}</strong>.";

        foreach ($deptHeads as $head) {
            \App\Models\Notification::create([
                'user_id'     => $head->user_id,
                'vehicle_id'  => $vehicle->vehicle_id,
                'title'       => $title,
                'message'     => $message,
                'expiry_type' => 'unserviceable',
                'is_read'     => false,
                'sent_at'     => now(),
            ]);
        }
    }

    /**
     * Restore assigned fuel_staff users when a vehicle is marked serviceable again.
     */
    private function notifyAndRestoreFuelStaff(Vehicle $vehicle): void
    {
        // Find users who were previously notified that this vehicle became unserviceable
        $previousStaffIds = \App\Models\Notification::where('vehicle_id', $vehicle->vehicle_id)
            ->where('expiry_type', 'unserviceable')
            ->pluck('user_id')
            ->unique();

        if ($previousStaffIds->isEmpty()) return;

        $markedBy = auth()->user()->name ?? 'Staff';
        $title    = 'Managed Asset Restored';
        $message  = "Has been marked as <strong>serviceable</strong> by <strong>{$markedBy}</strong> and<br>was automatically added back to your managed assets.";

        // Mark previous unread unserviceable alerts for this vehicle as read to avoid clutter
        \App\Models\Notification::where('vehicle_id', $vehicle->vehicle_id)
            ->where('expiry_type', 'unserviceable')
            ->where('is_read', false)
            ->update(['is_read' => true]);

        foreach ($previousStaffIds as $userId) {
            // Restore assignment
            \App\Models\FuelStaffAsset::firstOrCreate([
                'user_id' => $userId,
                'vehicle_id' => $vehicle->vehicle_id,
            ]);

            \App\Models\Notification::create([
                'user_id'    => $userId,
                'vehicle_id' => $vehicle->vehicle_id,
                'title'      => $title,
                'message'    => $message,
                'expiry_type'=> 'unserviceable', // Kept as unserviceable so it appears in the same alerts view
                'is_read'    => false,
                'sent_at'    => now(),
            ]);
        }
    }

    private function notifyDepartmentHeadServiceable(Vehicle $vehicle): void
    {
        if (empty($vehicle->department)) return;

        $deptHeads = \App\Models\User::where('role', 'department_head')
            ->where('department', $vehicle->department)
            ->get();

        if ($deptHeads->isEmpty()) return;

        $markedBy = auth()->user()->name ?? 'Staff';
        $title    = 'Department Vehicle Restored';
        $message  = "Vehicle <strong>{$vehicle->vehicle_display_identifier}</strong> belonging to your department (<strong>{$vehicle->department}</strong>) has been marked as <strong>serviceable</strong> by <strong>{$markedBy}</strong>.";

        foreach ($deptHeads as $head) {
            \App\Models\Notification::create([
                'user_id'     => $head->user_id,
                'vehicle_id'  => $vehicle->vehicle_id,
                'title'       => $title,
                'message'     => $message,
                'expiry_type' => 'unserviceable',
                'is_read'     => false,
                'sent_at'     => now(),
            ]);
        }
    }

    public function markServiceable(Request $request, Vehicle $vehicle)
    {
        return $this->changeServiceStatus($request, $vehicle, 'serviceable');
    }

    private function changeServiceStatus(Request $request, Vehicle $vehicle, string $newStatus)
    {
        $reasons = $newStatus === 'unserviceable'
            ? ['Cannot be repaired', 'Accident', 'Others']
            : ['Repaired', 'Passed inspection', 'Back in use', 'Others'];

        $validated = $request->validate([
            'reason' => ['required', Rule::in($reasons)],
            'details' => [Rule::requiredIf($request->input('reason') === 'Others'), 'nullable', 'string', 'max:1000'],
        ], ['reason.required' => 'Select a reason to continue.']);

        $changed = DB::transaction(function () use ($vehicle, $newStatus, $validated, $request) {
            $lockedVehicle = Vehicle::whereKey($vehicle->vehicle_id)->lockForUpdate()->firstOrFail();
            if ($lockedVehicle->status === $newStatus) return false;

            $oldStatus = $lockedVehicle->status;
            $lockedVehicle->update(['status' => $newStatus]);
            $lockedVehicle->statusHistories()->create([
                'old_status' => $oldStatus,
                'new_status' => $newStatus,
                'reason' => $validated['reason'],
                'details' => $validated['reason'] === 'Others' ? trim($validated['details']) : null,
                'user_id' => $request->user()->user_id,
            ]);

            if ($newStatus === 'unserviceable') {
                $this->notifyAndRemoveFuelStaff($lockedVehicle);
                $this->notifyDepartmentHeadUnserviceable($lockedVehicle);
            } else {
                $this->notifyAndRestoreFuelStaff($lockedVehicle);
                $this->notifyDepartmentHeadServiceable($lockedVehicle);
            }

            ActivityLog::create([
                'user_id' => $request->user()->user_id,
                'action' => 'vehicle_status_change',
                'description' => "Vehicle {$lockedVehicle->vehicle_display_identifier} changed from {$oldStatus} to {$newStatus}: {$validated['reason']}.",
            ]);

            return true;
        });

        if (! $changed) {
            $message = 'This vehicle is already '. $newStatus . '.';
            return $request->expectsJson()
                ? response()->json(['message' => $message], 409)
                : back()->withErrors(['status' => $message]);
        }

        $identifier = $vehicle->vehicle_display_identifier;
        $message = $newStatus === 'unserviceable'
            ? "{$identifier} moved to Unserviceable."
            : "{$identifier} moved back to Active Fleet.";

        return $request->expectsJson()
            ? response()->json(['message' => $message])
            : redirect()->route($newStatus === 'unserviceable' ? 'vehicles.index' : 'vehicles.archived')->with('success', $message);
    }

    public function destroy(Vehicle $vehicle)
    {
        $vehicle->loadCount([
            'registrations',
            'insurances',
            'maintenances',
            'documents',
            'fuelRecords',
            'fuelDocuments',
            'defectReports',
            'statusHistories',
        ]);

        $hasOperationalHistory = collect([
            'registrations_count',
            'insurances_count',
            'maintenances_count',
            'documents_count',
            'fuel_records_count',
            'fuel_documents_count',
            'defect_reports_count',
            'status_histories_count',
        ])->contains(fn (string $attribute): bool => (int) $vehicle->getAttribute($attribute) > 0);

        if ($hasOperationalHistory) {
            return back()->with(
                'error',
                'This vehicle cannot be deleted because it has transaction, maintenance, or status history. Mark it unserviceable instead.'
            );
        }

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

    private function getVehicleFormOptions(): array
    {
        $departments = app(DepartmentOptionDirectory::class)->all();

        return [
            'specific_vehicle_type' => $this->pluckVehicleFormOptions('specific_vehicle_type'),
            'classification_model' => $this->pluckVehicleFormOptions('classification_model'),
            'assigned_to' => $departments,
            'department' => $departments,
            'remarks' => $this->pluckVehicleFormOptions('remarks'),
        ];
    }

    public function departmentOptions(): \Illuminate\Http\JsonResponse
    {
        return response()->json([
            'options' => app(DepartmentOptionDirectory::class)->all(),
        ])->header('Cache-Control', 'private, no-store');
    }

    private function normalizeVehicleFormOptionInputs(Request $request): void
    {
        $request->merge([
            'classification_model' => $this->normalizeVehicleFormOptionValue($request->input('classification_model')),
            'assigned_to' => $this->normalizeVehicleFormOptionValue($request->input('assigned_to')),
            'department' => $this->normalizeVehicleFormOptionValue($request->input('department')),
            'remarks' => $this->normalizeVehicleFormOptionValue($request->input('remarks')),
            'plate_number' => $this->normalizeIdentifier($request->input('plate_number')),
            'engine_number' => $this->normalizeIdentifier($request->input('engine_number')),
            'chassis_number' => $this->normalizeIdentifier($request->input('chassis_number')),
            'or_number' => $this->normalizeIdentifier($request->input('or_number')),
            'cr_number' => $this->normalizeIdentifier($request->input('cr_number')),
            'insurance_policy_number' => $this->normalizeIdentifier($request->input('insurance_policy_number')),
            'color' => $this->normalizeVehicleFormOptionValue($request->input('color')),
        ]);
    }

    private function normalizeIdentifier(mixed $value): ?string
    {
        $normalized = $this->normalizeVehicleFormOptionValue($value);

        return $normalized !== null ? mb_strtoupper($normalized) : null;
    }

    private function vehicleIdentifierValidationMessages(): array
    {
        return [
            'plate_number.unique' => 'This plate number is already assigned to another vehicle.',
            'engine_number.unique' => 'This engine number is already assigned to another vehicle.',
            'chassis_number.unique' => 'This chassis number is already assigned to another vehicle.',
            'or_number.unique' => 'This OR number is already assigned to another vehicle.',
            'cr_number.unique' => 'This CR number is already assigned to another vehicle.',
            'insurance_policy_number.unique' => 'This policy number is already assigned to another vehicle.',
        ];
    }

    private function fileNoDuplicateMessage(mixed $fileNo): string
    {
        $suggester = app(VehicleFileNumberSuggester::class);
        $next = (is_string($fileNo) ? $suggester->nextAvailableAfter($fileNo) : null)
            ?? $suggester->nextFromLatest();

        return $next
            ? "This File No. is already used. Try {$next}."
            : 'This File No. is already used. Enter a different File No.';
    }

    private function normalizeVehicleFormOptionValue(mixed $value): ?string
    {
        $normalized = preg_replace('/\s+/', ' ', trim((string) $value));

        return $normalized !== '' ? $normalized : null;
    }

    private function pluckVehicleFormOptions(string $column): array
    {
        $vehicleValues = Vehicle::query()
            ->whereNotNull($column)
            ->select($column)
            ->distinct()
            ->orderBy($column)
            ->pluck($column)
            ->map(fn ($value) => $this->normalizeVehicleFormOptionValue($value))
            ->filter()
            ->values()
            ->all();

        return collect($vehicleValues)
            ->merge(VehicleFormOption::query()->where('category', $column)->pluck('value'))
            ->unique(fn ($value) => mb_strtolower($value))
            ->sortBy(fn ($value) => mb_strtolower($value))
            ->values()
            ->all();
    }

    public function storeFormOption(Request $request)
    {
        $validated = $request->validate([
            'category' => ['required', Rule::in(['specific_vehicle_type', 'classification_model', 'assigned_to', 'department_name', 'remarks'])],
            'value' => ['required', 'string', 'max:255'],
        ]);

        $value = $this->normalizeVehicleFormOptionValue($validated['value']);
        if ($value === null) {
            return response()->json(['message' => 'Enter a value before adding.'], 422);
        }

        $category = $validated['category'] === 'assigned_to' ? 'department_name' : $validated['category'];
        if ($category === 'department_name') {
            $value = mb_strtoupper($value, 'UTF-8');
        }
        VehicleFormOption::firstOrCreate(['category' => $category, 'value' => $value]);

        return response()->json(['value' => $value]);
    }

}
