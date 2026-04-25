<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ppdb_registrations', function (Blueprint $table) {
            $table->json('payment_snapshot')->nullable()->after('internal_notes');
            $table->string('payment_status', 32)->default('unpaid')->index()->after('payment_snapshot');
            $table->unsignedBigInteger('payment_amount')->default(0)->after('payment_status');
            $table->unsignedBigInteger('minimum_payment_amount')->default(0)->after('payment_amount');
            $table->unsignedBigInteger('paid_amount')->default(0)->after('minimum_payment_amount');
            $table->timestamp('paid_at')->nullable()->index()->after('paid_amount');
            $table->foreignUuid('student_id')->nullable()->after('reviewed_by')->constrained('students')->nullOnDelete();
            $table->timestamp('converted_at')->nullable()->index()->after('student_id');
            $table->foreignUuid('converted_by')->nullable()->after('converted_at')->constrained('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('ppdb_registrations', function (Blueprint $table) {
            $table->dropConstrainedForeignId('converted_by');
            $table->dropConstrainedForeignId('student_id');
            $table->dropColumn([
                'payment_snapshot',
                'payment_status',
                'payment_amount',
                'minimum_payment_amount',
                'paid_amount',
                'paid_at',
                'converted_at',
            ]);
        });
    }
};
