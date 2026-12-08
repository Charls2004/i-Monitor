<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AccountSettingsTest extends TestCase
{
    use RefreshDatabase;

    public function test_successful_login_records_its_time_even_when_a_password_change_is_required(): void
    {
        $this->travelTo(now()->startOfSecond());
        $user = User::factory()->create([
            'password' => 'Temporary123', 'is_active' => true, 'must_change_password' => true,
            'temporary_password_expires_at' => now()->addMinutes(10),
        ]);

        $this->post(route('login.attempt'), ['email' => $user->email, 'password' => 'Temporary123'])
            ->assertRedirect(route('settings.index'));

        $this->assertTrue($user->fresh()->last_login_at->equalTo(now()));
        $this->get(route('settings.index'))->assertOk()
            ->assertSee(now()->format('M d, Y g:i A').' PHT')
            ->assertSee('account-settings-status--active', false);
    }

    public function test_failed_inactive_and_expired_logins_do_not_change_the_last_login_time(): void
    {
        foreach ([
            ['is_active' => true, 'attempt' => 'WrongPassword'],
            ['is_active' => false, 'attempt' => 'CorrectPassword'],
            ['is_active' => true, 'must_change_password' => true, 'temporary_password_expires_at' => now()->subMinute(), 'attempt' => 'CorrectPassword'],
        ] as $attributes) {
            $passwordAttempt = $attributes['attempt'];
            unset($attributes['attempt']);
            $user = User::factory()->create(array_merge(['password' => 'CorrectPassword'], $attributes));
            $previousLogin = now()->subDay()->startOfSecond();
            $user->forceFill(['last_login_at' => $previousLogin])->save();

            $this->post(route('login.attempt'), ['email' => $user->email, 'password' => $passwordAttempt])
                ->assertSessionHasErrors('email');
            $this->assertGuest();
            $this->assertTrue($user->fresh()->last_login_at->equalTo($previousLogin));
        }
    }

    public function test_account_summary_handles_unrecorded_logins_and_inactive_status(): void
    {
        $user = User::factory()->create(['is_active' => false]);

        $this->actingAs($user)->get(route('settings.index'))
            ->assertOk()
            ->assertSee('Last login')
            ->assertSee('Not recorded')
            ->assertSee('account-settings-status--inactive', false)
            ->assertSee('Inactive');
    }
}
