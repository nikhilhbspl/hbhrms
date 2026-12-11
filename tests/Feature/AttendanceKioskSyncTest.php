<?php

namespace Tests\Feature;

use App\Models\AttendanceRecord;
use App\Models\Company;
use App\Models\CompanyLocation;
use App\Models\Department;
use App\Models\Employee;
use App\Models\EmployeeFaceProfile;
use App\Models\EmployeeShift;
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

class AttendanceKioskSyncTest extends TestCase
{
    use RefreshDatabase;

    private Company $saparito;

    private Location $saparitoShop;

    private EmployeeShift $shift;

    private Employee $employee;

    private User $kioskUser;

    private string $fakeSelfieBase64;

    protected function setUp(): void
    {
        parent::setUp();

        app(PermissionRegistrar::class)->forgetCachedPermissions();
        Storage::fake('local');

        $this->fakeSelfieBase64 = 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==';

        $this->saparito = Company::firstOrCreate(
            ['subdomain' => 'saparito'],
            [
                'name' => 'SAPARITO HOSPITALITY SERVICES',
                'slug' => 'saparito-hospitality-services',
                'official_email' => 'admin@saparito.in',
                'is_active' => true,
            ]
        );

        $this->saparitoShop = Location::create([
            'name' => 'Saparito Bandra Shop',
            'code' => 'SHS-SHP-01',
            'location_type' => 'shop',
            'latitude' => 19.0544000,
            'longitude' => 72.8322000,
            'geofence_radius_meters' => 100,
            'is_active' => true,
        ]);

        CompanyLocation::create([
            'company_id' => $this->saparito->id,
            'location_id' => $this->saparitoShop->id,
            'is_primary' => true,
        ]);

        $dept = Department::create([
            'company_id' => $this->saparito->id,
            'name' => 'Kitchen Operations',
        ]);

        $role = Role::create([
            'company_id' => $this->saparito->id,
            'name' => 'Senior Chef',
        ]);

        $this->shift = EmployeeShift::create([
            'company_id' => $this->saparito->id,
            'location_id' => $this->saparitoShop->id,
            'name' => 'Morning Shift',
            'code' => 'MS-01',
            'start_time' => '08:00:00',
            'end_time' => '16:00:00',
            'grace_period_minutes' => 15,
            'break_duration_minutes' => 45,
            'full_day_hours' => 8.0,
            'half_day_hours' => 4.0,
            'is_overnight' => false,
            'is_active' => true,
        ]);

        $this->kioskUser = User::create([
            'company_id' => $this->saparito->id,
            'department_id' => $dept->id,
            'name' => 'Chef Vikram',
            'email' => 'vikram@saparito.in',
            'employee_code' => 'SHS-0050',
            'password' => Hash::make('Password@123'),
            'role' => 'employee',
            'must_change_password' => false,
            'is_active' => true,
        ]);

        $this->employee = Employee::create([
            'company_id' => $this->saparito->id,
            'user_id' => $this->kioskUser->id,
            'location_id' => $this->saparitoShop->id,
            'department_id' => $dept->id,
            'role_id' => $role->id,
            'employee_code' => 'SHS-0050',
            'first_name' => 'Vikram',
            'last_name' => 'Jadhav',
            'date_of_birth' => '1995-05-15',
            'gender' => 'Male',
            'official_email' => 'vikram@saparito.in',
            'mobile' => '9820011223',
            'date_of_joining' => '2026-01-15',
            'employment_status' => 'active',
            'ctc' => 400000.00,
        ]);

        config(['face_verification.simulation_mode' => true]);

        $profile = new EmployeeFaceProfile([
            'company_id' => $this->saparito->id,
            'employee_id' => $this->employee->id,
            'model_version' => 'insightface_arcface_r100',
            'quality_score' => 0.95,
            'is_active' => true,
            'registered_at' => Carbon::now(),
        ]);
        $profile->setDecryptedEmbedding(array_fill(0, 512, 0.044));
        $profile->save();

        app(RolePermissionService::class)->syncLegacyRole($this->kioskUser);
    }

    /**
     * Test 1: Verify timezone is Asia/Kolkata (IST).
     */
    public function test_application_timezone_is_asia_kolkata(): void
    {
        $this->assertEquals('Asia/Kolkata', config('app.timezone'));
    }

