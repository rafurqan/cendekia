<?php

namespace App\Support\MasterData;

use App\Models\AcademicYear;
use App\Models\AnnouncementTemplate;
use App\Models\Classroom;
use App\Models\DormRoom;
use App\Models\EducationLevel;
use App\Models\GradeLevel;
use App\Models\InventoryCategory;
use App\Models\Major;
use App\Models\Occupation;
use App\Models\RankGroup;
use App\Models\StaffInstitution;
use App\Models\StaffType;
use App\Models\StudentTag;
use App\Models\TeacherType;
use InvalidArgumentException;

class MasterDataRegistry
{
    /**
     * @return array<string, array<string, mixed>>
     */
    public static function sections(): array
    {
        return [
            'institutions' => [
                'group' => 'Anggota',
                'label' => 'Instansi',
                'description' => 'Dipakai staf, guru, siswa, PPDB, akademik, administrasi, dan keuangan.',
                'model' => StaffInstitution::class,
                'search_columns' => ['code', 'name'],
                'order_by' => [['sort_order', 'asc'], ['name', 'asc']],
                'delete_policy' => 'archive_only',
                'fields' => [
                    ['name' => 'code', 'label' => 'Kode', 'type' => 'text', 'required' => true, 'max' => 100, 'unique' => true, 'placeholder' => 'school'],
                    ['name' => 'name', 'label' => 'Nama', 'type' => 'text', 'required' => true, 'max' => 255, 'placeholder' => 'Nama instansi'],
                    ['name' => 'sort_order', 'label' => 'Urutan', 'type' => 'number', 'required' => true, 'min' => 0, 'default' => 0],
                    ['name' => 'is_active', 'label' => 'Aktif', 'type' => 'checkbox', 'default' => true],
                ],
            ],
            'rank_groups' => [
                'group' => 'Anggota',
                'label' => 'Pangkat/Golongan',
                'description' => 'Referensi untuk data staf dan guru.',
                'model' => RankGroup::class,
                'search_columns' => ['code', 'name'],
                'order_by' => [['sort_order', 'asc'], ['name', 'asc']],
                'delete_policy' => 'delete_unused',
                'fields' => [
                    ['name' => 'code', 'label' => 'Kode', 'type' => 'text', 'required' => true, 'max' => 100, 'unique' => true, 'placeholder' => 'iii-a'],
                    ['name' => 'name', 'label' => 'Nama', 'type' => 'text', 'required' => true, 'max' => 255, 'placeholder' => 'III/a'],
                    ['name' => 'sort_order', 'label' => 'Urutan', 'type' => 'number', 'required' => true, 'min' => 0, 'default' => 0],
                    ['name' => 'is_active', 'label' => 'Aktif', 'type' => 'checkbox', 'default' => true],
                ],
            ],
            'education_levels' => [
                'group' => 'Anggota',
                'label' => 'Pendidikan',
                'description' => 'Dipakai profil staf, guru, dan referensi orang tua.',
                'model' => EducationLevel::class,
                'search_columns' => ['code', 'name'],
                'order_by' => [['sort_order', 'asc'], ['name', 'asc']],
                'delete_policy' => 'delete_unused',
                'fields' => [
                    ['name' => 'code', 'label' => 'Kode', 'type' => 'text', 'required' => true, 'max' => 100, 'unique' => true, 'placeholder' => 's1'],
                    ['name' => 'name', 'label' => 'Nama', 'type' => 'text', 'required' => true, 'max' => 255, 'placeholder' => 'Sarjana (S1)'],
                    ['name' => 'sort_order', 'label' => 'Urutan', 'type' => 'number', 'required' => true, 'min' => 0, 'default' => 0],
                    ['name' => 'is_active', 'label' => 'Aktif', 'type' => 'checkbox', 'default' => true],
                ],
            ],
            'staff_types' => [
                'group' => 'Anggota',
                'label' => 'Jenis Staf',
                'description' => 'Referensi klasifikasi staf.',
                'model' => StaffType::class,
                'search_columns' => ['code', 'name'],
                'order_by' => [['sort_order', 'asc'], ['name', 'asc']],
                'delete_policy' => 'delete_unused',
                'fields' => [
                    ['name' => 'code', 'label' => 'Kode', 'type' => 'text', 'required' => true, 'max' => 100, 'unique' => true, 'placeholder' => 'administration'],
                    ['name' => 'name', 'label' => 'Nama', 'type' => 'text', 'required' => true, 'max' => 255, 'placeholder' => 'Tata Usaha'],
                    ['name' => 'sort_order', 'label' => 'Urutan', 'type' => 'number', 'required' => true, 'min' => 0, 'default' => 0],
                    ['name' => 'is_active', 'label' => 'Aktif', 'type' => 'checkbox', 'default' => true],
                ],
            ],
            'teacher_types' => [
                'group' => 'Anggota',
                'label' => 'Jenis Guru',
                'description' => 'Referensi klasifikasi guru.',
                'model' => TeacherType::class,
                'search_columns' => ['code', 'name'],
                'order_by' => [['sort_order', 'asc'], ['name', 'asc']],
                'delete_policy' => 'delete_unused',
                'fields' => [
                    ['name' => 'code', 'label' => 'Kode', 'type' => 'text', 'required' => true, 'max' => 100, 'unique' => true, 'placeholder' => 'subject-teacher'],
                    ['name' => 'name', 'label' => 'Nama', 'type' => 'text', 'required' => true, 'max' => 255, 'placeholder' => 'Guru Mata Pelajaran'],
                    ['name' => 'sort_order', 'label' => 'Urutan', 'type' => 'number', 'required' => true, 'min' => 0, 'default' => 0],
                    ['name' => 'is_active', 'label' => 'Aktif', 'type' => 'checkbox', 'default' => true],
                ],
            ],
            'academic_years' => [
                'group' => 'Akademik',
                'label' => 'Tahun Ajaran',
                'description' => 'Dipakai modul siswa, PPDB, dan akademik. Minimal satu tetap aktif.',
                'model' => AcademicYear::class,
                'search_columns' => ['name'],
                'order_by' => [['start_date', 'desc']],
                'delete_policy' => 'archive_only',
                'fields' => [
                    ['name' => 'name', 'label' => 'Nama', 'type' => 'text', 'required' => true, 'max' => 255, 'unique' => true, 'placeholder' => '2026/2027'],
                    ['name' => 'start_date', 'label' => 'Mulai', 'type' => 'date', 'required' => true],
                    ['name' => 'end_date', 'label' => 'Selesai', 'type' => 'date', 'required' => true],
                    ['name' => 'is_active', 'label' => 'Aktif', 'type' => 'checkbox', 'default' => true],
                ],
            ],
            'grade_levels' => [
                'group' => 'Akademik',
                'label' => 'Tingkat',
                'description' => 'Dipakai siswa, kelas, dan mata pelajaran.',
                'model' => GradeLevel::class,
                'search_columns' => ['code', 'name'],
                'order_by' => [['sort_order', 'asc'], ['name', 'asc']],
                'delete_policy' => 'archive_only',
                'fields' => [
                    ['name' => 'code', 'label' => 'Kode', 'type' => 'text', 'required' => true, 'max' => 100, 'unique' => true, 'placeholder' => '10'],
                    ['name' => 'name', 'label' => 'Nama', 'type' => 'text', 'required' => true, 'max' => 255, 'placeholder' => 'Tingkat 10'],
                    ['name' => 'sort_order', 'label' => 'Urutan', 'type' => 'number', 'required' => true, 'min' => 0, 'default' => 0],
                    ['name' => 'is_active', 'label' => 'Aktif', 'type' => 'checkbox', 'default' => true],
                ],
            ],
            'majors' => [
                'group' => 'Akademik',
                'label' => 'Jurusan',
                'description' => 'Dipakai siswa, kelas, mapel, dan setting PPDB.',
                'model' => Major::class,
                'search_columns' => ['code', 'name'],
                'order_by' => [['sort_order', 'asc'], ['name', 'asc']],
                'delete_policy' => 'archive_only',
                'fields' => [
                    ['name' => 'code', 'label' => 'Kode', 'type' => 'text', 'required' => true, 'max' => 100, 'unique' => true, 'placeholder' => 'science'],
                    ['name' => 'name', 'label' => 'Nama', 'type' => 'text', 'required' => true, 'max' => 255, 'placeholder' => 'IPA'],
                    ['name' => 'sort_order', 'label' => 'Urutan', 'type' => 'number', 'required' => true, 'min' => 0, 'default' => 0],
                    ['name' => 'is_active', 'label' => 'Aktif', 'type' => 'checkbox', 'default' => true],
                ],
            ],
            'classrooms' => [
                'group' => 'Akademik',
                'label' => 'Kelas',
                'description' => 'Dipakai form siswa dan modul akademik.',
                'model' => Classroom::class,
                'search_columns' => ['code', 'name'],
                'order_by' => [['sort_order', 'asc'], ['name', 'asc']],
                'delete_policy' => 'delete_unused',
                'fields' => [
                    ['name' => 'academic_year_id', 'label' => 'Tahun Ajaran', 'type' => 'select', 'required' => true, 'related_model' => AcademicYear::class],
                    ['name' => 'grade_level_id', 'label' => 'Tingkat', 'type' => 'select', 'required' => true, 'related_model' => GradeLevel::class],
                    ['name' => 'major_id', 'label' => 'Jurusan', 'type' => 'select', 'required' => false, 'related_model' => Major::class],
                    ['name' => 'code', 'label' => 'Kode', 'type' => 'text', 'required' => true, 'max' => 100, 'unique' => true, 'placeholder' => '10-ipa-1'],
                    ['name' => 'name', 'label' => 'Nama', 'type' => 'text', 'required' => true, 'max' => 255, 'placeholder' => '10 IPA 1'],
                    ['name' => 'sort_order', 'label' => 'Urutan', 'type' => 'number', 'required' => true, 'min' => 0, 'default' => 0],
                    ['name' => 'is_active', 'label' => 'Aktif', 'type' => 'checkbox', 'default' => true],
                ],
            ],
            'dorm_rooms' => [
                'group' => 'Akademik',
                'label' => 'Kamar Asrama',
                'description' => 'Dipakai data siswa boarding.',
                'model' => DormRoom::class,
                'search_columns' => ['code', 'name'],
                'order_by' => [['sort_order', 'asc'], ['name', 'asc']],
                'delete_policy' => 'delete_unused',
                'fields' => [
                    ['name' => 'code', 'label' => 'Kode', 'type' => 'text', 'required' => true, 'max' => 100, 'unique' => true, 'placeholder' => 'a1'],
                    ['name' => 'name', 'label' => 'Nama', 'type' => 'text', 'required' => true, 'max' => 255, 'placeholder' => 'Kamar A1'],
                    ['name' => 'capacity', 'label' => 'Kapasitas', 'type' => 'number', 'required' => false, 'min' => 0, 'default' => null],
                    ['name' => 'sort_order', 'label' => 'Urutan', 'type' => 'number', 'required' => true, 'min' => 0, 'default' => 0],
                    ['name' => 'is_active', 'label' => 'Aktif', 'type' => 'checkbox', 'default' => true],
                ],
            ],
            'occupations' => [
                'group' => 'Anggota',
                'label' => 'Pekerjaan',
                'description' => 'Dipakai data orang tua/wali siswa.',
                'model' => Occupation::class,
                'search_columns' => ['code', 'name'],
                'order_by' => [['sort_order', 'asc'], ['name', 'asc']],
                'delete_policy' => 'delete_unused',
                'fields' => [
                    ['name' => 'code', 'label' => 'Kode', 'type' => 'text', 'required' => true, 'max' => 100, 'unique' => true, 'placeholder' => 'teacher'],
                    ['name' => 'name', 'label' => 'Nama', 'type' => 'text', 'required' => true, 'max' => 255, 'placeholder' => 'Guru'],
                    ['name' => 'sort_order', 'label' => 'Urutan', 'type' => 'number', 'required' => true, 'min' => 0, 'default' => 0],
                    ['name' => 'is_active', 'label' => 'Aktif', 'type' => 'checkbox', 'default' => true],
                ],
            ],
            'student_tags' => [
                'group' => 'Anggota',
                'label' => 'Tag Siswa',
                'description' => 'Label tambahan untuk segmentasi siswa.',
                'model' => StudentTag::class,
                'search_columns' => ['code', 'name', 'color'],
                'order_by' => [['sort_order', 'asc'], ['name', 'asc']],
                'delete_policy' => 'delete_unused',
                'fields' => [
                    ['name' => 'code', 'label' => 'Kode', 'type' => 'text', 'required' => true, 'max' => 100, 'unique' => true, 'placeholder' => 'beasiswa'],
                    ['name' => 'name', 'label' => 'Nama', 'type' => 'text', 'required' => true, 'max' => 255, 'placeholder' => 'Beasiswa'],
                    ['name' => 'color', 'label' => 'Warna', 'type' => 'text', 'required' => false, 'max' => 50, 'placeholder' => 'emerald'],
                    ['name' => 'sort_order', 'label' => 'Urutan', 'type' => 'number', 'required' => true, 'min' => 0, 'default' => 0],
                    ['name' => 'is_active', 'label' => 'Aktif', 'type' => 'checkbox', 'default' => true],
                ],
            ],
            'inventory_categories' => [
                'group' => 'Administrasi',
                'label' => 'Kategori Inventaris',
                'description' => 'Katalog kategori untuk modul inventaris.',
                'model' => InventoryCategory::class,
                'search_columns' => ['code', 'name'],
                'order_by' => [['sort_order', 'asc'], ['name', 'asc']],
                'delete_policy' => 'delete_unused',
                'fields' => [
                    ['name' => 'code', 'label' => 'Kode', 'type' => 'text', 'required' => true, 'max' => 100, 'unique' => true, 'placeholder' => 'it'],
                    ['name' => 'name', 'label' => 'Nama', 'type' => 'text', 'required' => true, 'max' => 255, 'placeholder' => 'Perangkat IT'],
                    ['name' => 'sort_order', 'label' => 'Urutan', 'type' => 'number', 'required' => true, 'min' => 0, 'default' => 0],
                    ['name' => 'is_active', 'label' => 'Aktif', 'type' => 'checkbox', 'default' => true],
                ],
            ],
            'announcement_templates' => [
                'group' => 'Administrasi',
                'label' => 'Template Pengumuman',
                'description' => 'Template isi pengumuman untuk reuse di modul administrasi.',
                'model' => AnnouncementTemplate::class,
                'search_columns' => ['name', 'channel', 'subject', 'body'],
                'order_by' => [['name', 'asc']],
                'delete_policy' => 'delete_unused',
                'fields' => [
                    ['name' => 'name', 'label' => 'Nama', 'type' => 'text', 'required' => true, 'max' => 255, 'placeholder' => 'Pengumuman Umum'],
                    ['name' => 'channel', 'label' => 'Channel', 'type' => 'text', 'required' => true, 'max' => 100, 'default' => 'web', 'placeholder' => 'web'],
                    ['name' => 'subject', 'label' => 'Subjek', 'type' => 'text', 'required' => false, 'max' => 255, 'placeholder' => 'Pengumuman'],
                    ['name' => 'body', 'label' => 'Isi Template', 'type' => 'textarea', 'required' => true, 'max' => 5000, 'placeholder' => 'Isi template pengumuman.'],
                    ['name' => 'is_active', 'label' => 'Aktif', 'type' => 'checkbox', 'default' => true],
                ],
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function section(string $key): array
    {
        $section = self::sections()[$key] ?? null;

        if ($section === null) {
            throw new InvalidArgumentException('Unknown master data section: '.$key);
        }

        return $section;
    }

    public static function defaultSection(): string
    {
        return 'institutions';
    }
}
