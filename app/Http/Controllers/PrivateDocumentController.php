<?php

namespace App\Http\Controllers;

use App\Models\Document;
use App\Models\FuelDocument;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PrivateDocumentController extends Controller
{
    public function show(Document $document): StreamedResponse
    {
        Gate::authorize('view', $document);

        return $this->respond($document->file_path, $this->documentFilename($document));
    }

    public function download(Document $document): StreamedResponse
    {
        Gate::authorize('download', $document);

        return $this->respond($document->file_path, $this->documentFilename($document), true);
    }

    public function showFuel(FuelDocument $fuelDocument): StreamedResponse
    {
        Gate::authorize('view', $fuelDocument);

        return $this->respond(
            $fuelDocument->file_path,
            $this->safeFilename($fuelDocument->original_filename, $fuelDocument->file_path)
        );
    }

    public function downloadFuel(FuelDocument $fuelDocument): StreamedResponse
    {
        Gate::authorize('download', $fuelDocument);

        return $this->respond(
            $fuelDocument->file_path,
            $this->safeFilename($fuelDocument->original_filename, $fuelDocument->file_path),
            true
        );
    }

    private function respond(string $path, string $filename, bool $download = false): StreamedResponse
    {
        $disk = Storage::disk('local');

        abort_unless($disk->exists($path), 404, 'File not found on server.');

        $headers = [
            'Content-Type' => $disk->mimeType($path) ?: 'application/octet-stream',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store, max-age=0',
        ];

        return $download
            ? $disk->download($path, $filename, $headers)
            : $disk->response($path, $filename, $headers);
    }

    private function documentFilename(Document $document): string
    {
        $extension = pathinfo($document->file_path, PATHINFO_EXTENSION);
        $base = preg_replace('/[^A-Za-z0-9_-]+/', '-', $document->label) ?: 'document';

        return $extension ? "{$base}.{$extension}" : $base;
    }

    private function safeFilename(?string $original, string $path): string
    {
        $filename = basename((string) $original);

        return $filename !== '' ? $filename : basename($path);
    }
}
