<?php

namespace App\Models;

use App\Models\Traits\BelongsToCompany;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OnboardingToken extends Model
{
    use BelongsToCompany, HasFactory;

    protected $fillable = [
        'company_id',
        'candidate_id',
        'token',
        'token_hash',
        'expires_at',
        'last_accessed_at',
        'is_revoked',
    ];

    protected function casts(): array
    {
        return [
            'expires_at' => 'datetime',
            'last_accessed_at' => 'datetime',
            'is_revoked' => 'boolean',
        ];
    }

    public function candidate(): BelongsTo
    {
        return $this->belongsTo(Candidate::class);
    }

    public function isValid(): bool
    {
        return ! $this->is_revoked && $this->expires_at->isFuture();
    }
}
