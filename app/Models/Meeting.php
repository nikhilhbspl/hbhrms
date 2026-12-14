<?php

namespace App\Models;

use App\Models\Traits\BelongsToCompany;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

class Meeting extends Model
{
    use BelongsToCompany, HasFactory;

    protected $fillable = [
        'company_id',
        'employee_id',
        'department_id',
        'reporting_manager_id',
        'meeting_date',
        'client_name',
        'from_time',
        'to_time',
        'subject',
        'minutes_of_meeting',
        'selfie_path',
        'latitude',
        'longitude',
        'location_address',
        'submission_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'meeting_date' => 'date',
            'latitude' => 'float',
            'longitude' => 'float',
        ];
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    public function reportingManager(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reporting_manager_id');
    }

    /**
     * Format meeting time range cleanly (e.g., 10:30 AM – 11:45 AM).
     */
    public function getFormattedTimeRangeAttribute(): string
    {
        try {
            $from = Carbon::createFromFormat('H:i', substr((string) $this->from_time, 0, 5))->format('h:i A');
            $to = Carbon::createFromFormat('H:i', substr((string) $this->to_time, 0, 5))->format('h:i A');

            return "{$from} – {$to}";
        } catch (\Throwable) {
            return trim("{$this->from_time} - {$this->to_time}");
        }
    }

    /**
     * Compute human-readable duration (e.g., 1h 15m).
     */
    public function getDurationLabelAttribute(): string
    {
        try {
            $from = Carbon::createFromFormat('H:i', substr((string) $this->from_time, 0, 5));
            $to = Carbon::createFromFormat('H:i', substr((string) $this->to_time, 0, 5));
            $minutes = max(0, (int) $from->diffInMinutes($to));
            $hours = intdiv($minutes, 60);
            $rem = $minutes % 60;

            if ($hours > 0 && $rem > 0) {
                return "{$hours}h {$rem}m";
            }

            if ($hours > 0) {
                return "{$hours}h";
            }

            return "{$rem}m";
        } catch (\Throwable) {
            return '—';
        }
    }
}
