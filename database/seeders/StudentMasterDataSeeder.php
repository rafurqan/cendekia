<?php

namespace Database\Seeders;

use App\Models\AcademicYear;
use App\Models\Classroom;
use App\Models\DormRoom;
use App\Models\GradeLevel;
use App\Models\Major;
use App\Models\Occupation;
use App\Models\StudentTag;
use Illuminate\Database\Seeder;

class StudentMasterDataSeeder extends Seeder
{
    public function run(): void
    {
        foreach ($this->academicYears() as $record) {
            AcademicYear::query()->updateOrCreate(
                ['name' => $record['name']],
                $record,
            );
        }

        foreach ($this->gradeLevels() as $record) {
            GradeLevel::query()->updateOrCreate(
                ['code' => $record['code']],
                $record,
            );
        }

        foreach ($this->majors() as $record) {
            Major::query()->updateOrCreate(
                ['code' => $record['code']],
                $record,
            );
        }

        foreach ($this->dormRooms() as $record) {
            DormRoom::query()->updateOrCreate(
                ['code' => $record['code']],
                $record,
            );
        }

        foreach ($this->occupations() as $record) {
            Occupation::query()->updateOrCreate(
                ['code' => $record['code']],
                $record,
            );
        }

        foreach ($this->studentTags() as $record) {
            StudentTag::query()->updateOrCreate(
                ['code' => $record['code']],
                $record,
            );
        }

        $references = [
            'academic_year_active_id' => AcademicYear::query()->where('name', '2026/2027')->valueOrFail('id'),
            'grade_7_id' => GradeLevel::query()->where('code', '7')->valueOrFail('id'),
            'grade_8_id' => GradeLevel::query()->where('code', '8')->valueOrFail('id'),
            'grade_10_id' => GradeLevel::query()->where('code', '10')->valueOrFail('id'),
            'major_science_id' => Major::query()->where('code', 'science')->valueOrFail('id'),
            'major_social_id' => Major::query()->where('code', 'social')->valueOrFail('id'),
        ];

        foreach ($this->classrooms($references) as $record) {
            Classroom::query()->updateOrCreate(
                ['code' => $record['code']],
                $record,
            );
        }
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    protected function academicYears(): array
    {
        return [
            [
                'name' => '2025/2026',
                'start_date' => '2025-07-01',
                'end_date' => '2026-06-30',
                'is_active' => false,
            ],
            [
                'name' => '2026/2027',
                'start_date' => '2026-07-01',
                'end_date' => '2027-06-30',
                'is_active' => true,
            ],
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    protected function gradeLevels(): array
    {
        return [
            ['code' => '7', 'name' => 'Tingkat 7', 'sort_order' => 10, 'is_active' => true],
            ['code' => '8', 'name' => 'Tingkat 8', 'sort_order' => 20, 'is_active' => true],
            ['code' => '9', 'name' => 'Tingkat 9', 'sort_order' => 30, 'is_active' => true],
            ['code' => '10', 'name' => 'Tingkat 10', 'sort_order' => 40, 'is_active' => true],
            ['code' => '11', 'name' => 'Tingkat 11', 'sort_order' => 50, 'is_active' => true],
            ['code' => '12', 'name' => 'Tingkat 12', 'sort_order' => 60, 'is_active' => true],
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    protected function majors(): array
    {
        return [
            ['code' => 'science', 'name' => 'IPA', 'sort_order' => 10, 'is_active' => true],
            ['code' => 'social', 'name' => 'IPS', 'sort_order' => 20, 'is_active' => true],
            ['code' => 'language', 'name' => 'Bahasa', 'sort_order' => 30, 'is_active' => true],
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    protected function dormRooms(): array
    {
        return [
            ['code' => 'a1', 'name' => 'Kamar A1', 'capacity' => 4, 'sort_order' => 10, 'is_active' => true],
            ['code' => 'a2', 'name' => 'Kamar A2', 'capacity' => 4, 'sort_order' => 20, 'is_active' => true],
            ['code' => 'b1', 'name' => 'Kamar B1', 'capacity' => 6, 'sort_order' => 30, 'is_active' => true],
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    protected function occupations(): array
    {
        return [
            ['code' => 'teacher', 'name' => 'Guru', 'sort_order' => 10, 'is_active' => true],
            ['code' => 'civil-servant', 'name' => 'PNS', 'sort_order' => 20, 'is_active' => true],
            ['code' => 'private-employee', 'name' => 'Pegawai Swasta', 'sort_order' => 30, 'is_active' => true],
            ['code' => 'entrepreneur', 'name' => 'Wiraswasta', 'sort_order' => 40, 'is_active' => true],
            ['code' => 'farmer', 'name' => 'Petani', 'sort_order' => 50, 'is_active' => true],
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    protected function studentTags(): array
    {
        return [
            ['code' => 'beasiswa', 'name' => 'Beasiswa', 'color' => 'emerald', 'sort_order' => 10, 'is_active' => true],
            ['code' => 'tahfidz', 'name' => 'Tahfidz', 'color' => 'blue', 'sort_order' => 20, 'is_active' => true],
            ['code' => 'boarding', 'name' => 'Boarding', 'color' => 'amber', 'sort_order' => 30, 'is_active' => true],
        ];
    }

    /**
     * @param  array<string, string>  $references
     * @return array<int, array<string, mixed>>
     */
    protected function classrooms(array $references): array
    {
        return [
            [
                'academic_year_id' => $references['academic_year_active_id'],
                'grade_level_id' => $references['grade_7_id'],
                'major_id' => null,
                'code' => '7-a',
                'name' => '7A',
                'sort_order' => 10,
                'is_active' => true,
            ],
            [
                'academic_year_id' => $references['academic_year_active_id'],
                'grade_level_id' => $references['grade_8_id'],
                'major_id' => null,
                'code' => '8-a',
                'name' => '8A',
                'sort_order' => 20,
                'is_active' => true,
            ],
            [
                'academic_year_id' => $references['academic_year_active_id'],
                'grade_level_id' => $references['grade_10_id'],
                'major_id' => $references['major_science_id'],
                'code' => '10-ipa-1',
                'name' => '10 IPA 1',
                'sort_order' => 30,
                'is_active' => true,
            ],
            [
                'academic_year_id' => $references['academic_year_active_id'],
                'grade_level_id' => $references['grade_10_id'],
                'major_id' => $references['major_social_id'],
                'code' => '10-ips-1',
                'name' => '10 IPS 1',
                'sort_order' => 40,
                'is_active' => true,
            ],
        ];
    }
}
