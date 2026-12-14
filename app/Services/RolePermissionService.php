<?php

namespace App\Services;

use App\Models\Company;
use App\Models\Role;
use App\Models\User;
use App\Support\PermissionCatalog;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

class RolePermissionService
{
    /**
     * Guard name used by web session users.
     */
    public const GUARD_NAME = 'web';

    /**
     * Ensure all application module permissions exist in Spatie permissions table.
     */
    public function syncPermissionsCatalog(): void
    {
        foreach (PermissionCatalog::allPermissionNames() as $permissionName) {
            Permission::findOrCreate($permissionName, self::GUARD_NAME);
        }

        Permission::findOrCreate('Delete Onboarding', self::GUARD_NAME);

        $this->clearCache();
    }

    /**
     * Ensure global Super Admin role exists with all permissions.
     */
    public function ensureSuperAdminRole(): Role
    {
        $this->syncPermissionsCatalog();

        $role = Role::query()
            ->whereNull('company_id')
            ->where('name', PermissionCatalog::SUPER_ADMIN_ROLE)
            ->where('guard_name', self::GUARD_NAME)
            ->first();

        if (! $role) {
            $role = Role::query()->create([
                'company_id' => null,
                'name' => PermissionCatalog::SUPER_ADMIN_ROLE,
                'guard_name' => self::GUARD_NAME,
                'description' => 'Global platform administrator with cross-tenant authority.',
                'is_system' => true,
            ]);
        }

        $role->syncPermissions(PermissionCatalog::allPermissionNames());
        $this->clearCache();

        return $role;
    }

    /**
     * Provision default global roles and permissions available across all companies.
     */
    public function provisionCompanyRoles(?Company $company = null): void
    {
        $this->syncPermissionsCatalog();

        DB::transaction(function (): void {
            foreach (PermissionCatalog::tenantRoleTemplates() as $roleName => $template) {
                $role = Role::query()
                    ->where('name', $roleName)
                    ->where('guard_name', self::GUARD_NAME)
                    ->first();

                if (! $role) {
                    $role = Role::query()->create([
                        'company_id' => null,
                        'name' => $roleName,
                        'guard_name' => self::GUARD_NAME,
                        'description' => $template['description'],
                        'is_system' => $template['is_system'],
                    ]);
                } elseif ($role->company_id !== null) {
                    $role->update(['company_id' => null]);
                }

                // Assign default permissions if role was freshly created or has zero permissions yet,
                // and ensure any newly registered template permissions (e.g. attendance) are granted.
                if ($role->wasRecentlyCreated || $role->permissions()->count() === 0) {
                    $role->syncPermissions($template['permissions']);
                } else {
                    $role->givePermissionTo($template['permissions']);
                }
            }
        });

        $this->clearCache();
    }

    /**
     * Sync all existing companies and users into Spatie roles & permissions.
     */
    public function syncAllCompaniesAndUsers(): void
    {
        $this->ensureSuperAdminRole();

        Company::query()->each(function (Company $company): void {
            $this->provisionCompanyRoles($company);
        });

        User::query()->each(function (User $user): void {
            $this->syncLegacyRole($user);
        });
    }

    /**
     * Assign a user's Spatie role based on their legacy `role` column when none is assigned yet.
     */
    public function syncLegacyRole(User $user): void
    {
        $previousTeamId = getPermissionsTeamId();

        if ($user->isSuperAdmin()) {
            $superRole = $this->ensureSuperAdminRole();
            setPermissionsTeamId(0);
            $user->unsetRelation('roles')->unsetRelation('permissions');
            if (! $user->hasRole($superRole)) {
                $user->syncRoles([$superRole]);
            }
            setPermissionsTeamId($previousTeamId);
            $this->clearCache();

            return;
        }

        if (! $user->company_id) {
            return;
        }

        $company = $user->company ?? Company::query()->find($user->company_id);
        if (! $company) {
            return;
        }

        $this->provisionCompanyRoles($company);

        $roleName = PermissionCatalog::spatieRoleNameForLegacy((string) ($user->role ?: 'employee'));
        $role = Role::query()
            ->where('name', $roleName)
            ->where('guard_name', self::GUARD_NAME)
            ->first();

        if (! $role) {
            $role = Role::query()->create([
                'company_id' => null,
                'name' => $roleName,
                'guard_name' => self::GUARD_NAME,
                'description' => 'Global role created from user profile.',
                'is_system' => false,
            ]);
        }

        setPermissionsTeamId($company->id);
        $user->unsetRelation('roles')->unsetRelation('permissions');
        $user->syncRoles([$role]);
        setPermissionsTeamId($previousTeamId);
        $this->clearCache();
    }

