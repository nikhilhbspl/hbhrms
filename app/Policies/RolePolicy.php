<?php

namespace App\Policies;

use App\Models\Role;
use App\Models\User;

class RolePolicy
{
    /**
     * Determine whether the user can view any roles.
     */
    public function viewAny(User $actor): bool
    {
        return $actor->can('roles.view');
    }

    /**
     * Determine whether the user can view the role.
     */
    public function view(User $actor, Role $target): bool
    {
        if (! $actor->can('roles.view')) {
            return false;
        }

        if ($actor->isSuperAdmin()) {
            return true;
        }

        // Tenant admins cannot view global super admin roles
        if ($target->isGlobalSuperAdminRole()) {
            return false;
        }

        return true;
    }

    /**
     * Determine whether the user can create roles.
     */
    public function create(User $actor): bool
    {
        return $actor->can('roles.create');
    }

    /**
     * Determine whether the user can update the role.
     */
    public function update(User $actor, Role $target): bool
    {
        if (! $actor->can('roles.edit')) {
            return false;
        }

        if ($target->isGlobalSuperAdminRole()) {
            return $actor->isSuperAdmin();
        }

        return true;
    }

    /**
     * Determine whether the user can delete the role.
     */
    public function delete(User $actor, Role $target): bool
    {
        if (! $actor->can('roles.delete')) {
            return false;
        }

        // Cannot delete system roles or global super admin role
        if ($target->is_system || $target->isGlobalSuperAdminRole()) {
            return false;
        }

        // Cannot delete role if assigned to users
        if ($target->users()->count() > 0) {
            return false;
        }

        return true;
    }

    /**
     * Determine whether the user can view Permission Management.
     */
    public function viewPermissions(User $actor): bool
    {
        return $actor->can('permissions.view');
    }

    /**
     * Determine whether the user can manage permissions of the role.
     */
    public function managePermissions(User $actor, Role $target): bool
    {
        if (! $actor->can('permissions.edit')) {
            return false;
        }

        if ($target->isGlobalSuperAdminRole()) {
            return $actor->isSuperAdmin();
        }

        return true;
    }
}
