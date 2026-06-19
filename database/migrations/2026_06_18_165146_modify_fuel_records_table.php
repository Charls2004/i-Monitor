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
        Schema::table('fuel_records', function (Blueprint $table) {
            $table->dropForeign(['user_id']);
            $table->dropUnique(['user_id', 'vehicle_id', 'record_year', 'record_month']);
            $table->foreign('user_id')->references('user_id')->on('users')->cascadeOnDelete();
            
            $table->date('transaction_date')->nullable();
            $table->string('driver_name')->nullable();
            $table->text('particulars')->nullable();
            $table->string('receipt_reference')->nullable();
            $table->boolean('is_archived')->default(false);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('fuel_records', function (Blueprint $table) {
            $table->dropColumn([
                'transaction_date',
                'driver_name',
                'particulars',
                'receipt_reference',
                'is_archived'
            ]);
            $table->unique(['user_id', 'vehicle_id', 'record_year', 'record_month']);
        });
    }
};
