<?php

namespace App\Services;

use App\Mail\RecruitmentStageNotificationMail;
use App\Models\RecruitmentActivityLog;
use App\Models\RecruitmentCandidate;
use App\Models\RecruitmentInterview;
use App\Models\User;
use App\Support\PermissionCatalog;
use Illuminate\Support\Collection;

class RecruitmentNotificationService
{
    public function __construct(
        private readonly TenantMailerService $tenantMailer
    ) {}

    /**
     * Step 1: Notify Admin and concerned Department Representative when HR uploads a resume.
     *
     * @return array{status: string, mailer: string, sent: int, failed: int, warning: ?string}
     */
    public function notifyResumeUploaded(RecruitmentCandidate $candidate, ?User $actor = null): array
    {
        $candidate->loadMissing(['company', 'department.recruitmentRepresentative', 'departmentReviewer', 'uploader']);

        $recipients = $this->mergeUniqueEmails([
            $this->resolveCompanyAdmins($candidate),
            $this->resolveDepartmentRepresentatives($candidate),
        ]);

        $subject = "[Recruitment] New Resume Uploaded: {$candidate->candidate_name} ({$candidate->department?->name})";
        $headline = 'New Candidate Resume Uploaded for Screening';
        $message = "HR ({$candidate->uploader?->name}) has uploaded a resume for {$candidate->candidate_name} under the {$candidate->department?->name} department. Please review and complete resume screening.";

        $details = [
            'Company' => $candidate->company?->name,
            'Uploaded By' => $candidate->uploader?->name,
            'Department Rep' => $candidate->departmentReviewer?->name ?? $candidate->department?->recruitmentRepresentative?->name ?? 'Department Team',
        ];

        $delivery = $this->dispatchEmails($recipients, $candidate, $subject, $headline, $message, $details);

        $this->recordLog(
            candidate: $candidate,
            actor: $actor,
            stage: RecruitmentCandidate::STATUS_UPLOADED,
            action: 'Resume Uploaded & Notifications Dispatched',
            remarks: $candidate->notes ?: 'Resume uploaded for department screening.',
            metadata: [
                'notified_emails' => $recipients,
                'mail_delivery' => $delivery['status'],
                'mailer' => $delivery['mailer'],
            ],
        );

        return $delivery;
    }

    /**
     * Step 2: Notify HR with department screening decision and proposed interview slots (if shortlisted).
     *
     * @return array{status: string, mailer: string, sent: int, failed: int, warning: ?string}
     */
    public function notifyDepartmentScreeningDecision(
        RecruitmentCandidate $candidate,
        string $decision,
        ?RecruitmentInterview $interview = null,
        ?User $actor = null
    ): array {
        $candidate->loadMissing(['company', 'department', 'uploader', 'screener']);
        $recipients = $this->mergeUniqueEmails([$this->resolveHrRecipients($candidate)]);

        if ($decision === 'rejected') {
            $subject = "[Recruitment Closed] Resume Rejected at Screening: {$candidate->candidate_name}";
            $headline = 'Candidate Rejected During Resume Screening';
            $message = "The department screening decision for {$candidate->candidate_name} ({$candidate->position_applied}) is Rejected. The recruitment process for this candidate has been closed.";
            $details = [
                'Screened By' => $candidate->screener?->name ?? $actor?->name,
                'Screening Remarks' => $candidate->screening_remarks,
            ];
            $stage = RecruitmentCandidate::STATUS_REJECTED_SCREENING;
            $action = 'Department Screening: Rejected (Process Closed)';
        } else {
            $slotsSummary = $this->formatSlotsSummary($interview?->time_slots ?? []);
            $subject = "[Recruitment Shortlisted] Interview Slots Proposed: {$candidate->candidate_name}";
            $headline = 'Candidate Shortlisted for Department Interview';
            $message = "{$candidate->candidate_name} has been shortlisted by {$candidate->department?->name}. Proposed interview date and available time slots are ready for HR coordination.";
            $details = [
                'Screened By' => $candidate->screener?->name ?? $actor?->name,
                'Proposed Interview Date' => $interview?->proposed_date?->format('d M Y'),
                'Available Time Slots' => $slotsSummary,
                'Screening Remarks' => $candidate->screening_remarks,
            ];
            $stage = RecruitmentCandidate::STATUS_SHORTLISTED_DEPT;
            $action = 'Department Screening: Shortlisted with Proposed Slots';
        }

        $delivery = $this->dispatchEmails($recipients, $candidate, $subject, $headline, $message, $details);

        $this->recordLog(
            candidate: $candidate,
            actor: $actor,
            stage: $stage,
            action: $action,
            remarks: $candidate->screening_remarks,
            metadata: [
                'decision' => $decision,
                'proposed_date' => $interview?->proposed_date?->toDateString(),
                'time_slots' => $interview?->time_slots ?? [],
                'notified_emails' => $recipients,
                'mail_delivery' => $delivery['status'],
                'mailer' => $delivery['mailer'],
            ],
        );

        return $delivery;
    }

