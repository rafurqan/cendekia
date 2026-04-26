<?php

namespace Database\Seeders;

use App\Models\EducationLevel;
use App\Models\RankGroup;
use App\Models\StaffInstitution;
use App\Models\StaffType;
use Illuminate\Database\Seeder;

class StaffMasterDataSeeder extends Seeder
{
    public function run(): void
    {
        $institutionCodes = collect($this->institutions())->pluck('code')->all();

        foreach ($this->institutions() as $record) {
            StaffInstitution::query()->updateOrCreate(
                ['code' => $record['code']],
                $record,
            );
        }

        StaffInstitution::query()
            ->whereNotIn('code', $institutionCodes)
            ->delete();

        foreach ($this->rankGroups() as $record) {
            RankGroup::query()->updateOrCreate(
                ['code' => $record['code']],
                $record,
            );
        }

        foreach ($this->educationLevels() as $record) {
            EducationLevel::query()->updateOrCreate(
                ['code' => $record['code']],
                $record,
            );
        }

        foreach ($this->staffTypes() as $record) {
            StaffType::query()->updateOrCreate(
                ['code' => $record['code']],
                $record,
            );
        }
    }

    /**
     * @return array<int, array<string, int|string|bool>>
     */
    protected function institutions(): array
    {
        return [
            ['code' => 'school', 'name' => 'SD Primanus', 'sort_order' => 10, 'is_active' => true],
            ['code' => 'madrasah', 'name' => 'SMP Unggulan Al Istiqomah', 'sort_order' => 20, 'is_active' => true],
            ['code' => 'boarding-school', 'name' => 'SMA Primanus Boarding Scholl', 'sort_order' => 30, 'is_active' => true],
        ];
    }

    /**
     * @return array<int, array<string, int|string|bool>>
     */
    protected function rankGroups(): array
    {
        return [
            ['code' => 'i-a', 'name' => 'I/a', 'sort_order' => 10, 'is_active' => true],
            ['code' => 'ii-a', 'name' => 'II/a', 'sort_order' => 20, 'is_active' => true],
            ['code' => 'iii-a', 'name' => 'III/a', 'sort_order' => 30, 'is_active' => true],
            ['code' => 'iii-b', 'name' => 'III/b', 'sort_order' => 40, 'is_active' => true],
            ['code' => 'iii-c', 'name' => 'III/c', 'sort_order' => 50, 'is_active' => true],
            ['code' => 'iv-a', 'name' => 'IV/a', 'sort_order' => 60, 'is_active' => true],
        ];
    }

    /**
     * @return array<int, array<string, int|string|bool>>
     */
    protected function educationLevels(): array
    {
        return [
            ['code' => 'none', 'name' => 'Tidak Sekolah', 'sort_order' => 1, 'is_active' => true],
            ['code' => 'sd', 'name' => 'SD / Sederajat', 'sort_order' => 5, 'is_active' => true],
            ['code' => 'smp', 'name' => 'SMP / Sederajat', 'sort_order' => 8, 'is_active' => true],
            ['code' => 'sma-smk', 'name' => 'SMA / SMK', 'sort_order' => 10, 'is_active' => true],
            ['code' => 'd3', 'name' => 'Diploma 3', 'sort_order' => 20, 'is_active' => true],
            ['code' => 'd4', 'name' => 'Diploma 4', 'sort_order' => 30, 'is_active' => true],
            ['code' => 's1', 'name' => 'Sarjana (S1)', 'sort_order' => 40, 'is_active' => true],
            ['code' => 's2', 'name' => 'Magister (S2)', 'sort_order' => 50, 'is_active' => true],
            ['code' => 's3', 'name' => 'Doktor (S3)', 'sort_order' => 60, 'is_active' => true],
        ];
    }

    /**
     * @return array<int, array<string, int|string|bool>>
     */
    protected function staffTypes(): array
    {
        return [
            ['code' => 'administration', 'name' => 'Tata Usaha', 'sort_order' => 10, 'is_active' => true],
            ['code' => 'finance', 'name' => 'Keuangan', 'sort_order' => 20, 'is_active' => true],
            ['code' => 'operator', 'name' => 'Operator Sekolah', 'sort_order' => 30, 'is_active' => true],
            ['code' => 'library', 'name' => 'Perpustakaan', 'sort_order' => 40, 'is_active' => true],
            ['code' => 'laboratory', 'name' => 'Laboran', 'sort_order' => 50, 'is_active' => true],
            ['code' => 'security', 'name' => 'Keamanan', 'sort_order' => 60, 'is_active' => true],
            ['code' => 'cleaning', 'name' => 'Kebersihan', 'sort_order' => 70, 'is_active' => true],
        ];
    }
}
