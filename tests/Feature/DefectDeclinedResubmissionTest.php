<?php

namespace Tests\Feature;

use App\Models\DefectReport;
use App\Models\DriverVehicleAssignment;
use App\Models\Maintenance;
use App\Models\Notification;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DefectDeclinedResubmissionTest extends TestCase
{
    use RefreshDatabase;

    public function test_decline_requires_trimmed_feedback_and_saves_audit_metadata(): void
    {
        [$driver, $head, $defect] = $this->defect('pending_approval');

        $this->actingAs($head)
            ->deleteJson(route('department-head.defects.decline', $defect), ['feedback' => '    '])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('feedback');

        $this->actingAs($head)
            ->deleteJson(route('department-head.defects.decline', $defect), ['feedback' => '  Add clearer repair details.  '])
            ->assertOk();

        $defect->refresh();
        $this->assertSame('rejected', $defect->status);
        $this->assertSame('Add clearer repair details.', $defect->feedback);
        $this->assertSame($head->user_id, $defect->declined_by);
        $this->assertSame('department_head', $defect->declined_by_role);
        $this->assertNotNull($defect->declined_at);
        $this->assertSame(1, Notification::where('user_id', $driver->user_id)->where('expiry_type', 'defect_declined')->count());
        $this->assertSame(0, Notification::where('user_id', $head->user_id)->where('expiry_type', 'defect_declined')->count());
    }

    public function test_staff_decline_notifies_driver_and_department_head_and_leaves_staff_queue(): void
    {
        [$driver, $head, $defect] = $this->defect('awaiting_signature');
        $staff = User::factory()->create(['role' => 'staff2', 'is_active' => true]);

        $this->actingAs($staff)
            ->patchJson(route('defects.staff-decline', $defect), ['feedback' => 'Signed details need correction.'])
            ->assertOk();

        $this->assertSame(1, Notification::where('user_id', $driver->user_id)->where('expiry_type', 'defect_declined')->count());
        $this->assertSame(1, Notification::where('user_id', $head->user_id)->where('expiry_type', 'defect_declined')->count());
        $this->assertSame(0, Notification::where('user_id', $staff->user_id)->where('expiry_type', 'defect_declined')->count());
        $this->actingAs($staff)->get(route('maintenance.defect-requests'))
            ->assertOk()
            ->assertSee('0 ACTIVE')
            ->assertSee('Declined History')
            ->assertSee($driver->name.' - Engineering')
            ->assertSee($defect->ref_number);
    }

    public function test_driver_resubmits_same_row_and_mrf_to_department_head_stage_only_once(): void
    {
        [$driver, $head, $defect] = $this->declinedDefect('department_head');
        $count = DefectReport::count();
        $reference = $defect->ref_number;
        $payload = $this->payload($defect, ['description' => 'Corrected steering defect.']);

        $this->actingAs($driver)->putJson(route('driver.defects.update', $defect), $payload)->assertOk();

        $defect->refresh();
        $this->assertSame('pending_approval', $defect->status);
        $this->assertSame($reference, $defect->ref_number);
        $this->assertSame($count, DefectReport::count());
        $this->assertSame(1, $defect->revision_count);
        $this->assertNotNull($defect->resubmitted_at);
        $this->assertNull($defect->approved_by);

        $this->actingAs($driver)->putJson(route('driver.defects.update', $defect), $payload)
            ->assertUnprocessable()
            ->assertJsonValidationErrors('status');
        $this->assertSame(1, $defect->fresh()->revision_count);
    }

    public function test_department_head_resubmission_is_approval_and_notifies_staff(): void
    {
        [$driver, $head, $defect] = $this->declinedDefect('staff2');
        $staff = User::factory()->create(['role' => 'staff2', 'is_active' => true]);
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);

        $this->actingAs($head)
            ->putJson(route('driver.defects.update', $defect), $this->payload($defect))
            ->assertOk();

        $defect->refresh();
        $this->assertSame('awaiting_signature', $defect->status);
        $this->assertSame($head->user_id, $defect->approved_by);
        $this->assertNotNull($defect->dept_head_approved_at);
        $this->assertSame(1, Notification::where('user_id', $staff->user_id)->where('expiry_type', 'defect_ready_for_staff')->count());
        $this->assertSame(1, Notification::where('user_id', $admin->user_id)->where('expiry_type', 'defect_ready_for_staff')->count());
    }

    public function test_staff_admin_other_department_head_and_other_driver_cannot_resubmit(): void
    {
        [$driver, $head, $defect] = $this->declinedDefect('staff2');
        $payload = $this->payload($defect);
        $users = [
            User::factory()->create(['role' => 'staff2']),
            User::factory()->create(['role' => 'admin']),
            User::factory()->create(['role' => 'department_head', 'department' => 'Finance']),
            User::factory()->create(['role' => 'driver', 'department' => 'Engineering']),
        ];

        foreach ($users as $user) {
            $this->actingAs($user)->putJson(route('driver.defects.update', $defect), $payload)->assertForbidden();
        }

        foreach (['staff2', 'admin'] as $role) {
            $user = User::factory()->create(['role' => $role]);
            $this->actingAs($user)->putJson(route('defects.admin-update', $defect), [
                'vehicle_id' => $defect->vehicle_id,
                'defect_date' => '2026-11-10',
                'severity' => 'moderate',
                'description' => 'Manual declined edit.',
            ])->assertForbidden();
        }

        $this->assertSame('rejected', $defect->fresh()->status);
    }

    public function test_non_declined_processed_request_cannot_use_resubmit_flow(): void
    {
        [$driver, $head, $defect] = $this->defect('awaiting_signature');

        $this->actingAs($driver)
            ->putJson(route('driver.defects.update', $defect), $this->payload($defect))
            ->assertForbidden();
    }

    public function test_department_head_can_edit_until_staff_approves_request(): void
    {
        [, $head, $defect] = $this->defect('awaiting_signature');

        $this->actingAs($head)
            ->putJson(route('driver.defects.update', $defect), $this->payload($defect, [
                'description' => 'Corrected by department head before staff approval.',
                'resubmit_declined' => 0,
            ]))
            ->assertOk();

        $this->assertSame('awaiting_signature', $defect->fresh()->status);
        $this->assertSame('Corrected by department head before staff approval.', $defect->fresh()->description);

        $defect->update(['status' => 'maintenance_created']);

        $this->actingAs($head)
            ->putJson(route('driver.defects.update', $defect), $this->payload($defect, [
                'resubmit_declined' => 0,
            ]))
            ->assertForbidden();
    }

    public function test_declined_and_revised_table_states_and_filter_are_visible(): void
    {
        [$driver, $head, $declined] = $this->declinedDefect('department_head');
        [, , $revised] = $this->defect('pending_approval', $driver, $head);
        $revised->update([
            'feedback' => 'Previous reason.',
            'resubmitted_at' => now(),
            'revision_count' => 1,
        ]);

        $page = $this->actingAs($driver)->get(route('driver.defects.index'));
        $page->assertOk()
            ->assertSee('defect-row--declined', false)
            ->assertSee('Declined')
            ->assertSee('Feedback: '.$declined->feedback)
            ->assertSee('defect-row--revised', false)
            ->assertSee('Revised')
            ->assertSee('Previous feedback: Previous reason.')
            ->assertSee('Save and resubmit');

        $this->get(route('driver.defects.index', ['filter' => 'declined']))
            ->assertSee($declined->ref_number)
            ->assertDontSee($revised->ref_number);
    }

    public function test_resubmitted_request_can_be_confirmed_and_creates_one_maintenance(): void
    {
        [$driver, $head, $defect] = $this->declinedDefect('staff2');
        $staff = User::factory()->create(['role' => 'staff2']);

        $this->actingAs($head)->putJson(route('driver.defects.update', $defect), $this->payload($defect))->assertOk();
        $this->actingAs($staff)->patch(route('defects.confirm-signed', $defect))->assertSessionHas('success');
        $this->actingAs($staff)->patchJson(route('defects.confirm-signed', $defect))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('status');

        $this->assertSame(1, Maintenance::where('defect_report_id', $defect->defect_report_id)->count());
        $this->assertSame('maintenance_created', $defect->fresh()->status);
        $this->assertNull($defect->fresh()->resubmitted_at);
    }

    private function declinedDefect(string $declinerRole): array
    {
        [$driver, $head, $defect] = $this->defect('rejected');
        $decliner = $declinerRole === 'department_head'
            ? $head
            : User::factory()->create(['role' => $declinerRole]);
        $defect->update([
            'feedback' => 'Please correct the submitted details.',
            'declined_by' => $decliner->user_id,
            'declined_by_role' => $declinerRole,
            'declined_at' => now(),
        ]);

        return [$driver, $head, $defect];
    }

    private function defect(string $status, ?User $driver = null, ?User $head = null): array
    {
        $driver ??= User::factory()->create(['role' => 'driver', 'department' => 'Engineering', 'is_active' => true]);
        $head ??= User::factory()->create(['role' => 'department_head', 'department' => 'Engineering', 'is_active' => true]);
        $vehicle = Vehicle::factory()->create(['department' => 'Engineering']);
        DriverVehicleAssignment::create(['user_id' => $driver->user_id, 'vehicle_id' => $vehicle->vehicle_id]);
        $defect = DefectReport::create([
            'vehicle_id' => $vehicle->vehicle_id,
            'reported_by' => $driver->user_id,
            'created_by' => $driver->user_id,
            'created_by_role' => 'driver',
            'department' => 'Engineering',
            'description' => 'Steering defect.',
            'severity' => 'moderate',
            'defect_date' => '2026-11-10',
            'status' => $status,
        ]);
        $defect->items()->create([
            'quantity' => 1,
            'unit' => 'pc',
            'particulars' => 'Steering part',
            'estimated_cost' => 100,
            'remarks' => 'Replace',
        ]);

        return [$driver, $head, $defect];
    }

    private function payload(DefectReport $defect, array $overrides = []): array
    {
        return array_replace_recursive([
            'vehicle_id' => $defect->vehicle_id,
            'defect_date' => '2026-11-10',
            'severity' => 'moderate',
            'description' => 'Corrected defect details.',
            'additional_notes' => 'Rechecked by driver.',
            'items' => [[
                'quantity' => 1,
                'unit' => 'pc',
                'particulars' => 'Steering part',
                'estimated_cost' => 100,
                'remarks' => 'Replace',
            ]],
            'resubmit_declined' => 1,
        ], $overrides);
    }
}
