<?php

use App\Services\RolePermissionService;
use App\Support\PermissionCatalog;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Role;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('permissions') || ! Schema::hasTable('roles')) {
            return;
        }

        $service = app(RolePermissionService::class);
        $service->syncPermissionsCatalog();

        $roleGrants = [
            PermissionCatalog::SUPER_ADMIN_ROLE => [
                'settings.smtp.view',
                'settings.smtp.manage',
            ],
            PermissionCatalog::TENANT_ADMIN_ROLE => [
                'settings.smtp.view',
                'settings.smtp.manage',
            ],
        ];

        foreach ($roleGrants as $roleName => $perms) {
            $roles = Role::query()->where('name', $roleName)->get();
            foreach ($roles as $role) {
                $role->givePermissionTo($perms);
            }
        }

        $service->clearCache();
    }

    public function down(): void
    {
        // Non-destructive forward seed migration.
    }
};
