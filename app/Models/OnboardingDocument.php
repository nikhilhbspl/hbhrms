<?php

namespace App\Models;

use App\Models\Traits\BelongsToCompany;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OnboardingDocument extends Model
{
    use BelongsToCompany, HasFactory;

    protected $fillable = [
        'company_id',
        'candidate_id',
        'document_type',
        'title',
        'is_mandatory',
        'file_path',
        'file_name',
        'file_size_bytes',
        'file_mime_type',
        'document_number',
        'status',
        'rejection_reason',
        'verified_by',
        'verified_at',
        'uploaded_at',
        'metadata',
    ];

    protected function casts(): array
    {
        return [
            'is_mandatory' => 'boolean',
            'document_number' => 'encrypted',
            'verified_at' => 'datetime',
            'uploaded_at' => 'datetime',
            'metadata' => 'array',
        ];
    }

    public function candidate(): BelongsTo
    {
        return $this->belongsTo(Candidate::class);
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }
}
