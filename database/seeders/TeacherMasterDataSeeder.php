<?php

namespace Database\Seeders;

use App\Models\TeacherType;
use Illuminate\Database\Seeder;

class TeacherMasterDataSeeder extends Seeder
{
    public function run(): void
    {
        foreach ($this->teacherTypes() as $record) {
            TeacherType::query()->updateOrCreate(
                ['code' => $record['code']],
                $record,
            );
        }
    }

    /**
     * @return array<int, array<string, int|string|bool>>
     */
    protected function teacherTypes(): array
    {
        return [
            ['code' => 'classroom-teacher', 'name' => 'Guru Kelas', 'sort_order' => 10, 'is_active' => true],
            ['code' => 'subject-teacher', 'name' => 'Guru Mata Pelajaran', 'sort_order' => 20, 'is_active' => true],
            ['code' => 'homeroom-teacher', 'name' => 'Wali Kelas', 'sort_order' => 30, 'is_active' => true],
            ['code' => 'counseling-teacher', 'name' => 'Guru BK', 'sort_order' => 40, 'is_active' => true],
            ['code' => 'extracurricular-coach', 'name' => 'Pembina Ekstrakurikuler', 'sort_order' => 50, 'is_active' => true],
        ];
    }
}
