<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\DriverVehicleAssignment;
use App\Models\FuelRecord;
use App\Models\FuelStaffAsset;
use App\Models\FuelWithdrawalSlip;
use App\Models\Notification;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CrossDepartmentFuelWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_outside_lgu_ticket_requires_and_keeps_a_mayor_signed_request(): void
    {
        Storage::fake('local');
        $head = $this->user('department_head', 'HR');
        $otherHead = $this->user('department_head', 'GSO');
        $driver = $this->user('driver', 'HR');

        $this->actingAs($head)->post(route('fuel.withdrawal-slip.store'), $this->slipPayload($driver, null, [
            'outside_lgu' => '1',
        ]))->assertSessionHasErrors('mayor_request_document');

        $this->post(route('fuel.withdrawal-slip.store'), $this->slipPayload($driver, null, [
            'outside_lgu' => '1',
            'mayor_request_document' => UploadedFile::fake()->create('signed-request.txt', 10, 'text/plain'),
        ]))->assertSessionHasErrors([
            'mayor_request_document' => 'Only PDF, JPG, or PNG files are allowed.',
        ]);

        $this->post(route('fuel.withdrawal-slip.store'), $this->slipPayload($driver, null, [
            'outside_lgu' => '1',
            'mayor_request_document' => UploadedFile::fake()->create('oversized.pdf', 10241, 'application/pdf'),
        ]))->assertSessionHasErrors([
            'mayor_request_document' => 'This file is more than 10 MB. Choose a smaller file.',
        ]);

        $this->post(route('fuel.withdrawal-slip.store'), $this->slipPayload($driver, null, [
            'outside_lgu' => '1',
            'mayor_request_document' => UploadedFile::fake()->create('signed-request.pdf', 100, 'application/pdf'),
        ]))->assertRedirect();

        $slip = FuelWithdrawalSlip::firstOrFail();
        $this->assertTrue($slip->outside_lgu);
        $this->assertSame('signed-request.pdf', $slip->mayor_request_document_name);
        $this->assertSame($head->user_id, $slip->mayor_request_document_uploaded_by);
        $this->assertNotNull($slip->mayor_request_document_uploaded_at);
        Storage::disk('local')->assertExists($slip->mayor_request_document_path);
        $preview = $this->get(route('fuel.withdrawal-slip.mayor-request', $slip))->assertOk();
        $this->assertStringStartsWith('inline;', $preview->headers->get('Content-Disposition'));
        $this->actingAs($otherHead)->get(route('fuel.withdrawal-slip.mayor-request', $slip))->assertForbidden();

        $savedPath = $slip->mayor_request_document_path;
        $this->actingAs($head)->put(route('fuel.withdrawal-slip.update', $slip), $this->slipPayload($driver))
            ->assertRedirect(route('fuel.withdrawal-slip.index'));
        $slip->refresh();
        $this->assertFalse($slip->outside_lgu);
        $this->assertNull($slip->mayor_request_document_path);
        $this->assertNull($slip->mayor_request_document_uploaded_by);
        Storage::disk('local')->assertMissing($savedPath);

        $this->actingAs($head)->post(route('fuel.withdrawal-slip.store'), $this->slipPayload($driver, null, [
            'mayor_request_document' => UploadedFile::fake()->create('ignored.exe', 100, 'application/x-msdownload'),
        ]))->assertSessionDoesntHaveErrors('mayor_request_document');
        $insideSlip = FuelWithdrawalSlip::latest('fuel_withdrawal_slip_id')->firstOrFail();
        $this->assertFalse($insideSlip->outside_lgu);
        $this->assertNull($insideSlip->mayor_request_document_path);
    }

    public function test_driver_cannot_create_a_department_head_ticket_by_changing_session_role(): void
    {
        $driver = $this->user('driver', 'GSO');
        $this->actingAs($driver)->withSession(['active_role' => 'department_head'])
            ->post(route('fuel.withdrawal-slip.store'), $this->slipPayload($driver))
            ->assertForbidden();

        $this->assertDatabaseCount('fuel_withdrawal_slips', 0);
    }

    public function test_department_head_creator_has_correct_recipients_without_duplicates(): void
    {
        $head = $this->user('department_head', 'HR');
        $homeHead = $this->user('department_head', 'GSO');
        $staff = $this->user('fuel_staff');
        $driver = $this->user('driver', 'GSO');
        Vehicle::factory()->create(['department' => 'GSO', 'plate_number' => 'TEST-01']);

        $this->actingAs($head)->post(route('fuel.withdrawal-slip.store'), $this->slipPayload($driver, $driver->department_id))
            ->assertRedirect();

        $slip = FuelWithdrawalSlip::firstOrFail();
        $this->assertSame('pending_staff', $slip->status);
        foreach ([$driver, $homeHead, $staff] as $recipient) {
            $this->assertSame(1, Notification::where('user_id', $recipient->user_id)->where('fuel_withdrawal_slip_id', $slip->getKey())->count());
        }
    }

    public function test_staff_creator_is_approved_and_preserves_legacy_charge_for_record(): void
    {
        $staff = $this->user('fuel_staff');
        $requestingHead = $this->user('department_head', 'GSO');
        $driver = $this->user('driver', 'GSO');
        $vehicle = Vehicle::factory()->create(['department' => 'GSO', 'plate_number' => 'CROSS-01']);
        DriverVehicleAssignment::create(['user_id' => $driver->user_id, 'vehicle_id' => $vehicle->vehicle_id]);
        FuelStaffAsset::create(['user_id' => $staff->user_id, 'vehicle_id' => $vehicle->vehicle_id, 'assigned_by_user_id' => $staff->user_id]);

        $this->actingAs($staff)->post(route('fuel.withdrawal-slip.store'), $this->slipPayload($driver, $requestingHead->department_id, [
            'department_head_id' => $requestingHead->user_id,
            'plate_number' => 'CROSS-01',
            'charged_to' => 'Special Project',
        ]))->assertRedirect();

        $slip = FuelWithdrawalSlip::firstOrFail();
        $this->assertSame('approved', $slip->status);
        foreach ([$driver, $requestingHead] as $recipient) {
            $this->assertSame(1, Notification::where('user_id', $recipient->user_id)->where('fuel_withdrawal_slip_id', $slip->getKey())->count());
        }

        $this->actingAs($staff)->post(route('fuel.records.store'), $this->recordPayload($vehicle, $slip))->assertRedirect();
        $this->assertDatabaseHas('fuel_records', ['slip_id' => $slip->getKey(), 'charged_to' => 'Special Project']);
    }

    public function test_staff_approval_adds_uncategorized_vehicle_to_managed_assets(): void
    {
        $staff = $this->user('fuel_staff');
        $driver = $this->user('driver', 'HR');
        $vehicle = Vehicle::factory()->create([
            'department' => 'HR',
            'plate_number' => 'ABC 123',
            'fuel_service_category' => null,
        ]);
        $slip = FuelWithdrawalSlip::create($this->slipAttributes($driver, [
            'plate_number' => $vehicle->plate_number,
            'status' => 'pending_staff',
            'gas_balance_a' => 3.5,
            'gas_purchased_c' => 2,
        ]));

        $this->actingAs($staff)
            ->patch(route('fuel.withdrawal-slip.approve', $slip))
            ->assertRedirect(route('fuel.withdrawal-slip.issue-fuel', $slip));

        $this->actingAs($staff)
            ->get(route('fuel.records.create', ['ws_id' => $slip->getKey()]))
            ->assertOk()
            ->assertViewHas('wsPrefill', fn (array $prefill) =>
                $prefill['driver_name'] === $driver->name
                && $prefill['plate_number'] === $vehicle->plate_number
                && $prefill['slip_number'] === $slip->slip_number
                && $prefill['gas_balance_a'] === '3.50'
                && $prefill['gas_purchased_c'] === '2.00'
            )
            ->assertSee('name="withdrawal_slip[driver_name]" value="'.$driver->name.'"', false)
            ->assertSee('name="withdrawal_slip[plate_number]" value="'.$vehicle->plate_number.'"', false);

        $this->assertDatabaseHas('fuel_staff_assets', [
            'user_id' => $staff->user_id,
            'vehicle_id' => $vehicle->vehicle_id,
            'assigned_by_user_id' => $staff->user_id,
        ]);
        $this->assertNull($vehicle->fresh()->fuel_service_category);
    }

    public function test_admin_approval_is_visible_in_the_fuel_staff_approved_queue(): void
    {
        $admin = $this->user('admin');
        $staff = $this->user('fuel_staff');
        $driver = $this->user('driver', 'HR');
        $slip = FuelWithdrawalSlip::create($this->slipAttributes($driver, [
            'slip_number' => 'ADMIN-WS-01',
            'status' => 'pending_staff',
        ]));

        $this->actingAs($admin)
            ->patch(route('fuel.withdrawal-slip.approve', $slip))
            ->assertRedirect(route('fuel.withdrawal-slip.issue-fuel', $slip));

        $this->assertSame('approved', $slip->fresh()->status);
        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $admin->user_id,
            'action' => 'withdrawal_slip_approve',
        ]);

        $this->actingAs($staff)
            ->get(route('fuel.withdrawal-slip.approved'))
            ->assertOk()
            ->assertViewIs('fuel.withdrawal-slip.index')
            ->assertViewHas('wsStatus', 'approved')
            ->assertViewHas('recentSlips', fn ($slips) => $slips->contains('fuel_withdrawal_slip_id', $slip->getKey()))
            ->assertSee('ADMIN-WS-01');
    }

    public function test_approved_page_excludes_slips_already_used_in_fuel_records(): void
    {
        $staff = $this->user('fuel_staff');
        $driver = $this->user('driver', 'HR');
        $vehicle = Vehicle::factory()->create(['plate_number' => 'QUEUE-01']);
        FuelStaffAsset::create([
            'user_id' => $staff->user_id,
            'vehicle_id' => $vehicle->vehicle_id,
            'assigned_by_user_id' => $staff->user_id,
        ]);
        $usedSlip = FuelWithdrawalSlip::create($this->slipAttributes($driver, [
            'slip_number' => 'USED-WS-01', 'plate_number' => 'QUEUE-01',
        ]));
        $availableSlip = FuelWithdrawalSlip::create($this->slipAttributes($driver, [
            'slip_number' => 'OPEN-WS-02', 'plate_number' => 'QUEUE-01',
        ]));

        $this->actingAs($staff)->post(route('fuel.records.store'), $this->recordPayload($vehicle, $usedSlip))
            ->assertRedirect();

        $this->get(route('fuel.withdrawal-slip.approved'))
            ->assertOk()
            ->assertViewIs('fuel.withdrawal-slip.index')
            ->assertViewHas('recentSlips', fn ($slips) => $slips->total() === 1
                && $slips->contains('fuel_withdrawal_slip_id', $availableSlip->getKey())
                && ! $slips->contains('fuel_withdrawal_slip_id', $usedSlip->getKey()));

        // Older links may exist only on the Fuel Record side.
        $usedSlip->update(['fuel_record_id' => null]);
        $this->get(route('fuel.withdrawal-slip.approved'))
            ->assertViewHas('recentSlips', fn ($slips) => $slips->total() === 1
                && ! $slips->contains('fuel_withdrawal_slip_id', $usedSlip->getKey()));
    }

    public function test_approved_trip_ticket_opens_fuel_issue_form_and_prints_classic_withdrawal_slip(): void
    {
        $staff = $this->user('fuel_staff');
        $driver = $this->user('driver', 'HR');
        Vehicle::factory()->create(['plate_number' => 'TEST-01']);
        $slip = FuelWithdrawalSlip::create($this->slipAttributes($driver, [
            'status' => 'pending_staff', 'quantity' => null, 'unit' => null,
            'charged_to' => null, 'particulars' => null,
        ]));

        $this->actingAs($staff)->get(route('fuel.withdrawal-slip.fuel-slip.print', $slip))->assertForbidden();
        $this->actingAs($staff)->patch(route('fuel.withdrawal-slip.approve', $slip))
            ->assertRedirect(route('fuel.withdrawal-slip.issue-fuel', $slip));
        $this->actingAs($staff)->get(route('fuel.withdrawal-slip.index'))
            ->assertOk()
            ->assertSee('Create Withdrawal Slip')
            ->assertDontSee('Create Record');
        $this->actingAs($staff)->get(route('fuel.records.create', ['ws_id' => $slip->getKey()]))
            ->assertRedirect(route('fuel.withdrawal-slip.issue-fuel', $slip));
        $this->actingAs($staff)->post(route('fuel.records.store'), $this->recordPayload(Vehicle::where('plate_number', 'TEST-01')->firstOrFail(), $slip))
            ->assertSessionHasErrors('source_withdrawal_slip_id');
        $this->actingAs($staff)->get(route('fuel.withdrawal-slip.issue-fuel', $slip))
            ->assertOk()
            ->assertSee($driver->name)
            ->assertSee('TEST-01')
            ->assertSee('<span class="fuel-slip-value" style="text-align:left">M.O</span>', false)
            ->assertDontSee('name="charged_to"', false)
            ->assertSee('<option value="DIESEL"', false)
            ->assertSee('<span>No.</span><span class="fuel-slip-value"></span>', false)
            ->assertSee('name="quantity"', false);

        $this->actingAs($staff)->patch(route('fuel.withdrawal-slip.save-fuel-issue', $slip), [
            'charged_to' => 'Changed by request', 'quantity' => '3', 'particulars' => 'DIESEL',
            'driver_name' => 'Tampered Driver', 'plate_number' => 'FAKE-01',
        ])->assertRedirect(route('fuel.withdrawal-slip.fuel-slip.print', $slip));

        $slip->refresh();
        $this->assertSame($driver->name, $slip->driver_name);
        $this->assertSame('TEST-01', $slip->plate_number);
        $this->assertSame('3.00', $slip->quantity);
        $this->assertSame('LITERS', $slip->unit);
        $this->assertSame('M.O', $slip->charged_to);
        $this->assertSame('DIESEL', $slip->particulars);
        $this->actingAs($staff)->get(route('fuel.withdrawal-slip.index'))
            ->assertOk()
            ->assertSee('View / Print Slip')
            ->assertSee('Create Record');
        $this->actingAs($staff)->get(route('fuel.withdrawal-slip.fuel-slip.print', $slip))
            ->assertOk()
            ->assertSee('WITHDRAWAL SLIP')
            ->assertSee('class="banner-art" src="'.asset('images/withdrawal_header.jpeg').'"', false)
            ->assertSee('<div class="ornament" aria-hidden="true">-oOo-</div>', false)
            ->assertSee('THREE')
            ->assertSee('M.O')
            ->assertSee('DIESEL')
            ->assertSee('<span>No.</span><span class="line"></span>', false)
            ->assertSee('<div class="signature"></div>', false)
            ->assertSee($driver->name)
            ->assertSee('TEST-01');
    }

    public function test_fuel_staff_withdrawal_list_counts_dedicated_approved_slips(): void
    {
        $staff = $this->user('fuel_staff');
        $driver = $this->user('driver', 'HR');
        FuelWithdrawalSlip::create($this->slipAttributes($driver, ['status' => 'approved']));

        $this->actingAs($staff)
            ->get(route('fuel.withdrawal-slip.index'))
            ->assertOk()
            ->assertViewHas('statusCounts', fn (array $counts) => $counts['approved'] === 1);
    }

    public function test_trip_ticket_headings_approved_actions_and_slip_filter(): void
    {
        $staff = $this->user('fuel_staff');
        $driver = $this->user('driver', 'HR');
        FuelWithdrawalSlip::create($this->slipAttributes($driver, [
            'slip_number' => 'AWAITING-WS-01', 'quantity' => null,
        ]));
        FuelWithdrawalSlip::create($this->slipAttributes($driver, [
            'slip_number' => 'CREATED-WS-02', 'quantity' => 10,
        ]));
        FuelWithdrawalSlip::create($this->slipAttributes($driver, [
            'slip_number' => 'PENDING-WS-03', 'status' => 'pending_staff', 'quantity' => null,
        ]));
        FuelWithdrawalSlip::create($this->slipAttributes($driver, [
            'slip_number' => 'DECLINED-WS-04', 'status' => 'declined', 'quantity' => null,
        ]));

        $this->actingAs($staff)->get(route('fuel.withdrawal-slip.index'))
            ->assertOk()
            ->assertSee('Driver Trip Ticket Request - Pending for Withdrawal Slip')
            ->assertSee('<th>Status</th>', false)
            ->assertSee('data-label="Status"', false);

        $this->get(route('fuel.withdrawal-slip.index', ['ws_status' => 'approved']))
            ->assertOk()
            ->assertSee('Approved Driver Trip Tickets')
            ->assertDontSee('<th>Status</th>', false)
            ->assertDontSee('data-label="Status"', false)
            ->assertSee('Create Withdrawal Slip')
            ->assertSee('View / Print Slip')
            ->assertSee('ws-action--create-slip', false)
            ->assertSee('ws-action--view-slip', false)
            ->assertSee('ws-action--record', false);

        $this->get(route('fuel.withdrawal-slip.index', ['ws_status' => 'approved', 'ws_slip_filter' => 'awaiting', 'ws_search' => 'WS-0']))
            ->assertOk()
            ->assertViewHas('statusCounts', fn (array $counts) => $counts['approved'] === 2)
            ->assertViewHas('recentSlips', fn ($slips) => $slips->total() === 1)
            ->assertSee('AWAITING-WS-01')
            ->assertDontSee('CREATED-WS-02');

        $this->get(route('fuel.withdrawal-slip.index', ['ws_status' => 'approved', 'ws_slip_filter' => 'created', 'ws_sort' => 'oldest']))
            ->assertOk()
            ->assertViewHas('statusCounts', fn (array $counts) => $counts['approved'] === 2)
            ->assertViewHas('recentSlips', fn ($slips) => $slips->total() === 1)
            ->assertSee('CREATED-WS-02')
            ->assertDontSee('AWAITING-WS-01');

        $this->get(route('fuel.withdrawal-slip.index', ['ws_status' => 'declined']))
            ->assertOk()
            ->assertSee('Declined Driver Trip Tickets')
            ->assertSee('<th>Status</th>', false)
            ->assertSee('data-label="Status"', false);
    }

    public function test_approved_filter_shows_only_tickets_available_for_fuel_records(): void
    {
        $staff = $this->user('fuel_staff');
        $driver = $this->user('driver', 'HR');
        $vehicle = Vehicle::factory()->create(['plate_number' => 'QUEUE-02']);
        FuelStaffAsset::create([
            'user_id' => $staff->user_id,
            'vehicle_id' => $vehicle->vehicle_id,
            'assigned_by_user_id' => $staff->user_id,
        ]);
        $usedSlip = FuelWithdrawalSlip::create($this->slipAttributes($driver, [
            'slip_number' => 'USED-WS-02', 'plate_number' => 'QUEUE-02',
        ]));
        $availableSlip = FuelWithdrawalSlip::create($this->slipAttributes($driver, [
            'slip_number' => 'OPEN-WS-03', 'plate_number' => 'QUEUE-02',
        ]));

        $this->actingAs($staff)->post(route('fuel.records.store'), $this->recordPayload($vehicle, $usedSlip))
            ->assertRedirect();

        $this->get(route('fuel.withdrawal-slip.index', ['ws_status' => 'approved']))
            ->assertViewHas('recentSlips', fn ($slips) => $slips->total() === 1
                && ! $slips->contains('fuel_withdrawal_slip_id', $usedSlip->getKey())
                && $slips->contains('fuel_withdrawal_slip_id', $availableSlip->getKey()))
            ->assertViewHas('statusCounts', fn (array $counts) => $counts['all'] === 0 && $counts['approved'] === 1)
            ->assertSee('ws_status=approved', false);

        $this->get(route('fuel.withdrawal-slip.index', ['ws_status' => 'approved']))
            ->assertOk()
            ->assertViewHas('statusCounts', fn (array $counts) => $counts['all'] === 0 && $counts['approved'] === 1)
            ->assertViewHas('recentSlips', fn ($slips) => $slips->total() === 1
                && ! $slips->contains('fuel_withdrawal_slip_id', $usedSlip->getKey())
                && $slips->contains('fuel_withdrawal_slip_id', $availableSlip->getKey()))
            ->assertDontSee('USED-WS-02')
            ->assertSee('OPEN-WS-03');
    }

    public function test_fuel_staff_dashboard_counts_trip_tickets_awaiting_fuel_staff(): void
    {
        $staff = $this->user('fuel_staff');
        $driver = $this->user('driver', 'HR');
        $head = $this->user('department_head', 'HR');

        FuelWithdrawalSlip::create($this->slipAttributes($driver, [
            'slip_number' => 'STAFF-1', 'status' => 'pending_staff', 'created_by' => $head->user_id,
        ]));
        FuelWithdrawalSlip::create($this->slipAttributes($driver, [
            'slip_number' => 'LEGACY-1', 'status' => 'pending', 'user_id' => $head->user_id,
        ]));
        FuelWithdrawalSlip::create($this->slipAttributes($driver, [
            'slip_number' => 'HEAD-1', 'status' => 'pending_dept_head',
        ]));
        FuelWithdrawalSlip::create($this->slipAttributes($driver, [
            'slip_number' => 'DONE-1', 'status' => 'approved',
        ]));

        $this->actingAs($staff)
            ->get(route('fuel.dashboard'))
            ->assertOk()
            ->assertDontSee('Pending Defect Requests')
            ->assertViewHas('pendingFuelCount', 2);

        $this->get(route('fuel.withdrawal-slip.index', ['ws_status' => 'pending_staff']))
            ->assertOk()
            ->assertViewHas('statusCounts', fn (array $counts) => $counts['pending_staff'] === 2);
    }

    public function test_fuel_staff_dashboard_totals_quantities_on_released_withdrawal_slips(): void
    {
        $staff = $this->user('fuel_staff');
        $driver = $this->user('driver', 'HR');

        FuelWithdrawalSlip::create($this->slipAttributes($driver, [
            'slip_number' => 'ISSUED-1', 'date' => '2025-12-15', 'quantity' => 12.5,
        ]));
        FuelWithdrawalSlip::create($this->slipAttributes($driver, [
            'slip_number' => 'ISSUED-2', 'date' => '2026-11-25', 'quantity' => 7.25, 'is_archived' => true,
        ]));
        FuelWithdrawalSlip::create($this->slipAttributes($driver, [
            'slip_number' => 'NOT-ISSUED', 'quantity' => null,
        ]));
        FuelWithdrawalSlip::create($this->slipAttributes($driver, [
            'slip_number' => 'NOT-APPROVED', 'status' => 'pending_staff', 'quantity' => 50,
        ]));
        FuelWithdrawalSlip::create($this->slipAttributes($driver, [
            'slip_number' => 'RECORD-COPY', 'issued_by' => null, 'quantity' => 100,
        ]));

        $this->actingAs($staff)
            ->get(route('fuel.dashboard'))
            ->assertOk()
            ->assertViewHas('litersIssued', 19.75)
            ->assertSee('19.75');
    }

    public function test_fuel_record_keeps_ticket_identity_but_accepts_staff_verification_corrections(): void
    {
        $staff = $this->user('fuel_staff');
        $driver = $this->user('driver', 'HR');
        $approvedVehicle = Vehicle::factory()->create(['plate_number' => 'TEST-01']);
        $otherVehicle = Vehicle::factory()->create(['plate_number' => 'FAKE-99']);
        foreach ([$approvedVehicle, $otherVehicle] as $vehicle) {
            FuelStaffAsset::create([
                'user_id' => $staff->user_id,
                'vehicle_id' => $vehicle->vehicle_id,
                'assigned_by_user_id' => $staff->user_id,
            ]);
        }
        $slip = FuelWithdrawalSlip::create($this->slipAttributes($driver));

        $payload = $this->recordPayload($otherVehicle, $slip);
        $payload['perform_driver_task'] = '1';
        $payload['liters'] = 999;
        $payload['withdrawal_slip'] = ['quantity' => 999, 'driver_name' => 'Fake Driver', 'plate_number' => 'FAKE-99'];
        $payload['trip_ticket'] = ['driver_name' => 'Fake Driver', 'plate_number' => 'FAKE-99', 'gas_issued_b' => 999];

        $this->actingAs($staff)->post(route('fuel.records.store'), $payload)->assertRedirect();

        $record = FuelRecord::with('tripTicket')->firstOrFail();
        $this->assertSame($approvedVehicle->vehicle_id, $record->vehicle_id);
        $this->assertSame('999.00', $record->liters);
        $this->assertSame($driver->name, $record->tripTicket->driver_name);
        $this->assertSame('TEST-01', $record->tripTicket->plate_number);
        $this->assertSame('999.00', $record->tripTicket->gas_issued_b);
        $this->assertSame('999.00', $slip->fresh()->quantity);
        $this->assertSame('999.00', $slip->fresh()->gas_issued_b);
    }

    public function test_fuel_record_shows_and_saves_the_full_approved_trip_ticket(): void
    {
        $staff = $this->user('fuel_staff');
        $driver = $this->user('driver', 'HR');
        $vehicle = Vehicle::factory()->create(['plate_number' => 'TEST-01']);
        FuelStaffAsset::create([
            'user_id' => $staff->user_id,
            'vehicle_id' => $vehicle->vehicle_id,
            'assigned_by_user_id' => $staff->user_id,
        ]);
        $slip = FuelWithdrawalSlip::create($this->slipAttributes($driver, [
            'passenger_name' => 'Authorized Passenger',
            'destinations' => 'Municipal Hall',
            'purpose' => 'Site inspection',
            'time_departure_office' => '08:30',
            'time_issued_office' => '09:00',
            'time_departure_from' => '09:15',
            'time_arrival_office' => '10:30',
            'approx_distance' => '12.50',
            'gas_balance_a' => '2.00',
            'gas_issued_b' => '8.00',
            'gas_purchased_c' => '1.00',
            'gas_used_d' => '3.00',
            'gas_ending_e' => '8.00',
            'gear_oil' => '1.50',
            'lube_oil' => '0.50',
            'grease' => '0.25',
            'speedo_begin' => '1250.00',
            'speedo_end' => '1275.00',
            'speedo_distance' => '25.00',
            'trip_remarks' => 'Route checked',
        ]));

        $this->actingAs($staff)->get(route('fuel.records.create', ['ws_id' => $slip->getKey()]))
            ->assertOk()
            ->assertSee('A. To be filled by the administrative Official Authorizing Official Travel')
            ->assertSee('B. To be Filled by the Driver')
            ->assertSee("Perform the Driver's task on their behalf?", false)
            ->assertSee('id="fuelStaffPartBFields" class="m-0 min-w-0 border-0 p-0" disabled', false)
            ->assertSee('name="trip_ticket[authorized_passenger]" value="Authorized Passenger" readonly', false)
            ->assertSee('name="trip_ticket[places_visited]" rows="2" readonly>Municipal Hall</textarea>', false)
            ->assertSee('name="trip_ticket[issued_by_office]" value="09:00"', false)
            ->assertSee('name="trip_ticket[approx_distance_km]" value="12.50"', false)
            ->assertSee('name="trip_ticket[gas_balance_a]" value="2.00"', false)
            ->assertSee('name="trip_ticket[gas_issued_b]" value="8.00"', false)
            ->assertSee('name="trip_ticket[gas_ending_e]" value="8.00"', false)
            ->assertSee('name="trip_ticket[gear_oil]" value="1.50"', false)
            ->assertSee('name="trip_ticket[lube_oil]" value="0.50"', false)
            ->assertSee('name="trip_ticket[grease]" value="0.25"', false)
            ->assertSee('name="trip_ticket[speedo_begin]" value="1250.00"', false);

        $payload = $this->recordPayload($vehicle, $slip);
        $payload['trip_ticket'] = [
            'driver_name' => 'Tampered Driver',
            'plate_number' => 'FAKE-01',
            'authorized_passenger' => 'Tampered Passenger',
            'places_visited' => 'Tampered Place',
            'purpose' => 'Tampered Purpose',
            'gas_issued_b' => 999,
            'remarks' => 'Tampered Part B',
        ];
        $this->actingAs($staff)->post(route('fuel.records.store'), $payload)->assertRedirect();

        $record = FuelRecord::with('tripTicket')->firstOrFail();
        $ticket = $record->tripTicket;
        $this->assertSame($driver->name, $ticket->driver_name);
        $this->assertSame('TEST-01', $ticket->plate_number);
        $this->assertSame('Authorized Passenger', $ticket->authorized_passenger);
        $this->assertSame('Municipal Hall', $ticket->places_visited);
        $this->assertSame('Site inspection', $ticket->purpose);
        $this->assertSame('12.50', $ticket->approx_distance_km);
        $this->assertSame('8.00', $ticket->gas_issued_b);
        $this->assertSame('1.50', $ticket->gear_oil);
        $this->assertSame('0.50', $ticket->lube_oil);
        $this->assertSame('0.25', $ticket->grease);
        $this->assertSame('1250.00', $ticket->speedo_begin);
        $this->assertSame('1275.00', $ticket->speedo_end);
        $this->assertSame('25.00', $ticket->speedo_distance);
        $this->assertSame('Route checked', $ticket->remarks);

        $this->actingAs($staff)->get(route('fuel.records.edit', $record))
            ->assertOk()
            ->assertSee('name="trip_ticket[authorized_passenger]" value="Authorized Passenger" readonly', false);

        $updatePayload = $this->recordPayload($vehicle, $slip);
        $updatePayload['trip_ticket'] = ['authorized_passenger' => 'Changed on edit', 'purpose' => 'Changed on edit'];
        $this->actingAs($staff)->put(route('fuel.records.update', $record), $updatePayload)->assertRedirect();
        $this->assertSame('Authorized Passenger', $record->fresh()->tripTicket->authorized_passenger);
        $this->assertSame('Site inspection', $record->fresh()->tripTicket->purpose);
    }

    public function test_department_head_sees_fuel_records_requested_by_their_department(): void
    {
        $staff = $this->user('fuel_staff');
        $head = $this->user('department_head', 'HR');
        $driver = $this->user('driver', 'HR');
        $vehicle = Vehicle::factory()->create(['plate_number' => 'HR-100']);
        $slip = FuelWithdrawalSlip::create($this->slipAttributes($driver, [
            'plate_number' => $vehicle->plate_number,
            'requesting_department_id' => $head->department_id,
        ]));
        $record = FuelRecord::create([
            'user_id' => $staff->user_id,
            'vehicle_id' => $vehicle->vehicle_id,
            'record_year' => 2026,
            'record_month' => 11,
            'transaction_date' => '2026-11-15',
            'liters' => 10,
            'expense_amount' => 500,
            'approval_status' => 'approved',
            'slip_id' => $slip->getKey(),
        ]);
        $record->receipt()->create([
            'receipt_date' => '2026-11-15',
            'liters' => 10,
            'amount' => 500,
        ]);

        $this->actingAs($head)
            ->get(route('fuel.records.index'))
            ->assertOk()
            ->assertSee('HR-100')
            ->assertSee('10.00 L')
            ->assertDontSee('>Approval<', false)
            ->assertSee('>Slip #<', false)
            ->assertSee('#'.$slip->slip_number)
            ->assertSee('Archive record');

        $this->actingAs($head)
            ->patch(route('fuel.records.archive', $record))
            ->assertRedirect();
        $this->assertTrue($record->fresh()->is_archived);

        $this->actingAs($head)
            ->get(route('fuel.records.archived'))
            ->assertOk()
            ->assertSee('>Slip #<', false)
            ->assertSee('#'.$slip->slip_number);
    }

    public function test_decline_and_delete_release_slip_and_write_audit(): void
    {
        $staff = $this->user('fuel_staff');
        $admin = $this->user('admin');
        $driver = $this->user('driver', 'GSO');
        $vehicle = Vehicle::factory()->create();
        FuelStaffAsset::create(['user_id' => $staff->user_id, 'vehicle_id' => $vehicle->vehicle_id, 'assigned_by_user_id' => $admin->user_id]);

        foreach (['decline', 'delete'] as $index => $action) {
            $slip = FuelWithdrawalSlip::create($this->slipAttributes($driver, ['slip_number' => strtoupper($action)]));
            $record = FuelRecord::create([
                'user_id' => $admin->user_id, 'vehicle_id' => $vehicle->vehicle_id,
                'record_year' => 2026, 'record_month' => 11 + $index, 'transaction_date' => '2026-11-13',
                'liters' => 10, 'expense_amount' => 500, 'approval_status' => 'pending',
                'slip_id' => $slip->getKey(), 'charged_to' => $slip->charged_to,
            ]);
            $slip->update(['fuel_record_id' => $record->getKey()]);

            if ($action === 'decline') {
                $this->actingAs($staff)->patch(route('fuel.records.decline', $record), ['feedback' => 'Correct receipt'])->assertRedirect();
                $this->assertNull($record->fresh()->slip_id);
            } else {
                $this->actingAs($admin)->delete(route('fuel.records.destroy', $record))->assertRedirect();
                $this->assertDatabaseMissing('fuel_records', ['fuel_record_id' => $record->getKey()]);
            }
            $this->assertNull($slip->fresh()->fuel_record_id);
            $this->assertTrue(ActivityLog::where('action', 'fuel_record_slip_released')->where('description', 'like', "%#{$slip->getKey()}%")->exists());
        }
    }

    public function test_department_vehicle_picker_prioritizes_the_current_heads_department(): void
    {
        $head = $this->user('department_head', 'HR');
        $gsoHead = $this->user('department_head', 'GSO');
        Vehicle::factory()->create(['department' => 'GSO', 'plate_number' => 'GSO-002']);
        Vehicle::factory()->create(['department' => 'HR', 'plate_number' => 'HR-001']);

        $response = $this->actingAs($head)
            ->getJson(route('fuel.withdrawal-slip.department-vehicles', $gsoHead->department_id))
            ->assertOk();

        $this->assertSame('HR-001', $response->json('0.identifier'));
        $this->assertTrue($response->json('0.is_requesting_department'));
        $this->assertSame('GSO-002', $response->json('1.identifier'));
    }

    public function test_trip_ticket_picker_disables_repair_vehicles_and_hides_unserviceable_vehicles(): void
    {
        $head = $this->user('department_head', 'HR');
        $driver = $this->user('driver', 'HR');
        $repair = Vehicle::factory()->create(['department' => 'HR', 'plate_number' => 'REPAIR-01', 'remarks' => 'To Repair']);
        Vehicle::factory()->create(['department' => 'HR', 'plate_number' => 'OUT-01', 'status' => 'unserviceable']);

        $response = $this->actingAs($head)
            ->getJson(route('fuel.withdrawal-slip.department-vehicles', $head->department_id))
            ->assertOk();

        $this->assertContains('REPAIR-01', array_column($response->json(), 'identifier'));
        $this->assertNotContains('OUT-01', array_column($response->json(), 'identifier'));
        $this->assertSame('To Repair', collect($response->json())->firstWhere('identifier', 'REPAIR-01')['restriction']);

        $this->post(route('fuel.withdrawal-slip.store'), $this->slipPayload($driver, null, [
            'plate_number' => 'REPAIR-01', 'vehicle_id' => $repair->vehicle_id,
        ]))->assertSessionHasErrors('plate_number');
    }

    private function user(string $role, ?string $department = null, array $extra = []): User
    {
        return User::factory()->create(array_merge(['role' => $role, 'department' => $department, 'is_active' => true], $extra));
    }

    private function slipPayload(User $driver, ?int $departmentId = null, array $extra = []): array
    {
        return array_merge([
            'slip_number' => fake()->unique()->numerify('####'), 'date' => '2026-11-13', 'charged_to' => 'M.O',
            'driver_id' => $driver->user_id, 'driver_name' => $driver->name, 'plate_number' => 'TEST-01',
            'quantity' => 10, 'unit' => 'LITERS', 'particulars' => 'XCS', 'purpose' => 'Official travel',
            'passenger_name' => 'Authorized Passenger', 'destinations' => 'Municipal Hall',
            'requesting_department_id' => $departmentId ?: $driver->department_id,
        ], $extra);
    }

    private function slipAttributes(User $driver, array $extra = []): array
    {
        return array_merge([
            'slip_number' => 'LINK-1', 'date' => '2026-11-13', 'charged_to' => 'M.O', 'driver_name' => $driver->name,
            'plate_number' => 'TEST-01', 'quantity' => 10, 'unit' => 'LITERS', 'particulars' => 'XCS',
            'purpose' => 'Official travel', 'issued_by' => 'TEST', 'user_id' => $driver->user_id,
            'created_by' => $driver->user_id, 'created_by_role' => 'driver', 'status' => 'approved',
            'driver_home_department_id' => $driver->department_id, 'requesting_department_id' => $driver->department_id,
        ], $extra);
    }

    private function recordPayload(Vehicle $vehicle, FuelWithdrawalSlip $slip): array
    {
        return [
            'vehicle_id' => $vehicle->vehicle_id, 'record_year' => 2026, 'record_month' => 11,
            'transaction_date' => '2026-11-13', 'liters' => 10, 'expense_amount' => 500,
            'source_withdrawal_slip_id' => $slip->getKey(),
            'withdrawal_slip' => ['quantity' => 10, 'charged_to' => $slip->charged_to],
        ];
    }
}
