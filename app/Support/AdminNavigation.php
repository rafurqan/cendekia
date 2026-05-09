<?php

namespace App\Support;

use App\Enums\PermissionName;
use App\Models\User;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;

class AdminNavigation
{
    /**
     * @return array<int, array<string, mixed>>
     */
    public static function modules(?User $user = null, ?string $currentRoute = null, ?array $currentQuery = null): array
    {
        $currentQuery ??= request()->query();

        return collect(self::baseModules())
            ->map(function (array $module) use ($user, $currentRoute, $currentQuery): array {
                $features = collect($module['features'])
                    ->map(function (array $feature) use ($user, $currentRoute, $currentQuery): array {
                        $children = collect($feature['children'] ?? [])
                            ->filter(function (array $child) use ($user): bool {
                                if (! ($child['built'] ?? false)) {
                                    return true;
                                }

                                $permission = $child['permission'] ?? null;

                                return $permission === null || ($user?->can($permission) ?? false);
                            })
                            ->map(fn (array $child): array => [
                                ...$child,
                                'is_current' => self::itemMatchesRoute($child, $currentRoute, $currentQuery),
                            ])
                            ->values()
                            ->all();

                        $feature = [
                            ...$feature,
                            'children' => $children,
                        ];

                        return [
                            ...$feature,
                            'is_current' => self::featureMatchesRoute($feature, $currentRoute, $currentQuery),
                        ];
                    })
                    ->filter(function (array $feature) use ($user): bool {
                        $children = $feature['children'] ?? [];

                        if ($children !== []) {
                            return count($children) > 0;
                        }

                        if (! ($feature['built'] ?? false)) {
                            return true;
                        }

                        $permission = $feature['permission'] ?? null;

                        return $permission === null || ($user?->can($permission) ?? false);
                    })
                    ->values()
                    ->all();

                return [
                    ...$module,
                    'features' => $features,
                    'is_current' => self::moduleMatchesRoute($features, $currentRoute, $currentQuery),
                ];
            })
            ->filter(fn (array $module): bool => count($module['features']) > 0)
            ->values()
            ->all();
    }

