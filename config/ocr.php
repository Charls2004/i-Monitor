<?php

return [
    'enabled' => env('OCR_ENABLED', true),
    'url' => rtrim(env('OCR_SERVICE_URL', 'http://127.0.0.1:8090'), '/'),
    'timeout' => (int) env('OCR_TIMEOUT', 120),
];
