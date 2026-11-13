<?php

namespace Tests\Feature;

use App\Models\FuelWithdrawalSlip;
use App\Models\Notification;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WithdrawalSlipDepartmentHeadTest extends TestCase
{
    use RefreshDatabase;

    public function test_edit_modal_receives_the_saved_head_and_department_options(): void
    {
        $fuelStaff = $this->user('fuel_staff');
        $driver = $this->user('driver', 'Engineering');
        $head = $this->user('department_head', 'Engineering', 'HEAD ONE');
        $slip = $this->slip($driver, $head, $driver, 'driver');

        $this->actingAs($fuelStaff)
            ->get(route('fuel.withdrawal-slip.index'))
            ->assertOk()
            ->assertSee('data-dept_head_id="'.$head->user_id.'"', false)
            ->assertSee('data-owner_department="Engineering"', false)
            ->assertSee('data-created_by_role="driver"', false)
            ->assertSee('HEAD ONE');
    }

    public function test_driver_created_slip_ignores_a_submitted_department_head_change(): void
    {
        $admin = $this->user('admin');
        $driver = $this->user('driver', 'Engineering');
        $savedHead = $this->user('department_head', 'Engineering', 'HEAD ONE');
        $otherHead = $this->user('department_head', 'Engineering', 'HEAD TWO');
        $slip = $this->slip($driver, $savedHead, $driver, 'driver');

        $this->actingAs($admin)
            ->putJson(route('fuel.withdrawal-slip.update', $slip), $this->payload($slip, [
                'department_head_id' => $otherHead->user_id,
            ]))
            ->assertOk();

        $this->assertSame($savedHead->user_id, $slip->fresh()->dept_head_id);
    }

    public function test_department_head_created_slip_is_locked(): void
    {
        $admin = $this->user('admin');
        $driver = $this->user('driver', 'Engineering');
        $creator = $this->user('department_head', 'Engineering', 'CREATOR HEAD');
        $otherHead = $this->user('department_head', 'Engineering', 'OTHER HEAD');
        $slip = $this->slip($driver, $creator, $creator, 'department_head');

        $this->actingAs($admin)
            ->putJson(route('fuel.withdrawal-slip.update', $slip), $this->payload($slip, [
                'department_head_id' => $otherHead->user_id,
            ]))
            ->assertOk();

        $this->assertSame($creator->user_id, $slip->fresh()->dept_head_id);
    }

    public function test_staff_or_admin_created_slip_head_can_be_changed_by_staff_or_admin(): void
    {
        foreach (['fuel_staff', 'admin'] as $viewerRole) {
            $viewer = $this->user($viewerRole);
            $driver = $this->user('driver', 'Engineering');
            $firstHead = $this->user('department_head', 'Engineering');
            $secondHead = $this->user('department_head', 'Engineering');
            $creator = $this->user('fuel_staff');
            $slip = $this->slip($driver, $firstHead, $creator, 'fuel_staff');

            $this->actingAs($viewer)
                ->putJson(route('fuel.withdrawal-slip.update', $slip), $this->payload($slip, [
                    'department_head_id' => $secondHead->user_id,
                ]))
                ->assertOk();

            $this->assertSame($secondHead->user_id, $slip->fresh()->dept_head_id);
            $notification = Notification::where('fuel_withdrawal_slip_id', $slip->fuel_withdrawal_slip_id)
                ->where('expiry_type', 'fuel_edited')
                ->firstOrFail();
            $this->assertContains([
                'label' => 'Department head',
                'old' => $firstHead->name,
                'new' => $secondHead->name,
            ], $notification->data['changes']);
        }
    }

    public function test_head_from_another_department_is_rejected(): void
    {
        $admin = $this->user('admin');
        $driver = $this->user('driver', 'Engineering');
        $engineeringHead = $this->user('department_head', 'Engineering');
        $financeHead = $this->user('department_head', 'Finance');
        $slip = $this->slip($driver, $engineeringHead, $admin, 'admin');

        $this->actingAs($admin)
            ->putJson(route('fuel.withdrawal-slip.update', $slip), $this->payload($slip, [
                'department_head_id' => $financeHead->user_id,
            ]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('department_head_id');

        $this->assertSame($engineeringHead->user_id, $slip->fresh()->dept_head_id);
    }

    public function test_driver_and_department_head_cannot_manually_change_an_editable_slips_head(): void
    {
        $admin = $this->user('admin');
        $driver = $this->user('driver', 'Engineering');
        $firstHead = $this->user('department_head', 'Engineering');
        $secondHead = $this->user('department_head', 'Engineering');
        $slip = $this->slip($driver, $firstHead, $admin, 'admin');

        $this->actingAs($driver)
            ->putJson(route('fuel.withdrawal-slip.update', $slip), $this->payload($slip, [
                'department_head_id' => $secondHead->user_id,
            ]))
            ->assertOk();
        $this->assertSame($firstHead->user_id, $slip->fresh()->dept_head_id);

        $this->actingAs($firstHead)
            ->putJson(route('fuel.withdrawal-slip.update', $slip), $this->payload($slip, [
                'department_head_id' => $secondHead->user_id,
            ]))
            ->assertOk();
        $this->assertSame($firstHead->user_id, $slip->fresh()->dept_head_id);
    }

    public function test_old_slip_without_creator_metadata_is_locked(): void
    {
        $admin = $this->user('admin');
        $driver = $this->user('driver', 'Engineering');
        $firstHead = $this->user('department_head', 'Engineering');
        $secondHead = $this->user('department_head', 'Engineering');
        $slip = $this->slip($driver, $firstHead, null, null);

        $this->actingAs($admin)
            ->putJson(route('fuel.withdrawal-slip.update', $slip), $this->payload($slip, [
                'department_head_id' => $secondHead->user_id,
            ]))
            ->assertOk();

        $this->assertSame($firstHead->user_id, $slip->fresh()->dept_head_id);
    }

    public function test_driver_create_auto_assigns_first_active_head_and_records_creator(): void
    {
        $driver = $this->user('driver', 'Engineering');
        $firstHead = $this->user('department_head', 'Engineering', 'ALPHA HEAD');
        $this->user('department_head', 'Engineering', 'ZULU HEAD');

        $this->actingAs($driver)
            ->post(route('fuel.withdrawal-slip.store'), $this->createPayload([
                'department_head_id' => null,
                'driver_name' => $driver->name,
            ]))
            ->assertRedirect(route('fuel.withdrawal-slip.index'));

        $slip = FuelWithdrawalSlip::latest('fuel_withdrawal_slip_id')->firstOrFail();
        $this->assertSame($firstHead->user_id, $slip->dept_head_id);
        $this->assertSame($driver->user_id, $slip->created_by);
        $this->assertSame('driver', $slip->created_by_role);
    }

    public function test_department_without_an_eligible_head_routes_to_admin_fallback(): void
    {
        $admin = $this->user('admin');
        $driver = $this->user('driver', 'No Head Department');

        $this->actingAs($driver)
            ->postJson(route('fuel.withdrawal-slip.store'), $this->createPayload([
                'driver_name' => $driver->name,
            ]))
            ->assertRedirect(route('fuel.withdrawal-slip.index'));

        $slip = FuelWithdrawalSlip::firstOrFail();
        $this->assertTrue($slip->admin_fallback);
        $this->assertSame('pending_dept_head', $slip->status);
        $this->assertDatabaseHas('notifications', [
            'user_id' => $admin->user_id,
            'fuel_withdrawal_slip_id' => $slip->getKey(),
        ]);
    }

    private function user(string $role, ?string $department = null, ?string $name = null): User
    {
        return User::factory()->create([
            'role' => $role,
            'department' => $department,
            'name' => $name ?? fake()->unique()->name(),
            'is_active' => true,
        ]);
    }

    private function slip(User $driver, User $head, ?User $creator, ?string $creatorRole): FuelWithdrawalSlip
    {
        return FuelWithdrawalSlip::create([
            'slip_number' => fake()->unique()->numerify('####'),
            'date' => '2026-11-12',
            'charged_to' => 'M.O',
            'driver_name' => $driver->name,
            'plate_number' => 'ABC-1234',
            'issued_by' => $creator?->name ?? 'Legacy User',
            'quantity' => 10,
            'unit' => 'LITERS',
            'particulars' => 'XCS',
            'purpose' => 'Official travel',
            'user_id' => $driver->user_id,
            'dept_head_id' => $head->user_id,
            'created_by' => $creator?->user_id,
            'created_by_role' => $creatorRole,
            'status' => 'pending_dept_head',
        ]);
    }

    /** @param array<string, mixed> $overrides */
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
            'department_head_id' => $slip->dept_head_id,
        ], $overrides);
    }

    /** @param array<string, mixed> $overrides */
    private function createPayload(array $overrides = []): array
    {
        return array_merge([
            'slip_number' => '0099',
            'date' => '2026-11-12',
            'charged_to' => 'M.O',
            'driver_name' => 'Driver',
            'plate_number' => 'ABC-1234',
            'quantity' => 10,
            'unit' => 'LITERS',
            'particulars' => 'XCS',
            'purpose' => 'Official travel',
        ], $overrides);
    }
}
