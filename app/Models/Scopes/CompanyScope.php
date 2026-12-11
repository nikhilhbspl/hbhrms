<?php

namespace App\Models\Scopes;

use App\Support\CompanyContext;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;
use Illuminate\Support\Facades\Auth;

class CompanyScope implements Scope
{
    /**
     * Apply the scope to a given Eloquent query builder.
     */
    public function apply(Builder $builder, Model $model): void
    {
        if (! Auth::check() || Auth::user()->isSuperAdmin()) {
            return;
        }

        $context = app(CompanyContext::class);
        $tenantId = $context->tenantId() ?? Auth::user()->tenant_id;
        if ($tenantId) {
            $builder->where($model->getTable().'.tenant_id', $tenantId);
        }

        $companyId = $context->companyId();
        if ($companyId !== null) {
            $builder->where($model->getTable().'.company_id', $companyId);

            return;
        }

        $accessibleIds = $context->accessibleCompanyIds();
        if (! empty($accessibleIds)) {
            $builder->whereIn($model->getTable().'.company_id', $accessibleIds);

            return;
        }

        $fallbackCompanyId = Auth::user()->company_id;
        if (! $fallbackCompanyId) {
            $builder->whereRaw('1 = 0');

            return;
        }

        $builder->where($model->getTable().'.company_id', $fallbackCompanyId);
    }
}
