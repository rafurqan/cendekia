<?php

namespace Tests\Feature\Support;

use App\Enums\RoleName;
use App\Models\User;
use App\Support\AdminNavigation;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminNavigationStateTest extends TestCase
{
    use RefreshDatabase;

    public function test_ppdb_child_active_state_follows_the_current_child_route(): void
    {
        $membersModule = $this->module('members', 'ppdb.applicants.index');
        $ppdbFeature = collect($membersModule['features'])->firstWhere('label', 'PPDB');
        $children = collect($ppdbFeature['children'])->keyBy('label');

        $this->assertTrue($ppdbFeature['is_current']);
        $this->assertFalse($children->get('Pengaturan Web')['is_current']);
        $this->assertTrue($children->get('Data Pendaftar')['is_current']);
        $this->assertFalse($children->get('Pembayaran PPDB')['is_current']);
    }

    public function test_invoice_child_active_state_does_not_fall_back_to_index_child(): void
    {
        $administrationModule = $this->module('administration', 'administration.invoices.payments');
        $invoiceFeature = collect($administrationModule['features'])->firstWhere('label', 'Tagihan');
        $children = collect($invoiceFeature['children'])->keyBy('label');

        $this->assertTrue($invoiceFeature['is_current']);
        $this->assertFalse($children->get('Data Tagihan')['is_current']);
        $this->assertTrue($children->get('Laporan Pembayaran')['is_current']);
    }

    public function test_finance_summary_route_does_not_capture_transaction_route(): void
    {
        $financeModule = $this->module('finance', 'finance.transactions.index');
        $features = collect($financeModule['features'])->keyBy('label');

        $this->assertFalse($features->get('Ringkasan')['is_current']);
        $this->assertTrue($features->get('Transaksi')['is_current']);
    }

    public function test_system_navigation_marks_master_data_route_as_current(): void
    {
        $systemModule = $this->module('system', 'settings.master-data');
        $features = collect($systemModule['features'])->keyBy('label');

        $this->assertTrue($features->has('Master Data'));
        $this->assertTrue($features->get('Master Data')['is_current']);
    }

    public function test_system_navigation_marks_master_data_form_routes_as_current(): void
    {
        $systemModule = $this->module('system', 'settings.master-data.create');
        $features = collect($systemModule['features'])->keyBy('label');

        $this->assertTrue($features->has('Master Data'));
        $this->assertTrue($features->get('Master Data')['is_current']);

        $systemModule = $this->module('system', 'settings.master-data.edit');
        $features = collect($systemModule['features'])->keyBy('label');

        $this->assertTrue($features->get('Master Data')['is_current']);
    }

    public function test_system_navigation_marks_foundation_profile_route_as_current(): void
    {
        $systemModule = $this->module('system', 'settings.foundation-profile');
        $features = collect($systemModule['features'])->keyBy('label');

        $this->assertTrue($features->has('Profil Yayasan'));
        $this->assertTrue($features->get('Profil Yayasan')['is_current']);
        $this->assertStringEndsWith('/settings/foundation-profile', AdminNavigation::itemUrl($features->get('Profil Yayasan')));
    }

    public function test_system_navigation_marks_institution_profile_route_as_current(): void
    {
        $systemModule = $this->module('system', 'settings.institution-profile');
        $features = collect($systemModule['features'])->keyBy('label');

        $this->assertTrue($features->has('Profil Instansi'));
        $this->assertTrue($features->get('Profil Instansi')['is_current']);
        $this->assertStringEndsWith('/settings/institution-profile', AdminNavigation::itemUrl($features->get('Profil Instansi')));
    }

    public function test_academic_navigation_keeps_built_routes_and_ocr_reference_items_visible(): void
    {
        $academicModule = $this->module('academic', 'academic.attendances.subjects');
        $features = collect($academicModule['features'])->keyBy('label');
        $presensiChildren = collect($features->get('Presensi')['children'])->keyBy('label');

        $this->assertTrue($features->has('Ringkasan'));
        $this->assertTrue($features->has('Kelas'));
        $this->assertTrue($features->has('Mata Pelajaran'));
        $this->assertTrue($features->has('Jadwal'));
        $this->assertTrue($features->has('Presensi'));
        $this->assertTrue($features->has('Presensi Kegiatan'));
        $this->assertTrue($features->has('Tugas'));
        $this->assertTrue($features->has('Kalender Akademik'));
        $this->assertTrue($features->has('Rapor Siswa'));

        $this->assertStringEndsWith('/academic/classes', AdminNavigation::itemUrl($features->get('Kelas')));
        $this->assertStringEndsWith('/academic/subjects', AdminNavigation::itemUrl($features->get('Mata Pelajaran')));
        $this->assertStringEndsWith('/academic/activity-attendances', AdminNavigation::itemUrl($features->get('Presensi Kegiatan')));
        $this->assertStringEndsWith('/academic/assignments', AdminNavigation::itemUrl($features->get('Tugas')));
        $this->assertStringEndsWith('/academic/calendar', AdminNavigation::itemUrl($features->get('Kalender Akademik')));
        $this->assertStringEndsWith('/academic/report-cards', AdminNavigation::itemUrl($features->get('Rapor Siswa')));

        $this->assertTrue($features->get('Presensi')['is_current']);
        $this->assertFalse($presensiChildren->get('Rekap Siswa')['is_current']);
        $this->assertFalse($presensiChildren->get('Rekap Guru & Staf')['is_current']);
        $this->assertTrue($presensiChildren->get('Rekap Guru Mapel')['is_current']);
        $this->assertFalse($presensiChildren->get('Input Presensi')['is_current']);

        $this->assertStringEndsWith('/academic/attendances/students', AdminNavigation::itemUrl($presensiChildren->get('Rekap Siswa')));
        $this->assertStringEndsWith('/academic/attendances/staff', AdminNavigation::itemUrl($presensiChildren->get('Rekap Guru & Staf')));
        $this->assertStringEndsWith('/academic/attendances/subjects', AdminNavigation::itemUrl($presensiChildren->get('Rekap Guru Mapel')));
    }

    public function test_academic_dedicated_routes_control_the_active_overview_submenus(): void
    {
        $academicModule = $this->module('academic', 'academic.classes.index');
        $features = collect($academicModule['features'])->keyBy('label');

        $this->assertFalse($features->get('Ringkasan')['is_current']);
        $this->assertTrue($features->get('Kelas')['is_current']);
        $this->assertFalse($features->get('Mata Pelajaran')['is_current']);

        $academicModule = $this->module('academic', 'academic.subjects.index');
        $features = collect($academicModule['features'])->keyBy('label');

        $this->assertFalse($features->get('Ringkasan')['is_current']);
        $this->assertFalse($features->get('Kelas')['is_current']);
        $this->assertTrue($features->get('Mata Pelajaran')['is_current']);
    }

    public function test_remaining_academic_ocr_routes_control_their_own_active_state(): void
    {
        $academicModule = $this->module('academic', 'academic.assignments.index');
        $features = collect($academicModule['features'])->keyBy('label');

        $this->assertFalse($features->get('Ringkasan')['is_current']);
        $this->assertFalse($features->get('Presensi Kegiatan')['is_current']);
        $this->assertTrue($features->get('Tugas')['is_current']);
        $this->assertFalse($features->get('Kalender Akademik')['is_current']);
        $this->assertFalse($features->get('Rapor Siswa')['is_current']);

        $academicModule = $this->module('academic', 'academic.report-cards.index');
        $features = collect($academicModule['features'])->keyBy('label');

        $this->assertFalse($features->get('Tugas')['is_current']);
        $this->assertTrue($features->get('Rapor Siswa')['is_current']);
    }

    /**
     * @return array<string, mixed>
     */
    protected function module(string $key, string $currentRoute, array $currentQuery = []): array
    {
        $this->seed(RolesAndPermissionsSeeder::class);

        $admin = User::factory()->create();
        $admin->syncRoles([RoleName::Admin->value]);

        $module = collect(AdminNavigation::modules($admin, $currentRoute, $currentQuery))->firstWhere('key', $key);

        $this->assertIsArray($module);

        return $module;
    }
}
