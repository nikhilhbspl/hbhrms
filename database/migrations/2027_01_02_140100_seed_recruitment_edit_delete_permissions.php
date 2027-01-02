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

        // Grant only to Super Admin and Tenant Admin by default; HR Manager and others receive via explicit assignment.
        $roleGrants = [
            PermissionCatalog::SUPER_ADMIN_ROLE => [
                'recruitment.candidate.edit',
                'recruitment.candidate.delete',
            ],
            PermissionCatalog::TENANT_ADMIN_ROLE => [
                'recruitment.candidate.edit',
                'recruitment.candidate.delete',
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
