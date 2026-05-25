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
        // Rename id to user_id in users table
        Schema::table('users', function (Blueprint $table) {
            $table->renameColumn('id', 'user_id');
        });

        // Rename id to vehicle_id in vehicles table
        Schema::table('vehicles', function (Blueprint $table) {
            $table->renameColumn('id', 'vehicle_id');
        });

        // Rename id to registration_id in registrations table
        Schema::table('registrations', function (Blueprint $table) {
            $table->renameColumn('id', 'registration_id');
        });

        // Rename id to insurance_id in insurances table
        Schema::table('insurances', function (Blueprint $table) {
            $table->renameColumn('id', 'insurance_id');
        });

        // Rename id to maintenance_id in maintenances table
        Schema::table('maintenances', function (Blueprint $table) {
            $table->renameColumn('id', 'maintenance_id');
        });

        // Rename id to part_id in maintenance_parts table
        Schema::table('maintenance_parts', function (Blueprint $table) {
            $table->renameColumn('id', 'part_id');
        });

        // Rename id to document_id in documents table
        Schema::table('documents', function (Blueprint $table) {
            $table->renameColumn('id', 'document_id');
        });

        // Rename id to expense_id in expenses table
        Schema::table('expenses', function (Blueprint $table) {
            $table->renameColumn('id', 'expense_id');
        });

        // Rename id to notification_id in notifications table
        Schema::table('notifications', function (Blueprint $table) {
            $table->renameColumn('id', 'notification_id');
        });

        // Rename id to activity_id in activity_logs table
        Schema::table('activity_logs', function (Blueprint $table) {
            $table->renameColumn('id', 'activity_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Reverse: rename user_id back to id in users table
        Schema::table('users', function (Blueprint $table) {
            $table->renameColumn('user_id', 'id');
        });

        // Reverse: rename vehicle_id back to id in vehicles table
        Schema::table('vehicles', function (Blueprint $table) {
            $table->renameColumn('vehicle_id', 'id');
        });

        // Reverse: rename registration_id back to id in registrations table
        Schema::table('registrations', function (Blueprint $table) {
            $table->renameColumn('registration_id', 'id');
        });

        // Reverse: rename insurance_id back to id in insurances table
        Schema::table('insurances', function (Blueprint $table) {
            $table->renameColumn('insurance_id', 'id');
        });

        // Reverse: rename maintenance_id back to id in maintenances table
        Schema::table('maintenances', function (Blueprint $table) {
            $table->renameColumn('maintenance_id', 'id');
        });

        // Reverse: rename part_id back to id in maintenance_parts table
        Schema::table('maintenance_parts', function (Blueprint $table) {
            $table->renameColumn('part_id', 'id');
        });

        // Reverse: rename document_id back to id in documents table
        Schema::table('documents', function (Blueprint $table) {
            $table->renameColumn('document_id', 'id');
        });

        // Reverse: rename expense_id back to id in expenses table
        Schema::table('expenses', function (Blueprint $table) {
            $table->renameColumn('expense_id', 'id');
        });

        // Reverse: rename notification_id back to id in notifications table
        Schema::table('notifications', function (Blueprint $table) {
            $table->renameColumn('notification_id', 'id');
        });

        // Reverse: rename activity_id back to id in activity_logs table
        Schema::table('activity_logs', function (Blueprint $table) {
            $table->renameColumn('activity_id', 'id');
        });
    }
};
