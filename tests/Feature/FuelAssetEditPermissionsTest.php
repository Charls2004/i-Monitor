<?php

namespace Tests\Feature;

use App\Models\FuelStaffAsset;
use App\Models\FuelServiceCategory;
use App\Models\User;
use App\Models\Vehicle;
use App\Support\FuelServiceCategories;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class FuelAssetEditPermissionsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
    }

    public function test_fuel_staff_can_change_only_the_fuel_service_category(): void
    {
        [$fuelStaff, $vehicle] = $this->managedVehicle();

        $response = $this->actingAs($fuelStaff)->put(route('fuel.assets.update', $vehicle), [
            'fuel_service_category' => FuelServiceCategories::RESCUE_VAN,
        ]);

        $response->assertRedirect(route('fuel.assets.index'));
        $response->assertSessionHasNoErrors();
        $this->assertDatabaseHas('vehicles', [
            'vehicle_id' => $vehicle->vehicle_id,
            'fuel_service_category' => FuelServiceCategories::RESCUE_VAN,
        ]);
    }

    public function test_fuel_staff_cannot_submit_an_invalid_fuel_service_category(): void
    {
        [$fuelStaff, $vehicle] = $this->managedVehicle();

        $response = $this->actingAs($fuelStaff)
            ->from(route('fuel.assets.edit', $vehicle))
            ->put(route('fuel.assets.update', $vehicle), [
                'fuel_service_category' => 'Not An Allowed Category',
            ]);

        $response->assertRedirect(route('fuel.assets.edit', $vehicle));
        $response->assertSessionHasErrors('fuel_service_category');
        $this->assertSame(FuelServiceCategories::PATROL_CAR, $vehicle->fresh()->fuel_service_category);
    }

    public function test_fuel_staff_tampering_cannot_change_other_vehicle_fields_or_photo(): void
    {
        [$fuelStaff, $vehicle] = $this->managedVehicle([
            'image_path' => 'vehicles/original.jpg',
        ]);
        Storage::disk('public')->put('vehicles/original.jpg', 'original-image');

        $response = $this->actingAs($fuelStaff)->put(route('fuel.assets.update', $vehicle), [
            'fuel_service_category' => FuelServiceCategories::FIRE_TRUCK,
            'vehicle_type' => 'four_wheels',
            'specific_vehicle_type' => 'Tampered Type',
            'classification_model' => 'Tampered Model',
            'plate_number' => 'TAMPERED-PLATE',
            'engine_number' => 'TAMPERED-ENGINE',
            'serial_number' => 'TAMPERED-SERIAL',
            'body_number' => 'TAMPERED-BODY',
            'assigned_to' => 'Tampered Office',
            'department' => 'Tampered Department',
            'status' => 'unserviceable',
            'specifications' => 'Tampered specifications',
            'remarks' => 'Tampered remarks',
            'image' => $this->fakeImage('replacement.png'),
        ]);

        $response->assertRedirect(route('fuel.assets.index'));
        $response->assertSessionHasNoErrors();

        $updated = $vehicle->fresh();
        $this->assertSame(FuelServiceCategories::FIRE_TRUCK, $updated->fuel_service_category);
        $this->assertSame('motorcycle', $updated->vehicle_type);
        $this->assertSame('Bajaj L5', $updated->specific_vehicle_type);
        $this->assertSame('Original Model', $updated->classification_model);
        $this->assertSame('ORIGINAL-PLATE', $updated->plate_number);
        $this->assertSame('ORIGINAL-ENGINE', $updated->engine_number);
        $this->assertSame('ORIGINAL-SERIAL', $updated->serial_number);
        $this->assertSame('ORIGINAL-BODY', $updated->body_number);
        $this->assertSame('Original Office', $updated->assigned_to);
        $this->assertSame('Original Department', $updated->department);
        $this->assertSame('serviceable', $updated->status);
        $this->assertSame('Original specifications', $updated->specifications);
        $this->assertSame('Original remarks', $updated->remarks);
        $this->assertSame('vehicles/original.jpg', $updated->image_path);
        Storage::disk('public')->assertExists('vehicles/original.jpg');
        $this->assertSame(['vehicles/original.jpg'], Storage::disk('public')->allFiles());
    }

    public function test_admin_can_still_update_all_vehicle_asset_fields(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $vehicle = $this->vehicle(['image_path' => 'vehicles/original.jpg']);
        Storage::disk('public')->put('vehicles/original.jpg', 'original-image');

        $response = $this->actingAs($admin)->put(route('fuel.assets.update', $vehicle), [
            'fuel_service_category' => FuelServiceCategories::BURIAL_SERVICES,
            'specific_vehicle_type' => 'Service Van',
            'classification_model' => 'Updated Model',
            'plate_number' => 'UPDATED-PLATE',
            'assigned_to' => 'Updated Office',
            'engine_number' => 'UPDATED-ENGINE',
            'serial_number' => 'UPDATED-SERIAL',
            'body_number' => 'UPDATED-BODY',
            'specifications' => 'Updated specifications',
            'status' => 'unserviceable',
            'remarks' => 'Updated remarks',
            'image' => $this->fakeImage('updated.png'),
        ]);

        $response->assertRedirect(route('fuel.assets.index'));
        $response->assertSessionHasNoErrors();

        $updated = $vehicle->fresh();
        $this->assertSame(FuelServiceCategories::BURIAL_SERVICES, $updated->fuel_service_category);
        $this->assertSame('Service Van', $updated->specific_vehicle_type);
        $this->assertSame('Updated Model', $updated->classification_model);
        $this->assertSame('UPDATED-PLATE', $updated->plate_number);
        $this->assertSame('Updated Office', $updated->assigned_to);
        $this->assertSame('UPDATED-ENGINE', $updated->engine_number);
        $this->assertSame('UPDATED-SERIAL', $updated->serial_number);
        $this->assertSame('UPDATED-BODY', $updated->body_number);
        $this->assertSame('Updated specifications', $updated->specifications);
        $this->assertSame('unserviceable', $updated->status);
        $this->assertSame('Updated remarks', $updated->remarks);
        $this->assertNotSame('vehicles/original.jpg', $updated->image_path);
        Storage::disk('public')->assertMissing('vehicles/original.jpg');
        Storage::disk('public')->assertExists($updated->image_path);
    }

    public function test_admin_cannot_assign_an_engine_number_used_by_another_vehicle(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $vehicle = $this->vehicle();
        $other = Vehicle::factory()->create(['engine_number' => 'ENGINE-ALREADY-USED']);

        $response = $this->actingAs($admin)->put(route('fuel.assets.update', $vehicle), [
            'fuel_service_category' => FuelServiceCategories::PATROL_CAR,
            'specific_vehicle_type' => 'Service Van',
            'classification_model' => 'Updated Model',
            'plate_number' => $vehicle->plate_number,
            'assigned_to' => 'Updated Office',
            'engine_number' => ' engine-already-used ',
            'serial_number' => 'UPDATED-SERIAL',
            'body_number' => 'UPDATED-BODY',
            'status' => 'serviceable',
        ]);

        $response->assertSessionHasErrors(['engine_number']);
        $this->assertSame('ORIGINAL-ENGINE', $vehicle->fresh()->engine_number);
        $this->assertSame('ENGINE-ALREADY-USED', $other->fresh()->engine_number);
    }

    public function test_fuel_staff_edit_page_has_one_editable_field_and_no_notes_or_photo_upload(): void
    {
        [$fuelStaff, $vehicle] = $this->managedVehicle([
            'fuel_service_category' => FuelServiceCategories::FIRE_TRUCK,
            'image_path' => 'vehicles/current.jpg',
        ]);

        $response = $this->actingAs($fuelStaff)->get(route('fuel.assets.edit', $vehicle));

        $response->assertOk();
        $response->assertSee('name="fuel_service_category"', false);
        $response->assertSee('value="Fire Truck" selected', false);
        $response->assertSee('id="specific_vehicle_type"', false);
        $response->assertSee('id="classification_model"', false);
        $response->assertSee('id="plate_number"', false);
        $response->assertSee('id="engine_number"', false);
        $response->assertSee('id="serial_number"', false);
        $response->assertSee('id="body_number"', false);
        $response->assertSee('readonly', false);
        $response->assertSee('id="status" name="status"', false);
        $response->assertSee('disabled', false);
        $response->assertDontSee('id="fuelAssetImage"', false);
        $response->assertDontSee('id="notesHeading"', false);
        $response->assertDontSee('name="specifications"', false);
        $response->assertDontSee('name="remarks"', false);
        $response->assertSee('/storage/vehicles/current.jpg', false);
    }

    public function test_fuel_staff_cannot_edit_or_update_an_unmanaged_vehicle(): void
    {
        $fuelStaff = User::factory()->create(['role' => 'fuel_staff', 'is_active' => true]);
        $vehicle = $this->vehicle();

        $this->actingAs($fuelStaff)
            ->get(route('fuel.assets.edit', $vehicle))
            ->assertForbidden();

        $this->actingAs($fuelStaff)
            ->put(route('fuel.assets.update', $vehicle), [
                'fuel_service_category' => FuelServiceCategories::RESCUE_VAN,
            ])
            ->assertForbidden();

        $this->assertSame(FuelServiceCategories::PATROL_CAR, $vehicle->fresh()->fuel_service_category);
    }

    /**
     * @param  array<string, mixed>  $vehicleOverrides
     * @return array{User, Vehicle}
     */
    private function managedVehicle(array $vehicleOverrides = []): array
    {
        $fuelStaff = User::factory()->create(['role' => 'fuel_staff', 'is_active' => true]);
        $vehicle = $this->vehicle($vehicleOverrides);

        FuelStaffAsset::create([
            'user_id' => $fuelStaff->user_id,
            'vehicle_id' => $vehicle->vehicle_id,
            'assigned_by_user_id' => $fuelStaff->user_id,
        ]);

        return [$fuelStaff, $vehicle];
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function vehicle(array $overrides = []): Vehicle
    {
        return Vehicle::factory()->create(array_merge([
            'vehicle_type' => 'motorcycle',
            'specific_vehicle_type' => 'Bajaj L5',
            'classification_model' => 'Original Model',
            'plate_number' => 'ORIGINAL-PLATE',
            'engine_number' => 'ORIGINAL-ENGINE',
            'serial_number' => 'ORIGINAL-SERIAL',
            'body_number' => 'ORIGINAL-BODY',
            'assigned_to' => 'Original Office',
            'department' => 'Original Department',
            'status' => 'serviceable',
            'specifications' => 'Original specifications',
            'remarks' => 'Original remarks',
            'fuel_service_category' => FuelServiceCategories::PATROL_CAR,
        ], $overrides));
    }

    private function fakeImage(string $name): UploadedFile
    {
        return UploadedFile::fake()->createWithContent(
            $name,
            base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII=', true)
        );
    }

    public function test_fuel_staff_can_add_and_remove_a_fuel_service_category(): void
    {
        $fuelStaff = User::factory()->create(['role' => 'fuel_staff']);

        $this->actingAs($fuelStaff)
            ->post(route('fuel.assets.categories.store'), ['name' => 'Medical Response'])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $category = FuelServiceCategory::where('name', 'Medical Response')->firstOrFail();
        $vehicle = Vehicle::factory()->create(['fuel_service_category' => $category->name]);

        $this->actingAs($fuelStaff)
            ->delete(route('fuel.assets.categories.destroy', $category))
            ->assertRedirect();

        $this->assertDatabaseMissing('fuel_service_categories', ['name' => 'Medical Response']);
        $this->assertNull($vehicle->fresh()->fuel_service_category);
    }

}
