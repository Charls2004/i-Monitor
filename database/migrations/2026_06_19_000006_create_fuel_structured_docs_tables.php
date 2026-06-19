<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('fuel_receipts', function (Blueprint $table) {
            $table->id('fuel_receipt_id');
            $table->unsignedInteger('fuel_record_id')->unique();
            $table->string('receipt_reference')->nullable();
            $table->date('receipt_date')->nullable();
            $table->decimal('amount', 10, 2)->nullable();
            $table->decimal('liters', 8, 2)->nullable();
            $table->text('remarks')->nullable();
            $table->timestamps();

            $table->foreign('fuel_record_id')->references('fuel_record_id')->on('fuel_records')->onDelete('cascade');
        });

        Schema::create('fuel_withdrawal_slips', function (Blueprint $table) {
            $table->id('fuel_withdrawal_slip_id');
            $table->unsignedInteger('fuel_record_id')->unique();
            $table->string('slip_number')->nullable();
            $table->date('date')->nullable();
            $table->string('charged_to')->nullable(); // e.g., M.O. - Mayor's Office
            $table->string('driver_name')->nullable();
            $table->string('plate_number')->nullable();
            $table->string('approved_by')->nullable();
            $table->decimal('quantity', 8, 2)->nullable();
            $table->string('unit')->default('Liters');
            $table->string('particulars')->default('XCS');
            $table->timestamps();

            $table->foreign('fuel_record_id')->references('fuel_record_id')->on('fuel_records')->onDelete('cascade');
        });

        Schema::create('fuel_trip_tickets', function (Blueprint $table) {
            $table->id('fuel_trip_ticket_id');
            $table->unsignedInteger('fuel_record_id')->unique();
            
            // Section A
            $table->string('driver_name')->nullable();
            $table->string('government_car')->nullable();
            $table->string('plate_number')->nullable();
            $table->string('authorized_passenger')->nullable();
            $table->text('places_visited')->nullable();
            $table->text('purpose')->nullable();
            
            // Section B
            $table->time('time_departure_office')->nullable();
            $table->string('issued_by_office')->nullable();
            $table->time('time_departure_from')->nullable();
            $table->time('time_arrival_office')->nullable();
            
            $table->decimal('approx_distance', 8, 2)->nullable();
            $table->string('distance_unit')->default('Kilometers');
            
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
            
            $table->text('remarks')->nullable();
            $table->timestamps();

            $table->foreign('fuel_record_id')->references('fuel_record_id')->on('fuel_records')->onDelete('cascade');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('fuel_trip_tickets');
        Schema::dropIfExists('fuel_withdrawal_slips');
        Schema::dropIfExists('fuel_receipts');
    }
};
