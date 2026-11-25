<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('fuel_withdrawal_slips', function (Blueprint $table): void {
            $table->time('time_departure_office')->nullable();
            $table->time('time_issued_office')->nullable();
            $table->time('time_departure_from')->nullable();
            $table->time('time_arrival_office')->nullable();
            $table->decimal('approx_distance', 10, 2)->nullable();
            $table->decimal('gas_balance_a', 8, 2)->nullable();
            $table->decimal('gas_issued_b', 8, 2)->nullable();
            $table->decimal('gas_purchased_c', 8, 2)->nullable();
            $table->decimal('gas_used_d', 8, 2)->nullable();
            $table->decimal('gas_ending_e', 8, 2)->nullable();
            $table->decimal('gear_oil', 8, 2)->nullable();
            $table->decimal('lube_oil', 8, 2)->nullable();
            $table->decimal('grease', 8, 2)->nullable();
            $table->decimal('speedo_begin', 10, 2)->nullable();
            $table->decimal('speedo_end', 10, 2)->nullable();
            $table->decimal('speedo_distance', 10, 2)->nullable();
            $table->text('trip_remarks')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('fuel_withdrawal_slips', function (Blueprint $table): void {
            $table->dropColumn([
                'time_departure_office', 'time_issued_office', 'time_departure_from',
                'time_arrival_office', 'approx_distance', 'gas_balance_a',
                'gas_issued_b', 'gas_purchased_c', 'gas_used_d', 'gas_ending_e',
                'gear_oil', 'lube_oil', 'grease', 'speedo_begin', 'speedo_end',
                'speedo_distance', 'trip_remarks',
            ]);
        });
    }
};
