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
        Schema::table('fuel_withdrawal_slips', function (Blueprint $table) {
            $table->text('purpose')->nullable()->after('particulars');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('fuel_withdrawal_slips', function (Blueprint $table) {
            $table->dropColumn('purpose');
        });
    }
};
