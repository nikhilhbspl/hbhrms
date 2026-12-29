<?php

namespace App\Http\Controllers;

use App\Models\Company;
use App\Models\Department;
use App\Models\Role;
use App\Models\User;
use App\Services\RolePermissionService;
use App\Support\CompanyContext;
use App\Support\PermissionCatalog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class UserController extends Controller
{
    public function __construct(
        protected RolePermissionService $rolePermissionService
    ) {}

    /**
     * Display a listing of tenant users with search, filter, and pagination.
     */
    public function index(Request $request): View
    {
        $this->authorize('viewAny', User::class);

        $currentUser = Auth::user();
        $companyContext = app(CompanyContext::class);
        $requestedCompanyId = $request->filled('company_id') ? (int) $request->query('company_id') : null;
        $effectiveCompanyIds = $currentUser->isSuperAdmin()
            ? ($requestedCompanyId ? [$requestedCompanyId] : [])
            : $companyContext->filterCompanyIds($requestedCompanyId);

        $search = $request->query('search');
        $roleFilter = $request->query('role');
        $deptFilter = $request->query('department');
        $statusFilter = $request->query('status');

        $query = User::query()
            ->when(! $currentUser->isSuperAdmin(), fn ($q) => $q->excludeSuperAdmins())
            ->with(['company', 'department', 'roles']);

        if ($effectiveCompanyIds !== []) {
            $query->whereIn('company_id', $effectiveCompanyIds);
        } elseif (! $currentUser->isSuperAdmin()) {
            $query->whereRaw('1 = 0');
        }

        if ($search) {
            $query->where(function ($q) use ($search): void {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%");
            });
        }

        if ($roleFilter) {
            $query->where(function ($q) use ($roleFilter): void {
                $q->where('role', $roleFilter)
                    ->orWhereHas('roles', function ($rq) use ($roleFilter): void {
                        $rq->where('name', $roleFilter);
                    });
            });
        }

        if ($deptFilter) {
            $query->where('department_id', $deptFilter);
        }

        if ($statusFilter !== null && $statusFilter !== '') {
            $query->where('is_active', $statusFilter === 'active' || $statusFilter === '1');
        }

        $users = $query->latest('id')->paginate(12)->withQueryString();

        // Departments for filter
        $departments = Department::query()
            ->when($effectiveCompanyIds !== [], fn ($q) => $q->whereIn('company_id', $effectiveCompanyIds))
            ->when($effectiveCompanyIds === [] && ! $currentUser->isSuperAdmin(), fn ($q) => $q->whereRaw('1 = 0'))
            ->orderBy('name')
            ->get();

        // Roles for filter (global roles available across all companies)
        $roles = Role::query()
            ->when(! $currentUser->isSuperAdmin(), fn ($q) => $q->where('name', '!=', PermissionCatalog::SUPER_ADMIN_ROLE))
            ->orderBy('name')
            ->get();

        // Stats for cards
        $statsBase = User::query()
            ->when(! $currentUser->isSuperAdmin(), fn ($q) => $q->excludeSuperAdmins())
            ->when($effectiveCompanyIds !== [], fn ($q) => $q->whereIn('company_id', $effectiveCompanyIds))
            ->when($effectiveCompanyIds === [] && ! $currentUser->isSuperAdmin(), fn ($q) => $q->whereRaw('1 = 0'));
        $stats = [
            'total' => (clone $statsBase)->count(),
            'active' => (clone $statsBase)->where('is_active', true)->count(),
            'inactive' => (clone $statsBase)->where('is_active', false)->count(),
            'roles_count' => $roles->count(),
        ];

        return view('masters.users.index', compact(
            'users',
            'departments',
            'roles',
            'stats',
            'search',
            'roleFilter',
            'deptFilter',
            'statusFilter'
        ));
    }

    /**
     * Show the form for creating a new tenant user.
     */
    public function create(): View
    {
        $this->authorize('create', User::class);

        $currentUser = Auth::user();
        $context = app(CompanyContext::class);
        $allowedCompanyIds = $currentUser->isSuperAdmin()
            ? Company::where('is_active', true)->pluck('id')->all()
            : ($context->companyId() ? [$context->companyId()] : $context->accessibleCompanyIds());

        $departments = Department::query()
            ->when(! empty($allowedCompanyIds), fn ($q) => $q->whereIn('company_id', $allowedCompanyIds))
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        $roles = Role::query()
            ->when(! $currentUser->isSuperAdmin(), fn ($q) => $q->where('name', '!=', PermissionCatalog::SUPER_ADMIN_ROLE))
            ->orderBy('name')
            ->get();

        return view('masters.users.create', compact('departments', 'roles'));
    }

    /**
     * Store a newly created tenant user.
     */
    public function store(Request $request): RedirectResponse
    {
        $this->authorize('create', User::class);

        $currentUser = Auth::user();
        $context = app(CompanyContext::class);
        $allowedCompanyIds = $currentUser->isSuperAdmin()
            ? Company::where('is_active', true)->pluck('id')->all()
            : ($context->companyId() ? [$context->companyId()] : $context->accessibleCompanyIds());
        $requestedCompanyId = $request->filled('company_id') ? (int) $request->input('company_id') : null;
        $targetCompanyId = ($requestedCompanyId && in_array($requestedCompanyId, $allowedCompanyIds, true))
            ? $requestedCompanyId
            : ($context->companyId() ?? (int) ($currentUser->company_id ?: ($allowedCompanyIds[0] ?? 0)));
        $targetTenantId = $currentUser->isSuperAdmin()
            ? (int) Company::whereKey($targetCompanyId)->value('tenant_id')
            : (int) $currentUser->tenant_id;

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:50'],
            'password' => ['nullable', 'string', 'min:6'],
            'department_id' => [
                'nullable',
                Rule::exists('departments', 'id')->where(function ($q) use ($targetCompanyId): void {
                    $q->where('company_id', $targetCompanyId);
                }),
            ],
            'role_id' => [
                'required',
                Rule::exists('roles', 'id')->where(function ($q) use ($currentUser): void {
                    if (! $currentUser->isSuperAdmin()) {
                        $q->where('name', '!=', PermissionCatalog::SUPER_ADMIN_ROLE);

                        if (! $currentUser->isTenantAdmin()) {
                            $q->where('name', '!=', PermissionCatalog::TENANT_ADMIN_ROLE);
                        }
                    }
                }),
            ],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $role = Role::query()->findOrFail($validated['role_id']);
        $usedDefaultPassword = empty($validated['password']);
        $plainPassword = $usedDefaultPassword ? User::DEFAULT_PORTAL_PASSWORD : (string) $validated['password'];

        $user = DB::transaction(function () use ($validated, $targetCompanyId, $targetTenantId, $role, $plainPassword, $usedDefaultPassword): User {
            $user = User::create([
                'company_id' => $targetCompanyId,
                'tenant_id' => $targetTenantId ?: null,
                'name' => $validated['name'],
                'email' => $validated['email'],
                'phone' => $validated['phone'] ?? null,
                'password' => Hash::make($plainPassword),
                'must_change_password' => $usedDefaultPassword,
                'department_id' => $validated['department_id'] ?? null,
                'role' => PermissionCatalog::legacyKeyForRoleName($role->name),
                'is_tenant_admin' => $role->name === PermissionCatalog::TENANT_ADMIN_ROLE,
                'is_active' => (bool) ($validated['is_active'] ?? true),
            ]);

            if (Schema::hasTable('company_user') && $targetTenantId) {
                $companyIds = $role->name === PermissionCatalog::TENANT_ADMIN_ROLE
                    ? Company::query()->where('tenant_id', $targetTenantId)->pluck('id')
                    : collect([$targetCompanyId]);

                foreach ($companyIds as $companyId) {
                    DB::table('company_user')->insertOrIgnore([
                        'tenant_id' => $targetTenantId,
                        'company_id' => $companyId,
                        'user_id' => $user->id,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }
            }

            $this->rolePermissionService->assignTenantRole($user, $role);

            return $user;
        });

        $message = $usedDefaultPassword
            ? "User '{$user->name}' created with role '{$role->name}'. Login credentials generated (Email: {$user->email}, Default Password: ".User::DEFAULT_PORTAL_PASSWORD.').'
            : "User '{$user->name}' was successfully created with role '{$role->name}'.";

        return redirect()->route('users.index')
            ->with('success', $message);
    }

    /**
     * Display the specified user profile details.
     */
    public function show(User $user): View
    {
        $this->authorize('view', $user);

        $user->load(['company', 'department', 'roles.permissions']);

        return view('masters.users.show', compact('user'));
    }

    /**
     * Show the form for editing the specified user.
     */
    public function edit(User $user): View
    {
        $this->authorize('update', $user);

        $currentUser = Auth::user();
        $tenantId = $user->company_id ?: $currentUser->company_id;

        $departments = Department::query()
            ->when(! $currentUser->isSuperAdmin(), fn ($q) => $q->where('company_id', $tenantId))
            ->orderBy('name')
            ->get();

        $roles = Role::query()
            ->when(! $currentUser->isSuperAdmin(), fn ($q) => $q->where('name', '!=', PermissionCatalog::SUPER_ADMIN_ROLE))
            ->orderBy('name')
            ->get();

        $previousTeamId = getPermissionsTeamId();
        if ($user->company_id) {
            setPermissionsTeamId((int) $user->company_id);
            $user->unsetRelation('roles')->unsetRelation('permissions');
        }

        $currentRoleId = $user->roles()->first()?->id;
        $directPermissions = $user->getDirectPermissions()->pluck('name')->all();
        $permissionModules = PermissionCatalog::modules();

        setPermissionsTeamId($previousTeamId);

        return view('masters.users.edit', compact(
            'user',
            'departments',
            'roles',
            'currentRoleId',
            'directPermissions',
            'permissionModules'
        ));
    }

    /**
     * Update the specified user in storage.
     */
    public function update(Request $request, User $user): RedirectResponse
    {
        $this->authorize('update', $user);

        $currentUser = Auth::user();
        $targetCompanyId = (int) $user->company_id;

        $rules = [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'phone' => ['nullable', 'string', 'max:50'],
            'password' => ['nullable', 'string', 'min:6'],
            'department_id' => [
                'nullable',
                Rule::exists('departments', 'id')->where(function ($q) use ($targetCompanyId): void {
                    $q->where('company_id', $targetCompanyId);
                }),
            ],
            'role_id' => [
                'required',
                Rule::exists('roles', 'id')->where(function ($q) use ($currentUser): void {
                    if (! $currentUser->isSuperAdmin()) {
                        $q->where('name', '!=', PermissionCatalog::SUPER_ADMIN_ROLE);

                        if (! $currentUser->isTenantAdmin()) {
                            $q->where('name', '!=', PermissionCatalog::TENANT_ADMIN_ROLE);
                        }
                    }
                }),
            ],
            'is_active' => ['nullable', 'boolean'],
            'direct_permissions_present' => ['nullable', 'boolean'],
            'direct_permissions' => ['nullable', 'array'],
            'direct_permissions.*' => ['string'],
        ];

        $validated = $request->validate($rules);

        $role = Role::query()->findOrFail($validated['role_id']);

        // Prevent self-lockout: cannot deactivate self or remove own admin role
        if ($currentUser->id === $user->id) {
            if (isset($validated['is_active']) && ! $validated['is_active']) {
                return redirect()->back()
                    ->withInput()
                    ->with('error', 'Security Violation: You cannot deactivate your own administrative account.');
            }

            if ($currentUser->isTenantAdmin() && ! str_contains(strtolower($role->name), 'admin')) {
                return redirect()->back()
                    ->withInput()
                    ->with('error', 'Security Violation: You cannot demote your own account away from an administrative role.');
            }
        }

        $targetTenantId = $user->tenant_id ?: $user->company?->tenant_id;
        $syncDirectPermissions = ! empty($validated['direct_permissions_present']);

        DB::transaction(function () use ($user, $validated, $role, $targetTenantId, $targetCompanyId, $syncDirectPermissions): void {
            $user->update([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'phone' => $validated['phone'] ?? null,
                'department_id' => $validated['department_id'] ?? null,
                'is_active' => (bool) ($validated['is_active'] ?? true),
                'role' => PermissionCatalog::legacyKeyForRoleName($role->name),
                'is_tenant_admin' => $role->name === PermissionCatalog::TENANT_ADMIN_ROLE,
            ]);

            if (! empty($validated['password'])) {
                $user->update(['password' => Hash::make($validated['password'])]);
            }

            $this->rolePermissionService->assignTenantRole($user, $role);

            if ($syncDirectPermissions) {
                $this->rolePermissionService->syncUserDirectPermissions($user, $validated['direct_permissions'] ?? []);
            }

            if (Schema::hasTable('company_user') && $targetTenantId) {
                DB::table('company_user')->where('user_id', $user->id)->delete();
                $companyIds = $role->name === PermissionCatalog::TENANT_ADMIN_ROLE
                    ? Company::query()->where('tenant_id', $targetTenantId)->pluck('id')
                    : collect([$targetCompanyId]);

                foreach ($companyIds as $companyId) {
                    DB::table('company_user')->insert([
                        'tenant_id' => $targetTenantId,
                        'company_id' => $companyId,
                        'user_id' => $user->id,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }
            }
        });

        return redirect()->route('users.index')
            ->with('success', "User '{$user->name}' was successfully updated.");
    }

    /**
     * Toggle active/inactive status of a user.
     */
    public function toggleStatus(User $user): RedirectResponse
    {
        $this->authorize('toggleStatus', $user);

        if (Auth::id() === $user->id) {
            return redirect()->back()->with('error', 'You cannot deactivate your own account.');
        }

        $user->update(['is_active' => ! $user->is_active]);
        $statusStr = $user->is_active ? 'activated' : 'deactivated';

        return redirect()->back()->with('success', "User '{$user->name}' has been {$statusStr}.");
    }

    /**
     * Reset a user's password directly from the administrative console.
     */
    public function resetPassword(Request $request, User $user): RedirectResponse
    {
        $this->authorize('resetPassword', $user);

        $validated = $request->validate([
            'new_password' => ['required', 'string', 'min:6'],
        ]);

        $user->update([
            'password' => Hash::make($validated['new_password']),
        ]);

        return redirect()->back()->with('success', "Password for '{$user->name}' was successfully reset.");
    }

    /**
     * Remove the specified user from storage.
     */
    public function destroy(User $user): RedirectResponse
    {
        $this->authorize('delete', $user);

        if (Auth::id() === $user->id) {
            return redirect()->back()->with('error', 'You cannot delete your own account.');
        }

        $name = $user->name;
        $user->delete();

        return redirect()->route('users.index')->with('success', "User '{$name}' was permanently removed.");
    }
}
