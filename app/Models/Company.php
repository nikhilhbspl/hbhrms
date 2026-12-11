<?php

namespace App\Models;

use App\Services\RolePermissionService;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Schema;

class Company extends Model
{
    use HasFactory;

    protected static function booted(): void
    {
        static::created(function (Company $company): void {
            if (Schema::hasTable(config('permission.table_names.roles', 'roles'))) {
                app(RolePermissionService::class)->provisionCompanyRoles($company);
            }
        });
    }

    protected $fillable = [
        'name',
        'tenant_id',
        'is_default',
        'slug',
        'subdomain',
        'logo_path',
        'official_email',
        'phone',
        'website',
        'address',
        'city',
        'state',
        'country',
        'tax_identifier',
        'is_active',
        'settings',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'is_default' => 'boolean',
            'settings' => 'array',
        ];
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function authorizedUsers(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'company_user')
            ->withPivot('tenant_id')
            ->withTimestamps();
    }

    public function departments(): HasMany
    {
        return $this->hasMany(Department::class);
    }

    public function designations(): HasMany
    {
        return $this->hasMany(Designation::class);
    }

    public function candidates(): HasMany
    {
        return $this->hasMany(Candidate::class);
    }

    public function employees(): HasMany
    {
        return $this->hasMany(Employee::class);
    }

    public function roles(): HasMany
    {
        return $this->hasMany(Role::class);
    }

    public function locations(): BelongsToMany
    {
        return $this->belongsToMany(Location::class, 'company_locations')
            ->withPivot(['is_primary', 'is_active'])
            ->withTimestamps();
    }

    public function companyLocations(): HasMany
    {
        return $this->hasMany(CompanyLocation::class);
    }

    public function shifts(): HasMany
    {
        return $this->hasMany(EmployeeShift::class);
    }

    public function attendanceRecords(): HasMany
    {
        return $this->hasMany(AttendanceRecord::class);
    }

    public function attendancePunches(): HasMany
    {
        return $this->hasMany(AttendancePunch::class);
    }

    public function attendanceDevices(): HasMany
    {
        return $this->hasMany(AttendanceDevice::class);
    }

    public function holidays(): HasMany
    {
        return $this->hasMany(AttendanceHoliday::class);
    }
}
