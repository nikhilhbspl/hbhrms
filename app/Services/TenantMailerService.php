<?php

namespace App\Services;

use App\Mail\TenantSmtpTestMail;
use App\Models\Company;
use App\Models\EmailLog;
use App\Models\Tenant;
use App\Models\TenantSmtpSetting;
use App\Support\CompanyContext;
use Carbon\Carbon;
use Illuminate\Mail\Mailable;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Testing\Fakes\MailFake;
use Throwable;

class TenantMailerService
{
    /**
     * Resolve the active tenant ID strictly from context without cross-tenant fallback.
     */
    public function resolveTenantId(mixed $context = null): ?int
    {
        if ($context instanceof Tenant) {
            return (int) $context->id;
        }

        if (is_int($context) && $context > 0) {
            return $context;
        }

        if (is_object($context)) {
            if (! empty($context->tenant_id)) {
                return (int) $context->tenant_id;
            }

            if (isset($context->company) && ! empty($context->company->tenant_id)) {
                return (int) $context->company->tenant_id;
            }

            if (! empty($context->company_id)) {
                $company = Company::withoutGlobalScopes()->find((int) $context->company_id);

                return $company?->tenant_id ? (int) $company->tenant_id : null;
            }
        }

        $activeContextTenant = app(CompanyContext::class)->tenantId();
        if ($activeContextTenant !== null) {
            return $activeContextTenant;
        }

        $authUser = Auth::user();
        if ($authUser && ! empty($authUser->tenant_id)) {
            return (int) $authUser->tenant_id;
        }

        return null;
    }

    /**
     * Retrieve the configured active SMTP settings strictly for a single tenant.
     */
    public function getActiveSettingForTenant(int $tenantId): ?TenantSmtpSetting
    {
        $setting = TenantSmtpSetting::query()
            ->where('tenant_id', $tenantId)
            ->where('is_active', true)
            ->first();

        if (! $setting || ! $this->hasRequiredCredentials($setting)) {
            return null;
        }

        return $setting;
    }

    /**
     * Send a single Mailable strictly through the tenant's own configured SMTP server.
     *
     * @return array{sent: bool, status: string, error: ?string, from_address: ?string, from_name: ?string}
     */
    public function sendForTenant(
        int $tenantId,
        string $recipientEmail,
        Mailable $mailable,
        string $mailType = 'system_notification',
        ?int $companyId = null,
        ?int $candidateId = null,
        ?string $subjectHint = null,
    ): array {
        $setting = $this->getActiveSettingForTenant($tenantId);
        $logCompanyId = $this->resolveLogCompanyId($tenantId, $companyId);
        $subject = $subjectHint ?: ($mailable->subject ?? ucwords(str_replace('_', ' ', $mailType)));

        if (! $setting) {
            $error = 'Email delivery skipped: SMTP settings are not configured or are inactive for this tenant.';
            Log::warning($error, [
                'tenant_id' => $tenantId,
                'recipient' => $recipientEmail,
                'mail_type' => $mailType,
            ]);

            $this->recordEmailLog($tenantId, $logCompanyId, $candidateId, $recipientEmail, $mailType, $subject, 'failed', $error);

            return [
                'sent' => false,
                'status' => 'missing_config',
                'error' => $error,
                'from_address' => null,
                'from_name' => null,
            ];
        }

        return $this->dispatchWithSetting(
            setting: $setting,
            recipientEmail: $recipientEmail,
            mailable: $mailable,
            mailType: $mailType,
            logCompanyId: $logCompanyId,
            candidateId: $candidateId,
            subjectHint: $subject,
        );
    }

