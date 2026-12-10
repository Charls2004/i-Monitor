<?php

namespace App\Policies;

use App\Models\FuelWithdrawalSlip;
use App\Models\User;

class FuelWithdrawalSlipPolicy
{
    public function print(User $user, FuelWithdrawalSlip $slip): bool
    {
        if ($user->hasAnyRole(['admin', 'fuel_staff'])) {
            return true;
        }

        return $user->hasRole('department_head')
            && (int) $slip->created_by === (int) $user->user_id;
    }

    public function view(User $user, FuelWithdrawalSlip $slip): bool
    {
        if ($user->hasAnyRole(['admin', 'fuel_staff'])) {
            return true;
        }

        if ($user->hasRole('driver')) {
            return (int) $slip->user_id === (int) $user->user_id;
        }

        if ($user->hasRole('department_head')) {
            $slip->loadMissing('creator');
            $requestingDepartmentId = $slip->requesting_department_id ?: $slip->creator?->department_id;

            return (int) $slip->created_by === (int) $user->user_id
                || (int) $requestingDepartmentId === (int) $user->department_id;
        }

        return false;
    }

    public function updateDriverSection(User $user, FuelWithdrawalSlip $slip): bool
    {
        return $user->hasRole('driver')
            && (int) $slip->user_id === (int) $user->user_id;
    }
}
