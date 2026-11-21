<?php

namespace Tests\Feature;

use App\Models\DefectReport;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Maatwebsite\Excel\Facades\Excel;
use Tests\TestCase;

class JobOrderRequestDownloadTest extends TestCase
{
    use RefreshDatabase;

    public function test_driver_can_download_their_own_request_from_the_existing_url(): void
    {
        $driver = User::factory()->create([
            'role' => 'driver',
            'department' => 'HR',
            'is_active' => true,
        ]);
        $defect = $this->createDefect($driver, 'maintenance_created');

        $response = $this->actingAs($driver)
            ->get(route('driver.defects.print-form', $defect));

        $response->assertOk()
            ->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet')
            ->assertDownload('MRF-0001_Job-Order-Request.xlsx');
    }

    public function test_driver_cannot_download_another_drivers_request(): void
    {
        Excel::fake();

        $owner = User::factory()->create(['role' => 'driver', 'department' => 'HR']);
        $otherDriver = User::factory()->create(['role' => 'driver', 'department' => 'HR']);
        $defect = $this->createDefect($owner, 'maintenance_created');

        $this->actingAs($otherDriver)
            ->get(route('driver.defects.print-form', $defect))
            ->assertForbidden();
    }

    public function test_department_head_can_only_download_requests_from_their_department(): void
    {
        Excel::fake();

        $head = User::factory()->create(['role' => 'department_head', 'department' => 'HR']);
        $departmentDriver = User::factory()->create(['role' => 'driver', 'department' => 'HR']);
        $otherDriver = User::factory()->create(['role' => 'driver', 'department' => 'Engineering']);
        $departmentDefect = $this->createDefect($departmentDriver, 'maintenance_created');
        $otherDefect = $this->createDefect($otherDriver, 'maintenance_created');

        $this->actingAs($head)
            ->get(route('department-head.defects.print-form', $departmentDefect))
            ->assertOk();

        $this->actingAs($head)
            ->get(route('department-head.defects.print-form', $otherDefect))
            ->assertForbidden();
    }

    public function test_staff_can_download_the_job_order_after_maintenance_is_created(): void
    {
        Excel::fake();

        $staff = User::factory()->create(['role' => 'staff2', 'is_active' => true]);
        $driver = User::factory()->create(['role' => 'driver', 'department' => 'HR']);
        $approved = $this->createDefect($driver, 'maintenance_created');
        $awaitingStaff = $this->createDefect($driver, 'awaiting_signature');
        $pending = $this->createDefect($driver, 'pending_approval');

        $this->actingAs($staff)
            ->get(route('defects.print-form', $approved))
            ->assertOk();

        $this->actingAs($staff)
            ->get(route('defects.print-form', $pending))
            ->assertForbidden();

        $this->actingAs($staff)
            ->get(route('defects.print-form', $awaitingStaff))
            ->assertForbidden();
    }

    public function test_driver_records_do_not_show_the_job_order_action(): void
    {
        $driver = User::factory()->create([
            'role' => 'driver',
            'department' => 'HR',
            'is_active' => true,
        ]);
        $approved = $this->createDefect($driver, 'awaiting_signature');
        $pending = $this->createDefect($driver, 'pending_approval');

        $this->actingAs($driver)
            ->get(route('driver.defects.index'))
            ->assertOk()
            ->assertDontSee(route('driver.defects.print-form', $approved), false)
            ->assertDontSee(route('driver.defects.print-form', $pending), false);
    }

    public function test_department_head_records_do_not_show_the_job_order_action(): void
    {
        $head = User::factory()->create([
            'role' => 'department_head',
            'department' => 'HR',
            'is_active' => true,
        ]);
        $driver = User::factory()->create([
            'role' => 'driver',
            'department' => 'HR',
            'is_active' => true,
        ]);
        $approved = $this->createDefect($driver, 'awaiting_signature');
        $pending = $this->createDefect($driver, 'pending_approval');

        $this->actingAs($head)
            ->get(route('driver.defects.index'))
            ->assertOk()
            ->assertDontSee(route('department-head.defects.print-form', $approved), false)
            ->assertDontSee(route('department-head.defects.print-form', $pending), false);
    }

    private function createDefect(User $driver, string $status): DefectReport
    {
        $vehicle = Vehicle::factory()->create([
            'department' => $driver->department,
            'classification_model' => 'Bajaj L5',
        ]);

        $defect = DefectReport::create([
            'vehicle_id' => $vehicle->vehicle_id,
            'reported_by' => $driver->user_id,
            'department' => $driver->department,
            'description' => 'Replace worn tire',
            'severity' => 'moderate',
            'defect_date' => '2026-10-16',
            'status' => $status,
            'dept_head_approved_at' => $status === 'pending_approval' ? null : now(),
        ]);

        $defect->items()->create([
            'quantity' => 1,
            'unit' => 'pc',
            'particulars' => 'Front tire',
            'estimated_cost' => null,
            'remarks' => 'Replacement',
        ]);

        return $defect;
    }
}