    /**
     * @param  array<int, array<string, mixed>>  $modules
     */
    public static function initialModuleKey(array $modules): string
    {
        $current = collect($modules)->first(fn (array $module): bool => (bool) ($module['is_current'] ?? false));

        return $current['key'] ?? '';
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    protected static function baseModules(): array
    {
        return [
            [
                'key' => 'dashboard',
                'label' => 'Dashboard',
                'icon' => 'dashboard',
                'summary' => 'Ringkasan akses inti dan status fondasi.',
                'features' => [
                    [
                        'label' => 'Ringkasan',
                        'route' => 'dashboard',
                        'permission' => PermissionName::DashboardView->value,
                        'built' => true,
                    ],
                ],
            ],
            [
                'key' => 'members',
                'label' => 'Anggota',
                'icon' => 'members',
                'summary' => 'PPDB, siswa, guru, staf, dan orang tua.',
                'features' => [
                    [
                        'label' => 'PPDB',
                        'route' => 'ppdb.web-settings',
                        'permission' => PermissionName::PpdbView->value,
                        'built' => true,
                        'children' => [
                            [
                                'label' => 'Pengaturan Web',
                                'route' => 'ppdb.web-settings',
                                'permission' => PermissionName::PpdbView->value,
                                'built' => true,
                            ],
                            [
                                'label' => 'Data Pendaftar',
                                'route' => 'ppdb.applicants.index',
                                'active_routes' => ['ppdb.applicants.*'],
                                'permission' => PermissionName::PpdbView->value,
                                'built' => true,
                            ],
                            [
                                'label' => 'Pembayaran PPDB',
                                'route' => 'ppdb.payments.index',
                                'active_routes' => ['ppdb.payments.*'],
                                'permission' => PermissionName::PpdbView->value,
                                'built' => true,
                            ],
                        ],
                    ],
                    [
                        'label' => 'Siswa',
                        'route' => 'students.index',
                        'active_routes' => ['students.*'],
                        'permission' => PermissionName::StudentsView->value,
                        'built' => true,
                    ],
                    [
                        'label' => 'Guru',
                        'route' => 'teachers.index',
                        'active_routes' => ['teachers.*'],
                        'permission' => PermissionName::TeachersView->value,
                        'built' => true,
                    ],
                    [
                        'label' => 'Staf',
                        'route' => 'staff.index',
                        'active_routes' => ['staff.*'],
                        'permission' => PermissionName::StaffView->value,
                        'built' => true,
                    ],
                    ['label' => 'Orang Tua', 'route' => null, 'built' => false],
                ],
            ],
            [
                'key' => 'academic',
                'label' => 'Akademik',
                'icon' => 'academic',
                'summary' => 'Kelas, mapel, jadwal, presensi, nilai.',
                'features' => [
                    [
                        'label' => 'Ringkasan',
                        'route' => 'academic.index',
                        'inactive_when_query_keys' => ['section'],
                        'permission' => PermissionName::AcademicView->value,
                        'built' => true,
                    ],
                    [
                        'label' => 'Kelas',
                        'route' => 'academic.classes.index',
                        'active_routes' => ['academic.classes.*'],
                        'permission' => PermissionName::AcademicView->value,
                        'built' => true,
                    ],
                    [
                        'label' => 'Tahun Ajaran',
                        'route' => 'academic.years.index',
                        'active_routes' => ['academic.years.*'],
                        'permission' => PermissionName::AcademicView->value,
                        'built' => true,
                    ],
                    [
                        'label' => 'Mata Pelajaran',
                        'route' => 'academic.subjects.index',
                        'active_routes' => ['academic.subjects.*'],
                        'permission' => PermissionName::AcademicView->value,
                        'built' => true,
                    ],
                    [
                        'label' => 'Penugasan Guru',
                        'route' => 'academic.teaching-assignments.index',
                        'active_routes' => ['academic.teaching-assignments.*'],
                        'permission' => PermissionName::AcademicView->value,
                        'built' => true,
                    ],
                    [
                        'label' => 'Jadwal',
                        'route' => 'academic.schedules.index',
                        'active_routes' => ['academic.schedules.*'],
                        'permission' => PermissionName::AcademicView->value,
                        'built' => true,
                    ],
                    [
                        'label' => 'Promosi Kelas',
                        'route' => 'academic.class-promotions.index',
                        'active_routes' => ['academic.class-promotions.*'],
                        'permission' => PermissionName::AcademicManage->value,
                        'built' => true,
                    ],
                    [
                        'label' => 'Presensi',
                        'route' => 'academic.attendances.index',
                        'permission' => PermissionName::AcademicView->value,
                        'built' => true,
                        'children' => [
                            [
                                'label' => 'Rekap Siswa',
                                'route' => 'academic.attendances.students',
                                'permission' => PermissionName::AcademicView->value,
                                'built' => true,
                            ],
                            [
                                'label' => 'Rekap Guru & Staf',
                                'route' => 'academic.attendances.staff',
                                'permission' => PermissionName::AcademicView->value,
                                'built' => true,
                            ],
                            [
                                'label' => 'Rekap Guru Mapel',
                                'route' => 'academic.attendances.subjects',
                                'permission' => PermissionName::AcademicView->value,
                                'built' => true,
                            ],
                            [
                                'label' => 'Input Presensi',
                                'route' => 'academic.attendances.entry',
                                'permission' => PermissionName::AcademicManage->value,
                                'built' => true,
                            ],
                        ],
                    ],
                    [
                        'label' => 'Presensi Kegiatan',
                        'route' => 'academic.activity-attendances.index',
                        'active_routes' => ['academic.activity-attendances.*'],
                        'permission' => PermissionName::AcademicView->value,
                        'built' => true,
                    ],
                    [
                        'label' => 'Tugas',
                        'route' => 'academic.assignments.index',
                        'active_routes' => ['academic.assignments.*'],
                        'permission' => PermissionName::AcademicView->value,
                        'built' => true,
                    ],
                    [
                        'label' => 'Kalender Akademik',
                        'route' => 'academic.calendar.index',
                        'active_routes' => ['academic.calendar.*'],
                        'permission' => PermissionName::AcademicView->value,
                        'built' => true,
                    ],
                    [
                        'label' => 'Rapor Siswa',
                        'route' => 'academic.report-cards.index',
                        'active_routes' => ['academic.report-cards.*'],
                        'permission' => PermissionName::AcademicView->value,
                        'built' => true,
                    ],
                ],
            ],
            [
                'key' => 'finance',
                'label' => 'Keuangan',
                'icon' => 'finance',
                'summary' => 'Tagihan, transaksi, dan kas sekolah.',
                'features' => [
                    [
                        'label' => 'Ringkasan',
                        'route' => 'finance.index',
                        'permission' => PermissionName::FinanceView->value,
                        'built' => true,
                    ],
                    [
                        'label' => 'Transaksi',
                        'route' => 'finance.transactions.index',
                        'active_routes' => ['finance.transactions.*'],
                        'permission' => PermissionName::FinanceView->value,
                        'built' => true,
                    ],
                    ['label' => 'Tabungan', 'route' => null, 'built' => false],
                ],
            ],
            [
                'key' => 'cards',
                'label' => 'Kartu',
                'icon' => 'cards',
                'summary' => 'Kartu siswa dan saldo e-money.',
                'features' => [
                    ['label' => 'Kartu Siswa', 'route' => null, 'built' => false],
                    ['label' => 'Top Up', 'route' => null, 'built' => false],
                    ['label' => 'Withdrawal', 'route' => null, 'built' => false],
                ],
            ],
            [
                'key' => 'student-affairs',
                'label' => 'Kesiswaan',
                'icon' => 'student-affairs',
                'summary' => 'Pelanggaran, prestasi, dan kesehatan.',
                'features' => [
                    ['label' => 'Pelanggaran', 'route' => null, 'built' => false],
                    ['label' => 'Prestasi', 'route' => null, 'built' => false],
                    ['label' => 'Kesehatan', 'route' => null, 'built' => false],
                ],
            ],
            [
                'key' => 'administration',
                'label' => 'Administrasi',
                'icon' => 'administration',
                'summary' => 'Tagihan, inventaris, pengumuman, donasi, WhatsApp, dan tamu.',
                'features' => [
                    [
                        'label' => 'Tagihan',
                        'route' => 'administration.invoices.index',
                        'permission' => PermissionName::AdministrationInvoicesView->value,
                        'built' => true,
                        'children' => [
                            [
                                'label' => 'Data Tagihan',
                                'route' => 'administration.invoices.index',
                                'permission' => PermissionName::AdministrationInvoicesView->value,
                                'built' => true,
                            ],
                            [
                                'label' => 'Buat/Import Tagihan',
                                'route' => 'administration.invoices.create',
                                'active_routes' => [
                                    'administration.invoices.create',
                                    'administration.invoices.template',
                                ],
                                'permission' => PermissionName::AdministrationInvoicesManage->value,
                                'built' => true,
                            ],
                            [
                                'label' => 'Laporan Pembayaran',
                                'route' => 'administration.invoices.payments',
                                'permission' => PermissionName::AdministrationInvoicesView->value,
                                'built' => true,
                            ],
                            [
                                'label' => 'Rekap Pembayaran',
                                'route' => 'administration.invoices.recap',
                                'permission' => PermissionName::AdministrationInvoicesView->value,
                                'built' => true,
                            ],
                            [
                                'label' => 'Tunggakan',
                                'route' => 'administration.invoices.debts',
                                'permission' => PermissionName::AdministrationInvoicesView->value,
                                'built' => true,
                            ],
                        ],
                    ],
                    [
                        'label' => 'Inventaris',
                        'route' => 'administration.inventory.index',
                        'active_routes' => ['administration.inventory.*'],
                        'permission' => PermissionName::AdministrationInventoryView->value,
                        'built' => true,
                    ],
                    [
                        'label' => 'Pengumuman',
                        'route' => 'administration.announcements.index',
                        'active_routes' => ['administration.announcements.*'],
                        'permission' => PermissionName::AdministrationAnnouncementsView->value,
                        'built' => true,
                    ],
                    [
                        'label' => 'Donasi',
                        'route' => 'administration.donations.index',
                        'active_routes' => ['administration.donations.*'],
                        'permission' => PermissionName::AdministrationDonationsView->value,
                        'built' => true,
                    ],
                    [
                        'label' => 'Whatsapp',
                        'route' => 'administration.whatsapp.index',
                        'active_routes' => ['administration.whatsapp.*'],
                        'permission' => PermissionName::AdministrationWhatsappView->value,
                        'built' => true,
                    ],
                    [
                        'label' => 'Buku Tamu',
                        'route' => 'administration.guest-books.index',
                        'active_routes' => ['administration.guest-books.*'],
                        'permission' => PermissionName::AdministrationGuestBooksView->value,
                        'built' => true,
                    ],
                ],
            ],
            [
                'key' => 'system',
                'label' => 'Sistem',
                'icon' => 'system',
                'summary' => 'Akses, permission, dan audit trail.',
                'features' => [
                    [
                        'label' => 'Pengguna',
                        'route' => 'users.index',
                        'active_routes' => ['users.*'],
                        'permission' => PermissionName::UsersView->value,
                        'built' => true,
                    ],
                    [
                        'label' => 'Role',
                        'route' => 'roles.index',
                        'active_routes' => ['roles.*'],
                        'permission' => PermissionName::RolesView->value,
                        'built' => true,
                    ],
                    [
                        'label' => 'Permission',
                        'route' => 'permissions.index',
                        'active_routes' => ['permissions.*'],
                        'permission' => PermissionName::PermissionsView->value,
                        'built' => true,
                    ],
                    [
                        'label' => 'Profil Yayasan',
                        'route' => 'settings.foundation-profile',
                        'active_routes' => ['settings.foundation-profile'],
                        'permission' => PermissionName::SettingsView->value,
                        'built' => true,
                    ],
                    [
                        'label' => 'Profil Instansi',
                        'route' => 'settings.institution-profile',
                        'active_routes' => ['settings.institution-profile'],
                        'permission' => PermissionName::SettingsView->value,
                        'built' => true,
                    ],
                    [
                        'label' => 'Master Data',
                        'route' => 'settings.master-data',
                        'active_routes' => ['settings.master-data*'],
                        'permission' => PermissionName::SettingsView->value,
                        'built' => true,
                    ],
                    [
                        'label' => 'Audit Log',
                        'route' => 'audit-logs.index',
                        'active_routes' => ['audit-logs.*'],
                        'permission' => PermissionName::AuditLogsView->value,
                        'built' => true,
                    ],
                ],
            ],
        ];
    }

    /**
     * @param  array<int, array<string, mixed>>  $features
     */
    protected static function moduleMatchesRoute(array $features, ?string $currentRoute, array $currentQuery = []): bool
    {
        if (! $currentRoute) {
            return false;
        }

        return collect($features)
            ->contains(fn (array $feature): bool => self::featureMatchesRoute($feature, $currentRoute, $currentQuery));
    }

    public static function itemMatchesRoute(array $item, ?string $currentRoute, array $currentQuery = []): bool
    {
        if (! $currentRoute) {
            return false;
        }

        return collect(self::itemActiveRoutes($item))
            ->contains(fn (string $routePattern): bool => Str::is($routePattern, $currentRoute) && self::itemQueryMatches($item, $currentQuery));
    }

    protected static function featureMatchesRoute(array $feature, ?string $currentRoute, array $currentQuery = []): bool
    {
        if (self::itemMatchesRoute($feature, $currentRoute, $currentQuery)) {
            return true;
        }

        return collect($feature['children'] ?? [])
            ->contains(fn (array $child): bool => self::itemMatchesRoute($child, $currentRoute, $currentQuery));
    }

    public static function itemUrl(array $item): ?string
    {
        $routeName = $item['route'] ?? null;

        if (! $routeName) {
            return null;
        }

        $url = route($routeName, self::itemRouteParameters($item));
        $fragment = $item['fragment'] ?? null;

        if ($fragment) {
            $url .= '#'.ltrim((string) $fragment, '#');
        }

        return $url;
    }

    /**
     * @return array<int, string>
     */
    protected static function itemActiveRoutes(array $item): array
    {
        $routes = array_key_exists('active_routes', $item)
            ? Arr::wrap($item['active_routes'])
            : Arr::wrap($item['route'] ?? null);

        return collect($routes)
            ->filter()
            ->values()
            ->all();
    }

    /**
     * @return array<string, mixed>
     */
    protected static function itemRouteParameters(array $item): array
    {
        return [
            ...Arr::wrap($item['parameters'] ?? []),
            ...Arr::wrap($item['query'] ?? []),
        ];
    }

    protected static function itemQueryMatches(array $item, array $currentQuery): bool
    {
        foreach (Arr::wrap($item['inactive_when_query_keys'] ?? []) as $key) {
            $value = $currentQuery[$key] ?? null;

            if ($value !== null && $value !== '') {
                return false;
            }
        }

        $expectedQuery = Arr::wrap($item['query'] ?? []);

        if ($expectedQuery === []) {
            return true;
        }

        foreach ($expectedQuery as $key => $value) {
            if (($currentQuery[$key] ?? null) !== $value) {
                return false;
            }
        }

        return true;
    }
}
