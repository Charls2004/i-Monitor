<?php

namespace Tests\Feature;

use App\Http\Middleware\LogAuthorizationDenials;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;
use Tests\TestCase;

class SecurityEventLoggingTest extends TestCase
{
    use RefreshDatabase;

    public function test_failed_login_is_logged_without_the_email_or_password(): void
    {
        $user = User::factory()->create([
            'email' => 'security-log@example.test',
            'password' => 'correct-password',
            'is_active' => true,
        ]);
        Log::spy();

        $this->post(route('login.attempt'), [
            'email' => $user->email,
            'password' => 'wrong-password',
        ])->assertSessionHasErrors('email');

        Log::shouldHaveReceived('warning')->once()->withArgs(function (string $message, array $context) use ($user): bool {
            return $message === 'Authentication failed'
                && $context['email_fingerprint'] === hash('sha256', $user->email)
                && $context['user_id'] === $user->getAuthIdentifier()
                && ! in_array($user->email, $context, true)
                && ! in_array('wrong-password', $context, true);
        });
    }

    public function test_authorization_denial_is_logged_with_minimal_context(): void
    {
        Log::spy();
        $request = Request::create('/restricted', 'POST');

        (new LogAuthorizationDenials)->handle($request, fn () => new Response('', 403));

        Log::shouldHaveReceived('warning')->once()->withArgs(fn (string $message, array $context): bool =>
            $message === 'Authorization denied'
            && $context['method'] === 'POST'
            && array_keys($context) === ['user_id', 'method', 'route', 'ip']
        );
    }
}
