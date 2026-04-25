<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('academic_years', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('name')->unique();
            $table->date('start_date');
            $table->date('end_date');
            $table->boolean('is_active')->default(false)->index();
            $table->timestamps();
        });

        Schema::create('grade_levels', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('code')->unique();
            $table->string('name');
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
        });

        Schema::create('majors', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('code')->unique();
            $table->string('name');
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
        });

        Schema::create('dorm_rooms', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('code')->unique();
            $table->string('name');
            $table->unsignedInteger('capacity')->nullable();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
        });

        Schema::create('occupations', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('code')->unique();
            $table->string('name');
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
        });

        Schema::create('student_tags', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('code')->unique();
            $table->string('name');
            $table->string('color')->nullable();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
        });

        Schema::create('classrooms', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('academic_year_id')->constrained('academic_years')->cascadeOnDelete();
            $table->foreignUuid('grade_level_id')->constrained('grade_levels')->cascadeOnDelete();
            $table->foreignUuid('major_id')->nullable()->constrained('majors')->nullOnDelete();
            $table->string('code')->unique();
            $table->string('name');
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
        });

        Schema::table('parent_profiles', function (Blueprint $table) {
            $table->string('identity_number')->nullable()->unique()->after('relation');
            $table->foreignUuid('occupation_id')->nullable()->after('identity_number')->constrained('occupations')->nullOnDelete();
            $table->text('address')->nullable()->after('occupation_id');
        });

        Schema::table('students', function (Blueprint $table) {
            $table->foreignUuid('institution_id')->nullable()->after('status')->constrained('staff_institutions')->nullOnDelete();
            $table->string('previous_school_name')->nullable()->after('institution_id');
            $table->string('previous_school_npsn')->nullable()->after('previous_school_name');
            $table->string('identity_number')->nullable()->unique()->after('previous_school_npsn');
            $table->string('kip_number')->nullable()->unique()->after('identity_number');
            $table->string('birth_place')->nullable()->after('nisn');
            $table->date('birth_date')->nullable()->after('birth_place');
            $table->string('gender')->nullable()->after('birth_date');
            $table->text('address')->nullable()->after('gender');
            $table->string('photo_path')->nullable()->after('address');
            $table->foreignUuid('academic_year_id')->nullable()->after('photo_path')->constrained('academic_years')->nullOnDelete();
            $table->foreignUuid('grade_level_id')->nullable()->after('academic_year_id')->constrained('grade_levels')->nullOnDelete();
            $table->foreignUuid('classroom_id')->nullable()->after('grade_level_id')->constrained('classrooms')->nullOnDelete();
            $table->foreignUuid('major_id')->nullable()->after('classroom_id')->constrained('majors')->nullOnDelete();
            $table->foreignUuid('dorm_room_id')->nullable()->after('major_id')->constrained('dorm_rooms')->nullOnDelete();
        });

        Schema::table('students', function (Blueprint $table) {
            $table->unique('nis');
            $table->unique('nisn');
        });

        Schema::create('student_guardians', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('student_id')->constrained('students')->cascadeOnDelete();
            $table->foreignUuid('parent_profile_id')->constrained('parent_profiles')->cascadeOnDelete();
            $table->string('relation')->index();
            $table->timestamps();

            $table->unique(['student_id', 'relation']);
        });

        Schema::create('student_student_tag', function (Blueprint $table) {
            $table->foreignUuid('student_id')->constrained('students')->cascadeOnDelete();
            $table->foreignUuid('student_tag_id')->constrained('student_tags')->cascadeOnDelete();

            $table->primary(['student_id', 'student_tag_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('student_student_tag');
        Schema::dropIfExists('student_guardians');

        Schema::table('students', function (Blueprint $table) {
            $table->dropUnique('students_nis_unique');
            $table->dropUnique('students_nisn_unique');
            $table->dropConstrainedForeignId('institution_id');
            $table->dropConstrainedForeignId('academic_year_id');
            $table->dropConstrainedForeignId('grade_level_id');
            $table->dropConstrainedForeignId('classroom_id');
            $table->dropConstrainedForeignId('major_id');
            $table->dropConstrainedForeignId('dorm_room_id');
            $table->dropColumn([
                'previous_school_name',
                'previous_school_npsn',
                'identity_number',
                'kip_number',
                'birth_place',
                'birth_date',
                'gender',
                'address',
                'photo_path',
            ]);
        });

        Schema::table('parent_profiles', function (Blueprint $table) {
            $table->dropConstrainedForeignId('occupation_id');
            $table->dropColumn([
                'identity_number',
                'address',
            ]);
        });

        Schema::dropIfExists('classrooms');
        Schema::dropIfExists('student_tags');
        Schema::dropIfExists('occupations');
        Schema::dropIfExists('dorm_rooms');
        Schema::dropIfExists('majors');
        Schema::dropIfExists('grade_levels');
        Schema::dropIfExists('academic_years');
    }
};
