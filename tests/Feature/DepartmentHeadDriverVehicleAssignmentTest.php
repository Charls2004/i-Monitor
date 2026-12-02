<?php

namespace Tests\Feature;

use App\Models\DriverVehicleAssignment;
use App\Models\User;
use App\Models\Vehicle;
use App\Services\VehicleAssignmentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DepartmentHeadDriverVehicleAssignmentTest extends TestCase
{
    use RefreshDatabase;

    public function test_head_assigns_department_vehicle_and_driver_can_select_it(): void
    {
        $head = User::factory()->create(['role' => 'department_head', 'department' => 'HR']);
        $driver = User::factory()->create(['role' => 'driver', 'department' => 'HR']);
        $vehicle = Vehicle::factory()->create(['department' => 'HR', 'assigned_to' => 'HR', 'plate_number' => 'HR-1234']);

        $this->actingAs($head)->get(route('department-head.drivers.vehicles', $driver))
            ->assertOk()->assertSee('HR-1234');
        $this->post(route('department-head.drivers.vehicles.assign', $driver), ['vehicle_id' => $vehicle->vehicle_id])
            ->assertRedirect()->assertSessionHas('success');

        $this->assertDatabaseHas('driver_vehicle_assignments', [
            'user_id' => $driver->user_id, 'vehicle_id' => $vehicle->vehicle_id, 'source' => 'manual',
        ]);
        $this->actingAs($driver)->get(route('driver.my-vehicles'))->assertSee('HR-1234');
        $this->get(route('driver.my-vehicles.show', $vehicle))->assertOk();
        $this->getJson(route('fuel.withdrawal-slip.driver-vehicles', $driver))
            ->assertOk()->assertJsonFragment(['id' => $vehicle->vehicle_id]);
        $this->getJson(route('driver.defects.driver-vehicles', $driver))
            ->assertOk()->assertJsonFragment(['vehicle_id' => $vehicle->vehicle_id]);
    }

    public function test_manage_drivers_page_shows_inline_vehicle_controls_for_own_department(): void
    {
        $head = User::factory()->create(['role' => 'department_head', 'department' => 'HR']);
        $driver = User::factory()->create(['role' => 'driver', 'department' => 'HR']);
        $assigned = Vehicle::factory()->create(['department' => 'HR', 'plate_number' => 'HR-1111']);
        $available = Vehicle::factory()->create(['department' => 'HR', 'plate_number' => 'HR-2222']);
        $other = Vehicle::factory()->create(['department' => 'GSO', 'plate_number' => 'GSO-3333']);
        DriverVehicleAssignment::create(['user_id' => $driver->user_id, 'vehicle_id' => $assigned->vehicle_id]);

        $this->actingAs($head)->get(route('department-head.drivers.index'))
            ->assertOk()
            ->assertSee('driver-vehicles-'.$driver->user_id)
            ->assertSee('1 vehicle')
            ->assertSee('HR-1111')
            ->assertSee('HR-2222')
            ->assertSee(route('department-head.drivers.vehicles.assign', $driver), false)
            ->assertSee(route('department-head.drivers.vehicles.unassign', [$driver, $assigned]), false)
            ->assertDontSee('GSO-3333');
    }

    public function test_trip_ticket_vehicle_picker_lists_selected_drivers_assignments_first(): void
    {
        $head = User::factory()->create(['role' => 'department_head', 'department' => 'HR']);
        $driver = User::factory()->create(['role' => 'driver', 'department' => 'HR']);
        $assigned = Vehicle::factory()->create(['department' => 'HR', 'plate_number' => 'ZZZ-1234', 'specific_vehicle_type' => 'Pickup']);
        $otherDepartmentAssigned = Vehicle::factory()->create(['department' => 'GSO', 'plate_number' => 'ZZZ-5678', 'specific_vehicle_type' => 'Van']);
        $unassigned = Vehicle::factory()->create(['department' => 'HR', 'plate_number' => 'AAA-1234']);
        DriverVehicleAssignment::create(['user_id' => $driver->user_id, 'vehicle_id' => $assigned->vehicle_id]);
        DriverVehicleAssignment::create(['user_id' => $driver->user_id, 'vehicle_id' => $otherDepartmentAssigned->vehicle_id]);

        $vehicles = $this->actingAs($head)
            ->getJson(route('fuel.withdrawal-slip.department-vehicles', $head->department_id).'?driver_id='.$driver->user_id)
            ->assertOk()->json();

        $this->assertSame([$assigned->vehicle_id, $otherDepartmentAssigned->vehicle_id], array_column(array_slice($vehicles, 0, 2), 'id'));
        $this->assertSame('ZZZ-1234 - Pickup', $vehicles[0]['display']);
        $this->assertTrue($vehicles[0]['is_driver_assigned']);
        $this->assertTrue($vehicles[1]['is_driver_assigned']);
        $this->assertSame($unassigned->vehicle_id, $vehicles[2]['id']);
        $this->assertFalse($vehicles[2]['is_driver_assigned']);
    }

    public function test_head_cannot_assign_another_departments_vehicle_or_driver(): void
    {
        $head = User::factory()->create(['role' => 'department_head', 'department' => 'HR']);
        $driver = User::factory()->create(['role' => 'driver', 'department' => 'HR']);
        $otherDriver = User::factory()->create(['role' => 'driver', 'department' => 'GSO']);
        $otherVehicle = Vehicle::factory()->create(['department' => 'GSO', 'assigned_to' => 'HR']);
        $vehicle = Vehicle::factory()->create(['department' => 'HR', 'assigned_to' => 'HR']);

        $this->actingAs($head)->post(route('department-head.drivers.vehicles.assign', $driver), ['vehicle_id' => $otherVehicle->vehicle_id])
            ->assertForbidden();
        $this->post(route('department-head.drivers.vehicles.assign', $otherDriver), ['vehicle_id' => $vehicle->vehicle_id])
            ->assertForbidden();
        $this->get(route('department-head.drivers.vehicles', $otherDriver))->assertForbidden();
        $this->assertDatabaseCount('driver_vehicle_assignments', 0);
    }

    public function test_duplicates_are_rejected_and_manual_assignments_survive_auto_sync(): void
    {
        $head = User::factory()->create(['role' => 'department_head', 'department' => 'HR']);
        $driver = User::factory()->create(['role' => 'driver', 'department' => 'HR']);
        $vehicle = Vehicle::factory()->create(['department' => 'HR', 'assigned_to' => 'HR']);
        $url = route('department-head.drivers.vehicles.assign', $driver);

        $this->actingAs($head)->post($url, ['vehicle_id' => $vehicle->vehicle_id])->assertSessionHas('success');
        $this->post($url, ['vehicle_id' => $vehicle->vehicle_id])->assertSessionHas('error');
        $this->assertDatabaseCount('driver_vehicle_assignments', 1);

        $vehicle->update(['department' => 'GSO', 'assigned_to' => 'GSO']);
        VehicleAssignmentService::syncAssignmentsForVehicle($vehicle, 'HR');
        VehicleAssignmentService::syncAssignmentsForUser($driver);
        $this->assertDatabaseHas('driver_vehicle_assignments', [
            'user_id' => $driver->user_id, 'vehicle_id' => $vehicle->vehicle_id, 'source' => 'manual',
        ]);
    }

    public function test_manual_unassignment_stays_removed_after_auto_sync_and_can_be_reassigned(): void
    {
        $head = User::factory()->create(['role' => 'department_head', 'department' => 'HR']);
        $driver = User::factory()->create(['role' => 'driver', 'department' => 'HR']);
        $vehicle = Vehicle::factory()->create(['department' => 'HR', 'assigned_to' => 'HR']);
        VehicleAssignmentService::syncAssignmentsForUser($driver);

        $this->actingAs($head)->delete(route('department-head.drivers.vehicles.unassign', [$driver, $vehicle]))
            ->assertRedirect()->assertSessionHas('success');
        VehicleAssignmentService::syncAssignmentsForUser($driver);
        VehicleAssignmentService::syncAssignmentsForVehicle($vehicle);
        $this->assertDatabaseMissing('driver_vehicle_assignments', [
            'user_id' => $driver->user_id, 'vehicle_id' => $vehicle->vehicle_id,
        ]);

        $this->post(route('department-head.drivers.vehicles.assign', $driver), ['vehicle_id' => $vehicle->vehicle_id])
            ->assertSessionHas('success');
        $this->assertDatabaseHas('driver_vehicle_assignments', [
            'user_id' => $driver->user_id, 'vehicle_id' => $vehicle->vehicle_id, 'source' => 'manual',
        ]);
    }

    public function test_auto_sync_skips_non_drivers(): void
    {
        $head = User::factory()->create(['role' => 'department_head', 'department' => 'HR']);
        $vehicle = Vehicle::factory()->create(['department' => 'HR', 'assigned_to' => 'HR']);
        VehicleAssignmentService::syncAssignmentsForUser($head);
        VehicleAssignmentService::syncAssignmentsForVehicle($vehicle);
        $this->assertSame(0, DriverVehicleAssignment::count());
    }

    public function test_deactivation_keeps_assignments_and_deletion_cascades_them(): void
    {
        $head = User::factory()->create(['role' => 'department_head', 'department' => 'HR']);
        $driver = User::factory()->create(['role' => 'driver', 'department' => 'HR']);
        $vehicle = Vehicle::factory()->create(['department' => 'HR']);
        $this->actingAs($head)->post(route('department-head.drivers.vehicles.assign', $driver), ['vehicle_id' => $vehicle->vehicle_id])
            ->assertSessionHas('success');

        $this->patch(route('department-head.drivers.toggle-active', $driver))->assertRedirect();
        $this->assertDatabaseHas('driver_vehicle_assignments', ['user_id' => $driver->user_id, 'vehicle_id' => $vehicle->vehicle_id]);
        $this->delete(route('department-head.drivers.destroy', $driver))->assertRedirect();
        $this->assertDatabaseMissing('driver_vehicle_assignments', ['user_id' => $driver->user_id, 'vehicle_id' => $vehicle->vehicle_id]);
    }
}
