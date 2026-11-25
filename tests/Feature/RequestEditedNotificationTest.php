<?php

namespace Tests\Feature;

use App\Models\DefectReport;
use App\Models\FuelWithdrawalSlip;
use App\Models\Notification;
use App\Models\User;
use App\Models\Vehicle;
use App\Services\RequestEditedNotificationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use RuntimeException;
use Tests\TestCase;

class RequestEditedNotificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_staff_edit_notifies_driver_and_heads_in_the_requests_department_only(): void
    {
        $staff = User::factory()->create(['role' => 'staff2', 'name' => 'REA MENDEZ']);
        $driver = User::factory()->create(['role' => 'driver', 'department' => 'Engineering']);
        $head = User::factory()->create(['role' => 'department_head', 'department' => 'Engineering']);
        $otherHead = User::factory()->create(['role' => 'department_head', 'department' => 'Finance']);
        $defect = $this->defect($driver, 'awaiting_signature');

        $this->actingAs($staff)
            ->put(route('defects.staff-update', $defect), $this->staffPayload($defect, [
                'severity' => 'critical',
                'description' => 'Brake pedal reaches the floor',
            ]))
            ->assertRedirect(route('maintenance.defect-requests'));

        $driverNotification = Notification::where('user_id', $driver->user_id)
            ->where('expiry_type', 'defect_edited')
            ->firstOrFail();

        $this->assertDatabaseHas('notifications', [
            'user_id' => $head->user_id,
            'expiry_type' => 'defect_edited',
            'defect_report_id' => $defect->defect_report_id,
        ]);
        $this->assertDatabaseMissing('notifications', [
            'user_id' => $otherHead->user_id,
            'expiry_type' => 'defect_edited',
        ]);
        $this->assertSame('REA MENDEZ', $driverNotification->data['editor_name']);
        $this->assertSame('Maintenance Staff', $driverNotification->data['editor_role']);
        $this->assertSame($defect->ref_number, $driverNotification->data['reference']);
        $this->assertContains([
            'label' => 'Severity',
            'old' => 'moderate',
            'new' => 'critical',
        ], $driverNotification->data['changes']);
        $this->assertContains([
            'label' => 'Description',
            'old' => 'Original defect',
            'new' => 'Brake pedal reaches the floor',
        ], $driverNotification->data['changes']);
    }

    public function test_department_head_edit_notifies_driver_but_not_the_editor(): void
    {
        $driver = User::factory()->create(['role' => 'driver', 'department' => 'Engineering']);
        $head = User::factory()->create(['role' => 'department_head', 'department' => 'Engineering']);
        $defect = $this->defect($driver, 'pending_approval');
        $defect->items()->create([
            'quantity' => 1,
            'unit' => 'piece',
            'particulars' => 'Brake pad',
            'estimated_cost' => 500,
            'remarks' => 'Worn',
        ]);

        $this->actingAs($head)
            ->putJson(route('driver.defects.update', $defect), $this->driverPayload($defect, [
                'additional_notes' => 'Inspect both front wheels',
            ]))
            ->assertOk();

        $this->assertDatabaseHas('notifications', [
            'user_id' => $driver->user_id,
            'expiry_type' => 'defect_edited',
        ]);
        $this->assertDatabaseMissing('notifications', [
            'user_id' => $head->user_id,
            'expiry_type' => 'defect_edited',
        ]);
    }

    public function test_edit_with_no_detail_changes_sends_no_notification(): void
    {
        $staff = User::factory()->create(['role' => 'staff2']);
        $driver = User::factory()->create(['role' => 'driver', 'department' => 'Engineering']);
        $defect = $this->defect($driver, 'awaiting_signature');

        $this->actingAs($staff)
            ->put(route('defects.staff-update', $defect), $this->staffPayload($defect))
            ->assertRedirect();

        $this->assertDatabaseMissing('notifications', ['expiry_type' => 'defect_edited']);
    }

    public function test_failed_edit_rolls_back_the_request_and_notification(): void
    {
        $staff = User::factory()->create(['role' => 'staff2']);
        $driver = User::factory()->create(['role' => 'driver', 'department' => 'Engineering']);
        $defect = $this->defect($driver, 'awaiting_signature');

        $this->app->instance(RequestEditedNotificationService::class, new class extends RequestEditedNotificationService
        {
            public function notifyDefect(DefectReport $defect, User $editor, array $original, ?array $oldItems = null, ?array $newItems = null): void
            {
                throw new RuntimeException('Simulated notification failure');
            }
        });

        $this->withoutExceptionHandling();

        try {
            $this->actingAs($staff)->put(route('defects.staff-update', $defect), $this->staffPayload($defect, [
                'description' => 'Must roll back',
            ]));
            $this->fail('The simulated failure was not thrown.');
        } catch (RuntimeException $exception) {
            $this->assertSame('Simulated notification failure', $exception->getMessage());
        }

        $this->assertSame('Original defect', $defect->fresh()->description);
        $this->assertDatabaseMissing('notifications', ['expiry_type' => 'defect_edited']);
    }

    public function test_status_only_transition_does_not_send_edited_notification(): void
    {
        $staff = User::factory()->create(['role' => 'staff2']);
        $driver = User::factory()->create(['role' => 'driver', 'department' => 'Engineering']);
        $defect = $this->defect($driver, 'awaiting_signature');

        $this->actingAs($staff)
            ->patch(route('defects.confirm-signed', $defect))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('notifications', ['expiry_type' => 'defect_edited']);
        $this->assertDatabaseHas('notifications', [
            'user_id' => $driver->user_id,
            'title' => 'Maintenance Started',
        ]);
    }

    public function test_fuel_detail_edit_uses_structured_notification_data(): void
    {
        $driver = User::factory()->create(['role' => 'driver', 'department' => 'Engineering']);
        $head = User::factory()->create(['role' => 'department_head', 'department' => 'Engineering']);
        $slip = FuelWithdrawalSlip::create([
            'slip_number' => '0042',
            'date' => '2026-11-10',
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
            'status' => 'pending_dept_head',
        ]);

        $this->actingAs($head)
            ->put(route('fuel.withdrawal-slip.update', $slip), [
                'slip_number' => '0042',
                'date' => '2026-11-10',
                'charged_to' => 'M.O',
                'driver_name' => $driver->name,
                'plate_number' => 'ABC-1234',
                'approved_by' => null,
                'quantity' => 15,
                'unit' => 'LITERS',
                'particulars' => 'XCS',
                'purpose' => 'Official travel',
                'passenger_name' => 'Authorized Passenger',
                'destinations' => 'Municipal Hall',
            ])
            ->assertRedirect(route('fuel.withdrawal-slip.index'));

        $notification = Notification::where('user_id', $driver->user_id)
            ->where('expiry_type', 'fuel_edited')
            ->firstOrFail();

        $this->assertSame('#0042', $notification->data['reference']);
        $this->assertContains([
            'label' => 'Quantity',
            'old' => '10.00',
            'new' => '15.00',
        ], $notification->data['changes']);
        $this->assertDatabaseMissing('notifications', [
            'user_id' => $head->user_id,
            'expiry_type' => 'fuel_edited',
        ]);
    }

    private function defect(User $driver, string $status): DefectReport
    {
        $vehicle = Vehicle::factory()->create([
            'plate_number' => 'ABC-1234',
            'department' => $driver->department,
        ]);

        return DefectReport::create([
            'vehicle_id' => $vehicle->vehicle_id,
            'reported_by' => $driver->user_id,
            'department' => $driver->department,
            'description' => 'Original defect',
            'additional_notes' => null,
            'severity' => 'moderate',
            'defect_date' => '2026-11-10',
            'status' => $status,
        ]);
    }

    /** @param array<string, mixed> $overrides */
    private function staffPayload(DefectReport $defect, array $overrides = []): array
    {
        return array_merge([
            'vehicle_id' => $defect->vehicle_id,
            'defect_date' => $defect->defect_date->toDateString(),
            'severity' => $defect->severity,
            'description' => $defect->description,
        ], $overrides);
    }

    /** @param array<string, mixed> $overrides */
    private function driverPayload(DefectReport $defect, array $overrides = []): array
    {
        return array_merge([
            'vehicle_id' => $defect->vehicle_id,
            'defect_date' => $defect->defect_date->toDateString(),
            'severity' => $defect->severity,
            'description' => $defect->description,
            'additional_notes' => $defect->additional_notes,
            'items' => [[
                'quantity' => 1,
                'unit' => 'piece',
                'particulars' => 'Brake pad',
                'estimated_cost' => 500,
                'remarks' => 'Worn',
            ]],
        ], $overrides);
    }
}