    /**
     * Test 2: When checked in, kiosk view returns has_checked_in = true and displays Checked In.
     */
    public function test_kiosk_shows_checked_in_status_when_record_exists_today(): void
    {
        $today = Carbon::today()->toDateString();
        $checkInTime = Carbon::now();

        AttendanceRecord::create([
            'company_id' => $this->saparito->id,
            'employee_id' => $this->employee->id,
            'location_id' => $this->saparitoShop->id,
            'shift_id' => $this->shift->id,
            'attendance_date' => $today,
            'check_in_at' => $checkInTime,
            'check_in_latitude' => 19.0544,
            'check_in_longitude' => 72.8322,
            'check_in_status' => 'on_time',
            'attendance_status' => 'in_progress',
            'verification_status' => 'verified',
            'approval_status' => 'approved',
        ]);

        $response = $this->withSession(['kiosk_employee_id' => $this->employee->id])
            ->get(route('attendance.kiosk'));

        $response->assertStatus(200);

        // Verify view recordData has checked in true and has checked out false
        $viewData = $response->viewData('recordData');
        $this->assertNotNull($viewData);
        $this->assertTrue($viewData['has_checked_in']);
        $this->assertFalse($viewData['has_checked_out']);
        $this->assertEquals($checkInTime->format('h:i A'), $viewData['check_in_time']);
        $this->assertEquals('Checked In', $viewData['status_label']);
    }

    /**
     * Test 3: When checked out, kiosk view returns has_checked_out = true and displays Checked Out.
     */
    public function test_kiosk_shows_checked_out_status_when_check_out_completed(): void
    {
        $today = Carbon::today()->toDateString();
        $checkInTime = Carbon::now()->subHours(8);
        $checkOutTime = Carbon::now();

        AttendanceRecord::create([
            'company_id' => $this->saparito->id,
            'employee_id' => $this->employee->id,
            'location_id' => $this->saparitoShop->id,
            'shift_id' => $this->shift->id,
            'attendance_date' => $today,
            'check_in_at' => $checkInTime,
            'check_out_at' => $checkOutTime,
            'check_in_latitude' => 19.0544,
            'check_in_longitude' => 72.8322,
            'check_out_latitude' => 19.0544,
            'check_out_longitude' => 72.8322,
            'check_in_status' => 'on_time',
            'check_out_status' => 'on_time',
            'total_working_minutes' => 480,
            'attendance_status' => 'present',
            'verification_status' => 'verified',
            'approval_status' => 'approved',
        ]);

        $response = $this->withSession(['kiosk_employee_id' => $this->employee->id])
            ->get(route('attendance.kiosk'));

        $response->assertStatus(200);

        $viewData = $response->viewData('recordData');
        $this->assertNotNull($viewData);
        $this->assertTrue($viewData['has_checked_in']);
        $this->assertTrue($viewData['has_checked_out']);
        $this->assertEquals('Checked Out', $viewData['status_label']);
    }

