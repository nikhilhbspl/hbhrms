<?php

namespace App\Policies;

use App\Models\Employee;
use App\Models\User;

class EmployeePolicy
{
    /**
     * Determine whether the user can view any employees.
     */
    public function viewAny(User $actor): bool
    {
        return $actor->can('employees.view');
    }

    /**
     * Determine whether the user can view the employee.
     */
    public function view(User $actor, Employee $employee): bool
    {
        if (! $actor->can('employees.view')) {
            return false;
        }

        if ($actor->isSuperAdmin()) {
            return true;
        }

        return $actor->canAccessCompanyInContext((int) $employee->company_id);
    }

    /**
     * Determine whether the user can create employees.
     */
    public function create(User $actor): bool
    {
        return $actor->can('employees.create');
    }

    /**
     * Determine whether the user can update the employee.
     */
    public function update(User $actor, Employee $employee): bool
    {
        if (! $actor->can('employees.edit')) {
            return false;
        }

        if ($actor->isSuperAdmin()) {
            return true;
        }

        return $actor->canAccessCompanyInContext((int) $employee->company_id);
    }

    /**
     * Determine whether the user can delete the employee.
     */
    public function delete(User $actor, Employee $employee): bool
    {
        if (! $actor->can('employees.delete')) {
            return false;
        }

        if ($actor->isSuperAdmin()) {
            return true;
        }

        return $actor->canAccessCompanyInContext((int) $employee->company_id);
    }

    /**
     * Determine whether the user can export employees.
     */
    public function export(User $actor): bool
    {
        return $actor->can('employees.view');
    }
}
