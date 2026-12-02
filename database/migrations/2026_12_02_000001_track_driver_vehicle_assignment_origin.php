<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('driver_vehicle_assignments', function (Blueprint $table) {
            $table->string('source', 16)->default('auto');
        });

        Schema::create('driver_vehicle_unassignments', function (Blueprint $table) {
            $table->id();
            $table->integer('user_id');
            $table->integer('vehicle_id');
            $table->timestamps();
            $table->unique(['user_id', 'vehicle_id']);
            $table->foreign('user_id')->references('user_id')->on('users')->cascadeOnDelete();
            $table->foreign('vehicle_id')->references('vehicle_id')->on('vehicles')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('driver_vehicle_unassignments');
        Schema::table('driver_vehicle_assignments', function (Blueprint $table) {
            $table->dropColumn('source');
        });
    }
};
