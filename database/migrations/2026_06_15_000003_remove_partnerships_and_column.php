<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Drop foreign key and column from maintenances if they exist
        if (Schema::hasColumn('maintenances', 'partnership_id')) {
            Schema::table('maintenances', function (Blueprint $table) {
                $table->dropForeign(['partnership_id']);
                $table->dropColumn('partnership_id');
            });
        }

        // Drop the partnerships table if it exists
        if (Schema::hasTable('partnerships')) {
            Schema::dropIfExists('partnerships');
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Recreate partnerships table (basic structure) – optional for rollback
        Schema::create('partnerships', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->timestamps();
        });

        // Re-add partnership_id column with foreign key
        Schema::table('maintenances', function (Blueprint $table) {
            $table->unsignedBigInteger('partnership_id')->nullable()->after('archived_at');
            $table->foreign('partnership_id')->references('id')->on('partnerships')->onDelete('set null');
        });
    }
};
?>
