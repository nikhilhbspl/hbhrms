<?php

namespace App\Http\Controllers;

use App\Models\AttendanceAdjustment;
use App\Models\AttendanceRecord;
use App\Models\Company;
use App\Models\Department;
use App\Models\Employee;
use App\Models\EmployeeShift;
use App\Models\Location;
use App\Models\User;
use App\Services\AttendanceService;
use App\Services\ExcelExportService;
use App\Support\CompanyContext;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AttendanceController extends Controller
{
    public function __construct(
        protected AttendanceService $attendanceService
    ) {}

    /**
     * Resolve the Employee record linked to a user for self-scoped attendance access.
     */
    protected function resolveOwnEmployee(User $user): ?Employee
    {
        if ($user->employee) {
            return $user->employee;
        }

        return Employee::where(function (Builder $query) use ($user): void {
            $query->where('user_id', $user->id)
                ->orWhere('official_email', $user->email);
        })->first();
    }

    /**
     * Determine whether the given user may view all attendance records or only their own.
     */
    protected function canViewAllAttendance(?User $user): bool
    {
        if (! $user) {
            return false;
        }

        return $user->isSuperAdmin() || $user->can('attendance.view_all');
    }

    /**
     * Centralized Attendance Monitoring & Real-time Dashboard.
     */
    public function dashboard(Request $request): View
    {
        $currentUser = Auth::user();
        $canViewAll = $this->canViewAllAttendance($currentUser);
        $ownEmployee = $canViewAll || ! $currentUser ? null : $this->resolveOwnEmployee($currentUser);
        $context = app(CompanyContext::class);
        $accessibleIds = $currentUser->isSuperAdmin()
            ? Company::where('is_active', true)->pluck('id')->all()
            : $context->accessibleCompanyIds();

        $rawCompanyFilter = $request->query('company_id');
        $requestedCompanyId = is_numeric($rawCompanyFilter) ? (int) $rawCompanyFilter : null;
        $effectiveIds = $currentUser->isSuperAdmin()
            ? ($requestedCompanyId ? [$requestedCompanyId] : $accessibleIds)
            : $context->filterCompanyIds($requestedCompanyId);

        $isMultiCompany = $canViewAll && ($currentUser->isSuperAdmin() || $context->isConsolidated());
        $targetDate = $request->query('date', Carbon::today()->toDateString());
        $companyFilter = $currentUser->isSuperAdmin()
            ? $rawCompanyFilter
            : ($context->companyId() !== null
                ? $context->companyId()
                : ($requestedCompanyId && in_array($requestedCompanyId, $accessibleIds, true) ? $requestedCompanyId : 'all'));
        $locationFilter = $request->query('location_id');
        $departmentFilter = $request->query('department_id');
        $statusFilter = $request->query('status');
        $shiftFilter = $request->query('shift_id');
        $search = $request->query('search');

        // Base query for employees in scope
        $empBaseQuery = Employee::query()
            ->whereIn('employment_status', ['active', 'confirmed', 'probation', 'notice_period']);

        if (! $canViewAll) {
            $empBaseQuery->where('id', $ownEmployee?->id ?? -1);
        } elseif (! empty($effectiveIds)) {
            $empBaseQuery->whereIn('company_id', $effectiveIds);
        }

        if ($canViewAll && $locationFilter && $locationFilter !== 'all') {
            $empBaseQuery->where('location_id', $locationFilter);
        }

        if ($canViewAll && $departmentFilter && $departmentFilter !== 'all') {
            $empBaseQuery->where('department_id', $departmentFilter);
        }

        $totalEmployees = (clone $empBaseQuery)->count();

        // Attendance records for the selected date
        $recordsQuery = $this->buildDailyAttendanceQuery($request);

        // Dynamically ensure geofence verification consistency against current location coordinates
        $recordsForDate = AttendanceRecord::with(['location', 'punches'])
            ->whereDate('attendance_date', $targetDate)
            ->whereNotIn('verification_status', ['manual_override'])
            ->when(! $currentUser->isSuperAdmin() && ! empty($effectiveIds), fn (Builder $query) => $query->whereIn('company_id', $effectiveIds))
            ->when(! $canViewAll, fn (Builder $q) => $q->where('employee_id', $ownEmployee?->id ?? -1))
            ->get();

        foreach ($recordsForDate as $rec) {
            $rec->recheckGeofenceAgainstLocation();
        }

        // Metrics for dashboard summary cards
        $metricsBase = AttendanceRecord::whereDate('attendance_date', $targetDate)
            ->when(! $canViewAll, fn (Builder $q) => $q->where('employee_id', $ownEmployee?->id ?? -1))
            ->when($canViewAll && ! empty($effectiveIds), fn (Builder $q) => $q->whereIn('company_id', $effectiveIds));

        $presentCount = (clone $metricsBase)->whereIn('attendance_status', ['present', 'late', 'half_day'])->count();
        $lateCount = (clone $metricsBase)->where('check_in_status', 'late')->count();
        $inProgressCount = (clone $metricsBase)->where('attendance_status', 'in_progress')->count();
        $geofenceExceptionCount = (clone $metricsBase)->where('verification_status', 'geofence_failed')->count();
        $absentCount = max(0, $totalEmployees - (clone $metricsBase)->count());

        $attendanceRecords = $recordsQuery->latest('id')->paginate(15)->withQueryString();

        // Dropdown data
        $companies = Company::whereIn('id', $accessibleIds)
            ->where('is_active', true)
            ->orderByDesc('is_default')
            ->orderBy('name')
            ->get();

        $locations = Location::where('is_active', true)
            ->when(! $currentUser->isSuperAdmin() && ! empty($effectiveIds), fn ($query) => $query->whereHas('companies', fn ($sub) => $sub->whereIn('companies.id', $effectiveIds)))
            ->orderBy('name')
            ->get();

        $departments = Department::where('is_active', true)
            ->when(! empty($effectiveIds), fn ($q) => $q->whereIn('company_id', $effectiveIds))
            ->orderBy('name')
            ->get();

        $shifts = EmployeeShift::where('is_active', true)
            ->when(! empty($effectiveIds), fn ($q) => $q->whereIn('company_id', $effectiveIds))
            ->orderBy('name')
            ->get();

        return view('attendance.dashboard', [
            'attendanceRecords' => $attendanceRecords,
            'companies' => $companies,
            'locations' => $locations,
            'departments' => $departments,
            'shifts' => $shifts,
            'targetDate' => $targetDate,
            'selectedCompanyId' => $companyFilter,
            'selectedLocationId' => $locationFilter,
            'selectedDeptId' => $departmentFilter,
            'selectedStatus' => $statusFilter,
            'selectedShiftId' => $shiftFilter,
            'search' => $search,
            'metrics' => [
                'total_employees' => $totalEmployees,
                'present_today' => $presentCount,
                'absent_today' => $absentCount,
                'late_arrivals' => $lateCount,
                'currently_working' => $inProgressCount,
                'geofence_exceptions' => $geofenceExceptionCount,
            ],
            'isMultiCompany' => $isMultiCompany,
            'canViewAll' => $canViewAll,
        ]);
    }

    /**
     * Build the scoped query for daily attendance records based on request filters and user permissions.
     */
    public function buildDailyAttendanceQuery(Request $request): Builder
    {
        $currentUser = Auth::user();
        $canViewAll = $this->canViewAllAttendance($currentUser);
        $ownEmployee = (! $canViewAll && $currentUser) ? $this->resolveOwnEmployee($currentUser) : null;
        $context = app(CompanyContext::class);
        $accessibleIds = ($currentUser && $currentUser->isSuperAdmin())
            ? Company::where('is_active', true)->pluck('id')->all()
            : ($currentUser ? $context->accessibleCompanyIds() : []);
        $requestedCompanyId = is_numeric($request->query('company_id')) ? (int) $request->query('company_id') : null;
        $effectiveIds = ($currentUser && $currentUser->isSuperAdmin())
            ? ($requestedCompanyId ? [$requestedCompanyId] : $accessibleIds)
            : ($currentUser ? $context->filterCompanyIds($requestedCompanyId) : []);

        $targetDate = $request->query('date', Carbon::today()->toDateString());
        $locationFilter = $request->query('location_id');
        $departmentFilter = $request->query('department_id');
        $statusFilter = $request->query('status');
        $shiftFilter = $request->query('shift_id');
        $search = $request->query('search');

        $recordsQuery = AttendanceRecord::with([
            'employee.department',
            'employee.role',
            'employee.company',
            'company',
            'location',
            'shift',
            'punches',
            'adjustments',
        ])->whereDate('attendance_date', $targetDate);

        if (! $canViewAll) {
            $recordsQuery->where('employee_id', $ownEmployee?->id ?? -1);
        } elseif (! empty($effectiveIds)) {
            $recordsQuery->whereIn('company_id', $effectiveIds);
        }

        if ($canViewAll && $locationFilter && $locationFilter !== 'all') {
            $recordsQuery->where('location_id', $locationFilter);
        }

        if ($shiftFilter && $shiftFilter !== 'all') {
            $recordsQuery->where('shift_id', $shiftFilter);
        }

        if ($statusFilter && $statusFilter !== 'all') {
            $recordsQuery->where('attendance_status', $statusFilter);
        }

        if ($canViewAll && $departmentFilter && $departmentFilter !== 'all') {
            $recordsQuery->whereHas('employee', fn ($q) => $q->where('department_id', $departmentFilter));
        }

        if ($canViewAll && $search) {
            $recordsQuery->whereHas('employee', function ($q) use ($search): void {
                $q->where('first_name', 'like', "%{$search}%")
                    ->orWhere('last_name', 'like', "%{$search}%")
                    ->orWhere('employee_code', 'like', "%{$search}%");
            });
        }

        return $recordsQuery;
    }

    /**
     * Export all filtered Daily Attendance records to an Excel (.xlsx) file.
     */
    public function exportDaily(Request $request, ExcelExportService $excelService): BinaryFileResponse
    {
        $currentUser = Auth::user();
        if (! $currentUser || (! $currentUser->can('attendance.export') && ! $currentUser->can('attendance.view_all'))) {
            abort(403, 'Unauthorized to export attendance reports.');
        }

        $targetDate = $request->query('date', Carbon::today()->toDateString());
        try {
            $parsedDate = Carbon::parse($targetDate);
        } catch (\Exception) {
            $parsedDate = Carbon::today();
        }

        // Dynamically ensure geofence verification consistency against current location coordinates
        $recordsForDate = AttendanceRecord::with(['location', 'punches'])
            ->whereDate('attendance_date', $targetDate)
            ->whereNotIn('verification_status', ['manual_override'])
            ->get();

        foreach ($recordsForDate as $rec) {
            $rec->recheckGeofenceAgainstLocation();
        }

        $records = $this->buildDailyAttendanceQuery($request)->latest('id')->get();

        $headers = [
            'Employee Code',
            'Employee Name',
            'Company',
            'Department',
            'Location / Shop',
            'Shift',
            'Shift Timings',
            'Attendance Date',
            'Check In Time',
            'Check In Status',
            'Check Out Time',
            'Check Out Status',
            'Duration',
            'Attendance Status',
            'Face Verification',
            'GPS Geofence',
            'Overall Verification',
        ];

        $columnWidths = [
            1 => 16,
            2 => 24,
            3 => 26,
            4 => 22,
            5 => 32,
            6 => 22,
            7 => 24,
            8 => 16,
            9 => 16,
            10 => 18,
            11 => 16,
            12 => 18,
            13 => 16,
            14 => 18,
            15 => 18,
            16 => 18,
            17 => 20,
        ];

        $rows = [];
        foreach ($records as $record) {
            // Check in remark
            $checkInRemark = '—';
            if ($record->check_in_at) {
                if ($record->check_in_status === 'late') {
                    $checkInRemark = 'Late (+'.($record->late_formatted ?? '0m').')';
                } else {
                    $checkInRemark = 'On-Time';
                }
            }

            // Check out remark
            $checkOutRemark = 'In progress';
            if ($record->check_out_at) {
                if ($record->check_out_status === 'early') {
                    $checkOutRemark = 'Early ('.($record->early_formatted ?? '0m').')';
                } elseif ($record->check_out_status === 'overtime') {
                    $checkOutRemark = 'OT ('.($record->overtime_formatted ?? '0m').')';
                } else {
                    $checkOutRemark = 'Normal';
                }
            }

            // Face verification text
            $faceText = match ($record->face_verification_status) {
                'verified' => 'Face Verified',
                'failed' => 'Face Failed',
                default => ucfirst($record->face_verification_status ?? 'Pending'),
            };

            // GPS Geofence text
            $geofenceText = match ($record->verification_status) {
                'verified' => 'GPS Verified',
                'manual_override' => 'HR Adjusted',
                'location_failed', 'pending_review' => 'No GPS',
                default => 'Geofence Flag',
            };

            $rows[] = [
                $record->employee?->employee_code ?? '—',
                $record->employee?->full_name ?? '—',
                $record->employee?->company?->name ?? ($record->company?->name ?? '—'),
                $record->employee?->department?->name ?? '—',
                $record->location?->name ?? 'Head Office',
                $record->shift?->name ?? 'General Shift',
                $record->shift?->formatted_timings ?? '—',
                $record->attendance_date?->format('d-m-Y') ?? $parsedDate->format('d-m-Y'),
                $record->check_in_at ? $record->check_in_at->format('h:i A') : '—',
                $checkInRemark,
                $record->check_out_at ? $record->check_out_at->format('h:i A') : 'In progress',
                $checkOutRemark,
                $record->working_hours_formatted ?? '0h 0m',
                ucfirst(str_replace('_', ' ', $record->attendance_status)),
                $faceText,
                $geofenceText,
                ucfirst(str_replace('_', ' ', $record->verification_status ?? 'pending')),
            ];
        }

        $filename = 'Attendance_Report_'.$parsedDate->format('d-m-Y').'.xlsx';

        return $excelService->download($filename, 'Daily Attendance', $headers, $rows, $columnWidths);
    }

    /**
     * Ensure the authenticated user may access the given attendance record.
     */
    protected function ensureCanAccessRecord(AttendanceRecord $record): void
    {
        $currentUser = Auth::user();
        if ($this->canViewAllAttendance($currentUser)) {
            return;
        }

        $ownEmployee = $currentUser ? $this->resolveOwnEmployee($currentUser) : null;
        if (! $ownEmployee || (int) $record->employee_id !== (int) $ownEmployee->id) {
            abort(403, 'Unauthorized to view another employee\'s attendance record.');
        }
    }

    /**
     * Show detailed attendance record modal data (AJAX).
     */
    public function showRecord(AttendanceRecord $record): JsonResponse
    {
        $this->ensureCanAccessRecord($record);

        $record->load(['employee.company', 'employee.department', 'employee.role', 'location', 'shift', 'punches', 'adjustments.requestedBy', 'adjustments.approvedBy']);

        $record->recheckGeofenceAgainstLocation();

        $distMeters = null;
        if ($record->location && $record->location->latitude !== null && $record->location->longitude !== null && $record->check_in_latitude !== null && $record->check_in_longitude !== null) {
            $distMeters = round(Location::calculateDistanceInMeters(
                (float) $record->location->latitude,
                (float) $record->location->longitude,
                (float) $record->check_in_latitude,
                (float) $record->check_in_longitude
            ), 1);
        }

        return response()->json([
            'success' => true,
            'record' => [
                'id' => $record->id,
                'employee_code' => $record->employee?->employee_code,
                'full_name' => $record->employee?->full_name,
                'company_name' => $record->employee?->company?->name,
                'location_name' => $record->location?->name ?? 'Head Office',
                'location_lat' => $record->location?->latitude,
                'location_lng' => $record->location?->longitude,
                'geofence_radius' => $record->location?->geofence_radius_meters ?? 100,
                'shift_name' => $record->shift?->name,
                'shift_timings' => $record->shift ? $record->shift->formatted_timings : '—',
                'attendance_date' => $record->attendance_date->format('d M Y'),
                'check_in_at' => $record->check_in_at?->format('h:i A'),
                'check_out_at' => $record->check_out_at?->format('h:i A'),
                'check_in_lat' => $record->check_in_latitude,
                'check_in_lng' => $record->check_in_longitude,
                'check_out_lat' => $record->check_out_latitude,
                'check_out_lng' => $record->check_out_longitude,
                'check_in_photo_url' => $record->check_in_photo_path ? route('attendance.photo', [$record, 'check_in']) : null,
                'check_out_photo_url' => $record->check_out_photo_path ? route('attendance.photo', [$record, 'check_out']) : null,
                'working_hours' => $record->working_hours_formatted,
                'overtime_hours' => $record->overtime_formatted,
                'late_duration' => $record->late_formatted,
                'early_duration' => $record->early_formatted,
                'status' => ucfirst(str_replace('_', ' ', $record->attendance_status)),
                'status_badge' => $record->status_badge_classes,
                'verification_status' => $record->verification_status,
                'verification_status_label' => $record->verification_status_label,
                'face_verification_status' => $record->face_verification_status ?? 'verified',
                'face_verified_at' => $record->face_verified_at?->format('h:i A'),
                'distance_meters' => $distMeters,
                'punches' => $record->punches->map(fn ($p) => [
                    'type' => strtoupper($p->punch_type),
                    'time' => $p->punched_at->format('h:i:s A'),
                    'photo_url' => $p->photo_path ? route('attendance.photo', [$record, $p->punch_type]) : null,
                    'geofence_verified' => $p->is_geofence_verified,
                    'is_face_verified' => (bool) $p->is_face_verified,
                    'face_similarity_score' => $p->face_similarity_score !== null ? round($p->face_similarity_score * 100, 1).'%' : '—',
                    'device_verified' => $p->is_device_verified,
                    'ip' => $p->ip_address,
                ]),
                'adjustments' => $record->adjustments->map(fn ($a) => [
                    'reason' => $a->reason,
                    'status' => ucfirst($a->status),
                    'requested_by' => $a->requestedBy?->name ?? 'HR',
                    'approved_by' => $a->approvedBy?->name ?? '—',
                    'actioned_at' => $a->actioned_at?->format('d M Y, h:i A') ?? 'Pending',
                ]),
            ],
        ]);
    }

    /**
     * Securely stream private webcam selfie image.
     */
    public function viewPhoto(AttendanceRecord $record, string $type): BinaryFileResponse
    {
        $this->ensureCanAccessRecord($record);

        $path = ($type === 'check_out') ? $record->check_out_photo_path : $record->check_in_photo_path;

        if (! $path || ! Storage::disk('local')->exists($path)) {
            abort(404, 'Attendance photograph not found.');
        }

        return response()->file(Storage::disk('local')->path($path), [
            'Content-Type' => 'image/jpeg',
            'Cache-Control' => 'private, no-cache, must-revalidate',
        ]);
    }

    /**
     * Submit manual attendance adjustment request.
     */
    public function adjustRecord(Request $request, AttendanceRecord $record): RedirectResponse
    {
        $validated = $request->validate([
            'new_check_in_at' => 'nullable|string',
            'new_check_out_at' => 'nullable|string',
            'new_status' => 'required|in:present,late,half_day,absent,on_leave,holiday,weekly_off',
            'reason' => 'required|string|max:255',
            'remarks' => 'nullable|string|max:255',
        ]);

        $dateStr = $record->attendance_date->toDateString();
        $newCheckIn = ! empty($validated['new_check_in_at']) ? Carbon::parse($dateStr.' '.$validated['new_check_in_at']) : $record->check_in_at;
        $newCheckOut = ! empty($validated['new_check_out_at']) ? Carbon::parse($dateStr.' '.$validated['new_check_out_at']) : $record->check_out_at;

        DB::transaction(function () use ($record, $newCheckIn, $newCheckOut, $validated): void {
            AttendanceAdjustment::create([
                'company_id' => $record->company_id,
                'attendance_record_id' => $record->id,
                'employee_id' => $record->employee_id,
                'requested_by' => Auth::id(),
                'approved_by' => Auth::id(), // Auto-approved if created by HR/Admin
                'previous_check_in_at' => $record->check_in_at,
                'new_check_in_at' => $newCheckIn,
                'previous_check_out_at' => $record->check_out_at,
                'new_check_out_at' => $newCheckOut,
                'previous_status' => $record->attendance_status,
                'new_status' => $validated['new_status'],
                'reason' => $validated['reason'],
                'remarks' => $validated['remarks'] ?? null,
                'status' => 'approved',
                'actioned_at' => Carbon::now(),
            ]);

            // Re-calculate working hours if check_in and check_out both present
            $totalWorkingMinutes = $record->total_working_minutes;
            if ($newCheckIn && $newCheckOut) {
                $totalWorkingMinutes = (int) $newCheckIn->diffInMinutes($newCheckOut);
            }

            $record->update([
                'check_in_at' => $newCheckIn,
                'check_out_at' => $newCheckOut,
                'attendance_status' => $validated['new_status'],
                'total_working_minutes' => $totalWorkingMinutes,
                'verification_status' => 'manual_override',
                'notes' => 'Adjusted by '.Auth::user()->name.': '.$validated['reason'],
            ]);
        });

        return redirect()->back()
            ->with('success', "Attendance record for {$record->employee?->full_name} adjusted successfully.");
    }

    /**
     * Attendance Adjustments and Approvals queue view.
     */
    public function adjustmentsIndex(Request $request): View
    {
        $currentUser = Auth::user();
        $isMultiCompany = $currentUser->canManageAllCompanies();
        $tenantId = app(CompanyContext::class)->companyId();

        $adjustments = AttendanceAdjustment::with(['employee.company', 'attendanceRecord', 'requestedBy', 'approvedBy'])
            ->when(! $isMultiCompany, fn ($q) => $q->where('company_id', $tenantId))
            ->latest('id')
            ->paginate(15);

        return view('attendance.adjustments.index', [
            'adjustments' => $adjustments,
            'isMultiCompany' => $isMultiCompany,
        ]);
    }

    /**
     * Monthly Attendance Register & Salary Calculation Report.
     */
    public function monthlyReport(Request $request): View
    {
        $currentUser = Auth::user();
        $context = app(CompanyContext::class);
        $accessibleIds = $currentUser->isSuperAdmin()
            ? Company::where('is_active', true)->pluck('id')->all()
            : $context->accessibleCompanyIds();
        $isMultiCompany = $currentUser->isSuperAdmin() || $context->isConsolidated();

        $year = (int) $request->query('year', Carbon::now()->year);
        $month = (int) $request->query('month', Carbon::now()->month);
        $requestedCompanyId = is_numeric($request->query('company_id')) ? (int) $request->query('company_id') : null;
        $companyId = $currentUser->isSuperAdmin()
            ? ($requestedCompanyId ?: (int) ($currentUser->company_id ?: (Company::where('is_default', true)->value('id') ?: Company::query()->value('id'))))
            : ($context->companyId()
                ?? ($requestedCompanyId && in_array($requestedCompanyId, $accessibleIds, true)
                    ? $requestedCompanyId
                    : ($currentUser->company_id && in_array((int) $currentUser->company_id, $accessibleIds, true)
                        ? (int) $currentUser->company_id
                        : (int) ($accessibleIds[0] ?? 0))));
        $locationId = $request->query('location_id') ? (int) $request->query('location_id') : null;
        $departmentId = $request->query('department_id') ? (int) $request->query('department_id') : null;

        $company = Company::whereKey($companyId)->firstOrFail();

        $reportData = $this->attendanceService->getMonthlySalaryReport(
            $company,
            $year,
            $month,
            $locationId,
            $departmentId
        );

        $companies = Company::whereIn('id', $accessibleIds)
            ->where('is_active', true)
            ->orderByDesc('is_default')
            ->orderBy('name')
            ->get();

        $locations = Location::where('is_active', true)
            ->whereHas('companies', fn ($q) => $q->where('companies.id', $company->id))
            ->orderBy('name')
            ->get();

        $departments = Department::where('is_active', true)
            ->where('company_id', $company->id)
            ->orderBy('name')
            ->get();

        return view('attendance.reports.monthly', [
            'company' => $company,
            'year' => $year,
            'month' => $month,
            'reportData' => $reportData,
            'companies' => $companies,
            'locations' => $locations,
            'departments' => $departments,
            'selectedLocationId' => $locationId,
            'selectedDeptId' => $departmentId,
            'isMultiCompany' => $isMultiCompany,
        ]);
    }

    /**
     * Export Monthly Attendance Summary for Salary Calculation (CSV).
     */
    public function exportMonthlyReport(Request $request): StreamedResponse
    {
        $currentUser = Auth::user();
        $context = app(CompanyContext::class);
        $accessibleIds = $currentUser->isSuperAdmin()
            ? Company::where('is_active', true)->pluck('id')->all()
            : $context->accessibleCompanyIds();

        $year = (int) $request->query('year', Carbon::now()->year);
        $month = (int) $request->query('month', Carbon::now()->month);
        $requestedCompanyId = is_numeric($request->query('company_id')) ? (int) $request->query('company_id') : null;
        $companyId = $currentUser->isSuperAdmin()
            ? ($requestedCompanyId ?: (int) ($currentUser->company_id ?: (Company::where('is_default', true)->value('id') ?: Company::query()->value('id'))))
            : ($context->companyId()
                ?? ($requestedCompanyId && in_array($requestedCompanyId, $accessibleIds, true)
                    ? $requestedCompanyId
                    : ($currentUser->company_id && in_array((int) $currentUser->company_id, $accessibleIds, true)
                        ? (int) $currentUser->company_id
                        : (int) ($accessibleIds[0] ?? 0))));
        $locationId = $request->query('location_id') ? (int) $request->query('location_id') : null;
        $departmentId = $request->query('department_id') ? (int) $request->query('department_id') : null;

        $company = Company::findOrFail($companyId);
        $reportData = $this->attendanceService->getMonthlySalaryReport($company, $year, $month, $locationId, $departmentId);

        $filename = "attendance_payroll_summary_{$company->slug}_{$year}_{$month}.csv";

        return response()->streamDownload(function () use ($reportData, $company): void {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, [
                'HighbrowHR — Monthly Attendance & Payroll Report',
                $company->name,
                $reportData['month_label'],
            ]);
            fputcsv($handle, []);
            fputcsv($handle, [
                'Employee Code',
                'Employee Name',
                'Department',
                'Designation / Role',
                'Location / Shop',
                'Calendar Days',
                'Working Days',
                'Present Days',
                'Absent Days',
                'Half Days',
                'Late Arrivals',
                'Early Checkouts',
                'Weekly Offs',
                'Holidays',
                'Total Working Hours',
                'Overtime Hours',
                'Missing Punches',
                'Monthly Gross Salary (INR)',
                'Payable Days',
                'Loss of Pay Deduction (INR)',
                'Calculated Net Salary (INR)',
            ]);

            foreach ($reportData['employees'] as $row) {
                fputcsv($handle, [
                    $row['employee_code'],
                    $row['full_name'],
                    $row['department_name'],
                    $row['role_name'],
                    $row['location_name'],
                    $row['calendar_days'],
                    $row['standard_working_days'],
                    $row['present_days'],
                    $row['absent_days'],
                    $row['half_days'],
                    $row['late_days'],
                    $row['early_departures'],
                    $row['weekly_offs'],
                    $row['holidays'],
                    $row['total_working_hours'],
                    $row['overtime_hours'],
                    $row['missing_punches'],
                    number_format($row['gross_salary'] ?? 0, 2, '.', ''),
                    $row['payable_days'] ?? 0,
                    number_format($row['deduction_amount'] ?? 0, 2, '.', ''),
                    number_format($row['calculated_salary'] ?? 0, 2, '.', ''),
                ]);
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ]);
    }
}
