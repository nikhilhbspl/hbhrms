<?php

namespace App\Models;

use App\Models\Traits\BelongsToCompany;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AttendanceFaceVerificationLog extends Model
{
    use BelongsToCompany, HasFactory;

    protected $fillable = [
        'company_id',
        'employee_id',
        'attendance_record_id',
        'attendance_punch_id',
        'punch_type',
        'verification_status',
        'similarity_score',
        'threshold_applied',
        'is_liveness_verified',
        'liveness_score',
        'ip_address',
        'photo_path',
        'error_details',
        'metadata',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'similarity_score' => 'float',
            'threshold_applied' => 'float',
            'is_liveness_verified' => 'boolean',
            'liveness_score' => 'float',
            'metadata' => 'array',
        ];
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function attendanceRecord(): BelongsTo
    {
        return $this->belongsTo(AttendanceRecord::class);
    }

    public function attendancePunch(): BelongsTo
    {
        return $this->belongsTo(AttendancePunch::class);
    }

    /**
     * Status badge Tailwind CSS classes.
     */
    public function getStatusBadgeClassesAttribute(): string
    {
        return match ($this->verification_status) {
            'success' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
            'face_mismatch' => 'bg-rose-50 text-rose-700 border-rose-200',
            'liveness_failed' => 'bg-amber-50 text-amber-700 border-amber-200',
            'not_registered' => 'bg-slate-100 text-slate-700 border-slate-200',
            default => 'bg-rose-50 text-rose-700 border-rose-200',
        };
    }

    /**
     * Human-friendly status label.
     */
    public function getStatusLabelAttribute(): string
    {
        return match ($this->verification_status) {
            'success' => 'Face Verified',
            'face_mismatch' => 'Face Mismatch',
            'liveness_failed' => 'Spoof / Liveness Failed',
            'no_face_detected' => 'No Face Detected',
            'multiple_faces' => 'Multiple Faces Detected',
            'not_registered' => 'Face Not Registered',
            'service_unavailable' => 'Service Unavailable',
            default => ucfirst(str_replace('_', ' ', $this->verification_status)),
        };
    }
}
