<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Add secondary_role to users.
     *
     * This column is set to 'department_head' when an admin account is also
     * linked to a Department Head role, or to 'admin' when a department_head
     * account is also linked to an Administrator role.
     * NULL means the account holds only its primary role and cannot switch.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('secondary_role')->nullable()->after('department');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('secondary_role');
        });
    }
};

