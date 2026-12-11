<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // 1. Consolidate duplicate roles by name across all companies
        $rolesByName = DB::table('roles')->get()->groupBy('name');

        foreach ($rolesByName as $name => $rolesList) {
            $canonicalRole = $rolesList->sortBy('id')->first();
            $duplicateIds = $rolesList->where('id', '!=', $canonicalRole->id)->pluck('id')->toArray();

            if (! empty($duplicateIds)) {
                // Remap model_has_roles safely
                foreach ($duplicateIds as $dupId) {
                    $pivots = DB::table('model_has_roles')->where('role_id', $dupId)->get();
                    foreach ($pivots as $p) {
                        $exists = DB::table('model_has_roles')
                            ->where('role_id', $canonicalRole->id)
                            ->where('model_type', $p->model_type)
                            ->where('model_id', $p->model_id)
                            ->where('company_id', $p->company_id)
                            ->exists();

                        if (! $exists) {
                            DB::table('model_has_roles')
                                ->where('role_id', $dupId)
                                ->where('model_type', $p->model_type)
                                ->where('model_id', $p->model_id)
                                ->where('company_id', $p->company_id)
                                ->update(['role_id' => $canonicalRole->id]);
                        } else {
                            DB::table('model_has_roles')
                                ->where('role_id', $dupId)
                                ->where('model_type', $p->model_type)
                                ->where('model_id', $p->model_id)
                                ->where('company_id', $p->company_id)
                                ->delete();
                        }
                    }
                }

                // Remap candidates
                DB::table('candidates')->whereIn('role_id', $duplicateIds)->update(['role_id' => $canonicalRole->id]);

                // Remap employees
                DB::table('employees')->whereIn('role_id', $duplicateIds)->update(['role_id' => $canonicalRole->id]);

                // Copy permissions from duplicates to canonical role
                $dupPerms = DB::table('role_has_permissions')->whereIn('role_id', $duplicateIds)->pluck('permission_id')->unique();
                foreach ($dupPerms as $permId) {
                    DB::table('role_has_permissions')->insertOrIgnore([
                        'permission_id' => $permId,
                        'role_id' => $canonicalRole->id,
                    ]);
                }
                DB::table('role_has_permissions')->whereIn('role_id', $duplicateIds)->delete();

                // Delete duplicate role records
                DB::table('roles')->whereIn('id', $duplicateIds)->delete();
            }

            // Set canonical role as global (company_id = null)
            DB::table('roles')->where('id', $canonicalRole->id)->update(['company_id' => null]);
        }

        // Set any remaining roles to company_id = null
        DB::table('roles')->whereNotNull('company_id')->update(['company_id' => null]);

        // Clear Spatie permissions cache
        if (class_exists(PermissionRegistrar::class)) {
            app(PermissionRegistrar::class)->forgetCachedPermissions();
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Global roles cannot be trivially partitioned back to specific companies automatically.
    }
};
