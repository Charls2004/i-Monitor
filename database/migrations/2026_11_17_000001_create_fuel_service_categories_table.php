<?php

use App\Support\FuelServiceCategories;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('fuel_service_categories', function (Blueprint $table): void {
            $table->id();
            $table->string('name')->unique();
            $table->timestamps();
        });

        $categories = collect(FuelServiceCategories::all());

        if (Schema::hasTable('vehicles') && Schema::hasColumn('vehicles', 'fuel_service_category')) {
            $categories = $categories->merge(
                DB::table('vehicles')->whereNotNull('fuel_service_category')->pluck('fuel_service_category')
            );
        }

        $now = now();
        DB::table('fuel_service_categories')->insert(
            $categories->map(fn ($name) => trim((string) $name))
                ->filter()->unique(fn ($name) => mb_strtolower($name))->sort()->values()
                ->map(fn ($name) => ['name' => $name, 'created_at' => $now, 'updated_at' => $now])
                ->all()
        );
    }

    public function down(): void
    {
        Schema::dropIfExists('fuel_service_categories');
    }
};
