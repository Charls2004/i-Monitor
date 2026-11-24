<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        DB::table('vehicle_defect_reports')
            ->where('severity', 'high')
            ->update(['severity' => 'critical']);
    }

    public function down(): void
    {
        // The original critical records cannot be distinguished from promoted high records.
    }
};
