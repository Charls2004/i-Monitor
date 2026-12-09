<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DriverReportTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_due_report_includes_quarter_renewals_and_uses_assigned_to(): void
    {
        $this->travelTo(\Carbon\Carbon::parse('2026-12-02 10:00:00'));
        $staff = $this->user('staff1', 'staff-driver-report@test.com');
        $driver = $this->user('driver', 'driver-report@test.com');
        $vehicle = Vehicle::factory()->create([
            'vehicle_type' => 'motorcycle',
            'specific_vehicle_type' => 'Scooter',
            'plate_number' => 'SCO-123',
            'assigned_to' => 'Registration Office',
            'remarks' => 'In service',
            'created_at' => '2025-01-01',
        ]);
        $vehicle->registrations()->create([
            'or_number' => 'OR-123',
            'cr_number' => 'CR-123',
            'issue_date' => '2026-11-15',
            'expiry_date' => '2027-11-15',
            'amount' => 1000,
        ]);
        $dueVehicle = Vehicle::factory()->create([
            'specific_vehicle_type' => 'Pickup',
            'plate_number' => 'DUE-456',
            'assigned_to' => 'Road Unit',
        ]);
        $dueVehicle->driverAssignments()->create(['user_id' => $driver->user_id]);
        $dueVehicle->registrations()->create([
            'or_number' => 'OR-456',
            'cr_number' => 'CR-456',
            'issue_date' => '2025-12-01',
            'expiry_date' => '2026-12-15',
            'amount' => 1000,
        ]);

        $preview = $this->actingAs($staff)->getJson(route('reports.preview', ['type' => 'driver']));
        $preview->assertOk()->assertJsonPath('rows.1.1', 'Pickup')
            ->assertJsonPath('rows.1.2', 'DUE-456')
            ->assertJsonPath('rows.1.3', '2026-12-15')
            ->assertJsonPath('headings.4', 'Assigned To')
            ->assertJsonPath('rows.1.4', 'Road Unit')
            ->assertJsonPath('rows.1.5', 'To be renewed')
            ->assertJsonPath('totals.vehicles', 2)
            ->assertJsonPath('totals.renewed', 1)
            ->assertJsonPath('totals.due', 1);

        $this->actingAs($staff)->get(route('reports.export', ['type' => 'driver']))
            ->assertOk()->assertDownload('driver_quarterly_report.xlsx');

        $this->actingAs($staff)->getJson(route('reports.preview', ['type' => 'driver', 'period' => 'monthly']))
            ->assertJsonPath('totals.vehicles', 1);

    }

    public function test_staff2_cannot_download_driver_report(): void
    {
        $staff = $this->user('staff2', 'staff2-driver-report@test.com');

        $this->actingAs($staff)->get(route('reports.export', ['type' => 'driver']))->assertForbidden();
    }

    public function test_both_due_reports_are_visible_only_to_staff1_and_reject_direct_admin_requests(): void
    {
        $staff = $this->user('staff1', 'staff1-due-access@test.com');
        $admin = $this->user('admin', 'admin-due-access@test.com');
        $otherStaff = $this->user('staff2', 'staff2-due-access@test.com');

        $this->actingAs($staff)->get(route('reports.index'))
            ->assertSee('<option value="driver">Registration Due Report</option>', false)
            ->assertSee('<option value="insurance_due">Insurance Due Report</option>', false)
            ->assertDontSee('<option value="expense">Expense Reports</option>', false);

        $this->actingAs($staff)->get(route('reports.export', ['type' => 'expense']))->assertForbidden();
        $this->actingAs($staff)->get(route('reports.preview', ['type' => 'expense']))->assertForbidden();

        foreach ([$admin, $otherStaff] as $user) {
            $this->actingAs($user)->get(route('reports.index'))
                ->assertDontSee('Download Registration Due Report')
                ->assertDontSee('Download Insurance Due Report');

            foreach (['driver', 'insurance_due'] as $type) {
                $this->actingAs($user)->get(route('reports.export', ['type' => $type]))->assertForbidden();
                $this->actingAs($user)->get(route('reports.preview', ['type' => $type]))->assertForbidden();
            }
        }
    }

    public function test_insurance_due_report_uses_insurance_dates_instead_of_registration_dates(): void
    {
        $this->travelTo(\Carbon\Carbon::parse('2026-12-02 10:00:00'));
        $staff = $this->user('staff1', 'staff-insurance-due@test.com');
        $vehicle = Vehicle::factory()->create(['specific_vehicle_type' => 'Scooter', 'assigned_to' => 'Transport Unit']);
        $vehicle->registrations()->create([
            'or_number' => 'OR-INS-1', 'cr_number' => 'CR-INS-1',
            'issue_date' => '2025-01-01', 'expiry_date' => '2028-01-01', 'amount' => 1000,
        ]);
        $vehicle->insurances()->create([
            'provider' => 'Sample Insurer', 'policy_number' => 'POL-1',
            'issue_date' => '2025-12-10', 'expiry_date' => '2026-12-10', 'amount' => 500,
        ]);
        $expiredVehicle = Vehicle::factory()->create();
        $expiredVehicle->insurances()->create([
            'provider' => 'Sample Insurer', 'policy_number' => 'POL-OLD',
            'issue_date' => '2025-11-30', 'expiry_date' => '2026-12-01', 'amount' => 500,
        ]);

        $this->actingAs($staff)->getJson(route('reports.preview', ['type' => 'insurance_due']))
            ->assertOk()
            ->assertJsonPath('headings.3', 'Insurance Due')
            ->assertJsonPath('headings.4', 'Assigned To')
            ->assertJsonPath('rows.0.1', 'Scooter')
            ->assertJsonPath('rows.0.3', '2026-12-10')
            ->assertJsonPath('rows.0.4', 'Transport Unit')
            ->assertJsonPath('rows.0.5', 'To be renewed')
            ->assertJsonPath('totals.vehicles', 2)
            ->assertJsonPath('totals.renewed', 0)
            ->assertJsonPath('totals.due', 2);

        $this->actingAs($staff)->get(route('reports.export', ['type' => 'insurance_due']))
            ->assertOk()->assertDownload('insurance_due_quarterly_report.xlsx');

        $vehicle->insurances()->create([
            'provider' => 'Sample Insurer', 'policy_number' => 'POL-2',
            'issue_date' => '2026-12-02', 'expiry_date' => '2027-12-02', 'amount' => 500,
        ]);
        $this->actingAs($staff)->getJson(route('reports.preview', ['type' => 'insurance_due', 'period' => 'monthly']))
            ->assertJsonPath('totals.vehicles', 2)
            ->assertJsonPath('totals.records', 2)
            ->assertJsonPath('totals.renewed', 1)
            ->assertJsonPath('totals.due', 1);
    }

    public function test_due_reports_use_only_latest_documents_and_show_renewal_status(): void
    {
        $this->withoutMiddleware(\Illuminate\Routing\Middleware\ThrottleRequests::class);
        $this->travelTo(\Carbon\Carbon::parse('2026-12-03 10:00:00'));
        $staff = $this->user('staff1', 'period-report@test.com');
        $this->actingAs($staff);

        foreach (['driver' => 'registrations', 'insurance_due' => 'insurances'] as $type => $relation) {
            $dates = [
                ['2025-12-01', '2026-12-01', 'Expired'],
                ['2025-12-31', '2026-12-31', 'To be renewed'],
                ['2026-12-02', '2027-12-02', 'Renewed (2026-12-02)'],
            ];
            foreach ($dates as $index => [$issue, $expiry, $status]) {
                $vehicle = Vehicle::factory()->create(['remarks' => 'To Repair']);
                $identity = $relation === 'registrations'
                    ? ['or_number' => "OR-{$index}", 'cr_number' => "CR-{$index}"]
                    : ['provider' => 'Test insurer', 'policy_number' => "POL-{$index}"];
                $vehicle->{$relation}()->create($identity + [
                    'issue_date' => '2024-12-01', 'expiry_date' => '2026-11-20', 'amount' => 500,
                ]);
                $vehicle->{$relation}()->create($identity + [
                    'issue_date' => $issue, 'expiry_date' => $expiry, 'amount' => 500,
                ]);
            }
            // An old expiry in the period must not bring back a superseded document.
            $outsideVehicle = Vehicle::factory()->create();
            foreach ([['2025-01-01', '2026-12-01'], ['2027-01-01', '2028-01-01']] as [$issue, $expiry]) {
                $outsideVehicle->{$relation}()->create($identity + [
                    'issue_date' => $issue, 'expiry_date' => $expiry, 'amount' => 500,
                ]);
            }

            foreach (['monthly', 'quarterly', 'yearly'] as $period) {
                $response = $this->getJson(route('reports.preview', ['type' => $type, 'period' => $period]));
                $response->assertOk()->assertJsonPath('totals.vehicles', 3)
                    ->assertJsonPath('totals.records', 3)
                    ->assertJsonPath('totals.renewed', 1)
                    ->assertJsonPath('totals.due', 2)
                    ->assertJsonCount(3, 'rows')
                    ->assertJsonCount(6, 'headings');
                foreach ($response->json('rows') as $index => $row) {
                    $this->assertCount(6, $row);
                    $this->assertSame($dates[$index][1], $row[3]);
                    $this->assertSame('To Repair; ' . $dates[$index][2], $row[5]);
                }
                $this->get(route('reports.export', ['type' => $type, 'period' => $period]))
                    ->assertOk()->assertDownload("{$type}_{$period}_report.xlsx");
            }
            $this->assertSame('To Repair', $vehicle->fresh()->remarks);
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
