<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\DailyStatusReport;
use App\Models\Department;
use App\Models\Employee;
use App\Models\User;
use App\Services\RolePermissionService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class DsrModuleTest extends TestCase
{
    use RefreshDatabase;

    private Company $company;

    private Department $department;

    private User $managerUser;

    private Employee $managerEmployee;

    private User $employeeUser;

    private Employee $employee;

    private User $otherEmployeeUser;

    private Employee $otherEmployee;

    private User $adminUser;

    protected function setUp(): void
    {
        parent::setUp();

        app(PermissionRegistrar::class)->forgetCachedPermissions();
        $rolePermissionService = app(RolePermissionService::class);
        $rolePermissionService->syncPermissionsCatalog();

        // 1. Company
        $this->company = Company::create([
            'name' => 'Highbrow Technologies',
            'slug' => 'highbrow-technologies',
            'subdomain' => 'highbrow',
            'official_email' => 'admin@highbrow.com',
            'is_active' => true,
        ]);

        setPermissionsTeamId($this->company->id);

        $rolePermissionService->provisionCompanyRoles($this->company);

        // 2. Department
        $this->department = Department::create([
            'company_id' => $this->company->id,
            'name' => 'Information Technology',
            'code' => 'IT-01',
            'is_active' => true,
        ]);

        // 3. Manager User & Employee
        $this->managerUser = User::create([
            'name' => 'Tech Manager',
            'email' => 'manager@highbrow.com',
            'password' => Hash::make('Password@123'),
            'company_id' => $this->company->id,
            'role' => 'shop_manager',
            'is_active' => true,
        ]);
        $this->managerUser->assignRole('Shop Manager');

        $this->managerEmployee = Employee::create([
            'company_id' => $this->company->id,
            'user_id' => $this->managerUser->id,
            'employee_code' => 'MGR-001',
            'first_name' => 'Tech',
            'last_name' => 'Manager',
            'official_email' => 'manager@highbrow.com',
            'mobile' => '9876543210',
            'ctc' => 600000.00,
            'department_id' => $this->department->id,
            'employment_status' => 'active',
            'date_of_joining' => '2026-01-01',
        ]);

        // 4. Employee User & Employee (reports to $this->managerUser)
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
            'employee_code' => 'EMP-001',
            'first_name' => 'Nikhil',
            'last_name' => 'Khatate',
            'official_email' => 'nikhil@highbrow.com',
            'mobile' => '9876543211',
            'ctc' => 500000.00,
            'department_id' => $this->department->id,
            'reporting_manager_id' => $this->managerUser->id,
            'employment_status' => 'active',
            'date_of_joining' => '2026-02-01',
        ]);

        // 5. Other Employee (independent employee for authorization boundary checks)
        $this->otherEmployeeUser = User::create([
            'name' => 'Other Dev',
            'email' => 'other@highbrow.com',
            'password' => Hash::make('Password@123'),
            'company_id' => $this->company->id,
            'role' => 'employee',
            'is_active' => true,
        ]);
        $this->otherEmployeeUser->assignRole('Employee');

        $this->otherEmployee = Employee::create([
            'company_id' => $this->company->id,
            'user_id' => $this->otherEmployeeUser->id,
            'employee_code' => 'EMP-002',
            'first_name' => 'Other',
            'last_name' => 'Dev',
            'official_email' => 'other@highbrow.com',
            'mobile' => '9876543212',
            'ctc' => 450000.00,
            'department_id' => $this->department->id,
            'reporting_manager_id' => null,
            'employment_status' => 'active',
            'date_of_joining' => '2026-03-01',
        ]);

        // 6. Admin User
        $this->adminUser = User::create([
            'name' => 'HR Admin',
            'email' => 'hr@highbrow.com',
            'password' => Hash::make('Password@123'),
            'company_id' => $this->company->id,
            'role' => 'hr_manager',
            'is_active' => true,
        ]);
        $this->adminUser->assignRole('HR Manager');
    }

    public function test_employee_can_view_dsr_dashboard_and_my_reports(): void
    {
        $response = $this->actingAs($this->employeeUser)->get(route('dsr.index'));
        $response->assertOk();
        $response->assertSee('Daily Status Report');
        $response->assertSee('Create Today\'s DSR', false);

        $reportsResponse = $this->actingAs($this->employeeUser)->get(route('dsr.my-reports'));
        $reportsResponse->assertOk();
        $reportsResponse->assertSee('My DSR Reports');
        $reportsResponse->assertSee('Report Date');
        $reportsResponse->assertSee('Work Description');
        $reportsResponse->assertSee('Blockers / Issues');
        $reportsResponse->assertSee('Submission Status');
        $reportsResponse->assertDontSee('Total Tasks');
        $reportsResponse->assertDontSee('In-progress');
    }

    public function test_employee_can_create_draft_dsr_with_multiple_tasks_and_automatic_hours_calculation(): void
    {
        $today = Carbon::today()->toDateString();

        $payload = [
            'report_date' => $today,
            'overall_summary' => 'Initial draft of daily tasks.',
            'next_day_plan' => 'Plan to finish task B tomorrow.',
            'action' => 'draft',
            'tasks' => [
                [
                    'task_title' => 'Feature development Task A',
                    'task_description' => 'Implemented UI components',
                    'project_name' => 'HighbrowHR',
                    'work_status' => 'completed',
                    'start_time' => '10:00',
                    'end_time' => '13:30',
                    'hours_spent' => 3.5,
                    'blocker_description' => '',
                ],
                [
                    'task_title' => 'Bug fixing Task B',
                    'task_description' => 'Fixing validation edge case',
                    'project_name' => 'HighbrowHR',
                    'work_status' => 'in_progress',
                    'start_time' => '14:30',
                    'end_time' => '17:00',
                    'hours_spent' => 2.5,
                    'blocker_description' => '',
                ],
            ],
        ];

        $response = $this->actingAs($this->employeeUser)->post(route('dsr.store'), $payload);
        $response->assertRedirect(route('dsr.my-reports'));

        $this->assertDatabaseHas('daily_status_reports', [
            'employee_id' => $this->employee->id,
            'status' => 'draft',
            'total_hours' => 6.00, // 3.5 + 2.5
        ]);

        $created = DailyStatusReport::where('employee_id', $this->employee->id)->first();
        $this->assertNotNull($created);
        $this->assertEquals($today, $created->report_date->toDateString());

        $this->assertDatabaseCount('daily_status_report_tasks', 2);
    }

    public function test_employee_can_edit_own_draft_dsr(): void
    {
        $today = Carbon::today()->toDateString();

        $report = DailyStatusReport::create([
            'company_id' => $this->company->id,
            'employee_id' => $this->employee->id,
            'reporting_manager_id' => $this->managerUser->id,
            'report_date' => $today,
            'overall_summary' => 'Original Summary',
            'total_hours' => 2.00,
            'status' => 'draft',
        ]);

        $report->tasks()->create([
            'task_title' => 'Old Task',
            'hours_spent' => 2.00,
            'work_status' => 'completed',
        ]);

        $updatePayload = [
            'report_date' => $today,
            'overall_summary' => 'Updated draft summary',
            'next_day_plan' => 'Updated next day plan',
            'action' => 'draft',
            'tasks' => [
                [
                    'task_title' => 'Updated Task 1',
                    'project_name' => 'Core App',
                    'work_status' => 'completed',
                    'hours_spent' => 4.0,
                ],
            ],
        ];

        $response = $this->actingAs($this->employeeUser)->put(route('dsr.update', $report), $updatePayload);
        $response->assertRedirect(route('dsr.my-reports'));

        $report->refresh();
        $this->assertSame('draft', $report->status);
        $this->assertSame('Updated draft summary', $report->overall_summary);
        $this->assertEquals(4.00, (float) $report->total_hours);
    }

    public function test_employee_can_submit_dsr_making_it_permanently_read_only(): void
    {
        $today = Carbon::today()->toDateString();

        $submitPayload = [
            'report_date' => $today,
            'overall_summary' => 'Finished all deliverables for today.',
            'next_day_plan' => 'Deploy to staging.',
            'action' => 'submit',
            'tasks' => [
                [
                    'task_title' => 'Production Release Checklist',
                    'project_name' => 'HighbrowHR',
                    'work_status' => 'completed',
                    'hours_spent' => 8.0,
                    'blocker_description' => '',
                ],
            ],
        ];

        $response = $this->actingAs($this->employeeUser)->post(route('dsr.store'), $submitPayload);
        $response->assertRedirect(route('dsr.my-reports'));

        $report = DailyStatusReport::where('employee_id', $this->employee->id)->whereDate('report_date', $today)->first();
        $this->assertNotNull($report);
        $this->assertSame('submitted', $report->status);
        $this->assertNotNull($report->submitted_at);
        $this->assertTrue($report->isSubmitted());

        // Audit history should have 'submitted' action
        $this->assertDatabaseHas('daily_status_report_history', [
            'daily_status_report_id' => $report->id,
            'user_id' => $this->employeeUser->id,
            'action' => 'submitted',
        ]);
    }

    public function test_submitted_dsr_cannot_be_edited_or_deleted_by_employee_backend_enforced(): void
    {
        $today = Carbon::today()->toDateString();

        $report = DailyStatusReport::create([
            'company_id' => $this->company->id,
            'employee_id' => $this->employee->id,
            'reporting_manager_id' => $this->managerUser->id,
            'report_date' => $today,
            'overall_summary' => 'Locked summary',
            'total_hours' => 8.00,
            'status' => 'submitted',
            'submitted_at' => now(),
        ]);

        // Attempting to visit edit page -> redirect or 403
        $editPageResponse = $this->actingAs($this->employeeUser)->get(route('dsr.edit', $report));
        $this->assertTrue(in_array($editPageResponse->status(), [302, 403], true));

        // Attempting to PUT update on submitted report -> HTTP 403 Forbidden
        $putResponse = $this->actingAs($this->employeeUser)->put(route('dsr.update', $report), [
            'report_date' => $today,
            'overall_summary' => 'Hacked summary',
            'action' => 'draft',
            'tasks' => [
                ['task_title' => 'Tampered Task', 'hours_spent' => 1.0, 'work_status' => 'completed'],
            ],
        ]);
        $putResponse->assertForbidden();

        // Attempting to DELETE submitted report -> HTTP 403 Forbidden
        $deleteResponse = $this->actingAs($this->employeeUser)->delete(route('dsr.destroy', $report));
        $deleteResponse->assertForbidden();

        // Database remains unchanged
        $report->refresh();
        $this->assertSame('submitted', $report->status);
        $this->assertSame('Locked summary', $report->overall_summary);
    }

    public function test_employee_can_view_own_submitted_report_in_read_only_mode(): void
    {
        $today = Carbon::today()->toDateString();

        $report = DailyStatusReport::create([
            'company_id' => $this->company->id,
            'employee_id' => $this->employee->id,
            'reporting_manager_id' => $this->managerUser->id,
            'report_date' => $today,
            'overall_summary' => 'Completed full sprint tasks.',
            'next_day_plan' => 'Refactoring modules.',
            'total_hours' => 7.50,
            'status' => 'submitted',
            'submitted_at' => now(),
        ]);

        $report->tasks()->create([
            'task_title' => 'API Refactoring',
            'work_status' => 'completed',
            'hours_spent' => 7.50,
        ]);

        $response = $this->actingAs($this->employeeUser)->get(route('dsr.show', $report));
        $response->assertOk();
        $response->assertSee('Completed full sprint tasks.');
        $response->assertSee('API Refactoring');
        $response->assertSee('Submitted & Locked', false);
        $response->assertDontSee('Edit Draft');
    }

    public function test_employee_cannot_view_another_employees_dsr(): void
    {
        $today = Carbon::today()->toDateString();

        $otherReport = DailyStatusReport::create([
            'company_id' => $this->company->id,
            'employee_id' => $this->otherEmployee->id,
            'reporting_manager_id' => null,
            'report_date' => $today,
            'overall_summary' => 'Confidential tasks of other employee',
            'total_hours' => 5.00,
            'status' => 'submitted',
            'submitted_at' => now(),
        ]);

        $response = $this->actingAs($this->employeeUser)->get(route('dsr.show', $otherReport));
        $response->assertForbidden();
    }

    public function test_reporting_manager_can_view_submitted_reports_of_direct_reports_in_team_dashboard(): void
    {
        $today = Carbon::today()->toDateString();

        // Nikhil (reports to manager)
        $nikhilReport = DailyStatusReport::create([
            'company_id' => $this->company->id,
            'employee_id' => $this->employee->id,
            'reporting_manager_id' => $this->managerUser->id,
            'report_date' => $today,
            'overall_summary' => 'Sprint work by Nikhil',
            'total_hours' => 8.00,
            'status' => 'submitted',
            'submitted_at' => now(),
        ]);

        $nikhilReport->tasks()->create([
            'task_title' => 'Shift modal build',
            'work_status' => 'completed',
            'hours_spent' => 8.00,
        ]);

        // Manager accesses team dashboard
        $response = $this->actingAs($this->managerUser)->get(route('dsr.team', ['date' => $today]));
        $response->assertOk();
        $response->assertSee('Team DSR Monitoring');
        $response->assertSee('Nikhil Khatate');
        $response->assertSee('Sprint work by Nikhil');

        // Manager can open the report in read-only mode
        $showResponse = $this->actingAs($this->managerUser)->get(route('dsr.show', $nikhilReport));
        $showResponse->assertOk();
        $showResponse->assertSee('Shift modal build');
        $showResponse->assertDontSee('Edit Draft');
    }

    public function test_manager_cannot_view_unassigned_employee_dsr(): void
    {
        $today = Carbon::today()->toDateString();

        // Other employee does NOT report to $this->managerUser
        $unassignedReport = DailyStatusReport::create([
            'company_id' => $this->company->id,
            'employee_id' => $this->otherEmployee->id,
            'reporting_manager_id' => null,
            'report_date' => $today,
            'overall_summary' => 'Unassigned employee work',
            'total_hours' => 6.00,
            'status' => 'submitted',
            'submitted_at' => now(),
        ]);

        $response = $this->actingAs($this->managerUser)->get(route('dsr.show', $unassignedReport));
        $response->assertForbidden();
    }

    public function test_hr_admin_can_monitor_all_dsrs_and_export_to_excel(): void
    {
        $today = Carbon::today()->toDateString();

        DailyStatusReport::create([
            'company_id' => $this->company->id,
            'employee_id' => $this->employee->id,
            'reporting_manager_id' => $this->managerUser->id,
            'report_date' => $today,
            'overall_summary' => 'Nikhil work for HR monitor',
            'total_hours' => 8.00,
            'status' => 'submitted',
            'submitted_at' => now(),
        ]);

        DailyStatusReport::create([
            'company_id' => $this->company->id,
            'employee_id' => $this->otherEmployee->id,
            'reporting_manager_id' => null,
            'report_date' => $today,
            'overall_summary' => 'Other employee work for HR monitor',
            'total_hours' => 7.00,
            'status' => 'submitted',
            'submitted_at' => now(),
        ]);

        // HR Admin dashboard
        $response = $this->actingAs($this->adminUser)->get(route('dsr.admin'));
        $response->assertOk();
        $response->assertSee('Centralized DSR Monitoring');
        $response->assertSee('Nikhil Khatate');
        $response->assertSee('Other Dev');

        // Excel Export
        $exportResponse = $this->actingAs($this->adminUser)->get(route('dsr.export'));
        $exportResponse->assertOk();
        $this->assertStringContainsString('application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', (string) $exportResponse->headers->get('Content-Type'));
    }

    public function test_duplicate_dsr_prevention_for_same_employee_and_date(): void
    {
        $today = Carbon::today()->toDateString();

        // 1. Submit report for today
        DailyStatusReport::create([
            'company_id' => $this->company->id,
            'employee_id' => $this->employee->id,
            'reporting_manager_id' => $this->managerUser->id,
            'report_date' => $today,
            'overall_summary' => 'First report',
            'total_hours' => 8.00,
            'status' => 'submitted',
            'submitted_at' => now(),
        ]);

        // 2. Attempting to create another report for today should fail validation
        $response = $this->actingAs($this->employeeUser)->post(route('dsr.store'), [
            'report_date' => $today,
            'overall_summary' => 'Duplicate attempt',
            'action' => 'draft',
            'tasks' => [
                ['task_title' => 'Duplicate Task', 'hours_spent' => 2.0, 'work_status' => 'completed'],
            ],
        ]);

        $response->assertSessionHasErrors(['report_date']);
        $this->assertDatabaseCount('daily_status_reports', 1);
    }

    public function test_hr_admin_without_employee_profile_does_not_get_redirected_and_sees_clean_sidebar(): void
    {
        // Admin without employee profile and without direct reports should only see Central DSR Monitor in sidebar
        $adminPage = $this->actingAs($this->adminUser)->get(route('dsr.admin'));
        $adminPage->assertOk();
        $adminPage->assertSee('Central DSR Monitor');
        $adminPage->assertDontSee('<span>DSR Dashboard</span>', false);
        $adminPage->assertDontSee('<span>My DSR Reports</span>', false);
        $adminPage->assertDontSee('<span>Team DSRs</span>', false);

        // Visiting /dsr directly must stay on /dsr (not redirect to /dsr/admin) and must not highlight Central DSR Monitor
        $indexRes = $this->actingAs($this->adminUser)->get(route('dsr.index'));
        $indexRes->assertOk();
        $indexRes->assertSee('No Employee Profile Linked');
        $indexRes->assertDontSee('href="'.route('dsr.admin').'"'."\n".'               class="flex items-center gap-2.5 px-3 py-2 rounded-lg transition-colors bg-blue-600 text-white', false);

        // Visiting /dsr/my-reports directly must stay on /dsr/my-reports (not redirect to /dsr/admin)
        $myReportsRes = $this->actingAs($this->adminUser)->get(route('dsr.my-reports'));
        $myReportsRes->assertOk();
        $myReportsRes->assertSee('My DSR Reports');
    }

    public function test_hr_admin_with_employee_profile_navigates_and_highlights_each_dsr_submenu_accurately(): void
    {
        // Link an employee profile to HR Manager (no direct reports)
        Employee::create([
            'company_id' => $this->company->id,
            'user_id' => $this->adminUser->id,
            'employee_code' => 'HR-001',
            'first_name' => 'HR',
            'last_name' => 'Admin',
            'official_email' => $this->adminUser->email,
            'mobile' => '9876543299',
            'ctc' => 700000.00,
            'department_id' => $this->department->id,
            'employment_status' => 'active',
            'date_of_joining' => '2026-01-01',
        ]);

        $activeClass = 'bg-blue-600 text-white shadow-xs font-bold';

        // 1. DSR Dashboard page opens DSR Dashboard and highlights ONLY DSR Dashboard
        $dashRes = $this->actingAs($this->adminUser)->get(route('dsr.index'));
        $dashRes->assertOk();
        $dashRes->assertSee('Daily Status Report (DSR)');
        $dashRes->assertSee('<span>DSR Dashboard</span>', false);
        $dashRes->assertSee('<span>My DSR Reports</span>', false);
        $dashRes->assertDontSee('<span>Team DSRs</span>', false);
        $dashRes->assertSee('<span>Central DSR Monitor</span>', false);
        $this->assertMatchesRegularExpression('/href="'.preg_quote(route('dsr.index'), '/').'"\s+class="[^"]*'.preg_quote($activeClass, '/').'/', $dashRes->getContent());
        $this->assertDoesNotMatchRegularExpression('/href="'.preg_quote(route('dsr.admin'), '/').'"\s+class="[^"]*'.preg_quote($activeClass, '/').'/', $dashRes->getContent());

        // 2. My DSR Reports page opens My DSR Reports and highlights ONLY My DSR Reports
        $myRes = $this->actingAs($this->adminUser)->get(route('dsr.my-reports'));
        $myRes->assertOk();
        $myRes->assertSee('My DSR Reports');
        $this->assertMatchesRegularExpression('/href="'.preg_quote(route('dsr.my-reports'), '/').'"\s+class="[^"]*'.preg_quote($activeClass, '/').'/', $myRes->getContent());
        $this->assertDoesNotMatchRegularExpression('/href="'.preg_quote(route('dsr.admin'), '/').'"\s+class="[^"]*'.preg_quote($activeClass, '/').'/', $myRes->getContent());

        // 3. Central DSR Monitor highlights ONLY Central DSR Monitor
        $adminRes = $this->actingAs($this->adminUser)->get(route('dsr.admin'));
        $adminRes->assertOk();
        $adminRes->assertSee('Centralized DSR Monitoring');
        $this->assertMatchesRegularExpression('/href="'.preg_quote(route('dsr.admin'), '/').'"\s+class="[^"]*'.preg_quote($activeClass, '/').'/', $adminRes->getContent());
        $this->assertDoesNotMatchRegularExpression('/href="'.preg_quote(route('dsr.index'), '/').'"\s+class="[^"]*'.preg_quote($activeClass, '/').'/', $adminRes->getContent());
    }

    public function test_manager_and_employee_dsr_sidebar_visibility_and_highlighting(): void
    {
        $activeClass = 'bg-blue-600 text-white shadow-xs font-bold';

        // Manager with direct reports sees DSR Dashboard, My DSR Reports, and Team DSRs (not Central DSR Monitor)
        $teamRes = $this->actingAs($this->managerUser)->get(route('dsr.team'));
        $teamRes->assertOk();
        $teamRes->assertSee('<span>Team DSRs</span>', false);
        $teamRes->assertDontSee('<span>Central DSR Monitor</span>', false);
        $this->assertMatchesRegularExpression('/href="'.preg_quote(route('dsr.team'), '/').'"\s+class="[^"]*'.preg_quote($activeClass, '/').'/', $teamRes->getContent());
        $this->assertDoesNotMatchRegularExpression('/href="'.preg_quote(route('dsr.index'), '/').'"\s+class="[^"]*'.preg_quote($activeClass, '/').'/', $teamRes->getContent());

        // Employee sees DSR Dashboard and My DSR Reports only
        $empRes = $this->actingAs($this->employeeUser)->get(route('dsr.my-reports'));
        $empRes->assertOk();
        $empRes->assertSee('<span>DSR Dashboard</span>', false);
        $empRes->assertSee('<span>My DSR Reports</span>', false);
        $empRes->assertDontSee('<span>Team DSRs</span>', false);
        $empRes->assertDontSee('<span>Central DSR Monitor</span>', false);
        $this->assertMatchesRegularExpression('/href="'.preg_quote(route('dsr.my-reports'), '/').'"\s+class="[^"]*'.preg_quote($activeClass, '/').'/', $empRes->getContent());
    }

    public function test_simplified_dsr_create_form_renders_only_expected_fields(): void
    {
        $response = $this->actingAs($this->employeeUser)->get(route('dsr.create'));

        $response->assertOk();
        $response->assertSee('Employee Information');
        $response->assertSee('Report Date');
        $response->assertSee('Employee Name');
        $response->assertSee($this->employee->full_name);
        $response->assertSee('Reporting Manager');
        $response->assertSee($this->managerEmployee->full_name);
        $response->assertSee("Today's Work Description", false);
        $response->assertSee('Total Working Hours');
        $response->assertSee('Blockers / Issues');
        $response->assertSee("Tomorrow's Plan", false);
        $response->assertSee('Submit Daily Report');

        $response->assertDontSee('+ Add Another Task');
        $response->assertDontSee('hours_spent');
        $response->assertDontSee('task_title');
        $response->assertDontSee('work_status');
    }

    public function test_simplified_dsr_requires_work_description_on_submit_and_allows_optional_fields(): void
    {
        $today = Carbon::today()->format('Y-m-d');

        // Missing Today's Work Description fails validation
        $invalidRes = $this->actingAs($this->employeeUser)->post(route('dsr.store'), [
            'report_date' => $today,
            'action' => 'submit',
            'overall_summary' => '',
            'total_hours' => null,
            'blockers' => null,
            'next_day_plan' => null,
        ]);
        $invalidRes->assertSessionHasErrors('overall_summary');

        // Submitting with only Today's Work Description succeeds and associates reporting manager
        $validRes = $this->actingAs($this->employeeUser)->post(route('dsr.store'), [
            'report_date' => $today,
            'action' => 'submit',
            'overall_summary' => 'Completed employee verification and updated payroll checklist.',
            'total_hours' => '',
            'blockers' => '',
            'next_day_plan' => '',
        ]);
        $validRes->assertRedirect(route('dsr.my-reports'));

        $report = DailyStatusReport::where('employee_id', $this->employee->id)
            ->whereDate('report_date', $today)
            ->firstOrFail();

        $this->assertSame(DailyStatusReport::STATUS_SUBMITTED, $report->status);
        $this->assertSame($this->managerEmployee->user_id, $report->reporting_manager_id);
        $this->assertSame('Completed employee verification and updated payroll checklist.', $report->overall_summary);
        $this->assertSame('0.00', (string) $report->total_hours);
        $this->assertNull($report->blockers);
        $this->assertNull($report->next_day_plan);
        $this->assertCount(0, $report->tasks);
    }

    public function test_simplified_dsr_with_hours_blockers_and_plan_works_across_views_and_export(): void
    {
        $today = Carbon::today()->format('Y-m-d');

        $response = $this->actingAs($this->employeeUser)->post(route('dsr.store'), [
            'report_date' => $today,
            'action' => 'submit',
            'overall_summary' => "- Reviewed onboarding documents\n- Fixed location filter UI",
            'total_hours' => '7.75',
            'blockers' => 'Waiting on staging DB credentials',
            'next_day_plan' => 'Deploy fixes to production after QA verification',
        ]);
        $response->assertRedirect(route('dsr.my-reports'));

        $report = DailyStatusReport::where('employee_id', $this->employee->id)
            ->whereDate('report_date', $today)
            ->firstOrFail();

        $this->assertSame('7.75', (string) $report->total_hours);
        $this->assertSame('Waiting on staging DB credentials', $report->blockers);

        // Employee My DSR Reports listing
        $myReportsRes = $this->actingAs($this->employeeUser)->get(route('dsr.my-reports'));
        $myReportsRes->assertOk();
        $myReportsRes->assertSee('7.75 hrs');
        $myReportsRes->assertSee('Fixed location filter UI');
        $myReportsRes->assertSee('Reported');

        // Employee DSR Dashboard
        $dashRes = $this->actingAs($this->employeeUser)->get(route('dsr.index'));
        $dashRes->assertOk();
        $dashRes->assertSee('Blockers Flagged');
        $dashRes->assertDontSee('Completed Tasks');

        // Read-only HTML show page
        $showRes = $this->actingAs($this->employeeUser)->get(route('dsr.show', $report));
        $showRes->assertOk();
        $showRes->assertSee('Fixed location filter UI');
        $showRes->assertSee('Waiting on staging DB credentials');
        $showRes->assertSee('Deploy fixes to production after QA verification');
        $showRes->assertDontSee('No task entries found for this report.');

        // JSON response for modals
        $jsonRes = $this->actingAs($this->employeeUser)->getJson(route('dsr.show', $report));
        $jsonRes->assertOk()
            ->assertJsonPath('report.total_hours', '7.75')
            ->assertJsonPath('report.blockers', 'Waiting on staging DB credentials')
            ->assertJsonPath('report.next_day_plan', 'Deploy fixes to production after QA verification');

        // Print view
        $printRes = $this->actingAs($this->employeeUser)->get(route('dsr.print', $report));
        $printRes->assertOk();
        $printRes->assertSee('Waiting on staging DB credentials');

        // Manager & Admin views + Excel export
        $this->actingAs($this->managerUser)->get(route('dsr.team'))->assertOk()->assertSee($this->employee->full_name);
        $this->actingAs($this->adminUser)->get(route('dsr.admin'))->assertOk()->assertSee($this->employee->full_name);

        $exportRes = $this->actingAs($this->adminUser)->get(route('dsr.export', ['from' => $today, 'to' => $today]));
        $exportRes->assertOk();

        $tmpXlsx = tempnam(sys_get_temp_dir(), 'dsr_export_');
        file_put_contents($tmpXlsx, $exportRes->streamedContent());
        try {
            $zip = new \ZipArchive;
            $this->assertTrue($zip->open($tmpXlsx) === true);
            $sheetXml = $zip->getFromName('xl/worksheets/sheet1.xml');
            $sharedStringsXml = $zip->getFromName('xl/sharedStrings.xml') ?: '';
            $zip->close();
            $this->assertStringContainsString('Waiting on staging DB credentials', ($sheetXml ?: '').$sharedStringsXml);
        } finally {
            @unlink($tmpXlsx);
        }

        // Duplicate submission on same date remains blocked
        $dupRes = $this->actingAs($this->employeeUser)->post(route('dsr.store'), [
            'report_date' => $today,
            'action' => 'submit',
            'overall_summary' => 'Duplicate entry',
        ]);
        $dupRes->assertSessionHasErrors(['report_date']);
    }
}
