<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('fuel_withdrawal_slips', function (Blueprint $table): void {
            $table->integer('vehicle_id')->nullable()->after('plate_number');
            $table->unsignedInteger('vehicle_department_id')->nullable()->after('vehicle_id');
            $table->foreign('vehicle_id')->references('vehicle_id')->on('vehicles')->nullOnDelete();
            $table->foreign('vehicle_department_id')->references('department_id')->on('departments')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('fuel_withdrawal_slips', function (Blueprint $table): void {
            $table->dropForeign(['vehicle_id']);
            $table->dropForeign(['vehicle_department_id']);
            $table->dropColumn(['vehicle_id', 'vehicle_department_id']);
        });
    }
};
