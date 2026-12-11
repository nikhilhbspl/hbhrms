<?php

namespace App\Http\Controllers;

use App\Models\Company;
use App\Models\Location;
use App\Models\User;
use App\Support\CompanyContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class LocationController extends Controller
{
    /**
     * Display a listing of physical and company locations.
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

        $query = Location::query()
            ->with([
                'companies' => fn ($relation) => $relation->when(! $currentUser->isSuperAdmin(), fn ($sub) => $sub->where('companies.tenant_id', $currentUser->tenant_id)),
                'employees' => fn ($relation) => $relation->when(! $currentUser->isSuperAdmin() && ! empty($effectiveIds), fn ($sub) => $sub->whereIn('employees.company_id', $effectiveIds)),
                'devices' => fn ($relation) => $relation->when(! $currentUser->isSuperAdmin() && ! empty($effectiveIds), fn ($sub) => $sub->whereIn('attendance_devices.company_id', $effectiveIds)),
            ])
            ->withCount([
                'employees' => fn ($relation) => $relation->when(! $currentUser->isSuperAdmin() && ! empty($effectiveIds), fn ($sub) => $sub->whereIn('employees.company_id', $effectiveIds)),
                'devices' => fn ($relation) => $relation->when(! $currentUser->isSuperAdmin() && ! empty($effectiveIds), fn ($sub) => $sub->whereIn('attendance_devices.company_id', $effectiveIds)),
            ]);

        if ($currentUser->isSuperAdmin()) {
            if ($companyFilter && $companyFilter !== 'all') {
                $query->whereHas('companies', fn ($sub) => $sub->where('companies.id', $companyFilter));
            }
        } elseif (! empty($effectiveIds)) {
            $query->whereHas('companies', fn ($q) => $q->whereIn('companies.id', $effectiveIds));
        }

        if ($search) {
            $query->where(function ($q) use ($search): void {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('code', 'like', "%{$search}%")
                    ->orWhere('city', 'like', "%{$search}%")
                    ->orWhere('address', 'like', "%{$search}%");
            });
        }

        $locations = $query->orderBy('name')->paginate(15)->withQueryString();

        $companies = Company::whereIn('id', $accessibleIds)
            ->where('is_active', true)
            ->orderByDesc('is_default')
            ->orderBy('name')
            ->get();

        return view('attendance.locations.index', [
            'locations' => $locations,
            'companies' => $companies,
            'selectedCompanyId' => $companyFilter,
            'search' => $search,
            'isMultiCompany' => $isMultiCompany,
        ]);
    }

    /**
     * Show the form for creating a new location.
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

        return view('attendance.locations.create', [
            'companies' => $companies,
            'isMultiCompany' => $isMultiCompany,
        ]);
    }

    /**
     * Store a newly created location.
     */
    public function store(Request $request): RedirectResponse
    {
        $currentUser = Auth::user();

        $validated = $request->validate([
            'name' => 'required|string|max:150',
            'code' => 'required|string|max:50|unique:locations,code',
            'address' => 'nullable|string|max:255',
            'city' => 'nullable|string|max:100',
            'state' => 'nullable|string|max:100',
            'postal_code' => 'nullable|string|max:20',
            'latitude' => 'nullable|numeric|between:-90,90',
            'longitude' => 'nullable|numeric|between:-180,180',
            'geofence_radius_meters' => 'required|integer|min:20|max:5000',
            'company_ids' => 'required|array|min:1',
            'company_ids.*' => ['required', Rule::exists('companies', 'id')->where(function ($query) use ($currentUser): void {
                if (! $currentUser->isSuperAdmin()) {
                    if ($currentUser->canAccessAllTenantCompanies()) {
                        $query->where('tenant_id', $currentUser->tenant_id);
                    } else {
                        $query->where('id', app(CompanyContext::class)->companyId());
                    }
                }
            })],
            'is_active' => 'boolean',
        ]);

        DB::transaction(function () use ($validated, $request): void {
            $location = Location::create([
                'name' => trim($validated['name']),
                'code' => strtoupper(trim($validated['code'])),
                'address' => $validated['address'] ?? null,
                'city' => $validated['city'] ?? null,
                'state' => $validated['state'] ?? null,
                'postal_code' => $validated['postal_code'] ?? null,
                'latitude' => $validated['latitude'] ?? null,
                'longitude' => $validated['longitude'] ?? null,
                'geofence_radius_meters' => $validated['geofence_radius_meters'],
                'is_active' => $request->boolean('is_active', true),
            ]);

            $companyTenantMap = Company::query()
                ->whereIn('id', $validated['company_ids'])
                ->pluck('tenant_id', 'id');

            $syncData = [];
            foreach ($validated['company_ids'] as $index => $companyId) {
                $syncData[$companyId] = [
                    'tenant_id' => $companyTenantMap[$companyId] ?? null,
                    'is_primary' => ($index === 0),
                    'is_active' => true,
                ];
            }
            $location->companies()->sync($syncData);

            // Dynamically re-evaluate existing attendance records against updated coordinates and radius
            $location->reevaluateAttendanceRecords();
        });

        return redirect()->route('attendance.locations.index')
            ->with('success', "Location '{$validated['name']}' created successfully.");
    }

    /**
     * Show the form for editing the specified location.
     */
    public function edit(Location $location): View
    {
        $currentUser = Auth::user();
        $this->ensureLocationAccess($location, $currentUser);
        $isMultiCompany = $currentUser->canManageAllCompanies();

        $companies = $currentUser->isSuperAdmin()
            ? Company::where('is_active', true)->orderBy('name')->get()
            : ($isMultiCompany
                ? Company::where('tenant_id', $currentUser->tenant_id)->where('is_active', true)->orderBy('name')->get()
                : Company::whereKey(app(CompanyContext::class)->companyId())->get());

        $assignedCompanyIds = $location->companies()->pluck('companies.id')->toArray();

        return view('attendance.locations.edit', [
            'location' => $location,
            'companies' => $companies,
            'assignedCompanyIds' => $assignedCompanyIds,
            'isMultiCompany' => $isMultiCompany,
        ]);
    }

    /**
     * Update the specified location.
     */
    public function update(Request $request, Location $location): RedirectResponse
    {
        $currentUser = Auth::user();
        $this->ensureLocationAccess($location, $currentUser);

        $validated = $request->validate([
            'name' => 'required|string|max:150',
            'code' => ['required', 'string', 'max:50', Rule::unique('locations', 'code')->ignore($location->id)],
            'address' => 'nullable|string|max:255',
            'city' => 'nullable|string|max:100',
            'state' => 'nullable|string|max:100',
            'postal_code' => 'nullable|string|max:20',
            'latitude' => 'nullable|numeric|between:-90,90',
            'longitude' => 'nullable|numeric|between:-180,180',
            'geofence_radius_meters' => 'required|integer|min:20|max:5000',
            'company_ids' => 'required|array|min:1',
            'company_ids.*' => ['required', Rule::exists('companies', 'id')->where(function ($query) use ($currentUser): void {
                if (! $currentUser->isSuperAdmin()) {
                    if ($currentUser->canAccessAllTenantCompanies()) {
                        $query->where('tenant_id', $currentUser->tenant_id);
                    } else {
                        $query->where('id', app(CompanyContext::class)->companyId());
                    }
                }
            })],
            'is_active' => 'boolean',
        ]);

        DB::transaction(function () use ($location, $validated, $request): void {
            $location->update([
                'name' => trim($validated['name']),
                'code' => strtoupper(trim($validated['code'])),
                'address' => $validated['address'] ?? null,
                'city' => $validated['city'] ?? null,
                'state' => $validated['state'] ?? null,
                'postal_code' => $validated['postal_code'] ?? null,
                'latitude' => $validated['latitude'] ?? null,
                'longitude' => $validated['longitude'] ?? null,
                'geofence_radius_meters' => $validated['geofence_radius_meters'],
                'is_active' => $request->boolean('is_active', true),
            ]);

            $companyTenantMap = Company::query()
                ->whereIn('id', $validated['company_ids'])
                ->pluck('tenant_id', 'id');

            $syncData = [];
            foreach ($validated['company_ids'] as $index => $companyId) {
                $syncData[$companyId] = [
                    'tenant_id' => $companyTenantMap[$companyId] ?? null,
                    'is_primary' => ($index === 0),
                    'is_active' => true,
                ];
            }
            $location->companies()->sync($syncData);

            // Dynamically re-evaluate existing attendance records against updated coordinates and radius
            $location->reevaluateAttendanceRecords();
        });

        return redirect()->route('attendance.locations.index')
            ->with('success', "Location '{$location->name}' updated successfully.");
    }

    /**
     * Toggle active status.
     */
    public function toggleStatus(Location $location): RedirectResponse
    {
        $this->ensureLocationAccess($location, Auth::user());

        $location->is_active = ! $location->is_active;
        $location->save();

        $statusText = $location->is_active ? 'activated' : 'deactivated';

        return redirect()->back()
            ->with('success', "Location '{$location->name}' has been {$statusText}.");
    }

    /**
     * Remove the location if no attendance records exist.
     */
    public function destroy(Location $location): RedirectResponse
    {
        $this->ensureLocationAccess($location, Auth::user());

        if ($location->attendanceRecords()->exists()) {
            return redirect()->back()
                ->with('error', "Cannot delete location '{$location->name}' because historical attendance records are linked to it.");
        }

        $name = $location->name;
        $location->companies()->detach();
        $location->delete();

        return redirect()->route('attendance.locations.index')
            ->with('success', "Location '{$name}' deleted successfully.");
    }

    private function ensureLocationAccess(Location $location, User $user): void
    {
        if ($user->isSuperAdmin()) {
            return;
        }

        $tenantCompanyIds = Company::query()
            ->where('tenant_id', $user->tenant_id)
            ->pluck('id');

        abort_unless($location->companies()->whereIn('companies.id', $tenantCompanyIds)->exists(), 404);
    }
}
