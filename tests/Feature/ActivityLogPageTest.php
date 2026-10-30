<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ActivityLogPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_admin_can_open_the_activity_log_page(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $staff = User::factory()->create(['role' => 'staff2']);

        $this->actingAs($admin)
            ->get(route('activity-logs.index'))
            ->assertOk()
            ->assertSee('Activity Logs');

        $this->actingAs($staff)
            ->get(route('activity-logs.index'))
            ->assertForbidden();
    }

    public function test_admin_can_search_and_filter_activity_logs_by_date(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'name' => 'System Administrator']);

        $matching = ActivityLog::create([
            'user_id' => $admin->user_id,
            'action' => 'vehicle_update',
            'description' => 'Vehicle ABC-123 updated.',
        ]);
        $matching->forceFill(['created_at' => '2026-10-15 09:00:00'])->save();

        $outsideRange = ActivityLog::create([
            'user_id' => $admin->user_id,
            'action' => 'vehicle_update',
            'description' => 'Vehicle XYZ-999 updated.',
        ]);
        $outsideRange->forceFill(['created_at' => '2026-09-15 09:00:00'])->save();

        $this->actingAs($admin)
            ->get(route('activity-logs.index', [
                'search' => 'ABC-123',
                'date_from' => '2026-10-01',
                'date_to' => '2026-10-31',
            ]))
            ->assertOk()
            ->assertSee('Vehicle ABC-123 updated.')
            ->assertDontSee('Vehicle XYZ-999 updated.');
    }

    public function test_ajax_search_returns_only_the_replaceable_results_section(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        ActivityLog::create([
            'user_id' => $admin->user_id,
            'action' => 'vehicle_update',
            'description' => 'Vehicle AJAX-123 updated.',
        ]);

        $this->actingAs($admin)
            ->withHeader('X-Requested-With', 'XMLHttpRequest')
            ->get(route('activity-logs.index', [
                'search' => 'AJAX-123',
                'date_from' => '',
                'date_to' => '',
            ]))
            ->assertOk()
            ->assertSee('Vehicle AJAX-123 updated.')
            ->assertSee('Recorded Activity')
            ->assertDontSee('<html', false)
            ->assertDontSee('activityLogFilterForm');
    }
}
