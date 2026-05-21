<?php
require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Http\Kernel::class);
$kernel->bootstrap();

use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

$tables = Schema::getTables();
echo "Tables in database:\n";
foreach ($tables as $table) {
    // Schema::getTables() returns array of arrays/objects in Laravel 11/12
    $tableName = is_array($table) ? ($table['name'] ?? null) : ($table->name ?? $table);
    echo "- " . $tableName . " (Count: " . DB::table($tableName)->count() . ")\n";
}
