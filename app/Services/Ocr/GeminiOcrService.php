<?php

namespace App\Services\Ocr;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class GeminiOcrService
{
    /**
     * Extract registration data with Gemini and expose it in the application's
     * existing OCR payload shape so VehicleRegistrationParser can remain unchanged.
     *
     * @return array{text: string, lines: list<string>, key_values: list<array{key: string, value: string}>}
     */
    public function extract(UploadedFile $file, string $documentType, ?string $model = null): array
    {
        if (! config('ocr.enabled')) {
            throw new RuntimeException('OCR is disabled.');
        }

        $apiKey = config('ocr.gemini.api_key');
        $model ??= config('ocr.gemini.model');

        if (! is_string($apiKey) || $apiKey === '') {
            throw new RuntimeException('Gemini OCR is not configured.');
        }

        if (! is_string($model) || $model === '') {
            throw new RuntimeException('Gemini OCR model is not configured.');
        }

        $contents = base64_encode((string) file_get_contents($file->getRealPath()));
        $mimeType = $file->getMimeType() ?: 'image/jpeg';

        $response = Http::timeout(config('ocr.timeout'))
            ->acceptJson()
            ->withHeader('x-goog-api-key', $apiKey)
            ->post(sprintf(
                '%s/models/%s:generateContent',
                config('ocr.gemini.base_url'),
                $model,
            ), [
                'contents' => [[
                    'parts' => [
                        ['text' => $this->prompt($documentType)],
                        ['inline_data' => ['mime_type' => $mimeType, 'data' => $contents]],
                    ],
                ]],
                'generationConfig' => [
                    'temperature' => 0,
                    'responseMimeType' => 'application/json',
                    'responseSchema' => $this->responseSchema(),
                ],
            ]);

        if (! $response->successful()) {
            $message = $response->json('error.message') ?? 'Gemini OCR request failed.';
            throw new RuntimeException(is_string($message) ? $message : 'Gemini OCR request failed.');
        }

        $text = $response->json('candidates.0.content.parts.0.text');
        $fields = is_string($text) ? json_decode($text, true) : null;

        if (! is_array($fields)) {
            throw new RuntimeException('Gemini OCR returned an invalid response.');
        }

        $keyValues = [];
        foreach (['or_number', 'cr_number', 'registration_issue_date', 'engine_number', 'chassis_number', 'mv_file_number', 'conduction_sticker', 'insurance_provider', 'insurance_policy_number', 'insurance_issue_date', 'insurance_expiry_date'] as $field) {
            $value = trim((string) ($fields[$field] ?? ''));
            if ($value !== '') {
                $keyValues[] = ['key' => str_replace('_', ' ', $field), 'value' => $value];
            }
        }

        return [
            'text' => implode("\n", array_map(fn (array $pair) => "{$pair['key']}: {$pair['value']}", $keyValues)),
            'lines' => [],
            'key_values' => $keyValues,
        ];
    }

    private function prompt(string $documentType): string
    {
        return <<<PROMPT
You extract data from Philippine vehicle registration documents. The uploaded file is a {$documentType}.
Read the document and return only the requested values. Preserve letters, digits, and hyphens exactly as printed. Never infer or invent a value; use an empty string when it is missing or unclear.

Field rules:
- or_number: Official Receipt number; populate only for an Official Receipt.
- cr_number: Certificate of Registration number or MV File Number; populate only for a Certificate of Registration.
- registration_issue_date: date issued or registration date, exactly as displayed.
- engine_number: engine or motor number.
- chassis_number: chassis number, VIN, or serial number.
- mv_file_number: MV File Number, if present.
- conduction_sticker: Conduction Sticker Number, if present.
- insurance_provider: insurance company name.
- insurance_policy_number: policy number, certificate number, or policy reference explicitly labeled as such.
- insurance_issue_date: policy effective, issue, or start date.
- insurance_expiry_date: policy expiry, expiration, end, or due date.

Do not substitute a transaction, reference, certificate, or plate number for another field. Return JSON only.
PROMPT;
    }

    /** @return array<string, mixed> */
    private function responseSchema(): array
    {
        $properties = [];
        foreach (['or_number', 'cr_number', 'registration_issue_date', 'engine_number', 'chassis_number', 'mv_file_number', 'conduction_sticker', 'insurance_provider', 'insurance_policy_number', 'insurance_issue_date', 'insurance_expiry_date'] as $field) {
            $properties[$field] = ['type' => 'STRING'];
        }

        return ['type' => 'OBJECT', 'properties' => $properties, 'required' => array_keys($properties)];
    }
}
