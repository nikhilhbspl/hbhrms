<?php

namespace App\Support;

use Illuminate\Support\Str;

class PermissionCatalog
{
    /**
     * Global Super Admin role name.
     */
    public const SUPER_ADMIN_ROLE = 'Super Admin';

    /**
     * Default tenant role names.
     */
    public const TENANT_ADMIN_ROLE = 'Tenant Admin';

    public const HR_MANAGER_ROLE = 'HR Manager';

    public const SHOP_MANAGER_ROLE = 'Shop Manager';

    public const EMPLOYEE_ROLE = 'Employee';

    /**
     * Structured permission groups keyed by module slug.
     *
     * @return array<string, array{label: string, description: string, permissions: array<string, string>}>
     */
    public static function modules(): array
    {
        return [
            'dashboard' => [
                'label' => 'Dashboard',
                'description' => 'View executive metrics and workspace overview',
                'permissions' => [
                    'dashboard.view' => 'View',
                ],
            ],
            'onboarding' => [
                'label' => 'Onboarding',
                'description' => 'Manage onboarding invitations, candidate review, and experience letters',
                'permissions' => [
                    'onboarding.view' => 'View',
                    'onboarding.create' => 'Create',
                    'onboarding.edit' => 'Edit',
                    'onboarding.delete' => 'Delete Onboarding',
                ],
            ],
            'recruitment' => [
                'label' => 'Pre-Onboarding Recruitment',
                'description' => 'Upload candidate resumes, run department screening & interviews, manage Admin selection, and maintain records',
                'permissions' => [
                    'recruitment.view' => 'View Recruitment & Assigned Resumes',
                    'recruitment.upload' => 'Upload Resumes & Coordinate',
                    'recruitment.screen' => 'Department Screening & Interview Feedback',
                    'recruitment.admin_review' => 'Admin Interview Round & Final Selection',
                    'recruitment.candidate.edit' => 'Edit Candidate Records',
                    'recruitment.candidate.delete' => 'Delete Candidate Records',
                ],
            ],
            'employees' => [
                'label' => 'Employee Management',
                'description' => 'View and manage employee records and conversions',
                'permissions' => [
                    'employees.view' => 'View',
                    'employees.create' => 'Create',
                    'employees.edit' => 'Edit',
                    'employees.delete' => 'Delete',
                ],
            ],
            'users' => [
                'label' => 'User Management',
                'description' => 'Create, edit, activate/deactivate, and manage tenant user accounts',
                'permissions' => [
                    'users.view' => 'View',
                    'users.create' => 'Create',
                    'users.edit' => 'Edit',
                    'users.delete' => 'Delete',
                ],
            ],
            'roles' => [
                'label' => 'Role Management',
                'description' => 'Manage tenant roles and module permission assignments',
                'permissions' => [
                    'roles.view' => 'View',
                    'roles.create' => 'Create',
                    'roles.edit' => 'Edit',
                    'roles.delete' => 'Delete',
                ],
            ],
            'permissions' => [
                'label' => 'Permission Management',
                'description' => 'View and configure role permission assignments and matrices',
                'permissions' => [
                    'permissions.view' => 'View',
                    'permissions.edit' => 'Edit',
                ],
            ],
            'departments' => [
                'label' => 'Department Management',
                'description' => 'Manage company departments and organizational units',
                'permissions' => [
                    'departments.view' => 'View',
                    'departments.create' => 'Create',
                    'departments.edit' => 'Edit',
                    'departments.delete' => 'Delete',
                ],
            ],
            'documents' => [
                'label' => 'Document Management',
                'description' => 'View, upload, download, and manage candidate onboarding documents',
                'permissions' => [
                    'documents.view' => 'View',
                    'documents.upload' => 'Upload',
                    'documents.download' => 'Download',
                    'documents.delete' => 'Delete',
                ],
            ],
            'attendance' => [
                'label' => 'Attendance Management',
                'description' => 'Monitor check-in/out punches, manage shifts, locations, adjustments, and monthly reports',
                'permissions' => [
                    'attendance.view' => 'View Own Attendance',
                    'attendance.view_all' => 'View All Attendance',
                    'attendance.check_in' => 'Check In',
                    'attendance.check_out' => 'Check Out',
                    'attendance.manage' => 'Manage Attendance',
                    'attendance.adjust' => 'Adjust Records',
                    'attendance.approve' => 'Approve Adjustments',
                    'attendance.export' => 'Export Reports',
                    'attendance.shift.manage' => 'Manage Shifts',
                    'attendance.location.manage' => 'Manage Locations',
                ],
            ],
            'dsr' => [
                'label' => 'Daily Status Report (DSR)',
                'description' => 'Create, view, manage, and monitor daily work status reports',
                'permissions' => [
                    'dsr.create' => 'Create DSR',
                    'dsr.view' => 'View Own DSR',
                    'dsr.team.view' => 'View Team DSR (Manager)',
                    'dsr.admin.view' => 'Monitor All DSRs (HR/Admin)',
                    'dsr.export' => 'Export DSR Reports',
                ],
            ],
            'meetings' => [
                'label' => 'Meeting Register',
                'description' => 'Register Sales client meetings with selfie and GPS location and manage meeting visibility',
                'permissions' => [
                    'meetings.view' => 'View Meeting Register',
                    'meetings.create' => 'Create Meeting Register',
                    'meetings.view_all' => 'View All Meeting Records',
                ],
            ],
            'smtp_settings' => [
                'label' => 'SMTP Email Configuration',
                'description' => 'Configure per-tenant SMTP credentials, sender identity, and run test email checks',
                'permissions' => [
                    'settings.smtp.view' => 'View SMTP Settings',
                    'settings.smtp.manage' => 'Configure & Test SMTP Settings',
                ],
            ],
        ];
    }

