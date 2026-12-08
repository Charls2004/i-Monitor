<?php

namespace Tests\Feature;

use App\Models\FuelWithdrawalSlip;
use App\Models\FuelStaffAsset;
use App\Models\Maintenance;
use App\Models\User;
use App\Models\DefectReport;
use App\Models\Vehicle;
use App\Services\SidebarCounts;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SidebarCountsTest extends TestCase
{
    use RefreshDatabase;

    public function test_department_head_defect_badge_matches_pending_records_and_updates_after_approval(): void
    {
        $head = User::factory()->create(['role' => 'department_head', 'department' => 'Engineering']);
        $driver = User::factory()->create(['role' => 'driver', 'department' => 'Engineering']);
        $otherDriver = User::factory()->create(['role' => 'driver', 'department' => 'HR']);
        $pending = $this->defect('pending_approval', $driver, 'Engineering');
        $ownPending = $this->defect('pending_approval', $head, 'HR');
        $this->defect('pending_approval', $otherDriver, 'HR');
        $this->defect('awaiting_signature', $driver, 'Engineering');
        $this->defect('maintenance_created', $driver, 'Engineering');
        $this->defect('pending_approval', $driver, 'Engineering')->update(['is_archived' => true]);

        $this->actingAs($head)->get(route('driver.defects.index'))
            ->assertOk()
            ->assertViewHas('pendingCount', 2)
            ->assertSee('id="pending-defect-badge"', false)
            ->assertSee('bg-amber-400')
            ->assertSee('2 pending defect requests');

        $pending->update(['status' => 'awaiting_signature']);
        $this->assertSame(1, app(SidebarCounts::class)->forUser($head)['maintenance']);
        $ownPending->update(['status' => 'rejected']);

        $response = $this->get(route('driver.defects.index'))
            ->assertOk()->assertViewHas('pendingCount', 0);
        $this->assertSame(0, app(SidebarCounts::class)->forUser($head)['maintenance']);
        $this->assertMatchesRegularExpression('/id="pending-defect-badge"[^>]*class="[^"]*hidden/', $response->getContent());
    }

    public function test_withdrawal_slip_page_preserves_role_scoped_pill_counts(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'department' => 'GSO']);
        $fuelStaff = User::factory()->create(['role' => 'fuel_staff', 'department' => 'GSO']);
        $head = User::factory()->create(['role' => 'department_head', 'department' => 'Engineering']);
        $ownDriver = User::factory()->create(['role' => 'driver', 'department' => 'Engineering']);
        $otherDriver = User::factory()->create(['role' => 'driver', 'department' => 'HR']);

        $this->slip('pending_dept_head', $ownDriver, $ownDriver);
        $this->slip('pending_dept_head', $otherDriver, $otherDriver);
        $this->slip('pending_staff', $ownDriver, $head);
        $this->slip('pending', $ownDriver, $ownDriver);
        $this->slip('pending', $admin, $admin);
        $this->slip('rejected', $ownDriver, $ownDriver);
        $this->slip('declined', $ownDriver, $head);
        $this->slip('approved', $ownDriver, $fuelStaff);
        $this->slip('pending_staff', $ownDriver, $admin, ['is_archived' => true]);
        $this->slip('pending_staff', $ownDriver, $admin, ['issued_by' => null]);

        $this->assertPillCounts($admin, [
            'all' => 7,
            'pending_dept_head' => 3,
            'pending_staff' => 2,
            'approved' => 1,
            'declined' => 2,
        ]);

        $this->assertPillCounts($fuelStaff, [
            'all' => 7,
            'pending_dept_head' => 3,
            'pending_staff' => 2,
            'approved' => 1,
            'declined' => 2,
        ]);

        $this->actingAs($fuelStaff)
            ->get(route('fuel.withdrawal-slip.index'))
            ->assertOk()
            ->assertViewHas('wsStatus', 'pending_staff')
            ->assertSeeInOrder(['<span>Pending Request</span>', '<span>Approved</span>'], false)
            ->assertSee('ws_status=pending_staff', false)
            ->assertSee('aria-current="page"', false);

        $this->assertPillCounts($head, [
            'all' => 6,
            'pending_dept_head' => 2,
            'pending_staff' => 3,
            'approved' => 1,
            'declined' => 2,
        ]);

        $this->assertPillCounts($ownDriver, [
            'all' => 6,
            'pending_dept_head' => 2,
            'pending_staff' => 3,
            'approved' => 1,
            'declined' => 2,
        ]);
    }

    public function test_counts_follow_each_active_role_and_department_scope(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'department' => 'GSO']);
        $staff = User::factory()->create(['role' => 'staff2', 'department' => 'GSO']);
        $fuelStaff = User::factory()->create(['role' => 'fuel_staff', 'department' => 'GSO']);
        $head = User::factory()->create(['role' => 'department_head', 'department' => 'Engineering']);
        $otherHead = User::factory()->create(['role' => 'department_head', 'department' => 'HR']);
        $driver = User::factory()->create(['role' => 'driver', 'department' => 'Engineering']);
        $otherDriver = User::factory()->create(['role' => 'driver', 'department' => 'HR']);

        $this->defect('pending_approval', $driver, 'Engineering');
        $this->defect('pending_approval', $otherDriver, 'HR');
        $this->defect('awaiting_signature', $driver, 'Engineering');

        $this->slip('pending_dept_head', $driver, $driver);
        $this->slip('pending_dept_head', $otherDriver, $otherDriver);
        $this->slip('pending_staff', $driver, $head);

        $service = app(SidebarCounts::class);

        $this->actingAs($admin);
        $this->assertSame(['maintenance' => 1, 'unpaid_maintenance' => 0, 'withdrawal_slips' => 3, 'pending_trip_tickets' => 0], $service->forUser($admin));

        $this->actingAs($staff);
        $this->assertSame(['maintenance' => 1, 'unpaid_maintenance' => 0, 'withdrawal_slips' => 0, 'pending_trip_tickets' => 0], $service->forUser($staff));

        $this->actingAs($fuelStaff);
        $this->assertSame(['maintenance' => 0, 'unpaid_maintenance' => 0, 'withdrawal_slips' => 1, 'pending_trip_tickets' => 0], $service->forUser($fuelStaff));

        $this->actingAs($head);
        $this->assertSame(['maintenance' => 1, 'unpaid_maintenance' => 0, 'withdrawal_slips' => 1, 'pending_trip_tickets' => 2], $service->forUser($head));

        $this->actingAs($otherHead);
        $this->assertSame(['maintenance' => 1, 'unpaid_maintenance' => 0, 'withdrawal_slips' => 1, 'pending_trip_tickets' => 1], $service->forUser($otherHead));

        $this->actingAs($driver);
        $this->assertSame(['maintenance' => 0, 'unpaid_maintenance' => 0, 'withdrawal_slips' => 0, 'pending_trip_tickets' => 2], $service->forUser($driver));
    }

    public function test_legacy_session_role_does_not_change_administrator_counts(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'department' => 'Engineering',
        ]);
        $driver = User::factory()->create(['role' => 'driver', 'department' => 'Engineering']);
        $otherDriver = User::factory()->create(['role' => 'driver', 'department' => 'HR']);

        $this->defect('pending_approval', $driver, 'Engineering');
        $this->defect('pending_approval', $otherDriver, 'HR');
        $this->defect('awaiting_signature', $driver, 'Engineering');
        $this->slip('pending_dept_head', $driver, $driver);
        $this->slip('pending_dept_head', $otherDriver, $otherDriver);
        $this->slip('pending_staff', $driver, $admin);

        $this->actingAs($admin)->withSession(['active_role' => 'department_head']);
        $this->assertSame(
            ['maintenance' => 1, 'unpaid_maintenance' => 0, 'withdrawal_slips' => 3, 'pending_trip_tickets' => 0],
            app(SidebarCounts::class)->forUser($admin),
        );
    }

    public function test_sidebar_hides_zero_badges_and_caps_large_counts(): void
    {
        $driver = User::factory()->create(['role' => 'driver', 'department' => 'Engineering']);

        $this->actingAs($driver)
            ->get(route('fuel.dashboard'))
            ->assertOk()
            ->assertDontSee('pending defect requests')
            ->assertDontSee('pending withdrawal slips');

        $staff = User::factory()->create(['role' => 'staff2', 'department' => 'GSO']);
        $vehicle = Vehicle::factory()->create(['department' => 'GSO']);

        for ($index = 0; $index < 100; $index++) {
            DefectReport::create([
                'vehicle_id' => $vehicle->vehicle_id,
                'reported_by' => $staff->user_id,
                'department' => 'GSO',
                'description' => "Pending request {$index}",
                'severity' => 'moderate',
                'defect_date' => '2026-11-18',
                'status' => 'awaiting_signature',
            ]);
        }

        $this->actingAs($staff)
            ->get(route('maintenance.defect-requests'))
            ->assertOk()
            ->assertSee('100 pending maintenance requests')
            ->assertSee('99+');
    }

    public function test_fuel_staff_sidebar_counts_uncategorized_managed_assets(): void
    {
        $fuelStaff = User::factory()->create(['role' => 'fuel_staff', 'department' => 'GSO']);
        $uncategorized = Vehicle::factory()->create([
            'status' => 'serviceable',
            'fuel_service_category' => null,
        ]);
        $categorized = Vehicle::factory()->create([
            'status' => 'serviceable',
            'fuel_service_category' => 'Fire Truck',
        ]);
        $archived = Vehicle::factory()->create([
            'status' => 'unserviceable',
            'fuel_service_category' => null,
        ]);

        foreach ([$uncategorized, $categorized, $archived] as $vehicle) {
            FuelStaffAsset::create([
                'user_id' => $fuelStaff->user_id,
                'vehicle_id' => $vehicle->vehicle_id,
                'assigned_by_user_id' => $fuelStaff->user_id,
            ]);
        }

        $this->actingAs($fuelStaff)
            ->get(route('fuel.assets.index'))
            ->assertOk()
            ->assertSee('1 uncategorized managed assets')
            ->assertDontSee('3 uncategorized managed assets');
    }

    public function test_model_events_invalidate_cached_counts(): void
    {
        $staff = User::factory()->create(['role' => 'staff2', 'department' => 'GSO']);
        $driver = User::factory()->create(['role' => 'driver', 'department' => 'GSO']);
        $service = app(SidebarCounts::class);

        $this->actingAs($staff);
        $this->assertSame(0, $service->forUser($staff)['maintenance']);

        $this->defect('awaiting_signature', $driver, 'GSO');

        $this->assertSame(1, $service->forUser($staff)['maintenance']);
    }

    public function test_maintenance_badge_counts_only_active_unpaid_records(): void
    {
        $staff = User::factory()->create(['role' => 'staff2', 'department' => 'GSO']);
        $vehicle = Vehicle::factory()->create(['department' => 'GSO']);

        $unpaid = Maintenance::create([
            'vehicle_id' => $vehicle->vehicle_id,
            'requested_by' => $staff->user_id,
            'description' => 'Active unpaid maintenance',
            'maintenance_date' => '2026-11-18',
            'is_paid' => false,
        ]);

        Maintenance::create([
            'vehicle_id' => $vehicle->vehicle_id,
            'requested_by' => $staff->user_id,
            'description' => 'Paid maintenance',
            'maintenance_date' => '2026-11-18',
            'is_paid' => true,
        ]);

        $service = app(SidebarCounts::class);

        $this->actingAs($staff);
        $this->assertSame(1, $service->forUser($staff)['unpaid_maintenance']);

        $this->get(route('maintenance.index'))
            ->assertOk()
            ->assertSee('1 unpaid maintenance records');

        $unpaid->update(['is_paid' => true]);

        $this->assertSame(0, $service->forUser($staff)['unpaid_maintenance']);
    }

    private function assertPillCounts(User $user, array $expected): void
    {
        $response = $this->actingAs($user)->get(route('fuel.withdrawal-slip.index'));

        $response->assertOk();
        $response->assertDontSee('<span>All</span>', false);
        $this->assertSame($expected, $response->viewData('statusCounts'));
    }

    private function slip(string $status, User $driver, User $creator, array $overrides = []): FuelWithdrawalSlip
    {
        static $number = 1;

        return FuelWithdrawalSlip::create(array_merge([
            'slip_number' => str_pad((string) $number++, 4, '0', STR_PAD_LEFT),
            'date' => today()->toDateString(),
            'driver_name' => $driver->name,
            'issued_by' => 'Test issuer',
            'quantity' => 10,
            'unit' => 'LITERS',
            'particulars' => 'XCS',
            'is_archived' => false,
            'status' => $status,
            'user_id' => $driver->user_id,
            'created_by' => $creator->user_id,
            'created_by_role' => $creator->role,
        ], $overrides));
    }

    private function defect(string $status, User $driver, string $department): DefectReport
    {
        $vehicle = Vehicle::factory()->create(['department' => $department]);

        return DefectReport::create([
            'vehicle_id' => $vehicle->vehicle_id,
            'reported_by' => $driver->user_id,
            'created_by' => $driver->user_id,
            'created_by_role' => $driver->role,
            'department' => $department,
            'description' => 'Test defect request',
            'severity' => 'moderate',
            'defect_date' => '2026-11-18',
            'status' => $status,
            'is_archived' => false,
        ]);
    }
}
