<?php

namespace App\Models;

use App\Support\PermissionCatalog;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Permission\Models\Role as SpatieRole;

class Role extends SpatieRole
{
    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_system' => 'boolean',
        ];
    }

    /**
     * Company / tenant that owns this role (null for global Super Admin).
     */
    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    /**
     * Employees assigned this role.
     */
    public function employees(): HasMany
    {
        return $this->hasMany(Employee::class);
    }

    /**
     * Candidates assigned this role.
     */
    public function candidates(): HasMany
    {
        return $this->hasMany(Candidate::class);
    }

    /**
     * Scope roles available for a company (all global shared roles).
     */
    public function scopeForCompany(Builder $query, int $companyId): Builder
    {
        return $query->where(function ($q) use ($companyId): void {
            $q->whereNull($this->getTable().'.company_id')
                ->orWhere($this->getTable().'.company_id', $companyId);
        });
    }

    /**
     * Scope global shared roles.
     */
    public function scopeGlobal(Builder $query): Builder
    {
        return $query->whereNull($this->getTable().'.company_id');
    }

    /**
     * Determine whether this is the global Super Admin role.
     */
    public function isGlobalSuperAdminRole(): bool
    {
        return strcasecmp($this->name, PermissionCatalog::SUPER_ADMIN_ROLE) === 0;
    }

    /**
     * Determine whether this is the protected system Tenant Admin role.
     */
    public function isProtectedTenantAdminRole(): bool
    {
        return (bool) $this->is_system
            && strcasecmp($this->name, PermissionCatalog::TENANT_ADMIN_ROLE) === 0;
    }
}
