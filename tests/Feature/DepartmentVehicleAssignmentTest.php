<?php

namespace Tests\Feature;

use App\Models\DriverVehicleAssignment;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DepartmentVehicleAssignmentTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_staff_can_change_vehicle_department_and_move_driver_assignments(): void
    {
        $staff = User::factory()->create(['role' => 'staff1']);
        $oldDriver = User::factory()->create(['role' => 'driver', 'department' => 'GSO']);
        $newDriver = User::factory()->create(['role' => 'driver', 'department' => 'HR']);
        $vehicle = Vehicle::factory()->create(['assigned_to' => 'GSO', 'department' => 'GSO']);
        DriverVehicleAssignment::create([
            'user_id' => $oldDriver->user_id,
            'vehicle_id' => $vehicle->vehicle_id,
        ]);

        $this->actingAs($staff)->get(route('vehicles.edit', $vehicle))
            ->assertOk()
            ->assertSee('name="assigned_to"', false)
            ->assertDontSee('Only Administrators and Registration Staff can change vehicle department assignments.');

        $this->put(route('vehicles.update', $vehicle), [
            'file_no' => $vehicle->file_no,
            'plate_number' => $vehicle->plate_number,
            'vehicle_type' => 'four_wheels',
            'specific_vehicle_type' => 'SUV',
            'classification_model' => 'Test Model',
            'assigned_to' => 'HR',
            'engine_number' => 'TEST-ENGINE',
            'chassis_number' => 'TEST-CHASSIS',
            'color' => 'White',
            'status' => $vehicle->status,
            'or_number' => 'TEST-OR',
            'cr_number' => 'TEST-CR',
            'registration_issue_date' => '2026-01-01',
            'registration_expiry_date' => '2027-01-01',
        ])->assertSessionHasNoErrors()->assertRedirect();

        $vehicle->refresh();
        $this->assertSame('HR', $vehicle->assigned_to);
        $this->assertSame('HR', $vehicle->department);
        $this->assertDatabaseMissing('driver_vehicle_assignments', [
            'user_id' => $oldDriver->user_id,
            'vehicle_id' => $vehicle->vehicle_id,
        ]);
        $this->assertDatabaseHas('driver_vehicle_assignments', [
            'user_id' => $newDriver->user_id,
            'vehicle_id' => $vehicle->vehicle_id,
        ]);
    }

    public function test_assigning_a_vehicle_from_department_users_updates_the_vehicle_directory_department(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $hrDriver = User::factory()->create(['role' => 'driver', 'department' => 'HR']);
        $vehicle = Vehicle::factory()->create([
            'assigned_to' => 'GSO',
            'department' => 'GSO',
        ]);

        $this->actingAs($admin)
            ->post(route('department-users.assign-vehicle'), [
                'vehicle_id' => $vehicle->vehicle_id,
                'department' => 'HR',
            ])
            ->assertRedirect();

        $vehicle->refresh();

        $this->assertSame('HR', $vehicle->assigned_to);
        $this->assertSame('HR', $vehicle->department);
        $this->assertDatabaseHas('driver_vehicle_assignments', [
            'user_id' => $hrDriver->user_id,
            'vehicle_id' => $vehicle->vehicle_id,
        ]);
    }

    public function test_removing_a_department_vehicle_clears_both_department_fields(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $hrDriver = User::factory()->create(['role' => 'driver', 'department' => 'HR']);
        $vehicle = Vehicle::factory()->create([
            'assigned_to' => 'HR',
            'department' => 'HR',
        ]);
        DriverVehicleAssignment::create([
            'user_id' => $hrDriver->user_id,
            'vehicle_id' => $vehicle->vehicle_id,
        ]);

        $this->actingAs($admin)
            ->delete(route('department-users.remove-vehicle', $vehicle))
            ->assertRedirect();

        $vehicle->refresh();

        $this->assertSame('', $vehicle->assigned_to);
        $this->assertNull($vehicle->department);
        $this->assertDatabaseMissing('driver_vehicle_assignments', [
            'user_id' => $hrDriver->user_id,
            'vehicle_id' => $vehicle->vehicle_id,
        ]);
    }
}
