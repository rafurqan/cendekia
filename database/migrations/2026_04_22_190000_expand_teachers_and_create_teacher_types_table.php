<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('teacher_types', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('code')->unique();
            $table->string('name');
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
        });

        Schema::table('teachers', function (Blueprint $table) {
            $table->foreignUuid('institution_id')->nullable()->after('status')->constrained('staff_institutions')->nullOnDelete();
            $table->string('identity_number')->nullable()->unique()->after('institution_id');
            $table->string('employee_number')->nullable()->unique()->after('identity_number');
            $table->string('birth_place')->nullable()->after('employee_number');
            $table->date('birth_date')->nullable()->after('birth_place');
            $table->string('gender')->nullable()->after('birth_date');
            $table->text('address')->nullable()->after('gender');
            $table->date('start_date')->nullable()->after('address');
            $table->foreignUuid('rank_group_id')->nullable()->after('start_date')->constrained('rank_groups')->nullOnDelete();
            $table->string('structural_position')->nullable()->after('rank_group_id');
            $table->string('functional_position')->nullable()->after('structural_position');
            $table->foreignUuid('education_level_id')->nullable()->after('functional_position')->constrained('education_levels')->nullOnDelete();
            $table->string('nuptk')->nullable()->unique()->after('education_level_id');
            $table->foreignUuid('teacher_type_id')->nullable()->after('nuptk')->constrained('teacher_types')->nullOnDelete();
            $table->string('card_number')->nullable()->unique()->after('teacher_type_id');
            $table->string('card_uid')->nullable()->unique()->after('card_number');
            $table->string('photo_path')->nullable()->after('card_uid');
        });
    }

    public function down(): void
    {
        Schema::table('teachers', function (Blueprint $table) {
            $table->dropConstrainedForeignId('institution_id');
            $table->dropConstrainedForeignId('rank_group_id');
            $table->dropConstrainedForeignId('education_level_id');
            $table->dropConstrainedForeignId('teacher_type_id');
            $table->dropColumn([
                'identity_number',
                'employee_number',
                'birth_place',
                'birth_date',
                'gender',
                'address',
                'start_date',
                'structural_position',
                'functional_position',
                'nuptk',
                'card_number',
                'card_uid',
                'photo_path',
            ]);
        });

        Schema::dropIfExists('teacher_types');
    }
};
