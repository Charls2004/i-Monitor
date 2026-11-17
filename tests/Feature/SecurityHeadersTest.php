<?php

namespace Tests\Feature;

use App\Http\Middleware\SecurityHeaders;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Tests\TestCase;

class SecurityHeadersTest extends TestCase
{
    public function test_web_responses_include_compatible_security_headers(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('X-Frame-Options', 'DENY')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
            ->assertHeader('Permissions-Policy', 'camera=(self), geolocation=(), microphone=(), payment=(), usb=()')
            ->assertHeaderMissing('Strict-Transport-Security');
    }

    public function test_https_production_responses_enable_hsts(): void
    {
        $this->app->instance('env', 'production');

        $request = Request::create('https://i-monitor.example/login');
        $response = (new SecurityHeaders)->handle($request, fn () => new Response('OK'));

        $this->assertSame('max-age=31536000', $response->headers->get('Strict-Transport-Security'));
    }

    public function test_framework_response_version_headers_are_removed(): void
    {
        $request = Request::create('https://i-monitor.example/login');
        $response = (new SecurityHeaders)->handle($request, function (): Response {
            return new Response('OK', 200, [
                'Server' => 'ExampleServer/1.2.3',
                'X-Powered-By' => 'PHP/8.x',
            ]);
        });

        $this->assertFalse($response->headers->has('Server'));
        $this->assertFalse($response->headers->has('X-Powered-By'));
    }
}
