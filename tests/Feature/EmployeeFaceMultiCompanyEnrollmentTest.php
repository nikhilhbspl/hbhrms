<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Department;
use App\Models\Employee;
use App\Models\EmployeeFaceProfile;
use App\Models\Role;
use App\Models\Tenant;
use App\Models\User;
use App\Services\RolePermissionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class EmployeeFaceMultiCompanyEnrollmentTest extends TestCase
{
    use RefreshDatabase;

    private Tenant $tenantOne;

    private Tenant $tenantTwo;

    private Company $companyOneA;

    private Company $companyOneB;

    private Company $companyTwoA;

    private User $adminUser;

    private User $hrManagerUser;

    private User $restrictedUser;

    private User $plainEmployeeUser;

    private Employee $employeeOneA;

    private Employee $employeeOneB;

    private Employee $employeeTwoA;

    private string $webcamJpegBase64;

    private string $portraitPngBase64;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        config(['face_verification.simulation_mode' => true]);

        $this->webcamJpegBase64 = 'data:image/jpeg;base64,'.base64_encode('live_webcam_face_capture_sample_1234567890');
        $this->portraitPngBase64 = 'data:image/png;base64,'.base64_encode('uploaded_portrait_photo_sample_1234567890');

        $roleService = app(RolePermissionService::class);
        $roleService->syncPermissionsCatalog();

        // Tenant 1 with two companies
        $this->tenantOne = Tenant::create([
            'name' => 'Highbrow Group',
            'slug' => 'highbrow-group-'.Str::lower(Str::random(6)),
            'allow_multiple_companies' => true,
            'is_active' => true,
        ]);

        $this->companyOneA = Company::create([
            'tenant_id' => $this->tenantOne->id,
            'name' => 'Highbrow Technologies',
            'slug' => 'highbrow-tech-'.Str::lower(Str::random(6)),
            'subdomain' => 'hb-tech-'.Str::lower(Str::random(6)),
            'official_email' => 'admin@hbtech.test',
            'is_default' => true,
            'is_active' => true,
        ]);

        $this->companyOneB = Company::create([
            'tenant_id' => $this->tenantOne->id,
            'name' => 'SAPARITO HOSPITALITY SERVICES',
            'slug' => 'saparito-hosp-'.Str::lower(Str::random(6)),
            'subdomain' => 'saparito-'.Str::lower(Str::random(6)),
            'official_email' => 'hr@saparito.test',
            'is_default' => false,
            'is_active' => true,
        ]);

        // Tenant 2 (isolated)
        $this->tenantTwo = Tenant::create([
            'name' => 'External Corp Group',
            'slug' => 'ext-group-'.Str::lower(Str::random(6)),
            'allow_multiple_companies' => false,
            'is_active' => true,
        ]);

        $this->companyTwoA = Company::create([
            'tenant_id' => $this->tenantTwo->id,
            'name' => 'External Org Pvt Ltd',
            'slug' => 'ext-org-'.Str::lower(Str::random(6)),
            'subdomain' => 'ext-org-'.Str::lower(Str::random(6)),
            'official_email' => 'admin@extorg.test',
            'is_default' => true,
            'is_active' => true,
        ]);

        setPermissionsTeamId($this->companyOneA->id);
        $roleService->provisionCompanyRoles($this->companyOneA);
        setPermissionsTeamId($this->companyOneB->id);
        $roleService->provisionCompanyRoles($this->companyOneB);
        setPermissionsTeamId($this->companyTwoA->id);
        $roleService->provisionCompanyRoles($this->companyTwoA);

        setPermissionsTeamId($this->companyOneA->id);

        $deptA = Department::create([
            'company_id' => $this->companyOneA->id,
            'name' => 'Engineering',
            'code' => 'ENG',
            'is_active' => true,
        ]);
        $deptB = Department::create([
            'company_id' => $this->companyOneB->id,
            'name' => 'Hospitality',
            'code' => 'HSP',
            'is_active' => true,
        ]);
        $deptTwo = Department::create([
            'company_id' => $this->companyTwoA->id,
            'name' => 'Sales',
            'code' => 'SLS',
            'is_active' => true,
        ]);

        $this->adminUser = User::create([
            'tenant_id' => $this->tenantOne->id,
            'company_id' => $this->companyOneA->id,
            'name' => 'Anand K',
            'email' => 'anand.'.Str::random(5).'@hbtech.test',
            'password' => Hash::make('Password@123'),
            'role' => 'company_admin',
            'is_tenant_admin' => true,
            'must_change_password' => false,
            'is_active' => true,
        ]);
        $this->adminUser->assignRole('Tenant Admin');

        $this->hrManagerUser = User::create([
            'tenant_id' => $this->tenantOne->id,
            'company_id' => $this->companyOneA->id,
            'name' => 'Jaya Jaiswal',
            'email' => 'jaya.'.Str::random(5).'@hbtech.test',
            'password' => Hash::make('Password@123'),
            'role' => 'hr_manager',
            'is_tenant_admin' => false,
            'must_change_password' => false,
            'is_active' => true,
        ]);
        $this->hrManagerUser->assignRole('HR Manager');

        $shopManagerRole = Role::forCompany($this->companyOneA->id)
            ->where('name', 'Shop Manager')
            ->firstOrFail();

        $this->restrictedUser = User::create([
            'tenant_id' => $this->tenantOne->id,
            'company_id' => $this->companyOneA->id,
            'name' => 'Company A Coordinator',
            'email' => 'coord.'.Str::random(5).'@hbtech.test',
            'password' => Hash::make('Password@123'),
            'role' => 'shop_manager',
            'is_tenant_admin' => false,
            'must_change_password' => false,
            'is_active' => true,
        ]);
        $this->restrictedUser->assignRole($shopManagerRole);
        $this->restrictedUser->givePermissionTo(['employees.view', 'employees.edit']);

        $this->plainEmployeeUser = User::create([
            'tenant_id' => $this->tenantOne->id,
            'company_id' => $this->companyOneA->id,
            'name' => 'Regular Employee',
            'email' => 'emp.'.Str::random(5).'@hbtech.test',
            'password' => Hash::make('Password@123'),
            'role' => 'employee',
            'is_tenant_admin' => false,
            'must_change_password' => false,
            'is_active' => true,
        ]);
        $this->plainEmployeeUser->assignRole('Employee');

        $this->employeeOneA = $this->makeEmployee($this->companyOneA, $deptA, 'HT-0001', 'Sujit', 'Ghule');
        $this->employeeOneB = $this->makeEmployee($this->companyOneB, $deptB, 'SHS-0035', 'Vidya', 'Gaikwad');
        $this->employeeTwoA = $this->makeEmployee($this->companyTwoA, $deptTwo, 'EXT-0001', 'Other', 'TenantEmp');
    }

    public function test_hr_manager_can_enroll_and_update_face_across_all_companies_in_own_tenant(): void
    {
        // 1. Enroll employee in home company via Live Webcam payload
        $this->actingAs($this->hrManagerUser)
            ->postJson(route('employees.face.register', $this->employeeOneA), [
                'image_base64' => $this->webcamJpegBase64,
            ])
            ->assertOk()
            ->assertJson(['success' => true]);

        $this->assertDatabaseHas('employee_face_profiles', [
            'company_id' => $this->companyOneA->id,
            'employee_id' => $this->employeeOneA->id,
            'is_active' => true,
            'registered_by' => $this->hrManagerUser->id,
        ]);

        // 2. Enroll employee in SECOND company under same tenant (even when active company is Company A!)
        $this->actingAs($this->hrManagerUser)
            ->withSession(['active_company_id' => $this->companyOneA->id])
            ->postJson(route('employees.face.register', $this->employeeOneB), [
                'image_base64' => $this->webcamJpegBase64,
            ])
            ->assertOk()
            ->assertJson(['success' => true]);

        // 3. Re-enroll / update Company B employee via Upload Portrait Photo
        $this->actingAs($this->hrManagerUser)
            ->withSession(['active_company_id' => $this->companyOneA->id])
            ->postJson(route('employees.face.register', $this->employeeOneB), [
                'image_base64' => $this->portraitPngBase64,
            ])
            ->assertOk()
            ->assertJson(['success' => true]);

        $activeProfiles = EmployeeFaceProfile::withoutGlobalScopes()
            ->where('employee_id', $this->employeeOneB->id)
            ->where('is_active', true)
            ->get();
        $this->assertCount(1, $activeProfiles);
        $this->assertSame($this->companyOneB->id, (int) $activeProfiles->first()->company_id);

        // Previous profile was marked inactive cleanly
        $this->assertSame(
            1,
            EmployeeFaceProfile::withoutGlobalScopes()
                ->where('employee_id', $this->employeeOneB->id)
                ->where('is_active', false)
                ->count()
        );

        // 4. Photo preview and history endpoints succeed across companies for HR Manager
        $this->actingAs($this->hrManagerUser)
            ->withSession(['active_company_id' => $this->companyOneA->id])
            ->get(route('employees.face.photo', $this->employeeOneB))
            ->assertOk();

        $this->actingAs($this->hrManagerUser)
            ->withSession(['active_company_id' => $this->companyOneA->id])
            ->getJson(route('employees.face.history', $this->employeeOneB))
            ->assertOk()
            ->assertJson([
                'success' => true,
                'is_registered' => true,
            ]);
    }

    public function test_admin_can_enroll_and_deactivate_face_across_all_companies_in_own_tenant(): void
    {
        $this->actingAs($this->adminUser)
            ->withSession(['active_company_id' => $this->companyOneA->id])
            ->postJson(route('employees.face.register', $this->employeeOneB), [
                'image_base64' => $this->portraitPngBase64,
            ])
            ->assertOk()
            ->assertJson(['success' => true]);

        $this->actingAs($this->adminUser)
            ->withSession(['active_company_id' => $this->companyOneA->id])
            ->postJson(route('employees.face.deactivate', $this->employeeOneB), [
                'reason' => 'Re-enrolling clearer photo for biometric verification',
            ])
            ->assertOk()
            ->assertJson(['success' => true]);

        $this->assertDatabaseHas('employee_face_profiles', [
            'company_id' => $this->companyOneB->id,
            'employee_id' => $this->employeeOneB->id,
            'is_active' => false,
            'deactivation_reason' => 'Re-enrolling clearer photo for biometric verification',
        ]);
    }

    public function test_cross_tenant_face_enrollment_is_strictly_blocked_for_admin_and_hr_manager(): void
    {
        foreach ([$this->adminUser, $this->hrManagerUser] as $actor) {
            $this->actingAs($actor)
                ->postJson(route('employees.face.register', $this->employeeTwoA), [
                    'image_base64' => $this->webcamJpegBase64,
                ])
                ->assertStatus(403)
                ->assertJson([
                    'success' => false,
                    'message' => 'Unauthorized action for this company employee.',
                ]);

            $this->actingAs($actor)
                ->postJson(route('employees.face.deactivate', $this->employeeTwoA), [
                    'reason' => 'Attempted cross tenant deactivation',
                ])
                ->assertStatus(403);

            $this->actingAs($actor)
                ->getJson(route('employees.face.history', $this->employeeTwoA))
                ->assertStatus(403);

            $this->actingAs($actor)
                ->get(route('employees.face.photo', $this->employeeTwoA))
                ->assertStatus(403);
        }

        $this->assertSame(
            0,
            EmployeeFaceProfile::withoutGlobalScopes()
                ->where('employee_id', $this->employeeTwoA->id)
                ->count()
        );
    }

    public function test_non_tenant_wide_roles_keep_existing_company_and_permission_restrictions(): void
    {
        // Plain Employee lacks employees.edit -> blocked by permission middleware
        $this->actingAs($this->plainEmployeeUser)
            ->postJson(route('employees.face.register', $this->employeeOneA), [
                'image_base64' => $this->webcamJpegBase64,
            ])
            ->assertForbidden();

        // Single-company coordinator with employees.edit can enroll Company A, NOT Company B
        $this->actingAs($this->restrictedUser)
            ->withSession(['active_company_id' => $this->companyOneA->id])
            ->postJson(route('employees.face.register', $this->employeeOneA), [
                'image_base64' => $this->webcamJpegBase64,
            ])
            ->assertOk()
            ->assertJson(['success' => true]);

        $this->actingAs($this->restrictedUser)
            ->withSession(['active_company_id' => $this->companyOneA->id])
            ->postJson(route('employees.face.register', $this->employeeOneB), [
                'image_base64' => $this->webcamJpegBase64,
            ])
            ->assertStatus(403);
    }

    private function makeEmployee(Company $company, Department $department, string $code, string $first, string $last): Employee
    {
        return Employee::withoutGlobalScopes()->create([
            'company_id' => $company->id,
            'department_id' => $department->id,
            'employee_code' => $code,
            'first_name' => $first,
            'last_name' => $last,
            'official_email' => strtolower("{$code}@example.test"),
            'mobile' => '98'.rand(10000000, 99999999),
            'ctc' => 500000,
            'employment_status' => 'active',
            'date_of_joining' => '2026-01-01',
        ]);
    }
}
