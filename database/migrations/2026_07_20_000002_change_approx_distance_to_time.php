<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (
            DB::getDriverName() !== 'mysql'
            || ! Schema::hasTable('fuel_trip_tickets')
            || ! Schema::hasColumn('fuel_trip_tickets', 'approx_distance')
        ) {
            return;
        }

        DB::statement('ALTER TABLE fuel_trip_tickets MODIFY approx_distance TIME NULL');
    }

    public function down(): void
    {
        if (
            DB::getDriverName() !== 'mysql'
            || ! Schema::hasTable('fuel_trip_tickets')
            || ! Schema::hasColumn('fuel_trip_tickets', 'approx_distance')
        ) {
            return;
        }

        DB::statement('ALTER TABLE fuel_trip_tickets MODIFY approx_distance DECIMAL(8,2) NULL');
    }
};
