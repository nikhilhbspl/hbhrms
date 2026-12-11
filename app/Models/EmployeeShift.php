<?php

namespace App\Models;

use App\Models\Traits\BelongsToCompany;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class EmployeeShift extends Model
{
    use BelongsToCompany, HasFactory;

    protected $fillable = [
        'company_id',
        'location_id',
        'name',
        'code',
        'start_time',
        'end_time',
        'grace_period_minutes',
        'break_duration_minutes',
        'half_day_hours',
        'full_day_hours',
        'is_overnight',
        'weekly_offs',
        'is_active',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'grace_period_minutes' => 'integer',
            'break_duration_minutes' => 'integer',
            'half_day_hours' => 'float',
            'full_day_hours' => 'float',
            'is_overnight' => 'boolean',
            'weekly_offs' => 'array',
            'is_active' => 'boolean',
        ];
    }

    public function location(): BelongsTo
    {
        return $this->belongsTo(Location::class);
    }

    public function assignments(): HasMany
    {
        return $this->hasMany(EmployeeShiftAssignment::class, 'shift_id');
    }

    public function attendanceRecords(): HasMany
    {
        return $this->hasMany(AttendanceRecord::class, 'shift_id');
    }

    /**
     * Check if a day of week (e.g. 'Sunday') is a weekly off.
     */
    public function isWeeklyOff(string $dayOfWeek): bool
    {
        $offs = $this->weekly_offs ?? ['Sunday'];

        return in_array(ucfirst(strtolower($dayOfWeek)), $offs, true);
    }

    /**
     * Start time in 12-hour format with AM/PM (e.g. 02:00 PM).
     */
    public function getFormattedStartTimeAttribute(): string
    {
        if (! $this->start_time) {
            return '—';
        }

        try {
            return Carbon::parse($this->start_time)->format('h:i A');
        } catch (\Throwable) {
            return substr($this->start_time, 0, 5);
        }
    }

    /**
     * End time in 12-hour format with AM/PM (e.g. 10:30 PM).
     */
    public function getFormattedEndTimeAttribute(): string
    {
        if (! $this->end_time) {
            return '—';
        }

        try {
            return Carbon::parse($this->end_time)->format('h:i A');
        } catch (\Throwable) {
            return substr($this->end_time, 0, 5);
        }
    }

    /**
     * Combined shift timings in 12-hour format (e.g. 02:00 PM – 10:30 PM).
     */
    public function getFormattedTimingsAttribute(): string
    {
        if (! $this->start_time || ! $this->end_time) {
            return '—';
        }

        return "{$this->formatted_start_time} – {$this->formatted_end_time}";
    }
}
