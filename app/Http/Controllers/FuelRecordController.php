<?php

namespace App\Http\Controllers;

use App\Models\FuelRecord;
use App\Models\FuelDocument;
use App\Models\FuelReceipt;
use App\Models\FuelWithdrawalSlip;
use App\Models\Vehicle;
use App\Models\ActivityLog;
use App\Services\FuelWorkflowNotificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class FuelRecordController extends FuelController
{
    private const DRIVER_PART_B_FIELDS = [
        'time_departure_office', 'issued_by_office', 'time_departure_from',
        'time_arrival_office', 'approx_distance_km', 'gas_balance_a',
        'gas_issued_b', 'gas_purchased_c', 'gas_used_d', 'gas_ending_e',
        'gear_oil', 'lube_oil', 'grease', 'speedo_begin', 'speedo_end',
        'speedo_distance', 'remarks',
    ];

    public function index(Request $request)
    {
        return $this->renderRecordsListing($request, archived: false);
    }

    public function archived(Request $request)
    {
        return $this->renderRecordsListing($request, archived: true);
    }

    protected function renderRecordsListing(Request $request, bool $archived)
    {
        $user = $request->user();
        
        $year = $request->input('year');
        $month = $request->input('month');
        $vehicleId = $request->input('vehicle_id');
        $category = $request->input('category');
        $type = $request->input('type');
        $statusFilter = $request->input('status');
        $startDate = $request->input('start_date');
        $endDate = $request->input('end_date');
        $search = $request->input('search');
        $sort = $request->input('sort', 'newest');

        $query = FuelRecord::with(['vehicle', 'documents', 'receipt', 'sourceSlip', 'withdrawalSlip'])
            ->where('is_archived', $archived);

        if ($user->hasRole('driver')) {
            abort(403, 'Drivers are not authorized to access fuel records.');
        }

        if ($user->hasRole('department_head')) {
            $deptUserIds = \App\Models\User::where('department', $user->department)->pluck('user_id')->all();
            $query->where(function ($departmentRecords) use ($user, $deptUserIds): void {
                $departmentRecords->whereIn('user_id', $deptUserIds);

                if ($user->department_id) {
                    $departmentRecords->orWhereHas('sourceSlip', function ($slipQuery) use ($user): void {
                        $slipQuery->where('requesting_department_id', $user->department_id);
                    });
                }
            });
        }

        if ($year) $query->whereHas('receipt', fn ($receipt) => $receipt->whereYear('receipt_date', $year));
        if ($month) $query->whereHas('receipt', fn ($receipt) => $receipt->whereMonth('receipt_date', (int) $month));
        
        if ($startDate) $query->whereHas('receipt', fn ($receipt) => $receipt->where('receipt_date', '>=', $startDate));
        if ($endDate) $query->whereHas('receipt', fn ($receipt) => $receipt->where('receipt_date', '<=', $endDate));

        if ($vehicleId) {
            $this->ensureManagesVehicle($request, (int) $vehicleId);
            $query->where('vehicle_id', $vehicleId);
        }

        if ($category || $type || $search) {
            $query->whereHas('vehicle', function($q) use ($category, $type, $search) {
                if ($category) $q->where('fuel_service_category', $category);
                if ($type) $q->where('vehicle_type', $type);
                if ($search) {
                    $q->where(function($sq) use ($search) {
                        $sq->where('plate_number', 'like', "%{$search}%")
                           ->orWhere('engine_number', 'like', "%{$search}%")
                           ->orWhere('serial_number', 'like', "%{$search}%")
                           ->orWhere('body_number', 'like', "%{$search}%")
                           ->orWhere('specifications', 'like', "%{$search}%");
                    });
                }
            });
        }

        if ($statusFilter === 'complete') {
            $query->whereHas('receipt', fn ($receipt) => $receipt->where('liters', '>', 0));
        } elseif ($statusFilter === 'incomplete') {
            $query->where(function ($statusQuery) {
                $statusQuery->whereDoesntHave('receipt')
                    ->orWhereHas('receipt', fn ($receipt) => $receipt->whereNull('liters')->orWhere('liters', '<=', 0));
            });
        }

        switch ($sort) {
            case 'oldest': $query->orderBy(FuelReceipt::select('receipt_date')->whereColumn('fuel_receipts.fuel_record_id', 'fuel_records.fuel_record_id'), 'asc')->orderBy('created_at', 'asc'); break;
            case 'liters': $query->orderBy(FuelReceipt::select('liters')->whereColumn('fuel_receipts.fuel_record_id', 'fuel_records.fuel_record_id'), 'desc'); break;
            case 'amount': $query->orderBy(FuelReceipt::select('amount')->whereColumn('fuel_receipts.fuel_record_id', 'fuel_records.fuel_record_id'), 'desc'); break;
            case 'date': $query->orderBy(FuelReceipt::select('receipt_date')->whereColumn('fuel_receipts.fuel_record_id', 'fuel_records.fuel_record_id'), 'desc'); break;
            case 'identifier':
                $query->orderBy(
                    Vehicle::selectRaw("COALESCE(NULLIF(plate_number, ''), NULLIF(engine_number, ''), NULLIF(serial_number, ''), NULLIF(body_number, ''), NULLIF(specifications, ''), '')")
                        ->whereColumn('vehicles.vehicle_id', 'fuel_records.vehicle_id')
                );
                break;
            case 'category':
                $query->orderBy(
                    Vehicle::select('fuel_service_category')
                        ->whereColumn('vehicles.vehicle_id', 'fuel_records.vehicle_id')
                );
                break;
            default: $query->orderBy(FuelReceipt::select('receipt_date')->whereColumn('fuel_receipts.fuel_record_id', 'fuel_records.fuel_record_id'), 'desc')->orderBy('created_at', 'desc'); break;
        }

        $records = $query->orderBy('fuel_records.fuel_record_id', 'desc')->paginate($archived ? 20 : 10)->withQueryString();

        if ($user->hasRole('department_head')) {
            $managedVehicles = \App\Models\Vehicle::where('department', $user->department)
                ->get()
                ->sortBy(fn ($v) => $v->fuel_identifier)
                ->values();
        } else {
            $managedVehicles = $this->managedVehiclesQuery($request)
                ->get()
                ->sortBy(fn ($v) => $v->fuel_identifier)
                ->values();
        }

        $categories = $managedVehicles->pluck('fuel_service_category')->filter()->unique();
        $types = $managedVehicles->pluck('vehicle_type')->filter()->unique();

        $viewData = [
            'records' => $records,
            'managedVehicles' => $managedVehicles,
            'categories' => $categories,
            'types' => $types,
            'year' => $year,
            'month' => $month,
            'vehicleId' => $vehicleId,
            'category' => $category,
            'type' => $type,
            'statusFilter' => $statusFilter,
            'startDate' => $startDate,
            'endDate' => $endDate,
            'search' => $search,
            'sort' => $sort,
        ];

        return view($archived ? 'fuel.records.archived' : 'fuel.records.index', $viewData);
    }

    public function create(Request $request)
    {
        if ($request->user()->hasRole('driver') || $request->user()->hasRole('department_head')) {
            abort(403, 'Unauthorized action.');
        }

        $managedVehicles = $this->managedVehiclesQuery($request)->get();

        // Prefill withdrawal slip fields if coming from Withdrawal Slip page
        $wsPrefill = [];
        $wsKeys = ['id','slip_number','date','charged_to','driver_name','plate_number','quantity','unit','particulars','approved_by'];
        foreach ($wsKeys as $key) {
            $val = $request->query('ws_'.$key);
            if ($val !== null && $val !== '') {
                $wsPrefill[$key] = $val;
            }
        }

        // Backwards compatibility: if URL didn't have ws_id but has ws_slip_number, look up an unused slip
        if (empty($wsPrefill['id']) && !empty($wsPrefill['slip_number'])) {
            $slip = FuelWithdrawalSlip::availableForRecord()
                ->where('slip_number', $wsPrefill['slip_number'])
                ->first();
            if ($slip) {
                $wsPrefill['id'] = $slip->fuel_withdrawal_slip_id;
            }
        }

        if (!empty($wsPrefill['id'])) {
            $sourceSlip = FuelWithdrawalSlip::availableForRecord()->find($wsPrefill['id']);
            if (! $sourceSlip) {
                return redirect()->route('fuel.withdrawal-slip.index')
                    ->with('error', 'This withdrawal slip must be approved and unused.');
            }
            if ($sourceSlip->quantity === null) {
                return redirect()->route('fuel.withdrawal-slip.issue-fuel', $sourceSlip)
                    ->with('error', 'Issue fuel before using this trip ticket in a Fuel Record.');
            }

            $wsPrefill = [
                'id' => $sourceSlip->getKey(),
                'slip_number' => $sourceSlip->slip_number,
                'date' => $sourceSlip->date?->format('Y-m-d'),
                'charged_to' => $sourceSlip->charged_to,
                'driver_name' => $sourceSlip->driver_name,
                'plate_number' => $sourceSlip->plate_number,
                'passenger_name' => $sourceSlip->passenger_name,
                'destinations' => $sourceSlip->destinations,
                'purpose' => $sourceSlip->purpose,
                'quantity' => $sourceSlip->quantity,
                'unit' => $sourceSlip->unit,
                'particulars' => $sourceSlip->particulars,
                'approved_by' => $sourceSlip->approved_by,
            ];
            foreach (FuelWithdrawalSlip::DRIVER_SECTION_FIELDS as $field) {
                $wsPrefill[$field] = $sourceSlip->$field;
            }
        }

        $prefillVehicleId = null;
        $plateForAsset = $wsPrefill['plate_number'] ?? null;
        if ($plateForAsset) {
            $prefillVehicleId = $this->resolveVehicleIdFromPlate($plateForAsset, $managedVehicles);
        }

        return view('fuel.records.create', [
            'managedVehicles'  => $managedVehicles,
            'record'           => new FuelRecord(),
            'wsPrefill'        => $wsPrefill,
            'prefillVehicleId' => $prefillVehicleId,
        ]);
    }

    public function store(Request $request)
    {
        if ($request->user()->hasRole('driver') || $request->user()->hasRole('department_head')) {
            abort(403, 'Unauthorized action.');
        }

        $sourceSlip = null;
        if ($request->filled('source_withdrawal_slip_id')) {
            $sourceSlip = FuelWithdrawalSlip::availableForRecord()
                ->findOrFail($request->integer('source_withdrawal_slip_id'));
            if ($sourceSlip->quantity === null) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'source_withdrawal_slip_id' => 'Issue fuel before using this trip ticket in a Fuel Record.',
                ]);
            }
            $this->applySourceSlipConstraints($request, $sourceSlip, includeVehicle: true);
        } else {
            $this->enforceFuelStaffPartBLock($request);
        }

        $wsDate = $request->input('withdrawal_slip.date') ?: ($request->input('receipt.receipt_date') ?: now()->format('Y-m-d'));
        try {
            $dateObj = \Carbon\Carbon::parse($wsDate);
        } catch (\Throwable $e) {
            $dateObj = now();
        }

        $request->merge([
            'transaction_date' => $request->input('transaction_date') ?: $wsDate,
            'record_year' => $request->input('record_year') ?: $dateObj->year,
            'record_month' => $request->input('record_month') ?: $dateObj->month,
            'liters' => $request->input('liters') ?: ($request->input('withdrawal_slip.quantity') ?: $request->input('receipt.liters', 0)),
            'expense_amount' => $request->input('expense_amount') ?: $request->input('receipt.amount', 0),
            'notes' => $request->input('notes') ?: $request->input('receipt.remarks'),
        ]);

        $validated = $request->validate([
            'vehicle_id' => ['required', 'integer', 'exists:vehicles,vehicle_id'],
            'record_year' => ['required', 'integer', 'min:2000', 'max:2100'],
            'record_month' => ['required', 'integer', 'min:1', 'max:12'],
            'transaction_date' => ['required', 'date'],
            'liters' => ['required', 'numeric', 'min:0.01'],
            'expense_amount' => ['required', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'source_withdrawal_slip_id' => [
                'nullable',
                'integer',
                'exists:fuel_withdrawal_slips,fuel_withdrawal_slip_id',
            ],
            ...$this->tripTicketRules(),
        ]);

        $this->ensureManagesVehicle($request, (int) $validated['vehicle_id']);

        $record = DB::transaction(function () use ($request, $validated) {
            $sourceSlip = null;
            if ($validated['source_withdrawal_slip_id'] ?? null) {
                $sourceSlip = FuelWithdrawalSlip::query()
                    ->whereKey($validated['source_withdrawal_slip_id'])
                    ->lockForUpdate()->firstOrFail();

                if (! $sourceSlip->isApproved() || $sourceSlip->quantity === null || $sourceSlip->fuel_record_id !== null
                    || FuelRecord::where('slip_id', $sourceSlip->getKey())->exists()) {
                    throw \Illuminate\Validation\ValidationException::withMessages([
                        'source_withdrawal_slip_id' => 'The withdrawal slip must have issued fuel, be approved, and remain unused.',
                    ]);
                }
            }

            $record = FuelRecord::create([
                'vehicle_id' => $validated['vehicle_id'],
                'record_year' => $validated['record_year'],
                'record_month' => $validated['record_month'],
                'transaction_date' => $validated['transaction_date'],
                'liters' => $validated['liters'],
                'expense_amount' => $validated['expense_amount'],
                'notes' => $validated['notes'] ?? null,
                'user_id' => $request->user()->user_id,
                'approval_status' => $request->user()->hasAnyRole(['admin', 'fuel_staff']) ? 'approved' : 'pending',
                'approved_by' => $request->user()->hasAnyRole(['admin', 'fuel_staff'])
                    ? $request->user()->user_id
                    : null,
                'slip_id' => $sourceSlip?->getKey(),
                'charged_to' => $sourceSlip?->charged_to ?? $request->input('withdrawal_slip.charged_to'),
            ]);

            $this->saveStructuredData($record, $request);
            $this->saveFiles($record, $request);

            if ($sourceSlip) {
                $this->syncSourceSlipFromFuelRecord($sourceSlip, $record, $request);
                $sourceSlip->update(['fuel_record_id' => $record->getKey()]);
            }

            return $record;
        });

        if ($record->sourceSlip) {
            app(FuelWorkflowNotificationService::class)->fuelRecordCreated($record->sourceSlip, $request->user());
        }

        $vehicle = $record->vehicle;
        $this->logFuelActivity(
            'fuel_record_create',
            "Recorded fuel for {$vehicle?->fuel_identifier} on {$record->transaction_date->format('Y-m-d')}: {$record->liters}L, ₱{$record->expense_amount}"
        );

        return redirect()->route('fuel.records.index')->with('success', 'Fuel record successfully created with required documents.');
    }

    public function edit(Request $request, FuelRecord $fuelRecord)
    {
        $this->ensureOwnsFuelRecord($request, $fuelRecord);
        
        if ($request->user()->hasRole('driver')) {
            abort_if($fuelRecord->isPending() || $fuelRecord->isApproved(), 403, 'You cannot edit this record as it is pending or approved.');
            $managedVehicles = \App\Models\Vehicle::has('managingFuelStaff')->get();
        } else {
            $managedVehicles = $this->managedVehiclesQuery($request)->get();
        }
        $fuelRecord->load(['receipt', 'withdrawalSlip', 'tripTicket', 'sourceSlip', 'documents']);

        return view('fuel.records.edit', [
            'managedVehicles' => $managedVehicles,
            'record' => $fuelRecord,
        ]);
    }

    public function update(Request $request, FuelRecord $fuelRecord)
    {
        $this->ensureOwnsFuelRecord($request, $fuelRecord);
        $this->ensureManagesVehicle($request, $fuelRecord->vehicle_id);

        $fuelRecord->loadMissing('sourceSlip');
        if ($fuelRecord->sourceSlip) {
            $this->applySourceSlipConstraints($request, $fuelRecord->sourceSlip, includeVehicle: false);
        } else {
            $this->enforceFuelStaffPartBLock($request, $fuelRecord);
        }

        $wsDate = $request->input('withdrawal_slip.date') ?: ($request->input('receipt.receipt_date') ?: now()->format('Y-m-d'));
        try {
            $dateObj = \Carbon\Carbon::parse($wsDate);
        } catch (\Throwable $e) {
            $dateObj = now();
        }

        $request->merge([
            'transaction_date' => $request->input('transaction_date') ?: $wsDate,
            'record_year' => $request->input('record_year') ?: $dateObj->year,
            'record_month' => $request->input('record_month') ?: $dateObj->month,
            'liters' => $request->input('liters') ?: ($request->input('withdrawal_slip.quantity') ?: $request->input('receipt.liters', 0)),
            'expense_amount' => $request->input('expense_amount') ?: $request->input('receipt.amount', 0),
            'notes' => $request->input('notes') ?: $request->input('receipt.remarks'),
        ]);

        $validated = $request->validate([
            'record_year' => ['required', 'integer', 'min:2000', 'max:2100'],
            'record_month' => ['required', 'integer', 'min:1', 'max:12'],
            'transaction_date' => ['required', 'date'],
            'liters' => ['required', 'numeric', 'min:0.01'],
            'expense_amount' => ['required', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'receipt_file' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf,webp', 'max:10240'],
            'withdrawal_slip_file' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf,webp', 'max:10240'],
            'trip_ticket_file' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf,webp', 'max:10240'],
            ...$this->tripTicketRules(),
        ]);

        DB::transaction(function () use ($fuelRecord, $request, $validated): void {
            $fuelRecord->update([
                'record_year' => $validated['record_year'],
                'record_month' => $validated['record_month'],
                'transaction_date' => $validated['transaction_date'],
                'liters' => $validated['liters'],
                'expense_amount' => $validated['expense_amount'],
                'notes' => $validated['notes'] ?? null,
                'approval_status' => $request->user()->hasAnyRole(['admin', 'fuel_staff']) ? 'approved' : 'pending',
                'approved_by' => $request->user()->hasAnyRole(['admin', 'fuel_staff'])
                    ? $request->user()->user_id
                    : null,
                'approval_feedback' => null,
            ]);
            $this->saveStructuredData($fuelRecord, $request);
            $this->saveFiles($fuelRecord, $request);

            if ($fuelRecord->sourceSlip) {
                $sourceSlip = FuelWithdrawalSlip::query()->whereKey($fuelRecord->sourceSlip->getKey())->lockForUpdate()->firstOrFail();
                $this->syncSourceSlipFromFuelRecord($sourceSlip, $fuelRecord, $request);
            }
        });

        $this->logFuelActivity('fuel_record_update', "Updated fuel record #{$fuelRecord->fuel_record_id}");

        return redirect()->route('fuel.records.index')->with('success', 'Fuel record updated.');
    }

    public function approve(Request $request, FuelRecord $fuelRecord)
    {
        // Fuel Staff and Admin share the operational queue.
        abort_unless($request->user()->hasAnyRole(['admin', 'fuel_staff']), 403);
        $this->ensureManagesVehicle($request, $fuelRecord->vehicle_id);

        $fuelRecord->update([
            'approval_status' => 'approved',
            'approved_by' => $request->user()->user_id,
        ]);

        $this->logFuelActivity('fuel_record_approve', "Approved fuel record #{$fuelRecord->fuel_record_id}");
        return redirect()->route('fuel.records.index')->with('success', 'Fuel record approved successfully.');
    }

    public function decline(Request $request, FuelRecord $fuelRecord)
    {
        // Fuel Staff and Admin share the operational queue.
        abort_unless($request->user()->hasAnyRole(['admin', 'fuel_staff']), 403);
        $this->ensureManagesVehicle($request, $fuelRecord->vehicle_id);

        $request->validate(['feedback' => 'required|string|max:1000']);

        DB::transaction(function () use ($fuelRecord, $request): void {
            $lockedRecord = FuelRecord::query()->whereKey($fuelRecord->getKey())->lockForUpdate()->firstOrFail();
            $slip = $lockedRecord->slip_id
                ? FuelWithdrawalSlip::query()->whereKey($lockedRecord->slip_id)->lockForUpdate()->first()
                : null;
            $lockedRecord->update([
                'approval_status' => 'declined',
                'approval_feedback' => $request->input('feedback'),
                'slip_id' => null,
            ]);
            if ($slip) {
                $slip->update(['fuel_record_id' => null]);
                ActivityLog::create([
                    'user_id' => $request->user()->user_id,
                    'action' => 'fuel_record_slip_released',
                    'description' => "Released withdrawal slip #{$slip->getKey()} from declined fuel record #{$lockedRecord->getKey()} by {$request->user()->name} at ".now()->toDateTimeString(),
                ]);
            }
        });

        $this->logFuelActivity('fuel_record_decline', "Declined fuel record #{$fuelRecord->fuel_record_id}");
        return redirect()->route('fuel.records.index')->with('success', 'Fuel record declined.');
    }

    protected function saveStructuredData(FuelRecord $record, Request $request)
    {
        // 1. Receipt — auto-fill amount and liters from parent record if not provided
        $receiptData = $request->input('receipt', []);
        $receiptData['amount'] = $receiptData['amount'] ?? $record->expense_amount;
        $receiptData['liters'] = $receiptData['liters'] ?? $record->liters;
        $record->receipt()->updateOrCreate(
            ['fuel_record_id' => $record->fuel_record_id],
            $receiptData
        );

        // 2. Withdrawal Slip — link to existing standalone slip when provided; never duplicate it
        $slipData = $request->input('withdrawal_slip', []);
        if (empty($slipData['quantity'])) {
            $slipData['quantity'] = $record->liters;
        }

        $sourceSlipId = $request->input('source_withdrawal_slip_id');

        if ($sourceSlipId) {
            // The authoritative source slip was validated and linked by store() under a row lock.
        } else {
            // Fuel-record-only slip data (no issued_by) — stays off the Withdrawal Slip list
            $record->withdrawalSlip()->updateOrCreate(
                ['fuel_record_id' => $record->fuel_record_id],
                $slipData
            );
        }

        // 3. Trip Ticket — gas_purchased_c is user-supplied (nullable); auto-calculate gas_ending_e
        $tripData = $request->input('trip_ticket', []);
        $a = (float) ($tripData['gas_balance_a'] ?? 0);
        $b = (float) ($tripData['gas_issued_b'] ?? 0);
        $cRaw = $tripData['gas_purchased_c'] ?? null;
        $c = ($cRaw !== null && $cRaw !== '') ? (float) $cRaw : null;
        $tripData['gas_purchased_c'] = $c;
        $total = $a + $b + ($c ?? 0);
        $d = (float) ($tripData['gas_used_d'] ?? 0);
        if (! array_key_exists('gas_ending_e', $tripData) || $tripData['gas_ending_e'] === null || $tripData['gas_ending_e'] === '') {
            $tripData['gas_ending_e'] = $total - $d;
        }
        $record->tripTicket()->updateOrCreate(
            ['fuel_record_id' => $record->fuel_record_id],
            $tripData
        );
    }

    protected function saveFiles(FuelRecord $record, Request $request)
    {
        $userId = $request->user()->user_id;
        $files = [
            'receipt' => 'receipt_file',
            'withdrawal_slip' => 'withdrawal_slip_file',
            'trip_ticket' => 'trip_ticket_file',
        ];

        foreach ($files as $type => $inputName) {
            if ($request->hasFile($inputName)) {
                $file = $request->file($inputName);
                $path = $file->store('fuel-documents', 'local');

                FuelDocument::updateOrCreate(
                    [
                        'fuel_record_id' => $record->fuel_record_id,
                        'document_type' => $type,
                    ],
                    [
                        'user_id' => $userId,
                        'vehicle_id' => $record->vehicle_id,
                        'file_path' => $path,
                        'original_filename' => $file->getClientOriginalName(),
                    ]
                );
            }
        }
    }

    public function destroy(Request $request, FuelRecord $fuelRecord)
    {
        $this->ensureOwnsFuelRecord($request, $fuelRecord);

        DB::transaction(function () use ($request, $fuelRecord): void {
            $lockedRecord = FuelRecord::query()->whereKey($fuelRecord->getKey())->lockForUpdate()->firstOrFail();
            $slip = $lockedRecord->slip_id
                ? FuelWithdrawalSlip::query()->whereKey($lockedRecord->slip_id)->lockForUpdate()->first()
                : null;
            $recordId = $lockedRecord->getKey();
            $slipId = $slip?->getKey();
            if ($slip) $slip->update(['fuel_record_id' => null]);
            $lockedRecord->delete();
            if ($slipId) {
                ActivityLog::create([
                    'user_id' => $request->user()->user_id,
                    'action' => 'fuel_record_slip_released',
                    'description' => "Released withdrawal slip #{$slipId} from deleted fuel record #{$recordId} by {$request->user()->name} at ".now()->toDateTimeString(),
                ]);
            }
        });

        return redirect()->route('fuel.records.index')->with('success', 'Fuel record deleted and its withdrawal slip released.');
    }

    public function archive(Request $request, FuelRecord $fuelRecord)
    {
        $this->ensureOwnsFuelRecord($request, $fuelRecord);
        if ($request->user()->hasRole('driver')) {
            abort_if($fuelRecord->isPending() || $fuelRecord->isApproved(), 403, 'You cannot archive this record as it is pending or approved.');
        }

        $fuelRecord->update(['is_archived' => true]);

        $this->logFuelActivity('fuel_record_archive', "Archived fuel record #{$fuelRecord->fuel_record_id}");
        return back()->with('success', 'Fuel record archived.');
    }

    public function restore(Request $request, FuelRecord $fuelRecord)
    {
        $this->ensureOwnsFuelRecord($request, $fuelRecord);
        abort_unless($fuelRecord->is_archived, 404);

        $fuelRecord->update(['is_archived' => false]);

        $this->logFuelActivity('fuel_record_restore', "Restored fuel record #{$fuelRecord->fuel_record_id}");
        return back()->with('success', 'Fuel record restored.');
    }

    private function resolveVehicleIdFromPlate(string $plateInput, $managedVehicles): ?int
    {
        $plate = strtolower(preg_replace('/[^a-z0-9]/i', '', $plateInput));
        if (strlen($plate) <= 2) {
            return null;
        }

        foreach ($managedVehicles as $vehicle) {
            $candidates = array_filter([
                $vehicle->fuel_identifier,
                $vehicle->plate_number,
                $vehicle->engine_number,
                $vehicle->serial_number,
                $vehicle->body_number,
            ]);

            foreach ($candidates as $candidate) {
                $normalized = strtolower(preg_replace('/[^a-z0-9]/i', '', (string) $candidate));
                if ($normalized === $plate || str_contains($normalized, $plate) || str_contains($plate, $normalized)) {
                    return $vehicle->vehicle_id;
                }
            }
        }

        return null;
    }

    private function tripTicketRules(): array
    {
        $rules = [
            'trip_ticket.authorized_passenger' => ['nullable', 'string', 'max:255'],
            'trip_ticket.places_visited' => ['nullable', 'string', 'max:2000'],
            'trip_ticket.purpose' => ['nullable', 'string', 'max:2000'],
            'trip_ticket.issued_by_office' => ['nullable', 'date_format:H:i'],
            'trip_ticket.remarks' => ['nullable', 'string', 'max:2000'],
        ];
        foreach (['time_departure_office', 'time_departure_from', 'time_arrival_office'] as $field) {
            $rules['trip_ticket.'.$field] = ['nullable', 'date_format:H:i'];
        }
        foreach (['approx_distance_km', 'gas_balance_a', 'gas_issued_b', 'gas_purchased_c',
            'gas_used_d', 'gas_ending_e', 'gear_oil', 'lube_oil', 'grease', 'speedo_begin', 'speedo_end',
            'speedo_distance'] as $field) {
            $rules['trip_ticket.'.$field] = ['nullable', 'numeric', 'min:0'];
        }

        return $rules;
    }

    private function enforceFuelStaffPartBLock(Request $request, ?FuelRecord $record = null): void
    {
        if (! $request->user()->hasRole('fuel_staff') || $request->boolean('perform_driver_task')) {
            return;
        }

        $tripData = $request->input('trip_ticket', []);
        $existingTicket = $record?->loadMissing('tripTicket')->tripTicket;

        foreach (self::DRIVER_PART_B_FIELDS as $field) {
            if ($existingTicket) {
                $tripData[$field] = $existingTicket->{$field};
            } else {
                unset($tripData[$field]);
            }
        }

        $request->merge(['trip_ticket' => $tripData]);
    }

    private function applySourceSlipConstraints(Request $request, FuelWithdrawalSlip $slip, bool $includeVehicle): void
    {
        $submittedSlipData = $request->input('withdrawal_slip', []);
        $slipData = array_merge($submittedSlipData, [
            'slip_number' => $slip->slip_number,
            'date' => $slip->date?->format('Y-m-d'),
            'charged_to' => $slip->charged_to,
            'driver_name' => $slip->driver_name,
            'plate_number' => $slip->plate_number,
            'approved_by' => $slip->approved_by,
            'unit' => $slip->unit,
            'quantity' => $submittedSlipData['quantity'] ?? $slip->quantity,
            'particulars' => $submittedSlipData['particulars'] ?? $slip->particulars,
        ]);
        $tripDefaults = [
            'time_departure_office' => $slip->time_departure_office ? substr($slip->time_departure_office, 0, 5) : null,
            'issued_by_office' => $slip->time_issued_office,
            'time_departure_from' => $slip->time_departure_from ? substr($slip->time_departure_from, 0, 5) : null,
            'time_arrival_office' => $slip->time_arrival_office ? substr($slip->time_arrival_office, 0, 5) : null,
            'approx_distance_km' => $slip->approx_distance,
            'gas_balance_a' => $slip->gas_balance_a,
            'gas_issued_b' => $slip->gas_issued_b ?? $slip->quantity,
            'gas_purchased_c' => $slip->gas_purchased_c,
            'gas_used_d' => $slip->gas_used_d,
            'gas_ending_e' => $slip->gas_ending_e,
            'gear_oil' => $slip->gear_oil,
            'lube_oil' => $slip->lube_oil,
            'grease' => $slip->grease,
            'speedo_begin' => $slip->speedo_begin,
            'speedo_end' => $slip->speedo_end,
            'speedo_distance' => $slip->speedo_distance,
            'remarks' => $slip->trip_remarks,
        ];
        $submittedTripData = $request->user()->hasRole('fuel_staff') && ! $request->boolean('perform_driver_task')
            ? []
            : $request->input('trip_ticket', []);
        $tripData = array_merge($tripDefaults, $submittedTripData, [
            'driver_name' => $slip->driver_name,
            'plate_number' => $slip->plate_number,
            'authorized_passenger' => $slip->passenger_name,
            'places_visited' => $slip->destinations,
            'purpose' => $slip->purpose,
        ]);

        $authoritative = [
            'source_withdrawal_slip_id' => $slip->getKey(),
            'withdrawal_slip' => $slipData,
            'trip_ticket' => $tripData,
            'transaction_date' => $slip->date?->format('Y-m-d'),
        ];

        if ($includeVehicle) {
            $managedVehicles = $request->user()->hasRole('admin')
                ? Vehicle::query()->get()
                : $request->user()->managedFuelAssets()->get();
            $vehicleId = $this->resolveVehicleIdFromPlate($slip->plate_number, $managedVehicles);

            if (! $vehicleId) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'vehicle_id' => 'The approved withdrawal slip vehicle could not be matched to a managed asset.',
                ]);
            }

            $authoritative['vehicle_id'] = $vehicleId;
        }

        $request->merge($authoritative);
    }

    private function syncSourceSlipFromFuelRecord(FuelWithdrawalSlip $slip, FuelRecord $record, Request $request): void
    {
        $record->load('tripTicket');
        $ticket = $record->tripTicket;
        $slipInput = $request->input('withdrawal_slip', []);

        $updates = [
            'quantity' => $record->liters,
            'unit' => 'LITERS',
            'particulars' => $slipInput['particulars'] ?? $slip->particulars,
        ];

        if ($ticket) {
            $updates += [
                'time_departure_office' => $ticket->time_departure_office,
                'time_issued_office' => $ticket->issued_by_office,
                'time_departure_from' => $ticket->time_departure_from,
                'time_arrival_office' => $ticket->time_arrival_office,
                'approx_distance' => $ticket->approx_distance_km,
                'gas_balance_a' => $ticket->gas_balance_a,
                'gas_issued_b' => $ticket->gas_issued_b,
                'gas_purchased_c' => $ticket->gas_purchased_c,
                'gas_used_d' => $ticket->gas_used_d,
                'gas_ending_e' => $ticket->gas_ending_e,
                'gear_oil' => $ticket->gear_oil,
                'lube_oil' => $ticket->lube_oil,
                'grease' => $ticket->grease,
                'speedo_begin' => $ticket->speedo_begin,
                'speedo_end' => $ticket->speedo_end,
                'speedo_distance' => $ticket->speedo_distance,
                'trip_remarks' => $ticket->remarks,
            ];
        }

        $slip->update($updates);
    }
}
