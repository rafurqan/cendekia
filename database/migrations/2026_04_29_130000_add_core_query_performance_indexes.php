<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('students', function (Blueprint $table): void {
            $table->index('full_name', 'idx_students_name');
            $table->index(['institution_id', 'full_name'], 'idx_students_inst_name');
            $table->index(['institution_id', 'status'], 'idx_students_inst_status');
            $table->index(['institution_id', 'academic_year_id', 'grade_level_id'], 'idx_students_inst_year_grade');
            $table->index(['institution_id', 'classroom_id'], 'idx_students_inst_class');
        });

        Schema::table('teachers', function (Blueprint $table): void {
            $table->index('full_name', 'idx_teachers_name');
            $table->index(['institution_id', 'full_name'], 'idx_teachers_inst_name');
            $table->index(['institution_id', 'status'], 'idx_teachers_inst_status');
            $table->index(['institution_id', 'teacher_type_id'], 'idx_teachers_inst_type');
        });

        Schema::table('staff_profiles', function (Blueprint $table): void {
            $table->index('full_name', 'idx_staff_profiles_name');
            $table->index(['institution_id', 'full_name'], 'idx_staff_profiles_inst_name');
            $table->index(['institution_id', 'status'], 'idx_staff_profiles_inst_status');
            $table->index(['institution_id', 'staff_type_id'], 'idx_staff_profiles_inst_type');
        });

        Schema::table('ppdb_registrations', function (Blueprint $table): void {
            $table->index(['institution_id', 'submitted_at'], 'idx_ppdb_regs_inst_submitted');
            $table->index(['institution_id', 'academic_year_id', 'status', 'submitted_at'], 'idx_ppdb_regs_inst_year_status');
        });

        Schema::table('academic_schedules', function (Blueprint $table): void {
            $table->index(['institution_id', 'academic_year_id', 'day_of_week', 'start_time'], 'idx_acad_sched_inst_year_day_start');
            $table->index(['classroom_id', 'day_of_week', 'start_time', 'end_time'], 'idx_acad_sched_class_day_time');
            $table->index(['teacher_id', 'day_of_week', 'start_time', 'end_time'], 'idx_acad_sched_teacher_day_time');
        });

        Schema::table('academic_subjects', function (Blueprint $table): void {
            $table->index(['institution_id', 'name'], 'idx_subjects_inst_name');
            $table->index(['institution_id', 'grade_level_id', 'major_id'], 'idx_subjects_inst_grade_major');
            $table->index(['institution_id', 'is_active'], 'idx_subjects_inst_active');
        });

        Schema::table('subject_offerings', function (Blueprint $table): void {
            $table->index(
                ['curriculum_id', 'grade_level_id', 'major_id', 'academic_period_id', 'is_active'],
                'idx_subject_offerings_lookup',
            );
        });

        Schema::table('schedule_entries', function (Blueprint $table): void {
            $table->index(['academic_period_id', 'is_active', 'classroom_id'], 'idx_sched_entries_period_active_class');
            $table->index(['teaching_assignment_id', 'is_active'], 'idx_sched_entries_assignment_active');
            $table->index(['academic_period_id', 'is_active', 'time_slot_id'], 'idx_sched_entries_period_active_slot');
        });

        Schema::table('student_classroom_assignments', function (Blueprint $table): void {
            $table->index(['student_id', 'academic_period_id', 'status'], 'idx_sca_student_period_status');
            $table->index(['classroom_id', 'status', 'is_active'], 'idx_sca_class_status_active');
        });
    }

    public function down(): void
    {
        Schema::table('student_classroom_assignments', function (Blueprint $table): void {
            $table->dropIndex('idx_sca_class_status_active');
            $table->dropIndex('idx_sca_student_period_status');
        });

        Schema::table('schedule_entries', function (Blueprint $table): void {
            $table->dropIndex('idx_sched_entries_period_active_slot');
            $table->dropIndex('idx_sched_entries_assignment_active');
            $table->dropIndex('idx_sched_entries_period_active_class');
        });

        Schema::table('subject_offerings', function (Blueprint $table): void {
            $table->dropIndex('idx_subject_offerings_lookup');
        });

        Schema::table('academic_subjects', function (Blueprint $table): void {
            $table->dropIndex('idx_subjects_inst_active');
            $table->dropIndex('idx_subjects_inst_grade_major');
            $table->dropIndex('idx_subjects_inst_name');
        });

        Schema::table('academic_schedules', function (Blueprint $table): void {
            $table->dropIndex('idx_acad_sched_teacher_day_time');
            $table->dropIndex('idx_acad_sched_class_day_time');
            $table->dropIndex('idx_acad_sched_inst_year_day_start');
        });

        Schema::table('ppdb_registrations', function (Blueprint $table): void {
            $table->dropIndex('idx_ppdb_regs_inst_year_status');
            $table->dropIndex('idx_ppdb_regs_inst_submitted');
        });

        Schema::table('staff_profiles', function (Blueprint $table): void {
            $table->dropIndex('idx_staff_profiles_inst_type');
            $table->dropIndex('idx_staff_profiles_inst_status');
            $table->dropIndex('idx_staff_profiles_inst_name');
            $table->dropIndex('idx_staff_profiles_name');
        });

        Schema::table('teachers', function (Blueprint $table): void {
            $table->dropIndex('idx_teachers_inst_type');
            $table->dropIndex('idx_teachers_inst_status');
            $table->dropIndex('idx_teachers_inst_name');
            $table->dropIndex('idx_teachers_name');
        });

        Schema::table('students', function (Blueprint $table): void {
            $table->dropIndex('idx_students_inst_class');
            $table->dropIndex('idx_students_inst_year_grade');
            $table->dropIndex('idx_students_inst_status');
            $table->dropIndex('idx_students_inst_name');
            $table->dropIndex('idx_students_name');
        });
    }
};
