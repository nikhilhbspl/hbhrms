<?php

namespace App\Http\Controllers;

use App\Models\Company;
use App\Models\Employee;
use App\Models\EmployeeShift;
use App\Models\EmployeeShiftAssignment;
use App\Models\Location;
use App\Support\CompanyContext;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ShiftController extends Controller
{
    /**
     * Display a listing of shifts and employee assignments.
     */
    public function index(Request $request): View
    {
        $currentUser = Auth::user();
        $context = app(CompanyContext::class);
        $accessibleIds = $currentUser->isSuperAdmin()
            ? Company::where('is_active', true)->pluck('id')->all()
            : $context->accessibleCompanyIds();
        $isMultiCompany = $currentUser->isSuperAdmin() || $context->isConsolidated();

        $search = $request->query('search');
        $rawCompanyFilter = $request->query('company_id');
        $requestedCompanyId = is_numeric($rawCompanyFilter) ? (int) $rawCompanyFilter : null;
        $effectiveIds = $currentUser->isSuperAdmin()
            ? ($requestedCompanyId ? [$requestedCompanyId] : $accessibleIds)
            : $context->filterCompanyIds($requestedCompanyId);
        $companyFilter = $currentUser->isSuperAdmin()
            ? $rawCompanyFilter
            : ($context->companyId() !== null
                ? $context->companyId()
                : ($requestedCompanyId && in_array($requestedCompanyId, $accessibleIds, true) ? $requestedCompanyId : 'all'));

        $query = EmployeeShift::with(['company', 'location'])
            ->withCount(['assignments', 'attendanceRecords'])
            ->whereIn('company_id', $effectiveIds);

        if ($search) {
            $query->where(function ($q) use ($search): void {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('code', 'like', "%{$search}%");
            });
        }

        $shifts = $query->orderBy('name')->paginate(15)->withQueryString();

        $companies = Company::whereIn('id', $accessibleIds)
            ->where('is_active', true)
            ->orderByDesc('is_default')
            ->orderBy('name')
            ->get();

        // Recent shift assignments
        $recentAssignments = EmployeeShiftAssignment::with(['employee.company', 'employee.department', 'shift'])
            ->whereIn('company_id', $effectiveIds)
            ->latest('id')
            ->limit(10)
            ->get();

        $employees = Employee::where('employment_status', 'active')
            ->whereIn('company_id', $effectiveIds)
            ->when($isMultiCompany && $companyFilter && $companyFilter !== 'all', fn ($q) => $q->where('company_id', $companyFilter))
            ->orderBy('first_name')
            ->get();

        return view('attendance.shifts.index', [
            'shifts' => $shifts,
            'companies' => $companies,
            'recentAssignments' => $recentAssignments,
            'employees' => $employees,
            'selectedCompanyId' => $companyFilter,
            'search' => $search,
            'isMultiCompany' => $isMultiCompany,
        ]);
    }

    /**
     * Show the form for creating a new shift.
     */
    public function create(): View
    {
        $currentUser = Auth::user();
        $context = app(CompanyContext::class);
        $accessibleIds = $currentUser->isSuperAdmin()
            ? Company::where('is_active', true)->pluck('id')->all()
            : ($context->companyId() ? [$context->companyId()] : $context->accessibleCompanyIds());
        $isMultiCompany = $currentUser->isSuperAdmin() || $context->isConsolidated();

        $companies = Company::whereIn('id', $accessibleIds)
            ->where('is_active', true)
            ->orderByDesc('is_default')
            ->orderBy('name')
            ->get();

        $locations = Location::where('is_active', true)
            ->when(! $currentUser->isSuperAdmin(), fn ($q) => $q->whereHas('companies', fn ($sub) => $sub->whereIn('companies.id', $accessibleIds)))
            ->orderBy('name')
            ->get();

        return view('attendance.shifts.create', [
            'companies' => $companies,
            'locations' => $locations,
            'isMultiCompany' => $isMultiCompany,
        ]);
    }

    /**
     * Store a newly created shift.
     */
    public function store(Request $request): RedirectResponse
    {
        $currentUser = Auth::user();
        $context = app(CompanyContext::class);
        $allowedCompanyIds = $currentUser->isSuperAdmin()
            ? Company::where('is_active', true)->pluck('id')->all()
            : ($context->companyId() ? [$context->companyId()] : $context->accessibleCompanyIds());
        $requestedCompanyId = $request->filled('company_id') ? (int) $request->input('company_id') : null;
        $targetCompanyId = ($requestedCompanyId && in_array($requestedCompanyId, $allowedCompanyIds, true))
            ? $requestedCompanyId
            : ($context->companyId() ?? (int) ($currentUser->company_id ?: ($allowedCompanyIds[0] ?? 0)));

        $validated = $request->validate([
            'company_id' => ['required', Rule::in([$targetCompanyId]), Rule::exists('companies', 'id')],
            'location_id' => ['nullable', Rule::exists('company_locations', 'location_id')->where('company_id', $targetCompanyId)],
            'name' => 'required|string|max:100',
            'code' => 'required|string|max:50',
            'start_time' => 'required|string',
            'end_time' => 'required|string',
            'grace_period_minutes' => 'required|integer|min:0|max:120',
            'break_duration_minutes' => 'required|integer|min:0|max:180',
            'half_day_hours' => 'required|numeric|min:1|max:12',
            'full_day_hours' => 'required|numeric|min:4|max:16',
            'is_overnight' => 'boolean',
            'weekly_offs' => 'required|array|min:1',
            'weekly_offs.*' => 'in:Monday,Tuesday,Wednesday,Thursday,Friday,Saturday,Sunday',
            'is_active' => 'boolean',
        ]);

        $startTime = Carbon::parse($validated['start_time'])->format('H:i:s');
        $endTime = Carbon::parse($validated['end_time'])->format('H:i:s');

        $shift = EmployeeShift::create([
            'company_id' => $validated['company_id'],
            'location_id' => $validated['location_id'] ?? null,
            'name' => trim($validated['name']),
            'code' => strtoupper(trim($validated['code'])),
            'start_time' => $startTime,
            'end_time' => $endTime,
            'grace_period_minutes' => $validated['grace_period_minutes'],
            'break_duration_minutes' => $validated['break_duration_minutes'],
            'half_day_hours' => $validated['half_day_hours'],
            'full_day_hours' => $validated['full_day_hours'],
            'is_overnight' => $request->boolean('is_overnight', false),
            'weekly_offs' => $validated['weekly_offs'],
            'is_active' => $request->boolean('is_active', true),
        ]);

        return redirect()->route('attendance.shifts.index', ['company_id' => $shift->company_id])
            ->with('success', "Shift '{$shift->name}' created successfully.");
    }

    /**
     * Show the form for editing the specified shift.
     */
    public function edit(EmployeeShift $shift): View
    {
        $currentUser = Auth::user();
        $context = app(CompanyContext::class);
        $accessibleIds = $currentUser->isSuperAdmin()
            ? Company::where('is_active', true)->pluck('id')->all()
            : ($context->companyId() ? [$context->companyId()] : $context->accessibleCompanyIds());
        $isMultiCompany = $currentUser->isSuperAdmin() || $context->isConsolidated();

        $companies = Company::whereIn('id', $accessibleIds)
            ->where('is_active', true)
            ->orderByDesc('is_default')
            ->orderBy('name')
            ->get();

        $locations = Location::where('is_active', true)
            ->when(! $currentUser->isSuperAdmin(), fn ($q) => $q->whereHas('companies', fn ($sub) => $sub->whereIn('companies.id', $accessibleIds)))
            ->orderBy('name')
            ->get();

        return view('attendance.shifts.edit', [
            'shift' => $shift,
            'companies' => $companies,
            'locations' => $locations,
            'isMultiCompany' => $isMultiCompany,
        ]);
    }

    /**
     * Update the specified shift.
     */
    public function update(Request $request, EmployeeShift $shift): RedirectResponse
    {
        $currentUser = Auth::user();
        $context = app(CompanyContext::class);
        $allowedCompanyIds = $currentUser->isSuperAdmin()
            ? Company::where('is_active', true)->pluck('id')->all()
            : ($context->companyId() ? [$context->companyId()] : $context->accessibleCompanyIds());
        $requestedCompanyId = $request->filled('company_id') ? (int) $request->input('company_id') : null;
        $targetCompanyId = ($requestedCompanyId && in_array($requestedCompanyId, $allowedCompanyIds, true))
            ? $requestedCompanyId
            : ($context->companyId() ?? (int) ($currentUser->company_id ?: ($allowedCompanyIds[0] ?? 0)));

        $validated = $request->validate([
            'company_id' => ['required', Rule::in([$targetCompanyId]), Rule::exists('companies', 'id')],
            'location_id' => ['nullable', Rule::exists('company_locations', 'location_id')->where('company_id', $targetCompanyId)],
            'name' => 'required|string|max:100',
            'code' => 'required|string|max:50',
            'start_time' => 'required|string',
            'end_time' => 'required|string',
            'grace_period_minutes' => 'required|integer|min:0|max:120',
            'break_duration_minutes' => 'required|integer|min:0|max:180',
            'half_day_hours' => 'required|numeric|min:1|max:12',
            'full_day_hours' => 'required|numeric|min:4|max:16',
            'is_overnight' => 'boolean',
            'weekly_offs' => 'required|array|min:1',
            'weekly_offs.*' => 'in:Monday,Tuesday,Wednesday,Thursday,Friday,Saturday,Sunday',
            'is_active' => 'boolean',
        ]);

        $startTime = Carbon::parse($validated['start_time'])->format('H:i:s');
        $endTime = Carbon::parse($validated['end_time'])->format('H:i:s');

        $shift->update([
            'company_id' => $validated['company_id'],
            'location_id' => $validated['location_id'] ?? null,
            'name' => trim($validated['name']),
            'code' => strtoupper(trim($validated['code'])),
            'start_time' => $startTime,
            'end_time' => $endTime,
            'grace_period_minutes' => $validated['grace_period_minutes'],
            'break_duration_minutes' => $validated['break_duration_minutes'],
            'half_day_hours' => $validated['half_day_hours'],
            'full_day_hours' => $validated['full_day_hours'],
            'is_overnight' => $request->boolean('is_overnight', false),
            'weekly_offs' => $validated['weekly_offs'],
            'is_active' => $request->boolean('is_active', true),
        ]);

        return redirect()->route('attendance.shifts.index', ['company_id' => $shift->company_id])
            ->with('success', "Shift '{$shift->name}' updated successfully.");
    }

    /**
     * Assign a shift to an employee.
     */
    public function assign(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'employee_id' => 'required|exists:employees,id',
            'shift_id' => 'required|exists:employee_shifts,id',
            'effective_from' => 'required|date',
            'effective_to' => 'nullable|date|after_or_equal:effective_from',
        ]);

        $employee = Employee::findOrFail($validated['employee_id']);
        $shift = EmployeeShift::findOrFail($validated['shift_id']);

        // Deactivate previous active assignment overlapping with effective_from
        EmployeeShiftAssignment::where('employee_id', $employee->id)
            ->where('is_active', true)
            ->update(['is_active' => false, 'effective_to' => Carbon::parse($validated['effective_from'])->subDay()->toDateString()]);

        EmployeeShiftAssignment::create([
            'company_id' => $employee->company_id,
            'employee_id' => $employee->id,
            'shift_id' => $shift->id,
            'effective_from' => $validated['effective_from'],
            'effective_to' => $validated['effective_to'] ?? null,
            'is_active' => true,
        ]);

        return redirect()->back()
            ->with('success', "Assigned '{$shift->name}' to {$employee->full_name} effective from {$validated['effective_from']}.");
    }

    /**
     * Get the list of employees currently assigned to the given shift (AJAX).
     */
    public function employees(EmployeeShift $shift): JsonResponse
    {
        $currentUser = Auth::user();
        $isMultiCompany = $currentUser?->canManageAllCompanies() ?? false;
        $tenantId = $currentUser?->company_id;

        if (! $isMultiCompany && $shift->company_id !== $tenantId) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized access to this shift.',
            ], 403);
        }

        $shift->load(['company', 'location']);

        // 1. Explicit active shift assignments
        $assignments = EmployeeShiftAssignment::with([
            'employee.company',
            'employee.location',
            'employee.department',
            'employee.designation',
            'employee.role',
        ])
            ->where('shift_id', $shift->id)
            ->where('is_active', true)
            ->whereHas('employee', function ($q): void {
                $q->whereIn('employment_status', ['active', 'confirmed', 'probation', 'notice_period']);
            })
            ->latest('effective_from')
            ->get();

        $assignedEmployeeIds = $assignments->pluck('employee_id')->all();

        // Map assignments to formatted employee data
        $employeesList = $assignments->map(function ($assignment) {
            $emp = $assignment->employee;

            return [
                'id' => $emp?->id,
                'employee_code' => $emp?->employee_code ?? '—',
                'full_name' => $emp?->full_name ?? '—',
                'first_name' => $emp?->first_name ?? '',
                'last_name' => $emp?->last_name ?? '',
                'company_name' => $emp?->company?->name ?? '—',
                'location_name' => $emp?->location?->name ?? 'Corporate Head Office',
                'department_name' => $emp?->department?->name ?? '—',
                'designation_name' => $emp?->designation?->name ?? ($emp?->role?->name ?? '—'),
                'effective_from' => $assignment->effective_from ? $assignment->effective_from->format('d-m-Y') : '—',
                'effective_to' => $assignment->effective_to ? $assignment->effective_to->format('d-m-Y') : 'Indefinite',
            ];
        });

        // 2. Also check if any active employees are assigned directly via shift_id (fallback/factory compatibility)
        if (Schema::hasColumn('employees', 'shift_id')) {
            $directEmployees = Employee::with(['company', 'location', 'department', 'designation', 'role'])
                ->where('shift_id', $shift->id)
                ->whereIn('employment_status', ['active', 'confirmed', 'probation', 'notice_period'])
                ->whereNotIn('id', $assignedEmployeeIds)
                ->get()
                ->map(function ($emp) {
                    return [
                        'id' => $emp->id,
                        'employee_code' => $emp->employee_code ?? '—',
                        'full_name' => $emp->full_name ?? '—',
                        'first_name' => $emp->first_name ?? '',
                        'last_name' => $emp->last_name ?? '',
                        'company_name' => $emp->company?->name ?? '—',
                        'location_name' => $emp->location?->name ?? 'Corporate Head Office',
                        'department_name' => $emp->department?->name ?? '—',
                        'designation_name' => $emp->designation?->name ?? ($emp->role?->name ?? '—'),
                        'effective_from' => $emp->date_of_joining ? Carbon::parse($emp->date_of_joining)->format('d-m-Y') : '—',
                        'effective_to' => 'Indefinite',
                    ];
                });

            $employeesList = $employeesList->concat($directEmployees);
        }

        $employeesList = $employeesList->unique('id')->values();

        return response()->json([
            'success' => true,
            'shift' => [
                'id' => $shift->id,
                'name' => $shift->name,
                'code' => $shift->code,
                'timings' => $shift->formatted_timings,
                'company_name' => $shift->company?->name ?? '—',
                'location_name' => $shift->location?->name ?? 'All Company Locations',
                'is_overnight' => (bool) $shift->is_overnight,
                'total_assigned' => $employeesList->count(),
            ],
            'employees' => $employeesList,
        ]);
    }

    /**
     * Toggle shift active status.
     */
    public function toggleStatus(EmployeeShift $shift): RedirectResponse
    {
        $shift->is_active = ! $shift->is_active;
        $shift->save();

        $statusText = $shift->is_active ? 'activated' : 'deactivated';

        return redirect()->back()
            ->with('success', "Shift '{$shift->name}' has been {$statusText}.");
    }

    /**
     * Delete shift if not referenced by attendance records.
     */
    public function destroy(EmployeeShift $shift): RedirectResponse
    {
        if ($shift->attendanceRecords()->exists()) {
            return redirect()->back()
                ->with('error', "Cannot delete shift '{$shift->name}' because historical attendance records are linked to it.");
        }

        $name = $shift->name;
        $shift->assignments()->delete();
        $shift->delete();

        return redirect()->route('attendance.shifts.index')
            ->with('success', "Shift '{$name}' deleted successfully.");
    }
}
