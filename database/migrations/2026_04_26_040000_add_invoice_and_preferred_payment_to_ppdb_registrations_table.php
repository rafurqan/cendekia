<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ppdb_registrations', function (Blueprint $table): void {
            $table->string('invoice_number')->nullable()->unique()->after('registration_number');
            $table->string('invoice_access_token', 80)->nullable()->after('invoice_number');
            $table->string('preferred_payment_method', 100)->nullable()->after('payment_status');
        });
    }

    public function down(): void
    {
        Schema::table('ppdb_registrations', function (Blueprint $table): void {
            $table->dropColumn([
                'invoice_number',
                'invoice_access_token',
                'preferred_payment_method',
            ]);
        });
    }
};
