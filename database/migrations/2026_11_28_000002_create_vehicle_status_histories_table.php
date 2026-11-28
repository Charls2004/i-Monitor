<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        $tableName = 'vehicle_status_histories';

        if (! Schema::hasTable($tableName)) {
            Schema::create($tableName, function (Blueprint $table) {
                $table->id();
                // Production users.user_id and vehicles.vehicle_id are signed INT.
                $table->integer('vehicle_id');
                $table->string('old_status', 32);
                $table->string('new_status', 32);
                $table->string('reason', 64);
                $table->text('details')->nullable();
                $table->integer('user_id')->nullable();
                $table->timestamp('created_at')->useCurrent();
            });
        } else {
            // MySQL may keep the CREATE TABLE when adding a foreign key fails.
            foreach (['id', 'vehicle_id', 'old_status', 'new_status', 'reason', 'details', 'user_id', 'created_at'] as $column) {
                if (! Schema::hasColumn($tableName, $column)) {
                    throw new RuntimeException("Existing {$tableName} table is missing {$column}; inspect it before continuing.");
                }
            }
        }

        $foreignKeys = Schema::getForeignKeys($tableName);
        $hasVehicleForeignKey = collect($foreignKeys)->contains(fn (array $key) => in_array('vehicle_id', $key['columns'] ?? [], true));
        $hasUserForeignKey = collect($foreignKeys)->contains(fn (array $key) => in_array('user_id', $key['columns'] ?? [], true));

        if (! $hasVehicleForeignKey || ! $hasUserForeignKey) {
            Schema::table($tableName, function (Blueprint $table) use ($hasVehicleForeignKey, $hasUserForeignKey) {
                if (! $hasVehicleForeignKey) $table->integer('vehicle_id')->change();
                if (! $hasUserForeignKey) $table->integer('user_id')->nullable()->change();
            });
        }

        if (! $hasVehicleForeignKey) {
            Schema::table($tableName, fn (Blueprint $table) => $table->foreign('vehicle_id')->references('vehicle_id')->on('vehicles')->restrictOnDelete());
        }
        if (! $hasUserForeignKey) {
            Schema::table($tableName, fn (Blueprint $table) => $table->foreign('user_id')->references('user_id')->on('users')->nullOnDelete());
        }

        $hasHistoryIndex = collect(Schema::getIndexes($tableName))
            ->contains(fn (array $index) => ($index['name'] ?? '') === 'vehicle_status_histories_vehicle_id_created_at_index');
        if (! $hasHistoryIndex) {
            Schema::table($tableName, fn (Blueprint $table) => $table->index(['vehicle_id', 'created_at']));
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('vehicle_status_histories');
    }
};