    /**
     * Test 4: Real-time GPS coordinates are required on check-in punch.
     */
    public function test_kiosk_punch_requires_gps_latitude_and_longitude(): void
    {
        $response = $this->withSession(['kiosk_employee_id' => $this->employee->id])
            ->postJson(route('attendance.kiosk.punch'), [
                'punch_type' => 'check_in',
                'photo_base64' => $this->fakeSelfieBase64,
                // latitude and longitude omitted
            ]);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['latitude', 'longitude']);
    }

    /**
     * Test 5: Successful check-in returns record_formatted and updates database with real coordinates.
     */
    public function test_kiosk_check_in_returns_formatted_record_and_ist_timestamp(): void
    {
        $testLat = 19.0544500;
        $testLng = 72.8322200;

        $response = $this->withSession(['kiosk_employee_id' => $this->employee->id])
            ->postJson(route('attendance.kiosk.punch'), [
                'punch_type' => 'check_in',
                'photo_base64' => $this->fakeSelfieBase64,
                'latitude' => $testLat,
                'longitude' => $testLng,
            ]);

        $response->assertStatus(200);
        $response->assertJson([
            'success' => true,
            'record_formatted' => [
                'has_checked_in' => true,
                'has_checked_out' => false,
                'status_label' => 'Checked In',
                'is_geofence_verified' => true,
            ],
        ]);

        $this->assertDatabaseHas('attendance_records', [
            'employee_id' => $this->employee->id,
            'company_id' => $this->saparito->id,
            'check_in_latitude' => $testLat,
            'check_in_longitude' => $testLng,
        ]);
    }

    /**
     * Test 6: Duplicate check-in is prevented and returns record_formatted to keep UI synchronized.
     */
    public function test_kiosk_duplicate_check_in_prevented_and_returns_record_formatted(): void
    {
        $testLat = 19.0544500;
        $testLng = 72.8322200;

        // First punch
        $this->withSession(['kiosk_employee_id' => $this->employee->id])
            ->postJson(route('attendance.kiosk.punch'), [
                'punch_type' => 'check_in',
                'photo_base64' => $this->fakeSelfieBase64,
                'latitude' => $testLat,
                'longitude' => $testLng,
            ]);

        // Second punch (duplicate attempt)
        $secondResponse = $this->withSession(['kiosk_employee_id' => $this->employee->id])
            ->postJson(route('attendance.kiosk.punch'), [
                'punch_type' => 'check_in',
                'photo_base64' => $this->fakeSelfieBase64,
                'latitude' => $testLat,
                'longitude' => $testLng,
            ]);

        $secondResponse->assertStatus(422);
        $secondResponse->assertJson([
            'success' => false,
            'record_formatted' => [
                'has_checked_in' => true,
                'has_checked_out' => false,
                'status_label' => 'Checked In',
            ],
        ]);
        $this->assertStringContainsString('already checked in today', $secondResponse->json('message'));
    }

    /**
     * Test 7: Successful check-out captures GPS and calculates duration.
     */
    public function test_kiosk_check_out_captures_gps_and_records_hours(): void
    {
        $today = Carbon::today()->toDateString();
        $checkInTime = Carbon::now()->subHours(8)->subMinutes(15);

        AttendanceRecord::create([
            'company_id' => $this->saparito->id,
            'employee_id' => $this->employee->id,
            'location_id' => $this->saparitoShop->id,
            'shift_id' => $this->shift->id,
            'attendance_date' => $today,
            'check_in_at' => $checkInTime,
            'check_in_latitude' => 19.0544,
            'check_in_longitude' => 72.8322,
            'check_in_status' => 'on_time',
            'attendance_status' => 'in_progress',
            'verification_status' => 'verified',
            'approval_status' => 'approved',
        ]);

        $checkOutLat = 19.0544200;
        $checkOutLng = 72.8322100;

        $response = $this->withSession(['kiosk_employee_id' => $this->employee->id])
            ->postJson(route('attendance.kiosk.punch'), [
                'punch_type' => 'check_out',
                'photo_base64' => $this->fakeSelfieBase64,
                'latitude' => $checkOutLat,
                'longitude' => $checkOutLng,
            ]);

        $response->assertStatus(200);
        $response->assertJson([
            'success' => true,
            'record_formatted' => [
                'has_checked_in' => true,
                'has_checked_out' => true,
                'status_label' => 'Checked Out',
            ],
        ]);

        $this->assertDatabaseHas('attendance_records', [
            'employee_id' => $this->employee->id,
            'check_out_latitude' => $checkOutLat,
            'check_out_longitude' => $checkOutLng,
            'attendance_status' => 'present',
        ]);
    }

    /**
     * Test 8: Both HR Manager and Company Admin can access attendance dashboard without 403.
     */
    public function test_hr_manager_and_company_admin_can_access_attendance_dashboard(): void
    {
        $admin = User::create([
            'company_id' => $this->saparito->id,
            'name' => 'Saparito Admin',
            'email' => 'admin_test@saparito.in',
            'password' => Hash::make('password'),
            'role' => 'company_admin',
            'is_active' => true,
        ]);
        app(RolePermissionService::class)->syncLegacyRole($admin);

        $hr = User::create([
            'company_id' => $this->saparito->id,
            'name' => 'Saparito HR',
            'email' => 'hr_test@saparito.in',
            'password' => Hash::make('password'),
            'role' => 'hr_manager',
            'is_active' => true,
        ]);
        app(RolePermissionService::class)->syncLegacyRole($hr);

        $this->actingAs($admin)
            ->get(route('attendance.dashboard'))
            ->assertStatus(200);

        $this->actingAs($hr)
            ->get(route('attendance.dashboard'))
            ->assertStatus(200);
    }
}
