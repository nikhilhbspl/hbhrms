<?php

namespace App\Providers;

use App\Models\Company;
use App\Models\DailyStatusReport;
use App\Models\Meeting;
use App\Models\RecruitmentCandidate;
use App\Models\TenantSmtpSetting;
use App\Policies\DailyStatusReportPolicy;
use App\Policies\MeetingPolicy;
use App\Policies\RecruitmentCandidatePolicy;
use App\Policies\TenantSmtpSettingPolicy;
use App\Support\CompanyContext;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\View as ViewFacade;
use Illuminate\Support\ServiceProvider;
use Illuminate\View\View;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->scoped(CompanyContext::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Gate::policy(DailyStatusReport::class, DailyStatusReportPolicy::class);
        Gate::policy(Meeting::class, MeetingPolicy::class);
        Gate::policy(RecruitmentCandidate::class, RecruitmentCandidatePolicy::class);
        Gate::policy(TenantSmtpSetting::class, TenantSmtpSettingPolicy::class);

        ViewFacade::composer('layouts.app', function (View $view): void {
            $user = Auth::user();
            $companies = collect();

            if ($user && ! $user->isSuperAdmin() && $user->tenant_id) {
                $companyQuery = Company::query()
                    ->where('tenant_id', $user->tenant_id)
                    ->where('is_active', true);

                if (! $user->tenant?->allow_multiple_companies) {
                    $companyQuery->where('is_default', true);
                } elseif (! $user->canAccessAllTenantCompanies()) {
                    $authorizedIds = $user->authorizedCompanies()->pluck('companies.id')->all();
                    $authorizedIds[] = $user->company_id;
                    $companyQuery->whereIn('id', array_filter($authorizedIds));
                }

                $companies = $companyQuery->orderByDesc('is_default')->orderBy('name')->get();
            }

            $activeCompanyId = app(CompanyContext::class)->companyId();

            $view->with([
                'tenantCompanies' => $companies,
                'activeCompanyId' => $activeCompanyId,
                'isConsolidatedCompanyContext' => app(CompanyContext::class)->isConsolidated(),
                'activeCompanyName' => $activeCompanyId
                    ? $companies->firstWhere('id', $activeCompanyId)?->name
                    : ($companies->count() > 1 ? 'All Companies' : $companies->first()?->name),
            ]);
        });

        // Super Admin retains unrestricted authority across all gates and permissions
        Gate::before(function ($user, string $ability): ?bool {
            if ($user->isSuperAdmin()) {
                return true;
            }

            // Automatically ensure Spatie permissions team ID matches user's active company context
            $activeCompanyId = app(CompanyContext::class)->permissionTeamId() ?? $user->activeCompanyId();
            if ($activeCompanyId && getPermissionsTeamId() !== (int) $activeCompanyId) {
                setPermissionsTeamId((int) $activeCompanyId);
                $user->unsetRelation('roles')->unsetRelation('permissions');
            }

            return null;
        });

        // Dedicated Gate definition for 'onboarding.view'
        Gate::define('onboarding.view', function ($user): bool {
            if ($user->isSuperAdmin() || $user->isCompanyAdmin() || $user->isHrManager()) {
                return true;
            }

            $activeCompanyId = app(CompanyContext::class)->permissionTeamId() ?? $user->activeCompanyId();
            if ($activeCompanyId && getPermissionsTeamId() !== (int) $activeCompanyId) {
                setPermissionsTeamId((int) $activeCompanyId);
                $user->unsetRelation('roles')->unsetRelation('permissions');
            }

            try {
                return $user->hasPermissionTo('onboarding.view') || $user->hasPermissionTo('View');
            } catch (\Throwable) {
                return false;
            }
        });

        // Dedicated Gate definition for 'onboarding.delete' and 'Delete Onboarding'
        // automatically handling team context and permission aliases
        Gate::define('onboarding.delete', function ($user): bool {
            if ($user->isSuperAdmin() || $user->isCompanyAdmin()) {
                return true;
            }

            $prev = getPermissionsTeamId();
            if ($user->company_id && $prev !== (int) $user->company_id) {
                setPermissionsTeamId((int) $user->company_id);
            }

            $user->unsetRelation('roles')->unsetRelation('permissions');

            $allowed = false;
            try {
                $allowed = $user->hasPermissionTo('onboarding.delete') || $user->hasPermissionTo('Delete Onboarding');
            } catch (\Throwable) {
                $allowed = false;
            }

            if ($user->company_id && $prev !== (int) $user->company_id) {
                setPermissionsTeamId($prev);
            }

            return $allowed;
        });

        Gate::define('Delete Onboarding', function ($user): bool {
            return $user->can('onboarding.delete');
        });
    }
}
