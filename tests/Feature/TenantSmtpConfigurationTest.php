<?php

namespace Tests\Feature;

use App\Mail\OnboardingInvitationMail;
use App\Mail\RecruitmentStageNotificationMail;
use App\Mail\TenantResetPasswordMail;
use App\Mail\TenantSmtpTestMail;
use App\Models\Candidate;
use App\Models\Company;
use App\Models\Department;
use App\Models\EmailLog;
use App\Models\OnboardingToken;
use App\Models\Role;
use App\Models\Tenant;
use App\Models\TenantSmtpSetting;
use App\Models\User;
use App\Services\RolePermissionService;
use App\Support\CompanyContext;
use App\Support\PermissionCatalog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class TenantSmtpConfigurationTest extends TestCase
{
    use RefreshDatabase;

    private Tenant $tenantA;

    private Tenant $tenantB;

    private Company $companyA;

    private Company $companyB;

    private User $superAdmin;

    private User $adminA;

    private User $hrA;

    private User $employeeA;

    private User $adminB;

    private Department $salesDeptA;

    private Department $deptB;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tenantA = Tenant::create([
            'name' => 'Alpha Corp',
            'slug' => 'alpha-corp-smtp',
            'allow_multiple_companies' => true,
            'is_active' => true,
        ]);

        $this->tenantB = Tenant::create([
            'name' => 'Beta Enterprises',
            'slug' => 'beta-ent-smtp',
            'allow_multiple_companies' => false,
            'is_active' => true,
        ]);

        $this->companyA = Company::create([
            'tenant_id' => $this->tenantA->id,
            'name' => 'Alpha Corp Pvt Ltd',
            'slug' => 'alpha-corp-co',
            'subdomain' => 'alpha-co',
            'official_email' => 'contact@alpha.test',
            'is_active' => true,
            'is_default' => true,
        ]);

        $this->companyB = Company::create([
            'tenant_id' => $this->tenantB->id,
            'name' => 'Beta Enterprises Ltd',
            'slug' => 'beta-ent-co',
            'subdomain' => 'beta-co',
            'official_email' => 'contact@beta.test',
            'is_active' => true,
            'is_default' => true,
        ]);

        $roleService = app(RolePermissionService::class);
        $roleService->provisionCompanyRoles($this->companyA);
        $roleService->ensureSuperAdminRole();

        $this->salesDeptA = Department::create([
            'tenant_id' => $this->tenantA->id,
            'company_id' => $this->companyA->id,
            'name' => 'Sales',
            'code' => 'SALES',
            'is_active' => true,
        ]);

        $this->deptB = Department::create([
            'tenant_id' => $this->tenantB->id,
            'company_id' => $this->companyB->id,
            'name' => 'Operations',
            'code' => 'OPS',
            'is_active' => true,
        ]);

        $this->superAdmin = User::factory()->create([
            'name' => 'Global Super Admin',
            'email' => 'superadmin@platform.test',
            'role' => 'super_admin',
            'is_active' => true,
        ]);
        $superRole = Role::query()->where('name', PermissionCatalog::SUPER_ADMIN_ROLE)->firstOrFail();
        $roleService->assignTenantRole($this->superAdmin, $superRole);

        $this->adminA = $this->createTenantUser('Alpha Admin', 'admin@alpha.test', PermissionCatalog::TENANT_ADMIN_ROLE, 'company_admin', $this->tenantA, $this->companyA, true);
        $this->hrA = $this->createTenantUser('Alpha HR', 'hr@alpha.test', PermissionCatalog::HR_MANAGER_ROLE, 'hr_manager', $this->tenantA, $this->companyA, false);
        $this->employeeA = $this->createTenantUser('Alpha Employee', 'emp@alpha.test', PermissionCatalog::EMPLOYEE_ROLE, 'employee', $this->tenantA, $this->companyA, false, $this->salesDeptA->id);
        $this->adminB = $this->createTenantUser('Beta Admin', 'admin@beta.test', PermissionCatalog::TENANT_ADMIN_ROLE, 'company_admin', $this->tenantB, $this->companyB, true);
    }

    private function createTenantUser(
        string $name,
        string $email,
        string $roleName,
        string $legacyRole,
        Tenant $tenant,
        Company $company,
        bool $isTenantAdmin,
        ?int $departmentId = null,
    ): User {
        $user = User::factory()->create([
            'name' => $name,
            'email' => $email,
            'role' => $legacyRole,
            'tenant_id' => $tenant->id,
            'company_id' => $company->id,
            'department_id' => $departmentId,
            'is_tenant_admin' => $isTenantAdmin,
            'is_active' => true,
        ]);

        DB::table('company_user')->insertOrIgnore([
            'tenant_id' => $tenant->id,
            'company_id' => $company->id,
            'user_id' => $user->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $role = Role::query()->where('name', $roleName)->where('guard_name', 'web')->firstOrFail();
        app(RolePermissionService::class)->assignTenantRole($user, $role);

        return $user->fresh();
    }

    public function test_tenant_admin_can_save_encrypted_smtp_settings_and_send_test_email(): void
    {
        Mail::fake();

        // Sidebar shows SMTP Settings for Tenant Admin, hides from unauthorized Employee
        $this->actingAs($this->adminA)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('SMTP Settings');

        $this->actingAs($this->employeeA)
            ->get(route('settings.smtp.edit'))
            ->assertForbidden();

        $this->actingAs($this->hrA)
            ->get(route('settings.smtp.edit'))
            ->assertForbidden();

        $secret = 'SmtpSecret!2026#Alpha';

        // Tenant Admin saves SMTP settings; even forged tenant_id in payload must NOT touch Tenant B
        $this->actingAs($this->adminA)
            ->put(route('settings.smtp.update'), [
                'tenant_id' => $this->tenantB->id,
                'mail_host' => 'smtp.alpha-mail.test',
                'mail_port' => 587,
                'mail_username' => 'mailer@alpha.test',
                'mail_password' => $secret,
                'encryption' => 'tls',
                'from_address' => 'hr-noreply@alpha.test',
                'from_name' => 'Alpha Corp HR',
                'is_active' => 1,
            ])
            ->assertRedirect(route('settings.smtp.edit'));

        // Tenant B must remain unconfigured
        $this->assertNull(TenantSmtpSetting::query()->where('tenant_id', $this->tenantB->id)->first());

        $setting = TenantSmtpSetting::query()->where('tenant_id', $this->tenantA->id)->firstOrFail();

        // Password must be encrypted in database and hidden from serialization & HTML
        $rawPasswordInDb = DB::table('tenant_smtp_settings')->where('id', $setting->id)->value('mail_password');
        $this->assertNotSame($secret, $rawPasswordInDb);
        $this->assertSame($secret, $setting->mail_password);
        $this->assertArrayNotHasKey('mail_password', $setting->toArray());

        $this->actingAs($this->adminA)
            ->get(route('settings.smtp.edit'))
            ->assertOk()
            ->assertDontSee($secret)
            ->assertSee('hr-noreply@alpha.test');

        // Updating without re-entering password preserves the encrypted password
        $this->actingAs($this->adminA)
            ->put(route('settings.smtp.update'), [
                'mail_host' => 'smtp.alpha-mail.test',
                'mail_port' => 465,
                'mail_username' => 'mailer@alpha.test',
                'mail_password' => '',
                'encryption' => 'ssl',
                'from_address' => 'hr-noreply@alpha.test',
                'from_name' => 'Alpha Corp Official',
                'is_active' => 1,
            ])
            ->assertRedirect(route('settings.smtp.edit'));

        $setting->refresh();
        $this->assertSame($secret, $setting->mail_password);
        $this->assertSame(465, $setting->mail_port);

        // Send Test Email must use Tenant A sender identity & record pass + EmailLog
        $this->actingAs($this->adminA)
            ->post(route('settings.smtp.test'), [
                'test_email' => 'verify-inbox@alpha.test',
            ])
            ->assertRedirect(route('settings.smtp.edit'))
            ->assertSessionHas('success');

        Mail::assertSent(TenantSmtpTestMail::class, function (TenantSmtpTestMail $mail): bool {
            return $mail->hasTo('verify-inbox@alpha.test')
                && $mail->hasFrom('hr-noreply@alpha.test', 'Alpha Corp Official');
        });

        $setting->refresh();
        $this->assertSame('passed', $setting->last_test_status);
        $this->assertDatabaseHas('email_logs', [
            'tenant_id' => $this->tenantA->id,
            'recipient_email' => 'verify-inbox@alpha.test',
            'mail_type' => 'smtp_test',
            'status' => 'sent',
        ]);
    }

    public function test_super_admin_can_configure_per_tenant_smtp_and_tenant_admin_cannot_access_other_tenant(): void
    {
        Mail::fake();

        // Tenant Admin A cannot access Super Admin SMTP routes
        $this->actingAs($this->adminA)
            ->get(route('superadmin.tenants.smtp.edit', $this->tenantB))
            ->assertForbidden();

        // Super Admin configures SMTP specifically for Tenant B
        $this->actingAs($this->superAdmin)
            ->put(route('superadmin.tenants.smtp.update', $this->tenantB), [
                'mail_host' => 'smtp.beta-mail.test',
                'mail_port' => 587,
                'mail_username' => 'noreply@beta.test',
                'mail_password' => 'BetaSecret!999',
                'encryption' => 'tls',
                'from_address' => 'talent@beta.test',
                'from_name' => 'Beta Talent Desk',
                'is_active' => 1,
            ])
            ->assertRedirect(route('superadmin.tenants.smtp.edit', $this->tenantB));

        $this->actingAs($this->superAdmin)
            ->post(route('superadmin.tenants.smtp.test', $this->tenantB), [
                'test_email' => 'qa@beta.test',
            ])
            ->assertRedirect(route('superadmin.tenants.smtp.edit', $this->tenantB))
            ->assertSessionHas('success');

        Mail::assertSent(TenantSmtpTestMail::class, function (TenantSmtpTestMail $mail): bool {
            return $mail->hasTo('qa@beta.test')
                && $mail->hasFrom('talent@beta.test', 'Beta Talent Desk');
        });
    }

    public function test_system_emails_use_tenant_smtp_and_never_fallback_across_tenants(): void
    {
        Mail::fake();
        Storage::fake('local');

        // Configure SMTP ONLY for Tenant A; leave Tenant B intentionally unconfigured
        TenantSmtpSetting::create([
            'tenant_id' => $this->tenantA->id,
            'mail_host' => 'smtp.alpha.test',
            'mail_port' => 587,
            'mail_username' => 'system@alpha.test',
            'mail_password' => 'AlphaSystemPass123',
            'encryption' => 'tls',
            'from_address' => 'people@alpha.test',
            'from_name' => 'Alpha People Ops',
            'is_active' => true,
        ]);

        // 1. Tenant A Recruitment email uses Alpha sender
        $this->actingAs($this->hrA)->post(route('recruitment.store'), [
            'company_id' => $this->companyA->id,
            'department_id' => $this->salesDeptA->id,
            'candidate_name' => 'Neha Sharma',
            'email' => 'neha.sharma@example.com',
            'phone' => '9876543211',
            'position_applied' => 'Sales Lead',
            'resume' => UploadedFile::fake()->create('neha.pdf', 60, 'application/pdf'),
        ]);

        Mail::assertSent(RecruitmentStageNotificationMail::class, function (RecruitmentStageNotificationMail $mail): bool {
            return $mail->hasTo($this->adminA->email)
                && $mail->hasFrom('people@alpha.test', 'Alpha People Ops');
        });

        // 2. Tenant A Onboarding Invitation Email uses Alpha sender
        $candA = Candidate::create([
            'company_id' => $this->companyA->id,
            'department_id' => $this->salesDeptA->id,
            'first_name' => 'Ravi',
            'last_name' => 'Verma',
            'email' => 'ravi.verma@example.com',
            'mobile' => '9812345678',
            'designation' => 'Executive',
            'onboarding_status' => 'link_generated',
            'current_stage' => 'link_generated',
        ]);
        $tokenA = Str::random(32);
        OnboardingToken::create([
            'company_id' => $this->companyA->id,
            'candidate_id' => $candA->id,
            'token' => $tokenA,
            'token_hash' => hash('sha256', $tokenA),
            'expires_at' => now()->addDays(7),
        ]);

        $this->actingAs($this->adminA)
            ->post(route('onboarding.send_email', $candA))
            ->assertRedirect()
            ->assertSessionHas('success');

        Mail::assertSent(OnboardingInvitationMail::class, function (OnboardingInvitationMail $mail): bool {
            return $mail->hasTo('ravi.verma@example.com')
                && $mail->hasFrom('people@alpha.test', 'Alpha People Ops');
        });

        // 3. Tenant A Password Reset Notification uses Alpha sender
        $this->employeeA->sendPasswordResetNotification('reset-token-alpha');
        Mail::assertSent(TenantResetPasswordMail::class, function (TenantResetPasswordMail $mail): bool {
            return $mail->hasTo($this->employeeA->email)
                && $mail->hasFrom('people@alpha.test', 'Alpha People Ops');
        });

        // 4. Tenant B has NO SMTP config -> must fail cleanly, log failure, and NEVER use Tenant A's SMTP
        Auth::logout();
        app(CompanyContext::class)->set($this->tenantB->id, $this->companyB->id, false, [$this->companyB->id]);

        $candB = Candidate::create([
            'company_id' => $this->companyB->id,
            'department_id' => $this->deptB->id,
            'first_name' => 'Kiran',
            'last_name' => 'Patil',
            'email' => 'kiran.patil@example.com',
            'mobile' => '9812300000',
            'designation' => 'Operator',
            'onboarding_status' => 'link_generated',
            'current_stage' => 'link_generated',
        ]);
        $tokenB = Str::random(32);
        OnboardingToken::create([
            'company_id' => $this->companyB->id,
            'candidate_id' => $candB->id,
            'token' => $tokenB,
            'token_hash' => hash('sha256', $tokenB),
            'expires_at' => now()->addDays(7),
        ]);

        $this->actingAs($this->adminB)
            ->post(route('onboarding.send_email', $candB))
            ->assertRedirect()
            ->assertSessionHas('error');

        Mail::assertNotSent(OnboardingInvitationMail::class, function (OnboardingInvitationMail $mail): bool {
            return $mail->hasTo('kiran.patil@example.com');
        });

        $this->assertDatabaseHas('email_logs', [
            'tenant_id' => $this->tenantB->id,
            'company_id' => $this->companyB->id,
            'recipient_email' => 'kiran.patil@example.com',
            'mail_type' => 'onboarding_invitation',
            'status' => 'failed',
        ]);

        $failedLog = EmailLog::withoutGlobalScopes()
            ->where('tenant_id', $this->tenantB->id)
            ->where('recipient_email', 'kiran.patil@example.com')
            ->firstOrFail();
        $this->assertStringContainsString('SMTP settings are not configured', (string) $failedLog->error_message);
    }
}
