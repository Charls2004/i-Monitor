<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('fuel_withdrawal_slips', function (Blueprint $table): void {
            $table->integer('created_by')->nullable()->after('user_id');
            $table->string('created_by_role', 50)->nullable()->after('created_by');
            $table->foreign('created_by')->references('user_id')->on('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('fuel_withdrawal_slips', function (Blueprint $table): void {
            $table->dropForeign(['created_by']);
            $table->dropColumn(['created_by', 'created_by_role']);
        });
    }
};
