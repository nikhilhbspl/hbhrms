<?php

use App\Models\Role;
use App\Services\RolePermissionService;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // 1. Add role_id to employees table if not present
        if (! Schema::hasColumn('employees', 'role_id')) {
            Schema::table('employees', function (Blueprint $table): void {
                $table->unsignedBigInteger('role_id')->nullable()->after('department_id');
            });
        }

        // 2. Add role_id to candidates table if not present
        if (! Schema::hasColumn('candidates', 'role_id')) {
            Schema::table('candidates', function (Blueprint $table): void {
                $table->unsignedBigInteger('role_id')->nullable()->after('department_id');
            });
        }

        // 3. Migrate all existing designations into the Role master
        if (Schema::hasTable('designations') && Schema::hasTable('roles')) {
            $designations = DB::table('designations')->get();

            foreach ($designations as $desig) {
                $roleName = trim((string) $desig->title);
                if ($roleName === '') {
                    continue;
                }

                $existingRole = Role::query()
                    ->where('company_id', $desig->company_id)
                    ->where('name', $roleName)
                    ->where('guard_name', RolePermissionService::GUARD_NAME)
                    ->first();

                if (! $existingRole) {
                    Role::query()->create([
                        'company_id' => $desig->company_id,
                        'name' => $roleName,
                        'guard_name' => RolePermissionService::GUARD_NAME,
                        'description' => $desig->description ?: "Role for {$roleName}",
                        'is_system' => false,
                    ]);
                }
            }

            // 4. Map existing employees to their new role_id
            $employees = DB::table('employees')->get();
            foreach ($employees as $emp) {
                if ($emp->designation_id) {
                    $desig = DB::table('designations')->where('id', $emp->designation_id)->first();
                    if ($desig) {
                        $role = DB::table('roles')
                            ->where('company_id', $emp->company_id)
                            ->where('name', trim((string) $desig->title))
                            ->first();

                        if ($role) {
                            DB::table('employees')->where('id', $emp->id)->update(['role_id' => $role->id]);
                        }
                    }
                }
            }

            // 5. Map existing candidates to their new role_id
            $candidates = DB::table('candidates')->get();
            foreach ($candidates as $cand) {
                $titleToFind = null;
                if ($cand->designation_id) {
                    $desig = DB::table('designations')->where('id', $cand->designation_id)->first();
                    $titleToFind = $desig?->title;
                }
                if (! $titleToFind && ! empty($cand->designation)) {
                    $titleToFind = $cand->designation;
                }

                if ($titleToFind) {
                    $role = DB::table('roles')
                        ->where('company_id', $cand->company_id)
                        ->where('name', trim((string) $titleToFind))
                        ->first();

                    if (! $role && $cand->company_id) {
                        // Create role if not existing yet
                        $createdRole = Role::query()->create([
                            'company_id' => $cand->company_id,
                            'name' => trim((string) $titleToFind),
                            'guard_name' => RolePermissionService::GUARD_NAME,
                            'description' => "Role for {$titleToFind}",
                            'is_system' => false,
                        ]);
                        $role = DB::table('roles')->where('id', $createdRole->id)->first();
                    }

                    if ($role) {
                        DB::table('candidates')->where('id', $cand->id)->update([
                            'role_id' => $role->id,
                            'designation' => $role->name,
                        ]);
                    }
                }
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasColumn('employees', 'role_id')) {
            Schema::table('employees', function (Blueprint $table): void {
                $table->dropColumn('role_id');
            });
        }

        if (Schema::hasColumn('candidates', 'role_id')) {
            Schema::table('candidates', function (Blueprint $table): void {
                $table->dropColumn('role_id');
            });
        }
    }
};
