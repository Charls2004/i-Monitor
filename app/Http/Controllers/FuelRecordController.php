<?php

namespace App\Http\Controllers;

use App\Models\FuelRecord;
use App\Models\FuelDocument;
use Illuminate\Http\Request;

class FuelRecordController extends FuelController
{
    public function index(Request $request)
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

        $query = FuelRecord::with(['vehicle', 'documents'])
            ->where('user_id', $user->user_id)
            ->where('is_archived', false);

        if ($year) $query->where('record_year', $year);
        if ($month) $query->where('record_month', (int) $month);
        
        if ($startDate) $query->where('transaction_date', '>=', $startDate);
        if ($endDate) $query->where('transaction_date', '<=', $endDate);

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

        // Apply sort
        switch ($sort) {
            case 'oldest': $query->orderBy('transaction_date', 'asc')->orderBy('created_at', 'asc'); break;
            case 'liters': $query->orderBy('liters', 'desc'); break;
            case 'amount': $query->orderBy('expense_amount', 'desc'); break;
            case 'date': $query->orderBy('transaction_date', 'desc'); break;
            default: $query->orderBy('transaction_date', 'desc')->orderBy('created_at', 'desc'); break;
        }

        $records = $query->get();

        if ($statusFilter) {
            $records = $records->filter(function($r) use ($statusFilter) {
                $status = $r->record_status;
                return $statusFilter === 'complete' ? $status === 'Complete' : $status !== 'Complete';
            });
        }

        if ($sort === 'identifier') {
            $records = $records->sortBy(fn($r) => $r->vehicle?->fuel_identifier)->values();
        } elseif ($sort === 'category') {
            $records = $records->sortBy(fn($r) => $r->vehicle?->fuel_service_category)->values();
        }

        $managedVehicles = $user->managedFuelAssets()
            ->get()
            ->sortBy(fn ($v) => $v->fuel_identifier)
            ->values();

        $categories = $managedVehicles->pluck('fuel_service_category')->filter()->unique();
        $types = $managedVehicles->pluck('vehicle_type')->filter()->unique();

        return view('fuel.records.index', [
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
        ]);
    }

    public function create(Request $request)
    {
        $managedVehicles = $request->user()->managedFuelAssets()->get();

        // Prefill withdrawal slip fields if coming from Withdrawal Slip page
        $wsPrefill = [];
        $wsKeys = ['slip_number','date','charged_to','driver_name','plate_number','quantity','unit','particulars','approved_by'];
        foreach ($wsKeys as $key) {
            $val = $request->query('ws_'.$key);
            if ($val !== null && $val !== '') {
                $wsPrefill[$key] = $val;
            }
        }

        $prefillVehicleId = null;
        if (!empty($wsPrefill['plate_number'])) {
            $plate = strtolower(preg_replace('/[^a-z0-9]/i', '', $wsPrefill['plate_number']));
            if (strlen($plate) > 2) {
                foreach ($managedVehicles as $v) {
                    $optText = strtolower(preg_replace('/[^a-z0-9]/i', '', $v->fuel_identifier));
                    if (str_contains($optText, $plate)) {
                        $prefillVehicleId = $v->vehicle_id;
                        break;
                    }
                }
            }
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
        $validated = $request->validate([
            'vehicle_id' => ['required', 'integer', 'exists:vehicles,vehicle_id'],
            'record_year' => ['required', 'integer', 'min:2000', 'max:2100'],
            'record_month' => ['required', 'integer', 'min:1', 'max:12'],
            'transaction_date' => ['required', 'date'],
            'liters' => ['required', 'numeric', 'min:0.01'],
            'expense_amount' => ['required', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'receipt_file' => ['required', 'file', 'mimes:jpg,jpeg,png,pdf,webp', 'max:10240'],
            'withdrawal_slip_file' => ['required', 'file', 'mimes:jpg,jpeg,png,pdf,webp', 'max:10240'],
            'trip_ticket_file' => ['required', 'file', 'mimes:jpg,jpeg,png,pdf,webp', 'max:10240'],
        ]);

        $this->ensureManagesVehicle($request, (int) $validated['vehicle_id']);

        $record = FuelRecord::create([
            'vehicle_id' => $validated['vehicle_id'],
            'record_year' => $validated['record_year'],
            'record_month' => $validated['record_month'],
            'transaction_date' => $validated['transaction_date'],
            'liters' => $validated['liters'],
            'expense_amount' => $validated['expense_amount'],
            'notes' => $validated['notes'] ?? null,
            'user_id' => $request->user()->user_id,
        ]);

        $this->saveStructuredData($record, $request);
        $this->saveFiles($record, $request);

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
        $managedVehicles = $request->user()->managedFuelAssets()->get();
        $fuelRecord->load(['receipt', 'withdrawalSlip', 'tripTicket', 'documents']);

        return view('fuel.records.edit', [
            'managedVehicles' => $managedVehicles,
            'record' => $fuelRecord,
        ]);
    }

    public function update(Request $request, FuelRecord $fuelRecord)
    {
        $this->ensureOwnsFuelRecord($request, $fuelRecord);
        $this->ensureManagesVehicle($request, $fuelRecord->vehicle_id);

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
        ]);

        $fuelRecord->update([
            'record_year' => $validated['record_year'],
            'record_month' => $validated['record_month'],
            'transaction_date' => $validated['transaction_date'],
            'liters' => $validated['liters'],
            'expense_amount' => $validated['expense_amount'],
            'notes' => $validated['notes'] ?? null,
        ]);
        $this->saveStructuredData($fuelRecord, $request);
        $this->saveFiles($fuelRecord, $request);

        $this->logFuelActivity('fuel_record_update', "Updated fuel record #{$fuelRecord->fuel_record_id}");

        return redirect()->route('fuel.records.index')->with('success', 'Fuel record updated.');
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

        // 2. Withdrawal Slip
        $slipData = $request->input('withdrawal_slip', []);
        // Auto-fill quantity from parent record liters if not provided
        if (empty($slipData['quantity'])) {
            $slipData['quantity'] = $record->liters;
        }
        $record->withdrawalSlip()->updateOrCreate(
            ['fuel_record_id' => $record->fuel_record_id],
            $slipData
        );

        // 3. Trip Ticket — auto-calculate gas_purchased_c = gas_balance_a + gas_issued_b
        $tripData = $request->input('trip_ticket', []);
        $a = (float) ($tripData['gas_balance_a'] ?? 0);
        $b = (float) ($tripData['gas_issued_b'] ?? 0);
        $tripData['gas_purchased_c'] = $a + $b;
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
                $path = $file->store('fuel-documents', 'public');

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

    public function archive(Request $request, FuelRecord $fuelRecord)
    {
        $this->ensureOwnsFuelRecord($request, $fuelRecord);
        $fuelRecord->update(['is_archived' => true]);

        $this->logFuelActivity('fuel_record_archive', "Archived fuel record #{$fuelRecord->fuel_record_id}");
        return back()->with('success', 'Fuel record archived.');
    }
}
