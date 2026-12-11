<?php

namespace App\Policies;

use App\Models\Department;
use App\Models\User;

class DepartmentPolicy
{
    /**
     * Determine whether the user can view any departments.
     */
    public function viewAny(User $actor): bool
    {
        return $actor->can('departments.view');
    }

    /**
     * Determine whether the user can view the department.
     */
    public function view(User $actor, Department $target): bool
    {
        if (! $actor->can('departments.view')) {
            return false;
        }

        if ($actor->isSuperAdmin()) {
            return true;
        }

        return $actor->canAccessCompanyInContext((int) $target->company_id);
    }

    /**
     * Determine whether the user can create departments.
     */
    public function create(User $actor): bool
    {
        return $actor->can('departments.create');
    }

    /**
     * Determine whether the user can update the department.
     */
    public function update(User $actor, Department $target): bool
    {
        if (! $actor->can('departments.edit')) {
            return false;
        }

        if ($actor->isSuperAdmin()) {
            return true;
        }

        return $actor->canAccessCompanyInContext((int) $target->company_id);
    }

    /**
     * Determine whether the user can delete the department.
     */
    public function delete(User $actor, Department $target): bool
    {
        if (! $actor->can('departments.delete')) {
            return false;
        }

        if ($actor->isSuperAdmin()) {
            return true;
        }

        // Cannot delete if assigned to users, employees, or candidates
        if ($target->users()->count() > 0 || $target->employees()->count() > 0 || $target->candidates()->count() > 0) {
            return false;
        }

        return $actor->canAccessCompanyInContext((int) $target->company_id);
    }

    /**
     * Determine whether the user can toggle status of the department.
     */
    public function toggleStatus(User $actor, Department $target): bool
    {
        if (! $actor->can('departments.edit')) {
            return false;
        }

        if ($actor->isSuperAdmin()) {
            return true;
        }

        return $actor->canAccessCompanyInContext((int) $target->company_id);
    }
}
