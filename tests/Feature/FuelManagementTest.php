<?php

namespace Tests\Feature;

use App\Models\FuelRecord;
use App\Models\FuelStaffAsset;
use App\Models\FuelWithdrawalSlip;
use App\Models\DriverVehicleAssignment;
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

    public function test_transaction_records_paginate_with_filters_and_stable_order(): void
    {
        $staff = $this->createFuelStaff();
        $vehicle = Vehicle::factory()->create(['plate_number' => 'PAGE-001']);
        FuelStaffAsset::create([
            'user_id' => $staff->user_id,
            'vehicle_id' => $vehicle->vehicle_id,
            'assigned_by_user_id' => $staff->user_id,
        ]);
        $ids = collect();
        for ($index = 0; $index < 12; $index++) {
            $record = FuelRecord::create([
                'user_id' => $staff->user_id,
                'vehicle_id' => $vehicle->vehicle_id,
                'record_year' => 2026,
                'record_month' => $index + 1,
                'transaction_date' => '2026-11-15',
                'liters' => 5,
                'expense_amount' => 100,
                'approval_status' => 'approved',
            ]);
            $record->forceFill(['created_at' => '2026-11-15 10:00:00'])->save();
            $record->receipt()->create(['receipt_date' => '2026-11-15', 'liters' => 5, 'amount' => 100]);
            $ids->push($record->getKey());
        }
        $filters = ['search' => 'PAGE', 'year' => '2026', 'month' => '11', 'sort' => 'newest'];
        $expected = $ids->reverse()->values();
        $this->actingAs($staff)->get(route('fuel.records.index', $filters))
            ->assertOk()
            ->assertSee('Showing 1 to 10 of 12 transaction records')
            ->assertViewHas('records', function ($rows) use ($filters, $expected) {
                parse_str(parse_url($rows->nextPageUrl(), PHP_URL_QUERY), $query);

                return $rows->getCollection()->modelKeys() === $expected->take(10)->all()
                    && collect($filters)->every(fn ($value, $key) => ($query[$key] ?? null) === $value)
                    && (int) $query['page'] === 2;
            });
        $this->get(route('fuel.records.index', $filters + ['page' => 2]))
            ->assertOk()
            ->assertSee('Showing 11 to 12 of 12 transaction records')
            ->assertViewHas('records', fn ($rows) => $rows->getCollection()->modelKeys() === $expected->slice(10)->values()->all());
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
        $this->assertDatabaseHas('fuel_records', [
            'vehicle_id' => $assignedVehicle->vehicle_id,
            'approval_status' => 'approved',
            'approved_by' => $fuelStaff->user_id,
        ]);

        $response = $this->post(route('fuel.records.store'), $this->fuelRecordPayload($unassignedVehicle, [
            'transaction_date' => '2026-06-16',
        ]));

        $response->assertForbidden();
    }

    public function test_admin_recording_is_approved_and_visible_in_the_fuel_staff_queue(): void
    {
        $fuelStaff = $this->createFuelStaff();
        $admin = $this->createAdmin();
        $vehicle = Vehicle::factory()->create(['plate_number' => 'ADMIN-FUEL-01']);

        FuelStaffAsset::create([
            'user_id' => $fuelStaff->user_id,
            'vehicle_id' => $vehicle->vehicle_id,
            'assigned_by_user_id' => $admin->user_id,
        ]);

        $this->actingAs($admin)
            ->get(route('fuel.records.create'))
            ->assertOk()
            ->assertSee('ADMIN-FUEL-01');

        $this->actingAs($admin)
            ->post(route('fuel.records.store'), $this->fuelRecordPayload($vehicle))
            ->assertRedirect(route('fuel.records.index'))
            ->assertSessionHasNoErrors();

        $record = FuelRecord::firstOrFail();
        $this->assertSame('approved', $record->approval_status);
        $this->assertSame($admin->user_id, $record->approved_by);

        $this->actingAs($fuelStaff)
            ->get(route('fuel.records.index'))
            ->assertOk()
            ->assertViewHas('records', fn ($records) => $records->contains('fuel_record_id', $record->fuel_record_id))
            ->assertSee('ADMIN-FUEL-01');
    }

    public function test_admin_can_complete_a_pending_fuel_record_for_fuel_staff(): void
    {
        $fuelStaff = $this->createFuelStaff();
        $admin = $this->createAdmin();
        $vehicle = Vehicle::factory()->create(['plate_number' => 'ADMIN-APPROVE-01']);

        FuelStaffAsset::create([
            'user_id' => $fuelStaff->user_id,
            'vehicle_id' => $vehicle->vehicle_id,
            'assigned_by_user_id' => $admin->user_id,
        ]);

        $record = FuelRecord::create([
            'user_id' => $fuelStaff->user_id,
            'vehicle_id' => $vehicle->vehicle_id,
            'record_year' => 2026,
            'record_month' => 11,
            'transaction_date' => '2026-11-22',
            'liters' => 10,
            'expense_amount' => 600,
            'approval_status' => 'pending',
        ]);

        $this->actingAs($admin)
            ->patch(route('fuel.records.approve', $record))
            ->assertRedirect(route('fuel.records.index'));

        $this->assertDatabaseHas('fuel_records', [
            'fuel_record_id' => $record->fuel_record_id,
            'approval_status' => 'approved',
            'approved_by' => $admin->user_id,
        ]);

        $this->actingAs($fuelStaff)
            ->get(route('fuel.records.index'))
            ->assertOk()
            ->assertViewHas('records', fn ($records) => $records->contains('fuel_record_id', $record->fuel_record_id));
    }

    public function test_fuel_staff_updating_a_record_is_recorded_as_approver(): void
    {
        $fuelStaff = $this->createFuelStaff();
        $admin = $this->createAdmin();
        $vehicle = Vehicle::factory()->create();

        FuelStaffAsset::create([
            'user_id' => $fuelStaff->user_id,
            'vehicle_id' => $vehicle->vehicle_id,
            'assigned_by_user_id' => $admin->user_id,
        ]);

        $record = FuelRecord::create([
            'user_id' => $admin->user_id,
            'vehicle_id' => $vehicle->vehicle_id,
            'record_year' => 2026,
            'record_month' => 6,
            'transaction_date' => '2026-06-15',
            'liters' => 50,
            'expense_amount' => 3000,
            'approval_status' => 'pending',
        ]);

        $response = $this->actingAs($fuelStaff)->put(
            route('fuel.records.update', $record),
            $this->fuelRecordPayload($vehicle, [
                'liters' => 55,
                'expense_amount' => 3300,
            ])
        );

        $response->assertRedirect(route('fuel.records.index'));
        $response->assertSessionHasNoErrors();
        $this->assertDatabaseHas('fuel_records', [
            'fuel_record_id' => $record->fuel_record_id,
            'approval_status' => 'approved',
            'approved_by' => $fuelStaff->user_id,
        ]);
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

    public function test_fuel_records_listing_uses_receipt_values(): void
    {
        $fuelStaff = $this->createFuelStaff();
        $vehicle = Vehicle::factory()->create();
        FuelStaffAsset::create([
            'user_id' => $fuelStaff->user_id,
            'vehicle_id' => $vehicle->vehicle_id,
            'assigned_by_user_id' => $fuelStaff->user_id,
        ]);
        $record = FuelRecord::create([
            'user_id' => $fuelStaff->user_id,
            'vehicle_id' => $vehicle->vehicle_id,
            'record_year' => 2026,
            'record_month' => 11,
            'transaction_date' => '2026-11-15',
            'liters' => 3,
            'expense_amount' => 100,
            'approval_status' => 'approved',
        ]);
        $record->receipt()->create([
            'receipt_date' => '2026-10-20',
            'liters' => 7.5,
            'amount' => 300,
        ]);

        $this->actingAs($fuelStaff)->get(route('fuel.records.index'))
            ->assertOk()
            ->assertSee('Oct 20, 2026')
            ->assertSee('7.50 L')
            ->assertSee('300.00')
            ->assertSee('40.00');
    }

    public function test_fuel_staff_creating_on_behalf_notifies_head_and_driver(): void
    {
        $fuelStaff = $this->createFuelStaff();
        $head = User::factory()->create([
            'role' => 'department_head',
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
            'plate_number' => 'FUEL-100',
        ]);
        DriverVehicleAssignment::create([
            'user_id' => $driver->user_id,
            'vehicle_id' => $vehicle->vehicle_id,
        ]);

        $response = $this->actingAs($fuelStaff)->post(route('fuel.withdrawal-slip.store'), [
            'slip_number' => '0100',
            'date' => '2026-10-20',
            'charged_to' => 'M.O',
            'department_head_id' => $head->user_id,
            'driver_id' => $driver->user_id,
            'driver_name' => $driver->name,
            'plate_number' => $vehicle->plate_number,
            'passenger_name' => 'Authorized Passenger',
            'destinations' => 'Municipal Hall',
            'purpose' => 'Official travel',
        ]);

        $response->assertRedirect(route('fuel.withdrawal-slip.index'))->assertSessionHasNoErrors();
        $slip = FuelWithdrawalSlip::firstOrFail();
        $this->assertSame('0001', $slip->slip_number);
        $this->assertNotSame('0100', $slip->slip_number, 'The client-submitted preview number must be ignored.');
        $this->assertNull($slip->particulars, 'Fuel particulars are entered after the trip ticket is approved.');
        $this->assertSame($driver->user_id, $slip->user_id);
        $this->assertSame($head->user_id, $slip->dept_head_id);
        $this->assertDatabaseHas('notifications', [
            'user_id' => $driver->user_id,
            'title' => 'Withdrawal Slip Created for You',
        ]);
        $this->assertDatabaseHas('notifications', [
            'user_id' => $head->user_id,
            'title' => 'Withdrawal Slip Created on Your Behalf',
        ]);
    }
}
