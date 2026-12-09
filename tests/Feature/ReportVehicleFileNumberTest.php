<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReportVehicleFileNumberTest extends TestCase
{
    use RefreshDatabase;

    public function test_vehicle_report_excludes_unserviceable_vehicles_unless_requested(): void
    {
        $staff = User::factory()->create(['role' => 'staff1']);
        Vehicle::factory()->create(['file_no' => '001', 'status' => 'serviceable']);
        Vehicle::factory()->create(['file_no' => '002', 'status' => 'unserviceable']);
        $this->actingAs($staff);

        foreach (['four_wheels', 'all'] as $category) {
            foreach ([null, '0', '1'] as $includeUnserviceable) {
                $filters = ['type' => 'vehicle', 'period' => 'all', 'category' => $category];
                if ($includeUnserviceable !== null) {
                    $filters['include_unserviceable'] = $includeUnserviceable;
                }
                $response = $this->getJson(route('reports.preview', $filters))->assertOk();
                $rows = $category === 'all'
                    ? $response->json('groups.1.rows')
                    : $response->json('rows');
                $this->assertSame($includeUnserviceable === '1' ? ['001', '002'] : ['001'], array_column($rows, 0));
            }
        }
    }

    public function test_registration_and_insurance_previews_use_the_vehicle_file_number(): void
    {
        $staff = User::factory()->create(['role' => 'staff1']);
        $vehicle = Vehicle::factory()->create(['file_no' => '007']);
        $vehicle->registrations()->create([
            'or_number' => 'OR-007',
            'cr_number' => 'CR-007',
            'issue_date' => '2026-01-01',
            'expiry_date' => '2027-01-01',
            'amount' => 0,
        ]);
        $vehicle->insurances()->create([
            'provider' => 'Test Provider',
            'policy_number' => 'POL-007',
            'issue_date' => '2026-01-01',
            'expiry_date' => '2027-01-01',
            'amount' => 0,
        ]);

        foreach (['registration', 'insurance'] as $type) {
            $this->actingAs($staff)->getJson(route('reports.preview', [
                'type' => $type,
                'period' => 'all',
            ]))->assertOk()
                ->assertJsonPath('fileNoColumn', true)
                ->assertJsonPath('headings.0', 'FILE NO.')
                ->assertJsonPath('rows.0.0', '007');
        }
    }

    public function test_vehicle_preview_uses_file_numbers_in_natural_order(): void
    {
        $admin = User::create([
            'name' => 'Report Admin',
            'email' => 'reports@test.com',
            'password' => bcrypt('password'),
            'role' => 'admin',
        ]);

        foreach ([
            [
                'file_no' => '10',
                'plate_number' => 'ZZZ-010',
                'classification_model' => 'Alpha Model',
                'assigned_to' => 'Zeta Office',
                'registration_due' => '2027-02-01',
                'insurance_due' => '2027-01-01',
            ],
            [
                'file_no' => '2',
                'plate_number' => 'AAA-002',
                'classification_model' => 'Zulu Model',
                'assigned_to' => 'Alpha Office',
                'registration_due' => '2027-01-01',
                'insurance_due' => '2027-02-01',
            ],
        ] as $vehicle) {
            $createdVehicle = Vehicle::create([
                'file_no' => $vehicle['file_no'],
                'plate_number' => $vehicle['plate_number'],
                'vehicle_type' => 'motorcycle',
                'classification_model' => $vehicle['classification_model'],
                'assigned_to' => $vehicle['assigned_to'],
                'status' => 'serviceable',
            ]);

            $createdVehicle->registrations()->create([
                'or_number' => 'OR-'.$vehicle['file_no'],
                'cr_number' => 'CR-'.$vehicle['file_no'],
                'issue_date' => '2026-01-01',
                'expiry_date' => $vehicle['registration_due'],
                'amount' => 0,
            ]);
            $createdVehicle->insurances()->create([
                'provider' => 'Test Provider',
                'policy_number' => 'POL-'.$vehicle['file_no'],
                'issue_date' => '2026-01-01',
                'expiry_date' => $vehicle['insurance_due'],
                'amount' => 0,
            ]);
        }

        $response = $this->actingAs($admin)->getJson(route('reports.preview', [
            'type' => 'vehicle',
            'period' => 'all',
            'category' => 'motorcycle',
        ]));

        $response->assertOk()
            ->assertJsonPath('headings.0', 'FILE NO.')
            ->assertJsonPath('rows.0.0', '2')
            ->assertJsonPath('rows.1.0', '10');

        foreach ([
            'model' => '10',
            'plate_number' => '2',
            'registration_due' => '2',
            'insurance_due' => '10',
            'office_department' => '2',
        ] as $sort => $expectedFirstFileNumber) {
            $this->actingAs($admin)->getJson(route('reports.preview', [
                'type' => 'vehicle',
                'period' => 'all',
                'category' => 'motorcycle',
                'sort' => $sort,
            ]))->assertOk()->assertJsonPath('rows.0.0', $expectedFirstFileNumber);
        }
    }

    public function test_floater_preview_uses_serial_number_then_engine_number(): void
    {
        $staff = User::create([
            'name' => 'Registration Staff',
            'email' => 'floater-reports@test.com',
            'password' => bcrypt('password'),
            'role' => 'staff1',
        ]);

        Vehicle::create([
            'file_no' => '18',
            'vehicle_type' => 'floater',
            'specific_vehicle_type' => 'Backhoe',
            'classification_model' => 'Caterpillar 428F2',
            'assigned_to' => 'Engineering Office',
            'engine_number' => 'ENGINE-018',
            'chassis_number' => 'SERIAL-018',
            'status' => 'serviceable',
        ]);

        Vehicle::create([
            'file_no' => '19',
            'vehicle_type' => 'floater',
            'specific_vehicle_type' => 'Roller',
            'classification_model' => 'Komatsu WA100',
            'assigned_to' => 'Public Works Office',
            'engine_number' => 'ENGINE-019',
            'status' => 'serviceable',
        ]);

        $response = $this->actingAs($staff)->getJson(route('reports.preview', [
            'type' => 'vehicle',
            'period' => 'all',
            'category' => 'floater',
        ]));

        $response->assertOk()
            ->assertJsonPath('headings.3', 'Serial Number / Engine Number')
            ->assertJsonPath('rows.0.3', 'SERIAL-018')
            ->assertJsonPath('rows.1.3', 'ENGINE-019');
    }
}
