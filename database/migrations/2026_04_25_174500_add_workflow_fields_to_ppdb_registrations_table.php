<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ppdb_registrations', function (Blueprint $table) {
            $table->string('status', 32)->default('new')->index()->after('applicant_phone');
            $table->text('internal_notes')->nullable()->after('status');
            $table->timestamp('reviewed_at')->nullable()->index()->after('internal_notes');
            $table->foreignUuid('reviewed_by')->nullable()->after('reviewed_at')->constrained('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('ppdb_registrations', function (Blueprint $table) {
            $table->dropConstrainedForeignId('reviewed_by');
            $table->dropColumn(['status', 'internal_notes', 'reviewed_at']);
        });
    }
};
