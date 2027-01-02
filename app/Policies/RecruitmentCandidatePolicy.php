<?php

namespace App\Policies;

use App\Models\Department;
use App\Models\RecruitmentCandidate;
use App\Models\User;

class RecruitmentCandidatePolicy
{
    /**
     * Determine whether the user can view the Recruitment workspace.
     */
    public function viewAny(User $user): bool
    {
        if ($user->isSuperAdmin()
            || $user->isTenantAdmin()
            || $user->can('recruitment.upload')
            || $user->can('recruitment.admin_review')
            || $user->can('recruitment.candidate.edit')
            || $user->can('recruitment.candidate.delete')) {
            return true;
        }

        if (! $user->can('recruitment.view')) {
            return false;
        }

        if ($this->resolveUserDepartmentId($user) !== null) {
            return true;
        }

        if (Department::query()->where('recruitment_representative_id', $user->id)->exists()) {
            return true;
        }

        return RecruitmentCandidate::query()->where('department_reviewer_id', $user->id)->exists();
    }

    /**
     * Determine whether the user can view a specific recruitment candidate.
     */
    public function view(User $user, RecruitmentCandidate $candidate): bool
    {
        if (! $this->canAccessTenantCompany($user, $candidate)) {
            return false;
        }

        if ($user->isSuperAdmin()
            || $user->isTenantAdmin()
            || $user->can('recruitment.upload')
            || $user->can('recruitment.admin_review')
            || $user->can('recruitment.candidate.edit')
            || $user->can('recruitment.candidate.delete')) {
            return $user->isSuperAdmin()
                || $user->can('recruitment.view')
                || $user->can('recruitment.upload')
                || $user->can('recruitment.admin_review')
                || $user->can('recruitment.candidate.edit')
                || $user->can('recruitment.candidate.delete');
        }

        if (! $user->can('recruitment.view')) {
            return false;
        }

        return $this->matchesDepartmentOrReviewer($user, $candidate);
    }

    /**
     * Determine whether the user can upload a resume (Step 1).
     */
    public function upload(User $user): bool
    {
        return $user->isSuperAdmin() || $user->can('recruitment.upload');
    }

    /**
     * Determine whether the user can perform department screening & interview feedback (Steps 2 & 3).
     */
    public function screen(User $user, RecruitmentCandidate $candidate): bool
    {
        if (! $this->canAccessTenantCompany($user, $candidate)) {
            return false;
        }

        if ($user->isSuperAdmin() || $user->isTenantAdmin()) {
            return true;
        }

        if (! $user->can('recruitment.screen')) {
            return false;
        }

        return $this->matchesDepartmentOrReviewer($user, $candidate);
    }

    /**
     * Determine whether the user can run the Admin Interview Round & Final Decision (Steps 4 & 5).
     */
    public function adminReview(User $user, RecruitmentCandidate $candidate): bool
    {
        if (! $this->canAccessTenantCompany($user, $candidate)) {
            return false;
        }

        return $user->isSuperAdmin() || $user->isTenantAdmin() || $user->can('recruitment.admin_review');
    }

    /**
     * Determine whether HR/Admin can promote a Selected candidate into Employee Onboarding (Step 6).
     */
    public function proceedToOnboarding(User $user, RecruitmentCandidate $candidate): bool
    {
        if (! $this->canAccessTenantCompany($user, $candidate)) {
            return false;
        }

        if (! $candidate->isEligibleForOnboarding()) {
            return false;
        }

        return $user->isSuperAdmin() || $user->can('onboarding.create');
    }

    /**
     * Determine whether the user can edit an existing recruitment candidate record.
     */
    public function update(User $user, RecruitmentCandidate $candidate): bool
    {
        if (! $this->canAccessTenantCompany($user, $candidate, strictContext: true)) {
            return false;
        }

        return $user->isSuperAdmin() || $user->can('recruitment.candidate.edit');
    }

    /**
     * Determine whether the user can soft-delete an eligible recruitment candidate record.
     */
    public function delete(User $user, RecruitmentCandidate $candidate): bool
    {
        if (! $this->canAccessTenantCompany($user, $candidate, strictContext: true)) {
            return false;
        }

        if (! ($user->isSuperAdmin() || $user->can('recruitment.candidate.delete'))) {
            return false;
        }

        return $candidate->canBeDeleted();
    }

    /**
     * Determine whether the user can view or restore archived (soft-deleted) recruitment records.
     */
    public function viewArchived(User $user): bool
    {
        return $user->isSuperAdmin() || $user->can('recruitment.candidate.delete');
    }

    public function restore(User $user, RecruitmentCandidate $candidate): bool
    {
        if (! $this->canAccessTenantCompany($user, $candidate, strictContext: true)) {
            return false;
        }

        return $user->isSuperAdmin() || $user->can('recruitment.candidate.delete');
    }

    /**
     * Enforce strict tenant and company context boundaries.
     */
    private function canAccessTenantCompany(User $user, RecruitmentCandidate $candidate, bool $strictContext = false): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }

        $actorTenantId = (int) ($user->tenant_id ?: $user->company?->tenant_id);
        $candidateTenantId = (int) ($candidate->tenant_id ?: $candidate->company?->tenant_id);

        if ($actorTenantId > 0 || $candidateTenantId > 0) {
            if ($actorTenantId <= 0 || $candidateTenantId <= 0 || $actorTenantId !== $candidateTenantId) {
                return false;
            }
        }

        if ($strictContext) {
            return $user->canAccessCompanyInContext((int) $candidate->company_id);
        }

        if ($user->isTenantAdmin() || $user->isHrManager() || $user->canAccessAllTenantCompanies()) {
            return true;
        }

        return $user->canAccessCompanyInContext((int) $candidate->company_id);
    }

    /**
     * Verify the user is assigned to the candidate's department or explicitly set as its reviewer.
     */
    private function matchesDepartmentOrReviewer(User $user, RecruitmentCandidate $candidate): bool
    {
        if ((int) $candidate->department_reviewer_id === (int) $user->id) {
            return true;
        }

        if ((int) ($candidate->department?->recruitment_representative_id ?? 0) === (int) $user->id) {
            return true;
        }

        $userDepartmentId = $this->resolveUserDepartmentId($user);

        return $userDepartmentId !== null && (int) $candidate->department_id === $userDepartmentId;
    }

    private function resolveUserDepartmentId(User $user): ?int
    {
        if ($user->department_id) {
            return (int) $user->department_id;
        }

        $employee = $user->resolvedEmployee();

        return $employee?->department_id ? (int) $employee->department_id : null;
    }
}
