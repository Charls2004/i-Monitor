<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class SecurityRateLimitTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_route_has_an_ip_rate_limit(): void
    {
        for ($attempt = 1; $attempt <= 10; $attempt++) {
            $this->post(route('login.attempt'), [
                'email' => "unknown{$attempt}@example.test",
                'password' => 'invalid-password',
            ])->assertRedirect();
        }

        $this->post(route('login.attempt'), [
            'email' => 'another@example.test',
            'password' => 'invalid-password',
        ])->assertTooManyRequests();
    }

    public function test_sensitive_routes_declare_expected_throttles(): void
    {
        $expected = [
            'vehicle.profile' => 'throttle:60,1',
            'vehicle.qr.download' => 'throttle:30,1',
            'password.email' => 'throttle:5,1',
            'vehicles.ocr.extract' => 'throttle:10,1',
            'fuel.reports.preview' => 'throttle:60,1',
            'fuel.reports.excel' => 'throttle:10,1',
            'reports.preview' => 'throttle:60,1',
            'reports.export' => 'throttle:10,1',
        ];

        foreach ($expected as $routeName => $middleware) {
            $route = Route::getRoutes()->getByName($routeName);
            $this->assertNotNull($route, "Route {$routeName} is missing.");
            $this->assertContains($middleware, $route->gatherMiddleware());
        }
    }
}
