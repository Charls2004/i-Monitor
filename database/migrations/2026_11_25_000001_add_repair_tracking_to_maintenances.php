<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('maintenances', function (Blueprint $table): void {
            $table->timestamp('repaired_at')->nullable()->after('is_done');
            $table->foreignId('repaired_by')->nullable()->after('repaired_at')->constrained('users', 'user_id')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('maintenances', function (Blueprint $table): void {
            $table->dropForeign(['repaired_by']);
            $table->dropColumn(['repaired_at', 'repaired_by']);
        });
    }
};
