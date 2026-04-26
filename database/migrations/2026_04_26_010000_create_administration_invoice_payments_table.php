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
        Schema::create('administration_invoice_payments', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('administration_invoice_id')->constrained('administration_invoices')->cascadeOnDelete();
            $table->decimal('amount', 14, 2);
            $table->string('payment_method')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->text('notes')->nullable();
            $table->foreignUuid('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['paid_at', 'created_at']);
        });

        DB::table('administration_invoices')
            ->where('paid_amount', '>', 0)
            ->orderBy('created_at')
            ->get()
            ->each(function (object $invoice): void {
                DB::table('administration_invoice_payments')->insert([
                    'id' => (string) Str::uuid(),
                    'administration_invoice_id' => $invoice->id,
                    'amount' => $invoice->paid_amount,
                    'payment_method' => $invoice->payment_method,
                    'paid_at' => $invoice->paid_at,
                    'notes' => 'Migrasi dari nominal terbayar awal.',
                    'recorded_by' => $invoice->updated_by ?? $invoice->created_by,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            });
    }

    public function down(): void
    {
        Schema::dropIfExists('administration_invoice_payments');
    }
};
