<?php

use App\Models\Role;
use App\Services\RolePermissionService;
use App\Support\PermissionCatalog;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (! Schema::hasTable('permissions') || ! Schema::hasTable('roles')) {
            return;
        }

        $service = app(RolePermissionService::class);
        $service->syncPermissionsCatalog();

        foreach ([PermissionCatalog::SUPER_ADMIN_ROLE, PermissionCatalog::TENANT_ADMIN_ROLE] as $roleName) {
            $role = Role::query()
                ->where('name', $roleName)
                ->where('guard_name', RolePermissionService::GUARD_NAME)
                ->first();

            if ($role) {
                $role->givePermissionTo(['meetings.view', 'meetings.create', 'meetings.view_all']);
            }
        }

        $employeeRole = Role::query()
            ->where('name', PermissionCatalog::EMPLOYEE_ROLE)
            ->where('guard_name', RolePermissionService::GUARD_NAME)
            ->first();

        if ($employeeRole) {
            $employeeRole->givePermissionTo(['meetings.view', 'meetings.create']);
        }

        $service->clearCache();
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Non-destructive permission migration; intentionally preserved on rollback.
    }
};
