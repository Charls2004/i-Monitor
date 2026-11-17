<?php

namespace Tests\Feature;

use App\Exports\MonthlyFuelConsumptionWorkbookExport;
use App\Exports\MonthlyFuelConsumptionSheet;
use App\Models\FuelRecord;
use App\Models\FuelStaffAsset;
use App\Models\User;
use App\Models\Vehicle;
use App\Services\MonthlyFuelConsumptionReportService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Maatwebsite\Excel\Facades\Excel;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Worksheet\PageSetup;
use Tests\TestCase;

class FuelReportTest extends TestCase
{
    use RefreshDatabase;

    public function test_shared_report_builds_monthly_matrix_and_matching_totals(): void
    {
        $user = User::factory()->create(['role' => 'fuel_staff', 'is_active' => true]);
        $fireTruck = Vehicle::factory()->create([
            'plate_number' => 'ATLAS',
            'fuel_service_category' => 'Fire Truck',
            'classification_model' => 'Isuzu FVR',
        ]);
        $patrolCar = Vehicle::factory()->create([
            'plate_number' => 'SNA 7366',
            'fuel_service_category' => 'Patrol Car',
        ]);
        $uncategorized = Vehicle::factory()->create([
            'plate_number' => 'NO-CAT',
            'fuel_service_category' => null,
        ]);
        $burialService = Vehicle::factory()->create([
            'plate_number' => 'WOG 686',
            'fuel_service_category' => 'Burial Services',
        ]);

        foreach ([$fireTruck, $patrolCar, $uncategorized, $burialService] as $vehicle) {
            FuelStaffAsset::create([
                'user_id' => $user->user_id,
                'vehicle_id' => $vehicle->vehicle_id,
                'assigned_by_user_id' => $user->user_id,
            ]);
        }

        $this->record($user, $fireTruck, '2026-01-10', 100, 6500);
        $this->record($user, $fireTruck, '2026-03-10', 125.5, 8200);
        $this->record($user, $patrolCar, '2026-01-20', 50, 3300);
        $this->record($user, $uncategorized, '2026-02-15', 25, 1700);
        $this->record($user, $fireTruck, '2026-04-10', 999, 9999, true);

        $report = app(MonthlyFuelConsumptionReportService::class)->build($user, ['year' => 2026]);

        $this->assertSame(['Patrol Car', 'Fire Truck', 'Burial Services', 'UNCATEGORIZED'], array_column($report['categories'], 'name'));
        $this->assertTrue($report['has_uncategorized']);
        $burialCategory = collect($report['categories'])->firstWhere('name', 'Burial Services');
        $this->assertSame('WOG 686', $burialCategory['assets'][0]['identifier']);
        $this->assertSame(array_fill(1, 12, null), $burialCategory['assets'][0]['months']);
        $this->assertSame(300.5, $report['totals']['liters']);
        $this->assertSame(19700.0, $report['totals']['expense']);
        $this->assertSame(4, $report['totals']['count']);
        $this->assertSame(150.0, $report['month_totals'][1]['liters']);
        $this->assertSame(25.0, $report['month_totals'][2]['liters']);
        $this->assertSame(125.5, $report['month_totals'][3]['liters']);
        $this->assertNull($report['month_totals'][4]['liters']);

        $databaseLiters = (float) FuelRecord::query()
            ->where('user_id', $user->user_id)
            ->where('record_year', 2026)
            ->where('is_archived', false)
            ->sum('liters');
        $this->assertSame($databaseLiters, $report['totals']['liters']);
    }

    public function test_date_range_overrides_year_and_month(): void
    {
        $user = User::factory()->create(['role' => 'fuel_staff', 'is_active' => true]);
        $vehicle = Vehicle::factory()->create(['fuel_service_category' => 'Rescue Van']);
        $this->record($user, $vehicle, '2025-01-15', 40, 2500);
        $this->record($user, $vehicle, '2026-02-15', 60, 3900);

        $report = app(MonthlyFuelConsumptionReportService::class)->build($user, [
            'year' => 2026,
            'month' => 2,
            'start_date' => '2025-01-01',
            'end_date' => '2025-01-31',
        ]);

        $this->assertSame(40.0, $report['totals']['liters']);
        $this->assertSame(40.0, $report['month_totals'][1]['liters']);
        $this->assertNull($report['month_totals'][2]['liters']);
        $this->assertStringContainsString('2025 (Jan 01 - Jan 31)', $report['title']);
    }

