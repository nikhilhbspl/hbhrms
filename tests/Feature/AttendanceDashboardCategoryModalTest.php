<?php

namespace Tests\Feature;

use App\Models\AttendanceRecord;
use App\Models\Company;
use App\Models\Department;
use App\Models\Employee;
use App\Models\EmployeeFaceProfile;
use App\Models\Location;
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

class AttendanceDashboardCategoryModalTest extends TestCase
{
    use RefreshDatabase;

    private Tenant $tenant;

    private Company $companyA;

    private Company $companyB;

    private Department $deptA;

    private Department $deptB;

    private Location $officeA;

    private User $adminUser;

    private User $selfEmployeeUser;

    private Employee $presentEmp;

    private Employee $lateEmp;

    private Employee $inProgressEmp;

    private Employee $geofenceEmp;

    private Employee $absentEmp;

    private Employee $inactiveEmp;

    private string $today;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $roleService = app(RolePermissionService::class);
        $roleService->syncPermissionsCatalog();

        $this->today = Carbon::today()->toDateString();

        $this->tenant = Tenant::create([
            'name' => 'Modal Test Tenant',
            'slug' => 'modal-test-tenant-'.Str::lower(Str::random(6)),
            'allow_multiple_companies' => true,
            'is_active' => true,
        ]);

        $this->companyA = Company::create([
            'tenant_id' => $this->tenant->id,
            'name' => 'Alpha Corp',
            'slug' => 'alpha-corp-'.Str::lower(Str::random(6)),
            'subdomain' => 'alpha-'.Str::lower(Str::random(6)),
            'official_email' => 'alpha@example.com',
            'is_default' => true,
            'is_active' => true,
        ]);

        $this->companyB = Company::create([
            'tenant_id' => $this->tenant->id,
            'name' => 'Beta Services',
            'slug' => 'beta-services-'.Str::lower(Str::random(6)),
            'subdomain' => 'beta-'.Str::lower(Str::random(6)),
            'official_email' => 'beta@example.com',
            'is_default' => false,
            'is_active' => true,
        ]);

        setPermissionsTeamId($this->companyA->id);
        $roleService->provisionCompanyRoles($this->companyA);
        setPermissionsTeamId($this->companyB->id);
        $roleService->provisionCompanyRoles($this->companyB);

        setPermissionsTeamId($this->companyA->id);

        $this->deptA = Department::create([
            'company_id' => $this->companyA->id,
            'name' => 'Engineering',
            'code' => 'ENG',
            'is_active' => true,
        ]);

        $this->deptB = Department::create([
            'company_id' => $this->companyB->id,
            'name' => 'Operations',
            'code' => 'OPS',
            'is_active' => true,
        ]);

        $this->officeA = Location::create([
            'company_id' => $this->companyA->id,
            'tenant_id' => $this->tenant->id,
            'name' => 'Pune HQ',
            'code' => 'PNQ-HQ',
            'latitude' => 18.520430,
            'longitude' => 73.856744,
            'geofence_radius_meters' => 100,
            'is_active' => true,
        ]);

        $this->adminUser = User::create([
            'tenant_id' => $this->tenant->id,
            'company_id' => $this->companyA->id,
            'name' => 'Tenant Admin User',
            'email' => 'admin.'.Str::random(5).'@alpha.com',
            'password' => Hash::make('Password@123'),
            'role' => 'company_admin',
            'is_tenant_admin' => true,
            'is_active' => true,
        ]);
        $this->adminUser->assignRole('Tenant Admin');

        $this->presentEmp = $this->createEmployee($this->companyA, $this->deptA, 'EMP-001', 'Aarav', 'Sharma', 'active');
        $this->lateEmp = $this->createEmployee($this->companyA, $this->deptA, 'EMP-002', 'Priya', 'Patil', 'confirmed');
        $this->inProgressEmp = $this->createEmployee($this->companyB, $this->deptB, 'EMP-003', 'Rohan', 'Verma', 'probation');
        $this->geofenceEmp = $this->createEmployee($this->companyB, $this->deptB, 'EMP-004', 'Neha', 'Kulkarni', 'active');
        $this->absentEmp = $this->createEmployee($this->companyA, $this->deptA, 'EMP-005', 'Kiran', 'Desai', 'active');
        $this->inactiveEmp = $this->createEmployee($this->companyA, $this->deptA, 'EMP-999', 'Former', 'Staff', 'terminated');

