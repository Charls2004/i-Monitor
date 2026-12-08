<?php

namespace App\Services;

use App\Models\DefectReport;
use App\Models\FuelWithdrawalSlip;
use App\Models\Maintenance;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Cache;

class SidebarCounts
{
    private const CACHE_GENERATION_KEY = 'sidebar-counts:generation';

    private const CACHE_TTL_SECONDS = 45;

    public function forUser(User $user): array
    {
        $role = $user->currentRole();
        $generation = (int) Cache::get(self::CACHE_GENERATION_KEY, 1);
        $departmentKey = sha1((string) $user->department.'|'.(string) $user->department_id);
        $dateKey = in_array($role, ['driver', 'department_head'], true)
            ? ':'.today(config('app.timezone'))->toDateString() : '';
        $cacheKey = "sidebar-counts:{$generation}:{$user->user_id}:{$role}:{$departmentKey}{$dateKey}";

        return Cache::remember($cacheKey, self::CACHE_TTL_SECONDS, fn (): array => [
            'maintenance' => $this->maintenanceCount($user, $role),
            'unpaid_maintenance' => $this->unpaidMaintenanceCount($role),
            'withdrawal_slips' => $this->withdrawalSlipCount($user, $role),
            'upcoming_trip_tickets' => $this->upcomingTripTicketCount($user, $role),
        ]);
    }

    public function withdrawalStatusCounts(Builder $query, User $user): array
    {
        $rows = (clone $query)
            ->selectRaw(
                'fuel_withdrawal_slips.status as workflow_status, COUNT(*) as aggregate_count, '
                .'SUM(CASE WHEN EXISTS (SELECT 1 FROM users WHERE users.user_id = fuel_withdrawal_slips.user_id AND users.role = ?) THEN 1 ELSE 0 END) as driver_owner_count',
                ['driver'],
            )
            ->groupBy('fuel_withdrawal_slips.status')
            ->get();

        $counts = [
            'all' => 0,
            'pending_dept_head' => 0,
            'pending_staff' => 0,
            'approved' => 0,
            'declined' => 0,
        ];

        foreach ($rows as $row) {
            $count = (int) $row->aggregate_count;
            $status = $row->workflow_status;

            $counts['all'] += $count;

            if ($status === 'pending_dept_head') {
                $counts['pending_dept_head'] += $count;
            }

            if ($status === 'pending_staff') {
                $counts['pending_staff'] += $count;
            }

            if ($status === 'pending') {
                $driverOwned = (int) $row->driver_owner_count;
                $counts['pending_dept_head'] += $driverOwned;
                $counts['pending_staff'] += $count - $driverOwned;
            }

            if ($status === 'approved') {
                $counts['approved'] += $count;
            }

            if (in_array($status, ['declined', 'rejected'], true)) {
                $counts['declined'] += $count;
            }
        }

        if ($user->hasAnyRole(['admin', 'fuel_staff'])) {
            $counts['approved'] = FuelWithdrawalSlip::query()
                ->availableForRecord()
                ->count();
        } else {
            $counts['approved'] = (clone $query)->availableForRecord()->count();
        }

        return $counts;
    }

    public function uncategorizedFuelAssetsCount(User $user): int
    {
        if ($user->currentRole() !== 'fuel_staff') {
            return 0;
        }

        return $user->managedFuelAssets()
            ->where('status', 'serviceable')
            ->where(function (Builder $query): void {
                $query->whereNull('fuel_service_category')
                    ->orWhere('fuel_service_category', '');
            })
            ->count();
    }

    public function actionableWithdrawalSlipsQuery(User $user): Builder
    {
        $role = $user->currentRole();
        $query = $this->withdrawalSlipBaseQuery($user, $role);

        return match ($role) {
            'admin' => $query->whereIn('status', ['pending', 'pending_dept_head', 'pending_staff']),
            'fuel_staff' => $query->where(function (Builder $statusQuery): void {
                $statusQuery->where('status', 'pending_staff')
                    ->orWhere(function (Builder $legacyQuery): void {
                        $legacyQuery->where('status', 'pending')
                            ->whereDoesntHave('creator', fn (Builder $creatorQuery) => $creatorQuery->where('role', 'driver'));
                    });
            }),
            'department_head' => $query->where(function (Builder $statusQuery): void {
                $statusQuery->where('status', 'pending_dept_head')
                    ->orWhere(function (Builder $legacyQuery): void {
                        $legacyQuery->where('status', 'pending')
                            ->whereHas('creator', fn (Builder $creatorQuery) => $creatorQuery->where('role', 'driver'));
                    });
            }),
            default => $query->whereRaw('1 = 0'),
        };
    }

