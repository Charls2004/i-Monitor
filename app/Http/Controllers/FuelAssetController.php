<?php

namespace App\Http\Controllers;

use App\Models\FuelStaffAsset;
use App\Models\FuelServiceCategory;
use App\Models\Vehicle;
use App\Services\VehicleAssignmentService;
use App\Support\FuelServiceCategories;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class FuelAssetController extends FuelController
{
    public function index(Request $request)
    {
        $user = $request->user();
        $managedIds = $this->managedVehicleIds($request);

        $categoryFilter = $request->input('category');
        $assetTypeFilter = $request->input('asset_type');
        $search = $request->input('search');
        $sort = $request->input('sort', 'identifier_asc');

        $managedQuery = $user->managedFuelAssets()->where('status', 'serviceable');

        if ($assetTypeFilter === 'vehicle') {
            $managedQuery->where(function ($query): void {
                $query->whereNull('fuel_service_category')->orWhere('fuel_service_category', '!=', FuelServiceCategories::MACHINERY);
            })
                ->where('vehicle_type', '!=', 'floater');
        } elseif ($assetTypeFilter === 'machinery') {
            $managedQuery->where(function ($q) {
                $q->where('fuel_service_category', FuelServiceCategories::MACHINERY)
                    ->orWhere('vehicle_type', 'floater');
            });
        }

        if ($search) {
            $managedQuery->where(function ($q) use ($search) {
                $q->where('plate_number', 'like', "%{$search}%")
                    ->orWhere('engine_number', 'like', "%{$search}%")
                    ->orWhere('serial_number', 'like', "%{$search}%")
                    ->orWhere('body_number', 'like', "%{$search}%")
                    ->orWhere('classification_model', 'like', "%{$search}%")
                    ->orWhere('specific_vehicle_type', 'like', "%{$search}%");
            });
        }

        // Keep all category filters available, with totals matching the active
        // assets under the current search and asset-type filters.
        $categoryCounts = (clone $managedQuery)
            ->selectRaw("COALESCE(fuel_service_category, '') as category_name, COUNT(*) as total")
            ->groupByRaw("COALESCE(fuel_service_category, '')")
            ->pluck('total', 'category_name');

        if ($categoryFilter === '__uncategorized') {
            $managedQuery->where(fn ($query) => $query->whereNull('fuel_service_category')->orWhere('fuel_service_category', ''));
        } elseif ($categoryFilter) {
            $managedQuery->where('fuel_service_category', $categoryFilter);
        }

        $managedAssets = $managedQuery->get();

        if ($sort === 'identifier_desc') {
            $managedAssets = $managedAssets->sortByDesc(fn (Vehicle $v) => $v->fuel_identifier)->values();
        } elseif ($sort === 'category') {
            $managedAssets = $managedAssets->sortBy(fn (Vehicle $v) => $v->fuel_service_category ?? '')->values();
        } else {
            $managedAssets = $managedAssets->sortBy(fn (Vehicle $v) => $v->fuel_identifier)->values();
        }

        $availableQuery = Vehicle::query()
            ->where('status', 'serviceable')
            ->whereNotIn('vehicle_id', $managedIds);

        if ($categoryFilter === '__uncategorized') {
            $availableQuery->where(fn ($query) => $query->whereNull('fuel_service_category')->orWhere('fuel_service_category', ''));
        } elseif ($categoryFilter) {
            $availableQuery->where('fuel_service_category', $categoryFilter);
        }

        if ($assetTypeFilter === 'vehicle') {
            $availableQuery->where(function ($q) {
                $q->whereNull('fuel_service_category')
                    ->orWhere('fuel_service_category', '!=', FuelServiceCategories::MACHINERY);
            })->where('vehicle_type', '!=', 'floater');
        } elseif ($assetTypeFilter === 'machinery') {
            $availableQuery->where(function ($q) {
                $q->where('fuel_service_category', FuelServiceCategories::MACHINERY)
                    ->orWhere('vehicle_type', 'floater');
            });
        }

        if ($search) {
            $availableQuery->where(function ($q) use ($search) {
                $q->where('plate_number', 'like', "%{$search}%")
                    ->orWhere('engine_number', 'like', "%{$search}%")
                    ->orWhere('serial_number', 'like', "%{$search}%")
                    ->orWhere('body_number', 'like', "%{$search}%")
                    ->orWhere('classification_model', 'like', "%{$search}%");
            });
        }

        $availableAssets = $availableQuery
            ->orderBy('plate_number')
            ->orderBy('engine_number')
            ->get()
            ->sortBy(fn (Vehicle $v) => $v->fuel_identifier)
            ->values();

        $allCategories = FuelServiceCategory::query()->orderBy('name')->get();

        return view('fuel.assets.index', [
            'managedAssets' => $managedAssets,
            'availableAssets' => $availableAssets,
            'categoryCounts' => $categoryCounts,
            'categories' => $allCategories->pluck('name')->all(),
            'categoryRecords' => $allCategories,
            'search' => $search ?? '',
            'sort' => $sort,
            'categoryFilter' => $categoryFilter,
            'assetTypeFilter' => $assetTypeFilter,
        ]);
    }

    public function assign(Request $request)
    {
        $validated = $request->validate([
            'vehicle_ids' => ['required', 'array', 'min:1'],
            'vehicle_ids.*' => ['integer', 'exists:vehicles,vehicle_id'],
        ]);

        $user = $request->user();
        $assigned = 0;

        foreach ($validated['vehicle_ids'] as $vehicleId) {
            $exists = FuelStaffAsset::where('user_id', $user->user_id)
                ->where('vehicle_id', $vehicleId)
                ->exists();

            if ($exists) {
                continue;
            }

            FuelStaffAsset::create([
                'user_id' => $user->user_id,
                'vehicle_id' => $vehicleId,
                'assigned_by_user_id' => $user->user_id,
            ]);

            $vehicle = Vehicle::find($vehicleId);
            $this->logFuelActivity(
                'fuel_asset_assign',
                "Assigned vehicle #{$vehicleId} ({$vehicle?->fuel_identifier}) to fuel staff {$user->name}"
            );
            $assigned++;
        }

        $redirect = back()->with('success', $assigned > 0
            ? "{$assigned} asset(s) added to your managed list."
            : 'Selected assets are already in your managed list.');

        if ($assigned > 0) {
            $redirect = $redirect->with('open_uncategorized_modal', true);
        }

        return $redirect;
    }

    public function unassign(Request $request, Vehicle $vehicle)
    {
        $this->ensureManagesVehicle($request, $vehicle->vehicle_id);

        FuelStaffAsset::where('user_id', $request->user()->user_id)
            ->where('vehicle_id', $vehicle->vehicle_id)
            ->delete();

        $this->logFuelActivity(
            'fuel_asset_unassign',
            "Removed vehicle #{$vehicle->vehicle_id} ({$vehicle->fuel_identifier}) from managed list"
        );

        return back()->with('success', 'Asset removed from your managed list. Fuel history is preserved.');
    }

    public function bulkCategorize(Request $request)
    {
        $validated = $request->validate([
            'categorizations' => ['nullable', 'array'],
            'categorizations.*.vehicle_id' => ['required_with:categorizations', 'integer', 'exists:vehicles,vehicle_id'],
            'categorizations.*.category' => ['required_with:categorizations', 'string', 'max:255'],
            'remove_ids' => ['nullable', 'array'],
            'remove_ids.*' => ['integer', 'exists:vehicles,vehicle_id'],
        ]);

        $user = $request->user();
        $updated = 0;
        $removed = 0;

        // Apply categories
        foreach ($validated['categorizations'] ?? [] as $item) {
            $vehicle = Vehicle::find($item['vehicle_id']);
            if ($vehicle && $this->userManagesVehicle($request, $vehicle->vehicle_id)) {
                $vehicle->update(['fuel_service_category' => $item['category']]);
                $updated++;
            }
        }

        // Remove from managed list
        foreach ($validated['remove_ids'] ?? [] as $vehicleId) {
            if ($this->userManagesVehicle($request, $vehicleId)) {
                FuelStaffAsset::where('user_id', $user->user_id)
                    ->where('vehicle_id', $vehicleId)
                    ->delete();
                $removed++;
            }
        }

        $parts = [];
        if ($updated) {
            $parts[] = "{$updated} vehicle(s) categorized";
        }
        if ($removed) {
            $parts[] = "{$removed} vehicle(s) removed";
        }
        $message = $parts ? implode(', ', $parts).'.' : 'No changes made.';

        return back()->with('success', $message);
    }

    public function storeCategory(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
        ]);

        $name = preg_replace('/\s+/u', ' ', trim($validated['name']));
        $exists = FuelServiceCategory::query()
            ->whereRaw('LOWER(name) = ?', [mb_strtolower($name)])
            ->exists();

        if ($exists) {
            return back()
                ->withErrors(['name' => 'That fuel service category already exists.'])
                ->with('open_uncategorized_modal', true);
        }

        FuelServiceCategory::create(['name' => $name]);

        return back()
            ->with('success', "Fuel service category {$name} added.")
            ->with('open_uncategorized_modal', true);
    }

    public function destroyCategory(FuelServiceCategory $fuelServiceCategory)
    {
        if ($fuelServiceCategory->name === FuelServiceCategories::MACHINERY) {
            return back()->with('error', 'The Machinery category is required by the system and cannot be removed.');
        }

        DB::transaction(function () use ($fuelServiceCategory): void {
            Vehicle::query()
                ->where('fuel_service_category', $fuelServiceCategory->name)
                ->update(['fuel_service_category' => null]);

            $fuelServiceCategory->delete();
        });

        return back()
            ->with('success', 'Fuel service category removed. Affected assets are now uncategorized.')
            ->with('open_uncategorized_modal', true);
    }

    /**
     * Check if the current user manages a given vehicle (without throwing).
     */
    private function userManagesVehicle(Request $request, int $vehicleId): bool
    {
        return in_array($vehicleId, $this->managedVehicleIds($request), true);
    }

    public function create()
    {
        return view('fuel.assets.create', [
            'categories' => FuelServiceCategory::query()->orderBy('name')->pluck('name')->all(),
        ]);
    }

    public function store(Request $request)
    {
        $this->normalizeAssetIdentifiers($request);

        $isMachinery = $request->input('fuel_service_category') === FuelServiceCategories::MACHINERY
            || $request->boolean('is_machinery');

        $validated = $request->validate([
            'fuel_service_category' => ['required', 'string', 'max:255'],
            'plate_number' => [Rule::requiredIf(! $isMachinery), 'nullable', 'string', 'max:255', 'unique:vehicles,plate_number'],
            'vehicle_type' => ['required', 'in:motorcycle,four_wheels,floater,machinery'],
            'specific_vehicle_type' => ['nullable', 'string', 'max:255'],
            'classification_model' => ['required', 'string', 'max:255'],
            'assigned_to' => ['required', 'string', 'max:255'],
            'engine_number' => ['nullable', 'string', 'max:255', Rule::unique('vehicles', 'engine_number')],
            'serial_number' => ['nullable', 'string', 'max:255'],
            'body_number' => ['nullable', 'string', 'max:255'],
            'specifications' => ['nullable', 'string'],
            'status' => ['required', 'in:serviceable,unserviceable'],
            'remarks' => ['nullable', 'string'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,gif,webp', 'max:5120'],
        ], [
            'plate_number.unique' => 'This plate number is already assigned to another vehicle.',
            'engine_number.unique' => 'This engine number is already assigned to another vehicle.',
        ]);

        if ($isMachinery) {
            $validated['vehicle_type'] = 'machinery';
            if (empty($validated['engine_number']) && empty($validated['serial_number']) && empty($validated['body_number'])) {
                return back()->withInput()->withErrors([
                    'engine_number' => 'Machinery requires an engine number, serial number, or body number.',
                ]);
            }
        }

        $user = $request->user();

        if ($request->hasFile('image')) {
            $validated['image_path'] = $request->file('image')->store('vehicles', 'public');
        }

        unset($validated['image']);

        $vehicle = Vehicle::create([
            ...$validated,
            'created_by_user_id' => $user->user_id,
        ]);

        FuelStaffAsset::create([
            'user_id' => $user->user_id,
            'vehicle_id' => $vehicle->vehicle_id,
            'assigned_by_user_id' => $user->user_id,
        ]);

        VehicleAssignmentService::syncAssignmentsForVehicle($vehicle);

        $this->logFuelActivity(
            'fuel_asset_create',
            "Created fuel asset #{$vehicle->vehicle_id} ({$vehicle->fuel_identifier})"
        );

        return redirect()
            ->route('fuel.assets.index')
            ->with('success', 'Asset created and added to your managed list.');
    }

    public function edit(Request $request, Vehicle $vehicle)
    {
        $this->ensureManagesVehicle($request, $vehicle->vehicle_id);

        $canEditAll = $request->user()->hasRole('admin');
        $allCategories = FuelServiceCategory::query()->orderBy('name')->pluck('name')->all();

        if ($canEditAll) {
            $dbCategories = Vehicle::query()->whereNotNull('fuel_service_category')->pluck('fuel_service_category')->toArray();
            $allCategories = array_unique(array_merge($allCategories, $dbCategories));
            sort($allCategories);
        }

        return view('fuel.assets.edit', [
            'vehicle' => $vehicle,
            'categories' => $allCategories,
            'canEditAll' => $canEditAll,
        ]);
    }

    public function update(Request $request, Vehicle $vehicle)
    {
        $this->ensureManagesVehicle($request, $vehicle->vehicle_id);

        if (! $request->user()->hasRole('admin')) {
            $validated = validator(
                $request->only(['fuel_service_category']),
                [
                    'fuel_service_category' => [
                        'required',
                        'string',
                        Rule::exists('fuel_service_categories', 'name'),
                    ],
                ]
            )->validate();

            $originalCategory = $vehicle->fuel_service_category;
            $vehicle->update($validated);

            if ($originalCategory !== $vehicle->fuel_service_category) {
                $this->logFuelActivity(
                    'fuel_asset_update',
                    "Updated fuel asset #{$vehicle->vehicle_id} (fuel_service_category: "
                        .($originalCategory ?? 'null')." → {$vehicle->fuel_service_category})"
                );
            }

            return redirect()
                ->route('fuel.assets.index')
                ->with('success', 'Fuel service category updated successfully.');
        }

        $this->normalizeAssetIdentifiers($request);

        $isMachinery = $request->input('fuel_service_category') === FuelServiceCategories::MACHINERY
            || $vehicle->isMachinery();

        $validated = $request->validate([
            'fuel_service_category' => ['required', 'string', 'max:255'],
            'plate_number' => [
                Rule::requiredIf(! $isMachinery),
                'nullable',
                'string',
                'max:255',
                Rule::unique('vehicles', 'plate_number')->ignore($vehicle->vehicle_id, 'vehicle_id'),
            ],
            'specific_vehicle_type' => ['nullable', 'string', 'max:255'],
            'classification_model' => ['required', 'string', 'max:255'],
            'assigned_to' => ['required', 'string', 'max:255'],
            'engine_number' => [
                'nullable',
                'string',
                'max:255',
                Rule::unique('vehicles', 'engine_number')->ignore($vehicle->vehicle_id, 'vehicle_id'),
            ],
            'serial_number' => ['nullable', 'string', 'max:255'],
            'body_number' => ['nullable', 'string', 'max:255'],
            'specifications' => ['nullable', 'string'],
            'status' => ['required', 'in:serviceable,unserviceable'],
            'remarks' => ['nullable', 'string'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,gif,webp', 'max:5120'],
        ], [
            'plate_number.unique' => 'This plate number is already assigned to another vehicle.',
            'engine_number.unique' => 'This engine number is already assigned to another vehicle.',
        ]);

        if ($request->hasFile('image')) {
            if ($vehicle->image_path) {
                Storage::disk('public')->delete($vehicle->image_path);
            }
            $validated['image_path'] = $request->file('image')->store('vehicles', 'public');
        }

        unset($validated['image']);

        // Only Admin can assign/change vehicle department
        if (! $request->user()->hasRole('admin')) {
            $validated['assigned_to'] = $vehicle->assigned_to;
            $validated['department'] = $vehicle->department;
        }

        $oldAssignedTo = $vehicle->assigned_to;
        $original = $vehicle->only(array_keys($validated));
        $vehicle->update($validated);

        VehicleAssignmentService::syncAssignmentsForVehicle($vehicle, $oldAssignedTo);

        $changes = collect($validated)
            ->filter(fn ($val, $key) => ($original[$key] ?? null) != $val)
            ->map(fn ($val, $key) => "{$key}: ".($original[$key] ?? 'null')." → {$val}")
            ->implode('; ');

        $this->logFuelActivity(
            'fuel_asset_update',
            "Updated fuel asset #{$vehicle->vehicle_id}".($changes ? " ({$changes})" : '')
        );

        return redirect()
            ->route('fuel.assets.index')
            ->with('success', 'Asset updated successfully.');
    }

    /**
     * Show archived (unserviceable) managed assets.
     */
    public function archived(Request $request)
    {
        $user = $request->user();
        $search = $request->input('search');

        // Show all managed assets that are unserviceable
        $archivedQuery = $user->managedFuelAssets()->where('status', 'unserviceable');

        if ($search) {
            $archivedQuery->where(function ($q) use ($search) {
                $q->where('plate_number', 'like', "%{$search}%")
                    ->orWhere('engine_number', 'like', "%{$search}%")
                    ->orWhere('serial_number', 'like', "%{$search}%")
                    ->orWhere('body_number', 'like', "%{$search}%")
                    ->orWhere('classification_model', 'like', "%{$search}%")
                    ->orWhere('specific_vehicle_type', 'like', "%{$search}%");
            });
        }

        $archivedAssets = $archivedQuery->get()
            ->sortBy(fn (Vehicle $v) => $v->fuel_identifier)
            ->values();

        return view('fuel.assets.archived', [
            'archivedAssets' => $archivedAssets,
            'search' => $search ?? '',
        ]);
    }

    /**
     * Archive (set unserviceable) a fuel-staff-owned machinery asset.
     */
    public function archive(Request $request, Vehicle $vehicle)
    {
        $this->ensureManagesVehicle($request, $vehicle->vehicle_id);

        // Only fuel-staff-created machinery can be archived this way
        if ($vehicle->vehicle_type !== 'machinery' || $vehicle->created_by_user_id !== $request->user()->user_id) {
            return back()->with('error', 'Only machinery you personally added can be archived.');
        }

        $vehicle->update(['status' => 'unserviceable']);

        $this->logFuelActivity(
            'fuel_asset_archive',
            "Archived fuel asset #{$vehicle->vehicle_id} ({$vehicle->fuel_identifier})"
        );

        return back()->with('success', 'Asset archived successfully.');
    }

    /**
     * Restore an archived (unserviceable) fuel-staff-owned machinery asset.
     */
    public function restore(Request $request, Vehicle $vehicle)
    {
        $this->ensureManagesVehicle($request, $vehicle->vehicle_id);

        if ($vehicle->vehicle_type !== 'machinery' || $vehicle->created_by_user_id !== $request->user()->user_id) {
            return back()->with('error', 'Only machinery you personally added can be restored.');
        }

        $vehicle->update(['status' => 'serviceable']);

        $this->logFuelActivity(
            'fuel_asset_restore',
            "Restored fuel asset #{$vehicle->vehicle_id} ({$vehicle->fuel_identifier})"
        );

        return back()->with('success', 'Asset restored to active list.');
    }

    private function normalizeAssetIdentifiers(Request $request): void
    {
        $identifiers = collect(['plate_number', 'engine_number'])
            ->filter(fn (string $field) => $request->exists($field))
            ->mapWithKeys(function (string $field) use ($request): array {
                $value = preg_replace('/\s+/', ' ', trim((string) $request->input($field)));

                return [$field => $value !== '' ? mb_strtoupper($value) : null];
            })
            ->all();

        $request->merge($identifiers);
    }
}
