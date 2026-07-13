<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('fuel_withdrawal_slips')) {
            return;
        }

        Schema::table('fuel_withdrawal_slips', function (Blueprint $table) {
            // Allow standalone slips not tied to a fuel record
            $table->dropForeign(['fuel_record_id']);
            $table->unsignedInteger('fuel_record_id')->nullable()->change();
            $table->foreign('fuel_record_id')
                ->references('fuel_record_id')
                ->on('fuel_records')
                ->onDelete('cascade');

            // Track the staff member who issued the slip
            $table->string('issued_by')->nullable()->after('approved_by');
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('fuel_withdrawal_slips')) {
            return;
        }

        Schema::table('fuel_withdrawal_slips', function (Blueprint $table) {
            $table->dropColumn('issued_by');
            $table->dropForeign(['fuel_record_id']);
            $table->unsignedInteger('fuel_record_id')->nullable(false)->change();
            $table->foreign('fuel_record_id')
                ->references('fuel_record_id')
                ->on('fuel_records')
                ->onDelete('cascade');
        });
    }
};
