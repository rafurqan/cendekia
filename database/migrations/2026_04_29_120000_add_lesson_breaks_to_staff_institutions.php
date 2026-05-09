<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('staff_institutions', function (Blueprint $table): void {
            $table->json('lesson_breaks')->nullable()->after('lesson_start_time');
        });
    }

    public function down(): void
    {
        Schema::table('staff_institutions', function (Blueprint $table): void {
            $table->dropColumn('lesson_breaks');
        });
    }
};
