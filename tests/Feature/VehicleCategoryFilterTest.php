<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class VehicleCategoryFilterTest extends TestCase
{
    use RefreshDatabase;

    public function test_category_tabs_keep_counts_and_other_filters(): void
    {
        Storage::fake('public');
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        foreach (['motorcycle', 'four_wheels', 'floater'] as $type) {
            Vehicle::factory()->create([
                'vehicle_type' => $type,
                'status' => 'serviceable',
                'assigned_to' => 'Category search match',
                'engine_number' => null,
            ]);
        }
        Vehicle::factory()->create(['vehicle_type' => 'motorcycle', 'status' => 'unserviceable']);
        Vehicle::factory()->create(['vehicle_type' => 'machinery', 'status' => 'serviceable']);

        $filters = ['search' => 'Category search match', 'sort' => 'plate_number', 'incomplete_only' => '1'];
        $counts = ['motorcycle' => 1, 'four_wheels' => 1, 'floater' => 1, 'all' => 3];
        foreach (['all', 'motorcycle', 'four_wheels', 'floater'] as $category) {
            $response = $this->get(route('vehicles.index', $filters + ['category' => $category]))
                ->assertOk()
                ->assertViewHas('category', $category)
                ->assertViewHas('categoryCounts', $counts)
                ->assertViewHas('vehicles', fn ($vehicles) => $vehicles->total() === ($category === 'all' ? 3 : 1))
                ->assertSee('id="vehicleCategoryTabs"', false)
                ->assertDontSee('id="vehicleTypeFilterSelect"', false)
                ->assertSee('data-live-refresh-sync="#vehicleCategoryTabs"', false);
            $response->assertSee(route('vehicles.index', $filters + ['category' => 'motorcycle']));
        }

        $this->get(route('vehicles.index', $filters + ['category' => 'floater', 'vehicle_type_filter' => 'motorcycle']))
            ->assertOk()
            ->assertViewHas('categoryCounts', $counts)
            ->assertViewHas('vehicles', fn ($vehicles) => $vehicles->total() === 1);

        $this->get(route('vehicles.index', $filters + ['vehicle_type_filter' => 'motorcycle']))
            ->assertOk()
            ->assertViewHas('category', 'motorcycle')
            ->assertViewHas('categoryCounts', $counts)
            ->assertViewHas('vehicles', fn ($vehicles) => $vehicles->total() === 1);

        $this->get(route('vehicles.index', ['category' => 'unknown']))
            ->assertOk()->assertViewHas('category', 'all');
    }
}
