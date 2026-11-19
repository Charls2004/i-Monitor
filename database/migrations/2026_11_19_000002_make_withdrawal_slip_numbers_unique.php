<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $usedNumbers = DB::table('fuel_withdrawal_slips')
            ->whereNotNull('slip_number')
            ->pluck('slip_number')
            ->map(fn ($number) => (string) $number)
            ->flip();

        $nextNumber = DB::table('fuel_withdrawal_slips')
            ->whereNotNull('slip_number')
            ->pluck('slip_number')
            ->filter(fn ($number) => is_numeric($number))
            ->map(fn ($number) => (int) $number)
            ->max() ?? 0;

        $duplicates = DB::table('fuel_withdrawal_slips')
            ->whereNotNull('slip_number')
            ->select('slip_number')
            ->groupBy('slip_number')
            ->havingRaw('COUNT(*) > 1')
            ->pluck('slip_number');

        foreach ($duplicates as $duplicate) {
            $duplicateIds = DB::table('fuel_withdrawal_slips')
                ->where('slip_number', $duplicate)
                ->orderBy('fuel_withdrawal_slip_id')
                ->pluck('fuel_withdrawal_slip_id')
                ->slice(1);

            foreach ($duplicateIds as $slipId) {
                do {
                    $nextNumber++;
                    $replacement = str_pad((string) $nextNumber, 4, '0', STR_PAD_LEFT);
                } while ($usedNumbers->has($replacement));

                DB::table('fuel_withdrawal_slips')
                    ->where('fuel_withdrawal_slip_id', $slipId)
                    ->update(['slip_number' => $replacement]);

                $usedNumbers->put($replacement, true);
            }
        }

        Schema::table('fuel_withdrawal_slips', function (Blueprint $table): void {
            $table->unique('slip_number', 'fuel_withdrawal_slips_slip_number_unique');
        });
    }

    public function down(): void
    {
        Schema::table('fuel_withdrawal_slips', function (Blueprint $table): void {
            $table->dropUnique('fuel_withdrawal_slips_slip_number_unique');
        });
    }
};
