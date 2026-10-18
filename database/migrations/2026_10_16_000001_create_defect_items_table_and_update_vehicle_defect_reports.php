<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // 1. Update vehicle_defect_reports table
        Schema::table('vehicle_defect_reports', function (Blueprint $table) {
            if (!Schema::hasColumn('vehicle_defect_reports', 'department')) {
                $table->string('department', 255)->nullable()->after('reported_by');
            }
            if (!Schema::hasColumn('vehicle_defect_reports', 'additional_notes')) {
                $table->text('additional_notes')->nullable()->after('description');
            }
        });

        // Make description nullable (Kind/description of defect is optional in Report Defect modal)
        // and expand severity to support low, medium, high, critical as well as minor, moderate
        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE vehicle_defect_reports MODIFY COLUMN description TEXT NULL");
            DB::statement("ALTER TABLE vehicle_defect_reports MODIFY COLUMN severity VARCHAR(32) NOT NULL DEFAULT 'medium'");
        }

        // 2. Create defect_items table
        if (!Schema::hasTable('defect_items')) {
            Schema::create('defect_items', function (Blueprint $table) {
                $table->increments('defect_item_id');
                $table->unsignedInteger('defect_report_id');
                $table->integer('quantity')->default(1);
                $table->string('unit', 50);
                $table->text('particulars');
                $table->decimal('estimated_cost', 12, 2)->nullable();
                $table->text('remarks');
                $table->timestamps();

                $table->foreign('defect_report_id')
                      ->references('defect_report_id')
                      ->on('vehicle_defect_reports')
                      ->onDelete('cascade');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('defect_items');

        Schema::table('vehicle_defect_reports', function (Blueprint $table) {
            if (Schema::hasColumn('vehicle_defect_reports', 'additional_notes')) {
                $table->dropColumn('additional_notes');
            }
            if (Schema::hasColumn('vehicle_defect_reports', 'department')) {
                $table->dropColumn('department');
            }
        });
    }
};