    /**
     * Step 3: Notify Admin (if forwarded) or HR (if rejected) after department interview feedback.
     *
     * @return array{status: string, mailer: string, sent: int, failed: int, warning: ?string}
     */
    public function notifyDepartmentInterviewCompleted(
        RecruitmentCandidate $candidate,
        RecruitmentInterview $interview,
        bool $forwardToAdmin,
        ?User $actor = null
    ): array {
        $candidate->loadMissing(['company', 'department', 'uploader']);

        if ($forwardToAdmin) {
            $recipients = $this->mergeUniqueEmails([
                $this->resolveCompanyAdmins($candidate),
                $this->resolveHrRecipients($candidate),
            ]);
            $subject = "[Admin Round Required] Candidate Forwarded: {$candidate->candidate_name}";
            $headline = 'Candidate Forwarded to Admin Interview Round';
            $message = "{$candidate->candidate_name} completed the {$candidate->department?->name} interview (Overall Rating: {$interview->overall_rating}/5) and has been forwarded for the Admin Interview Round.";
            $stage = RecruitmentCandidate::STATUS_FORWARDED_ADMIN;
            $action = 'Department Interview Completed: Forwarded to Admin Round';
        } else {
            $recipients = $this->mergeUniqueEmails([$this->resolveHrRecipients($candidate)]);
            $subject = "[Recruitment Closed] Rejected After Dept Interview: {$candidate->candidate_name}";
            $headline = 'Candidate Not Forwarded After Department Interview';
            $message = "{$candidate->candidate_name} was not recommended for the Admin Round after the {$candidate->department?->name} interview (Overall Rating: {$interview->overall_rating}/5). The recruitment process has been closed.";
            $stage = RecruitmentCandidate::STATUS_REJECTED_DEPT;
            $action = 'Department Interview Completed: Not Forwarded (Process Closed)';
        }

        $details = [
            'Interviewer' => $actor?->name,
            'Interview Date' => $interview->proposed_date?->format('d M Y'),
            'Time Slot' => $interview->selected_slot,
            'Overall Rating' => "{$interview->overall_rating} / 5 (Avg: {$interview->average_score}/5)",
            'Feedback Summary' => $interview->feedback_summary,
        ];

        $delivery = $this->dispatchEmails($recipients, $candidate, $subject, $headline, $message, $details);

        $this->recordLog(
            candidate: $candidate,
            actor: $actor,
            stage: $stage,
            action: $action,
            remarks: $interview->feedback_summary,
            metadata: [
                'overall_rating' => $interview->overall_rating,
                'average_score' => $interview->average_score,
                'forward_to_admin' => $forwardToAdmin,
                'notified_emails' => $recipients,
                'mail_delivery' => $delivery['status'],
                'mailer' => $delivery['mailer'],
            ],
        );

        return $delivery;
    }

    /**
     * Step 4: Log and notify HR/Admin when Admin schedules interview date & time slots.
     *
     * @return array{status: string, mailer: string, sent: int, failed: int, warning: ?string}
     */
    public function notifyAdminInterviewScheduled(
        RecruitmentCandidate $candidate,
        RecruitmentInterview $interview,
        ?User $actor = null
    ): array {
        $candidate->loadMissing(['company', 'department', 'uploader']);
        $recipients = $this->mergeUniqueEmails([$this->resolveHrRecipients($candidate)]);
        $slotsSummary = $this->formatSlotsSummary($interview->time_slots ?? []);

        $subject = "[Admin Round Scheduled] Interview Slots Set: {$candidate->candidate_name}";
        $headline = 'Admin Interview Round Scheduled';
        $message = "Admin ({$actor?->name}) has proposed the Admin Interview date and available time slots for {$candidate->candidate_name}.";

        $details = [
            'Admin Interviewer' => $actor?->name,
            'Interview Date' => $interview->proposed_date?->format('d M Y'),
            'Available Time Slots' => $slotsSummary,
        ];

        $delivery = $this->dispatchEmails($recipients, $candidate, $subject, $headline, $message, $details);

        $this->recordLog(
            candidate: $candidate,
            actor: $actor,
            stage: RecruitmentCandidate::STATUS_ADMIN_SCHEDULED,
            action: 'Admin Interview Date & Slots Scheduled',
            remarks: "Date: {$interview->proposed_date?->format('d M Y')} | Slots: {$slotsSummary}",
            metadata: [
                'proposed_date' => $interview->proposed_date?->toDateString(),
                'time_slots' => $interview->time_slots ?? [],
                'notified_emails' => $recipients,
                'mail_delivery' => $delivery['status'],
                'mailer' => $delivery['mailer'],
            ],
        );

        return $delivery;
    }

