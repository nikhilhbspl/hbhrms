<?php

namespace App\Policies;

use App\Models\User;

class UserPolicy
{
    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $actor): bool
    {
        return $actor->can('users.view');
    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(User $actor, User $target): bool
    {
        if (! $actor->can('users.view')) {
            return false;
        }

        if ($actor->isSuperAdmin()) {
            return true;
        }

        if ($target->isSuperAdminAccount()) {
            return false;
        }

        return $actor->canAccessCompanyInContext((int) $target->company_id);
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $actor): bool
    {
        return $actor->can('users.create');
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $actor, User $target): bool
    {
        if (! $actor->can('users.edit')) {
            return false;
        }

        if ($actor->isSuperAdmin()) {
            return true;
        }

        if ($target->isSuperAdminAccount()) {
            return false;
        }

        return $actor->canAccessCompanyInContext((int) $target->company_id);
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $actor, User $target): bool
    {
        if (! $actor->can('users.delete')) {
            return false;
        }

        // Prevent self-deletion
        if ($actor->id === $target->id) {
            return false;
        }

        if ($actor->isSuperAdmin()) {
            return true;
        }

        if ($target->isSuperAdminAccount()) {
            return false;
        }

        return $actor->canAccessCompanyInContext((int) $target->company_id);
    }

    /**
     * Determine whether the user can toggle activation status of target user.
     */
    public function toggleStatus(User $actor, User $target): bool
    {
        if (! $actor->can('users.edit')) {
            return false;
        }

        // Prevent deactivating own account
        if ($actor->id === $target->id) {
            return false;
        }

        if ($actor->isSuperAdmin()) {
            return true;
        }

        if ($target->isSuperAdminAccount()) {
            return false;
        }

        return $actor->canAccessCompanyInContext((int) $target->company_id);
    }

    /**
     * Determine whether the user can reset the password of target user.
     */
    public function resetPassword(User $actor, User $target): bool
    {
        if (! $actor->can('users.edit')) {
            return false;
        }

        if ($actor->isSuperAdmin()) {
            return true;
        }

        if ($target->isSuperAdminAccount()) {
            return false;
        }

        return $actor->canAccessCompanyInContext((int) $target->company_id);
    }
}
