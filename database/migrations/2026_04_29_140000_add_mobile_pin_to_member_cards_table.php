<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('member_cards', function (Blueprint $table): void {
            $table->string('pin_hash')->nullable()->after('card_uid');
            $table->timestamp('pin_changed_at')->nullable()->after('pin_hash');
        });
    }

    public function down(): void
    {
        Schema::table('member_cards', function (Blueprint $table): void {
            $table->dropColumn(['pin_hash', 'pin_changed_at']);
        });
    }
};
