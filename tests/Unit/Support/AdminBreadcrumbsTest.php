<?php

namespace Tests\Unit\Support;

use App\Support\AdminBreadcrumbs;
use Tests\TestCase;

class AdminBreadcrumbsTest extends TestCase
{
    public function test_student_create_breadcrumbs_include_dashboard_module_and_index(): void
    {
        $breadcrumbs = AdminBreadcrumbs::forRoute('students.create');

        $this->assertSame([
            ['label' => 'Dashboard', 'url' => route('dashboard', absolute: false)],
            ['label' => 'Anggota', 'url' => null],
            ['label' => 'Siswa', 'url' => route('students.index', absolute: false)],
            ['label' => 'Tambah Siswa', 'url' => null],
        ], $breadcrumbs);
    }

    public function test_teacher_create_breadcrumbs_include_dashboard_module_and_index(): void
    {
        $breadcrumbs = AdminBreadcrumbs::forRoute('teachers.create');

        $this->assertSame([
            ['label' => 'Dashboard', 'url' => route('dashboard', absolute: false)],
            ['label' => 'Anggota', 'url' => null],
            ['label' => 'Guru', 'url' => route('teachers.index', absolute: false)],
            ['label' => 'Tambah Guru', 'url' => null],
        ], $breadcrumbs);
    }

    public function test_staff_create_breadcrumbs_include_dashboard_module_and_index(): void
    {
        $breadcrumbs = AdminBreadcrumbs::forRoute('staff.create');

        $this->assertSame([
            ['label' => 'Dashboard', 'url' => route('dashboard', absolute: false)],
            ['label' => 'Anggota', 'url' => null],
            ['label' => 'Staf', 'url' => route('staff.index', absolute: false)],
            ['label' => 'Tambah Staf', 'url' => null],
        ], $breadcrumbs);
    }

    public function test_profile_breadcrumbs_are_resolved(): void
    {
        $breadcrumbs = AdminBreadcrumbs::forRoute('profile');

        $this->assertSame([
            ['label' => 'Dashboard', 'url' => route('dashboard', absolute: false)],
            ['label' => 'Profil', 'url' => null],
        ], $breadcrumbs);
    }
}
