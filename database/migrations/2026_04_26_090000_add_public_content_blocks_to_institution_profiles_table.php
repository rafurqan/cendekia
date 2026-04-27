<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('institution_profiles', function (Blueprint $table): void {
            $table->json('facility_items')->nullable()->after('program_highlights');
            $table->json('achievement_items')->nullable()->after('facility_items');
        });
    }

    public function down(): void
    {
        Schema::table('institution_profiles', function (Blueprint $table): void {
            $table->dropColumn([
                'facility_items',
                'achievement_items',
            ]);
        });
    }
};
