<?php

namespace App\Http\Controllers;

use App\Models\FuelDocument;
use App\Models\FuelRecord;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class FuelDocumentController extends FuelController
{
    public function index(Request $request)
    {
        $user = $request->user();
        $vehicleId = $request->input('vehicle_id');

        $query = FuelDocument::with(['vehicle', 'fuelRecord'])
            ->where('user_id', $user->user_id);

        if ($vehicleId) {
            $this->ensureManagesVehicle($request, (int) $vehicleId);
            $query->where('vehicle_id', $vehicleId);
        }

        $documents = $query->latest()->get();

        $managedVehicles = $user->managedFuelAssets()
            ->get()
            ->sortBy(fn ($v) => $v->fuel_identifier)
            ->values();

        $fuelRecords = FuelRecord::where('user_id', $user->user_id)
            ->with('vehicle')
            ->orderByDesc('record_year')
            ->orderByDesc('record_month')
            ->get();

        return view('fuel.documents.index', [
            'documents' => $documents,
            'managedVehicles' => $managedVehicles,
            'fuelRecords' => $fuelRecords,
            'vehicleId' => $vehicleId,
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'vehicle_id' => ['required', 'integer', 'exists:vehicles,vehicle_id'],
            'fuel_record_id' => ['nullable', 'integer', 'exists:fuel_records,fuel_record_id'],
            'document_type' => ['required', 'in:receipt,withdrawal_slip,trip_ticket,other'],
            'document' => ['required', 'file', 'mimes:jpg,jpeg,png,gif,webp,pdf', 'max:5120'],
        ]);

        $this->ensureManagesVehicle($request, (int) $validated['vehicle_id']);

        if (! empty($validated['fuel_record_id'])) {
            $record = FuelRecord::findOrFail($validated['fuel_record_id']);
            $this->ensureOwnsFuelRecord($request, $record);
            abort_unless($record->vehicle_id === (int) $validated['vehicle_id'], 422, 'Fuel record does not match selected asset.');
        }

        $file = $request->file('document');
        $path = $file->store('fuel_docs', 'local');

        $doc = FuelDocument::create([
            'user_id' => $request->user()->user_id,
            'vehicle_id' => $validated['vehicle_id'],
            'fuel_record_id' => $validated['fuel_record_id'] ?? null,
            'document_type' => $validated['document_type'],
            'file_path' => $path,
            'original_filename' => $file->getClientOriginalName(),
        ]);

        $vehicle = $doc->vehicle;
        $this->logFuelActivity(
            'fuel_document_upload',
            "Uploaded fuel document for {$vehicle?->fuel_identifier}: {$doc->original_filename}"
        );

        return back()->with('success', 'Fuel document uploaded.');
    }

    public function destroy(Request $request, FuelDocument $fuelDocument)
    {
        abort_unless($fuelDocument->user_id === $request->user()->user_id, 403);

        Storage::disk('local')->delete($fuelDocument->file_path);

        $this->logFuelActivity(
            'fuel_document_delete',
            "Deleted fuel document #{$fuelDocument->fuel_document_id}: {$fuelDocument->original_filename}"
        );

        $fuelDocument->delete();

        return back()->with('success', 'Document removed.');
    }

    public function download(Request $request, FuelDocument $fuelDocument)
    {
        // Must be the owner to download, or we can check if they manage the vehicle.
        // For now, only the owner fuel staff who uploaded or manages it should access.
        $this->ensureManagesVehicle($request, $fuelDocument->vehicle_id);

        if (!Storage::disk('local')->exists($fuelDocument->file_path)) {
            // fallback to public disk in case it was stored there previously
            if (Storage::disk('public')->exists($fuelDocument->file_path)) {
                return Storage::disk('public')->download($fuelDocument->file_path, $fuelDocument->original_filename);
            }
            abort(404, 'File not found on server.');
        }

        return Storage::disk('local')->download($fuelDocument->file_path, $fuelDocument->original_filename);
    }
}
