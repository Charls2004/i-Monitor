<?php

namespace Tests\Feature;

use App\Models\DefectReport;
use App\Models\Maintenance;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MaintenanceFilterTest extends TestCase
{
    use RefreshDatabase;

    public function test_maintenance_search_matches_the_displayed_reference_number(): void
    {
        $staff = User::factory()->create(['role' => 'staff2']);
        $vehicle = Vehicle::factory()->create();
        $defect = new DefectReport([
            'vehicle_id' => $vehicle->vehicle_id,
            'reported_by' => $staff->user_id,
            'description' => 'Reference search repair',
            'severity' => 'minor',
            'defect_date' => '2026-11-25',
            'department_head_name' => 'DEPARTMENT HEAD',
        ]);
        $defect->defect_report_id = 2;
        $defect->save();

        $matching = Maintenance::create([
            'vehicle_id' => $vehicle->vehicle_id,
            'defect_report_id' => $defect->defect_report_id,
            'requested_by' => $staff->user_id,
            'description' => 'Matching repair',
            'maintenance_date' => '2026-11-25',
        ]);
        Maintenance::create([
            'vehicle_id' => $vehicle->vehicle_id,
            'requested_by' => $staff->user_id,
            'description' => 'Unrelated repair',
            'maintenance_date' => '2026-11-25',
        ]);

        foreach (['MRF-0002', 'mrf-0002', ' MRF-0002 ', 'mrf', 'MRF', 'mrf-', 'mrf-0', 'mrf-000', '000'] as $search) {
            $this->actingAs($staff)->get(route('maintenance.index', ['search' => $search]))
                ->assertOk()
                ->assertViewHas('maintenances', fn ($rows) => $rows->getCollection()->pluck('maintenance_id')->all() === [$matching->maintenance_id]);
        }

        $this->get(route('maintenance.index', ['search' => 'MRF-9999']))
            ->assertOk()
            ->assertViewHas('maintenances', fn ($rows) => $rows->isEmpty());
    }

    public function test_maintenance_pagination_preserves_filters_and_has_no_duplicate_records(): void
    {
        $staff = User::factory()->create(['role' => 'staff2']);
        $vehicle = Vehicle::factory()->create();
        $ids = collect();

        for ($index = 0; $index < 12; $index++) {
            $record = Maintenance::create([
                'vehicle_id' => $vehicle->vehicle_id,
                'requested_by' => $staff->user_id,
                'description' => 'Paginated repair',
                'maintenance_date' => '2026-11-25',
                'service_provider' => 'Partner Shop A',
                'is_paid' => false,
            ]);
            $ids->push($record->maintenance_id);
        }

        $filters = ['sort' => 'unpaid', 'service_provider' => 'Partner Shop A'];
        $expected = $ids->reverse()->values();

        $this->actingAs($staff)->get(route('maintenance.index', $filters))
            ->assertOk()
            ->assertSee('Maintenance records pagination')
            ->assertSee('Showing 1 to 10 of 12 maintenance records')
            ->assertViewHas('maintenances', function ($rows) use ($expected) {
                parse_str(parse_url($rows->nextPageUrl(), PHP_URL_QUERY), $query);

                return $rows->getCollection()->pluck('maintenance_id')->all() === $expected->take(10)->all()
                    && $query['sort'] === 'unpaid'
                    && $query['service_provider'] === 'Partner Shop A'
                    && (int) $query['page'] === 2;
            });

        $this->get(route('maintenance.index', $filters + ['page' => 2]))
            ->assertOk()
            ->assertSee('Showing 11 to 12 of 12 maintenance records')
            ->assertViewHas('maintenances', fn ($rows) => $rows->getCollection()->pluck('maintenance_id')->all() === $expected->slice(10)->values()->all());
    }

    public function test_repaired_sort_shows_only_repaired_unpaid_records(): void
    {
        $staff = User::factory()->create(['role' => 'staff2']);
        $vehicle = Vehicle::factory()->create();

        foreach ([
            ['Open repair', false, null],
            ['Repair complete awaiting payment', false, now()],
            ['Paid repair', true, now()],
        ] as [$description, $isPaid, $repairedAt]) {
            Maintenance::create([
                'vehicle_id' => $vehicle->vehicle_id,
                'requested_by' => $staff->user_id,
                'description' => $description,
                'maintenance_date' => '2026-11-25',
                'is_paid' => $isPaid,
                'repaired_at' => $repairedAt,
            ]);
        }

        $this->actingAs($staff)->get(route('maintenance.index', ['sort' => 'repaired']))
            ->assertOk()
            ->assertViewHas('maintenances', fn ($rows) => $rows->getCollection()->pluck('description')->all() === ['Repair complete awaiting payment']);
    }

    public function test_active_maintenance_can_be_filtered_by_date_and_service_provider(): void
    {
        $staff = User::factory()->create(['role' => 'staff2']);
        $vehicle = Vehicle::factory()->create();

        Maintenance::create([
            'vehicle_id' => $vehicle->vehicle_id,
            'requested_by' => $staff->user_id,
            'description' => 'Included active repair',
            'maintenance_date' => '2026-10-15',
            'service_provider' => 'Partner Shop A',
            'total_cost' => 150,
            'is_done' => true,
            'is_paid' => true,
        ]);

        Maintenance::create([
            'vehicle_id' => $vehicle->vehicle_id,
            'requested_by' => $staff->user_id,
            'description' => 'Excluded active repair',
            'maintenance_date' => '2026-09-15',
            'service_provider' => 'Partner Shop B',
            'total_cost' => 100,
            'is_done' => true,
            'is_paid' => true,
        ]);

        $this->actingAs($staff)
            ->get(route('maintenance.index', [
                'date_from' => '2026-10-01',
                'date_to' => '2026-10-31',
                'service_provider' => 'Partner Shop A',
            ]))
            ->assertOk()
            ->assertSee('₱150.00')
            ->assertDontSee('₱100.00');
    }

    public function test_archived_maintenance_can_be_filtered_by_date_and_service_provider(): void
    {
        $staff = User::factory()->create(['role' => 'staff2']);
        $vehicle = Vehicle::factory()->create();

        Maintenance::create([
            'vehicle_id' => $vehicle->vehicle_id,
            'requested_by' => $staff->user_id,
            'description' => 'Included archived repair',
            'maintenance_date' => '2026-08-12',
            'service_provider' => 'Archive Shop',
            'total_cost' => 200,
            'is_done' => true,
            'is_paid' => true,
            'archived_at' => now(),
        ]);

        Maintenance::create([
            'vehicle_id' => $vehicle->vehicle_id,
            'requested_by' => $staff->user_id,
            'description' => 'Excluded archived repair',
            'maintenance_date' => '2026-07-12',
            'service_provider' => 'Other Shop',
            'total_cost' => 200,
            'is_done' => true,
            'is_paid' => true,
            'archived_at' => now(),
        ]);

        $this->actingAs($staff)
            ->get(route('maintenance.archive', [
                'date_from' => '2026-08-01',
                'date_to' => '2026-08-31',
                'service_provider' => 'Archive Shop',
            ]))
            ->assertOk()
            ->assertSee('Included archived repair')
            ->assertDontSee('Excluded archived repair');
    }
}
