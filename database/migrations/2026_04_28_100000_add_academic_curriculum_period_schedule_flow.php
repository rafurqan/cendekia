<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('curriculums', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->string('code')->unique();
            $table->string('name');
            $table->text('description')->nullable();
            $table->unsignedSmallInteger('effective_year')->nullable();
            $table->boolean('is_active')->default(true)->index();
            $table->softDeletes();
            $table->timestamps();
        });

        Schema::table('staff_institutions', function (Blueprint $table): void {
            $table->string('level', 16)->nullable()->after('name')->index();
            $table->string('academic_term_mode', 16)->default('SEMESTER')->after('level');
            $table->unsignedSmallInteger('terms_per_year')->default(2)->after('academic_term_mode');
            $table->boolean('has_majors')->default(false)->after('terms_per_year');
            $table->foreignUuid('default_curriculum_id')->nullable()->after('has_majors')->constrained('curriculums')->nullOnDelete();
            $table->unsignedSmallInteger('jp_duration_minutes')->default(45)->after('default_curriculum_id');
            $table->unsignedSmallInteger('jp_per_day_max')->default(10)->after('jp_duration_minutes');
            $table->json('school_days')->nullable()->after('jp_per_day_max');
        });

        Schema::table('academic_years', function (Blueprint $table): void {
            $table->foreignUuid('institution_id')->nullable()->after('id')->constrained('staff_institutions')->nullOnDelete();
            $table->index(['institution_id', 'is_active'], 'academic_years_institution_active_index');
        });

        Schema::create('academic_terms', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('academic_year_id')->constrained('academic_years')->cascadeOnDelete();
            $table->string('name');
            $table->unsignedSmallInteger('sequence');
            $table->date('start_date');
            $table->date('end_date');
            $table->boolean('is_active')->default(false)->index();
            $table->softDeletes();
            $table->timestamps();

            $table->unique(['academic_year_id', 'sequence'], 'academic_terms_year_sequence_unique');
        });

        Schema::create('academic_periods', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('institution_id')->constrained('staff_institutions')->cascadeOnDelete();
            $table->foreignUuid('academic_year_id')->constrained('academic_years')->cascadeOnDelete();
            $table->foreignUuid('academic_term_id')->nullable()->constrained('academic_terms')->nullOnDelete();
            $table->foreignUuid('curriculum_id')->constrained('curriculums')->restrictOnDelete();
            $table->string('code');
            $table->date('start_date');
            $table->date('end_date');
            $table->boolean('is_active')->default(false)->index();
            $table->softDeletes();
            $table->timestamps();

            $table->unique(['institution_id', 'code'], 'academic_periods_institution_code_unique');
            $table->index(['institution_id', 'academic_year_id'], 'academic_periods_institution_year_index');
        });

        DB::statement('
            CREATE UNIQUE INDEX academic_periods_one_active_per_institution
            ON academic_periods (institution_id)
            WHERE is_active = true AND deleted_at IS NULL
        ');

        Schema::table('academic_subjects', function (Blueprint $table): void {
            $table->string('category', 40)->default('WAJIB_NASIONAL')->after('name')->index();
            $table->text('description')->nullable()->after('category');
            $table->softDeletes();
        });

        Schema::create('subject_offerings', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('subject_id')->constrained('academic_subjects')->cascadeOnDelete();
            $table->foreignUuid('curriculum_id')->constrained('curriculums')->restrictOnDelete();
            $table->foreignUuid('grade_level_id')->constrained('grade_levels')->restrictOnDelete();
            $table->foreignUuid('major_id')->nullable()->constrained('majors')->nullOnDelete();
            $table->foreignUuid('academic_period_id')->nullable()->constrained('academic_periods')->cascadeOnDelete();
            $table->unsignedSmallInteger('weekly_jp')->default(0);
            $table->boolean('is_active')->default(true)->index();
            $table->softDeletes();
            $table->timestamps();

            $table->index(['curriculum_id', 'grade_level_id', 'major_id'], 'subject_offerings_curriculum_grade_major_index');
            $table->index(['academic_period_id', 'is_active'], 'subject_offerings_period_active_index');
        });

        $uuidNull = DB::getDriverName() === 'pgsql'
            ? "'00000000-0000-0000-0000-000000000000'::uuid"
            : "'00000000-0000-0000-0000-000000000000'";

        DB::statement("
            CREATE UNIQUE INDEX subject_offerings_context_unique
            ON subject_offerings (
                subject_id,
                curriculum_id,
                grade_level_id,
                COALESCE(major_id, {$uuidNull}),
                COALESCE(academic_period_id, {$uuidNull})
            )
            WHERE deleted_at IS NULL
        ");

        Schema::create('rooms', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('institution_id')->nullable()->constrained('staff_institutions')->nullOnDelete();
            $table->string('code');
            $table->string('name');
            $table->unsignedSmallInteger('capacity')->nullable();
            $table->string('type', 40)->default('KELAS');
            $table->boolean('is_active')->default(true)->index();
            $table->softDeletes();
            $table->timestamps();

            $table->unique(['institution_id', 'code'], 'rooms_institution_code_unique');
        });

        Schema::create('time_slots', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('institution_id')->nullable()->constrained('staff_institutions')->nullOnDelete();
            $table->string('day_of_week', 3);
            $table->unsignedSmallInteger('slot_number');
            $table->time('start_time');
            $table->time('end_time');
            $table->boolean('is_break')->default(false);
            $table->boolean('is_active')->default(true)->index();
            $table->softDeletes();
            $table->timestamps();

            $table->unique(['institution_id', 'day_of_week', 'slot_number'], 'time_slots_institution_day_slot_unique');
            $table->index(['institution_id', 'day_of_week', 'start_time'], 'time_slots_context_index');
        });

        Schema::table('classrooms', function (Blueprint $table): void {
            $table->foreignUuid('academic_period_id')->nullable()->after('academic_year_id')->constrained('academic_periods')->nullOnDelete();
            $table->foreignUuid('room_id')->nullable()->after('major_id')->constrained('rooms')->nullOnDelete();
            $table->unsignedSmallInteger('capacity')->default(36)->after('room_id');
        });

        Schema::create('homeroom_assignments', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('classroom_id')->constrained('classrooms')->cascadeOnDelete();
            $table->foreignUuid('teacher_id')->constrained('teachers')->restrictOnDelete();
            $table->string('role', 32)->default('PRIMARY');
            $table->date('start_date');
            $table->date('end_date')->nullable();
            $table->string('status', 32)->default('ACTIVE')->index();
            $table->text('notes')->nullable();
            $table->softDeletes();
            $table->timestamps();

            $table->index(['classroom_id', 'role', 'status'], 'homeroom_assignments_class_role_status_index');
        });

        DB::statement("
            CREATE UNIQUE INDEX homeroom_assignments_one_active_primary
            ON homeroom_assignments (classroom_id)
            WHERE role = 'PRIMARY' AND status = 'ACTIVE' AND deleted_at IS NULL
        ");

        Schema::table('student_classroom_assignments', function (Blueprint $table): void {
            $table->foreignUuid('academic_period_id')->nullable()->after('academic_year_id')->constrained('academic_periods')->nullOnDelete();
            $table->string('status', 32)->default('ACTIVE')->after('classroom_id')->index();
            $table->timestamp('enrolled_at')->nullable()->after('status');
            $table->timestamp('ended_at_time')->nullable()->after('enrolled_at');
            $table->string('source', 32)->default('MANUAL')->after('ended_at_time');
            $table->foreignUuid('previous_enrollment_id')->nullable()->after('source')->constrained('student_classroom_assignments')->nullOnDelete();
        });

        DB::statement("
            CREATE UNIQUE INDEX student_classroom_assignments_one_active_per_period
            ON student_classroom_assignments (student_id, academic_period_id)
            WHERE status = 'ACTIVE' AND academic_period_id IS NOT NULL
        ");

        Schema::create('teaching_assignments', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('classroom_id')->constrained('classrooms')->cascadeOnDelete();
            $table->foreignUuid('subject_id')->constrained('academic_subjects')->restrictOnDelete();
            $table->foreignUuid('academic_period_id')->constrained('academic_periods')->cascadeOnDelete();
            $table->foreignUuid('subject_offering_id')->nullable()->constrained('subject_offerings')->nullOnDelete();
            $table->unsignedSmallInteger('weekly_jp_override')->nullable();
            $table->boolean('is_active')->default(true)->index();
            $table->softDeletes();
            $table->timestamps();

            $table->unique(['classroom_id', 'subject_id', 'academic_period_id'], 'teaching_assignments_class_subject_period_unique');
            $table->index(['academic_period_id', 'is_active'], 'teaching_assignments_period_active_index');
        });

        Schema::create('teaching_assignment_teachers', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('teaching_assignment_id')->constrained('teaching_assignments')->cascadeOnDelete();
            $table->foreignUuid('teacher_id')->constrained('teachers')->restrictOnDelete();
            $table->string('role', 32)->default('LEAD');
            $table->date('start_date');
            $table->date('end_date')->nullable();
            $table->string('status', 32)->default('ACTIVE')->index();
            $table->unsignedSmallInteger('weekly_jp_share')->nullable();
            $table->softDeletes();
            $table->timestamps();

            $table->index(['teaching_assignment_id', 'role', 'status'], 'teaching_assignment_teachers_assignment_role_status_index');
            $table->index(['teacher_id', 'status'], 'teaching_assignment_teachers_teacher_status_index');
        });

        DB::statement("
            CREATE UNIQUE INDEX teaching_assignment_teachers_one_active_lead
            ON teaching_assignment_teachers (teaching_assignment_id)
            WHERE role = 'LEAD' AND status = 'ACTIVE' AND deleted_at IS NULL
        ");

        Schema::create('schedule_entries', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('academic_period_id')->constrained('academic_periods')->cascadeOnDelete();
            $table->foreignUuid('classroom_id')->constrained('classrooms')->cascadeOnDelete();
            $table->foreignUuid('teaching_assignment_id')->constrained('teaching_assignments')->cascadeOnDelete();
            $table->foreignUuid('time_slot_id')->constrained('time_slots')->restrictOnDelete();
            $table->foreignUuid('room_id')->nullable()->constrained('rooms')->nullOnDelete();
            $table->foreignUuid('legacy_academic_schedule_id')->nullable()->unique()->constrained('academic_schedules')->nullOnDelete();
            $table->boolean('is_active')->default(true)->index();
            $table->softDeletes();
            $table->timestamps();

            $table->index(['academic_period_id', 'classroom_id', 'time_slot_id'], 'schedule_entries_period_class_slot_index');
            $table->index(['room_id', 'time_slot_id'], 'schedule_entries_room_slot_index');
        });

        DB::statement('
            CREATE UNIQUE INDEX schedule_entries_period_class_slot_unique
            ON schedule_entries (academic_period_id, classroom_id, time_slot_id)
            WHERE deleted_at IS NULL
        ');

        DB::statement('
            CREATE UNIQUE INDEX schedule_entries_period_room_slot_unique
            ON schedule_entries (academic_period_id, room_id, time_slot_id)
            WHERE room_id IS NOT NULL AND deleted_at IS NULL
        ');
    }

    public function down(): void
    {
        DB::statement('DROP INDEX IF EXISTS schedule_entries_period_room_slot_unique');
        DB::statement('DROP INDEX IF EXISTS schedule_entries_period_class_slot_unique');
        DB::statement('DROP INDEX IF EXISTS teaching_assignment_teachers_one_active_lead');
        DB::statement('DROP INDEX IF EXISTS student_classroom_assignments_one_active_per_period');
        DB::statement('DROP INDEX IF EXISTS homeroom_assignments_one_active_primary');
        DB::statement('DROP INDEX IF EXISTS subject_offerings_context_unique');
        DB::statement('DROP INDEX IF EXISTS academic_periods_one_active_per_institution');
        Schema::dropIfExists('schedule_entries');
        Schema::dropIfExists('teaching_assignment_teachers');
        Schema::dropIfExists('teaching_assignments');

        Schema::table('student_classroom_assignments', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('previous_enrollment_id');
            $table->dropConstrainedForeignId('academic_period_id');
            $table->dropColumn(['status', 'enrolled_at', 'ended_at_time', 'source']);
        });

        Schema::dropIfExists('homeroom_assignments');

        Schema::table('classrooms', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('room_id');
            $table->dropConstrainedForeignId('academic_period_id');
            $table->dropColumn('capacity');
        });

        Schema::dropIfExists('time_slots');
        Schema::dropIfExists('rooms');
        Schema::dropIfExists('subject_offerings');

        Schema::table('academic_subjects', function (Blueprint $table): void {
            $table->dropSoftDeletes();
            $table->dropColumn(['category', 'description']);
        });

        Schema::dropIfExists('academic_periods');
        Schema::dropIfExists('academic_terms');

        Schema::table('academic_years', function (Blueprint $table): void {
            $table->dropIndex('academic_years_institution_active_index');
            $table->dropConstrainedForeignId('institution_id');
        });

        Schema::table('staff_institutions', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('default_curriculum_id');
            $table->dropColumn([
                'level',
                'academic_term_mode',
                'terms_per_year',
                'has_majors',
                'jp_duration_minutes',
                'jp_per_day_max',
                'school_days',
            ]);
        });

        Schema::dropIfExists('curriculums');
    }
};
