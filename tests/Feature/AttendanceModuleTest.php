<?php

namespace Tests\Feature;

use App\Models\AttendanceRecord;
use App\Models\Company;
use App\Models\CompanyLocation;
use App\Models\Department;
use App\Models\Employee;
use App\Models\EmployeeFaceProfile;
use App\Models\EmployeeShift;
use App\Models\EmployeeShiftAssignment;
use App\Models\Location;
use App\Models\Role;
use App\Models\User;
use App\Services\AttendanceService;
use App\Services\RolePermissionService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class AttendanceModuleTest extends TestCase
{
    use RefreshDatabase;

    private Company $highbrow;

    private Company $saparito;

    private Company $aripl;

    private Location $sharedHeadOffice;

    private Location $saparitoShop;

    private EmployeeShift $generalShift;

    private EmployeeShift $overnightShift;

    private User $superAdmin;

    private User $saparitoAdmin;

    private User $ariplAdmin;

    private Employee $saparitoEmployee;

    private User $saparitoKioskUser;

    private Employee $ariplEmployee;

    private User $ariplKioskUser;

    protected function setUp(): void
    {
        parent::setUp();

        app(PermissionRegistrar::class)->forgetCachedPermissions();
        Storage::fake('local');

        // 1. Companies
        $this->highbrow = Company::firstOrCreate(
            ['slug' => 'highbrow-technologies'],
            [
                'name' => 'Highbrow Technologies',
                'subdomain' => 'highbrow',
                'official_email' => 'admin@highbrowhr.com',
                'is_active' => true,
            ]
        );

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
        $roleService = app(RolePermissionService::class);
        $roleService->syncPermissionsCatalog();
        $roleService->provisionCompanyRoles($this->highbrow);
        $roleService->provisionCompanyRoles($this->saparito);
        $roleService->provisionCompanyRoles($this->aripl);

        // 3. Shared Physical Location (Highbrow & aRIPL share HO-MUM-01)
        $this->sharedHeadOffice = Location::create([
            'name' => 'Corporate Head Office',
            'code' => 'HO-MUM-01',
            'address_line_1' => 'Floor 5, Highbrow Tech Park, BKC',
            'city' => 'Mumbai',
            'state' => 'Maharashtra',
            'pincode' => '400051',
            'latitude' => 19.06600000,
            'longitude' => 72.87000000,
            'geofence_radius_meters' => 150,
            'is_active' => true,
        ]);

        CompanyLocation::create([
            'company_id' => $this->highbrow->id,
            'location_id' => $this->sharedHeadOffice->id,
            'is_primary' => true,
        ]);

        CompanyLocation::create([
            'company_id' => $this->aripl->id,
            'location_id' => $this->sharedHeadOffice->id,
            'is_primary' => true,
        ]);

        // SAPARITO Shop Location
        $this->saparitoShop = Location::create([
            'name' => 'SAPARITO Bandra West Outlet',
            'code' => 'SHS-SHP-01',
            'address_line_1' => 'Plot 42, Hill Road, Bandra West',
            'city' => 'Mumbai',
            'state' => 'Maharashtra',
            'pincode' => '400050',
            'latitude' => 19.05500000,
            'longitude' => 72.83000000,
            'geofence_radius_meters' => 80,
            'is_active' => true,
        ]);

        CompanyLocation::create([
            'company_id' => $this->saparito->id,
            'location_id' => $this->saparitoShop->id,
            'is_primary' => true,
        ]);

        // 4. Shifts
        $this->generalShift = EmployeeShift::create([
            'company_id' => $this->saparito->id,
            'name' => 'Morning Store Shift',
            'code' => 'SHS-MORN-01',
            'start_time' => '09:00:00',
            'end_time' => '18:00:00',
            'grace_period_minutes' => 15,
            'break_duration_minutes' => 60,
            'half_day_threshold_hours' => 4.0,
            'full_day_threshold_hours' => 8.0,
            'is_overnight' => false,
            'weekly_offs' => ['Sunday'],
            'is_active' => true,
        ]);

        $this->overnightShift = EmployeeShift::create([
            'company_id' => $this->saparito->id,
            'name' => 'Night Kitchen Shift',
            'code' => 'SHS-NIGHT-01',
            'start_time' => '22:00:00',
            'end_time' => '06:30:00',
            'grace_period_minutes' => 10,
            'break_duration_minutes' => 30,
            'half_day_threshold_hours' => 4.0,
            'full_day_threshold_hours' => 8.0,
            'is_overnight' => true,
            'weekly_offs' => ['Monday'],
            'is_active' => true,
        ]);

        // 5. Admin Users
        $this->superAdmin = User::factory()->create([
            'name' => 'Platform Super Admin',
            'email' => 'superadmin@highbrowhr.com',
            'role' => 'super_admin',
            'company_id' => null,
            'is_active' => true,
        ]);

        $this->saparitoAdmin = User::factory()->create([
            'name' => 'Saparito Admin',
            'email' => 'admin@saparito.com',
            'role' => 'company_admin',
            'company_id' => $this->saparito->id,
            'is_active' => true,
        ]);
        $roleService->syncLegacyRole($this->saparitoAdmin);

        $this->ariplAdmin = User::factory()->create([
            'name' => 'aRIPL Admin',
            'email' => 'admin@aripl.com',
            'role' => 'company_admin',
            'company_id' => $this->aripl->id,
            'is_active' => true,
        ]);
        $roleService->syncLegacyRole($this->ariplAdmin);

        // 6. Departments & Shared Role
        $saparitoDept = Department::firstOrCreate(
            ['company_id' => $this->saparito->id, 'name' => 'Store Operations'],
            ['code' => 'OPS', 'is_active' => true]
        );

        $ariplDept = Department::firstOrCreate(
            ['company_id' => $this->aripl->id, 'name' => 'Finance & Accounts'],
            ['code' => 'FIN', 'is_active' => true]
        );

        $roleMaster = Role::firstOrCreate(
            ['name' => 'Store Supervisor'],
            ['code' => 'ROLE-SS-01', 'is_active' => true]
        );

        // 7. Saparito Employee & Kiosk User
        $this->saparitoEmployee = Employee::create([
            'company_id' => $this->saparito->id,
            'location_id' => $this->saparitoShop->id,
            'department_id' => $saparitoDept->id,
            'role_id' => $roleMaster->id,
            'employee_code' => 'SHS-0010',
            'first_name' => 'Amit',
            'last_name' => 'Sharma',
            'personal_email' => 'amit.sharma@example.com',
            'official_email' => 'amit@saparito.com',
            'mobile' => '9820011223',
            'ctc' => 600000.00,
            'date_of_birth' => '1995-05-15',
            'gender' => 'Male',
            'date_of_joining' => '2026-01-01',
            'employment_status' => 'active',
            'employment_type' => 'Full Time',
        ]);

        EmployeeShiftAssignment::create([
            'company_id' => $this->saparito->id,
            'employee_id' => $this->saparitoEmployee->id,
            'shift_id' => $this->generalShift->id,
            'effective_from' => '2026-01-01',
            'is_active' => true,
        ]);

        $this->saparitoKioskUser = User::create([
            'company_id' => $this->saparito->id,
            'name' => 'Amit Sharma',
            'email' => 'amit.sharma.shs0010@attendance.local',
            'employee_code' => 'SHS-0010',
            'password' => Hash::make('Initial@123'),
            'role' => 'employee',
            'must_change_password' => true,
            'is_active' => true,
        ]);

        // 8. aRIPL Employee & Kiosk User (Shared HO)
        $this->ariplEmployee = Employee::create([
            'company_id' => $this->aripl->id,
            'location_id' => $this->sharedHeadOffice->id,
            'department_id' => $ariplDept->id,
            'role_id' => $roleMaster->id,
            'employee_code' => 'ARIPL-0020',
            'first_name' => 'Pooja',
            'last_name' => 'Nair',
            'personal_email' => 'pooja.nair@example.com',
            'official_email' => 'pooja@aripl.com',
            'mobile' => '9820099887',
            'ctc' => 500000.00,
            'date_of_birth' => '1996-08-20',
            'gender' => 'Female',
            'date_of_joining' => '2026-01-01',
            'employment_status' => 'active',
            'employment_type' => 'Full Time',
        ]);

        $this->ariplKioskUser = User::create([
            'company_id' => $this->aripl->id,
            'name' => 'Pooja Nair',
            'email' => 'pooja.nair.aripl0020@attendance.local',
            'employee_code' => 'ARIPL-0020',
            'password' => Hash::make('Secret@456'),
            'role' => 'employee',
            'must_change_password' => false,
            'is_active' => true,
        ]);

        config(['face_verification.simulation_mode' => true]);

        foreach ([$this->saparitoEmployee, $this->ariplEmployee] as $emp) {
            $faceProfile = new EmployeeFaceProfile([
                'company_id' => $emp->company_id,
                'employee_id' => $emp->id,
                'model_version' => 'insightface_arcface_r100',
                'quality_score' => 0.96,
                'is_active' => true,
                'registered_at' => Carbon::now(),
            ]);
            $faceProfile->setDecryptedEmbedding(array_fill(0, 512, 0.044));
            $faceProfile->save();
        }
    }

    /**
     * Test 1: Desktop Kiosk UI loads correctly.
     */
    public function test_kiosk_page_accessible(): void
    {
        $response = $this->get(route('attendance.kiosk'));
        $response->assertStatus(200);
        $response->assertSee('HighbrowHR');
        $response->assertSee('Desktop Attendance Kiosk');
        $response->assertSee('Employee Check-in Station');
    }

    /**
     * Test 2: Kiosk authentication with employee code and password.
     */
    public function test_kiosk_authenticate_with_valid_credentials(): void
    {
        $response = $this->postJson(route('attendance.kiosk.authenticate'), [
            'employee_code' => 'SHS-0010',
            'password' => 'Initial@123',
        ]);

        $response->assertStatus(200);
        $response->assertJson([
            'success' => true,
            'must_change_password' => true,
            'employee_code' => 'SHS-0010',
            'employee_name' => 'Amit Sharma',
        ]);
    }

    /**
     * Test 3: Kiosk authentication fails on invalid password.
     */
    public function test_kiosk_authenticate_fails_on_wrong_password(): void
    {
        $response = $this->postJson(route('attendance.kiosk.authenticate'), [
            'employee_code' => 'SHS-0010',
            'password' => 'WrongPassword',
        ]);

        $response->assertStatus(422);
        $response->assertJson([
            'success' => false,
            'message' => 'Incorrect password. Please try again.',
        ]);
    }

    /**
     * Test 4: Mandatory password change on first login.
     */
    public function test_kiosk_mandatory_password_change_on_first_login(): void
    {
        // First authenticate
        $this->postJson(route('attendance.kiosk.authenticate'), [
            'employee_code' => 'SHS-0010',
            'password' => 'Initial@123',
        ]);

        // Submit password change
        $response = $this->postJson(route('attendance.kiosk.change_password'), [
            'employee_code' => 'SHS-0010',
            'current_password' => 'Initial@123',
            'new_password' => 'NewStrongPass@2026',
            'new_password_confirmation' => 'NewStrongPass@2026',
        ]);

        $response->assertStatus(200);
        $response->assertJson(['success' => true]);

        // Check user record
        $this->saparitoKioskUser->refresh();
        $this->assertFalse((bool) $this->saparitoKioskUser->must_change_password);
        $this->assertTrue(Hash::check('NewStrongPass@2026', $this->saparitoKioskUser->password));
    }

    /**
     * Test 5: Check-in punch with live webcam selfie and geofence verification.
     */
    public function test_kiosk_check_in_punch_success(): void
    {
        // Create 1x1 transparent png base64 for selfie testing
        $fakeSelfieBase64 = 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==';

        // Punch In right at shop coordinates
        $response = $this->withSession(['kiosk_employee_id' => $this->saparitoEmployee->id])
            ->postJson(route('attendance.kiosk.punch'), [
                'punch_type' => 'check_in',
                'photo_base64' => $fakeSelfieBase64,
                'latitude' => 19.05500000,
                'longitude' => 72.83000000,
            ]);

        $response->assertStatus(200);
        $response->assertJson([
            'success' => true,
        ]);

        // Verify database records created
        $this->assertDatabaseHas('attendance_records', [
            'employee_id' => $this->saparitoEmployee->id,
            'company_id' => $this->saparito->id,
            'attendance_status' => 'in_progress',
            'verification_status' => 'verified',
        ]);

        $record = AttendanceRecord::where('employee_id', $this->saparitoEmployee->id)->first();
        $this->assertNotNull($record->check_in_at);
        $this->assertNotNull($record->check_in_photo_path);

        $this->assertDatabaseHas('attendance_punches', [
            'attendance_record_id' => $record->id,
            'punch_type' => 'check_in',
            'is_geofence_verified' => true,
        ]);
    }

    /**
     * Test 6: Check-in outside geofence marks record with geofence_failed.
     */
    public function test_kiosk_check_in_outside_geofence(): void
    {
        $fakeSelfieBase64 = 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==';

        // Punch 5 kilometers away from the shop
        $response = $this->withSession(['kiosk_employee_id' => $this->saparitoEmployee->id])
            ->postJson(route('attendance.kiosk.punch'), [
                'punch_type' => 'check_in',
                'photo_base64' => $fakeSelfieBase64,
                'latitude' => 19.10000000,
                'longitude' => 72.88000000,
            ]);

        $response->assertStatus(200);
        $response->assertJson([
            'success' => true,
        ]);

        $this->assertDatabaseHas('attendance_records', [
            'employee_id' => $this->saparitoEmployee->id,
            'verification_status' => 'geofence_failed',
        ]);

        $this->assertDatabaseHas('attendance_punches', [
            'employee_id' => $this->saparitoEmployee->id,
            'is_geofence_verified' => false,
        ]);
    }

    /**
     * Test 7: Duplicate check-in prevention.
     */
    public function test_kiosk_duplicate_check_in_prevented(): void
    {
        $fakeSelfieBase64 = 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==';

        // 1st Punch
        $this->withSession(['kiosk_employee_id' => $this->saparitoEmployee->id])
            ->postJson(route('attendance.kiosk.punch'), [
                'punch_type' => 'check_in',
                'photo_base64' => $fakeSelfieBase64,
                'latitude' => 19.05500000,
                'longitude' => 72.83000000,
            ]);

        // 2nd Punch should fail
        $secondResponse = $this->withSession(['kiosk_employee_id' => $this->saparitoEmployee->id])
            ->postJson(route('attendance.kiosk.punch'), [
                'punch_type' => 'check_in',
                'photo_base64' => $fakeSelfieBase64,
                'latitude' => 19.05500000,
                'longitude' => 72.83000000,
            ]);

        $secondResponse->assertStatus(422);
        $secondResponse->assertJson(['success' => false]);
    }

    /**
     * Test 8: Check-out punch calculates working hours and break deduction.
     */
    public function test_kiosk_check_out_punch_calculates_working_hours(): void
    {
        $fakeSelfieBase64 = 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==';

        $today = Carbon::today()->toDateString();
        $checkInTime = Carbon::today()->setTime(9, 0, 0);

        // Pre-create an in_progress record for today
        $record = AttendanceRecord::create([
            'employee_id' => $this->saparitoEmployee->id,
            'company_id' => $this->saparito->id,
            'location_id' => $this->saparitoShop->id,
            'shift_id' => $this->generalShift->id,
            'attendance_date' => $today,
            'check_in_at' => $checkInTime,
            'check_in_status' => 'on_time',
            'attendance_status' => 'in_progress',
            'verification_status' => 'verified',
        ]);

        // Mock current time to 18:00 (9 hours later)
        Carbon::setTestNow(Carbon::today()->setTime(18, 0, 0));

        $response = $this->withSession(['kiosk_employee_id' => $this->saparitoEmployee->id])
            ->postJson(route('attendance.kiosk.punch'), [
                'punch_type' => 'check_out',
                'photo_base64' => $fakeSelfieBase64,
                'latitude' => 19.05500000,
                'longitude' => 72.83000000,
            ]);

        Carbon::setTestNow(); // reset

        $response->assertStatus(200);
        $response->assertJson([
            'success' => true,
        ]);

        $record->refresh();
        $this->assertNotNull($record->check_out_at);
        $this->assertEquals('present', $record->attendance_status);
        // 9 hours = 540 min, minus 60 min break = 480 min (8 hours)
        $this->assertEquals(480, $record->total_working_minutes);
    }

    /**
     * Test 9: Late arrival detection based on shift grace period.
     */
    public function test_late_arrival_marked_when_after_grace_period(): void
    {
        $fakeSelfieBase64 = 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==';

        // General shift starts at 09:00 with 15 min grace (cutoff 09:15)
        // Punch in at 09:30
        Carbon::setTestNow(Carbon::today()->setTime(9, 30, 0));

        $response = $this->withSession(['kiosk_employee_id' => $this->saparitoEmployee->id])
            ->postJson(route('attendance.kiosk.punch'), [
                'punch_type' => 'check_in',
                'photo_base64' => $fakeSelfieBase64,
                'latitude' => 19.05500000,
                'longitude' => 72.83000000,
            ]);

        Carbon::setTestNow(); // reset

        $response->assertStatus(200);

        $record = AttendanceRecord::where('employee_id', $this->saparitoEmployee->id)->first();
        $this->assertEquals('late', $record->check_in_status);
        $this->assertEquals(30, $record->late_minutes);
    }

    /**
     * Test 10: Multi-company tenant isolation in attendance dashboard.
     */
    public function test_tenant_isolation_in_dashboard(): void
    {
        // Create an attendance record for Saparito
        AttendanceRecord::create([
            'employee_id' => $this->saparitoEmployee->id,
            'company_id' => $this->saparito->id,
            'location_id' => $this->saparitoShop->id,
            'attendance_date' => Carbon::today()->toDateString(),
            'attendance_status' => 'present',
            'verification_status' => 'verified',
        ]);

        // Create an attendance record for aRIPL
        AttendanceRecord::create([
            'employee_id' => $this->ariplEmployee->id,
            'company_id' => $this->aripl->id,
            'location_id' => $this->sharedHeadOffice->id,
            'attendance_date' => Carbon::today()->toDateString(),
            'attendance_status' => 'present',
            'verification_status' => 'verified',
        ]);

        // Saparito Admin logs in: sees Saparito employee, NOT aRIPL employee
        $responseSaparito = $this->actingAs($this->saparitoAdmin)->get(route('attendance.dashboard'));
        $responseSaparito->assertStatus(200);
        $responseSaparito->assertSee('Amit Sharma');
        $responseSaparito->assertDontSee('Pooja Nair');

        // aRIPL Admin logs in: sees aRIPL employee, NOT Saparito employee
        $responseAripl = $this->actingAs($this->ariplAdmin)->get(route('attendance.dashboard'));
        $responseAripl->assertStatus(200);
        $responseAripl->assertSee('Pooja Nair');
        $responseAripl->assertDontSee('Amit Sharma');

        // Super Admin logs in: can see all companies
        $responseSuper = $this->actingAs($this->superAdmin)->get(route('attendance.dashboard'));
        $responseSuper->assertStatus(200);
        $responseSuper->assertSee('Amit Sharma');
        $responseSuper->assertSee('Pooja Nair');
    }

    /**
     * Test 11: Shared physical Head Office location works for both Highbrow & aRIPL.
     */
    public function test_shared_physical_location_association(): void
    {
        $this->assertEquals(2, $this->sharedHeadOffice->companies()->count());
        $this->assertTrue($this->sharedHeadOffice->companies->contains($this->highbrow));
        $this->assertTrue($this->sharedHeadOffice->companies->contains($this->aripl));
    }

    /**
     * Test 12: Manual HR adjustment workflow logs immutable audit record.
     */
    public function test_attendance_manual_adjustment_audit_trail(): void
    {
        $today = Carbon::today()->toDateString();
        $record = AttendanceRecord::create([
            'employee_id' => $this->saparitoEmployee->id,
            'company_id' => $this->saparito->id,
            'location_id' => $this->saparitoShop->id,
            'shift_id' => $this->generalShift->id,
            'attendance_date' => $today,
            'check_in_at' => Carbon::parse("{$today} 10:15:00"),
            'check_out_at' => Carbon::parse("{$today} 17:00:00"),
            'attendance_status' => 'late',
            'check_in_status' => 'late',
            'late_minutes' => 75,
            'total_working_minutes' => 405,
            'verification_status' => 'verified',
        ]);

        $response = $this->actingAs($this->saparitoAdmin)->post(route('attendance.records.adjust', $record), [
            'new_check_in_at' => '09:00',
            'new_check_out_at' => '18:00',
            'new_status' => 'present',
            'reason' => 'Store manager confirmed employee was assisting delivery at 09:00 AM.',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $record->refresh();
        $this->assertEquals('present', $record->attendance_status);

        // Verify audit log created
        $this->assertDatabaseHas('attendance_adjustments', [
            'attendance_record_id' => $record->id,
            'requested_by' => $this->saparitoAdmin->id,
            'previous_status' => 'late',
            'new_status' => 'present',
            'reason' => 'Store manager confirmed employee was assisting delivery at 09:00 AM.',
        ]);
    }

    /**
     * Test 13: Monthly Salary Calculation Report and CSV Export.
     */
    public function test_monthly_report_view_and_csv_export(): void
    {
        // Create an attendance record
        AttendanceRecord::create([
            'employee_id' => $this->saparitoEmployee->id,
            'company_id' => $this->saparito->id,
            'location_id' => $this->saparitoShop->id,
            'shift_id' => $this->generalShift->id,
            'attendance_date' => Carbon::create(2026, 11, 2)->toDateString(),
            'check_in_at' => Carbon::create(2026, 11, 2, 9, 0, 0),
            'check_out_at' => Carbon::create(2026, 11, 2, 18, 0, 0),
            'total_working_minutes' => 480,
            'attendance_status' => 'present',
            'verification_status' => 'verified',
        ]);

        // Test Monthly Report Page
        $response = $this->actingAs($this->saparitoAdmin)->get(route('attendance.reports.monthly', [
            'year' => 2026,
            'month' => 11,
        ]));

        $response->assertStatus(200);
        $response->assertSee('Monthly Attendance Register');
        $response->assertSee('Amit Sharma');
        $response->assertSee('Export CSV for Payroll');

        // Test CSV Export Stream
        $csvResponse = $this->actingAs($this->saparitoAdmin)->get(route('attendance.reports.export', [
            'year' => 2026,
            'month' => 11,
            'company_id' => $this->saparito->id,
        ]));

        $csvResponse->assertStatus(200);
        $csvResponse->assertHeader('Content-Type', 'text/csv; charset=UTF-8');
    }

    /**
     * Test 14: Shift creation and update with 12-hour AM/PM format.
     */
    public function test_shift_creation_and_update_with_12_hour_format(): void
    {
        // 1. Create shift using 12-hour format strings (e.g. 10:00 AM, 06:30 PM)
        $createResponse = $this->actingAs($this->superAdmin)->post(route('attendance.shifts.store'), [
            'company_id' => $this->aripl->id,
            'name' => 'General Operations Shift',
            'code' => 'ARIPL-GEN-01',
            'start_time' => '10:00 AM',
            'end_time' => '06:30 PM',
            'grace_period_minutes' => 15,
            'break_duration_minutes' => 60,
            'half_day_hours' => 4.5,
            'full_day_hours' => 8.0,
            'is_overnight' => 0,
            'weekly_offs' => ['Sunday'],
        ]);

        $createResponse->assertRedirect();
        $this->assertDatabaseHas('employee_shifts', [
            'code' => 'ARIPL-GEN-01',
            'start_time' => '10:00:00',
            'end_time' => '18:30:00',
        ]);

        $shift = EmployeeShift::where('code', 'ARIPL-GEN-01')->firstOrFail();
        $this->assertEquals('10:00 AM', $shift->formatted_start_time);
        $this->assertEquals('06:30 PM', $shift->formatted_end_time);
        $this->assertEquals('10:00 AM – 06:30 PM', $shift->formatted_timings);

        // 2. View edit page and check that 12-hour formatted values are passed
        $editResponse = $this->actingAs($this->superAdmin)->get(route('attendance.shifts.edit', $shift));
        $editResponse->assertStatus(200);
        $editResponse->assertSee('10:00 AM');
        $editResponse->assertSee('06:30 PM');

        // 3. Update shift using 12-hour format (e.g. 02:00 PM to 10:30 PM)
        $updateResponse = $this->actingAs($this->superAdmin)->put(route('attendance.shifts.update', $shift), [
            'company_id' => $this->aripl->id,
            'name' => 'General Operations Shift Updated',
            'code' => 'ARIPL-GEN-01',
            'start_time' => '02:00 PM',
            'end_time' => '10:30 PM',
            'grace_period_minutes' => 15,
            'break_duration_minutes' => 60,
            'half_day_hours' => 4.5,
            'full_day_hours' => 8.0,
            'is_overnight' => 0,
            'weekly_offs' => ['Sunday'],
        ]);

        $updateResponse->assertRedirect();
        $shift->refresh();
        $this->assertEquals('14:00:00', $shift->start_time);
        $this->assertEquals('22:30:00', $shift->end_time);
        $this->assertEquals('02:00 PM', $shift->formatted_start_time);
        $this->assertEquals('10:30 PM', $shift->formatted_end_time);
        $this->assertEquals('02:00 PM – 10:30 PM', $shift->formatted_timings);

        // 4. Update shift using 24-hour format backwards compatibility (e.g. 08:00 to 17:00)
        $update24Response = $this->actingAs($this->superAdmin)->put(route('attendance.shifts.update', $shift), [
            'company_id' => $this->aripl->id,
            'name' => 'General Operations Shift 24H',
            'code' => 'ARIPL-GEN-01',
            'start_time' => '08:00',
            'end_time' => '17:00',
            'grace_period_minutes' => 10,
            'break_duration_minutes' => 45,
            'half_day_hours' => 4.0,
            'full_day_hours' => 8.0,
            'is_overnight' => 0,
            'weekly_offs' => ['Sunday'],
        ]);

        $update24Response->assertRedirect();
        $shift->refresh();
        $this->assertEquals('08:00:00', $shift->start_time);
        $this->assertEquals('17:00:00', $shift->end_time);
        $this->assertEquals('08:00 AM', $shift->formatted_start_time);
        $this->assertEquals('05:00 PM', $shift->formatted_end_time);
        $this->assertEquals('08:00 AM – 05:00 PM', $shift->formatted_timings);
    }

    /**
     * Test 15: Geofence verification within radius displays Verified, outside displays Geofence Flag,
     * and missing coordinates displays Pending Review.
     */
    public function test_geofence_verification_accurate_distance_and_status(): void
    {
        $fakeSelfieBase64 = 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==';

        // 1. Employee punches within office geofence (~5 meters from Head Office 18.567171, 73.918263)
        $this->sharedHeadOffice->update([
            'latitude' => 18.567171,
            'longitude' => 73.918263,
            'geofence_radius_meters' => 200,
        ]);

        $response = $this->withSession(['kiosk_employee_id' => $this->ariplEmployee->id])
            ->postJson(route('attendance.kiosk.punch'), [
                'punch_type' => 'check_in',
                'photo_base64' => $fakeSelfieBase64,
                'latitude' => 18.5672235,
                'longitude' => 73.9182675,
            ]);

        $response->assertStatus(200);
        $response->assertJson(['success' => true]);

        // Assert record is verified
        $record = AttendanceRecord::where('employee_id', $this->ariplEmployee->id)->latest('id')->firstOrFail();
        $this->assertEquals('verified', $record->verification_status);
        $this->assertEquals('Verified', $record->verification_status_label);

        $punch = $record->punches()->where('punch_type', 'check_in')->firstOrFail();
        $this->assertTrue((bool) $punch->is_geofence_verified);

        // 2. View attendance dashboard as Admin and check that 'Verified' is displayed
        $dashResponse = $this->actingAs($this->superAdmin)->get(route('attendance.dashboard'));
        $dashResponse->assertStatus(200);
        $dashResponse->assertSee('Verified');

        // 3. Employee punches OUT outside geofence (5km away)
        $outResponse = $this->withSession(['kiosk_employee_id' => $this->ariplEmployee->id])
            ->postJson(route('attendance.kiosk.punch'), [
                'punch_type' => 'check_out',
                'photo_base64' => $fakeSelfieBase64,
                'latitude' => 18.610000,
                'longitude' => 73.950000,
            ]);

        $outResponse->assertStatus(200);
        $record->refresh();
        $this->assertEquals('geofence_failed', $record->verification_status);
        $this->assertEquals('Geofence Flag', $record->verification_status_label);

        // 4. Test missing location coordinates sets 'location_failed'
        $newEmp = Employee::create([
            'company_id' => $this->aripl->id,
            'location_id' => $this->sharedHeadOffice->id,
            'first_name' => 'Test',
            'last_name' => 'LocFail',
            'employee_code' => 'TEST-LOC-01',
            'employment_status' => 'active',
            'personal_email' => 'test.locfail@example.com',
            'official_email' => 'test.locfail@aripl.com',
            'mobile' => '9820099111',
            'ctc' => 500000.00,
            'date_of_birth' => '1996-01-01',
            'gender' => 'Male',
            'date_of_joining' => '2026-01-01',
            'employment_type' => 'Full Time',
        ]);

        $newEmpProfile = new EmployeeFaceProfile([
            'company_id' => $newEmp->company_id,
            'employee_id' => $newEmp->id,
            'model_version' => 'insightface_arcface_r100',
            'quality_score' => 0.96,
            'is_active' => true,
            'registered_at' => Carbon::now(),
        ]);
        $newEmpProfile->setDecryptedEmbedding(array_fill(0, 512, 0.044));
        $newEmpProfile->save();

        $res = app(AttendanceService::class)->recordKioskPunch($newEmp, 'check_in', [
            'latitude' => null,
            'longitude' => null,
            'photo_base64' => $fakeSelfieBase64,
        ]);

        $this->assertTrue($res['success']);
        $newRecord = AttendanceRecord::where('employee_id', $newEmp->id)->firstOrFail();
        $this->assertEquals('location_failed', $newRecord->verification_status);
        $this->assertEquals('Pending Review', $newRecord->verification_status_label);

        // 5. Test Location coordinate update triggers reevaluation of records
        $newRecord->update([
            'check_in_latitude' => 18.567175,
            'check_in_longitude' => 73.918265,
            'verification_status' => 'geofence_failed',
        ]);

        $updatedCount = $this->sharedHeadOffice->reevaluateAttendanceRecords();
        $this->assertGreaterThanOrEqual(1, $updatedCount);
        $newRecord->refresh();
        $this->assertEquals('verified', $newRecord->verification_status);
    }
}
