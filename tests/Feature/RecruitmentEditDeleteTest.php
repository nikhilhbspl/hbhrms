<?php

namespace Tests\Feature;

use App\Models\Candidate;
use App\Models\Company;
use App\Models\Department;
use App\Models\RecruitmentCandidate;
use App\Models\RecruitmentInterview;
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

class RecruitmentEditDeleteTest extends TestCase
{
    use RefreshDatabase;

    private Tenant $tenant;

    private Company $companyA;

    private Company $companyB;

    private Department $salesA;

    private Department $engA;

    private Department $opsB;

    private User $superAdmin;

    private User $tenantAdmin;

    private User $hrManager;

    private User $shopManager;

    private User $salesRep;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tenant = Tenant::create([
            'name' => 'Highbrow Technologies',
            'slug' => 'highbrow-edit-delete-test',
            'allow_multiple_companies' => true,
            'is_active' => true,
        ]);

        $this->companyA = Company::create([
            'tenant_id' => $this->tenant->id,
            'name' => 'Highbrow Technologies',
            'slug' => 'highbrow-a',
            'subdomain' => 'highbrow-a',
            'official_email' => 'hr@highbrow-a.test',
            'is_active' => true,
            'is_default' => true,
        ]);

        $this->companyB = Company::create([
            'tenant_id' => $this->tenant->id,
            'name' => 'SAPARITO HOSPITALITY',
            'slug' => 'saparito-b',
            'subdomain' => 'saparito-b',
            'official_email' => 'hr@saparito-b.test',
            'is_active' => true,
            'is_default' => false,
        ]);

        $roleService = app(RolePermissionService::class);
        $roleService->provisionCompanyRoles($this->companyA);
        $roleService->ensureSuperAdminRole();

        TenantSmtpSetting::create([
            'tenant_id' => $this->tenant->id,
            'mail_host' => 'smtp.highbrow.test',
            'mail_port' => 587,
            'mail_username' => 'noreply@highbrow.test',
            'mail_password' => 'secret-pass',
            'encryption' => 'tls',
            'from_address' => 'noreply@highbrow.test',
            'from_name' => 'Highbrow HR',
            'is_active' => true,
        ]);

        $this->salesA = Department::create([
            'tenant_id' => $this->tenant->id,
            'company_id' => $this->companyA->id,
            'name' => 'Sales',
            'code' => 'SALES',
            'is_active' => true,
        ]);

        $this->engA = Department::create([
            'tenant_id' => $this->tenant->id,
            'company_id' => $this->companyA->id,
            'name' => 'Engineering',
            'code' => 'ENG',
            'is_active' => true,
        ]);

        $this->opsB = Department::create([
            'tenant_id' => $this->tenant->id,
            'company_id' => $this->companyB->id,
            'name' => 'Hospitality',
            'code' => 'HOSP',
            'is_active' => true,
        ]);

