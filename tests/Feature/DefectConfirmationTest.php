<?php

namespace Tests\Feature;

use App\Models\DefectReport;
use App\Models\DriverVehicleAssignment;
use App\Models\Notification;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DefectConfirmationTest extends TestCase
{
    use RefreshDatabase;

    public function test_staff_can_confirm_a_request_with_a_blank_description(): void
    {
        $staff = User::factory()->create([
            'role' => 'staff2',
            'is_active' => true,
        ]);
        $driver = User::factory()->create([
            'role' => 'driver',
            'department' => 'HR',
            'is_active' => true,
        ]);
        $vehicle = Vehicle::factory()->create(['department' => 'HR']);

        $defect = DefectReport::create([
            'vehicle_id' => $vehicle->vehicle_id,
            'reported_by' => $driver->user_id,
            'department' => 'HR',
            'description' => '',
            'severity' => 'critical',
            'defect_date' => '2026-10-18',
            'status' => 'awaiting_signature',
            'dept_head_approved_at' => now(),
        ]);
        $defect->items()->create([
            'quantity' => 2,
            'unit' => 'pc',
            'particulars' => 'Front tire',
            'estimated_cost' => 1250,
            'remarks' => 'Replacement',
        ]);

        $response = $this->actingAs($staff)
            ->from(route('maintenance.defect-requests'))
            ->patch(route('defects.confirm-signed', $defect));

        $response->assertRedirect(route('maintenance.defect-requests'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('maintenances', [
            'vehicle_id' => $vehicle->vehicle_id,
            'requested_by' => $driver->user_id,
            'description' => 'Front tire',
            'is_done' => false,
            'is_paid' => false,
        ]);

        $defect->refresh();

        $this->assertSame('maintenance_created', $defect->status);
        $this->assertSame($staff->user_id, $defect->signed_confirmed_by);
        $this->assertNotNull($defect->signed_confirmed_at);
        $this->assertNotNull($defect->maintenance_id);

        $indexResponse = $this->actingAs($staff)->get(route('maintenance.index'));

        $indexResponse->assertOk()
            ->assertSee('id="paidReviewModal"', false)
            ->assertSee('form="paidForm"', false)
            ->assertDontSee('id="paidReviewSection"', false)
            ->assertSee('"requestedParts"', false)
            ->assertSee('"partName":"Front tire"', false)
            ->assertSee('"quantity":2', false)
            ->assertSee('"unitPrice":625', false);
    }

    public function test_maintenance_staff_can_create_a_defect_for_a_head_driver_and_vehicle(): void
    {
        $staff = User::factory()->create(['role' => 'staff2', 'is_active' => true]);
        $head = User::factory()->create([
            'role' => 'department_head',
            'department' => 'Engineering',
            'is_active' => true,
        ]);
        $dualRoleHead = User::factory()->create([
            'role' => 'admin',
            'secondary_role' => 'department_head',
            'department' => 'Engineering',
            'is_active' => true,
        ]);
        $driver = User::factory()->create([
            'role' => 'driver',
            'department' => 'Engineering',
            'is_active' => true,
        ]);
        $vehicle = Vehicle::factory()->create([
            'department' => 'Engineering',
            'plate_number' => 'TEST-100',
        ]);
        DriverVehicleAssignment::create([
            'user_id' => $driver->user_id,
            'vehicle_id' => $vehicle->vehicle_id,
        ]);

        $page = $this->actingAs($staff)->get(route('maintenance.index'));
        $page->assertOk()
            ->assertSee('Report Defect')
            ->assertSee('Department Head')
            ->assertSee($head->name)
            ->assertSee($dualRoleHead->name);

        $response = $this->actingAs($staff)->post(route('defects.admin-store'), [
            'department_head_id' => $dualRoleHead->user_id,
            'driver_id' => $driver->user_id,
            'vehicle_id' => $vehicle->vehicle_id,
            'defect_date' => '2026-10-20',
            'severity' => 'high',
            'description' => 'Brake inspection',
            'items' => [[
                'quantity' => 1,
                'unit' => 'set',
                'particulars' => 'Brake pads',
                'estimated_cost' => 1800,
                'remarks' => 'Replace',
            ]],
        ]);

        $response->assertRedirect(route('maintenance.index'))->assertSessionHasNoErrors();
        $this->assertDatabaseHas('vehicle_defect_reports', [
            'reported_by' => $driver->user_id,
            'created_by' => $staff->user_id,
            'vehicle_id' => $vehicle->vehicle_id,
            'approved_by' => $dualRoleHead->user_id,
            'status' => 'awaiting_signature',
            'is_on_behalf' => true,
        ]);
        $createdReport = DefectReport::where('reported_by', $driver->user_id)->firstOrFail();
        $this->assertSame($dualRoleHead->user_id, $createdReport->approved_by);
        $this->assertNotNull($createdReport->dept_head_approved_at);
        $this->assertNull($createdReport->signed_confirmed_by);
        $this->assertNull($createdReport->signed_confirmed_at);
        $this->assertNull($createdReport->maintenance_id);
        $this->assertSame(1, Notification::whereIn('user_id', [$dualRoleHead->user_id])->where('title', 'Defect Request Created on Your Behalf')->count());
        $this->assertSame(1, Notification::whereIn('user_id', [$driver->user_id])->where('title', 'Defect Request Created on Your Behalf')->count());
    }

    public function test_driver_can_live_search_and_filter_defect_records(): void
    {
        $driver = User::factory()->create([
            'role' => 'driver',
            'department' => 'Engineering',
            'is_active' => true,
        ]);
        $criticalVehicle = Vehicle::factory()->create(['plate_number' => 'TARGET-123']);
        $progressVehicle = Vehicle::factory()->create(['plate_number' => 'PROGRESS-456']);
        $completedVehicle = Vehicle::factory()->create(['plate_number' => 'DONE-789']);

        $critical = DefectReport::create([
            'vehicle_id' => $criticalVehicle->vehicle_id,
            'reported_by' => $driver->user_id,
            'department' => 'Engineering',
            'description' => 'Critical defect',
            'severity' => 'critical',
            'defect_date' => '2026-11-10',
            'status' => 'pending_approval',
        ]);
        DefectReport::create([
            'vehicle_id' => $progressVehicle->vehicle_id,
            'reported_by' => $driver->user_id,
            'department' => 'Engineering',
            'description' => 'Repair in progress',
            'severity' => 'moderate',
            'defect_date' => '2026-11-09',
            'status' => 'awaiting_signature',
        ]);
        DefectReport::create([
            'vehicle_id' => $completedVehicle->vehicle_id,
            'reported_by' => $driver->user_id,
            'department' => 'Engineering',
            'description' => 'Completed repair',
            'severity' => 'low',
            'defect_date' => '2026-11-08',
            'status' => 'maintenance_created',
        ]);

        $page = $this->actingAs($driver)->get(route('driver.defects.index'));
        $page->assertOk()
            ->assertSee('data-live-search', false)
            ->assertSee('data-live-search-results="#defectsLiveResults"', false)
            ->assertSee('Search ref no. or plate no...')
            ->assertSee('im-filter-btn--primary maint-search-btn', false);

        $this->get(route('driver.defects.index', ['search' => 'TARGET-123']))
            ->assertSee('TARGET-123')
            ->assertDontSee('PROGRESS-456');

        $this->get(route('driver.defects.index', ['search' => $critical->ref_number]))
            ->assertSee('TARGET-123')
            ->assertDontSee('PROGRESS-456');

        $this->get(route('driver.defects.index', ['filter' => 'in_progress']))
            ->assertSee('PROGRESS-456')
            ->assertDontSee('TARGET-123');

        $this->get(route('driver.defects.index', ['filter' => 'completed']))
            ->assertSee('DONE-789')
            ->assertDontSee('PROGRESS-456');

        $this->get(route('driver.defects.index', ['severity' => 'critical']))
            ->assertSee('TARGET-123')
            ->assertDontSee('PROGRESS-456');
    }
}
