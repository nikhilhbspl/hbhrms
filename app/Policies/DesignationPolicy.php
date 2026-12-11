<?php

namespace App\Policies;

use App\Models\Designation;
use App\Models\User;

class DesignationPolicy
{
    /**
     * Determine whether the user can view any designations.
     */
    public function viewAny(User $actor): bool
    {
        return $actor->can('roles.view') || $actor->can('departments.view') || $actor->can('employees.view');
    }

    /**
     * Determine whether the user can view the designation.
     */
    public function view(User $actor, Designation $designation): bool
    {
        if ($actor->isSuperAdmin()) {
            return true;
        }

        return $actor->canAccessCompanyInContext((int) $designation->company_id);
    }

    /**
     * Determine whether the user can create designations.
     */
    public function create(User $actor): bool
    {
        return $actor->can('roles.create') || $actor->can('departments.create');
    }

    /**
     * Determine whether the user can update the designation.
     */
    public function update(User $actor, Designation $designation): bool
    {
        if (! ($actor->can('roles.edit') || $actor->can('departments.edit'))) {
            return false;
        }

        if ($actor->isSuperAdmin()) {
            return true;
        }

        return $actor->canAccessCompanyInContext((int) $designation->company_id);
    }

    /**
     * Determine whether the user can delete the designation.
     */
    public function delete(User $actor, Designation $designation): bool
    {
        if (! ($actor->can('roles.delete') || $actor->can('departments.delete'))) {
            return false;
        }

        if ($designation->employees()->count() > 0 || $designation->candidates()->count() > 0) {
            return false;
        }

        if ($actor->isSuperAdmin()) {
            return true;
        }

        return $actor->canAccessCompanyInContext((int) $designation->company_id);
    }
}
