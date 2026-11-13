<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('departments', function (Blueprint $table): void {
            $table->increments('department_id');
            $table->string('name')->unique();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::table('users', function (Blueprint $table): void {
            $table->unsignedInteger('department_id')->nullable()->after('department');
            $table->foreign('department_id')->references('department_id')->on('departments')->nullOnDelete();
        });

        Schema::table('fuel_withdrawal_slips', function (Blueprint $table): void {
            $table->unsignedInteger('driver_home_department_id')->nullable()->after('created_by_role');
            $table->unsignedInteger('requesting_department_id')->nullable()->after('driver_home_department_id');
            $table->boolean('admin_fallback')->default(false)->after('requesting_department_id');
            $table->foreign('driver_home_department_id')->references('department_id')->on('departments')->nullOnDelete();
            $table->foreign('requesting_department_id')->references('department_id')->on('departments')->nullOnDelete();
        });

        Schema::table('fuel_records', function (Blueprint $table): void {
            $table->unsignedBigInteger('slip_id')->nullable()->after('fuel_record_id');
            $table->string('charged_to')->nullable()->after('slip_id');
            $table->foreign('slip_id')->references('fuel_withdrawal_slip_id')->on('fuel_withdrawal_slips')->nullOnDelete();
            $table->unique('slip_id');
        });

        Schema::create('fuel_withdrawal_slip_revisions', function (Blueprint $table): void {
            $table->id('revision_id');
            $table->unsignedBigInteger('fuel_withdrawal_slip_id');
            $table->unsignedInteger('revision_number');
            $table->integer('edited_by')->nullable();
            $table->json('before_data');
            $table->json('after_data');
            $table->timestamps();
            $table->foreign('fuel_withdrawal_slip_id')->references('fuel_withdrawal_slip_id')->on('fuel_withdrawal_slips')->cascadeOnDelete();
            $table->foreign('edited_by')->references('user_id')->on('users')->nullOnDelete();
            $table->unique(['fuel_withdrawal_slip_id', 'revision_number'], 'fuel_slip_revision_unique');
        });

        Schema::table('notifications', function (Blueprint $table): void {
            $table->string('event_key')->nullable()->after('data');
            $table->unique(['user_id', 'event_key'], 'notifications_user_event_unique');
        });

        $now = now();
        DB::table('users')->whereNotNull('department')->where('department', '!=', '')
            ->selectRaw('MIN(department) as name')->groupByRaw('LOWER(TRIM(department))')
            ->orderBy('name')->get()->each(function ($row) use ($now): void {
                DB::table('departments')->insertOrIgnore([
                    'name' => trim($row->name), 'is_active' => true,
                    'created_at' => $now, 'updated_at' => $now,
                ]);
            });

        DB::table('users')->whereNotNull('department')->orderBy('user_id')->get()
            ->each(function ($user): void {
                $departmentId = DB::table('departments')
                    ->whereRaw('LOWER(TRIM(name)) = ?', [mb_strtolower(trim((string) $user->department))])
                    ->value('department_id');
                DB::table('users')->where('user_id', $user->user_id)->update(['department_id' => $departmentId]);
            });

        DB::table('fuel_withdrawal_slips')->orderBy('fuel_withdrawal_slip_id')->get()
            ->each(function ($slip): void {
                $home = DB::table('users')->where('user_id', $slip->user_id)->value('department_id')
                    ?: DB::table('users')->where('user_id', $slip->created_by ?? null)->value('department_id');
                $update = [
                    'driver_home_department_id' => $home,
                    'requesting_department_id' => $home,
                ];

                if (in_array($slip->status, ['pending_dept_head', 'pending'], true)) {
                    $eligible = $home && DB::table('users')
                        ->where('department_id', $home)->where('is_active', true)
                        ->where(function ($query): void {
                            $query->where('role', 'department_head')->orWhere('secondary_role', 'department_head');
                        })
                        ->whereNotIn('user_id', array_filter([$slip->user_id, $slip->created_by ?? null]))
                        ->exists();
                    $update['admin_fallback'] = ! $eligible;
                }

                DB::table('fuel_withdrawal_slips')->where('fuel_withdrawal_slip_id', $slip->fuel_withdrawal_slip_id)->update($update);

                if (($update['admin_fallback'] ?? false) && in_array($slip->status, ['pending_dept_head', 'pending'], true)) {
                    DB::table('users')->where('role', 'admin')->where('is_active', true)->pluck('user_id')
                        ->each(function ($adminId) use ($slip, $now): void {
                            $eventKey = "fuel:{$slip->fuel_withdrawal_slip_id}:migration_admin_fallback";
                            $exists = DB::table('notifications')->where('user_id', $adminId)
                                ->where('event_key', $eventKey)->exists();
                            if (! $exists) {
                                DB::table('notifications')->insert([
                                    'user_id' => $adminId,
                                    'title' => 'Withdrawal Slip Routed to Admin',
                                    'message' => "Slip #{$slip->slip_number} has no eligible Department Head reviewer.",
                                    'data' => json_encode(['event_key' => $eventKey, 'template' => 'fuel_workflow']),
                                    'event_key' => $eventKey,
                                    'is_read' => false,
                                    'fuel_withdrawal_slip_id' => $slip->fuel_withdrawal_slip_id,
                                    'sent_at' => $now,
                                    'created_at' => $now,
                                    'updated_at' => $now,
                                ]);
                            }
                        });
                }
            });

        DB::table('fuel_withdrawal_slips')->whereNotNull('fuel_record_id')->orderBy('fuel_withdrawal_slip_id')->get()
            ->each(function ($slip): void {
                DB::table('fuel_records')->where('fuel_record_id', $slip->fuel_record_id)->update([
                    'slip_id' => $slip->fuel_withdrawal_slip_id,
                    'charged_to' => $slip->charged_to,
                ]);
            });
    }

    public function down(): void
    {
        Schema::table('notifications', function (Blueprint $table): void {
            $table->dropUnique('notifications_user_event_unique');
            $table->dropColumn('event_key');
        });
        Schema::dropIfExists('fuel_withdrawal_slip_revisions');
        Schema::table('fuel_records', function (Blueprint $table): void {
            $table->dropForeign(['slip_id']);
            $table->dropUnique(['slip_id']);
            $table->dropColumn(['slip_id', 'charged_to']);
        });
        Schema::table('fuel_withdrawal_slips', function (Blueprint $table): void {
            $table->dropForeign(['driver_home_department_id']);
            $table->dropForeign(['requesting_department_id']);
            $table->dropColumn(['driver_home_department_id', 'requesting_department_id', 'admin_fallback']);
        });
        Schema::table('users', function (Blueprint $table): void {
            $table->dropForeign(['department_id']);
            $table->dropColumn('department_id');
        });
        Schema::dropIfExists('departments');
    }
};