        // Link a user to presentEmp for self-scoped employee testing
        $this->selfEmployeeUser = User::create([
            'tenant_id' => $this->tenant->id,
            'company_id' => $this->companyA->id,
            'name' => 'Aarav Sharma',
            'email' => 'aarav.self.'.Str::random(5).'@alpha.com',
            'password' => Hash::make('Password@123'),
            'role' => 'employee',
            'is_active' => true,
        ]);
        $this->selfEmployeeUser->assignRole('Employee');
        $this->presentEmp->update(['user_id' => $this->selfEmployeeUser->id]);

        // Give presentEmp an enrolled biometric face photo
        $facePhotoPath = "face_profiles/{$this->companyA->id}/aarav.jpg";
        Storage::disk('local')->put($facePhotoPath, 'JPEG_BINARY_DATA_1234567890');
        EmployeeFaceProfile::create([
            'company_id' => $this->companyA->id,
            'employee_id' => $this->presentEmp->id,
            'encrypted_embedding' => encrypt([0.1, 0.2, 0.3]),
            'model_version' => 'test-v1',
            'quality_score' => 0.95,
            'sample_photo_path' => $facePhotoPath,
            'is_active' => true,
            'registered_by' => $this->adminUser->id,
            'registered_at' => Carbon::now(),
        ]);

        // Attendance Records for today
        AttendanceRecord::create([
            'company_id' => $this->companyA->id,
            'employee_id' => $this->presentEmp->id,
            'location_id' => $this->officeA->id,
            'attendance_date' => $this->today,
            'check_in_at' => Carbon::today()->setTime(9, 15),
            'check_out_at' => Carbon::today()->setTime(18, 15),
            'check_in_latitude' => 18.520430,
            'check_in_longitude' => 73.856744,
            'check_in_status' => 'on_time',
            'attendance_status' => 'present',
            'verification_status' => 'verified',
        ]);

        AttendanceRecord::create([
            'company_id' => $this->companyA->id,
            'employee_id' => $this->lateEmp->id,
            'location_id' => $this->officeA->id,
            'attendance_date' => $this->today,
            'check_in_at' => Carbon::today()->setTime(10, 20),
            'check_in_latitude' => 18.520430,
            'check_in_longitude' => 73.856744,
            'check_in_status' => 'late',
            'late_minutes' => 50,
            'attendance_status' => 'late',
            'verification_status' => 'verified',
        ]);

        AttendanceRecord::create([
            'company_id' => $this->companyB->id,
            'employee_id' => $this->inProgressEmp->id,
            'location_id' => $this->officeA->id,
            'attendance_date' => $this->today,
            'check_in_at' => Carbon::today()->setTime(9, 5),
            'check_in_latitude' => 18.520430,
            'check_in_longitude' => 73.856744,
            'check_in_status' => 'on_time',
            'attendance_status' => 'in_progress',
            'verification_status' => 'verified',
        ]);

