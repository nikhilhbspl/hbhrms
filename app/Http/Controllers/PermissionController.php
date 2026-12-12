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
use Illuminate\View\View;

class PermissionController extends Controller
{
    public function __construct(
        protected RolePermissionService $rolePermissionService
    ) {}

    /**
     * Display the Permission Management matrix and per-role permission configurator.
     */
    public function index(Request $request): View
    {
        $this->authorize('viewPermissions', Role::class);

        $currentUser = Auth::user();
        $tenantId = app(CompanyContext::class)->companyId();

        $roles = Role::query()
            ->when(! $currentUser->isSuperAdmin(), fn ($q) => $q->where('name', '!=', PermissionCatalog::SUPER_ADMIN_ROLE))
            ->with(['permissions', 'users'])
            ->orderBy('is_system', 'desc')
            ->orderBy('name')
            ->get();

        $selectedRoleId = (int) $request->query('role_id', $roles->first()?->id);
        $selectedRole = $roles->firstWhere('id', $selectedRoleId) ?? $roles->first();

        $modules = PermissionCatalog::modules();
        $assignedPermissions = $selectedRole ? $selectedRole->permissions->pluck('name')->toArray() : [];

        // Build a matrix mapping for quick cross-role comparison table
        $rolePermissionMatrix = [];
        foreach ($roles as $r) {
            $rolePermissionMatrix[$r->id] = $r->permissions->pluck('name')->flip()->toArray();
        }

        return view('masters.permissions.index', compact(
            'roles',
            'selectedRole',
            'modules',
            'assignedPermissions',
            'rolePermissionMatrix'
        ));
    }

    /**
     * Save updated permissions against the selected role.
     */
    public function update(Request $request, Role $role): RedirectResponse
    {
        $this->authorize('managePermissions', $role);

        $validated = $request->validate([
            'permissions' => ['nullable', 'array'],
            'permissions.*' => ['string'],
        ]);

        $permissions = $validated['permissions'] ?? [];
        if (in_array('onboarding.delete', $permissions, true) && ! in_array('Delete Onboarding', $permissions, true)) {
            $permissions[] = 'Delete Onboarding';
        }

        // Prevent self-lockout on Tenant Admin role
        if ($role->isProtectedTenantAdminRole()) {
            foreach (PermissionCatalog::requiredAdminLockoutPermissions() as $requiredPerm) {
                if (! in_array($requiredPerm, $permissions, true)) {
                    $permissions[] = $requiredPerm;
                }
            }
        }

        DB::transaction(function () use ($role, $permissions): void {
            $role->syncPermissions($permissions);
        });

        $this->rolePermissionService->clearCache();

        return redirect()->route('permissions.index', ['role_id' => $role->id])
            ->with('success', "Permissions for role '{$role->name}' have been saved successfully (".count($permissions).' active).');
    }
}
