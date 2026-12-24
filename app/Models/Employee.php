<?php

namespace App\Models;

use App\Models\Traits\BelongsToCompany;
use App\Services\RolePermissionService;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

class Employee extends Model
{
    use BelongsToCompany, HasFactory;

    protected $fillable = [
        'company_id',
        'candidate_id',
        'user_id',
        'employee_code',
        'first_name',
        'last_name',
        'gender',
        'date_of_birth',
        'official_email',
        'personal_email',
        'mobile',
        'alternate_contact_number',
        'current_address',
        'permanent_address',
        'highest_education',
        'department_id',
        'location_id',
        'role_id',
        'designation_id',
        'reporting_manager_id',
        'date_of_joining',
        'ctc',
        'employment_type',
        'work_location',
        'has_work_experience',
        'employment_status',
        'medical_details',
        'reference_2_name',
        'nominee_name',
        'nominee_relationship',
        'nominee_contact_number',
        'nominee_address',
        'bank_account_number',
        'bank_ifsc_code',
        'pan_number',
        'aadhaar_number',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'date_of_birth' => 'date',
            'date_of_joining' => 'date',
            'ctc' => 'decimal:2',
            'has_work_experience' => 'boolean',
            'bank_account_number' => 'encrypted',
            'pan_number' => 'encrypted',
        ];
    }

    protected function fullName(): Attribute
    {
        return Attribute::make(
            get: fn (): string => trim("{$this->first_name} {$this->last_name}")
        );
    }

    public function candidate(): BelongsTo
    {
        return $this->belongsTo(Candidate::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class);
    }

    public function designation(): BelongsTo
    {
        return $this->belongsTo(Designation::class);
    }

    public function reportingManager(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reporting_manager_id');
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function location(): BelongsTo
    {
        return $this->belongsTo(Location::class);
    }

    public function shiftAssignments(): HasMany
    {
        return $this->hasMany(EmployeeShiftAssignment::class);
    }

    public function attendanceRecords(): HasMany
    {
        return $this->hasMany(AttendanceRecord::class);
    }

    public function dailyStatusReports(): HasMany
    {
        return $this->hasMany(DailyStatusReport::class);
    }

    public function meetings(): HasMany
    {
        return $this->hasMany(Meeting::class);
    }

    public function attendancePunches(): HasMany
    {
        return $this->hasMany(AttendancePunch::class);
    }

    public function faceProfile(): HasOne
    {
        return $this->hasOne(EmployeeFaceProfile::class)->where('is_active', true);
    }

    public function faceProfiles(): HasMany
    {
        return $this->hasMany(EmployeeFaceProfile::class);
    }

    public function faceVerificationLogs(): HasMany
    {
        return $this->hasMany(AttendanceFaceVerificationLog::class);
    }

    /**
     * Check if the employee has an active registered face profile.
     */
    public function hasActiveFaceProfile(): bool
    {
        return $this->faceProfile()->exists();
    }

    /**
     * Is face registered attribute helper.
     */
    public function getIsFaceRegisteredAttribute(): bool
    {
        return $this->hasActiveFaceProfile();
    }

    /**
     * Get active shift for a given date (defaults to today).
     */
    public function getShiftForDate(?string $date = null): ?EmployeeShift
    {
        $targetDate = $date ?? Carbon::today()->toDateString();

        $assignment = $this->shiftAssignments()
            ->where('is_active', true)
            ->whereDate('effective_from', '<=', $targetDate)
            ->where(function ($q) use ($targetDate): void {
                $q->whereNull('effective_to')
                    ->orWhereDate('effective_to', '>=', $targetDate);
            })
            ->latest('effective_from')
            ->first();

        if ($assignment?->shift) {
            return $assignment->shift;
        }

        // Fallback to location-specific shift or company-wide general shift
        return EmployeeShift::where('company_id', $this->company_id)
            ->where('is_active', true)
            ->when($this->location_id, fn ($q) => $q->where(fn ($sub) => $sub->where('location_id', $this->location_id)->orWhereNull('location_id')))
            ->orderByRaw('location_id IS NOT NULL DESC')
            ->first();
    }

    /**
     * Dynamic role / designation name resolution.
     */
    public function getRoleNameAttribute(): string
    {
        return $this->role?->name
            ?? $this->designation?->title
            ?? $this->candidate?->role?->name
            ?? $this->candidate?->designation_title
            ?? $this->candidate?->designation
            ?? '—';
    }

    /**
     * Dynamic designation title resolution (backward compatibility).
     */
    public function getDesignationTitleAttribute(): string
    {
        return $this->role_name;
    }

    /**
     * Dynamic department name resolution.
     */
    public function getDepartmentNameAttribute(): string
    {
        return $this->department?->name
            ?? $this->candidate?->department?->name
            ?? '—';
    }

    /**
     * Masked PAN for UI.
     */
    public function getMaskedPanAttribute(): string
    {
        try {
            $raw = (string) $this->pan_number;
            if (strlen($raw) === 10) {
                return substr($raw, 0, 5).'****'.substr($raw, -1);
            }
            if (! empty($raw)) {
                return 'ABCDE****F';
            }
        } catch (\Throwable) {
            return 'Encrypted / Protected';
        }

        return $this->candidate?->masked_pan ?? '—';
    }

    /**
     * Masked Aadhaar for UI.
     */
    public function getMaskedAadhaarAttribute(): string
    {
        try {
            $raw = (string) $this->aadhaar_number;
            $digits = preg_replace('/\D/', '', $raw);
            if (strlen($digits) >= 4) {
                return 'XXXX-XXXX-'.substr($digits, -4);
            }
        } catch (\Throwable) {
            return 'Encrypted / Protected';
        }

        return $this->candidate?->masked_aadhaar ?? '—';
    }

    /**
     * Status badge Tailwind styles.
     */
    public function getStatusBadgeClassesAttribute(): string
    {
        return match (strtolower((string) $this->employment_status)) {
            'active', 'confirmed' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
            'probation' => 'bg-amber-50 text-amber-700 border-amber-200',
            'notice_period' => 'bg-orange-50 text-orange-700 border-orange-200',
            'resigned', 'relieved' => 'bg-slate-100 text-slate-700 border-slate-200',
            'terminated' => 'bg-rose-50 text-rose-700 border-rose-200',
            default => 'bg-blue-50 text-blue-700 border-blue-200',
        };
    }

    /**
     * Human readable status label.
     */
    public function getStatusLabelAttribute(): string
    {
        return match (strtolower((string) $this->employment_status)) {
            'probation' => 'On Probation',
            'confirmed' => 'Confirmed',
            'active' => 'Active',
            'notice_period' => 'Notice Period',
            'resigned' => 'Resigned',
            'relieved' => 'Relieved',
            'terminated' => 'Terminated',
            default => ucfirst(str_replace('_', ' ', $this->employment_status ?: 'Active')),
        };
    }

    /**
     * Generate unique sequential employee code per company.
     * Formats:
     * - Highbrow Technologies: HT-0001
     * - SAPARITO HOSPITALITY SERVICES: SHS-0001
     * - ARIPL: ARIPL-0001
     */
    public static function generateUniqueCode(int $companyId): string
    {
        $company = Company::find($companyId);
        $prefix = 'HT';
        if ($company) {
            $name = strtolower($company->name);
            if (str_contains($name, 'saparito')) {
                $prefix = 'SHS';
            } elseif (str_contains($name, 'aripl')) {
                $prefix = 'ARIPL';
            } elseif (str_contains($name, 'highbrow')) {
                $prefix = 'HT';
            } elseif (! empty($company->code) && $company->code !== 'code') {
                $prefix = strtoupper($company->code);
            }
        }

        $existingCodes = self::withoutGlobalScopes()
            ->where('company_id', $companyId)
            ->where('employee_code', 'like', $prefix.'-%')
            ->pluck('employee_code');

        $maxNumber = 0;
        foreach ($existingCodes as $existingCode) {
            if (preg_match('/^'.preg_quote($prefix, '/').'-(\d+)$/i', (string) $existingCode, $matches)) {
                $num = (int) $matches[1];
                if ($num > $maxNumber) {
                    $maxNumber = $num;
                }
            }
        }

        $nextNumber = $maxNumber + 1;
        $code = $prefix.'-'.str_pad((string) $nextNumber, 4, '0', STR_PAD_LEFT);

        while (
            self::withoutGlobalScopes()->where('company_id', $companyId)->where('employee_code', $code)->exists()
            || User::where('employee_code', $code)->exists()
        ) {
            $nextNumber++;
            $code = $prefix.'-'.str_pad((string) $nextNumber, 4, '0', STR_PAD_LEFT);
        }

        return $code;
    }

    /**
     * Create or retrieve an Employee record from an approved Candidate.
     */
    public static function createFromCandidate(Candidate $candidate): self
    {
        $existing = self::where('candidate_id', $candidate->id)->first();
        if ($existing) {
            return $existing;
        }

        $empCode = self::generateUniqueCode($candidate->company_id);

        // Derive role_id and designation_id
        $roleId = $candidate->role_id;
        $designationId = $candidate->designation_id;
        $roleTitle = ! empty($candidate->attributes['designation']) ? trim($candidate->attributes['designation']) : null;

        if (! $roleId && $designationId) {
            $desig = Designation::find($designationId);
            if ($desig) {
                $role = Role::firstOrCreate(
                    [
                        'name' => trim($desig->title),
                        'guard_name' => 'web',
                    ],
                    [
                        'company_id' => null,
                        'description' => "Role for {$desig->title}",
                        'is_system' => false,
                    ]
                );
                $roleId = $role->id;
            }
        } elseif (! $roleId && $roleTitle) {
            $role = Role::firstOrCreate(
                [
                    'name' => $roleTitle,
                    'guard_name' => 'web',
                ],
                [
                    'company_id' => null,
                    'description' => "Role for {$roleTitle}",
                    'is_system' => false,
                ]
            );
            $roleId = $role->id;
        }

        if (! $designationId && $roleId) {
            $role = Role::find($roleId);
            if ($role) {
                $desig = Designation::firstOrCreate(
                    [
                        'company_id' => $candidate->company_id,
                        'title' => $role->name,
                    ],
                    [
                        'department_id' => $candidate->department_id,
                        'is_active' => true,
                    ]
                );
                $designationId = $desig->id;
            }
        }

        if ($candidate->role_id !== $roleId || $candidate->designation_id !== $designationId) {
            $candidate->update([
                'role_id' => $roleId,
                'designation_id' => $designationId,
            ]);
        }

        // Derive unique official email
        $cleanFirst = preg_replace('/[^a-zA-Z0-9]/', '', strtolower($candidate->first_name));
        $cleanLast = preg_replace('/[^a-zA-Z0-9]/', '', strtolower($candidate->last_name ?? ''));
        $emailPrefix = trim($cleanFirst.($cleanLast ? '.'.$cleanLast : ''));
        if (empty($emailPrefix)) {
            $emailPrefix = 'employee'.$candidate->id;
        }
        $companyDomain = 'highbrowhr.com';
        if ($candidate->company) {
            $compSlug = strtolower(preg_replace('/[^a-zA-Z0-9]/', '', $candidate->company->code ?: $candidate->company->name));
            if (str_contains($compSlug, 'saparito')) {
                $companyDomain = 'saparito.com';
            } elseif (str_contains($compSlug, 'aripl')) {
                $companyDomain = 'aripl.com';
            }
        }
        $officialEmail = "{$emailPrefix}@{$companyDomain}";
        $emailSuffix = 1;
        while (
            self::withoutGlobalScopes()->where('official_email', $officialEmail)->exists()
            || User::where('email', $officialEmail)->exists()
        ) {
            $officialEmail = $emailSuffix === 1
                ? "{$emailPrefix}.{$candidate->id}@{$companyDomain}"
                : "{$emailPrefix}.{$candidate->id}.{$emailSuffix}@{$companyDomain}";
            $emailSuffix++;
        }

        $tenantId = $candidate->tenant_id ?? Company::query()->whereKey($candidate->company_id)->value('tenant_id');

        // Resolve location for company
        $primaryLocation = CompanyLocation::where('company_id', $candidate->company_id)
            ->where('is_primary', true)
            ->first()
            ?? CompanyLocation::where('company_id', $candidate->company_id)->first();
        $locationId = $primaryLocation?->location_id;

        // Auto-provision employee portal & kiosk user login
        $user = User::firstOrCreate(
            ['employee_code' => $empCode],
            [
                'name' => trim("{$candidate->first_name} ".($candidate->last_name ?? '')),
                'email' => $officialEmail,
                'password' => Hash::make(User::DEFAULT_PORTAL_PASSWORD),
                'must_change_password' => true,
                'tenant_id' => $tenantId,
                'company_id' => $candidate->company_id,
                'department_id' => $candidate->department_id,
                'role' => 'employee',
                'is_active' => true,
            ]
        );
        if ($tenantId && ! $user->tenant_id) {
            $user->forceFill(['tenant_id' => $tenantId])->save();
        }
        if (Schema::hasTable('company_user') && $tenantId) {
            DB::table('company_user')->insertOrIgnore([
                'tenant_id' => $tenantId,
                'company_id' => $candidate->company_id,
                'user_id' => $user->id,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
        app(RolePermissionService::class)->syncLegacyRole($user);

        try {
            $safePan = $candidate->pan_number;
        } catch (\Throwable) {
            $safePan = null;
        }

        try {
            $safeAadhaar = $candidate->aadhaar_number;
            $safeAadhaar = is_string($safeAadhaar) ? mb_substr($safeAadhaar, 0, 50) : $safeAadhaar;
        } catch (\Throwable) {
            $safeAadhaar = null;
        }

        $employee = self::create([
            'tenant_id' => $tenantId,
            'company_id' => $candidate->company_id,
            'candidate_id' => $candidate->id,
            'user_id' => $user->id,
            'location_id' => $locationId,
            'employee_code' => $empCode,
            'first_name' => $candidate->first_name,
            'last_name' => $candidate->last_name ?? '',
            'gender' => $candidate->gender ?? 'Other',
            'date_of_birth' => $candidate->date_of_birth ?? Carbon::now()->subYears(22)->toDateString(),
            'official_email' => $officialEmail,
            'personal_email' => $candidate->email,
            'mobile' => $candidate->mobile,
            'alternate_contact_number' => $candidate->alternate_contact_number,
            'current_address' => $candidate->current_address ?? 'Address on record',
            'permanent_address' => $candidate->permanent_address ?? 'Address on record',
            'highest_education' => $candidate->highest_education ?? 'Graduate',
            'department_id' => $candidate->department_id,
            'role_id' => $roleId,
            'designation_id' => $designationId,
            'date_of_joining' => $candidate->actual_joining_date ?? $candidate->tentative_joining_date ?? Carbon::now()->toDateString(),
            'ctc' => $candidate->offered_ctc ?? $candidate->expected_ctc ?? 600000.00,
            'employment_type' => $candidate->employment_type ?? 'full_time',
            'work_location' => $candidate->work_location ?? ($primaryLocation?->location?->name ?? 'Headquarters'),
            'has_work_experience' => (bool) $candidate->has_work_experience,
            'employment_status' => 'active',
            'medical_details' => $candidate->medical_details,
            'reference_2_name' => $candidate->reference_2_name,
            'nominee_name' => $candidate->nominee_name,
            'nominee_relationship' => $candidate->nominee_relationship,
            'nominee_contact_number' => $candidate->nominee_contact_number,
            'nominee_address' => $candidate->nominee_address,
            'pan_number' => $safePan,
            'aadhaar_number' => $safeAadhaar,
        ]);

        // Auto-assign default shift
        $defaultShift = EmployeeShift::where('company_id', $candidate->company_id)
            ->where('is_active', true)
            ->when($locationId, fn ($q) => $q->where(fn ($sub) => $sub->where('location_id', $locationId)->orWhereNull('location_id')))
            ->orderByRaw('location_id IS NOT NULL DESC')
            ->first();

        if ($defaultShift) {
            EmployeeShiftAssignment::firstOrCreate(
                [
                    'company_id' => $candidate->company_id,
                    'employee_id' => $employee->id,
                    'shift_id' => $defaultShift->id,
                    'effective_from' => $employee->date_of_joining ?? Carbon::today()->toDateString(),
                ],
                ['is_active' => true]
            );
        }

        $candidate->update([
            'current_stage' => 'joined',
            'actual_joining_date' => $employee->date_of_joining,
        ]);

        return $employee;
    }
}
