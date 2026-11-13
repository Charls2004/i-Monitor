<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\DB;

class FuelDepartmentsInventoryCommand extends Command
{
    protected $signature = 'fuel:departments:inventory {--json : Output JSON}';
    protected $description = 'Read-only inventory of existing user department values before normalization';

    public function handle(): int
    {
        $rows = User::query()->whereNotNull('department')->where('department', '!=', '')
            ->get(['department'])->groupBy(fn (User $user) => Str::lower(trim($user->department)))
            ->map(fn ($users, $normalized) => [
                'normalized' => $normalized,
                'variants' => $users->pluck('department')->unique()->values()->all(),
                'users' => $users->count(),
                'suggested_name' => trim($users->first()->department),
            ])->values();
        $legacySlips = DB::table('fuel_withdrawal_slips')->orderBy('fuel_withdrawal_slip_id')->get()
            ->map(function ($slip): array {
                $driverDepartment = DB::table('users')->where('user_id', $slip->user_id)->value('department');
                $creatorDepartment = DB::table('users')->where('user_id', $slip->created_by ?? null)->value('department');
                return [
                    'slip' => $slip->slip_number ?: $slip->fuel_withdrawal_slip_id,
                    'proposed_home_department' => $driverDepartment ?: $creatorDepartment ?: 'UNRESOLVED',
                    'basis' => $driverDepartment ? 'based on current driver department' : ($creatorDepartment ? 'based on current creator department' : 'unresolved'),
                ];
            });

        if ($this->option('json')) {
            $this->line(json_encode(['departments' => $rows, 'legacy_slips' => $legacySlips], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
        } else {
            $this->table(['Normalized', 'Variants', 'Users', 'Suggested'], $rows->map(fn ($row) => [
                $row['normalized'], implode(' | ', $row['variants']), $row['users'], $row['suggested_name'],
            ]));
            $this->newLine();
            $this->info('Legacy slip backfill preview');
            $this->table(['Slip', 'Proposed home department', 'Basis'], $legacySlips->map(fn ($row) => array_values($row)));
        }

        $this->warn('Review and merge aliases before migration. department_id becomes authoritative after migration.');
        return self::SUCCESS;
    }
}
