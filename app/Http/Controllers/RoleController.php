<?php

namespace App\Http\Controllers;

use App\Models\Role;
use App\Services\RolePermissionService;
use App\Support\CompanyContext;
use App\Support\PermissionCatalog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class RoleController extends Controller
{
    public function __construct(
        protected RolePermissionService $rolePermissionService
    ) {}

    /**
     * Display a listing of company roles with user counts and permissions.
     */
    public function index(Request $request): View
    {
        $this->authorize('viewAny', Role::class);

        $currentUser = Auth::user();
        $effectiveCompanyIds = $currentUser->isSuperAdmin()
            ? []
            : app(CompanyContext::class)->filterCompanyIds();

        $search = $request->query('search');

        $query = Role::query()
            ->withCount([
                'users' => function ($q) use ($currentUser, $effectiveCompanyIds): void {
                    if (! $currentUser->isSuperAdmin()) {
                        $q->whereIn('model_has_roles.company_id', $effectiveCompanyIds !== [] ? $effectiveCompanyIds : [0]);
                    }
                },
            ])
            ->with('permissions');

        if (! $currentUser->isSuperAdmin()) {
            $query->where('name', '!=', PermissionCatalog::SUPER_ADMIN_ROLE);
        }

        if ($search) {
            $query->where('name', 'like', "%{$search}%");
        }

        $roles = $query->orderBy('is_system', 'desc')->orderBy('name')->paginate(12)->withQueryString();

        $modules = PermissionCatalog::modules();

        $statsBase = Role::query()->when(! $currentUser->isSuperAdmin(), fn ($q) => $q->where('name', '!=', PermissionCatalog::SUPER_ADMIN_ROLE));
        $stats = [
            'total' => (clone $statsBase)->count(),
            'system' => (clone $statsBase)->where('is_system', true)->count(),
            'custom' => (clone $statsBase)->where('is_system', false)->count(),
        ];

        return view('masters.roles.index', compact('roles', 'modules', 'stats', 'search'));
    }

    /**
     * Show the form for creating a new role.
     */
    public function create(): View
    {
        $this->authorize('create', Role::class);

        $modules = PermissionCatalog::modules();

        return view('masters.roles.create', compact('modules'));
    }

    /**
     * Store a newly created role in storage.
     */
    public function store(Request $request): RedirectResponse
    {
        $this->authorize('create', Role::class);

        $validated = $request->validate([
            'name' => [
                'required',
                'string',
                'max:100',
                Rule::unique('roles', 'name')->where(fn ($q) => $q->where('guard_name', RolePermissionService::GUARD_NAME)),
            ],
            'description' => ['nullable', 'string', 'max:255'],
            'permissions' => ['nullable', 'array'],
            'permissions.*' => ['string'],
        ]);

        $role = DB::transaction(function () use ($validated): Role {
            $role = Role::create([
                'company_id' => null,
                'name' => trim($validated['name']),
                'guard_name' => RolePermissionService::GUARD_NAME,
                'description' => $validated['description'] ?? null,
                'is_system' => false,
            ]);

            if (! empty($validated['permissions'])) {
                $role->syncPermissions($validated['permissions']);
            }

            return $role;
        });

        $this->rolePermissionService->clearCache();

        return redirect()->route('roles.index')
            ->with('success', "Role '{$role->name}' was successfully created and is available across all companies with ".count($validated['permissions'] ?? []).' permissions.');
    }

    /**
     * Display the specified role details.
     */
    public function show(Role $role): View
    {
        $this->authorize('view', $role);

        $role->load(['permissions', 'users.department']);
        $modules = PermissionCatalog::modules();

        return view('masters.roles.show', compact('role', 'modules'));
    }

    /**
     * Show the form for editing the specified role.
     */
    public function edit(Role $role): View
    {
        $this->authorize('update', $role);

        $role->load('permissions');
        $modules = PermissionCatalog::modules();
        $assignedPermissions = $role->permissions->pluck('name')->toArray();

        return view('masters.roles.edit', compact('role', 'modules', 'assignedPermissions'));
    }

    /**
     * Update the specified role in storage.
     */
    public function update(Request $request, Role $role): RedirectResponse
    {
        $this->authorize('update', $role);

        $rules = [
            'description' => ['nullable', 'string', 'max:255'],
            'permissions' => ['nullable', 'array'],
            'permissions.*' => ['string'],
        ];

        // System role names cannot be renamed to protect integrity
        if (! $role->is_system) {
            $rules['name'] = [
                'required',
                'string',
                'max:100',
                Rule::unique('roles', 'name')
                    ->where(fn ($q) => $q->where('guard_name', RolePermissionService::GUARD_NAME))
                    ->ignore($role->id),
            ];
        }

        $validated = $request->validate($rules);

        // Self-lockout check: if Tenant Admin modifies Tenant Admin role, must keep core permissions
        $permissions = $validated['permissions'] ?? [];
        if (in_array('onboarding.delete', $permissions, true) && ! in_array('Delete Onboarding', $permissions, true)) {
            $permissions[] = 'Delete Onboarding';
        }
        if ($role->isProtectedTenantAdminRole()) {
            foreach (PermissionCatalog::requiredAdminLockoutPermissions() as $requiredPerm) {
                if (! in_array($requiredPerm, $permissions, true)) {
                    $permissions[] = $requiredPerm;
                }
            }
        }

        DB::transaction(function () use ($role, $validated, $permissions): void {
            $updateData = [
                'description' => $validated['description'] ?? null,
            ];

            if (! $role->is_system && ! empty($validated['name'])) {
                $updateData['name'] = trim($validated['name']);
            }

            $role->update($updateData);
            $role->syncPermissions($permissions);
        });

        $this->rolePermissionService->clearCache();

        return redirect()->route('roles.index')
            ->with('success', "Role '{$role->name}' was successfully updated with ".count($permissions).' permissions.');
    }

    /**
     * Remove the specified role from storage if not assigned.
     */
    public function destroy(Role $role): RedirectResponse
    {
        $this->authorize('delete', $role);

        if ($role->is_system || $role->isGlobalSuperAdminRole()) {
            return redirect()->back()->with('error', "System role '{$role->name}' is protected and cannot be deleted.");
        }

        $userCount = $role->users()->count();
        if ($userCount > 0) {
            return redirect()->back()->with('error', "Cannot delete role '{$role->name}' because {$userCount} user(s) are currently assigned to it.");
        }

        $empCount = $role->employees()->count();
        if ($empCount > 0) {
            return redirect()->back()->with('error', "Cannot delete role '{$role->name}' because {$empCount} employee(s) are currently assigned to it.");
        }

        $name = $role->name;
        $role->delete();

        $this->rolePermissionService->clearCache();

        return redirect()->route('roles.index')
            ->with('success', "Role '{$name}' was successfully deleted.");
    }
}
