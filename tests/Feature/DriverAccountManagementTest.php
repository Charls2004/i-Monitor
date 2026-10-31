<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DriverAccountManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_user_list_excludes_driver_accounts(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $staff = User::factory()->create([
            'role' => 'staff1',
            'email' => 'staff-visible@example.test',
        ]);
        $driver = User::factory()->create([
            'role' => 'driver',
            'department' => 'Engineering',
            'email' => 'driver-hidden@example.test',
        ]);

        $this->actingAs($admin)
            ->get(route('users.index'))
            ->assertOk()
            ->assertSee($staff->email)
            ->assertDontSee($driver->email);
    }

    public function test_admin_cannot_manage_driver_through_direct_requests(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $driver = User::factory()->create([
            'role' => 'driver',
            'department' => 'Engineering',
            'name' => 'Protected Driver',
            'email' => 'protected-driver@example.test',
            'is_active' => true,
        ]);

        $this->actingAs($admin)
            ->get(route('users.edit', $driver))
            ->assertForbidden();

        $this->put(route('users.update', $driver), [
            'name' => 'Changed By Admin',
            'email' => 'changed-by-admin@example.test',
            'role' => 'staff1',
        ])->assertForbidden();

        $this->patch(route('users.toggle-active', $driver))->assertForbidden();
        $this->delete(route('users.destroy', $driver))->assertForbidden();

        $driver->refresh();
        $this->assertSame('PROTECTED DRIVER', $driver->name);
        $this->assertSame('driver', $driver->role);
        $this->assertTrue($driver->is_active);
    }

    public function test_department_head_can_manage_only_drivers_in_their_department(): void
    {
        $head = User::factory()->create([
            'role' => 'department_head',
            'department' => 'Engineering',
        ]);
        $ownDriver = User::factory()->create([
            'role' => 'driver',
            'department' => 'Engineering',
        ]);
        $otherDriver = User::factory()->create([
            'role' => 'driver',
            'department' => 'Finance',
        ]);

        $this->actingAs($head)
            ->get(route('department-head.drivers.edit', $ownDriver))
            ->assertOk();

        $this->get(route('department-head.drivers.edit', $otherDriver))
            ->assertForbidden();

        $this->patch(route('department-head.drivers.toggle-active', $ownDriver))
            ->assertRedirect();

        $this->patch(route('department-head.drivers.toggle-active', $otherDriver))
            ->assertForbidden();

        $this->assertFalse($ownDriver->fresh()->is_active);
        $this->assertTrue($otherDriver->fresh()->is_active);
    }
}