    /**
     * Step 5: Automatically notify HR with Admin's final selection decision.
     *
     * @return array{status: string, mailer: string, sent: int, failed: int, warning: ?string}
     */
    public function notifyAdminFinalDecision(
        RecruitmentCandidate $candidate,
        RecruitmentInterview $interview,
        string $decision,
        ?User $actor = null
    ): array {
        $candidate->loadMissing(['company', 'department', 'uploader']);
        $recipients = $this->mergeUniqueEmails([$this->resolveHrRecipients($candidate)]);

        if ($decision === 'selected') {
            $subject = "[Selected for Onboarding] Final Admin Approval: {$candidate->candidate_name}";
            $headline = 'Candidate Selected by Admin — Ready for Onboarding';
            $message = "{$candidate->candidate_name} has been SELECTED by Admin ({$actor?->name}) for {$candidate->position_applied}. HR can now proceed with the Employee Onboarding Process.";
            $stage = RecruitmentCandidate::STATUS_SELECTED;
            $action = 'Final Decision: Selected by Admin (Eligible for Onboarding)';
        } else {
            $subject = "[Recruitment Closed] Final Decision Rejected: {$candidate->candidate_name}";
            $headline = 'Candidate Rejected in Final Admin Round';
            $message = "{$candidate->candidate_name} was REJECTED in the final Admin interview round by {$actor?->name}. The recruitment process has been closed.";
            $stage = RecruitmentCandidate::STATUS_REJECTED_FINAL;
            $action = 'Final Decision: Rejected by Admin (Process Closed)';
        }

        $details = [
            'Decision By' => $actor?->name,
            'Overall Rating' => "{$interview->overall_rating} / 5 (Avg: {$interview->average_score}/5)",
            'Admin Feedback' => $interview->feedback_summary,
            'Final Remarks' => $candidate->final_remarks,
        ];

        $delivery = $this->dispatchEmails($recipients, $candidate, $subject, $headline, $message, $details);

        $this->recordLog(
            candidate: $candidate,
            actor: $actor,
            stage: $stage,
            action: $action,
            remarks: $candidate->final_remarks ?: $interview->feedback_summary,
            metadata: [
                'final_decision' => $decision,
                'overall_rating' => $interview->overall_rating,
                'notified_emails' => $recipients,
                'mail_delivery' => $delivery['status'],
                'mailer' => $delivery['mailer'],
            ],
        );

        return $delivery;
    }

    /**
     * Record onboarding initiation audit entry.
     */
    public function logOnboardingInitiated(RecruitmentCandidate $candidate, ?User $actor = null): void
    {
        $this->recordLog(
            candidate: $candidate,
            actor: $actor,
            stage: 'onboarding_initiated',
            action: 'Proceeded to Employee Onboarding Module',
            remarks: "Onboarding Candidate #{$candidate->onboarding_candidate_id} created from selected recruitment record.",
            metadata: ['onboarding_candidate_id' => $candidate->onboarding_candidate_id],
        );
    }

    /**
     * @return Collection<int, string>
     */
    private function resolveCompanyAdmins(RecruitmentCandidate $candidate): Collection
    {
        $tenantId = $candidate->tenant_id ?: $candidate->company?->tenant_id;

        return User::withoutGlobalScopes()
            ->excludeSuperAdmins()
            ->where('is_active', true)
            ->when($tenantId, fn ($q) => $q->where('tenant_id', $tenantId))
            ->when(! $tenantId, fn ($q) => $q->where('company_id', $candidate->company_id))
            ->where(function ($q): void {
                $q->where('is_tenant_admin', true)
                    ->orWhereIn('role', ['company_admin', 'admin'])
                    ->orWhereHas('roles', fn ($r) => $r->where('name', PermissionCatalog::TENANT_ADMIN_ROLE));
            })
            ->pluck('email');
    }

