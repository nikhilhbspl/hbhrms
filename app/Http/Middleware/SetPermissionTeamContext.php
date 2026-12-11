<?php

namespace App\Http\Middleware;

use App\Support\CompanyContext;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class SetPermissionTeamContext
{
    public function __construct(private CompanyContext $companyContext) {}

    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (Auth::check()) {
            $user = Auth::user();

            $targetTeamId = null;
            if ($user->isSuperAdmin()) {
                $targetTeamId = 0;
            } elseif ($this->companyContext->permissionTeamId() ?? $user->company_id) {
                $targetTeamId = (int) ($this->companyContext->permissionTeamId() ?? $user->company_id);
            }

            if ($targetTeamId !== null) {
                $previousTeamId = getPermissionsTeamId();
                setPermissionsTeamId($targetTeamId);

                if ($previousTeamId !== $targetTeamId) {
                    $user->unsetRelation('roles')->unsetRelation('permissions');
                }
            }
        }

        return $next($request);
    }
}
