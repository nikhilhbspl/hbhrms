<?php

use App\Http\Controllers\AttendanceController;
use App\Http\Controllers\AttendanceKioskController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DailyStatusReportController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DepartmentController;
use App\Http\Controllers\DesignationController;
use App\Http\Controllers\EmployeeController;
use App\Http\Controllers\EmployeeFaceController;
use App\Http\Controllers\LocationController;
use App\Http\Controllers\MeetingController;
use App\Http\Controllers\OnboardingController;
use App\Http\Controllers\PermissionController;
use App\Http\Controllers\RecruitmentController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\ShiftController;
use App\Http\Controllers\SmtpSettingsController;
use App\Http\Controllers\SuperAdminController;
use App\Http\Controllers\TenantCompanyController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

// Authentication Routes
Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->name('login.post');
Route::match(['get', 'post'], '/logout', [AuthController::class, 'logout'])->name('logout');

// Shared Desktop Attendance Kiosk Routes (Shop & Head Office Workstations)
Route::prefix('attendance/kiosk')->name('attendance.kiosk')->group(function () {
    Route::get('/', [AttendanceKioskController::class, 'showKiosk']);
    Route::post('/authenticate', [AttendanceKioskController::class, 'authenticate'])->name('.authenticate');
    Route::post('/change-password', [AttendanceKioskController::class, 'changePassword'])->name('.change_password');
    Route::post('/punch', [AttendanceKioskController::class, 'punch'])->name('.punch');
    Route::match(['get', 'post'], '/logout', [AttendanceKioskController::class, 'logout'])->name('.logout');
});

// Candidate Self-Service Joining Form (Public Magic Link - No login required)
Route::get('/onboard/{token}', [OnboardingController::class, 'showJoiningForm'])->name('portal.show');
Route::get('/onboard/{token}/submit', fn (string $token) => redirect()->route('portal.show', ['token' => $token]))->name('portal.submit.redirect');
Route::post('/onboard/{token}/submit', [OnboardingController::class, 'submitJoiningForm'])->name('portal.submit');
Route::post('/onboard/{token}/temp-upload', [OnboardingController::class, 'tempUploadDocument'])->name('portal.temp_upload');
Route::post('/onboard/{token}/temp-remove', [OnboardingController::class, 'tempRemoveDocument'])->name('portal.temp_remove');
Route::get('/onboard/{token}/csrf-refresh', [OnboardingController::class, 'refreshPortalCsrf'])->name('portal.csrf_refresh');

// Dashboard data is tenant/company-owned and must never be rendered to guests.
Route::get('/', [DashboardController::class, 'index'])->middleware('auth')->name('dashboard');

