<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // For ENUM changes, it's safer to use DB raw statements, or we can just alter the table since we are on MariaDB/MySQL.
        // It's sometimes safer to just do a raw query for enum modification.
        DB::statement("ALTER TABLE vehicle_defect_reports MODIFY COLUMN status ENUM('pending_approval', 'awaiting_signature', 'signature_received', 'maintenance_created', 'rejected') DEFAULT 'pending_approval'");

        Schema::table('vehicle_defect_reports', function (Blueprint $table) {
            $table->integer('approved_by')->nullable()->after('status');
            $table->string('department_head_name', 255)->nullable()->change();
            
            $table->foreign('approved_by')
                  ->references('user_id')->on('users')
                  ->onDelete('set null');
        });
    }

    public function down(): void
    {
        Schema::table('vehicle_defect_reports', function (Blueprint $table) {
            $table->dropForeign(['approved_by']);
            $table->dropColumn('approved_by');
            // Reverting the status ENUM is tricky without knowing data state. We'll leave it or revert it safely.
        });
        
        DB::statement("ALTER TABLE vehicle_defect_reports MODIFY COLUMN status ENUM('awaiting_signature', 'signature_received', 'maintenance_created') DEFAULT 'awaiting_signature'");
    }
};
