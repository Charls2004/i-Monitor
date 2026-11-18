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

    public function test_assigning_a_vehicle_from_department_users_updates_the_vehicle_directory_department(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $hrHead = User::factory()->create(['role' => 'department_head', 'department' => 'HR']);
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
            'user_id' => $hrHead->user_id,
            'vehicle_id' => $vehicle->vehicle_id,
        ]);
    }

    public function test_removing_a_department_vehicle_clears_both_department_fields(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $hrHead = User::factory()->create(['role' => 'department_head', 'department' => 'HR']);
        $vehicle = Vehicle::factory()->create([
            'assigned_to' => 'HR',
            'department' => 'HR',
        ]);
        DriverVehicleAssignment::create([
            'user_id' => $hrHead->user_id,
            'vehicle_id' => $vehicle->vehicle_id,
        ]);

        $this->actingAs($admin)
            ->delete(route('department-users.remove-vehicle', $vehicle))
            ->assertRedirect();

        $vehicle->refresh();

        $this->assertSame('', $vehicle->assigned_to);
        $this->assertNull($vehicle->department);
        $this->assertDatabaseMissing('driver_vehicle_assignments', [
            'user_id' => $hrHead->user_id,
            'vehicle_id' => $vehicle->vehicle_id,
        ]);
    }
}
