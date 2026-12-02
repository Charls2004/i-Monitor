<?php

namespace Tests\Feature;

use App\Models\DefectReport;
use App\Models\DriverVehicleAssignment;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DefectVehicleAvailabilityTest extends TestCase
{
    use RefreshDatabase;

    public function test_unserviceable_vehicles_are_hidden_and_rejected_even_when_assigned(): void
    {
        $driver = User::factory()->create(['role' => 'driver', 'department' => 'HR']);
        $head = User::factory()->create(['role' => 'department_head', 'department' => 'HR']);
        $staff = User::factory()->create(['role' => 'staff2']);
        $available = Vehicle::factory()->create(['department' => 'HR', 'remarks' => 'To Repair']);
        $unavailable = Vehicle::factory()->create(['department' => 'HR', 'status' => 'unserviceable']);
        foreach ([$available, $unavailable] as $vehicle) {
            DriverVehicleAssignment::create(['user_id' => $driver->user_id, 'vehicle_id' => $vehicle->vehicle_id]);
        }

        $this->actingAs($driver)->getJson(route('driver.defects.driver-vehicles', $driver))
            ->assertOk()->assertJsonCount(1)
            ->assertJsonFragment(['vehicle_id' => $available->vehicle_id]);

        $this->actingAs($driver)->get(route('driver.defects.index'))
            ->assertOk()->assertViewHas('myVehicles', fn ($vehicles) => $vehicles->modelKeys() === [$available->vehicle_id]);

        $this->actingAs($head)->get(route('driver.defects.index'))
            ->assertOk()->assertViewHas('driverVehicleMap', fn ($map) => array_column($map[$driver->user_id], 'vehicle_id') === [$available->vehicle_id]);

        $this->actingAs($staff)->get(route('maintenance.index'))
            ->assertOk()->assertViewHas('driverVehicleMap', fn ($map) => array_column($map[$driver->user_id], 'vehicle_id') === [$available->vehicle_id]);

        $payload = [
            'vehicle_id' => $unavailable->vehicle_id,
            'driver_id' => $driver->user_id,
            'department_head_id' => $head->user_id,
            'defect_date' => now()->toDateString(),
            'severity' => 'low',
            'items' => [['quantity' => 1, 'unit' => 'pc', 'particulars' => 'Mirror', 'remarks' => 'Replace']],
        ];

        $this->actingAs($driver)->postJson(route('driver.defects.store'), $payload)
            ->assertUnprocessable()->assertJsonValidationErrors('vehicle_id');
        $this->actingAs($head)->postJson(route('driver.defects.store'), $payload)
            ->assertUnprocessable()->assertJsonValidationErrors('vehicle_id');
        $this->actingAs($staff)->postJson(route('defects.admin-store'), $payload)
            ->assertUnprocessable()->assertJsonValidationErrors('vehicle_id');

        $this->assertSame(0, DefectReport::count());
    }
}
