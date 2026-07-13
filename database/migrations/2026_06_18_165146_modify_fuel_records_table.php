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
        if (! Schema::hasTable('fuel_records')) {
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

        Schema::table('fuel_records', function (Blueprint $table) {
            if (! Schema::hasColumn('fuel_records', 'transaction_date')) {
                $table->date('transaction_date')->nullable();
            }
            if (! Schema::hasColumn('fuel_records', 'driver_name')) {
                $table->string('driver_name')->nullable();
            }
            if (! Schema::hasColumn('fuel_records', 'particulars')) {
                $table->text('particulars')->nullable();
            }
            if (! Schema::hasColumn('fuel_records', 'receipt_reference')) {
                $table->string('receipt_reference')->nullable();
            }
            if (! Schema::hasColumn('fuel_records', 'is_archived')) {
                $table->boolean('is_archived')->default(false);
            }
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
