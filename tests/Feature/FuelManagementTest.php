<?php

namespace Tests\Feature;

use App\Models\FuelRecord;
use App\Models\FuelStaffAsset;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class FuelManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
    }

    private function createFuelStaff()
    {
        return User::factory()->create(['role' => 'fuel_staff', 'is_active' => true]);
    }

    private function createAdmin()
    {
        return User::factory()->create(['role' => 'admin', 'is_active' => true]);
    }

    public function test_role_access()
    {
        $fuelStaff = $this->createFuelStaff();
        $admin = $this->createAdmin();
        $otherStaff = User::factory()->create(['role' => 'registration_staff', 'is_active' => true]);

        // Unauthenticated
        $this->get(route('fuel.dashboard'))->assertRedirect(route('login'));

        // Fuel Staff
        $this->actingAs($fuelStaff)->get(route('fuel.dashboard'))->assertOk();

        // Admin
        $this->actingAs($admin)->get(route('fuel.dashboard'))->assertForbidden();

        // Other Staff
        $this->actingAs($otherStaff)->get(route('fuel.dashboard'))->assertForbidden();
    }

    public function test_vehicle_assignment_and_recording()
    {
        $fuelStaff = $this->createFuelStaff();
        $assignedVehicle = Vehicle::factory()->create();
        $unassignedVehicle = Vehicle::factory()->create();

        FuelStaffAsset::create([
            'user_id' => $fuelStaff->user_id,
            'vehicle_id' => $assignedVehicle->vehicle_id,
            'assigned_by' => $fuelStaff->user_id,
        ]);

        $this->actingAs($fuelStaff);

        // Can record for assigned
        $response = $this->post(route('fuel.records.store'), [
            'vehicle_id' => $assignedVehicle->vehicle_id,
            'record_year' => 2026,
            'record_month' => 6,
            'transaction_date' => '2026-06-15',
            'liters' => 50,
            'expense_amount' => 3000,
        ]);
        
        $response->assertSessionHasNoErrors();
        $this->assertDatabaseHas('fuel_records', ['vehicle_id' => $assignedVehicle->vehicle_id]);

        // Cannot record for unassigned
        $response = $this->post(route('fuel.records.store'), [
            'vehicle_id' => $unassignedVehicle->vehicle_id,
            'record_year' => 2026,
            'record_month' => 6,
            'transaction_date' => '2026-06-16',
            'liters' => 50,
            'expense_amount' => 3000,
        ]);
        
        $response->assertForbidden();
    }

    public function test_structured_forms_save_correctly()
    {
        $fuelStaff = $this->createFuelStaff();
        $vehicle = Vehicle::factory()->create();

        FuelStaffAsset::create([
            'user_id' => $fuelStaff->user_id,
            'vehicle_id' => $vehicle->vehicle_id,
            'assigned_by' => $fuelStaff->user_id,
        ]);

        $this->actingAs($fuelStaff);

        $response = $this->post(route('fuel.records.store'), [
            'vehicle_id' => $vehicle->vehicle_id,
            'record_year' => 2026,
            'record_month' => 6,
            'transaction_date' => '2026-06-15',
            'liters' => 50,
            'expense_amount' => 3000,
            
            'withdrawal_slip' => [
                'slip_number' => 'WS-1234',
                'quantity' => 50,
                'charged_to' => 'M.O. - Mayor’s Office',
            ],

            'trip_ticket' => [
                'driver_name' => 'John Doe',
                'speedo_begin' => 1000,
                'speedo_end' => 1100,
            ],
        ]);

        $response->assertSessionHasNoErrors();
        $record = FuelRecord::first();
        
        $this->assertDatabaseHas('fuel_withdrawal_slips', [
            'fuel_record_id' => $record->fuel_record_id,
            'slip_number' => 'WS-1234',
        ]);

        $this->assertDatabaseHas('fuel_trip_tickets', [
            'fuel_record_id' => $record->fuel_record_id,
            'driver_name' => 'John Doe',
        ]);
        
        // Price calculation
        $this->assertEquals(60.0, $record->price_per_liter);
    }
}
