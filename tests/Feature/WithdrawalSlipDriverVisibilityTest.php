<?php

namespace Tests\Feature;

use App\Models\Department;
use App\Models\FuelWithdrawalSlip;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WithdrawalSlipDriverVisibilityTest extends TestCase
{
    use RefreshDatabase;

    public function test_driver_sees_only_own_home_department_slips_including_approved_progress(): void
    {
        $hr = Department::firstOrCreate(['name' => 'HR']);
        $gso = Department::firstOrCreate(['name' => 'GSO']);
        $driver = User::factory()->create(['role' => 'driver', 'department' => 'HR', 'department_id' => $hr->department_id]);
        $otherDriver = User::factory()->create(['role' => 'driver', 'department' => 'HR', 'department_id' => $hr->department_id]);

        $pending = $this->slip($driver, $hr, 'OWN-PENDING', 'pending_staff');
        $approved = $this->slip($driver, $hr, 'OWN-APPROVED', 'approved');
        $otherDrivers = $this->slip($otherDriver, $hr, 'OTHER-DRIVER', 'approved');
        $otherDepartment = $this->slip($driver, $gso, 'OTHER-DEPARTMENT', 'approved');

        $this->actingAs($driver)
            ->get(route('fuel.withdrawal-slip.index'))
            ->assertOk()
            ->assertSee($pending->slip_number)
            ->assertSee($approved->slip_number)
            ->assertSee(route('fuel.withdrawal-slip.print', $approved), false)
            ->assertDontSee(route('fuel.withdrawal-slip.print', $pending), false)
            ->assertDontSee($otherDrivers->slip_number)
            ->assertDontSee($otherDepartment->slip_number);
    }

    public function test_driver_cannot_print_or_download_until_staff_approval(): void
    {
        $hr = Department::firstOrCreate(['name' => 'HR']);
        $driver = User::factory()->create(['role' => 'driver', 'department' => 'HR', 'department_id' => $hr->department_id]);
        $pending = $this->slip($driver, $hr, 'NOT-APPROVED', 'pending_staff');
        $approved = $this->slip($driver, $hr, 'APPROVED', 'approved');

        $this->actingAs($driver)
            ->get(route('fuel.withdrawal-slip.print', $pending))
            ->assertForbidden();

        $this->actingAs($driver)
            ->get(route('fuel.withdrawal-slip.print', $pending).'?download=1')
            ->assertForbidden();

        $this->actingAs($driver)
            ->get(route('fuel.withdrawal-slip.download', $pending))
            ->assertForbidden();

        $this->actingAs($driver)
            ->get(route('fuel.withdrawal-slip.print', $approved))
            ->assertOk();

        $this->actingAs($driver)
            ->get(route('fuel.withdrawal-slip.print', $approved).'?download=1')
            ->assertOk();

        $this->actingAs($driver)
            ->get(route('fuel.withdrawal-slip.download', $approved))
            ->assertOk();
    }

    private function slip(User $driver, Department $department, string $number, string $status): FuelWithdrawalSlip
    {
        return FuelWithdrawalSlip::create([
            'slip_number' => $number,
            'date' => '2026-11-19',
            'charged_to' => 'M.O',
            'driver_name' => $driver->name,
            'plate_number' => 'TEST-001',
            'issued_by' => 'Fuel Office',
            'quantity' => 10,
            'unit' => 'LITERS',
            'particulars' => 'XCS',
            'purpose' => 'Official travel',
            'user_id' => $driver->user_id,
            'created_by' => $driver->user_id,
            'created_by_role' => 'driver',
            'driver_home_department_id' => $department->department_id,
            'requesting_department_id' => $department->department_id,
            'status' => $status,
        ]);
    }
}
