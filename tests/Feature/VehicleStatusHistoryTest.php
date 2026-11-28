<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class VehicleStatusHistoryTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private Vehicle $vehicle;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::create([
            'name' => 'Admin', 'email' => 'admin@example.test',
            'password' => bcrypt('password'), 'role' => 'admin',
        ]);
        $this->vehicle = Vehicle::create([
            'file_no' => 'V-001', 'plate_number' => 'ABC-123',
            'vehicle_type' => 'four_wheels', 'classification_model' => 'Truck',
            'assigned_to' => 'GSO', 'status' => 'serviceable',
        ]);
    }

    public function test_reason_and_details_are_required_before_status_changes(): void
    {
        $this->actingAs($this->admin)
            ->postJson(route('vehicles.mark-unserviceable', $this->vehicle), [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('reason');
        $this->postJson(route('vehicles.mark-unserviceable', $this->vehicle), [
            'reason' => 'Others',
        ])->assertUnprocessable()->assertJsonValidationErrors('details');
        $this->postJson(route('vehicles.mark-unserviceable', $this->vehicle), [
            'reason' => 'Repaired',
        ])->assertUnprocessable()->assertJsonValidationErrors('reason');
        $this->postJson(route('vehicles.mark-unserviceable', $this->vehicle), [
            'reason' => 'To be disposed',
        ])->assertUnprocessable()->assertJsonValidationErrors('reason');

        $this->assertSame('serviceable', $this->vehicle->fresh()->status);
        $this->assertDatabaseCount('vehicle_status_histories', 0);
    }

    public function test_switching_both_ways_preserves_every_reason_and_actor(): void
    {
        $this->actingAs($this->admin)
            ->postJson(route('vehicles.mark-unserviceable', $this->vehicle), [
                'reason' => 'Others', 'details' => 'Engine seized',
            ])->assertOk()->assertJsonPath('message', 'ABC-123 moved to Unserviceable.');

        $this->assertDatabaseHas('vehicle_status_histories', [
            'vehicle_id' => $this->vehicle->vehicle_id,
            'old_status' => 'serviceable', 'new_status' => 'unserviceable',
            'reason' => 'Others', 'details' => 'Engine seized',
            'user_id' => $this->admin->user_id,
        ]);
        $this->get(route('vehicles.archived'))
            ->assertOk()->assertSee('Reason: Others')->assertSee('Engine seized');

        $this->postJson(route('vehicles.mark-serviceable', $this->vehicle), [])
            ->assertUnprocessable()->assertJsonValidationErrors('reason');
        $this->assertSame('unserviceable', $this->vehicle->fresh()->status);

        $this->postJson(route('vehicles.mark-serviceable', $this->vehicle), [
            'reason' => 'Repaired',
        ])->assertOk()->assertJsonPath('message', 'ABC-123 moved back to Active Fleet.');
        $this->postJson(route('vehicles.mark-unserviceable', $this->vehicle), [
            'reason' => 'Accident',
        ])->assertOk();

        $this->assertSame('unserviceable', $this->vehicle->fresh()->status);
        $this->assertDatabaseCount('vehicle_status_histories', 3);
        $this->assertSame('Accident', $this->vehicle->fresh()->latestStatusHistory->reason);
        $this->assertNotNull($this->vehicle->fresh()->latestStatusHistory->created_at);
        $this->get(route('vehicle.profile', $this->vehicle))
            ->assertOk()
            ->assertSee('<div class="vehicle-profile__unserviceable-notice"', false)
            ->assertSee('Reason:')
            ->assertSee('Accident')
            ->assertSee('Service Status History')
            ->assertSee('Admin');
        $this->get(route('vehicles.archived'))
            ->assertOk()->assertSee('Reason: Accident')->assertDontSee('Reason: Others');
        $this->delete(route('vehicles.destroy', $this->vehicle))->assertRedirect();
        $this->assertDatabaseHas('vehicles', ['vehicle_id' => $this->vehicle->vehicle_id]);
    }

    public function test_repeated_request_does_not_create_duplicate_history(): void
    {
        $this->actingAs($this->admin)
            ->postJson(route('vehicles.mark-unserviceable', $this->vehicle), ['reason' => 'Accident'])
            ->assertOk();
        $this->postJson(route('vehicles.mark-unserviceable', $this->vehicle), ['reason' => 'Accident'])
            ->assertStatus(409);
        $this->assertDatabaseCount('vehicle_status_histories', 1);
    }

    public function test_serviceable_profile_does_not_show_unserviceable_notice(): void
    {
        $this->actingAs($this->admin)
            ->get(route('vehicle.profile', $this->vehicle))
            ->assertOk()
            ->assertDontSee('<div class="vehicle-profile__unserviceable-notice"', false);
    }
}
