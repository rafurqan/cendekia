<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ppdb_web_settings', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('institution_id')->constrained('staff_institutions')->cascadeOnDelete();
            $table->foreignUuid('academic_year_id')->nullable()->constrained('academic_years')->nullOnDelete();
            $table->string('site_title');
            $table->string('school_phone')->nullable();
            $table->text('school_address')->nullable();
            $table->string('school_email')->nullable();
            $table->string('registration_contact_name')->nullable();
            $table->string('registration_contact_phone')->nullable();
            $table->string('ppdb_status', 32)->default('active')->index();
            $table->unsignedSmallInteger('sort_order')->default(1);
            $table->string('website_url')->nullable();
            $table->string('logo_path')->nullable();
            $table->boolean('homepage_use_template')->default(false);
            $table->json('homepage_steps')->nullable();
            $table->json('schedule_items')->nullable();
            $table->json('custom_statuses')->nullable();
            $table->json('standard_form_sections')->nullable();
            $table->json('custom_form_sections')->nullable();
            $table->json('special_programs')->nullable();
            $table->json('requirement_sections')->nullable();
            $table->json('information_sections')->nullable();
            $table->json('re_registration_steps')->nullable();
            $table->timestamps();

            $table->unique('institution_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ppdb_web_settings');
    }
};
