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
        if (Schema::hasTable('fuel_withdrawal_slips')) {
            Schema::table('fuel_withdrawal_slips', function (Blueprint $table) {
                if (!Schema::hasColumn('fuel_withdrawal_slips', 'feedback')) {
                    $table->text('feedback')->nullable()->after('status');
                }
                if (!Schema::hasColumn('fuel_withdrawal_slips', 'dept_head_approved_at')) {
                    $table->timestamp('dept_head_approved_at')->nullable()->after('feedback');
                }
                if (!Schema::hasColumn('fuel_withdrawal_slips', 'dept_head_id')) {
                    $table->integer('dept_head_id')->nullable()->after('dept_head_approved_at');
                    $table->foreign('dept_head_id')->references('user_id')->on('users')->onDelete('set null');
                }
            });
        }

        if (Schema::hasTable('vehicle_defect_reports')) {
            Schema::table('vehicle_defect_reports', function (Blueprint $table) {
                if (!Schema::hasColumn('vehicle_defect_reports', 'feedback')) {
                    $table->text('feedback')->nullable()->after('status');
                }
                if (!Schema::hasColumn('vehicle_defect_reports', 'dept_head_approved_at')) {
                    $table->timestamp('dept_head_approved_at')->nullable()->after('feedback');
                }
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('fuel_withdrawal_slips')) {
            Schema::table('fuel_withdrawal_slips', function (Blueprint $table) {
                if (Schema::hasColumn('fuel_withdrawal_slips', 'dept_head_id')) {
                    $table->dropForeign(['dept_head_id']);
                    $table->dropColumn('dept_head_id');
                }
                if (Schema::hasColumn('fuel_withdrawal_slips', 'dept_head_approved_at')) {
                    $table->dropColumn('dept_head_approved_at');
                }
                if (Schema::hasColumn('fuel_withdrawal_slips', 'feedback')) {
                    $table->dropColumn('feedback');
                }
            });
        }

        if (Schema::hasTable('vehicle_defect_reports')) {
            Schema::table('vehicle_defect_reports', function (Blueprint $table) {
                if (Schema::hasColumn('vehicle_defect_reports', 'dept_head_approved_at')) {
                    $table->dropColumn('dept_head_approved_at');
                }
                if (Schema::hasColumn('vehicle_defect_reports', 'feedback')) {
                    $table->dropColumn('feedback');
                }
            });
        }
    }
};
