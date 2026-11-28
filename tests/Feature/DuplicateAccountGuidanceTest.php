<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DuplicateAccountGuidanceTest extends TestCase
{
    use RefreshDatabase;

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
