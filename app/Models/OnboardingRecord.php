<?php

namespace App\Models;

use App\Models\Traits\BelongsToCompany;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class OnboardingRecord extends Model
{
    use BelongsToCompany, HasFactory, SoftDeletes;

    protected $fillable = [
        'company_id',
        'candidate_id',
        'portal_invitation_sent_at',
        'form_completed_at',
        'documents_submitted_at',
        'verification_completed_at',
        'is_ready_for_conversion',
        'completion_percentage',
        'deleted_by',
    ];

    /**
     * Attributes hidden from serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'deleted_by',
    ];

    protected function casts(): array
    {
        return [
            'portal_invitation_sent_at' => 'datetime',
            'form_completed_at' => 'datetime',
            'documents_submitted_at' => 'datetime',
            'verification_completed_at' => 'datetime',
            'is_ready_for_conversion' => 'boolean',
            'completion_percentage' => 'integer',
        ];
    }

    public function candidate(): BelongsTo
    {
        return $this->belongsTo(Candidate::class);
    }
}
