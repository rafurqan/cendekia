<?php

namespace App\Support;

use App\Enums\PermissionName;
use App\Models\User;

class AdminNavigation
{
    /**
     * @return array<int, array<string, mixed>>
     */
    public static function modules(?User $user = null, ?string $currentRoute = null): array
    {
        return collect(self::baseModules())
            ->map(function (array $module) use ($user, $currentRoute): array {
                $features = collect($module['features'])
                    ->map(function (array $feature) use ($user): array {
                        $children = collect($feature['children'] ?? [])
                            ->filter(function (array $child) use ($user): bool {
                                if (! ($child['built'] ?? false)) {
                                    return true;
                                }

                                $permission = $child['permission'] ?? null;

                                return $permission === null || ($user?->can($permission) ?? false);
                            })
                            ->values()
                            ->all();

                        return [
                            ...$feature,
                            'children' => $children,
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
                    'is_current' => self::moduleMatchesRoute($features, $currentRoute),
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
                                'permission' => PermissionName::PpdbView->value,
                                'built' => true,
                            ],
                            [
                                'label' => 'Pembayaran PPDB',
                                'route' => 'ppdb.payments.index',
                                'permission' => PermissionName::PpdbView->value,
                                'built' => true,
                            ],
                        ],
                    ],
                    [
                        'label' => 'Siswa',
                        'route' => 'students.index',
                        'permission' => PermissionName::StudentsView->value,
                        'built' => true,
                    ],
                    [
                        'label' => 'Guru',
                        'route' => 'teachers.index',
                        'permission' => PermissionName::TeachersView->value,
                        'built' => true,
                    ],
                    [
                        'label' => 'Staf',
                        'route' => 'staff.index',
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
                    ['label' => 'Kelas', 'route' => null, 'built' => false],
                    ['label' => 'Mata Pelajaran', 'route' => null, 'built' => false],
                    ['label' => 'Jadwal', 'route' => null, 'built' => false],
                    ['label' => 'Presensi', 'route' => null, 'built' => false],
                    ['label' => 'Nilai', 'route' => null, 'built' => false],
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
                        'permission' => PermissionName::AdministrationInventoryView->value,
                        'built' => true,
                    ],
                    [
                        'label' => 'Pengumuman',
                        'route' => 'administration.announcements.index',
                        'permission' => PermissionName::AdministrationAnnouncementsView->value,
                        'built' => true,
                    ],
                    [
                        'label' => 'Donasi',
                        'route' => 'administration.donations.index',
                        'permission' => PermissionName::AdministrationDonationsView->value,
                        'built' => true,
                    ],
                    [
                        'label' => 'Whatsapp',
                        'route' => 'administration.whatsapp.index',
                        'permission' => PermissionName::AdministrationWhatsappView->value,
                        'built' => true,
                    ],
                    [
                        'label' => 'Buku Tamu',
                        'route' => 'administration.guest-books.index',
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
                        'permission' => PermissionName::UsersView->value,
                        'built' => true,
                    ],
                    [
                        'label' => 'Role',
                        'route' => 'roles.index',
                        'permission' => PermissionName::RolesView->value,
                        'built' => true,
                    ],
                    [
                        'label' => 'Permission',
                        'route' => 'permissions.index',
                        'permission' => PermissionName::PermissionsView->value,
                        'built' => true,
                    ],
                    [
                        'label' => 'Audit Log',
                        'route' => 'audit-logs.index',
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
    protected static function moduleMatchesRoute(array $features, ?string $currentRoute): bool
    {
        if (! $currentRoute) {
            return false;
        }

        return collect($features)
            ->flatMap(fn (array $feature): array => self::featureRoutes($feature))
            ->filter()
            ->contains(fn (string $featureRoute): bool => self::routeMatchesFeature($featureRoute, $currentRoute));
    }

    /**
     * @return array<int, string>
     */
    protected static function featureRoutes(array $feature): array
    {
        return collect([$feature['route'] ?? null])
            ->merge(
                collect($feature['children'] ?? [])
                    ->pluck('route'),
            )
            ->filter()
            ->values()
            ->all();
    }

    protected static function routeMatchesFeature(string $featureRoute, string $currentRoute): bool
    {
        if ($featureRoute === $currentRoute) {
            return true;
        }

        if (! str($featureRoute)->contains('.')) {
            return false;
        }

        return str($currentRoute)->startsWith(str($featureRoute)->beforeLast('.')->append('.'));
    }
}