        $this->superAdmin = $this->createUser('Super Admin', 'superadmin@test.local', PermissionCatalog::SUPER_ADMIN_ROLE, 'super_admin', false, null, $this->companyA, null);
        $this->tenantAdmin = $this->createUser('Anand K', 'admin@highbrow.test', PermissionCatalog::TENANT_ADMIN_ROLE, 'company_admin', true, null, $this->companyA, $this->tenant);
        $this->hrManager = $this->createUser('Jaya HR', 'hr@highbrow.test', PermissionCatalog::HR_MANAGER_ROLE, 'hr_manager', false, null, $this->companyA, $this->tenant);
        $this->shopManager = $this->createUser('Store Manager', 'shop@highbrow.test', PermissionCatalog::SHOP_MANAGER_ROLE, 'shop_manager', false, $this->opsB->id, $this->companyB, $this->tenant);
        $this->salesRep = $this->createUser('Sales Rep', 'rep@highbrow.test', PermissionCatalog::EMPLOYEE_ROLE, 'employee', false, $this->salesA->id, $this->companyA, $this->tenant);
    }

    private function createUser(
        string $name,
        string $email,
        string $roleName,
        string $legacyRole,
        bool $isTenantAdmin,
        ?int $deptId,
        Company $company,
        ?Tenant $tenant,
    ): User {
        $user = User::factory()->create([
            'name' => $name,
            'email' => $email,
            'role' => $legacyRole,
            'tenant_id' => $tenant?->id,
            'company_id' => $company->id,
            'department_id' => $deptId,
            'is_tenant_admin' => $isTenantAdmin,
            'is_active' => true,
        ]);

        if ($tenant) {
            $tenantCompanies = Company::withoutGlobalScopes()->where('tenant_id', $tenant->id)->get();
            foreach ($tenantCompanies as $comp) {
                if ($isTenantAdmin || $legacyRole === 'hr_manager' || $comp->id === $company->id) {
                    DB::table('company_user')->insertOrIgnore([
                        'tenant_id' => $tenant->id,
                        'company_id' => $comp->id,
                        'user_id' => $user->id,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }
            }
        }

        $role = Role::query()->where('name', $roleName)->where('guard_name', 'web')->firstOrFail();
        app(RolePermissionService::class)->assignTenantRole($user, $role);

        return $user->fresh();
    }

    private function seedCandidate(Company $company, Department $department, string $status = RecruitmentCandidate::STATUS_UPLOADED): RecruitmentCandidate
    {
        Storage::fake('local');
        Mail::fake();

        $file = UploadedFile::fake()->create('initial_resume.pdf', 80, 'application/pdf');
        $path = $file->storeAs("recruitment_resumes/{$company->id}", 'initial_'.uniqid().'.pdf', 'local');

        return RecruitmentCandidate::withoutGlobalScopes()->create([
            'tenant_id' => $company->tenant_id,
            'company_id' => $company->id,
            'department_id' => $department->id,
            'uploaded_by' => $this->hrManager->id,
            'department_reviewer_id' => $this->salesRep->id,
            'candidate_code' => RecruitmentCandidate::generateUniqueCode($company->id),
            'candidate_name' => 'Aarav Kulkarni',
            'email' => 'aarav@example.com',
            'phone' => '9876543210',
            'position_applied' => 'Sales Associate',
            'notes' => 'Initial upload notes.',
            'resume_path' => $path,
            'resume_original_name' => 'initial_resume.pdf',
            'resume_mime_type' => 'application/pdf',
            'resume_size_bytes' => 81920,
            'status' => $status,
        ]);
    }

    public function test_admin_can_edit_candidate_preserving_code_uploader_resume_and_interview_history(): void
    {
        $cand = $this->seedCandidate($this->companyA, $this->salesA, RecruitmentCandidate::STATUS_SHORTLISTED_DEPT);
        $oldResumePath = $cand->resume_path;

        RecruitmentInterview::withoutGlobalScopes()->create([
            'tenant_id' => $this->tenant->id,
            'company_id' => $this->companyA->id,
            'recruitment_candidate_id' => $cand->id,
            'round_type' => RecruitmentInterview::ROUND_DEPARTMENT,
            'interviewer_id' => $this->salesRep->id,
            'proposed_date' => now()->addDay()->toDateString(),
            'time_slots' => ['10:00 AM - 10:45 AM', '02:00 PM - 02:45 PM'],
            'technical_rating' => 4,
            'overall_rating' => 4,
            'feedback_summary' => 'Good initial screening',
            'decision' => 'forward_to_admin',
        ]);

        $newResume = UploadedFile::fake()->create('updated_cv.pdf', 100, 'application/pdf');

        $this->actingAs($this->tenantAdmin)
            ->get(route('recruitment.edit', $cand))
            ->assertOk()
            ->assertSee($cand->candidate_code)
            ->assertSee('Aarav Kulkarni');

        $this->actingAs($this->tenantAdmin)
            ->put(route('recruitment.update', $cand), [
                'company_id' => $this->companyA->id,
                'department_id' => $this->engA->id,
                'department_reviewer_id' => $this->tenantAdmin->id,
                'candidate_name' => 'Aarav N. Kulkarni',
                'date_of_birth' => '1997-05-14',
                'gender' => 'Male',
                'email' => 'aarav.updated@example.com',
                'phone' => '9999988888',
                'address' => 'Pune, Maharashtra',
                'position_applied' => 'Technical Sales Lead',
                'notes' => 'Updated remarks from Admin.',
                'resume' => $newResume,
                'status' => RecruitmentCandidate::STATUS_FORWARDED_ADMIN,
                'screening_decision' => 'shortlisted',
                'screening_remarks' => 'Strong profile',
                'dept_proposed_date' => now()->addDays(2)->toDateString(),
                'dept_slot_1' => '11:00 AM - 11:45 AM',
                'dept_slot_2' => '03:00 PM - 03:45 PM',
                'dept_technical_rating' => 5,
                'dept_communication_rating' => 5,
                'dept_problem_solving_rating' => 4,
                'dept_culture_fit_rating' => 5,
                'dept_overall_rating' => 5,
                'dept_feedback_summary' => 'Updated feedback score.',
            ])
            ->assertRedirect(route('recruitment.show', $cand));

        $cand->refresh();
        $this->assertSame('REC-0001', $cand->candidate_code);
        $this->assertSame($this->hrManager->id, $cand->uploaded_by);
        $this->assertSame($this->tenantAdmin->id, $cand->updated_by);
        $this->assertSame('Aarav N. Kulkarni', $cand->candidate_name);
        $this->assertSame('1997-05-14', $cand->date_of_birth?->format('Y-m-d'));
        $this->assertSame('Male', $cand->gender);
        $this->assertSame('Pune, Maharashtra', $cand->address);
        $this->assertSame($this->engA->id, $cand->department_id);
        $this->assertSame(RecruitmentCandidate::STATUS_FORWARDED_ADMIN, $cand->status);
        $this->assertNotSame($oldResumePath, $cand->resume_path);
        Storage::disk('local')->assertExists($oldResumePath);
        Storage::disk('local')->assertExists($cand->resume_path);
        $this->assertCount(1, $cand->interviews);
        $this->assertSame(5, $cand->departmentInterview()->overall_rating);

        // Updated details appear on listing
        $this->actingAs($this->tenantAdmin)
            ->get(route('recruitment.index'))
            ->assertOk()
            ->assertSee('Aarav N. Kulkarni')
            ->assertSee('Technical Sales Lead');
    }

    public function test_hr_manager_and_other_roles_require_explicit_edit_and_delete_permissions(): void
    {
        $cand = $this->seedCandidate($this->companyA, $this->salesA);

        // Default HR Manager does NOT have edit or delete permissions
        $this->actingAs($this->hrManager)->get(route('recruitment.edit', $cand))->assertForbidden();
        $this->actingAs($this->hrManager)->put(route('recruitment.update', $cand), [
            'company_id' => $this->companyA->id,
            'department_id' => $this->salesA->id,
            'candidate_name' => 'Blocked Edit',
            'email' => $cand->email,
            'phone' => $cand->phone,
            'position_applied' => $cand->position_applied,
            'status' => $cand->status,
        ])->assertForbidden();
        $this->actingAs($this->hrManager)->delete(route('recruitment.destroy', $cand))->assertForbidden();

        // Sales employee without permission cannot edit or delete
        $this->actingAs($this->salesRep)->get(route('recruitment.edit', $cand))->assertForbidden();
        $this->actingAs($this->salesRep)->delete(route('recruitment.destroy', $cand))->assertForbidden();

        // Grant edit & delete permissions explicitly to HR Manager role
        $hrRole = Role::query()->where('name', PermissionCatalog::HR_MANAGER_ROLE)->firstOrFail();
        $hrRole->givePermissionTo(['recruitment.candidate.edit', 'recruitment.candidate.delete']);
        app(RolePermissionService::class)->clearCache();

        $this->actingAs($this->hrManager->fresh())
            ->get(route('recruitment.index'))
            ->assertOk()
            ->assertSee('Edit Candidate')
            ->assertSee('Delete Candidate');

        $this->actingAs($this->hrManager->fresh())
            ->put(route('recruitment.update', $cand), [
                'company_id' => $this->companyA->id,
                'department_id' => $this->salesA->id,
                'candidate_name' => 'HR Permitted Edit',
                'email' => $cand->email,
                'phone' => $cand->phone,
                'position_applied' => $cand->position_applied,
                'status' => $cand->status,
            ])
            ->assertRedirect(route('recruitment.show', $cand));

        $this->assertSame('HR Permitted Edit', $cand->fresh()->candidate_name);

        // Authorized HR Manager can delete eligible candidate
        $this->actingAs($this->hrManager->fresh())
            ->delete(route('recruitment.destroy', $cand))
            ->assertRedirect(route('recruitment.index'));

        $this->assertSoftDeleted('recruitment_candidates', ['id' => $cand->id, 'deleted_by' => $this->hrManager->id]);
    }

    public function test_restricted_stage_and_onboarding_linked_candidates_cannot_be_deleted(): void
    {
        // Selected candidate is restricted from deletion
        $selected = $this->seedCandidate($this->companyA, $this->salesA, RecruitmentCandidate::STATUS_SELECTED);

        $this->actingAs($this->tenantAdmin)
            ->deleteJson(route('recruitment.destroy', $selected))
            ->assertStatus(422)
            ->assertJson(['success' => false]);

        $this->assertDatabaseHas('recruitment_candidates', ['id' => $selected->id, 'deleted_at' => null]);

        // Candidate linked to an onboarding record is restricted regardless of status
        $linked = $this->seedCandidate($this->companyA, $this->salesA, RecruitmentCandidate::STATUS_FORWARDED_ADMIN);
        $onboardingCandidate = Candidate::create([
            'company_id' => $this->companyA->id,
            'department_id' => $this->salesA->id,
            'first_name' => 'Linked',
            'last_name' => 'Candidate',
            'email' => 'linked@example.com',
            'mobile' => '9811111111',
            'designation' => 'Executive',
            'onboarding_status' => 'approved',
            'current_stage' => 'joined',
        ]);
        $linked->update(['onboarding_candidate_id' => $onboardingCandidate->id]);

        $this->actingAs($this->tenantAdmin)
            ->deleteJson(route('recruitment.destroy', $linked))
            ->assertStatus(422)
            ->assertJson(['success' => false]);

        $this->assertDatabaseHas('recruitment_candidates', ['id' => $linked->id, 'deleted_at' => null]);
    }

    public function test_soft_delete_preserves_interviews_logs_resume_and_allows_admin_restore(): void
    {
        $cand = $this->seedCandidate($this->companyA, $this->salesA, RecruitmentCandidate::STATUS_REJECTED_SCREENING);
        $resumePath = $cand->resume_path;

        $interview = RecruitmentInterview::withoutGlobalScopes()->create([
            'tenant_id' => $this->tenant->id,
            'company_id' => $this->companyA->id,
            'recruitment_candidate_id' => $cand->id,
            'round_type' => RecruitmentInterview::ROUND_DEPARTMENT,
            'interviewer_id' => $this->salesRep->id,
            'overall_rating' => 2,
            'feedback_summary' => 'Did not pass.',
            'decision' => 'rejected',
        ]);

        $this->actingAs($this->tenantAdmin)
            ->delete(route('recruitment.destroy', $cand))
            ->assertRedirect(route('recruitment.index'));

        // Excluded from active index table (note flash success message cites deleted name once)
        $this->actingAs($this->tenantAdmin)
            ->get(route('recruitment.index'))
            ->assertOk()
            ->assertSee('No recruitment candidates found.')
            ->assertDontSee($cand->email);

        // Interviews, logs & resume remain preserved
        $this->assertDatabaseHas('recruitment_interviews', ['id' => $interview->id]);
        $this->assertDatabaseHas('recruitment_activity_logs', [
            'recruitment_candidate_id' => $cand->id,
            'action' => 'Candidate Record Archived (Soft Deleted)',
        ]);
        Storage::disk('local')->assertExists($resumePath);

        // Authorized admin can view archived records and restore
        $this->actingAs($this->tenantAdmin)
            ->get(route('recruitment.index', ['archived' => 1]))
            ->assertOk()
            ->assertSee($cand->candidate_code);

        $this->actingAs($this->tenantAdmin)
            ->post(route('recruitment.restore', $cand->id))
            ->assertRedirect(route('recruitment.index'));

        $this->assertDatabaseHas('recruitment_candidates', ['id' => $cand->id, 'deleted_at' => null, 'deleted_by' => null]);
    }

    public function test_cross_tenant_and_company_context_isolation_on_edit_and_delete(): void
    {
        $candB = $this->seedCandidate($this->companyB, $this->opsB);

        // Create external Tenant 2 with Tenant Admin
        $otherTenant = Tenant::create([
            'name' => 'External Corp',
            'slug' => 'external-edit-del',
            'allow_multiple_companies' => false,
            'is_active' => true,
        ]);
        $otherCompany = Company::create([
            'tenant_id' => $otherTenant->id,
            'name' => 'External Corp Pvt',
            'slug' => 'external-pvt',
            'subdomain' => 'external-pvt',
            'official_email' => 'hr@external-pvt.test',
            'is_active' => true,
            'is_default' => true,
        ]);
        $otherAdmin = $this->createUser('Other Admin', 'admin@external-pvt.test', PermissionCatalog::TENANT_ADMIN_ROLE, 'company_admin', true, null, $otherCompany, $otherTenant);

        // Cross-tenant edit/delete attempts are strictly blocked (403/404)
        $editRes = $this->actingAs($otherAdmin)->get(route('recruitment.edit', $candB));
        $this->assertContains($editRes->getStatusCode(), [403, 404]);

        $updRes = $this->actingAs($otherAdmin)->put(route('recruitment.update', $candB), [
            'company_id' => $otherCompany->id,
            'department_id' => $this->opsB->id,
            'candidate_name' => 'Tampered',
            'email' => 'tampered@example.com',
            'phone' => '9000000000',
            'position_applied' => 'Hacker',
            'status' => RecruitmentCandidate::STATUS_UPLOADED,
        ]);
        $this->assertContains($updRes->getStatusCode(), [403, 404]);

        $delRes = $this->actingAs($otherAdmin)->delete(route('recruitment.destroy', $candB));
        $this->assertContains($delRes->getStatusCode(), [403, 404]);

        // Company-specific context: if Tenant Admin switches active company to Company A, editing Company B candidate is blocked (403/404)
        $scopedEdit = $this->actingAs($this->tenantAdmin)
            ->withSession(['active_company_id' => $this->companyA->id])
            ->get(route('recruitment.edit', $candB));
        $this->assertContains($scopedEdit->getStatusCode(), [403, 404]);

        // When Tenant Admin tries to move Company A candidate into Company B while switched to Company A, blocked (403)
        $candA = $this->seedCandidate($this->companyA, $this->salesA);
        $this->actingAs($this->tenantAdmin)
            ->withSession(['active_company_id' => $this->companyA->id])
            ->put(route('recruitment.update', $candA), [
                'company_id' => $this->companyB->id,
                'department_id' => $this->opsB->id,
                'candidate_name' => 'Moved Unauthorized',
                'email' => $candA->email,
                'phone' => $candA->phone,
                'position_applied' => $candA->position_applied,
                'status' => $candA->status,
            ])
            ->assertForbidden();
    }

    public function test_edit_form_prefills_all_sections_and_partial_update_preserves_existing_data(): void
    {
        // 1. Minimal candidate with no interviews loads cleanly without errors
        $minimal = $this->seedCandidate($this->companyA, $this->salesA, RecruitmentCandidate::STATUS_UPLOADED);
        $this->actingAs($this->tenantAdmin)
            ->get(route('recruitment.edit', $minimal))
            ->assertOk()
            ->assertSee($minimal->candidate_name)
            ->assertSee('value="'.$minimal->department_id.'" selected', false);

        // 2. Fully populated candidate across all 5 sections (with both Dept & Admin interviews + 3 slots)
        $full = $this->seedCandidate($this->companyA, $this->engA, RecruitmentCandidate::STATUS_SELECTED);
        $full->update([
            'department_reviewer_id' => $this->salesRep->id,
            'date_of_birth' => '1995-08-22',
            'gender' => 'Female',
            'address' => 'Baner Road, Pune',
            'notes' => 'Notice period 30 days.',
            'screening_decision' => 'shortlisted',
            'screening_remarks' => 'Strong Laravel architecture background.',
            'final_decision' => 'selected',
            'final_remarks' => 'Approved for Senior Offer.',
        ]);

        RecruitmentInterview::withoutGlobalScopes()->create([
            'tenant_id' => $this->tenant->id,
            'company_id' => $this->companyA->id,
            'recruitment_candidate_id' => $full->id,
            'round_type' => RecruitmentInterview::ROUND_DEPARTMENT,
            'interviewer_id' => $this->salesRep->id,
            'proposed_date' => '2027-01-10',
            'time_slots' => ['10:00 AM - 10:45 AM', '01:00 PM - 01:45 PM', '04:00 PM - 04:45 PM'],
            'selected_slot' => '01:00 PM - 01:45 PM',
            'technical_rating' => 5,
            'communication_rating' => 4,
            'problem_solving_rating' => 5,
            'culture_fit_rating' => 4,
            'overall_rating' => 5,
            'strengths' => 'Clean API design',
            'concerns' => 'None',
            'feedback_summary' => 'Dept panel strongly recommends.',
            'decision' => 'forward_to_admin',
        ]);

        RecruitmentInterview::withoutGlobalScopes()->create([
            'tenant_id' => $this->tenant->id,
            'company_id' => $this->companyA->id,
            'recruitment_candidate_id' => $full->id,
            'round_type' => RecruitmentInterview::ROUND_ADMIN,
            'interviewer_id' => $this->tenantAdmin->id,
            'proposed_date' => '2027-01-12',
            'time_slots' => ['11:00 AM - 11:30 AM', '03:00 PM - 03:30 PM', '05:00 PM - 05:30 PM'],
            'selected_slot' => '11:00 AM - 11:30 AM',
            'technical_rating' => 5,
            'communication_rating' => 5,
            'problem_solving_rating' => 4,
            'culture_fit_rating' => 5,
            'overall_rating' => 5,
            'strengths' => 'Leadership ownership',
            'concerns' => 'Notice buyout discussion',
            'feedback_summary' => 'Selected in Admin round.',
            'decision' => 'selected',
        ]);

        $editRes = $this->actingAs($this->tenantAdmin)->get(route('recruitment.edit', $full));
        $editRes->assertOk()
            ->assertSee('value="'.$this->companyA->id.'" selected', false)
            ->assertSee('value="'.$this->engA->id.'" selected', false)
            ->assertSee('value="'.$this->salesRep->id.'" selected', false)
            ->assertSee('1995-08-22', false)
            ->assertSee('value="Female" selected', false)
            ->assertSee('Baner Road, Pune')
            ->assertSee('Notice period 30 days.')
            ->assertSee('value="selected" selected', false)
            ->assertSee('Strong Laravel architecture background.')
            ->assertSee('Approved for Senior Offer.')
            ->assertSee('2027-01-10', false)
            ->assertSee('04:00 PM - 04:45 PM', false)
            ->assertSee('Dept panel strongly recommends.')
            ->assertSee('2027-01-12', false)
            ->assertSee('05:00 PM - 05:30 PM', false)
            ->assertSee('Selected in Admin round.')
            ->assertSee(route('recruitment.resume', $full), false);

        // 3. Partial update modifying ONLY candidate_name (omitting optional fields & resume) preserves everything else cleanly
        $originalResumePath = $full->resume_path;

        $this->actingAs($this->tenantAdmin)
            ->put(route('recruitment.update', $full), [
                'company_id' => $this->companyA->id,
                'department_id' => $this->engA->id,
                'candidate_name' => 'Aarav Updated Name Only',
                'email' => $full->email,
                'phone' => $full->phone,
                'position_applied' => $full->position_applied,
                'status' => $full->status,
            ])
            ->assertRedirect(route('recruitment.show', $full));

        $full->refresh();
        $this->assertSame('Aarav Updated Name Only', $full->candidate_name);
        $this->assertSame('1995-08-22', $full->date_of_birth?->format('Y-m-d'));
        $this->assertSame('Female', $full->gender);
        $this->assertSame('Baner Road, Pune', $full->address);
        $this->assertSame('Notice period 30 days.', $full->notes);
        $this->assertSame('Strong Laravel architecture background.', $full->screening_remarks);
        $this->assertSame('Approved for Senior Offer.', $full->final_remarks);
        $this->assertSame($this->salesRep->id, $full->department_reviewer_id);
        $this->assertSame($originalResumePath, $full->resume_path);
        Storage::disk('local')->assertExists($originalResumePath);
        $this->assertSame(1, RecruitmentInterview::withoutGlobalScopes()->where('recruitment_candidate_id', $full->id)->where('round_type', RecruitmentInterview::ROUND_DEPARTMENT)->count());
        $this->assertSame(1, RecruitmentInterview::withoutGlobalScopes()->where('recruitment_candidate_id', $full->id)->where('round_type', RecruitmentInterview::ROUND_ADMIN)->count());
        $this->assertSame(5, $full->departmentInterview()->overall_rating);
        $this->assertSame('Selected in Admin round.', $full->adminInterview()->feedback_summary);
    }
}
