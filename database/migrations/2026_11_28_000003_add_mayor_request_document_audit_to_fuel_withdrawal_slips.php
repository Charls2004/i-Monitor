<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('fuel_withdrawal_slips', 'mayor_request_document_name')) {
            Schema::table('fuel_withdrawal_slips', function (Blueprint $table): void {
                $table->string('mayor_request_document_name')->nullable()->after('mayor_request_document_path');
            });
        }

        if (! Schema::hasColumn('fuel_withdrawal_slips', 'mayor_request_document_mime')) {
            Schema::table('fuel_withdrawal_slips', function (Blueprint $table): void {
                $table->string('mayor_request_document_mime', 100)->nullable()->after('mayor_request_document_name');
            });
        }

        if (! Schema::hasColumn('fuel_withdrawal_slips', 'mayor_request_document_size')) {
            Schema::table('fuel_withdrawal_slips', function (Blueprint $table): void {
                $table->unsignedBigInteger('mayor_request_document_size')->nullable()->after('mayor_request_document_mime');
            });
        }

        if (! Schema::hasColumn('fuel_withdrawal_slips', 'mayor_request_document_uploaded_by')) {
            Schema::table('fuel_withdrawal_slips', function (Blueprint $table): void {
                // users.user_id is intentionally a signed INT in this project.
                $table->integer('mayor_request_document_uploaded_by')->nullable()->after('mayor_request_document_size');
            });
        } else {
            // A previous failed deployment may have left this as BIGINT UNSIGNED.
            Schema::table('fuel_withdrawal_slips', function (Blueprint $table): void {
                $table->integer('mayor_request_document_uploaded_by')->nullable()->change();
            });
        }

        if (! Schema::hasColumn('fuel_withdrawal_slips', 'mayor_request_document_uploaded_at')) {
            Schema::table('fuel_withdrawal_slips', function (Blueprint $table): void {
                $table->timestamp('mayor_request_document_uploaded_at')->nullable()->after('mayor_request_document_uploaded_by');
            });
        }
    }

    public function down(): void
    {
        foreach ([
            'mayor_request_document_uploaded_at',
            'mayor_request_document_uploaded_by',
            'mayor_request_document_size',
            'mayor_request_document_mime',
            'mayor_request_document_name',
        ] as $column) {
            if (Schema::hasColumn('fuel_withdrawal_slips', $column)) {
                Schema::table('fuel_withdrawal_slips', function (Blueprint $table) use ($column): void {
                    $table->dropColumn($column);
                });
            }
        }
    }
};
