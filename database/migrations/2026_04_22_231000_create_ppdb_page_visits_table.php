<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ppdb_page_visits', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('institution_id')->constrained('staff_institutions')->cascadeOnDelete();
            $table->foreignUuid('ppdb_web_setting_id')->constrained('ppdb_web_settings')->cascadeOnDelete();
            $table->string('page_key', 50)->index();
            $table->string('visitor_key', 64)->index();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->timestamp('visited_at')->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ppdb_page_visits');
    }
};
