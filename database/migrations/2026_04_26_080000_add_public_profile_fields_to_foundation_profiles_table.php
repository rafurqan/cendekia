<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('foundation_profiles', function (Blueprint $table): void {
            $table->string('established_year')->nullable()->after('short_name');
            $table->string('chairperson_name')->nullable()->after('vision');
            $table->string('chairperson_title')->nullable()->after('chairperson_name');
            $table->string('office_hours')->nullable()->after('website_url');
            $table->string('maps_url')->nullable()->after('office_hours');
            $table->string('instagram_url')->nullable()->after('maps_url');
            $table->string('facebook_url')->nullable()->after('instagram_url');
            $table->string('youtube_url')->nullable()->after('facebook_url');
        });
    }

    public function down(): void
    {
        Schema::table('foundation_profiles', function (Blueprint $table): void {
            $table->dropColumn([
                'established_year',
                'chairperson_name',
                'chairperson_title',
                'office_hours',
                'maps_url',
                'instagram_url',
                'facebook_url',
                'youtube_url',
            ]);
        });
    }
};
