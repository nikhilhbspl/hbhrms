<?php

namespace Database\Seeders;

use App\Services\RolePermissionService;
use Illuminate\Database\Seeder;

class RolePermissionSeeder extends Seeder
{
    /**
     * Seed Spatie permissions, system/tenant roles, and sync existing users.
     */
    public function run(): void
    {
        app(RolePermissionService::class)->syncAllCompaniesAndUsers();
    }
}
