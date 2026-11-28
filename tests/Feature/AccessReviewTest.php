<?php

namespace Tests\Feature;

use App\Models\Department;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AccessReviewTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_sees_accounts_by_role_and_department_and_departments_without_active_head(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        Department::create(['name' => 'Finance', 'is_active' => true]);
        Department::create(['name' => 'Operations', 'is_active' => true]);
        Department::create(['name' => 'Archived Office', 'is_active' => false]);
        User::factory()->create(['role' => 'department_head', 'department' => 'Finance', 'is_active' => true]);
        User::factory()->create(['role' => 'department_head', 'department' => 'Operations', 'is_active' => false]);
        $driver = User::factory()->create(['role' => 'driver', 'department' => 'Finance']);

        $this->actingAs($admin)->get(route('access-review.index'))
            ->assertOk()
            ->assertSee('Administrators')
            ->assertSee('Department Heads')
            ->assertSee('Drivers')
            ->assertSee($driver->email)
            ->assertSee('Departments without an active Department Head')
            ->assertSee('Operations')
            ->assertDontSee('Archived Office');

        $response = $this->get(route('access-review.index'));
        $this->assertSame(['GSO', 'Operations'], $response->viewData('departmentsWithoutHead')->pluck('name')->all());
        $this->assertTrue($response->viewData('usersByRoleAndDepartment')['driver']->has('Finance'));
    }

    public function test_access_review_is_admin_only(): void
    {
        $head = User::factory()->create(['role' => 'department_head', 'department' => 'Finance']);

        $this->actingAs($head)->get(route('access-review.index'))->assertForbidden();
    }

    public function test_duplicate_department_head_email_shows_admin_the_existing_account_and_edit_link(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $staff = User::factory()->create(['role' => 'staff1', 'email' => 'staff@example.test']);

        $this->actingAs($admin)->post(route('department-users.store'), [
            'name' => 'New Head',
            'email' => 'STAFF@example.test',
            'role' => 'department_head',
            'department' => 'Finance',
        ])->assertSessionHasErrors('email');

        $this->get(route('department-users.index'))
            ->assertOk()
            ->assertSee($staff->name)
            ->assertSee('Registration')
            ->assertSee(route('users.edit', $staff), false);
    }

    public function test_department_head_sees_edit_link_only_for_a_driver_in_their_department(): void
    {
        $head = User::factory()->create(['role' => 'department_head', 'department' => 'Finance']);
        $ownDriver = User::factory()->create(['role' => 'driver', 'department' => 'Finance', 'email' => 'own@example.test']);
        $otherDriver = User::factory()->create(['role' => 'driver', 'department' => 'Operations', 'email' => 'other@example.test']);

        $this->actingAs($head)->post(route('department-head.drivers.store'), [
            'name' => 'Duplicate',
            'email' => 'OWN@example.test',
        ])->assertSessionHasErrors('email');

        $this->get(route('department-head.drivers.index'))
            ->assertSee('Existing driver:')
            ->assertSee(route('department-head.drivers.edit', $ownDriver), false);

        $this->post(route('department-head.drivers.store'), [
            'name' => 'Duplicate',
            'email' => 'OTHER@example.test',
        ])->assertSessionHasErrors('email');

        $this->get(route('department-head.drivers.index'))
            ->assertDontSee('Existing driver:')
            ->assertDontSee($otherDriver->name);
    }

    public function test_duplicate_staff_or_admin_email_points_to_the_existing_department_head(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $head = User::factory()->create([
            'role' => 'department_head',
            'department' => 'Finance',
            'email' => 'head@example.test',
        ]);

        $this->actingAs($admin)->post(route('users.store'), [
            'name' => 'New Staff',
            'email' => 'HEAD@example.test',
            'role' => 'staff1',
        ])->assertSessionHasErrors('email');

        $this->get(route('users.index'))
            ->assertSee($head->name)
            ->assertSee('Department Head')
            ->assertSee(route('department-users.edit', $head), false);
    }
}
