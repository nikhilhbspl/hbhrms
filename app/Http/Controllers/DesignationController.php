<?php

namespace App\Http\Controllers;

use App\Models\Company;
use App\Models\Department;
use App\Models\Designation;
use App\Support\CompanyContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class DesignationController extends Controller
{
    /**
     * Display a listing of designations with assigned employee and candidate headcounts.
     */
    public function index(Request $request): View
    {
        $this->authorize('viewAny', Designation::class);

        $currentUser = Auth::user();
        $context = app(CompanyContext::class);
        $requestedCompanyId = is_numeric($request->query('company_id')) ? (int) $request->query('company_id') : null;
        $effectiveCompanyIds = $currentUser->isSuperAdmin()
            ? ($requestedCompanyId ? [$requestedCompanyId] : [])
            : $context->filterCompanyIds($requestedCompanyId);

        $search = $request->query('search');
        $deptFilter = $request->query('department_id');
        $statusFilter = $request->query('status');

        $query = Designation::query()
            ->with(['company', 'department'])
            ->withCount(['employees', 'candidates']);

        if (! empty($effectiveCompanyIds)) {
            $query->whereIn('company_id', $effectiveCompanyIds);
        }

        if ($search) {
            $query->where(function ($q) use ($search): void {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('code', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%");
            });
        }

        if ($deptFilter) {
            $query->where('department_id', $deptFilter);
        }

        if ($statusFilter !== null && $statusFilter !== '') {
            $query->where('is_active', $statusFilter === 'active' || $statusFilter === '1');
        }

        $designations = $query->orderBy('title')->paginate(15)->withQueryString();

        $statsBase = Designation::query()
            ->when(! empty($effectiveCompanyIds), fn ($q) => $q->whereIn('company_id', $effectiveCompanyIds));

        $stats = [
            'total' => (clone $statsBase)->count(),
            'active' => (clone $statsBase)->where('is_active', true)->count(),
            'inactive' => (clone $statsBase)->where('is_active', false)->count(),
            'total_assigned_employees' => (clone $statsBase)->withCount('employees')->get()->sum('employees_count'),
        ];

        $departments = Department::query()
            ->when(! empty($effectiveCompanyIds), fn ($q) => $q->whereIn('company_id', $effectiveCompanyIds))
            ->orderBy('name')
            ->get();

        return view('masters.designations.index', compact(
            'designations',
            'stats',
            'departments',
            'search',
            'deptFilter',
            'statusFilter'
        ));
    }

    /**
     * Show the form for creating a new designation.
     */
    public function create(): View
    {
        $this->authorize('create', Designation::class);

        $currentUser = Auth::user();
        $context = app(CompanyContext::class);
        $allowedCompanyIds = $currentUser->isSuperAdmin()
            ? Company::where('is_active', true)->pluck('id')->all()
            : ($context->companyId() ? [$context->companyId()] : $context->accessibleCompanyIds());

        $companies = $currentUser->isSuperAdmin()
            ? Company::where('is_active', true)->orderBy('name')->get()
            : collect();

        $departments = Department::query()
            ->when(! empty($allowedCompanyIds), fn ($q) => $q->whereIn('company_id', $allowedCompanyIds))
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        return view('masters.designations.create', compact('companies', 'departments'));
    }

    /**
     * Store a newly created designation in storage.
     */
    public function store(Request $request): RedirectResponse
    {
        $this->authorize('create', Designation::class);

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
            'title' => [
                'required',
                'string',
                'max:150',
                Rule::unique('designations', 'title')->where(fn ($q) => $q->where('company_id', $targetCompanyId)),
            ],
            'department_id' => ['nullable', 'exists:departments,id'],
            'code' => ['nullable', 'string', 'max:50'],
            'description' => ['nullable', 'string', 'max:500'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $designation = Designation::create([
            'company_id' => $targetCompanyId,
            'department_id' => $validated['department_id'] ?? null,
            'title' => trim($validated['title']),
            'code' => ! empty($validated['code']) ? strtoupper(trim($validated['code'])) : null,
            'description' => $validated['description'] ?? null,
            'is_active' => (bool) ($validated['is_active'] ?? true),
        ]);

        return redirect()->route('designations.index')
            ->with('success', "Designation '{$designation->title}' created successfully.");
    }

    /**
     * Show the form for editing the specified designation.
     */
    public function edit(Designation $designation): View
    {
        $this->authorize('update', $designation);

        $departments = Department::where('company_id', $designation->company_id)
            ->orderBy('name')
            ->get();

        return view('masters.designations.edit', compact('designation', 'departments'));
    }

    /**
     * Update the specified designation in storage.
     */
    public function update(Request $request, Designation $designation): RedirectResponse
    {
        $this->authorize('update', $designation);

        $targetCompanyId = (int) $designation->company_id;

        $validated = $request->validate([
            'title' => [
                'required',
                'string',
                'max:150',
                Rule::unique('designations', 'title')
                    ->where(fn ($q) => $q->where('company_id', $targetCompanyId))
                    ->ignore($designation->id),
            ],
            'department_id' => ['nullable', 'exists:departments,id'],
            'code' => ['nullable', 'string', 'max:50'],
            'description' => ['nullable', 'string', 'max:500'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $designation->update([
            'title' => trim($validated['title']),
            'department_id' => $validated['department_id'] ?? null,
            'code' => ! empty($validated['code']) ? strtoupper(trim($validated['code'])) : null,
            'description' => $validated['description'] ?? null,
            'is_active' => (bool) ($validated['is_active'] ?? true),
        ]);

        return redirect()->route('designations.index')
            ->with('success', "Designation '{$designation->title}' updated successfully.");
    }

    /**
     * Toggle active/inactive status of a designation.
     */
    public function toggleStatus(Designation $designation): RedirectResponse
    {
        $this->authorize('update', $designation);

        $designation->update(['is_active' => ! $designation->is_active]);
        $statusStr = $designation->is_active ? 'activated' : 'deactivated';

        return redirect()->back()
            ->with('success', "Designation '{$designation->title}' has been {$statusStr}.");
    }

    /**
     * Remove the specified designation from storage if unassigned.
     */
    public function destroy(Designation $designation): RedirectResponse
    {
        $this->authorize('delete', $designation);

        $assignedCount = $designation->employees()->count() + $designation->candidates()->count();
        if ($assignedCount > 0) {
            return redirect()->back()
                ->with('error', "Cannot delete designation '{$designation->title}' because it has {$assignedCount} assigned employee(s)/candidate(s). Deactivate it instead.");
        }

        $title = $designation->title;
        $designation->delete();

        return redirect()->route('designations.index')
            ->with('success', "Designation '{$title}' was permanently deleted.");
    }
}
