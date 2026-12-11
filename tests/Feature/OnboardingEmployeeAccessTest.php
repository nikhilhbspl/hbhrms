<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\User;
use App\Services\RolePermissionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class OnboardingEmployeeAccessTest extends TestCase
{
    use RefreshDatabase;

    private Company $company;

    private User $employee;

    private User $hrManager;

    private User $companyAdmin;

    protected function setUp(): void
    {
        parent::setUp();

        app(PermissionRegistrar::class)->forgetCachedPermissions();
        $rolePermissionService = app(RolePermissionService::class);
        $rolePermissionService->syncPermissionsCatalog();

        $this->company = Company::create([
            'name' => 'Highbrow Technologies',
            'slug' => 'highbrow-technologies',
            'subdomain' => 'highbrow',
            'official_email' => 'admin@highbrow.com',
            'is_active' => true,
        ]);

        setPermissionsTeamId($this->company->id);
        $rolePermissionService->provisionCompanyRoles($this->company);

        // Standard employee user
        $this->employee = User::create([
            'name' => 'Nikhil Khatate',
            'email' => 'nikhil@highbrow.com',
            'password' => Hash::make('Password@123'),
            'company_id' => $this->company->id,
            'role' => 'employee',
            'is_active' => true,
        ]);
        $this->employee->assignRole('Employee');

        // HR Manager user
        $this->hrManager = User::create([
            'name' => 'Jaya Jaiswal',
            'email' => 'hr@highbrow.com',
            'password' => Hash::make('Password@123'),
            'company_id' => $this->company->id,
            'role' => 'hr_manager',
            'is_active' => true,
        ]);
        $this->hrManager->assignRole('HR Manager');

        // Company Admin user
        $this->companyAdmin = User::create([
            'name' => 'Admin User',
            'email' => 'admin@highbrow.com',
            'password' => Hash::make('Password@123'),
            'company_id' => $this->company->id,
            'role' => 'company_admin',
            'is_active' => true,
        ]);
        $this->companyAdmin->assignRole('Tenant Admin');
    }

    public function test_employee_does_not_see_onboarding_in_leftbar(): void
    {
        $response = $this->actingAs($this->employee)->get(route('dsr.index'));
        $response->assertOk();

        // The employee should see their Dashboard and DSR
        $response->assertSee('Dashboard');
        $response->assertSee('Daily Report (DSR)');

        // The employee MUST NOT see the Onboarding navigation option in leftbar
        $response->assertDontSee(route('onboarding.index'));
        $response->assertDontSee('<span>Onboarding</span>', false);
        $response->assertDontSee('<span class="text-sm">Onboarding</span>', false);
    }

    public function test_employee_cannot_access_onboarding_route_directly(): void
    {
        $response = $this->actingAs($this->employee)->get(route('onboarding.index'));
        $response->assertForbidden();
    }

    public function test_hr_manager_sees_onboarding_in_leftbar_and_can_access(): void
    {
        $dashboardResponse = $this->actingAs($this->hrManager)->get(route('dashboard'));
        $dashboardResponse->assertOk();
        $dashboardResponse->assertSee(route('onboarding.index'));
        $dashboardResponse->assertSee('<span class="text-sm">Onboarding</span>', false);

        $onboardingResponse = $this->actingAs($this->hrManager)->get(route('onboarding.index'));
        $onboardingResponse->assertOk();
        $onboardingResponse->assertSee('Onboarding Module');
    }

    public function test_company_admin_sees_onboarding_in_leftbar_and_can_access(): void
    {
        $dashboardResponse = $this->actingAs($this->companyAdmin)->get(route('dashboard'));
        $dashboardResponse->assertOk();
        $dashboardResponse->assertSee(route('onboarding.index'));
        $dashboardResponse->assertSee('<span>Onboarding</span>', false);

        $onboardingResponse = $this->actingAs($this->companyAdmin)->get(route('onboarding.index'));
        $onboardingResponse->assertOk();
        $onboardingResponse->assertSee('Onboarding Module');
    }
}
