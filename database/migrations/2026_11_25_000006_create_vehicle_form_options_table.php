<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('vehicle_form_options', function (Blueprint $table): void {
            $table->id();
            $table->string('category', 50);
            $table->string('value');
            $table->timestamps();
            $table->unique(['category', 'value']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vehicle_form_options');
    }
};
