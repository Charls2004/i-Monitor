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
        Schema::table('vehicle_defect_reports', function (Blueprint $table) {
            if (!Schema::hasColumn('vehicle_defect_reports', 'created_by')) {
                $table->unsignedBigInteger('created_by')->nullable()->after('reported_by');
            }
            if (!Schema::hasColumn('vehicle_defect_reports', 'created_by_role')) {
                $table->string('created_by_role', 50)->nullable()->after('created_by');
            }
            if (!Schema::hasColumn('vehicle_defect_reports', 'is_on_behalf')) {
                $table->boolean('is_on_behalf')->default(false)->after('created_by_role');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('vehicle_defect_reports', function (Blueprint $table) {
            if (Schema::hasColumn('vehicle_defect_reports', 'is_on_behalf')) {
                $table->dropColumn('is_on_behalf');
            }
            if (Schema::hasColumn('vehicle_defect_reports', 'created_by_role')) {
                $table->dropColumn('created_by_role');
            }
            if (Schema::hasColumn('vehicle_defect_reports', 'created_by')) {
                $table->dropColumn('created_by');
            }
        });
    }
};
