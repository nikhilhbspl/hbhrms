<?php

namespace App\Models\Traits;

use App\Models\Company;
use App\Models\Scopes\CompanyScope;
use App\Support\CompanyContext;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

trait BelongsToCompany
{
    /**
     * Boot the BelongsToCompany trait.
     */
    protected static function bootBelongsToCompany(): void
    {
        static::addGlobalScope(new CompanyScope);

        static::saving(function ($model): void {
            $context = app(CompanyContext::class);

            if (Auth::check() && ! Auth::user()->isSuperAdmin()) {
                $activeCompanyId = $context->companyId();
                $accessibleIds = $context->accessibleCompanyIds();
                if ($activeCompanyId !== null) {
                    $allowedIds = [(int) $activeCompanyId];
                } elseif (! empty($accessibleIds)) {
                    $allowedIds = $accessibleIds;
                } else {
                    $fallbackId = Auth::user()->company_id ? (int) Auth::user()->company_id : null;
                    $allowedIds = $fallbackId ? [$fallbackId] : [];
                }

                if ($allowedIds === []) {
                    throw new AuthorizationException('An active company is required to save this record.');
                }

                if ($model->exists) {
                    $originalCompanyId = (int) $model->getOriginal('company_id');
                    if (! in_array($originalCompanyId, $allowedIds, true)) {
                        throw new AuthorizationException('This record does not belong to the active company.');
                    }

                    if ($model->company_id && (int) $model->company_id !== $originalCompanyId) {
                        throw new AuthorizationException('Records cannot be moved between companies from a tenant request.');
                    }

                    $model->company_id = $originalCompanyId;
                } else {
                    $targetCompanyId = $model->company_id
                        ? (int) $model->company_id
                        : ($activeCompanyId ?? (Auth::user()->company_id ? (int) Auth::user()->company_id : $allowedIds[0]));

                    if (! in_array($targetCompanyId, $allowedIds, true)) {
                        throw new AuthorizationException('Records cannot be moved between companies from a tenant request.');
                    }

                    $model->company_id = $targetCompanyId;
                }

                if (Schema::hasColumn($model->getTable(), 'tenant_id')) {
                    $model->tenant_id = $context->tenantId() ?? Auth::user()->tenant_id;
                }
            } elseif (empty($model->company_id)) {
                $model->company_id = $context->companyId();
            }

            if (empty($model->company_id) && ! empty($model->daily_status_report_id)
                && Schema::hasTable('daily_status_reports')) {
                $reportOwnership = DB::table('daily_status_reports')
                    ->where('id', $model->daily_status_report_id)
                    ->first(['company_id', 'tenant_id']);

                if ($reportOwnership) {
                    $model->company_id = $reportOwnership->company_id;
                    if (Schema::hasColumn($model->getTable(), 'tenant_id')) {
                        $model->tenant_id = $reportOwnership->tenant_id;
                    }
                }
            }

            if (Schema::hasColumn($model->getTable(), 'tenant_id') && empty($model->tenant_id) && $model->company_id) {
                $model->tenant_id = $context->tenantId()
                    ?? Company::query()->whereKey($model->company_id)->value('tenant_id');
            }
        });
    }

    /**
     * Get the company that owns this record.
     */
    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }
}