    public static function invalidateCache(): void
    {
        $generation = (int) Cache::get(self::CACHE_GENERATION_KEY, 1);
        Cache::forever(self::CACHE_GENERATION_KEY, $generation + 1);
    }

    private function maintenanceCount(User $user, string $role): int
    {
        if ($role === 'department_head') {
            $departmentUserIds = User::query()
                ->where('department', $user->department)
                ->where('role', 'driver')
                ->pluck('user_id');

            return DefectReport::query()
                ->where('status', 'pending_approval')
                ->where('is_archived', false)
                ->where(function (Builder $query) use ($departmentUserIds, $user): void {
                    $query->whereIn('reported_by', $departmentUserIds)
                        ->orWhere('department', $user->department);
                })
                ->count();
        }

        if (in_array($role, ['admin', 'staff2'], true)) {
            return DefectReport::query()
                ->where('status', 'awaiting_signature')
                ->count();
        }

        return 0;
    }

    private function withdrawalSlipCount(User $user, string $role): int
    {
        if (! in_array($role, ['admin', 'fuel_staff', 'department_head'], true)) {
            return 0;
        }

        return $this->actionableWithdrawalSlipsQuery($user)->count();
    }

    private function upcomingTripTicketCount(User $user, string $role): int
    {
        if (! in_array($role, ['driver', 'department_head'], true)) {
            return 0;
        }

        $today = today(config('app.timezone'));
        $query = FuelWithdrawalSlip::query()
            ->standalone()
            ->active()
            ->whereDate('date', '>=', $today->copy()->subDay()->toDateString())
            ->whereDate('date', '<=', $today->copy()->addDay()->toDateString())
            ->whereIn('status', ['pending', 'pending_dept_head', 'pending_staff', 'approved'])
            ->whereNull('fuel_record_id')
            ->whereNotExists(function ($records): void {
                $records->selectRaw('1')->from('fuel_records')
                    ->whereColumn('fuel_records.slip_id', 'fuel_withdrawal_slips.fuel_withdrawal_slip_id');
            });

        if ($role === 'driver') {
            $query->where('user_id', $user->user_id);
        } else {
            $departmentUserIds = User::query()
                ->where('department', $user->department)
                ->pluck('user_id');

            $query->where(function (Builder $departmentQuery) use ($user, $departmentUserIds): void {
                $departmentQuery->where('created_by', $user->user_id)
                    ->orWhereIn('user_id', $departmentUserIds);

                if ($user->department_id) {
                    $departmentQuery->orWhere('requesting_department_id', $user->department_id);
                }
            });
        }

        $upcomingDates = [$today->toDateString(), $today->copy()->addDay()->toDateString()];

        // Date casts can store local midnight as the previous UTC date. Match
        // the same Manila date shown in the trip ticket table.
        return $query->get(['date'])->filter(
            fn (FuelWithdrawalSlip $slip) => in_array($slip->date?->toDateString(), $upcomingDates, true)
        )->count();
    }

    private function unpaidMaintenanceCount(string $role): int
    {
        if (! in_array($role, ['admin', 'staff2'], true)) {
            return 0;
        }

        return Maintenance::query()
            ->where('is_paid', false)
            ->whereNull('archived_at')
            ->count();
    }

    private function withdrawalSlipBaseQuery(User $user, string $role): Builder
    {
        $query = FuelWithdrawalSlip::query()
            ->standalone()
            ->active()
            ->where('status', '!=', 'approved');

        if ($role === 'department_head') {
            $departmentUserIds = User::query()
                ->where('department', $user->department)
                ->pluck('user_id')
                ->all();

            $query->where(function (Builder $departmentQuery) use ($user, $departmentUserIds): void {
                $departmentQuery->where('created_by', $user->user_id)
                    ->orWhereIn('user_id', $departmentUserIds);

                if ($user->department_id) {
                    $departmentQuery->orWhere('requesting_department_id', $user->department_id);
                }
            });
        }

        return $query;
    }
}
