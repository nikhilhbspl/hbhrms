<?php

namespace App\Http\Controllers;

use App\Models\Company;
use App\Models\Department;
use App\Support\CompanyContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class DepartmentController extends Controller
{
    /**
     * Display a listing of departments with user and employee counts.
     */
    public function index(Request $request): View
    {
        $this->authorize('viewAny', Department::class);

        $currentUser = Auth::user();
        $context = app(CompanyContext::class);
        $requestedCompanyId = is_numeric($request->query('company_id')) ? (int) $request->query('company_id') : null;
        $effectiveCompanyIds = $currentUser->isSuperAdmin()
            ? ($requestedCompanyId ? [$requestedCompanyId] : [])
            : $context->filterCompanyIds($requestedCompanyId);

        $search = $request->query('search');
        $statusFilter = $request->query('status');

        $query = Department::query()
            ->withCount(['users', 'employees', 'candidates']);

        if (! empty($effectiveCompanyIds)) {
            $query->whereIn('company_id', $effectiveCompanyIds);
        }

        if ($search) {
            $query->where(function ($q) use ($search): void {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('code', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%");
            });
        }

        if ($statusFilter !== null && $statusFilter !== '') {
            $query->where('is_active', $statusFilter === 'active' || $statusFilter === '1');
        }

        $departments = $query->orderBy('name')->paginate(12)->withQueryString();

        $statsBase = Department::query()->when(! empty($effectiveCompanyIds), fn ($q) => $q->whereIn('company_id', $effectiveCompanyIds));
        $stats = [
            'total' => (clone $statsBase)->count(),
            'active' => (clone $statsBase)->where('is_active', true)->count(),
            'inactive' => (clone $statsBase)->where('is_active', false)->count(),
            'total_members' => (clone $statsBase)->withCount('users')->get()->sum('users_count'),
        ];

        return view('masters.departments.index', compact('departments', 'stats', 'search', 'statusFilter'));
    }

    /**
     * Show the form for creating a new department.
     */
    public function create(): View
    {
        $this->authorize('create', Department::class);

        $currentUser = Auth::user();
        $companies = $currentUser->isSuperAdmin() ? Company::orderBy('name')->get() : collect();

        return view('masters.departments.create', compact('companies'));
    }

    /**
     * Store a newly created department in storage.
     */
    public function store(Request $request): RedirectResponse
    {
        $this->authorize('create', Department::class);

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
            'name' => [
                'required',
                'string',
                'max:150',
                Rule::unique('departments', 'name')->where(function ($q) use ($targetCompanyId): void {
                    $q->where('company_id', $targetCompanyId);
                }),
            ],
            'code' => ['nullable', 'string', 'max:50'],
            'description' => ['nullable', 'string', 'max:500'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $dept = Department::create([
            'company_id' => $targetCompanyId,
            'name' => trim($validated['name']),
            'code' => ! empty($validated['code']) ? strtoupper(trim($validated['code'])) : null,
            'description' => $validated['description'] ?? null,
            'is_active' => (bool) ($validated['is_active'] ?? true),
        ]);

        return redirect()->route('departments.index')
            ->with('success', "Department '{$dept->name}' created successfully.");
    }

    /**
     * Display the specified department with assigned members.
     */
    public function show(Department $department): View
    {
        $this->authorize('view', $department);

        $department->load(['users', 'employees', 'candidates']);

        return view('masters.departments.show', compact('department'));
    }

    /**
     * Show the form for editing the specified department.
     */
    public function edit(Department $department): View
    {
        $this->authorize('update', $department);

        return view('masters.departments.edit', compact('department'));
    }

    /**
     * Update the specified department in storage.
     */
    public function update(Request $request, Department $department): RedirectResponse
    {
        $this->authorize('update', $department);

        $targetCompanyId = (int) $department->company_id;

        $validated = $request->validate([
            'name' => [
                'required',
                'string',
                'max:150',
                Rule::unique('departments', 'name')
                    ->where(fn ($q) => $q->where('company_id', $targetCompanyId))
                    ->ignore($department->id),
            ],
            'code' => ['nullable', 'string', 'max:50'],
            'description' => ['nullable', 'string', 'max:500'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $department->update([
            'name' => trim($validated['name']),
            'code' => ! empty($validated['code']) ? strtoupper(trim($validated['code'])) : null,
            'description' => $validated['description'] ?? null,
            'is_active' => (bool) ($validated['is_active'] ?? true),
        ]);

        return redirect()->route('departments.index')
            ->with('success', "Department '{$department->name}' was successfully updated.");
    }

    /**
     * Toggle active/inactive status of a department.
     */
    public function toggleStatus(Department $department): RedirectResponse
    {
        $this->authorize('toggleStatus', $department);

        $department->update(['is_active' => ! $department->is_active]);
        $statusStr = $department->is_active ? 'activated' : 'deactivated';

        return redirect()->back()->with('success', "Department '{$department->name}' has been {$statusStr}.");
    }

    /**
     * Remove the specified department from storage if unassigned.
     */
    public function destroy(Department $department): RedirectResponse
    {
        $this->authorize('delete', $department);

        $usersCount = $department->users()->count();
        $employeesCount = $department->employees()->count();
        $candidatesCount = $department->candidates()->count();
        $totalAssigned = $usersCount + $employeesCount + $candidatesCount;

        if ($totalAssigned > 0) {
            return redirect()->back()->with('error', "Cannot delete department '{$department->name}' because it has {$totalAssigned} assigned user(s)/employee(s)/candidate(s). Deactivate it instead.");
        }

        $name = $department->name;
        $department->delete();

        return redirect()->route('departments.index')
            ->with('success', "Department '{$name}' was permanently deleted.");
    }
}
