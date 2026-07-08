<?php

namespace App\Services\Ocr;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class PaddleStructureOcrService
{
    /**
     * @return array{text?: string, lines?: list<string>, key_values?: list<array{key?: string, value?: string}>}
     */
    public function extract(UploadedFile $file, string $documentType): array
    {
        if (! config('ocr.enabled')) {
            throw new RuntimeException('OCR is disabled.');
        }

        $response = Http::timeout(config('ocr.timeout'))
            ->attach(
                'file',
                fopen($file->getRealPath(), 'r'),
                $file->getClientOriginalName()
            )
            ->post(config('ocr.url').'/extract', [
                'document_type' => $documentType,
            ]);

        if (! $response->successful()) {
            $message = $response->json('detail') ?? $response->json('message') ?? $response->body();
            throw new RuntimeException(is_string($message) ? $message : 'OCR service request failed.');
        }

        $payload = $response->json();

        if (! is_array($payload)) {
            throw new RuntimeException('OCR service returned an invalid response.');
        }

        return [
            'text' => $payload['text'] ?? '',
            'lines' => $payload['lines'] ?? [],
            'key_values' => $payload['key_values'] ?? [],
        ];
    }
}
