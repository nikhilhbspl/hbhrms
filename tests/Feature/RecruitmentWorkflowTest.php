<?php

namespace Tests\Feature;

use App\Mail\RecruitmentStageNotificationMail;
use App\Models\Candidate;
use App\Models\Company;
use App\Models\Department;
use App\Models\RecruitmentCandidate;
use App\Models\Role;
use App\Models\Tenant;
use App\Models\TenantSmtpSetting;
use App\Models\User;
use App\Services\RolePermissionService;
use App\Support\PermissionCatalog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class RecruitmentWorkflowTest extends TestCase
{
    use RefreshDatabase;

    private Tenant $tenant;

    private Company $company;

    private Department $salesDepartment;

    private Department $engineeringDepartment;

    private User $admin;

    private User $hrManager;

    private User $salesRep;

    private User $engRep;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tenant = Tenant::create([
            'name' => 'Highbrow Technologies',
            'slug' => 'highbrow-recruitment-test',
            'allow_multiple_companies' => true,
            'is_active' => true,
        ]);

        $this->company = Company::create([
            'tenant_id' => $this->tenant->id,
            'name' => 'Highbrow Technologies',
            'slug' => 'highbrow-technologies-rec',
            'subdomain' => 'highbrow-rec',
            'official_email' => 'hr@highbrow-rec.test',
            'is_active' => true,
            'is_default' => true,
        ]);

        $roleService = app(RolePermissionService::class);
        $roleService->provisionCompanyRoles($this->company);
        $roleService->ensureSuperAdminRole();

        TenantSmtpSetting::create([
            'tenant_id' => $this->tenant->id,
            'mail_host' => 'smtp.highbrow-rec.test',
            'mail_port' => 587,
            'mail_username' => 'noreply@highbrow-rec.test',
            'mail_password' => 'test-secret-password',
            'encryption' => TenantSmtpSetting::ENCRYPTION_TLS,
            'from_address' => 'noreply@highbrow-rec.test',
            'from_name' => 'Highbrow Technologies HR',
            'is_active' => true,
        ]);

        $this->salesDepartment = Department::create([
            'tenant_id' => $this->tenant->id,
            'company_id' => $this->company->id,
            'name' => 'Sales Department',
            'code' => 'SALES',
            'is_active' => true,
        ]);

        $this->engineeringDepartment = Department::create([
            'tenant_id' => $this->tenant->id,
            'company_id' => $this->company->id,
            'name' => 'Engineering Department',
            'code' => 'ENG',
            'is_active' => true,
        ]);

        $this->admin = $this->createUserWithRole(
            name: 'Anand K',
            email: 'admin@highbrow-rec.test',
            roleName: PermissionCatalog::TENANT_ADMIN_ROLE,
            legacyRole: 'company_admin',
            isTenantAdmin: true,
        );

        $this->hrManager = $this->createUserWithRole(
            name: 'Neha HR',
            email: 'hr@highbrow-rec.test',
            roleName: PermissionCatalog::HR_MANAGER_ROLE,
            legacyRole: 'hr_manager',
        );

        $this->salesRep = $this->createUserWithRole(
            name: 'Rohan Sales Rep',
            email: 'salesrep@highbrow-rec.test',
            roleName: PermissionCatalog::EMPLOYEE_ROLE,
            legacyRole: 'employee',
            departmentId: $this->salesDepartment->id,
        );

        $this->engRep = $this->createUserWithRole(
            name: 'Priya Eng Rep',
            email: 'engrep@highbrow-rec.test',
            roleName: PermissionCatalog::EMPLOYEE_ROLE,
            legacyRole: 'employee',
            departmentId: $this->engineeringDepartment->id,
        );

        $this->salesDepartment->update(['recruitment_representative_id' => $this->salesRep->id]);
        $this->engineeringDepartment->update(['recruitment_representative_id' => $this->engRep->id]);
    }

    private function createUserWithRole(
        string $name,
        string $email,
        string $roleName,
        string $legacyRole,
        bool $isTenantAdmin = false,
        ?int $departmentId = null,
        ?Company $company = null,
        ?Tenant $tenant = null,
    ): User {
        $targetCompany = $company ?? $this->company;
        $targetTenant = $tenant ?? $this->tenant;

        $user = User::factory()->create([
            'name' => $name,
            'email' => $email,
            'role' => $legacyRole,
            'company_id' => $targetCompany->id,
            'tenant_id' => $targetTenant->id,
            'department_id' => $departmentId,
            'is_tenant_admin' => $isTenantAdmin,
            'is_active' => true,
        ]);

        DB::table('company_user')->insertOrIgnore([
            'tenant_id' => $targetTenant->id,
            'company_id' => $targetCompany->id,
            'user_id' => $user->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $role = Role::query()->where('name', $roleName)->where('guard_name', 'web')->firstOrFail();
        app(RolePermissionService::class)->assignTenantRole($user, $role);

        return $user->fresh();
    }

    public function test_complete_six_step_recruitment_to_onboarding_workflow_with_email_notifications(): void
    {
        Mail::fake();
        Storage::fake('local');

        // Step 0: Verify Upload Resume form renders without Blade/Parse errors
        $this->actingAs($this->hrManager)
            ->get(route('recruitment.create'))
            ->assertOk()
            ->assertSee('Upload Candidate Resume');

        // Step 1: HR uploads candidate resume selecting Sales Department
        $resumeFile = UploadedFile::fake()->create('arjun_mehta_resume.pdf', 120, 'application/pdf');

        $uploadResponse = $this->actingAs($this->hrManager)->post(route('recruitment.store'), [
            'company_id' => $this->company->id,
            'department_id' => $this->salesDepartment->id,
            'candidate_name' => 'Arjun Mehta',
            'email' => 'arjun.mehta@example.com',
            'phone' => '9876543210',
            'position_applied' => 'Enterprise Sales Executive',
            'notes' => 'Strong B2B SaaS pipeline experience.',
            'resume' => $resumeFile,
        ]);

        $candidate = RecruitmentCandidate::query()->firstOrFail();
        $uploadResponse->assertRedirect(route('recruitment.show', $candidate));

        $this->assertSame(RecruitmentCandidate::STATUS_UPLOADED, $candidate->status);
        $this->assertSame($this->salesRep->id, $candidate->department_reviewer_id);
        Storage::disk('local')->assertExists($candidate->resume_path);

        Mail::assertSent(RecruitmentStageNotificationMail::class, fn ($mail) => $mail->hasTo($this->admin->email));
        Mail::assertSent(RecruitmentStageNotificationMail::class, fn ($mail) => $mail->hasTo($this->salesRep->email));

        // Department Isolation check: Engineering Rep cannot view or screen Sales candidate
        $this->actingAs($this->engRep)
            ->get(route('recruitment.show', $candidate))
            ->assertForbidden();

        // Step 2: Sales Department Rep shortlists candidate with date + 2-3 slots
        Mail::fake();
        $proposedDate = now()->addDays(2)->toDateString();

        $this->actingAs($this->salesRep)
            ->post(route('recruitment.screen', $candidate), [
                'decision' => 'shortlisted',
                'proposed_date' => $proposedDate,
                'slot_1' => '10:30 AM - 11:15 AM',
                'slot_2' => '02:00 PM - 02:45 PM',
                'slot_3' => '04:30 PM - 05:15 PM',
                'screening_remarks' => 'Relevant CRM and enterprise sales history.',
            ])
            ->assertRedirect(route('recruitment.show', $candidate));

        $candidate->refresh();
        $this->assertSame(RecruitmentCandidate::STATUS_SHORTLISTED_DEPT, $candidate->status);
        $deptInterview = $candidate->departmentInterview();
        $this->assertNotNull($deptInterview);
        $this->assertSame(['10:30 AM - 11:15 AM', '02:00 PM - 02:45 PM', '04:30 PM - 05:15 PM'], $deptInterview->time_slots);

        Mail::assertSent(RecruitmentStageNotificationMail::class, fn ($mail) => $mail->hasTo($this->hrManager->email));

        // Onboarding must still be blocked before Admin selection
        $this->actingAs($this->hrManager)
            ->post(route('recruitment.proceed_onboarding', $candidate))
            ->assertForbidden();

        // Step 3: Sales Department Rep submits 1-5 rating feedback and forwards to Admin Round
        Mail::fake();
        $this->actingAs($this->salesRep)
            ->post(route('recruitment.dept_feedback', $candidate), [
                'selected_slot' => '10:30 AM - 11:15 AM',
                'technical_rating' => 5,
                'communication_rating' => 4,
                'problem_solving_rating' => 4,
                'culture_fit_rating' => 5,
                'overall_rating' => 5,
                'strengths' => 'Articulate discovery questions and quota attainment.',
                'concerns' => 'Requires product onboarding for our vertical.',
                'feedback_summary' => 'Recommended for final leadership evaluation.',
                'forward_to_admin' => 'yes',
            ])
            ->assertRedirect(route('recruitment.show', $candidate));

        $candidate->refresh();
        $this->assertSame(RecruitmentCandidate::STATUS_FORWARDED_ADMIN, $candidate->status);
        $this->assertSame(5, $candidate->departmentInterview()->overall_rating);

        Mail::assertSent(RecruitmentStageNotificationMail::class, fn ($mail) => $mail->hasTo($this->admin->email));

        // Non-admin (Sales Rep or HR Manager) cannot submit Admin interview schedule or decision
        $this->actingAs($this->salesRep)
            ->post(route('recruitment.admin_schedule', $candidate), [
                'proposed_date' => now()->addDays(3)->toDateString(),
                'slot_1' => '11:00 AM - 11:45 AM',
                'slot_2' => '03:00 PM - 03:45 PM',
            ])
            ->assertForbidden();

        // Step 4: Admin schedules interview date & 2 slots
        $adminDate = now()->addDays(3)->toDateString();
        $this->actingAs($this->admin)
            ->post(route('recruitment.admin_schedule', $candidate), [
                'proposed_date' => $adminDate,
                'slot_1' => '11:00 AM - 11:45 AM',
                'slot_2' => '03:30 PM - 04:15 PM',
            ])
            ->assertRedirect(route('recruitment.show', $candidate));

        $candidate->refresh();
        $this->assertSame(RecruitmentCandidate::STATUS_ADMIN_SCHEDULED, $candidate->status);

        // Step 5: Admin completes 1-5 ratings and selects candidate
        Mail::fake();
        $this->actingAs($this->admin)
            ->post(route('recruitment.admin_decision', $candidate), [
                'selected_slot' => '11:00 AM - 11:45 AM',
                'technical_rating' => 5,
                'communication_rating' => 5,
                'problem_solving_rating' => 4,
                'culture_fit_rating' => 5,
                'overall_rating' => 5,
                'feedback_summary' => 'Excellent cultural and leadership fit for Sales.',
                'final_decision' => 'selected',
                'final_remarks' => 'Approved for immediate onboarding offer.',
            ])
            ->assertRedirect(route('recruitment.show', $candidate));

        $candidate->refresh();
        $this->assertSame(RecruitmentCandidate::STATUS_SELECTED, $candidate->status);
        $this->assertTrue($candidate->isEligibleForOnboarding());
        Mail::assertSent(RecruitmentStageNotificationMail::class, fn ($mail) => $mail->hasTo($this->hrManager->email));

        // Step 6: HR initiates Employee Onboarding ONLY after Admin Selected status
        $proceedResponse = $this->actingAs($this->hrManager)
            ->post(route('recruitment.proceed_onboarding', $candidate));

        $candidate->refresh();
        $this->assertNotNull($candidate->onboarding_candidate_id);

        $onboardingCandidate = Candidate::query()->findOrFail($candidate->onboarding_candidate_id);
        $proceedResponse->assertRedirect(route('onboarding.show', $onboardingCandidate));

        $this->assertSame('arjun.mehta@example.com', $onboardingCandidate->email);
        $this->assertSame($this->salesDepartment->id, $onboardingCandidate->department_id);
        $this->assertNotNull($onboardingCandidate->resume_path);
        Storage::disk('local')->assertExists($onboardingCandidate->resume_path);
        $this->assertDatabaseHas('onboarding_records', ['candidate_id' => $onboardingCandidate->id]);
        $this->assertDatabaseHas('onboarding_tokens', ['candidate_id' => $onboardingCandidate->id]);

        // Pre-onboarding page link should appear on Onboarding profile and recruitment history remains intact
        $this->actingAs($this->hrManager)
            ->get(route('onboarding.show', $onboardingCandidate))
            ->assertOk()
            ->assertSee('Pre-Onboarding History');

        $this->actingAs($this->hrManager)
            ->get(route('recruitment.show', $candidate))
            ->assertOk()
            ->assertSee('Moved to Employee Onboarding');

        // Duplicate onboarding trigger is rejected once already onboarded
        $this->actingAs($this->hrManager)
            ->post(route('recruitment.proceed_onboarding', $candidate))
            ->assertForbidden();
    }

    public function test_rejections_at_screening_dept_and_admin_close_process_and_block_onboarding(): void
    {
        Mail::fake();
        Storage::fake('local');

        // Case A: Screening rejection
        $this->actingAs($this->hrManager)->post(route('recruitment.store'), [
            'company_id' => $this->company->id,
            'department_id' => $this->salesDepartment->id,
            'candidate_name' => 'Screened Out',
            'email' => 'screened.out@example.com',
            'phone' => '9811111111',
            'position_applied' => 'Sales Executive',
            'resume' => UploadedFile::fake()->create('cv1.pdf', 50, 'application/pdf'),
        ]);

        $candA = RecruitmentCandidate::query()->where('email', 'screened.out@example.com')->firstOrFail();

        $this->actingAs($this->salesRep)
            ->post(route('recruitment.screen', $candA), [
                'decision' => 'rejected',
                'screening_remarks' => 'Lacks required territory sales experience.',
            ])
            ->assertRedirect(route('recruitment.show', $candA));

        $candA->refresh();
        $this->assertSame(RecruitmentCandidate::STATUS_REJECTED_SCREENING, $candA->status);
        $this->assertTrue($candA->isClosed());
        Mail::assertSent(RecruitmentStageNotificationMail::class, fn ($mail) => $mail->hasTo($this->hrManager->email));

        $this->actingAs($this->hrManager)
            ->post(route('recruitment.proceed_onboarding', $candA))
            ->assertForbidden();

        // Case B: Dept interview "Not forwarded to Admin"
        $this->actingAs($this->hrManager)->post(route('recruitment.store'), [
            'company_id' => $this->company->id,
            'department_id' => $this->salesDepartment->id,
            'candidate_name' => 'Dept Rejected',
            'email' => 'dept.rejected@example.com',
            'phone' => '9822222222',
            'position_applied' => 'Sales Executive',
            'resume' => UploadedFile::fake()->create('cv2.pdf', 50, 'application/pdf'),
        ]);

        $candB = RecruitmentCandidate::query()->where('email', 'dept.rejected@example.com')->firstOrFail();

        $this->actingAs($this->salesRep)->post(route('recruitment.screen', $candB), [
            'decision' => 'shortlisted',
            'proposed_date' => now()->addDay()->toDateString(),
            'slot_1' => '10:00 AM - 10:30 AM',
            'slot_2' => '02:00 PM - 02:30 PM',
        ]);

        $this->actingAs($this->salesRep)->post(route('recruitment.dept_feedback', $candB), [
            'technical_rating' => 2,
            'communication_rating' => 2,
            'problem_solving_rating' => 2,
            'culture_fit_rating' => 3,
            'overall_rating' => 2,
            'feedback_summary' => 'Did not clear role-play assessment.',
            'forward_to_admin' => 'no',
        ]);

        $candB->refresh();
        $this->assertSame(RecruitmentCandidate::STATUS_REJECTED_DEPT, $candB->status);
        $this->actingAs($this->hrManager)
            ->post(route('recruitment.proceed_onboarding', $candB))
            ->assertForbidden();

        // Case C: Admin final rejection
        $this->actingAs($this->hrManager)->post(route('recruitment.store'), [
            'company_id' => $this->company->id,
            'department_id' => $this->salesDepartment->id,
            'candidate_name' => 'Admin Rejected',
            'email' => 'admin.rejected@example.com',
            'phone' => '9833333333',
            'position_applied' => 'Sales Executive',
            'resume' => UploadedFile::fake()->create('cv3.pdf', 50, 'application/pdf'),
        ]);

        $candC = RecruitmentCandidate::query()->where('email', 'admin.rejected@example.com')->firstOrFail();

        $this->actingAs($this->salesRep)->post(route('recruitment.screen', $candC), [
            'decision' => 'shortlisted',
            'proposed_date' => now()->addDay()->toDateString(),
            'slot_1' => '10:00 AM - 10:30 AM',
            'slot_2' => '02:00 PM - 02:30 PM',
        ]);

        $this->actingAs($this->salesRep)->post(route('recruitment.dept_feedback', $candC), [
            'technical_rating' => 4,
            'communication_rating' => 4,
            'problem_solving_rating' => 4,
            'culture_fit_rating' => 4,
            'overall_rating' => 4,
            'feedback_summary' => 'Good technical fit.',
            'forward_to_admin' => 'yes',
        ]);

        $this->actingAs($this->admin)->post(route('recruitment.admin_decision', $candC), [
            'technical_rating' => 3,
            'communication_rating' => 3,
            'problem_solving_rating' => 3,
            'culture_fit_rating' => 2,
            'overall_rating' => 3,
            'feedback_summary' => 'Compensation and relocation expectations misaligned.',
            'final_decision' => 'rejected',
        ]);

        $candC->refresh();
        $this->assertSame(RecruitmentCandidate::STATUS_REJECTED_FINAL, $candC->status);
        $this->actingAs($this->hrManager)
            ->post(route('recruitment.proceed_onboarding', $candC))
            ->assertForbidden();
    }

    public function test_cross_tenant_recruitment_records_are_strictly_isolated(): void
    {
        Mail::fake();
        Storage::fake('local');

        $otherTenant = Tenant::create([
            'name' => 'External Corp',
            'slug' => 'external-corp-rec',
            'allow_multiple_companies' => false,
            'is_active' => true,
        ]);

        $otherCompany = Company::create([
            'tenant_id' => $otherTenant->id,
            'name' => 'External Corp',
            'slug' => 'external-corp-co',
            'subdomain' => 'external-co',
            'official_email' => 'hr@external.test',
            'is_active' => true,
            'is_default' => true,
        ]);

        $otherAdmin = $this->createUserWithRole(
            name: 'External Admin',
            email: 'admin@external.test',
            roleName: PermissionCatalog::TENANT_ADMIN_ROLE,
            legacyRole: 'company_admin',
            isTenantAdmin: true,
            company: $otherCompany,
            tenant: $otherTenant,
        );

        $this->actingAs($this->hrManager)->post(route('recruitment.store'), [
            'company_id' => $this->company->id,
            'department_id' => $this->salesDepartment->id,
            'candidate_name' => 'Private Candidate',
            'email' => 'private@highbrow-rec.test',
            'phone' => '9899999999',
            'position_applied' => 'Account Manager',
            'resume' => UploadedFile::fake()->create('private.pdf', 50, 'application/pdf'),
        ]);

        $candidate = RecruitmentCandidate::query()->firstOrFail();

        // Other tenant admin cannot view, download resume, or review candidate from Highbrow Technologies
        $showRes = $this->actingAs($otherAdmin)->get(route('recruitment.show', $candidate));
        $this->assertContains($showRes->getStatusCode(), [403, 404]);

        $resumeRes = $this->actingAs($otherAdmin)->get(route('recruitment.resume', $candidate));
        $this->assertContains($resumeRes->getStatusCode(), [403, 404]);

        $reviewRes = $this->actingAs($otherAdmin)->post(route('recruitment.admin_decision', $candidate), [
            'technical_rating' => 5,
            'communication_rating' => 5,
            'problem_solving_rating' => 5,
            'culture_fit_rating' => 5,
            'overall_rating' => 5,
            'feedback_summary' => 'Unauthorized',
            'final_decision' => 'selected',
        ]);
        $this->assertContains($reviewRes->getStatusCode(), [403, 404]);

        // Index for other tenant admin must not show Highbrow candidate
        $this->actingAs($otherAdmin)
            ->get(route('recruitment.index'))
            ->assertOk()
            ->assertDontSee('Private Candidate');
    }

    public function test_super_admin_is_hidden_from_tenant_dropdowns_users_list_and_notifications(): void
    {
        Mail::fake();
        Storage::fake('local');

        // Even if a Super Admin user shares company_id / tenant_id with the tenant, it must stay invisible in tenant logins
        $superAdmin = $this->createUserWithRole(
            name: 'Platform Super Admin',
            email: 'platform.superadmin@example.com',
            roleName: PermissionCatalog::SUPER_ADMIN_ROLE,
            legacyRole: 'super_admin',
        );

        // 1. Recruitment upload dropdown (Department Recruitment Representative) must exclude Super Admin
        $this->actingAs($this->hrManager)
            ->get(route('recruitment.create'))
            ->assertOk()
            ->assertDontSee('Platform Super Admin')
            ->assertDontSee('platform.superadmin@example.com');

        // 2. Submitting Super Admin as department_reviewer_id must be rejected
        $this->actingAs($this->hrManager)
            ->post(route('recruitment.store'), [
                'company_id' => $this->company->id,
                'department_id' => $this->salesDepartment->id,
                'department_reviewer_id' => $superAdmin->id,
                'candidate_name' => 'Test Candidate',
                'email' => 'test.candidate@example.com',
                'phone' => '9876500001',
                'position_applied' => 'Analyst',
                'resume' => UploadedFile::fake()->create('cv.pdf', 50, 'application/pdf'),
            ])
            ->assertSessionHasErrors('department_reviewer_id');

        // 3. Department Master create/edit representative dropdowns & validation must exclude Super Admin
        $this->actingAs($this->admin)
            ->get(route('departments.create'))
            ->assertOk()
            ->assertDontSee('Platform Super Admin');

        $this->actingAs($this->admin)
            ->get(route('departments.edit', $this->salesDepartment))
            ->assertOk()
            ->assertDontSee('Platform Super Admin');

        $this->actingAs($this->admin)
            ->put(route('departments.update', $this->salesDepartment), [
                'name' => $this->salesDepartment->name,
                'code' => $this->salesDepartment->code,
                'recruitment_representative_id' => $superAdmin->id,
                'is_active' => 1,
            ])
            ->assertSessionHasErrors('recruitment_representative_id');

        // 4. Tenant User Management listing & direct edit must hide/block Super Admin
        $this->actingAs($this->admin)
            ->get(route('users.index'))
            ->assertOk()
            ->assertDontSee('Platform Super Admin')
            ->assertDontSee('platform.superadmin@example.com');

        $this->actingAs($this->admin)
            ->get(route('users.edit', $superAdmin))
            ->assertForbidden();

        // 5. Recruitment email notifications must NOT be sent to Super Admin
        $this->actingAs($this->hrManager)
            ->post(route('recruitment.store'), [
                'company_id' => $this->company->id,
                'department_id' => $this->salesDepartment->id,
                'candidate_name' => 'Valid Candidate',
                'email' => 'valid.candidate@example.com',
                'phone' => '9876500002',
                'position_applied' => 'Analyst',
                'resume' => UploadedFile::fake()->create('cv_valid.pdf', 50, 'application/pdf'),
            ]);

        Mail::assertNotSent(RecruitmentStageNotificationMail::class, fn ($mail) => $mail->hasTo($superAdmin->email));
    }
}
