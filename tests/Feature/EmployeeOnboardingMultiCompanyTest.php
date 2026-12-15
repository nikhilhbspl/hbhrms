<?php

namespace Tests\Feature;

use App\Models\Candidate;
use App\Models\Company;
use App\Models\Department;
use App\Models\OnboardingDocument;
use App\Models\OnboardingToken;
use App\Models\Tenant;
use App\Models\User;
use App\Services\RolePermissionService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class EmployeeOnboardingMultiCompanyTest extends TestCase
{
    use RefreshDatabase;

    private User $hrManager;

    private User $superAdmin;

    private Company $saparito;

    private Company $aripl;

    private Tenant $tenant;

    protected function setUp(): void
    {
        parent::setUp();

        // Ensure Companies exist
        $this->saparito = Company::firstOrCreate(
            ['slug' => 'saparito-hospitality-services'],
            [
                'name' => 'SAPARITO HOSPITALITY SERVICES',
                'subdomain' => 'saparito',
                'official_email' => 'hr@saparitohospitality.com',
                'is_active' => true,
            ]
        );

        $this->aripl = Company::firstOrCreate(
            ['slug' => 'aripl'],
            [
                'name' => 'aRIPL',
                'subdomain' => 'aripl',
                'official_email' => 'hr@aripl.com',
                'is_active' => true,
            ]
        );

        $this->tenant = Tenant::create([
            'name' => 'Highbrow Technologies',
            'slug' => 'highbrow-technologies-test',
            'allow_multiple_companies' => true,
            'is_active' => true,
        ]);
        $this->saparito->forceFill(['tenant_id' => $this->tenant->id, 'is_default' => true])->saveQuietly();
        $this->aripl->forceFill(['tenant_id' => $this->tenant->id, 'is_default' => false])->saveQuietly();
        DB::table('departments')->whereIn('company_id', [$this->saparito->id, $this->aripl->id])->update(['tenant_id' => $this->tenant->id]);
        DB::table('designations')->whereIn('company_id', [$this->saparito->id, $this->aripl->id])->update(['tenant_id' => $this->tenant->id]);

        // Ensure HR Manager exists
        $this->hrManager = User::factory()->create([
            'role' => 'hr_manager',
            'company_id' => $this->saparito->id,
            'tenant_id' => $this->tenant->id,
            'is_tenant_admin' => true,
            'email' => 'hr_manager_test@example.com',
        ]);

        // Ensure Super Admin exists
        $this->superAdmin = User::factory()->create([
            'role' => 'super_admin',
            'company_id' => $this->saparito->id,
            'email' => 'superadmin_test@example.com',
        ]);

        foreach ([$this->saparito, $this->aripl] as $company) {
            DB::table('company_user')->insertOrIgnore([
                'tenant_id' => $this->tenant->id,
                'company_id' => $company->id,
                'user_id' => $this->hrManager->id,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        app(RolePermissionService::class)->copyUserTeamAssignments(
            $this->hrManager,
            (int) $this->saparito->id,
            (int) $this->aripl->id,
            (int) $this->tenant->id,
        );
    }

    /**
     * Requirement 1: HR Manager Login & Sidebar.
     * When HR Manager logs in, sidebar displays ONLY 1. Dashboard and 2. Onboarding.
     * No other menus (Candidate Pipeline, Kanban Board, Document Verification, Super Admin Console) visible.
     */
    public function test_hr_manager_sidebar_displays_only_dashboard_and_onboarding(): void
    {
        $response = $this->actingAs($this->hrManager)->get(route('dashboard'));

        $response->assertStatus(200);

        // Assert exactly Dashboard and Onboarding are present
        $response->assertSee('Dashboard');
        $response->assertSee('Onboarding');

        // Assert other modules are NOT visible in the HR Manager navigation
        $response->assertDontSee('Candidate Pipeline');
        $response->assertDontSee('Kanban Board');
        $response->assertDontSee('Document Verification');
        $response->assertDontSee('Interview Scheduler');
        $response->assertDontSee('Super Admin Console');
    }

    /**
     * Admin Login Sidebar: Company Admin & Super Admin should not see
     * Candidate Pipeline, Kanban Board, or Document Verification options.
     */
    public function test_admin_sidebar_hides_pipeline_kanban_and_document_verification_options(): void
    {
        $companyAdmin = User::factory()->create([
            'role' => 'company_admin',
            'company_id' => $this->saparito->id,
            'email' => 'companyadmin_test@example.com',
        ]);

        foreach ([$companyAdmin, $this->superAdmin] as $adminUser) {
            $response = $this->actingAs($adminUser)->get(route('dashboard'));

            $response->assertStatus(200);
            $response->assertSee('Dashboard');
            $response->assertSee('Onboarding');
            $response->assertDontSee('<span>Candidate Pipeline</span>', false);
            $response->assertDontSee('view=pipeline');
            $response->assertDontSee('Kanban Board');
            $response->assertDontSee('Document Verification');
        }
    }

    /**
     * Requirement 2: HR Manager Dashboard.
     * Displays all 6 Onboarding Statistics.
     */
    public function test_hr_manager_dashboard_displays_all_six_statistics(): void
    {
        $response = $this->actingAs($this->hrManager)->get(route('dashboard'));

        $response->assertStatus(200);

        // Assert the 6 required statistic cards are present
        $response->assertSee('Total Candidates');
        $response->assertSee('Invitations Sent');
        $response->assertSee('Pending Forms');
        $response->assertSee('Submitted Forms');
        $response->assertSee('Under Review');
        $response->assertSee('Approved');

        // Assert both company cards are visible
        $response->assertSee('SAPARITO HOSPITALITY SERVICES');
        $response->assertSee('aRIPL');
    }

    /**
     * Requirement 3: Multi-Company Link Generation & Options.
     * Generates company-specific unique onboarding links for SAPARITO and aRIPL.
     */
    public function test_hr_manager_can_generate_onboarding_links_for_both_companies(): void
    {
        // 1. Generate link for SAPARITO HOSPITALITY SERVICES
        $saparitoPayload = [
            'company_id' => $this->saparito->id,
            'candidate_name' => 'Aditya Kashyap',
            'designation' => 'Restaurant Manager',
            'mobile' => '+91 99887 76611',
            'email' => 'aditya.k@example.com',
        ];

        $responseSaparito = $this->actingAs($this->hrManager)
            ->post(route('onboarding.generate_link'), $saparitoPayload);

        $responseSaparito->assertRedirect(route('onboarding.index'));
        $responseSaparito->assertSessionHas('generated_link_data');

        $this->assertDatabaseHas('candidates', [
            'company_id' => $this->saparito->id,
            'first_name' => 'Aditya',
            'last_name' => 'Kashyap',
            'email' => 'aditya.k@example.com',
            'onboarding_status' => 'link_generated',
        ]);

        // 2. Generate link for aRIPL
        $ariplPayload = [
            'company_id' => $this->aripl->id,
            'candidate_name' => 'Meera Nambiar',
            'designation' => 'Process Optimization Engineer',
            'mobile' => '+91 99887 76622',
            'email' => 'meera.n@example.com',
        ];

        $responseAripl = $this->actingAs($this->hrManager)
            ->withSession(['active_company_id' => $this->aripl->id])
            ->post(route('onboarding.generate_link'), $ariplPayload);

        $responseAripl->assertRedirect(route('onboarding.index'));

        $this->assertDatabaseHas('candidates', [
            'company_id' => $this->aripl->id,
            'first_name' => 'Meera',
            'last_name' => 'Nambiar',
            'email' => 'meera.n@example.com',
            'onboarding_status' => 'link_generated',
        ]);
    }

    /**
     * Requirement 4: Candidate Joining Form without Login.
     * Automatically displays the correct company name and branding.
     */
    public function test_candidate_opens_onboarding_form_without_logging_in(): void
    {
        // Saparito Candidate
        $candidate = Candidate::withoutGlobalScopes()->create([
            'company_id' => $this->saparito->id,
            'first_name' => 'Kunal',
            'last_name' => 'Kapoor',
            'email' => 'kunal.kapoor@example.com',
            'mobile' => '+91 99000 11223',
            'designation' => 'Pastry Chef',
            'onboarding_status' => 'link_sent',
        ]);

        $plainToken = Str::random(40);
        OnboardingToken::create([
            'company_id' => $this->saparito->id,
            'candidate_id' => $candidate->id,
            'token' => $plainToken,
            'token_hash' => hash('sha256', $plainToken),
            'expires_at' => Carbon::now()->addDays(30),
        ]);

        // Open magic link unauthenticated
        $response = $this->get(route('portal.show', ['token' => $plainToken]));

        $response->assertStatus(200);
        $response->assertSee('SAPARITO HOSPITALITY SERVICES');
        $response->assertSee('Employee Joining Form');
        $response->assertSee('Pastry Chef');
        $response->assertSee('Aadhaar Card', false);
    }

    /**
     * Requirement 4 & 5: Candidate Form Submission with Mandatory Fields & Aadhaar Upload.
     */
    public function test_candidate_can_submit_joining_form_with_mandatory_fields_and_aadhaar(): void
    {
        Storage::fake('local');

        $candidate = Candidate::withoutGlobalScopes()->create([
            'company_id' => $this->aripl->id,
            'first_name' => 'Rajeev',
            'last_name' => 'Pillai',
            'email' => 'rajeev.pillai@example.com',
            'mobile' => '+91 99111 22334',
            'designation' => 'Electrical Specialist',
            'onboarding_status' => 'pending',
            'form_locked' => false,
        ]);

        $plainToken = Str::random(40);
        OnboardingToken::create([
            'company_id' => $this->aripl->id,
            'candidate_id' => $candidate->id,
            'token' => $plainToken,
            'token_hash' => hash('sha256', $plainToken),
            'expires_at' => Carbon::now()->addDays(30),
        ]);

        $aadhaarFile = UploadedFile::fake()->create('my_aadhaar_card.pdf', 500, 'application/pdf');
        $signatureFile = UploadedFile::fake()->create('signature.png', 200, 'image/png');
        $photoFile = UploadedFile::fake()->create('photo.jpg', 300, 'image/jpeg');

        $formData = [
            'designation' => 'Electrical Specialist',
            'full_name' => 'Rajeev Pillai',
            'date_of_birth' => '1993-04-15',
            'gender' => 'Male',
            'mobile' => '+91 99111 22334',
            'alternate_contact_number' => '+91 99111 99887',
            'email' => 'rajeev.pillai@example.com',
            'current_address' => '404 Green Valley, Powai, Mumbai 400076',
            'permanent_address' => 'House 12, Main Street, Thrissur, Kerala 680001',
            'highest_education' => "Bachelor's Degree (B.Sc / B.A / B.Com / BBA / BHM)",
            'reference_2_name' => 'Dr. K. Ramanathan',
            'nominee_name' => 'Asha Pillai',
            'nominee_relationship' => 'Spouse',
            'nominee_contact_number' => '+91 99888 77665',
            'nominee_address' => 'House 12, Main Street, Thrissur, Kerala 680001',
            'aadhaar_number' => '987654321012',
            'pan_number' => 'ABCDE1234F',
            'has_work_experience' => '1',
            'declaration_accepted' => '1',
            'aadhaar_card' => $aadhaarFile,
            'digital_signature' => $signatureFile,
            'passport_photo' => $photoFile,
        ];

        $response = $this->post(route('portal.submit', ['token' => $plainToken]), $formData);

        $response->assertStatus(200);
        $response->assertSee('Joining Form Submitted Successfully!');

        // Check database candidate state
        $updatedCandidate = Candidate::withoutGlobalScopes()->find($candidate->id);
        $this->assertEquals('submitted', $updatedCandidate->onboarding_status);
        $this->assertTrue($updatedCandidate->form_locked);
        $this->assertNotNull($updatedCandidate->submitted_at);
        $this->assertNotNull($updatedCandidate->terms_accepted_at);
        $this->assertEquals('House 12, Main Street, Thrissur, Kerala 680001', $updatedCandidate->permanent_address);
        $this->assertEquals('+91 99111 99887', $updatedCandidate->alternate_contact_number);
        $this->assertEquals('Dr. K. Ramanathan', $updatedCandidate->reference_2_name);
        $this->assertEquals('Asha Pillai', $updatedCandidate->nominee_name);
        $this->assertEquals('Spouse', $updatedCandidate->nominee_relationship);
        $this->assertNotNull($updatedCandidate->photo_path);

        // Check documents stored
        $this->assertDatabaseHas('onboarding_documents', [
            'candidate_id' => $candidate->id,
            'document_type' => 'aadhaar_card',
            'is_mandatory' => false,
        ]);
        $this->assertDatabaseHas('onboarding_documents', [
            'candidate_id' => $candidate->id,
            'document_type' => 'digital_signature',
            'is_mandatory' => false,
        ]);
        $this->assertDatabaseHas('onboarding_documents', [
            'candidate_id' => $candidate->id,
            'document_type' => 'passport_photo',
            'is_mandatory' => false,
        ]);
    }

    /**
     * Requirement: Medical Details is mandatory for SAPARITO HOSPITALITY SERVICES,
     * but hidden and excluded for aRIPL and other companies.
     */
    public function test_medical_details_visibility_and_validation_based_on_company(): void
    {
        Storage::fake('local');

        // 1. SAPARITO Candidate: Form includes medical details
        $saparitoCandidate = Candidate::withoutGlobalScopes()->create([
            'company_id' => $this->saparito->id,
            'first_name' => 'Kunal',
            'last_name' => 'Ghosh',
            'email' => 'kunal.ghosh@example.com',
            'mobile' => '+91 98888 77665',
            'designation' => 'Executive Chef',
            'onboarding_status' => 'pending',
            'form_locked' => false,
        ]);

        $saparitoToken = Str::random(40);
        OnboardingToken::create([
            'company_id' => $this->saparito->id,
            'candidate_id' => $saparitoCandidate->id,
            'token' => $saparitoToken,
            'token_hash' => hash('sha256', $saparitoToken),
            'expires_at' => Carbon::now()->addDays(30),
        ]);

        // Form page displays Section C: Medical Details for Saparito
        $saparitoPage = $this->get(route('portal.show', ['token' => $saparitoToken]));
        $saparitoPage->assertStatus(200);
        $saparitoPage->assertSee('Section C: Medical Details');
        $saparitoPage->assertSee('Medical Details & Fitness Declaration', false);

        // Submitting without medical_details should fail for Saparito
        $badSubmit = $this->post(route('portal.submit', ['token' => $saparitoToken]), [
            'designation' => 'Executive Chef',
            'full_name' => 'Kunal Ghosh',
            'date_of_birth' => '1990-01-01',
            'gender' => 'Male',
            'mobile' => '+91 98888 77665',
            'email' => 'kunal.ghosh@example.com',
            'current_address' => 'Salt Lake Sector 5, Kolkata',
            'permanent_address' => 'Salt Lake Sector 5, Kolkata',
            'highest_education' => 'Diploma',
            'aadhaar_number' => '998877665544',
            'declaration_accepted' => '1',
            'aadhaar_card' => UploadedFile::fake()->create('aadhaar.pdf', 300, 'application/pdf'),
            'digital_signature' => UploadedFile::fake()->create('sig.png', 100, 'image/png'),
            'passport_photo' => UploadedFile::fake()->create('pic.jpg', 200, 'image/jpeg'),
            // medical_details omitted!
        ]);
        $badSubmit->assertSessionHasErrors(['medical_details']);

        // Submitting WITH medical_details succeeds for Saparito
        $goodSubmit = $this->post(route('portal.submit', ['token' => $saparitoToken]), [
            'designation' => 'Executive Chef',
            'full_name' => 'Kunal Ghosh',
            'date_of_birth' => '1990-01-01',
            'gender' => 'Male',
            'mobile' => '+91 98888 77665',
            'email' => 'kunal.ghosh@example.com',
            'current_address' => 'Salt Lake Sector 5, Kolkata',
            'permanent_address' => 'Salt Lake Sector 5, Kolkata',
            'highest_education' => 'Diploma',
            'medical_details' => 'No known allergies, fully vaccinated, fit for duty.',
            'aadhaar_number' => '998877665544',
            'declaration_accepted' => '1',
            'aadhaar_card' => UploadedFile::fake()->create('aadhaar.pdf', 300, 'application/pdf'),
            'digital_signature' => UploadedFile::fake()->create('sig.png', 100, 'image/png'),
            'passport_photo' => UploadedFile::fake()->create('pic.jpg', 200, 'image/jpeg'),
        ]);
        $goodSubmit->assertStatus(200);
        $this->assertEquals('No known allergies, fully vaccinated, fit for duty.', $saparitoCandidate->fresh()->medical_details);

        // 2. aRIPL Candidate: Form does NOT display Medical Details and is NOT mandatory
        $ariplCandidate = Candidate::withoutGlobalScopes()->create([
            'company_id' => $this->aripl->id,
            'first_name' => 'Deepak',
            'last_name' => 'Verma',
            'email' => 'deepak.verma@example.com',
            'mobile' => '+91 97777 66554',
            'designation' => 'Structural Engineer',
            'onboarding_status' => 'pending',
            'form_locked' => false,
        ]);

        $ariplToken = Str::random(40);
        OnboardingToken::create([
            'company_id' => $this->aripl->id,
            'candidate_id' => $ariplCandidate->id,
            'token' => $ariplToken,
            'token_hash' => hash('sha256', $ariplToken),
            'expires_at' => Carbon::now()->addDays(30),
        ]);

        $ariplPage = $this->get(route('portal.show', ['token' => $ariplToken]));
        $ariplPage->assertStatus(200);
        $ariplPage->assertDontSee('Section C: Medical Details');

        // Submitting WITHOUT medical_details succeeds cleanly for aRIPL
        $ariplSubmit = $this->post(route('portal.submit', ['token' => $ariplToken]), [
            'designation' => 'Structural Engineer',
            'full_name' => 'Deepak Verma',
            'date_of_birth' => '1992-05-20',
            'gender' => 'Male',
            'mobile' => '+91 97777 66554',
            'email' => 'deepak.verma@example.com',
            'current_address' => 'Bandra West, Mumbai',
            'permanent_address' => 'Bandra West, Mumbai',
            'highest_education' => 'Bachelor of Technology / Engineering (B.Tech / B.E)',
            'aadhaar_number' => '112233445566',
            'declaration_accepted' => '1',
            'aadhaar_card' => UploadedFile::fake()->create('aadhaar.pdf', 300, 'application/pdf'),
            'digital_signature' => UploadedFile::fake()->create('sig.png', 100, 'image/png'),
            'passport_photo' => UploadedFile::fake()->create('pic.jpg', 200, 'image/jpeg'),
        ]);
        $ariplSubmit->assertStatus(200);
        $this->assertEquals('submitted', $ariplCandidate->fresh()->onboarding_status);
    }

    /**
     * Requirement: HR / Admin can view all newly added fields and preview / download documents.
     */
    public function test_hr_manager_can_view_all_new_fields_and_preview_documents(): void
    {
        Storage::fake('local');

        $candidate = Candidate::withoutGlobalScopes()->create([
            'company_id' => $this->saparito->id,
            'first_name' => 'Pooja',
            'last_name' => 'Mehra',
            'email' => 'pooja.mehra@example.com',
            'mobile' => '+91 98111 22334',
            'alternate_contact_number' => '+91 98111 99887',
            'designation' => 'Hospitality Supervisor',
            'current_address' => 'Sector 29, Gurgaon',
            'permanent_address' => 'Civil Lines, Jaipur, Rajasthan',
            'reference_2_name' => 'Mr. Vikram Singhania',
            'medical_details' => 'Fit for all shifts. No dietary allergies.',
            'nominee_name' => 'Ramesh Mehra',
            'nominee_relationship' => 'Father',
            'nominee_contact_number' => '+91 98000 11223',
            'nominee_address' => 'Civil Lines, Jaipur, Rajasthan',
            'aadhaar_number' => '123456789012',
            'onboarding_status' => 'submitted',
        ]);

        $photoFile = UploadedFile::fake()->create('pooja_photo.jpg', 250, 'image/jpeg');
        $photoPath = $photoFile->storeAs("onboarding_documents/{$candidate->id}", 'photo.jpg', 'local');

        $photoDoc = OnboardingDocument::create([
            'company_id' => $this->saparito->id,
            'candidate_id' => $candidate->id,
            'document_type' => 'passport_photo',
            'title' => 'Passport Size Photograph',
            'is_mandatory' => true,
            'file_path' => $photoPath,
            'file_name' => 'pooja_photo.jpg',
            'file_size_bytes' => 250000,
            'file_mime_type' => 'image/jpeg',
            'status' => 'under_review',
        ]);

        $sigFile = UploadedFile::fake()->create('pooja_signature.png', 150, 'image/png');
        $sigPath = $sigFile->storeAs("onboarding_documents/{$candidate->id}", 'sig.png', 'local');

        $sigDoc = OnboardingDocument::create([
            'company_id' => $this->saparito->id,
            'candidate_id' => $candidate->id,
            'document_type' => 'digital_signature',
            'title' => 'Digital Signature',
            'is_mandatory' => true,
            'file_path' => $sigPath,
            'file_name' => 'pooja_signature.png',
            'file_size_bytes' => 150000,
            'file_mime_type' => 'image/png',
            'status' => 'under_review',
        ]);

        // 1. Visit Onboarding Show Page as HR Manager
        $response = $this->actingAs($this->hrManager)->get(route('onboarding.show', $candidate));
        $response->assertStatus(200);

        // Verify newly added fields displayed
        $response->assertSee('+91 98111 99887'); // Alternate Contact
        $response->assertSee('Civil Lines, Jaipur, Rajasthan'); // Permanent Address
        $response->assertSee('Mr. Vikram Singhania'); // Reference 2 Name
        $response->assertSee('Fit for all shifts. No dietary allergies.'); // Medical Details for Saparito
        $response->assertSee('Ramesh Mehra'); // Nominee Name
        $response->assertSee('Father'); // Nominee Relationship
        $response->assertSee('+91 98000 11223'); // Nominee Contact Number

        // Verify document preview and download routes work
        $viewPhoto = $this->actingAs($this->hrManager)->get(route('onboarding.documents.view', $photoDoc));
        $viewPhoto->assertStatus(200);

        $downloadSig = $this->actingAs($this->hrManager)->get(route('onboarding.documents.download', $sigDoc));
        $downloadSig->assertStatus(200);
    }

    /**
     * Requirement 5: Duplicate Submission Prevention.
     * When a candidate visits /onboard/{token} after submitting, it displays the submitted confirmation page.
     */
    public function test_duplicate_submission_is_prevented_once_form_is_submitted(): void
    {
        $candidate = Candidate::withoutGlobalScopes()->create([
            'company_id' => $this->saparito->id,
            'first_name' => 'Suman',
            'last_name' => 'Rao',
            'email' => 'suman.rao@example.com',
            'mobile' => '+91 99222 33445',
            'designation' => 'Sous Chef',
            'onboarding_status' => 'submitted',
            'form_locked' => true,
            'submitted_at' => Carbon::now(),
        ]);

        $plainToken = Str::random(40);
        OnboardingToken::create([
            'company_id' => $this->saparito->id,
            'candidate_id' => $candidate->id,
            'token' => $plainToken,
            'token_hash' => hash('sha256', $plainToken),
            'expires_at' => Carbon::now()->addDays(30),
        ]);

        $response = $this->get(route('portal.show', ['token' => $plainToken]));

        $response->assertStatus(200);
        $response->assertSee('Joining Form Submitted Successfully!');
        $response->assertSee('Duplicate Submission Protection Active');
    }

    /**
     * Requirement 5 & 6: HR Reopening Form.
     */
    public function test_hr_manager_can_reopen_submitted_form_for_candidate(): void
    {
        $candidate = Candidate::withoutGlobalScopes()->create([
            'company_id' => $this->saparito->id,
            'first_name' => 'Vivek',
            'last_name' => 'Sharma',
            'email' => 'vivek.sharma@example.com',
            'mobile' => '+91 99333 44556',
            'designation' => 'Barista',
            'onboarding_status' => 'submitted',
            'form_locked' => true,
            'submitted_at' => Carbon::now(),
        ]);

        $response = $this->actingAs($this->hrManager)
            ->post(route('onboarding.reopen', $candidate));

        $response->assertRedirect();

        $fresh = Candidate::withoutGlobalScopes()->find($candidate->id);
        $this->assertFalse($fresh->form_locked);
        $this->assertEquals('pending', $fresh->onboarding_status);
        $this->assertNotNull($fresh->reopened_at);
    }

    /**
     * Requirement 6 & 8: Filter Candidates by Company in HR Portal.
     */
    public function test_hr_manager_can_filter_candidates_by_company(): void
    {
        $responseSaparito = $this->actingAs($this->hrManager)
            ->get(route('onboarding.index', ['company_id' => $this->saparito->id]));

        $responseSaparito->assertStatus(200);
        $responseSaparito->assertSee('SAPARITO HOSPITALITY SERVICES');

        $responseAripl = $this->actingAs($this->hrManager)
            ->get(route('onboarding.index', ['company_id' => $this->aripl->id]));

        $responseAripl->assertStatus(200);
        $responseAripl->assertSee('aRIPL');
    }

    /**
     * Requirement 6: Approve and Reject Candidate Submissions.
     */
    public function test_hr_manager_can_approve_and_reject_candidates(): void
    {
        $candidate1 = Candidate::withoutGlobalScopes()->create([
            'company_id' => $this->saparito->id,
            'first_name' => 'Tara',
            'last_name' => 'Roy',
            'email' => 'tara.roy@example.com',
            'mobile' => '+91 99444 55667',
            'designation' => 'Captain',
            'onboarding_status' => 'submitted',
        ]);

        $candidate2 = Candidate::withoutGlobalScopes()->create([
            'company_id' => $this->aripl->id,
            'first_name' => 'Arun',
            'last_name' => 'Kumar',
            'email' => 'arun.kumar@example.com',
            'mobile' => '+91 99555 66778',
            'designation' => 'Draftsman',
            'onboarding_status' => 'submitted',
        ]);

        // 1. Approve candidate1
        $resApprove = $this->actingAs($this->hrManager)
            ->post(route('onboarding.approve', $candidate1), ['remarks' => 'All verified']);
        $resApprove->assertRedirect();
        $this->assertEquals('approved', $candidate1->fresh()->onboarding_status);

        // 2. Reject candidate2
        $resReject = $this->actingAs($this->hrManager)
            ->withSession(['active_company_id' => $this->aripl->id])
            ->post(route('onboarding.reject', $candidate2), ['rejection_reason' => 'Invalid ID documentation']);
        $resReject->assertRedirect();
        $this->assertEquals('rejected', $candidate2->fresh()->onboarding_status);
    }

    /**
     * Requirement: HR Manager can view edit candidate page.
     */
    public function test_hr_manager_can_view_edit_candidate_page(): void
    {
        $candidate = Candidate::withoutGlobalScopes()->create([
            'company_id' => $this->saparito->id,
            'first_name' => 'Nikhil',
            'last_name' => 'Khatate',
            'email' => 'nikhilkhatate1272@gmail.com',
            'mobile' => '+91 99887 76655',
            'designation' => 'Software Developer',
            'onboarding_status' => 'approved',
        ]);

        $response = $this->actingAs($this->hrManager)
            ->get(route('onboarding.edit', $candidate));

        $response->assertStatus(200);
        $response->assertSee('Edit Candidate Details & Attachments', false);
        $response->assertSee('Nikhil Khatate');
        $response->assertSee('A. Company & Employment Details', false);
        $response->assertSee('B. Personal & Contact Details', false);
        $response->assertSee('C. Nominee Details', false);
        $response->assertSee('D. National Identification Numbers', false);
        $response->assertSee('E. Employee Attachments & Uploaded Documents', false);
    }

    /**
     * Requirement: HR Manager can update all candidate details and attachments.
     */
    public function test_hr_manager_can_update_candidate_details_and_attachments(): void
    {
        Storage::fake('local');

        $candidate = Candidate::withoutGlobalScopes()->create([
            'company_id' => $this->saparito->id,
            'first_name' => 'John',
            'last_name' => 'Doe',
            'email' => 'john.doe@example.com',
            'mobile' => '+91 98765 43210',
            'designation' => 'Junior Cook',
            'onboarding_status' => 'submitted',
        ]);

        $photoFile = UploadedFile::fake()->image('new_passport_photo.png', 300, 300);
        $sigFile = UploadedFile::fake()->image('new_signature.png', 400, 150);
        $aadhaarFile = UploadedFile::fake()->create('new_aadhaar.pdf', 500, 'application/pdf');

        $response = $this->actingAs($this->hrManager)
            ->put(route('onboarding.update', $candidate), [
                'company_id' => $this->saparito->id,
                'designation' => 'Senior Site Supervisor',
                'employment_type' => 'Full Time',
                'work_location' => 'Mumbai Head Office',
                'onboarding_status' => 'approved',
                'expected_ctc' => 500000,
                'offered_ctc' => 550000,
                'has_work_experience' => 1,
                'first_name' => 'Jonathan',
                'last_name' => 'Doeman',
                'email' => 'jonathan.doeman@example.com',
                'mobile' => '+91 98765 99999',
                'alternate_contact_number' => '+91 98765 88888',
                'date_of_birth' => '1995-05-15',
                'gender' => 'Male',
                'highest_education' => 'Bachelor of Engineering',
                'reference_2_name' => 'Ramesh Sharma',
                'current_address' => '404 Marine Drive, Mumbai',
                'permanent_address' => '12 Pune Road, Pune',
                'medical_details' => 'Medically fit for site duties',
                'nominee_name' => 'Mary Doeman',
                'nominee_relationship' => 'Spouse',
                'nominee_contact_number' => '+91 98765 77777',
                'nominee_address' => '404 Marine Drive, Mumbai',
                'aadhaar_number' => '123456789012',
                'pan_number' => 'ABCDE1234F',
                'internal_notes' => 'HR verified and updated all details and attachments.',
                'passport_photo' => $photoFile,
                'digital_signature' => $sigFile,
                'aadhaar_card' => $aadhaarFile,
            ]);

        $response->assertRedirect(route('onboarding.show', $candidate));
        $response->assertSessionHas('success');

        $updated = Candidate::withoutGlobalScopes()->find($candidate->id);
        $this->assertEquals('Jonathan', $updated->first_name);
        $this->assertEquals('Doeman', $updated->last_name);
        $this->assertEquals('jonathan.doeman@example.com', $updated->email);
        $this->assertEquals('+91 98765 99999', $updated->mobile);
        $this->assertEquals($this->saparito->id, $updated->company_id);
        $this->assertEquals('Senior Site Supervisor', $updated->designation);
        $this->assertEquals('Full Time', $updated->employment_type);
        $this->assertEquals('Mumbai Head Office', $updated->work_location);
        $this->assertEquals('approved', $updated->onboarding_status);
        $this->assertEquals('Ramesh Sharma', $updated->reference_2_name);
        $this->assertEquals('Mary Doeman', $updated->nominee_name);
        $this->assertEquals('Spouse', $updated->nominee_relationship);
        $this->assertEquals('123456789012', $updated->aadhaar_number);
        $this->assertEquals('ABCDE1234F', $updated->pan_number);

        // Assert documents were saved
        $photoDoc = OnboardingDocument::where('candidate_id', $candidate->id)
            ->where('document_type', 'passport_photo')
            ->first();
        $this->assertNotNull($photoDoc);
        $this->assertEquals('new_passport_photo.png', $photoDoc->file_name);
        $this->assertEquals('verified', $photoDoc->status);
        Storage::disk('local')->assertExists($photoDoc->file_path);

        $sigDoc = OnboardingDocument::where('candidate_id', $candidate->id)
            ->where('document_type', 'digital_signature')
            ->first();
        $this->assertNotNull($sigDoc);
        $this->assertEquals('new_signature.png', $sigDoc->file_name);
        $this->assertEquals('verified', $sigDoc->status);
        Storage::disk('local')->assertExists($sigDoc->file_path);

        $aadhaarDoc = OnboardingDocument::where('candidate_id', $candidate->id)
            ->where('document_type', 'aadhaar_card')
            ->first();
        $this->assertNotNull($aadhaarDoc);
        $this->assertEquals('new_aadhaar.pdf', $aadhaarDoc->file_name);
        $this->assertEquals('verified', $aadhaarDoc->status);
        Storage::disk('local')->assertExists($aadhaarDoc->file_path);
    }

    /**
     * Requirement: Updating candidate when employment_type or work_location is omitted preserves defaults and avoids database constraint violation.
     */
    public function test_updating_candidate_without_employment_type_preserves_default(): void
    {
        $candidate = Candidate::withoutGlobalScopes()->create([
            'company_id' => $this->saparito->id,
            'first_name' => 'Sara',
            'last_name' => 'Khan',
            'email' => 'sara.khan@example.com',
            'mobile' => '+91 91234 56789',
            'designation' => 'Front Desk Executive',
            'employment_type' => 'full_time',
            'work_location' => 'Headquarters',
            'onboarding_status' => 'submitted',
        ]);

        $response = $this->actingAs($this->hrManager)
            ->put(route('onboarding.update', $candidate), [
                'company_id' => $this->saparito->id,
                'designation' => 'Front Desk Executive',
                'first_name' => 'Sara',
                'last_name' => 'Khan',
                'email' => 'sara.khan@example.com',
                'mobile' => '+91 91234 56789',
                'onboarding_status' => 'submitted',
                'nominee_name' => 'rrrr',
                'nominee_relationship' => 'Father',
                'nominee_contact_number' => '8776444444',
                'nominee_address' => 'fdgf',
            ]);

        $response->assertRedirect(route('onboarding.show', $candidate));
        $fresh = Candidate::withoutGlobalScopes()->find($candidate->id);
        $this->assertEquals('rrrr', $fresh->nominee_name);
        $this->assertEquals('Father', $fresh->nominee_relationship);
        $this->assertEquals('8776444444', $fresh->nominee_contact_number);
        $this->assertEquals('full_time', $fresh->employment_type);
        $this->assertEquals('Headquarters', $fresh->work_location);
    }

    /**
     * Requirement: Filter candidates by date range on the onboarding index page.
     */
    public function test_hr_manager_can_filter_candidates_by_date_range(): void
    {
        $candidateOld = Candidate::withoutGlobalScopes()->create([
            'company_id' => $this->saparito->id,
            'first_name' => 'Past',
            'last_name' => 'Candidate',
            'email' => 'past@example.com',
            'mobile' => '+91 91111 22222',
            'designation' => 'Past Role',
        ]);
        Candidate::withoutGlobalScopes()->where('id', $candidateOld->id)->update(['created_at' => '2026-10-10 10:00:00']);

        $candidateRecent = Candidate::withoutGlobalScopes()->create([
            'company_id' => $this->saparito->id,
            'first_name' => 'Recent',
            'last_name' => 'Candidate',
            'email' => 'recent@example.com',
            'mobile' => '+91 93333 44444',
            'designation' => 'Recent Role',
        ]);
        Candidate::withoutGlobalScopes()->where('id', $candidateRecent->id)->update(['created_at' => '2026-10-30 10:00:00']);

        // Filter from 2026-10-25 to 2026-10-31
        $response = $this->actingAs($this->hrManager)
            ->get(route('onboarding.index', [
                'from_date' => '2026-10-25',
                'to_date' => '2026-10-31',
                'date_field' => 'created_at',
            ]));

        $response->assertStatus(200);
        $response->assertSee('Recent Candidate');
        $response->assertDontSee('Past Candidate');
        $response->assertSee('Download Excel');
        $response->assertSee('Download CSV');
    }

    /**
     * Requirement: Download CSV sheet of data as per selected date filter.
     */
    public function test_hr_manager_can_download_csv_sheet_as_per_selected_date_filter(): void
    {
        $candidateOld = Candidate::withoutGlobalScopes()->create([
            'company_id' => $this->saparito->id,
            'first_name' => 'Old',
            'last_name' => 'Record',
            'email' => 'old.record@example.com',
            'mobile' => '+91 91111 00000',
            'designation' => 'Past Role',
        ]);
        Candidate::withoutGlobalScopes()->where('id', $candidateOld->id)->update(['created_at' => '2026-10-05 10:00:00']);

        $candidateFiltered = Candidate::withoutGlobalScopes()->create([
            'company_id' => $this->saparito->id,
            'first_name' => 'Pooja',
            'last_name' => 'Sharma',
            'email' => 'pooja.sharma@example.com',
            'mobile' => '+91 97777 88888',
            'designation' => 'Guest Relations Executive',
            'onboarding_status' => 'approved',
        ]);
        Candidate::withoutGlobalScopes()->where('id', $candidateFiltered->id)->update(['created_at' => '2026-10-28 10:00:00']);

        $response = $this->actingAs($this->hrManager)
            ->get(route('onboarding.export', [
                'format' => 'csv',
                'from_date' => '2026-10-25',
                'to_date' => '2026-10-31',
                'date_field' => 'created_at',
            ]));

        $response->assertStatus(200);
        $this->assertStringContainsString('text/csv', $response->headers->get('Content-Type'));
        $this->assertStringContainsString('.csv', $response->headers->get('Content-Disposition'));

        ob_start();
        $response->sendContent();
        $csvContent = ob_get_clean();

        // Check CSV headers and filtered candidate
        $this->assertStringContainsString('Candidate ID', $csvContent);
        $this->assertStringContainsString('pooja.sharma@example.com', $csvContent);
        // Excluded candidate from outside date range
        $this->assertStringNotContainsString('old.record@example.com', $csvContent);
    }

    /**
     * Requirement: Download Excel sheet of data as per selected date filter.
     */
    public function test_hr_manager_can_download_excel_sheet_as_per_selected_date_filter(): void
    {
        $candidateOld = Candidate::withoutGlobalScopes()->create([
            'company_id' => $this->saparito->id,
            'first_name' => 'Excluded',
            'last_name' => 'Record',
            'email' => 'excluded@example.com',
            'mobile' => '+91 90000 11111',
            'designation' => 'Past Role',
        ]);
        Candidate::withoutGlobalScopes()->where('id', $candidateOld->id)->update(['created_at' => '2026-10-01 10:00:00']);

        $candidateFiltered = Candidate::withoutGlobalScopes()->create([
            'company_id' => $this->aripl->id,
            'first_name' => 'Vikram',
            'last_name' => 'Patil',
            'email' => 'vikram.patil@example.com',
            'mobile' => '+91 98888 77777',
            'designation' => 'Civil Engineer',
            'onboarding_status' => 'submitted',
        ]);
        Candidate::withoutGlobalScopes()->where('id', $candidateFiltered->id)->update(['created_at' => '2026-10-29 10:00:00']);

        $response = $this->actingAs($this->hrManager)
            ->withSession(['active_company_id' => $this->aripl->id])
            ->get(route('onboarding.export', [
                'format' => 'xlsx',
                'from_date' => '2026-10-25',
                'to_date' => '2026-10-31',
                'date_field' => 'created_at',
            ]));

        $response->assertStatus(200);
        $this->assertStringContainsString('application/vnd.ms-excel', $response->headers->get('Content-Type'));
        $this->assertStringContainsString('.xls', $response->headers->get('Content-Disposition'));
        $response->assertSee('Vikram');
        $response->assertSee('Civil Engineer');
        $response->assertDontSee('excluded@example.com');
    }

    public function test_approved_candidate_can_download_experience_letter_pdf(): void
    {
        $candidate = Candidate::withoutGlobalScopes()->create([
            'company_id' => $this->saparito->id,
            'first_name' => 'Nikhil',
            'last_name' => 'Khatate',
            'email' => 'nikhil.khatate@saparito.com',
            'mobile' => '+91 70830 71272',
            'gender' => 'male',
            'designation' => 'Software Developer',
            'actual_joining_date' => Carbon::now()->subMonths(18),
            'onboarding_status' => 'approved',
        ]);

        $response = $this->actingAs($this->hrManager)
            ->get(route('onboarding.experience_letter.download', [
                'candidate' => $candidate->id,
                'last_working_date' => Carbon::now()->format('Y-m-d'),
                'signatory_name' => 'Jaya Jaiswal',
                'signatory_designation' => 'HR Manager',
            ]));

        $response->assertStatus(200);
        $this->assertEquals('application/pdf', $response->headers->get('Content-Type'));
        $this->assertStringContainsString('Experience_Letter_Nikhil_Khatate_CAND', (string) $response->headers->get('Content-Disposition'));
        $this->assertStringStartsWith('%PDF-', (string) $response->getContent());
    }

    public function test_approved_candidate_experience_letter_html_preview(): void
    {
        $candidate = Candidate::withoutGlobalScopes()->create([
            'company_id' => $this->saparito->id,
            'first_name' => 'Archana',
            'last_name' => 'Sharma',
            'email' => 'archana.sharma@saparito.com',
            'mobile' => '+91 98111 22334',
            'gender' => 'female',
            'designation' => 'Backend Developer',
            'actual_joining_date' => Carbon::parse('2024-01-15'),
            'onboarding_status' => 'approved',
        ]);

        $response = $this->actingAs($this->hrManager)
            ->get(route('onboarding.experience_letter.preview', [
                'candidate' => $candidate->id,
                'format' => 'html',
                'last_working_date' => '2026-10-31',
            ]));

        $response->assertStatus(200);
        $response->assertSee('TO WHOMSOEVER IT MAY CONCERN');
        $response->assertSee('SAPARITO HOSPITALITY SERVICES PVT. LTD.');
        $response->assertSee('Ms. Archana Sharma');
        $response->assertSee('Backend Developer');
        $response->assertSee('Authorized Signatory');
        $response->assertSee('data:image/png;base64,');
    }

    public function test_non_approved_candidate_cannot_download_experience_letter(): void
    {
        $candidate = Candidate::withoutGlobalScopes()->create([
            'company_id' => $this->saparito->id,
            'first_name' => 'Rahul',
            'last_name' => 'Verma',
            'email' => 'rahul.verma@example.com',
            'mobile' => '+91 98765 43210',
            'onboarding_status' => 'pending',
        ]);

        $response = $this->actingAs($this->hrManager)
            ->get(route('onboarding.experience_letter.download', $candidate));

        $response->assertRedirect(route('onboarding.show', $candidate));
        $response->assertSessionHas('error');
    }

    public function test_approved_candidate_can_preview_and_download_with_uploaded_signature_file(): void
    {
        $candidate = Candidate::withoutGlobalScopes()->create([
            'company_id' => $this->saparito->id,
            'first_name' => 'Nikhil',
            'last_name' => 'Khatate',
            'email' => 'nikhil.khatate@saparito.com',
            'mobile' => '+91 70830 71272',
            'designation' => 'Software Developer',
            'actual_joining_date' => Carbon::now()->subMonths(18),
            'onboarding_status' => 'approved',
        ]);

        $signatureFile = UploadedFile::fake()->image('signature.png', 120, 50);

        // Test POST Preview with uploaded signature file
        $previewResponse = $this->actingAs($this->hrManager)
            ->post(route('onboarding.experience_letter.preview', $candidate), [
                'last_working_date' => Carbon::now()->format('Y-m-d'),
                'signatory_name' => 'Jaya Jaiswal',
                'signatory_designation' => 'HR Manager',
                'signature_file' => $signatureFile,
            ]);

        $previewResponse->assertStatus(200);
        $this->assertEquals('application/pdf', $previewResponse->headers->get('Content-Type'));
        $this->assertStringContainsString('inline;', (string) $previewResponse->headers->get('Content-Disposition'));
        $this->assertStringStartsWith('%PDF-', (string) $previewResponse->getContent());

        // Test POST Download with uploaded signature file
        $signatureFile2 = UploadedFile::fake()->image('signature2.png', 120, 50);
        $downloadResponse = $this->actingAs($this->hrManager)
            ->post(route('onboarding.experience_letter.download', $candidate), [
                'last_working_date' => Carbon::now()->format('Y-m-d'),
                'signatory_name' => 'Jaya Jaiswal',
                'signatory_designation' => 'HR Manager',
                'signature_file' => $signatureFile2,
            ]);

        $downloadResponse->assertStatus(200);
        $this->assertEquals('application/pdf', $downloadResponse->headers->get('Content-Type'));
        $this->assertStringContainsString('attachment;', (string) $downloadResponse->headers->get('Content-Disposition'));
        $this->assertStringStartsWith('%PDF-', (string) $downloadResponse->getContent());
    }

    public function test_approved_candidate_can_preview_and_download_with_signature_base64(): void
    {
        $candidate = Candidate::withoutGlobalScopes()->create([
            'company_id' => $this->saparito->id,
            'first_name' => 'Meera',
            'last_name' => 'Nair',
            'email' => 'meera.nair@saparito.com',
            'mobile' => '+91 91234 56789',
            'designation' => 'Operations Lead',
            'actual_joining_date' => Carbon::now()->subMonths(12),
            'onboarding_status' => 'approved',
        ]);

        $base64Sig = 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==';

        $response = $this->actingAs($this->hrManager)
            ->post(route('onboarding.experience_letter.preview', $candidate), [
                'last_working_date' => Carbon::now()->format('Y-m-d'),
                'signatory_name' => 'Jaya Jaiswal',
                'signatory_designation' => 'HR Manager',
                'signature_base64' => $base64Sig,
            ]);

        $response->assertStatus(200);
        $this->assertEquals('application/pdf', $response->headers->get('Content-Type'));
        $this->assertStringStartsWith('%PDF-', (string) $response->getContent());
    }

    public function test_can_upload_and_remove_authorized_digital_signature_via_ajax(): void
    {
        $candidate = Candidate::withoutGlobalScopes()->create([
            'company_id' => $this->saparito->id,
            'first_name' => 'Kunal',
            'last_name' => 'Patil',
            'email' => 'kunal.patil@saparito.com',
            'mobile' => '+91 99887 66554',
            'designation' => 'Store Manager',
            'actual_joining_date' => Carbon::now()->subMonths(6),
            'onboarding_status' => 'approved',
        ]);

        $signatureFile = UploadedFile::fake()->image('signatory_sig.png', 100, 40);

        // Upload signature via dedicated endpoint
        $uploadRes = $this->actingAs($this->hrManager)
            ->postJson(route('onboarding.experience_letter.signature.upload', $candidate), [
                'signature_file' => $signatureFile,
            ]);

        $uploadRes->assertStatus(200)
            ->assertJson([
                'success' => true,
            ]);

        $this->assertTrue(session()->has('exp_sig_'.$candidate->id));
        $this->assertStringStartsWith('data:image', (string) session('exp_sig_'.$candidate->id));

        // Verify HTML preview reflects the uploaded signature
        $htmlRes = $this->actingAs($this->hrManager)
            ->get(route('onboarding.experience_letter.preview', [
                'candidate' => $candidate->id,
                'format' => 'html',
                'last_working_date' => Carbon::now()->format('Y-m-d'),
                'include_seal' => 0,
            ]));

        $htmlRes->assertStatus(200);
        $htmlRes->assertSee('alt="Signature"', false);
        $htmlRes->assertSee('class="signature-img"', false);
        // Ensure seal was suppressed
        $htmlRes->assertDontSee('Digitally Approved & Verified by Authorized HR Signatory');

        // Test signature removal endpoint
        $removeRes = $this->actingAs($this->hrManager)
            ->postJson(route('onboarding.experience_letter.signature.remove', $candidate));

        $removeRes->assertStatus(200)
            ->assertJson(['success' => true]);

        $this->assertFalse(session()->has('exp_sig_'.$candidate->id));
    }

    public function test_no_signature_image_or_placeholder_when_no_signature_file_uploaded(): void
    {
        $candidate = Candidate::withoutGlobalScopes()->create([
            'company_id' => $this->saparito->id,
            'first_name' => 'Nikhil',
            'last_name' => 'Khatate',
            'email' => 'nikhil.khatate@saparito.com',
            'mobile' => '+91 70830 71272',
            'designation' => 'Software Developer',
            'actual_joining_date' => Carbon::parse('2026-10-31'),
            'onboarding_status' => 'approved',
        ]);

        // Even if candidate has an onboarding document of type digital_signature (e.g. dummy candidate attachment)
        $candidate->documents()->create([
            'company_id' => $candidate->company_id,
            'document_type' => 'digital_signature',
            'title' => 'Candidate Signature',
            'file_name' => 'candidate_sig.png',
            'file_path' => 'onboarding_documents/test_dummy_sig.png',
            'file_mime_type' => 'image/png',
            'file_size' => 1024,
            'is_verified' => true,
        ]);

        // POST preview with no signature file and clear_signature = 1
        $response = $this->actingAs($this->hrManager)
            ->post(route('onboarding.experience_letter.preview', [
                'candidate' => $candidate->id,
                'format' => 'html',
                'last_working_date' => '2026-11-05',
                'clear_signature' => 1,
                'include_seal' => 0,
            ]));

        $response->assertStatus(200);
        // Ensure absolutely no signature image tag exists
        $response->assertDontSee('alt="Signature"', false);
        $response->assertDontSee('class="signature-img"', false);
        $response->assertDontSee('Digitally Approved & Verified', false);

        // Also test GET preview without any upload
        $getResponse = $this->actingAs($this->hrManager)
            ->get(route('onboarding.experience_letter.preview', [
                'candidate' => $candidate->id,
                'format' => 'html',
                'last_working_date' => '2026-11-05',
                'include_seal' => 0,
            ]));

        $getResponse->assertStatus(200);
        $getResponse->assertDontSee('alt="Signature"', false);
        $getResponse->assertDontSee('class="signature-img"', false);
    }

    public function test_candidate_edit_page_renders_searchable_department_dropdown_and_updates_department(): void
    {
        $candidate = Candidate::create([
            'company_id' => $this->aripl->id,
            'first_name' => 'Test',
            'last_name' => 'DepartmentUser',
            'email' => 'dept_test_user@example.com',
            'mobile' => '9876500001',
            'designation' => 'Finance Specialist',
            'onboarding_status' => 'approved',
        ]);

        // 1. Visit edit page
        $response = $this->actingAs($this->hrManager)
            ->withSession(['active_company_id' => $this->aripl->id])
            ->get(route('onboarding.edit', $candidate));

        $response->assertStatus(200);
        $response->assertSee('Searchable list');
        $response->assertSee('Finance &amp; Accounts', false);
        $response->assertSee('Human Resources (HR)');

        // 2. Find Finance & Accounts department for aRIPL
        $financeDept = Department::withoutGlobalScopes()
            ->where('company_id', $this->aripl->id)
            ->where('name', 'Finance & Accounts')
            ->first();

        $this->assertNotNull($financeDept);

        // 3. Update candidate with Finance & Accounts department
        $updateResponse = $this->actingAs($this->hrManager)
            ->withSession(['active_company_id' => $this->aripl->id])
            ->put(route('onboarding.update', $candidate), [
                'company_id' => $this->aripl->id,
                'department_id' => $financeDept->id,
                'first_name' => 'Test',
                'last_name' => 'DepartmentUser',
                'email' => 'dept_test_user@example.com',
                'mobile' => '9876500001',
                'designation' => 'Finance Specialist',
                'onboarding_status' => 'approved',
                'employment_type' => 'full_time',
            ]);

        $updateResponse->assertRedirect(route('onboarding.show', $candidate));

        $candidate->refresh();
        $this->assertEquals($financeDept->id, $candidate->department_id);
        $this->assertEquals('Finance & Accounts', $candidate->department->name);
    }
}
