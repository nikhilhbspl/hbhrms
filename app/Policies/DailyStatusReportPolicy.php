<?php

namespace App\Policies;

use App\Models\DailyStatusReport;
use App\Models\Employee;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Auth\Access\Response;

class DailyStatusReportPolicy
{
    use HandlesAuthorization;

    /**
     * Determine whether the user can view any DSR reports.
     */
    public function viewAny(User $user): bool
    {
        return $user->isSuperAdmin()
            || $user->isCompanyAdmin()
            || $user->isHrManager()
            || $user->hasPermissionTo('dsr.view')
            || $user->hasPermissionTo('dsr.team.view')
            || $user->hasPermissionTo('dsr.admin.view');
    }

    /**
     * Determine whether the user can view the specific DSR report.
     */
    public function view(User $user, DailyStatusReport $report): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }

        if (! $user->canAccessCompanyInContext((int) $report->company_id)) {
            return false;
        }

        // 1. Owner employee can view their own report (both Draft and Submitted)
        if ($user->employee && $user->employee->id === $report->employee_id) {
            return true;
        }

        // 2. Draft reports cannot be viewed by manager or admin until submitted
        if ($report->isDraft()) {
            return false;
        }

        // 3. Assigned Reporting Manager can view submitted report of direct reports
        if ($report->reporting_manager_id === $user->id || $report->employee?->reporting_manager_id === $user->id) {
            return true;
        }

        // 4. Authorized HR / Admin users can monitor submitted reports
        if ($user->isCompanyAdmin() || $user->isHrManager() || $user->hasPermissionTo('dsr.admin.view')) {
            return true;
        }

        return false;
    }

    /**
     * Determine whether the user can create a DSR report.
     */
    public function create(User $user): Response
    {
        if (! $user->employee) {
            return Response::deny('Only active employees with an employee profile can create daily status reports.');
        }

        return Response::allow();
    }

    /**
     * Determine whether the user can update the DSR report.
     * STRICT RULE: Submitted reports become permanently read-only.
     */
    public function update(User $user, DailyStatusReport $report): Response
    {
        if ($report->isSubmitted()) {
            return Response::deny('Submitted DSR reports are permanently locked and cannot be edited.');
        }

        if (! $user->employee || $user->employee->id !== $report->employee_id) {
            return Response::deny('You are only authorized to edit your own draft DSR reports.');
        }

        return Response::allow();
    }

    /**
     * Determine whether the user can delete the DSR report.
     * STRICT RULE: Submitted reports can NEVER be deleted.
     */
    public function delete(User $user, DailyStatusReport $report): Response
    {
        if ($report->isSubmitted()) {
            return Response::deny('Submitted DSR reports are permanently locked and cannot be deleted.');
        }

        if (! $user->employee || $user->employee->id !== $report->employee_id) {
            return Response::deny('You are only authorized to delete your own draft DSR reports.');
        }

        return Response::allow();
    }

    /**
     * Determine whether the user can view the reporting manager dashboard.
     */
    public function viewTeam(User $user): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }

        if ($user->hasPermissionTo('dsr.team.view')) {
            return true;
        }

        return Employee::where('reporting_manager_id', $user->id)->exists();
    }

    /**
     * Determine whether the user can view the HR/Admin monitor dashboard.
     */
    public function viewAdmin(User $user): bool
    {
        return $user->isSuperAdmin()
            || $user->isCompanyAdmin()
            || $user->isHrManager()
            || $user->hasPermissionTo('dsr.admin.view');
    }

    /**
     * Determine whether the user can export DSR reports.
     */
    public function export(User $user): bool
    {
        return $user->isSuperAdmin()
            || $user->isCompanyAdmin()
            || $user->isHrManager()
            || $user->hasPermissionTo('dsr.export')
            || $user->hasPermissionTo('dsr.admin.view');
    }
}
