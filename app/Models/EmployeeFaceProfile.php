<?php

namespace App\Models;

use App\Models\Traits\BelongsToCompany;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Crypt;
use Throwable;

class EmployeeFaceProfile extends Model
{
    use BelongsToCompany, HasFactory;

    protected $fillable = [
        'company_id',
        'employee_id',
        'encrypted_embedding',
        'model_version',
        'quality_score',
        'sample_photo_path',
        'is_active',
        'registered_by',
        'registered_at',
        'deactivated_by',
        'deactivated_at',
        'deactivation_reason',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'quality_score' => 'float',
            'is_active' => 'boolean',
            'registered_at' => 'datetime',
            'deactivated_at' => 'datetime',
        ];
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function registeredBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'registered_by');
    }

    public function deactivatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'deactivated_by');
    }

    public function verificationLogs(): HasMany
    {
        return $this->hasMany(AttendanceFaceVerificationLog::class, 'employee_id', 'employee_id');
    }

    /**
     * Safely decrypt the 512-dimensional vector embedding.
     *
     * @return array<float>|null
     */
    public function getDecryptedEmbedding(): ?array
    {
        if (empty($this->encrypted_embedding)) {
            return null;
        }

        try {
            $json = Crypt::decryptString($this->encrypted_embedding);
            $vector = json_decode($json, true);

            return is_array($vector) ? $vector : null;
        } catch (Throwable) {
            return null;
        }
    }

    /**
     * Serialize and encrypt the 512-dimensional embedding vector.
     *
     * @param  array<float>  $vector
     */
    public function setDecryptedEmbedding(array $vector): void
    {
        $this->encrypted_embedding = Crypt::encryptString(json_encode(array_values($vector)));
    }
}
