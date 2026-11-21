<?php

namespace Tests\Feature;

use App\Models\DefectItem;
use App\Models\DefectReport;
use App\Models\Maintenance;
use App\Models\MaintenancePart;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MaintenanceGeneralReportTest extends TestCase
{
    use RefreshDatabase;

    public function test_preview_groups_items_and_can_exclude_unpaid_requests(): void
    {
        $staff = User::factory()->create(['role' => 'staff2']);
        $driver = User::factory()->create(['name' => 'TEST DRIVER', 'role' => 'driver', 'department' => 'HR']);
        $vehicle = Vehicle::factory()->create(['plate_number' => 'TEST-001']);

        $paid = $this->request($vehicle, $driver, '2026-11-18', true, 600);
        foreach ([['Brake pads', 100], ['Brake fluid', 200], ['Labor', 300]] as [$name, $cost]) {
            MaintenancePart::create([
                'maintenance_id' => $paid->maintenance_id,
                'part_name' => $name,
                'quantity' => 1,
                'cost' => $cost,
            ]);
        }

        $unpaid = $this->request($vehicle, $driver, '2026-11-19', false, 0);
        DefectItem::create([
            'defect_report_id' => $unpaid->defect_report_id,
            'quantity' => 1,
            'unit' => 'piece',
            'particulars' => 'Tire',
            'estimated_cost' => 999,
            'remarks' => '',
        ]);

        $response = $this->actingAs($staff)->getJson(route('reports.preview', [
            'type' => 'maintenance',
            'period' => 'all',
            'include_unpaid' => 1,
        ]));

        $response->assertOk()->assertJsonCount(4, 'rows');
        $rows = $response->json('rows');
        $this->assertSame($paid->defectReport->ref_number, $rows[0][0]);
        $this->assertSame('', $rows[1][0]);
        $this->assertSame('', $rows[2][0]);
        $this->assertSame($unpaid->defectReport->ref_number, $rows[3][0]);
        $this->assertSame(['100.00', '200.00', '300.00'], array_column(array_slice($rows, 0, 3), 7));
        $this->assertSame(['', '', '600.00'], array_column(array_slice($rows, 0, 3), 8));
        $this->assertSame('UNPAID', $rows[3][6]);
        $this->assertSame('0.00', $rows[3][7]);
        $this->assertSame('0.00', $rows[3][8]);

        $this->actingAs($staff)->getJson(route('reports.preview', [
            'type' => 'maintenance',
            'period' => 'all',
            'include_unpaid' => 0,
        ]))->assertOk()->assertJsonCount(3, 'rows');
    }

    private function request(Vehicle $vehicle, User $driver, string $date, bool $paid, float $total): Maintenance
    {
        $defect = DefectReport::create([
            'vehicle_id' => $vehicle->vehicle_id,
            'reported_by' => $driver->user_id,
            'description' => 'Test request',
            'severity' => 'moderate',
            'defect_date' => $date,
            'department_head_name' => 'TEST HEAD',
            'status' => 'maintenance_created',
            'department' => 'HR',
        ]);
        $maintenance = Maintenance::create([
            'vehicle_id' => $vehicle->vehicle_id,
            'defect_report_id' => $defect->defect_report_id,
            'requested_by' => $driver->user_id,
            'description' => 'Test request',
            'maintenance_date' => '2026-11-22',
            'total_cost' => $total,
            'is_done' => $paid,
            'is_paid' => $paid,
        ]);
        $defect->update(['maintenance_id' => $maintenance->maintenance_id]);

        return $maintenance;
    }
}
