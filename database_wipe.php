<?php
require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Http\Kernel::class);
$kernel->bootstrap();

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// Get all table names
$tables = DB::select('SHOW TABLES');
$tableKey = array_keys((array)$tables[0])[0]; // first column name

// Disable foreign key checks
DB::statement('SET FOREIGN_KEY_CHECKS=0');

$truncated = [];
foreach ($tables as $table) {
    $tableName = $table->$tableKey;
    try {
        DB::table($tableName)->truncate();
        $truncated[] = $tableName;
    } catch (Exception $e) {
        echo "Failed to truncate $tableName: " . $e->getMessage() . "\n";
    }
}

// Re-enable foreign key checks
DB::statement('SET FOREIGN_KEY_CHECKS=1');

echo "Database wipe complete. Tables truncated: " . implode(', ', $truncated) . "\n";
?>
