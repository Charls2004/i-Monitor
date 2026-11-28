<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class SingleRoleAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_legacy_session_role_cannot_change_an_administrators_permissions(): void
    {
        $this->assertFalse(Schema::hasColumn('users', 'secondary_role'));
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);

        $this->actingAs($admin)->withSession(['active_role' => 'department_head']);

        $this->assertSame('admin', $admin->currentRole());
        $this->get(route('users.index'))->assertOk()->assertDontSee('DUAL ROLE');
        $this->get(route('department-head.drivers.index'))->assertForbidden();
        $this->post('/switch-role', ['role' => 'department_head'])->assertNotFound();
    }

    public function test_department_head_cannot_access_administrator_routes(): void
    {
        $head = User::factory()->create(['role' => 'department_head', 'department' => 'Engineering', 'is_active' => true]);

        $this->actingAs($head)->withSession(['active_role' => 'admin']);

        $this->assertSame('department_head', $head->currentRole());
        $this->get(route('users.index'))->assertForbidden();
        $this->get(route('fuel.dashboard'))->assertOk();
    }

    public function test_existing_administrator_email_cannot_be_used_to_create_a_department_head(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);

        $this->actingAs($admin)->post(route('department-users.store'), [
            'name' => 'Another Head',
            'email' => $admin->email,
            'role' => 'department_head',
            'department' => 'Engineering',
        ])->assertSessionHasErrors('email');

        $this->assertSame('admin', $admin->fresh()->role);
        $this->assertSame(1, User::where('email', $admin->email)->count());
    }

    public function test_editing_an_administrator_does_not_assign_a_department_head_role(): void
    {
        $manager = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);

        $this->actingAs($manager)->put(route('users.update', $admin), [
            'name' => $admin->name,
            'email' => $admin->email,
            'role' => 'admin',
        ])->assertRedirect(route('users.index'));

        $this->assertSame('admin', $admin->fresh()->role);
        $this->get(route('department-users.index'))->assertDontSee($admin->email);
    }

    public function test_staff_cannot_change_their_role_through_admin_or_profile_routes(): void
    {
        $staff = User::factory()->create(['role' => 'staff1', 'is_active' => true]);

        $this->actingAs($staff)->put(route('users.update', $staff), [
            'name' => $staff->name,
            'email' => $staff->email,
            'role' => 'admin',
        ])->assertForbidden();

        $this->put(route('settings.update'), [
            'name' => $staff->name,
            'email' => $staff->email,
            'role' => 'admin',
        ])->assertRedirect();

        $this->assertSame('staff1', $staff->fresh()->role);
    }

    public function test_administrator_cannot_change_their_own_role_with_a_modified_request(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);

        $this->actingAs($admin)->put(route('users.update', $admin), [
            'name' => $admin->name,
            'email' => $admin->email,
            'role' => 'staff1',
        ])->assertForbidden();

        $this->assertSame('admin', $admin->fresh()->role);
    }

    public function test_only_administrator_can_change_another_staff_members_role(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $staff = User::factory()->create(['role' => 'staff1', 'is_active' => true]);

        $this->actingAs($staff)->put(route('users.update', $staff), [
            'name' => $staff->name,
            'email' => $staff->email,
            'role' => 'staff2',
        ])->assertForbidden();

        $this->actingAs($admin)->put(route('users.update', $staff), [
            'name' => $staff->name,
            'email' => $staff->email,
            'role' => 'staff2',
        ])->assertRedirect(route('users.index'));

        $this->assertSame('staff2', $staff->fresh()->role);
    }

    public function test_department_head_cannot_change_a_drivers_role_with_a_modified_request(): void
    {
        $head = User::factory()->create(['role' => 'department_head', 'department' => 'Engineering', 'is_active' => true]);
        $driver = User::factory()->create(['role' => 'driver', 'department' => 'Engineering', 'is_active' => true]);

        $this->actingAs($head)->put(route('department-head.drivers.update', $driver), [
            'name' => $driver->name,
            'email' => $driver->email,
            'role' => 'admin',
        ])->assertRedirect(route('department-head.drivers.index'));

        $this->assertSame('driver', $driver->fresh()->role);
    }
}
