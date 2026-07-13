<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('fuel_records')) {
            return;
        }

        // Drop redundant columns from fuel_records that are properly stored in sub-tables
        Schema::table('fuel_records', function (Blueprint $table) {
            $columns = [];
            if (Schema::hasColumn('fuel_records', 'driver_name')) {
                $columns[] = 'driver_name';
            }
            if (Schema::hasColumn('fuel_records', 'particulars')) {
                $columns[] = 'particulars';
            }
            if (Schema::hasColumn('fuel_records', 'receipt_reference')) {
                $columns[] = 'receipt_reference';
            }

            if (! empty($columns)) {
                $table->dropColumn($columns);
            }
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
