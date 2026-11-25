<?php

namespace App\Services;

use App\Models\Department;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\VehicleFormOption;

class DepartmentOptionDirectory
{
    public function all(): array
    {
        return collect()
            ->merge(VehicleFormOption::query()->whereIn('category', ['department_name', 'assigned_to'])->pluck('value'))
            ->merge(Department::query()->pluck('name'))
            ->merge(User::query()->whereNotNull('department')->pluck('department'))
            ->merge(Vehicle::query()->whereNotNull('assigned_to')->pluck('assigned_to'))
            ->merge(Vehicle::query()->whereNotNull('department')->pluck('department'))
            ->map(fn ($value) => preg_replace('/\s+/', ' ', trim((string) $value)))
            ->filter()
            ->unique(fn ($value) => mb_strtolower($value))
            ->sortBy(fn ($value) => mb_strtolower($value))
            ->values()
            ->all();
    }
}
