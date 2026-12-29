<?php

namespace App\Http\Controllers;

use App\Models\EmailLog;
use App\Models\Tenant;
use App\Models\TenantSmtpSetting;
use App\Models\User;
use App\Services\TenantMailerService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SmtpSettingsController extends Controller
{
    public function __construct(
        private readonly TenantMailerService $tenantMailer
    ) {}

    /**
     * Show SMTP settings for the currently authenticated Tenant Admin.
     */
    public function edit(): View
    {
        $user = Auth::user();
        $tenant = $this->resolveOwnedTenant($user);

        if (! $user->isSuperAdmin() && ! $user->can('settings.smtp.view')) {
            abort(403, 'You do not have permission to view SMTP settings.');
        }

        return $this->renderSettingsView(
            tenant: $tenant,
            updateRoute: route('settings.smtp.update'),
            testRoute: route('settings.smtp.test'),
            canManage: $user->isSuperAdmin() || $user->can('settings.smtp.manage'),
            isSuperAdminView: false,
        );
    }

    /**
     * Save SMTP settings strictly for the authenticated user's tenant.
     */
    public function update(Request $request): RedirectResponse
    {
        $user = Auth::user();
        $tenant = $this->resolveOwnedTenant($user);

        if (! $user->isSuperAdmin() && ! $user->can('settings.smtp.manage')) {
            abort(403, 'You do not have permission to manage SMTP settings.');
        }

        return $this->persistSettings($request, $tenant, $user, route('settings.smtp.edit'));
    }

    /**
     * Verify tenant SMTP connectivity by dispatching a test email.
     */
    public function sendTest(Request $request): RedirectResponse
    {
        $user = Auth::user();
        $tenant = $this->resolveOwnedTenant($user);

        if (! $user->isSuperAdmin() && ! $user->can('settings.smtp.manage')) {
            abort(403, 'You do not have permission to test SMTP settings.');
        }

        return $this->executeTestEmail($request, $tenant, route('settings.smtp.edit'));
    }

    /**
     * Super Admin view to configure SMTP settings for a specific tenant.
     */
    public function editForTenant(Tenant $tenant): View
    {
        return $this->renderSettingsView(
            tenant: $tenant,
            updateRoute: route('superadmin.tenants.smtp.update', $tenant),
            testRoute: route('superadmin.tenants.smtp.test', $tenant),
            canManage: true,
            isSuperAdminView: true,
        );
    }

    /**
     * Super Admin update for a specific tenant's SMTP settings.
     */
    public function updateForTenant(Request $request, Tenant $tenant): RedirectResponse
    {
        return $this->persistSettings(
            $request,
            $tenant,
            Auth::user(),
            route('superadmin.tenants.smtp.edit', $tenant)
        );
    }

    /**
     * Super Admin test email trigger for a specific tenant.
     */
    public function sendTestForTenant(Request $request, Tenant $tenant): RedirectResponse
    {
        return $this->executeTestEmail(
            $request,
            $tenant,
            route('superadmin.tenants.smtp.edit', $tenant)
        );
    }

    private function renderSettingsView(
        Tenant $tenant,
        string $updateRoute,
        string $testRoute,
        bool $canManage,
        bool $isSuperAdminView,
    ): View {
        $setting = TenantSmtpSetting::query()->where('tenant_id', $tenant->id)->first();
        $emailLogs = EmailLog::withoutGlobalScopes()
            ->where('tenant_id', $tenant->id)
            ->latest('id')
            ->take(10)
            ->get();

        return view('settings.smtp', [
            'tenant' => $tenant,
            'setting' => $setting,
            'emailLogs' => $emailLogs,
            'encryptionOptions' => TenantSmtpSetting::encryptionOptions(),
            'updateRoute' => $updateRoute,
            'testRoute' => $testRoute,
            'canManage' => $canManage,
            'isSuperAdminView' => $isSuperAdminView,
        ]);
    }

    private function persistSettings(
        Request $request,
        Tenant $tenant,
        User $actor,
        string $redirectUrl,
    ): RedirectResponse {
        $existing = TenantSmtpSetting::query()->where('tenant_id', $tenant->id)->first();

        $validated = $request->validate([
            'mail_host' => ['required', 'string', 'max:255'],
            'mail_port' => ['required', 'integer', 'between:1,65535'],
            'mail_username' => ['required', 'string', 'max:255'],
            'mail_password' => [$existing && $existing->hasPassword() ? 'nullable' : 'required', 'string', 'max:500'],
            'encryption' => ['required', Rule::in([
                TenantSmtpSetting::ENCRYPTION_TLS,
                TenantSmtpSetting::ENCRYPTION_SSL,
                TenantSmtpSetting::ENCRYPTION_NONE,
            ])],
            'from_address' => ['required', 'email', 'max:255'],
            'from_name' => ['required', 'string', 'max:255'],
            'is_active' => ['nullable', 'boolean'],
        ], [
            'mail_password.required' => 'Please enter your SMTP password or app password.',
        ]);

        $payload = [
            'mail_host' => trim($validated['mail_host']),
            'mail_port' => (int) $validated['mail_port'],
            'mail_username' => trim($validated['mail_username']),
            'encryption' => $validated['encryption'],
            'from_address' => trim($validated['from_address']),
            'from_name' => trim($validated['from_name']),
            'is_active' => $request->boolean('is_active', true),
            'updated_by' => $actor->id,
        ];

        if (! empty($validated['mail_password'])) {
            $payload['mail_password'] = $validated['mail_password'];
        }

        if ($existing) {
            $existing->update($payload);
        } else {
            $payload['tenant_id'] = $tenant->id;
            $payload['created_by'] = $actor->id;
            TenantSmtpSetting::create($payload);
        }

        return redirect()->to($redirectUrl)
            ->with('success', "SMTP settings saved securely for {$tenant->name}.");
    }

    private function executeTestEmail(Request $request, Tenant $tenant, string $redirectUrl): RedirectResponse
    {
        $validated = $request->validate([
            'test_email' => ['required', 'email', 'max:255'],
            'mail_host' => ['nullable', 'string', 'max:255'],
            'mail_port' => ['nullable', 'integer', 'between:1,65535'],
            'mail_username' => ['nullable', 'string', 'max:255'],
            'mail_password' => ['nullable', 'string', 'max:500'],
            'encryption' => ['nullable', Rule::in([
                TenantSmtpSetting::ENCRYPTION_TLS,
                TenantSmtpSetting::ENCRYPTION_SSL,
                TenantSmtpSetting::ENCRYPTION_NONE,
            ])],
            'from_address' => ['nullable', 'email', 'max:255'],
            'from_name' => ['nullable', 'string', 'max:255'],
        ]);

        $savedSetting = TenantSmtpSetting::query()->where('tenant_id', $tenant->id)->first();

        if (! $savedSetting && empty($validated['mail_host'])) {
            return redirect()->to($redirectUrl)
                ->with('error', 'Please save your SMTP settings first before sending a test email.');
        }

        $settingToTest = $savedSetting ?? new TenantSmtpSetting(['tenant_id' => $tenant->id]);
        $settingToTest->mail_host = ! empty($validated['mail_host']) ? trim($validated['mail_host']) : $settingToTest->mail_host;
        $settingToTest->mail_port = ! empty($validated['mail_port']) ? (int) $validated['mail_port'] : (int) $settingToTest->mail_port;
        $settingToTest->mail_username = ! empty($validated['mail_username']) ? trim($validated['mail_username']) : $settingToTest->mail_username;
        $settingToTest->encryption = ! empty($validated['encryption']) ? $validated['encryption'] : ($settingToTest->encryption ?: TenantSmtpSetting::ENCRYPTION_TLS);
        $settingToTest->from_address = ! empty($validated['from_address']) ? trim($validated['from_address']) : $settingToTest->from_address;
        $settingToTest->from_name = ! empty($validated['from_name']) ? trim($validated['from_name']) : $settingToTest->from_name;

        $result = $this->tenantMailer->sendTestEmail(
            setting: $settingToTest,
            recipientEmail: trim($validated['test_email']),
            plainPasswordOverride: ! empty($validated['mail_password']) ? $validated['mail_password'] : null,
        );

        if ($result['sent']) {
            return redirect()->to($redirectUrl)
                ->with('success', "Test email sent successfully to {$validated['test_email']} from {$result['from_address']}.");
        }

        return redirect()->to($redirectUrl)
            ->with('error', 'SMTP test failed: '.($result['error'] ?? 'Could not connect to SMTP server.'));
    }

    private function resolveOwnedTenant(User $user): Tenant
    {
        $tenantId = $user->tenant_id
            ?: ($user->company?->tenant_id ?: null);

        if (! $tenantId) {
            abort(403, 'Your account is not associated with a valid tenant.');
        }

        return Tenant::query()->findOrFail((int) $tenantId);
    }
}
