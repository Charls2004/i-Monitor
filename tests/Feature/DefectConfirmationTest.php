<?php

namespace Tests\Feature;

use App\Models\DefectReport;
use App\Models\DriverVehicleAssignment;
use App\Models\Notification;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class DefectConfirmationTest extends TestCase
{
    use RefreshDatabase;

    public function test_staff_can_confirm_a_request_with_a_blank_description(): void
    {
        $staff = User::factory()->create([
            'role' => 'staff2',
            'is_active' => true,
        ]);
        $driver = User::factory()->create([
            'role' => 'driver',
            'department' => 'HR',
            'is_active' => true,
        ]);
        $vehicle = Vehicle::factory()->create(['department' => 'HR']);

        $defect = DefectReport::create([
            'vehicle_id' => $vehicle->vehicle_id,
            'reported_by' => $driver->user_id,
            'department' => 'HR',
            'description' => '',
            'severity' => 'critical',
            'defect_date' => '2026-10-18',
            'status' => 'awaiting_signature',
            'dept_head_approved_at' => now(),
        ]);
        $defect->items()->create([
            'quantity' => 2,
            'unit' => 'pc',
            'particulars' => 'Front tire',
            'estimated_cost' => 1250,
            'remarks' => 'Replacement',
        ]);

        $response = $this->actingAs($staff)
            ->from(route('maintenance.defect-requests'))
            ->patch(route('defects.confirm-signed', $defect));

        $response->assertRedirect(route('maintenance.defect-requests'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('maintenances', [
            'vehicle_id' => $vehicle->vehicle_id,
            'requested_by' => $driver->user_id,
            'description' => 'Front tire',
            'is_done' => false,
            'is_paid' => false,
        ]);

        $defect->refresh();
        $this->assertSame('To Repair', $vehicle->refresh()->remarks);

        $this->assertSame('maintenance_created', $defect->status);
        $this->assertSame($staff->user_id, $defect->signed_confirmed_by);
        $this->assertNotNull($defect->signed_confirmed_at);
        $this->assertNotNull($defect->maintenance_id);

        $indexResponse = $this->actingAs($staff)->get(route('maintenance.index'));

        $indexResponse->assertOk()
            ->assertSee('id="paidReviewModal"', false)
            ->assertSee('form="paidForm"', false)
            ->assertDontSee('id="paidReviewSection"', false)
            ->assertSee('"requestedParts"', false)
            ->assertSee('"partName":"Front tire"', false)
            ->assertSee('"quantity":2', false)
            ->assertSee('"unitPrice":625', false);
    }

    #[DataProvider('maintenanceFilerRoles')]
    public function test_staff_filed_defect_goes_directly_to_unpaid_maintenance(string $role): void
    {
        Storage::fake('local');
        $staff = User::factory()->create(['role' => $role, 'is_active' => true]);
        $head = User::factory()->create([
            'role' => 'department_head',
            'department' => 'Engineering',
            'is_active' => true,
        ]);
        $secondHead = User::factory()->create([
            'role' => 'department_head',
            'department' => 'Engineering',
            'is_active' => true,
        ]);
        $driver = User::factory()->create([
            'role' => 'driver',
            'department' => 'Engineering',
            'is_active' => true,
        ]);
        $vehicle = Vehicle::factory()->create([
            'department' => 'Engineering',
            'plate_number' => 'TEST-100',
        ]);
        DriverVehicleAssignment::create([
            'user_id' => $driver->user_id,
            'vehicle_id' => $vehicle->vehicle_id,
        ]);

        $page = $this->actingAs($staff)->get(route('maintenance.index'));
        $page->assertOk()
            ->assertSee('Report Defect')
            ->assertSee('Department Head')
            ->assertSee($head->name)
            ->assertSee($secondHead->name);

        $response = $this->actingAs($staff)->post(route('defects.admin-store'), [
            'department_head_id' => $secondHead->user_id,
            'driver_id' => $driver->user_id,
            'vehicle_id' => $vehicle->vehicle_id,
            'defect_date' => '2026-10-20',
            'severity' => 'high',
            'evidence_image' => UploadedFile::fake()->image('brake.jpg'),
            'description' => 'Brake inspection',
            'items' => [[
                'quantity' => 1,
                'unit' => 'set',
                'particulars' => 'Brake pads',
                'estimated_cost' => 1800,
                'remarks' => 'Replace',
            ]],
        ]);

        $response->assertRedirect(route('maintenance.index'))->assertSessionHasNoErrors();
        $this->assertDatabaseHas('vehicle_defect_reports', [
            'reported_by' => $driver->user_id,
            'created_by' => $staff->user_id,
            'created_by_role' => $role,
            'vehicle_id' => $vehicle->vehicle_id,
            'approved_by' => $secondHead->user_id,
            'status' => 'maintenance_created',
            'is_on_behalf' => true,
        ]);
        $createdReport = DefectReport::where('reported_by', $driver->user_id)->firstOrFail();
        $this->assertSame('critical', $createdReport->severity);
        $maintenance = $createdReport->maintenance;
        $this->assertNotNull($createdReport->dept_head_approved_at);
        $this->assertSame($staff->user_id, $createdReport->signed_confirmed_by);
        $this->assertNotNull($createdReport->signed_confirmed_at);
        $this->assertNotNull($maintenance);
        $this->assertSame('To Repair', $vehicle->refresh()->remarks);
        $this->assertDatabaseHas('maintenances', [
            'maintenance_id' => $maintenance->maintenance_id,
            'defect_report_id' => $createdReport->defect_report_id,
            'vehicle_id' => $vehicle->vehicle_id,
            'requested_by' => $driver->user_id,
            'description' => 'Brake inspection',
            'is_done' => false,
            'is_paid' => false,
        ]);
        $this->assertDatabaseCount('maintenances', 1);
        $this->assertEqualsCanonicalizing(
            [$secondHead->user_id, $driver->user_id],
            Notification::where('defect_report_id', $createdReport->defect_report_id)
                ->where('title', 'Defect Request Created on Your Behalf')
                ->where('message', 'like', '%added to Maintenance as Unpaid%')
                ->pluck('user_id')->all(),
        );

        $jobOrderUrl = route('defects.print-form', $createdReport);
        $response->assertSessionHas('job_order_download_url', $jobOrderUrl);
        $this->get(route('maintenance.index', ['sort' => 'unpaid']))
            ->assertOk()
            ->assertSee($createdReport->ref_number)
            ->assertSee('Brake pads')
            ->assertSee('title="Job order download"', false);
        if ($role === 'admin') {
            $maintenanceStaff = User::factory()->create(['role' => 'staff2', 'is_active' => true]);
            $this->actingAs($maintenanceStaff)
                ->get(route('maintenance.index', ['sort' => 'unpaid']))
                ->assertOk()
                ->assertSee($createdReport->ref_number)
                ->assertSee('Brake pads');
        }
        $this->get(route('maintenance.defect-requests'))
            ->assertOk()
            ->assertViewHas('activeRequests', fn ($reports) => $reports->isEmpty());
        $this->get($jobOrderUrl)
            ->assertOk()
            ->assertDownload("{$createdReport->ref_number}_Job-Order-Request.xlsx");

        $this->from(route('maintenance.index'))
            ->post(route('maintenance.mark-paid', $maintenance), [
                'total_cost' => 1800,
                'service_provider' => 'Test Workshop',
                'receipt' => UploadedFile::fake()->create('receipt.pdf', 1, 'application/pdf'),
                'parts' => [[
                    'part_name' => 'Brake pads',
                    'quantity' => 1,
                    'unit_price' => 1800,
                ]],
            ])
            ->assertRedirect(route('maintenance.index'))
            ->assertSessionHasNoErrors()
            ->assertSessionHas('reports_ready', $maintenance->maintenance_id);

        $this->assertTrue($maintenance->refresh()->is_paid);
        $this->assertDatabaseHas('expenses', [
            'vehicle_id' => $vehicle->vehicle_id,
            'category' => 'maintenance',
            'amount' => 1800,
        ]);

        // Simulate a report saved before the severity choices changed.
        \Illuminate\Support\Facades\DB::table('vehicle_defect_reports')
            ->where('defect_report_id', $createdReport->defect_report_id)
            ->update(['severity' => 'high']);
        (require database_path('migrations/2026_11_25_000003_promote_high_defect_severity_to_critical.php'))->up();
        $this->assertDatabaseHas('vehicle_defect_reports', [
            'defect_report_id' => $createdReport->defect_report_id,
            'severity' => 'critical',
        ]);
    }

    public static function maintenanceFilerRoles(): array
    {
        return [
            'maintenance staff' => ['staff2'],
            'administrator' => ['admin'],
        ];
    }

    public function test_existing_staff_filed_requests_move_to_maintenance_when_migrating(): void
    {
        $staff = User::factory()->create(['role' => 'staff2']);
        $driver = User::factory()->create(['role' => 'driver', 'department' => 'HR']);
        $vehicle = Vehicle::factory()->create(['department' => 'HR']);
        $queued = DefectReport::create([
            'vehicle_id' => $vehicle->vehicle_id,
            'reported_by' => $driver->user_id,
            'created_by' => $staff->user_id,
            'created_by_role' => 'staff2',
            'is_on_behalf' => true,
            'department' => 'HR',
            'description' => 'Existing staff report',
            'severity' => 'moderate',
            'defect_date' => now()->subDay()->toDateString(),
            'status' => 'awaiting_signature',
        ]);
        $driverReport = $queued->replicate()->fill([
            'created_by' => $driver->user_id,
            'created_by_role' => 'driver',
            'is_on_behalf' => false,
        ]);
        $driverReport->save();
        $revisedReport = $queued->replicate()->fill([
            'resubmitted_at' => now(),
            'revision_count' => 1,
        ]);
        $revisedReport->save();

        $migration = require database_path('migrations/2026_11_22_000001_start_maintenance_for_staff_filed_defects.php');
        $migration->up();
        $migration->up();

        $this->assertDatabaseCount('maintenances', 1);
        $this->assertSame('maintenance_created', $queued->refresh()->status);
        $this->assertSame($staff->user_id, $queued->signed_confirmed_by);
        $this->assertFalse($queued->maintenance->is_paid);
        $this->assertSame('awaiting_signature', $driverReport->refresh()->status);
        $this->assertSame('awaiting_signature', $revisedReport->refresh()->status);
    }

    public function test_driver_can_live_search_and_filter_defect_records(): void
    {
        $driver = User::factory()->create([
            'role' => 'driver',
            'department' => 'Engineering',
            'is_active' => true,
        ]);
        $criticalVehicle = Vehicle::factory()->create(['plate_number' => 'TARGET-123']);
        $progressVehicle = Vehicle::factory()->create(['plate_number' => 'PROGRESS-456']);
        $completedVehicle = Vehicle::factory()->create(['plate_number' => 'DONE-789']);

        $critical = DefectReport::create([
            'vehicle_id' => $criticalVehicle->vehicle_id,
            'reported_by' => $driver->user_id,
            'department' => 'Engineering',
            'description' => 'Critical defect',
            'severity' => 'critical',
            'defect_date' => '2026-11-10',
            'status' => 'pending_approval',
        ]);
        DefectReport::create([
            'vehicle_id' => $progressVehicle->vehicle_id,
            'reported_by' => $driver->user_id,
            'department' => 'Engineering',
            'description' => 'Repair in progress',
            'severity' => 'moderate',
            'defect_date' => '2026-11-09',
            'status' => 'awaiting_signature',
        ]);
        DefectReport::create([
            'vehicle_id' => $completedVehicle->vehicle_id,
            'reported_by' => $driver->user_id,
            'department' => 'Engineering',
            'description' => 'Completed repair',
            'severity' => 'low',
            'defect_date' => '2026-11-08',
            'status' => 'maintenance_created',
        ]);

        $page = $this->actingAs($driver)->get(route('driver.defects.index'));
        $page->assertOk()
            ->assertSee('data-live-search', false)
            ->assertSee('data-live-search-results="#defectsLiveResults"', false)
            ->assertSee('Search ref no. or plate no...')
            ->assertSee('im-filter-btn--primary maint-search-btn', false);

        $this->get(route('driver.defects.index', ['search' => 'TARGET-123']))
            ->assertSee('TARGET-123')
            ->assertDontSee('PROGRESS-456');

        $this->get(route('driver.defects.index', ['search' => $critical->ref_number]))
            ->assertSee('TARGET-123')
            ->assertDontSee('PROGRESS-456');

        $this->get(route('driver.defects.index', ['filter' => 'in_progress']))
            ->assertSee('PROGRESS-456')
            ->assertDontSee('TARGET-123');

        $this->get(route('driver.defects.index', ['filter' => 'completed']))
            ->assertSee('DONE-789')
            ->assertDontSee('PROGRESS-456');

        $this->get(route('driver.defects.index', ['severity' => 'critical']))
            ->assertSee('TARGET-123')
            ->assertDontSee('PROGRESS-456');
    }
}
