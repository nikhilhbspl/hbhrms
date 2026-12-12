<?php

namespace Tests\Feature;

use App\Models\AttendanceRecord;
use App\Models\Candidate;
use App\Models\Company;
use App\Models\DailyStatusReport;
use App\Models\Employee;
use App\Models\Location;
use App\Models\Role;
use App\Models\Tenant;
use App\Models\User;
use App\Services\RolePermissionService;
use App\Support\PermissionCatalog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class MultiCompanyIsolationTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_and_query_filters_are_scoped_to_the_active_company(): void
    {
        [$tenant, $companyA, $companyB, $admin] = $this->makeTenantSetup();
        $candidateA = $this->makeCandidate($companyA, 'Candidate Company A');
        $candidateB = $this->makeCandidate($companyB, 'Candidate Company B');

        $response = $this->actingAs($admin)
            ->withSession(['active_company_id' => $companyA->id])
            ->get(route('dashboard', ['company_id' => $companyB->id]));

        $response->assertOk();
        $response->assertSee($candidateA->first_name);
        $response->assertDontSee($candidateB->first_name);
    }

    public function test_tenant_admin_can_switch_between_companies_in_the_same_tenant(): void
    {
        [$tenant, $companyA, $companyB, $admin] = $this->makeTenantSetup();
        $this->makeCandidate($companyA, 'Candidate Company A');
        $candidateB = $this->makeCandidate($companyB, 'Candidate Company B');

        $this->actingAs($admin)
            ->withSession(['active_company_id' => $companyA->id])
            ->post(route('tenant.companies.switch', $companyB))
            ->assertRedirect(route('dashboard'));

        $response = $this->get(route('dashboard'));
        $response->assertOk();
        $response->assertSee($candidateB->first_name);
        $response->assertDontSee('Candidate Company A');
        $this->assertSame((int) $companyB->id, (int) session('active_company_id'));
    }

    public function test_switching_to_a_company_in_another_tenant_is_hidden(): void
    {
        [$tenant, $companyA, $companyB, $admin] = $this->makeTenantSetup();
        $otherTenant = Tenant::create([
            'name' => 'Other Tenant',
            'slug' => 'other-tenant',
            'allow_multiple_companies' => true,
            'is_active' => true,
        ]);
        $foreignCompany = $this->makeCompany($otherTenant, 'Foreign Company', 'foreign-company');

        $this->actingAs($admin)
            ->withSession(['active_company_id' => $companyA->id])
            ->post(route('tenant.companies.switch', $foreignCompany))
            ->assertNotFound();
    }

    public function test_disabled_multi_company_tenant_cannot_open_company_management_or_switch(): void
    {
        [$tenant, $companyA, $companyB, $admin] = $this->makeTenantSetup(false);

        $this->actingAs($admin)
            ->withSession(['active_company_id' => $companyA->id])
            ->get(route('tenant.companies.index'))
            ->assertForbidden();

        $this->post(route('tenant.companies.switch', $companyB))->assertNotFound();
    }

    public function test_tenant_admin_can_create_a_company_without_setting_tenant_ids_from_input(): void
    {
        [$tenant, $companyA, $companyB, $admin] = $this->makeTenantSetup();

        $this->actingAs($admin)
            ->withSession(['active_company_id' => $companyA->id])
            ->post(route('tenant.companies.store'), [
                'tenant_id' => 99999,
                'name' => 'New Company',
                'official_email' => 'contact@new-company.test',
                'phone' => '1234567890',
                'country' => 'India',
            ])
            ->assertRedirect(route('tenant.companies.index'));

        $newCompany = Company::query()->where('slug', 'new-company')->firstOrFail();
        $this->assertSame((int) $tenant->id, (int) $newCompany->tenant_id);
        $this->assertFalse($newCompany->is_default);
        $this->assertDatabaseHas('departments', [
            'tenant_id' => $tenant->id,
            'company_id' => $newCompany->id,
            'name' => 'Engineering',
        ]);
        $this->assertDatabaseHas('designations', [
            'tenant_id' => $tenant->id,
            'company_id' => $newCompany->id,
            'title' => 'Software Engineer',
        ]);

        $tenantAdminRoleId = Role::query()
            ->where('name', PermissionCatalog::TENANT_ADMIN_ROLE)
            ->value('id');

        $this->assertDatabaseHas('model_has_roles', [
            'role_id' => $tenantAdminRoleId,
            'model_type' => $admin->getMorphClass(),
            'model_id' => $admin->id,
            'company_id' => $newCompany->id,
        ]);

        $managementResponse = $this->get(route('tenant.companies.index'));
        $managementResponse->assertOk();
        $managementResponse->assertSee('Company Management');
        $managementResponse->assertSee('New Company');
    }

    public function test_super_admin_provisioning_creates_one_tenant_and_its_default_company(): void
    {
        $superAdmin = User::factory()->create([
            'name' => 'Platform Super Admin',
            'email' => 'platform-admin@example.test',
            'role' => 'super_admin',
            'company_id' => null,
            'tenant_id' => null,
            'is_active' => true,
        ]);

        $this->actingAs($superAdmin)
            ->post(route('superadmin.companies.store'), [
                'name' => 'New SaaS Tenant',
                'official_email' => 'contact@new-saas-tenant.test',
                'allow_multiple_companies' => '1',
                'admin_name' => 'Tenant Administrator',
                'admin_email' => 'tenant-admin@new-saas-tenant.test',
                'admin_password' => 'secret123',
            ])
            ->assertRedirect(route('superadmin.index', ['tab' => 'companies']));

        $tenant = Tenant::query()->where('slug', 'new-saas-tenant')->firstOrFail();
        $company = $tenant->companies()->sole();
        $admin = User::query()->where('email', 'tenant-admin@new-saas-tenant.test')->firstOrFail();

        $this->assertTrue($tenant->allow_multiple_companies);
        $this->assertTrue($company->is_default);
        $this->assertSame((int) $tenant->id, (int) $admin->tenant_id);
        $this->assertTrue($admin->is_tenant_admin);
        $tenantAdminRoleId = Role::query()
            ->where('name', PermissionCatalog::TENANT_ADMIN_ROLE)
            ->value('id');
        $this->assertDatabaseHas('model_has_roles', [
            'role_id' => $tenantAdminRoleId,
            'model_type' => $admin->getMorphClass(),
            'model_id' => $admin->id,
            'company_id' => $company->id,
        ]);
    }

    private function makeTenantSetup(bool $allowMultipleCompanies = true): array
    {
        $tenant = Tenant::create([
            'name' => 'Highbrow Technologies',
            'slug' => 'highbrow-technologies',
            'allow_multiple_companies' => $allowMultipleCompanies,
            'is_active' => true,
        ]);
        $companyA = $this->makeCompany($tenant, 'Company A', 'company-a', true);
        $companyB = $this->makeCompany($tenant, 'Company B', 'company-b');
        $admin = User::factory()->create([
            'name' => 'Tenant Admin',
            'email' => 'tenant-admin@example.test',
            'role' => 'company_admin',
            'company_id' => $companyA->id,
            'tenant_id' => $tenant->id,
            'is_tenant_admin' => true,
            'is_active' => true,
        ]);

        return [$tenant, $companyA, $companyB, $admin];
    }

    private function makeCompany(Tenant $tenant, string $name, string $slug, bool $isDefault = false): Company
    {
        return Company::create([
            'tenant_id' => $tenant->id,
            'name' => $name,
            'slug' => $slug,
            'official_email' => $slug.'@example.test',
            'is_active' => true,
            'is_default' => $isDefault,
        ]);
    }

    private function makeCandidate(Company $company, string $name): Candidate
    {
        return Candidate::create([
            'tenant_id' => $company->tenant_id,
            'company_id' => $company->id,
            'first_name' => $name,
            'last_name' => 'Test',
            'email' => str_replace(' ', '.', strtolower($name)).'@example.test',
            'mobile' => '1234567890',
            'current_stage' => 'selected',
        ]);
    }

    public function test_super_admin_creates_single_company_tenant_and_restricts_company_management(): void
    {
        $roleService = app(RolePermissionService::class);
        $roleService->syncPermissionsCatalog();

        $superAdmin = User::factory()->create([
            'name' => 'Platform Super Admin',
            'email' => 'platform-admin2@example.test',
            'role' => 'super_admin',
            'company_id' => null,
            'tenant_id' => null,
            'is_active' => true,
        ]);

        $this->actingAs($superAdmin)
            ->post(route('superadmin.companies.store'), [
                'name' => 'Single Company Tenant',
                'official_email' => 'contact@single-tenant.test',
                'allow_multiple_companies' => '0',
                'admin_name' => 'Single Tenant Admin',
                'admin_email' => 'admin@single-tenant.test',
                'admin_password' => 'secret123',
            ])
            ->assertRedirect(route('superadmin.index', ['tab' => 'companies']));

        $tenant = Tenant::query()->where('slug', 'single-company-tenant')->firstOrFail();
        $this->assertFalse($tenant->allow_multiple_companies);
        $defaultCompany = $tenant->companies()->sole();
        $this->assertTrue($defaultCompany->is_default);

        $tenantAdmin = User::query()->where('email', 'admin@single-tenant.test')->firstOrFail();

        $this->actingAs($tenantAdmin)->get(route('dashboard'))
            ->assertOk()
            ->assertDontSee('Company Management')
            ->assertDontSee('Switch company');

        $this->actingAs($tenantAdmin)->get(route('tenant.companies.index'))->assertForbidden();
        $this->actingAs($tenantAdmin)->post(route('tenant.companies.store'), [
            'name' => 'Unauthorized Extra Co',
            'official_email' => 'extra@single-tenant.test',
            'country' => 'India',
        ])->assertForbidden();
    }

    public function test_strict_cross_tenant_and_cross_company_isolation_across_modules_and_switched_permissions(): void
    {
        $roleService = app(RolePermissionService::class);
        $roleService->syncPermissionsCatalog();

        [$tenant1, $companyA, $companyB, $tenant1Admin] = $this->makeTenantSetup(true);
        $roleService->provisionCompanyRoles($companyA);
        $roleService->provisionCompanyRoles($companyB);

        $tenantAdminRole = Role::query()->where('name', PermissionCatalog::TENANT_ADMIN_ROLE)->firstOrFail();
        $roleService->assignTenantRole($tenant1Admin, $tenantAdminRole);
        $roleService->copyUserTeamAssignments($tenant1Admin, $companyA->id, $companyB->id, $tenant1->id);

        $tenant2 = Tenant::create([
            'name' => 'Tenant Two',
            'slug' => 'tenant-two',
            'allow_multiple_companies' => false,
            'is_active' => true,
        ]);
        $tenant2Company = $this->makeCompany($tenant2, 'Company D', 'company-d', true);
        $roleService->provisionCompanyRoles($tenant2Company);

        $empA = Employee::create([
            'tenant_id' => $tenant1->id,
            'company_id' => $companyA->id,
            'employee_code' => 'CA-0001',
            'first_name' => 'Alpha',
            'last_name' => 'Worker',
            'official_email' => 'alpha@companya.test',
            'mobile' => '9000000001',
            'ctc' => 500000,
            'employment_status' => 'active',
            'date_of_joining' => '2026-01-01',
        ]);

        $empB = Employee::create([
            'tenant_id' => $tenant1->id,
            'company_id' => $companyB->id,
            'employee_code' => 'CB-0001',
            'first_name' => 'Beta',
            'last_name' => 'Worker',
            'official_email' => 'beta@companyb.test',
            'mobile' => '9000000002',
            'ctc' => 500000,
            'employment_status' => 'active',
            'date_of_joining' => '2026-01-01',
        ]);

        $empT2 = Employee::create([
            'tenant_id' => $tenant2->id,
            'company_id' => $tenant2Company->id,
            'employee_code' => 'T2-0001',
            'first_name' => 'Foreign',
            'last_name' => 'Worker',
            'official_email' => 'foreign@tenant2.test',
            'mobile' => '9000000003',
            'ctc' => 500000,
            'employment_status' => 'active',
            'date_of_joining' => '2026-01-01',
        ]);

        AttendanceRecord::create([
            'tenant_id' => $tenant1->id,
            'company_id' => $companyA->id,
            'employee_id' => $empA->id,
            'attendance_date' => '2026-12-07',
            'attendance_status' => 'present',
        ]);
        AttendanceRecord::create([
            'tenant_id' => $tenant1->id,
            'company_id' => $companyB->id,
            'employee_id' => $empB->id,
            'attendance_date' => '2026-12-07',
            'attendance_status' => 'present',
        ]);

        DailyStatusReport::create([
            'tenant_id' => $tenant1->id,
            'company_id' => $companyB->id,
            'employee_id' => $empB->id,
            'report_date' => '2026-12-07',
            'overall_summary' => 'Company B confidential work',
            'total_hours' => 8.00,
            'status' => 'submitted',
            'submitted_at' => now(),
        ]);

        // Active company A: sees Alpha Worker only; cannot see Beta Worker or Foreign Worker by URL manipulation
        $this->actingAs($tenant1Admin)
            ->withSession(['active_company_id' => $companyA->id])
            ->get(route('employees.index'))
            ->assertOk()
            ->assertSee('Alpha Worker')
            ->assertDontSee('Beta Worker')
            ->assertDontSee('Foreign Worker');

        $this->get(route('employees.show', $empB))->assertNotFound();
        $this->get(route('employees.show', $empT2))->assertNotFound();

        // Switch active company to Company B: sees Beta Worker, Attendance, and DSR; retains Tenant Admin permissions
        $this->post(route('tenant.companies.switch', $companyB))->assertRedirect(route('dashboard'));

        $this->get(route('employees.index'))
            ->assertOk()
            ->assertSee('Beta Worker')
            ->assertDontSee('Alpha Worker')
            ->assertDontSee('Foreign Worker');

        $this->get(route('employees.show', $empB))->assertOk()->assertSee('Beta Worker');
        $this->get(route('dsr.admin'))->assertOk()->assertSee('Company B confidential work');
        $this->get(route('attendance.dashboard', ['date' => '2026-12-07']))
            ->assertOk()
            ->assertSee('Beta Worker')
            ->assertDontSee('Alpha Worker');

        // Creating Location in Company B populates company_locations.tenant_id accurately
        $this->post(route('attendance.locations.store'), [
            'name' => 'Company B HQ',
            'code' => 'CB-HQ',
            'geofence_radius_meters' => 150,
            'company_ids' => [$companyB->id],
            'is_active' => 1,
        ])->assertRedirect(route('attendance.locations.index'));

        $loc = Location::query()->where('code', 'CB-HQ')->firstOrFail();
        $this->assertDatabaseHas('company_locations', [
            'tenant_id' => $tenant1->id,
            'company_id' => $companyB->id,
            'location_id' => $loc->id,
        ]);
    }

    public function test_super_admin_tenant_management_lists_only_tenants_not_sub_companies(): void
    {
        $tenant = Tenant::create([
            'name' => 'Highbrow Master Tenant',
            'slug' => 'highbrow-master-tenant',
            'allow_multiple_companies' => true,
            'is_active' => true,
        ]);
        $this->makeCompany($tenant, 'Highbrow Master Default', 'highbrow-master-default', true);
        $this->makeCompany($tenant, 'SAPARITO Sub Company', 'saparito-sub-company');
        $this->makeCompany($tenant, 'aRIPL Sub Company', 'aripl-sub-company');

        $superAdmin = User::factory()->create([
            'name' => 'Platform Super Admin',
            'email' => 'platform-admin3@example.test',
            'role' => 'super_admin',
            'company_id' => null,
            'tenant_id' => null,
            'is_active' => true,
        ]);

        $response = $this->actingAs($superAdmin)->get(route('superadmin.index', ['tab' => 'companies']));
        $response->assertOk();
        $response->assertSee('Highbrow Master Tenant');
        $response->assertSee('Highbrow Master Default');
        $response->assertSee('3 Companies');
        $response->assertDontSee('SAPARITO Sub Company');
        $response->assertDontSee('aRIPL Sub Company');
    }

    public function test_multi_company_tenant_admin_defaults_to_consolidated_mode_and_supports_filtering_and_switching(): void
    {
        $roleService = app(RolePermissionService::class);
        $roleService->syncPermissionsCatalog();

        [$tenant1, $companyA, $companyB, $tenant1Admin] = $this->makeTenantSetup(true);
        $roleService->provisionCompanyRoles($companyA);
        $roleService->provisionCompanyRoles($companyB);

        $tenantAdminRole = Role::query()->where('name', PermissionCatalog::TENANT_ADMIN_ROLE)->firstOrFail();
        $roleService->assignTenantRole($tenant1Admin, $tenantAdminRole);
        $roleService->copyUserTeamAssignments($tenant1Admin, $companyA->id, $companyB->id, $tenant1->id);

        $tenant2 = Tenant::create([
            'name' => 'Other Isolated Tenant',
            'slug' => 'other-isolated-tenant',
            'allow_multiple_companies' => true,
            'is_active' => true,
        ]);
        $tenant2Company = $this->makeCompany($tenant2, 'Tenant Two Corp', 'tenant-two-corp', true);
        $roleService->provisionCompanyRoles($tenant2Company);

        $candidateA = $this->makeCandidate($companyA, 'Consolidated Alpha');
        $candidateB = $this->makeCandidate($companyB, 'Consolidated Beta');
        $candidateT2 = $this->makeCandidate($tenant2Company, 'Foreign Candidate');

        $empA = Employee::create([
            'tenant_id' => $tenant1->id,
            'company_id' => $companyA->id,
            'employee_code' => 'CA-1001',
            'first_name' => 'Rohan',
            'last_name' => 'Alpha',
            'official_email' => 'rohan.alpha@example.test',
            'mobile' => '9111111101',
            'ctc' => 600000,
            'employment_status' => 'active',
            'date_of_joining' => '2026-01-05',
        ]);
        $empB = Employee::create([
            'tenant_id' => $tenant1->id,
            'company_id' => $companyB->id,
            'employee_code' => 'CB-1001',
            'first_name' => 'Meera',
            'last_name' => 'Beta',
            'official_email' => 'meera.beta@example.test',
            'mobile' => '9111111102',
            'ctc' => 600000,
            'employment_status' => 'active',
            'date_of_joining' => '2026-01-05',
        ]);
        $empT2 = Employee::create([
            'tenant_id' => $tenant2->id,
            'company_id' => $tenant2Company->id,
            'employee_code' => 'T2-1001',
            'first_name' => 'Foreign',
            'last_name' => 'User',
            'official_email' => 'foreign.user@example.test',
            'mobile' => '9111111103',
            'ctc' => 600000,
            'employment_status' => 'active',
            'date_of_joining' => '2026-01-05',
        ]);

        AttendanceRecord::create([
            'tenant_id' => $tenant1->id,
            'company_id' => $companyA->id,
            'employee_id' => $empA->id,
            'attendance_date' => '2026-12-08',
            'attendance_status' => 'present',
        ]);
        AttendanceRecord::create([
            'tenant_id' => $tenant1->id,
            'company_id' => $companyB->id,
            'employee_id' => $empB->id,
            'attendance_date' => '2026-12-08',
            'attendance_status' => 'present',
        ]);

        DailyStatusReport::create([
            'tenant_id' => $tenant1->id,
            'company_id' => $companyA->id,
            'employee_id' => $empA->id,
            'report_date' => '2026-12-08',
            'overall_summary' => 'Alpha DSR Work',
            'total_hours' => 8.00,
            'status' => 'submitted',
            'submitted_at' => now(),
        ]);
        DailyStatusReport::create([
            'tenant_id' => $tenant1->id,
            'company_id' => $companyB->id,
            'employee_id' => $empB->id,
            'report_date' => '2026-12-08',
            'overall_summary' => 'Beta DSR Work',
            'total_hours' => 7.50,
            'status' => 'submitted',
            'submitted_at' => now(),
        ]);

        // Fresh login defaults to consolidated mode ("All Companies") without breaking tenant isolation
        $dashboardResponse = $this->actingAs($tenant1Admin)->get(route('dashboard'));
        $dashboardResponse->assertOk()
            ->assertSee('All Companies')
            ->assertSee($candidateA->first_name)
            ->assertSee($candidateB->first_name)
            ->assertDontSee($candidateT2->first_name);
        $this->assertSame('all', session('active_company_id'));

        // Onboarding shows all companies in consolidated mode, and filters cleanly by company_id
        $this->actingAs($tenant1Admin)->get(route('onboarding.index'))
            ->assertOk()
            ->assertSee($candidateA->first_name)
            ->assertSee($candidateB->first_name)
            ->assertDontSee($candidateT2->first_name);

        $this->actingAs($tenant1Admin)->get(route('onboarding.index', ['company_id' => $companyB->id]))
            ->assertOk()
            ->assertSee($candidateB->first_name)
            ->assertDontSee($candidateA->first_name);

        // Employees list shows all active companies by default and narrows with company_id filter
        $this->actingAs($tenant1Admin)->get(route('employees.index'))
            ->assertOk()
            ->assertSee('Rohan Alpha')
            ->assertSee('Meera Beta')
            ->assertDontSee('Foreign User');

        $this->actingAs($tenant1Admin)->get(route('employees.index', ['company_id' => $companyA->id]))
            ->assertOk()
            ->assertSee('Rohan Alpha')
            ->assertDontSee('Meera Beta');

        // Attendance & DSR consolidate both companies in the same tenant
        $this->actingAs($tenant1Admin)->get(route('attendance.dashboard', ['date' => '2026-12-08']))
            ->assertOk()
            ->assertSee('Rohan Alpha')
            ->assertSee('Meera Beta')
            ->assertDontSee('Foreign User');

        $this->actingAs($tenant1Admin)->get(route('dsr.admin', ['date' => '2026-12-08']))
            ->assertOk()
            ->assertSee('Rohan Alpha')
            ->assertSee('Meera Beta')
            ->assertDontSee('Foreign User');

        // Switching to Company A focuses on Company A, Company Management still shows true counts, and switch_all restores All Companies
        $this->actingAs($tenant1Admin)
            ->post(route('tenant.companies.switch', $companyA))
            ->assertRedirect(route('dashboard'));
        $this->assertSame((int) $companyA->id, (int) session('active_company_id'));

        $this->actingAs($tenant1Admin)->get(route('employees.index'))
            ->assertOk()
            ->assertSee('Rohan Alpha')
            ->assertDontSee('Meera Beta');

        $this->actingAs($tenant1Admin)->get(route('tenant.companies.index'))
            ->assertOk()
            ->assertSee($companyA->name)
            ->assertSee($companyB->name)
            ->assertViewHas('companies', function ($companies) use ($companyA, $companyB): bool {
                $first = $companies->firstWhere('id', $companyA->id);
                $second = $companies->firstWhere('id', $companyB->id);

                return $first && $second && (int) $first->employees_count === 1 && (int) $second->employees_count === 1;
            });

        $this->actingAs($tenant1Admin)
            ->post(route('tenant.companies.switch_all'))
            ->assertRedirect(route('dashboard'));
        $this->assertSame('all', session('active_company_id'));

        $this->actingAs($tenant1Admin)->get(route('employees.index'))
            ->assertOk()
            ->assertSee('Rohan Alpha')
            ->assertSee('Meera Beta');
    }

    public function test_single_company_user_remains_restricted_to_assigned_company_in_multi_company_tenant(): void
    {
        $roleService = app(RolePermissionService::class);
        $roleService->syncPermissionsCatalog();

        [$tenant1, $companyA, $companyB] = $this->makeTenantSetup(true);
        $roleService->provisionCompanyRoles($companyA);
        $roleService->provisionCompanyRoles($companyB);

        $shopManagerRole = Role::query()->where('name', PermissionCatalog::SHOP_MANAGER_ROLE)->firstOrFail();
        $singleCompanyUser = User::factory()->create([
            'name' => 'Company A Shop Manager',
            'email' => 'companya-shop@example.test',
            'role' => 'shop_manager',
            'company_id' => $companyA->id,
            'tenant_id' => $tenant1->id,
            'is_tenant_admin' => false,
            'is_active' => true,
        ]);
        app(PermissionRegistrar::class)->setPermissionsTeamId($companyA->id);
        $singleCompanyUser->assignRole($shopManagerRole);

        Employee::create([
            'tenant_id' => $tenant1->id,
            'company_id' => $companyA->id,
            'employee_code' => 'SC-A1',
            'first_name' => 'Assigned',
            'last_name' => 'Staff',
            'official_email' => 'assigned@companya.test',
            'mobile' => '9222222201',
            'ctc' => 450000,
            'employment_status' => 'active',
            'date_of_joining' => '2026-01-05',
        ]);
        Employee::create([
            'tenant_id' => $tenant1->id,
            'company_id' => $companyB->id,
            'employee_code' => 'SC-B1',
            'first_name' => 'Restricted',
            'last_name' => 'OtherCo',
            'official_email' => 'restricted@companyb.test',
            'mobile' => '9222222202',
            'ctc' => 450000,
            'employment_status' => 'active',
            'date_of_joining' => '2026-01-05',
        ]);

        $response = $this->actingAs($singleCompanyUser)->get(route('employees.index', ['company_id' => $companyB->id]));
        $response->assertOk()
            ->assertSee('Assigned Staff')
            ->assertDontSee('Restricted OtherCo');
        $this->assertSame((int) $companyA->id, (int) session('active_company_id'));
    }

    public function test_hr_manager_accesses_all_companies_and_consolidated_data_across_tenant_like_admin(): void
    {
        $roleService = app(RolePermissionService::class);
        $roleService->syncPermissionsCatalog();

        [$tenant1, $companyA, $companyB] = $this->makeTenantSetup(true);
        $roleService->provisionCompanyRoles($companyA);
        $roleService->provisionCompanyRoles($companyB);

        $hrManagerRole = Role::query()->where('name', PermissionCatalog::HR_MANAGER_ROLE)->firstOrFail();
        $hrManager = User::factory()->create([
            'name' => 'HR Manager User',
            'email' => 'hr-multi@example.test',
            'role' => 'hr_manager',
            'company_id' => $companyA->id,
            'tenant_id' => $tenant1->id,
            'is_tenant_admin' => false,
            'is_active' => true,
        ]);
        // Only assigned on home company to verify fallback works seamlessly across all active companies
        app(PermissionRegistrar::class)->setPermissionsTeamId($companyA->id);
        $hrManager->assignRole($hrManagerRole);

        $tenant2 = Tenant::create([
            'name' => 'External Tenant HR Test',
            'slug' => 'external-tenant-hr-test',
            'allow_multiple_companies' => true,
            'is_active' => true,
        ]);
        $tenant2Company = $this->makeCompany($tenant2, 'Foreign Corp', 'foreign-corp', true);

        $candA = $this->makeCandidate($companyA, 'HR Cand Alpha');
        $candB = $this->makeCandidate($companyB, 'HR Cand Beta');
        $candT2 = $this->makeCandidate($tenant2Company, 'Foreign Cand');

        $empA = Employee::create([
            'tenant_id' => $tenant1->id,
            'company_id' => $companyA->id,
            'employee_code' => 'HR-A1',
            'first_name' => 'Vikram',
            'last_name' => 'CompanyOne',
            'official_email' => 'vikram.hr@companya.test',
            'mobile' => '9333333301',
            'ctc' => 550000,
            'employment_status' => 'active',
            'date_of_joining' => '2026-01-05',
        ]);
        $empB = Employee::create([
            'tenant_id' => $tenant1->id,
            'company_id' => $companyB->id,
            'employee_code' => 'HR-B1',
            'first_name' => 'Neha',
            'last_name' => 'CompanyTwo',
            'official_email' => 'neha.hr@companyb.test',
            'mobile' => '9333333302',
            'ctc' => 550000,
            'employment_status' => 'active',
            'date_of_joining' => '2026-01-05',
        ]);
        Employee::create([
            'tenant_id' => $tenant2->id,
            'company_id' => $tenant2Company->id,
            'employee_code' => 'HR-T2',
            'first_name' => 'Outsider',
            'last_name' => 'TenantTwo',
            'official_email' => 'outsider@tenanttwo.test',
            'mobile' => '9333333303',
            'ctc' => 550000,
            'employment_status' => 'active',
            'date_of_joining' => '2026-01-05',
        ]);

        AttendanceRecord::create([
            'tenant_id' => $tenant1->id,
            'company_id' => $companyA->id,
            'employee_id' => $empA->id,
            'attendance_date' => '2026-12-08',
            'attendance_status' => 'present',
        ]);
        AttendanceRecord::create([
            'tenant_id' => $tenant1->id,
            'company_id' => $companyB->id,
            'employee_id' => $empB->id,
            'attendance_date' => '2026-12-08',
            'attendance_status' => 'present',
        ]);

        DailyStatusReport::create([
            'tenant_id' => $tenant1->id,
            'company_id' => $companyB->id,
            'employee_id' => $empB->id,
            'report_date' => '2026-12-08',
            'overall_summary' => 'HR Visible Beta DSR',
            'total_hours' => 8.0,
            'status' => 'submitted',
            'submitted_at' => now(),
        ]);

        $this->actingAs($hrManager)->get(route('dashboard'))
            ->assertOk()
            ->assertSee('All Companies')
            ->assertSee($candA->first_name)
            ->assertSee($candB->first_name)
            ->assertDontSee($candT2->first_name);
        $this->assertSame('all', session('active_company_id'));

        $this->actingAs($hrManager)->get(route('employees.index'))
            ->assertOk()
            ->assertSee('Vikram CompanyOne')
            ->assertSee('Neha CompanyTwo')
            ->assertDontSee('Outsider TenantTwo');

        $this->actingAs($hrManager)->get(route('employees.index', ['company_id' => $companyB->id]))
            ->assertOk()
            ->assertSee('Neha CompanyTwo')
            ->assertDontSee('Vikram CompanyOne');

        $this->actingAs($hrManager)->get(route('onboarding.index'))
            ->assertOk()
            ->assertSee($candA->first_name)
            ->assertSee($candB->first_name)
            ->assertDontSee($candT2->first_name);

        $this->actingAs($hrManager)->get(route('attendance.dashboard', ['date' => '2026-12-08']))
            ->assertOk()
            ->assertSee('Vikram CompanyOne')
            ->assertSee('Neha CompanyTwo');

        $this->actingAs($hrManager)->get(route('dsr.admin', ['date' => '2026-12-08']))
            ->assertOk()
            ->assertSee('Neha CompanyTwo');

        // HR Manager can switch to Company B and keep access/permissions, then return to All Companies
        $this->actingAs($hrManager)->post(route('tenant.companies.switch', $companyB))
            ->assertRedirect(route('dashboard'));
        $this->assertSame((int) $companyB->id, (int) session('active_company_id'));

        $this->actingAs($hrManager)->get(route('employees.index'))
            ->assertOk()
            ->assertSee('Neha CompanyTwo')
            ->assertDontSee('Vikram CompanyOne');

        $this->actingAs($hrManager)->post(route('tenant.companies.switch_all'))
            ->assertRedirect(route('dashboard'));
        $this->assertSame('all', session('active_company_id'));

        // Tenant company entity creation/management stays restricted to Tenant Admin
        $this->actingAs($hrManager)->get(route('tenant.companies.index'))->assertForbidden();
    }

    public function test_employees_index_handles_email_collision_and_undecryptable_candidate_fields_safely(): void
    {
        $roleService = app(RolePermissionService::class);
        $roleService->syncPermissionsCatalog();

        [$tenant1, $companyA, $companyB, $tenantAdmin] = $this->makeTenantSetup(true);
        $roleService->provisionCompanyRoles($companyA);
        $roleService->provisionCompanyRoles($companyB);

        $tenantAdminRole = Role::query()->where('name', PermissionCatalog::TENANT_ADMIN_ROLE)->firstOrFail();
        $roleService->assignTenantRole($tenantAdmin, $tenantAdminRole);

        // Pre-existing User colliding with candidate's derived official_email (priya.verma@highbrowhr.com)
        User::factory()->create([
            'name' => 'Existing Priya',
            'email' => 'priya.verma@highbrowhr.com',
            'company_id' => $companyA->id,
            'tenant_id' => $tenant1->id,
            'employee_code' => 'HT-0001',
            'role' => 'employee',
            'is_active' => true,
        ]);

        $candidate = Candidate::create([
            'tenant_id' => $tenant1->id,
            'company_id' => $companyA->id,
            'first_name' => 'Priya',
            'last_name' => 'Verma',
            'email' => 'priya.personal@example.test',
            'mobile' => '9876543210',
            'current_stage' => 'approved',
            'onboarding_status' => 'approved',
        ]);

        // Simulate undecryptable ciphertext left over from another APP_KEY
        DB::table('candidates')
            ->where('id', $candidate->id)
            ->update([
                'pan_number' => 'not-valid-ciphertext',
                'aadhaar_number' => 'not-valid-ciphertext',
            ]);

        $response = $this->actingAs($tenantAdmin)->get(route('employees.index'));
        $response->assertOk()->assertSee('Priya Verma');

        $employee = Employee::query()->where('candidate_id', $candidate->id)->firstOrFail();
        $this->assertNotSame('priya.verma@highbrowhr.com', $employee->official_email);
        $this->assertNotSame('HT-0001', $employee->employee_code);
        $this->assertSame((int) $tenant1->id, (int) $employee->user?->tenant_id);
    }
}
