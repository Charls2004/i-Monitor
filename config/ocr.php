<?php

return [
    'enabled' => env('OCR_ENABLED', true),
    'timeout' => (int) env('OCR_TIMEOUT', 120),
    'cleanup_days' => (int) env('OCR_CLEANUP_DAYS', 7),
    'gemini' => [
        'api_key' => env('GEMINI_API_KEY'),
        'model' => env('GEMINI_OCR_MODEL', 'gemini-3.5-flash-lite'),
        'fallback_model' => env('GEMINI_OCR_FALLBACK_MODEL', 'gemini-3.5-flash'),
        'base_url' => rtrim(env('GEMINI_API_URL', 'https://generativelanguage.googleapis.com/v1beta'), '/'),
    ],
];
