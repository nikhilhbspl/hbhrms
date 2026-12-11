<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Location extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'code',
        'address',
        'city',
        'state',
        'postal_code',
        'country',
        'latitude',
        'longitude',
        'geofence_radius_meters',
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
            'latitude' => 'float',
            'longitude' => 'float',
            'geofence_radius_meters' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    /**
     * Companies assigned to this location.
     */
    public function companies(): BelongsToMany
    {
        return $this->belongsToMany(Company::class, 'company_locations')
            ->withPivot(['is_primary', 'is_active'])
            ->withTimestamps();
    }

    /**
     * Employees assigned to this location.
     */
    public function employees(): HasMany
    {
        return $this->hasMany(Employee::class);
    }

    /**
     * Kiosk desktop devices registered for this location.
     */
    public function devices(): HasMany
    {
        return $this->hasMany(AttendanceDevice::class);
    }

    /**
     * Attendance records generated at this location.
     */
    public function attendanceRecords(): HasMany
    {
        return $this->hasMany(AttendanceRecord::class);
    }

    /**
     * Shifts applicable to this location.
     */
    public function shifts(): HasMany
    {
        return $this->hasMany(EmployeeShift::class);
    }

    /**
     * Check if a given latitude/longitude is within the geofence radius.
     */
    public function isWithinGeofence(?float $lat, ?float $lng): bool
    {
        if ($lat === null || $lng === null || $this->latitude === null || $this->longitude === null) {
            return false;
        }

        $distance = self::calculateDistanceInMeters(
            (float) $this->latitude,
            (float) $this->longitude,
            $lat,
            $lng
        );

        $allowedRadius = (float) ($this->geofence_radius_meters ?: 100);

        return round($distance, 1) <= $allowedRadius;
    }

    /**
     * Re-evaluate attendance records for this location against updated geofence coordinates.
     */
    public function reevaluateAttendanceRecords(?string $date = null): int
    {
        if ($this->latitude === null || $this->longitude === null) {
            return 0;
        }

        $query = $this->attendanceRecords()
            ->whereNotIn('verification_status', ['manual_override']);

        if ($date) {
            $query->whereDate('attendance_date', $date);
        }

        $updatedCount = 0;
        foreach ($query->get() as $record) {
            $changed = false;
            if ($record->check_in_latitude !== null && $record->check_in_longitude !== null) {
                $isWithin = $this->isWithinGeofence($record->check_in_latitude, $record->check_in_longitude);
                $newStatus = $isWithin ? 'verified' : 'geofence_failed';

                if ($record->verification_status !== $newStatus) {
                    $record->update(['verification_status' => $newStatus]);
                    $changed = true;
                }

                $checkInPunch = $record->punches()->where('punch_type', 'check_in')->first();
                if ($checkInPunch && $checkInPunch->is_geofence_verified !== $isWithin) {
                    $checkInPunch->update(['is_geofence_verified' => $isWithin]);
                }
            }

            if ($changed) {
                $updatedCount++;
            }
        }

        return $updatedCount;
    }

    /**
     * Calculate distance between two coordinate pairs using Haversine formula (meters).
     */
    public static function calculateDistanceInMeters(float $lat1, float $lon1, float $lat2, float $lon2): float
    {
        $earthRadius = 6371000; // in meters

        $latDelta = deg2rad($lat2 - $lat1);
        $lonDelta = deg2rad($lon2 - $lon1);

        $a = sin($latDelta / 2) * sin($latDelta / 2) +
            cos(deg2rad($lat1)) * cos(deg2rad($lat2)) *
            sin($lonDelta / 2) * sin($lonDelta / 2);

        $c = 2 * atan2(sqrt($a), sqrt(1 - $a));

        return $earthRadius * $c;
    }
}
