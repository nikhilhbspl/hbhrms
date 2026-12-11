<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\CompanyLocation;
use App\Models\Department;
use App\Models\Employee;
use App\Models\Location;
use App\Models\Role;
use App\Models\User;
use App\Services\RolePermissionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class EmployeeLocationAssignmentTest extends TestCase
{
    use RefreshDatabase;

    private Company $saparito;

    private Company $aripl;

    private Department $saparitoDept;

    private Location $saparitoShopA;

    private Location $saparitoShopB;

    private Location $ariplOffice;

    private User $hrAdmin;

    private Employee $saparitoEmployee;

    private Role $employeeRole;

    protected function setUp(): void
    {
        parent::setUp();

        app(PermissionRegistrar::class)->forgetCachedPermissions();
        $rolePermissionService = app(RolePermissionService::class);
        $rolePermissionService->syncPermissionsCatalog();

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

        setPermissionsTeamId($this->saparito->id);
        $rolePermissionService->provisionCompanyRoles($this->saparito);
        $rolePermissionService->provisionCompanyRoles($this->aripl);

        $this->employeeRole = Role::where('name', 'Employee')->firstOrFail();

        $this->saparitoDept = Department::firstOrCreate(
            ['company_id' => $this->saparito->id, 'name' => 'Hospitality & Guest Services'],
            ['code' => 'HGS', 'is_active' => true]
        );

        $this->saparitoShopA = Location::firstOrCreate(
            ['code' => 'SHS-KP'],
            ['name' => 'Saparito Koregaon Park', 'city' => 'Pune', 'is_active' => true]
        );

        $this->saparitoShopB = Location::firstOrCreate(
            ['code' => 'SHS-BN'],
            ['name' => 'Saparito Baner Outlet', 'city' => 'Pune', 'is_active' => true]
        );

        $this->ariplOffice = Location::firstOrCreate(
            ['code' => 'ARIPL-HQ'],
            ['name' => 'aRIPL Corporate HQ', 'city' => 'Mumbai', 'is_active' => true]
        );

        CompanyLocation::firstOrCreate(
            ['company_id' => $this->saparito->id, 'location_id' => $this->saparitoShopA->id],
            ['is_primary' => true, 'is_active' => true]
        );

        CompanyLocation::firstOrCreate(
            ['company_id' => $this->saparito->id, 'location_id' => $this->saparitoShopB->id],
            ['is_primary' => false, 'is_active' => true]
        );

        CompanyLocation::firstOrCreate(
            ['company_id' => $this->aripl->id, 'location_id' => $this->ariplOffice->id],
            ['is_primary' => true, 'is_active' => true]
        );

        $this->hrAdmin = User::create([
            'name' => 'Super Admin',
            'email' => 'superadmin@highbrow.com',
            'password' => Hash::make('Password@123'),
            'role' => 'super_admin',
            'is_active' => true,
        ]);
        $rolePermissionService->syncLegacyRole($this->hrAdmin);

        $this->saparitoEmployee = Employee::create([
            'company_id' => $this->saparito->id,
            'department_id' => $this->saparitoDept->id,
            'role_id' => $this->employeeRole->id,
            'location_id' => $this->saparitoShopA->id,
            'employee_code' => 'SHS-0002',
            'first_name' => 'Aman',
            'last_name' => 'Bharti',
            'gender' => 'Male',
            'date_of_birth' => '2003-01-01',
            'official_email' => 'aman.bharti@saparito.com',
            'mobile' => '9236059642',
            'current_address' => 'Navi Peth Pune Maharashtra',
            'permanent_address' => 'Gonda Uttar Pradesh',
            'highest_education' => '12th Standard',
            'aadhaar_number' => '123456789012',
            'date_of_joining' => '2026-12-01',
            'ctc' => 300000,
            'employment_status' => 'active',
        ]);
    }

    public function test_edit_page_only_lists_locations_for_employees_company(): void
    {
        $response = $this->actingAs($this->hrAdmin)->get(route('employees.edit', $this->saparitoEmployee));
        $response->assertOk();
        $response->assertSee('Saparito Koregaon Park');
        $response->assertSee('Saparito Baner Outlet');
        $response->assertDontSee('aRIPL Corporate HQ');
    }

    public function test_can_assign_same_company_location_on_employee_update_and_view_on_profile(): void
    {
        $managerUser = User::factory()->create([
            'name' => 'Nisha Manager',
            'company_id' => $this->saparito->id,
            'employee_code' => 'SHS-MGR-003',
            'is_active' => true,
        ]);
        Employee::create([
            'company_id' => $this->saparito->id,
            'user_id' => $managerUser->id,
            'employee_code' => 'SHS-MGR-003',
            'first_name' => 'Nisha',
            'last_name' => 'Manager',
            'official_email' => 'nisha.manager3@saparito.com',
            'mobile' => '9999911113',
            'ctc' => 700000,
            'employment_status' => 'active',
            'date_of_joining' => '2026-12-01',
        ]);
        $this->saparitoEmployee->update(['reporting_manager_id' => $managerUser->id]);

        $editResponse = $this->actingAs($this->hrAdmin)->get(route('employees.edit', $this->saparitoEmployee));
        $editResponse->assertOk();
        $editResponse->assertSee('value="'.$managerUser->id.'" selected', false);

        $response = $this->actingAs($this->hrAdmin)->put(route('employees.update', $this->saparitoEmployee), [
            'department_id' => $this->saparitoDept->id,
            'role_id' => $this->employeeRole->id,
            'reporting_manager_id' => $managerUser->id,
            'location_id' => $this->saparitoShopB->id,
            'first_name' => 'Aman',
            'last_name' => 'Bharti',
            'gender' => 'Male',
            'date_of_birth' => '2003-01-01',
            'mobile' => '9236059642',
            'official_email' => 'aman.bharti@saparito.com',
            'date_of_joining' => '2026-12-01',
            'ctc' => 300000,
            'employment_status' => 'active',
            'current_address' => 'Navi Peth Pune Maharashtra',
            'permanent_address' => 'Gonda Uttar Pradesh',
            'highest_education' => '12th Standard',
            'aadhaar_number' => '123456789012',
        ]);

        $response->assertRedirect(route('employees.show', $this->saparitoEmployee));
        $this->assertDatabaseHas('employees', [
            'id' => $this->saparitoEmployee->id,
            'location_id' => $this->saparitoShopB->id,
            'reporting_manager_id' => $managerUser->id,
        ]);

        $showResponse = $this->actingAs($this->hrAdmin)->get(route('employees.show', $this->saparitoEmployee));
        $showResponse->assertOk();
        $showResponse->assertSee('Assigned Location');
        $showResponse->assertSee('Saparito Baner Outlet');
    }

    public function test_cannot_assign_another_companys_employee_as_reporting_manager(): void
    {
        $managerUser = User::factory()->create([
            'name' => 'aRIPL Manager',
            'company_id' => $this->aripl->id,
            'employee_code' => 'ARIPL-MGR-001',
            'is_active' => true,
        ]);
        Employee::create([
            'company_id' => $this->aripl->id,
            'user_id' => $managerUser->id,
            'employee_code' => 'ARIPL-MGR-001',
            'first_name' => 'Aarav',
            'last_name' => 'Manager',
            'official_email' => 'aarav.manager@aripl.com',
            'mobile' => '9999922222',
            'ctc' => 700000,
            'employment_status' => 'active',
            'date_of_joining' => '2026-12-01',
        ]);

        $response = $this->actingAs($this->hrAdmin)
            ->from(route('employees.edit', $this->saparitoEmployee))
            ->put(route('employees.update', $this->saparitoEmployee), [
                'department_id' => $this->saparitoDept->id,
                'role_id' => $this->employeeRole->id,
                'reporting_manager_id' => $managerUser->id,
                'first_name' => 'Aman',
                'last_name' => 'Bharti',
                'gender' => 'Male',
                'date_of_birth' => '2003-01-01',
                'mobile' => '9236059642',
                'official_email' => 'aman.bharti@saparito.com',
                'date_of_joining' => '2026-12-01',
                'ctc' => 300000,
                'employment_status' => 'active',
                'current_address' => 'Navi Peth Pune Maharashtra',
                'permanent_address' => 'Gonda Uttar Pradesh',
                'highest_education' => '12th Standard',
                'aadhaar_number' => '123456789012',
            ]);

        $response->assertSessionHasErrors('reporting_manager_id');
        $this->assertNull($this->saparitoEmployee->fresh()->reporting_manager_id);
    }

    public function test_cannot_assign_another_companys_location_to_employee(): void
    {
        $response = $this->actingAs($this->hrAdmin)
            ->from(route('employees.edit', $this->saparitoEmployee))
            ->put(route('employees.update', $this->saparitoEmployee), [
                'department_id' => $this->saparitoDept->id,
                'role_id' => $this->employeeRole->id,
                'location_id' => $this->ariplOffice->id,
                'first_name' => 'Aman',
                'last_name' => 'Bharti',
                'gender' => 'Male',
                'date_of_birth' => '2003-01-01',
                'mobile' => '9236059642',
                'official_email' => 'aman.bharti@saparito.com',
                'date_of_joining' => '2026-12-01',
                'ctc' => 300000,
                'employment_status' => 'active',
                'current_address' => 'Navi Peth Pune Maharashtra',
                'permanent_address' => 'Gonda Uttar Pradesh',
                'highest_education' => '12th Standard',
                'aadhaar_number' => '123456789012',
            ]);

        $response->assertSessionHasErrors('location_id');
        $this->assertDatabaseHas('employees', [
            'id' => $this->saparitoEmployee->id,
            'location_id' => $this->saparitoShopA->id,
        ]);
    }

    public function test_can_create_employee_with_company_scoped_location(): void
    {
        Storage::fake('local');

        $response = $this->actingAs($this->hrAdmin)->post(route('employees.store'), [
            'company_id' => $this->saparito->id,
            'department_id' => $this->saparitoDept->id,
            'role_id' => $this->employeeRole->id,
            'location_id' => $this->saparitoShopB->id,
            'first_name' => 'Rohan',
            'last_name' => 'Verma',
            'gender' => 'Male',
            'date_of_birth' => '1999-05-10',
            'mobile' => '9876543210',
            'official_email' => 'rohan.verma@saparito.com',
            'date_of_joining' => '2026-12-01',
            'ctc' => 400000,
            'employment_status' => 'active',
            'current_address' => 'Baner Pune',
            'permanent_address' => 'Baner Pune',
            'highest_education' => 'Graduate',
            'medical_details' => 'Fit',
            'aadhaar_number' => '123456789013',
            'passport_photo' => UploadedFile::fake()->create('photo.jpg', 50, 'image/jpeg'),
            'digital_signature' => UploadedFile::fake()->create('sig.png', 50, 'image/png'),
            'aadhaar_card' => UploadedFile::fake()->create('aadhaar.pdf', 100, 'application/pdf'),
            'declaration_accepted' => '1',
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('employees', [
            'official_email' => 'rohan.verma@saparito.com',
            'company_id' => $this->saparito->id,
            'location_id' => $this->saparitoShopB->id,
        ]);
    }

    public function test_create_page_provides_active_employees_per_company_for_reporting_manager_and_valid_alpine_x_data(): void
    {
        $saparitoManagerUser = User::factory()->create([
            'name' => 'Shankar Dawre',
            'company_id' => $this->saparito->id,
            'employee_code' => 'SHS-0001',
            'is_active' => true,
        ]);
        Employee::create([
            'company_id' => $this->saparito->id,
            'user_id' => $saparitoManagerUser->id,
            'employee_code' => 'SHS-0001',
            'first_name' => 'Shankar',
            'last_name' => 'Dawre',
            'official_email' => 'shankar@saparito.com',
            'mobile' => '9999933333',
            'ctc' => 700000,
            'employment_status' => 'active',
            'date_of_joining' => '2026-12-01',
        ]);

        $resignedUser = User::factory()->create([
            'name' => 'Exited Employee',
            'company_id' => $this->saparito->id,
            'employee_code' => 'SHS-0099',
            'is_active' => true,
        ]);
        Employee::create([
            'company_id' => $this->saparito->id,
            'user_id' => $resignedUser->id,
            'employee_code' => 'SHS-0099',
            'first_name' => 'Exited',
            'last_name' => 'Employee',
            'official_email' => 'exited@saparito.com',
            'mobile' => '9999933399',
            'ctc' => 500000,
            'employment_status' => 'resigned',
            'date_of_joining' => '2026-01-01',
        ]);

        $ariplManagerUser = User::factory()->create([
            'name' => 'Ichha Bhadange',
            'company_id' => $this->aripl->id,
            'employee_code' => 'ARIPL-0001',
            'is_active' => true,
        ]);
        Employee::create([
            'company_id' => $this->aripl->id,
            'user_id' => $ariplManagerUser->id,
            'employee_code' => 'ARIPL-0001',
            'first_name' => 'Ichha',
            'last_name' => 'Bhadange',
            'official_email' => 'ichha@aripl.com',
            'mobile' => '9999944444',
            'ctc' => 700000,
            'employment_status' => 'active',
            'date_of_joining' => '2026-12-01',
        ]);

        $response = $this->actingAs($this->hrAdmin)->get(route('employees.create', ['company_id' => $this->saparito->id]));
        $response->assertOk();

        $html = $response->getContent();
        $this->assertStringContainsString('x-data="employeeCreateManager({ selectedCompanyId: '.$this->saparito->id.' })"', $html);
        $this->assertStringContainsString('Shankar Dawre', $html);
        $this->assertStringContainsString('Ichha Bhadange', $html);
        $this->assertStringNotContainsString('Exited Employee', $html);
    }
}
