<?php

namespace Tests\Feature;

use App\Models\FuelWithdrawalSlip;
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
        $slip = $this->slip($driver);

        $response = $this->actingAs($fuelStaff)->get(route('fuel.withdrawal-slip.print', $slip));

        $response->assertOk();
        $response->assertSee("DRIVER'S TRIP TICKET", false);
        $response->assertSee('Province of Davao del Norte');
        $response->assertSee('MUNICIPALITY OF CARMEN');
        $response->assertSee('Juan Dela Cruz');
        $response->assertSee('ABC-1234');
        $response->assertSee(asset('images/main-report.png'), false);
    }

    public function test_guest_is_redirected_from_the_withdrawal_slip_print_page(): void
    {
        $driver = User::factory()->create(['role' => 'driver', 'is_active' => true]);
        $slip = $this->slip($driver);

        $this->get(route('fuel.withdrawal-slip.print', $slip))
            ->assertRedirect(route('login'));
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

    private function slip(User $driver): FuelWithdrawalSlip
    {
        return FuelWithdrawalSlip::create([
            'slip_number' => '0123',
            'date' => '2026-10-31',
            'charged_to' => 'M.O',
            'driver_name' => 'Juan Dela Cruz',
            'plate_number' => 'ABC-1234',
            'approved_by' => 'Leonidas R. Bahague',
            'issued_by' => 'Fuel Staff',
            'quantity' => 25,
            'unit' => 'LITERS',
            'particulars' => 'XCS',
            'purpose' => 'Official travel',
            'user_id' => $driver->user_id,
            'status' => 'approved',
        ]);
    }
}
