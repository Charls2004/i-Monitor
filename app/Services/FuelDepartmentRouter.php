<?php

namespace App\Services;

use App\Models\FuelWithdrawalSlip;
use App\Models\User;
use Illuminate\Support\Collection;

class FuelDepartmentRouter
{
    public function eligibleHeads(int $departmentId, ?int $creatorId = null, ?int $driverId = null): Collection
    {
        return User::query()->where('department_id', $departmentId)->where('is_active', true)
            ->where(function ($query): void {
                $query->where('role', 'department_head')->orWhere('secondary_role', 'department_head');
            })->whereNotIn('user_id', array_values(array_filter([$creatorId, $driverId])))
            ->orderBy('name')->get();
    }

    public function reviewers(FuelWithdrawalSlip $slip): Collection
    {
        if ($slip->requesting_department_id && ! $slip->admin_fallback) {
            $heads = $this->eligibleHeads($slip->requesting_department_id, $slip->created_by, $slip->user_id);
            if ($heads->isNotEmpty()) return $heads;
        }

        return User::query()->where('role', 'admin')->where('is_active', true)->get();
    }
}
