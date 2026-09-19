<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('vehicles', function (Blueprint $table) {
            if (! Schema::hasColumn('vehicles', 'fuel_service_category')) {
                $table->string('fuel_service_category')->nullable()->after('remarks');
            }
            if (! Schema::hasColumn('vehicles', 'engine_number')) {
                $table->string('engine_number')->nullable()->after('fuel_service_category');
            }
            if (! Schema::hasColumn('vehicles', 'serial_number')) {
                $table->string('serial_number')->nullable()->after('engine_number');
            }
            if (! Schema::hasColumn('vehicles', 'body_number')) {
                $table->string('body_number')->nullable()->after('serial_number');
            }
            if (! Schema::hasColumn('vehicles', 'created_by_user_id')) {
                $table->integer('created_by_user_id')->nullable()->after('body_number');
            }
        });

        if (DB::getDriverName() === 'mysql') {
            if (Schema::hasColumn('vehicles', 'created_by_user_id')) {
                DB::statement('ALTER TABLE vehicles MODIFY created_by_user_id INT NULL');
            }

            $foreignKeyExists = collect(DB::select("
                SELECT CONSTRAINT_NAME
                FROM information_schema.KEY_COLUMN_USAGE
                WHERE TABLE_SCHEMA = DATABASE()
                  AND TABLE_NAME = 'vehicles'
                  AND COLUMN_NAME = 'created_by_user_id'
                  AND REFERENCED_TABLE_NAME = 'users'
            "))->isNotEmpty();

            if (! $foreignKeyExists) {
                Schema::table('vehicles', function (Blueprint $table) {
                    $table->foreign('created_by_user_id')
                        ->references('user_id')
                        ->on('users')
                        ->nullOnDelete();
                });
            }
        }
    }

    public function down(): void
    {
        Schema::table('vehicles', function (Blueprint $table) {
            if (Schema::hasColumn('vehicles', 'created_by_user_id')) {
                $table->dropForeign(['created_by_user_id']);
            }
            $columns = array_filter([
                'fuel_service_category',
                'engine_number',
                'serial_number',
                'body_number',
                'created_by_user_id',
            ], fn (string $column) => Schema::hasColumn('vehicles', $column));

            if ($columns !== []) {
                $table->dropColumn($columns);
            }
        });
    }
};
