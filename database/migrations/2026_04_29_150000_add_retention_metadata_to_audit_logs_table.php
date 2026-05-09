<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('audit_logs', function (Blueprint $table): void {
            $table->foreignUuid('institution_id')->nullable()->after('actor_user_id')->constrained('staff_institutions')->nullOnDelete();
            $table->string('severity', 20)->default('info')->after('category')->index();
            $table->string('source', 30)->default('web')->after('severity')->index();
            $table->string('outcome', 30)->nullable()->after('source')->index();
            $table->string('request_id', 100)->nullable()->after('method')->index();
            $table->timestamp('retention_until')->nullable()->after('happened_at')->index();

            $table->index(['institution_id', 'happened_at']);
            $table->index(['category', 'happened_at']);
            $table->index(['actor_user_id', 'happened_at']);
        });
    }

    public function down(): void
    {
        Schema::table('audit_logs', function (Blueprint $table): void {
            $table->dropIndex(['institution_id', 'happened_at']);
            $table->dropIndex(['category', 'happened_at']);
            $table->dropIndex(['actor_user_id', 'happened_at']);

            $table->dropConstrainedForeignId('institution_id');
            $table->dropColumn([
                'severity',
                'source',
                'outcome',
                'request_id',
                'retention_until',
            ]);
        });
    }
};
