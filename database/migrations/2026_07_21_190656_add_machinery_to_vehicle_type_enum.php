<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() !== 'mysql') {
            return;
        }

        DB::statement("ALTER TABLE `vehicles` MODIFY `vehicle_type` ENUM('motorcycle','four_wheels','floater','machinery') NOT NULL");
    }

    public function down(): void
    {
        if (DB::getDriverName() !== 'mysql') {
            return;
        }

        DB::statement("UPDATE `vehicles` SET `vehicle_type` = 'floater' WHERE `vehicle_type` = 'machinery'");
        DB::statement("ALTER TABLE `vehicles` MODIFY `vehicle_type` ENUM('motorcycle','four_wheels','floater') NOT NULL");
    }
};
