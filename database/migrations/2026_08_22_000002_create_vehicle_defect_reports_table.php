<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('vehicle_defect_reports', function (Blueprint $table) {
            $table->increments('defect_report_id');
            $table->integer('vehicle_id');
            $table->integer('reported_by');
            $table->text('description');
            $table->enum('severity', ['minor', 'moderate', 'critical']);
            $table->date('defect_date');
            $table->string('department_head_name', 255); // typed by driver, stored ALL CAPS
            $table->enum('status', ['awaiting_signature', 'signature_received', 'maintenance_created'])
                  ->default('awaiting_signature');
            $table->integer('signed_confirmed_by')->nullable();
            $table->timestamp('signed_confirmed_at')->nullable();
            $table->integer('maintenance_id')->nullable();
            $table->timestamps();

            $table->foreign('vehicle_id')
                  ->references('vehicle_id')->on('vehicles')
                  ->onDelete('cascade');

            $table->foreign('reported_by')
                  ->references('user_id')->on('users')
                  ->onDelete('cascade');

            $table->foreign('signed_confirmed_by')
                  ->references('user_id')->on('users')
                  ->onDelete('set null');

            $table->foreign('maintenance_id')
                  ->references('maintenance_id')->on('maintenances')
                  ->onDelete('set null');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vehicle_defect_reports');
    }
};
