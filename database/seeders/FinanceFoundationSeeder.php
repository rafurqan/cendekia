<?php

namespace Database\Seeders;

use App\Services\FinanceService;
use Illuminate\Database\Seeder;

class FinanceFoundationSeeder extends Seeder
{
    public function run(): void
    {
        app(FinanceService::class)->ensureDefaultAccountsForActiveInstitutions();
    }
}
