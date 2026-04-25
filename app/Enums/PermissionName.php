<?php

namespace App\Enums;

enum PermissionName: string
{
    case DashboardView = 'dashboard.view';
    case PpdbView = 'ppdb.view';
    case PpdbUpdate = 'ppdb.update';
    case UsersView = 'users.view';
    case UsersCreate = 'users.create';
    case UsersUpdate = 'users.update';
    case UsersSuspend = 'users.suspend';
    case StaffView = 'staff.view';
    case StaffCreate = 'staff.create';
    case StaffUpdate = 'staff.update';
    case StudentsView = 'students.view';
    case StudentsCreate = 'students.create';
    case StudentsUpdate = 'students.update';
    case TeachersView = 'teachers.view';
    case TeachersCreate = 'teachers.create';
    case TeachersUpdate = 'teachers.update';
    case RolesView = 'roles.view';
    case RolesCreate = 'roles.create';
    case RolesUpdate = 'roles.update';
    case RolesAssign = 'roles.assign';
    case PermissionsView = 'permissions.view';
    case SettingsView = 'settings.view';
    case SettingsUpdate = 'settings.update';
    case AuditLogsView = 'audit-logs.view';

    /**
     * Get all permission values for seeding and validation.
     *
     * @return array<int, string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
