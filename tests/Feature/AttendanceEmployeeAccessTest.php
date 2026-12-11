<?php

namespace Tests\Feature;

use App\Models\AttendanceRecord;
use App\Models\Company;
use App\Models\Employee;
use App\Models\Location;
use App\Models\Role;
use App\Models\User;
use App\Services\RolePermissionService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class AttendanceEmployeeAccessTest extends TestCase
{
    use RefreshDatabase;

    private Company $company;

    private Location $location;

    private User $employeeUser;

    private Employee $employee;

    private User $otherEmployeeUser;

    private Employee $otherEmployee;

    private User $hrUser;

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

        $this->location = Location::create([
            'company_id' => $this->company->id,
            'name' => 'Corporate Office',
            'code' => 'CORP-01',
            'latitude' => 18.5679,
            'longitude' => 73.9143,
            'geofence_radius_meters' => 150,
            'is_active' => true,
        ]);

        // 1. Employee 1 (has Employee role -> attendance.view only)
        $this->employeeUser = User::create([
            'name' => 'Nikhil Khatate',
            'email' => 'nikhil@highbrow.com',
            'password' => Hash::make('Password@123'),
            'company_id' => $this->company->id,
            'role' => 'employee',
            'is_active' => true,
        ]);
        $this->employeeUser->assignRole('Employee');

        $this->employee = Employee::create([
            'company_id' => $this->company->id,
            'user_id' => $this->employeeUser->id,
            'location_id' => $this->location->id,
            'employee_code' => 'EMP-0001',
            'first_name' => 'Nikhil',
            'last_name' => 'Khatate',
            'official_email' => 'nikhil@highbrow.com',
            'mobile' => '9876543210',
            'ctc' => 500000.00,
            'employment_status' => 'active',
            'date_of_joining' => '2026-01-01',
        ]);

        // 2. Employee 2
        $this->otherEmployeeUser = User::create([
            'name' => 'Rahul Sharma',
            'email' => 'rahul@highbrow.com',
            'password' => Hash::make('Password@123'),
            'company_id' => $this->company->id,
            'role' => 'employee',
            'is_active' => true,
        ]);
        $this->otherEmployeeUser->assignRole('Employee');

        $this->otherEmployee = Employee::create([
            'company_id' => $this->company->id,
            'user_id' => $this->otherEmployeeUser->id,
            'location_id' => $this->location->id,
            'employee_code' => 'EMP-0002',
            'first_name' => 'Rahul',
            'last_name' => 'Sharma',
            'official_email' => 'rahul@highbrow.com',
            'mobile' => '9876543211',
            'ctc' => 450000.00,
            'employment_status' => 'active',
            'date_of_joining' => '2026-01-01',
        ]);

        // 3. HR Manager (has attendance.view_all)
        $this->hrUser = User::create([
            'name' => 'Jaya Jaiswal',
            'email' => 'hr@highbrow.com',
            'password' => Hash::make('Password@123'),
            'company_id' => $this->company->id,
            'role' => 'hr_manager',
            'is_active' => true,
        ]);
        $this->hrUser->assignRole('HR Manager');
    }

    public function test_employee_with_attendance_view_can_access_own_attendance_dashboard(): void
    {
        $today = Carbon::today()->toDateString();

        AttendanceRecord::create([
            'company_id' => $this->company->id,
            'employee_id' => $this->employee->id,
            'location_id' => $this->location->id,
            'attendance_date' => $today,
            'check_in_at' => Carbon::today()->setTime(9, 45),
            'attendance_status' => 'present',
            'verification_status' => 'verified',
        ]);

        AttendanceRecord::create([
            'company_id' => $this->company->id,
            'employee_id' => $this->otherEmployee->id,
            'location_id' => $this->location->id,
            'attendance_date' => $today,
            'check_in_at' => Carbon::today()->setTime(10, 0),
            'attendance_status' => 'present',
            'verification_status' => 'verified',
        ]);

        $response = $this->actingAs($this->employeeUser)->get(route('attendance.dashboard', ['date' => $today]));
        $response->assertOk();
        $response->assertSee('My Daily Attendance');
        $response->assertSee('EMP-0001');
        $response->assertDontSee('EMP-0002');
        $response->assertDontSee('Rahul Sharma');
    }

    public function test_employee_can_view_own_record_details_but_not_other_employees_record(): void
    {
        $today = Carbon::today()->toDateString();

        $ownRecord = AttendanceRecord::create([
            'company_id' => $this->company->id,
            'employee_id' => $this->employee->id,
            'location_id' => $this->location->id,
            'attendance_date' => $today,
            'check_in_at' => Carbon::today()->setTime(9, 45),
            'attendance_status' => 'present',
            'verification_status' => 'verified',
        ]);

        $otherRecord = AttendanceRecord::create([
            'company_id' => $this->company->id,
            'employee_id' => $this->otherEmployee->id,
            'location_id' => $this->location->id,
            'attendance_date' => $today,
            'check_in_at' => Carbon::today()->setTime(10, 0),
            'attendance_status' => 'present',
            'verification_status' => 'verified',
        ]);

        $this->actingAs($this->employeeUser)
            ->getJson(route('attendance.records.show', $ownRecord))
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('record.employee_code', 'EMP-0001');

        $this->actingAs($this->employeeUser)
            ->getJson(route('attendance.records.show', $otherRecord))
            ->assertForbidden();
    }

    public function test_employee_can_view_own_attendance_selfie_photo_with_fresh_permission_team_context(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('attendance_photos/1/test_in.jpg', 'fake-jpeg-bytes');
        Storage::disk('local')->put('attendance_photos/1/other_in.jpg', 'other-jpeg-bytes');

        $today = Carbon::today()->toDateString();

        $ownRecord = AttendanceRecord::create([
            'company_id' => $this->company->id,
            'employee_id' => $this->employee->id,
            'location_id' => $this->location->id,
            'attendance_date' => $today,
            'check_in_at' => Carbon::today()->setTime(9, 45),
            'check_in_photo_path' => 'attendance_photos/1/test_in.jpg',
            'attendance_status' => 'present',
            'verification_status' => 'verified',
        ]);

        $otherRecord = AttendanceRecord::create([
            'company_id' => $this->company->id,
            'employee_id' => $this->otherEmployee->id,
            'location_id' => $this->location->id,
            'attendance_date' => $today,
            'check_in_at' => Carbon::today()->setTime(10, 0),
            'check_in_photo_path' => 'attendance_photos/1/other_in.jpg',
            'attendance_status' => 'present',
            'verification_status' => 'verified',
        ]);

        // Simulate a fresh web worker where Spatie's team ID starts as null
        setPermissionsTeamId(null);
        $freshEmployeeUser = User::findOrFail($this->employeeUser->id);

        $this->actingAs($freshEmployeeUser)
            ->get(route('attendance.photo', [$ownRecord, 'check_in']))
            ->assertOk();

        // Still blocked from viewing another employee's selfie
        setPermissionsTeamId(null);
        $this->actingAs(User::findOrFail($this->employeeUser->id))
            ->get(route('attendance.photo', [$otherRecord, 'check_in']))
            ->assertForbidden();
    }

    public function test_user_without_attendance_permissions_gets_forbidden(): void
    {
        $noAttendanceRole = Role::create([
            'name' => 'No Attendance Staff',
            'guard_name' => 'web',
            'company_id' => $this->company->id,
            'is_system' => false,
        ]);
        $noAttendanceRole->syncPermissions(['dashboard.view']);

        $restrictedUser = User::create([
            'name' => 'Restricted User',
            'email' => 'restricted@highbrow.com',
            'password' => Hash::make('Password@123'),
            'company_id' => $this->company->id,
            'role' => 'employee',
            'is_active' => true,
        ]);
        $restrictedUser->assignRole($noAttendanceRole);

        $this->actingAs($restrictedUser)
            ->get(route('attendance.dashboard'))
            ->assertForbidden();
    }

    public function test_hr_manager_with_view_all_sees_all_employees(): void
    {
        $today = Carbon::today()->toDateString();

        AttendanceRecord::create([
            'company_id' => $this->company->id,
            'employee_id' => $this->employee->id,
            'location_id' => $this->location->id,
            'attendance_date' => $today,
            'check_in_at' => Carbon::today()->setTime(9, 45),
            'attendance_status' => 'present',
            'verification_status' => 'verified',
        ]);

        AttendanceRecord::create([
            'company_id' => $this->company->id,
            'employee_id' => $this->otherEmployee->id,
            'location_id' => $this->location->id,
            'attendance_date' => $today,
            'check_in_at' => Carbon::today()->setTime(10, 0),
            'attendance_status' => 'present',
            'verification_status' => 'verified',
        ]);

        $response = $this->actingAs($this->hrUser)->get(route('attendance.dashboard', ['date' => $today]));
        $response->assertOk();
        $response->assertSee('Attendance Dashboard');
        $response->assertSee('EMP-0001');
        $response->assertSee('EMP-0002');
    }
}
