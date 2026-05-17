<?php

namespace App\Http\Controllers;

use App\Models\Document;
use App\Models\Expense;
use App\Models\Maintenance;
use App\Models\MaintenancePart;
use App\Models\Vehicle;
use Illuminate\Http\Request;
use App\Exports\GenericReportExport;
use App\Exports\ReportConfig;
use Maatwebsite\Excel\Facades\Excel;

class MaintenanceController extends Controller
{
    public function index(Request $request)
    {
        $query = Maintenance::with(['vehicle', 'parts'])->latest();
        if ($search = $request->input('search')) {
            $query->whereHas('vehicle', function($q) use ($search) {
                $q->where('plate_number', 'like', "%{$search}%")
                  ->orWhere('id', $search);
            });
        }

        return view('maintenance.index', [
            'maintenances' => $query->get(),
            'vehicles' => Vehicle::orderBy('plate_number')->get(),
            'search' => $search ?? '',
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'vehicle_id' => ['required', 'exists:vehicles,id'],
            'description' => ['required', 'string'],
            'inspection_type' => ['required', 'in:pre_inspection,post_inspection,waste_material,equipment_ledger'],
            'maintenance_date' => ['required', 'date'],
            'part_name' => ['nullable', 'string', 'max:255'],
            'quantity' => ['nullable', 'integer', 'min:1'],
            'cost' => ['nullable', 'numeric', 'min:0'],
            'document' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:4096'],
        ]);

        $partCost = (float) ($validated['cost'] ?? 0);
        $maintenance = Maintenance::create([
            'vehicle_id' => $validated['vehicle_id'],
            'requested_by' => auth()->id(),
            'description' => $validated['description'],
            'inspection_type' => $validated['inspection_type'],
            'maintenance_date' => $validated['maintenance_date'],
            'total_cost' => $partCost,
        ]);

        if (! empty($validated['part_name'])) {
            MaintenancePart::create([
                'maintenance_id' => $maintenance->id,
                'part_name' => $validated['part_name'],
                'quantity' => (int) ($validated['quantity'] ?? 1),
                'cost' => $partCost,
            ]);
        }

        if ($request->hasFile('document')) {
            $path = $request->file('document')->store('maintenance_docs', 'public');
            Document::create([
                'maintenance_id' => $maintenance->id,
                'vehicle_id' => $maintenance->vehicle_id,
                'document_type' => 'request_form',
                'file_path' => $path,
            ]);
        }

        Expense::create([
            'vehicle_id' => $maintenance->vehicle_id,
            'category' => 'maintenance',
            'amount' => $maintenance->total_cost,
            'expense_date' => $maintenance->maintenance_date,
            'remarks' => 'Auto-generated from maintenance entry.',
        ]);

        return back()->with('success', 'Maintenance activity recorded.');
    }

    public function edit(Maintenance $maintenance)
    {
        return view('maintenance.edit', compact('maintenance'));
    }

    public function update(Request $request, Maintenance $maintenance)
    {
        $validated = $request->validate([
            'description' => ['required', 'string'],
            'inspection_type' => ['required', 'in:pre_inspection,post_inspection,waste_material,equipment_ledger'],
            'maintenance_date' => ['required', 'date'],
            'total_cost' => ['required', 'numeric', 'min:0'],
            'is_done' => ['nullable', 'boolean'],
            'is_paid' => ['nullable', 'boolean'],
            'receipt' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:4096'],
        ]);

        $maintenance->update([
            'description' => $validated['description'],
            'inspection_type' => $validated['inspection_type'],
            'maintenance_date' => $validated['maintenance_date'],
            'total_cost' => $validated['total_cost'],
            'is_done' => $request->has('is_done'),
            'is_paid' => $request->has('is_paid'),
        ]);

        if ($request->hasFile('receipt')) {
            $path = $request->file('receipt')->store('maintenance_docs', 'public');
            Document::create([
                'maintenance_id' => $maintenance->id,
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
        $config = ReportConfig::for('maintenance');
        $rows = collect([$maintenance->load('vehicle')]);

        return Excel::download(
            new GenericReportExport($rows, $config),
            "maintenance_{$maintenance->id}_report.xlsx"
        );
    }

    public function markPaid(Maintenance $maintenance)
    {
        $maintenance->update(['is_paid' => true]);
        return back()->with('success', 'Maintenance marked as paid directly from dashboard.');
    }

    public function destroy(Maintenance $maintenance)
    {
        $maintenance->delete();
        return back()->with('success', 'Maintenance deleted.');
    }
}
