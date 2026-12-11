<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Employee;
use App\Models\EmployeeShift;
use App\Models\EmployeeShiftAssignment;
use App\Models\Location;
use App\Models\User;
use App\Services\RolePermissionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class ShiftAssignedEmployeesModalTest extends TestCase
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
            'location_id' => $this->location->id,
            'name' => 'General Day Shift (HO)',
            'code' => 'GEN-01',
            'start_time' => '09:30:00',
            'end_time' => '18:30:00',
            'grace_period_minutes' => 15,
            'break_duration_minutes' => 60,
            'half_day_hours' => 4.5,
            'full_day_hours' => 8.0,
            'is_active' => true,
        ]);

        $this->employee = Employee::create([
            'company_id' => $this->company->id,
            'location_id' => $this->location->id,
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

    public function test_guest_cannot_view_shift_employees(): void
    {
        $response = $this->getJson(route('attendance.shifts.employees', $this->shift));

        $response->assertUnauthorized();
    }

    public function test_user_without_permission_cannot_view_shift_employees(): void
    {
        $staffUser = User::create([
            'company_id' => $this->company->id,
            'name' => 'Staff Member',
            'email' => 'staff@highbrow.com',
            'password' => Hash::make('Secret123!'),
            'status' => 'active',
        ]);

        $response = $this->actingAs($staffUser)->getJson(route('attendance.shifts.employees', $this->shift));

        $response->assertForbidden();
    }

    public function test_empty_shift_returns_empty_employee_list(): void
    {
        $emptyShift = EmployeeShift::create([
            'company_id' => $this->company->id,
            'name' => 'Unassigned Evening Shift',
            'code' => 'EVE-01',
            'start_time' => '14:00:00',
            'end_time' => '22:30:00',
            'grace_period_minutes' => 10,
            'break_duration_minutes' => 45,
            'half_day_hours' => 4.0,
            'full_day_hours' => 8.0,
            'is_active' => true,
        ]);

        $response = $this->actingAs($this->adminUser)->getJson(route('attendance.shifts.employees', $emptyShift));

        $response->assertOk();
        $response->assertJson([
            'success' => true,
            'shift' => [
                'id' => $emptyShift->id,
                'name' => 'Unassigned Evening Shift',
                'code' => 'EVE-01',
                'total_assigned' => 0,
            ],
            'employees' => [],
        ]);
    }

    public function test_assigned_employees_are_returned_with_full_details(): void
    {
        // Assign employee to shift
        EmployeeShiftAssignment::create([
            'company_id' => $this->company->id,
            'employee_id' => $this->employee->id,
            'shift_id' => $this->shift->id,
            'effective_from' => '2026-01-01',
            'is_active' => true,
        ]);

        $response = $this->actingAs($this->adminUser)->getJson(route('attendance.shifts.employees', $this->shift));

        $response->assertOk();
        $response->assertJson([
            'success' => true,
            'shift' => [
                'id' => $this->shift->id,
                'name' => 'General Day Shift (HO)',
                'code' => 'GEN-01',
                'total_assigned' => 1,
            ],
        ]);

        $data = $response->json();
        $this->assertCount(1, $data['employees']);
        $empData = $data['employees'][0];
        $this->assertEquals('EMP-0001', $empData['employee_code']);
        $this->assertEquals('Nikhil Khatate', $empData['full_name']);
        $this->assertEquals('Highbrow Technologies', $empData['company_name']);
        $this->assertEquals('Corporate Head Office', $empData['location_name']);
    }

    public function test_inactive_shift_assignments_are_excluded(): void
    {
        // Inactive assignment
        EmployeeShiftAssignment::create([
            'company_id' => $this->company->id,
            'employee_id' => $this->employee->id,
            'shift_id' => $this->shift->id,
            'effective_from' => '2026-01-01',
            'is_active' => false,
        ]);

        $response = $this->actingAs($this->adminUser)->getJson(route('attendance.shifts.employees', $this->shift));

        $response->assertOk();
        $this->assertCount(0, $response->json()['employees']);
    }

    public function test_shifts_index_page_contains_clickable_shift_name_and_modal(): void
    {
        $response = $this->actingAs($this->adminUser)->get(route('attendance.shifts.index'));

        $response->assertOk();
        $response->assertSee('openShiftEmployeesModal');
        $response->assertSee('No employees assigned to this shift.');
        $response->assertSee('showEmployeesModal');
    }
}
