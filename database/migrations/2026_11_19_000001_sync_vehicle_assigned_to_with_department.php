<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('vehicles')
            ->whereNotNull('department')
            ->where('department', '!=', '')
            ->whereColumn('assigned_to', '!=', 'department')
            ->update(['assigned_to' => DB::raw('department')]);
    }

    public function down(): void
    {
        // This migration repairs inconsistent duplicate department fields.
        // The previous mismatched values cannot be reconstructed safely.
    }
};
