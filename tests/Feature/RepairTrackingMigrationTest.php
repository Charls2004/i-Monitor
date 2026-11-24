<?php

namespace Tests\Feature;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class RepairTrackingMigrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_migration_can_be_retried_when_both_columns_already_exist(): void
    {
        $migration = require database_path('migrations/2026_11_25_000001_add_repair_tracking_to_maintenances.php');

        $migration->up();

        $this->assertTrue(Schema::hasColumn('maintenances', 'repaired_at'));
        $this->assertTrue(Schema::hasColumn('maintenances', 'repaired_by'));
    }

    public function test_migration_adds_repaired_by_when_only_repaired_at_exists(): void
    {
        Schema::disableForeignKeyConstraints();
        Schema::drop('maintenances');
        Schema::enableForeignKeyConstraints();
        Schema::create('maintenances', function (Blueprint $table): void {
            $table->id('maintenance_id');
            $table->boolean('is_done')->default(false);
            $table->timestamp('repaired_at')->nullable();
        });

        $migration = require database_path('migrations/2026_11_25_000001_add_repair_tracking_to_maintenances.php');
        $migration->up();

        $this->assertTrue(Schema::hasColumn('maintenances', 'repaired_at'));
        $this->assertTrue(Schema::hasColumn('maintenances', 'repaired_by'));
    }
}
