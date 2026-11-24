<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        // A failed MySQL deploy can leave a column behind without recording this migration.
        if (! Schema::hasColumn('maintenances', 'repaired_at')) {
            Schema::table('maintenances', function (Blueprint $table): void {
                $table->timestamp('repaired_at')->nullable()->after('is_done');
            });
        }

        if (! Schema::hasColumn('maintenances', 'repaired_by')) {
            Schema::table('maintenances', function (Blueprint $table): void {
                $table->foreignId('repaired_by')->nullable()->after('repaired_at')->constrained('users', 'user_id')->nullOnDelete();
            });
        }
    }

    public function down(): void
    {
        // Existing repair data may predate this migration after a partial deployment.
        // Its ownership cannot be determined safely, so rollback preserves both columns.
    }
};
