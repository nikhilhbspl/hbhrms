<?php

namespace Tests\Feature;

use App\Models\Candidate;
use App\Models\CandidateStatusHistory;
use App\Models\Company;
use App\Models\OnboardingDocument;
use App\Models\OnboardingRecord;
use App\Models\OnboardingToken;
use App\Models\Role;
use App\Models\Tenant;
use App\Services\RolePermissionService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class OnboardingPortalResilienceTest extends TestCase
{
    use RefreshDatabase;

    private Tenant $tenant;

    private Company $company;

    private Candidate $candidate;

    private string $rawToken;

    private Role $role;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $rolePermissionService = app(RolePermissionService::class);
        $rolePermissionService->syncPermissionsCatalog();

        $this->tenant = Tenant::create([
            'name' => 'Resilience Tenant',
            'slug' => 'resilience-tenant-'.Str::lower(Str::random(6)),
            'allow_multiple_companies' => false,
            'is_active' => true,
        ]);

        $this->company = Company::create([
            'tenant_id' => $this->tenant->id,
            'name' => 'Highbrow Test Corp',
            'slug' => 'highbrow-resilience-'.Str::lower(Str::random(6)),
            'subdomain' => 'resilience-'.Str::lower(Str::random(6)),
            'official_email' => 'hr-resilience@highbrowhr.com',
            'is_default' => true,
            'is_active' => true,
        ]);

        setPermissionsTeamId($this->company->id);
        $rolePermissionService->provisionCompanyRoles($this->company);

        $this->role = Role::forCompany($this->company->id)
            ->where('name', 'Employee')
            ->firstOrFail();

        $this->candidate = Candidate::withoutGlobalScopes()->create([
            'company_id' => $this->company->id,
            'first_name' => 'Meera',
            'last_name' => 'Nair',
            'email' => 'meera.nair@example.com',
            'mobile' => '9876543210',
            'role_id' => $this->role->id,
            'designation' => 'Sales Executive',
            'onboarding_status' => 'link_generated',
            'current_stage' => 'invited',
            'form_locked' => false,
        ]);

        OnboardingRecord::withoutGlobalScopes()->create([
            'company_id' => $this->company->id,
            'candidate_id' => $this->candidate->id,
            'completion_percentage' => 10,
        ]);

        $this->rawToken = 'ResiliencePortalToken_'.Str::random(16);
        OnboardingToken::create([
            'company_id' => $this->company->id,
            'candidate_id' => $this->candidate->id,
            'token' => $this->rawToken,
            'token_hash' => hash('sha256', $this->rawToken),
            'expires_at' => Carbon::now()->addDays(7),
            'is_revoked' => false,
        ]);
    }

    public function test_joining_form_exposes_resilient_upload_csrf_and_retry_protection(): void
    {
        $response = $this->get(route('portal.show', ['token' => $this->rawToken]));

        $response->assertOk();
        $response->assertSee('<meta name="csrf-token"', false);
        $response->assertSee('portalErrorAlert', false);
        $response->assertSee('portalBottomRetryBar', false);
        $response->assertSee('verifyLocalFileReadable', false);
        $response->assertSee('handlePortalFileSelect', false);
        $response->assertSee('retryPortalSubmission', false);
        $response->assertSee('portalOfflineBanner', false);
    }

    public function test_temp_document_upload_validates_format_persists_files_and_prevents_loss_across_422_retry(): void
    {
        // 1. Invalid format for Passport Photo identifies the exact document clearly
        $badUpload = $this->postJson(route('portal.temp_upload', ['token' => $this->rawToken]), [
            'document_type' => 'passport_photo',
            'file' => UploadedFile::fake()->create('photo.pdf', 120, 'application/pdf'),
        ]);

        $badUpload->assertStatus(422);
        $badUpload->assertJson([
            'success' => false,
            'document_type' => 'passport_photo',
        ]);
        $this->assertStringContainsString('Passport Size Photograph', (string) $badUpload->json('message'));

        // 2. Upload all 3 mandatory docs individually (eliminates raw file handles on final POST)
        $aadhaarToken = $this->uploadTempDoc('aadhaar_card', 'aadhaar.pdf', 'application/pdf');
        $signatureToken = $this->uploadTempDoc('digital_signature', 'sig.png', 'image/png');
        $photoToken = $this->uploadTempDoc('passport_photo', 'photo.jpg', 'image/jpeg');

        // 3. Submit with missing required field -> 422, temporary documents MUST remain preserved
        $invalidSubmit = $this->postJson(route('portal.submit', ['token' => $this->rawToken]), [
            'role_id' => $this->role->id,
            'full_name' => 'Meera Nair',
            'date_of_birth' => '1994-05-15',
            'gender' => 'Female',
            'mobile' => '9876543210',
            'email' => 'meera.nair@example.com',
            'current_address' => 'Viman Nagar, Pune',
            'permanent_address' => '',
            'highest_education' => 'Diploma',
            'aadhaar_number' => '123456789012',
            'declaration_accepted' => '1',
            'temp_doc_tokens' => [
                'aadhaar_card' => $aadhaarToken,
                'digital_signature' => $signatureToken,
                'passport_photo' => $photoToken,
            ],
        ]);

        $invalidSubmit->assertStatus(422);
        $invalidSubmit->assertJsonValidationErrors(['permanent_address']);
        $this->assertFalse((bool) $this->candidate->fresh()->form_locked);

        // Verify temporary files STILL exist on disk after validation error
        $aadhaarPayload = json_decode(Crypt::decryptString($aadhaarToken), true);
        Storage::disk('local')->assertExists($aadhaarPayload['file_path']);

        // 4. Retry submission using the SAME temp_doc_tokens after fixing permanent_address (NO file re-upload)
        $retrySubmit = $this->postJson(route('portal.submit', ['token' => $this->rawToken]), [
            'role_id' => $this->role->id,
            'full_name' => 'Meera Nair',
            'date_of_birth' => '1994-05-15',
            'gender' => 'Female',
            'mobile' => '9876543210',
            'email' => 'meera.nair@example.com',
            'current_address' => 'Viman Nagar, Pune',
            'permanent_address' => 'Kochi, Kerala',
            'highest_education' => 'Diploma',
            'aadhaar_number' => '123456789012',
            'declaration_accepted' => '1',
            'temp_doc_tokens' => [
                'aadhaar_card' => $aadhaarToken,
                'digital_signature' => $signatureToken,
                'passport_photo' => $photoToken,
            ],
        ]);

        $retrySubmit->assertOk();
        $retrySubmit->assertJson([
            'success' => true,
            'redirect_url' => route('portal.show', ['token' => $this->rawToken]),
        ]);

        $this->assertTrue((bool) $this->candidate->fresh()->form_locked);
        $this->assertSame(3, OnboardingDocument::where('candidate_id', $this->candidate->id)->count());
        Storage::disk('local')->assertMissing($aadhaarPayload['file_path']);
    }

    public function test_csrf_refresh_endpoint_recovers_expired_session_without_losing_signed_temp_tokens(): void
    {
        $aadhaarToken = $this->uploadTempDoc('aadhaar_card', 'aadhaar.pdf', 'application/pdf');
        $signatureToken = $this->uploadTempDoc('digital_signature', 'sig.png', 'image/png');
        $photoToken = $this->uploadTempDoc('passport_photo', 'photo.jpg', 'image/jpeg');

        $refresh = $this->getJson(route('portal.csrf_refresh', ['token' => $this->rawToken]));
        $refresh->assertOk();
        $refresh->assertJsonStructure(['success', 'csrf_token']);

        // Simulate a completely fresh session (no session('portal_temp_docs')) submitting only signed tokens
        session()->flush();

        $res = $this->postJson(route('portal.submit', ['token' => $this->rawToken]), [
            'role_id' => $this->role->id,
            'full_name' => 'Meera Nair',
            'date_of_birth' => '1994-05-15',
            'gender' => 'Female',
            'mobile' => '9876543210',
            'email' => 'meera.nair@example.com',
            'current_address' => 'Viman Nagar, Pune',
            'permanent_address' => 'Kochi, Kerala',
            'highest_education' => 'Diploma',
            'aadhaar_number' => '123456789012',
            'declaration_accepted' => '1',
            'temp_doc_tokens' => [
                'aadhaar_card' => $aadhaarToken,
                'digital_signature' => $signatureToken,
                'passport_photo' => $photoToken,
            ],
        ]);

        $res->assertOk();
        $res->assertJson(['success' => true]);
        $this->assertSame(3, OnboardingDocument::where('candidate_id', $this->candidate->id)->count());
    }

    public function test_server_exception_logs_technical_details_returns_friendly_retryable_error_and_preserves_data(): void
    {
        $aadhaarToken = $this->uploadTempDoc('aadhaar_card', 'aadhaar.pdf', 'application/pdf');
        $signatureToken = $this->uploadTempDoc('digital_signature', 'sig.png', 'image/png');
        $photoToken = $this->uploadTempDoc('passport_photo', 'photo.jpg', 'image/jpeg');

        $aadhaarPayload = json_decode(Crypt::decryptString($aadhaarToken), true);

        Log::spy();

        try {
            // Simulate transient failure mid-transaction after candidate update & doc copy
            CandidateStatusHistory::creating(function (): void {
                throw new \RuntimeException('Simulated DB outage: connection refused to 127.0.0.1');
            });

            $failedSubmit = $this->postJson(route('portal.submit', ['token' => $this->rawToken]), [
                'role_id' => $this->role->id,
                'full_name' => 'Meera Nair',
                'date_of_birth' => '1994-05-15',
                'gender' => 'Female',
                'mobile' => '9876543210',
                'email' => 'meera.nair@example.com',
                'current_address' => 'Viman Nagar, Pune',
                'permanent_address' => 'Kochi, Kerala',
                'highest_education' => 'Diploma',
                'aadhaar_number' => '123456789012',
                'declaration_accepted' => '1',
                'temp_doc_tokens' => [
                    'aadhaar_card' => $aadhaarToken,
                    'digital_signature' => $signatureToken,
                    'passport_photo' => $photoToken,
                ],
            ]);

            $failedSubmit->assertStatus(500);
            $failedSubmit->assertJson([
                'success' => false,
                'retryable' => true,
            ]);

            Log::shouldHaveReceived('error')
                ->once()
                ->withArgs(function (string $message, array $context): bool {
                    return str_contains($message, 'Onboarding portal joining form submission failed')
                        && ($context['candidate_id'] ?? null) === $this->candidate->id
                        && str_contains((string) ($context['exception'] ?? ''), 'Simulated DB outage');
                });

            // Must NOT leak raw technical exception strings or IPs to user
            $this->assertStringNotContainsString('Simulated DB outage', (string) $failedSubmit->json('message'));
            $this->assertStringNotContainsString('127.0.0.1', (string) $failedSubmit->json('message'));

            // Transaction rolled back cleanly: candidate unlocked, 0 permanent docs, temp files preserved for retry
            $this->assertFalse((bool) $this->candidate->fresh()->form_locked);
            $this->assertSame(0, OnboardingDocument::where('candidate_id', $this->candidate->id)->count());
            Storage::disk('local')->assertExists($aadhaarPayload['file_path']);
        } finally {
            CandidateStatusHistory::flushEventListeners();
        }
    }

    public function test_get_submit_url_redirects_safely_and_expired_tokens_return_clean_json(): void
    {
        $this->get(route('portal.submit.redirect', ['token' => $this->rawToken]))
            ->assertRedirect(route('portal.show', ['token' => $this->rawToken]));

        OnboardingToken::where('token', $this->rawToken)->update(['is_revoked' => true]);

        $this->postJson(route('portal.submit', ['token' => $this->rawToken]), [])
            ->assertStatus(410)
            ->assertJson([
                'success' => false,
                'retryable' => false,
            ]);
    }

    public function test_aadhaar_signature_and_passport_photo_remain_visible_as_optional_and_form_submits_without_them(): void
    {
        $page = $this->get(route('portal.show', ['token' => $this->rawToken]));
        $page->assertOk();
        $page->assertSee('Aadhaar Card (Front & Back) <span class="text-muted small">(Optional)</span>', false);
        $page->assertSee('Digital Signature <span class="text-muted small">(Optional)</span>', false);
        $page->assertSee('Passport Size Photograph <span class="text-muted small">(Optional)</span>', false);

        $submit = $this->postJson(route('portal.submit', ['token' => $this->rawToken]), [
            'role_id' => $this->role->id,
            'full_name' => 'Meera Nair',
            'date_of_birth' => '1994-05-15',
            'gender' => 'Female',
            'mobile' => '9876543210',
            'email' => 'meera.nair@example.com',
            'current_address' => 'Viman Nagar, Pune',
            'permanent_address' => 'Kochi, Kerala',
            'highest_education' => 'Diploma',
            'aadhaar_number' => '123456789012',
            'declaration_accepted' => '1',
        ]);

        $submit->assertOk();
        $submit->assertJson(['success' => true]);
        $this->assertTrue((bool) $this->candidate->fresh()->form_locked);
        $this->assertSame(0, OnboardingDocument::where('candidate_id', $this->candidate->id)->count());
    }

    private function uploadTempDoc(string $docType, string $filename, string $mime): string
    {
        $res = $this->postJson(route('portal.temp_upload', ['token' => $this->rawToken]), [
            'document_type' => $docType,
            'file' => UploadedFile::fake()->create($filename, 150, $mime),
        ]);

        $res->assertOk();
        $res->assertJson([
            'success' => true,
            'document_type' => $docType,
        ]);

        return (string) $res->json('temp_token');
    }
}
