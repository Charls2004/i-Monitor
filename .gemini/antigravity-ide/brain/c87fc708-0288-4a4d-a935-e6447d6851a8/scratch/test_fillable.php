<?php
require __DIR__ . '/../../../vendor/autoload.php';
$app = require_once __DIR__ . '/../../../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$v = \App\Models\Vehicle::make([
    'file_no' => 'TEST_9999',
    'plate_number' => 'TST9999',
    'vehicle_type' => 'motorcycle',
    'classification_model' => 'Test Model',
    'assigned_to' => 'Test Dept',
    'specifications' => 'Test Specs',
    'status' => 'serviceable'
]);

print_r($v->toArray());
