<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('fuel_withdrawal_slips', function (Blueprint $table): void {
            $table->boolean('outside_lgu')->default(false);
            $table->string('mayor_request_document_path')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('fuel_withdrawal_slips', function (Blueprint $table): void {
            $table->dropColumn(['outside_lgu', 'mayor_request_document_path']);
        });
    }
};
