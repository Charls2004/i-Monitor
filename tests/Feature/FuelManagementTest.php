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
        Storage::fake('public');
    }

    private function createFuelStaff(): User
    {
        return User::factory()->create(['role' => 'fuel_staff', 'is_active' => true]);
    }

    private function createAdmin(): User
    {
        return User::factory()->create(['role' => 'admin', 'is_active' => true]);
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function fuelRecordPayload(Vehicle $vehicle, array $overrides = []): array
    {
        return array_merge([
            'vehicle_id' => $vehicle->vehicle_id,
            'record_year' => 2026,
            'record_month' => 6,
            'transaction_date' => '2026-06-15',
            'liters' => 50,
            'expense_amount' => 3000,
            'receipt_file' => UploadedFile::fake()->create('receipt.pdf', 100, 'application/pdf'),
            'withdrawal_slip_file' => UploadedFile::fake()->create('slip.pdf', 100, 'application/pdf'),
            'trip_ticket_file' => UploadedFile::fake()->create('trip.pdf', 100, 'application/pdf'),
            'trip_ticket' => [
                'approx_distance' => '01:30',
            ],
        ], $overrides);
    }

    public function test_role_access(): void
    {
        $fuelStaff = $this->createFuelStaff();
        $admin = $this->createAdmin();
        $otherStaff = User::factory()->create(['role' => 'registration_staff', 'is_active' => true]);

        $this->get(route('fuel.dashboard'))->assertRedirect(route('login'));

        $this->actingAs($fuelStaff)->get(route('fuel.dashboard'))->assertOk();

        $this->actingAs($admin)->get(route('fuel.dashboard'))->assertForbidden();

        $this->actingAs($otherStaff)->get(route('fuel.dashboard'))->assertForbidden();
    }

    public function test_vehicle_assignment_and_recording(): void
    {
        $fuelStaff = $this->createFuelStaff();
        $assignedVehicle = Vehicle::factory()->create();
        $unassignedVehicle = Vehicle::factory()->create();

        FuelStaffAsset::create([
            'user_id' => $fuelStaff->user_id,
            'vehicle_id' => $assignedVehicle->vehicle_id,
            'assigned_by_user_id' => $fuelStaff->user_id,
        ]);

        $this->actingAs($fuelStaff);

        $response = $this->post(route('fuel.records.store'), $this->fuelRecordPayload($assignedVehicle));

        $response->assertSessionHasNoErrors();
        $this->assertDatabaseHas('fuel_records', ['vehicle_id' => $assignedVehicle->vehicle_id]);

        $response = $this->post(route('fuel.records.store'), $this->fuelRecordPayload($unassignedVehicle, [
            'transaction_date' => '2026-06-16',
        ]));

        $response->assertForbidden();
    }

    public function test_structured_forms_save_correctly(): void
    {
        $fuelStaff = $this->createFuelStaff();
        $vehicle = Vehicle::factory()->create();

        FuelStaffAsset::create([
            'user_id' => $fuelStaff->user_id,
            'vehicle_id' => $vehicle->vehicle_id,
            'assigned_by_user_id' => $fuelStaff->user_id,
        ]);

        $this->actingAs($fuelStaff);

        $response = $this->post(route('fuel.records.store'), $this->fuelRecordPayload($vehicle, [
            'withdrawal_slip' => [
                'slip_number' => 'WS-1234',
                'quantity' => 50,
                'charged_to' => 'M.O. - Mayor’s Office',
            ],
            'trip_ticket' => [
                'approx_distance' => '01:30',
                'driver_name' => 'John Doe',
                'speedo_begin' => 1000,
                'speedo_end' => 1100,
            ],
        ]));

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

        $this->assertEquals(60.0, $record->price_per_liter);
    }
}
