<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('user_agreements', function (Blueprint $table): void {
            $table->id('agreement_id');
            // This project intentionally converted users.user_id to a signed INT.
            // The child column must match it exactly for MySQL foreign keys.
            $table->integer('user_id');
            $table->string('privacy_policy_version', 50);
            $table->string('terms_of_use_version', 50);
            $table->string('status', 30)->default('acknowledged');
            $table->timestamp('acknowledged_at');
            $table->timestamps();

            $table->foreign('user_id')->references('user_id')->on('users')->cascadeOnDelete();
            $table->unique(
                ['user_id', 'privacy_policy_version', 'terms_of_use_version'],
                'user_agreements_user_versions_unique'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_agreements');
    }
};
