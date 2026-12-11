<?php

use App\Services\RolePermissionService;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        app(RolePermissionService::class)->syncAllCompaniesAndUsers();
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Permissions and roles are managed via Spatie's create_permission_tables migration.
    }
};
