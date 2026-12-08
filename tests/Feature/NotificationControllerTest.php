<?php

namespace Tests\Feature;

use App\Http\Middleware\EnsureCurrentAgreement;
use App\Http\Middleware\EnsurePasswordUpdated;
use App\Models\DefectReport;
use App\Models\Department;
use App\Models\FuelWithdrawalSlip;
use App\Models\Insurance;
use App\Models\Notification;
use App\Models\Registration;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class NotificationControllerTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private User $otherUser;

    private Vehicle $vehicle1;

    private Vehicle $vehicle2;

    private Vehicle $vehicle3;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::create([
            'name' => 'Test User',
            'email' => 'test@test.com',
            'password' => bcrypt('password'),
            'role' => 'staff1',
        ]);

        $this->otherUser = User::create([
            'name' => 'Other User',
            'email' => 'other@test.com',
            'password' => bcrypt('password'),
            'role' => 'admin',
        ]);

        $this->vehicle1 = Vehicle::create([
            'plate_number' => 'ABC-1111',
            'vehicle_type' => 'four_wheels',
            'classification_model' => 'SUV',
            'assigned_to' => 'GSO Carmen',
        ]);

        $this->vehicle2 = Vehicle::create([
            'plate_number' => 'ABC-2222',
            'vehicle_type' => 'four_wheels',
            'classification_model' => 'SUV',
            'assigned_to' => 'GSO Carmen',
        ]);

        $this->vehicle3 = Vehicle::create([
            'plate_number' => 'ABC-3333',
            'vehicle_type' => 'four_wheels',
            'classification_model' => 'SUV',
            'assigned_to' => 'GSO Carmen',
        ]);
    }

    public function test_user_can_view_their_notifications(): void
    {
        Registration::create([
            'vehicle_id' => $this->vehicle1->vehicle_id,
            'or_number' => 'OR-1',
            'cr_number' => 'CR-1',
            'issue_date' => now()->subYear(),
            'expiry_date' => now()->addDays(10),
            'amount' => 500,
        ]);

        $response = $this->actingAs($this->user)->get(route('notifications.index'));

        $response->assertStatus(200);
        $response->assertSee('ABC-1111');
        $response->assertSee('Registration Expiring');
    }

    public function test_user_can_only_see_their_own_notifications(): void
    {
        Insurance::create([
            'vehicle_id' => $this->vehicle1->vehicle_id,
            'provider' => 'Mine Provider',
            'policy_number' => 'MINE-POLICY',
            'issue_date' => now()->subYear(),
            'expiry_date' => now()->addDays(10),
            'amount' => 1000,
        ]);

        Notification::create([
            'user_id' => $this->otherUser->user_id,
            'vehicle_id' => $this->vehicle2->vehicle_id,
            'title' => 'Other Notification',
            'message' => 'This is theirs',
            'expiry_type' => 'unserviceable',
            'is_read' => false,
        ]);

        $response = $this->actingAs($this->user)->get(route('notifications.index'));

        $response->assertSee('ABC-1111');
        $response->assertDontSee('Other Notification');
    }

    public function test_user_can_mark_notification_as_read(): void
    {
        $notification = Notification::create([
            'user_id' => $this->user->user_id,
            'vehicle_id' => $this->vehicle1->vehicle_id,
            'title' => 'Test Notification',
            'message' => 'Mark me as read',
            'expiry_type' => 'unserviceable',
            'is_read' => false,
        ]);

        $response = $this->actingAs($this->user)->post(route('notifications.read', $notification));

        $this->assertTrue($notification->fresh()->is_read);
        $response->assertStatus(302);
        $response->assertSessionHas('success');
    }

    public function test_user_cannot_mark_other_users_notification_as_read(): void
    {
        $notification = Notification::create([
            'user_id' => $this->otherUser->user_id,
            'vehicle_id' => $this->vehicle1->vehicle_id,
            'title' => 'Other Notification',
            'message' => 'Not mine',
            'expiry_type' => 'unserviceable',
            'is_read' => false,
        ]);

        $response = $this->actingAs($this->user)->post(route('notifications.read', $notification));

        $response->assertStatus(403);
        $this->assertFalse($notification->fresh()->is_read);
    }

    public function test_unread_count_returns_correct_count(): void
    {
        Registration::create([
            'vehicle_id' => $this->vehicle1->vehicle_id,
            'or_number' => 'OR-COUNT',
            'cr_number' => 'CR-COUNT',
            'issue_date' => now()->subYear(),
            'expiry_date' => now()->subDay(),
            'amount' => 500,
        ]);

        Insurance::create([
            'vehicle_id' => $this->vehicle2->vehicle_id,
            'provider' => 'Count Provider',
            'policy_number' => 'COUNT-POLICY',
            'issue_date' => now()->subYear(),
            'expiry_date' => now()->addDays(5),
            'amount' => 1000,
        ]);

        Notification::create([
            'user_id' => $this->user->user_id,
            'vehicle_id' => $this->vehicle3->vehicle_id,
            'title' => 'Read',
            'message' => 'Test',
            'is_read' => true,
        ]);

        $response = $this->actingAs($this->user)
            ->getJson(route('notifications.unread-count'));

        $response->assertJson(['count' => 2]);
    }

    public function test_staff1_expiry_reminders_remain_visible_even_if_marked_read(): void
    {
        Registration::create([
            'vehicle_id' => $this->vehicle1->vehicle_id,
            'or_number' => 'OR-READ',
            'cr_number' => 'CR-READ',
            'issue_date' => now()->subYear(),
            'expiry_date' => now()->addDays(5),
            'amount' => 500,
        ]);

        Insurance::create([
            'vehicle_id' => $this->vehicle2->vehicle_id,
            'provider' => 'Unread Provider',
            'policy_number' => 'UNREAD-POLICY',
            'issue_date' => now()->subYear(),
            'expiry_date' => now()->addDays(5),
            'amount' => 1000,
        ]);

        $this->actingAs($this->user)->get(route('notifications.index'));
        Notification::where('user_id', $this->user->user_id)
            ->where('vehicle_id', $this->vehicle1->vehicle_id)
            ->update(['is_read' => true]);

        $response = $this->get(route('notifications.index'));

        $response->assertSee('ABC-2222');
        $response->assertSee('ABC-1111');
        $response->assertDontSee('action="'.route('notifications.mark-all-read').'"', false);
        $this->getJson(route('notifications.unread-count'))->assertJson(['count' => 2]);
    }

    public function test_renewed_document_removes_stale_reminder_and_updates_count(): void
    {
        $insurance = Insurance::create([
            'vehicle_id' => $this->vehicle1->vehicle_id,
            'provider' => 'Renewal Provider',
            'policy_number' => 'RENEW-POLICY',
            'issue_date' => now()->subYear(),
            'expiry_date' => now()->subDays(10),
            'amount' => 1000,
        ]);

        $this->actingAs($this->user)->get(route('notifications.index'))->assertSee('ABC-1111');
        $this->getJson(route('notifications.unread-count'))->assertJson(['count' => 1]);

        $insurance->update(['expiry_date' => now()->addYear()->toDateString()]);

        $this->get(route('notifications.index'))->assertDontSee('ABC-1111');
        $this->getJson(route('notifications.unread-count'))->assertJson(['count' => 0]);
        $this->assertDatabaseMissing('notifications', [
            'user_id' => $this->user->user_id,
            'vehicle_id' => $this->vehicle1->vehicle_id,
            'expiry_type' => 'insurance',
        ]);
    }

    public function test_staff1_page_and_badge_ignore_other_notification_types(): void
    {
        Notification::create([
            'user_id' => $this->user->user_id,
            'vehicle_id' => $this->vehicle1->vehicle_id,
            'title' => 'Unserviceable Alert',
            'message' => 'Not an expiry reminder',
            'expiry_type' => 'unserviceable',
            'is_read' => false,
        ]);

        $this->actingAs($this->user)
            ->get(route('notifications.index'))
            ->assertDontSee('Unserviceable Alert');

        $this->getJson(route('notifications.unread-count'))->assertJson(['count' => 0]);
    }

    public function test_department_head_activity_feed_renders_safe_message_emphasis(): void
    {
        $this->vehicle1->update(['department' => 'Engineering']);

        $head = User::create([
            'name' => 'Department Head',
            'email' => 'head@test.com',
            'password' => bcrypt('password'),
            'role' => 'department_head',
            'department' => 'Engineering',
        ]);

        Notification::create([
            'user_id' => $head->user_id,
            'vehicle_id' => $this->vehicle1->vehicle_id,
            'title' => 'Vehicle Unserviceable',
            'message' => 'Vehicle <strong>ABC-1111</strong> is <strong>unserviceable</strong>. <strong onclick="alert(1)">Unsafe</strong>',
            'expiry_type' => 'unserviceable',
            'is_read' => false,
        ]);

        $this->actingAs($head)
            ->get(route('notifications.index'))
            ->assertOk()
            ->assertSee('Activity Feed')
            ->assertSee('<strong>ABC-1111</strong>', false)
            ->assertSee('<strong>unserviceable</strong>', false)
            ->assertDontSee('<strong onclick=', false);
    }

    public function test_staff1_dashboard_resolves_expiry_reminder_dependency(): void
    {
        $this->withoutMiddleware([
            EnsureCurrentAgreement::class,
            EnsurePasswordUpdated::class,
        ]);

        DB::connection()->getPdo()->sqliteCreateFunction(
            'MONTH',
            fn (?string $value): ?int => $value ? (int) date('n', strtotime($value)) : null
        );

        Registration::create([
            'vehicle_id' => $this->vehicle1->vehicle_id,
            'or_number' => 'OR-EXPIRED-1',
            'cr_number' => 'CR-EXPIRED-1',
            'issue_date' => now()->subYear(),
            'expiry_date' => now()->subDay(),
            'amount' => 100,
        ]);
        Insurance::create([
            'vehicle_id' => $this->vehicle2->vehicle_id,
            'provider' => 'Test Provider',
            'policy_number' => 'POL-EXPIRED-1',
            'issue_date' => now()->subYear(),
            'expiry_date' => now()->subDay(),
            'amount' => 100,
        ]);

        $this->actingAs($this->user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertViewHas('expiredRegistrationsCount', 1)
            ->assertViewHas('expiredInsurancesCount', 1);
    }

    public function test_driver_marking_notification_read_removes_it_and_updates_count(): void
    {
        $driver = User::factory()->create(['role' => 'driver']);
        $notification = Notification::create([
            'user_id' => $driver->user_id,
            'title' => 'Maintenance Started',
            'message' => 'Maintenance staff received signed request MRF-0011.',
            'is_read' => false,
        ]);

        $this->actingAs($driver)
            ->get(route('notifications.index'))
            ->assertOk()
            ->assertSee('Maintenance Started');

        $this->postJson(route('notifications.read', $notification))
            ->assertOk()
            ->assertJson(['count' => 0]);

        $this->get(route('notifications.index'))
            ->assertOk()
            ->assertDontSee('Maintenance Started')
            ->assertSee('No new notifications');
        $this->getJson(route('notifications.unread-count'))->assertJson(['count' => 0]);
        $this->assertDatabaseHas('notifications', [
            'notification_id' => $notification->notification_id,
            'is_read' => true,
        ]);
    }

    public function test_driver_cannot_mark_another_users_notification_as_read(): void
    {
        $driver = User::factory()->create(['role' => 'driver']);
        $otherDriver = User::factory()->create(['role' => 'driver']);
        $notification = Notification::create([
            'user_id' => $otherDriver->user_id,
            'title' => 'Private notification',
            'message' => 'Only the owner may read this.',
            'is_read' => false,
        ]);

        $this->actingAs($driver)
            ->postJson(route('notifications.read', $notification))
            ->assertForbidden();

        $this->assertFalse($notification->fresh()->is_read);
    }

    public function test_driver_view_action_appears_only_for_typed_defect_and_fuel_feedback(): void
    {
        $driver = User::factory()->create(['role' => 'driver', 'department' => 'HR']);
        $defect = $this->driverDefect($driver);
        $slip = $this->driverWithdrawalSlip($driver);

        Notification::create([
            'user_id' => $driver->user_id,
            'vehicle_id' => $defect->vehicle_id,
            'defect_report_id' => $defect->defect_report_id,
            'expiry_type' => 'defect_declined',
            'title' => 'Defect Report Declined',
            'message' => "Your defect report ({$defect->ref_number}) was declined.",
            'is_read' => false,
        ]);
        Notification::create([
            'user_id' => $driver->user_id,
            'fuel_withdrawal_slip_id' => $slip->fuel_withdrawal_slip_id,
            'expiry_type' => 'fuel_declined',
            'title' => 'Withdrawal Slip Declined',
            'message' => 'Your withdrawal slip #0042 was declined.',
            'is_read' => false,
        ]);
        Notification::create([
            'user_id' => $driver->user_id,
            'title' => 'Defect Report Approved',
            'message' => 'Your request was approved.',
            'is_read' => false,
        ]);
        Notification::create([
            'user_id' => $driver->user_id,
            'title' => 'Old Decline Without Type',
            'message' => 'A legacy notification remains safe.',
            'is_read' => false,
        ]);

        $response = $this->actingAs($driver)->get(route('notifications.index'));

        $response->assertOk();
        $this->assertSame(2, substr_count($response->getContent(), 'aria-label="View feedback"'));
        $this->assertSame(4, substr_count($response->getContent(), 'aria-label="Mark as read"'));
    }

    public function test_driver_feedback_view_marks_notification_read_and_returns_owned_request_link(): void
    {
        $driver = User::factory()->create(['role' => 'driver', 'department' => 'HR']);
        $defect = $this->driverDefect($driver);
        $notification = Notification::create([
            'user_id' => $driver->user_id,
            'vehicle_id' => $defect->vehicle_id,
            'defect_report_id' => $defect->defect_report_id,
            'expiry_type' => 'defect_declined',
            'title' => 'Defect Report Declined',
            'message' => "Your defect report ({$defect->ref_number}) was declined.",
            'is_read' => false,
        ]);

        $this->actingAs($driver)
            ->postJson(route('notifications.read', $notification), ['follow' => 1])
            ->assertOk()
            ->assertJson([
                'count' => 0,
                'redirect_url' => route('driver.defects.index', ['view' => $defect->defect_report_id]),
            ]);

        $this->assertTrue($notification->fresh()->is_read);
    }

    public function test_fuel_staff_informational_notification_renders_emphasis_and_uses_check(): void
    {
        $fuelStaff = User::factory()->create(['role' => 'fuel_staff', 'is_active' => true]);
        $notification = Notification::create([
            'user_id' => $fuelStaff->user_id,
            'vehicle_id' => $this->vehicle1->vehicle_id,
            'title' => 'Managed Asset Unserviceable',
            'message' => 'Has been marked as <strong>unserviceable</strong> by <strong>Administrator</strong>.',
            'expiry_type' => 'unserviceable',
            'is_read' => false,
        ]);

        $response = $this->actingAs($fuelStaff)->get(route('notifications.index'));

        $response->assertOk()
            ->assertSee('<strong>unserviceable</strong>', false)
            ->assertDontSee('&lt;strong&gt;unserviceable&lt;/strong&gt;', false)
            ->assertSee('aria-label="Check notification"', false)
            ->assertDontSee('aria-label="View withdrawal slip for approval"', false);

        $this->actingAs($fuelStaff)
            ->post(route('notifications.read', $notification))
            ->assertRedirect();
        $this->assertTrue($notification->fresh()->is_read);
    }

    public function test_fuel_staff_approval_notification_view_opens_the_pending_request_tab(): void
    {
        $fuelStaff = User::factory()->create(['role' => 'fuel_staff', 'is_active' => true]);
        $driver = User::factory()->create(['role' => 'driver', 'department' => 'HR']);
        $slip = $this->driverWithdrawalSlip($driver);
        $slip->update(['status' => 'pending_staff']);

        $notification = Notification::create([
            'user_id' => $fuelStaff->user_id,
            'fuel_withdrawal_slip_id' => $slip->fuel_withdrawal_slip_id,
            'title' => 'Withdrawal Slip Approved by Department Head',
            'message' => 'Withdrawal slip #0042 requires Fuel Staff approval.',
            'expiry_type' => 'fuel_workflow',
            'is_read' => false,
        ]);

        $this->actingAs($fuelStaff)
            ->get(route('notifications.index'))
            ->assertOk()
            ->assertSee('aria-label="View withdrawal slip for approval"', false)
            ->assertDontSee('aria-label="Check notification"', false);

        $this->actingAs($fuelStaff)
            ->post(route('notifications.read', $notification), ['follow' => 1])
            ->assertRedirect(route('fuel.withdrawal-slip.index', ['ws_status' => 'pending_staff']));

        $this->assertTrue($notification->fresh()->is_read);
    }

    public function test_existing_fuel_workflow_notification_uses_the_pending_tab_and_falls_back_to_current_status(): void
    {
        $fuelStaff = User::factory()->create(['role' => 'fuel_staff', 'is_active' => true]);
        $driver = User::factory()->create(['role' => 'driver', 'department' => 'HR']);
        $slip = $this->driverWithdrawalSlip($driver);
        $slip->update(['status' => 'pending_staff']);

        $notification = Notification::create([
            'user_id' => $fuelStaff->user_id,
            'fuel_withdrawal_slip_id' => $slip->getKey(),
            'title' => 'Legacy fuel notification title',
            'message' => 'Ready for fuel staff.',
            'expiry_type' => 'fuel_workflow',
            'event_key' => 'fuel:'.$slip->getKey().':stage_one_approved_r0',
            'is_read' => false,
        ]);

        $this->actingAs($fuelStaff)->postJson(route('notifications.read', $notification), ['follow' => true])
            ->assertOk()
            ->assertJsonPath('redirect_url', route('fuel.withdrawal-slip.index', ['ws_status' => 'pending_staff']));
        $this->assertTrue($notification->fresh()->is_read);

        $slip->update(['status' => 'declined']);
        $this->postJson(route('notifications.read', $notification), ['follow' => true])
            ->assertOk()
            ->assertJsonPath('redirect_url', route('fuel.withdrawal-slip.index', [
                'ws_status' => 'declined',
                'ws_search' => $slip->slip_number,
            ]));
    }

    public function test_new_department_head_submission_notification_opens_the_pending_request_tab(): void
    {
        $fuelStaff = User::factory()->create(['role' => 'fuel_staff', 'is_active' => true]);
        $driver = User::factory()->create(['role' => 'driver', 'department' => 'HR']);
        $slip = $this->driverWithdrawalSlip($driver);
        $slip->update(['status' => 'pending_staff', 'created_by_role' => 'department_head']);
        $notification = Notification::create([
            'user_id' => $fuelStaff->user_id,
            'fuel_withdrawal_slip_id' => $slip->getKey(),
            'title' => 'Withdrawal Slip Pending Fuel Staff Approval',
            'message' => 'A new trip ticket requires approval.',
            'expiry_type' => 'fuel_workflow',
            'event_key' => 'fuel:'.$slip->getKey().':created',
            'is_read' => false,
        ]);

        $this->actingAs($fuelStaff)->post(route('notifications.read', $notification), ['follow' => 1])
            ->assertRedirect(route('fuel.withdrawal-slip.index', ['ws_status' => 'pending_staff']));
        $this->assertTrue($notification->fresh()->is_read);
    }

    public function test_bell_feed_returns_five_short_items_and_the_full_unread_count(): void
    {
        foreach (range(1, 7) as $number) {
            Notification::create([
                'user_id' => $this->otherUser->user_id,
                'title' => 'Alert '.$number,
                'message' => 'Long creator, driver home, passenger, places, and purpose details '.$number,
                'is_read' => $number === 1,
            ]);
        }
        Notification::create([
            'user_id' => $this->user->user_id,
            'title' => 'Private alert',
            'message' => 'Private details',
            'is_read' => false,
        ]);

        $response = $this->actingAs($this->otherUser)->getJson(route('notifications.dropdown'));

        $response->assertOk()->assertJsonPath('count', 6)->assertJsonCount(5, 'items')
            ->assertDontSee('Long creator')
            ->assertDontSee('Private alert');
    }

    public function test_bell_item_opens_its_related_request_and_marks_it_read(): void
    {
        $fuelStaff = User::factory()->create(['role' => 'fuel_staff', 'is_active' => true]);
        $driver = User::factory()->create(['role' => 'driver', 'department' => 'HR']);
        $slip = $this->driverWithdrawalSlip($driver);
        $requestingDepartment = Department::firstOrCreate(['name' => 'HR'], ['is_active' => true]);
        $vehicleDepartment = Department::firstOrCreate(['name' => 'GSO'], ['is_active' => true]);
        $slip->update([
            'status' => 'pending_staff',
            'requesting_department_id' => $requestingDepartment->getKey(),
            'vehicle_department_id' => $vehicleDepartment->getKey(),
        ]);
        $notification = Notification::create([
            'user_id' => $fuelStaff->user_id,
            'fuel_withdrawal_slip_id' => $slip->getKey(),
            'title' => 'Long workflow title',
            'message' => 'Passenger, destinations, and purpose should stay out of the dropdown.',
            'is_read' => false,
        ]);

        $this->actingAs($fuelStaff)->getJson(route('notifications.dropdown'))
            ->assertOk()
            ->assertJsonPath('items.0.title', 'Withdrawal Slip #0042 - Pending Approval')
            ->assertJsonPath('items.0.message', 'Vehicle: ABC-1234 · HR → GSO')
            ->assertDontSee('Passenger, destinations');

        $this->postJson(route('notifications.read', $notification), ['follow' => true])
            ->assertOk()
            ->assertJsonPath('redirect_url', route('fuel.withdrawal-slip.review', $slip));
        $this->assertTrue($notification->fresh()->is_read);
    }

    public function test_driver_bell_opens_the_pending_request_tab_for_a_new_ticket(): void
    {
        $driver = User::factory()->create(['role' => 'driver', 'department' => 'HR']);
        $slip = $this->driverWithdrawalSlip($driver);
        $slip->update(['status' => 'pending_dept_head']);
        $notification = Notification::create([
            'user_id' => $driver->user_id,
            'fuel_withdrawal_slip_id' => $slip->getKey(),
            'title' => 'Withdrawal Slip Pending Approval',
            'message' => 'A ticket was created for you.',
            'is_read' => false,
        ]);

        $this->actingAs($driver)
            ->postJson(route('notifications.read', $notification), ['follow' => true])
            ->assertOk()
            ->assertJsonPath('redirect_url', route('fuel.withdrawal-slip.index', [
                'ws_status' => 'pending_staff',
                'ws_search' => $slip->slip_number,
            ]));
    }

    public function test_bell_mark_all_clears_staff1_unread_reminders_without_changing_the_reminder_page(): void
    {
        Registration::create([
            'vehicle_id' => $this->vehicle1->vehicle_id,
            'or_number' => 'OR-BELL',
            'cr_number' => 'CR-BELL',
            'issue_date' => now()->subYear(),
            'expiry_date' => now()->addDays(5),
            'amount' => 500,
        ]);

        $this->actingAs($this->user)->getJson(route('notifications.dropdown'))
            ->assertJsonPath('count', 1);
        $this->postJson(route('notifications.mark-all-read'))
            ->assertOk()->assertJsonPath('count', 0);
        $this->getJson(route('notifications.dropdown'))->assertJsonPath('count', 0);
        $this->get(route('notifications.index'))->assertSee('ABC-1111');
    }

    public function test_admin_and_registration_staff_do_not_see_the_header_bell(): void
    {
        $this->actingAs($this->otherUser)->get(route('notifications.index'))
            ->assertOk()
            ->assertDontSee('data-notification-bell', false)
            ->assertDontSee('id="sidebar-notif-badge"', false);

        $this->actingAs($this->user)->get(route('notifications.index'))
            ->assertOk()
            ->assertDontSee('data-notification-bell', false)
            ->assertSee('Reminders <span id="sidebar-notif-badge"', false);
    }

    public function test_notification_details_include_event_information_without_marking_it_read(): void
    {
        $driver = User::factory()->create(['role' => 'driver']);
        $notification = Notification::create([
            'user_id' => $driver->user_id, 'title' => 'Request updated',
            'message' => 'Your <strong>trip ticket</strong> was updated.', 'is_read' => false,
            'data' => ['details' => ['purpose' => '<img src=x onerror=alert(1)>'],
                'changes' => [['label' => 'Destination', 'old' => 'Carmen', 'new' => 'Tagum']]],
        ]);
        $this->actingAs($driver)->getJson(route('notifications.details', $notification))
            ->assertOk()->assertJsonPath('title', 'Request updated')
            ->assertJsonPath('message', 'Your trip ticket was updated.')
            ->assertJsonFragment(['label' => 'Purpose', 'value' => '<img src=x onerror=alert(1)>'])
            ->assertJsonFragment(['label' => 'Destination', 'value' => 'Carmen → Tagum']);
        $this->assertFalse($notification->fresh()->is_read);
        $this->actingAs($this->otherUser)->getJson(route('notifications.details', $notification))->assertForbidden();
    }

    private function driverDefect(User $driver): DefectReport
    {
        $vehicle = Vehicle::factory()->create(['department' => $driver->department]);

        return DefectReport::create([
            'vehicle_id' => $vehicle->vehicle_id,
            'reported_by' => $driver->user_id,
            'department' => $driver->department,
            'description' => 'Brake issue',
            'severity' => 'moderate',
            'defect_date' => '2026-11-11',
            'status' => 'rejected',
            'feedback' => 'Please add details.',
        ]);
    }

    private function driverWithdrawalSlip(User $driver): FuelWithdrawalSlip
    {
        return FuelWithdrawalSlip::create([
            'slip_number' => '0042',
            'date' => '2026-11-11',
            'charged_to' => 'M.O',
            'driver_name' => $driver->name,
            'plate_number' => 'ABC-1234',
            'issued_by' => 'Fuel Staff',
            'quantity' => 20,
            'unit' => 'LITERS',
            'particulars' => 'XCS',
            'purpose' => 'Official travel',
            'user_id' => $driver->user_id,
            'status' => 'declined',
            'feedback' => 'Incorrect quantity.',
        ]);
    }
}
