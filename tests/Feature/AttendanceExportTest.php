<?php

namespace Tests\Feature;

use App\Models\AttendanceRecord;
use App\Models\Company;
use App\Models\Employee;
use App\Models\EmployeeShift;
use App\Models\Location;
use App\Models\User;
use App\Services\RolePermissionService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;
use ZipArchive;

class AttendanceExportTest extends TestCase
{
    use RefreshDatabase;

    private Company $company;

    private Location $location;

    private EmployeeShift $shift;

    private Employee $employee;

    private User $adminUser;

    protected function setUp(): void
    {
        parent::setUp();

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        // 1. Setup role and permissions
        $rolePermissionService = app(RolePermissionService::class);
        $rolePermissionService->syncPermissionsCatalog();

        $this->company = Company::create([
            'name' => 'Highbrow Technologies',
            'slug' => 'highbrow-technologies',
            'subdomain' => 'highbrow',
            'official_email' => 'admin@highbrow.com',
            'is_active' => true,
        ]);

        $this->location = Location::create([
            'name' => 'Corporate Head Office',
            'code' => 'HO-PUN-01',
            'address' => 'Viman Nagar, Pune',
            'city' => 'Pune',
            'state' => 'Maharashtra',
            'postal_code' => '411014',
            'country' => 'India',
            'latitude' => 18.567171,
            'longitude' => 73.918263,
            'geofence_radius_meters' => 200,
            'is_active' => true,
        ]);

        $this->shift = EmployeeShift::create([
            'company_id' => $this->company->id,
            'name' => 'General Day Shift',
            'code' => 'GEN-01',
            'start_time' => '09:30:00',
            'end_time' => '18:30:00',
            'grace_period_minutes' => 15,
            'half_day_hours' => 4.5,
            'full_day_hours' => 8.0,
            'is_active' => true,
        ]);

        $this->employee = Employee::create([
            'company_id' => $this->company->id,
            'location_id' => $this->location->id,
            'shift_id' => $this->shift->id,
            'first_name' => 'Nikhil',
            'last_name' => 'Khatate',
            'employee_code' => 'EMP-0001',
            'official_email' => 'nikhil@highbrow.com',
            'mobile' => '9876543210',
            'ctc' => 500000.00,
            'employment_status' => 'active',
            'date_of_joining' => '2026-01-01',
        ]);

        $this->adminUser = User::create([
            'company_id' => $this->company->id,
            'name' => 'Jaya Jaiswal',
            'email' => 'jaya@highbrow.com',
            'password' => Hash::make('Secret123!'),
            'role' => 'company_admin',
            'status' => 'active',
        ]);

        $adminRole = $rolePermissionService->ensureSuperAdminRole();
        $rolePermissionService->assignTenantRole($this->adminUser, $adminRole);
    }

    public function test_guest_cannot_export_daily_attendance(): void
    {
        $response = $this->get(route('attendance.export.daily'));

        $response->assertRedirect(route('login'));
    }

    public function test_user_without_permission_cannot_export_attendance(): void
    {
        $restrictedUser = User::create([
            'company_id' => $this->company->id,
            'name' => 'Restricted Staff',
            'email' => 'staff@highbrow.com',
            'password' => Hash::make('Secret123!'),
            'status' => 'active',
        ]);

        $response = $this->actingAs($restrictedUser)->get(route('attendance.export.daily'));

        $response->assertForbidden();
    }

    public function test_authorized_user_can_export_daily_attendance_xlsx(): void
    {
        $today = Carbon::today()->toDateString();

        AttendanceRecord::create([
            'company_id' => $this->company->id,
            'employee_id' => $this->employee->id,
            'location_id' => $this->location->id,
            'shift_id' => $this->shift->id,
            'attendance_date' => $today,
            'check_in_at' => Carbon::parse("{$today} 09:25:00"),
            'check_in_status' => 'on_time',
            'check_out_at' => Carbon::parse("{$today} 18:35:00"),
            'check_out_status' => 'normal',
            'total_working_minutes' => 550,
            'attendance_status' => 'present',
            'face_verification_status' => 'verified',
            'verification_status' => 'verified',
        ]);

        $response = $this->actingAs($this->adminUser)->get(route('attendance.export.daily', ['date' => $today]));

        $response->assertOk();
        $response->assertHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');

        $expectedDate = Carbon::parse($today)->format('d-m-Y');
        $this->assertStringContainsString("Attendance_Report_{$expectedDate}.xlsx", $response->headers->get('Content-Disposition') ?? '');

        // Verify valid zip content and worksheet structure
        $binaryContent = $response->streamedContent();
        $tempFile = tempnam(sys_get_temp_dir(), 'test_xlsx_');
        file_put_contents($tempFile, $binaryContent);

        $zip = new ZipArchive;
        $this->assertTrue($zip->open($tempFile) === true);
        $this->assertNotFalse($zip->locateName('xl/workbook.xml'));
        $this->assertNotFalse($zip->locateName('xl/styles.xml'));
        $this->assertNotFalse($zip->locateName('xl/worksheets/sheet1.xml'));

        $sheetXml = $zip->getFromName('xl/worksheets/sheet1.xml');
        $this->assertStringContainsString('EMP-0001', $sheetXml);
        $this->assertStringContainsString('Nikhil', $sheetXml);
        $this->assertStringContainsString('Present', $sheetXml);
        $this->assertStringContainsString('Face Verified', $sheetXml);

        $zip->close();
        @unlink($tempFile);
    }

    public function test_export_applies_filters_accurately(): void
    {
        $today = Carbon::today()->toDateString();

        // Second employee
        $emp2 = Employee::create([
            'company_id' => $this->company->id,
            'location_id' => $this->location->id,
            'shift_id' => $this->shift->id,
            'first_name' => 'Rahul',
            'last_name' => 'Sharma',
            'employee_code' => 'EMP-0002',
            'official_email' => 'rahul@highbrow.com',
            'mobile' => '9876543211',
            'ctc' => 450000.00,
            'employment_status' => 'active',
            'date_of_joining' => '2026-01-01',
        ]);

        // Record 1: Present
        AttendanceRecord::create([
            'company_id' => $this->company->id,
            'employee_id' => $this->employee->id,
            'location_id' => $this->location->id,
            'shift_id' => $this->shift->id,
            'attendance_date' => $today,
            'check_in_at' => Carbon::parse("{$today} 09:25:00"),
            'attendance_status' => 'present',
        ]);

        // Record 2: Late
        AttendanceRecord::create([
            'company_id' => $this->company->id,
            'employee_id' => $emp2->id,
            'location_id' => $this->location->id,
            'shift_id' => $this->shift->id,
            'attendance_date' => $today,
            'check_in_at' => Carbon::parse("{$today} 10:15:00"),
            'check_in_status' => 'late',
            'attendance_status' => 'late',
        ]);

        // Filter status=late
        $response = $this->actingAs($this->adminUser)->get(route('attendance.export.daily', [
            'date' => $today,
            'status' => 'late',
        ]));

        $response->assertOk();

        $binaryContent = $response->streamedContent();
        $tempFile = tempnam(sys_get_temp_dir(), 'test_xlsx_');
        file_put_contents($tempFile, $binaryContent);

        $zip = new ZipArchive;
        $zip->open($tempFile);
        $sheetXml = $zip->getFromName('xl/worksheets/sheet1.xml');

        $this->assertStringContainsString('EMP-0002', $sheetXml);
        $this->assertStringNotContainsString('EMP-0001', $sheetXml);

        $zip->close();
        @unlink($tempFile);
    }
}
