<?php

namespace App\Models;

use App\Models\Traits\BelongsToCompany;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class RecruitmentCandidate extends Model
{
    use BelongsToCompany, HasFactory, SoftDeletes;

    public const STATUS_UPLOADED = 'uploaded_pending_screening';

    public const STATUS_REJECTED_SCREENING = 'rejected_screening';

    public const STATUS_SHORTLISTED_DEPT = 'shortlisted_dept_interview';

    public const STATUS_REJECTED_DEPT = 'rejected_dept_interview';

    public const STATUS_FORWARDED_ADMIN = 'forwarded_to_admin';

    public const STATUS_ADMIN_SCHEDULED = 'admin_interview_scheduled';

    public const STATUS_SELECTED = 'selected';

    public const STATUS_REJECTED_FINAL = 'rejected_final';

    protected $fillable = [
        'company_id',
        'department_id',
        'uploaded_by',
        'department_reviewer_id',
        'admin_reviewer_id',
        'candidate_code',
        'candidate_name',
        'date_of_birth',
        'gender',
        'email',
        'phone',
        'address',
        'position_applied',
        'notes',
        'resume_path',
        'resume_original_name',
        'resume_mime_type',
        'resume_size_bytes',
        'status',
        'screening_decision',
        'screening_remarks',
        'screened_by',
        'screened_at',
        'final_decision',
        'final_remarks',
        'final_decided_by',
        'final_decided_at',
        'onboarding_candidate_id',
        'onboarding_initiated_at',
        'updated_by',
        'deleted_by',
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
            'screened_at' => 'datetime',
            'final_decided_at' => 'datetime',
            'onboarding_initiated_at' => 'datetime',
            'resume_size_bytes' => 'integer',
        ];
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function departmentReviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'department_reviewer_id');
    }

    public function adminReviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'admin_reviewer_id');
    }

    public function screener(): BelongsTo
    {
        return $this->belongsTo(User::class, 'screened_by');
    }

    public function finalDecider(): BelongsTo
    {
        return $this->belongsTo(User::class, 'final_decided_by');
    }

    public function onboardingCandidate(): BelongsTo
    {
        return $this->belongsTo(Candidate::class, 'onboarding_candidate_id');
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function deleter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'deleted_by');
    }

    public function interviews(): HasMany
    {
        return $this->hasMany(RecruitmentInterview::class)->orderBy('id');
    }

    public function activityLogs(): HasMany
    {
        return $this->hasMany(RecruitmentActivityLog::class)->orderByDesc('id');
    }

    public function departmentInterview(): ?RecruitmentInterview
    {
        return $this->interviews->where('round_type', RecruitmentInterview::ROUND_DEPARTMENT)->last();
    }

    public function adminInterview(): ?RecruitmentInterview
    {
        return $this->interviews->where('round_type', RecruitmentInterview::ROUND_ADMIN)->last();
    }

    public function isClosed(): bool
    {
        return in_array($this->status, [
            self::STATUS_REJECTED_SCREENING,
            self::STATUS_REJECTED_DEPT,
            self::STATUS_REJECTED_FINAL,
        ], true);
    }

    public function isEligibleForOnboarding(): bool
    {
        return $this->status === self::STATUS_SELECTED && $this->onboarding_candidate_id === null;
    }

    /**
     * Determine whether this recruitment candidate is protected from deletion due to stage or linked onboarding records.
     */
    public function deletionRestrictionReason(): ?string
    {
        if ($this->status === self::STATUS_SELECTED) {
            return 'Candidates marked as Selected by Admin cannot be deleted.';
        }

        if ($this->onboarding_candidate_id !== null) {
            return 'Candidates linked to an Employee Onboarding or Employee Conversion record cannot be deleted.';
        }

        return null;
    }

    public function canBeDeleted(): bool
    {
        return $this->deletionRestrictionReason() === null;
    }

    /**
     * @return array<string, string>
     */
    public static function statusOptions(): array
    {
        return [
            self::STATUS_UPLOADED => 'Pending Dept Screening',
            self::STATUS_SHORTLISTED_DEPT => 'Shortlisted for Dept Interview',
            self::STATUS_FORWARDED_ADMIN => 'Forwarded to Admin Round',
            self::STATUS_ADMIN_SCHEDULED => 'Admin Interview Scheduled',
            self::STATUS_SELECTED => 'Selected (Ready for Onboarding)',
            self::STATUS_REJECTED_SCREENING => 'Rejected (Screening)',
            self::STATUS_REJECTED_DEPT => 'Rejected (Dept Interview)',
            self::STATUS_REJECTED_FINAL => 'Rejected (Final Round)',
        ];
    }

    public function getStatusLabelAttribute(): string
    {
        return match ($this->status) {
            self::STATUS_UPLOADED => 'Pending Dept Screening',
            self::STATUS_REJECTED_SCREENING => 'Rejected (Screening)',
            self::STATUS_SHORTLISTED_DEPT => 'Shortlisted for Dept Interview',
            self::STATUS_REJECTED_DEPT => 'Rejected (Dept Interview)',
            self::STATUS_FORWARDED_ADMIN => 'Forwarded to Admin Round',
            self::STATUS_ADMIN_SCHEDULED => 'Admin Interview Scheduled',
            self::STATUS_SELECTED => 'Selected (Ready for Onboarding)',
            self::STATUS_REJECTED_FINAL => 'Rejected (Final Round)',
            default => ucwords(str_replace('_', ' ', $this->status)),
        };
    }

    public function getStatusBadgeClassesAttribute(): string
    {
        return match ($this->status) {
            self::STATUS_UPLOADED => 'bg-amber-50 text-amber-700 border-amber-200',
            self::STATUS_SHORTLISTED_DEPT => 'bg-blue-50 text-blue-700 border-blue-200',
            self::STATUS_FORWARDED_ADMIN, self::STATUS_ADMIN_SCHEDULED => 'bg-indigo-50 text-indigo-700 border-indigo-200',
            self::STATUS_SELECTED => 'bg-emerald-50 text-emerald-700 border-emerald-200',
            self::STATUS_REJECTED_SCREENING, self::STATUS_REJECTED_DEPT, self::STATUS_REJECTED_FINAL => 'bg-rose-50 text-rose-700 border-rose-200',
            default => 'bg-slate-100 text-slate-700 border-slate-200',
        };
    }

    public static function generateUniqueCode(int $companyId): string
    {
        $maxId = (int) self::withoutGlobalScopes()->withTrashed()->where('company_id', $companyId)->count() + 1;
        $code = 'REC-'.str_pad((string) $maxId, 4, '0', STR_PAD_LEFT);

        while (self::withoutGlobalScopes()->withTrashed()->where('company_id', $companyId)->where('candidate_code', $code)->exists()) {
            $maxId++;
            $code = 'REC-'.str_pad((string) $maxId, 4, '0', STR_PAD_LEFT);
        }

        return $code;
    }
}
