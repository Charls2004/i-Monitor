<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('fuel_staff_assets')) {
            Schema::create('fuel_staff_assets', function (Blueprint $table) {
                $table->increments('fuel_staff_asset_id');
                $table->integer('user_id');
                $table->integer('vehicle_id');
                $table->integer('assigned_by_user_id')->nullable();
                $table->timestamps();
            });
        }

        $this->ensureIndex('fuel_staff_assets', 'fuel_staff_assets_user_id_vehicle_id_unique', 'CREATE UNIQUE INDEX fuel_staff_assets_user_id_vehicle_id_unique ON fuel_staff_assets (user_id, vehicle_id)');

        $this->ensureForeignKey(
            'fuel_staff_assets',
            'fuel_staff_assets_user_id_foreign',
            'user_id',
            'users',
            'user_id',
            'CASCADE'
        );

        $this->ensureForeignKey(
            'fuel_staff_assets',
            'fuel_staff_assets_vehicle_id_foreign',
            'vehicle_id',
            'vehicles',
            'vehicle_id',
            'CASCADE'
        );

        $this->ensureForeignKey(
            'fuel_staff_assets',
            'fuel_staff_assets_assigned_by_user_id_foreign',
            'assigned_by_user_id',
            'users',
            'user_id',
            'SET NULL'
        );
    }

    public function down(): void
    {
        Schema::dropIfExists('fuel_staff_assets');
    }

    private function constraintExists(string $table, string $constraint): bool
    {
        if (DB::getDriverName() !== 'mysql') {
            return false;
        }

        return collect(DB::select('
            SELECT CONSTRAINT_NAME
            FROM information_schema.TABLE_CONSTRAINTS
            WHERE TABLE_SCHEMA = DATABASE()
              AND TABLE_NAME = ?
              AND CONSTRAINT_NAME = ?
        ', [$table, $constraint]))->isNotEmpty();
    }

    private function ensureIndex(string $table, string $index, string $sql): void
    {
        if (DB::getDriverName() === 'mysql' && ! $this->constraintExists($table, $index)) {
            DB::statement($sql);
        }
    }

    private function ensureForeignKey(
        string $table,
        string $constraint,
        string $column,
        string $referencedTable,
        string $referencedColumn,
        string $onDelete
    ): void {
        if (DB::getDriverName() === 'mysql' && ! $this->constraintExists($table, $constraint)) {
            DB::statement(sprintf(
                'ALTER TABLE `%s` ADD CONSTRAINT `%s` FOREIGN KEY (`%s`) REFERENCES `%s` (`%s`) ON DELETE %s',
                $table,
                $constraint,
                $column,
                $referencedTable,
                $referencedColumn,
                $onDelete
            ));
        }
    }
};
