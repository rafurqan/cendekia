<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ppdb_registration_payments', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('ppdb_registration_id')->constrained('ppdb_registrations')->cascadeOnDelete();
            $table->string('receipt_number')->unique();
            $table->unsignedBigInteger('amount');
            $table->string('payment_method', 100)->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->text('notes')->nullable();
            $table->foreignUuid('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('voided_at')->nullable();
            $table->text('void_reason')->nullable();
            $table->foreignUuid('voided_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['paid_at', 'created_at']);
            $table->index(['voided_at', 'paid_at']);
        });

        DB::table('ppdb_registrations')
            ->where('paid_amount', '>', 0)
            ->orderBy('created_at')
            ->get()
            ->each(function (object $registration, int $index): void {
                DB::table('ppdb_registration_payments')->insert([
                    'id' => (string) Str::uuid(),
                    'ppdb_registration_id' => $registration->id,
                    'receipt_number' => 'PPDB-PAY-MIG-'.str_pad((string) ($index + 1), 6, '0', STR_PAD_LEFT),
                    'amount' => (int) $registration->paid_amount,
                    'payment_method' => null,
                    'paid_at' => $registration->paid_at,
                    'notes' => 'Migrasi dari nominal terbayar awal.',
                    'recorded_by' => null,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            });
    }

    public function down(): void
    {
        Schema::dropIfExists('ppdb_registration_payments');
    }
};
