<?php

namespace Tests\Feature;

use App\Models\FuelWithdrawalSlip;
use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WithdrawalSlipPrintTest extends TestCase
{
    use RefreshDatabase;

    public function test_authorized_fuel_staff_can_print_the_slip_with_driver_trip_ticket(): void
    {
        $fuelStaff = User::factory()->create(['role' => 'fuel_staff', 'is_active' => true]);
        $driver = User::factory()->create(['role' => 'driver', 'is_active' => true]);
        $head = User::factory()->create([
            'role' => 'department_head',
            'name' => 'Maria Department Head',
            'is_active' => true,
        ]);
        $slip = $this->slip($driver);
        $slip->update(['dept_head_id' => $head->user_id, 'passenger_name' => 'Ana Passenger', 'destinations' => 'Municipal Hall']);

        $response = $this->actingAs($fuelStaff)->get(route('fuel.withdrawal-slip.print', $slip));

        $response->assertOk();
        $response->assertSee("DRIVER'S TRIP TICKET", false);
        $response->assertSee('Province of Davao del Norte');
        $response->assertSee('MUNICIPALITY OF CARMEN');
        $response->assertSee('Juan Dela Cruz');
        $response->assertSee('ABC-1234');
        $response->assertSee('Ana Passenger');
        $response->assertSee('Municipal Hall');
        $response->assertDontSee('WITHDRAWAL SLIP');
        $response->assertSee('class="ticket-cut-line"', false);
        $response->assertDontSee('CUT HERE');
        $response->assertSee('REQUEST REF. NO.');
        $response->assertSee('#0123');
        $response->assertSee('OFFICIAL FIELD INSPECTION');
        $response->assertSee('MARIA DEPARTMENT HEAD');
        $response->assertSee(asset('images/main-report.png'), false);
    }

    public function test_guest_is_redirected_from_the_withdrawal_slip_print_page(): void
    {
        $driver = User::factory()->create(['role' => 'driver', 'is_active' => true]);
        $slip = $this->slip($driver);

        $this->get(route('fuel.withdrawal-slip.print', $slip))
            ->assertRedirect(route('login'));
    }

    public function test_download_returns_a_trip_ticket_pdf(): void
    {
        $fuelStaff = User::factory()->create(['role' => 'fuel_staff', 'is_active' => true]);
        $driver = User::factory()->create(['role' => 'driver', 'is_active' => true]);
        $slip = $this->slip($driver);

        $response = $this->actingAs($fuelStaff)->get(route('fuel.withdrawal-slip.download', $slip));

        $response->assertOk();
        $this->assertSame('application/pdf', $response->headers->get('content-type'));
        $this->assertStringContainsString('driver-trip-ticket-0123.pdf', $response->headers->get('content-disposition'));
        $this->assertStringStartsWith('%PDF-', $response->getContent());
    }

    public function test_unrelated_driver_cannot_print_another_drivers_withdrawal_slip(): void
    {
        $owner = User::factory()->create(['role' => 'driver', 'is_active' => true]);
        $unrelatedDriver = User::factory()->create(['role' => 'driver', 'is_active' => true]);
        $slip = $this->slip($owner);

        $this->actingAs($unrelatedDriver)
            ->get(route('fuel.withdrawal-slip.print', $slip))
            ->assertForbidden();
    }

    public function test_legacy_slip_with_missing_approver_still_prints(): void
    {
        $fuelStaff = User::factory()->create([
            'role' => 'fuel_staff',
            'name' => 'Actual Fuel Staff',
            'is_active' => true,
        ]);
        $driver = User::factory()->create(['role' => 'driver', 'is_active' => true]);
        $slip = $this->slip($driver);
        $slip->update(['approved_by' => null]);
        ActivityLog::create([
            'user_id' => $fuelStaff->user_id,
            'action' => 'withdrawal_slip_approve',
            'description' => 'Approved withdrawal slip #0123',
        ]);

        $this->actingAs($fuelStaff)
            ->get(route('fuel.withdrawal-slip.print', $slip))
            ->assertOk()
            ->assertSee("DRIVER'S TRIP TICKET", false);
    }

    public function test_admin_final_approval_still_prints_trip_ticket(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'name' => 'System Admin',
            'is_active' => true,
        ]);
        $fuelStaff = User::factory()->create([
            'role' => 'fuel_staff',
            'name' => 'Default Fuel Staff',
            'is_active' => true,
        ]);
        $driver = User::factory()->create(['role' => 'driver', 'is_active' => true]);
        $slip = $this->slip($driver);
        $slip->update(['status' => 'pending_staff', 'approved_by' => null]);

        $this->actingAs($admin)
            ->patch(route('fuel.withdrawal-slip.approve', $slip))
            ->assertRedirect();

        $this->assertSame($fuelStaff->name, $slip->fresh()->approved_by);

        $this->actingAs($admin)
            ->get(route('fuel.withdrawal-slip.print', $slip))
            ->assertOk()
            ->assertSee("DRIVER'S TRIP TICKET", false)
            ->assertDontSee(strtoupper($admin->name));
    }

    public function test_noted_name_uses_department_head_who_created_cross_department_request(): void
    {
        $fuelStaff = User::factory()->create(['role' => 'fuel_staff', 'is_active' => true]);
        $driver = User::factory()->create(['role' => 'driver', 'department' => 'HR', 'is_active' => true]);
        $creatorHead = User::factory()->create([
            'role' => 'department_head',
            'name' => 'GSO Requesting Head',
            'department' => 'GSO',
            'is_active' => true,
        ]);
        $otherHead = User::factory()->create([
            'role' => 'department_head',
            'name' => 'HR Department Head',
            'department' => 'HR',
            'is_active' => true,
        ]);
        $slip = $this->slip($driver);
        $slip->update([
            'created_by' => $creatorHead->user_id,
            'created_by_role' => 'department_head',
            'dept_head_id' => $otherHead->user_id,
            'requesting_department_id' => $creatorHead->department_id,
            'driver_home_department_id' => $driver->department_id,
        ]);

        $this->actingAs($fuelStaff)
            ->get(route('fuel.withdrawal-slip.print', $slip))
            ->assertOk()
            ->assertSee('GSO REQUESTING HEAD')
            ->assertDontSee('HR DEPARTMENT HEAD');
    }

    private function slip(User $driver): FuelWithdrawalSlip
    {
        return FuelWithdrawalSlip::create([
            'slip_number' => '0123',
            'date' => '2026-10-31',
            'charged_to' => 'M.O',
            'driver_name' => 'Juan Dela Cruz',
            'plate_number' => 'ABC-1234',
            'approved_by' => 'Fuel Staff Approver',
            'issued_by' => 'Fuel Staff',
            'quantity' => 25,
            'unit' => 'LITERS',
            'particulars' => 'XCS',
            'purpose' => 'Official field inspection',
            'user_id' => $driver->user_id,
            'status' => 'approved',
        ]);
    }
}
