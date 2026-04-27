<?php

namespace Database\Seeders;

use App\Models\FoundationProfile;
use App\Support\Foundation\FoundationProfileDefaults;
use Illuminate\Database\Seeder;

class FoundationProfileSeeder extends Seeder
{
    public function run(): void
    {
        FoundationProfile::query()->firstOrCreate(
            ['key' => FoundationProfileDefaults::KEY],
            FoundationProfileDefaults::make(),
        );
    }
}
