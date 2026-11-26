<?php

namespace Tests\Feature;

use App\Models\FuelWithdrawalSlip;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WithdrawalSlipDeclinedResubmissionTest extends TestCase
{
    use RefreshDatabase;

    public function test_department_head_resubmits_decline_with_same_row_and_number(): void
    {
        [$driver, $head, $slip] = $this->declinedSlip('department_head');
        $originalId = $slip->getKey();
        $originalNumber = $slip->slip_number;
        $originalCount = FuelWithdrawalSlip::count();

        $this->actingAs($head)
            ->putJson(route('fuel.withdrawal-slip.update', $slip), $this->payload($slip, [
                'purpose' => 'Corrected official travel',
                'slip_number' => '9999',
            ]))
            ->assertOk();

        $slip->refresh();
        $this->assertSame($originalId, $slip->getKey());
        $this->assertSame($originalNumber, $slip->slip_number);
        $this->assertSame($originalCount, FuelWithdrawalSlip::count());
        $this->assertSame('pending_staff', $slip->status);
        $this->assertNotNull($slip->dept_head_approved_at);
        $this->assertNotNull($slip->resubmitted_at);
        $this->assertSame(1, $slip->revision_count);
        $this->assertSame('Please correct the purpose.', $slip->feedback);
        $this->assertDatabaseHas('notifications', [
            'fuel_withdrawal_slip_id' => $slip->getKey(),
            'expiry_type' => 'fuel_edited',
        ]);
    }

    public function test_department_head_resubmission_goes_to_staff_and_records_approval(): void
    {
        [$driver, $head, $slip] = $this->declinedSlip('department_head');

        $this->actingAs($head)
            ->putJson(route('fuel.withdrawal-slip.update', $slip), $this->payload($slip, [
                'quantity' => 14,
            ]))
            ->assertOk();

        $slip->refresh();
        $this->assertSame('pending_staff', $slip->status);
        $this->assertSame($head->user_id, $slip->dept_head_id);
        $this->assertNotNull($slip->dept_head_approved_at);
        $this->assertNotNull($slip->resubmitted_at);
    }

    public function test_department_head_resubmits_staff_or_admin_decline_to_fuel_staff(): void
    {
        foreach (['fuel_staff', 'admin'] as $declinerRole) {
            [$driver, $head, $slip] = $this->declinedSlip($declinerRole);

            $this->actingAs($head)
                ->putJson(route('fuel.withdrawal-slip.update', $slip), $this->payload($slip, [
                    'purpose' => "Corrected after {$declinerRole} review",
                ]))
                ->assertOk();

            $this->assertSame('pending_staff', $slip->fresh()->status);
        }
    }

    public function test_department_head_resubmits_staff_or_admin_decline_straight_to_staff(): void
    {
        foreach (['fuel_staff', 'admin'] as $declinerRole) {
            [$driver, $head, $slip] = $this->declinedSlip($declinerRole);

            $this->actingAs($head)
                ->putJson(route('fuel.withdrawal-slip.update', $slip), $this->payload($slip, [
                    'purpose' => "Corrected by department head after {$declinerRole} review",
                ]))
                ->assertOk();

            $slip->refresh();
            $this->assertSame('pending_staff', $slip->status);
            $this->assertSame($head->user_id, $slip->dept_head_id);
            $this->assertNotNull($slip->dept_head_approved_at);
        }
    }

    public function test_department_head_can_edit_their_declined_request_for_a_driver_from_another_department(): void
    {
        $driver = $this->user('driver', 'HR');
        $head = $this->user('department_head', 'GSO');
        $otherHead = $this->user('department_head', 'HR');
        $slip = $this->slip($driver, $head, 'declined');
        $slip->update([
            'created_by' => $head->user_id,
            'created_by_role' => 'department_head',
            'driver_home_department_id' => $driver->department_id,
            'requesting_department_id' => $driver->department_id,
            'feedback' => 'Please correct the purpose.',
        ]);

        $this->actingAs($head)
            ->get(route('fuel.withdrawal-slip.index', ['ws_status' => 'declined']))
            ->assertOk()
            ->assertSee('aria-label="Edit and resubmit"', false);

        $this->actingAs($otherHead)
            ->putJson(route('fuel.withdrawal-slip.update', $slip), $this->payload($slip))
            ->assertForbidden();

        $this->actingAs($head)
            ->putJson(route('fuel.withdrawal-slip.update', $slip), $this->payload($slip, [
                'purpose' => 'Corrected purpose',
            ]))
            ->assertOk();

        $slip->refresh();
        $this->assertSame('pending_staff', $slip->status);
        $this->assertSame('Corrected purpose', $slip->purpose);
        $this->assertSame($head->user_id, $slip->dept_head_id);
    }

    public function test_staff_and_admin_cannot_edit_a_declined_slip(): void
    {
        foreach (['fuel_staff', 'admin'] as $role) {
            [$driver, $head, $slip] = $this->declinedSlip('department_head');
            $viewer = $this->user($role);

            $this->actingAs($viewer)
                ->putJson(route('fuel.withdrawal-slip.update', $slip), $this->payload($slip))
                ->assertForbidden();

            $this->assertSame('declined', $slip->fresh()->status);
        }
    }

    public function test_other_department_head_and_other_driver_cannot_resubmit(): void
    {
        [$driver, $head, $slip] = $this->declinedSlip('department_head');
        $otherHead = $this->user('department_head', 'Finance');
        $otherDriver = $this->user('driver', 'Engineering');

        $this->actingAs($otherHead)
            ->putJson(route('fuel.withdrawal-slip.update', $slip), $this->payload($slip))
            ->assertForbidden();

        $this->actingAs($otherDriver)
            ->putJson(route('fuel.withdrawal-slip.update', $slip), $this->payload($slip))
            ->assertForbidden();
    }

    public function test_non_declined_slip_cannot_use_the_resubmit_flow_and_second_submit_is_rejected(): void
    {
        [$driver, $head, $slip] = $this->declinedSlip('department_head');
        $payload = $this->payload($slip, ['purpose' => 'One correction']);

        $this->actingAs($head)
            ->putJson(route('fuel.withdrawal-slip.update', $slip), $payload)
            ->assertOk();

        $this->actingAs($head)
            ->putJson(route('fuel.withdrawal-slip.update', $slip), $payload)
            ->assertUnprocessable()
            ->assertJsonValidationErrors('status');

        $this->assertSame(1, $slip->fresh()->revision_count);

        $pending = $this->slip($driver, $head, 'pending_dept_head');
        $this->actingAs($head)
            ->putJson(route('fuel.withdrawal-slip.update', $pending), $this->payload($pending, [
                'resubmit_declined' => 1,
            ]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('status');
    }

    public function test_revised_row_and_previous_feedback_clear_after_review(): void
    {
        [$driver, $head, $slip] = $this->declinedSlip('department_head');

        $this->actingAs($head)
            ->putJson(route('fuel.withdrawal-slip.update', $slip), $this->payload($slip, [
                'purpose' => 'Corrected purpose',
            ]))
            ->assertOk();

        $this->actingAs($driver)
            ->get(route('fuel.withdrawal-slip.index'))
            ->assertOk()
            ->assertSee('class="ws-slip-row--revised"', false)
            ->assertSee('Revised')
            ->assertSee('Previous feedback: Please correct the purpose.');

        $staff = $this->user('fuel_staff');
        $this->actingAs($staff)
            ->patch(route('fuel.withdrawal-slip.approve', $slip))
            ->assertRedirect();

        $this->assertNull($slip->fresh()->resubmitted_at);
        $this->actingAs($driver)
            ->get(route('fuel.withdrawal-slip.index'))
            ->assertDontSee('class="ws-slip-row--revised"', false)
            ->assertDontSee('Previous feedback: Please correct the purpose.');
    }

    public function test_new_decline_replaces_feedback_and_restores_rose_state(): void
    {
        [$driver, $head, $slip] = $this->declinedSlip('fuel_staff');

        $this->actingAs($head)
            ->putJson(route('fuel.withdrawal-slip.update', $slip), $this->payload($slip, [
                'purpose' => 'Corrected by head',
            ]))
            ->assertOk();

        $staff = $this->user('fuel_staff');
        $this->actingAs($staff)
            ->patch(route('fuel.withdrawal-slip.decline', $slip), ['feedback' => 'Quantity is still incorrect.'])
            ->assertRedirect();

        $slip->refresh();
        $this->assertSame('declined', $slip->status);
        $this->assertSame('Quantity is still incorrect.', $slip->feedback);
        $this->assertSame($staff->user_id, $slip->declined_by);
        $this->assertSame('fuel_staff', $slip->declined_by_role);
        $this->assertNull($slip->resubmitted_at);

        $this->actingAs($driver)
            ->get(route('fuel.withdrawal-slip.index'))
            ->assertSee('class="ws-slip-row--declined"', false)
            ->assertSee('Feedback: Quantity is still incorrect.')
            ->assertDontSee('Previous feedback:');
    }

    private function declinedSlip(string $declinerRole): array
    {
        $driver = $this->user('driver', 'Engineering');
        $head = $this->user('department_head', 'Engineering');
        $decliner = $declinerRole === 'department_head' ? $head : $this->user($declinerRole);
        $slip = $this->slip($driver, $head, 'declined');
        $slip->update([
            'feedback' => 'Please correct the purpose.',
            'declined_by' => $decliner->user_id,
            'declined_by_role' => $declinerRole,
            'declined_at' => now(),
        ]);

        return [$driver, $head, $slip];
    }

    private function user(string $role, ?string $department = null): User
    {
        return User::factory()->create([
            'role' => $role,
            'department' => $department,
            'is_active' => true,
        ]);
    }

    private function slip(User $driver, User $head, string $status): FuelWithdrawalSlip
    {
        return FuelWithdrawalSlip::create([
            'slip_number' => fake()->unique()->numerify('####'),
            'date' => '2026-11-12',
            'charged_to' => 'M.O',
            'driver_name' => $driver->name,
            'plate_number' => 'ABC-1234',
            'issued_by' => $driver->name,
            'quantity' => 10,
            'unit' => 'LITERS',
            'particulars' => 'XCS',
            'purpose' => 'Official travel',
            'passenger_name' => 'Authorized Passenger',
            'destinations' => 'Municipal Hall',
            'user_id' => $driver->user_id,
            'dept_head_id' => $head->user_id,
            'created_by' => $driver->user_id,
            'created_by_role' => 'driver',
            'status' => $status,
        ]);
    }

    private function payload(FuelWithdrawalSlip $slip, array $overrides = []): array
    {
        return array_merge([
            'slip_number' => $slip->slip_number,
            'date' => $slip->date->toDateString(),
            'charged_to' => $slip->charged_to,
            'driver_id' => $slip->user_id,
            'driver_name' => $slip->driver_name,
            'plate_number' => $slip->plate_number,
            'approved_by' => $slip->approved_by,
            'quantity' => $slip->quantity,
            'unit' => $slip->unit,
            'particulars' => $slip->particulars,
            'purpose' => $slip->purpose,
            'passenger_name' => $slip->passenger_name,
            'destinations' => $slip->destinations,
            'department_head_id' => $slip->dept_head_id,
            'resubmit_declined' => 1,
        ], $overrides);
    }
}
