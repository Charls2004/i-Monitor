<?php

namespace Tests\Feature;

use App\Models\FuelStaffAsset;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FuelAssetCategoryFilterTest extends TestCase
{
    use RefreshDatabase;

    public function test_category_filters_count_active_managed_assets_and_combine_empty_categories(): void
    {
        $staff = User::factory()->create(['role' => 'fuel_staff']);
        $this->asset($staff, 'MATCH-FIRE', 'Fire Truck');
        $this->asset($staff, 'MATCH-PATROL', 'Patrol Car');
        $this->asset($staff, 'MATCH-UNCAT', null);
        $this->asset($staff, 'OTHER-UNCAT', '');
        $this->asset($staff, 'ARCHIVED', null, 'unserviceable');
        $otherStaff = User::factory()->create(['role' => 'fuel_staff']);
        $this->asset($otherStaff, 'NOT-MINE', 'Fire Truck');

        $this->actingAs($staff)->get(route('fuel.assets.index'))->assertOk()
            ->assertViewHas('managedAssets', fn ($assets) => $assets->count() === 4)
            ->assertViewHas('categoryCounts', fn ($counts) => $counts->get('') === 2 && $counts->sum() === 4);

        $this->get(route('fuel.assets.index', ['category' => '__uncategorized']))->assertOk()
            ->assertViewHas('managedAssets', fn ($assets) => $assets->pluck('plate_number')->sort()->values()->all() === ['MATCH-UNCAT', 'OTHER-UNCAT'])
            ->assertViewHas('categoryCounts', fn ($counts) => $counts->sum() === 4);

        $this->get(route('fuel.assets.index', ['category' => 'Fire Truck']))->assertOk()
            ->assertViewHas('managedAssets', fn ($assets) => $assets->pluck('plate_number')->all() === ['MATCH-FIRE']);
    }

    public function test_category_links_preserve_search_type_and_sort_and_vehicle_filter_keeps_uncategorized_assets(): void
    {
        $staff = User::factory()->create(['role' => 'fuel_staff']);
        $this->asset($staff, 'MATCH-FIRE', 'Fire Truck');
        $this->asset($staff, 'MATCH-UNCAT', null);
        $this->asset($staff, 'OTHER', 'Fire Truck');
        $filters = ['search' => 'MATCH', 'asset_type' => 'vehicle', 'sort' => 'identifier_desc'];

        $response = $this->actingAs($staff)->get(route('fuel.assets.index', $filters + ['category' => '__uncategorized']))
            ->assertOk()
            ->assertViewHas('managedAssets', fn ($assets) => $assets->pluck('plate_number')->all() === ['MATCH-UNCAT'])
            ->assertViewHas('categoryCounts', fn ($counts) => $counts->sum() === 2 && $counts->get('') === 1);
        $response->assertSee(e(route('fuel.assets.index', $filters + ['category' => 'Fire Truck'])), false)
            ->assertSee(e(route('fuel.assets.index', $filters)), false);
    }

    private function asset(User $staff, string $plate, ?string $category, string $status = 'serviceable'): void
    {
        $vehicle = Vehicle::factory()->create(['plate_number' => $plate, 'fuel_service_category' => $category, 'status' => $status]);
        FuelStaffAsset::create(['user_id' => $staff->user_id, 'vehicle_id' => $vehicle->vehicle_id, 'assigned_by_user_id' => $staff->user_id]);
    }
}
