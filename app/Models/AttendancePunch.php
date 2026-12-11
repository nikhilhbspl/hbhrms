<?php

namespace App\Models;

use App\Models\Traits\BelongsToCompany;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AttendancePunch extends Model
{
    use BelongsToCompany, HasFactory;

    protected $fillable = [
        'company_id',
        'attendance_record_id',
        'employee_id',
        'location_id',
        'punch_type',
        'punched_at',
        'latitude',
        'longitude',
        'photo_path',
        'ip_address',
        'user_agent',
        'is_geofence_verified',
        'is_device_verified',
        'is_face_verified',
        'face_similarity_score',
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
            'punched_at' => 'datetime',
            'latitude' => 'float',
            'longitude' => 'float',
            'is_geofence_verified' => 'boolean',
            'is_device_verified' => 'boolean',
            'is_face_verified' => 'boolean',
            'face_similarity_score' => 'float',
            'metadata' => 'array',
        ];
    }

    public function attendanceRecord(): BelongsTo
    {
        return $this->belongsTo(AttendanceRecord::class);
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function location(): BelongsTo
    {
        return $this->belongsTo(Location::class);
    }
}
