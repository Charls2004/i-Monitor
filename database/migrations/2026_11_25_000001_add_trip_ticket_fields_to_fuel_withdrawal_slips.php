<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('fuel_withdrawal_slips', function (Blueprint $table): void {
            $table->string('passenger_name')->nullable()->after('plate_number');
            $table->text('destinations')->nullable()->after('passenger_name');
            $table->decimal('quantity', 8, 2)->nullable()->change();
            $table->string('unit')->nullable()->default(null)->change();
            $table->string('particulars')->nullable()->default(null)->change();
        });
    }

    public function down(): void
    {
        Schema::table('fuel_withdrawal_slips', function (Blueprint $table): void {
            $table->dropColumn(['passenger_name', 'destinations']);
            $table->string('unit')->nullable(false)->default('Liters')->change();
            $table->string('particulars')->nullable(false)->default('XCS')->change();
        });
    }
};
