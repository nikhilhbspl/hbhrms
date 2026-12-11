<?php

namespace App\Services;

use App\Models\AttendanceDevice;
use App\Models\AttendanceHoliday;
use App\Models\AttendancePunch;
use App\Models\AttendanceRecord;
use App\Models\Company;
use App\Models\Employee;
use App\Models\EmployeeShift;
use App\Models\Location;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class AttendanceService
{
    public function __construct(
        protected ?FaceVerificationService $faceVerificationService = null
    ) {
        $this->faceVerificationService = $faceVerificationService ?? app(FaceVerificationService::class);
    }

    /**
     * Generate a dynamic randomized active liveness challenge for kiosk face verification.
     * Prevents presentation attacks using mobile phones, static printouts, and replayed videos.
     *
     * @return array{challenge_id: string, challenge_type: string, title: string, instruction: string, icon: string, timeout_seconds: int}
     */
    public function generateLivenessChallenge(Employee $employee, string $punchType = 'check_in'): array
    {
        $challengeId = (string) Str::uuid();

        // Eye blink is the sole active liveness challenge
        $challenge = [
            'challenge_id' => $challengeId,
            'challenge_type' => 'blink',
            'title' => 'Eye Blink Verification',
            'instruction' => 'Face detected. Please blink your eyes.',
            'icon' => '👁️',
            'timeout_seconds' => 120,
        ];

        // Store challenge in cache for 120 seconds
        Cache::put("kiosk_challenge:{$challengeId}", [
            'employee_id' => $employee->id,
            'challenge_type' => 'blink',
            'punch_type' => $punchType,
            'created_at' => now()->timestamp,
        ], now()->addSeconds(120));

        return $challenge;
    }

    /**
     * Record an employee punch (Check In or Check Out) from desktop kiosk.
     *
     * @param  array{latitude?: float|null, longitude?: float|null, photo_base64?: string|null, frames?: array<string>|null, challenge_id?: string|null, ip_address?: string|null, user_agent?: string|null, device_fingerprint?: string|null}  $params
     * @return array{success: bool, message: string, record?: AttendanceRecord, punch?: AttendancePunch}
     */
    public function recordKioskPunch(Employee $employee, string $punchType, array $params): array
    {
        $now = Carbon::now();
        $latitude = isset($params['latitude']) ? (float) $params['latitude'] : null;
        $longitude = isset($params['longitude']) ? (float) $params['longitude'] : null;
        $photoBase64 = $params['photo_base64'] ?? null;
        $frames = $params['frames'] ?? null;
        $challengeId = $params['challenge_id'] ?? null;
        $ipAddress = $params['ip_address'] ?? null;
        $userAgent = $params['user_agent'] ?? null;
        $deviceFingerprint = $params['device_fingerprint'] ?? null;

        // 1. Mandatory Biometric Face Verification Gate
        if (empty($photoBase64) && empty($frames)) {
            return [
                'success' => false,
                'error_code' => 'missing_webcam_photo',
                'message' => 'A live webcam selfie is required for biometric face verification.',
            ];
        }

        // Multi-frame active challenge verification
        if (! empty($frames) && is_array($frames) && count($frames) >= 2) {
            $cached = $challengeId ? Cache::get("kiosk_challenge:{$challengeId}") : null;

            if ($challengeId && ! $cached) {
                return [
                    'success' => false,
                    'error_code' => 'challenge_expired',
                    'message' => 'Liveness challenge expired or invalid. Please retry attendance check.',
                ];
            }

            // Invalidate challenge token immediately to prevent replay attacks
            if ($challengeId) {
                Cache::forget("kiosk_challenge:{$challengeId}");
            }

            $challengeType = $cached['challenge_type'] ?? 'blink';
            $faceResult = $this->faceVerificationService->verifyMultiFrameChallenge(
                $employee,
                $challengeType,
                $frames,
                $punchType,
                $ipAddress
            );

            // Baseline frontal frame used as attendance punch selfie
            $photoBase64 = $frames[0];
        } else {
            // Single-frame fallback verification
            $faceResult = $this->faceVerificationService->verifyFace(
                $employee,
                $photoBase64,
                $punchType,
                $ipAddress
            );
        }

        if (! $faceResult['verified']) {
            $failureMessage = $faceResult['message'] ?? 'Biometric face verification failed.';
            Log::warning('[Attendance Face Verification Failed]', [
                'employee_id' => $employee->id,
                'employee_code' => $employee->employee_code,
                'punch_type' => $punchType,
                'error_code' => $faceResult['error_code'] ?? 'face_verification_failed',
                'similarity_score' => $faceResult['similarity_score'] ?? null,
                'is_liveness_verified' => $faceResult['is_liveness_verified'] ?? false,
            ]);

            return [
                'success' => false,
                'error_code' => $faceResult['error_code'] ?? 'face_verification_failed',
                'similarity_score' => $faceResult['similarity_score'] ?? null,
                'message' => 'Biometric Verification Failed: '.$failureMessage,
            ];
        }

        $faceSimilarityScore = $faceResult['similarity_score'] ?? 1.0;
        $faceVerificationLog = $faceResult['log'] ?? null;

        // 2. Resolve employee location
        $location = $employee->location;
        if (! $location) {
            $location = Location::find($employee->company?->companyLocations()->where('is_primary', true)->value('location_id'))
                ?? Location::first();
        }

        // 3. Validate Geofence & Device
        $isGeofenceVerified = false;
        $distanceMeters = null;
        $hasCoordinates = ($latitude !== null && $longitude !== null && ! ($latitude == 0.0 && $longitude == 0.0));

        if ($location && $hasCoordinates) {
            if ($location->latitude !== null && $location->longitude !== null) {
                $distanceMeters = Location::calculateDistanceInMeters(
                    (float) $location->latitude,
                    (float) $location->longitude,
                    $latitude,
                    $longitude
                );
            }
            $isGeofenceVerified = $location->isWithinGeofence($latitude, $longitude);
        }

        $isDeviceVerified = false;
        if ($ipAddress) {
            $device = AttendanceDevice::where('company_id', $employee->company_id)
                ->where('is_active', true)
                ->where(function ($q) use ($ipAddress, $deviceFingerprint): void {
                    $q->where('ip_address', $ipAddress);
                    if ($deviceFingerprint) {
                        $q->orWhere('device_fingerprint', $deviceFingerprint);
                    }
                })
                ->first();

            if ($device) {
                $isDeviceVerified = true;
                $device->update(['last_seen_at' => $now]);
            }
        }

        // Verification status determination:
        // - Employee checks in within assigned office/shop geofence radius -> 'verified'
        // - Employee checks in outside assigned office/shop geofence radius -> 'geofence_failed'
        // - GPS permission denied or coordinates unavailable -> 'location_failed' (Pending Review)
        if ($isGeofenceVerified || $isDeviceVerified) {
            $verificationStatus = 'verified';
        } elseif (! $hasCoordinates) {
            $verificationStatus = 'location_failed';
        } else {
            $verificationStatus = 'geofence_failed';
        }

        Log::info('[Attendance Geofence Verification - Punch]', [
            'employee_id' => $employee->id,
            'employee_code' => $employee->employee_code,
            'employee_name' => $employee->full_name,
            'punch_type' => $punchType,
            'location_id' => $location?->id,
            'location_name' => $location?->name,
            'office_latitude' => $location?->latitude,
            'office_longitude' => $location?->longitude,
            'geofence_radius_meters' => $location ? (int) ($location->geofence_radius_meters ?: 100) : null,
            'employee_latitude' => $latitude,
            'employee_longitude' => $longitude,
            'calculated_distance_meters' => $distanceMeters !== null ? round($distanceMeters, 2) : null,
            'is_geofence_verified' => $isGeofenceVerified,
            'is_device_verified' => $isDeviceVerified,
            'verification_status' => $verificationStatus,
        ]);

        // 3. Process and store webcam selfie securely
        $photoPath = null;
        if ($photoBase64) {
            $photoPath = $this->storeWebcamPhoto($employee->company_id, $employee->employee_code, $punchType, $photoBase64);
        }

        // 4. Resolve shift and calculate normalized attendance date
        $shift = $employee->getShiftForDate($now->toDateString());
        $attendanceDate = $this->resolveAttendanceDate($shift, $now);

        return DB::transaction(function () use (
            $employee,
            $location,
            $shift,
            $attendanceDate,
            $punchType,
            $now,
            $latitude,
            $longitude,
            $photoPath,
            $ipAddress,
            $userAgent,
            $isGeofenceVerified,
            $isDeviceVerified,
            $verificationStatus,
            $distanceMeters,
            $faceSimilarityScore,
            $faceVerificationLog
        ): array {
            $buildFormattedRecord = function (AttendanceRecord $rec, ?bool $geofenceOk = null) use ($location, $distanceMeters): array {
                return [
                    'id' => $rec->id,
                    'has_checked_in' => (bool) $rec->check_in_at,
                    'has_checked_out' => (bool) $rec->check_out_at,
                    'check_in_time' => $rec->check_in_at ? $rec->check_in_at->format('h:i A') : null,
                    'check_out_time' => $rec->check_out_at ? $rec->check_out_at->format('h:i A') : null,
                    'attendance_status' => $rec->attendance_status,
                    'status_label' => $rec->check_out_at ? 'Checked Out' : ($rec->check_in_at ? 'Checked In' : 'Not Checked In'),
                    'working_hours' => $rec->working_hours_formatted,
                    'verification_status' => $rec->verification_status,
                    'face_verification_status' => $rec->face_verification_status ?? 'verified',
                    'is_geofence_verified' => $geofenceOk ?? ($rec->verification_status === 'verified'),
                    'is_face_verified' => ($rec->face_verification_status === 'verified'),
                    'distance_meters' => $distanceMeters !== null ? round($distanceMeters, 1) : null,
                    'geofence_radius' => $location ? (int) $location->geofence_radius_meters : null,
                    'location_name' => $location?->name,
                ];
            };

            // Find existing daily record (handles restored or active records safely)
            $record = AttendanceRecord::withTrashed()
                ->where('company_id', $employee->company_id)
                ->where('employee_id', $employee->id)
                ->whereDate('attendance_date', $attendanceDate)
                ->first();

            if ($record && $record->trashed()) {
                $record->restore();
            }

            if ($punchType === 'check_in') {
                if ($record && $record->check_in_at && ! $record->check_out_at) {
                    return [
                        'success' => false,
                        'message' => "You have already checked in today at {$record->check_in_at->format('h:i A')}. Please check out when your shift ends.",
                        'record' => $record,
                        'record_formatted' => $buildFormattedRecord($record),
                    ];
                }

                if ($record && $record->check_in_at && $record->check_out_at) {
                    return [
                        'success' => false,
                        'message' => 'Attendance for today has already been completed. Contact HR for adjustments if needed.',
                        'record' => $record,
                        'record_formatted' => $buildFormattedRecord($record),
                    ];
                }

                // Calculate Late arrival
                $lateMinutes = 0;
                $checkInStatus = 'on_time';
                $attendanceStatus = 'in_progress';

                if ($shift && $shift->start_time) {
                    $shiftStart = Carbon::parse($attendanceDate.' '.$shift->start_time);
                    $graceCutoff = $shiftStart->copy()->addMinutes($shift->grace_period_minutes);

                    if ($now->greaterThan($graceCutoff)) {
                        $lateMinutes = (int) $shiftStart->diffInMinutes($now);
                        $checkInStatus = 'late';
                    }
                }

                if (! $record) {
                    $record = AttendanceRecord::create([
                        'company_id' => $employee->company_id,
                        'employee_id' => $employee->id,
                        'location_id' => $location?->id,
                        'shift_id' => $shift?->id,
                        'attendance_date' => $attendanceDate,
                        'check_in_at' => $now,
                        'check_in_latitude' => $latitude,
                        'check_in_longitude' => $longitude,
                        'check_in_photo_path' => $photoPath,
                        'check_in_status' => $checkInStatus,
                        'late_minutes' => $lateMinutes,
                        'attendance_status' => $attendanceStatus,
                        'verification_status' => $verificationStatus,
                        'face_verification_status' => 'verified',
                        'face_verified_at' => $now,
                        'approval_status' => 'approved',
                    ]);
                } else {
                    $record->update([
                        'check_in_at' => $now,
                        'location_id' => $location?->id,
                        'shift_id' => $shift?->id,
                        'check_in_latitude' => $latitude,
                        'check_in_longitude' => $longitude,
                        'check_in_photo_path' => $photoPath,
                        'check_in_status' => $checkInStatus,
                        'late_minutes' => $lateMinutes,
                        'attendance_status' => $attendanceStatus,
                        'verification_status' => $verificationStatus,
                        'face_verification_status' => 'verified',
                        'face_verified_at' => $record->face_verified_at ?? $now,
                    ]);
                }

                // Create immutable punch event
                $punch = AttendancePunch::create([
                    'company_id' => $employee->company_id,
                    'attendance_record_id' => $record->id,
                    'employee_id' => $employee->id,
                    'location_id' => $location?->id,
                    'punch_type' => 'check_in',
                    'punched_at' => $now,
                    'latitude' => $latitude,
                    'longitude' => $longitude,
                    'photo_path' => $photoPath,
                    'ip_address' => $ipAddress,
                    'user_agent' => $userAgent,
                    'is_geofence_verified' => $isGeofenceVerified,
                    'is_device_verified' => $isDeviceVerified,
                    'is_face_verified' => true,
                    'face_similarity_score' => $faceSimilarityScore,
                ]);

                if ($faceVerificationLog) {
                    $faceVerificationLog->update([
                        'attendance_record_id' => $record->id,
                        'attendance_punch_id' => $punch->id,
                        'photo_path' => $photoPath,
                    ]);
                }

                // Update employee user last attendance timestamp
                $employee->user?->update(['last_attendance_at' => $now]);

                $msg = $checkInStatus === 'late'
                    ? "Checked in at {$now->format('h:i A')} (Late by {$lateMinutes} mins)."
                    : "Checked in successfully at {$now->format('h:i A')}. Have a productive day!";

                if ($verificationStatus === 'geofence_failed') {
                    $msg .= ' Note: Marked outside registered shop geofence radius.';
                } elseif ($verificationStatus === 'location_failed') {
                    $msg .= ' Note: Real-time GPS location was not captured.';
                }

                return [
                    'success' => true,
                    'message' => $msg,
                    'record' => $record,
                    'record_formatted' => $buildFormattedRecord($record, $isGeofenceVerified),
                    'punch' => $punch,
                ];
            }

            // Punch Type: CHECK OUT
            if (! $record || ! $record->check_in_at) {
                return [
                    'success' => false,
                    'message' => 'No active check-in record found for today. Please check in first.',
                    'record' => null,
                    'record_formatted' => [
                        'has_checked_in' => false,
                        'has_checked_out' => false,
                        'check_in_time' => null,
                        'check_out_time' => null,
                        'attendance_status' => 'not_checked_in',
                        'status_label' => 'Not Checked In',
                        'working_hours' => '—',
                    ],
                ];
            }

            if ($record->check_out_at) {
                return [
                    'success' => false,
                    'message' => "You have already checked out today at {$record->check_out_at->format('h:i A')}.",
                    'record' => $record,
                    'record_formatted' => $buildFormattedRecord($record),
                ];
            }

            // Calculate total working duration & break deduction
            $rawWorkingMinutes = (int) $record->check_in_at->diffInMinutes($now);
            $breakMinutes = $shift ? (int) $shift->break_duration_minutes : 0;

            // Apply break deduction if worked more than 5 hours
            $netWorkingMinutes = $rawWorkingMinutes;
            if ($rawWorkingMinutes >= 300 && $breakMinutes > 0) {
                $netWorkingMinutes = max(0, $rawWorkingMinutes - $breakMinutes);
            }

            // Early checkout & Overtime calculation
            $earlyMinutes = 0;
            $overtimeMinutes = 0;
            $checkOutStatus = 'on_time';

            if ($shift && $shift->end_time) {
                $shiftEndDate = $attendanceDate;
                if ($shift->is_overnight) {
                    $shiftEndDate = Carbon::parse($attendanceDate)->addDay()->toDateString();
                }

                $shiftEnd = Carbon::parse($shiftEndDate.' '.$shift->end_time);
                if ($now->lessThan($shiftEnd)) {
                    $earlyMinutes = (int) $now->diffInMinutes($shiftEnd);
                    $checkOutStatus = 'early';
                }
            }

            // Overtime calculation (hours exceeding full day target)
            $fullDayTargetMinutes = $shift ? (int) ($shift->full_day_hours * 60) : 480;
            if ($netWorkingMinutes > $fullDayTargetMinutes) {
                $overtimeMinutes = $netWorkingMinutes - $fullDayTargetMinutes;
                $checkOutStatus = 'overtime';
            }

            // Final status resolution: Present vs Half Day
            $halfDayTargetMinutes = $shift ? (int) ($shift->half_day_hours * 60) : 240;
            if ($netWorkingMinutes < $halfDayTargetMinutes) {
                $finalStatus = 'half_day';
            } elseif ($record->check_in_status === 'late') {
                $finalStatus = 'late';
            } else {
                $finalStatus = 'present';
            }

            $finalVerification = 'verified';
            if ($record->verification_status === 'geofence_failed' || $verificationStatus === 'geofence_failed') {
                $finalVerification = 'geofence_failed';
            } elseif ($record->verification_status === 'location_failed' || $verificationStatus === 'location_failed') {
                $finalVerification = 'location_failed';
            } elseif ($record->verification_status === 'manual_override') {
                $finalVerification = 'manual_override';
            }

            $record->update([
                'check_out_at' => $now,
                'check_out_latitude' => $latitude,
                'check_out_longitude' => $longitude,
                'check_out_photo_path' => $photoPath,
                'check_out_status' => $checkOutStatus,
                'early_minutes' => $earlyMinutes,
                'overtime_minutes' => $overtimeMinutes,
                'total_working_minutes' => $netWorkingMinutes,
                'attendance_status' => $finalStatus,
                'verification_status' => $finalVerification,
                'face_verification_status' => 'verified',
            ]);

            $punch = AttendancePunch::create([
                'company_id' => $employee->company_id,
                'attendance_record_id' => $record->id,
                'employee_id' => $employee->id,
                'location_id' => $location?->id,
                'punch_type' => 'check_out',
                'punched_at' => $now,
                'latitude' => $latitude,
                'longitude' => $longitude,
                'photo_path' => $photoPath,
                'ip_address' => $ipAddress,
                'user_agent' => $userAgent,
                'is_geofence_verified' => $isGeofenceVerified,
                'is_device_verified' => $isDeviceVerified,
                'is_face_verified' => true,
                'face_similarity_score' => $faceSimilarityScore,
            ]);

            if ($faceVerificationLog) {
                $faceVerificationLog->update([
                    'attendance_record_id' => $record->id,
                    'attendance_punch_id' => $punch->id,
                    'photo_path' => $photoPath,
                ]);
            }

            $employee->user?->update(['last_attendance_at' => $now]);

            $hours = intdiv($netWorkingMinutes, 60);
            $mins = $netWorkingMinutes % 60;
            $msg = "Checked out successfully at {$now->format('h:i A')}. Total working hours: {$hours}h {$mins}m.";

            return [
                'success' => true,
                'message' => $msg,
                'record' => $record,
                'record_formatted' => $buildFormattedRecord($record, $isGeofenceVerified),
                'punch' => $punch,
            ];
        });
    }

    /**
     * Normalize attendance date for shifts (handles overnight shifts crossing midnight).
     */
    public function resolveAttendanceDate(?EmployeeShift $shift, Carbon $now): string
    {
        if ($shift && $shift->is_overnight) {
            $hour = (int) $now->format('H');
            // If checking in or out in the early morning before shift end (e.g. before 10 AM)
            if ($hour < 12) {
                return $now->copy()->subDay()->toDateString();
            }
        }

        return $now->toDateString();
    }

    /**
     * Store webcam selfie as a private binary file.
     */
    private function storeWebcamPhoto(int $companyId, string $employeeCode, string $punchType, string $dataUrl): ?string
    {
        if (! str_contains($dataUrl, 'base64,')) {
            return null;
        }

        $cleanBase64 = explode('base64,', $dataUrl)[1];
        $binary = base64_decode($cleanBase64);
        if (! $binary) {
            return null;
        }

        $now = Carbon::now();
        $safeCode = preg_replace('/[^a-zA-Z0-9_-]/', '', $employeeCode);
        $filename = "{$safeCode}_{$now->format('Ymd_His')}_{$punchType}_".Str::random(8).'.jpg';
        $path = "attendance_photos/{$companyId}/{$now->year}/{$now->format('m')}/{$filename}";

        Storage::disk('local')->put($path, $binary);

        return $path;
    }

    /**
     * Generate Monthly Attendance Summary matrix for salary calculation.
     *
     * @return array{metrics: array<string, int|float>, employees: array<int, array<string, mixed>>, total_working_days: int}
     */
    public function getMonthlySalaryReport(Company $company, int $year, int $month, ?int $locationId = null, ?int $departmentId = null): array
    {
        $startDate = Carbon::createFromDate($year, $month, 1)->startOfMonth();
        $endDate = $startDate->copy()->endOfMonth();
        $totalCalendarDays = $startDate->daysInMonth;

        // Employees query
        $employeesQuery = Employee::where('company_id', $company->id)
            ->whereIn('employment_status', ['active', 'confirmed', 'probation', 'notice_period'])
            ->with(['department', 'role', 'location', 'shiftAssignments.shift']);

        if ($locationId) {
            $employeesQuery->where('location_id', $locationId);
        }
        if ($departmentId) {
            $employeesQuery->where('department_id', $departmentId);
        }

        $employees = $employeesQuery->orderBy('first_name')->get();

        // Company holidays for the month
        $holidays = AttendanceHoliday::where('company_id', $company->id)
            ->whereBetween('holiday_date', [$startDate->toDateString(), $endDate->toDateString()])
            ->pluck('holiday_date')
            ->map(fn ($d) => Carbon::parse($d)->toDateString())
            ->toArray();

        // Attendance records for the whole month
        $records = AttendanceRecord::where('company_id', $company->id)
            ->whereBetween('attendance_date', [$startDate->toDateString(), $endDate->toDateString()])
            ->get()
            ->groupBy('employee_id');

        $reportData = [];
        $totalPresentOverall = 0;
        $totalAbsentOverall = 0;
        $totalLateOverall = 0;
        $totalOvertimeHoursOverall = 0.0;
        $totalGrossPayrollOverall = 0.0;
        $totalNetPayrollOverall = 0.0;

        foreach ($employees as $employee) {
            $empRecords = $records->get($employee->id, collect())->keyBy(fn ($r) => $r->attendance_date->toDateString());
            $shift = $employee->getShiftForDate($startDate->toDateString());

            $presentDays = 0;
            $absentDays = 0;
            $halfDays = 0;
            $lateDays = 0;
            $earlyDepartures = 0;
            $weeklyOffDays = 0;
            $holidayDays = 0;
            $totalWorkingMinutes = 0;
            $totalOvertimeMinutes = 0;
            $missingPunches = 0;

            $period = CarbonPeriod::create($startDate, $endDate);
            foreach ($period as $date) {
                $dateStr = $date->toDateString();
                $dayName = $date->format('l');

                // Check holiday
                if (in_array($dateStr, $holidays, true)) {
                    $holidayDays++;

                    continue;
                }

                // Check weekly off
                if ($shift && $shift->isWeeklyOff($dayName)) {
                    $weeklyOffDays++;

                    continue;
                }

                // Joined date cutoff check
                if ($employee->date_of_joining && Carbon::parse($employee->date_of_joining)->greaterThan($date)) {
                    continue;
                }

                $record = $empRecords->get($dateStr);
                if (! $record) {
                    // Only count as absent if date is in the past
                    if ($date->lessThanOrEqualTo(Carbon::today())) {
                        $absentDays++;
                    }

                    continue;
                }

                $status = strtolower((string) $record->attendance_status);
                if ($status === 'present') {
                    $presentDays += 1;
                } elseif ($status === 'late') {
                    $presentDays += 1;
                    $lateDays += 1;
                } elseif ($status === 'half_day') {
                    $halfDays += 1;
                    $presentDays += 0.5;
                } elseif ($status === 'absent') {
                    $absentDays += 1;
                } elseif ($status === 'in_progress') {
                    // Checked in but didn't check out on previous days
                    if ($date->lessThan(Carbon::today())) {
                        $missingPunches++;
                        $presentDays += 0.5;
                    } else {
                        $presentDays += 1;
                    }
                }

                if ($record->check_out_status === 'early') {
                    $earlyDepartures++;
                }

                $totalWorkingMinutes += (int) $record->total_working_minutes;
                $totalOvertimeMinutes += (int) $record->overtime_minutes;
            }

            $totalWorkingDays = $totalCalendarDays - $weeklyOffDays - $holidayDays;
            $otHours = round($totalOvertimeMinutes / 60, 1);
            $totalWorkingHours = round($totalWorkingMinutes / 60, 1);

            // Salary Calculation
            $annualCtc = (float) ($employee->ctc ?? 0);
            $monthlyGross = $annualCtc > 0 ? round($annualCtc / 12, 2) : 0.0;

            // Loss of pay days = absent days + (half days * 0.5)
            $lossOfPayDays = (float) ($absentDays + ($halfDays * 0.5));

            // Active calendar days (accounts for mid-month joining date)
            $activeCalendarDays = $totalCalendarDays;
            if ($employee->date_of_joining) {
                $joiningDate = Carbon::parse($employee->date_of_joining)->startOfDay();
                if ($joiningDate->greaterThan($startDate)) {
                    $inactiveDays = $joiningDate->day - 1;
                    $activeCalendarDays = max(0, $totalCalendarDays - $inactiveDays);
                }
            }

            $payableDays = max(0.0, round($activeCalendarDays - $lossOfPayDays, 1));
            $dailyRate = $totalCalendarDays > 0 ? ($monthlyGross / $totalCalendarDays) : 0.0;
            $lossOfPayDeduction = round($lossOfPayDays * $dailyRate, 2);
            $calculatedSalary = max(0.0, round($monthlyGross - $lossOfPayDeduction, 2));

            $totalPresentOverall += $presentDays;
            $totalAbsentOverall += $absentDays;
            $totalLateOverall += $lateDays;
            $totalOvertimeHoursOverall += $otHours;
            $totalGrossPayrollOverall += $monthlyGross;
            $totalNetPayrollOverall += $calculatedSalary;

            $reportData[] = [
                'employee_id' => $employee->id,
                'employee_code' => $employee->employee_code,
                'full_name' => $employee->full_name,
                'department_name' => $employee->department_name,
                'role_name' => $employee->role_name,
                'location_name' => $employee->location?->name ?? 'Head Office',
                'calendar_days' => $totalCalendarDays,
                'standard_working_days' => max(0, $totalWorkingDays),
                'present_days' => $presentDays,
                'absent_days' => $absentDays,
                'half_days' => $halfDays,
                'late_days' => $lateDays,
                'early_departures' => $earlyDepartures,
                'weekly_offs' => $weeklyOffDays,
                'holidays' => $holidayDays,
                'total_working_hours' => $totalWorkingHours,
                'overtime_hours' => $otHours,
                'missing_punches' => $missingPunches,
                'annual_ctc' => $annualCtc,
                'gross_salary' => $monthlyGross,
                'payable_days' => $payableDays,
                'loss_of_pay_days' => $lossOfPayDays,
                'deduction_amount' => $lossOfPayDeduction,
                'calculated_salary' => $calculatedSalary,
                'daily_rate' => round($dailyRate, 2),
            ];
        }

        return [
            'metrics' => [
                'total_employees' => count($employees),
                'total_present_overall' => $totalPresentOverall,
                'total_absent_overall' => $totalAbsentOverall,
                'total_late_overall' => $totalLateOverall,
                'total_overtime_hours' => $totalOvertimeHoursOverall,
                'total_gross_payroll' => $totalGrossPayrollOverall,
                'total_net_payroll' => $totalNetPayrollOverall,
            ],
            'employees' => $reportData,
            'month_label' => $startDate->format('F Y'),
            'total_calendar_days' => $totalCalendarDays,
        ];
    }
}