    /**
     * Flat list of all permission names across every module.
     *
     * @return array<int, string>
     */
    public static function allPermissionNames(): array
    {
        $names = [];
        foreach (self::modules() as $module) {
            foreach (array_keys($module['permissions']) as $permissionName) {
                $names[] = $permissionName;
            }
        }

        return $names;
    }

    /**
     * Default role templates provisioned for every tenant company.
     *
     * @return array<string, array{description: string, is_system: bool, legacy_key: string, permissions: array<int, string>}>
     */
    public static function tenantRoleTemplates(): array
    {
        return [
            self::TENANT_ADMIN_ROLE => [
                'description' => 'Full administrative control over company users, roles, departments, onboarding, and permissions.',
                'is_system' => true,
                'legacy_key' => 'company_admin',
                'permissions' => self::allPermissionNames(),
            ],
            self::HR_MANAGER_ROLE => [
                'description' => 'Manages candidate onboarding workflows, verification, employee records, and documents.',
                'is_system' => true,
                'legacy_key' => 'hr_manager',
                'permissions' => [
                    'dashboard.view',
                    'recruitment.view',
                    'recruitment.upload',
                    'recruitment.screen',
                    'onboarding.view',
                    'onboarding.create',
                    'onboarding.edit',
                    'onboarding.delete',
                    'employees.view',
                    'employees.create',
                    'employees.edit',
                    'documents.view',
                    'documents.upload',
                    'documents.download',
                    'documents.delete',
                    'attendance.view',
                    'attendance.view_all',
                    'attendance.manage',
                    'attendance.adjust',
                    'attendance.approve',
                    'attendance.export',
                    'attendance.shift.manage',
                    'attendance.location.manage',
                    'dsr.create',
                    'dsr.view',
                    'dsr.team.view',
                    'dsr.admin.view',
                    'dsr.export',
                ],
            ],
            self::SHOP_MANAGER_ROLE => [
                'description' => 'Manages shop branch operations and employee attendance tracking.',
                'is_system' => true,
                'legacy_key' => 'shop_manager',
                'permissions' => [
                    'dashboard.view',
                    'recruitment.view',
                    'recruitment.screen',
                    'employees.view',
                    'attendance.view_all',
                    'attendance.manage',
                    'attendance.check_in',
                    'attendance.check_out',
                    'dsr.create',
                    'dsr.view',
                    'dsr.team.view',
                ],
            ],
            self::EMPLOYEE_ROLE => [
                'description' => 'Standard employee portal access limited to assigned permissions.',
                'is_system' => true,
                'legacy_key' => 'employee',
                'permissions' => [
                    'dashboard.view',
                    'recruitment.view',
                    'recruitment.screen',
                    'attendance.view',
                    'attendance.check_in',
                    'attendance.check_out',
                    'dsr.create',
                    'dsr.view',
                    'meetings.view',
                    'meetings.create',
                ],
            ],
        ];
    }

    /**
     * Map a legacy users.role string to its corresponding Spatie role name.
     */
    public static function spatieRoleNameForLegacy(string $legacyRole): string
    {
        return match (strtolower(trim($legacyRole))) {
            'super_admin' => self::SUPER_ADMIN_ROLE,
            'company_admin', 'admin', 'tenant_admin' => self::TENANT_ADMIN_ROLE,
            'hr_manager' => self::HR_MANAGER_ROLE,
            'shop_manager' => self::SHOP_MANAGER_ROLE,
            'employee' => self::EMPLOYEE_ROLE,
            default => Str::title(str_replace(['_', '-'], ' ', $legacyRole)),
        };
    }

    /**
     * Map a Spatie role name back to a legacy users.role key for backward compatibility.
     */
    public static function legacyKeyForRoleName(string $roleName): string
    {
        return match (strtolower(trim($roleName))) {
            'super admin', 'super_admin' => 'super_admin',
            'tenant admin', 'company admin', 'company_admin' => 'company_admin',
            'hr manager', 'hr_manager' => 'hr_manager',
            'shop manager', 'shop_manager' => 'shop_manager',
            'employee' => 'employee',
            default => Str::slug($roleName, '_'),
        };
    }

    /**
     * Core permissions required on a Tenant Admin's own role so they cannot lock themselves out.
     *
     * @return array<int, string>
     */
    public static function requiredAdminLockoutPermissions(): array
    {
        return [
            'users.view',
            'users.edit',
            'roles.view',
            'roles.edit',
            'permissions.view',
            'permissions.edit',
        ];
    }
}
