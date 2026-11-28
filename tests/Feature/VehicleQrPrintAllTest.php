<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class VehicleQrPrintAllTest extends TestCase
{
    use RefreshDatabase;

    public function test_print_view_has_six_qr_codes_per_sheet_and_includes_unserviceable_vehicles(): void
    {
        Storage::fake('public');
        $admin = User::factory()->create(['role' => 'admin']);

        for ($number = 1; $number <= 7; $number++) {
            Vehicle::factory()->create([
                'file_no' => sprintf('FN-%03d', $number),
                'plate_number' => sprintf('PRINT-%03d', $number),
                'status' => $number === 7 ? 'unserviceable' : 'serviceable',
            ]);
        }

        $response = $this->actingAs($admin)->get(route('vehicles.qr.print-all'))->assertOk();
        $html = $response->getContent();

        $this->assertSame(2, substr_count($html, 'class="qr-sheet"'));
        $this->assertSame(7, substr_count($html, 'class="qr-card"'));
        $this->assertSame(7, substr_count($html, 'data:image/png;base64,'));
        $response->assertDontSee('File No.');
        $this->assertStringNotContainsString('qr-card__identifier', $html);
        $response->assertSee('PRINT-007')->assertSee('grid-template-columns: repeat(2,')->assertSee('grid-template-rows: repeat(3,');
    }

    public function test_print_view_is_restricted_to_vehicle_directory_roles(): void
    {
        $staff = User::factory()->create(['role' => 'staff2']);

        $this->actingAs($staff)->get(route('vehicles.qr.print-all'))->assertForbidden();
    }
}
