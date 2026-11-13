<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class FuelLinksAuditCommand extends Command
{
    protected $signature = 'fuel:links:audit';
    protected $description = 'Read-only preflight audit of Fuel Record and withdrawal-slip links';

    public function handle(): int
    {
        $issues = collect();
        $slips = DB::table('fuel_withdrawal_slips')->whereNotNull('fuel_record_id')->get();

        foreach ($slips as $slip) {
            $record = DB::table('fuel_records')->where('fuel_record_id', $slip->fuel_record_id)->first();
            if (! $record) {
                $issues->push(['missing_record', $slip->fuel_withdrawal_slip_id, $slip->fuel_record_id, 'Reverse link points to a missing record']);
                continue;
            }
            if (Schema::hasColumn('fuel_records', 'slip_id') && $record->slip_id && (int) $record->slip_id !== (int) $slip->fuel_withdrawal_slip_id) {
                $issues->push(['direction_conflict', $slip->fuel_withdrawal_slip_id, $record->fuel_record_id, "Record points to slip {$record->slip_id}"]);
            }
        }

        if (Schema::hasColumn('fuel_records', 'slip_id')) {
            DB::table('fuel_records')->whereNotNull('slip_id')->select('slip_id', DB::raw('COUNT(*) as total'))
                ->groupBy('slip_id')->havingRaw('COUNT(*) > 1')->get()
                ->each(fn ($row) => $issues->push(['duplicate', $row->slip_id, '-', "{$row->total} records use this slip"]));
        }

        $this->table(['Type', 'Slip', 'Record', 'Detail'], $issues->all());
        $this->line($issues->isEmpty() ? 'No link conflicts found.' : "{$issues->count()} link conflict(s) found; resolve them before migration.");
        return $issues->isEmpty() ? self::SUCCESS : self::FAILURE;
    }
}
