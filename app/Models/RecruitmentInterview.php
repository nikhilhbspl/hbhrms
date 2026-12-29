<?php

namespace App\Models;

use App\Models\Traits\BelongsToCompany;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RecruitmentInterview extends Model
{
    use BelongsToCompany, HasFactory;

    public const ROUND_DEPARTMENT = 'department';

    public const ROUND_ADMIN = 'admin';

    protected $fillable = [
        'company_id',
        'recruitment_candidate_id',
        'round_type',
        'interviewer_id',
        'proposed_date',
        'time_slots',
        'selected_slot',
        'technical_rating',
        'communication_rating',
        'problem_solving_rating',
        'culture_fit_rating',
        'overall_rating',
        'strengths',
        'concerns',
        'feedback_summary',
        'decision',
        'submitted_at',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'proposed_date' => 'date',
            'time_slots' => 'array',
            'submitted_at' => 'datetime',
            'technical_rating' => 'integer',
            'communication_rating' => 'integer',
            'problem_solving_rating' => 'integer',
            'culture_fit_rating' => 'integer',
            'overall_rating' => 'integer',
        ];
    }

    public function recruitmentCandidate(): BelongsTo
    {
        return $this->belongsTo(RecruitmentCandidate::class);
    }

    public function interviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'interviewer_id');
    }

    public function getAverageScoreAttribute(): ?float
    {
        $ratings = array_filter([
            $this->technical_rating,
            $this->communication_rating,
            $this->problem_solving_rating,
            $this->culture_fit_rating,
            $this->overall_rating,
        ], fn ($value): bool => $value !== null);

        if ($ratings === []) {
            return null;
        }

        return round(array_sum($ratings) / count($ratings), 1);
    }
}
