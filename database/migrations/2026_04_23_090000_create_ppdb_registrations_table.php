<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ppdb_registrations', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('institution_id')->constrained('staff_institutions')->cascadeOnDelete();
            $table->foreignUuid('ppdb_web_setting_id')->constrained('ppdb_web_settings')->cascadeOnDelete();
            $table->foreignUuid('academic_year_id')->nullable()->constrained('academic_years')->nullOnDelete();
            $table->string('registration_number')->unique();
            $table->string('applicant_name')->index();
            $table->string('applicant_email')->nullable()->index();
            $table->string('applicant_phone')->nullable()->index();
            $table->json('submitted_data');
            $table->json('form_schema_snapshot');
            $table->timestamp('submitted_at')->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ppdb_registrations');
    }
};