    /**
     * Send a notification batch using the tenant's configured SMTP settings.
     *
     * @param  list<string>  $recipients
     * @param  callable(): Mailable  $mailableFactory
     * @return array{status: string, mailer: string, sent: int, failed: int, warning: ?string, error: ?string}
     */
    public function sendBatchForTenant(
        int $tenantId,
        array $recipients,
        callable $mailableFactory,
        string $mailType = 'system_notification',
        ?int $companyId = null,
        ?int $candidateId = null,
        ?string $subjectHint = null,
    ): array {
        if ($recipients === []) {
            return [
                'status' => 'no_recipients',
                'mailer' => 'tenant_smtp',
                'sent' => 0,
                'failed' => 0,
                'warning' => 'Record saved, but no recipient email addresses were found for this stage.',
                'error' => null,
            ];
        }

        $setting = $this->getActiveSettingForTenant($tenantId);
        $logCompanyId = $this->resolveLogCompanyId($tenantId, $companyId);

        if (! $setting) {
            $missingMsg = 'SMTP configuration is missing or inactive for this tenant. Configure SMTP Settings in Admin Panel to send emails.';
            foreach ($recipients as $email) {
                $this->recordEmailLog(
                    tenantId: $tenantId,
                    companyId: $logCompanyId,
                    candidateId: $candidateId,
                    recipientEmail: $email,
                    mailType: $mailType,
                    subject: $subjectHint ?: ucwords(str_replace('_', ' ', $mailType)),
                    status: 'failed',
                    errorMessage: $missingMsg,
                );
            }

            Log::warning('Tenant SMTP batch skipped because SMTP is not configured.', [
                'tenant_id' => $tenantId,
                'recipients_count' => count($recipients),
                'mail_type' => $mailType,
            ]);

            return [
                'status' => 'missing_config',
                'mailer' => 'tenant_smtp',
                'sent' => 0,
                'failed' => count($recipients),
                'warning' => $missingMsg,
                'error' => $missingMsg,
            ];
        }

        $sent = 0;
        $failed = 0;
        $lastError = null;

        foreach ($recipients as $email) {
            $result = $this->dispatchWithSetting(
                setting: $setting,
                recipientEmail: $email,
                mailable: $mailableFactory(),
                mailType: $mailType,
                logCompanyId: $logCompanyId,
                candidateId: $candidateId,
                subjectHint: $subjectHint,
            );

            if ($result['sent']) {
                $sent++;
            } else {
                $failed++;
                $lastError = $result['error'];
            }
        }

        if ($failed > 0) {
            return [
                'status' => $sent > 0 ? 'partial_failure' : 'failed',
                'mailer' => "tenant_smtp_{$tenantId}",
                'sent' => $sent,
                'failed' => $failed,
                'warning' => 'Tenant SMTP delivery failed: '.($lastError ?: 'Please verify SMTP credentials and server connectivity.'),
                'error' => $lastError,
            ];
        }

        return [
            'status' => 'sent',
            'mailer' => "tenant_smtp_{$tenantId}",
            'sent' => $sent,
            'failed' => 0,
            'warning' => null,
            'error' => null,
        ];
    }

    /**
     * Verify SMTP connectivity and sender configuration by sending a test email.
     *
     * @return array{sent: bool, status: string, error: ?string, from_address: string, from_name: string}
     */
    public function sendTestEmail(TenantSmtpSetting $setting, string $recipientEmail, ?string $plainPasswordOverride = null): array
    {
        $tenant = $setting->tenant ?? Tenant::query()->find($setting->tenant_id);
        $runtimeSetting = $setting->replicate();
        $runtimeSetting->tenant_id = $setting->tenant_id;
        $runtimeSetting->mail_password = ($plainPasswordOverride !== null && $plainPasswordOverride !== '')
            ? $plainPasswordOverride
            : $setting->mail_password;

        if (! $this->hasRequiredCredentials($runtimeSetting)) {
            $msg = 'SMTP settings are incomplete. Host, port, username, password, and sender address are required.';

            return [
                'sent' => false,
                'status' => 'invalid_config',
                'error' => $msg,
                'from_address' => (string) $runtimeSetting->from_address,
                'from_name' => (string) $runtimeSetting->from_name,
            ];
        }

        $logCompanyId = $this->resolveLogCompanyId((int) $setting->tenant_id, null);

        $result = $this->dispatchWithSetting(
            setting: $runtimeSetting,
            recipientEmail: $recipientEmail,
            mailable: new TenantSmtpTestMail(
                tenantName: $tenant?->name ?? 'HighbrowHR Tenant',
                fromAddress: $runtimeSetting->from_address,
                fromName: $runtimeSetting->from_name,
                testedAt: Carbon::now(),
            ),
            mailType: 'smtp_test',
            logCompanyId: $logCompanyId,
            candidateId: null,
            subjectHint: 'HighbrowHR SMTP Connection Test — '.($tenant?->name ?? 'Tenant'),
        );

        if ($setting->exists) {
            $setting->forceFill([
                'last_tested_at' => Carbon::now(),
                'last_test_status' => $result['sent'] ? 'passed' : 'failed',
                'last_test_message' => $result['sent']
                    ? "Test email delivered to {$recipientEmail} from {$runtimeSetting->from_address}."
                    : ($result['error'] ?? 'SMTP connection test failed.'),
            ])->saveQuietly();
        }

        return $result;
    }

