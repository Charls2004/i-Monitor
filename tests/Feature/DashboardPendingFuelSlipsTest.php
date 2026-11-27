<?php

namespace Tests\Feature;

use App\Models\FuelWithdrawalSlip;
use App\Models\User;
use App\Models\Vehicle;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class DashboardPendingFuelSlipsTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_version_changes_when_fleet_data_changes(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $this->get(route('dashboard.version'))->assertRedirect(route('login'));

        $before = $this->actingAs($admin)->get(route('dashboard.version'))
            ->assertOk()
            ->json('version');

        Vehicle::factory()->create();

        $after = $this->get(route('dashboard.version'))->assertOk()->json('version');
        $this->assertNotSame($before, $after);
    }

    protected function setUp(): void
    {
        parent::setUp();

        $pdo = DB::connection()->getPdo();
        if (method_exists($pdo, 'sqliteCreateFunction')) {
            $pdo->sqliteCreateFunction('DATE_FORMAT', fn ($date, $format) => Carbon::parse($date)->format('Y-m'), 2);
            $pdo->sqliteCreateFunction('MONTH', fn ($date) => Carbon::parse($date)->month, 1);
        }
    }

    public function test_admin_dashboard_uses_the_same_actionable_slips_as_the_sidebar_badge(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $driver = User::factory()->create(['role' => 'driver']);

        foreach (['pending_dept_head', 'pending_staff', 'pending'] as $index => $status) {
            $this->slip($driver, $status, 'DASH-'.($index + 1));
        }

        $this->slip($driver, 'approved', 'DASH-4');
        $this->slip($driver, 'declined', 'DASH-5');
        $this->slip($driver, 'pending_staff', 'DASH-6', ['is_archived' => true]);
        $this->slip($driver, 'pending_staff', 'DASH-7', ['issued_by' => null]);

        $response = $this->actingAs($admin)->get(route('dashboard'));

        $response->assertOk()
            ->assertSee('3 Pending')
            ->assertSee('DASH-1')
            ->assertSee('DASH-2')
            ->assertSee('DASH-3')
            ->assertDontSee('DASH-4')
            ->assertDontSee('DASH-5')
            ->assertDontSee('DASH-6')
            ->assertDontSee('DASH-7');

        $this->assertCount(3, $response->viewData('pendingFuelSlips'));
    }

    private function slip(User $driver, string $status, string $number, array $overrides = []): FuelWithdrawalSlip
    {
        return FuelWithdrawalSlip::create(array_merge([
            'slip_number' => $number,
            'date' => now()->toDateString(),
            'driver_name' => $driver->name,
            'issued_by' => 'Test issuer',
            'quantity' => 10,
            'unit' => 'LITERS',
            'particulars' => 'Diesel',
            'is_archived' => false,
            'status' => $status,
            'user_id' => $driver->user_id,
            'created_by' => $driver->user_id,
            'created_by_role' => 'driver',
        ], $overrides));
    }
}
