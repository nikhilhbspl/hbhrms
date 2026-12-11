<?php

namespace App\Http\Middleware;

use App\Models\Company;
use App\Models\Tenant;
use App\Models\User;
use App\Support\CompanyContext;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

class ResolveTenantCompanyContext
{
    public function __construct(private CompanyContext $companyContext) {}

    /**
     * Resolve the active company from trusted session and membership data.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (! Auth::check()) {
            $this->companyContext->set(null, null);

            return $next($request);
        }

        $user = Auth::user();
        if ($user->isSuperAdmin()) {
            $this->companyContext->set(null, null, true);

            return $next($request);
        }

        $tenantId = $user->tenant_id ? (int) $user->tenant_id : null;
        if ($tenantId === null && $user->company_id) {
            $tenantId = Company::query()->whereKey($user->company_id)->value('tenant_id');
            $tenantId = $tenantId === null ? null : (int) $tenantId;
        }

        $tenant = $tenantId ? Tenant::query()->whereKey($tenantId)->where('is_active', true)->first() : null;
        if ($tenantId !== null && ! $tenant) {
            abort(403, 'The assigned tenant is unavailable.');
        }

        $homeCompanyId = $user->company_id ? (int) $user->company_id : null;
        if ($homeCompanyId && getPermissionsTeamId() === null) {
            setPermissionsTeamId($homeCompanyId);
            $user->unsetRelation('roles')->unsetRelation('permissions');
        }

        $accessibleCompanies = $this->resolveAccessibleCompanies($user, $tenant, $tenantId);
        $accessibleIds = $accessibleCompanies->pluck('id')->map(fn ($id): int => (int) $id)->values()->all();

        if ($accessibleIds === []) {
            abort(403, 'No active company is available for this account.');
        }

        $requestedCompanyId = $request->session()->get('active_company_id');

        if ($tenant && ! $tenant->allow_multiple_companies) {
            $defaultCompanyId = (int) ($accessibleCompanies->firstWhere('is_default', true)?->id ?? $accessibleIds[0]);
            $request->session()->put('active_company_id', $defaultCompanyId);
            $this->companyContext->set($tenantId, $defaultCompanyId, false, $accessibleIds, $defaultCompanyId);

            return $next($request);
        }

        if (is_numeric($requestedCompanyId) && in_array((int) $requestedCompanyId, $accessibleIds, true)) {
            $activeCompanyId = (int) $requestedCompanyId;
            $permissionTeamId = $activeCompanyId;
            if (
                $homeCompanyId
                && $homeCompanyId !== $activeCompanyId
                && in_array($homeCompanyId, $accessibleIds, true)
                && ! DB::table(config('permission.table_names.model_has_roles', 'model_has_roles'))
                    ->where('model_type', $user->getMorphClass())
                    ->where('model_id', $user->getKey())
                    ->where('company_id', $activeCompanyId)
                    ->exists()
            ) {
                $permissionTeamId = $homeCompanyId;
            }

            $request->session()->put('active_company_id', $activeCompanyId);
            $this->companyContext->set($tenantId, $activeCompanyId, false, $accessibleIds, $permissionTeamId);

            return $next($request);
        }

        if ($requestedCompanyId !== null && $requestedCompanyId !== 'all') {
            $request->session()->forget('active_company_id');
        }

        if (count($accessibleIds) > 1 && $tenant?->allow_multiple_companies) {
            $permissionTeamId = ($homeCompanyId && in_array($homeCompanyId, $accessibleIds, true))
                ? $homeCompanyId
                : $accessibleIds[0];

            $request->session()->put('active_company_id', 'all');
            $this->companyContext->set($tenantId, null, false, $accessibleIds, $permissionTeamId);

            return $next($request);
        }

        $activeCompanyId = ($homeCompanyId && in_array($homeCompanyId, $accessibleIds, true))
            ? $homeCompanyId
            : $accessibleIds[0];

        $request->session()->put('active_company_id', $activeCompanyId);
        $this->companyContext->set($tenantId, $activeCompanyId, false, $accessibleIds, $activeCompanyId);

        return $next($request);
    }

    private function resolveAccessibleCompanies(User $user, ?Tenant $tenant, ?int $tenantId)
    {
        $query = Company::query()
            ->where('is_active', true)
            ->when($tenantId !== null, fn ($q) => $q->where('tenant_id', $tenantId));

        if ($tenant && ! $tenant->allow_multiple_companies) {
            return $query->where('is_default', true)->orderBy('id')->get();
        }

        if ($user->canAccessAllTenantCompanies()) {
            return $query->orderByDesc('is_default')->orderBy('name')->get();
        }

        $authorizedIds = $user->authorizedCompanies()
            ->where('companies.is_active', true)
            ->pluck('companies.id')
            ->map(fn ($id): int => (int) $id)
            ->all();

        if ($user->company_id) {
            $authorizedIds[] = (int) $user->company_id;
        }

        $authorizedIds = array_values(array_unique(array_filter($authorizedIds)));

        if ($authorizedIds === []) {
            return collect();
        }

        return $query->whereIn('id', $authorizedIds)->orderByDesc('is_default')->orderBy('name')->get();
    }
}
