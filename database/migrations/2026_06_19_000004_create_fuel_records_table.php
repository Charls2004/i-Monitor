<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('fuel_records')) {
            return;
        }

        Schema::create('fuel_records', function (Blueprint $table) {
            $table->increments('fuel_record_id');
            $table->integer('user_id');
            $table->integer('vehicle_id');
            $table->unsignedSmallInteger('record_year');
            $table->unsignedTinyInteger('record_month');
            $table->decimal('liters', 10, 2)->default(0);
            $table->decimal('expense_amount', 12, 2)->default(0);
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->unique(['user_id', 'vehicle_id', 'record_year', 'record_month']);
            $table->foreign('user_id')->references('user_id')->on('users')->cascadeOnDelete();
            $table->foreign('vehicle_id')->references('vehicle_id')->on('vehicles')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('fuel_records');
    }
};
