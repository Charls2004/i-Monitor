<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('vehicle_defect_reports', function (Blueprint $table): void {
            $table->integer('declined_by')->nullable()->after('feedback');
            $table->string('declined_by_role', 50)->nullable()->after('declined_by');
            $table->timestamp('declined_at')->nullable()->after('declined_by_role');
            $table->timestamp('resubmitted_at')->nullable()->after('declined_at');
            $table->unsignedInteger('revision_count')->default(0)->after('resubmitted_at');
            $table->foreign('declined_by')->references('user_id')->on('users')->nullOnDelete();
        });

        DB::table('vehicle_defect_reports')
            ->where('status', 'rejected')
            ->whereNull('declined_by_role')
            ->update([
                'declined_by_role' => 'department_head',
                'declined_at' => DB::raw('updated_at'),
            ]);
    }

    public function down(): void
    {
        Schema::table('vehicle_defect_reports', function (Blueprint $table): void {
            $table->dropForeign(['declined_by']);
            $table->dropColumn([
                'declined_by',
                'declined_by_role',
                'declined_at',
                'resubmitted_at',
                'revision_count',
            ]);
        });
    }
};