    /**
     * Dispatch the mailable using an isolated runtime mailer configured strictly for one tenant.
     *
     * @return array{sent: bool, status: string, error: ?string, from_address: string, from_name: string}
     */
    private function dispatchWithSetting(
        TenantSmtpSetting $setting,
        string $recipientEmail,
        Mailable $mailable,
        string $mailType,
        ?int $logCompanyId,
        ?int $candidateId,
        ?string $subjectHint = null,
    ): array {
        $mailerName = "tenant_smtp_{$setting->tenant_id}";
        $isMailFake = Mail::getFacadeRoot() instanceof MailFake;

        $scheme = $setting->encryption === TenantSmtpSetting::ENCRYPTION_SSL ? 'smtps' : 'smtp';
        $password = (string) $setting->mail_password;
        if (str_contains(strtolower((string) $setting->mail_host), 'gmail.com')
            && preg_match('/^[a-zA-Z0-9]{4}(?:\s+[a-zA-Z0-9]{4}){3}$/', trim($password))) {
            $password = preg_replace('/\s+/', '', $password) ?? $password;
        }

        $config = [
            'transport' => 'smtp',
            'scheme' => $scheme,
            'host' => $setting->mail_host,
            'port' => (int) $setting->mail_port,
            'username' => $setting->mail_username,
            'password' => $password,
            'timeout' => 15,
            'local_domain' => parse_url((string) config('app.url', 'http://localhost'), PHP_URL_HOST) ?: 'localhost',
            'from' => [
                'address' => $setting->from_address,
                'name' => $setting->from_name,
            ],
        ];

        if ($setting->encryption === TenantSmtpSetting::ENCRYPTION_NONE) {
            $config['auto_tls'] = false;
        }

        config()->set("mail.mailers.{$mailerName}", $config);

        if (! $isMailFake) {
            Mail::purge($mailerName);
        }

        $subject = $subjectHint ?: ($mailable->subject ?? ucwords(str_replace('_', ' ', $mailType)));

        try {
            $mailable->from($setting->from_address, $setting->from_name);
            Mail::mailer($mailerName)->to($recipientEmail)->send($mailable);

            $this->recordEmailLog(
                tenantId: (int) $setting->tenant_id,
                companyId: $logCompanyId,
                candidateId: $candidateId,
                recipientEmail: $recipientEmail,
                mailType: $mailType,
                subject: $subject,
                status: 'sent',
                errorMessage: null,
            );

            return [
                'sent' => true,
                'status' => 'sent',
                'error' => null,
                'from_address' => $setting->from_address,
                'from_name' => $setting->from_name,
            ];
        } catch (Throwable $e) {
            $errorMsg = $this->sanitizeErrorMessage($e->getMessage(), (string) $setting->mail_password);

            Log::error('Tenant SMTP email delivery failed.', [
                'tenant_id' => $setting->tenant_id,
                'mailer' => $mailerName,
                'host' => $setting->mail_host,
                'port' => $setting->mail_port,
                'recipient' => $recipientEmail,
                'mail_type' => $mailType,
                'error' => $errorMsg,
            ]);

            $this->recordEmailLog(
                tenantId: (int) $setting->tenant_id,
                companyId: $logCompanyId,
                candidateId: $candidateId,
                recipientEmail: $recipientEmail,
                mailType: $mailType,
                subject: $subject,
                status: 'failed',
                errorMessage: $errorMsg,
            );

            return [
                'sent' => false,
                'status' => 'failed',
                'error' => $errorMsg,
                'from_address' => $setting->from_address,
                'from_name' => $setting->from_name,
            ];
        } finally {
            if (! $isMailFake) {
                Mail::purge($mailerName);
            }
            config()->offsetUnset("mail.mailers.{$mailerName}");
        }
    }

    private function hasRequiredCredentials(TenantSmtpSetting $setting): bool
    {
        return trim((string) $setting->mail_host) !== ''
            && (int) $setting->mail_port > 0
            && trim((string) $setting->mail_username) !== ''
            && trim((string) $setting->mail_password) !== ''
            && filter_var(trim((string) $setting->from_address), FILTER_VALIDATE_EMAIL) !== false;
    }

    private function resolveLogCompanyId(int $tenantId, ?int $companyId): ?int
    {
        if ($companyId !== null && $companyId > 0) {
            return $companyId;
        }

        $company = Company::withoutGlobalScopes()
            ->where('tenant_id', $tenantId)
            ->orderByDesc('is_default')
            ->orderBy('id')
            ->first();

        return $company?->id ? (int) $company->id : null;
    }

    private function recordEmailLog(
        int $tenantId,
        ?int $companyId,
        ?int $candidateId,
        string $recipientEmail,
        string $mailType,
        string $subject,
        string $status,
        ?string $errorMessage,
    ): void {
        if (! $companyId) {
            return;
        }

        try {
            EmailLog::withoutGlobalScopes()->create([
                'tenant_id' => $tenantId,
                'company_id' => $companyId,
                'candidate_id' => $candidateId,
                'recipient_email' => $recipientEmail,
                'mail_type' => substr($mailType, 0, 100),
                'subject' => substr($subject, 0, 255),
                'status' => substr($status, 0, 30),
                'error_message' => $errorMessage,
                'sent_at' => $status === 'sent' ? Carbon::now() : null,
            ]);
        } catch (Throwable $e) {
            Log::warning('Unable to write email_logs audit record.', [
                'tenant_id' => $tenantId,
                'error' => $e->getMessage(),
            ]);
        }
    }

    private function sanitizeErrorMessage(string $message, string $secret): string
    {
        if ($secret !== '') {
            return str_replace($secret, '***', $message);
        }

        return $message;
    }
}
