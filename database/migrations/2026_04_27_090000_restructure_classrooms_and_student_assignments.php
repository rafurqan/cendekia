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
        Schema::create('classroom_templates', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('institution_id')->nullable()->constrained('staff_institutions')->nullOnDelete();
            $table->foreignUuid('grade_level_id')->nullable()->constrained('grade_levels')->nullOnDelete();
            $table->foreignUuid('major_id')->nullable()->constrained('majors')->nullOnDelete();
            $table->string('code', 100);
            $table->string('name');
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();

            $table->unique(['institution_id', 'code'], 'classroom_templates_institution_code_unique');
        });

        Schema::table('classrooms', function (Blueprint $table): void {
            $table->foreignUuid('institution_id')->nullable()->after('id')->constrained('staff_institutions')->nullOnDelete();
            $table->foreignUuid('classroom_template_id')->nullable()->after('institution_id')->constrained('classroom_templates')->nullOnDelete();
        });

        $this->backfillClassroomTemplates();

        Schema::table('classrooms', function (Blueprint $table): void {
            $table->dropUnique('classrooms_code_unique');
            $table->unique(['institution_id', 'academic_year_id', 'code'], 'classrooms_institution_year_code_unique');
            $table->unique(['academic_year_id', 'classroom_template_id'], 'classrooms_year_template_unique');
            $table->index(['institution_id', 'academic_year_id'], 'classrooms_institution_year_index');
        });

        Schema::create('student_classroom_assignments', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('student_id')->constrained('students')->cascadeOnDelete();
            $table->foreignUuid('institution_id')->nullable()->constrained('staff_institutions')->nullOnDelete();
            $table->foreignUuid('academic_year_id')->constrained('academic_years')->cascadeOnDelete();
            $table->foreignUuid('classroom_id')->constrained('classrooms')->cascadeOnDelete();
            $table->date('started_at');
            $table->date('ended_at')->nullable();
            $table->text('notes')->nullable();
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();

            $table->unique(
                ['student_id', 'academic_year_id', 'classroom_id', 'started_at'],
                'student_classroom_assignments_unique',
            );
            $table->index(
                ['institution_id', 'academic_year_id', 'classroom_id'],
                'student_classroom_assignments_context_index',
            );
        });

        $this->backfillStudentClassroomAssignments();
    }

    public function down(): void
    {
        Schema::dropIfExists('student_classroom_assignments');

        Schema::table('classrooms', function (Blueprint $table): void {
            $table->dropIndex('classrooms_institution_year_index');
            $table->dropUnique('classrooms_year_template_unique');
            $table->dropUnique('classrooms_institution_year_code_unique');
            $table->dropConstrainedForeignId('classroom_template_id');
            $table->dropConstrainedForeignId('institution_id');
            $table->unique('code');
        });

        Schema::dropIfExists('classroom_templates');
    }

    protected function backfillClassroomTemplates(): void
    {
        $fallbackInstitutionId = DB::table('staff_institutions')
            ->orderBy('sort_order')
            ->orderBy('name')
            ->value('id');

        $now = now();

        $classrooms = DB::table('classrooms')
            ->select(['id', 'grade_level_id', 'major_id', 'code', 'name', 'sort_order', 'is_active'])
            ->orderBy('created_at')
            ->get();

        foreach ($classrooms as $classroom) {
            $institutionId = $this->inferInstitutionIdForClassroom($classroom->id) ?? $fallbackInstitutionId;

            $templateId = $this->findExistingClassroomTemplateId($institutionId, (string) $classroom->code);

            if (! $templateId) {
                $templateId = (string) Str::uuid();

                DB::table('classroom_templates')->insert([
                    'id' => $templateId,
                    'institution_id' => $institutionId,
                    'grade_level_id' => $classroom->grade_level_id,
                    'major_id' => $classroom->major_id,
                    'code' => $classroom->code,
                    'name' => $classroom->name,
                    'sort_order' => $classroom->sort_order,
                    'is_active' => $classroom->is_active,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }

            DB::table('classrooms')
                ->where('id', $classroom->id)
                ->update([
                    'institution_id' => $institutionId,
                    'classroom_template_id' => $templateId,
                    'updated_at' => $now,
                ]);
        }
    }

    protected function backfillStudentClassroomAssignments(): void
    {
        $now = now();

        $academicYears = DB::table('academic_years')
            ->select(['id', 'start_date', 'end_date'])
            ->get()
            ->keyBy('id');

        $students = DB::table('students')
            ->select(['id', 'institution_id', 'academic_year_id', 'classroom_id'])
            ->whereNotNull('academic_year_id')
            ->whereNotNull('classroom_id')
            ->get();

        foreach ($students as $student) {
            $academicYear = $academicYears->get($student->academic_year_id);

            DB::table('student_classroom_assignments')->insert([
                'id' => (string) Str::uuid(),
                'student_id' => $student->id,
                'institution_id' => $student->institution_id,
                'academic_year_id' => $student->academic_year_id,
                'classroom_id' => $student->classroom_id,
                'started_at' => $academicYear->start_date ?? $now->toDateString(),
                'ended_at' => $academicYear->end_date ?? null,
                'notes' => 'Backfill dari relasi siswa lama.',
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }

    protected function inferInstitutionIdForClassroom(string $classroomId): ?string
    {
        return DB::table('academic_schedules')->where('classroom_id', $classroomId)->value('institution_id')
            ?? DB::table('students')->where('classroom_id', $classroomId)->value('institution_id')
            ?? DB::table('academic_report_cards')->where('classroom_id', $classroomId)->value('institution_id')
            ?? DB::table('academic_assignments')->where('classroom_id', $classroomId)->value('institution_id')
            ?? DB::table('academic_attendances')->where('classroom_id', $classroomId)->value('institution_id');
    }

    protected function findExistingClassroomTemplateId(?string $institutionId, string $code): ?string
    {
        $query = DB::table('classroom_templates')->where('code', $code);

        if ($institutionId) {
            $query->where('institution_id', $institutionId);
        } else {
            $query->whereNull('institution_id');
        }

        return $query->value('id');
    }
};
