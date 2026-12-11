<?php

namespace App\Console\Commands;

use App\Models\Company;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use RuntimeException;

#[Signature('tenants:consolidate-companies {--apply : Apply the ownership consolidation} {--backup-reference= : Required reference to the verified database and file backup} {--tenant-admin-email= : Optional existing Highbrow admin email to grant tenant-wide access} {--dry-run : Print the preflight summary without writing data}')]
#[Description('Preflight or consolidate the three existing companies under the Highbrow Technologies tenant')]
class ConsolidateCompanyTenants extends Command
{
    private const TENANT_NAME = 'Highbrow Technologies';

    private const TENANT_SLUG = 'highbrow-technologies';

    /** @var array<string, string> */
    private const COMPANY_MAPPING = [
        'saparito-hospitality-services' => 'SAPARITO HOSPITALITY SERVICES',
        'aripl' => 'aRIPL',
        'highbrow-technologies' => 'Highbrow Technologies',
    ];

    /** @var list<string> */
    private const COMPANY_OWNED_TABLES = [
        'users',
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

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        if (! Schema::hasTable('tenants') || ! Schema::hasColumn('companies', 'tenant_id')) {
            $this->error('Run the additive tenant schema migration before this command.');

            return self::FAILURE;
        }

        try {
            $companies = $this->validateCompanies();
            $this->validateExistingOwnership($companies);
        } catch (RuntimeException $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        }

        $counts = $this->captureCounts($companies);
        $this->table(['Source company', 'Slug', 'Company ID', 'Tenant ID'], collect($companies)
            ->map(fn (Company $company): array => [$company->name, $company->slug, $company->id, $company->tenant_id ?? 'unassigned'])
            ->values()
            ->all());

        $this->info('Read-only preflight completed. Existing company and record IDs will be retained.');
        $this->line('Affected row counts: '.json_encode($counts, JSON_THROW_ON_ERROR));

        if (! $this->option('apply')) {
            $this->comment('No data was changed. Pass --apply and a verified --backup-reference after the backup is reviewed.');

            return self::SUCCESS;
        }

        $backupReference = trim((string) $this->option('backup-reference'));
        if ($backupReference === '') {
            $this->error('--backup-reference is required with --apply. It must identify a verified database and file backup.');

            return self::FAILURE;
        }

        $adminEmail = $this->option('tenant-admin-email');
        if ($adminEmail !== null && ! filter_var($adminEmail, FILTER_VALIDATE_EMAIL)) {
            $this->error('--tenant-admin-email must be a valid email address.');

            return self::FAILURE;
        }

        if (! $this->confirm('Apply the ownership changes using backup reference "'.$backupReference.'"? This does not delete source records.')) {
            $this->comment('Cancelled; no data was changed.');

            return self::SUCCESS;
        }

        DB::transaction(function () use ($companies, $adminEmail): void {
            $tenant = Tenant::query()->firstOrCreate(
                ['slug' => self::TENANT_SLUG],
                [
                    'name' => self::TENANT_NAME,
                    'allow_multiple_companies' => true,
                    'is_active' => true,
                ],
            );

            $tenant->forceFill([
                'name' => self::TENANT_NAME,
                'allow_multiple_companies' => true,
                'is_active' => true,
            ])->save();

            foreach ($companies as $company) {
                $company->forceFill([
                    'tenant_id' => $tenant->id,
                    'is_default' => $company->slug === self::TENANT_SLUG,
                ])->save();
            }

            foreach (self::COMPANY_OWNED_TABLES as $tableName) {
                if (! Schema::hasTable($tableName) || ! Schema::hasColumn($tableName, 'company_id')
                    || ! Schema::hasColumn($tableName, 'tenant_id')) {
                    continue;
                }

                foreach ($companies as $company) {
                    DB::table($tableName)
                        ->where('company_id', $company->id)
                        ->update(['tenant_id' => $tenant->id]);
                }
            }

            foreach (['daily_status_report_tasks', 'daily_status_report_history'] as $tableName) {
                if (! Schema::hasTable($tableName)) {
                    continue;
                }

                foreach ($companies as $company) {
                    $reportIds = DB::table('daily_status_reports')
                        ->select('id')
                        ->where('company_id', $company->id);

                    DB::table($tableName)
                        ->whereIn('daily_status_report_id', $reportIds)
                        ->update([
                            'company_id' => $company->id,
                            'tenant_id' => $tenant->id,
                        ]);
                }
            }

            foreach (['model_has_roles', 'model_has_permissions'] as $tableName) {
                if (! Schema::hasTable($tableName) || ! Schema::hasColumn($tableName, 'tenant_id')) {
                    continue;
                }

                foreach ($companies as $company) {
                    DB::table($tableName)
                        ->where('company_id', $company->id)
                        ->update(['tenant_id' => $tenant->id]);
                }
            }

            $usersQuery = DB::table('users')->whereIn('company_id', collect($companies)->pluck('id'));
            if ($adminEmail !== null) {
                $usersQuery->where('email', $adminEmail);
            }

            $usersQuery->update([
                'tenant_id' => $tenant->id,
                'is_tenant_admin' => false,
            ]);

            $users = DB::table('users')
                ->whereIn('company_id', collect($companies)->pluck('id'))
                ->get(['id', 'company_id', 'email', 'role']);

            foreach ($users as $user) {
                DB::table('company_user')->insertOrIgnore([
                    'tenant_id' => $tenant->id,
                    'company_id' => $user->company_id,
                    'user_id' => $user->id,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            $tenantAdmin = DB::table('users')
                ->where('company_id', $companies[self::TENANT_SLUG]->id)
                ->when($adminEmail !== null, fn ($query) => $query->where('email', $adminEmail))
                ->whereIn('role', ['company_admin', 'admin'])
                ->orderBy('id')
                ->first();

            if ($tenantAdmin) {
                DB::table('users')->where('id', $tenantAdmin->id)->update(['is_tenant_admin' => true]);
                $tenantAdminModelType = User::query()->whereKey($tenantAdmin->id)->first()?->getMorphClass() ?? User::class;

                foreach ($companies as $company) {
                    DB::table('company_user')->insertOrIgnore([
                        'tenant_id' => $tenant->id,
                        'company_id' => $company->id,
                        'user_id' => $tenantAdmin->id,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);

                    if ((int) $company->id === (int) $tenantAdmin->company_id) {
                        continue;
                    }

                    foreach (['model_has_roles', 'model_has_permissions'] as $tableName) {
                        if (! Schema::hasTable($tableName)) {
                            continue;
                        }

                        $teamAssignments = DB::table($tableName)
                            ->where('model_type', $tenantAdminModelType)
                            ->where('model_id', $tenantAdmin->id)
                            ->where('company_id', $tenantAdmin->company_id)
                            ->get();

                        foreach ($teamAssignments as $assignment) {
                            $row = (array) $assignment;
                            $row['company_id'] = $company->id;
                            if (array_key_exists('tenant_id', $row)) {
                                $row['tenant_id'] = $tenant->id;
                            }

                            DB::table($tableName)->insertOrIgnore($row);
                        }
                    }
                }
            } elseif ($adminEmail !== null) {
                throw new RuntimeException('The selected tenant admin must be an existing company admin of the Highbrow Technologies company.');
            }
        });

        $this->line('Backup reference: '.$backupReference);
        $this->info('Tenant/company ownership was updated. Source records were not deleted or duplicated.');
        $this->line('Reconciliation counts after update: '.json_encode($this->captureCounts($this->validateCompanies()), JSON_THROW_ON_ERROR));

        return self::SUCCESS;
    }

    /**
     * @return array<string, Company>
     */
    private function validateCompanies(): array
    {
        $companies = Company::query()->get()->keyBy('slug')->all();
        $expectedSlugs = array_keys(self::COMPANY_MAPPING);
        $actualSlugs = array_keys($companies);
        sort($expectedSlugs);
        sort($actualSlugs);

        if ($expectedSlugs !== $actualSlugs) {
            throw new RuntimeException('Expected exactly the three mapped company slugs; found '.implode(', ', $actualSlugs).'. No changes were made.');
        }

        foreach (self::COMPANY_MAPPING as $slug => $expectedName) {
            if (mb_strtolower(trim($companies[$slug]->name)) !== mb_strtolower($expectedName)) {
                throw new RuntimeException("Company slug {$slug} has an unexpected name. Review the live mapping before continuing.");
            }
        }

        return $companies;
    }

    /**
     * @param  array<string, Company>  $companies
     */
    private function validateExistingOwnership(array $companies): void
    {
        if (Tenant::query()->where('slug', '!=', self::TENANT_SLUG)->exists()) {
            throw new RuntimeException('Other tenant records already exist. Review the live database; no changes were made.');
        }

        $companyIds = collect($companies)->pluck('id')->all();
        $unmappedUser = DB::table('users')
            ->whereNotNull('company_id')
            ->whereNotIn('company_id', $companyIds)
            ->exists();

        if ($unmappedUser) {
            throw new RuntimeException('Users reference a company outside the approved mapping. No changes were made.');
        }

        $unassignedNonSuperAdmin = DB::table('users')
            ->whereNull('company_id')
            ->where(fn ($query) => $query->whereNull('role')->orWhere('role', '!=', 'super_admin'))
            ->exists();

        if ($unassignedNonSuperAdmin) {
            throw new RuntimeException('A non-Super Admin user has no company assignment. Assign ownership explicitly before migration. No changes were made.');
        }

        foreach (self::COMPANY_OWNED_TABLES as $tableName) {
            if (! Schema::hasTable($tableName) || ! Schema::hasColumn($tableName, 'company_id')) {
                continue;
            }

            if (DB::table($tableName)->whereNotIn('company_id', $companyIds)->exists()) {
                throw new RuntimeException("{$tableName} contains records outside the approved company mapping. No changes were made.");
            }

            if (Schema::hasColumn($tableName, 'tenant_id')
                && DB::table($tableName)->whereNotNull('tenant_id')->where('tenant_id', '!=', Tenant::query()->where('slug', self::TENANT_SLUG)->value('id') ?? -1)->exists()) {
                throw new RuntimeException("{$tableName} already contains a different tenant assignment. No changes were made.");
            }
        }

        $ownershipLinks = [
            ['users', 'department_id', 'departments'],
            ['designations', 'department_id', 'departments'],
            ['candidates', 'department_id', 'departments'],
            ['candidates', 'designation_id', 'designations'],
            ['candidates', 'reporting_manager_id', 'users'],
            ['candidate_status_histories', 'candidate_id', 'candidates'],
            ['onboarding_tokens', 'candidate_id', 'candidates'],
            ['onboarding_records', 'candidate_id', 'candidates'],
            ['onboarding_documents', 'candidate_id', 'candidates'],
            ['offer_letters', 'candidate_id', 'candidates'],
            ['onboarding_tasks', 'candidate_id', 'candidates'],
            ['employees', 'candidate_id', 'candidates'],
            ['employees', 'user_id', 'users'],
            ['employees', 'department_id', 'departments'],
            ['employees', 'designation_id', 'designations'],
            ['employees', 'reporting_manager_id', 'users'],
            ['employee_shift_assignments', 'employee_id', 'employees'],
            ['attendance_records', 'employee_id', 'employees'],
            ['attendance_punches', 'employee_id', 'employees'],
            ['attendance_punches', 'attendance_record_id', 'attendance_records'],
            ['attendance_adjustments', 'employee_id', 'employees'],
            ['attendance_adjustments', 'attendance_record_id', 'attendance_records'],
            ['employee_face_profiles', 'employee_id', 'employees'],
            ['attendance_face_verification_logs', 'employee_id', 'employees'],
            ['daily_status_reports', 'employee_id', 'employees'],
            ['daily_status_reports', 'reporting_manager_id', 'users'],
        ];

        foreach ($ownershipLinks as [$childTable, $foreignKey, $parentTable]) {
            if (! Schema::hasTable($childTable) || ! Schema::hasTable($parentTable)
                || ! Schema::hasColumn($childTable, 'company_id') || ! Schema::hasColumn($parentTable, 'company_id')
                || ! Schema::hasColumn($childTable, $foreignKey)) {
                continue;
            }

            $hasMismatch = DB::table($childTable.' as child')
                ->join($parentTable.' as parent', 'parent.id', '=', 'child.'.$foreignKey)
                ->whereColumn('child.company_id', '!=', 'parent.company_id')
                ->exists();

            if ($hasMismatch) {
                throw new RuntimeException("{$childTable}.{$foreignKey} contains cross-company relationships. Reconcile them before migration; no changes were made.");
            }
        }

        // Cross-company references allowed within the consolidated parent tenant (e.g. shared HR recruiter, historical shift fallback)
        $sameTenantOnlyLinks = [
            ['candidates', 'recruiter_id', 'users'],
            ['employee_shift_assignments', 'shift_id', 'employee_shifts'],
            ['attendance_records', 'shift_id', 'employee_shifts'],
        ];

        foreach ($sameTenantOnlyLinks as [$childTable, $foreignKey, $parentTable]) {
            if (! Schema::hasTable($childTable) || ! Schema::hasTable($parentTable)
                || ! Schema::hasColumn($childTable, 'company_id') || ! Schema::hasColumn($parentTable, 'company_id')
                || ! Schema::hasColumn($childTable, $foreignKey)) {
                continue;
            }

            $outsideTenant = DB::table($childTable.' as child')
                ->join($parentTable.' as parent', 'parent.id', '=', 'child.'.$foreignKey)
                ->whereNotIn('parent.company_id', $companyIds)
                ->exists();

            if ($outsideTenant) {
                throw new RuntimeException("{$childTable}.{$foreignKey} references a record outside the consolidated tenant. No changes were made.");
            }

            $crossCompanyCount = DB::table($childTable.' as child')
                ->join($parentTable.' as parent', 'parent.id', '=', 'child.'.$foreignKey)
                ->whereColumn('child.company_id', '!=', 'parent.company_id')
                ->count();

            if ($crossCompanyCount > 0) {
                $this->warn("Preflight note: {$crossCompanyCount} historical row(s) in {$childTable}.{$foreignKey} reference another company within the same Highbrow Technologies tenant (preserved without overwriting).");
            }
        }
    }

    /**
     * @param  array<string, Company>  $companies
     * @return array<string, int>
     */
    private function captureCounts(array $companies): array
    {
        $counts = [];

        foreach (self::COMPANY_OWNED_TABLES as $tableName) {
            if (Schema::hasTable($tableName) && Schema::hasColumn($tableName, 'company_id')) {
                foreach ($companies as $slug => $company) {
                    $counts[$tableName.':'.$slug] = DB::table($tableName)->where('company_id', $company->id)->count();
                }
            }
        }

        foreach (['daily_status_report_tasks', 'daily_status_report_history'] as $tableName) {
            if (Schema::hasTable($tableName)) {
                foreach ($companies as $slug => $company) {
                    $counts[$tableName.':'.$slug] = DB::table($tableName)
                        ->whereIn('daily_status_report_id', DB::table('daily_status_reports')->select('id')->where('company_id', $company->id))
                        ->count();
                }
            }
        }

        return $counts;
    }
}
