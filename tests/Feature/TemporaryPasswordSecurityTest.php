<?php

namespace Tests\Feature;

use App\Mail\TemporaryPasswordMail;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class TemporaryPasswordSecurityTest extends TestCase
{
    use RefreshDatabase;

    public function test_new_account_email_displays_the_registered_email_address(): void
    {
        $mail = new TemporaryPasswordMail(
            'Temporary123',
            'new_account',
            'new.user@example.test'
        );

        $rendered = $mail->render();

        $this->assertStringContainsString('Registered email:', $rendered);
        $this->assertStringContainsString('new.user@example.test', $rendered);
    }

    public function test_reset_replaces_password_clears_legacy_hash_and_invalidates_sessions(): void
    {
        config()->set('session.driver', 'database');
        Mail::fake();
        $user = User::factory()->create([
            'email' => 'reset@example.test',
            'password' => 'old-password',
            'previous_password' => Hash::make('even-older-password'),
            'remember_token' => 'old-remember-token',
            'is_active' => true,
        ]);
        DB::table('sessions')->insert([
            'id' => 'existing-authenticated-session',
            'user_id' => $user->getAuthIdentifier(),
            'ip_address' => '127.0.0.1',
            'user_agent' => 'PHPUnit',
            'payload' => '',
            'last_activity' => now()->timestamp,
        ]);

        $this->post(route('password.email'), ['email' => $user->email])
            ->assertSessionHas('status');

        $temporaryPassword = null;
        Mail::assertSent(TemporaryPasswordMail::class, function (TemporaryPasswordMail $mail) use (&$temporaryPassword): bool {
            $temporaryPassword = $mail->temporaryPassword;

            return $mail->context === 'forgot_password';
        });

        $user->refresh();
        $this->assertNotNull($temporaryPassword);
        $this->assertTrue(Hash::check($temporaryPassword, $user->password));
        $this->assertFalse(Hash::check('old-password', $user->password));
        $this->assertNull($user->previous_password);
        $this->assertTrue($user->must_change_password);
        $this->assertTrue($user->temporary_password_expires_at->isFuture());
        $this->assertNotSame('old-remember-token', $user->getRememberToken());
        $this->assertDatabaseMissing('sessions', ['id' => 'existing-authenticated-session']);

        $this->post(route('login.attempt'), [
            'email' => $user->email,
            'password' => 'old-password',
        ])->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_expired_temporary_password_cannot_login_or_restore_old_password(): void
    {
        $user = User::factory()->create([
            'email' => 'expired@example.test',
            'password' => 'expired-temporary-password',
            'previous_password' => Hash::make('old-password'),
            'must_change_password' => true,
            'temporary_password_expires_at' => now()->subMinute(),
            'is_active' => true,
        ]);

        $this->post(route('login.attempt'), [
            'email' => $user->email,
            'password' => 'expired-temporary-password',
        ])->assertSessionHasErrors('email');

        $user->refresh();
        $this->assertGuest();
        $this->assertTrue(Hash::check('expired-temporary-password', $user->password));
        $this->assertTrue(Hash::check('old-password', $user->previous_password));
    }

    public function test_reset_response_does_not_reveal_whether_account_exists(): void
    {
        Mail::fake();
        $user = User::factory()->create(['email' => 'known@example.test']);

        $knownResponse = $this->post(route('password.email'), ['email' => $user->email]);
        $knownStatus = session('status');

        $unknownResponse = $this->post(route('password.email'), ['email' => 'unknown@example.test']);
        $unknownStatus = session('status');

        $knownResponse->assertRedirect();
        $unknownResponse->assertRedirect();
        $this->assertSame($knownStatus, $unknownStatus);
    }
}
