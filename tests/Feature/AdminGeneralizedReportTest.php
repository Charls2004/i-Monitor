<?php

namespace Tests\Feature;

use App\Models\Maintenance;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminGeneralizedReportTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_sees_generalized_visual_report_and_can_download_pdf(): void
    {
        $admin = $this->user('admin', 'admin-general-report@test.com');
        $vehicle = Vehicle::create([
            'file_no' => 'GR-001',
            'plate_number' => 'GEN-001',
            'vehicle_type' => 'four_wheels',
            'classification_model' => 'General Service Vehicle',
            'assigned_to' => 'GSO',
            'status' => 'serviceable',
        ]);
        $vehicle->registrations()->create([
            'or_number' => 'OR-GR-001',
            'cr_number' => 'CR-GR-001',
            'issue_date' => now()->subYear(),
            'expiry_date' => now()->addDays(10),
            'amount' => 1000,
        ]);
        Maintenance::create([
            'vehicle_id' => $vehicle->vehicle_id,
            'description' => 'General service',
            'total_cost' => 2500,
            'maintenance_date' => now(),
            'is_done' => true,
            'is_paid' => false,
        ]);

        $this->actingAs($admin)->get(route('reports.index'))
            ->assertOk()
            ->assertSee('Fleet Performance Summary')
            ->assertSee('Registration and insurance compliance')
            ->assertSee('Six-month total')
            ->assertSee('Download PDF')
            ->assertSee('1 serviceable')
            ->assertDontSee('Report Settings')
            ->assertDontSee('Download Excel Report');

        $this->actingAs($admin)->get(route('reports.general.pdf', ['period' => 'yearly']))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf')
            ->assertDownload('generalized_fleet_yearly_report.pdf');
    }

    public function test_generalized_pdf_is_admin_only_and_hidden_from_staff_reports(): void
    {
        foreach (['staff1', 'staff2'] as $role) {
            $staff = $this->user($role, $role.'-general-report@test.com');

            $this->actingAs($staff)->get(route('reports.index'))
                ->assertOk()
                ->assertDontSee('Fleet Performance Summary')
                ->assertDontSee('Six-month total')
                ->assertSee('Report Settings')
                ->assertSee('Download Excel Report');

            $this->actingAs($staff)->get(route('reports.general.pdf'))
                ->assertForbidden();
        }
    }

    private function user(string $role, string $email): User
    {
        return User::create([
            'name' => ucfirst($role).' Report User',
            'email' => $email,
            'password' => bcrypt('password'),
            'role' => $role,
        ]);
    }
}
