<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('fuel_documents', function (Blueprint $table) {
            $table->increments('fuel_document_id');
            $table->integer('user_id');
            $table->integer('vehicle_id');
            $table->unsignedInteger('fuel_record_id')->nullable();
            $table->string('document_type')->default('receipt');
            $table->string('file_path');
            $table->string('original_filename')->nullable();
            $table->timestamps();

            $table->foreign('user_id')->references('user_id')->on('users')->cascadeOnDelete();
            $table->foreign('vehicle_id')->references('vehicle_id')->on('vehicles')->cascadeOnDelete();
            $table->foreign('fuel_record_id')->references('fuel_record_id')->on('fuel_records')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('fuel_documents');
    }
};
