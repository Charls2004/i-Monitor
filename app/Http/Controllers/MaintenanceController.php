<?php

namespace App\Http\Controllers;

use App\Models\DefectReport;
use App\Models\DriverVehicleAssignment;
use App\Models\Document;
use App\Models\Expense;
use App\Models\Maintenance;
use App\Models\MaintenancePart;
use App\Models\Notification;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\VehicleFormOption;
use App\Models\ActivityLog;
use App\Services\MaintenanceRepairRemarkService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Exports\MaintenanceInspectionSheetExport;
use App\Exports\MaintenancePaidReportsExport;
use App\Exports\ReportConfig;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Facades\Excel;
use Illuminate\Validation\Rule;

class MaintenanceController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
            'sort' => ['nullable', 'in:latest,oldest,plate_number,cost_desc,cost_asc,paid,unpaid,repaired'],
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date', Rule::when($request->filled('date_from'), ['after_or_equal:date_from'])],
            'service_provider' => ['nullable', 'string', 'max:255'],
        ]);

        $query = Maintenance::with([
            'vehicle',
            'parts',
            'defectReport.items',
            'defectReport.reporter',
            'requestedBy',
            'documents' => function ($q) {
                $q->where('document_type', 'approved_receipt');
            },
        ])->whereNull('archived_at')
          ->whereHas('vehicle', function ($q) {
              $q->where('vehicle_type', '!=', 'machinery');
          });

        if ($search = ($filters['search'] ?? null)) {
            // Match the displayed reference, including its prefix and zero padding.
            $referenceExpression = $query->getConnection()->getDriverName() === 'sqlite'
                ? "printf('MRF-%04d', defect_report_id)"
                : "CONCAT('MRF-', LPAD(defect_report_id, GREATEST(4, CHAR_LENGTH(defect_report_id)), '0'))";

            $query->where(function ($q) use ($search, $referenceExpression) {
                $q->whereHas('vehicle', function ($vq) use ($search) {
                    $vq->where('plate_number', 'like', "%{$search}%")
                       ->orWhere('specifications', 'like', "%{$search}%")
                       ->orWhere('specific_vehicle_type', 'like', "%{$search}%")
                       ->orWhere('classification_model', 'like', "%{$search}%");
                })->orWhere('description', 'like', "%{$search}%")
                  ->orWhere('maintenance_id', $search);

                $q->orWhereHas('defectReport', function ($dq) use ($search, $referenceExpression) {
                    $dq->whereRaw("LOWER({$referenceExpression}) LIKE ?", ['%' . strtolower(trim($search)) . '%']);
                });
            });
        }

        $dateFrom = $filters['date_from'] ?? '';
        $dateTo = $filters['date_to'] ?? '';
        $serviceProvider = $filters['service_provider'] ?? '';

        if ($dateFrom !== '') {
            $query->whereDate('maintenance_date', '>=', $dateFrom);
        }
        if ($dateTo !== '') {
            $query->whereDate('maintenance_date', '<=', $dateTo);
        }
        if ($serviceProvider !== '') {
            $query->where('service_provider', $serviceProvider);
        }

        $sort = $filters['sort'] ?? 'latest';

        // Apply filters based on the sort parameter
        if ($sort === 'paid') {
            $query->where('is_paid', true);
        } elseif ($sort === 'unpaid') {
            $query->where('is_paid', false);
        } elseif ($sort === 'repaired') {
            $query->where('is_paid', false)->whereNotNull('repaired_at');
        }

        // Apply sorting based on the sort parameter
        if ($sort === 'oldest') {
            $query->oldest('maintenance_date');
        } elseif ($sort === 'plate_number') {
            // Sort by vehicle plate number ascending using a join
            $query->join('vehicles', 'maintenances.vehicle_id', '=', 'vehicles.vehicle_id')
                  ->orderBy('vehicles.plate_number', 'asc')
                  ->select('maintenances.*');
        } elseif ($sort === 'cost_desc') {
            $query->orderBy('total_cost', 'desc');
        } elseif ($sort === 'cost_asc') {
            $query->orderBy('total_cost', 'asc');
        } else {
            // Default and filters sort by latest date
            $query->latest('maintenance_date');
        }


        $departmentHeads = User::query()
            ->where('role', 'department_head')
            ->where('is_active', true)
            ->orderBy('department')
            ->orderBy('name')
            ->get(['user_id', 'name', 'department']);

        $drivers = User::query()
            ->where('role', 'driver')
            ->where('is_active', true)
            ->with(['driverVehicleAssignments.vehicle' => fn ($query) => $query->where('status', 'serviceable')])
            ->orderBy('name')
            ->get();

        $departmentDriverMap = $departmentHeads->mapWithKeys(function (User $head) use ($drivers) {
            return [$head->user_id => $drivers
                ->where('department', $head->department)
                ->map(fn (User $driver) => [
                    'user_id' => $driver->user_id,
                    'name' => $driver->name,
                ])->values()->all()];
        });

        $driverVehicleMap = $drivers->mapWithKeys(function (User $driver) {
            return [$driver->user_id => $driver->driverVehicleAssignments
                ->map(fn (DriverVehicleAssignment $assignment) => $assignment->vehicle)
                ->filter()
                ->map(fn (Vehicle $vehicle) => [
                    'vehicle_id' => $vehicle->vehicle_id,
                    'display' => $vehicle->display_identifier ?? $vehicle->plate_number,
                    'identifier' => $vehicle->vehicle_display_identifier,
                    'plate_number' => $vehicle->plate_number,
                    'serial_number' => $vehicle->serial_number,
                    'engine_number' => $vehicle->engine_number,
                    'model' => $vehicle->model ?? $vehicle->classification_model,
                ])->values()->all()];
        });

        $serviceProviders = $this->maintenanceServiceProviders();

        return view('maintenance.index', [
            'maintenances' => $query->orderBy('maintenances.maintenance_id', 'desc')->paginate(10)->withQueryString(),
            'search' => $search ?? '',
            'sort' => $sort,
            'dateFrom' => $dateFrom,
            'dateTo' => $dateTo,
            'serviceProvider' => $serviceProvider,
            'serviceProviders' => $serviceProviders,
            'departmentHeads' => $departmentHeads,
            'departmentDriverMap' => $departmentDriverMap,
            'driverVehicleMap' => $driverVehicleMap,
        ]);

    }

    public function archive(Request $request)
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
            'sort' => ['nullable', 'in:latest,oldest,plate_number,cost_desc,cost_asc,paid,unpaid'],
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date', Rule::when($request->filled('date_from'), ['after_or_equal:date_from'])],
            'service_provider' => ['nullable', 'string', 'max:255'],
        ]);

        $query = Maintenance::with([
            'vehicle',
            'parts',
            'documents' => function ($q) {
                $q->where('document_type', 'approved_receipt');
            },
        ])->whereNotNull('archived_at');

        if ($search = ($filters['search'] ?? null)) {
            $query->where(function ($q) use ($search) {
                $q->whereHas('vehicle', function ($vq) use ($search) {
                    $vq->where('plate_number', 'like', "%{$search}%")
                       ->orWhere('specifications', 'like', "%{$search}%")
                       ->orWhere('specific_vehicle_type', 'like', "%{$search}%")
                       ->orWhere('classification_model', 'like', "%{$search}%");
                })->orWhere('description', 'like', "%{$search}%")
                  ->orWhere('maintenance_id', $search);
            });
        }

        $dateFrom = $filters['date_from'] ?? '';
        $dateTo = $filters['date_to'] ?? '';
        $serviceProvider = $filters['service_provider'] ?? '';

        if ($dateFrom !== '') {
            $query->whereDate('maintenance_date', '>=', $dateFrom);
        }
        if ($dateTo !== '') {
            $query->whereDate('maintenance_date', '<=', $dateTo);
        }
        if ($serviceProvider !== '') {
            $query->where('service_provider', $serviceProvider);
        }

        $sort = $filters['sort'] ?? 'latest';

        // Apply filters based on the sort parameter
        if ($sort === 'paid') {
            $query->where('is_paid', true);
        } elseif ($sort === 'unpaid') {
            $query->where('is_paid', false);
        }

        // Apply sorting based on the sort parameter
        if ($sort === 'oldest') {
            $query->oldest('maintenance_date');
        } elseif ($sort === 'plate_number') {
            $query->join('vehicles', 'maintenances.vehicle_id', '=', 'vehicles.vehicle_id')
                  ->orderBy('vehicles.plate_number', 'asc')
                  ->select('maintenances.*');
        } elseif ($sort === 'cost_desc') {
            $query->orderBy('total_cost', 'desc');
        } elseif ($sort === 'cost_asc') {
            $query->orderBy('total_cost', 'asc');
        } else {
            $query->latest('maintenance_date');
        }

        return view('maintenance.archive', [
            'maintenances' => $query->paginate(20)->withQueryString(),
            'vehicles' => Vehicle::orderBy('plate_number')->get(),
            'search' => $search ?? '',
            'sort' => $sort,
            'dateFrom' => $dateFrom,
            'dateTo' => $dateTo,
            'serviceProvider' => $serviceProvider,
            'serviceProviders' => $this->maintenanceServiceProviders(),
        ]);
    }

    public function archiveRecord(Maintenance $maintenance)
    {
        if (!$maintenance->is_paid) {
            return redirect()->back()->with('error', 'Only paid maintenance records can be archived.');
        }

        $maintenance->update(['archived_at' => now()]);

        ActivityLog::create([
            'user_id' => auth()->id(),
            'action' => 'maintenance_archived',
            'description' => "Archived maintenance #{$maintenance->maintenance_id} for vehicle {$this->maintenanceVehicleIdentifier($maintenance)}.",
        ]);

        return redirect()->route('maintenance.index')->with('success', 'Maintenance record archived successfully.');
    }

    public function restore(Maintenance $maintenance)
    {
        $maintenance->update(['archived_at' => null]);

        ActivityLog::create([
            'user_id' => auth()->id(),
            'action' => 'maintenance_restored',
            'description' => "Restored maintenance #{$maintenance->maintenance_id} for vehicle {$this->maintenanceVehicleIdentifier($maintenance)}.",
        ]);

        return redirect()->route('maintenance.archive')->with('success', 'Maintenance record restored successfully.');
    }

    public function markRepaired(Maintenance $maintenance, MaintenanceRepairRemarkService $repairRemarks)
    {
        DB::transaction(function () use ($maintenance, $repairRemarks): void {
            $record = Maintenance::query()->whereKey($maintenance->getKey())->lockForUpdate()->firstOrFail();
            if ($record->is_paid || $record->archived_at) {
                abort(409, 'Only active unpaid maintenance can be marked repaired.');
            }
            if ($record->repaired_at) {
                return;
            }

            $record->update(['repaired_at' => now(), 'repaired_by' => auth()->id()]);
            $repairRemarks->clearIfFinished($record, auth()->id());
        });

        return back()->with('success', 'Vehicle marked as repaired. Payment is still pending.');
    }

    public function store(Request $request, MaintenanceRepairRemarkService $repairRemarks)
    {
        $validated = $request->validate([
            'vehicle_id' => ['required', Rule::exists('vehicles', 'vehicle_id')->where('status', 'serviceable')],
            'description' => 'required|string',
            'maintenance_date' => 'required|date',
            'document' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:5120',
            'from_defect_id' => 'nullable|exists:vehicle_defect_reports,defect_report_id'
        ]);

        $maintenance = DB::transaction(function () use ($validated, $repairRemarks): Maintenance {
            $maintenance = Maintenance::create([
                'vehicle_id' => $validated['vehicle_id'],
                'defect_report_id' => $validated['from_defect_id'] ?? null,
                'requested_by' => auth()->id(),
                'description' => $validated['description'],
                'inspection_type' => 'pre_inspection',
                'maintenance_date' => $validated['maintenance_date'],
                'total_cost' => 0,
                'is_done' => false,
                'is_paid' => false,
            ]);
            $repairRemarks->add($maintenance, auth()->id());

            return $maintenance;
        });

        // Link the defect report if provided
        if (!empty($validated['from_defect_id'])) {
            $defect = DefectReport::find($validated['from_defect_id']);
            if ($defect) {
                $defect->update([
                    'maintenance_id' => $maintenance->maintenance_id,
                    'status'         => 'maintenance_created'
                ]);

                // Notify driver that maintenance has started
                Notification::create([
                    'user_id'    => $defect->reported_by,
                    'vehicle_id' => $defect->vehicle_id,
                    'title'      => 'Maintenance Started',
                    'message'    => "Maintenance work has started for your reported issue on vehicle " . ($defect->vehicle->vehicle_display_identifier ?? '—') . ".",
                    'sent_at'    => now(),
                ]);
            }
        }

        if ($request->hasFile('document')) {
            $path = $request->file('document')->store('maintenance-documents', 'local');
            Document::create([
                'maintenance_id' => $maintenance->maintenance_id,
                'vehicle_id' => $maintenance->vehicle_id,
                'document_type' => 'request_form',
                'file_path' => $path,
            ]);
        }

        return back()->with('success', 'Maintenance request submitted.');
    }

    public function edit(Maintenance $maintenance)
    {
        return view('maintenance.edit', compact('maintenance'));
    }

    public function update(Request $request, Maintenance $maintenance, MaintenanceRepairRemarkService $repairRemarks)
    {
        $validated = $request->validate([
            'description' => ['required', 'string'],
            'inspection_type' => ['required', 'in:pre_inspection,post_inspection,waste_material,equipment_ledger'],
            'maintenance_date' => ['required', 'date'],
            'total_cost' => ['required', 'numeric', 'min:0'],
            'is_done' => ['nullable', 'boolean'],
            'is_paid' => ['nullable', 'boolean'],
            'receipt' => [Rule::requiredIf($request->boolean('is_paid') && ! $maintenance->documents()->where('document_type', 'approved_receipt')->exists()), 'nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:10240'],
        ]);

        DB::transaction(function () use ($maintenance, $validated, $request, $repairRemarks): void {
            $maintenance->update([
                'description' => $validated['description'],
                'inspection_type' => $validated['inspection_type'],
                'maintenance_date' => $validated['maintenance_date'],
                'total_cost' => $validated['total_cost'],
                'is_done' => $request->has('is_done'),
                'is_paid' => $request->boolean('is_paid'),
            ]);
            if ($maintenance->is_paid) {
                $repairRemarks->clearIfFinished($maintenance, auth()->id());
            }
        });

        if ($request->hasFile('receipt')) {
            $path = $request->file('receipt')->store('maintenance-documents', 'local');
            Document::create([
                'maintenance_id' => $maintenance->maintenance_id,
                'vehicle_id' => $maintenance->vehicle_id,
                'document_type' => 'approved_receipt',
                'file_path' => $path,
            ]);
        }

        if ($maintenance->is_done && $maintenance->is_paid) {
            return redirect()->route('maintenance.index')->with('success', 'Maintenance updated and marked as done & paid. You can now download the report.');
        }

        return redirect()->route('maintenance.index')->with('success', 'Maintenance updated.');
    }

    public function export(Maintenance $maintenance)
    {
        if (! $maintenance->is_paid) {
            return redirect()->route('maintenance.index')->with('error', 'Reports are available after payment is recorded.');
        }

        return $this->downloadAllReports($maintenance);
    }

    public function exportReport(Maintenance $maintenance, string $reportType)
    {
        if (! $maintenance->is_paid) {
            return redirect()->route('maintenance.index')->with('error', 'Reports are available after payment is recorded.');
        }

        abort_unless(array_key_exists($reportType, ReportConfig::maintenanceInspectionTypes()), 404);

        $maintenance->load(['vehicle', 'parts']);
        $label = ReportConfig::maintenanceInspectionTypes()[$reportType];
        $plate = Str::slug($maintenance->vehicle->maintenance_identifier, '_');

        return Excel::download(
            new MaintenanceInspectionSheetExport($maintenance, $reportType, $label),
            "maintenance_{$maintenance->maintenance_id}_{$plate}_{$reportType}.xlsx"
        );
    }

    private function downloadAllReports(Maintenance $maintenance)
    {
        $maintenance->load(['vehicle', 'parts']);
        $plate = Str::slug($maintenance->vehicle->maintenance_identifier, '_');

        return Excel::download(
            new MaintenancePaidReportsExport($maintenance),
            "maintenance_{$maintenance->maintenance_id}_{$plate}_all_reports.xlsx"
        );
    }

    private function generateAndStoreReports(Maintenance $maintenance): void
    {
        $maintenance->load(['vehicle', 'parts']);
        $plate = Str::slug($maintenance->vehicle->maintenance_identifier, '_');
        $path = "maintenance-reports/maintenance_{$maintenance->maintenance_id}_{$plate}_all_reports.xlsx";

        Excel::store(
            new MaintenancePaidReportsExport($maintenance),
            $path,
            'local'
        );

    }

    public function markPaid(Request $request, Maintenance $maintenance, MaintenanceRepairRemarkService $repairRemarks)
    {
        if ($maintenance->is_paid) {
            return back()->with('error', 'This maintenance record is already marked as paid.');
        }

        $validated = $request->validate([
            'total_cost' => ['required', 'numeric', 'min:0'],
            'service_provider' => ['required', 'string', 'max:255'],
            'receipt' => ['required', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:10240'],
            'parts' => ['required', 'array', 'min:1'],
            'parts.*.part_name' => ['required', 'string', 'max:255'],
            'parts.*.quantity' => ['nullable', 'integer', 'min:1'],
            'parts.*.unit_price' => ['nullable', 'numeric', 'min:0'],
            'parts.*.cost' => ['nullable', 'numeric', 'min:0'],
        ]);

        $maintenance->parts()->delete();

        $totalCost = 0;
        foreach ($validated['parts'] as $part) {
            $quantity = max(1, (int) ($part['quantity'] ?? 1));
            $unitPrice = (float) ($part['unit_price'] ?? 0);
            $lineCost = round($quantity * $unitPrice, 2);

            MaintenancePart::create([
                'maintenance_id' => $maintenance->maintenance_id,
                'part_name' => $part['part_name'],
                'quantity' => $quantity,
                'cost' => $lineCost,
            ]);

            $totalCost += $lineCost;
        }

        $path = $request->file('receipt')->store('maintenance-documents', 'local');
        Document::create([
            'maintenance_id' => $maintenance->maintenance_id,
            'vehicle_id' => $maintenance->vehicle_id,
            'document_type' => 'approved_receipt',
            'file_path' => $path,
        ]);

        DB::transaction(function () use ($maintenance, $totalCost, $validated, $repairRemarks): void {
            $maintenance->update([
                'total_cost' => round($totalCost, 2),
                'is_paid' => true,
                'is_done' => true,
                'service_provider' => $validated['service_provider'],
            ]);
            $repairRemarks->clearIfFinished($maintenance, auth()->id());
        });

        ActivityLog::create([
            'user_id' => auth()->id(),
            'action' => 'maintenance_marked_paid',
            'description' => "Marked maintenance #{$maintenance->maintenance_id} for vehicle {$this->maintenanceVehicleIdentifier($maintenance)} as paid.",
        ]);

        // Notify driver if this was linked to a defect report
        $defect = DefectReport::where('maintenance_id', $maintenance->maintenance_id)->first();
        if ($defect) {
            Notification::create([
                'user_id'    => $defect->reported_by,
                'vehicle_id' => $defect->vehicle_id,
                'title'      => 'Vehicle Ready',
                'message'    => "Vehicle " . ($maintenance->vehicle->vehicle_display_identifier ?? '—') . " has been serviced and is ready for use.",
                'sent_at'    => now(),
            ]);
        }

        Expense::create([
            'vehicle_id' => $maintenance->vehicle_id,
            'category' => 'maintenance',
            'amount' => $maintenance->total_cost,
            'expense_date' => $maintenance->maintenance_date,
            'remarks' => 'Recorded when maintenance was marked as paid.',
        ]);

        $maintenance = $maintenance->fresh(['vehicle', 'parts']);
        $this->generateAndStoreReports($maintenance);

        return back()
            ->with('success', 'Payment recorded. Pre-maintenance, post-maintenance, waste material, and equipment ledger reports have been generated.')
            ->with('reports_ready', $maintenance->maintenance_id);
    }

    public function destroy(Maintenance $maintenance)
    {
        $maintenance->delete();
        return back()->with('success', 'Maintenance deleted.');
    }

    public function storeServiceProvider(Request $request): \Illuminate\Http\JsonResponse
    {
        $validated = $request->validate([
            'value' => ['required', 'string', 'max:255', 'regex:/\S/u'],
        ]);
        $value = Str::squish($validated['value']);
        VehicleFormOption::firstOrCreate(['category' => 'maintenance_service_provider', 'value' => $value]);

        return response()->json(['value' => $value]);
    }

    private function maintenanceServiceProviders(): \Illuminate\Support\Collection
    {
        return Maintenance::query()
            ->whereNotNull('service_provider')
            ->where('service_provider', '!=', '')
            ->whereHas('vehicle', fn ($query) => $query->where('vehicle_type', '!=', 'machinery'))
            ->distinct()
            ->orderBy('service_provider')
            ->pluck('service_provider')
            ->merge(VehicleFormOption::where('category', 'maintenance_service_provider')->pluck('value'))
            ->unique(fn ($value) => mb_strtolower($value))
            ->sort(SORT_NATURAL | SORT_FLAG_CASE)
            ->values();
    }

    private function maintenanceVehicleIdentifier(Maintenance $maintenance): string
    {
        $maintenance->loadMissing('vehicle');

        return $maintenance->vehicle?->vehicle_display_identifier
            ?? $maintenance->vehicle?->plate_number
            ?? 'unknown vehicle';
    }
}
