<?php

namespace App\Services;

use App\Models\FuelWithdrawalSlip;
use App\Models\User;
use Illuminate\Support\Collection;

class FuelDriverDirectory
{
    public function groupedFor(?int $preferredDepartmentId): array
    {
        $drivers = User::query()->where('role', 'driver')->where('is_active', true)
            ->with('departmentRecord')->orderBy('name')->get();

        $openDriverIds = FuelWithdrawalSlip::query()
            ->where(function ($query): void {
                $query->whereIn('status', ['pending', 'pending_dept_head', 'pending_staff'])
                    ->orWhere(fn ($approved) => $approved->where('status', 'approved')->whereNull('fuel_record_id'));
            })->pluck('user_id')->filter()->unique();

        $map = fn (Collection $items) => $items->map(fn (User $driver) => [
            'user_id' => $driver->user_id,
            'name' => $driver->name,
            'department_id' => $driver->department_id,
            'department' => $driver->departmentRecord?->name ?? $driver->department,
            'has_open_slip' => $openDriverIds->contains($driver->user_id),
        ])->values();

        return [
            'my_department' => $map($drivers->where('department_id', $preferredDepartmentId)),
            'other_departments' => $map($drivers->where('department_id', '!=', $preferredDepartmentId)),
        ];
    }
}