// Protected HR & Admin Workspace
Route::middleware(['auth'])->group(function () {
    Route::get('/password/change-required', [AuthController::class, 'showForcePasswordChange'])->name('password.force.show');
    Route::post('/password/change-required', [AuthController::class, 'updateForcePasswordChange'])->name('password.force.update');

    // Pre-Onboarding Recruitment & Interview Management Module
    Route::prefix('recruitment')->name('recruitment.')->group(function () {
        Route::get('/', [RecruitmentController::class, 'index'])->name('index');
        Route::get('/create', [RecruitmentController::class, 'create'])->name('create');
        Route::post('/', [RecruitmentController::class, 'store'])->name('store');
        Route::get('/{recruitmentCandidate}', [RecruitmentController::class, 'show'])->whereNumber('recruitmentCandidate')->name('show');
        Route::get('/{recruitmentCandidate}/edit', [RecruitmentController::class, 'edit'])->whereNumber('recruitmentCandidate')->name('edit');
        Route::put('/{recruitmentCandidate}', [RecruitmentController::class, 'update'])->whereNumber('recruitmentCandidate')->name('update');
        Route::delete('/{recruitmentCandidate}', [RecruitmentController::class, 'destroy'])->whereNumber('recruitmentCandidate')->name('destroy');
        Route::post('/{id}/restore', [RecruitmentController::class, 'restore'])->whereNumber('id')->name('restore');
        Route::get('/{recruitmentCandidate}/resume', [RecruitmentController::class, 'downloadResume'])->whereNumber('recruitmentCandidate')->name('resume');
        Route::post('/{recruitmentCandidate}/screen', [RecruitmentController::class, 'screen'])->whereNumber('recruitmentCandidate')->name('screen');
        Route::post('/{recruitmentCandidate}/department-feedback', [RecruitmentController::class, 'submitDepartmentInterviewFeedback'])->whereNumber('recruitmentCandidate')->name('dept_feedback');
        Route::post('/{recruitmentCandidate}/admin-schedule', [RecruitmentController::class, 'scheduleAdminInterview'])->whereNumber('recruitmentCandidate')->name('admin_schedule');
        Route::post('/{recruitmentCandidate}/admin-decision', [RecruitmentController::class, 'submitAdminDecision'])->whereNumber('recruitmentCandidate')->name('admin_decision');
        Route::post('/{recruitmentCandidate}/proceed-onboarding', [RecruitmentController::class, 'proceedToOnboarding'])->whereNumber('recruitmentCandidate')->name('proceed_onboarding');
    });

    // Onboarding Management Module
    Route::prefix('onboarding')->name('onboarding.')->middleware('permission:onboarding.view')->group(function () {
        Route::get('/', [OnboardingController::class, 'index'])->name('index');
        Route::get('/export', [OnboardingController::class, 'export'])->name('export');
        Route::post('/generate-link', [OnboardingController::class, 'generateLink'])->name('generate_link');
        Route::post('/candidates/{candidate}/send-email', [OnboardingController::class, 'sendInvitationEmail'])->name('send_email');
        Route::post('/candidates/{candidate}/share', [OnboardingController::class, 'markShared'])->name('share');
        Route::get('/candidates/{candidate}', [OnboardingController::class, 'show'])->name('show');
        Route::get('/candidates/{candidate}/edit', [OnboardingController::class, 'edit'])->name('edit');
        Route::put('/candidates/{candidate}', [OnboardingController::class, 'update'])->name('update');
        Route::patch('/candidates/{candidate}/status', [OnboardingController::class, 'updateStatus'])->name('status.update');
        Route::post('/candidates/{candidate}/approve', [OnboardingController::class, 'approve'])->name('approve');
        Route::post('/candidates/{candidate}/reject', [OnboardingController::class, 'reject'])->name('reject');
        Route::post('/candidates/{candidate}/reopen', [OnboardingController::class, 'reopen'])->name('reopen');
        Route::delete('/candidates/{candidate}', [OnboardingController::class, 'destroy'])->name('destroy');

        // Secure Document View & Download
        Route::get('/documents/{document}/view', [OnboardingController::class, 'viewDocument'])->name('documents.view');
        Route::get('/documents/{document}/download', [OnboardingController::class, 'downloadDocument'])->name('documents.download');

        // Employee Experience Letter (Approval-based PDF Generation & Preview)
        Route::match(['get', 'post'], '/candidates/{candidate}/experience-letter/preview', [OnboardingController::class, 'previewExperienceLetter'])->name('experience_letter.preview');
        Route::match(['get', 'post'], '/candidates/{candidate}/experience-letter/download', [OnboardingController::class, 'downloadExperienceLetter'])->name('experience_letter.download');
        Route::post('/candidates/{candidate}/experience-letter/signature', [OnboardingController::class, 'uploadExperienceLetterSignature'])->name('experience_letter.signature.upload');
        Route::post('/candidates/{candidate}/experience-letter/signature/remove', [OnboardingController::class, 'removeExperienceLetterSignature'])->name('experience_letter.signature.remove');
    });

    // Pipeline Candidate Actions (preserved for full admin/pipeline workflows)
    Route::post('/candidates', [DashboardController::class, 'storeCandidate'])->name('candidates.store');
    Route::patch('/candidates/{candidate}/stage', [DashboardController::class, 'updateCandidateStage'])->name('candidates.stage.update');
    Route::patch('/documents/{document}/verify', [DashboardController::class, 'verifyDocument'])->name('documents.verify');
    Route::post('/candidates/{candidate}/convert', [DashboardController::class, 'convertToEmployee'])->name('candidates.convert');

    // User Management (User Master)
    Route::prefix('users')->name('users.')->group(function () {
        Route::get('/', [UserController::class, 'index'])->name('index')->middleware('permission:users.view');
        Route::get('/create', [UserController::class, 'create'])->name('create')->middleware('permission:users.create');
        Route::post('/', [UserController::class, 'store'])->name('store')->middleware('permission:users.create');
        Route::get('/{user}', [UserController::class, 'show'])->name('show')->middleware('permission:users.view');
        Route::get('/{user}/edit', [UserController::class, 'edit'])->name('edit')->middleware('permission:users.edit');
        Route::put('/{user}', [UserController::class, 'update'])->name('update')->middleware('permission:users.edit');
        Route::patch('/{user}/status', [UserController::class, 'toggleStatus'])->name('status.toggle')->middleware('permission:users.edit');
        Route::post('/{user}/reset-password', [UserController::class, 'resetPassword'])->name('password.reset')->middleware('permission:users.edit');
        Route::delete('/{user}', [UserController::class, 'destroy'])->name('destroy')->middleware('permission:users.delete');
    });

    // Role Management (Role Master)
    Route::prefix('roles')->name('roles.')->group(function () {
        Route::get('/', [RoleController::class, 'index'])->name('index')->middleware('permission:roles.view');
        Route::get('/create', [RoleController::class, 'create'])->name('create')->middleware('permission:roles.create');
        Route::post('/', [RoleController::class, 'store'])->name('store')->middleware('permission:roles.create');
        Route::get('/{role}', [RoleController::class, 'show'])->name('show')->middleware('permission:roles.view');
        Route::get('/{role}/edit', [RoleController::class, 'edit'])->name('edit')->middleware('permission:roles.edit');
        Route::put('/{role}', [RoleController::class, 'update'])->name('update')->middleware('permission:roles.edit');
        Route::delete('/{role}', [RoleController::class, 'destroy'])->name('destroy')->middleware('permission:roles.delete');
    });

    // Tenant Admin company management and active-company switching.
    Route::prefix('tenant/companies')->name('tenant.companies.')->group(function (): void {
        Route::get('/', [TenantCompanyController::class, 'index'])->name('index');
        Route::get('/create', [TenantCompanyController::class, 'create'])->name('create');
        Route::post('/', [TenantCompanyController::class, 'store'])->name('store');
        Route::post('/all/switch', [TenantCompanyController::class, 'switchAll'])->name('switch_all');
        Route::post('/{company}/switch', [TenantCompanyController::class, 'switch'])->name('switch');
        Route::get('/{company}/edit', [TenantCompanyController::class, 'edit'])->name('edit');
        Route::put('/{company}', [TenantCompanyController::class, 'update'])->name('update');
        Route::patch('/{company}/status', [TenantCompanyController::class, 'toggleStatus'])->name('status.toggle');
    });

    // Tenant Admin SMTP Email Configuration
    Route::prefix('settings/smtp')->name('settings.smtp.')->group(function (): void {
        Route::get('/', [SmtpSettingsController::class, 'edit'])->name('edit')->middleware('permission:settings.smtp.view');
        Route::put('/', [SmtpSettingsController::class, 'update'])->name('update')->middleware('permission:settings.smtp.manage');
        Route::post('/test', [SmtpSettingsController::class, 'sendTest'])->name('test')->middleware('permission:settings.smtp.manage');
    });

    // Permission Management
    Route::prefix('permissions')->name('permissions.')->group(function () {
        Route::get('/', [PermissionController::class, 'index'])->name('index')->middleware('permission:permissions.view');
        Route::put('/roles/{role}', [PermissionController::class, 'update'])->name('update')->middleware('permission:permissions.edit');
    });

    // Department Management (Department Master)
    Route::prefix('departments')->name('departments.')->group(function () {
        Route::get('/', [DepartmentController::class, 'index'])->name('index')->middleware('permission:departments.view');
        Route::get('/create', [DepartmentController::class, 'create'])->name('create')->middleware('permission:departments.create');
        Route::post('/', [DepartmentController::class, 'store'])->name('store')->middleware('permission:departments.create');
        Route::get('/{department}', [DepartmentController::class, 'show'])->name('show')->middleware('permission:departments.view');
        Route::get('/{department}/edit', [DepartmentController::class, 'edit'])->name('edit')->middleware('permission:departments.edit');
        Route::put('/{department}', [DepartmentController::class, 'update'])->name('update')->middleware('permission:departments.edit');
        Route::patch('/{department}/status', [DepartmentController::class, 'toggleStatus'])->name('status.toggle')->middleware('permission:departments.edit');
        Route::delete('/{department}', [DepartmentController::class, 'destroy'])->name('destroy')->middleware('permission:departments.delete');
    });

    // Attendance Management Module (Admin, HR & Employee Workspace)
    Route::prefix('attendance')->name('attendance.')->group(function () {
        Route::get('/dashboard', [AttendanceController::class, 'dashboard'])->name('dashboard')->middleware('permission:attendance.view|attendance.view_all');
        Route::get('/dashboard/category-employees', [AttendanceController::class, 'categoryEmployees'])->name('dashboard.category')->middleware('permission:attendance.view|attendance.view_all');
        Route::get('/employees/{employee}/photo', [AttendanceController::class, 'employeePhoto'])->name('employees.photo')->middleware('permission:attendance.view|attendance.view_all');
        Route::get('/export/daily', [AttendanceController::class, 'exportDaily'])->name('export.daily')->middleware('permission:attendance.export');
        Route::get('/records/{record}', [AttendanceController::class, 'showRecord'])->name('records.show')->middleware('permission:attendance.view|attendance.view_all');
        Route::get('/records/{record}/photo/{type}', [AttendanceController::class, 'viewPhoto'])->name('photo')->middleware('permission:attendance.view|attendance.view_all');
        Route::post('/records/{record}/adjust', [AttendanceController::class, 'adjustRecord'])->name('records.adjust')->middleware('permission:attendance.adjust');
        Route::get('/adjustments', [AttendanceController::class, 'adjustmentsIndex'])->name('adjustments.index')->middleware('permission:attendance.adjust');
        Route::get('/reports/monthly', [AttendanceController::class, 'monthlyReport'])->name('reports.monthly')->middleware('permission:attendance.export');
        Route::get('/reports/monthly/export', [AttendanceController::class, 'exportMonthlyReport'])->name('reports.export')->middleware('permission:attendance.export');

        // Physical & Company Location Configuration
        Route::prefix('locations')->name('locations.')->middleware('permission:attendance.location.manage')->group(function () {
            Route::get('/', [LocationController::class, 'index'])->name('index');
            Route::get('/create', [LocationController::class, 'create'])->name('create');
            Route::post('/', [LocationController::class, 'store'])->name('store');
            Route::get('/{location}/edit', [LocationController::class, 'edit'])->name('edit');
            Route::put('/{location}', [LocationController::class, 'update'])->name('update');
            Route::patch('/{location}/status', [LocationController::class, 'toggleStatus'])->name('status.toggle');
            Route::delete('/{location}', [LocationController::class, 'destroy'])->name('destroy');
        });

        // Shift Management
        Route::prefix('shifts')->name('shifts.')->middleware('permission:attendance.shift.manage')->group(function () {
            Route::get('/', [ShiftController::class, 'index'])->name('index');
            Route::get('/create', [ShiftController::class, 'create'])->name('create');
            Route::post('/', [ShiftController::class, 'store'])->name('store');
            Route::post('/assign', [ShiftController::class, 'assign'])->name('assign');
            Route::get('/{shift}/employees', [ShiftController::class, 'employees'])->name('employees');
            Route::get('/{shift}/edit', [ShiftController::class, 'edit'])->name('edit');
            Route::put('/{shift}', [ShiftController::class, 'update'])->name('update');
            Route::patch('/{shift}/status', [ShiftController::class, 'toggleStatus'])->name('status.toggle');
            Route::delete('/{shift}', [ShiftController::class, 'destroy'])->name('destroy');
        });
    });

    // Daily Status Report (DSR) Module
    Route::prefix('dsr')->name('dsr.')->group(function () {
        Route::get('/', [DailyStatusReportController::class, 'index'])->name('index');
        Route::get('/my-reports', [DailyStatusReportController::class, 'myReports'])->name('my-reports');
        Route::get('/create', [DailyStatusReportController::class, 'create'])->name('create');
        Route::post('/', [DailyStatusReportController::class, 'store'])->name('store');
        Route::get('/team', [DailyStatusReportController::class, 'team'])->name('team');
        Route::get('/admin', [DailyStatusReportController::class, 'admin'])->name('admin');
        Route::get('/admin/export', [DailyStatusReportController::class, 'export'])->name('export');
        Route::get('/{report}', [DailyStatusReportController::class, 'show'])->whereNumber('report')->name('show');
        Route::get('/{report}/edit', [DailyStatusReportController::class, 'edit'])->whereNumber('report')->name('edit');
        Route::put('/{report}', [DailyStatusReportController::class, 'update'])->whereNumber('report')->name('update');
        Route::delete('/{report}', [DailyStatusReportController::class, 'destroy'])->whereNumber('report')->name('destroy');
        Route::get('/{report}/print', [DailyStatusReportController::class, 'print'])->whereNumber('report')->name('print');
    });

    // Sales Meeting Register Module
    Route::prefix('meetings')->name('meetings.')->group(function () {
        Route::get('/', [MeetingController::class, 'index'])->name('index');
        Route::get('/create', [MeetingController::class, 'create'])->name('create');
        Route::post('/', [MeetingController::class, 'store'])->name('store');
        Route::get('/{meeting}', [MeetingController::class, 'show'])->whereNumber('meeting')->name('show');
        Route::get('/{meeting}/photo', [MeetingController::class, 'viewPhoto'])->whereNumber('meeting')->name('photo');
    });

    // Employee Management Module
    Route::prefix('employees')->name('employees.')->group(function () {
        Route::get('/', [EmployeeController::class, 'index'])->name('index')->middleware('permission:employees.view');
        Route::get('/create', [EmployeeController::class, 'create'])->name('create')->middleware('permission:employees.create');
        Route::post('/', [EmployeeController::class, 'store'])->name('store')->middleware('permission:employees.create');
        Route::post('/temp-upload-document', [EmployeeController::class, 'tempUploadDocument'])->name('temp_upload_document')->middleware('permission:employees.create');
        Route::post('/temp-remove-document', [EmployeeController::class, 'tempRemoveDocument'])->name('temp_remove_document')->middleware('permission:employees.create');
        Route::get('/export', [EmployeeController::class, 'export'])->name('export')->middleware('permission:employees.view');
        Route::post('/convert-candidate/{candidate}', [EmployeeController::class, 'convertCandidate'])->name('convert_candidate')->middleware('permission:employees.create');
        Route::get('/{employee}', [EmployeeController::class, 'show'])->name('show')->middleware('permission:employees.view');
        Route::get('/{employee}/edit', [EmployeeController::class, 'edit'])->name('edit')->middleware('permission:employees.edit');
        Route::put('/{employee}', [EmployeeController::class, 'update'])->name('update')->middleware('permission:employees.edit');
        Route::patch('/{employee}/status', [EmployeeController::class, 'updateStatus'])->name('status.update')->middleware('permission:employees.edit');
        Route::delete('/{employee}', [EmployeeController::class, 'destroy'])->name('destroy')->middleware('permission:employees.delete');
        Route::get('/{employee}/joining-form/download', [EmployeeController::class, 'downloadJoiningForm'])->name('joining_form.download')->middleware('permission:employees.view');
        Route::get('/{employee}/documents/download-all', [EmployeeController::class, 'downloadAllDocuments'])->name('documents.download_all')->middleware('permission:employees.view');

        // Biometric Face Profile Management
        Route::get('/{employee}/face/photo', [EmployeeFaceController::class, 'viewPhoto'])->name('face.photo')->middleware('permission:employees.view');
        Route::post('/{employee}/face/register', [EmployeeFaceController::class, 'registerFace'])->name('face.register')->middleware('permission:employees.edit');
        Route::post('/{employee}/face/deactivate', [EmployeeFaceController::class, 'deactivateFace'])->name('face.deactivate')->middleware('permission:employees.edit');
        Route::get('/{employee}/face/history', [EmployeeFaceController::class, 'history'])->name('face.history')->middleware('permission:employees.view');
        Route::post('/face/detect', [EmployeeFaceController::class, 'detect'])->name('face.detect');
    });

    // Designation Management (Maintained for backward compatibility; menu removed from sidebar navigation)
    Route::prefix('designations')->name('designations.')->group(function () {
        Route::get('/', [DesignationController::class, 'index'])->name('index')->middleware('permission:departments.view');
        Route::get('/create', [DesignationController::class, 'create'])->name('create')->middleware('permission:departments.create');
        Route::post('/', [DesignationController::class, 'store'])->name('store')->middleware('permission:departments.create');
        Route::get('/{designation}/edit', [DesignationController::class, 'edit'])->name('edit')->middleware('permission:departments.edit');
        Route::put('/{designation}', [DesignationController::class, 'update'])->name('update')->middleware('permission:departments.edit');
        Route::patch('/{designation}/status', [DesignationController::class, 'toggleStatus'])->name('status.toggle')->middleware('permission:departments.edit');
        Route::delete('/{designation}', [DesignationController::class, 'destroy'])->name('destroy')->middleware('permission:departments.delete');
    });

    // Super Admin / Platform SaaS Management
    Route::middleware('super_admin')->group(function (): void {
        Route::get('/super-admin', [SuperAdminController::class, 'index'])->name('superadmin.index');
        Route::post('/super-admin/companies', [SuperAdminController::class, 'storeCompany'])->name('superadmin.companies.store');
        Route::patch('/super-admin/companies/{company}/toggle', [SuperAdminController::class, 'toggleStatus'])->name('superadmin.companies.toggle');
        Route::patch('/super-admin/tenants/{tenant}', [SuperAdminController::class, 'updateTenant'])->name('superadmin.tenants.update');
        Route::patch('/super-admin/tenants/{tenant}/status', [SuperAdminController::class, 'toggleTenantStatus'])->name('superadmin.tenants.status.toggle');
        Route::get('/super-admin/tenants/{tenant}/smtp', [SmtpSettingsController::class, 'editForTenant'])->name('superadmin.tenants.smtp.edit');
        Route::put('/super-admin/tenants/{tenant}/smtp', [SmtpSettingsController::class, 'updateForTenant'])->name('superadmin.tenants.smtp.update');
        Route::post('/super-admin/tenants/{tenant}/smtp/test', [SmtpSettingsController::class, 'sendTestForTenant'])->name('superadmin.tenants.smtp.test');
        Route::get('/super-admin/impersonate/{company}', [SuperAdminController::class, 'impersonate'])->name('superadmin.impersonate');
    });
});
