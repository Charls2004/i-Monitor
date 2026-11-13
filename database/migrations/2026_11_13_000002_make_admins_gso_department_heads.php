<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $departmentId = DB::table('departments')->whereRaw('LOWER(TRIM(name)) = ?', ['gso'])->value('department_id');
        if (! $departmentId) {
            $departmentId = DB::table('departments')->insertGetId([
                'name' => 'GSO', 'is_active' => true, 'created_at' => now(), 'updated_at' => now(),
            ], 'department_id');
        }

        DB::table('users')->where('role', 'admin')->update([
            'secondary_role' => 'department_head',
            'department' => 'GSO',
            'department_id' => $departmentId,
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        // Preserve account role assignments on rollback; automatic unlinking could remove pre-existing dual roles.
    }
};
