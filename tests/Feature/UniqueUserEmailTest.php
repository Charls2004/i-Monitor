<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UniqueUserEmailTest extends TestCase
{
    use RefreshDatabase;

    public function test_staff_email_cannot_be_registered_as_a_department_head_with_different_case(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $staff = User::factory()->create(['role' => 'staff1', 'email' => 'staff@example.test']);

        $this->actingAs($admin)->post(route('department-users.store'), [
            'name' => 'New Head',
            'email' => 'STAFF@example.test',
            'role' => 'department_head',
            'department' => 'Engineering',
        ])->assertSessionHasErrors('email');

        $this->assertSame(1, User::where('email', $staff->email)->count());
    }

    public function test_department_head_email_cannot_be_registered_as_administrator(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        User::factory()->create(['role' => 'department_head', 'email' => 'head@example.test']);

        $this->actingAs($admin)->post(route('users.store'), [
            'name' => 'New Admin',
            'email' => 'HEAD@example.test',
            'role' => 'admin',
        ])->assertSessionHasErrors('email');

        $this->assertSame(2, User::count());
    }

    public function test_existing_email_cannot_be_assigned_to_driver(): void
    {
        $head = User::factory()->create(['role' => 'department_head', 'department' => 'Engineering']);
        User::factory()->create(['role' => 'fuel_staff', 'email' => 'fuel@example.test']);

        $this->actingAs($head)->post(route('department-head.drivers.store'), [
            'name' => 'New Driver',
            'email' => 'FUEL@example.test',
        ])->assertSessionHasErrors('email');

        $this->assertSame(2, User::count());
    }

    public function test_email_update_cannot_take_another_accounts_email_but_can_keep_its_own(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $head = User::factory()->create([
            'role' => 'department_head',
            'email' => 'head@example.test',
            'department' => 'Engineering',
        ]);

        $this->actingAs($admin)->put(route('department-users.update', $head), [
            'name' => $head->name,
            'email' => strtoupper($admin->email),
            'role' => 'department_head',
            'department' => 'Engineering',
        ])->assertSessionHasErrors('email');

        $this->put(route('department-users.update', $head), [
            'name' => $head->name,
            'email' => 'HEAD@example.test',
            'role' => 'department_head',
            'department' => 'Engineering',
        ])->assertRedirect(route('department-users.index'));
    }
}
