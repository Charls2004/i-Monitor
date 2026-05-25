<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (DB::getDriverName() === 'sqlite') {
            return;
        }

        // Disable foreign key checks temporarily
        DB::statement('SET FOREIGN_KEY_CHECKS=0');

        try {
            // Drop all foreign key constraints that reference columns we'll be changing
            // Drop constraints from tables that have foreign keys to users.user_id
            DB::statement('ALTER TABLE activity_logs DROP CONSTRAINT activity_logs_user_id_foreign');
            DB::statement('ALTER TABLE maintenances DROP CONSTRAINT maintenances_requested_by_foreign');
            DB::statement('ALTER TABLE notifications DROP CONSTRAINT notifications_user_id_foreign');
            DB::statement('ALTER TABLE sessions DROP CONSTRAINT sessions_user_id_index');
        } catch (\Exception $e) {
            // Some constraints might not exist, that's okay
        }

        try {
            // Drop constraints from tables that reference other tables' IDs
            DB::statement('ALTER TABLE registrations DROP CONSTRAINT registrations_vehicle_id_foreign');
            DB::statement('ALTER TABLE insurances DROP CONSTRAINT insurances_vehicle_id_foreign');
            DB::statement('ALTER TABLE maintenances DROP CONSTRAINT maintenances_vehicle_id_foreign');
            DB::statement('ALTER TABLE maintenance_parts DROP CONSTRAINT maintenance_parts_maintenance_id_foreign');
            DB::statement('ALTER TABLE documents DROP CONSTRAINT documents_maintenance_id_foreign');
            DB::statement('ALTER TABLE documents DROP CONSTRAINT documents_vehicle_id_foreign');
            DB::statement('ALTER TABLE expenses DROP CONSTRAINT expenses_vehicle_id_foreign');
            DB::statement('ALTER TABLE notifications DROP CONSTRAINT notifications_vehicle_id_foreign');
        } catch (\Exception $e) {
            // Some constraints might not exist, that's okay
        }

        // Now modify the columns
        // Change user_id from BIGINT to INT in users table
        DB::statement('ALTER TABLE users MODIFY user_id INT NOT NULL AUTO_INCREMENT');

        // Change vehicle_id from BIGINT to INT in vehicles table
        DB::statement('ALTER TABLE vehicles MODIFY vehicle_id INT NOT NULL AUTO_INCREMENT');

        // Change registration_id from BIGINT to INT in registrations table
        DB::statement('ALTER TABLE registrations MODIFY registration_id INT NOT NULL AUTO_INCREMENT');
        DB::statement('ALTER TABLE registrations MODIFY vehicle_id INT NOT NULL');

        // Change insurance_id from BIGINT to INT in insurances table
        DB::statement('ALTER TABLE insurances MODIFY insurance_id INT NOT NULL AUTO_INCREMENT');
        DB::statement('ALTER TABLE insurances MODIFY vehicle_id INT NOT NULL');

        // Change maintenance_id from BIGINT to INT in maintenances table
        DB::statement('ALTER TABLE maintenances MODIFY maintenance_id INT NOT NULL AUTO_INCREMENT');
        DB::statement('ALTER TABLE maintenances MODIFY vehicle_id INT NOT NULL');
        DB::statement('ALTER TABLE maintenances MODIFY requested_by INT DEFAULT NULL');

        // Change part_id from BIGINT to INT in maintenance_parts table
        DB::statement('ALTER TABLE maintenance_parts MODIFY part_id INT NOT NULL AUTO_INCREMENT');
        DB::statement('ALTER TABLE maintenance_parts MODIFY maintenance_id INT NOT NULL');

        // Change document_id from BIGINT to INT in documents table
        DB::statement('ALTER TABLE documents MODIFY document_id INT NOT NULL AUTO_INCREMENT');
        DB::statement('ALTER TABLE documents MODIFY maintenance_id INT DEFAULT NULL');
        DB::statement('ALTER TABLE documents MODIFY vehicle_id INT DEFAULT NULL');

        // Change expense_id from BIGINT to INT in expenses table
        DB::statement('ALTER TABLE expenses MODIFY expense_id INT NOT NULL AUTO_INCREMENT');
        DB::statement('ALTER TABLE expenses MODIFY vehicle_id INT DEFAULT NULL');

        // Change notification_id from BIGINT to INT in notifications table
        DB::statement('ALTER TABLE notifications MODIFY notification_id INT NOT NULL AUTO_INCREMENT');
        DB::statement('ALTER TABLE notifications MODIFY user_id INT DEFAULT NULL');
        DB::statement('ALTER TABLE notifications MODIFY vehicle_id INT DEFAULT NULL');

        // Change activity_id from BIGINT to INT in activity_logs table
        DB::statement('ALTER TABLE activity_logs MODIFY activity_id INT NOT NULL AUTO_INCREMENT');
        DB::statement('ALTER TABLE activity_logs MODIFY user_id INT DEFAULT NULL');

        // Now recreate the foreign key constraints
        DB::statement('ALTER TABLE activity_logs ADD CONSTRAINT activity_logs_user_id_foreign FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE SET NULL');
        DB::statement('ALTER TABLE registrations ADD CONSTRAINT registrations_vehicle_id_foreign FOREIGN KEY (vehicle_id) REFERENCES vehicles(vehicle_id) ON DELETE CASCADE');
        DB::statement('ALTER TABLE insurances ADD CONSTRAINT insurances_vehicle_id_foreign FOREIGN KEY (vehicle_id) REFERENCES vehicles(vehicle_id) ON DELETE CASCADE');
        DB::statement('ALTER TABLE maintenances ADD CONSTRAINT maintenances_vehicle_id_foreign FOREIGN KEY (vehicle_id) REFERENCES vehicles(vehicle_id) ON DELETE CASCADE');
        DB::statement('ALTER TABLE maintenances ADD CONSTRAINT maintenances_requested_by_foreign FOREIGN KEY (requested_by) REFERENCES users(user_id) ON DELETE SET NULL');
        DB::statement('ALTER TABLE maintenance_parts ADD CONSTRAINT maintenance_parts_maintenance_id_foreign FOREIGN KEY (maintenance_id) REFERENCES maintenances(maintenance_id) ON DELETE CASCADE');
        DB::statement('ALTER TABLE documents ADD CONSTRAINT documents_maintenance_id_foreign FOREIGN KEY (maintenance_id) REFERENCES maintenances(maintenance_id) ON DELETE CASCADE');
        DB::statement('ALTER TABLE documents ADD CONSTRAINT documents_vehicle_id_foreign FOREIGN KEY (vehicle_id) REFERENCES vehicles(vehicle_id) ON DELETE CASCADE');
        DB::statement('ALTER TABLE expenses ADD CONSTRAINT expenses_vehicle_id_foreign FOREIGN KEY (vehicle_id) REFERENCES vehicles(vehicle_id) ON DELETE SET NULL');
        DB::statement('ALTER TABLE notifications ADD CONSTRAINT notifications_user_id_foreign FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE SET NULL');
        DB::statement('ALTER TABLE notifications ADD CONSTRAINT notifications_vehicle_id_foreign FOREIGN KEY (vehicle_id) REFERENCES vehicles(vehicle_id) ON DELETE SET NULL');

        // Re-enable foreign key checks
        DB::statement('SET FOREIGN_KEY_CHECKS=1');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (DB::getDriverName() === 'sqlite') {
            return;
        }

        // Disable foreign key checks temporarily
        DB::statement('SET FOREIGN_KEY_CHECKS=0');

        try {
            // Drop all foreign key constraints
            DB::statement('ALTER TABLE activity_logs DROP CONSTRAINT activity_logs_user_id_foreign');
            DB::statement('ALTER TABLE registrations DROP CONSTRAINT registrations_vehicle_id_foreign');
            DB::statement('ALTER TABLE insurances DROP CONSTRAINT insurances_vehicle_id_foreign');
            DB::statement('ALTER TABLE maintenances DROP CONSTRAINT maintenances_vehicle_id_foreign');
            DB::statement('ALTER TABLE maintenances DROP CONSTRAINT maintenances_requested_by_foreign');
            DB::statement('ALTER TABLE maintenance_parts DROP CONSTRAINT maintenance_parts_maintenance_id_foreign');
            DB::statement('ALTER TABLE documents DROP CONSTRAINT documents_maintenance_id_foreign');
            DB::statement('ALTER TABLE documents DROP CONSTRAINT documents_vehicle_id_foreign');
            DB::statement('ALTER TABLE expenses DROP CONSTRAINT expenses_vehicle_id_foreign');
            DB::statement('ALTER TABLE notifications DROP CONSTRAINT notifications_user_id_foreign');
            DB::statement('ALTER TABLE notifications DROP CONSTRAINT notifications_vehicle_id_foreign');
        } catch (\Exception $e) {
            // Some constraints might not exist, that's okay
        }

        // Reverse: Change user_id from INT back to BIGINT in users table
        DB::statement('ALTER TABLE users MODIFY user_id BIGINT NOT NULL AUTO_INCREMENT');

        // Reverse: Change vehicle_id from INT back to BIGINT in vehicles table
        DB::statement('ALTER TABLE vehicles MODIFY vehicle_id BIGINT NOT NULL AUTO_INCREMENT');

        // Reverse: Change registration_id from INT back to BIGINT in registrations table
        DB::statement('ALTER TABLE registrations MODIFY registration_id BIGINT NOT NULL AUTO_INCREMENT');
        DB::statement('ALTER TABLE registrations MODIFY vehicle_id BIGINT NOT NULL');

        // Reverse: Change insurance_id from INT back to BIGINT in insurances table
        DB::statement('ALTER TABLE insurances MODIFY insurance_id BIGINT NOT NULL AUTO_INCREMENT');
        DB::statement('ALTER TABLE insurances MODIFY vehicle_id BIGINT NOT NULL');

        // Reverse: Change maintenance_id from INT back to BIGINT in maintenances table
        DB::statement('ALTER TABLE maintenances MODIFY maintenance_id BIGINT NOT NULL AUTO_INCREMENT');
        DB::statement('ALTER TABLE maintenances MODIFY vehicle_id BIGINT NOT NULL');
        DB::statement('ALTER TABLE maintenances MODIFY requested_by BIGINT DEFAULT NULL');

        // Reverse: Change part_id from INT back to BIGINT in maintenance_parts table
        DB::statement('ALTER TABLE maintenance_parts MODIFY part_id BIGINT NOT NULL AUTO_INCREMENT');
        DB::statement('ALTER TABLE maintenance_parts MODIFY maintenance_id BIGINT NOT NULL');

        // Reverse: Change document_id from INT back to BIGINT in documents table
        DB::statement('ALTER TABLE documents MODIFY document_id BIGINT NOT NULL AUTO_INCREMENT');
        DB::statement('ALTER TABLE documents MODIFY maintenance_id BIGINT DEFAULT NULL');
        DB::statement('ALTER TABLE documents MODIFY vehicle_id BIGINT DEFAULT NULL');

        // Reverse: Change expense_id from INT back to BIGINT in expenses table
        DB::statement('ALTER TABLE expenses MODIFY expense_id BIGINT NOT NULL AUTO_INCREMENT');
        DB::statement('ALTER TABLE expenses MODIFY vehicle_id BIGINT DEFAULT NULL');

        // Reverse: Change notification_id from INT back to BIGINT in notifications table
        DB::statement('ALTER TABLE notifications MODIFY notification_id BIGINT NOT NULL AUTO_INCREMENT');
        DB::statement('ALTER TABLE notifications MODIFY user_id BIGINT DEFAULT NULL');
        DB::statement('ALTER TABLE notifications MODIFY vehicle_id BIGINT DEFAULT NULL');

        // Reverse: Change activity_id from INT back to BIGINT in activity_logs table
        DB::statement('ALTER TABLE activity_logs MODIFY activity_id BIGINT NOT NULL AUTO_INCREMENT');
        DB::statement('ALTER TABLE activity_logs MODIFY user_id BIGINT DEFAULT NULL');

        // Recreate the foreign key constraints
        DB::statement('ALTER TABLE activity_logs ADD CONSTRAINT activity_logs_user_id_foreign FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE SET NULL');
        DB::statement('ALTER TABLE registrations ADD CONSTRAINT registrations_vehicle_id_foreign FOREIGN KEY (vehicle_id) REFERENCES vehicles(vehicle_id) ON DELETE CASCADE');
        DB::statement('ALTER TABLE insurances ADD CONSTRAINT insurances_vehicle_id_foreign FOREIGN KEY (vehicle_id) REFERENCES vehicles(vehicle_id) ON DELETE CASCADE');
        DB::statement('ALTER TABLE maintenances ADD CONSTRAINT maintenances_vehicle_id_foreign FOREIGN KEY (vehicle_id) REFERENCES vehicles(vehicle_id) ON DELETE CASCADE');
        DB::statement('ALTER TABLE maintenances ADD CONSTRAINT maintenances_requested_by_foreign FOREIGN KEY (requested_by) REFERENCES users(user_id) ON DELETE SET NULL');
        DB::statement('ALTER TABLE maintenance_parts ADD CONSTRAINT maintenance_parts_maintenance_id_foreign FOREIGN KEY (maintenance_id) REFERENCES maintenances(maintenance_id) ON DELETE CASCADE');
        DB::statement('ALTER TABLE documents ADD CONSTRAINT documents_maintenance_id_foreign FOREIGN KEY (maintenance_id) REFERENCES maintenances(maintenance_id) ON DELETE CASCADE');
        DB::statement('ALTER TABLE documents ADD CONSTRAINT documents_vehicle_id_foreign FOREIGN KEY (vehicle_id) REFERENCES vehicles(vehicle_id) ON DELETE CASCADE');
        DB::statement('ALTER TABLE expenses ADD CONSTRAINT expenses_vehicle_id_foreign FOREIGN KEY (vehicle_id) REFERENCES vehicles(vehicle_id) ON DELETE SET NULL');
        DB::statement('ALTER TABLE notifications ADD CONSTRAINT notifications_user_id_foreign FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE SET NULL');
        DB::statement('ALTER TABLE notifications ADD CONSTRAINT notifications_vehicle_id_foreign FOREIGN KEY (vehicle_id) REFERENCES vehicles(vehicle_id) ON DELETE SET NULL');

        // Re-enable foreign key checks
        DB::statement('SET FOREIGN_KEY_CHECKS=1');
    }
};

