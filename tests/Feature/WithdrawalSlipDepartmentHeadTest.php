<?php

namespace Tests\Feature;

use App\Models\FuelWithdrawalSlip;
use App\Models\FuelRecord;
use App\Models\Department;
use App\Models\DriverVehicleAssignment;
use App\Models\Notification;
use App\Models\User;
use App\Models\Vehicle;
use App\Services\FuelDriverDirectory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WithdrawalSlipDepartmentHeadTest extends TestCase
{
    use RefreshDatabase;

    public function test_edit_modal_receives_the_saved_head_and_department_options(): void
    {
        $fuelStaff = $this->user('fuel_staff');
        $driver = $this->user('driver', 'Engineering');
        $head = $this->user('department_head', 'Engineering', 'HEAD ONE');
        $slip = $this->slip($driver, $head, $driver, 'driver');

        $this->actingAs($fuelStaff)
            ->get(route('fuel.withdrawal-slip.index'))
            ->assertOk()
            ->assertSee('data-dept_head_id="'.$head->user_id.'"', false)
            ->assertSee('data-owner_department="Engineering"', false)
            ->assertSee('data-created_by_role="driver"', false)
            ->assertSee('HEAD ONE');
    }

    public function test_driver_created_slip_ignores_a_submitted_department_head_change(): void
    {
        $admin = $this->user('admin');
        $driver = $this->user('driver', 'Engineering');
        $savedHead = $this->user('department_head', 'Engineering', 'HEAD ONE');
        $otherHead = $this->user('department_head', 'Engineering', 'HEAD TWO');
        $slip = $this->slip($driver, $savedHead, $driver, 'driver');

        $this->actingAs($admin)
            ->putJson(route('fuel.withdrawal-slip.update', $slip), $this->payload($slip, [
                'department_head_id' => $otherHead->user_id,
            ]))
            ->assertOk();

        $this->assertSame($savedHead->user_id, $slip->fresh()->dept_head_id);
    }

    public function test_fuel_staff_can_review_but_cannot_edit_submitted_trip_ticket(): void
    {
        $fuelStaff = $this->user('fuel_staff', 'GSO');
        $driver = $this->user('driver', 'Engineering');
        $head = $this->user('department_head', 'Engineering');
        $slip = $this->slip($driver, $head, $driver, 'driver');
        $slip->update(['status' => 'pending_staff']);

        $this->actingAs($fuelStaff)
            ->get(route('fuel.withdrawal-slip.index'))
            ->assertOk()
            ->assertSee('data-can_edit="0"', false)
            ->assertDontSee('id="pvWsEditBtn"', false)
            ->assertDontSee('id="pvWsEditDriverBtn"', false)
            ->assertDontSee('id="pvWsDriverForm"', false);

        $this->actingAs($fuelStaff)
            ->get(route('fuel.withdrawal-slip.edit', $slip))
            ->assertForbidden();

        $this->actingAs($fuelStaff)
            ->putJson(route('fuel.withdrawal-slip.update', $slip), $this->payload($slip, [
                'passenger_name' => 'Changed by Fuel Staff',
                'purpose' => 'Changed by Fuel Staff',
            ]))
            ->assertForbidden();

        $this->assertNotSame('Changed by Fuel Staff', $slip->fresh()->purpose);
    }

    public function test_assigned_driver_can_edit_only_part_b_while_fuel_staff_cannot(): void
    {
        $fuelStaff = $this->user('fuel_staff', 'GSO');
        $driver = $this->user('driver', 'Engineering');
        $head = $this->user('department_head', 'Engineering');
        $slip = $this->slip($driver, $head, $driver, 'driver');
        $slip->update(['status' => 'pending_staff']);
        $original = $slip->only(['driver_name', 'date', 'plate_number', 'passenger_name', 'destinations', 'purpose']);

        $this->actingAs($driver)
            ->patch(route('fuel.withdrawal-slip.driver-section', $slip), [
                'time_departure_office' => '08:30',
                'gas_balance_a' => '3.50',
                'trip_remarks' => 'Entered by Driver',
                'driver_name' => 'Changed driver',
                'plate_number' => 'CHANGED-001',
                'passenger_name' => 'Changed passenger',
                'destinations' => 'Changed destination',
                'purpose' => 'Changed purpose',
                'status' => 'approved',
            ])
            ->assertRedirect(route('fuel.withdrawal-slip.index'));

        $slip->refresh();
        $this->assertSame('08:30', $slip->time_departure_office);
        $this->assertEquals(3.50, $slip->gas_balance_a);
        $this->assertSame('Entered by Driver', $slip->trip_remarks);
        $this->assertEquals($original, $slip->only(array_keys($original)));
        $this->assertSame('pending_staff', $slip->status);

        $this->actingAs($fuelStaff)
            ->patch(route('fuel.withdrawal-slip.driver-section', $slip), ['trip_remarks' => 'Unauthorized'])
            ->assertForbidden();

        $slip->update(['status' => 'approved']);
        $this->actingAs($driver)
            ->patch(route('fuel.withdrawal-slip.driver-section', $slip), ['trip_remarks' => 'Updated after approval'])
            ->assertRedirect(route('fuel.withdrawal-slip.index'));
        $this->assertSame('Updated after approval', $slip->fresh()->trip_remarks);
    }

    public function test_department_head_created_slip_is_locked(): void
    {
        $admin = $this->user('admin');
        $driver = $this->user('driver', 'Engineering');
        $creator = $this->user('department_head', 'Engineering', 'CREATOR HEAD');
        $otherHead = $this->user('department_head', 'Engineering', 'OTHER HEAD');
        $slip = $this->slip($driver, $creator, $creator, 'department_head');

        $this->actingAs($admin)
            ->putJson(route('fuel.withdrawal-slip.update', $slip), $this->payload($slip, [
                'department_head_id' => $otherHead->user_id,
                'trip_remarks' => 'Part B remains editable during ticket editing.',
            ]))
            ->assertOk();

        $this->assertSame($creator->user_id, $slip->fresh()->dept_head_id);
        $this->assertSame('Part B remains editable during ticket editing.', $slip->fresh()->trip_remarks);
    }

    public function test_department_head_creates_for_another_department_driver_while_request_department_stays_locked(): void
    {
        $gso = Department::firstOrCreate(['name' => 'GSO'], ['is_active' => true]);
        $engineering = Department::firstOrCreate(['name' => 'Engineering'], ['is_active' => true]);
        $head = $this->user('department_head', 'GSO');
        $head->update(['department_id' => $gso->department_id]);
        $otherDriver = $this->user('driver', 'Engineering');
        $otherDriver->update(['department_id' => $engineering->department_id]);
        Vehicle::factory()->create(['plate_number' => 'GSO-100', 'department' => 'GSO']);

        $this->actingAs($head)
            ->post(route('fuel.withdrawal-slip.store'), $this->createPayload([
                'driver_id' => $otherDriver->user_id,
                'driver_name' => $otherDriver->name,
                'plate_number' => 'GSO-100',
                'requesting_department_id' => $engineering->department_id,
            ]))
            ->assertRedirect(route('fuel.withdrawal-slip.index'));

        $slip = FuelWithdrawalSlip::latest('fuel_withdrawal_slip_id')->firstOrFail();
        $this->assertSame($otherDriver->user_id, $slip->user_id);
        $this->assertSame($engineering->department_id, $slip->driver_home_department_id);
        $this->assertSame($gso->department_id, $slip->requesting_department_id);
        $this->assertSame($head->user_id, $slip->dept_head_id);
        $this->assertSame('pending_staff', $slip->status);
    }

    public function test_approved_unused_slip_remains_visible_to_department_head_until_fuel_record_is_linked(): void
    {
        $head = $this->user('department_head', 'Engineering');
        $driver = $this->user('driver', 'Engineering');
        $slip = $this->slip($driver, $head, $head, 'department_head');
        $slip->update([
            'status' => 'approved',
            'purpose' => 'VISIBLE UNTIL FUEL RECORD',
        ]);

        $this->actingAs($head)
            ->get(route('fuel.withdrawal-slip.index'))
            ->assertOk()
            ->assertSee('VISIBLE UNTIL FUEL RECORD')
            ->assertDontSee(route('fuel.withdrawal-slip.print', $slip), false);

        $vehicle = Vehicle::factory()->create(['department' => 'Engineering']);
        $record = FuelRecord::create([
            'user_id' => $driver->user_id,
            'vehicle_id' => $vehicle->vehicle_id,
            'record_year' => 2026,
            'record_month' => 11,
            'liters' => 10,
            'expense_amount' => 500,
            'slip_id' => $slip->getKey(),
            'charged_to' => 'M.O',
        ]);
        $slip->update(['fuel_record_id' => $record->getKey()]);

        $this->actingAs($head)
            ->get(route('fuel.withdrawal-slip.index'))
            ->assertOk()
            ->assertDontSee(route('fuel.withdrawal-slip.print', $slip), false);
    }

    public function test_department_head_can_print_or_download_a_ticket_awaiting_fuel_staff(): void
    {
        $head = $this->user('department_head', 'Engineering');
        $driver = $this->user('driver', 'Engineering');
        $slip = $this->slip($driver, $head, $head, 'department_head');
        $slip->update(['status' => 'pending_staff']);

        $printUrl = route('fuel.withdrawal-slip.print', $slip);
        $this->actingAs($head)
            ->get(route('fuel.withdrawal-slip.index'))
            ->assertOk()
            ->assertSee('href="'.$printUrl.'"', false)
            ->assertSee('href="'.route('fuel.withdrawal-slip.download', $slip).'"', false);

        $this->actingAs($head)->get($printUrl)->assertOk()->assertSee("DRIVER'S TRIP TICKET", false);
        $this->actingAs($head)->get(route('fuel.withdrawal-slip.download', $slip))->assertOk();
    }

    public function test_department_head_cannot_print_or_download_another_heads_request_for_their_driver(): void
    {
        $head = $this->user('department_head', 'HR');
        $requester = $this->user('department_head', 'PESO');
        $driver = $this->user('driver', 'HR');
        $slip = $this->slip($driver, $head, $requester, 'department_head');
        $slip->update([
            'status' => 'pending_staff',
            'driver_home_department_id' => $driver->department_id,
            'requesting_department_id' => $requester->department_id,
        ]);

        $this->actingAs($head)
            ->get(route('fuel.withdrawal-slip.index'))
            ->assertOk()
            ->assertSee($slip->slip_number)
            ->assertDontSee('href="'.route('fuel.withdrawal-slip.print', $slip).'"', false)
            ->assertDontSee('href="'.route('fuel.withdrawal-slip.download', $slip).'"', false);

        foreach (['print', 'download'] as $action) {
            $this->get(route('fuel.withdrawal-slip.'.$action, $slip))->assertForbidden();
        }

        $this->actingAs($requester)
            ->get(route('fuel.withdrawal-slip.index'))
            ->assertOk()
            ->assertSee('href="'.route('fuel.withdrawal-slip.print', $slip).'"', false)
            ->assertSee('href="'.route('fuel.withdrawal-slip.download', $slip).'"', false);
    }

    public function test_department_head_cannot_print_another_users_request_in_the_same_department(): void
    {
        $head = $this->user('department_head', 'HR');
        $requester = $this->user('department_head', 'HR');
        $driver = $this->user('driver', 'HR');
        $slip = $this->slip($driver, $head, $requester, 'department_head');
        $slip->update(['status' => 'pending_staff', 'requesting_department_id' => $head->department_id]);

        $this->actingAs($head)
            ->get(route('fuel.withdrawal-slip.index'))
            ->assertOk()
            ->assertSee($slip->slip_number)
            ->assertDontSee('href="'.route('fuel.withdrawal-slip.print', $slip).'"', false)
            ->assertDontSee('href="'.route('fuel.withdrawal-slip.download', $slip).'"', false);

        foreach (['print', 'download'] as $action) {
            $this->get(route('fuel.withdrawal-slip.'.$action, $slip))->assertForbidden();
        }
    }

    public function test_admin_can_change_the_head_on_a_staff_created_slip(): void
    {
        $admin = $this->user('admin');
        $driver = $this->user('driver', 'Engineering');
        $firstHead = $this->user('department_head', 'Engineering');
        $secondHead = $this->user('department_head', 'Engineering');
        $creator = $this->user('fuel_staff');
        $slip = $this->slip($driver, $firstHead, $creator, 'fuel_staff');

        $this->actingAs($admin)
            ->putJson(route('fuel.withdrawal-slip.update', $slip), $this->payload($slip, [
                'department_head_id' => $secondHead->user_id,
            ]))
            ->assertOk();

        $this->assertSame($secondHead->user_id, $slip->fresh()->dept_head_id);
        $notification = Notification::where('fuel_withdrawal_slip_id', $slip->fuel_withdrawal_slip_id)
            ->where('expiry_type', 'fuel_edited')
            ->firstOrFail();
        $this->assertContains([
            'label' => 'Department head',
            'old' => $firstHead->name,
            'new' => $secondHead->name,
        ], $notification->data['changes']);
    }

    public function test_head_from_another_department_is_rejected(): void
    {
        $admin = $this->user('admin');
        $driver = $this->user('driver', 'Engineering');
        $engineeringHead = $this->user('department_head', 'Engineering');
        $financeHead = $this->user('department_head', 'Finance');
        $slip = $this->slip($driver, $engineeringHead, $admin, 'admin');

        $this->actingAs($admin)
            ->putJson(route('fuel.withdrawal-slip.update', $slip), $this->payload($slip, [
                'department_head_id' => $financeHead->user_id,
            ]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('department_head_id');

        $this->assertSame($engineeringHead->user_id, $slip->fresh()->dept_head_id);
    }

    public function test_driver_and_department_head_cannot_manually_change_an_editable_slips_head(): void
    {
        $admin = $this->user('admin');
        $driver = $this->user('driver', 'Engineering');
        $firstHead = $this->user('department_head', 'Engineering');
        $secondHead = $this->user('department_head', 'Engineering');
        $slip = $this->slip($driver, $firstHead, $admin, 'admin');

        $this->actingAs($driver)
            ->putJson(route('fuel.withdrawal-slip.update', $slip), $this->payload($slip, [
                'department_head_id' => $secondHead->user_id,
            ]))
            ->assertForbidden();
        $this->assertSame($firstHead->user_id, $slip->fresh()->dept_head_id);

        $this->actingAs($firstHead)
            ->putJson(route('fuel.withdrawal-slip.update', $slip), $this->payload($slip, [
                'department_head_id' => $secondHead->user_id,
            ]))
            ->assertOk();
        $this->assertSame($firstHead->user_id, $slip->fresh()->dept_head_id);
    }

    public function test_old_slip_without_creator_metadata_is_locked(): void
    {
        $admin = $this->user('admin');
        $driver = $this->user('driver', 'Engineering');
        $firstHead = $this->user('department_head', 'Engineering');
        $secondHead = $this->user('department_head', 'Engineering');
        $slip = $this->slip($driver, $firstHead, null, null);

        $this->actingAs($admin)
            ->putJson(route('fuel.withdrawal-slip.update', $slip), $this->payload($slip, [
                'department_head_id' => $secondHead->user_id,
            ]))
            ->assertOk();

        $this->assertSame($firstHead->user_id, $slip->fresh()->dept_head_id);
    }

    public function test_driver_cannot_create_a_new_trip_ticket(): void
    {
        $driver = $this->user('driver', 'Engineering');

        $this->actingAs($driver)->get(route('fuel.withdrawal-slip.index'))
            ->assertOk()
            ->assertDontSee('id="openWsModalBtn"', false);

        $this->actingAs($driver)
            ->post(route('fuel.withdrawal-slip.store'), $this->createPayload([
                'driver_name' => $driver->name,
            ]))
            ->assertForbidden();

        $this->assertDatabaseCount('fuel_withdrawal_slips', 0);
    }

    public function test_department_head_can_select_drivers_from_own_and_other_departments(): void
    {
        $head = $this->user('department_head', 'Engineering');
        $ownDriver = $this->user('driver', 'Engineering');
        $otherDriver = $this->user('driver', 'GSO');

        $this->actingAs($head)->get(route('fuel.withdrawal-slip.index'))
            ->assertOk()
            ->assertSee('New Driver\'s Trip Ticket')
            ->assertSee('value="'.$ownDriver->user_id.'"', false)
            ->assertSee('value="'.$otherDriver->user_id.'"', false);
    }

    public function test_trip_ticket_requires_part_a_and_saves_without_fuel_fields(): void
    {
        $driver = $this->user('driver', 'Engineering');
        $head = $this->user('department_head', 'Engineering');
        $this->actingAs($head)->get(route('fuel.withdrawal-slip.index'))
            ->assertOk()
            ->assertDontSee('name="slip_number"', false)
            ->assertDontSee('id="slipNoDisplay"', false)
            ->assertSee('Driver present?')
            ->assertSee('id="driverPartBFields" disabled', false);
        $payload = array_diff_key($this->createPayload(['driver_id' => $driver->user_id, 'driver_name' => $driver->name]), array_flip([
            'charged_to', 'quantity', 'unit', 'particulars',
        ]));
        $payload['time_departure_office'] = '08:30';
        $payload['gas_balance_a'] = '3.00';

        $this->actingAs($head)->postJson(route('fuel.withdrawal-slip.store'), array_diff_key(
            $payload, array_flip(['passenger_name', 'destinations', 'purpose'])
        ))->assertUnprocessable()->assertJsonValidationErrors(['passenger_name', 'destinations', 'purpose']);

        $this->actingAs($head)->post(route('fuel.withdrawal-slip.store'), $payload)
            ->assertRedirect(route('fuel.withdrawal-slip.index'))
            ->assertSessionHas('ticket_download_id');

        $slip = FuelWithdrawalSlip::firstOrFail();
        $this->actingAs($head)->get(route('fuel.withdrawal-slip.index'))
            ->assertOk()
            ->assertSee(route('fuel.withdrawal-slip.download', $slip), false);
        $this->assertNotNull($slip->slip_number);
        $this->assertSame('Authorized Passenger', $slip->passenger_name);
        $this->assertSame('Municipal Hall', $slip->destinations);
        $this->assertNull($slip->quantity);
        $this->assertNull($slip->unit);
        $this->assertNull($slip->particulars);
        $this->assertNull($slip->time_departure_office);
        $this->assertNull($slip->gas_balance_a);
    }

    public function test_optional_driver_section_is_saved_and_printed(): void
    {
        $driver = $this->user('driver', 'Engineering');
        $fuelStaff = $this->user('fuel_staff');
        $head = $this->user('department_head', 'Engineering');

        $this->actingAs($head)->post(route('fuel.withdrawal-slip.store'), $this->createPayload([
            'driver_id' => $driver->user_id,
            'driver_name' => $driver->name,
            'driver_present' => '1',
            'time_departure_office' => '08:30',
            'approx_distance' => '12.50',
            'gas_balance_a' => '3.00',
            'gas_issued_b' => '5.00',
            'trip_remarks' => 'Road inspection completed',
        ]))->assertRedirect(route('fuel.withdrawal-slip.index'));

        $slip = FuelWithdrawalSlip::firstOrFail();
        $this->assertSame('08:30', $slip->time_departure_office);
        $this->assertSame('Road inspection completed', $slip->trip_remarks);
        $this->actingAs($fuelStaff)->get(route('fuel.withdrawal-slip.print', $slip))
            ->assertOk()
            ->assertSee('8:30')
            ->assertSee('12.50')
            ->assertSee('8.00')
            ->assertSee('Road inspection completed');
    }

    public function test_fuel_staff_uses_driver_present_checkbox_for_optional_driver_details(): void
    {
        $fuelStaff = $this->user('fuel_staff', 'GSO');
        $admin = $this->user('admin', 'GSO');
        $driver = $this->user('driver', 'Engineering');
        $head = $this->user('department_head', 'Engineering');

        foreach ([$fuelStaff, $head, $admin] as $requestCreator) {
            $response = $this->actingAs($requestCreator)->get(route('fuel.withdrawal-slip.index'))
                ->assertOk()
                ->assertSee('id="driver_present"', false)
                ->assertSee('Driver present?')
                ->assertSee('Request outside the LGU?')
                ->assertSee('Check this if the request is for outside the LGU. A document signed by the Mayor is needed.');

            $this->assertMatchesRegularExpression(
                '/<fieldset id="driverPartBFields"\s+hidden\s+disabled>/',
                $response->getContent(),
            );
        }

        $basePayload = $this->createPayload([
            'driver_id' => $driver->user_id,
            'driver_name' => $driver->name,
            'department_head_id' => $head->user_id,
            'requesting_department_id' => $head->department_id,
            'time_departure_office' => '08:30',
            'trip_remarks' => 'Entered while driver was present',
        ]);

        $this->actingAs($fuelStaff)->post(route('fuel.withdrawal-slip.store'), $basePayload)
            ->assertRedirect(route('fuel.withdrawal-slip.index'));

        $withoutDriver = FuelWithdrawalSlip::latest('fuel_withdrawal_slip_id')->firstOrFail();
        $this->assertNull($withoutDriver->time_departure_office);
        $this->assertNull($withoutDriver->trip_remarks);

        $this->actingAs($fuelStaff)->post(route('fuel.withdrawal-slip.store'), [
            ...$basePayload,
            'driver_present' => '1',
        ])->assertRedirect(route('fuel.withdrawal-slip.index'));

        $withDriver = FuelWithdrawalSlip::latest('fuel_withdrawal_slip_id')->firstOrFail();
        $this->assertSame('08:30', $withDriver->time_departure_office);
        $this->assertSame('Entered while driver was present', $withDriver->trip_remarks);

        $this->actingAs($admin)->post(route('fuel.withdrawal-slip.store'), $basePayload)
            ->assertRedirect(route('fuel.withdrawal-slip.index'));
        $adminWithoutDriver = FuelWithdrawalSlip::latest('fuel_withdrawal_slip_id')->firstOrFail();
        $this->assertNull($adminWithoutDriver->time_departure_office);
        $this->assertNull($adminWithoutDriver->trip_remarks);

        $this->actingAs($admin)->post(route('fuel.withdrawal-slip.store'), [
            ...$basePayload,
            'driver_present' => '1',
        ])->assertRedirect(route('fuel.withdrawal-slip.index'));
        $adminWithDriver = FuelWithdrawalSlip::latest('fuel_withdrawal_slip_id')->firstOrFail();
        $this->assertSame('08:30', $adminWithDriver->time_departure_office);
        $this->assertSame('Entered while driver was present', $adminWithDriver->trip_remarks);
    }

    public function test_department_head_sees_own_vehicles_first_and_external_owners_are_notified(): void
    {
        $requestingHead = $this->user('department_head', 'HR');
        $driver = $this->user('driver', 'GSO');
        $driverHead = $this->user('department_head', 'GSO');
        $vehicleHead = $this->user('department_head', 'PESO');
        $hrVehicle = Vehicle::factory()->create(['department' => 'HR', 'plate_number' => 'HR-100']);
        $pesoVehicle = Vehicle::factory()->create(['department' => 'PESO Carmen', 'plate_number' => 'PESO-200']);

        $vehicles = $this->actingAs($requestingHead)
            ->getJson(route('fuel.withdrawal-slip.department-vehicles', $requestingHead->department_id))
            ->assertOk()->json();
        $this->assertSame($hrVehicle->vehicle_id, $vehicles[0]['id']);
        $this->assertTrue(collect($vehicles)->contains('id', $pesoVehicle->vehicle_id));

        $this->actingAs($requestingHead)->post(route('fuel.withdrawal-slip.store'), $this->createPayload([
            'driver_id' => $driver->user_id,
            'driver_name' => $driver->name,
            'plate_number' => $pesoVehicle->fuel_identifier,
            'vehicle_id' => $pesoVehicle->vehicle_id,
        ]))->assertRedirect(route('fuel.withdrawal-slip.index'));

        $slip = FuelWithdrawalSlip::firstOrFail();
        $this->assertSame($pesoVehicle->vehicle_id, $slip->vehicle_id);
        $this->assertSame($vehicleHead->department_id, $slip->vehicle_department_id);
        foreach ([$driver, $driverHead, $vehicleHead] as $recipient) {
            $this->assertDatabaseHas('notifications', [
                'user_id' => $recipient->user_id,
                'fuel_withdrawal_slip_id' => $slip->getKey(),
            ]);
        }

        $ownerNotification = Notification::where('user_id', $vehicleHead->user_id)
            ->where('fuel_withdrawal_slip_id', $slip->getKey())->firstOrFail();
        $this->actingAs($vehicleHead)->getJson(route('notifications.details', $ownerNotification))
            ->assertOk()->assertJsonPath('id', $ownerNotification->getKey())
            ->assertJsonFragment(['label' => 'Vehicle', 'value' => 'PESO-200'])
            ->assertJsonFragment(['label' => 'Purpose', 'value' => $slip->purpose])
            ->assertJsonFragment(['label' => 'Requesting department', 'value' => 'HR'])
            ->assertJsonFragment(['label' => 'Status', 'value' => 'Pending for Withdrawal Slip'])
            ->assertJsonPath('message', 'Withdrawal slip #'.$slip->slip_number.': Pending for Withdrawal Slip');
        $this->assertSame('pending_staff', $slip->fresh()->status);
        $this->assertFalse($ownerNotification->fresh()->is_read);
        $this->actingAs($vehicleHead)->getJson(route('notifications.dropdown'))
            ->assertOk()->assertJsonPath('count', 1)
            ->assertJsonPath('items.0.id', $ownerNotification->getKey())
            ->assertJsonPath('items.0.title', 'Your Department Vehicle Requested - Ticket #'.$slip->slip_number.' - Pending Approval');
        $this->get(route('notifications.index'))->assertOk()
            ->assertSee("Driver&#039;s Trip Ticket Uses Your Department Vehicle", false)
            ->assertSee('PESO-200');

        $read = $this->postJson(route('notifications.read', $ownerNotification), ['follow' => 1])
            ->assertOk()->assertJsonPath('count', 0)
            ->assertJsonPath('redirect_url', route('vehicle.profile', $pesoVehicle->vehicle_id));
        $this->get($read->json('redirect_url'))->assertOk()->assertSee('PESO-200');

        $unrelatedHead = $this->user('department_head', 'Engineering');
        $this->actingAs($unrelatedHead)->getJson(route('notifications.dropdown'))
            ->assertOk()->assertJsonPath('count', 0);
        $this->postJson(route('notifications.read', $ownerNotification), ['follow' => 1])->assertForbidden();
        $this->getJson(route('notifications.details', $ownerNotification))->assertForbidden();
    }

    public function test_department_head_driver_picker_groups_own_department_first(): void
    {
        $head = $this->user('department_head', 'HR');
        $localDriver = $this->user('driver', 'HR');
        $externalDriver = $this->user('driver', 'GSO');

        $groups = app(FuelDriverDirectory::class)->groupedFor($head->department_id);
        $this->assertSame($localDriver->user_id, $groups['my_department']->first()['user_id']);
        $this->assertSame($externalDriver->user_id, $groups['other_departments']->first()['user_id']);
    }

    public function test_editing_to_an_external_vehicle_notifies_its_department_head(): void
    {
        $requestingHead = $this->user('department_head', 'HR');
        $driver = $this->user('driver', 'HR');
        $vehicleHead = $this->user('department_head', 'PESO');
        $hrVehicle = Vehicle::factory()->create(['department' => 'HR', 'plate_number' => 'HR-101']);
        $pesoVehicle = Vehicle::factory()->create(['department' => 'PESO', 'plate_number' => 'PESO-201']);

        $this->actingAs($requestingHead)->post(route('fuel.withdrawal-slip.store'), $this->createPayload([
            'driver_id' => $driver->user_id,
            'driver_name' => $driver->name,
            'plate_number' => $hrVehicle->fuel_identifier,
            'vehicle_id' => $hrVehicle->vehicle_id,
        ]))->assertRedirect(route('fuel.withdrawal-slip.index'));
        $slip = FuelWithdrawalSlip::firstOrFail();

        $this->actingAs($requestingHead)->putJson(route('fuel.withdrawal-slip.update', $slip), $this->payload($slip, [
            'plate_number' => $pesoVehicle->fuel_identifier,
            'vehicle_id' => $pesoVehicle->vehicle_id,
        ]))->assertOk();

        $this->assertSame($vehicleHead->department_id, $slip->fresh()->vehicle_department_id);
        $this->assertDatabaseHas('notifications', [
            'user_id' => $vehicleHead->user_id,
            'fuel_withdrawal_slip_id' => $slip->getKey(),
            'title' => "Driver's Trip Ticket Uses Your Department Vehicle",
        ]);
    }

    public function test_driver_vehicle_picker_remains_available_but_creation_is_forbidden(): void
    {
        $driver = $this->user('driver', 'HR');
        $this->user('department_head', 'HR');
        $assigned = Vehicle::factory()->create(['department' => 'HR', 'plate_number' => 'HR-DRIVER']);
        $other = Vehicle::factory()->create(['department' => 'GSO', 'plate_number' => 'GSO-OTHER']);
        DriverVehicleAssignment::create(['user_id' => $driver->user_id, 'vehicle_id' => $assigned->vehicle_id]);

        $this->actingAs($driver)
            ->getJson(route('fuel.withdrawal-slip.driver-vehicles', $driver))
            ->assertOk()->assertJsonCount(1)->assertJsonPath('0.id', $assigned->vehicle_id);

        $this->actingAs($driver)->postJson(route('fuel.withdrawal-slip.store'), $this->createPayload([
            'driver_name' => $driver->name,
            'plate_number' => $other->fuel_identifier,
            'vehicle_id' => $other->vehicle_id,
        ]))->assertForbidden();

        $this->actingAs($driver)->post(route('fuel.withdrawal-slip.store'), $this->createPayload([
            'driver_name' => $driver->name,
            'plate_number' => $assigned->fuel_identifier,
            'vehicle_id' => $assigned->vehicle_id,
        ]))->assertForbidden();
        $this->assertDatabaseCount('fuel_withdrawal_slips', 0);
    }

    public function test_driver_cannot_create_when_department_has_no_head(): void
    {
        $driver = $this->user('driver', 'No Head Department');

        $this->actingAs($driver)
            ->postJson(route('fuel.withdrawal-slip.store'), $this->createPayload([
                'driver_name' => $driver->name,
            ]))
            ->assertForbidden();

        $this->assertDatabaseCount('fuel_withdrawal_slips', 0);
    }

    private function user(string $role, ?string $department = null, ?string $name = null): User
    {
        return User::factory()->create([
            'role' => $role,
            'department' => $department,
            'name' => $name ?? fake()->unique()->name(),
            'is_active' => true,
        ]);
    }

    private function slip(User $driver, User $head, ?User $creator, ?string $creatorRole): FuelWithdrawalSlip
    {
        return FuelWithdrawalSlip::create([
            'slip_number' => fake()->unique()->numerify('####'),
            'date' => '2026-11-12',
            'charged_to' => 'M.O',
            'driver_name' => $driver->name,
            'plate_number' => 'ABC-1234',
            'issued_by' => $creator?->name ?? 'Legacy User',
            'quantity' => 10,
            'unit' => 'LITERS',
            'particulars' => 'XCS',
            'purpose' => 'Official travel',
            'passenger_name' => 'Authorized Passenger',
            'destinations' => 'Municipal Hall',
            'user_id' => $driver->user_id,
            'dept_head_id' => $head->user_id,
            'created_by' => $creator?->user_id,
            'created_by_role' => $creatorRole,
            'status' => 'pending_dept_head',
        ]);
    }

    /** @param array<string, mixed> $overrides */
    private function payload(FuelWithdrawalSlip $slip, array $overrides = []): array
    {
        return array_merge([
            'slip_number' => $slip->slip_number,
            'date' => $slip->date->toDateString(),
            'charged_to' => $slip->charged_to,
            'driver_id' => $slip->user_id,
            'driver_name' => $slip->driver_name,
            'plate_number' => $slip->plate_number,
            'approved_by' => $slip->approved_by,
            'quantity' => $slip->quantity,
            'unit' => $slip->unit,
            'particulars' => $slip->particulars,
            'purpose' => $slip->purpose,
            'passenger_name' => $slip->passenger_name,
            'destinations' => $slip->destinations,
            'department_head_id' => $slip->dept_head_id,
        ], $overrides);
    }

    /** @param array<string, mixed> $overrides */
    private function createPayload(array $overrides = []): array
    {
        return array_merge([
            'slip_number' => '0099',
            'date' => '2026-11-12',
            'charged_to' => 'M.O',
            'driver_name' => 'Driver',
            'plate_number' => 'ABC-1234',
            'quantity' => 10,
            'unit' => 'LITERS',
            'particulars' => 'XCS',
            'purpose' => 'Official travel',
            'passenger_name' => 'Authorized Passenger',
            'destinations' => 'Municipal Hall',
        ], $overrides);
    }
}
