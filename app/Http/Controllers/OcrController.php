<?php

namespace App\Http\Controllers;

use App\Services\Ocr\PaddleStructureOcrService;
use App\Services\VehicleRegistrationParser;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Throwable;

class OcrController extends Controller
{
    public function extractRegistration(Request $request, PaddleStructureOcrService $ocrService): JsonResponse
    {
        $validated = $request->validate([
            'document_type' => ['required', 'in:or_document,cr_document'],
            'file' => ['required', 'file', 'mimes:jpg,jpeg,png,gif,webp,pdf', 'max:5120'],
        ]);

        try {
            $raw = $ocrService->extract($validated['file'], $validated['document_type']);
            $parsed = VehicleRegistrationParser::parse($validated['document_type'], $raw);

            return response()->json([
                'success' => true,
                'document_type' => $validated['document_type'],
                'fields' => $parsed['fields'],
                'filled' => $parsed['filled'],
                'missing' => $parsed['missing'],
            ]);
        } catch (Throwable $exception) {
            report($exception);

            return response()->json([
                'success' => false,
                'message' => 'Unable to read the document. Please enter the details manually.',
            ], 422);
        }
    }
}
