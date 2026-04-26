<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('academic_subjects', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('institution_id')->nullable()->constrained('staff_institutions')->nullOnDelete();
            $table->foreignUuid('grade_level_id')->nullable()->constrained('grade_levels')->nullOnDelete();
            $table->foreignUuid('major_id')->nullable()->constrained('majors')->nullOnDelete();
            $table->string('code', 40);
            $table->string('name');
            $table->unsignedSmallInteger('weekly_hours')->default(0);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();

            $table->unique(['institution_id', 'code']);
        });

        Schema::create('academic_attendances', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('institution_id')->nullable()->constrained('staff_institutions')->nullOnDelete();
            $table->foreignUuid('academic_year_id')->nullable()->constrained('academic_years')->nullOnDelete();
            $table->foreignUuid('classroom_id')->nullable()->constrained('classrooms')->nullOnDelete();
            $table->foreignUuid('academic_subject_id')->nullable()->constrained('academic_subjects')->nullOnDelete();
            $table->string('scope', 40)->index();
            $table->uuidMorphs('attendable');
            $table->date('attendance_date')->index();
            $table->string('status', 32)->index();
            $table->unsignedSmallInteger('minutes')->default(0);
            $table->timestamp('checked_in_at')->nullable();
            $table->timestamp('checked_out_at')->nullable();
            $table->text('notes')->nullable();
            $table->foreignUuid('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['scope', 'attendance_date']);
            $table->index(['institution_id', 'attendance_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('academic_attendances');
        Schema::dropIfExists('academic_subjects');
    }
};
