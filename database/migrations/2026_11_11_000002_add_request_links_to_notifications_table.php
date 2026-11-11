<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('notifications', function (Blueprint $table) {
            $table->unsignedInteger('defect_report_id')->nullable()->after('vehicle_id');
            $table->unsignedBigInteger('fuel_withdrawal_slip_id')->nullable()->after('defect_report_id');

            $table->foreign('defect_report_id')
                ->references('defect_report_id')
                ->on('vehicle_defect_reports')
                ->nullOnDelete();
            $table->foreign('fuel_withdrawal_slip_id')
                ->references('fuel_withdrawal_slip_id')
                ->on('fuel_withdrawal_slips')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('notifications', function (Blueprint $table) {
            $table->dropForeign(['defect_report_id']);
            $table->dropForeign(['fuel_withdrawal_slip_id']);
            $table->dropColumn(['defect_report_id', 'fuel_withdrawal_slip_id']);
        });
    }
};
