<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('audit_log_archives', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('created_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('reason', 30)->default('retention')->index();
            $table->string('disk');
            $table->string('path');
            $table->string('file_name');
            $table->unsignedInteger('record_count')->default(0);
            $table->unsignedBigInteger('bytes')->default(0);
            $table->string('checksum_sha256', 64)->nullable();
            $table->timestamp('period_start')->nullable()->index();
            $table->timestamp('period_end')->nullable()->index();
            $table->timestamp('cutoff_at')->nullable()->index();
            $table->json('filters')->nullable();
            $table->timestamps();

            $table->unique(['disk', 'path']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_log_archives');
    }
};
