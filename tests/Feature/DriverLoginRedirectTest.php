<?php

namespace Tests\Feature;

use App\Models\Notification;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DriverLoginRedirectTest extends TestCase
{
    use RefreshDatabase;

    public function test_driver_without_unread_notifications_is_redirected_to_dashboard(): void
    {
        $driver = User::factory()->create([
            'role' => 'driver',
            'password' => 'password123',
            'is_active' => true,
        ]);

        $this->post(route('login.attempt'), [
            'email' => $driver->email,
            'password' => 'password123',
        ])->assertRedirect(route('fuel.dashboard'));
    }

    public function test_driver_with_unread_notification_is_redirected_to_notifications(): void
    {
        $driver = User::factory()->create([
            'role' => 'driver',
            'password' => 'password123',
            'is_active' => true,
        ]);

        Notification::create([
            'user_id' => $driver->user_id,
            'title' => 'Driver alert',
            'message' => 'You have a new notification.',
            'is_read' => false,
            'sent_at' => now(),
        ]);

        $this->post(route('login.attempt'), [
            'email' => $driver->email,
            'password' => 'password123',
        ])->assertRedirect(route('notifications.index'));
    }
}
