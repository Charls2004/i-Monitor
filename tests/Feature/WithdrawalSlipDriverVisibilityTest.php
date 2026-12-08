<?php

namespace Tests\Feature;

use App\Models\Department;
use App\Models\FuelRecord;
use App\Models\FuelStaffAsset;
use App\Models\FuelWithdrawalSlip;
use App\Models\Notification;
use App\Models\User;
use App\Models\Vehicle;
use App\Services\FuelWorkflowNotificationService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WithdrawalSlipDriverVisibilityTest extends TestCase
{
    use RefreshDatabase;

    public function test_all_trip_ticket_tabs_paginate_and_preserve_filters(): void
    {
        $department = Department::firstOrCreate(['name' => 'HR']);
        $driver = User::factory()->create(['role' => 'driver', 'department' => 'HR', 'department_id' => $department->getKey()]);
        $this->actingAs($driver);

        foreach (['pending_staff', 'approved', 'declined'] as $status) {
            $ids = collect();
            for ($index = 0; $index < 12; $index++) {
                $slip = $this->slip($driver, $department, strtoupper($status).'-PAGE-'.$index, $status);
                $slip->forceFill(['created_at' => '2026-11-20 10:00:00'])->save();
                $ids->push($slip->getKey());
            }

            $filters = ['ws_status' => $status, 'ws_search' => 'PAGE', 'ws_sort' => 'latest'];
            if ($status === 'approved') {
                $filters['ws_slip_filter'] = 'created';
            }
            $expected = $ids->reverse()->values();

            $this->get(route('fuel.withdrawal-slip.index', $filters))
                ->assertOk()
                ->assertSee('Driver trip tickets pagination')
                ->assertSee('Showing 1 to 10 of 12 trip tickets')
                ->assertViewHas('recentSlips', function ($rows) use ($filters, $expected) {
                    parse_str(parse_url($rows->nextPageUrl(), PHP_URL_QUERY), $query);

                    return $rows->getCollection()->modelKeys() === $expected->take(10)->all()
                        && collect($filters)->every(fn ($value, $key) => ($query[$key] ?? null) === $value)
                        && (int) $query['page'] === 2;
                });

            $this->get(route('fuel.withdrawal-slip.index', $filters + ['page' => 2]))
                ->assertOk()
                ->assertSee('Showing 11 to 12 of 12 trip tickets')
                ->assertViewHas('recentSlips', fn ($rows) => $rows->getCollection()->modelKeys() === $expected->slice(10)->values()->all());
        }
    }

    public function test_approved_badge_matches_tickets_awaiting_fuel_records_for_drivers_and_heads(): void
    {
        $department = Department::firstOrCreate(['name' => 'HR']);
        $driver = User::factory()->create(['role' => 'driver', 'department' => 'HR']);
        $head = User::factory()->create(['role' => 'department_head', 'department' => 'HR']);
        $staff = User::factory()->create(['role' => 'fuel_staff']);
        $available = $this->slip($driver, $department, 'AWAITING-RECORD', 'approved');
        $forwardLinked = $this->slip($driver, $department, 'LINKED-FROM-TICKET', 'approved');
        $reverseLinked = $this->slip($driver, $department, 'LINKED-FROM-RECORD', 'approved');
        foreach ([$forwardLinked, $reverseLinked] as $slip) {
            $record = FuelRecord::create([
                'user_id' => $staff->user_id, 'vehicle_id' => Vehicle::factory()->create()->vehicle_id,
                'record_year' => 2026, 'record_month' => 11, 'transaction_date' => '2026-11-25',
                'liters' => 10, 'expense_amount' => 500,
                'slip_id' => $slip->is($reverseLinked) ? $slip->getKey() : null,
            ]);
            if ($slip->is($forwardLinked)) {
                $slip->update(['fuel_record_id' => $record->getKey()]);
            }
        }

        foreach ([$driver, $head] as $viewer) {
            foreach (['pending_staff', 'approved', 'declined'] as $tab) {
                $response = $this->actingAs($viewer)->get(route('fuel.withdrawal-slip.index', ['ws_status' => $tab]))
                    ->assertOk()->assertViewHas('statusCounts', fn ($counts) => $counts['approved'] === 1);
                if ($tab === 'approved') {
                    $response->assertViewHas('recentSlips', fn ($rows) => $rows->total() === 1 && $rows->first()->is($available));
                }
            }
        }
    }

    public function test_today_and_tomorrow_trips_update_driver_and_department_head_badges(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-11-27 10:00:00', 'Asia/Manila'));

        try {
            $hr = Department::firstOrCreate(['name' => 'HR']);
            $driver = User::factory()->create(['role' => 'driver', 'department' => 'HR', 'department_id' => $hr->getKey()]);
            $head = User::factory()->create(['role' => 'department_head', 'department' => 'HR', 'department_id' => $hr->getKey()]);
            $tomorrow = $this->slip($driver, $hr, 'TOMORROW-TRIP', 'approved');
            $tomorrow->update(['date' => '2026-11-28']);
            $today = $this->slip($driver, $hr, 'TODAY-TRIP', 'pending_staff');
            $today->update(['date' => '2026-11-27']);
            $past = $this->slip($driver, $hr, 'PAST-TRIP', 'approved');
            $past->update(['date' => '2026-11-26']);
            $otherDriver = User::factory()->create(['role' => 'driver', 'department' => 'HR', 'department_id' => $hr->getKey()]);
            $otherTrip = $this->slip($otherDriver, $hr, 'OTHER-TRIP', 'approved');
            $otherTrip->update(['date' => '2026-11-28']);

            $driverPage = $this->actingAs($driver)->get(route('fuel.withdrawal-slip.index', ['ws_status' => 'approved']));
            $driverPage->assertOk();
            $this->assertStringContainsString('Nov 28, 2026', $driverPage->getContent());
            preg_match('/aria-label="Trip tickets for today or tomorrow: (\d+)"/', $driverPage->getContent(), $driverBadge);
            $this->assertSame('2', $driverBadge[1] ?? null, 'Driver badge should count today and tomorrow.');
            $this->assertFalse(str_contains($driverPage->getContent(), $otherTrip->slip_number));
            $this->assertFalse(str_contains($driverPage->getContent(), 'class="ws-tomorrow-badge"'));
            $this->assertSame(1, substr_count($driverPage->getContent(), 'class="ws-slip-row--upcoming"'));
            $this->actingAs($driver)->get(route('fuel.withdrawal-slip.index', ['ws_status' => 'pending_staff']))
                ->assertOk()->assertSee($today->slip_number)
                ->assertSee('class="ws-slip-row--upcoming"', false);

            $this->actingAs($head)->get(route('fuel.withdrawal-slip.index'))
                ->assertOk()->assertSee('aria-label="Trip tickets for today or tomorrow: 3"', false)
                ->assertDontSee('class="ws-slip-row--tomorrow"', false);

            Carbon::setTestNow(Carbon::parse('2026-11-28 10:00:00', 'Asia/Manila'));
            $this->actingAs($driver)->get(route('fuel.withdrawal-slip.index', ['ws_status' => 'approved']))
                ->assertOk()->assertSee('aria-label="Trip tickets for today or tomorrow: 1"', false)
                ->assertSee('class="ws-slip-row--upcoming"', false);
            $this->actingAs($head)->get(route('fuel.withdrawal-slip.index'))
                ->assertOk()->assertSee('aria-label="Trip tickets for today or tomorrow: 2"', false);

            Carbon::setTestNow(Carbon::parse('2026-11-29 10:00:00', 'Asia/Manila'));
            $this->actingAs($driver)->get(route('fuel.withdrawal-slip.index', ['ws_status' => 'approved']))
                ->assertOk()->assertDontSee('class="ws-slip-row--upcoming"', false)
                ->assertSee('aria-label="Trip tickets for today or tomorrow: 0"', false);
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_driver_sees_only_assigned_tickets_including_cross_department_tickets(): void
    {
        $hr = Department::firstOrCreate(['name' => 'HR']);
        $gso = Department::firstOrCreate(['name' => 'GSO']);
        $driver = User::factory()->create(['role' => 'driver', 'department' => 'HR', 'department_id' => $hr->department_id]);
        $otherDriver = User::factory()->create(['role' => 'driver', 'department' => 'HR', 'department_id' => $hr->department_id]);

        $pending = $this->slip($driver, $hr, 'OWN-PENDING', 'pending_staff');
        $awaitingHead = $this->slip($driver, $hr, 'AWAITING-HEAD', 'pending_dept_head');
        $approved = $this->slip($driver, $hr, 'OWN-APPROVED', 'approved');
        $otherDrivers = $this->slip($otherDriver, $hr, 'OTHER-DRIVER', 'approved');
        $otherDepartment = $this->slip($driver, $gso, 'OTHER-DEPARTMENT', 'approved');

        $this->actingAs($driver)
            ->get(route('fuel.withdrawal-slip.index'))
            ->assertOk()
            ->assertSee($pending->slip_number)
            ->assertSee($awaitingHead->slip_number)
            ->assertDontSee($approved->slip_number)
            ->assertSee('aria-current="page"', false)
            ->assertSee(route('fuel.withdrawal-slip.index', ['ws_status' => 'pending_staff']), false)
            ->assertDontSee($otherDrivers->slip_number)
            ->assertSee('class="ws-external-dept-badge">Requested by: HR</span>', false)
            ->assertDontSee(' | Requested by:', false);

        $this->actingAs($driver)->get(route('fuel.withdrawal-slip.index', ['ws_status' => 'approved']))
            ->assertOk()
            ->assertSee($approved->slip_number)
            ->assertSee($otherDepartment->slip_number)
            ->assertSee('class="ws-external-dept-badge">Requested by: GSO</span>', false);

        $this->actingAs($driver)
            ->get(route('fuel.withdrawal-slip.index', ['ws_status' => 'pending_staff']))
            ->assertOk()
            ->assertSee($pending->slip_number)
            ->assertSee($awaitingHead->slip_number)
            ->assertDontSee(route('fuel.withdrawal-slip.print', $pending), false)
            ->assertDontSee(route('fuel.withdrawal-slip.download', $pending), false)
            ->assertSee('Get your Driver\'s Trip Ticket from the office shown under "Requested by".', false)
            ->assertDontSee($approved->slip_number)
            ->assertDontSee($otherDrivers->slip_number);

        foreach (['approved', 'declined'] as $status) {
            $this->get(route('fuel.withdrawal-slip.index', ['ws_status' => $status]))
                ->assertOk()
                ->assertDontSee('class="ws-ticket-instruction"', false);
        }
    }

    public function test_driver_update_is_owner_scoped_and_ignores_read_only_tampering(): void
    {
        $hr = Department::firstOrCreate(['name' => 'HR']);
        $driver = User::factory()->create(['role' => 'driver', 'department' => 'HR', 'department_id' => $hr->department_id]);
        $otherDriver = User::factory()->create(['role' => 'driver', 'department' => 'HR', 'department_id' => $hr->department_id]);
        $slip = $this->slip($driver, $hr, 'DRIVER-EDIT', 'pending_staff');
        $original = $slip->only(['driver_name', 'date', 'plate_number', 'purpose', 'quantity', 'particulars', 'gas_issued_b', 'status']);

        $this->actingAs($otherDriver)
            ->patch(route('fuel.withdrawal-slip.driver-section', $slip), ['trip_remarks' => 'Not mine'])
            ->assertForbidden();

        $this->actingAs($driver)
            ->patch(route('fuel.withdrawal-slip.driver-section', $slip), [
                'time_departure_office' => '08:15',
                'gas_balance_a' => 4.5,
                'trip_remarks' => 'Driver hard-copy values',
                'driver_name' => 'Tampered Driver',
                'plate_number' => 'TAMPERED',
                'purpose' => 'Tampered purpose',
                'quantity' => 99,
                'particulars' => 'DIESEL',
                'gas_issued_b' => 99,
                'status' => 'declined',
            ])
            ->assertRedirect(route('fuel.withdrawal-slip.index'));

        $slip->refresh();
        $this->assertSame('08:15', $slip->time_departure_office);
        $this->assertEquals(4.5, $slip->gas_balance_a);
        $this->assertSame('Driver hard-copy values', $slip->trip_remarks);
        $this->assertEquals($original, $slip->only(array_keys($original)));
    }

    public function test_driver_can_edit_approved_unlinked_ticket_but_not_declined_or_linked_ticket(): void
    {
        $hr = Department::firstOrCreate(['name' => 'HR']);
        $driver = User::factory()->create(['role' => 'driver', 'department' => 'HR', 'department_id' => $hr->department_id]);
        $approved = $this->slip($driver, $hr, 'APPROVED-EDIT', 'approved');
        $vehicle = Vehicle::factory()->create();

        $this->actingAs($driver)
            ->patch(route('fuel.withdrawal-slip.driver-section', $approved), ['trip_remarks' => 'Completed trip'])
            ->assertRedirect(route('fuel.withdrawal-slip.index'));
        $this->assertSame('Completed trip', $approved->fresh()->trip_remarks);

        $approved->update(['status' => 'declined']);
        $this->actingAs($driver)
            ->patch(route('fuel.withdrawal-slip.driver-section', $approved), ['trip_remarks' => 'Declined edit'])
            ->assertStatus(422);

        $approved->update(['status' => 'approved']);
        $record = FuelRecord::create([
            'user_id' => $driver->user_id, 'vehicle_id' => $vehicle->vehicle_id, 'record_year' => 2026, 'record_month' => 11,
            'transaction_date' => '2026-11-26', 'liters' => 10, 'expense_amount' => 0,
            'approval_status' => 'approved', 'slip_id' => $approved->getKey(),
        ]);
        $approved->update(['fuel_record_id' => $record->getKey()]);

        $this->actingAs($driver)
            ->patch(route('fuel.withdrawal-slip.driver-section', $approved), ['trip_remarks' => 'Linked edit'])
            ->assertStatus(422);
        $this->assertSame('Completed trip', $approved->fresh()->trip_remarks);
    }

    public function test_assigned_driver_receives_created_approved_and_declined_notifications(): void
    {
        $hr = Department::firstOrCreate(['name' => 'HR']);
        $driver = User::factory()->create(['role' => 'driver', 'department' => 'HR', 'department_id' => $hr->department_id]);
        $head = User::factory()->create(['role' => 'department_head', 'department' => 'HR', 'department_id' => $hr->department_id]);
        $slip = $this->slip($driver, $hr, 'NOTIFY-DRIVER', 'pending_staff');
        $slip->update(['created_by' => $head->user_id, 'created_by_role' => 'department_head']);
        $service = app(FuelWorkflowNotificationService::class);

        $service->created($slip->fresh());
        $service->final($slip->fresh(), 'approved', $head);
        $service->final($slip->fresh(), 'declined', $head);

        $this->assertSame(3, Notification::where('user_id', $driver->user_id)
            ->where('fuel_withdrawal_slip_id', $slip->getKey())->count());
    }

    public function test_fuel_record_prefills_and_writes_staff_corrections_back_to_ticket(): void
    {
        $hr = Department::firstOrCreate(['name' => 'HR']);
        $driver = User::factory()->create(['role' => 'driver', 'department' => 'HR', 'department_id' => $hr->department_id]);
        $staff = User::factory()->create(['role' => 'fuel_staff', 'department' => 'GSO']);
        $vehicle = Vehicle::factory()->create(['plate_number' => 'SYNC-001', 'department' => 'HR']);
        FuelStaffAsset::create(['user_id' => $staff->user_id, 'vehicle_id' => $vehicle->vehicle_id, 'assigned_by_user_id' => $staff->user_id]);
        $slip = $this->slip($driver, $hr, 'SYNC-TICKET', 'approved');
        $slip->update([
            'plate_number' => 'SYNC-001', 'vehicle_id' => $vehicle->vehicle_id,
            'quantity' => 10, 'particulars' => 'XCS', 'time_departure_office' => '08:00',
            'gas_balance_a' => 2, 'trip_remarks' => 'Driver value',
        ]);

        $this->actingAs($staff)
            ->get(route('fuel.records.create', ['ws_id' => $slip->getKey()]))
            ->assertOk()
            ->assertSee('value="08:00"', false)
            ->assertSee('Driver value');

        $this->actingAs($staff)->post(route('fuel.records.store'), [
            'vehicle_id' => $vehicle->vehicle_id,
            'record_year' => 2026,
            'record_month' => 11,
            'transaction_date' => '2026-11-26',
            'liters' => 12,
            'expense_amount' => 600,
            'perform_driver_task' => '1',
            'source_withdrawal_slip_id' => $slip->getKey(),
            'withdrawal_slip' => ['quantity' => 12, 'charged_to' => 'M.O', 'particulars' => 'DIESEL'],
            'trip_ticket' => [
                'time_departure_office' => '08:15', 'issued_by_office' => '08:20',
                'time_departure_from' => '15:00', 'time_arrival_office' => '16:00',
                'approx_distance_km' => 45, 'gas_balance_a' => 3, 'gas_issued_b' => 12,
                'gas_purchased_c' => 1, 'gas_used_d' => 10, 'gas_ending_e' => 6,
                'gear_oil' => 0.5, 'lube_oil' => 0.25, 'grease' => 0.1,
                'speedo_begin' => 1000, 'speedo_end' => 1045, 'speedo_distance' => 45,
                'remarks' => 'Verified against hard copy',
            ],
        ])->assertRedirect(route('fuel.records.index'));

        $slip->refresh();
        $this->assertNotNull($slip->fuel_record_id);
        $this->assertEquals(12, $slip->quantity);
        $this->assertSame('DIESEL', $slip->particulars);
        $this->assertSame('08:15', $slip->time_departure_office);
        $this->assertSame('08:20', $slip->time_issued_office);
        $this->assertEquals(6, $slip->gas_ending_e);
        $this->assertSame('Verified against hard copy', $slip->trip_remarks);
    }

    public function test_driver_cannot_print_or_download_trip_tickets(): void
    {
        $hr = Department::firstOrCreate(['name' => 'HR']);
        $driver = User::factory()->create(['role' => 'driver', 'department' => 'HR', 'department_id' => $hr->department_id]);
        $pending = $this->slip($driver, $hr, 'NOT-APPROVED', 'pending_staff');
        $approved = $this->slip($driver, $hr, 'APPROVED', 'approved');

        $this->actingAs($driver)
            ->get(route('fuel.withdrawal-slip.print', $pending))
            ->assertForbidden();

        $this->actingAs($driver)
            ->get(route('fuel.withdrawal-slip.print', $pending).'?download=1')
            ->assertForbidden();

        $this->actingAs($driver)
            ->get(route('fuel.withdrawal-slip.download', $pending))
            ->assertForbidden();

        $this->actingAs($driver)
            ->get(route('fuel.withdrawal-slip.print', $approved))
            ->assertForbidden();

        $this->actingAs($driver)
            ->get(route('fuel.withdrawal-slip.print', $approved).'?download=1')
            ->assertForbidden();

        $this->actingAs($driver)
            ->get(route('fuel.withdrawal-slip.download', $approved))
            ->assertForbidden();
    }

    private function slip(User $driver, Department $department, string $number, string $status): FuelWithdrawalSlip
    {
        return FuelWithdrawalSlip::create([
            'slip_number' => $number,
            'date' => '2026-11-19',
            'charged_to' => 'M.O',
            'driver_name' => $driver->name,
            'plate_number' => 'TEST-001',
            'issued_by' => 'Fuel Office',
            'quantity' => 10,
            'unit' => 'LITERS',
            'particulars' => 'XCS',
            'purpose' => 'Official travel',
            'user_id' => $driver->user_id,
            'created_by' => $driver->user_id,
            'created_by_role' => 'driver',
            'driver_home_department_id' => $department->department_id,
            'requesting_department_id' => $department->department_id,
            'status' => $status,
        ]);
    }
}