    /**
     * @return Collection<int, string>
     */
    private function resolveDepartmentRepresentatives(RecruitmentCandidate $candidate): Collection
    {
        $emails = collect();

        if ($candidate->departmentReviewer?->email) {
            $emails->push($candidate->departmentReviewer->email);
        }

        if ($candidate->department?->recruitmentRepresentative?->email) {
            $emails->push($candidate->department->recruitmentRepresentative->email);
        }

        return $emails;
    }

    /**
     * @return Collection<int, string>
     */
    private function resolveHrRecipients(RecruitmentCandidate $candidate): Collection
    {
        $tenantId = $candidate->tenant_id ?: $candidate->company?->tenant_id;

        $emails = User::withoutGlobalScopes()
            ->excludeSuperAdmins()
            ->where('is_active', true)
            ->when($tenantId, fn ($q) => $q->where('tenant_id', $tenantId))
            ->when(! $tenantId, fn ($q) => $q->where('company_id', $candidate->company_id))
            ->where(function ($q): void {
                $q->where('role', 'hr_manager')
                    ->orWhereHas('roles', fn ($r) => $r->where('name', PermissionCatalog::HR_MANAGER_ROLE));
            })
            ->pluck('email');

        if ($candidate->uploader?->email) {
            $emails->push($candidate->uploader->email);
        }

        return $emails;
    }

    /**
     * @param  array<int, Collection<int, string>>  $groups
     * @return list<string>
     */
    private function mergeUniqueEmails(array $groups): array
    {
        $seen = [];
        $result = [];

        foreach ($groups as $group) {
            foreach ($group as $rawEmail) {
                $email = trim((string) $rawEmail);
                $key = strtolower($email);
                if ($email === '' || ! filter_var($email, FILTER_VALIDATE_EMAIL) || isset($seen[$key])) {
                    continue;
                }
                $seen[$key] = true;
                $result[] = $email;
            }
        }

        return $result;
    }

    /**
     * @param  list<string>  $recipients
     * @param  array<string, mixed>  $details
     * @return array{status: string, mailer: string, sent: int, failed: int, warning: ?string}
     */
    private function dispatchEmails(
        array $recipients,
        RecruitmentCandidate $candidate,
        string $subject,
        string $headline,
        string $summaryMessage,
        array $details = [],
    ): array {
        $tenantId = $this->tenantMailer->resolveTenantId($candidate);

        if (! $tenantId) {
            return [
                'status' => 'missing_tenant',
                'mailer' => 'tenant_smtp',
                'sent' => 0,
                'failed' => count($recipients),
                'warning' => 'Email delivery skipped because the candidate tenant could not be resolved.',
            ];
        }

        $actionUrl = route('recruitment.show', $candidate);

        return $this->tenantMailer->sendBatchForTenant(
            tenantId: $tenantId,
            recipients: $recipients,
            mailableFactory: fn () => new RecruitmentStageNotificationMail(
                candidate: $candidate,
                emailSubject: $subject,
                headline: $headline,
                summaryMessage: $summaryMessage,
                details: $details,
                actionUrl: $actionUrl,
            ),
            mailType: 'recruitment_stage',
            companyId: (int) $candidate->company_id,
            candidateId: null,
            subjectHint: $subject,
        );
    }

    /**
     * @param  array<int, mixed>  $slots
     */
    private function formatSlotsSummary(array $slots): string
    {
        $formatted = [];
        foreach ($slots as $slot) {
            if (is_string($slot) && trim($slot) !== '') {
                $formatted[] = trim($slot);
            } elseif (is_array($slot) && ! empty($slot['start']) && ! empty($slot['end'])) {
                $formatted[] = "{$slot['start']} - {$slot['end']}";
            }
        }

        return $formatted !== [] ? implode(', ', $formatted) : 'To be confirmed';
    }

    /**
     * @param  array<string, mixed>  $metadata
     */
    private function recordLog(
        RecruitmentCandidate $candidate,
        ?User $actor,
        string $stage,
        string $action,
        ?string $remarks = null,
        array $metadata = [],
    ): void {
        RecruitmentActivityLog::create([
            'company_id' => $candidate->company_id,
            'recruitment_candidate_id' => $candidate->id,
            'actor_id' => $actor?->id,
            'stage' => $stage,
            'action' => $action,
            'remarks' => $remarks,
            'metadata' => $metadata,
        ]);
    }
}
