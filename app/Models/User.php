<?php

namespace App\Models;

use App\Mail\TenantResetPasswordMail;
use App\Services\TenantMailerService;
use App\Support\CompanyContext;
use App\Support\PermissionCatalog;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Route;
use Spatie\Permission\Traits\HasRoles;

#[Fillable(['name', 'email', 'employee_code', 'password', 'must_change_password', 'last_attendance_at', 'company_id', 'tenant_id', 'is_tenant_admin', 'department_id', 'role', 'phone', 'avatar_path', 'is_active'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, HasRoles, Notifiable;

    /**
     * Default password automatically assigned to newly provisioned employee/user accounts.
     */
    public const DEFAULT_PORTAL_PASSWORD = 'Password@123';

    /**
     * Guard name for Spatie permissions.
     */
    protected string $guard_name = 'web';

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'must_change_password' => 'boolean',
            'last_attendance_at' => 'datetime',
            'is_active' => 'boolean',
            'is_tenant_admin' => 'boolean',
        ];
    }

    /**
     * Company relation.
     */
    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function authorizedCompanies(): BelongsToMany
    {
        return $this->belongsToMany(Company::class, 'company_user')
            ->withPivot('tenant_id')
            ->withTimestamps();
    }

    /**
     * Department relation.
     */
    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    /**
     * Linked Employee record (for employee kiosk and self-service).
     */
    public function employee(): HasOne
    {
        return $this->hasOne(Employee::class);
    }

    /**
     * Assigned candidates for recruitment.
     */
    public function recruitedCandidates(): HasMany
    {
        return $this->hasMany(Candidate::class, 'recruiter_id');
    }

    /**
     * Role checks.
     */
    public function isSuperAdmin(): bool
    {
        return $this->role === 'super_admin';
    }

    /**
     * Determine whether this account is a platform Super Admin (by legacy role or Spatie role).
     */
    public function isSuperAdminAccount(): bool
    {
        return $this->role === 'super_admin' || $this->hasRole(PermissionCatalog::SUPER_ADMIN_ROLE);
    }

    /**
     * Scope query to exclude platform Super Admin accounts from tenant UI listings and dropdowns.
     */
    public function scopeExcludeSuperAdmins(Builder $query): Builder
    {
        return $query
            ->where(function (Builder $sub): void {
                $sub->whereNull('role')
                    ->orWhere('role', '!=', 'super_admin');
            })
            ->whereDoesntHave('roles', fn (Builder $rq) => $rq->where('name', PermissionCatalog::SUPER_ADMIN_ROLE));
    }

    public function isCompanyAdmin(): bool
    {
        return in_array($this->role, ['super_admin', 'company_admin', 'admin'], true)
            || $this->hasRole(PermissionCatalog::TENANT_ADMIN_ROLE)
            || $this->hasRole(PermissionCatalog::SUPER_ADMIN_ROLE);
    }

    public function isTenantAdmin(): bool
    {
        return (bool) $this->is_tenant_admin;
    }

    public function isHrManager(): bool
    {
        return in_array($this->role, ['company_admin', 'admin', 'hr_manager'], true)
            || $this->hasRole(PermissionCatalog::HR_MANAGER_ROLE);
    }

    public function isHiringManager(): bool
    {
        return $this->role === 'hiring_manager';
    }

    public function isEmployee(): bool
    {
        return $this->role === 'employee';
    }

    public function canAccessAllTenantCompanies(): bool
    {
        return $this->isTenantAdmin()
            || $this->role === 'hr_manager'
            || $this->hasRole(PermissionCatalog::HR_MANAGER_ROLE);
    }

    /**
     * Determine whether the user has authority to view or manage all tenant companies.
     */
    public function canManageAllCompanies(): bool
    {
        return $this->isSuperAdmin() || $this->canAccessAllTenantCompanies();
    }

    public function activeCompanyId(): ?int
    {
        return app(CompanyContext::class)->companyId() ?? ($this->company_id ? (int) $this->company_id : null);
    }

    public function canAccessCompanyInContext(int $companyId): bool
    {
        if ($this->isSuperAdmin()) {
            return true;
        }

        $context = app(CompanyContext::class);
        $activeCompanyId = $context->companyId();
        if ($activeCompanyId !== null) {
            return (int) $activeCompanyId === $companyId;
        }

        $accessibleIds = $context->accessibleCompanyIds();
        if (! empty($accessibleIds)) {
            return in_array($companyId, $accessibleIds, true);
        }

        return $this->company_id && (int) $this->company_id === $companyId;
    }

    public function canAccessCompany(int $companyId): bool
    {
        if ($this->isSuperAdmin()) {
            return true;
        }

        $company = Company::query()->find($companyId);
        if (! $company || ! $company->is_active) {
            return false;
        }

        $tenantId = $this->tenant_id ? (int) $this->tenant_id : null;
        if ($tenantId !== null && (int) $company->tenant_id !== $tenantId) {
            return false;
        }

        $tenant = $tenantId ? $this->tenant : $company->tenant;
        if ($tenant && ! $tenant->allow_multiple_companies && ! $company->is_default) {
            return false;
        }

        if ($this->canAccessAllTenantCompanies()) {
            return true;
        }

        return (int) $this->company_id === $companyId
            || $this->authorizedCompanies()->where('companies.id', $companyId)->exists();
    }

    /**
     * Resolve the linked employee profile by relation, user_id, or official email.
     */
    public function resolvedEmployee(): ?Employee
    {
        if ($this->employee) {
            return $this->employee;
        }

        return Employee::query()
            ->where(function ($query): void {
                $query->where('user_id', $this->id)
                    ->orWhere('official_email', $this->email);
            })
            ->first();
    }

    /**
     * Determine whether the user belongs to a Sales Department.
     */
    public function isInSalesDepartment(): bool
    {
        $employee = $this->resolvedEmployee();
        $department = $employee?->department ?? $this->department;

        return $department ? self::isSalesDepartment($department) : false;
    }

    /**
     * Check whether a Department model represents a Sales department.
     */
    public static function isSalesDepartment(Department $department): bool
    {
        $name = strtolower((string) $department->name);
        $code = strtolower((string) $department->code);

        return str_contains($name, 'sale') || str_contains($code, 'sale') || $code === 'sls';
    }

    /**
     * Human-readable active role name for UI display.
     */
    public function displayRoleName(): string
    {
        $spatieRole = $this->roles->first()?->name;
        if ($spatieRole) {
            return $spatieRole;
        }

        return PermissionCatalog::spatieRoleNameForLegacy((string) ($this->role ?: 'employee'));
    }

    /**
     * Send password reset notifications strictly through this user's tenant SMTP server.
     */
    public function sendPasswordResetNotification(#[\SensitiveParameter] $token): void
    {
        $mailer = app(TenantMailerService::class);
        $tenantId = $mailer->resolveTenantId($this);

        if (! $tenantId) {
            return;
        }

        $resetUrl = Route::has('password.reset')
            ? url(route('password.reset', [
                'token' => $token,
                'email' => $this->getEmailForPasswordReset(),
            ], false))
            : url('/reset-password?token='.urlencode((string) $token).'&email='.urlencode($this->getEmailForPasswordReset()));

        $expireMinutes = (int) config('auth.passwords.'.config('auth.defaults.passwords').'.expire', 60);

        $mailer->sendForTenant(
            tenantId: $tenantId,
            recipientEmail: $this->getEmailForPasswordReset(),
            mailable: new TenantResetPasswordMail($this->loadMissing('tenant'), $resetUrl, $expireMinutes),
            mailType: 'password_reset',
            companyId: $this->company_id ? (int) $this->company_id : null,
            candidateId: null,
            subjectHint: 'Password Reset Request',
        );
    }
}
