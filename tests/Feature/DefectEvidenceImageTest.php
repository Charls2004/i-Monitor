<?php

namespace Tests\Feature;

use App\Models\DefectReport;
use App\Models\DriverVehicleAssignment;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DefectEvidenceImageTest extends TestCase
{
    use RefreshDatabase;

    public function test_critical_report_requires_a_photo_and_authorized_users_can_view_it(): void
    {
        Storage::fake('local');
        $driver = User::factory()->create(['role' => 'driver', 'department' => 'HR']);
        $otherDriver = User::factory()->create(['role' => 'driver', 'department' => 'Engineering']);
        $vehicle = Vehicle::factory()->create(['department' => 'HR']);
        DriverVehicleAssignment::create(['user_id' => $driver->user_id, 'vehicle_id' => $vehicle->vehicle_id]);

        $payload = [
            'vehicle_id' => $vehicle->vehicle_id,
            'defect_date' => now()->toDateString(),
            'severity' => 'critical',
            'description' => 'Brake issue',
            'items' => [['quantity' => 1, 'unit' => 'pc', 'particulars' => 'Brake', 'remarks' => 'Inspect']],
        ];

        $this->actingAs($driver)->postJson(route('driver.defects.store'), $payload)
            ->assertUnprocessable()->assertJsonValidationErrors('evidence_image');
        $this->assertSame(0, DefectReport::count());

        $this->actingAs($driver)->postJson(route('driver.defects.store'), $payload + [
            'evidence_image' => UploadedFile::fake()->image('brake.jpg'),
        ])->assertOk();

        $defect = DefectReport::firstOrFail();
        Storage::disk('local')->assertExists($defect->evidence_image_path);
        $this->actingAs($driver)->get(route('defects.evidence-image', $defect))->assertOk();
        $this->actingAs($otherDriver)->get(route('defects.evidence-image', $defect))->assertForbidden();
    }

    public function test_low_report_can_be_submitted_without_a_photo(): void
    {
        $driver = User::factory()->create(['role' => 'driver', 'department' => 'HR']);
        $vehicle = Vehicle::factory()->create(['department' => 'HR']);
        DriverVehicleAssignment::create(['user_id' => $driver->user_id, 'vehicle_id' => $vehicle->vehicle_id]);

        $this->actingAs($driver)->postJson(route('driver.defects.store'), [
            'vehicle_id' => $vehicle->vehicle_id,
            'defect_date' => now()->toDateString(),
            'severity' => 'low',
            'description' => 'Mirror issue',
            'items' => [['quantity' => 1, 'unit' => 'pc', 'particulars' => 'Mirror', 'remarks' => 'Inspect']],
        ])->assertOk();

        $this->assertNull(DefectReport::firstOrFail()->evidence_image_path);

        $defect = DefectReport::firstOrFail();
        $this->actingAs($driver)->putJson(route('driver.defects.update', $defect), [
            'vehicle_id' => $vehicle->vehicle_id,
            'severity' => 'critical',
            'description' => 'Mirror is now unsafe',
            'items' => [['quantity' => 1, 'unit' => 'pc', 'particulars' => 'Mirror', 'remarks' => 'Replace']],
        ])->assertUnprocessable()->assertJsonValidationErrors('evidence_image');
        $this->assertSame('low', $defect->fresh()->severity);
    }
}