    public function test_report_uses_receipt_values_and_date_instead_of_approved_record_values(): void
    {
        $user = User::factory()->create(['role' => 'fuel_staff', 'is_active' => true]);
        $vehicle = Vehicle::factory()->create(['fuel_service_category' => 'Patrol Car']);
        $record = $this->record($user, $vehicle, '2026-11-15', 3, 100);
        $record->update(['liters' => 99, 'expense_amount' => 9999]);
        $record->receipt->update([
            'receipt_date' => '2026-10-20',
            'liters' => 5.5,
            'amount' => 250,
        ]);

        $report = app(MonthlyFuelConsumptionReportService::class)->build($user, ['year' => 2026]);

        $this->assertSame(5.5, $report['totals']['liters']);
        $this->assertSame(250.0, $report['totals']['expense']);
        $this->assertSame(5.5, $report['month_totals'][10]['liters']);
        $this->assertNull($report['month_totals'][11]['liters']);
    }

    public function test_preview_and_excel_routes_are_limited_to_admin_and_fuel_staff(): void
    {
        $fuelStaff = User::factory()->create(['role' => 'fuel_staff', 'is_active' => true]);
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $departmentHead = User::factory()->create(['role' => 'department_head', 'is_active' => true]);

        $this->actingAs($fuelStaff)->get(route('fuel.reports.index'))
            ->assertOk()
            ->assertDontSee('Date Range')
            ->assertDontSee('Generate Report')
            ->assertSee("event.target.matches('select')", false);
        $this->actingAs($fuelStaff)->getJson(route('fuel.reports.preview'))->assertOk()->assertJsonStructure(['html', 'totals']);
        $this->actingAs($admin)->get(route('fuel.reports.excel'))
            ->assertOk()
            ->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        $this->actingAs($departmentHead)->get(route('fuel.reports.index'))->assertForbidden();
        $this->actingAs($departmentHead)->get(route('fuel.reports.excel'))->assertForbidden();
    }

    public function test_excel_has_two_formatted_sheets_and_live_total_formulas(): void
    {
        $user = User::factory()->create(['role' => 'fuel_staff', 'is_active' => true]);
        $vehicle = Vehicle::factory()->create([
            'plate_number' => 'D3C 872',
            'fuel_service_category' => 'Rescue Van',
        ]);
        $this->record($user, $vehicle, '2026-01-05', 75.5, 4900);
        $report = app(MonthlyFuelConsumptionReportService::class)->build($user, ['year' => 2026]);

        $binary = Excel::raw(new MonthlyFuelConsumptionWorkbookExport($report), \Maatwebsite\Excel\Excel::XLSX);
        $this->assertSame('PK', substr($binary, 0, 2));
        $this->assertCount(2, (new MonthlyFuelConsumptionWorkbookExport($report))->sheets());

        foreach (['liters', 'cost'] as $metric) {
            $workbook = new Spreadsheet();
            $sheet = $workbook->getActiveSheet();
            $export = new MonthlyFuelConsumptionSheet($report, $metric);
            $buildSheet = new \ReflectionMethod($export, 'buildSheet');
            $buildSheet->invoke($export, $sheet);

            $this->assertSame($metric === 'liters' ? 'Fuel Liters' : 'Fuel Cost (PHP)', $sheet->getTitle());
            $this->assertSame('C6', $sheet->getFreezePane());
            $this->assertSame(PageSetup::PAPERSIZE_FOLIO, $sheet->getPageSetup()->getPaperSize());
            $this->assertSame(PageSetup::ORIENTATION_PORTRAIT, $sheet->getPageSetup()->getOrientation());
            $this->assertSame([3, 5], $sheet->getPageSetup()->getRowsToRepeatAtTop());
            $this->assertSame('=SUM(C6:C7)', $sheet->getCell('C8')->getValue());
            $this->assertSame('=SUM(C8:N8)', $sheet->getCell('N10')->getValue());
            $this->assertSame('LTRS', $sheet->getCell('B7')->getValue());
            $this->assertSame($metric === 'liters' ? 'LITERS' : null, $sheet->getCell('A4')->getValue());

            $workbook->disconnectWorksheets();
        }
    }

    private function record(
        User $user,
        Vehicle $vehicle,
        string $date,
        float $liters,
        float $expense,
        bool $archived = false,
    ): FuelRecord {
        $month = (int) substr($date, 5, 2);
        $year = (int) substr($date, 0, 4);

        FuelStaffAsset::firstOrCreate([
            'user_id' => $user->user_id,
            'vehicle_id' => $vehicle->vehicle_id,
        ], [
            'assigned_by_user_id' => $user->user_id,
        ]);

        $record = FuelRecord::create([
            'user_id' => $user->user_id,
            'vehicle_id' => $vehicle->vehicle_id,
            'record_year' => $year,
            'record_month' => $month,
            'transaction_date' => $date,
            'liters' => $liters,
            'expense_amount' => $expense,
            'is_archived' => $archived,
            'approval_status' => 'approved',
        ]);

        $record->receipt()->create([
            'receipt_date' => $date,
            'liters' => $liters,
            'amount' => $expense,
        ]);

        return $record;
    }
}
