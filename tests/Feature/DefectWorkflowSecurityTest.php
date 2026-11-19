<?php

namespace Tests\Feature;

use App\Models\DefectReport;
use App\Models\DriverVehicleAssignment;
use App\Models\Maintenance;
use App\Models\Notification;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DefectWorkflowSecurityTest extends TestCase
{
    use RefreshDatabase;

    public function test_department_head_cannot_view_another_departments_request(): void
    {
        $head = User::factory()->create(['role' => 'department_head', 'department' => 'HR']);
        $otherDriver = User::factory()->create(['role' => 'driver', 'department' => 'Engineering']);
        $defect = $this->createDefect($otherDriver, 'pending_approval');

        $this->actingAs($head)
            ->getJson(route('department-head.defects.show', $defect))
            ->assertForbidden();
    }

    public function test_department_head_decline_rejects_wrong_stage_and_preserves_status(): void
    {
        $head = User::factory()->create(['role' => 'department_head', 'department' => 'HR']);
        $driver = User::factory()->create(['role' => 'driver', 'department' => 'HR']);
        $defect = $this->createDefect($driver, 'awaiting_signature');

        $this->actingAs($head)
            ->deleteJson(route('department-head.defects.decline', $defect), ['feedback' => 'Too late'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('status');

        $this->assertSame('awaiting_signature', $defect->fresh()->status);
    }

    public function test_maintenance_staff_decline_rejects_wrong_stage(): void
    {
        $staff = User::factory()->create(['role' => 'staff2']);
        $driver = User::factory()->create(['role' => 'driver', 'department' => 'HR']);
        $defect = $this->createDefect($driver, 'maintenance_created');

        $this->actingAs($staff)
            ->patchJson(route('defects.staff-decline', $defect), ['feedback' => 'Too late'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('status');

        $this->assertSame('maintenance_created', $defect->fresh()->status);
    }

    public function test_staff_update_rejects_a_processed_request(): void
    {
        $staff = User::factory()->create(['role' => 'staff2']);
        $driver = User::factory()->create(['role' => 'driver', 'department' => 'HR']);
        $defect = $this->createDefect($driver, 'rejected');

        $this->actingAs($staff)
            ->putJson(route('defects.staff-update', $defect), [
                'vehicle_id' => $defect->vehicle_id,
                'defect_date' => '2026-11-10',
                'severity' => 'critical',
                'description' => 'Illicit edit',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('status');

        $this->assertSame('Original defect', $defect->fresh()->description);
    }

    public function test_driver_cannot_query_another_drivers_assigned_vehicles(): void
    {
        $driver = User::factory()->create(['role' => 'driver', 'department' => 'HR']);
        $otherDriver = User::factory()->create(['role' => 'driver', 'department' => 'HR']);
        $vehicle = Vehicle::factory()->create(['department' => 'HR']);
        DriverVehicleAssignment::create([
            'user_id' => $otherDriver->user_id,
            'vehicle_id' => $vehicle->vehicle_id,
        ]);

        $this->actingAs($driver)
            ->getJson(route('driver.defects.driver-vehicles', $otherDriver))
            ->assertForbidden();

        $this->actingAs($otherDriver)
            ->getJson(route('driver.defects.driver-vehicles', $otherDriver))
            ->assertOk()
            ->assertJsonFragment(['vehicle_id' => $vehicle->vehicle_id]);
    }

    public function test_staff2_and_admin_can_open_and_follow_defect_notifications(): void
    {
        foreach (['staff2', 'admin'] as $role) {
            $user = User::factory()->create(['role' => $role]);
            $driver = User::factory()->create(['role' => 'driver', 'department' => 'HR']);
            $defect = $this->createDefect($driver, 'awaiting_signature');
            $notification = Notification::create([
                'user_id' => $user->user_id,
                'vehicle_id' => $defect->vehicle_id,
                'title' => 'Defect Report Update',
                'message' => "Request {$defect->ref_number} is ready for maintenance.",
                'is_read' => false,
                'sent_at' => now(),
            ]);

            $this->actingAs($user)
                ->get(route('notifications.index'))
                ->assertOk()
                ->assertSee($defect->ref_number);

            $this->actingAs($user)
                ->post(route('notifications.read', $notification))
                ->assertRedirect(route('maintenance.defect-requests'));

            $this->assertTrue($notification->fresh()->is_read);
        }

        $unlistedRole = User::factory()->create(['role' => 'auditor']);
        $this->actingAs($unlistedRole)->get(route('notifications.index'))->assertForbidden();
    }

    public function test_repeated_confirmation_creates_only_one_maintenance_record(): void
    {
        $staff = User::factory()->create(['role' => 'staff2']);
        $driver = User::factory()->create(['role' => 'driver', 'department' => 'HR']);
        $defect = $this->createDefect($driver, 'awaiting_signature');

        $this->actingAs($staff)
            ->patch(route('defects.confirm-signed', $defect))
            ->assertSessionHas('success');

        $this->actingAs($staff)
            ->patchJson(route('defects.confirm-signed', $defect))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('status');

        $this->assertSame(1, Maintenance::where('defect_report_id', $defect->defect_report_id)->count());
        $this->assertSame('maintenance_created', $defect->fresh()->status);
    }

    public function test_defect_request_flash_message_is_rendered_once_as_a_toast(): void
    {
        $staff = User::factory()->create(['role' => 'staff2']);
        $message = 'Report MRF-0007 confirmed. A maintenance record has been automatically created.';

        $response = $this->actingAs($staff)
            ->withSession(['success' => $message])
            ->get(route('maintenance.defect-requests'))
            ->assertOk()
            ->assertSee('im-toast--success', false);

        $this->assertSame(1, substr_count($response->getContent(), $message));
    }

    public function test_driver_retract_keeps_the_request_and_audit_fields(): void
    {
        $driver = User::factory()->create(['role' => 'driver', 'department' => 'HR']);
        $defect = $this->createDefect($driver, 'pending_approval');
        $notification = Notification::create([
            'user_id' => $driver->user_id,
            'vehicle_id' => $defect->vehicle_id,
            'title' => 'Defect submitted',
            'message' => "Request {$defect->ref_number} was submitted.",
            'is_read' => false,
            'sent_at' => now(),
        ]);

        $this->actingAs($driver)
            ->deleteJson(route('driver.defects.reject', $defect), ['feedback' => 'Submitted by mistake'])
            ->assertOk();

        $defect->refresh();
        $this->assertSame('retracted', $defect->status);
        $this->assertSame('Submitted by mistake', $defect->feedback);
        $this->assertSame($driver->user_id, $defect->retracted_by);
        $this->assertNotNull($defect->retracted_at);
        $this->assertDatabaseHas('vehicle_defect_reports', ['defect_report_id' => $defect->defect_report_id]);
        $this->assertDatabaseHas('notifications', ['notification_id' => $notification->notification_id]);

        $this->actingAs($driver)
            ->get(route('driver.defects.index', ['filter' => 'retracted']))
            ->assertOk()
            ->assertSee($defect->ref_number)
            ->assertSee('Retracted');
    }

    public function test_staff_edit_keeps_the_original_vehicle_and_allows_an_empty_description(): void
    {
        $staff = User::factory()->create(['role' => 'staff2']);
        $driver = User::factory()->create(['role' => 'driver', 'department' => 'HR']);
        $defect = $this->createDefect($driver, 'awaiting_signature');
        $otherVehicle = Vehicle::factory()->create(['department' => 'Engineering']);

        $this->actingAs($staff)
            ->put(route('defects.staff-update', $defect), [
                'vehicle_id' => $otherVehicle->vehicle_id,
                'defect_date' => '2026-11-09',
                'severity' => 'moderate',
                'description' => '',
            ])
            ->assertRedirect(route('maintenance.defect-requests'));

        $defect->refresh();
        $this->assertNotSame($otherVehicle->vehicle_id, $defect->vehicle_id);
        $this->assertSame('2026-11-10', $defect->defect_date->toDateString());
        $this->assertSame('Original defect', $defect->description);
    }

    public function test_admin_edit_keeps_the_original_vehicle_and_allows_an_empty_description(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $driver = User::factory()->create(['role' => 'driver', 'department' => 'HR']);
        $defect = $this->createDefect($driver, 'awaiting_signature');
        $otherVehicle = Vehicle::factory()->create(['department' => 'Engineering']);

        $this->actingAs($admin)
            ->putJson(route('defects.admin-update', $defect), [
                'vehicle_id' => $otherVehicle->vehicle_id,
                'defect_date' => '2026-11-09',
                'severity' => 'moderate',
                'description' => '',
            ])
            ->assertOk();

        $defect->refresh();
        $this->assertNotSame($otherVehicle->vehicle_id, $defect->vehicle_id);
        $this->assertSame('2026-11-10', $defect->defect_date->toDateString());
        $this->assertSame('Original defect', $defect->description);
    }

    private function createDefect(User $driver, string $status): DefectReport
    {
        $vehicle = Vehicle::factory()->create(['department' => $driver->department]);

        return DefectReport::create([
            'vehicle_id' => $vehicle->vehicle_id,
            'reported_by' => $driver->user_id,
            'department' => $driver->department,
            'description' => 'Original defect',
            'severity' => 'moderate',
            'defect_date' => '2026-11-10',
            'status' => $status,
        ]);
    }
}
