<?php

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
        Schema::create('tenants', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->boolean('allow_multiple_companies')->default(false);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::table('companies', function (Blueprint $table): void {
            $table->foreignId('tenant_id')->nullable()->after('id')->constrained('tenants')->restrictOnDelete();
            $table->boolean('is_default')->default(false)->after('tenant_id');
            $table->index(['tenant_id', 'is_active']);
            $table->unique(['tenant_id', 'id']);
        });

        Schema::table('users', function (Blueprint $table): void {
            $table->foreignId('tenant_id')->nullable()->after('company_id')->constrained('tenants')->restrictOnDelete();
            $table->boolean('is_tenant_admin')->default(false)->after('tenant_id');
            $table->index(['tenant_id', 'company_id']);
        });

        $companyOwnedTables = [
            'departments',
            'designations',
            'candidates',
            'candidate_status_histories',
            'onboarding_tokens',
            'onboarding_records',
            'onboarding_documents',
            'offer_letters',
            'onboarding_tasks',
            'employees',
            'email_logs',
            'activity_logs',
            'company_locations',
            'employee_shifts',
            'employee_shift_assignments',
            'attendance_holidays',
            'attendance_devices',
            'attendance_records',
            'attendance_punches',
            'attendance_adjustments',
            'employee_face_profiles',
            'attendance_face_verification_logs',
            'daily_status_reports',
        ];

        foreach ($companyOwnedTables as $tableName) {
            if (! Schema::hasTable($tableName) || Schema::hasColumn($tableName, 'tenant_id')) {
                continue;
            }

            Schema::table($tableName, function (Blueprint $table): void {
                $table->foreignId('tenant_id')->nullable()->constrained('tenants')->restrictOnDelete();
                $table->index('tenant_id');
            });
        }

        foreach (['daily_status_report_tasks', 'daily_status_report_history'] as $tableName) {
            if (! Schema::hasTable($tableName)) {
                continue;
            }

            Schema::table($tableName, function (Blueprint $table) use ($tableName): void {
                if (! Schema::hasColumn($tableName, 'company_id')) {
                    $table->foreignId('company_id')->nullable()->constrained('companies')->restrictOnDelete();
                }

                if (! Schema::hasColumn($tableName, 'tenant_id')) {
                    $table->foreignId('tenant_id')->nullable()->constrained('tenants')->restrictOnDelete();
                }

                $table->index(['tenant_id', 'company_id']);
            });
        }

        foreach (['model_has_roles', 'model_has_permissions'] as $tableName) {
            if (! Schema::hasTable($tableName) || Schema::hasColumn($tableName, 'tenant_id')) {
                continue;
            }

            Schema::table($tableName, function (Blueprint $table): void {
                $table->foreignId('tenant_id')->nullable()->constrained('tenants')->restrictOnDelete();
                $table->index(['tenant_id', 'company_id']);
            });
        }

        foreach (array_merge(['users'], $companyOwnedTables, ['daily_status_report_tasks', 'daily_status_report_history']) as $tableName) {
            if (! Schema::hasTable($tableName)
                || ! Schema::hasColumn($tableName, 'tenant_id')
                || ! Schema::hasColumn($tableName, 'company_id')) {
                continue;
            }

            Schema::table($tableName, function (Blueprint $table) use ($tableName): void {
                $table->foreign(['tenant_id', 'company_id'], 'fk_'.$tableName.'_tenant_company')
                    ->references(['tenant_id', 'id'])
                    ->on('companies')
                    ->restrictOnDelete();
            });
        }

        Schema::create('company_user', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->restrictOnDelete();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreign(['tenant_id', 'company_id'], 'fk_company_user_tenant_company')
                ->references(['tenant_id', 'id'])
                ->on('companies')
                ->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['company_id', 'user_id']);
            $table->index(['tenant_id', 'user_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('tenants') && DB::table('tenants')->exists()) {
            throw new RuntimeException('Tenant data exists. Restore a verified backup or write a forward migration; refusing to remove tenant ownership data.');
        }

        Schema::dropIfExists('company_user');

        $companyOwnedTables = [
            'departments', 'designations', 'candidates', 'candidate_status_histories', 'onboarding_tokens',
            'onboarding_records', 'onboarding_documents', 'offer_letters', 'onboarding_tasks', 'employees',
            'email_logs', 'activity_logs', 'company_locations', 'employee_shifts', 'employee_shift_assignments',
            'attendance_holidays', 'attendance_devices', 'attendance_records', 'attendance_punches',
            'attendance_adjustments', 'employee_face_profiles', 'attendance_face_verification_logs',
            'daily_status_reports',
        ];

        foreach (array_merge(['users'], $companyOwnedTables, ['daily_status_report_tasks', 'daily_status_report_history']) as $tableName) {
            if (! Schema::hasTable($tableName)
                || ! Schema::hasColumn($tableName, 'tenant_id')
                || ! Schema::hasColumn($tableName, 'company_id')) {
                continue;
            }

            Schema::table($tableName, fn (Blueprint $table) => $table->dropForeign('fk_'.$tableName.'_tenant_company'));
        }

        foreach (['model_has_permissions', 'model_has_roles'] as $tableName) {
            if (! Schema::hasTable($tableName)) {
                continue;
            }

            Schema::table($tableName, function (Blueprint $table) use ($tableName): void {
                if (Schema::hasColumn($tableName, 'tenant_id')) {
                    $table->dropConstrainedForeignId('tenant_id');
                }
            });
        }

        foreach (['daily_status_report_history', 'daily_status_report_tasks'] as $tableName) {
            if (Schema::hasTable($tableName)) {
                Schema::table($tableName, function (Blueprint $table): void {
                    $table->dropConstrainedForeignId('tenant_id');
                    $table->dropConstrainedForeignId('company_id');
                });
            }
        }

        foreach ($companyOwnedTables as $tableName) {
            if (Schema::hasTable($tableName) && Schema::hasColumn($tableName, 'tenant_id')) {
                Schema::table($tableName, fn (Blueprint $table) => $table->dropConstrainedForeignId('tenant_id'));
            }
        }

        Schema::table('users', function (Blueprint $table): void {
            $table->dropIndex(['tenant_id', 'company_id']);
            $table->dropColumn('is_tenant_admin');
            $table->dropConstrainedForeignId('tenant_id');
        });

        Schema::table('companies', function (Blueprint $table): void {
            $table->dropIndex(['tenant_id', 'is_active']);
            $table->dropUnique(['tenant_id', 'id']);
            $table->dropColumn('is_default');
            $table->dropConstrainedForeignId('tenant_id');
        });

        Schema::dropIfExists('tenants');
    }
};
