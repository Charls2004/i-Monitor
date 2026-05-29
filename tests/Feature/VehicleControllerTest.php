<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class VehicleControllerTest extends TestCase
{
    use RefreshDatabase;

    private User $adminUser;
    private User $staff1User;
    private User $staff2User;
    private Vehicle $serviceableVehicle;
    private Vehicle $unserviceableVehicle;

    protected function setUp(): void
    {
        parent::setUp();

        $this->adminUser = User::create([
            'name' => 'Admin User',
            'email' => 'admin@test.com',
            'password' => bcrypt('password'),
            'role' => 'admin',
        ]);

        $this->staff1User = User::create([
            'name' => 'Staff 1 User',
            'email' => 'staff1@test.com',
            'password' => bcrypt('password'),
            'role' => 'staff1',
        ]);

        $this->staff2User = User::create([
            'name' => 'Staff 2 User',
            'email' => 'staff2@test.com',
            'password' => bcrypt('password'),
            'role' => 'staff2', // staff2 has no access to vehicles index/archive
        ]);

        $this->serviceableVehicle = Vehicle::create([
            'plate_number' => 'ABC-123',
            'vehicle_type' => 'four_wheels',
            'classification_model' => 'Active SUV',
            'assigned_to' => 'GSO Carmen',
            'status' => 'serviceable',
        ]);

        $this->unserviceableVehicle = Vehicle::create([
            'plate_number' => 'XYZ-789',
            'vehicle_type' => 'four_wheels',
            'classification_model' => 'Archived Truck',
            'assigned_to' => 'GSO Patag',
            'status' => 'unserviceable',
        ]);
    }

    public function test_unauthorized_user_cannot_access_vehicles_index_or_archived()
    {
        // Guests cannot access
        $this->get(route('vehicles.index'))->assertRedirect(route('login'));
        $this->get(route('vehicles.archived'))->assertRedirect(route('login'));

        // Staff2 (different role group) cannot access (returns 403)
        $this->actingAs($this->staff2User)->get(route('vehicles.index'))->assertStatus(403);
        $this->actingAs($this->staff2User)->get(route('vehicles.archived'))->assertStatus(403);
    }

    public function test_authorized_user_can_access_vehicles_index_and_sees_only_active_vehicles()
    {
        $response = $this->actingAs($this->staff1User)->get(route('vehicles.index'));

        $response->assertStatus(200);
        $response->assertSee('ABC-123'); // Active vehicle
        $response->assertDontSee('XYZ-789'); // Archived vehicle
    }

    public function test_authorized_user_can_access_vehicles_archived_and_sees_only_archived_vehicles()
    {
        $response = $this->actingAs($this->staff1User)->get(route('vehicles.archived'));

        $response->assertStatus(200);
        $response->assertSee('XYZ-789'); // Archived vehicle
        $response->assertDontSee('ABC-123'); // Active vehicle
    }

    public function test_searching_and_filtering_on_vehicles_archived()
    {
        // Search matching archived vehicle
        $response = $this->actingAs($this->adminUser)
            ->get(route('vehicles.archived', ['search' => 'XYZ-789']));
        $response->assertStatus(200);
        $response->assertSee('XYZ-789');

        // Search not matching archived vehicle
        $response = $this->actingAs($this->adminUser)
            ->get(route('vehicles.archived', ['search' => 'ABC-123']));
        $response->assertStatus(200);
        $response->assertDontSee('XYZ-789');
    }
}
