<?php

namespace App\Models;

use App\Models\Traits\BelongsToCompany;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class AttendanceRecord extends Model
{
    use BelongsToCompany, HasFactory, SoftDeletes;

    protected $fillable = [
        'company_id',
        'employee_id',
        'location_id',
        'shift_id',
        'attendance_date',
        'check_in_at',
        'check_out_at',
        'check_in_latitude',
        'check_in_longitude',
        'check_out_latitude',
        'check_out_longitude',
        'check_in_photo_path',
        'check_out_photo_path',
        'check_in_status',
        'check_out_status',
        'late_minutes',
        'early_minutes',
        'overtime_minutes',
        'total_working_minutes',
        'attendance_status',
        'verification_status',
        'face_verification_status',
        'face_verified_at',
        'approval_status',
        'notes',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'attendance_date' => 'date',
            'check_in_at' => 'datetime',
            'check_out_at' => 'datetime',
            'face_verified_at' => 'datetime',
            'check_in_latitude' => 'float',
            'check_in_longitude' => 'float',
            'check_out_latitude' => 'float',
            'check_out_longitude' => 'float',
            'late_minutes' => 'integer',
            'early_minutes' => 'integer',
            'overtime_minutes' => 'integer',
            'total_working_minutes' => 'integer',
        ];
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function location(): BelongsTo
    {
        return $this->belongsTo(Location::class);
    }

    public function shift(): BelongsTo
    {
        return $this->belongsTo(EmployeeShift::class, 'shift_id');
    }

    public function punches(): HasMany
    {
        return $this->hasMany(AttendancePunch::class);
    }

    public function adjustments(): HasMany
    {
        return $this->hasMany(AttendanceAdjustment::class);
    }

    public function faceVerificationLogs(): HasMany
    {
        return $this->hasMany(AttendanceFaceVerificationLog::class);
    }

    /**
     * Human-readable working hours (e.g. 8h 20m).
     */
    public function getWorkingHoursFormattedAttribute(): string
    {
        if ($this->total_working_minutes <= 0) {
            return '—';
        }

        $hours = intdiv($this->total_working_minutes, 60);
        $minutes = $this->total_working_minutes % 60;

        return "{$hours}h {$minutes}m";
    }

    /**
     * Human-readable overtime hours.
     */
    public function getOvertimeFormattedAttribute(): string
    {
        if ($this->overtime_minutes <= 0) {
            return '—';
        }

        $hours = intdiv($this->overtime_minutes, 60);
        $minutes = $this->overtime_minutes % 60;

        return "{$hours}h {$minutes}m";
    }

    /**
     * Human-readable late arrival duration in hrs:min format (e.g. 4h 14m or 0h 15m).
     */
    public function getLateFormattedAttribute(): string
    {
        if ($this->late_minutes <= 0) {
            return '—';
        }

        $hours = intdiv($this->late_minutes, 60);
        $minutes = $this->late_minutes % 60;

        return "{$hours}h {$minutes}m";
    }

    /**
     * Human-readable early checkout duration in hrs:min format (e.g. 5h 48m or 0h 15m).
     */
    public function getEarlyFormattedAttribute(): string
    {
        if ($this->early_minutes <= 0) {
            return '—';
        }

        $hours = intdiv($this->early_minutes, 60);
        $minutes = $this->early_minutes % 60;

        return "{$hours}h {$minutes}m";
    }

    /**
     * Tailwind status badge classes.
     */
    public function getStatusBadgeClassesAttribute(): string
    {
        return match (strtolower((string) $this->attendance_status)) {
            'present' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
            'late' => 'bg-amber-50 text-amber-700 border-amber-200',
            'absent' => 'bg-rose-50 text-rose-700 border-rose-200',
            'half_day' => 'bg-indigo-50 text-indigo-700 border-indigo-200',
            'in_progress' => 'bg-sky-50 text-sky-700 border-sky-200',
            'holiday' => 'bg-purple-50 text-purple-700 border-purple-200',
            'weekly_off' => 'bg-slate-100 text-slate-700 border-slate-200',
            'on_leave' => 'bg-teal-50 text-teal-700 border-teal-200',
            default => 'bg-slate-100 text-slate-700 border-slate-200',
        };
    }

    /**
     * Human-friendly verification label.
     */
    public function getVerificationStatusLabelAttribute(): string
    {
        return match ($this->verification_status) {
            'verified' => 'Verified',
            'manual_override' => 'HR Adjusted',
            'location_failed', 'pending_review' => 'Pending Review',
            default => 'Geofence Flag',
        };
    }

    /**
     * Tailwind classes for verification status badge.
     */
    public function getVerificationBadgeClassesAttribute(): string
    {
        return match ($this->verification_status) {
            'verified' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
            'manual_override' => 'bg-blue-50 text-blue-700 border-blue-200',
            'location_failed', 'pending_review' => 'bg-amber-50 text-amber-700 border-amber-200',
            default => 'bg-rose-50 text-rose-700 border-rose-200',
        };
    }

    /**
     * Icon for verification status badge.
     */
    public function getVerificationIconAttribute(): string
    {
        return match ($this->verification_status) {
            'verified' => '✓',
            'manual_override' => '✍️',
            'location_failed', 'pending_review' => '📍',
            default => '⚠️',
        };
    }

    /**
     * Re-check geofence status dynamically against the assigned location's current coordinates.
     */
    public function recheckGeofenceAgainstLocation(): bool
    {
        if ($this->verification_status === 'manual_override') {
            return false;
        }

        $location = $this->location;
        if (! $location || $location->latitude === null || $location->longitude === null) {
            return false;
        }

        if ($this->check_in_latitude === null || $this->check_in_longitude === null) {
            return false;
        }

        $isWithin = $location->isWithinGeofence($this->check_in_latitude, $this->check_in_longitude);
        $targetStatus = $isWithin ? 'verified' : 'geofence_failed';

        if ($this->verification_status !== $targetStatus) {
            $this->update(['verification_status' => $targetStatus]);

            $checkInPunch = $this->punches()->where('punch_type', 'check_in')->first();
            if ($checkInPunch && $checkInPunch->is_geofence_verified !== $isWithin) {
                $checkInPunch->update(['is_geofence_verified' => $isWithin]);
            }

            return true;
        }

        return false;
    }
}
