<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('fuel_trip_tickets', function (Blueprint $table): void {
            $table->decimal('approx_distance_km', 10, 2)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('fuel_trip_tickets', function (Blueprint $table): void {
            $table->dropColumn('approx_distance_km');
        });
    }
};