        // Coordinates far outside Pune HQ radius -> stays geofence_failed after recheck
        AttendanceRecord::create([
            'company_id' => $this->companyB->id,
            'employee_id' => $this->geofenceEmp->id,
            'location_id' => $this->officeA->id,
            'attendance_date' => $this->today,
            'check_in_at' => Carbon::today()->setTime(9, 25),
            'check_in_latitude' => 21.000000,
            'check_in_longitude' => 75.000000,
            'check_in_status' => 'on_time',
            'attendance_status' => 'present',
            'verification_status' => 'geofence_failed',
        ]);
    }

    public function test_dashboard_renders_clickable_cards_and_all_six_categories_match_counts(): void
    {
        $dashboard = $this->actingAs($this->adminUser)
            ->get(route('attendance.dashboard', ['date' => $this->today]));

        $dashboard->assertOk();
        $dashboard->assertSee("openCategoryModal('total')", false);
        $dashboard->assertSee("openCategoryModal('present')", false);
        $dashboard->assertSee("openCategoryModal('absent')", false);
        $dashboard->assertSee("openCategoryModal('late')", false);
        $dashboard->assertSee("openCategoryModal('in_progress')", false);
        $dashboard->assertSee("openCategoryModal('geofence')", false);
        $dashboard->assertSee('categoryEmployees');

        // 1. Total Staff (5 active; terminated EMP-999 excluded)
        $totalRes = $this->actingAs($this->adminUser)
            ->getJson(route('attendance.dashboard.category', ['category' => 'total', 'date' => $this->today]));
        $totalRes->assertOk()
            ->assertJson([
                'success' => true,
                'title' => 'Total Staff – Employee List',
                'category_total' => 5,
            ]);
        $this->assertEqualsCanonicalizing(
            ['EMP-001', 'EMP-002', 'EMP-003', 'EMP-004', 'EMP-005'],
            collect($totalRes->json('data'))->pluck('employee_code')->all()
        );

        // 2. Present Today (present, late, half_day -> Aarav, Priya, Neha = 3)
        $presentRes = $this->actingAs($this->adminUser)
            ->getJson(route('attendance.dashboard.category', ['category' => 'present', 'date' => $this->today]));
        $presentRes->assertOk()
            ->assertJson([
                'title' => 'Present Today – Employee List',
                'category_total' => 3,
            ]);
        $this->assertEqualsCanonicalizing(
            ['EMP-001', 'EMP-002', 'EMP-004'],
            collect($presentRes->json('data'))->pluck('employee_code')->all()
        );

        // 3. Absent (only Kiran Desai has no record today = 1)
        $absentRes = $this->actingAs($this->adminUser)
            ->getJson(route('attendance.dashboard.category', ['category' => 'absent', 'date' => $this->today]));
        $absentRes->assertOk()
            ->assertJson([
                'title' => 'Absent – Employee List',
                'category_total' => 1,
            ]);
        $this->assertSame(['EMP-005'], collect($absentRes->json('data'))->pluck('employee_code')->all());

        // 4. Late Arrivals (Priya Patil = 1)
        $lateRes = $this->actingAs($this->adminUser)
            ->getJson(route('attendance.dashboard.category', ['category' => 'late', 'date' => $this->today]));
        $lateRes->assertOk()
            ->assertJson([
                'title' => 'Late Arrivals – Employee List',
                'category_total' => 1,
            ]);
        $this->assertSame(['EMP-002'], collect($lateRes->json('data'))->pluck('employee_code')->all());

        // 5. In Progress (Rohan Verma = 1)
        $inProgressRes = $this->actingAs($this->adminUser)
            ->getJson(route('attendance.dashboard.category', ['category' => 'in_progress', 'date' => $this->today]));
        $inProgressRes->assertOk()
            ->assertJson([
                'title' => 'In Progress – Employee List',
                'category_total' => 1,
            ]);
        $this->assertSame(['EMP-003'], collect($inProgressRes->json('data'))->pluck('employee_code')->all());

        // 6. Geofence Flag (Neha Kulkarni = 1)
        $geofenceRes = $this->actingAs($this->adminUser)
            ->getJson(route('attendance.dashboard.category', ['category' => 'geofence', 'date' => $this->today]));
        $geofenceRes->assertOk()
            ->assertJson([
                'title' => 'Geofence Flag – Employee List',
                'category_total' => 1,
            ]);
        $this->assertSame(['EMP-004'], collect($geofenceRes->json('data'))->pluck('employee_code')->all());
    }

    public function test_employee_photo_url_streams_when_present_and_falls_back_to_initials_when_missing(): void
    {
        $res = $this->actingAs($this->adminUser)
            ->getJson(route('attendance.dashboard.category', ['category' => 'total', 'date' => $this->today]));

        $res->assertOk();
        $rows = collect($res->json('data'))->keyBy('employee_code');

        $aarav = $rows->get('EMP-001');
        $this->assertNotNull($aarav['photo_url']);
        $this->assertSame('AS', $aarav['initials']);
        $this->assertSame('Alpha Corp', $aarav['company_name']);

        $this->actingAs($this->adminUser)
            ->get($aarav['photo_url'])
            ->assertOk();

        $priya = $rows->get('EMP-002');
        $this->assertNull($priya['photo_url']);
        $this->assertSame('PP', $priya['initials']);
    }

    public function test_modal_search_pagination_company_filter_and_date_filter(): void
    {
        // Search by full name & code preserves category_total
        $searchByName = $this->actingAs($this->adminUser)
            ->getJson(route('attendance.dashboard.category', [
                'category' => 'total',
                'date' => $this->today,
                'search' => 'Aarav Sharma',
            ]));
        $searchByName->assertOk()
            ->assertJson([
                'category_total' => 5,
                'filtered_total' => 1,
            ]);
        $this->assertSame(['EMP-001'], collect($searchByName->json('data'))->pluck('employee_code')->all());

        $searchByCode = $this->actingAs($this->adminUser)
            ->getJson(route('attendance.dashboard.category', [
                'category' => 'total',
                'date' => $this->today,
                'search' => 'EMP-004',
            ]));
        $searchByCode->assertOk()
            ->assertJson(['filtered_total' => 1]);
        $this->assertSame(['EMP-004'], collect($searchByCode->json('data'))->pluck('employee_code')->all());

        // Filter by Company B only
        $companyFiltered = $this->actingAs($this->adminUser)
            ->getJson(route('attendance.dashboard.category', [
                'category' => 'total',
                'date' => $this->today,
                'company_id' => $this->companyB->id,
            ]));
        $companyFiltered->assertOk()
            ->assertJson([
                'category_total' => 2,
                'company_label' => 'Beta Services',
            ]);
        $this->assertEqualsCanonicalizing(
            ['EMP-003', 'EMP-004'],
            collect($companyFiltered->json('data'))->pluck('employee_code')->all()
        );

        // Switching to yesterday -> all 5 active employees are absent, 0 present
        $yesterday = Carbon::yesterday()->toDateString();
        $yesterdayAbsent = $this->actingAs($this->adminUser)
            ->getJson(route('attendance.dashboard.category', [
                'category' => 'absent',
                'date' => $yesterday,
            ]));
        $yesterdayAbsent->assertOk()
            ->assertJson(['category_total' => 5]);

        $yesterdayPresent = $this->actingAs($this->adminUser)
            ->getJson(route('attendance.dashboard.category', [
                'category' => 'present',
                'date' => $yesterday,
            ]));
        $yesterdayPresent->assertOk()
            ->assertJson(['category_total' => 0, 'data' => []]);

        // Add 8 more employees -> total 13 -> verify pagination (10 per page, 2 pages)
        for ($i = 10; $i < 18; $i++) {
            $this->createEmployee($this->companyA, $this->deptA, "EMP-0{$i}", "Staff{$i}", 'Member', 'active');
        }

        $page2 = $this->actingAs($this->adminUser)
            ->getJson(route('attendance.dashboard.category', [
                'category' => 'total',
                'date' => $this->today,
                'page' => 2,
            ]));
        $page2->assertOk()
            ->assertJson([
                'category_total' => 13,
                'pagination' => [
                    'current_page' => 2,
                    'last_page' => 2,
                    'per_page' => 10,
                    'total' => 13,
                ],
            ]);
        $this->assertCount(3, $page2->json('data'));
    }

    public function test_strict_tenant_and_employee_self_isolation(): void
    {
        // External tenant employee must never appear
        $externalTenant = Tenant::create([
            'name' => 'External Tenant',
            'slug' => 'external-att-'.Str::lower(Str::random(6)),
            'allow_multiple_companies' => false,
            'is_active' => true,
        ]);
        $externalCo = Company::create([
            'tenant_id' => $externalTenant->id,
            'name' => 'External Org',
            'slug' => 'external-org-'.Str::lower(Str::random(6)),
            'subdomain' => 'ext-att-'.Str::lower(Str::random(6)),
            'official_email' => 'ext@external.com',
            'is_default' => true,
            'is_active' => true,
        ]);
        $externalDept = Department::create([
            'company_id' => $externalCo->id,
            'name' => 'Sales',
            'code' => 'SLS',
            'is_active' => true,
        ]);
        $externalEmp = $this->createEmployee($externalCo, $externalDept, 'EXT-777', 'Outsider', 'Person', 'active');

        $adminCheck = $this->actingAs($this->adminUser)
            ->getJson(route('attendance.dashboard.category', [
                'category' => 'total',
                'company_id' => $externalCo->id,
                'date' => $this->today,
            ]));
        $adminCheck->assertOk();
        $this->assertNotContains('EXT-777', collect($adminCheck->json('data'))->pluck('employee_code')->all());

        $this->actingAs($this->adminUser)
            ->get(route('attendance.employees.photo', $externalEmp))
            ->assertNotFound();

        // Self-scoped Employee sees only themselves, cannot fetch another employee's photo
        $selfRes = $this->actingAs($this->selfEmployeeUser)
            ->getJson(route('attendance.dashboard.category', [
                'category' => 'total',
                'date' => $this->today,
            ]));
        $selfRes->assertOk()->assertJson(['category_total' => 1]);
        $this->assertSame(['EMP-001'], collect($selfRes->json('data'))->pluck('employee_code')->all());

        $this->actingAs($this->selfEmployeeUser)
            ->get(route('attendance.employees.photo', $this->lateEmp))
            ->assertForbidden();
    }

    private function createEmployee(Company $company, Department $department, string $code, string $first, string $last, string $status): Employee
    {
        return Employee::withoutGlobalScopes()->create([
            'company_id' => $company->id,
            'department_id' => $department->id,
            'employee_code' => $code,
            'first_name' => $first,
            'last_name' => $last,
            'official_email' => strtolower("{$code}.{$first}@example.com"),
            'mobile' => '98'.rand(10000000, 99999999),
            'ctc' => 500000,
            'employment_status' => $status,
            'date_of_joining' => '2026-01-01',
        ]);
    }
}
