<?php

namespace App\Http\Controllers;

use App\Services\Ocr\GeminiOcrService;
use App\Services\VehicleRegistrationParser;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Throwable;

class OcrController extends Controller
{
    public function extractRegistration(Request $request, GeminiOcrService $ocrService): JsonResponse
    {
        $validated = $request->validate([
            'document_type' => ['required', 'in:or_document,cr_document,insurance_document'],
            'file' => ['required', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
        ]);

        try {
            $raw = $ocrService->extract($validated['file'], $validated['document_type']);
            $parsed = VehicleRegistrationParser::parse($validated['document_type'], $raw);
            $model = config('ocr.gemini.model');

            // A low number of extracted fields is the practical signal for a blurry
            // or difficult document. Retry it once with the stronger model only then.
            if ($this->needsFallback($validated['document_type'], $parsed)) {
                $fallbackModel = config('ocr.gemini.fallback_model');

                if (is_string($fallbackModel) && $fallbackModel !== '' && $fallbackModel !== $model) {
                    try {
                        $fallbackRaw = $ocrService->extract($validated['file'], $validated['document_type'], $fallbackModel);
                        $fallbackParsed = VehicleRegistrationParser::parse($validated['document_type'], $fallbackRaw);

                        if (count($fallbackParsed['filled']) > count($parsed['filled'])) {
                            $parsed = $fallbackParsed;
                            $model = $fallbackModel;
                        }
                    } catch (Throwable $fallbackException) {
                        report($fallbackException);
                    }
                }
            }

            return response()->json([
                'success' => true,
                'document_type' => $validated['document_type'],
                'fields' => $parsed['fields'],
                'filled' => $parsed['filled'],
                'missing' => $parsed['missing'],
                'ocr_model' => $model,
            ]);
        } catch (Throwable $exception) {
            report($exception);

            return response()->json([
                'success' => false,
                'message' => 'Unable to read the document. Please enter the details manually.',
            ], 422);
        }
    }

    /**
     * Do not spend a second request on clear documents. These minimums let
     * Flash-Lite handle routine scans while retrying likely unreadable ones.
     *
     * @param  array{filled: list<string>}  $parsed
     */
    private function needsFallback(string $documentType, array $parsed): bool
    {
        $minimumFields = [
            'or_document' => 1,
            'cr_document' => 3,
            'insurance_document' => 3,
        ];

        return count($parsed['filled']) < ($minimumFields[$documentType] ?? PHP_INT_MAX);
    }
}
