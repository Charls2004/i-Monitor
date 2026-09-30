<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('fuel_records') || DB::getDriverName() !== 'mysql') {
            return;
        }

        $userIndexExists = collect(DB::select(
            'SHOW INDEX FROM fuel_records WHERE Key_name = ?',
            ['fuel_records_user_id_index']
        ))->isNotEmpty();

        if (! $userIndexExists) {
            Schema::table('fuel_records', function (Blueprint $table) {
                $table->index('user_id', 'fuel_records_user_id_index');
            });
        }

        $indexNames = [
            'fuel_records_user_id_vehicle_id_record_year_record_month_unique',
            'fuel_records_user_vehicle_period_unique',
        ];

        foreach ($indexNames as $indexName) {
            $exists = collect(DB::select('SHOW INDEX FROM fuel_records WHERE Key_name = ?', [$indexName]))->isNotEmpty();

            if ($exists) {
                Schema::table('fuel_records', function (Blueprint $table) use ($indexName) {
                    $table->dropUnique($indexName);
                });
            }
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('fuel_records') || DB::getDriverName() !== 'mysql') {
            return;
        }

        $indexName = 'fuel_records_user_id_vehicle_id_record_year_record_month_unique';
        $exists = collect(DB::select('SHOW INDEX FROM fuel_records WHERE Key_name = ?', [$indexName]))->isNotEmpty();

        if (! $exists) {
            Schema::table('fuel_records', function (Blueprint $table) {
                $table->unique(['user_id', 'vehicle_id', 'record_year', 'record_month']);
            });
        }
    }
};
