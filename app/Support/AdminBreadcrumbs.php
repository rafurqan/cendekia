<?php

namespace App\Support;

use Illuminate\Support\Str;

class AdminBreadcrumbs
{
    /**
     * @return array<int, array{label: string, url: ?string}>
     */
    public static function forRoute(?string $routeName): array
    {
        if (! $routeName) {
            return [];
        }

        return match ($routeName) {
            'dashboard' => [
                self::current('Dashboard'),
            ],
            'profile' => [
                self::link('Dashboard', route('dashboard', absolute: false)),
                self::current('Profil'),
            ],
            'ppdb.index' => self::ppdbTrail('Pengaturan Web'),
            'ppdb.web-settings' => self::ppdbTrail('Pengaturan Web'),
            'ppdb.applicants.index' => self::ppdbTrail('Data Pendaftar'),
            'ppdb.payments.index' => self::ppdbTrail('Pembayaran PPDB'),
            'administration.invoices.index' => self::administrationTrail('Tagihan', 'Data Tagihan'),
            'administration.invoices.create' => self::administrationTrail('Tagihan', 'Buat/Import Tagihan'),
            'administration.invoices.payments' => self::administrationTrail('Tagihan', 'Laporan Pembayaran'),
            'administration.invoices.recap' => self::administrationTrail('Tagihan', 'Rekap Pembayaran'),
            'administration.invoices.debts' => self::administrationTrail('Tagihan', 'Tunggakan'),
            'administration.inventory.index' => self::administrationTrail('Inventaris'),
            'administration.announcements.index' => self::administrationTrail('Pengumuman'),
            'administration.donations.index' => self::administrationTrail('Donasi'),
            'administration.whatsapp.index' => self::administrationTrail('Whatsapp'),
            'administration.guest-books.index' => self::administrationTrail('Buku Tamu'),
            'finance.index' => self::moduleTrail('Keuangan', 'Ringkasan'),
            'finance.transactions.index' => self::moduleTrail('Keuangan', 'Transaksi'),
            'academic.index' => self::moduleTrail('Akademik', 'Ringkasan'),
            'academic.classes.index' => self::moduleTrail('Akademik', 'Kelas'),
            'academic.subjects.index' => self::moduleTrail('Akademik', 'Mata Pelajaran'),
            'academic.schedules.index' => self::moduleTrail('Akademik', 'Jadwal'),
            'academic.activity-attendances.index' => self::moduleTrail('Akademik', 'Presensi Kegiatan'),
            'academic.assignments.index' => self::moduleTrail('Akademik', 'Tugas'),
            'academic.calendar.index' => self::moduleTrail('Akademik', 'Kalender Akademik'),
            'academic.report-cards.index' => self::moduleTrail('Akademik', 'Rapor Siswa'),
            'academic.attendances.index' => self::moduleTrail('Akademik', 'Presensi'),
            'academic.attendances.students' => self::moduleTrail('Akademik', 'Rekap Siswa'),
            'academic.attendances.staff' => self::moduleTrail('Akademik', 'Rekap Guru & Staf'),
            'academic.attendances.subjects' => self::moduleTrail('Akademik', 'Rekap Guru Mapel'),
            'academic.attendances.entry' => self::moduleTrail('Akademik', 'Input Presensi'),
            'students.index' => self::moduleTrail('Anggota', 'Siswa'),
            'students.create' => [
                ...self::moduleTrail('Anggota', 'Siswa', route('students.index', absolute: false)),
                self::current('Tambah Siswa'),
            ],
            'students.edit' => [
                ...self::moduleTrail('Anggota', 'Siswa', route('students.index', absolute: false)),
                self::current('Edit Siswa'),
            ],
            'teachers.index' => self::moduleTrail('Anggota', 'Guru'),
            'teachers.create' => [
                ...self::moduleTrail('Anggota', 'Guru', route('teachers.index', absolute: false)),
                self::current('Tambah Guru'),
            ],
            'teachers.edit' => [
                ...self::moduleTrail('Anggota', 'Guru', route('teachers.index', absolute: false)),
                self::current('Edit Guru'),
            ],
            'staff.index' => self::moduleTrail('Anggota', 'Staf'),
            'staff.create' => [
                ...self::moduleTrail('Anggota', 'Staf', route('staff.index', absolute: false)),
                self::current('Tambah Staf'),
            ],
            'staff.edit' => [
                ...self::moduleTrail('Anggota', 'Staf', route('staff.index', absolute: false)),
                self::current('Edit Staf'),
            ],
            'users.index' => self::moduleTrail('Sistem', 'Pengguna'),
            'roles.index' => self::moduleTrail('Sistem', 'Role'),
            'permissions.index' => self::moduleTrail('Sistem', 'Permission'),
            'settings.master-data' => self::moduleTrail('Sistem', 'Master Data'),
            'audit-logs.index' => self::moduleTrail('Sistem', 'Audit Log'),
            default => [
                self::link('Dashboard', route('dashboard', absolute: false)),
                self::current(Str::of($routeName)->afterLast('.')->replace('-', ' ')->headline()->toString()),
            ],
        };
    }

    /**
     * @return array<int, array{label: string, url: ?string}>
     */
    protected static function moduleTrail(string $module, string $page, ?string $pageUrl = null): array
    {
        return [
            self::link('Dashboard', route('dashboard', absolute: false)),
            self::current($module),
            $pageUrl ? self::link($page, $pageUrl) : self::current($page),
        ];
    }

    /**
     * @return array<int, array{label: string, url: ?string}>
     */
    protected static function ppdbTrail(string $page): array
    {
        return [
            self::link('Dashboard', route('dashboard', absolute: false)),
            self::current('Anggota'),
            self::link('PPDB', route('ppdb.web-settings', absolute: false)),
            self::current($page),
        ];
    }

    /**
     * @return array<int, array{label: string, url: ?string}>
     */
    protected static function administrationTrail(string $section, ?string $page = null): array
    {
        return array_values(array_filter([
            self::link('Dashboard', route('dashboard', absolute: false)),
            self::current('Administrasi'),
            $page ? self::link($section, route('administration.invoices.index', absolute: false)) : self::current($section),
            $page ? self::current($page) : null,
        ]));
    }

    /**
     * @return array{label: string, url: ?string}
     */
    protected static function link(string $label, string $url): array
    {
        return [
            'label' => $label,
            'url' => $url,
        ];
    }

    /**
     * @return array{label: string, url: ?string}
     */
    protected static function current(string $label): array
    {
        return [
            'label' => $label,
            'url' => null,
        ];
    }
}
