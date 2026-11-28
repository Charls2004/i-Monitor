<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('fuel_withdrawal_slips', function (Blueprint $table): void {
            $table->string('mayor_request_document_name')->nullable()->after('mayor_request_document_path');
            $table->string('mayor_request_document_mime', 100)->nullable()->after('mayor_request_document_name');
            $table->unsignedBigInteger('mayor_request_document_size')->nullable()->after('mayor_request_document_mime');
            $table->foreignId('mayor_request_document_uploaded_by')->nullable()->after('mayor_request_document_size')
                ->constrained('users', 'user_id')->nullOnDelete();
            $table->timestamp('mayor_request_document_uploaded_at')->nullable()->after('mayor_request_document_uploaded_by');
        });
    }

    public function down(): void
    {
        Schema::table('fuel_withdrawal_slips', function (Blueprint $table): void {
            $table->dropForeign(['mayor_request_document_uploaded_by']);
            $table->dropColumn([
                'mayor_request_document_name',
                'mayor_request_document_mime',
                'mayor_request_document_size',
                'mayor_request_document_uploaded_by',
                'mayor_request_document_uploaded_at',
            ]);
        });
    }
};
