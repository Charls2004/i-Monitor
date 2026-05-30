<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('vehicles', function (Blueprint $table) {
            // Specific display label for the vehicle (e.g. "XRM 125", "Pickup Truck", "Backhoe")
            $table->string('specific_vehicle_type')->nullable()->after('vehicle_type');
            // Extended remarks field separate from the binary serviceable/unserviceable status
            $table->string('remarks')->nullable()->after('status');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('vehicles', function (Blueprint $table) {
            $table->dropColumn(['specific_vehicle_type', 'remarks']);
        });
    }
};
