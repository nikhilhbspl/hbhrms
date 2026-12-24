<?php

namespace Tests\Feature;

use App\Models\Candidate;
use App\Models\Company;
use App\Models\Department;
use App\Models\Employee;
use App\Models\Role;
use App\Models\Tenant;
use App\Models\User;
use App\Services\RolePermissionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class DefaultPortalPasswordAndFirstLoginTest extends TestCase
{
    use RefreshDatabase;

    private Tenant $tenant;

    private Company $company;

    private Department $department;

    private Role $employeeRole;

    private User $adminUser;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $roleService = app(RolePermissionService::class);
        $roleService->syncPermissionsCatalog();

        $this->tenant = Tenant::create([
            'name' => 'Default Creds Tenant',
            'slug' => 'default-creds-tenant-'.Str::lower(Str::random(6)),
            'allow_multiple_companies' => false,
            'is_active' => true,
        ]);

        $this->company = Company::create([
            'tenant_id' => $this->tenant->id,
            'name' => 'Highbrow Portal Test',
            'slug' => 'highbrow-portal-test-'.Str::lower(Str::random(6)),
            'subdomain' => 'portal-'.Str::lower(Str::random(6)),
            'official_email' => 'admin-portal@example.com',
            'is_default' => true,
            'is_active' => true,
        ]);

        setPermissionsTeamId($this->company->id);
        $roleService->provisionCompanyRoles($this->company);

        $this->department = Department::create([
            'company_id' => $this->company->id,
            'name' => 'Engineering',
            'code' => 'ENG',
            'is_active' => true,
        ]);

        $this->employeeRole = Role::forCompany($this->company->id)
            ->where('name', 'Employee')
            ->firstOrFail();

        $this->adminUser = User::create([
            'tenant_id' => $this->tenant->id,
            'company_id' => $this->company->id,
            'name' => 'Admin User',
            'email' => 'admin.'.Str::random(5).'@portaltest.com',
            'password' => Hash::make('AdminPass@123'),
            'role' => 'company_admin',
            'is_tenant_admin' => true,
            'must_change_password' => false,
            'is_active' => true,
        ]);
        $this->adminUser->assignRole('Tenant Admin');
    }

    public function test_creating_user_in_user_management_auto_assigns_default_password_and_prompts_change(): void
    {
        $this->actingAs($this->adminUser)
            ->get(route('users.create'))
            ->assertOk()
            ->assertSee('Password@123');

        $response = $this->actingAs($this->adminUser)
            ->post(route('users.store'), [
                'name' => 'Ankush Singh',
                'email' => 'ankush.user@example.com',
                'phone' => '9876543210',
                'role_id' => $this->employeeRole->id,
                'department_id' => $this->department->id,
                'is_active' => '1',
            ]);

        $response->assertRedirect(route('users.index'));
        $response->assertSessionHas('success', function (string $msg): bool {
            return str_contains($msg, 'Login credentials generated')
                && str_contains($msg, 'Password@123');
        });

        $created = User::withoutGlobalScopes()->where('email', 'ankush.user@example.com')->firstOrFail();
        $this->assertNotSame('Password@123', $created->getRawOriginal('password'));
        $this->assertTrue(Hash::check('Password@123', $created->password));
        $this->assertTrue((bool) $created->must_change_password);
    }

    public function test_creating_employee_in_employee_management_provisions_portal_login_with_default_password(): void
    {
        $response = $this->actingAs($this->adminUser)
            ->post(route('employees.store'), [
                'company_id' => $this->company->id,
                'first_name' => 'Sneha',
                'last_name' => 'Kulkarni',
                'gender' => 'Female',
                'date_of_birth' => '1995-07-12',
                'official_email' => 'sneha.kulkarni@example.com',
                'personal_email' => 'sneha.personal@example.com',
                'mobile' => '9876501234',
                'current_address' => 'Baner, Pune',
                'permanent_address' => 'Baner, Pune',
                'highest_education' => 'Graduate',
                'department_id' => $this->department->id,
                'role_id' => $this->employeeRole->id,
                'date_of_joining' => '2026-12-01',
                'ctc' => 600000,
                'employment_status' => 'active',
                'aadhaar_number' => '123456789012',
                'passport_photo' => UploadedFile::fake()->create('photo.jpg', 100, 'image/jpeg'),
                'digital_signature' => UploadedFile::fake()->create('sig.png', 100, 'image/png'),
                'aadhaar_card' => UploadedFile::fake()->create('aadhaar.pdf', 100, 'application/pdf'),
            ]);

        $response->assertRedirect(route('employees.index', ['company_id' => $this->company->id]));
        $response->assertSessionHas('success', function (string $msg): bool {
            return str_contains($msg, 'login credentials generated')
                && str_contains($msg, 'Password@123');
        });

        $employee = Employee::withoutGlobalScopes()->where('official_email', 'sneha.kulkarni@example.com')->firstOrFail();
        $user = User::withoutGlobalScopes()->findOrFail($employee->user_id);

        $this->assertSame($this->tenant->id, (int) $user->tenant_id);
        $this->assertSame($employee->employee_code, $user->employee_code);
        $this->assertTrue(Hash::check('Password@123', $user->password));
        $this->assertTrue((bool) $user->must_change_password);
    }

    public function test_onboarding_approval_and_conversion_assign_default_password_and_confirm_credentials(): void
    {
        $candidate = Candidate::withoutGlobalScopes()->create([
            'company_id' => $this->company->id,
            'first_name' => 'Vikram',
            'last_name' => 'Joshi',
            'email' => 'vikram.candidate@example.com',
            'mobile' => '9812345678',
            'department_id' => $this->department->id,
            'role_id' => $this->employeeRole->id,
            'designation' => 'Employee',
            'onboarding_status' => 'submitted',
            'current_stage' => 'documents_under_verification',
            'form_locked' => true,
        ]);

        $approveResponse = $this->actingAs($this->adminUser)
            ->post(route('onboarding.approve', $candidate), [
                'remarks' => 'Verified all details',
            ]);

        $approveResponse->assertRedirect();
        $approveResponse->assertSessionHas('success', function (string $msg): bool {
            return str_contains(strtolower($msg), 'login credentials generated')
                && str_contains($msg, 'Password@123');
        });

        $employee = Employee::withoutGlobalScopes()->where('candidate_id', $candidate->id)->firstOrFail();
        $user = User::withoutGlobalScopes()->findOrFail($employee->user_id);

        $this->assertTrue(Hash::check('Password@123', $user->password));
        $this->assertTrue((bool) $user->must_change_password);
    }

    public function test_user_can_log_in_by_email_or_employee_id_and_must_change_default_password_on_first_login(): void
    {
        $user = User::create([
            'tenant_id' => $this->tenant->id,
            'company_id' => $this->company->id,
            'department_id' => $this->department->id,
            'employee_code' => 'SHS-0099',
            'name' => 'Portal Tester',
            'email' => 'portal.tester@example.com',
            'password' => Hash::make(User::DEFAULT_PORTAL_PASSWORD),
            'must_change_password' => true,
            'role' => 'employee',
            'is_active' => true,
        ]);
        $user->assignRole('Employee');

        Employee::withoutGlobalScopes()->create([
            'company_id' => $this->company->id,
            'user_id' => $user->id,
            'department_id' => $this->department->id,
            'employee_code' => 'SHS-0099',
            'first_name' => 'Portal',
            'last_name' => 'Tester',
            'official_email' => 'portal.tester@example.com',
            'mobile' => '9876509999',
            'ctc' => 400000,
            'employment_status' => 'active',
            'date_of_joining' => '2026-12-01',
        ]);

        // 1. Wrong password is rejected
        $this->post(route('login.post'), [
            'email' => 'SHS-0099',
            'password' => 'WrongPass123',
        ])->assertSessionHasErrors('email');
        $this->assertGuest();

        // 2. Login with Employee Email + Default Password redirects to forced password change
        $emailLogin = $this->post(route('login.post'), [
            'email' => 'portal.tester@example.com',
            'password' => 'Password@123',
        ]);
        $emailLogin->assertRedirect(route('password.force.show'));
        $this->assertAuthenticatedAs($user);

        // Accessing dashboard before changing password redirects back to force password change
        $this->get(route('dashboard'))->assertRedirect(route('password.force.show'));

        // Log out and test logging in via Employee ID (case-insensitive)
        $this->post(route('logout'));
        $this->assertGuest();

        $codeLogin = $this->post(route('login.post'), [
            'email' => 'shs-0099',
            'password' => 'Password@123',
        ]);
        $codeLogin->assertRedirect(route('password.force.show'));
        $this->assertAuthenticatedAs($user);

        // 3. Cannot keep same default password
        $this->post(route('password.force.update'), [
            'current_password' => 'Password@123',
            'password' => 'Password@123',
            'password_confirmation' => 'Password@123',
        ])->assertSessionHasErrors('password');

        // 4. Changing to a strong new password unlocks dashboard and clears must_change_password
        $this->post(route('password.force.update'), [
            'current_password' => 'Password@123',
            'password' => 'MyNewPass@2026',
            'password_confirmation' => 'MyNewPass@2026',
        ])->assertRedirect(route('dashboard'));

        $user->refresh();
        $this->assertFalse((bool) $user->must_change_password);
        $this->assertTrue(Hash::check('MyNewPass@2026', $user->password));

        // Subsequent login with Employee ID + new password goes straight to dashboard
        $this->post(route('logout'));
        $this->post(route('login.post'), [
            'email' => 'SHS-0099',
            'password' => 'MyNewPass@2026',
        ])->assertRedirect(route('dashboard'));
    }
}
