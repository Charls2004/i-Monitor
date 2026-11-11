<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $duplicateMaintenanceLinks = DB::table('vehicle_defect_reports')
            ->whereNotNull('maintenance_id')
            ->select('maintenance_id', DB::raw('COUNT(*) AS total'))
            ->groupBy('maintenance_id')
            ->havingRaw('COUNT(*) > 1')
            ->exists();

        if ($duplicateMaintenanceLinks) {
            throw new \RuntimeException(
                'Duplicate defect-to-maintenance links exist. Resolve them before running this migration.'
            );
        }

        if (! Schema::hasColumn('vehicle_defect_reports', 'retracted_by')) {
            Schema::table('vehicle_defect_reports', function (Blueprint $table): void {
                $table->integer('retracted_by')->nullable()->after('feedback');
            });
        }

        if (! Schema::hasColumn('vehicle_defect_reports', 'retracted_at')) {
            Schema::table('vehicle_defect_reports', function (Blueprint $table): void {
                $table->timestamp('retracted_at')->nullable()->after('retracted_by');
            });
        }

        if (DB::getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE vehicle_defect_reports MODIFY COLUMN retracted_by INT NULL');
        }

        if (! $this->foreignKeyExists('vehicle_defect_reports', 'vehicle_defect_reports_retracted_by_foreign')) {
            Schema::table('vehicle_defect_reports', function (Blueprint $table): void {
                $table->foreign('retracted_by')
                    ->references('user_id')
                    ->on('users')
                    ->nullOnDelete();
            });
        }

        if (! Schema::hasColumn('maintenances', 'defect_report_id')) {
            Schema::table('maintenances', function (Blueprint $table): void {
                $table->unsignedInteger('defect_report_id')->nullable()->after('maintenance_id');
            });
        }

        if (! $this->indexExists('maintenances', 'maintenances_defect_report_id_unique')) {
            Schema::table('maintenances', function (Blueprint $table): void {
                $table->unique('defect_report_id');
            });
        }

        if (! $this->foreignKeyExists('maintenances', 'maintenances_defect_report_id_foreign')) {
            Schema::table('maintenances', function (Blueprint $table): void {
                $table->foreign('defect_report_id')
                    ->references('defect_report_id')
                    ->on('vehicle_defect_reports')
                    ->nullOnDelete();
            });
        }

        DB::table('vehicle_defect_reports')
            ->whereNotNull('maintenance_id')
            ->orderBy('defect_report_id')
            ->each(function (object $report): void {
                DB::table('maintenances')
                    ->where('maintenance_id', $report->maintenance_id)
                    ->update(['defect_report_id' => $report->defect_report_id]);
            });

        // No runtime code assigned this legacy status. Preserve those rows at
        // the closest active stage before removing the enum value.
        DB::table('vehicle_defect_reports')
            ->where('status', 'signature_received')
            ->update(['status' => 'awaiting_signature']);

        if (DB::getDriverName() === 'mysql') {
            DB::statement(
                "ALTER TABLE vehicle_defect_reports MODIFY COLUMN status " .
                "ENUM('pending_approval', 'awaiting_signature', 'maintenance_created', 'rejected', 'retracted') " .
                "DEFAULT 'pending_approval'"
            );
        }
    }

    public function down(): void
    {
        DB::table('vehicle_defect_reports')
            ->where('status', 'retracted')
            ->update(['status' => 'rejected']);

        if (DB::getDriverName() === 'mysql') {
            DB::statement(
                "ALTER TABLE vehicle_defect_reports MODIFY COLUMN status " .
                "ENUM('pending_approval', 'awaiting_signature', 'signature_received', 'maintenance_created', 'rejected') " .
                "DEFAULT 'pending_approval'"
            );
        }

        Schema::table('maintenances', function (Blueprint $table): void {
            $table->dropForeign(['defect_report_id']);
            $table->dropUnique(['defect_report_id']);
            $table->dropColumn('defect_report_id');
        });

        Schema::table('vehicle_defect_reports', function (Blueprint $table): void {
            $table->dropForeign(['retracted_by']);
            $table->dropColumn(['retracted_by', 'retracted_at']);
        });
    }

    private function foreignKeyExists(string $table, string $constraint): bool
    {
        if (DB::getDriverName() !== 'mysql') {
            return false;
        }

        return DB::table('information_schema.TABLE_CONSTRAINTS')
            ->whereRaw('CONSTRAINT_SCHEMA = DATABASE()')
            ->where('TABLE_NAME', $table)
            ->where('CONSTRAINT_NAME', $constraint)
            ->where('CONSTRAINT_TYPE', 'FOREIGN KEY')
            ->exists();
    }

    private function indexExists(string $table, string $index): bool
    {
        if (DB::getDriverName() !== 'mysql') {
            return false;
        }

        return DB::table('information_schema.STATISTICS')
            ->whereRaw('TABLE_SCHEMA = DATABASE()')
            ->where('TABLE_NAME', $table)
            ->where('INDEX_NAME', $index)
            ->exists();
    }
};
