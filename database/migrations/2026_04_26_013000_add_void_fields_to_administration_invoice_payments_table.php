<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('administration_invoice_payments', function (Blueprint $table): void {
            $table->timestamp('voided_at')->nullable()->after('recorded_by');
            $table->text('void_reason')->nullable()->after('voided_at');
            $table->foreignUuid('voided_by')->nullable()->after('void_reason')->constrained('users')->nullOnDelete();
            $table->index(['voided_at', 'paid_at']);
        });
    }

    public function down(): void
    {
        Schema::table('administration_invoice_payments', function (Blueprint $table): void {
            $table->dropIndex(['voided_at', 'paid_at']);
            $table->dropConstrainedForeignId('voided_by');
            $table->dropColumn(['voided_at', 'void_reason']);
        });
    }
};
