<?php

namespace Tests\Feature;

use App\Models\Notification;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NotificationControllerTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private User $otherUser;

    private Vehicle $vehicle1;

    private Vehicle $vehicle2;

    private Vehicle $vehicle3;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::create([
            'name' => 'Test User',
            'email' => 'test@test.com',
            'password' => bcrypt('password'),
            'role' => 'staff1',
        ]);

        $this->otherUser = User::create([
            'name' => 'Other User',
            'email' => 'other@test.com',
            'password' => bcrypt('password'),
            'role' => 'admin',
        ]);

        $this->vehicle1 = Vehicle::create([
            'plate_number' => 'ABC-1111',
            'vehicle_type' => 'four_wheels',
            'classification_model' => 'SUV',
            'assigned_to' => 'GSO Carmen',
        ]);

        $this->vehicle2 = Vehicle::create([
            'plate_number' => 'ABC-2222',
            'vehicle_type' => 'four_wheels',
            'classification_model' => 'SUV',
            'assigned_to' => 'GSO Carmen',
        ]);

        $this->vehicle3 = Vehicle::create([
            'plate_number' => 'ABC-3333',
            'vehicle_type' => 'four_wheels',
            'classification_model' => 'SUV',
            'assigned_to' => 'GSO Carmen',
        ]);
    }

    public function test_user_can_view_their_notifications(): void
    {
        Notification::create([
            'user_id' => $this->user->user_id,
            'vehicle_id' => $this->vehicle1->vehicle_id,
            'title' => 'Test Notification',
            'message' => 'This is a test',
            'expiry_type' => 'unserviceable',
            'is_read' => false,
        ]);

        $response = $this->actingAs($this->user)->get(route('notifications.index'));

        $response->assertStatus(200);
        $response->assertSee('Test Notification');
    }

    public function test_user_can_only_see_their_own_notifications(): void
    {
        Notification::create([
            'user_id' => $this->user->user_id,
            'vehicle_id' => $this->vehicle1->vehicle_id,
            'title' => 'My Notification',
            'message' => 'This is mine',
            'expiry_type' => 'unserviceable',
            'is_read' => false,
        ]);

        Notification::create([
            'user_id' => $this->otherUser->user_id,
            'vehicle_id' => $this->vehicle2->vehicle_id,
            'title' => 'Other Notification',
            'message' => 'This is theirs',
            'expiry_type' => 'unserviceable',
            'is_read' => false,
        ]);

        $response = $this->actingAs($this->user)->get(route('notifications.index'));

        $response->assertSee('My Notification');
        $response->assertDontSee('Other Notification');
    }

    public function test_user_can_mark_notification_as_read(): void
    {
        $notification = Notification::create([
            'user_id' => $this->user->user_id,
            'vehicle_id' => $this->vehicle1->vehicle_id,
            'title' => 'Test Notification',
            'message' => 'Mark me as read',
            'expiry_type' => 'unserviceable',
            'is_read' => false,
        ]);

        $response = $this->actingAs($this->user)->post(route('notifications.read', $notification));

        $this->assertTrue($notification->fresh()->is_read);
        $response->assertStatus(302);
        $response->assertSessionHas('success');
    }

    public function test_user_cannot_mark_other_users_notification_as_read(): void
    {
        $notification = Notification::create([
            'user_id' => $this->otherUser->user_id,
            'vehicle_id' => $this->vehicle1->vehicle_id,
            'title' => 'Other Notification',
            'message' => 'Not mine',
            'expiry_type' => 'unserviceable',
            'is_read' => false,
        ]);

        $response = $this->actingAs($this->user)->post(route('notifications.read', $notification));

        $response->assertStatus(403);
        $this->assertFalse($notification->fresh()->is_read);
    }

    public function test_unread_count_returns_correct_count(): void
    {
        Notification::create([
            'user_id' => $this->user->user_id,
            'vehicle_id' => $this->vehicle1->vehicle_id,
            'title' => 'Unread 1',
            'message' => 'Test',
            'is_read' => false,
        ]);

        Notification::create([
            'user_id' => $this->user->user_id,
            'vehicle_id' => $this->vehicle2->vehicle_id,
            'title' => 'Unread 2',
            'message' => 'Test',
            'is_read' => false,
        ]);

        Notification::create([
            'user_id' => $this->user->user_id,
            'vehicle_id' => $this->vehicle3->vehicle_id,
            'title' => 'Read',
            'message' => 'Test',
            'is_read' => true,
        ]);

        $response = $this->actingAs($this->user)
            ->getJson(route('notifications.unread-count'));

        $response->assertJson(['count' => 2]);
    }

    public function test_read_notifications_are_not_displayed_in_index(): void
    {
        Notification::create([
            'user_id' => $this->user->user_id,
            'vehicle_id' => $this->vehicle1->vehicle_id,
            'title' => 'Read Notification',
            'message' => 'Test',
            'expiry_type' => 'unserviceable',
            'is_read' => true,
        ]);

        Notification::create([
            'user_id' => $this->user->user_id,
            'vehicle_id' => $this->vehicle2->vehicle_id,
            'title' => 'Unread Notification',
            'message' => 'Test',
            'expiry_type' => 'unserviceable',
            'is_read' => false,
        ]);

        $response = $this->actingAs($this->user)->get(route('notifications.index'));

        $response->assertSee('Unread Notification');
        $response->assertDontSee('Read Notification');
    }
}
