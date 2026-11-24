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
}
