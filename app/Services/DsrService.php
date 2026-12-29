<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\AttendanceHoliday;
use App\Models\AttendanceRecord;
use App\Models\Company;
use App\Models\DailyStatusReport;
use App\Models\DailyStatusReportHistory;
use App\Models\DailyStatusReportTask;
use App\Models\Department;
use App\Models\Employee;
use App\Models\User;
use App\Support\CompanyContext;
use Carbon\Carbon;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class DsrService
{
    public function __construct(
        protected ExcelExportService $excelExportService
    ) {}

    /**
     * Get summary metrics and today's state for the employee DSR dashboard.
     */
    public function getEmployeeDashboardData(Employee $employee): array
    {
        $today = Carbon::today()->toDateString();
        $startOfMonth = Carbon::today()->startOfMonth()->toDateString();
        $endOfMonth = Carbon::today()->endOfMonth()->toDateString();

        // 1. Today's report (if any)
        $todayReport = DailyStatusReport::where('employee_id', $employee->id)
            ->whereDate('report_date', $today)
            ->with('tasks')
            ->first();

        // 2. Check if today is a non-working day or leave
        $holiday = AttendanceHoliday::where('company_id', $employee->company_id)
            ->whereDate('holiday_date', $today)
            ->first();

        $shift = $employee->getShiftForDate($today);
        $isWeeklyOff = $shift && $shift->isWeeklyOff(Carbon::today()->format('l'));

        $attendanceToday = AttendanceRecord::where('employee_id', $employee->id)
            ->whereDate('attendance_date', $today)
            ->first();
        $isOnLeave = $attendanceToday && $attendanceToday->attendance_status === 'on_leave';

        // 3. Month metrics
        $monthReports = DailyStatusReport::where('employee_id', $employee->id)
            ->whereBetween('report_date', [$startOfMonth, $endOfMonth])
            ->with('tasks')
            ->get();

        $submittedMonthReports = $monthReports->where('status', DailyStatusReport::STATUS_SUBMITTED);
        $totalSubmitted = $submittedMonthReports->count();
        $totalDrafts = $monthReports->where('status', DailyStatusReport::STATUS_DRAFT)->count();
        $totalHoursMonth = (float) $submittedMonthReports->sum('total_hours');
        $reportsWithBlockers = $submittedMonthReports->filter(fn (DailyStatusReport $report): bool => filled($report->resolved_blockers))->count();
        $avgHoursDay = $totalSubmitted > 0 ? round($totalHoursMonth / $totalSubmitted, 1) : 0.0;

        $allTasksMonth = $submittedMonthReports->flatMap->tasks;
        $completedTasksCount = $allTasksMonth->where('work_status', DailyStatusReportTask::STATUS_COMPLETED)->count();
        $inProgressTasksCount = $allTasksMonth->where('work_status', DailyStatusReportTask::STATUS_IN_PROGRESS)->count();
        $blockedTasksCount = $allTasksMonth->where('work_status', DailyStatusReportTask::STATUS_BLOCKED)->count();
        $totalTasksCount = $allTasksMonth->count();

        // 4. Recent history (last 5 reports)
        $recentReports = DailyStatusReport::where('employee_id', $employee->id)
            ->with(['tasks'])
            ->orderByDesc('report_date')
            ->limit(5)
            ->get();

        return [
            'today_date' => $today,
            'today_formatted' => Carbon::today()->format('l, d F Y'),
            'todayReport' => $todayReport,
            'today_report' => $todayReport,
            'is_holiday' => (bool) $holiday,
            'holiday_name' => $holiday?->name,
            'is_weekly_off' => $isWeeklyOff,
            'is_on_leave' => $isOnLeave,
            'metrics' => [
                'total_submitted' => $totalSubmitted,
                'total_drafts' => $totalDrafts,
                'total_hours_month' => $totalHoursMonth,
                'avg_hours_day' => $avgHoursDay,
                'reports_with_blockers' => $reportsWithBlockers,
                'total_tasks' => $totalTasksCount,
                'completed_tasks' => $completedTasksCount,
                'in_progress_tasks' => $inProgressTasksCount,
                'blocked_tasks' => $blockedTasksCount,
            ],
            'recent_reports' => $recentReports,
        ];
    }

    /**
     * Get paginated DSR reports for the employee's "My DSR Reports" list.
     */
    public function getEmployeeReportsPaginated(Employee $employee, array $filters = [], int $perPage = 10): LengthAwarePaginator
    {
        $query = DailyStatusReport::where('employee_id', $employee->id)
            ->with(['tasks'])
            ->orderByDesc('report_date');

        if (! empty($filters['date'])) {
            $query->whereDate('report_date', $filters['date']);
        }

        if (! empty($filters['month'])) {
            $query->whereMonth('report_date', (int) $filters['month']);
        }

        if (! empty($filters['year'])) {
            $query->whereYear('report_date', (int) $filters['year']);
        }

        if (! empty($filters['status']) && in_array($filters['status'], [DailyStatusReport::STATUS_DRAFT, DailyStatusReport::STATUS_SUBMITTED], true)) {
            $query->where('status', $filters['status']);
        }

        return $query->paginate($perPage)->withQueryString();
    }

    /**
     * Create or update a DSR report (Draft or Submitted).
     *
     * @throws ValidationException
     */
    public function createOrUpdateReport(Employee $employee, User $user, array $data, bool $submit = false): DailyStatusReport
    {
        $reportDate = Carbon::parse($data['report_date'] ?? Carbon::today()->toDateString())->toDateString();

        return DB::transaction(function () use ($employee, $user, $data, $submit, $reportDate) {
            // Find existing record for this date
            $report = DailyStatusReport::where('company_id', $employee->company_id)
                ->where('employee_id', $employee->id)
                ->whereDate('report_date', $reportDate)
                ->first();

            $isNew = false;

            if ($report) {
                // Strict check: if already submitted, prevent any changes
                if ($report->isSubmitted()) {
                    throw ValidationException::withMessages([
                        'report_date' => ['A daily status report for '.Carbon::parse($reportDate)->format('d-m-Y').' has already been submitted and cannot be modified.'],
                    ]);
                }
            } else {
                $isNew = true;
                $report = new DailyStatusReport;
                $report->company_id = $employee->company_id;
                $report->employee_id = $employee->id;
                $report->report_date = $reportDate;
            }

            // Always snapshot current reporting manager
            $report->reporting_manager_id = $employee->reporting_manager_id;
            $workDescription = trim((string) ($data['overall_summary'] ?? ''));
            $report->overall_summary = $workDescription !== '' ? $workDescription : null;
            $blockersText = trim((string) ($data['blockers'] ?? ''));
            $report->blockers = $blockersText !== '' ? $blockersText : null;
            $nextPlanText = trim((string) ($data['next_day_plan'] ?? ''));
            $report->next_day_plan = $nextPlanText !== '' ? $nextPlanText : null;

            $tasksData = is_array($data['tasks'] ?? null) ? $data['tasks'] : [];
            $hasValidTasks = collect($tasksData)->contains(fn ($t) => trim((string) ($t['task_title'] ?? '')) !== '');

            if ($submit) {
                if ($workDescription === '' && ! $hasValidTasks) {
                    throw ValidationException::withMessages([
                        'overall_summary' => ['Please describe the work completed today before submitting your Daily Report.'],
                    ]);
                }

                $report->status = DailyStatusReport::STATUS_SUBMITTED;
                $report->submitted_at = Carbon::now();
            } else {
                $report->status = DailyStatusReport::STATUS_DRAFT;
            }

            $report->save();

            // Re-sync tasks when task entries exist; simplified reports have zero task rows
            $report->tasks()->delete();

            $sortOrder = 0;
            $taskHoursSum = 0.0;
            if ($hasValidTasks) {
                foreach ($tasksData as $t) {
                    $title = trim((string) ($t['task_title'] ?? ''));
                    if ($title === '') {
                        continue;
                    }

                    $hoursSpent = max(0.0, round((float) ($t['hours_spent'] ?? 0.0), 2));
                    $taskHoursSum += $hoursSpent;

                    $report->tasks()->create([
                        'task_title' => $title,
                        'task_description' => $t['task_description'] ?? null,
                        'project_name' => $t['project_name'] ?? null,
                        'work_status' => in_array($t['work_status'] ?? '', [DailyStatusReportTask::STATUS_COMPLETED, DailyStatusReportTask::STATUS_IN_PROGRESS, DailyStatusReportTask::STATUS_BLOCKED], true) ? $t['work_status'] : DailyStatusReportTask::STATUS_COMPLETED,
                        'start_time' => ! empty($t['start_time']) ? substr(trim((string) $t['start_time']), 0, 10) : null,
                        'end_time' => ! empty($t['end_time']) ? substr(trim((string) $t['end_time']), 0, 10) : null,
                        'hours_spent' => $hoursSpent,
                        'blocker_description' => $t['blocker_description'] ?? null,
                        'sort_order' => $sortOrder++,
                    ]);
                }
            }

            $explicitTotalHours = isset($data['total_hours']) && $data['total_hours'] !== '' && $data['total_hours'] !== null
                ? max(0.0, round((float) $data['total_hours'], 2))
                : null;

            $report->total_hours = $hasValidTasks
                ? round($taskHoursSum > 0 ? $taskHoursSum : ($explicitTotalHours ?? 0.0), 2)
                : round($explicitTotalHours ?? 0.0, 2);
            $report->save();

            // Record audit trail history
            $action = $submit ? 'submitted' : ($isNew ? 'created' : 'updated_draft');
            DailyStatusReportHistory::create([
                'daily_status_report_id' => $report->id,
                'user_id' => $user->id,
                'action' => $action,
                'changes' => [
                    'status' => $report->status,
                    'total_hours' => $report->total_hours,
                    'task_count' => $report->tasks()->count(),
                    'report_date' => $reportDate,
                ],
                'ip_address' => request()->ip(),
            ]);

            // Log activity
            if ($submit) {
                ActivityLog::create([
                    'company_id' => $employee->company_id,
                    'user_id' => $user->id,
                    'subject_type' => DailyStatusReport::class,
                    'subject_id' => $report->id,
                    'action' => 'DSR_SUBMITTED',
                    'description' => "Employee {$employee->full_name} ({$employee->employee_code}) submitted DSR for {$reportDate} with {$report->total_hours} hrs.",
                    'ip_address' => request()->ip(),
                ]);
            }

            return $report->load(['tasks', 'employee.department', 'employee.company', 'reportingManager']);
        });
    }

    /**
     * Delete an existing Draft DSR report.
     *
     * @throws ValidationException
     */
    public function deleteDraft(DailyStatusReport $report, User $user): bool
    {
        if ($report->isSubmitted()) {
            throw ValidationException::withMessages([
                'report' => ['Submitted DSR reports are permanently locked and cannot be deleted.'],
            ]);
        }

        return DB::transaction(function () use ($report, $user) {
            DailyStatusReportHistory::create([
                'daily_status_report_id' => $report->id,
                'user_id' => $user->id,
                'action' => 'deleted_draft',
                'changes' => [
                    'report_date' => $report->report_date->toDateString(),
                    'total_hours' => $report->total_hours,
                ],
                'ip_address' => request()->ip(),
            ]);

            $report->tasks()->delete();

            return (bool) $report->delete();
        });
    }

    /**
     * Get data for Reporting Manager's team dashboard.
     */
    public function getManagerDashboardData(User $managerUser, array $filters = []): array
    {
        $activeCompanyId = app(CompanyContext::class)->companyId() ?? $managerUser->activeCompanyId();
        // 1. Get employees directly reporting to this manager
        $teamQuery = Employee::where('reporting_manager_id', $managerUser->id)
            ->whereIn('employment_status', ['active', 'probation', 'confirmed', 'notice_period'])
            ->with(['department', 'company', 'role']);

        $teamQuery->where('company_id', $activeCompanyId);
        if (! empty($filters['department_id'])) {
            $teamQuery->where('department_id', (int) $filters['department_id']);
        }

        $teamEmployees = $teamQuery->orderBy('first_name')->get();
        $teamEmployeeIds = $teamEmployees->pluck('id')->toArray();

        $selectedDate = ! empty($filters['date']) ? Carbon::parse($filters['date'])->toDateString() : Carbon::today()->toDateString();
        $selectedMonth = ! empty($filters['month']) ? (int) $filters['month'] : (int) Carbon::parse($selectedDate)->month;
        $selectedYear = ! empty($filters['year']) ? (int) $filters['year'] : (int) Carbon::parse($selectedDate)->year;

        // 2. Query submitted reports from team
        $reportsQuery = DailyStatusReport::whereIn('employee_id', $teamEmployeeIds)
            ->where('status', DailyStatusReport::STATUS_SUBMITTED)
            ->with(['employee.department', 'employee.role', 'tasks'])
            ->orderByDesc('report_date');

        if (! empty($filters['date'])) {
            $reportsQuery->whereDate('report_date', $selectedDate);
        } else {
            $reportsQuery->whereMonth('report_date', $selectedMonth)->whereYear('report_date', $selectedYear);
        }

        if (! empty($filters['employee_id'])) {
            $reportsQuery->where('employee_id', (int) $filters['employee_id']);
        }

        $allPeriodReports = (clone $reportsQuery)->get();
        $paginatedReports = $reportsQuery->paginate(15)->withQueryString();

        // 3. Today / selected date submission breakdown
        $todaySubmittedReportIds = DailyStatusReport::whereIn('employee_id', $teamEmployeeIds)
            ->where('status', DailyStatusReport::STATUS_SUBMITTED)
            ->whereDate('report_date', $selectedDate)
            ->pluck('employee_id')
            ->toArray();

        $submittedCountToday = count($todaySubmittedReportIds);

        // Check non-working/leave employees for selectedDate
        $pendingEmployees = collect();
        foreach ($teamEmployees as $emp) {
            if (in_array($emp->id, $todaySubmittedReportIds, true)) {
                continue;
            }

            // Check if on leave
            $att = AttendanceRecord::where('employee_id', $emp->id)->whereDate('attendance_date', $selectedDate)->first();
            $isOnLeave = $att && $att->attendance_status === 'on_leave';

            // Check if holiday
            $holiday = AttendanceHoliday::where('company_id', $emp->company_id)->whereDate('holiday_date', $selectedDate)->first();

            // Check if weekly off
            $shift = $emp->getShiftForDate($selectedDate);
            $isWeeklyOff = $shift && $shift->isWeeklyOff(Carbon::parse($selectedDate)->format('l'));

            $pendingEmployees->push([
                'employee' => $emp,
                'is_on_leave' => $isOnLeave,
                'is_holiday' => (bool) $holiday,
                'holiday_name' => $holiday?->name,
                'is_weekly_off' => $isWeeklyOff,
                'is_exempt' => $isOnLeave || (bool) $holiday || $isWeeklyOff,
            ]);
        }

        $strictlyPendingCount = $pendingEmployees->where('is_exempt', false)->count();

        // Tasks breakdown and blocker counts for the queried reports
        $allTasks = $allPeriodReports->flatMap->tasks;
        $totalHours = (float) $allPeriodReports->sum('total_hours');
        $reportsWithBlockers = $allPeriodReports->filter(fn (DailyStatusReport $report): bool => filled($report->resolved_blockers))->count();
        $completedTasks = $allTasks->where('work_status', DailyStatusReportTask::STATUS_COMPLETED)->count();
        $inProgressTasks = $allTasks->where('work_status', DailyStatusReportTask::STATUS_IN_PROGRESS)->count();
        $blockedTasks = $allTasks->where('work_status', DailyStatusReportTask::STATUS_BLOCKED)->count();
        $totalTasks = $allTasks->count();

        return [
            'selected_date' => $selectedDate,
            'selected_month' => $selectedMonth,
            'selected_year' => $selectedYear,
            'team_employees' => $teamEmployees,
            'reports' => $paginatedReports,
            'pending_employees' => $pendingEmployees,
            'metrics' => [
                'total_team_employees' => count($teamEmployees),
                'submitted_today' => $submittedCountToday,
                'pending_today' => $strictlyPendingCount,
                'reports_with_blockers' => $reportsWithBlockers,
                'total_tasks' => $totalTasks,
                'completed_tasks' => $completedTasks,
                'in_progress_tasks' => $inProgressTasks,
                'blocked_tasks' => $blockedTasks,
                'total_hours' => $totalHours,
            ],
        ];
    }

    /**
     * Get data for HR / Admin centralized DSR monitoring dashboard.
     */
    public function getAdminDashboardData(User $adminUser, array $filters = []): array
    {
        $context = app(CompanyContext::class);
        $companyId = ! empty($filters['company_id']) && is_numeric($filters['company_id'])
            ? (int) $filters['company_id']
            : null;
        $isCrossTenant = $adminUser->isSuperAdmin();
        $accessibleIds = $isCrossTenant
            ? Company::where('is_active', true)->pluck('id')->all()
            : $context->accessibleCompanyIds();
        $effectiveCompanyIds = $isCrossTenant
            ? ($companyId ? [$companyId] : $accessibleIds)
            : $context->filterCompanyIds($companyId);

        // Employees query
        $employeesQuery = Employee::query()
            ->whereIn('employment_status', ['active', 'probation', 'confirmed', 'notice_period'])
            ->with(['department', 'company', 'role', 'reportingManager']);

        if (! empty($effectiveCompanyIds)) {
            $employeesQuery->whereIn('company_id', $effectiveCompanyIds);
        }

        if (! empty($filters['department_id'])) {
            $employeesQuery->where('department_id', (int) $filters['department_id']);
        }

        if (! empty($filters['reporting_manager_id'])) {
            $employeesQuery->where('reporting_manager_id', (int) $filters['reporting_manager_id']);
        }

        $employees = $employeesQuery->orderBy('first_name')->get();
        $employeeIds = $employees->pluck('id')->toArray();

        $selectedDate = ! empty($filters['date']) ? Carbon::parse($filters['date'])->toDateString() : Carbon::today()->toDateString();
        $selectedMonth = ! empty($filters['month']) ? (int) $filters['month'] : (int) Carbon::parse($selectedDate)->month;
        $selectedYear = ! empty($filters['year']) ? (int) $filters['year'] : (int) Carbon::parse($selectedDate)->year;

        // Reports query
        $reportsQuery = DailyStatusReport::query()
            ->with(['employee.department', 'employee.company', 'employee.role', 'reportingManager', 'tasks'])
            ->orderByDesc('report_date')
            ->orderByDesc('submitted_at');

        if (! empty($effectiveCompanyIds)) {
            $reportsQuery->whereIn('company_id', $effectiveCompanyIds);
        }

        if (! empty($filters['department_id'])) {
            $reportsQuery->whereHas('employee', fn ($q) => $q->where('department_id', (int) $filters['department_id']));
        }

        if (! empty($filters['reporting_manager_id'])) {
            $reportsQuery->where('reporting_manager_id', (int) $filters['reporting_manager_id']);
        }

        if (! empty($filters['employee_id'])) {
            $reportsQuery->where('employee_id', (int) $filters['employee_id']);
        }

        if (! empty($filters['status']) && in_array($filters['status'], [DailyStatusReport::STATUS_DRAFT, DailyStatusReport::STATUS_SUBMITTED], true)) {
            $reportsQuery->where('status', $filters['status']);
        }

        if (! empty($filters['date'])) {
            $reportsQuery->whereDate('report_date', $selectedDate);
        } else {
            $reportsQuery->whereMonth('report_date', $selectedMonth)->whereYear('report_date', $selectedYear);
        }

        $allFilteredReports = (clone $reportsQuery)->get();
        $paginatedReports = $reportsQuery->paginate(15)->withQueryString();

        // Metrics
        $submittedReports = $allFilteredReports->where('status', DailyStatusReport::STATUS_SUBMITTED);
        $totalSubmittedCount = $submittedReports->count();
        $allTasks = $submittedReports->flatMap->tasks;
        $totalRecordedHours = (float) $submittedReports->sum('total_hours');
        $reportsWithBlockers = $submittedReports->filter(fn (DailyStatusReport $report): bool => filled($report->resolved_blockers))->count();
        $completedTasks = $allTasks->where('work_status', DailyStatusReportTask::STATUS_COMPLETED)->count();
        $inProgressTasks = $allTasks->where('work_status', DailyStatusReportTask::STATUS_IN_PROGRESS)->count();
        $blockedTasks = $allTasks->where('work_status', DailyStatusReportTask::STATUS_BLOCKED)->count();

        // Submitted today IDs
        $submittedTodayEmployeeIds = DailyStatusReport::whereIn('employee_id', $employeeIds)
            ->where('status', DailyStatusReport::STATUS_SUBMITTED)
            ->whereDate('report_date', $selectedDate)
            ->pluck('employee_id')
            ->toArray();

        $pendingEmployees = collect();
        foreach ($employees as $emp) {
            if (in_array($emp->id, $submittedTodayEmployeeIds, true)) {
                continue;
            }

            $att = AttendanceRecord::where('employee_id', $emp->id)->whereDate('attendance_date', $selectedDate)->first();
            $isOnLeave = $att && $att->attendance_status === 'on_leave';

            $holiday = AttendanceHoliday::where('company_id', $emp->company_id)->whereDate('holiday_date', $selectedDate)->first();

            $shift = $emp->getShiftForDate($selectedDate);
            $isWeeklyOff = $shift && $shift->isWeeklyOff(Carbon::parse($selectedDate)->format('l'));

            $pendingEmployees->push([
                'employee' => $emp,
                'is_on_leave' => $isOnLeave,
                'is_holiday' => (bool) $holiday,
                'holiday_name' => $holiday?->name,
                'is_weekly_off' => $isWeeklyOff,
                'is_exempt' => $isOnLeave || (bool) $holiday || $isWeeklyOff,
            ]);
        }

        $strictlyPendingCount = $pendingEmployees->where('is_exempt', false)->count();

        // Supporting filter data
        $companies = Company::whereIn('id', $accessibleIds)
            ->where('is_active', true)
            ->orderByDesc('is_default')
            ->orderBy('name')
            ->get();

        $departments = Department::where('is_active', true)
            ->when(! empty($effectiveCompanyIds), fn ($q) => $q->whereIn('company_id', $effectiveCompanyIds))
            ->orderBy('name')
            ->get();

        $managers = User::excludeSuperAdmins()
            ->where(function ($outer) use ($effectiveCompanyIds): void {
                $outer->whereHas('employee', function ($q) use ($effectiveCompanyIds): void {
                    if (! empty($effectiveCompanyIds)) {
                        $q->whereIn('company_id', $effectiveCompanyIds);
                    }
                })->orWhereIn('id', Employee::query()
                    ->when(! empty($effectiveCompanyIds), fn ($q) => $q->whereIn('company_id', $effectiveCompanyIds))
                    ->whereNotNull('reporting_manager_id')
                    ->pluck('reporting_manager_id'));
            })
            ->orderBy('name')
            ->get();

        return [
            'selected_date' => $selectedDate,
            'selected_month' => $selectedMonth,
            'selected_year' => $selectedYear,
            'companies' => $companies,
            'departments' => $departments,
            'managers' => $managers,
            'employees' => $employees,
            'reports' => $paginatedReports,
            'pending_employees' => $pendingEmployees,
            'metrics' => [
                'total_employees' => count($employees),
                'submitted_reports' => $totalSubmittedCount,
                'pending_submissions' => $strictlyPendingCount,
                'total_recorded_hours' => $totalRecordedHours,
                'reports_with_blockers' => $reportsWithBlockers,
                'completed_tasks' => $completedTasks,
                'in_progress_tasks' => $inProgressTasks,
                'blocked_tasks' => $blockedTasks,
            ],
        ];
    }

    /**
     * Export filtered DSR reports and task entries to native OpenXML Excel (.xlsx).
     */
    public function exportExcel(array $filters, User $user): BinaryFileResponse
    {
        $context = app(CompanyContext::class);
        $requestedCompanyId = ! empty($filters['company_id']) && is_numeric($filters['company_id'])
            ? (int) $filters['company_id']
            : null;
        $effectiveCompanyIds = $user->isSuperAdmin()
            ? ($requestedCompanyId ? [$requestedCompanyId] : [])
            : $context->filterCompanyIds($requestedCompanyId);

        $query = DailyStatusReport::query()
            ->with(['employee.company', 'employee.department', 'employee.role', 'reportingManager', 'tasks'])
            ->orderByDesc('report_date')
            ->orderBy('employee_id');

        if (! empty($effectiveCompanyIds)) {
            $query->whereIn('company_id', $effectiveCompanyIds);
        }

        if (! empty($filters['department_id'])) {
            $query->whereHas('employee', fn ($q) => $q->where('department_id', (int) $filters['department_id']));
        }

        if (! empty($filters['reporting_manager_id'])) {
            $query->where('reporting_manager_id', (int) $filters['reporting_manager_id']);
        }

        if (! empty($filters['employee_id'])) {
            $query->where('employee_id', (int) $filters['employee_id']);
        }

        if (! empty($filters['status']) && in_array($filters['status'], [DailyStatusReport::STATUS_DRAFT, DailyStatusReport::STATUS_SUBMITTED], true)) {
            $query->where('status', $filters['status']);
        }

        if (! empty($filters['date'])) {
            $query->whereDate('report_date', $filters['date']);
        } elseif (! empty($filters['month'])) {
            $query->whereMonth('report_date', (int) $filters['month']);
            if (! empty($filters['year'])) {
                $query->whereYear('report_date', (int) $filters['year']);
            }
        }

        $reports = $query->get();

        $headers = [
            'Report Date',
            'Employee Code',
            'Employee Name',
            'Company',
            'Department',
            'Designation / Role',
            'Reporting Manager',
            'Submission Status',
            'Task Title',
            'Project / Dept',
            'Task Status',
            'Hours Spent',
            'Start Time',
            'End Time',
            'Blocker / Issue',
            'Task Description',
            'Report Overall Summary',
            'Next Day Plan',
            'Submitted At',
        ];

        $rows = [];
        foreach ($reports as $rep) {
            $emp = $rep->employee;
            $mgrName = $rep->reportingManager?->name ?? '—';
            $companyName = $emp?->company?->name ?? '—';
            $deptName = $emp?->department?->name ?? '—';
            $roleName = $emp?->role_name ?? ($emp?->role?->name ?? '—');
            $submittedAt = $rep->submitted_at ? $rep->submitted_at->format('d-m-Y H:i') : '—';

            if ($rep->tasks->isEmpty()) {
                $rows[] = [
                    $rep->report_date->format('d-m-Y'),
                    $emp?->employee_code ?? '—',
                    $emp?->full_name ?? '—',
                    $companyName,
                    $deptName,
                    $roleName,
                    $mgrName,
                    ucfirst($rep->status),
                    '—',
                    '—',
                    '—',
                    (string) $rep->total_hours,
                    '—',
                    '—',
                    $rep->blockers ?: '—',
                    '—',
                    $rep->overall_summary ?? '—',
                    $rep->next_day_plan ?? '—',
                    $submittedAt,
                ];
            } else {
                foreach ($rep->tasks as $task) {
                    $rows[] = [
                        $rep->report_date->format('d-m-Y'),
                        $emp?->employee_code ?? '—',
                        $emp?->full_name ?? '—',
                        $companyName,
                        $deptName,
                        $roleName,
                        $mgrName,
                        ucfirst($rep->status),
                        $task->task_title,
                        $task->project_name ?? '—',
                        ucfirst(str_replace('_', ' ', $task->work_status)),
                        (string) $task->hours_spent,
                        $task->start_time ?? '—',
                        $task->end_time ?? '—',
                        $task->blocker_description ?? '—',
                        $task->task_description ?? '—',
                        $rep->overall_summary ?? '—',
                        $rep->next_day_plan ?? '—',
                        $submittedAt,
                    ];
                }
            }
        }

        $dateSuffix = ! empty($filters['date']) ? $filters['date'] : Carbon::today()->toDateString();
        $filename = "DSR_Report_{$dateSuffix}.xlsx";

        return $this->excelExportService->download(
            $filename,
            'Daily Status Reports',
            $headers,
            $rows,
            [
                1 => 13, // Date
                2 => 14, // Emp Code
                3 => 22, // Emp Name
                4 => 22, // Company
                5 => 20, // Dept
                6 => 20, // Role
                7 => 20, // Manager
                8 => 12, // Status
                9 => 26, // Task title
                10 => 18, // Project
                11 => 14, // Task status
                12 => 12, // Hours
                13 => 12, // Start
                14 => 12, // End
                15 => 26, // Blocker
                16 => 32, // Description
                17 => 32, // Overall Summary
                18 => 32, // Next day plan
                19 => 18, // Submitted at
            ]
        );
    }
}
