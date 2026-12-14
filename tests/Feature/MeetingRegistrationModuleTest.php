<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Department;
use App\Models\Employee;
use App\Models\Meeting;
use App\Models\Role;
use App\Models\Tenant;
use App\Models\User;
use App\Services\RolePermissionService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class MeetingRegistrationModuleTest extends TestCase
{
    use RefreshDatabase;

    private Tenant $tenant;

    private Company $companyA;

    private Company $companyB;

    private Department $salesDepartment;

    private Department $itDepartment;

    private User $adminUser;

    private User $hrManagerUser;

    private User $reportingManagerUser;

    private Employee $reportingManagerEmployee;

    private User $salesEmployeeUser;

    private Employee $salesEmployee;

    private User $otherSalesEmployeeUser;

    private Employee $otherSalesEmployee;

    private User $itEmployeeUser;

    private Employee $itEmployee;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $rolePermissionService = app(RolePermissionService::class);
        $rolePermissionService->syncPermissionsCatalog();

        $this->tenant = Tenant::create([
            'name' => 'Highbrow Technologies Test',
            'slug' => 'highbrow-technologies-test-'.Str::lower(Str::random(6)),
            'allow_multiple_companies' => true,
            'is_active' => true,
        ]);

        $this->companyA = Company::create([
            'tenant_id' => $this->tenant->id,
            'name' => 'Highbrow Technologies Test',
            'slug' => 'highbrow-technologies-test-co-'.Str::lower(Str::random(6)),
            'subdomain' => 'highbrow-test-'.Str::lower(Str::random(6)),
            'official_email' => 'admin-test@highbrowhr.com',
            'is_default' => true,
            'is_active' => true,
        ]);

        $this->companyB = Company::create([
            'tenant_id' => $this->tenant->id,
            'name' => 'SAPARITO TEST SERVICES',
            'slug' => 'saparito-test-services-'.Str::lower(Str::random(6)),
            'subdomain' => 'saparito-test-'.Str::lower(Str::random(6)),
            'official_email' => 'hr-test@saparitohospitality.com',
            'is_default' => false,
            'is_active' => true,
        ]);

        setPermissionsTeamId($this->companyA->id);
        $rolePermissionService->provisionCompanyRoles($this->companyA);
        setPermissionsTeamId($this->companyB->id);
        $rolePermissionService->provisionCompanyRoles($this->companyB);

        setPermissionsTeamId($this->companyA->id);

        $this->salesDepartment = Department::create([
            'company_id' => $this->companyA->id,
            'name' => 'Sales & Business Development',
            'code' => 'SALES',
            'is_active' => true,
        ]);

        $this->itDepartment = Department::create([
            'company_id' => $this->companyA->id,
            'name' => 'Information Technology (IT)',
            'code' => 'IT',
            'is_active' => true,
        ]);

        $this->adminUser = User::create([
            'tenant_id' => $this->tenant->id,
            'company_id' => $this->companyA->id,
            'name' => 'Saurabh Verma',
            'email' => 'admin@highbrowhr.com',
            'password' => Hash::make('Password@123'),
            'role' => 'admin',
            'is_active' => true,
        ]);
        $this->adminUser->assignRole('Tenant Admin');

        $this->hrManagerUser = User::create([
            'tenant_id' => $this->tenant->id,
            'company_id' => $this->companyA->id,
            'name' => 'Jaya Jaiswal',
            'email' => 'hr@highbrowhr.com',
            'password' => Hash::make('Password@123'),
            'role' => 'hr_manager',
            'is_active' => true,
        ]);
        $this->hrManagerUser->assignRole('HR Manager');

        $this->reportingManagerUser = User::create([
            'tenant_id' => $this->tenant->id,
            'company_id' => $this->companyA->id,
            'name' => 'Vikram Sales Lead',
            'email' => 'vikram.manager@highbrowhr.com',
            'password' => Hash::make('Password@123'),
            'role' => 'employee',
            'department_id' => $this->salesDepartment->id,
            'is_active' => true,
        ]);
        $this->reportingManagerUser->assignRole('Employee');

        $this->reportingManagerEmployee = Employee::create([
            'company_id' => $this->companyA->id,
            'user_id' => $this->reportingManagerUser->id,
            'employee_code' => 'HT-MGR-01',
            'first_name' => 'Vikram',
            'last_name' => 'Lead',
            'official_email' => 'vikram.manager@highbrowhr.com',
            'mobile' => '9800000001',
            'ctc' => 900000,
            'department_id' => $this->salesDepartment->id,
            'employment_status' => 'active',
            'date_of_joining' => '2026-01-01',
        ]);

        $this->salesEmployeeUser = User::create([
            'tenant_id' => $this->tenant->id,
            'company_id' => $this->companyA->id,
            'name' => 'Aarav Sales',
            'email' => 'aarav.sales@highbrowhr.com',
            'password' => Hash::make('Password@123'),
            'role' => 'employee',
            'department_id' => $this->salesDepartment->id,
            'is_active' => true,
        ]);
        $this->salesEmployeeUser->assignRole('Employee');

        $this->salesEmployee = Employee::create([
            'company_id' => $this->companyA->id,
            'user_id' => $this->salesEmployeeUser->id,
            'employee_code' => 'HT-SLS-01',
            'first_name' => 'Aarav',
            'last_name' => 'Sales',
            'official_email' => 'aarav.sales@highbrowhr.com',
            'mobile' => '9800000002',
            'ctc' => 500000,
            'department_id' => $this->salesDepartment->id,
            'reporting_manager_id' => $this->reportingManagerUser->id,
            'employment_status' => 'active',
            'date_of_joining' => '2026-02-01',
        ]);

        $this->otherSalesEmployeeUser = User::create([
            'tenant_id' => $this->tenant->id,
            'company_id' => $this->companyA->id,
            'name' => 'Riya Sales',
            'email' => 'riya.sales@highbrowhr.com',
            'password' => Hash::make('Password@123'),
            'role' => 'employee',
            'department_id' => $this->salesDepartment->id,
            'is_active' => true,
        ]);
        $this->otherSalesEmployeeUser->assignRole('Employee');

        $this->otherSalesEmployee = Employee::create([
            'company_id' => $this->companyA->id,
            'user_id' => $this->otherSalesEmployeeUser->id,
            'employee_code' => 'HT-SLS-02',
            'first_name' => 'Riya',
            'last_name' => 'Sales',
            'official_email' => 'riya.sales@highbrowhr.com',
            'mobile' => '9800000003',
            'ctc' => 500000,
            'department_id' => $this->salesDepartment->id,
            'reporting_manager_id' => $this->adminUser->id,
            'employment_status' => 'active',
            'date_of_joining' => '2026-02-01',
        ]);

        $this->itEmployeeUser = User::create([
            'tenant_id' => $this->tenant->id,
            'company_id' => $this->companyA->id,
            'name' => 'Karan Developer',
            'email' => 'karan.it@highbrowhr.com',
            'password' => Hash::make('Password@123'),
            'role' => 'employee',
            'department_id' => $this->itDepartment->id,
            'is_active' => true,
        ]);
        $this->itEmployeeUser->assignRole('Employee');

        $this->itEmployee = Employee::create([
            'company_id' => $this->companyA->id,
            'user_id' => $this->itEmployeeUser->id,
            'employee_code' => 'HT-IT-01',
            'first_name' => 'Karan',
            'last_name' => 'Developer',
            'official_email' => 'karan.it@highbrowhr.com',
            'mobile' => '9800000004',
            'ctc' => 650000,
            'department_id' => $this->itDepartment->id,
            'employment_status' => 'active',
            'date_of_joining' => '2026-02-01',
        ]);
    }

    public function test_sales_employee_can_register_and_view_own_meeting_but_cannot_view_other_employees_meetings(): void
    {
        $createResponse = $this->actingAs($this->salesEmployeeUser)
            ->get(route('meetings.create'));

        $createResponse->assertOk();
        $createResponse->assertSee('Meeting Register');
        $createResponse->assertSee('Aarav Sales');
        $createResponse->assertSee('Sales &amp; Business Development', false);
        $createResponse->assertSee('id="from_period"', false);
        $createResponse->assertSee('id="to_period"', false);
        $createResponse->assertSee('<option value="AM">AM</option>', false);
        $createResponse->assertSee('<option value="PM">PM</option>', false);

        // Invalid time order is rejected
        $this->actingAs($this->salesEmployeeUser)
            ->post(route('meetings.store'), [
                'client_name' => 'Acme Logistics Pvt Ltd',
                'from_time' => '15:00',
                'to_time' => '14:00',
                'subject' => 'Quarterly Review',
                'minutes_of_meeting' => 'Discussed fleet onboarding plan.',
                'selfie_base64' => $this->sampleSelfieBase64(),
                'latitude' => '18.520430',
                'longitude' => '73.856744',
                'location_address' => 'Shivajinagar, Pune, Maharashtra',
                'submission_token' => (string) Str::uuid(),
            ])
            ->assertSessionHasErrors('to_time');

        $token = (string) Str::uuid();

        // Attempt payload tampering for employee_id, department_id, company_id, meeting_date
        $storeResponse = $this->actingAs($this->salesEmployeeUser)
            ->post(route('meetings.store'), [
                'employee_id' => $this->otherSalesEmployee->id,
                'department_id' => $this->itDepartment->id,
                'company_id' => $this->companyB->id,
                'meeting_date' => '2020-01-01',
                'client_name' => 'Acme Logistics Pvt Ltd',
                'from_time' => '10:30',
                'to_time' => '11:45',
                'subject' => 'Annual SaaS Proposal Demo',
                'minutes_of_meeting' => 'Client requested 50 user seats starting next month.',
                'selfie_base64' => $this->sampleSelfieBase64(),
                'latitude' => '18.520430',
                'longitude' => '73.856744',
                'location_address' => 'Baner Road, Pune, Maharashtra',
                'submission_token' => $token,
            ]);

        $meeting = Meeting::firstOrFail();
        $storeResponse->assertRedirect(route('meetings.show', $meeting));

        $this->assertSame($this->salesEmployee->id, $meeting->employee_id);
        $this->assertSame($this->salesDepartment->id, $meeting->department_id);
        $this->assertSame($this->companyA->id, $meeting->company_id);
        $this->assertSame($this->reportingManagerUser->id, $meeting->reporting_manager_id);
        $this->assertSame(Carbon::today()->toDateString(), $meeting->meeting_date->toDateString());
        Storage::disk('local')->assertExists($meeting->selfie_path);

        // Idempotent submission token prevents duplicate rows on retry/double-click
        $this->actingAs($this->salesEmployeeUser)
            ->post(route('meetings.store'), [
                'client_name' => 'Acme Logistics Pvt Ltd',
                'from_time' => '10:30',
                'to_time' => '11:45',
                'subject' => 'Annual SaaS Proposal Demo',
                'minutes_of_meeting' => 'Client requested 50 user seats starting next month.',
                'selfie_base64' => $this->sampleSelfieBase64(),
                'latitude' => '18.520430',
                'longitude' => '73.856744',
                'location_address' => 'Baner Road, Pune, Maharashtra',
                'submission_token' => $token,
            ])
            ->assertRedirect(route('meetings.show', $meeting));

        $this->assertSame(1, Meeting::count());

        // Sales employee can view own meeting + stream selfie (AM/PM time formatted)
        $this->actingAs($this->salesEmployeeUser)
            ->get(route('meetings.show', $meeting))
            ->assertOk()
            ->assertSee('Acme Logistics Pvt Ltd')
            ->assertSee('10:30 AM – 11:45 AM')
            ->assertSee('Baner Road, Pune, Maharashtra');

        $this->actingAs($this->salesEmployeeUser)
            ->get(route('meetings.photo', $meeting))
            ->assertOk();

        // Another Sales employee cannot view Aarav's meeting
        $this->actingAs($this->otherSalesEmployeeUser)
            ->get(route('meetings.show', $meeting))
            ->assertForbidden();

        $this->actingAs($this->otherSalesEmployeeUser)
            ->get(route('meetings.photo', $meeting))
            ->assertForbidden();
    }

    public function test_non_sales_employee_is_blocked_unless_admin_grants_direct_user_permissions(): void
    {
        // Sidebar does not show Meeting Register to IT employee
        $this->actingAs($this->itEmployeeUser)
            ->get(route('dsr.index'))
            ->assertOk()
            ->assertDontSee('Meeting Register');

        $this->actingAs($this->itEmployeeUser)
            ->get(route('meetings.index'))
            ->assertForbidden();

        $this->actingAs($this->itEmployeeUser)
            ->get(route('meetings.create'))
            ->assertForbidden();

        $this->actingAs($this->itEmployeeUser)
            ->post(route('meetings.store'), [
                'client_name' => 'Unauthorized Client',
                'from_time' => '10:00',
                'to_time' => '11:00',
                'subject' => 'Blocked',
                'minutes_of_meeting' => 'Should be forbidden.',
                'selfie_base64' => $this->sampleSelfieBase64(),
                'latitude' => '18.52',
                'longitude' => '73.85',
            ])
            ->assertForbidden();

        setPermissionsTeamId($this->companyA->id);
        $employeeRole = Role::forCompany($this->companyA->id)->where('name', 'Employee')->firstOrFail();

        // Admin grants explicit user-level Meeting Register permissions to IT employee
        $this->actingAs($this->adminUser)
            ->put(route('users.update', $this->itEmployeeUser), [
                'name' => $this->itEmployeeUser->name,
                'email' => $this->itEmployeeUser->email,
                'department_id' => $this->itDepartment->id,
                'role_id' => $employeeRole->id,
                'is_active' => 1,
                'direct_permissions_present' => 1,
                'direct_permissions' => ['meetings.view', 'meetings.create'],
            ])
            ->assertRedirect(route('users.index'));

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $this->actingAs($this->itEmployeeUser->fresh())
            ->get(route('meetings.create'))
            ->assertOk()
            ->assertSee('Meeting Register');

        $this->actingAs($this->itEmployeeUser->fresh())
            ->post(route('meetings.store'), [
                'client_name' => 'Authorized Client Ltd',
                'from_time' => '11:00',
                'to_time' => '12:00',
                'subject' => 'Technical Pre-Sales',
                'minutes_of_meeting' => 'Reviewed API integration milestones.',
                'selfie_base64' => $this->sampleSelfieBase64(),
                'latitude' => '19.076000',
                'longitude' => '72.877700',
                'submission_token' => (string) Str::uuid(),
            ])
            ->assertRedirect();

        // Revoking direct permissions blocks access immediately
        $this->actingAs($this->adminUser)
            ->put(route('users.update', $this->itEmployeeUser), [
                'name' => $this->itEmployeeUser->name,
                'email' => $this->itEmployeeUser->email,
                'department_id' => $this->itDepartment->id,
                'role_id' => $employeeRole->id,
                'is_active' => 1,
                'direct_permissions_present' => 1,
                'direct_permissions' => [],
            ])
            ->assertRedirect(route('users.index'));

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $this->actingAs($this->itEmployeeUser->fresh())
            ->get(route('meetings.index'))
            ->assertForbidden();
    }

    public function test_reporting_manager_views_direct_report_meetings_only(): void
    {
        $directReportMeeting = Meeting::create([
            'company_id' => $this->companyA->id,
            'employee_id' => $this->salesEmployee->id,
            'department_id' => $this->salesDepartment->id,
            'reporting_manager_id' => $this->reportingManagerUser->id,
            'meeting_date' => Carbon::today()->toDateString(),
            'client_name' => 'Direct Report Client',
            'from_time' => '09:30',
            'to_time' => '10:30',
            'subject' => 'Contract Followup',
            'minutes_of_meeting' => 'Signed NDA and discussed rollout.',
            'selfie_path' => 'meetings/sample_direct.jpg',
            'latitude' => 18.52,
            'longitude' => 73.85,
            'location_address' => 'Kothrud, Pune',
        ]);
        Storage::disk('local')->put($directReportMeeting->selfie_path, 'dummy-selfie-content-32-bytes-minimum');

        $unrelatedMeeting = Meeting::create([
            'company_id' => $this->companyA->id,
            'employee_id' => $this->otherSalesEmployee->id,
            'department_id' => $this->salesDepartment->id,
            'reporting_manager_id' => $this->adminUser->id,
            'meeting_date' => Carbon::today()->toDateString(),
            'client_name' => 'Unrelated Client',
            'from_time' => '14:00',
            'to_time' => '15:00',
            'subject' => 'Pitch',
            'minutes_of_meeting' => 'Internal review.',
            'selfie_path' => 'meetings/sample_other.jpg',
            'latitude' => 18.55,
            'longitude' => 73.90,
            'location_address' => 'Viman Nagar, Pune',
        ]);

        $response = $this->actingAs($this->reportingManagerUser)
            ->get(route('meetings.index', ['scope' => 'team']));

        $response->assertOk();
        $response->assertSee('Direct Report Client');
        $response->assertDontSee('Unrelated Client');

        $this->actingAs($this->reportingManagerUser)
            ->get(route('meetings.show', $directReportMeeting))
            ->assertOk()
            ->assertSee('Kothrud, Pune');

        $this->actingAs($this->reportingManagerUser)
            ->get(route('meetings.photo', $directReportMeeting))
            ->assertOk();

        $this->actingAs($this->reportingManagerUser)
            ->get(route('meetings.show', $unrelatedMeeting))
            ->assertForbidden();

        $this->actingAs($this->reportingManagerUser)
            ->get(route('meetings.index', ['scope' => 'all']))
            ->assertForbidden();
    }

    public function test_admin_can_view_and_filter_all_meetings_with_strict_tenant_isolation(): void
    {
        $meetingOne = Meeting::create([
            'company_id' => $this->companyA->id,
            'employee_id' => $this->salesEmployee->id,
            'department_id' => $this->salesDepartment->id,
            'reporting_manager_id' => $this->reportingManagerUser->id,
            'meeting_date' => '2026-12-10',
            'client_name' => 'Alpha Retail Corp',
            'from_time' => '10:00',
            'to_time' => '11:00',
            'subject' => 'Enterprise Demo',
            'minutes_of_meeting' => 'Demo completed.',
            'selfie_path' => 'meetings/a.jpg',
            'latitude' => 18.52,
            'longitude' => 73.85,
            'location_address' => 'Pune',
        ]);

        $meetingTwo = Meeting::create([
            'company_id' => $this->companyA->id,
            'employee_id' => $this->otherSalesEmployee->id,
            'department_id' => $this->salesDepartment->id,
            'reporting_manager_id' => $this->adminUser->id,
            'meeting_date' => '2026-12-14',
            'client_name' => 'Beta Hospitality Group',
            'from_time' => '12:00',
            'to_time' => '13:00',
            'subject' => 'Proposal Discussion',
            'minutes_of_meeting' => 'Discussed commercial terms.',
            'selfie_path' => 'meetings/b.jpg',
            'latitude' => 12.97,
            'longitude' => 77.59,
            'location_address' => 'Bengaluru',
        ]);

        // Cross-tenant record that must never leak to Tenant 1 Admin
        $otherTenant = Tenant::create([
            'name' => 'External Tenant',
            'slug' => 'external-tenant',
            'allow_multiple_companies' => false,
            'is_active' => true,
        ]);
        $otherCompany = Company::create([
            'tenant_id' => $otherTenant->id,
            'name' => 'External Co',
            'slug' => 'external-co',
            'subdomain' => 'external',
            'official_email' => 'ext@external.com',
            'is_default' => true,
            'is_active' => true,
        ]);
        $otherDept = Department::create([
            'company_id' => $otherCompany->id,
            'name' => 'Sales',
            'code' => 'SALES',
            'is_active' => true,
        ]);
        $otherTenantEmployee = Employee::create([
            'company_id' => $otherCompany->id,
            'employee_code' => 'EXT-001',
            'first_name' => 'External',
            'last_name' => 'Rep',
            'official_email' => 'rep@external.com',
            'mobile' => '9999999999',
            'ctc' => 400000,
            'department_id' => $otherDept->id,
            'employment_status' => 'active',
            'date_of_joining' => '2026-01-01',
        ]);
        $externalMeeting = Meeting::create([
            'tenant_id' => $otherTenant->id,
            'company_id' => $otherCompany->id,
            'employee_id' => $otherTenantEmployee->id,
            'department_id' => $otherDept->id,
            'meeting_date' => '2026-12-14',
            'client_name' => 'Secret External Client',
            'from_time' => '09:00',
            'to_time' => '10:00',
            'subject' => 'Private',
            'minutes_of_meeting' => 'Private external tenant record.',
            'selfie_path' => 'meetings/ext.jpg',
            'latitude' => 28.61,
            'longitude' => 77.20,
            'location_address' => 'Delhi',
        ]);

        $allResponse = $this->actingAs($this->adminUser)
            ->get(route('meetings.index'));

        $allResponse->assertOk();
        $allResponse->assertSee('Alpha Retail Corp');
        $allResponse->assertSee('Beta Hospitality Group');
        $allResponse->assertDontSee('Secret External Client');

        // Filter by reporting manager, client, employee, and date
        $filtered = $this->actingAs($this->adminUser)
            ->get(route('meetings.index', [
                'scope' => 'all',
                'employee_id' => $this->salesEmployee->id,
                'reporting_manager_id' => $this->reportingManagerUser->id,
                'client_name' => 'Alpha',
                'meeting_date' => '2026-12-10',
            ]));

        $filtered->assertOk();
        $filtered->assertSee('Alpha Retail Corp');
        $filtered->assertDontSee('Beta Hospitality Group');

        // Cross-tenant record cannot be viewed directly
        $this->actingAs($this->adminUser)
            ->get(route('meetings.show', $externalMeeting))
            ->assertNotFound();
    }

    public function test_hr_manager_needs_explicit_admin_permission_to_view_meeting_records(): void
    {
        $meeting = Meeting::create([
            'company_id' => $this->companyA->id,
            'employee_id' => $this->salesEmployee->id,
            'department_id' => $this->salesDepartment->id,
            'reporting_manager_id' => $this->reportingManagerUser->id,
            'meeting_date' => Carbon::today()->toDateString(),
            'client_name' => 'HR Visible Client Corp',
            'from_time' => '15:00',
            'to_time' => '16:00',
            'subject' => 'Key Account Sync',
            'minutes_of_meeting' => 'Contract finalized.',
            'selfie_path' => 'meetings/hr.jpg',
            'latitude' => 18.52,
            'longitude' => 73.85,
            'location_address' => 'Baner, Pune',
        ]);

        // Blocked by default
        $this->actingAs($this->hrManagerUser)
            ->get(route('meetings.index'))
            ->assertForbidden();

        // Admin grants meetings.view & meetings.view_all to HR Manager role via Permission Management
        setPermissionsTeamId($this->companyA->id);
        $hrRole = Role::forCompany($this->companyA->id)
            ->where('name', 'HR Manager')
            ->firstOrFail();

        $existingPermissions = $hrRole->permissions()->pluck('name')->all();
        $this->actingAs($this->adminUser)
            ->put(route('permissions.update', $hrRole), [
                'permissions' => array_merge($existingPermissions, ['meetings.view', 'meetings.view_all']),
            ])
            ->assertRedirect();

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $this->actingAs($this->hrManagerUser->fresh())
            ->get(route('meetings.index'))
            ->assertOk()
            ->assertSee('Meeting Register')
            ->assertSee('HR Visible Client Corp');

        $this->actingAs($this->hrManagerUser->fresh())
            ->get(route('meetings.show', $meeting))
            ->assertOk()
            ->assertSee('Contract finalized.');

        // Create remains blocked because meetings.create was not granted
        $this->actingAs($this->hrManagerUser->fresh())
            ->get(route('meetings.create'))
            ->assertForbidden();
    }

    private function sampleSelfieBase64(): string
    {
        return 'data:image/jpeg;base64,'.base64_encode(str_repeat('JPEG_SELFIE_FRAME_DATA_', 4));
    }
}
