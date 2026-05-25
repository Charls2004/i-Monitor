<?php

namespace Tests\Feature;

use App\Models\Notification;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NotificationControllerTest extends TestCase
{
    use RefreshDatabase;
    private User $user;
    private User $otherUser;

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
    }

    public function test_user_can_view_their_notifications()
    {
        Notification::create([
            'user_id' => $this->user->id,
            'vehicle_id' => 1,
            'title' => 'Test Notification',
            'message' => 'This is a test',
            'is_read' => false,
        ]);

        $response = $this->actingAs($this->user)->get(route('notifications.index'));

        $response->assertStatus(200);
        $response->assertSee('Test Notification');
    }

    public function test_user_can_only_see_their_own_notifications()
    {
        Notification::create([
            'user_id' => $this->user->id,
            'vehicle_id' => 1,
            'title' => 'My Notification',
            'message' => 'This is mine',
            'is_read' => false,
        ]);

        Notification::create([
            'user_id' => $this->otherUser->id,
            'vehicle_id' => 2,
            'title' => 'Other Notification',
            'message' => 'This is theirs',
            'is_read' => false,
        ]);

        $response = $this->actingAs($this->user)->get(route('notifications.index'));

        $response->assertSee('My Notification');
        $response->assertDontSee('Other Notification');
    }

    public function test_user_can_mark_notification_as_read()
    {
        $notification = Notification::create([
            'user_id' => $this->user->id,
            'vehicle_id' => 1,
            'title' => 'Test Notification',
            'message' => 'Mark me as read',
            'is_read' => false,
        ]);

        $response = $this->actingAs($this->user)->post(route('notifications.read', $notification));

        $this->assertTrue($notification->fresh()->is_read);
        $response->assertStatus(302);
        $response->assertSessionHas('success');
    }

    public function test_user_cannot_mark_other_users_notification_as_read()
    {
        $notification = Notification::create([
            'user_id' => $this->otherUser->id,
            'vehicle_id' => 1,
            'title' => 'Other Notification',
            'message' => 'Not mine',
            'is_read' => false,
        ]);

        $response = $this->actingAs($this->user)->post(route('notifications.read', $notification));

        $response->assertStatus(403);
        $this->assertFalse($notification->fresh()->is_read);
    }

    public function test_unread_count_returns_correct_count()
    {
        Notification::create([
            'user_id' => $this->user->id,
            'vehicle_id' => 1,
            'title' => 'Unread 1',
            'message' => 'Test',
            'is_read' => false,
        ]);

        Notification::create([
            'user_id' => $this->user->id,
            'vehicle_id' => 2,
            'title' => 'Unread 2',
            'message' => 'Test',
            'is_read' => false,
        ]);

        Notification::create([
            'user_id' => $this->user->id,
            'vehicle_id' => 3,
            'title' => 'Read',
            'message' => 'Test',
            'is_read' => true,
        ]);

        $response = $this->actingAs($this->user)
            ->getJson(route('notifications.unread-count'));

        $response->assertJson(['count' => 2]);
    }

    public function test_notifications_are_sorted_by_unread_first()
    {
        Notification::create([
            'user_id' => $this->user->id,
            'vehicle_id' => 1,
            'title' => 'Read First',
            'message' => 'Test',
            'is_read' => true,
        ]);

        Notification::create([
            'user_id' => $this->user->id,
            'vehicle_id' => 2,
            'title' => 'Unread Last',
            'message' => 'Test',
            'is_read' => false,
        ]);

        $response = $this->actingAs($this->user)->get(route('notifications.index'));

        $content = $response->getContent();
        $unreadPos = strpos($content, 'Unread Last');
        $readPos = strpos($content, 'Read First');

        $this->assertLessThan($readPos, $unreadPos);
    }
}