    /**
     * Assign a specific tenant Spatie role to a user inside the tenant's team context.
     */
    public function assignTenantRole(User $user, Role $role): void
    {
        $previousTeamId = getPermissionsTeamId();

        if ($role->isGlobalSuperAdminRole()) {
            setPermissionsTeamId(0);
            $user->unsetRelation('roles')->unsetRelation('permissions');
            $user->syncRoles([$role]);
        } else {
            $assignAcrossTenant = ($user->canAccessAllTenantCompanies() || $role->name === PermissionCatalog::HR_MANAGER_ROLE)
                && $user->tenant_id;
            $tenantCompanyIds = $assignAcrossTenant
                ? Company::query()->where('tenant_id', $user->tenant_id)->pluck('id')->all()
                : [(int) $user->company_id];

            foreach ($tenantCompanyIds as $teamId) {
                setPermissionsTeamId((int) $teamId);
                $user->unsetRelation('roles')->unsetRelation('permissions');
                $user->syncRoles([$role]);
            }

            if (! $user->isTenantAdmin() && $user->tenant_id) {
                $tenantAdminRoleId = Role::query()
                    ->where('name', PermissionCatalog::TENANT_ADMIN_ROLE)
                    ->where('guard_name', self::GUARD_NAME)
                    ->value('id');

                if ($tenantAdminRoleId) {
                    DB::table(config('permission.table_names.model_has_roles', 'model_has_roles'))
                        ->where('model_type', $user->getMorphClass())
                        ->where('model_id', $user->getKey())
                        ->where('role_id', $tenantAdminRoleId)
                        ->where('company_id', '!=', $user->company_id)
                        ->delete();
                }
            }
        }

        $user->forceFill([
            'role' => PermissionCatalog::legacyKeyForRoleName($role->name),
        ])->save();

        setPermissionsTeamId($previousTeamId);
        $this->clearCache();
    }

    public function copyUserTeamAssignments(User $user, int $sourceCompanyId, int $targetCompanyId, int $tenantId): void
    {
        foreach (['model_has_roles', 'model_has_permissions'] as $tableName) {
            if (! Schema::hasTable($tableName)) {
                continue;
            }

            $assignments = DB::table($tableName)
                ->where('model_type', $user->getMorphClass())
                ->where('model_id', $user->getKey())
                ->where('company_id', $sourceCompanyId)
                ->get();

            foreach ($assignments as $assignment) {
                $attributes = (array) $assignment;
                $attributes['company_id'] = $targetCompanyId;
                if (array_key_exists('tenant_id', $attributes)) {
                    $attributes['tenant_id'] = $tenantId;
                }

                DB::table($tableName)->insertOrIgnore($attributes);
            }
        }

        $this->clearCache();
    }

    /**
     * Sync direct per-user permissions inside the user's company/tenant team context.
     *
     * @param  array<int, string>  $permissionNames
     */
    public function syncUserDirectPermissions(User $user, array $permissionNames): void
    {
        $previousTeamId = getPermissionsTeamId();
        $this->syncPermissionsCatalog();

        $allowedNames = array_values(array_intersect($permissionNames, PermissionCatalog::allPermissionNames()));
        $companyIds = ($user->canAccessAllTenantCompanies() && $user->tenant_id)
            ? Company::query()->where('tenant_id', $user->tenant_id)->pluck('id')->all()
            : ($user->company_id ? [(int) $user->company_id] : []);

        foreach ($companyIds as $teamId) {
            setPermissionsTeamId((int) $teamId);
            $user->unsetRelation('roles')->unsetRelation('permissions');
            $user->syncPermissions($allowedNames);
        }

        $tableName = config('permission.table_names.model_has_permissions', 'model_has_permissions');
        if ($user->tenant_id && Schema::hasTable($tableName) && Schema::hasColumn($tableName, 'tenant_id')) {
            DB::table($tableName)
                ->where('model_type', $user->getMorphClass())
                ->where('model_id', $user->getKey())
                ->whereNull('tenant_id')
                ->update(['tenant_id' => $user->tenant_id]);
        }

        setPermissionsTeamId($previousTeamId);
        $this->clearCache();
    }

    /**
     * Clear Spatie's cached roles and permissions.
     */
    public function clearCache(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
