<?php

namespace App\Support;

use App\Enums\PermissionName;
use App\Enums\RoleName;

class RbacRegistry
{
    /**
     * Get the complete permission registry.
     *
     * Rule:
     * - Every new permission must be added here first.
     * - The admin and super_admin roles always receive the full registry.
     *
     * @return array<int, string>
     */
    public static function permissions(): array
    {
        return PermissionName::values();
    }

    /**
     * Get the role-to-permission matrix used by seeders.
     *
     * @return array<string, array<int, string>>
     */
    public static function rolePermissions(): array
    {
        $allPermissions = self::permissions();

        return [
            RoleName::SuperAdmin->value => $allPermissions,
            RoleName::Admin->value => $allPermissions,
            RoleName::Staff->value => [
                PermissionName::DashboardView->value,
                PermissionName::StaffView->value,
                PermissionName::StudentsView->value,
                PermissionName::TeachersView->value,
                PermissionName::AdministrationInvoicesView->value,
                PermissionName::AdministrationInventoryView->value,
                PermissionName::AdministrationAnnouncementsView->value,
                PermissionName::AdministrationDonationsView->value,
                PermissionName::AdministrationWhatsappView->value,
                PermissionName::AdministrationGuestBooksView->value,
                PermissionName::FinanceView->value,
                PermissionName::AcademicView->value,
            ],
            RoleName::Teacher->value => [
                PermissionName::DashboardView->value,
            ],
            RoleName::Student->value => [
                PermissionName::DashboardView->value,
            ],
            RoleName::Parent->value => [
                PermissionName::DashboardView->value,
            ],
        ];
    }

    /**
     * Get the role names in their declared order.
     *
     * @return array<int, string>
     */
    public static function roleNames(): array
    {
        return array_column(RoleName::cases(), 'value');
    }
}
