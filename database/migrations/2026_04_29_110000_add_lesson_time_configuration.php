<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('staff_institutions', function (Blueprint $table): void {
            $table->time('lesson_start_time')->default('07:00:00')->after('jp_duration_minutes');
        });

        Schema::table('academic_schedules', function (Blueprint $table): void {
            $table->unsignedSmallInteger('start_slot_number')->nullable()->after('day_of_week');
            $table->unsignedSmallInteger('jp_count')->nullable()->after('start_slot_number');
        });
    }

    public function down(): void
    {
        Schema::table('academic_schedules', function (Blueprint $table): void {
            $table->dropColumn(['start_slot_number', 'jp_count']);
        });

        Schema::table('staff_institutions', function (Blueprint $table): void {
            $table->dropColumn('lesson_start_time');
        });
    }
};
