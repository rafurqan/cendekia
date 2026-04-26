<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('academic_attendances', function (Blueprint $table): void {
            $table->foreignUuid('academic_schedule_id')
                ->nullable()
                ->after('academic_subject_id')
                ->constrained('academic_schedules')
                ->nullOnDelete();

            $table->index(['academic_schedule_id', 'attendance_date']);
        });
    }

    public function down(): void
    {
        Schema::table('academic_attendances', function (Blueprint $table): void {
            $table->dropIndex(['academic_schedule_id', 'attendance_date']);
            $table->dropConstrainedForeignId('academic_schedule_id');
        });
    }
};
