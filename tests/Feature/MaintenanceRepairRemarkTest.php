<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\Maintenance;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class MaintenanceRepairRemarkTest extends TestCase
{
    use RefreshDatabase;

    private function createRecord(User $staff, Vehicle $vehicle): Maintenance
    {
        $this->actingAs($staff)->post(route('maintenance.store'), [
            'vehicle_id' => $vehicle->vehicle_id,
            'description' => 'Repair needed',
            'maintenance_date' => '2026-11-25',
        ])->assertSessionHasNoErrors();

        return Maintenance::latest('maintenance_id')->firstOrFail();
    }

    private function pay(User $staff, Maintenance $maintenance): void
    {
        Storage::fake('local');
        $this->actingAs($staff)->post(route('maintenance.mark-paid', $maintenance), [
            'total_cost' => 100,
            'service_provider' => 'Workshop',
            'receipt' => UploadedFile::fake()->create('receipt.pdf', 1, 'application/pdf'),
            'parts' => [['part_name' => 'Part', 'quantity' => 1, 'unit_price' => 100]],
        ])->assertSessionHasNoErrors();
    }

    public function test_mark_repaired_keeps_record_unpaid_and_clears_remark_once(): void
    {
        $staff = User::factory()->create(['role' => 'staff2', 'is_active' => true]);
        $vehicle = Vehicle::factory()->create();
        $maintenance = $this->createRecord($staff, $vehicle);

        $this->assertSame('To Repair', $vehicle->refresh()->remarks);
        $added = ActivityLog::where('action', 'vehicle_marked_to_repair')->firstOrFail();
        $this->assertSame($staff->user_id, $added->user_id);
        $this->assertStringContainsString("maintenance #{$maintenance->maintenance_id}", $added->description);
        $this->actingAs($staff)->patch(route('maintenance.mark-repaired', $maintenance))->assertSessionHasNoErrors();
        $this->assertFalse($maintenance->refresh()->is_paid);
        $this->assertNotNull($maintenance->repaired_at);
        $this->assertSame($staff->user_id, $maintenance->repaired_by);
        $this->assertNull($vehicle->refresh()->remarks);
        $this->actingAs($staff)->patch(route('maintenance.mark-repaired', $maintenance))->assertSessionHasNoErrors();
        $this->assertSame(1, ActivityLog::where('action', 'vehicle_to_repair_cleared')->count());
        $cleared = ActivityLog::where('action', 'vehicle_to_repair_cleared')->firstOrFail();
        $this->assertSame($staff->user_id, $cleared->user_id);
        $this->assertStringContainsString("maintenance #{$maintenance->maintenance_id}", $cleared->description);
        $this->actingAs($staff)->get(route('maintenance.index'))->assertDontSee('action="'.route('maintenance.mark-repaired', $maintenance).'"', false);
    }

    public function test_payment_clears_remark_with_or_without_prior_repair(): void
    {
        $staff = User::factory()->create(['role' => 'staff2', 'is_active' => true]);
        foreach ([false, true] as $repairFirst) {
            $vehicle = Vehicle::factory()->create();
            $maintenance = $this->createRecord($staff, $vehicle);
            if ($repairFirst) {
                $this->actingAs($staff)->patch(route('maintenance.mark-repaired', $maintenance));
            }
            $this->pay($staff, $maintenance);
            $this->assertTrue($maintenance->refresh()->is_paid);
            $this->assertNull($vehicle->refresh()->remarks);
        }
    }

    public function test_remark_stays_until_last_open_record_is_finished(): void
    {
        $staff = User::factory()->create(['role' => 'staff2', 'is_active' => true]);
        $vehicle = Vehicle::factory()->create();
        $first = $this->createRecord($staff, $vehicle);
        $second = $this->createRecord($staff, $vehicle);

        $this->assertSame(1, ActivityLog::where('action', 'vehicle_marked_to_repair')->count());
        $this->actingAs($staff)->patch(route('maintenance.mark-repaired', $first));
        $this->assertSame('To Repair', $vehicle->refresh()->remarks);
        $this->pay($staff, $second);
        $this->assertNull($vehicle->refresh()->remarks);
    }

    public function test_restoring_archived_paid_record_does_not_restore_remark(): void
    {
        $staff = User::factory()->create(['role' => 'staff2', 'is_active' => true]);
        $vehicle = Vehicle::factory()->create();
        $maintenance = $this->createRecord($staff, $vehicle);
        $this->pay($staff, $maintenance);
        $this->actingAs($staff)->patch(route('maintenance.archiveRecord', $maintenance));
        $this->actingAs($staff)->patch(route('maintenance.restore', $maintenance));
        $this->assertNull($vehicle->refresh()->remarks);
    }

    public function test_vehicle_directory_derives_to_repair_badge_from_open_maintenance(): void
    {
        $staff = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $vehicle = Vehicle::factory()->create(['status' => 'serviceable']);
        $maintenance = $this->createRecord($staff, $vehicle);
        $vehicle->update(['remarks' => null]);

        $this->actingAs($staff)->get(route('vehicles.index'))
            ->assertOk()
            ->assertSee('class="maint-badge maint-badge--info">To Repair</span>', false);

        $maintenance->update(['repaired_at' => now(), 'repaired_by' => $staff->user_id]);
        $vehicle->update(['remarks' => 'To Repair']);
        $this->actingAs($staff)->get(route('vehicles.index'))
            ->assertOk()
            ->assertDontSee('class="maint-badge maint-badge--info">To Repair</span>', false);
    }

    public function test_backfill_reconciles_old_remarks_and_is_safe_to_run_twice(): void
    {
        $staff = User::factory()->create(['role' => 'staff2', 'is_active' => true]);
        $openVehicle = Vehicle::factory()->create();
        $staleVehicle = Vehicle::factory()->create(['remarks' => 'To Repair']);
        $this->createRecord($staff, $openVehicle);
        $openVehicle->update(['remarks' => null]);

        $migration = require database_path('migrations/2026_11_25_000002_backfill_vehicle_to_repair_remarks.php');
        $migration->up();
        $this->assertSame('To Repair', $openVehicle->refresh()->remarks);
        $this->assertNull($staleVehicle->refresh()->remarks);
        $auditCount = ActivityLog::count();

        $migration->up();
        $this->assertSame($auditCount, ActivityLog::count());
        $this->assertSame('To Repair', $openVehicle->refresh()->remarks);
        $this->assertNull($staleVehicle->refresh()->remarks);
    }
}
