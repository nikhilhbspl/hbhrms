<?php

namespace App\Policies;

use App\Models\Employee;
use App\Models\Meeting;
use App\Models\User;
use App\Support\PermissionCatalog;
use Illuminate\Auth\Access\HandlesAuthorization;

class MeetingPolicy
{
    use HandlesAuthorization;

    /**
     * Determine whether the user can view the Meeting Register menu and index.
     */
    public function viewAny(User $user): bool
    {
        if ($user->isSuperAdmin() || $user->isTenantAdmin() || $this->hasSafePermission($user, 'meetings.view_all')) {
            return true;
        }

        if (
            $this->hasSafeDirectPermission($user, 'meetings.view')
            || $this->hasSafeDirectPermission($user, 'meetings.create')
            || $this->hasSafeDirectPermission($user, 'meetings.view_all')
        ) {
            return true;
        }

        if ($this->hasNonEmployeeRolePermission($user, ['meetings.view', 'meetings.create', 'meetings.view_all'])) {
            return true;
        }

        if ($this->managesSalesTeam($user)) {
            return true;
        }

        return $user->isInSalesDepartment()
            && ($this->hasSafePermission($user, 'meetings.view') || $this->hasSafePermission($user, 'meetings.create'));
    }

    /**
     * Determine whether the user can view all meeting records across employees and departments.
     */
    public function viewAll(User $user): bool
    {
        return $user->isSuperAdmin()
            || $user->isTenantAdmin()
            || $this->hasSafePermission($user, 'meetings.view_all');
    }

    /**
     * Determine whether the user can view direct reports' meeting records.
     */
    public function viewTeam(User $user): bool
    {
        if ($this->viewAll($user)) {
            return true;
        }

        return $this->managesSalesTeam($user) || (
            $this->hasAnyMeetingPermission($user)
            && Employee::query()->where('reporting_manager_id', $user->id)->exists()
        );
    }

    /**
     * Determine whether the user can register a new meeting.
     */
    public function create(User $user): bool
    {
        $employee = $user->resolvedEmployee();
        if (! $employee) {
            return false;
        }

        if ($user->isSuperAdmin() || $user->isTenantAdmin()) {
            return true;
        }

        if ($this->hasSafeDirectPermission($user, 'meetings.create')) {
            return true;
        }

        if ($this->hasNonEmployeeRolePermission($user, ['meetings.create'])) {
            return true;
        }

        return $user->isInSalesDepartment() && $this->hasSafePermission($user, 'meetings.create');
    }

    /**
     * Determine whether the user can view a specific meeting record (and its selfie).
     */
    public function view(User $user, Meeting $meeting): bool
    {
        if (! $user->isSuperAdmin() && ! $user->canAccessCompanyInContext((int) $meeting->company_id)) {
            return false;
        }

        if ($this->viewAll($user)) {
            return true;
        }

        $employee = $user->resolvedEmployee();
        if ($employee && (int) $employee->id === (int) $meeting->employee_id && $this->viewAny($user)) {
            return true;
        }

        if (
            (int) $meeting->reporting_manager_id === (int) $user->id
            || (int) $meeting->employee?->reporting_manager_id === (int) $user->id
        ) {
            return true;
        }

        return false;
    }

    private function managesSalesTeam(User $user): bool
    {
        return Employee::query()
            ->where('reporting_manager_id', $user->id)
            ->where(function ($query): void {
                $query->whereHas('department', function ($deptQuery): void {
                    $deptQuery->whereRaw('LOWER(name) like ?', ['%sale%'])
                        ->orWhereRaw("LOWER(COALESCE(code, '')) like ?", ['%sale%'])
                        ->orWhereRaw("LOWER(COALESCE(code, '')) = ?", ['sls']);
                })->orWhereHas('meetings');
            })
            ->exists();
    }

    private function hasAnyMeetingPermission(User $user): bool
    {
        return $this->hasSafePermission($user, 'meetings.view')
            || $this->hasSafePermission($user, 'meetings.create')
            || $this->hasSafePermission($user, 'meetings.view_all');
    }

    private function hasSafePermission(User $user, string $permission): bool
    {
        try {
            return $user->hasPermissionTo($permission);
        } catch (\Throwable) {
            return false;
        }
    }

    private function hasSafeDirectPermission(User $user, string $permission): bool
    {
        try {
            return $user->hasDirectPermission($permission);
        } catch (\Throwable) {
            return false;
        }
    }

    /**
     * Determine whether any assigned non-Employee role explicitly carries one of the given permissions.
     *
     * @param  array<int, string>  $permissions
     */
    private function hasNonEmployeeRolePermission(User $user, array $permissions): bool
    {
        try {
            $roles = $user->roles()
                ->where('name', '!=', PermissionCatalog::EMPLOYEE_ROLE)
                ->with('permissions')
                ->get();

            foreach ($roles as $role) {
                foreach ($permissions as $permission) {
                    if ($role->permissions->contains('name', $permission)) {
                        return true;
                    }
                }
            }
        } catch (\Throwable) {
            return false;
        }

        return false;
    }
}
