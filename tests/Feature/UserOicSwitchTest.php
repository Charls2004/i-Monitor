<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserOicSwitchTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_list_shows_oic_switch_instead_of_status_badge_and_action(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $staff = User::factory()->create(['role' => 'staff1', 'is_active' => false]);

        $this->actingAs($admin)
            ->get(route('users.index'))
            ->assertOk()
            ->assertSee('Assign as OIC')
            ->assertSee('role="switch"', false)
            ->assertSee('aria-checked="false"', false)
            ->assertSee('Not assigned')
            ->assertDontSee('Deactivate user');

        $this->actingAs($admin)
            ->get(route('users.edit', $staff))
            ->assertOk()
            ->assertDontSee('Account Status');
    }

    public function test_switch_changes_existing_account_access_flag_in_both_directions(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $staff = User::factory()->create(['role' => 'staff1', 'is_active' => true]);

        $this->actingAs($admin)
            ->patch(route('users.toggle-active', $staff))
            ->assertRedirect()
            ->assertSessionHas('success');
        $this->assertFalse($staff->fresh()->is_active);

        $this->actingAs($admin)
            ->patch(route('users.toggle-active', $staff))
            ->assertRedirect()
            ->assertSessionHas('success');
        $this->assertTrue($staff->fresh()->is_active);
    }

    public function test_admin_cannot_switch_their_own_assignment(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);

        $this->actingAs($admin)
            ->patch(route('users.toggle-active', $admin))
            ->assertRedirect()
            ->assertSessionHasErrors();

        $this->assertTrue($admin->fresh()->is_active);
    }
}
