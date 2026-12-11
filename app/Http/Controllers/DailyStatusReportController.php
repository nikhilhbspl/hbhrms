<?php

namespace App\Http\Controllers;

use App\Models\DailyStatusReport;
use App\Models\DailyStatusReportTask;
use App\Models\Employee;
use App\Services\DsrService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class DailyStatusReportController extends Controller
{
    public function __construct(
        protected DsrService $dsrService
    ) {}

    /**
     * Resolve the employee record linked to the authenticated user.
     */
    protected function getAuthenticatedEmployee(): ?Employee
    {
        $user = Auth::user();
        if (! $user) {
            return null;
        }

        if ($user->employee) {
            return $user->employee;
        }

        // Fallback: search by user_id or email
        return Employee::where(function ($query) use ($user): void {
            $query->where('user_id', $user->id)
                ->orWhere('official_email', $user->email);
        })->first();
    }

    /**
     * 1. Employee DSR Dashboard.
     */
    public function index(): View
    {
        $employee = $this->getAuthenticatedEmployee();
        $user = Auth::user();
        $isAdmin = $user->isSuperAdmin() || $user->isCompanyAdmin() || $user->isHrManager() || $user->can('dsr.admin.view');
        $hasDirectReports = Employee::where('reporting_manager_id', $user->id)->exists();
        $isManager = $hasDirectReports || (! $isAdmin && $user->can('dsr.team.view'));

        // Keep /dsr on its own route and view rather than redirecting to dsr.admin
        if (! $employee) {
            return view('dsr.no_profile', [
                'pageTitle' => 'DSR Dashboard',
                'isManager' => $isManager,
                'isAdmin' => $isAdmin,
            ]);
        }

        $dashboardData = $this->dsrService->getEmployeeDashboardData($employee);

        return view('dsr.index', array_merge($dashboardData, [
            'employee' => $employee,
            'isManager' => $isManager,
            'isAdmin' => $isAdmin,
        ]));
    }

    /**
     * 2. Dedicated "My DSR Reports" list page for employees.
     */
    public function myReports(Request $request): View
    {
        $employee = $this->getAuthenticatedEmployee();
        $user = Auth::user();

        if (! $employee) {
            $isAdmin = $user->isSuperAdmin() || $user->isCompanyAdmin() || $user->isHrManager() || $user->can('dsr.admin.view');
            $isManager = Employee::where('reporting_manager_id', $user->id)->exists() || (! $isAdmin && $user->can('dsr.team.view'));

            return view('dsr.no_profile', [
                'pageTitle' => 'My DSR Reports',
                'isManager' => $isManager,
                'isAdmin' => $isAdmin,
            ]);
        }

        $filters = [
            'date' => $request->query('date'),
            'month' => $request->query('month'),
            'year' => $request->query('year'),
            'status' => $request->query('status'),
        ];

        $reports = $this->dsrService->getEmployeeReportsPaginated($employee, $filters, 10);

        return view('dsr.my_reports', [
            'employee' => $employee,
            'reports' => $reports,
            'filters' => $filters,
            'selectedMonth' => $filters['month'] ?: Carbon::today()->month,
            'selectedYear' => $filters['year'] ?: Carbon::today()->year,
        ]);
    }

    /**
     * 3. Show create form for a new DSR report.
     */
    public function create(Request $request): View|RedirectResponse
    {
        $employee = $this->getAuthenticatedEmployee();
        if (! $employee) {
            return redirect()->route('dsr.index')->with('error', 'You must have an active employee profile to submit DSR.');
        }

        $reportDate = $request->query('date') ? Carbon::parse($request->query('date'))->toDateString() : Carbon::today()->toDateString();

        // Check if report already exists for this date
        $existing = DailyStatusReport::where('company_id', $employee->company_id)
            ->where('employee_id', $employee->id)
            ->whereDate('report_date', $reportDate)
            ->first();

        if ($existing) {
            if ($existing->isSubmitted()) {
                return redirect()->route('dsr.show', $existing)
                    ->with('info', 'Your DSR for '.Carbon::parse($reportDate)->format('d-m-Y').' is already submitted and in read-only mode.');
            }

            return redirect()->route('dsr.edit', $existing);
        }

        return view('dsr.form', [
            'employee' => $employee,
            'report' => null,
            'reportDate' => $reportDate,
            'isEdit' => false,
        ]);
    }

    /**
     * Validate simplified or task-based DSR payload consistently for store and update.
     *
     * @return array<string, mixed>
     */
    protected function validateReportRequest(Request $request, bool $isSubmit): array
    {
        return $request->validate([
            'report_date' => ['required', 'date'],
            'overall_summary' => [$isSubmit ? 'required' : 'nullable', 'string', 'max:5000'],
            'total_hours' => ['nullable', 'numeric', 'min:0', 'max:24'],
            'blockers' => ['nullable', 'string', 'max:5000'],
            'next_day_plan' => ['nullable', 'string', 'max:5000'],
            'tasks' => ['nullable', 'array'],
            'tasks.*.task_title' => ['required_with:tasks', 'string', 'max:255'],
            'tasks.*.task_description' => ['nullable', 'string', 'max:3000'],
            'tasks.*.project_name' => ['nullable', 'string', 'max:150'],
            'tasks.*.work_status' => ['required_with:tasks', Rule::in([DailyStatusReportTask::STATUS_COMPLETED, DailyStatusReportTask::STATUS_IN_PROGRESS, DailyStatusReportTask::STATUS_BLOCKED])],
            'tasks.*.start_time' => ['nullable', 'string', 'max:10'],
            'tasks.*.end_time' => ['nullable', 'string', 'max:10'],
            'tasks.*.hours_spent' => ['required_with:tasks', 'numeric', 'min:0', 'max:24'],
            'tasks.*.blocker_description' => ['nullable', 'string', 'max:2000'],
        ]);
    }

    /**
     * 4. Store a new DSR report (Draft or Submit).
     */
    public function store(Request $request): RedirectResponse
    {
        $employee = $this->getAuthenticatedEmployee();
        if (! $employee) {
            return redirect()->route('dsr.index')->with('error', 'No employee profile linked.');
        }

        $isSubmit = $request->input('action') === 'submit';
        $validated = $this->validateReportRequest($request, $isSubmit);

        try {
            $report = $this->dsrService->createOrUpdateReport($employee, Auth::user(), $validated, $isSubmit);

            if ($isSubmit) {
                return redirect()->route('dsr.my-reports')
                    ->with('success', 'Daily Status Report for '.Carbon::parse($report->report_date)->format('d M Y').' has been submitted successfully and is now read-only.');
            }

            return redirect()->route('dsr.my-reports')
                ->with('success', 'Daily Status Report saved as Draft.');
        } catch (ValidationException $e) {
            return back()->withInput()->withErrors($e->errors());
        }
    }

    /**
     * 5. View a specific DSR report in read-only mode.
     */
    public function show(DailyStatusReport $report, Request $request): View|JsonResponse
    {
        Gate::authorize('view', $report);

        $report->load(['employee.company', 'employee.department', 'employee.role', 'reportingManager', 'tasks', 'history.user']);

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'report' => [
                    'id' => $report->id,
                    'report_date' => $report->report_date->format('d M Y'),
                    'report_date_raw' => $report->report_date->toDateString(),
                    'status' => $report->status,
                    'status_label' => ucfirst($report->status),
                    'total_hours' => $report->total_hours,
                    'overall_summary' => $report->overall_summary,
                    'blockers' => $report->resolved_blockers,
                    'next_day_plan' => $report->next_day_plan,
                    'submitted_at' => $report->submitted_at ? $report->submitted_at->format('d M Y, h:i A') : null,
                    'employee' => [
                        'name' => $report->employee?->full_name,
                        'code' => $report->employee?->employee_code,
                        'department' => $report->employee?->department?->name ?? '—',
                        'role' => $report->employee?->role_name ?? ($report->employee?->role?->name ?? '—'),
                        'company' => $report->employee?->company?->name ?? '—',
                        'manager' => $report->reportingManager?->name ?? '—',
                    ],
                    'tasks' => $report->tasks->map(fn ($t) => [
                        'id' => $t->id,
                        'title' => $t->task_title,
                        'description' => $t->task_description,
                        'project' => $t->project_name ?? '—',
                        'status' => $t->work_status,
                        'status_label' => ucfirst(str_replace('_', ' ', $t->work_status)),
                        'hours' => $t->hours_spent,
                        'start_time' => $t->start_time ?? '—',
                        'end_time' => $t->end_time ?? '—',
                        'blocker' => $t->blocker_description,
                    ]),
                ],
            ]);
        }

        return view('dsr.show', [
            'report' => $report,
        ]);
    }

    /**
     * 6. Show edit form for a Draft DSR.
     * STRICT: Throws 403 if submitted.
     */
    public function edit(DailyStatusReport $report): View|RedirectResponse
    {
        Gate::authorize('update', $report);

        if ($report->isSubmitted()) {
            return redirect()->route('dsr.show', $report)
                ->with('error', 'Submitted reports cannot be edited. Displaying read-only view.');
        }

        $employee = $this->getAuthenticatedEmployee();

        return view('dsr.form', [
            'employee' => $employee,
            'report' => $report->load('tasks'),
            'reportDate' => $report->report_date->toDateString(),
            'isEdit' => true,
        ]);
    }

    /**
     * 7. Update an existing Draft DSR (or Submit it).
     * STRICT: Throws 403 if submitted.
     */
    public function update(Request $request, DailyStatusReport $report): RedirectResponse
    {
        Gate::authorize('update', $report);

        if ($report->isSubmitted()) {
            abort(403, 'Submitted DSR reports are permanently locked and cannot be edited.');
        }

        $employee = $this->getAuthenticatedEmployee();
        $isSubmit = $request->input('action') === 'submit';
        $validated = $this->validateReportRequest($request, $isSubmit);

        try {
            $updated = $this->dsrService->createOrUpdateReport($employee, Auth::user(), $validated, $isSubmit);

            if ($isSubmit) {
                return redirect()->route('dsr.my-reports')
                    ->with('success', 'Daily Status Report for '.Carbon::parse($updated->report_date)->format('d M Y').' has been submitted and is now permanently locked.');
            }

            return redirect()->route('dsr.my-reports')
                ->with('success', 'Draft report updated successfully.');
        } catch (ValidationException $e) {
            return back()->withInput()->withErrors($e->errors());
        }
    }

    /**
     * 8. Delete an existing Draft DSR report.
     * STRICT: Throws 403 if submitted.
     */
    public function destroy(DailyStatusReport $report): RedirectResponse
    {
        Gate::authorize('delete', $report);

        if ($report->isSubmitted()) {
            abort(403, 'Submitted DSR reports are permanently locked and cannot be deleted.');
        }

        $dateFormatted = Carbon::parse($report->report_date)->format('d M Y');
        $this->dsrService->deleteDraft($report, Auth::user());

        return redirect()->route('dsr.my-reports')
            ->with('success', "Draft report for {$dateFormatted} has been deleted.");
    }

    /**
     * 9. Reporting Manager Team DSR Dashboard.
     */
    public function team(Request $request): View
    {
        Gate::authorize('viewTeam', DailyStatusReport::class);

        $filters = [
            'date' => $request->query('date'),
            'month' => $request->query('month'),
            'year' => $request->query('year'),
            'employee_id' => $request->query('employee_id'),
            'department_id' => $request->query('department_id'),
            'company_id' => $request->query('company_id'),
        ];

        $data = $this->dsrService->getManagerDashboardData(Auth::user(), $filters);

        return view('dsr.team', array_merge($data, [
            'filters' => $filters,
        ]));
    }

    /**
     * 10. HR / Admin Monitoring Dashboard.
     */
    public function admin(Request $request): View
    {
        Gate::authorize('viewAdmin', DailyStatusReport::class);

        $filters = [
            'company_id' => $request->query('company_id'),
            'department_id' => $request->query('department_id'),
            'reporting_manager_id' => $request->query('reporting_manager_id'),
            'employee_id' => $request->query('employee_id'),
            'status' => $request->query('status'),
            'date' => $request->query('date'),
            'month' => $request->query('month'),
            'year' => $request->query('year'),
        ];

        $data = $this->dsrService->getAdminDashboardData(Auth::user(), $filters);

        return view('dsr.admin', array_merge($data, [
            'filters' => $filters,
        ]));
    }

    /**
     * 11. Export filtered reports to Excel (.xlsx).
     */
    public function export(Request $request): BinaryFileResponse
    {
        Gate::authorize('export', DailyStatusReport::class);

        $filters = $request->only(['company_id', 'department_id', 'reporting_manager_id', 'employee_id', 'status', 'date', 'month', 'year']);

        return $this->dsrService->exportExcel($filters, Auth::user());
    }

    /**
     * 12. View / Print DSR Report as clean printable layout.
     */
    public function print(DailyStatusReport $report): View
    {
        Gate::authorize('view', $report);

        $report->load(['employee.company', 'employee.department', 'employee.role', 'reportingManager', 'tasks']);

        return view('dsr.print', [
            'report' => $report,
        ]);
    }
}
