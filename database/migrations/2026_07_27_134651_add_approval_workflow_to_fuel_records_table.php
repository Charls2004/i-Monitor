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
            $table->string('approval_status')->default('pending')->after('is_archived');
            $table->text('approval_feedback')->nullable()->after('approval_status');
            $table->unsignedInteger('approved_by')->nullable()->after('approval_feedback');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('fuel_records', function (Blueprint $table) {
            $table->dropColumn(['approval_status', 'approval_feedback', 'approved_by']);
        });
    }
};
