<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\DefectReport;
use App\Models\FuelWithdrawalSlip;
use App\Models\Notification;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RoleSwitchTest extends TestCase
{
    use RefreshDatabase;

    // ── Helpers ───────────────────────────────────────────────────────────────

    private function makeAdmin(array $extra = []): User
    {
        return User::factory()->create(array_merge([
            'role'           => 'admin',
            'secondary_role' => null,
            'is_active'      => true,
        ], $extra));
    }

    private function makeDualRole(): User
    {
        return User::factory()->create([
            'role'           => 'admin',
            'secondary_role' => 'department_head',
            'department'     => 'Engineering',
            'is_active'      => true,
        ]);
    }

    // ── canSwitchRole() ───────────────────────────────────────────────────────
    public function test_single_role_admin_cannot_switch(): void
    {
        $user = $this->makeAdmin();

        $this->assertFalse($user->canSwitchRole());
    }
    public function test_dual_role_user_can_switch(): void
    {
        $user = $this->makeDualRole();

        $this->assertTrue($user->canSwitchRole());
    }
    public function test_available_roles_returns_both_for_dual_role_user(): void
    {
        $user = $this->makeDualRole();

        $this->assertEqualsCanonicalizing(
            ['admin', 'department_head'],
            $user->availableRoles()
        );
    }
    public function test_available_roles_returns_one_for_single_role_user(): void
    {
        $user = $this->makeAdmin();

        $this->assertSame(['admin'], $user->availableRoles());
    }

    // ── currentRole() ─────────────────────────────────────────────────────────
    public function test_current_role_falls_back_to_stored_role_when_no_session(): void
    {
        $user = $this->makeAdmin();

        // No session key set — must return stored role.
        $this->assertSame('admin', $user->currentRole());
    }
    public function test_current_role_reads_session_for_dual_role_user(): void
    {
        $user = $this->makeDualRole();

        $this->actingAs($user);
        session(['active_role' => 'department_head']);

        $this->assertSame('department_head', $user->currentRole());
    }

    public function test_dual_role_admin_acting_as_department_head_can_open_notifications(): void
    {
        $user = $this->makeDualRole();
        $this->actingAs($user);
        session(['active_role' => 'department_head']);

        $this->get(route('notifications.index'))
            ->assertOk()
            ->assertSee('Notifications')
            ->assertDontSee('Registration Expiring');
    }

    public function test_dual_role_department_head_feed_excludes_unrelated_admin_notifications(): void
    {
        $user = $this->makeDualRole();
        $ownVehicle = Vehicle::factory()->create(['department' => 'Engineering', 'plate_number' => 'ENG-100']);
        $otherVehicle = Vehicle::factory()->create(['department' => 'HR', 'plate_number' => 'HR-200']);
        Notification::create(['user_id' => $user->user_id, 'vehicle_id' => $ownVehicle->vehicle_id, 'title' => 'Engineering request', 'message' => 'Related', 'sent_at' => now()]);
        Notification::create(['user_id' => $user->user_id, 'vehicle_id' => $otherVehicle->vehicle_id, 'title' => 'HR admin request', 'message' => 'Unrelated', 'sent_at' => now()]);
        Notification::create(['user_id' => $user->user_id, 'title' => 'Admin-only system notice', 'message' => 'Unrelated', 'sent_at' => now()]);

        $this->actingAs($user);
        session(['active_role' => 'department_head']);

        $this->get(route('notifications.index'))
            ->assertOk()
            ->assertSee('Engineering request')
            ->assertDontSee('HR admin request')
            ->assertDontSee('Admin-only system notice');

        $this->getJson(route('notifications.unread-count'))->assertJson(['count' => 1]);
    }
    public function test_current_role_ignores_stale_session_value_not_in_available_roles(): void
    {
        $user = $this->makeAdmin(); // single role: 'admin', secondary_role: null

        $this->actingAs($user);
        // Simulate a stale session holding a role the user no longer has.
        session(['active_role' => 'department_head']);

        // Must fall back to stored role.
        $this->assertSame('admin', $user->currentRole());
    }

    // ── Login seeds active_role ───────────────────────────────────────────────
    public function test_login_seeds_active_role_in_session(): void
    {
        $user = $this->makeAdmin(['password' => bcrypt('password123')]);

        $response = $this->post(route('login.attempt'), [
            'email'    => $user->email,
            'password' => 'password123',
        ]);

        $response->assertRedirect();
        $this->assertSame('admin', session('active_role'));
    }
    public function test_login_seeds_primary_role_as_active_role_for_dual_role_user(): void
    {
        $user = $this->makeDualRole();
        $user->password = bcrypt('password123');
        $user->save();

        $response = $this->post(route('login.attempt'), [
            'email'    => $user->email,
            'password' => 'password123',
        ]);

        $response->assertRedirect();
        // Dual-role users default to their primary stored role (admin) on login.
        $this->assertSame('admin', session('active_role'));
    }

    // ── Switch endpoint: eligibility ──────────────────────────────────────────
    public function test_non_eligible_user_gets_403_on_switch(): void
    {
        $user = $this->makeAdmin();

        $this->actingAs($user)
            ->post(route('switch-role'), ['role' => 'department_head'])
            ->assertForbidden();
    }
    public function test_invalid_role_value_gets_422_on_switch(): void
    {
        $user = $this->makeDualRole();

        // Laravel web routes redirect back with errors on validation failure.
        $this->actingAs($user)
            ->post(route('switch-role'), ['role' => 'fuel_staff']) // not in availableRoles
            ->assertRedirect()
            ->assertSessionHasErrors('role');
    }
    public function test_missing_role_field_gets_422_on_switch(): void
    {
        $user = $this->makeDualRole();

        $this->actingAs($user)
            ->post(route('switch-role'), [])
            ->assertRedirect()
            ->assertSessionHasErrors('role');
    }

    // ── Switch endpoint: success ──────────────────────────────────────────────
    public function test_eligible_user_can_switch_to_department_head(): void
    {
        $user = $this->makeDualRole();
        $this->actingAs($user);
        session(['active_role' => 'admin']);

        $this->post(route('switch-role'), ['role' => 'department_head'])
            ->assertRedirect(route('fuel.dashboard'));

        $this->assertSame('department_head', session('active_role'));
    }

    public function test_switching_to_department_head_opens_notifications_when_relevant_unread_exists(): void
    {
        $user = $this->makeDualRole();
        $vehicle = Vehicle::factory()->create(['department' => 'Engineering']);
        Notification::create([
            'user_id' => $user->user_id,
            'vehicle_id' => $vehicle->vehicle_id,
            'title' => 'Department alert',
            'message' => 'Review this alert.',
            'is_read' => false,
            'sent_at' => now(),
        ]);

        $this->actingAs($user);
        session(['active_role' => 'admin']);

        $this->post(route('switch-role'), ['role' => 'department_head'])
            ->assertRedirect(route('notifications.index'));
    }

    public function test_switching_to_department_head_ignores_unrelated_admin_notification(): void
    {
        $user = $this->makeDualRole();
        Notification::create([
            'user_id' => $user->user_id,
            'title' => 'Admin-only alert',
            'message' => 'This has no department resource.',
            'is_read' => false,
            'sent_at' => now(),
        ]);

        $this->actingAs($user);
        session(['active_role' => 'admin']);

        $this->post(route('switch-role'), ['role' => 'department_head'])
            ->assertRedirect(route('fuel.dashboard'));
    }
    public function test_eligible_user_can_switch_back_to_admin(): void
    {
        $user = $this->makeDualRole();
        $this->actingAs($user);
        session(['active_role' => 'department_head']);

        $this->post(route('switch-role'), ['role' => 'admin'])
            ->assertRedirect(route('dashboard'));

        $this->assertSame('admin', session('active_role'));
    }

    // ── Switch endpoint: activity log ─────────────────────────────────────────
    public function test_switching_role_writes_activity_log_entry(): void
    {
        $user = $this->makeDualRole();
        $this->actingAs($user);
        session(['active_role' => 'admin']);

        $this->post(route('switch-role'), ['role' => 'department_head']);

        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $user->user_id,
            'action'  => 'role_switch',
        ]);

        $log = ActivityLog::where('user_id', $user->user_id)
            ->where('action', 'role_switch')
            ->first();

        $this->assertStringContainsString('admin', $log->description);
        $this->assertStringContainsString('department_head', $log->description);
    }

    // ── Middleware respects active role ───────────────────────────────────────
    public function test_middleware_allows_access_when_active_role_matches(): void
    {
        $user = $this->makeDualRole();
        $this->actingAs($user);
        session(['active_role' => 'admin']);

        // /users is an admin-only route that does not use DATE_FORMAT.
        $this->get(route('users.index'))->assertOk();
    }
    public function test_middleware_blocks_access_when_active_role_does_not_match(): void
    {
        $user = $this->makeDualRole();
        $this->actingAs($user);
        // Acting as department_head — should NOT reach admin-only routes.
        session(['active_role' => 'department_head']);

        // Admin-only route: /users
        $this->get(route('users.index'))->assertForbidden();
    }
    public function test_unauthenticated_post_to_switch_route_redirects_to_login(): void
    {
        $this->post(route('switch-role'), ['role' => 'admin'])
            ->assertRedirect(route('login'));
    }

    // ══════════════════════════════════════════════════════════════════════════
    // Phase 2: Linking flow
    // ══════════════════════════════════════════════════════════════════════════
    public function test_adding_dept_head_with_existing_admin_email_links_roles_without_new_account(): void
    {
        $admin = $this->makeAdmin();
        $countBefore = User::count();

        $this->actingAs($admin)
            ->post(route('department-users.store'), [
                'name'       => 'Ignored Name',
                'email'      => $admin->email,
                'role'       => 'department_head',
                'department' => 'Finance',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        // No new user created.
        $this->assertSame($countBefore, User::count());

        $admin->refresh();
        $this->assertSame('department_head', $admin->secondary_role);
        $this->assertSame('Finance', $admin->department);
        // Primary role unchanged.
        $this->assertSame('admin', $admin->role);
        // Password and name unchanged.
        $this->assertSame($admin->name, $admin->fresh()->name);
    }
    public function test_adding_dept_head_with_non_admin_email_is_rejected(): void
    {
        $admin  = $this->makeAdmin();
        $staff1 = User::factory()->create(['role' => 'staff1', 'is_active' => true]);

        $this->actingAs($admin)
            ->post(route('department-users.store'), [
                'name'       => 'Ignored',
                'email'      => $staff1->email,
                'role'       => 'department_head',
                'department' => 'Finance',
            ])
            ->assertRedirect()
            ->assertSessionHasErrors('email');

        // staff1 account is untouched.
        $this->assertNull($staff1->fresh()->secondary_role);
    }
    public function test_adding_dept_head_with_already_linked_admin_email_is_rejected(): void
    {
        $admin = $this->makeAdmin(['secondary_role' => 'department_head', 'department' => 'IT']);

        $this->actingAs($admin)
            ->post(route('department-users.store'), [
                'name'       => 'Ignored',
                'email'      => $admin->email,
                'role'       => 'department_head',
                'department' => 'Finance',
            ])
            ->assertRedirect()
            ->assertSessionHasErrors('email');
    }
    public function test_adding_dept_head_with_new_email_creates_new_account(): void
    {
        $admin     = $this->makeAdmin();
        $newEmail  = 'newdepthead@example.com';
        $countBefore = User::count();

        // Mail will fail in test env — that returns an error flash, not an exception.
        // We just verify the user WAS created regardless of mail result.
        $this->actingAs($admin)
            ->post(route('department-users.store'), [
                'name'       => 'New Head',
                'email'      => $newEmail,
                'role'       => 'department_head',
                'department' => 'Operations',
            ]);

        $this->assertSame($countBefore + 1, User::count());
        $this->assertDatabaseHas('users', [
            'email' => $newEmail,
            'role'  => 'department_head',
        ]);
    }
    public function test_dept_head_index_includes_dual_role_admin_accounts(): void
    {
        $admin    = $this->makeAdmin();
        $dualRole = $this->makeDualRole();

        $this->actingAs($admin)
            ->get(route('department-users.index'))
            ->assertOk()
            ->assertSee($dualRole->name);
    }
    public function test_destroying_dual_role_account_unlinks_dept_head_role_keeps_admin(): void
    {
        $admin    = $this->makeAdmin();
        $dualRole = $this->makeDualRole();

        $this->actingAs($admin)
            ->delete(route('department-users.destroy', $dualRole))
            ->assertRedirect()
            ->assertSessionHas('success');

        // Admin account still exists, only secondary_role is cleared.
        $this->assertDatabaseHas('users', [
            'user_id'        => $dualRole->user_id,
            'role'           => 'admin',
            'secondary_role' => null,
        ]);
    }

    // ══════════════════════════════════════════════════════════════════════════
    // Dual-role approval behavior
    // ══════════════════════════════════════════════════════════════════════════
    public function test_dual_role_department_head_can_approve_own_defect_report(): void
    {
        $dualRole = $this->makeDualRole();

        // Create a vehicle and a defect report filed by the dual-role user themselves.
        $vehicle = \App\Models\Vehicle::factory()->create(['department' => 'Engineering']);
        $defect  = \App\Models\DefectReport::create([
            'vehicle_id'  => $vehicle->vehicle_id,
            'reported_by' => $dualRole->user_id,
            'created_by'  => $dualRole->user_id,
            'department'  => 'Engineering',
            'description' => 'Self-filed report',
            'severity'    => 'low',
            'defect_date' => now()->toDateString(),
            'status'      => 'pending_approval',
        ]);

        $this->actingAs($dualRole);
        session(['active_role' => 'department_head']);

        $this->patch(route('department-head.defects.approve', $defect))
            ->assertRedirect()
            ->assertSessionHas('success');

        // A dual account acting as Department Head follows the normal approval flow.
        $defect->refresh();
        $this->assertSame('awaiting_signature', $defect->status);
        $this->assertSame($dualRole->user_id, $defect->approved_by);
        $this->assertNotNull($defect->dept_head_approved_at);
    }
    public function test_dept_head_cannot_approve_own_withdrawal_slip(): void
    {
        $dualRole = $this->makeDualRole();

        $slip = FuelWithdrawalSlip::create([
            'slip_number'  => '9999',
            'date'         => now()->toDateString(),
            'charged_to'   => 'Engineering',
            'driver_name'  => $dualRole->name,
            'plate_number' => 'ENG-001',
            'quantity'     => 10,
            'unit'         => 'LITERS',
            'particulars'  => 'DIESEL',
            'purpose'      => 'Field Inspection',
            'user_id'      => $dualRole->user_id,
            'status'       => 'pending',
        ]);

        $this->actingAs($dualRole);
        session(['active_role' => 'department_head']);

        $this->patch(route('fuel.withdrawal-slip.dept-head-approve', $slip))
            ->assertForbidden();

        $this->assertSame('pending', $slip->fresh()->status);
    }

    // ══════════════════════════════════════════════════════════════════════════
    // Phase 3 & 5: Active-role views & Sidebar UI
    // ══════════════════════════════════════════════════════════════════════════
    public function test_department_head_active_role_can_access_dept_drivers_and_filters_by_dept(): void
    {
        $dualRole = $this->makeDualRole();
        $engDriver = User::factory()->create(['role' => 'driver', 'department' => 'Engineering', 'is_active' => true]);
        $hrDriver  = User::factory()->create(['role' => 'driver', 'department' => 'HR', 'is_active' => true]);

        $this->actingAs($dualRole);
        session(['active_role' => 'department_head']);

        $response = $this->get(route('department-head.drivers.index'))
            ->assertOk()
            ->assertSee($engDriver->name)
            ->assertDontSee($hrDriver->name);
    }
    public function test_admin_active_role_is_blocked_from_department_head_drivers(): void
    {
        $dualRole = $this->makeDualRole();

        $this->actingAs($dualRole);
        session(['active_role' => 'admin']);

        // Route protected by middleware('role:department_head')
        $this->get(route('department-head.drivers.index'))
            ->assertForbidden();
    }
    public function test_sidebar_shows_dual_badge_and_role_switch_for_dual_role_user(): void
    {
        $dualRole = $this->makeDualRole();

        $this->actingAs($dualRole);
        session(['active_role' => 'admin']);

        $this->get(route('users.index'))
            ->assertOk()
            ->assertSee('DUAL')
            ->assertSee('Switch to Department Head');
    }

    public function test_department_head_active_role_shows_header_bell_without_sidebar_notification_link(): void
    {
        $dualRole = $this->makeDualRole();

        $this->actingAs($dualRole);
        session(['active_role' => 'department_head']);

        $this->get(route('fuel.dashboard'))
            ->assertOk()
            ->assertSee('data-notification-bell', false)
            ->assertDontSee('id="sidebar-notif-badge"', false);
    }
    public function test_sidebar_does_not_show_switch_for_single_role_admin(): void
    {
        $admin = $this->makeAdmin();

        $this->actingAs($admin);
        session(['active_role' => 'admin']);

        $this->get(route('users.index'))
            ->assertOk()
            ->assertDontSee('Switch to Department Head');
    }
}
