<?php

namespace App\Policies;

use App\Models\Candidate;
use App\Models\User;

class CandidatePolicy
{
    /**
     * Determine whether the user can view any onboarding candidates.
     */
    public function viewAny(User $actor): bool
    {
        return $actor->can('onboarding.view');
    }

    /**
     * Determine whether the user can view the candidate.
     */
    public function view(User $actor, Candidate $candidate): bool
    {
        if (! $actor->can('onboarding.view')) {
            return false;
        }

        if ($actor->isSuperAdmin()) {
            return true;
        }

        return $actor->canAccessCompanyInContext((int) $candidate->company_id);
    }

    /**
     * Determine whether the user can create onboarding candidates.
     */
    public function create(User $actor): bool
    {
        return $actor->can('onboarding.create');
    }

    /**
     * Determine whether the user can update the candidate.
     */
    public function update(User $actor, Candidate $candidate): bool
    {
        if (! $actor->can('onboarding.edit')) {
            return false;
        }

        if ($actor->isSuperAdmin()) {
            return true;
        }

        return $actor->canAccessCompanyInContext((int) $candidate->company_id);
    }

    /**
     * Determine whether the user can delete the candidate onboarding record.
     *
     * Rules enforced:
     * 1. Approved onboarding records must NEVER be deletable, even by Company Admin.
     * 2. Only users with the 'Delete Onboarding' / 'onboarding.delete' permission can delete records.
     * 3. Must satisfy tenant/company isolation rules.
     */
    public function delete(User $actor, Candidate $candidate): bool
    {
        // Restriction: Approved onboarding records must NEVER be deletable under any circumstances
        if ($candidate->onboarding_status === 'approved') {
            return false;
        }

        // Permission: Must have 'onboarding.delete' or 'Delete Onboarding' permission
        if (! $actor->can('onboarding.delete') && ! $actor->can('Delete Onboarding')) {
            return false;
        }

        if ($actor->isSuperAdmin()) {
            return true;
        }

        return $actor->canAccessCompanyInContext((int) $candidate->company_id);
    }
}
