<?php

namespace App\Models;

use App\Models\Traits\BelongsToCompany;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class Candidate extends Model
{
    use BelongsToCompany, HasFactory, SoftDeletes;

    protected $fillable = [
        'company_id',
        'first_name',
        'last_name',
        'email',
        'mobile',
        'date_of_birth',
        'gender',
        'current_address',
        'permanent_address',
        'alternate_contact_number',
        'reference_2_name',
        'medical_details',
        'nominee_name',
        'nominee_relationship',
        'nominee_contact_number',
        'nominee_address',
        'department_id',
        'role_id',
        'designation_id',
        'designation',
        'highest_education',
        'aadhaar_number',
        'pan_number',
        'has_work_experience',
        'terms_accepted_at',
        'onboarding_status',
        'invitation_sent_at',
        'submitted_at',
        'form_locked',
        'reopened_at',
        'reopened_by',
        'deleted_by',
        'reporting_manager_id',
        'recruiter_id',
        'expected_ctc',
        'offered_ctc',
        'employment_type',
        'work_location',
        'resume_path',
        'photo_path',
        'current_stage',
        'ai_match_score',
        'rating',
        'tentative_joining_date',
        'actual_joining_date',
        'internal_notes',
    ];

    /**
     * Attributes that should be hidden for serialization to ensure
     * internal audit fields like deleted_by are never exposed to UI or APIs.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'deleted_by',
    ];

    protected function casts(): array
    {
        return [
            'date_of_birth' => 'date',
            'tentative_joining_date' => 'date',
            'actual_joining_date' => 'date',
            'expected_ctc' => 'decimal:2',
            'offered_ctc' => 'decimal:2',
            'ai_match_score' => 'integer',
            'rating' => 'integer',
            'has_work_experience' => 'boolean',
            'form_locked' => 'boolean',
            'terms_accepted_at' => 'datetime',
            'invitation_sent_at' => 'datetime',
            'submitted_at' => 'datetime',
            'reopened_at' => 'datetime',
            'aadhaar_number' => 'encrypted',
            'pan_number' => 'encrypted',
        ];
    }

    protected function fullName(): Attribute
    {
        return Attribute::make(
            get: function (): string {
                $name = trim("{$this->first_name} {$this->last_name}");

                return $name !== '' ? $name : 'Unnamed Candidate';
            }
        );
    }

    public function designationTitle(): string
    {
        if ($this->relationLoaded('role') && $this->role) {
            return $this->role->name;
        }

        if ($this->role_id && $this->role) {
            return $this->role->name;
        }

        if ($this->relationLoaded('designationRelation') && $this->designationRelation) {
            return $this->designationRelation->title;
        }

        if ($this->designation_id && $this->designationRelation) {
            return $this->designationRelation->title;
        }

        if (! empty($this->attributes['designation'])) {
            return $this->attributes['designation'];
        }

        return 'Not Specified';
    }

    public function getRoleNameAttribute(): string
    {
        return $this->designationTitle();
    }

    public function getDesignationTitleAttribute(): string
    {
        return $this->designationTitle();
    }

    public function getMaskedAadhaarAttribute(): string
    {
        try {
            $raw = (string) $this->aadhaar_number;
            $digits = preg_replace('/\D/', '', $raw);
            if (strlen($digits) >= 4) {
                return 'XXXX-XXXX-'.substr($digits, -4);
            }
            if (strlen($raw) > 0) {
                return 'XXXX-XXXX-'.substr($raw, -4);
            }
        } catch (\Throwable) {
            return 'Encrypted / Protected';
        }

        return '—';
    }

    public function getMaskedPanAttribute(): string
    {
        try {
            $raw = trim((string) $this->pan_number);
            if (strlen($raw) >= 4) {
                return 'XXXXX'.substr($raw, -4);
            }
        } catch (\Throwable) {
            return 'Encrypted / Protected';
        }

        return '—';
    }

    public function getStatusLabelAttribute(): string
    {
        return match ($this->onboarding_status) {
            'link_generated' => 'Link Generated',
            'link_sent' => 'Link Sent',
            'pending' => 'Pending',
            'submitted' => 'Submitted',
            'under_review' => 'Under Review',
            'approved' => 'Approved',
            'rejected' => 'Rejected',
            default => ucfirst(str_replace('_', ' ', $this->onboarding_status ?? 'Link Generated')),
        };
    }

    public function getStatusBadgeClassesAttribute(): string
    {
        return match ($this->onboarding_status) {
            'link_generated' => 'bg-slate-100 text-slate-700 border-slate-200',
            'link_sent' => 'bg-sky-50 text-sky-700 border-sky-200',
            'pending' => 'bg-amber-50 text-amber-700 border-amber-200',
            'submitted' => 'bg-blue-50 text-blue-700 border-blue-200',
            'under_review' => 'bg-indigo-50 text-indigo-700 border-indigo-200',
            'approved' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
            'rejected' => 'bg-rose-50 text-rose-700 border-rose-200',
            default => 'bg-slate-100 text-slate-700 border-slate-200',
        };
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class);
    }

    public function designationRelation(): BelongsTo
    {
        return $this->belongsTo(Designation::class, 'designation_id');
    }

    public function designation(): BelongsTo
    {
        return $this->belongsTo(Designation::class, 'designation_id');
    }

    public function reportingManager(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reporting_manager_id');
    }

    public function recruiter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recruiter_id');
    }

    public function reopenedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reopened_by');
    }

    public function deletedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'deleted_by');
    }

    public function onboardingRecord(): HasOne
    {
        return $this->hasOne(OnboardingRecord::class);
    }

    public function statusHistories(): HasMany
    {
        return $this->hasMany(CandidateStatusHistory::class);
    }

    public function tokens(): HasMany
    {
        return $this->hasMany(OnboardingToken::class);
    }

    public function latestToken(): HasOne
    {
        return $this->hasOne(OnboardingToken::class)->latestOfMany();
    }

    public function documents(): HasMany
    {
        return $this->hasMany(OnboardingDocument::class);
    }

    public function offerLetters(): HasMany
    {
        return $this->hasMany(OfferLetter::class);
    }

    public function tasks(): HasMany
    {
        return $this->hasMany(OnboardingTask::class);
    }

    public function employee(): HasOne
    {
        return $this->hasOne(Employee::class);
    }

    public function recruitmentCandidate(): HasOne
    {
        return $this->hasOne(RecruitmentCandidate::class, 'onboarding_candidate_id');
    }
}
