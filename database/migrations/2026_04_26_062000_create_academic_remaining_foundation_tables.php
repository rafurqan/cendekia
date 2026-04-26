<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('academic_events', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('institution_id')->nullable()->constrained('staff_institutions')->nullOnDelete();
            $table->foreignUuid('academic_year_id')->nullable()->constrained('academic_years')->nullOnDelete();
            $table->string('title');
            $table->string('category', 40)->default('general')->index();
            $table->timestamp('starts_at')->index();
            $table->timestamp('ends_at')->nullable();
            $table->string('location')->nullable();
            $table->string('audience')->nullable();
            $table->text('description')->nullable();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();

            $table->index(['institution_id', 'starts_at']);
            $table->index(['academic_year_id', 'starts_at']);
        });

        Schema::table('academic_attendances', function (Blueprint $table): void {
            $table->foreignUuid('academic_event_id')
                ->nullable()
                ->after('academic_schedule_id')
                ->constrained('academic_events')
                ->nullOnDelete();

            $table->index(['academic_event_id', 'status']);
        });

        Schema::create('academic_assignments', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('institution_id')->nullable()->constrained('staff_institutions')->nullOnDelete();
            $table->foreignUuid('academic_year_id')->nullable()->constrained('academic_years')->nullOnDelete();
            $table->foreignUuid('classroom_id')->nullable()->constrained('classrooms')->nullOnDelete();
            $table->foreignUuid('academic_subject_id')->nullable()->constrained('academic_subjects')->nullOnDelete();
            $table->foreignUuid('teacher_id')->nullable()->constrained('teachers')->nullOnDelete();
            $table->string('title');
            $table->date('assigned_at')->nullable();
            $table->timestamp('due_at')->nullable();
            $table->string('status', 32)->default('assigned')->index();
            $table->decimal('max_score', 5, 2)->default(100);
            $table->unsignedSmallInteger('submission_count')->default(0);
            $table->text('notes')->nullable();
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();

            $table->index(['academic_year_id', 'classroom_id']);
            $table->index(['academic_subject_id', 'due_at']);
        });

        Schema::create('academic_report_cards', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('institution_id')->nullable()->constrained('staff_institutions')->nullOnDelete();
            $table->foreignUuid('academic_year_id')->constrained('academic_years')->cascadeOnDelete();
            $table->foreignUuid('classroom_id')->nullable()->constrained('classrooms')->nullOnDelete();
            $table->foreignUuid('student_id')->constrained('students')->cascadeOnDelete();
            $table->foreignUuid('homeroom_teacher_id')->nullable()->constrained('teachers')->nullOnDelete();
            $table->string('term', 40);
            $table->string('status', 32)->default('draft')->index();
            $table->decimal('average_score', 5, 2)->default(0);
            $table->json('attendance_summary')->nullable();
            $table->text('notes')->nullable();
            $table->timestamp('published_at')->nullable();
            $table->timestamps();

            $table->unique(['student_id', 'academic_year_id', 'term']);
            $table->index(['academic_year_id', 'classroom_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('academic_report_cards');
        Schema::dropIfExists('academic_assignments');

        Schema::table('academic_attendances', function (Blueprint $table): void {
            $table->dropIndex(['academic_event_id', 'status']);
            $table->dropConstrainedForeignId('academic_event_id');
        });

        Schema::dropIfExists('academic_events');
    }
};
