<?php

namespace App\Services;

use App\Models\Document;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class VehicleDocumentService
{
    /**
     * @param  array<string, string>  $fieldMap  Request field => document_type
     */
    public function uploadFromRequest(Request $request, int $vehicleId, array $fieldMap): void
    {
        foreach ($fieldMap as $field => $documentType) {
            if ($request->hasFile($field)) {
                $this->upload($vehicleId, $documentType, $request->file($field));
            }
        }
    }

    public function upload(int $vehicleId, string $documentType, UploadedFile $file): Document
    {
        $existing = Document::where('vehicle_id', $vehicleId)
            ->where('document_type', $documentType)
            ->first();

        if ($existing) {
            Storage::disk('public')->delete($existing->file_path);
            $existing->delete();
        }

        $path = $file->store('documents', 'public');

        return Document::create([
            'vehicle_id' => $vehicleId,
            'document_type' => $documentType,
            'file_path' => $path,
        ]);
    }
}
