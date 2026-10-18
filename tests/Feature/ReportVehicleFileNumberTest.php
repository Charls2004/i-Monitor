<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReportVehicleFileNumberTest extends TestCase
{
    use RefreshDatabase;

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
}
