<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\DriverVehicleAssignment;
use App\Models\FuelRecord;
use App\Models\FuelStaffAsset;
use App\Models\FuelWithdrawalSlip;
use App\Models\Notification;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CrossDepartmentFuelWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_head_is_driver_routes_stage_one_to_admin(): void
    {
        $admin = $this->user('admin');
        $driver = $this->user('driver', 'GSO', ['secondary_role' => 'department_head']);

        $this->actingAs($driver)->post(route('fuel.withdrawal-slip.store'), $this->slipPayload($driver))
            ->assertRedirect();

        $slip = FuelWithdrawalSlip::firstOrFail();
        $this->assertSame('pending_dept_head', $slip->status);
        $this->assertTrue($slip->admin_fallback);
        $this->assertSame(1, Notification::where('user_id', $admin->user_id)->where('fuel_withdrawal_slip_id', $slip->getKey())->count());
    }

    public function test_department_head_creator_has_correct_recipients_without_duplicates(): void
    {
        $head = $this->user('department_head', 'HR');
        $homeHead = $this->user('department_head', 'GSO');
        $staff = $this->user('fuel_staff');
        $driver = $this->user('driver', 'GSO');
        Vehicle::factory()->create(['department' => 'GSO', 'plate_number' => 'TEST-01']);

        $this->actingAs($head)->post(route('fuel.withdrawal-slip.store'), $this->slipPayload($driver, $driver->department_id))
            ->assertRedirect();

        $slip = FuelWithdrawalSlip::firstOrFail();
        $this->assertSame('pending_staff', $slip->status);
        foreach ([$driver, $homeHead, $staff] as $recipient) {
            $this->assertSame(1, Notification::where('user_id', $recipient->user_id)->where('fuel_withdrawal_slip_id', $slip->getKey())->count());
        }
    }

    public function test_staff_creator_is_approved_and_preserves_charged_to_for_record(): void
    {
        $staff = $this->user('fuel_staff');
        $requestingHead = $this->user('department_head', 'GSO');
        $driver = $this->user('driver', 'GSO');
        $vehicle = Vehicle::factory()->create(['department' => 'GSO', 'plate_number' => 'CROSS-01']);
        DriverVehicleAssignment::create(['user_id' => $driver->user_id, 'vehicle_id' => $vehicle->vehicle_id]);
        FuelStaffAsset::create(['user_id' => $staff->user_id, 'vehicle_id' => $vehicle->vehicle_id, 'assigned_by_user_id' => $staff->user_id]);

        $this->actingAs($staff)->post(route('fuel.withdrawal-slip.store'), $this->slipPayload($driver, $requestingHead->department_id, [
            'department_head_id' => $requestingHead->user_id,
            'plate_number' => 'CROSS-01',
            'charged_to' => 'Special Project',
        ]))->assertRedirect();

        $slip = FuelWithdrawalSlip::firstOrFail();
        $this->assertSame('approved', $slip->status);
        foreach ([$driver, $requestingHead] as $recipient) {
            $this->assertSame(1, Notification::where('user_id', $recipient->user_id)->where('fuel_withdrawal_slip_id', $slip->getKey())->count());
        }

        $this->actingAs($staff)->post(route('fuel.records.store'), $this->recordPayload($vehicle, $slip))->assertRedirect();
        $this->assertDatabaseHas('fuel_records', ['slip_id' => $slip->getKey(), 'charged_to' => 'Special Project']);
    }

    public function test_decline_and_delete_release_slip_and_write_audit(): void
    {
        $staff = $this->user('fuel_staff');
        $admin = $this->user('admin');
        $driver = $this->user('driver', 'GSO');
        $vehicle = Vehicle::factory()->create();
        FuelStaffAsset::create(['user_id' => $staff->user_id, 'vehicle_id' => $vehicle->vehicle_id, 'assigned_by_user_id' => $admin->user_id]);

        foreach (['decline', 'delete'] as $index => $action) {
            $slip = FuelWithdrawalSlip::create($this->slipAttributes($driver, ['slip_number' => strtoupper($action)]));
            $record = FuelRecord::create([
                'user_id' => $admin->user_id, 'vehicle_id' => $vehicle->vehicle_id,
                'record_year' => 2026, 'record_month' => 11 + $index, 'transaction_date' => '2026-11-13',
                'liters' => 10, 'expense_amount' => 500, 'approval_status' => 'pending',
                'slip_id' => $slip->getKey(), 'charged_to' => $slip->charged_to,
            ]);
            $slip->update(['fuel_record_id' => $record->getKey()]);

            if ($action === 'decline') {
                $this->actingAs($staff)->patch(route('fuel.records.decline', $record), ['feedback' => 'Correct receipt'])->assertRedirect();
                $this->assertNull($record->fresh()->slip_id);
            } else {
                $this->actingAs($admin)->delete(route('fuel.records.destroy', $record))->assertRedirect();
                $this->assertDatabaseMissing('fuel_records', ['fuel_record_id' => $record->getKey()]);
            }
            $this->assertNull($slip->fresh()->fuel_record_id);
            $this->assertTrue(ActivityLog::where('action', 'fuel_record_slip_released')->where('description', 'like', "%#{$slip->getKey()}%")->exists());
        }
    }

    public function test_department_vehicle_picker_prioritizes_selected_heads_department(): void
    {
        $head = $this->user('department_head', 'HR');
        $gsoHead = $this->user('department_head', 'GSO');
        Vehicle::factory()->create(['department' => 'GSO', 'plate_number' => 'GSO-002']);
        Vehicle::factory()->create(['department' => 'HR', 'plate_number' => 'HR-001']);

        $response = $this->actingAs($head)
            ->getJson(route('fuel.withdrawal-slip.department-vehicles', $gsoHead->department_id))
            ->assertOk();

        $this->assertSame('GSO-002', $response->json('0.identifier'));
        $this->assertTrue($response->json('0.is_requesting_department'));
        $this->assertSame('HR-001', $response->json('1.identifier'));
    }

    private function user(string $role, ?string $department = null, array $extra = []): User
    {
        return User::factory()->create(array_merge(['role' => $role, 'department' => $department, 'is_active' => true], $extra));
    }

    private function slipPayload(User $driver, ?int $departmentId = null, array $extra = []): array
    {
        return array_merge([
            'slip_number' => fake()->unique()->numerify('####'), 'date' => '2026-11-13', 'charged_to' => 'M.O',
            'driver_id' => $driver->user_id, 'driver_name' => $driver->name, 'plate_number' => 'TEST-01',
            'quantity' => 10, 'unit' => 'LITERS', 'particulars' => 'XCS', 'purpose' => 'Official travel',
            'requesting_department_id' => $departmentId ?: $driver->department_id,
        ], $extra);
    }

    private function slipAttributes(User $driver, array $extra = []): array
    {
        return array_merge([
            'slip_number' => 'LINK-1', 'date' => '2026-11-13', 'charged_to' => 'M.O', 'driver_name' => $driver->name,
            'plate_number' => 'TEST-01', 'quantity' => 10, 'unit' => 'LITERS', 'particulars' => 'XCS',
            'purpose' => 'Official travel', 'issued_by' => 'TEST', 'user_id' => $driver->user_id,
            'created_by' => $driver->user_id, 'created_by_role' => 'driver', 'status' => 'approved',
            'driver_home_department_id' => $driver->department_id, 'requesting_department_id' => $driver->department_id,
        ], $extra);
    }

    private function recordPayload(Vehicle $vehicle, FuelWithdrawalSlip $slip): array
    {
        return [
            'vehicle_id' => $vehicle->vehicle_id, 'record_year' => 2026, 'record_month' => 11,
            'transaction_date' => '2026-11-13', 'liters' => 10, 'expense_amount' => 500,
            'source_withdrawal_slip_id' => $slip->getKey(),
            'withdrawal_slip' => ['quantity' => 10, 'charged_to' => $slip->charged_to],
        ];
    }
}
