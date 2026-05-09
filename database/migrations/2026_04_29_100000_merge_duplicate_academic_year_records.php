<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $duplicateNames = DB::table('academic_years')
            ->select('name')
            ->groupBy('name')
            ->havingRaw('COUNT(*) > 1')
            ->pluck('name');

        foreach ($duplicateNames as $name) {
            $years = DB::table('academic_years')
                ->where('name', $name)
                ->orderByDesc('is_active')
                ->orderBy('created_at')
                ->get();

            $canonical = $years->firstWhere('institution_id', null) ?? $years->first();

            if (! $canonical) {
                continue;
            }

            $duplicateIds = $years
                ->pluck('id')
                ->reject(fn (string $id): bool => $id === $canonical->id)
                ->values();

            DB::table('academic_years')
                ->where('id', $canonical->id)
                ->update([
                    'institution_id' => null,
                    'is_active' => $years->contains(fn (object $year): bool => (bool) $year->is_active),
                ]);

            foreach ($duplicateIds as $duplicateId) {
                $this->mergeAcademicTerms((string) $duplicateId, (string) $canonical->id);
                $this->moveAcademicYearReferences((string) $duplicateId, (string) $canonical->id);

                DB::table('academic_years')
                    ->where('id', $duplicateId)
                    ->delete();
            }
        }

        DB::table('academic_years')->update(['institution_id' => null]);

        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE academic_years DROP CONSTRAINT IF EXISTS academic_years_institution_name_unique');
        } else {
            DB::statement('DROP INDEX IF EXISTS academic_years_institution_name_unique');
        }

        DB::statement('CREATE UNIQUE INDEX IF NOT EXISTS academic_years_name_unique ON academic_years (name)');
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE academic_years DROP CONSTRAINT IF EXISTS academic_years_name_unique');
        } else {
            DB::statement('DROP INDEX IF EXISTS academic_years_name_unique');
        }

        DB::statement('CREATE UNIQUE INDEX IF NOT EXISTS academic_years_institution_name_unique ON academic_years (institution_id, name)');
    }

    protected function mergeAcademicTerms(string $fromYearId, string $toYearId): void
    {
        $canonicalTerms = DB::table('academic_terms')
            ->where('academic_year_id', $toYearId)
            ->get()
            ->keyBy('sequence');

        DB::table('academic_terms')
            ->where('academic_year_id', $fromYearId)
            ->orderBy('sequence')
            ->get()
            ->each(function (object $term) use ($canonicalTerms, $toYearId): void {
                $canonicalTerm = $canonicalTerms->get($term->sequence);

                if ($canonicalTerm) {
                    DB::table('academic_periods')
                        ->where('academic_term_id', $term->id)
                        ->update(['academic_term_id' => $canonicalTerm->id]);

                    DB::table('academic_terms')
                        ->where('id', $term->id)
                        ->delete();

                    return;
                }

                DB::table('academic_terms')
                    ->where('id', $term->id)
                    ->update(['academic_year_id' => $toYearId]);
            });
    }

    protected function moveAcademicYearReferences(string $fromYearId, string $toYearId): void
    {
        foreach ($this->academicYearReferenceTables() as $table) {
            DB::table($table)
                ->where('academic_year_id', $fromYearId)
                ->update(['academic_year_id' => $toYearId]);
        }
    }

    /**
     * @return array<int, string>
     */
    protected function academicYearReferenceTables(): array
    {
        return [
            'academic_periods',
            'classrooms',
            'student_classroom_assignments',
            'students',
            'academic_schedules',
            'academic_attendances',
            'academic_assignments',
            'academic_events',
            'academic_report_cards',
            'ppdb_registrations',
            'ppdb_web_settings',
        ];
    }
};
