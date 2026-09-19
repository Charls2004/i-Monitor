<?php

namespace Tests\Feature;

use App\Models\DriverVehicleAssignment;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class VehicleAutoAssignmentTest extends TestCase
{
    use RefreshDatabase;

    public function test_vehicle_created_with_existing_user_department_automatically_assigns_user()
    {
        $hrUser = User::create([
            'name'       => 'HR Head',
            'email'      => 'hr@test.com',
            'password'   => bcrypt('password'),
            'role'       => 'department_head',
            'department' => 'HR',
        ]);

        $vehicle = Vehicle::create([
            'file_no'              => 'FILE-001',
            'plate_number'         => 'HR-101',
            'vehicle_type'         => 'four_wheels',
            'classification_model' => 'Sedan',
            'assigned_to'          => 'HR',
            'department'           => 'HR',
            'status'               => 'serviceable',
        ]);

        \App\Services\VehicleAssignmentService::syncAssignmentsForVehicle($vehicle);

        $this->assertDatabaseHas('driver_vehicle_assignments', [
            'user_id'    => $hrUser->user_id,
            'vehicle_id' => $vehicle->vehicle_id,
        ]);
    }

    public function test_vehicle_created_when_user_does_not_exist_saves_successfully()
    {
        $vehicle = Vehicle::create([
            'file_no'              => 'FILE-002',
            'plate_number'         => 'NONEXIST-101',
            'vehicle_type'         => 'four_wheels',
            'classification_model' => 'Pickup',
            'assigned_to'          => 'NonExistentDept',
            'department'           => 'NonExistentDept',
            'status'               => 'serviceable',
        ]);

        \App\Services\VehicleAssignmentService::syncAssignmentsForVehicle($vehicle);

        $this->assertDatabaseHas('vehicles', [
            'vehicle_id'  => $vehicle->vehicle_id,
            'assigned_to' => 'NonExistentDept',
        ]);

        $this->assertEquals(0, DriverVehicleAssignment::where('vehicle_id', $vehicle->vehicle_id)->count());
    }

    public function test_user_created_later_automatically_gets_existing_department_vehicles()
    {
        $vehicle = Vehicle::create([
            'file_no'              => 'FILE-003',
            'plate_number'         => 'HR-102',
            'vehicle_type'         => 'four_wheels',
            'classification_model' => 'SUV',
            'assigned_to'          => 'HR',
            'department'           => 'HR',
            'status'               => 'serviceable',
        ]);

        $this->assertEquals(0, DriverVehicleAssignment::where('vehicle_id', $vehicle->vehicle_id)->count());

        $hrUser = User::create([
            'name'       => 'New HR Staff',
            'email'      => 'newhr@test.com',
            'password'   => bcrypt('password'),
            'role'       => 'driver',
            'department' => 'HR',
        ]);

        \App\Services\VehicleAssignmentService::syncAssignmentsForUser($hrUser);

        $this->assertDatabaseHas('driver_vehicle_assignments', [
            'user_id'    => $hrUser->user_id,
            'vehicle_id' => $vehicle->vehicle_id,
        ]);
    }

    public function test_updating_vehicle_assigned_to_moves_assignment()
    {
        $hrUser = User::create([
            'name'       => 'HR Head',
            'email'      => 'hr2@test.com',
            'password'   => bcrypt('password'),
            'role'       => 'department_head',
            'department' => 'HR',
        ]);

        $financeUser = User::create([
            'name'       => 'Finance Head',
            'email'      => 'finance@test.com',
            'password'   => bcrypt('password'),
            'role'       => 'department_head',
            'department' => 'Finance',
        ]);

        $vehicle = Vehicle::create([
            'file_no'              => 'FILE-004',
            'plate_number'         => 'TRANS-101',
            'vehicle_type'         => 'four_wheels',
            'classification_model' => 'Van',
            'assigned_to'          => 'HR',
            'department'           => 'HR',
            'status'               => 'serviceable',
        ]);

        \App\Services\VehicleAssignmentService::syncAssignmentsForVehicle($vehicle);

        $this->assertDatabaseHas('driver_vehicle_assignments', [
            'user_id'    => $hrUser->user_id,
            'vehicle_id' => $vehicle->vehicle_id,
        ]);

        $oldAssignedTo = $vehicle->assigned_to;
        $vehicle->update([
            'assigned_to' => 'Finance',
            'department'  => 'Finance',
        ]);

        \App\Services\VehicleAssignmentService::syncAssignmentsForVehicle($vehicle, $oldAssignedTo);

        $this->assertDatabaseMissing('driver_vehicle_assignments', [
            'user_id'    => $hrUser->user_id,
            'vehicle_id' => $vehicle->vehicle_id,
        ]);

        $this->assertDatabaseHas('driver_vehicle_assignments', [
            'user_id'    => $financeUser->user_id,
            'vehicle_id' => $vehicle->vehicle_id,
        ]);
    }
}
