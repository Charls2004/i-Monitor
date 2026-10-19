<?php

namespace Tests\Feature;

use App\Models\Notification;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MaintenanceStaffLoginRedirectTest extends TestCase
{
    use RefreshDatabase;

    public function test_maintenance_staff_is_redirected_to_dashboard_even_with_an_unread_notification(): void
    {
        $maintenanceStaff = User::factory()->create([
            'role' => 'staff2',
            'is_active' => true,
            'must_change_password' => false,
        ]);

        Notification::create([
            'user_id' => $maintenanceStaff->user_id,
            'title' => 'Pending maintenance request',
            'message' => 'A maintenance request requires attention.',
            'is_read' => false,
            'sent_at' => now(),
        ]);

        $response = $this->post(route('login.attempt'), [
            'email' => $maintenanceStaff->email,
            'password' => 'password',
        ]);

        $response->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($maintenanceStaff);
    }
}
