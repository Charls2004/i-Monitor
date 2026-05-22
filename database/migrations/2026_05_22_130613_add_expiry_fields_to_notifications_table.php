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
        Schema::table('notifications', function (Blueprint $table) {
            $table->string('expiry_type')->nullable()->after('vehicle_id')->comment('registration or insurance');
            $table->date('due_date')->nullable()->after('expiry_type');
            $table->dateTime('sent_at')->nullable()->after('is_read');
            $table->unique(['user_id', 'vehicle_id', 'expiry_type', 'due_date']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('notifications', function (Blueprint $table) {
            $table->dropUnique(['user_id', 'vehicle_id', 'expiry_type', 'due_date']);
            $table->dropColumn(['expiry_type', 'due_date', 'sent_at']);
        });
    }
};
