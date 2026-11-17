<?php

namespace Tests\Feature;

use App\Models\Insurance;
use App\Models\Registration;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class VehicleIdentifierUniquenessTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        Storage::fake('public');

        $this->admin = User::factory()->create(['role' => 'admin']);
    }

    public function test_engine_chassis_and_color_are_required_when_adding_a_vehicle(): void
    {
        $payload = $this->validVehiclePayload([
            'engine_number' => '',
            'chassis_number' => '',
            'color' => '',
        ]);

        $response = $this->actingAs($this->admin)->post(route('vehicles.store'), $payload);

        $response->assertSessionHasErrors(['engine_number', 'chassis_number', 'color']);
        $this->assertDatabaseMissing('vehicles', ['file_no' => $payload['file_no']]);
    }

    public function test_adding_a_vehicle_rejects_identifiers_owned_by_another_vehicle(): void
    {
        $existing = Vehicle::factory()->create([
            'plate_number' => 'ABC-1234',
            'engine_number' => 'ENGINE-100',
            'chassis_number' => 'CHASSIS-100',
            'color' => 'Blue',
        ]);

        Registration::create([
            'vehicle_id' => $existing->vehicle_id,
            'or_number' => 'OR-100',
            'cr_number' => 'CR-100',
            'issue_date' => '2026-01-01',
            'expiry_date' => '2027-01-01',
            'amount' => 0,
        ]);

        Insurance::create([
            'vehicle_id' => $existing->vehicle_id,
            'provider' => 'Provider',
            'policy_number' => 'POLICY-100',
            'issue_date' => '2026-01-01',
            'expiry_date' => '2027-01-01',
            'amount' => 0,
        ]);

        $payload = $this->validVehiclePayload([
            'plate_number' => ' abc-1234 ',
            'engine_number' => ' engine-100 ',
            'chassis_number' => ' chassis-100 ',
            'or_number' => ' or-100 ',
            'cr_number' => ' cr-100 ',
            'insurance_policy_number' => ' policy-100 ',
        ]);

        $response = $this->actingAs($this->admin)->post(route('vehicles.store'), $payload);

        $response->assertSessionHasErrors([
            'plate_number',
            'engine_number',
            'chassis_number',
            'or_number',
            'cr_number',
            'insurance_policy_number',
        ]);
        $this->assertDatabaseMissing('vehicles', ['file_no' => $payload['file_no']]);
    }

    public function test_editing_a_vehicle_rejects_identifiers_owned_by_another_vehicle(): void
    {
        $vehicle = Vehicle::factory()->create([
            'engine_number' => 'ENGINE-MINE',
            'chassis_number' => 'CHASSIS-MINE',
            'color' => 'White',
        ]);
        $other = Vehicle::factory()->create([
            'plate_number' => 'OTHER-100',
            'engine_number' => 'ENGINE-OTHER',
            'chassis_number' => 'CHASSIS-OTHER',
            'color' => 'Black',
        ]);

        Registration::create([
            'vehicle_id' => $other->vehicle_id,
            'or_number' => 'OR-OTHER',
            'cr_number' => 'CR-OTHER',
            'issue_date' => '2026-01-01',
            'expiry_date' => '2027-01-01',
            'amount' => 0,
        ]);
        Insurance::create([
            'vehicle_id' => $other->vehicle_id,
            'provider' => 'Provider',
            'policy_number' => 'POLICY-OTHER',
            'issue_date' => '2026-01-01',
            'expiry_date' => '2027-01-01',
            'amount' => 0,
        ]);

        $response = $this->actingAs($this->admin)->put(route('vehicles.update', $vehicle), [
            'file_no' => $vehicle->file_no,
            'plate_number' => $other->plate_number,
            'vehicle_type' => 'four_wheels',
            'specific_vehicle_type' => 'Sedan',
            'classification_model' => 'Toyota Vios',
            'assigned_to' => 'GSO Carmen',
            'status' => 'serviceable',
            'engine_number' => $other->engine_number,
            'chassis_number' => $other->chassis_number,
            'color' => 'White',
            'or_number' => 'OR-OTHER',
            'cr_number' => 'CR-OTHER',
            'registration_issue_date' => '2026-01-01',
            'registration_expiry_date' => '2027-01-01',
            'insurance_policy_number' => 'POLICY-OTHER',
        ]);

        $response->assertSessionHasErrors([
            'plate_number',
            'engine_number',
            'chassis_number',
            'or_number',
            'cr_number',
            'insurance_policy_number',
        ]);
    }

    public function test_registration_and_insurance_renewals_reject_numbers_owned_by_another_vehicle(): void
    {
        $owner = Vehicle::factory()->create();
        $target = Vehicle::factory()->create();

        Registration::create([
            'vehicle_id' => $owner->vehicle_id,
            'or_number' => 'OR-LOCKED',
            'cr_number' => 'CR-LOCKED',
            'issue_date' => '2026-01-01',
            'expiry_date' => '2027-01-01',
            'amount' => 0,
        ]);
        Insurance::create([
            'vehicle_id' => $owner->vehicle_id,
            'provider' => 'Provider',
            'policy_number' => 'POLICY-LOCKED',
            'issue_date' => '2026-01-01',
            'expiry_date' => '2027-01-01',
            'amount' => 0,
        ]);

        $registrationResponse = $this->actingAs($this->admin)->post(route('vehicle-documents.registration.store'), [
            'vehicle_id' => $target->vehicle_id,
            'or_number' => 'or-locked',
            'cr_number' => 'cr-locked',
            'issue_date' => '2027-01-02',
            'expiry_date' => '2028-01-02',
            'amount' => 1000,
            'or_document' => UploadedFile::fake()->create('or.jpg', 100, 'image/jpeg'),
        ]);

        $registrationResponse->assertSessionHasErrors(['or_number', 'cr_number']);

        $insuranceResponse = $this->actingAs($this->admin)->post(route('vehicle-documents.insurance.store'), [
            'vehicle_id' => $target->vehicle_id,
            'provider' => 'Provider',
            'policy_number' => 'policy-locked',
            'issue_date' => '2027-01-02',
            'expiry_date' => '2028-01-02',
            'amount' => 1000,
            'insurance_document' => UploadedFile::fake()->create('policy.jpg', 100, 'image/jpeg'),
        ]);

        $insuranceResponse->assertSessionHasErrors(['policy_number']);
        $this->assertDatabaseCount('registrations', 1);
        $this->assertDatabaseCount('insurances', 1);
    }

    private function validVehiclePayload(array $overrides = []): array
    {
        return array_merge([
            'file_no' => 'FILE-NEW-100',
            'plate_number' => 'NEW-100',
            'vehicle_type' => 'four_wheels',
            'specific_vehicle_type' => 'Sedan',
            'classification_model' => 'Toyota Vios',
            'assigned_to' => 'GSO Carmen',
            'status' => 'serviceable',
            'engine_number' => 'ENGINE-NEW-100',
            'chassis_number' => 'CHASSIS-NEW-100',
            'color' => 'White',
            'vehicle_image' => UploadedFile::fake()->create('vehicle.jpg', 100, 'image/jpeg'),
            'or_document' => UploadedFile::fake()->create('or.jpg', 100, 'image/jpeg'),
            'cr_document' => UploadedFile::fake()->create('cr.jpg', 100, 'image/jpeg'),
            'or_number' => 'OR-NEW-100',
            'cr_number' => 'CR-NEW-100',
            'registration_issue_date' => '2026-01-01',
            'registration_expiry_date' => '2027-01-01',
        ], $overrides);
    }
}
