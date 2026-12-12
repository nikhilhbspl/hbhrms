<?php

namespace Tests\Feature;

use App\Models\Candidate;
use App\Models\Company;
use App\Models\Department;
use App\Models\Designation;
use App\Models\Employee;
use App\Models\OnboardingToken;
use App\Models\Role;
use App\Models\Tenant;
use App\Models\User;
use App\Services\RolePermissionService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class EmployeeManagementModuleTest extends TestCase
{
    use RefreshDatabase;

    private Company $saparito;

    private Company $aripl;

    private User $saparitoAdmin;

    private User $ariplAdmin;

    private User $restrictedUser;

    private Department $saparitoDept;

    private Designation $saparitoDesig;

    protected function setUp(): void
    {
        parent::setUp();

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        // 1. Companies
        $this->saparito = Company::firstOrCreate(
            ['slug' => 'saparito-hospitality-services'],
            [
                'name' => 'SAPARITO HOSPITALITY SERVICES',
                'subdomain' => 'saparito',
                'official_email' => 'admin@saparito.com',
                'is_active' => true,
            ]
        );

        $this->aripl = Company::firstOrCreate(
            ['slug' => 'aripl'],
            [
                'name' => 'aRIPL',
                'subdomain' => 'aripl',
                'official_email' => 'admin@aripl.com',
                'is_active' => true,
            ]
        );

        // 2. Provision Roles & Permissions
        $service = app(RolePermissionService::class);
        $service->provisionCompanyRoles($this->saparito);
        $service->provisionCompanyRoles($this->aripl);

        // 3. Departments
        $this->saparitoDept = Department::firstOrCreate(
            ['company_id' => $this->saparito->id, 'name' => 'Human Resources'],
            ['code' => 'HR', 'is_active' => true]
        );

        // 4. Designations
        $this->saparitoDesig = Designation::firstOrCreate(
            ['company_id' => $this->saparito->id, 'title' => 'HR Operations Specialist'],
            ['code' => 'HROS', 'department_id' => $this->saparitoDept->id, 'is_active' => true]
        );

        // 5. Users
        $this->saparitoAdmin = User::factory()->create([
            'name' => 'Saparito Admin',
            'email' => 'saparito.admin@saparito.com',
            'role' => 'admin',
            'company_id' => $this->saparito->id,
            'is_active' => true,
        ]);
        $service->syncLegacyRole($this->saparitoAdmin);

        $this->ariplAdmin = User::factory()->create([
            'name' => 'aRIPL Admin',
            'email' => 'aripl.admin@aripl.com',
            'role' => 'admin',
            'company_id' => $this->aripl->id,
            'is_active' => true,
        ]);
        $service->syncLegacyRole($this->ariplAdmin);

        // Restricted User with NO employee or designation permissions
        $this->restrictedUser = User::factory()->create([
            'name' => 'Restricted User',
            'email' => 'restricted@saparito.com',
            'role' => 'employee',
            'company_id' => $this->saparito->id,
            'is_active' => true,
        ]);
        $service->syncLegacyRole($this->restrictedUser);
    }

    public function test_employee_index_accessible_by_authorized_user(): void
    {
        $response = $this->actingAs($this->saparitoAdmin)->get(route('employees.index'));

        $response->assertStatus(200);
        $response->assertSee('Employee Management');
        $response->assertSee('+ Add New Employee');
        $response->assertSee('Total Headcount');
    }

    public function test_employee_index_forbidden_for_user_without_permission(): void
    {
        $response = $this->actingAs($this->restrictedUser)->get(route('employees.index'));

        $response->assertStatus(403);
    }

    public function test_employee_index_strict_tenant_isolation(): void
    {
        // Saparito Employee
        $sapEmp = Employee::create([
            'company_id' => $this->saparito->id,
            'employee_code' => 'SHS-EMP-0010',
            'first_name' => 'Rohan',
            'last_name' => 'Sharma',
            'official_email' => 'rohan.sharma@saparito.com',
            'personal_email' => 'rohan@gmail.com',
            'mobile' => '9876543210',
            'department_id' => $this->saparitoDept->id,
            'designation_id' => $this->saparitoDesig->id,
            'ctc' => 500000.00,
            'employment_status' => 'active',
            'date_of_joining' => Carbon::today(),
        ]);

        // aRIPL Employee
        $ariplEmp = Employee::create([
            'company_id' => $this->aripl->id,
            'employee_code' => 'ARIPL-EMP-0020',
            'first_name' => 'Meera',
            'last_name' => 'Nair',
            'official_email' => 'meera.nair@aripl.com',
            'personal_email' => 'meera@gmail.com',
            'mobile' => '9123456789',
            'ctc' => 550000.00,
            'employment_status' => 'active',
            'date_of_joining' => Carbon::today(),
        ]);

        // Saparito Admin sees Saparito Employee only
        $resSaparito = $this->actingAs($this->saparitoAdmin)->get(route('employees.index'));
        $resSaparito->assertStatus(200);
        $resSaparito->assertSee('SHS-EMP-0010');
        $resSaparito->assertSee('Rohan Sharma');
        $resSaparito->assertDontSee('ARIPL-EMP-0020');
        $resSaparito->assertDontSee('Meera Nair');

        // aRIPL Admin sees aRIPL Employee only
        $resAripl = $this->actingAs($this->ariplAdmin)->get(route('employees.index'));
        $resAripl->assertStatus(200);
        $resAripl->assertSee('ARIPL-EMP-0020');
        $resAripl->assertSee('Meera Nair');
        $resAripl->assertDontSee('SHS-EMP-0010');
        $resAripl->assertDontSee('Rohan Sharma');
    }

    public function test_employee_search_and_filter_functionality(): void
    {
        Employee::create([
            'company_id' => $this->saparito->id,
            'employee_code' => 'SHS-EMP-0101',
            'first_name' => 'Amitabh',
            'last_name' => 'Bachchan',
            'official_email' => 'amitabh@saparito.com',
            'mobile' => '9999900001',
            'department_id' => $this->saparitoDept->id,
            'designation_id' => $this->saparitoDesig->id,
            'ctc' => 1000000.00,
            'employment_status' => 'active',
            'date_of_joining' => Carbon::today(),
        ]);

        Employee::create([
            'company_id' => $this->saparito->id,
            'employee_code' => 'SHS-EMP-0102',
            'first_name' => 'Shahrukh',
            'last_name' => 'Khan',
            'official_email' => 'shahrukh@saparito.com',
            'mobile' => '9999900002',
            'ctc' => 900000.00,
            'employment_status' => 'probation',
            'date_of_joining' => Carbon::now()->subMonths(3),
        ]);

        // Search by name
        $searchRes = $this->actingAs($this->saparitoAdmin)->get(route('employees.index', ['search' => 'Amitabh']));
        $searchRes->assertSee('Amitabh Bachchan');
        $searchRes->assertDontSee('Shahrukh Khan');

        // Filter by status
        $statusRes = $this->actingAs($this->saparitoAdmin)->get(route('employees.index', ['status' => 'probation']));
        $statusRes->assertSee('Shahrukh Khan');
        $statusRes->assertDontSee('Amitabh Bachchan');

        // Filter by date preset
        $dateRes = $this->actingAs($this->saparitoAdmin)->get(route('employees.index', ['date_preset' => 'today']));
        $dateRes->assertSee('Amitabh Bachchan');
    }

    public function test_add_new_employee_form_displays_master_dropdowns(): void
    {
        $managerUser = User::factory()->create([
            'name' => 'Nisha Manager',
            'company_id' => $this->saparito->id,
            'employee_code' => 'SHS-MGR-001',
            'is_active' => true,
        ]);
        Employee::create([
            'company_id' => $this->saparito->id,
            'user_id' => $managerUser->id,
            'employee_code' => 'SHS-MGR-001',
            'first_name' => 'Nisha',
            'last_name' => 'Manager',
            'official_email' => 'nisha.manager@saparito.com',
            'mobile' => '9999911111',
            'ctc' => 700000,
            'employment_status' => 'active',
            'date_of_joining' => Carbon::today(),
        ]);

        $response = $this->actingAs($this->saparitoAdmin)->get(route('employees.create'));

        $response->assertStatus(200);
        $response->assertSee('Employee Joining Form');
        $response->assertSee($this->saparitoDept->name);
        $response->assertSee($this->saparitoDesig->title);
        $response->assertSee('Reporting Manager');
        $response->assertSee('Nisha Manager (SHS-MGR-001)');
    }

    public function test_store_new_employee_creates_records_and_generates_unique_code(): void
    {
        Storage::fake('local');

        $managerUser = User::factory()->create([
            'name' => 'Nisha Manager',
            'company_id' => $this->saparito->id,
            'employee_code' => 'SHS-MGR-002',
            'is_active' => true,
        ]);
        Employee::create([
            'company_id' => $this->saparito->id,
            'user_id' => $managerUser->id,
            'employee_code' => 'SHS-MGR-002',
            'first_name' => 'Nisha',
            'last_name' => 'Manager',
            'official_email' => 'nisha.manager2@saparito.com',
            'mobile' => '9999911112',
            'ctc' => 700000,
            'employment_status' => 'active',
            'date_of_joining' => Carbon::today(),
        ]);

        $payload = [
            'first_name' => 'Pooja',
            'last_name' => 'Hegde',
            'official_email' => 'pooja.hegde@saparito.com',
            'personal_email' => 'pooja.personal@gmail.com',
            'mobile' => '9888877777',
            'alternate_contact_number' => '+91 9111122222',
            'date_of_birth' => '1995-10-13',
            'gender' => 'Female',
            'current_address' => 'Andheri West, Mumbai, Maharashtra 400053',
            'permanent_address' => 'Mangalore, Karnataka 575001',
            'highest_education' => 'Bachelor of Commerce',
            'company_id' => $this->saparito->id,
            'reporting_manager_id' => $managerUser->id,
            'department_id' => $this->saparitoDept->id,
            'designation_id' => $this->saparitoDesig->id,
            'employment_type' => 'full_time',
            'work_location' => 'Mumbai Head Office',
            'ctc' => 600000.00,
            'date_of_joining' => Carbon::today()->format('Y-m-d'),
            'employment_status' => 'active',
            'reference_2_name' => 'Sanjay Verma (Ex-Manager)',
            'medical_details' => 'No known allergies or chronic conditions.',
            'nominee_name' => 'Manjunath Hegde',
            'nominee_relationship' => 'Father',
            'nominee_contact_number' => '9876500000',
            'nominee_address' => 'Mangalore, Karnataka',
            'aadhaar_number' => '9988 7766 5544',
            'pan_number' => 'ABCDE1234F',
            'declaration_accepted' => '1',
            'passport_photo' => UploadedFile::fake()->create('photo.jpg', 300, 'image/jpeg'),
            'digital_signature' => UploadedFile::fake()->create('signature.png', 200, 'image/png'),
            'aadhaar_card' => UploadedFile::fake()->create('aadhaar.pdf', 300, 'application/pdf'),
        ];

        $response = $this->actingAs($this->saparitoAdmin)->post(route('employees.store'), $payload);

        $response->assertRedirect();

        $employee = Employee::where('official_email', 'pooja.hegde@saparito.com')->first();
        $this->assertNotNull($employee);
        $this->assertMatchesRegularExpression('/^SHS-\d{4}$/', $employee->employee_code);
        $this->assertEquals($this->saparitoDept->id, $employee->department_id);
        $this->assertEquals($this->saparitoDesig->id, $employee->designation_id);
        $this->assertEquals($managerUser->id, $employee->reporting_manager_id);
        $this->assertEquals('XXXX-XXXX-5544', $employee->masked_aadhaar);
        $this->assertEquals('ABCDE****F', $employee->masked_pan);

        // Check linked candidate and onboarding documents
        $candidate = $employee->candidate;
        $this->assertNotNull($candidate);
        $this->assertEquals('approved', $candidate->onboarding_status);
        $this->assertGreaterThan(0, $candidate->documents()->count());
    }

    public function test_convert_candidate_to_employee(): void
    {
        $candidate = Candidate::create([
            'company_id' => $this->saparito->id,
            'first_name' => 'Vikram',
            'last_name' => 'Batra',
            'email' => 'vikram.batra@saparito.com',
            'mobile' => '9777766666',
            'department_id' => $this->saparitoDept->id,
            'designation_id' => $this->saparitoDesig->id,
            'designation' => $this->saparitoDesig->title,
            'onboarding_status' => 'approved',
            'date_of_birth' => '1998-05-15',
            'gender' => 'Male',
            'current_address' => 'Sector 17, Chandigarh',
            'permanent_address' => 'Palampur, Himachal Pradesh',
            'highest_education' => 'B.Sc Hotel Management',
            'aadhaar_number' => '123456789012',
            'pan_number' => 'BCDEF2345G',
            'actual_joining_date' => Carbon::today(),
        ]);

        $response = $this->actingAs($this->saparitoAdmin)
            ->post(route('employees.convert_candidate', $candidate));

        $response->assertRedirect();

        $employee = Employee::where('candidate_id', $candidate->id)->first();
        $this->assertNotNull($employee);
        $this->assertMatchesRegularExpression('/^SHS-\d{4}$/', $employee->employee_code);
        $this->assertEquals('Vikram', $employee->first_name);
        $this->assertEquals($this->saparitoDesig->id, $employee->designation_id);
    }

    public function test_employee_show_and_edit_views(): void
    {
        $employee = Employee::create([
            'company_id' => $this->saparito->id,
            'employee_code' => 'SHS-EMP-0099',
            'first_name' => 'Kavita',
            'last_name' => 'Krishnan',
            'official_email' => 'kavita@saparito.com',
            'mobile' => '9811122233',
            'department_id' => $this->saparitoDept->id,
            'designation_id' => $this->saparitoDesig->id,
            'ctc' => 600000.00,
            'employment_status' => 'active',
            'date_of_joining' => Carbon::today(),
        ]);

        $showRes = $this->actingAs($this->saparitoAdmin)->get(route('employees.show', $employee));
        $showRes->assertStatus(200);
        $showRes->assertSee('SHS-EMP-0099');
        $showRes->assertSee('Kavita Krishnan');

        $editRes = $this->actingAs($this->saparitoAdmin)->get(route('employees.edit', $employee));
        $editRes->assertStatus(200);
        $editRes->assertSee('Edit Employee Profile');
        $editRes->assertSee('Kavita');
    }

    public function test_employee_status_update(): void
    {
        $employee = Employee::create([
            'company_id' => $this->saparito->id,
            'employee_code' => 'SHS-EMP-0077',
            'first_name' => 'Tarun',
            'last_name' => 'Gogoi',
            'official_email' => 'tarun@saparito.com',
            'mobile' => '9822233344',
            'ctc' => 450000.00,
            'employment_status' => 'active',
            'date_of_joining' => Carbon::today(),
        ]);

        $response = $this->actingAs($this->saparitoAdmin)
            ->patch(route('employees.status.update', $employee), [
                'employment_status' => 'resigned',
                'remarks' => 'Resigned voluntarily to pursue higher education.',
            ]);

        $response->assertRedirect();
        $this->assertEquals('resigned', $employee->fresh()->employment_status);
    }

    public function test_employee_delete_restricted_by_permission(): void
    {
        $employee = Employee::create([
            'company_id' => $this->saparito->id,
            'employee_code' => 'SHS-EMP-0055',
            'first_name' => 'Deepak',
            'last_name' => 'Chopra',
            'official_email' => 'deepak@saparito.com',
            'mobile' => '9833344455',
            'ctc' => 750000.00,
            'employment_status' => 'active',
            'date_of_joining' => Carbon::today(),
        ]);

        // Restricted user cannot delete
        $forbidRes = $this->actingAs($this->restrictedUser)->delete(route('employees.destroy', $employee));
        $forbidRes->assertStatus(403);
        $this->assertDatabaseHas('employees', ['id' => $employee->id]);

        // Admin can delete
        $deleteRes = $this->actingAs($this->saparitoAdmin)->delete(route('employees.destroy', $employee));
        $deleteRes->assertRedirect(route('employees.index'));
        $this->assertDatabaseMissing('employees', ['id' => $employee->id]);

        // Deleting a candidate-backed employee must not trigger auto-recreation on employees.index
        $candidate = Candidate::create([
            'company_id' => $this->saparito->id,
            'first_name' => 'Rohan',
            'last_name' => 'Kulkarni',
            'email' => 'rohan.kulkarni@saparito.com',
            'mobile' => '9812345670',
            'department_id' => $this->saparitoDept->id,
            'designation_id' => $this->saparitoDesig->id,
            'onboarding_status' => 'approved',
            'current_stage' => 'ready_to_join',
        ]);
        $convertedEmployee = Employee::createFromCandidate($candidate);
        $linkedUserId = $convertedEmployee->user_id;

        $this->actingAs($this->saparitoAdmin)
            ->delete(route('employees.destroy', $convertedEmployee))
            ->assertRedirect(route('employees.index'));

        $this->actingAs($this->saparitoAdmin)
            ->get(route('employees.index'))
            ->assertOk()
            ->assertSee('No Employees Found')
            ->assertDontSee($convertedEmployee->official_email);

        $this->assertDatabaseMissing('employees', ['candidate_id' => $candidate->id]);
        $this->assertSame('employee_deleted', $candidate->fresh()->current_stage);
        $linkedUser = User::find($linkedUserId);
        $this->assertNotNull($linkedUser);
        $this->assertFalse($linkedUser->is_active);
        $this->assertNull($linkedUser->employee_code);
    }

    public function test_employee_joining_form_pdf_generation(): void
    {
        $employee = Employee::create([
            'company_id' => $this->saparito->id,
            'employee_code' => 'SHS-EMP-0033',
            'first_name' => 'Anil',
            'last_name' => 'Kumble',
            'official_email' => 'anil.kumble@saparito.com',
            'mobile' => '9844455566',
            'ctc' => 850000.00,
            'employment_status' => 'active',
            'date_of_joining' => Carbon::today(),
        ]);

        $response = $this->actingAs($this->saparitoAdmin)
            ->get(route('employees.joining_form.download', $employee));

        $response->assertStatus(200);
        $this->assertTrue(
            str_contains($response->headers->get('content-type', ''), 'application/pdf') ||
            str_contains($response->headers->get('content-type', ''), 'text/html')
        );
    }

    public function test_export_employees_csv_and_excel(): void
    {
        Employee::create([
            'company_id' => $this->saparito->id,
            'employee_code' => 'SHS-EMP-0044',
            'first_name' => 'Sunil',
            'last_name' => 'Gavaskar',
            'official_email' => 'sunil@saparito.com',
            'mobile' => '9855566677',
            'ctc' => 1200000.00,
            'employment_status' => 'active',
            'date_of_joining' => Carbon::today(),
        ]);

        $csvRes = $this->actingAs($this->saparitoAdmin)->get(route('employees.export', ['format' => 'csv']));
        $csvRes->assertStatus(200);

        $excelRes = $this->actingAs($this->saparitoAdmin)->get(route('employees.export', ['format' => 'excel']));
        $excelRes->assertStatus(200);
    }

    public function test_designation_master_crud_and_status_toggle(): void
    {
        // 1. Index
        $indexRes = $this->actingAs($this->saparitoAdmin)->get(route('designations.index'));
        $indexRes->assertStatus(200);
        $indexRes->assertSee('Designation Master');

        // 2. Create
        $storeRes = $this->actingAs($this->saparitoAdmin)->post(route('designations.store'), [
            'title' => 'Chief Technology Officer',
            'code' => 'CTO',
            'department_id' => $this->saparitoDept->id,
            'description' => 'Leads IT engineering and infrastructure.',
            'is_active' => '1',
        ]);
        $storeRes->assertRedirect(route('designations.index'));

        $cto = Designation::where('title', 'Chief Technology Officer')
            ->where('company_id', $this->saparito->id)
            ->first();
        $this->assertNotNull($cto);
        $this->assertTrue($cto->is_active);

        // 3. Edit & Update
        $editRes = $this->actingAs($this->saparitoAdmin)->get(route('designations.edit', $cto));
        $editRes->assertStatus(200);

        $updateRes = $this->actingAs($this->saparitoAdmin)->put(route('designations.update', $cto), [
            'title' => 'Chief Technology & Digital Officer',
            'code' => 'CTDO',
            'is_active' => '1',
        ]);
        $updateRes->assertRedirect(route('designations.index'));
        $this->assertEquals('Chief Technology & Digital Officer', $cto->fresh()->title);

        // 4. Toggle Status
        $toggleRes = $this->actingAs($this->saparitoAdmin)->patch(route('designations.status.toggle', $cto));
        $toggleRes->assertRedirect();
        $this->assertFalse($cto->fresh()->is_active);

        // 5. Delete (unassigned designation can be deleted)
        $delRes = $this->actingAs($this->saparitoAdmin)->delete(route('designations.destroy', $cto));
        $delRes->assertRedirect(route('designations.index'));
        $this->assertDatabaseMissing('designations', ['id' => $cto->id]);
    }

    public function test_candidate_onboarding_portal_uses_master_designations_and_departments(): void
    {
        Storage::fake('local');

        $candidate = Candidate::create([
            'company_id' => $this->saparito->id,
            'first_name' => 'Suresh',
            'last_name' => 'Raina',
            'email' => 'suresh.raina@saparito.com',
            'mobile' => '9866677788',
            'onboarding_status' => 'link_generated',
            'form_locked' => false,
        ]);

        $token = 'magic-token-raina-12345';
        OnboardingToken::create([
            'company_id' => $this->saparito->id,
            'candidate_id' => $candidate->id,
            'token' => $token,
            'token_hash' => hash('sha256', $token),
            'expires_at' => Carbon::now()->addDays(15),
        ]);

        // View joining form portal
        $portalRes = $this->get(route('portal.show', ['token' => $token]));
        $portalRes->assertStatus(200);
        $portalRes->assertSee($this->saparitoDesig->title);
        $portalRes->assertSee($this->saparitoDept->name);

        // Submit joining form portal
        $submitRes = $this->post(route('portal.submit', ['token' => $token]), [
            'full_name' => 'Suresh Raina',
            'date_of_birth' => '1986-11-27',
            'gender' => 'Male',
            'mobile' => '9866677788',
            'email' => 'suresh.raina@saparito.com',
            'current_address' => 'Ghaziabad, Uttar Pradesh',
            'permanent_address' => 'Muradnagar, Uttar Pradesh',
            'highest_education' => 'Bachelor of Commerce',
            'department_id' => $this->saparitoDept->id,
            'designation_id' => $this->saparitoDesig->id,
            'medical_details' => 'Fitness certified. No current illnesses.',
            'aadhaar_number' => '889900112233',
            'declaration_accepted' => '1',
            'passport_photo' => UploadedFile::fake()->create('photo.jpg', 300, 'image/jpeg'),
            'digital_signature' => UploadedFile::fake()->create('signature.png', 200, 'image/png'),
            'aadhaar_card' => UploadedFile::fake()->create('aadhaar.pdf', 200, 'application/pdf'),
        ]);

        $submitRes->assertStatus(200);
        $candidate->refresh();
        $this->assertEquals($this->saparitoDesig->id, $candidate->designation_id);
        $this->assertEquals($this->saparitoDept->id, $candidate->department_id);
        $this->assertEquals('submitted', $candidate->onboarding_status);
    }

    public function test_approved_candidate_automatically_shows_in_employee_tab(): void
    {
        // 1. Candidate is submitted
        $candidate = Candidate::create([
            'company_id' => $this->saparito->id,
            'first_name' => 'Kedar',
            'last_name' => 'Jadhav',
            'email' => 'kedar.jadhav@saparito.com',
            'mobile' => '9899988877',
            'department_id' => $this->saparitoDept->id,
            'designation_id' => $this->saparitoDesig->id,
            'onboarding_status' => 'submitted',
        ]);

        $this->assertNull($candidate->employee);

        // 2. HR approves the candidate
        $approveRes = $this->actingAs($this->saparitoAdmin)
            ->post(route('onboarding.approve', $candidate), [
                'remarks' => 'Verification complete, approved to join.',
            ]);

        $approveRes->assertRedirect();
        $candidate->refresh();
        $this->assertEquals('approved', $candidate->onboarding_status);
        $this->assertNotNull($candidate->employee);
        $this->assertMatchesRegularExpression('/^SHS-\d{4}$/', $candidate->employee->employee_code);

        // 3. Employee list page immediately displays the newly approved employee
        $empListRes = $this->actingAs($this->saparitoAdmin)->get(route('employees.index'));
        $empListRes->assertStatus(200);
        $empListRes->assertSee('Kedar Jadhav');
        $empListRes->assertSee($candidate->employee->employee_code);
    }

    public function test_highbrow_platform_admin_can_view_all_approved_employees_across_companies(): void
    {
        // Highbrow Technologies Company & Admin
        $highbrow = Company::firstOrCreate(
            ['slug' => 'highbrow-technologies'],
            [
                'name' => 'Highbrow Technologies',
                'subdomain' => 'highbrow',
                'official_email' => 'admin@highbrowhr.com',
                'is_active' => true,
            ]
        );

        $highbrowAdmin = User::factory()->create([
            'name' => 'Saurabh Verma',
            'email' => 'admin@highbrowhr.com',
            'role' => 'company_admin',
            'company_id' => $highbrow->id,
            'is_active' => true,
        ]);
        app(RolePermissionService::class)->syncLegacyRole($highbrowAdmin);

        // Employee from Saparito
        $sapEmp = Employee::create([
            'company_id' => $this->saparito->id,
            'employee_code' => 'SHS-EMP-0091',
            'first_name' => 'Nikhil',
            'last_name' => 'Khatate',
            'official_email' => 'nikhil@saparito.com',
            'mobile' => '9876500001',
            'ctc' => 500000.00,
            'employment_status' => 'active',
            'date_of_joining' => Carbon::today(),
        ]);

        // Employee from aRIPL
        $ariplEmp = Employee::create([
            'company_id' => $this->aripl->id,
            'employee_code' => 'ARIPL-EMP-0092',
            'first_name' => 'Sourabh',
            'last_name' => 'Maharaj',
            'official_email' => 'sourabh@aripl.com',
            'mobile' => '9876500002',
            'ctc' => 550000.00,
            'employment_status' => 'active',
            'date_of_joining' => Carbon::today(),
        ]);

        $tenant = Tenant::create([
            'name' => 'Highbrow Technologies',
            'slug' => 'highbrow-technologies-test',
            'allow_multiple_companies' => true,
            'is_active' => true,
        ]);
        $this->makeTenantAdmin($highbrowAdmin, [$highbrow, $this->saparito, $this->aripl], $tenant);

        // The dashboard and listings show only the selected company.
        $res = $this->actingAs($highbrowAdmin)
            ->withSession(['active_company_id' => $highbrow->id])
            ->get(route('employees.index'));
        $res->assertStatus(200);
        $res->assertDontSee('SHS-EMP-0091');
        $res->assertDontSee('ARIPL-EMP-0092');

        $res = $this->actingAs($highbrowAdmin)
            ->withSession(['active_company_id' => $this->saparito->id])
            ->get(route('employees.index', ['company_id' => $this->aripl->id]));
        $res->assertStatus(200);
        $res->assertSee('SHS-EMP-0091');
        $res->assertSee('Nikhil Khatate');
        $res->assertDontSee('ARIPL-EMP-0092');

        $res = $this->actingAs($highbrowAdmin)
            ->withSession(['active_company_id' => $this->aripl->id])
            ->get(route('employees.index'));
        $res->assertStatus(200);
        $res->assertSee('ARIPL-EMP-0092');
        $res->assertSee('Sourabh Maharaj');
    }

    public function test_add_new_employee_form_displays_only_the_active_company(): void
    {
        $highbrow = Company::firstOrCreate(
            ['slug' => 'highbrow-technologies'],
            ['name' => 'Highbrow Technologies', 'subdomain' => 'highbrow', 'official_email' => 'admin@highbrow.com', 'is_active' => true]
        );

        $res = $this->actingAs($this->saparitoAdmin)->get(route('employees.create'));
        $res->assertStatus(200);
        $res->assertSee('SAPARITO HOSPITALITY SERVICES');
        $res->assertDontSee('Highbrow Technologies');
    }

    public function test_can_add_employee_for_any_of_the_three_companies(): void
    {
        Storage::fake('local');

        $highbrow = Company::firstOrCreate(
            ['slug' => 'highbrow-technologies'],
            ['name' => 'Highbrow Technologies', 'subdomain' => 'highbrow', 'official_email' => 'admin@highbrow.com', 'is_active' => true]
        );
        $tenant = Tenant::create([
            'name' => 'Highbrow Technologies',
            'slug' => 'highbrow-technologies-create-test',
            'allow_multiple_companies' => true,
            'is_active' => true,
        ]);
        $this->makeTenantAdmin($this->saparitoAdmin, [$highbrow, $this->saparito, $this->aripl], $tenant);
        $highbrowDept = Department::firstOrCreate(
            ['company_id' => $highbrow->id, 'name' => 'Engineering'],
            ['code' => 'ENG', 'is_active' => true]
        );
        $highbrowDept->forceFill(['tenant_id' => $tenant->id])->saveQuietly();
        $role = Role::firstOrCreate(
            ['name' => 'Software Engineer', 'guard_name' => 'web'],
            ['company_id' => null]
        );

        // 1. Create employee for Highbrow
        $resHb = $this->actingAs($this->saparitoAdmin)->withSession(['active_company_id' => $highbrow->id])->post(route('employees.store'), [
            'company_id' => $highbrow->id,
            'department_id' => $highbrowDept->id,
            'role_id' => $role->id,
            'first_name' => 'Anil',
            'last_name' => 'Deshmukh',
            'gender' => 'Male',
            'date_of_birth' => '1992-05-15',
            'official_email' => 'anil.deshmukh@highbrowhr.com',
            'mobile' => '9812345678',
            'current_address' => 'Indiranagar, Bengaluru',
            'permanent_address' => 'Indiranagar, Bengaluru',
            'highest_education' => 'B.E. Computer Science',
            'date_of_joining' => Carbon::today()->format('Y-m-d'),
            'employment_status' => 'active',
            'ctc' => 800000,
            'aadhaar_number' => '1234 5678 9012',
            'declaration_accepted' => '1',
            'passport_photo' => UploadedFile::fake()->create('photo.jpg', 200, 'image/jpeg'),
            'digital_signature' => UploadedFile::fake()->create('signature.png', 200, 'image/png'),
            'aadhaar_card' => UploadedFile::fake()->create('aadhaar.pdf', 200, 'application/pdf'),
        ]);

        $resHb->assertRedirect();
        $hbEmp = Employee::where('official_email', 'anil.deshmukh@highbrowhr.com')->first();
        $this->assertNotNull($hbEmp);
        $this->assertEquals($highbrow->id, $hbEmp->company_id);
        $this->assertEquals('HT-0001', $hbEmp->employee_code);

        // 2. Create employee for aRIPL
        $ariplDept = Department::withoutGlobalScopes()
            ->where('company_id', $this->aripl->id)
            ->where('name', 'Operations')
            ->first();
        if (! $ariplDept) {
            $ariplDept = new Department([
                'company_id' => $this->aripl->id,
                'name' => 'Operations',
                'code' => 'OPS',
                'is_active' => true,
            ]);
            $ariplDept->forceFill(['tenant_id' => $tenant->id])->saveQuietly();
        }
        DB::table('departments')->where('id', $ariplDept->id)->update(['tenant_id' => $tenant->id]);

        $this->actingAs($this->saparitoAdmin)
            ->post(route('tenant.companies.switch', $this->aripl))
            ->assertRedirect(route('dashboard'));

        $resAripl = $this->actingAs($this->saparitoAdmin)->withSession(['active_company_id' => $this->aripl->id])->post(route('employees.store'), [
            'company_id' => $this->aripl->id,
            'department_id' => $ariplDept->id,
            'role_id' => $role->id,
            'first_name' => 'Rohit',
            'last_name' => 'Verma',
            'gender' => 'Male',
            'date_of_birth' => '1990-08-20',
            'official_email' => 'rohit.verma@aripl.com',
            'mobile' => '9876543210',
            'current_address' => 'Nariman Point, Mumbai',
            'permanent_address' => 'Nariman Point, Mumbai',
            'highest_education' => 'MBA Operations',
            'date_of_joining' => Carbon::today()->format('Y-m-d'),
            'employment_status' => 'probation',
            'ctc' => 950000,
            'aadhaar_number' => '9876 5432 1098',
            'declaration_accepted' => '1',
            'passport_photo' => UploadedFile::fake()->create('photo.jpg', 200, 'image/jpeg'),
            'digital_signature' => UploadedFile::fake()->create('signature.png', 200, 'image/png'),
            'aadhaar_card' => UploadedFile::fake()->create('aadhaar.pdf', 200, 'application/pdf'),
        ]);

        $resAripl->assertRedirect();
        $ariplEmp = Employee::where('official_email', 'rohit.verma@aripl.com')->first();
        $this->assertNotNull($ariplEmp);
        $this->assertEquals($this->aripl->id, $ariplEmp->company_id);
        $this->assertEquals('ARIPL-0001', $ariplEmp->employee_code);
    }

    public function test_add_new_employee_form_does_not_contain_suggested_id_or_employee_code_input(): void
    {
        $response = $this->actingAs($this->saparitoAdmin)->get(route('employees.create'));

        $response->assertStatus(200);
        $response->assertDontSee('Suggested ID:');
        $response->assertDontSee('name="employee_code"', false);
    }

    public function test_add_new_employee_form_contains_visible_document_upload_inputs(): void
    {
        $response = $this->actingAs($this->saparitoAdmin)->get(route('employees.create'));

        $response->assertStatus(200);
        $response->assertSee('name="passport_photo"', false);
        $response->assertSee('name="digital_signature"', false);
        $response->assertSee('name="aadhaar_card"', false);
        $response->assertSee('name="pan_card"', false);
        $response->assertSee('name="bank_passbook"', false);
        $response->assertSee('name="salary_slips"', false);
        $response->assertDontSee('x-show="!tempDocs', false);
    }

    public function test_automatic_employee_code_generation_formats_and_isolated_sequences(): void
    {
        $highbrow = Company::firstOrCreate(
            ['slug' => 'highbrow-technologies'],
            ['name' => 'Highbrow Technologies', 'subdomain' => 'highbrow', 'official_email' => 'admin@highbrow.com', 'is_active' => true]
        );

        // Verify initial code per company
        $this->assertEquals('HT-0001', Employee::generateUniqueCode($highbrow->id));
        $this->assertEquals('SHS-0001', Employee::generateUniqueCode($this->saparito->id));
        $this->assertEquals('ARIPL-0001', Employee::generateUniqueCode($this->aripl->id));

        // Create HT-0001
        Employee::create([
            'company_id' => $highbrow->id,
            'employee_code' => 'HT-0001',
            'first_name' => 'Admin',
            'last_name' => 'Highbrow',
            'official_email' => 'admin.ht@highbrowhr.com',
            'mobile' => '9800011122',
            'date_of_joining' => Carbon::today(),
            'ctc' => 800000,
            'employment_status' => 'active',
        ]);

        // Creating employee in Highbrow advances Highbrow sequence to HT-0002 without affecting SHS or ARIPL
        $this->assertEquals('HT-0002', Employee::generateUniqueCode($highbrow->id));
        $this->assertEquals('SHS-0001', Employee::generateUniqueCode($this->saparito->id));
        $this->assertEquals('ARIPL-0001', Employee::generateUniqueCode($this->aripl->id));

        // Create SHS-0001
        Employee::create([
            'company_id' => $this->saparito->id,
            'employee_code' => 'SHS-0001',
            'first_name' => 'Admin',
            'last_name' => 'Saparito',
            'official_email' => 'admin.shs@saparitohospitality.com',
            'mobile' => '9800011133',
            'date_of_joining' => Carbon::today(),
            'ctc' => 750000,
            'employment_status' => 'active',
        ]);

        $this->assertEquals('HT-0002', Employee::generateUniqueCode($highbrow->id));
        $this->assertEquals('SHS-0002', Employee::generateUniqueCode($this->saparito->id));
        $this->assertEquals('ARIPL-0001', Employee::generateUniqueCode($this->aripl->id));
    }

    public function test_store_employee_automatically_generates_id_ignoring_any_submitted_code(): void
    {
        Storage::fake('local');

        $role = Role::firstOrCreate(
            ['name' => 'Tech Lead', 'guard_name' => 'web'],
            ['company_id' => null, 'description' => 'Role for Tech Lead']
        );

        $payload = [
            'company_id' => $this->saparito->id,
            'department_id' => $this->saparitoDept->id,
            'role_id' => $role->id,
            'employee_code' => 'ATTEMPTED-OVERRIDE-999',
            'first_name' => 'Sneha',
            'last_name' => 'Patil',
            'gender' => 'Female',
            'date_of_birth' => '1996-05-15',
            'official_email' => 'sneha.patil@saparito.com',
            'personal_email' => 'sneha.p@gmail.com',
            'mobile' => '9988776655',
            'current_address' => 'Koregaon Park, Pune',
            'permanent_address' => 'Koregaon Park, Pune',
            'highest_education' => 'B.Tech IT',
            'date_of_joining' => Carbon::today()->format('Y-m-d'),
            'employment_status' => 'active',
            'ctc' => 900000,
            'medical_details' => 'None',
            'aadhaar_number' => '5544 3322 1100',
            'declaration_accepted' => '1',
            'passport_photo' => UploadedFile::fake()->create('photo.jpg', 200, 'image/jpeg'),
            'digital_signature' => UploadedFile::fake()->create('signature.png', 200, 'image/png'),
            'aadhaar_card' => UploadedFile::fake()->create('aadhaar.pdf', 200, 'application/pdf'),
        ];

        $res = $this->actingAs($this->saparitoAdmin)->post(route('employees.store'), $payload);
        $res->assertRedirect();

        $employee = Employee::where('official_email', 'sneha.patil@saparito.com')->first();
        $this->assertNotNull($employee);
        $this->assertNotEquals('ATTEMPTED-OVERRIDE-999', $employee->employee_code);
        $this->assertMatchesRegularExpression('/^SHS-\d{4}$/', $employee->employee_code);
    }

    public function test_aripl_employee_creation_rejects_foreign_department_ids(): void
    {
        Storage::fake('local');

        $highbrow = Company::firstOrCreate(
            ['slug' => 'highbrow-technologies'],
            ['name' => 'Highbrow Technologies', 'subdomain' => 'highbrow', 'official_email' => 'admin@highbrow.com', 'is_active' => true]
        );
        $tenant = Tenant::create([
            'name' => 'Highbrow Technologies',
            'slug' => 'highbrow-technologies-finance-test',
            'allow_multiple_companies' => true,
            'is_active' => true,
        ]);
        $this->makeTenantAdmin($this->saparitoAdmin, [$highbrow, $this->saparito, $this->aripl], $tenant);

        $hbFinance = Department::firstOrCreate(
            ['company_id' => $highbrow->id, 'name' => 'Finance & Accounts'],
            ['code' => 'FIN', 'is_active' => true]
        );

        $ariplFinance = Department::firstOrCreate(
            ['company_id' => $this->aripl->id, 'name' => 'Finance & Accounts'],
            ['code' => 'FIN', 'is_active' => true]
        );
        $hbFinance->forceFill(['tenant_id' => $tenant->id])->saveQuietly();
        $ariplFinance->forceFill(['tenant_id' => $tenant->id])->saveQuietly();

        $role = Role::firstOrCreate(
            ['name' => 'Accountant', 'guard_name' => 'web'],
            ['company_id' => null, 'description' => 'Role for Accountant']
        );

        // 1. Direct submit with aRIPL's own department ID
        $payload1 = [
            'company_id' => $this->aripl->id,
            'department_id' => $ariplFinance->id,
            'role_id' => $role->id,
            'first_name' => 'Kavita',
            'last_name' => 'Shah',
            'gender' => 'Female',
            'date_of_birth' => '1992-04-10',
            'official_email' => 'kavita.shah@aripl.com',
            'mobile' => '9811122233',
            'current_address' => 'Andheri East, Mumbai',
            'permanent_address' => 'Andheri East, Mumbai',
            'highest_education' => 'Chartered Accountant',
            'date_of_joining' => Carbon::today()->format('Y-m-d'),
            'employment_status' => 'active',
            'ctc' => 1200000,
            'aadhaar_number' => '1122 3344 5566',
            'declaration_accepted' => '1',
            'passport_photo' => UploadedFile::fake()->create('photo.jpg', 200, 'image/jpeg'),
            'digital_signature' => UploadedFile::fake()->create('signature.png', 200, 'image/png'),
            'aadhaar_card' => UploadedFile::fake()->create('aadhaar.pdf', 200, 'application/pdf'),
        ];

        $res1 = $this->actingAs($this->saparitoAdmin)->withSession(['active_company_id' => $this->aripl->id])->post(route('employees.store'), $payload1);
        $res1->assertRedirect();

        $emp1 = Employee::where('official_email', 'kavita.shah@aripl.com')->first();
        $this->assertNotNull($emp1);
        $this->assertEquals($this->aripl->id, $emp1->company_id);
        $this->assertEquals($ariplFinance->id, $emp1->department_id);

        // 2. Submit with Highbrow's Finance department ID while selecting aRIPL (testing defensive cross-company remap)
        $payload2 = [
            'company_id' => $this->aripl->id,
            'department_id' => $hbFinance->id, // Accidental Highbrow ID
            'role_id' => $role->id,
            'first_name' => 'Prakash',
            'last_name' => 'Mehta',
            'gender' => 'Male',
            'date_of_birth' => '1989-11-20',
            'official_email' => 'prakash.mehta@aripl.com',
            'mobile' => '9822233344',
            'current_address' => 'Bandra West, Mumbai',
            'permanent_address' => 'Bandra West, Mumbai',
            'highest_education' => 'M.Com',
            'date_of_joining' => Carbon::today()->format('Y-m-d'),
            'employment_status' => 'active',
            'ctc' => 850000,
            'aadhaar_number' => '6655 4433 2211',
            'declaration_accepted' => '1',
            'passport_photo' => UploadedFile::fake()->create('photo2.jpg', 200, 'image/jpeg'),
            'digital_signature' => UploadedFile::fake()->create('sig2.png', 200, 'image/png'),
            'aadhaar_card' => UploadedFile::fake()->create('aadhaar2.pdf', 200, 'application/pdf'),
        ];

        $res2 = $this->actingAs($this->saparitoAdmin)->withSession(['active_company_id' => $this->aripl->id])->post(route('employees.store'), $payload2);
        $res2->assertRedirect();

        $emp2 = Employee::where('official_email', 'prakash.mehta@aripl.com')->first();
        $this->assertNull($emp2);
        $res2->assertSessionHasErrors('department_id');
    }

    public function test_failed_validation_persists_uploaded_documents_in_session_and_allows_resubmission(): void
    {
        Storage::fake('local');

        $role = Role::firstOrCreate(
            ['name' => 'Operations Analyst', 'guard_name' => 'web'],
            ['company_id' => null, 'description' => 'Role for Operations Analyst']
        );

        // Step 1: Submit form with files, but intentionally invalid mobile number to trigger validation failure
        $failingPayload = [
            'company_id' => $this->saparito->id,
            'department_id' => $this->saparitoDept->id,
            'role_id' => $role->id,
            'first_name' => 'Ramesh',
            'last_name' => 'Powel',
            'gender' => 'Male',
            'date_of_birth' => '1991-03-22',
            'official_email' => 'ramesh.powel@saparito.com',
            'mobile' => '', // Fails validation: required
            'current_address' => 'Dharavi, Mumbai',
            'permanent_address' => 'Dharavi, Mumbai',
            'highest_education' => 'B.Com',
            'date_of_joining' => Carbon::today()->format('Y-m-d'),
            'employment_status' => 'active',
            'ctc' => 600000,
            'medical_details' => 'No known allergies or chronic conditions.',
            'aadhaar_number' => '9988 1122 3344',
            'declaration_accepted' => '1',
            'passport_photo' => UploadedFile::fake()->create('ramesh_photo.jpg', 200, 'image/jpeg'),
            'digital_signature' => UploadedFile::fake()->create('ramesh_sig.png', 200, 'image/png'),
            'aadhaar_card' => UploadedFile::fake()->create('ramesh_aadhaar.pdf', 200, 'application/pdf'),
        ];

        $res1 = $this->actingAs($this->saparitoAdmin)->post(route('employees.store'), $failingPayload);
        $res1->assertSessionHasErrors(['mobile']);

        // Assert files are safely stashed in session and temp storage
        $res1->assertSessionHas('temp_emp_docs');
        $tempDocs = session('temp_emp_docs');
        $this->assertArrayHasKey('passport_photo', $tempDocs);
        $this->assertArrayHasKey('digital_signature', $tempDocs);
        $this->assertArrayHasKey('aadhaar_card', $tempDocs);
        $this->assertEquals('ramesh_photo.jpg', $tempDocs['passport_photo']['file_name']);

        // Step 2: Resubmit with corrected mobile number and WITHOUT re-uploading the documents
        $successPayload = [
            'company_id' => $this->saparito->id,
            'department_id' => $this->saparitoDept->id,
            'role_id' => $role->id,
            'first_name' => 'Ramesh',
            'last_name' => 'Powel',
            'gender' => 'Male',
            'date_of_birth' => '1991-03-22',
            'official_email' => 'ramesh.powel@saparito.com',
            'mobile' => '9899988877', // Fixed mobile number
            'current_address' => 'Dharavi, Mumbai',
            'permanent_address' => 'Dharavi, Mumbai',
            'highest_education' => 'B.Com',
            'date_of_joining' => Carbon::today()->format('Y-m-d'),
            'employment_status' => 'active',
            'ctc' => 600000,
            'medical_details' => 'No known allergies or chronic conditions.',
            'aadhaar_number' => '9988 1122 3344',
            'declaration_accepted' => '1',
            // Notice: NO file uploads sent in this request!
        ];

        $res2 = $this->actingAs($this->saparitoAdmin)->post(route('employees.store'), $successPayload);
        $res2->assertRedirect();
        $res2->assertSessionHasNoErrors();

        $employee = Employee::where('official_email', 'ramesh.powel@saparito.com')->first();
        $this->assertNotNull($employee);
        $this->assertEquals('Ramesh', $employee->first_name);

        // Check that documents were copied into candidate permanent storage
        $candidate = $employee->candidate;
        $this->assertNotNull($candidate);
        $this->assertEquals(3, $candidate->documents()->count());
        $this->assertTrue($candidate->documents()->where('document_type', 'passport_photo')->exists());
        $this->assertTrue($candidate->documents()->where('document_type', 'digital_signature')->exists());
        $this->assertTrue($candidate->documents()->where('document_type', 'aadhaar_card')->exists());

        // Session temp docs must be cleared after successful employee creation
        $this->assertFalse(session()->has('temp_emp_docs'));
    }

    public function test_temp_upload_and_remove_endpoints(): void
    {
        Storage::fake('local');

        // Test Upload
        $file = UploadedFile::fake()->create('test_upload.jpg', 300, 'image/jpeg');
        $uploadRes = $this->actingAs($this->saparitoAdmin)->postJson(route('employees.temp_upload_document'), [
            'document_type' => 'passport_photo',
            'file' => $file,
        ]);

        $uploadRes->assertStatus(200);
        $uploadRes->assertJson([
            'success' => true,
            'document_type' => 'passport_photo',
            'file_name' => 'test_upload.jpg',
        ]);

        $this->assertTrue(session()->has('temp_emp_docs.passport_photo'));

        // Test Remove
        $removeRes = $this->actingAs($this->saparitoAdmin)->postJson(route('employees.temp_remove_document'), [
            'document_type' => 'passport_photo',
        ]);

        $removeRes->assertStatus(200);
        $removeRes->assertJson(['success' => true]);
        $this->assertFalse(session()->has('temp_emp_docs.passport_photo'));
    }

    /**
     * @param  list<Company>  $companies
     */
    private function makeTenantAdmin(User $user, array $companies, Tenant $tenant): void
    {
        foreach ($companies as $index => $company) {
            $company->forceFill([
                'tenant_id' => $tenant->id,
                'is_default' => $index === 0,
            ])->saveQuietly();

            foreach ([
                'departments', 'designations', 'employees', 'candidates', 'employee_shifts',
                'attendance_records', 'attendance_punches', 'attendance_adjustments', 'daily_status_reports',
            ] as $tableName) {
                if (Schema::hasTable($tableName)
                    && Schema::hasColumn($tableName, 'tenant_id')) {
                    DB::table($tableName)->where('company_id', $company->id)->update(['tenant_id' => $tenant->id]);
                }
            }
        }

        $user->forceFill([
            'tenant_id' => $tenant->id,
            'is_tenant_admin' => true,
        ])->saveQuietly();

        foreach ($companies as $company) {
            DB::table('company_user')->insertOrIgnore([
                'tenant_id' => $tenant->id,
                'company_id' => $company->id,
                'user_id' => $user->id,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        $rolePermissionService = app(RolePermissionService::class);
        foreach ($companies as $company) {
            if ((int) $company->id !== (int) $user->company_id) {
                $rolePermissionService->copyUserTeamAssignments(
                    $user,
                    (int) $user->company_id,
                    (int) $company->id,
                    (int) $tenant->id,
                );
            }
        }
    }
}
