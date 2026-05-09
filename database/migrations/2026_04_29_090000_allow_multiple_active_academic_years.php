<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement('DROP INDEX IF EXISTS academic_years_one_active_per_institution');
    }

    public function down(): void
    {
        // Intentionally left empty. Multiple active academic years are allowed
        // so schools can prepare the next academic year while the current one runs.
    }
};
