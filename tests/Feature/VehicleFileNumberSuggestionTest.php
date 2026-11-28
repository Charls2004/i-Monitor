<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Vehicle;
use App\Services\VehicleFileNumberSuggester;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class VehicleFileNumberSuggestionTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->create(['role' => 'admin']);
    }

    public function test_empty_directory_and_latest_non_numeric_file_number_have_no_suggestion(): void
    {
        $this->actingAs($this->admin)
            ->getJson(route('vehicles.file-no-suggestion'))
            ->assertOk()->assertJsonPath('last_file_no', null)->assertJsonPath('suggested_file_no', null);

        Vehicle::factory()->create(['file_no' => 'ABC']);
        $this->getJson(route('vehicles.file-no-suggestion'))
            ->assertOk()->assertJsonPath('last_file_no', 'ABC')->assertJsonPath('suggested_file_no', null);
    }

    public function test_trailing_numbers_increment_without_losing_prefix_or_leading_zeroes(): void
    {
        $suggester = app(VehicleFileNumberSuggester::class);
        foreach (['001' => '002', '009' => '010', '0019' => '0020',
            'abc1' => 'abc2', 'FN-001' => 'FN-002', 'FA-0001' => 'FA-0002',
            'FN-999' => 'FN-1000'] as $last => $expected) {
            $this->assertSame($expected, $suggester->nextAvailableAfter($last));
        }
    }

    public function test_latest_vehicle_by_creation_time_includes_unserviceable_and_skips_used_number(): void
    {
        $older = Vehicle::factory()->create(['file_no' => 'FN-999', 'status' => 'serviceable']);
        $latest = Vehicle::factory()->create(['file_no' => 'FN-001', 'status' => 'unserviceable']);
        Vehicle::factory()->create(['file_no' => 'FN-002']);
        Vehicle::factory()->create(['file_no' => 'FN-003']);

        DB::table('vehicles')->where('vehicle_id', $older->vehicle_id)->update(['created_at' => '2026-01-01 00:00:00']);
        DB::table('vehicles')->where('vehicle_id', $latest->vehicle_id)->update(['created_at' => '2026-12-01 00:00:00']);

        $this->actingAs($this->admin)
            ->getJson(route('vehicles.file-no-suggestion'))
            ->assertOk()->assertJsonPath('last_file_no', 'FN-001')
            ->assertJsonPath('suggested_file_no', 'FN-004');
    }

    public function test_duplicate_file_number_is_rejected_with_next_available_number(): void
    {
        Storage::fake('public');
        Vehicle::factory()->create(['file_no' => 'FN-001']);
        Vehicle::factory()->create(['file_no' => 'FN-002']);

        $this->actingAs($this->admin)->postJson(route('vehicles.store'), [
            'file_no' => 'FN-001',
            'vehicle_type' => 'floater',
            'specific_vehicle_type' => 'Excavator',
            'classification_model' => 'Model A',
            'assigned_to' => 'GSO',
            'status' => 'serviceable',
            'engine_number' => 'ENGINE-NEW-1',
            'chassis_number' => 'CHASSIS-NEW-1',
            'color' => 'Blue',
            'vehicle_image' => UploadedFile::fake()->image('vehicle.jpg'),
        ])->assertUnprocessable()
            ->assertJsonValidationErrors('file_no')
            ->assertJsonPath('errors.file_no.0', 'This File No. is already used. Try FN-003.');

        $this->assertDatabaseCount('vehicles', 2);
    }
}
