<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Drop redundant columns from fuel_records that are properly stored in sub-tables
        Schema::table('fuel_records', function (Blueprint $table) {
            $table->dropColumn(['driver_name', 'particulars', 'receipt_reference']);
        });

        // Fix fuel_documents: add uploaded_by column (user_id already exists but controller was
        // trying to set 'uploaded_by' which silently failed, leaving user_id as NULL)
        // No schema change needed - we'll just fix the controller to use 'user_id' correctly.
    }

    public function down(): void
    {
        Schema::table('fuel_records', function (Blueprint $table) {
            $table->string('driver_name')->nullable();
            $table->text('particulars')->nullable();
            $table->string('receipt_reference')->nullable();
        });
    }
};
