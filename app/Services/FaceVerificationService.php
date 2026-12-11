<?php

namespace App\Services;

use App\Models\AttendanceFaceVerificationLog;
use App\Models\AttendancePunch;
use App\Models\AttendanceRecord;
use App\Models\Employee;
use App\Models\EmployeeFaceProfile;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

class FaceVerificationService
{
    protected string $serviceUrl;

    protected string $apiKey;

    protected float $similarityThreshold;

    protected float $livenessThreshold;

    protected int $timeoutSeconds;

    protected bool $simulationMode;

    public function __construct()
    {
        $this->serviceUrl = rtrim((string) config('face_verification.service_url', 'http://127.0.0.1:5050'), '/');
        $this->apiKey = (string) config('face_verification.api_key', 'highbrow_hr_face_secure_key_2026');
        $this->similarityThreshold = (float) config('face_verification.similarity_threshold', 0.60);
        $this->livenessThreshold = (float) config('face_verification.liveness_threshold', 0.50);
        $this->timeoutSeconds = (int) config('face_verification.timeout_seconds', 10);
        $this->simulationMode = (bool) config('face_verification.simulation_mode', false);
    }

    /**
     * Check health status of Python Face Verification Microservice.
     */
    public function checkServiceHealth(): array
    {
        try {
            $response = Http::timeout(3)
                ->get("{$this->serviceUrl}/health");

            if ($response->successful()) {
                return [
                    'online' => true,
                    'data' => $response->json(),
                ];
            }
        } catch (Throwable $e) {
            Log::warning('[FaceVerificationService] Health check failed: '.$e->getMessage());
        }

        return [
            'online' => false,
            'message' => 'Python biometric service is offline or unreachable on '.$this->serviceUrl,
        ];
    }

    /**
     * Detect face and evaluate image quality.
     *
     * @return array{success: bool, face_detected: bool, face_count?: int, quality_score?: float, message?: string}
     */
    public function detectFace(string $photoBase64): array
    {
        if ($this->shouldSimulate()) {
            return [
                'success' => true,
                'face_detected' => true,
                'face_count' => 1,
                'quality_score' => 0.95,
                'message' => 'Face detected (simulation mode)',
            ];
        }

        try {
            $response = Http::withHeaders(['X-API-KEY' => $this->apiKey])
                ->timeout($this->timeoutSeconds)
                ->post("{$this->serviceUrl}/api/face/detect", [
                    'image_base64' => $photoBase64,
                ]);

            if ($response->successful()) {
                return $response->json();
            }

            return [
                'success' => false,
                'face_detected' => false,
                'message' => $response->json('message') ?? 'Face detection failed.',
            ];
        } catch (Throwable $e) {
            Log::error('[FaceVerificationService] detectFace error: '.$e->getMessage());

            return [
                'success' => false,
                'face_detected' => false,
                'message' => 'Biometric face service unavailable.',
            ];
        }
    }

    /**
     * Enroll or update employee face biometric profile.
     *
     * @return array{success: bool, message: string, profile?: EmployeeFaceProfile, quality_score?: float, error_code?: string}
     */
    public function enrollEmployeeFace(Employee $employee, string $photoBase64, ?User $registeredBy = null): array
    {
        $now = Carbon::now();
        $samplePhotoPath = $this->storeFaceSample($employee, $photoBase64);

        $enrollmentResult = null;

        if ($this->shouldSimulate()) {
            // Generate deterministic 512-d mock embedding
            $embedding = array_fill(0, 512, 0.044);
            $enrollmentResult = [
                'success' => true,
                'embedding' => $embedding,
                'quality_score' => 0.96,
                'liveness_score' => 0.94,
                'model_version' => 'insightface_arcface_r100_simulated',
            ];
        } else {
            try {
                $response = Http::withHeaders(['X-API-KEY' => $this->apiKey])
                    ->timeout($this->timeoutSeconds)
                    ->post("{$this->serviceUrl}/api/face/enroll", [
                        'image_base64' => $photoBase64,
                        'employee_code' => $employee->employee_code,
                        'liveness_threshold' => $this->livenessThreshold,
                    ]);

                if ($response->successful() && $response->json('success') === true) {
                    $enrollmentResult = $response->json();
                } else {
                    $errorMsg = $response->json('message') ?? 'Face registration failed.';
                    $errorCode = $response->json('error') ?? 'enrollment_failed';

                    // Audit failed registration attempt
                    AttendanceFaceVerificationLog::create([
                        'company_id' => $employee->company_id,
                        'employee_id' => $employee->id,
                        'punch_type' => 'registration',
                        'verification_status' => $errorCode,
                        'threshold_applied' => $this->similarityThreshold,
                        'is_liveness_verified' => false,
                        'photo_path' => $samplePhotoPath,
                        'error_details' => $errorMsg,
                    ]);

                    return [
                        'success' => false,
                        'error_code' => $errorCode,
                        'message' => $errorMsg,
                    ];
                }
            } catch (Throwable $e) {
                Log::error('[FaceVerificationService] Face enrollment connection error: '.$e->getMessage());

                // If simulation fallback is allowed when service is down
                if (config('face_verification.simulation_mode')) {
                    $embedding = array_fill(0, 512, 0.044);
                    $enrollmentResult = [
                        'success' => true,
                        'embedding' => $embedding,
                        'quality_score' => 0.92,
                        'liveness_score' => 0.90,
                        'model_version' => 'insightface_arcface_r100_fallback',
                    ];
                } else {
                    return [
                        'success' => false,
                        'error_code' => 'service_unavailable',
                        'message' => 'Face verification microservice is unreachable. Please ensure the Python service is running on '.$this->serviceUrl,
                    ];
                }
            }
        }

        // Deactivate any existing active face profiles for this employee
        EmployeeFaceProfile::where('employee_id', $employee->id)
            ->where('is_active', true)
            ->update([
                'is_active' => false,
                'deactivated_by' => $registeredBy?->id,
                'deactivated_at' => $now,
                'deactivation_reason' => 'Superseded by new face biometric registration',
            ]);

        // Create new active face profile
        $profile = new EmployeeFaceProfile;
        $profile->company_id = $employee->company_id;
        $profile->employee_id = $employee->id;
        $profile->model_version = $enrollmentResult['model_version'] ?? 'insightface_arcface_r100';
        $profile->quality_score = (float) ($enrollmentResult['quality_score'] ?? 0.90);
        $profile->sample_photo_path = $samplePhotoPath;
        $profile->is_active = true;
        $profile->registered_by = $registeredBy?->id;
        $profile->registered_at = $now;

        // Encrypt the 512-d embedding vector with AES-256
        $profile->setDecryptedEmbedding($enrollmentResult['embedding']);
        $profile->save();

        // Audit log for successful registration
        AttendanceFaceVerificationLog::create([
            'company_id' => $employee->company_id,
            'employee_id' => $employee->id,
            'punch_type' => 'registration',
            'verification_status' => 'success',
            'similarity_score' => 1.0000,
            'threshold_applied' => $this->similarityThreshold,
            'is_liveness_verified' => true,
            'liveness_score' => (float) ($enrollmentResult['liveness_score'] ?? 0.95),
            'photo_path' => $samplePhotoPath,
            'metadata' => [
                'registered_by_user_id' => $registeredBy?->id,
                'quality_score' => $profile->quality_score,
                'model_version' => $profile->model_version,
            ],
        ]);

        return [
            'success' => true,
            'message' => 'Biometric face profile successfully registered and active.',
            'profile' => $profile,
            'quality_score' => $profile->quality_score,
        ];
    }

    /**
     * Verify employee live face against their registered biometric template.
     *
     * @return array{verified: bool, similarity_score?: float|null, is_liveness_verified: bool, liveness_score?: float|null, error_code?: string|null, message: string, log?: AttendanceFaceVerificationLog}
     */
    public function verifyFace(
        Employee $employee,
        string $livePhotoBase64,
        string $punchType = 'check_in',
        ?string $ipAddress = null,
        ?AttendanceRecord $record = null,
        ?AttendancePunch $punch = null
    ): array {
        $now = Carbon::now();

        // 1. Verify that employee has an active registered face profile
        $activeProfile = EmployeeFaceProfile::where('employee_id', $employee->id)
            ->where('is_active', true)
            ->first();

        if (! $activeProfile) {
            $log = AttendanceFaceVerificationLog::create([
                'company_id' => $employee->company_id,
                'employee_id' => $employee->id,
                'attendance_record_id' => $record?->id,
                'attendance_punch_id' => $punch?->id,
                'punch_type' => $punchType,
                'verification_status' => 'not_registered',
                'threshold_applied' => $this->similarityThreshold,
                'is_liveness_verified' => false,
                'ip_address' => $ipAddress,
                'error_details' => 'Employee does not have an active registered face profile.',
            ]);

            return [
                'verified' => false,
                'similarity_score' => 0.0,
                'is_liveness_verified' => false,
                'liveness_score' => 0.0,
                'error_code' => 'face_not_registered',
                'message' => 'Face not registered. Please contact HR to register your biometric face profile before recording attendance.',
                'log' => $log,
            ];
        }

        // 2. Safely decrypt registered 512-d template
        $registeredEmbedding = $activeProfile->getDecryptedEmbedding();
        if (! $registeredEmbedding || ! is_array($registeredEmbedding)) {
            $log = AttendanceFaceVerificationLog::create([
                'company_id' => $employee->company_id,
                'employee_id' => $employee->id,
                'attendance_record_id' => $record?->id,
                'attendance_punch_id' => $punch?->id,
                'punch_type' => $punchType,
                'verification_status' => 'service_unavailable',
                'threshold_applied' => $this->similarityThreshold,
                'is_liveness_verified' => false,
                'ip_address' => $ipAddress,
                'error_details' => 'Failed to decrypt registered biometric template.',
            ]);

            return [
                'verified' => false,
                'similarity_score' => 0.0,
                'is_liveness_verified' => false,
                'liveness_score' => 0.0,
                'error_code' => 'corrupt_template',
                'message' => 'Registered biometric template is unreadable. Please request HR to re-register your face profile.',
                'log' => $log,
            ];
        }

        // 3. Call Python Face Verification Microservice (or simulation)
        $verifyResult = null;

        if ($this->shouldSimulate()) {
            $verifyResult = $this->simulateVerification($livePhotoBase64);
        } else {
            try {
                $response = Http::withHeaders(['X-API-KEY' => $this->apiKey])
                    ->timeout($this->timeoutSeconds)
                    ->post("{$this->serviceUrl}/api/face/verify", [
                        'live_image_base64' => $livePhotoBase64,
                        'registered_embedding' => $registeredEmbedding,
                        'threshold' => $this->similarityThreshold,
                        'liveness_threshold' => $this->livenessThreshold,
                    ]);

                if ($response->successful()) {
                    $verifyResult = $response->json();
                } else {
                    $errorData = $response->json();
                    $verifyResult = [
                        'success' => false,
                        'verified' => false,
                        'error' => $errorData['error'] ?? 'service_error',
                        'similarity_score' => $errorData['similarity_score'] ?? 0.0,
                        'is_live' => $errorData['is_live'] ?? false,
                        'liveness_score' => $errorData['liveness_score'] ?? 0.0,
                        'message' => $errorData['message'] ?? 'Face verification failed.',
                    ];
                }
            } catch (Throwable $e) {
                Log::error('[FaceVerificationService] Verification connection error: '.$e->getMessage());

                if (config('face_verification.simulation_mode')) {
                    $verifyResult = $this->simulateVerification($livePhotoBase64);
                } else {
                    $log = AttendanceFaceVerificationLog::create([
                        'company_id' => $employee->company_id,
                        'employee_id' => $employee->id,
                        'attendance_record_id' => $record?->id,
                        'attendance_punch_id' => $punch?->id,
                        'punch_type' => $punchType,
                        'verification_status' => 'service_unavailable',
                        'threshold_applied' => $this->similarityThreshold,
                        'is_liveness_verified' => false,
                        'ip_address' => $ipAddress,
                        'error_details' => 'Microservice unreachable: '.$e->getMessage(),
                    ]);

                    return [
                        'verified' => false,
                        'similarity_score' => 0.0,
                        'is_liveness_verified' => false,
                        'liveness_score' => 0.0,
                        'error_code' => 'service_unavailable',
                        'message' => 'Biometric face verification service is unavailable. Please try again or notify IT support.',
                        'log' => $log,
                    ];
                }
            }
        }

        // 4. Parse results
        $isVerified = (bool) ($verifyResult['verified'] ?? false);
        $isLive = (bool) ($verifyResult['is_live'] ?? false);
        $similarity = isset($verifyResult['similarity_score']) ? (float) $verifyResult['similarity_score'] : 0.0;
        $livenessScore = isset($verifyResult['liveness_score']) ? (float) $verifyResult['liveness_score'] : 0.0;
        $errorCode = $verifyResult['error'] ?? ($isVerified ? null : 'verification_failed');
        $status = $isVerified ? 'success' : ($errorCode ?: 'face_mismatch');

        // 5. Store audit log
        $log = AttendanceFaceVerificationLog::create([
            'company_id' => $employee->company_id,
            'employee_id' => $employee->id,
            'attendance_record_id' => $record?->id,
            'attendance_punch_id' => $punch?->id,
            'punch_type' => $punchType,
            'verification_status' => $status,
            'similarity_score' => $similarity,
            'threshold_applied' => $this->similarityThreshold,
            'is_liveness_verified' => $isLive,
            'liveness_score' => $livenessScore,
            'ip_address' => $ipAddress,
            'error_details' => $isVerified ? null : ($verifyResult['message'] ?? 'Verification failed.'),
            'metadata' => [
                'model_version' => $activeProfile->model_version,
                'profile_id' => $activeProfile->id,
            ],
        ]);

        return [
            'verified' => $isVerified,
            'similarity_score' => $similarity,
            'is_liveness_verified' => $isLive,
            'liveness_score' => $livenessScore,
            'error_code' => $errorCode,
            'message' => $verifyResult['message'] ?? ($isVerified ? 'Face verified successfully.' : 'Face verification failed.'),
            'log' => $log,
        ];
    }

    /**
     * Verify employee active multi-frame liveness challenge and 1:1 facial matching.
     *
     * @param  array<string>  $frames
     * @return array{verified: bool, similarity_score?: float|null, is_liveness_verified: bool, liveness_score?: float|null, error_code?: string|null, message: string, log?: AttendanceFaceVerificationLog}
     */
    public function verifyMultiFrameChallenge(
        Employee $employee,
        string $challengeType,
        array $frames,
        string $punchType = 'check_in',
        ?string $ipAddress = null,
        ?AttendanceRecord $record = null,
        ?AttendancePunch $punch = null
    ): array {
        $now = Carbon::now();

        // 1. Verify that employee has an active registered face profile
        $activeProfile = EmployeeFaceProfile::where('employee_id', $employee->id)
            ->where('is_active', true)
            ->first();

        if (! $activeProfile) {
            $log = AttendanceFaceVerificationLog::create([
                'company_id' => $employee->company_id,
                'employee_id' => $employee->id,
                'attendance_record_id' => $record?->id,
                'attendance_punch_id' => $punch?->id,
                'punch_type' => $punchType,
                'verification_status' => 'not_registered',
                'threshold_applied' => $this->similarityThreshold,
                'is_liveness_verified' => false,
                'ip_address' => $ipAddress,
                'error_details' => 'Employee does not have an active registered face profile.',
            ]);

            return [
                'verified' => false,
                'similarity_score' => 0.0,
                'is_liveness_verified' => false,
                'liveness_score' => 0.0,
                'error_code' => 'face_not_registered',
                'message' => 'Face not registered. Please contact HR to register your biometric face profile before recording attendance.',
                'log' => $log,
            ];
        }

        // 2. Safely decrypt registered template
        $registeredEmbedding = $activeProfile->getDecryptedEmbedding();
        if (! $registeredEmbedding || ! is_array($registeredEmbedding)) {
            $log = AttendanceFaceVerificationLog::create([
                'company_id' => $employee->company_id,
                'employee_id' => $employee->id,
                'attendance_record_id' => $record?->id,
                'attendance_punch_id' => $punch?->id,
                'punch_type' => $punchType,
                'verification_status' => 'service_unavailable',
                'threshold_applied' => $this->similarityThreshold,
                'is_liveness_verified' => false,
                'ip_address' => $ipAddress,
                'error_details' => 'Failed to decrypt registered biometric template.',
            ]);

            return [
                'verified' => false,
                'similarity_score' => 0.0,
                'is_liveness_verified' => false,
                'liveness_score' => 0.0,
                'error_code' => 'corrupt_template',
                'message' => 'Registered biometric template is unreadable. Please request HR to re-register your face profile.',
                'log' => $log,
            ];
        }

        // 3. Call Python Face Verification Microservice (or simulation)
        $verifyResult = null;

        if ($this->shouldSimulate()) {
            $combinedFrames = implode(' ', $frames);
            $verifyResult = $this->simulateVerification($combinedFrames);
        } else {
            try {
                $response = Http::withHeaders(['X-API-KEY' => $this->apiKey])
                    ->timeout($this->timeoutSeconds + 5)
                    ->post("{$this->serviceUrl}/api/face/verify-liveness", [
                        'challenge_type' => $challengeType,
                        'frames' => $frames,
                        'registered_embedding' => $registeredEmbedding,
                        'threshold' => $this->similarityThreshold,
                        'liveness_threshold' => $this->livenessThreshold,
                    ]);

                if ($response->successful()) {
                    $verifyResult = $response->json();
                } else {
                    $errorData = $response->json();
                    $verifyResult = [
                        'success' => false,
                        'verified' => false,
                        'error' => $errorData['error'] ?? 'service_error',
                        'similarity_score' => $errorData['similarity_score'] ?? 0.0,
                        'is_live' => $errorData['is_live'] ?? false,
                        'liveness_score' => $errorData['liveness_score'] ?? 0.0,
                        'message' => $errorData['message'] ?? 'Multi-frame liveness verification failed.',
                    ];
                }
            } catch (Throwable $e) {
                Log::error('[FaceVerificationService] Liveness challenge connection error: '.$e->getMessage());

                if (config('face_verification.simulation_mode')) {
                    $verifyResult = $this->simulateVerification(implode(' ', $frames));
                } else {
                    $log = AttendanceFaceVerificationLog::create([
                        'company_id' => $employee->company_id,
                        'employee_id' => $employee->id,
                        'attendance_record_id' => $record?->id,
                        'attendance_punch_id' => $punch?->id,
                        'punch_type' => $punchType,
                        'verification_status' => 'service_unavailable',
                        'threshold_applied' => $this->similarityThreshold,
                        'is_liveness_verified' => false,
                        'ip_address' => $ipAddress,
                        'error_details' => 'Microservice unreachable: '.$e->getMessage(),
                    ]);

                    return [
                        'verified' => false,
                        'similarity_score' => 0.0,
                        'is_liveness_verified' => false,
                        'liveness_score' => 0.0,
                        'error_code' => 'service_unavailable',
                        'message' => 'Biometric face verification service is unavailable. Please try again or notify IT support.',
                        'log' => $log,
                    ];
                }
            }
        }

        // 4. Parse results
        $isVerified = (bool) ($verifyResult['verified'] ?? false);
        $isLive = (bool) ($verifyResult['is_live'] ?? false);
        $similarity = isset($verifyResult['similarity_score']) ? (float) $verifyResult['similarity_score'] : 0.0;
        $livenessScore = isset($verifyResult['liveness_score']) ? (float) $verifyResult['liveness_score'] : 0.0;
        $errorCode = $verifyResult['error'] ?? ($isVerified ? null : 'verification_failed');
        $status = $isVerified ? 'success' : ($errorCode ?: 'face_mismatch');

        // 5. Store audit log
        $log = AttendanceFaceVerificationLog::create([
            'company_id' => $employee->company_id,
            'employee_id' => $employee->id,
            'attendance_record_id' => $record?->id,
            'attendance_punch_id' => $punch?->id,
            'punch_type' => $punchType,
            'verification_status' => $status,
            'similarity_score' => $similarity,
            'threshold_applied' => $this->similarityThreshold,
            'is_liveness_verified' => $isLive,
            'liveness_score' => $livenessScore,
            'ip_address' => $ipAddress,
            'error_details' => $isVerified ? null : ($verifyResult['message'] ?? 'Liveness verification failed.'),
            'metadata' => [
                'model_version' => $activeProfile->model_version,
                'profile_id' => $activeProfile->id,
                'challenge_type' => $challengeType,
                'frames_count' => count($frames),
            ],
        ]);

        return [
            'verified' => $isVerified,
            'similarity_score' => $similarity,
            'is_liveness_verified' => $isLive,
            'liveness_score' => $livenessScore,
            'error_code' => $errorCode,
            'message' => $verifyResult['message'] ?? ($isVerified ? 'Face verified successfully with active liveness check.' : 'Liveness verification failed.'),
            'log' => $log,
        ];
    }

    /**
     * Deactivate an employee's face profile with audit tracking.
     */
    public function deactivateFaceProfile(Employee $employee, User $admin, string $reason): bool
    {
        $profile = EmployeeFaceProfile::where('employee_id', $employee->id)
            ->where('is_active', true)
            ->first();

        if (! $profile) {
            return false;
        }

        $profile->update([
            'is_active' => false,
            'deactivated_by' => $admin->id,
            'deactivated_at' => Carbon::now(),
            'deactivation_reason' => $reason,
        ]);

        AttendanceFaceVerificationLog::create([
            'company_id' => $employee->company_id,
            'employee_id' => $employee->id,
            'punch_type' => 'deactivation',
            'verification_status' => 'deactivated',
            'threshold_applied' => $this->similarityThreshold,
            'is_liveness_verified' => false,
            'error_details' => "Deactivated by {$admin->name}: {$reason}",
            'metadata' => [
                'admin_user_id' => $admin->id,
                'reason' => $reason,
            ],
        ]);

        return true;
    }

    /**
     * Store sample photo securely in local private storage.
     */
    protected function storeFaceSample(Employee $employee, string $photoBase64): ?string
    {
        try {
            if (str_contains($photoBase64, ',')) {
                $photoBase64 = explode(',', $photoBase64, 2)[1];
            }

            $binaryData = base64_decode($photoBase64, true);
            if (! $binaryData) {
                return null;
            }

            $filename = 'attendance/faces/'.$employee->company_id.'/'.
                $employee->employee_code.'_'.time().'_'.Str::random(8).'.jpg';

            Storage::disk('local')->put($filename, $binaryData);

            return $filename;
        } catch (Throwable $e) {
            Log::warning('[FaceVerificationService] storeFaceSample error: '.$e->getMessage());

            return null;
        }
    }

    /**
     * Check if simulation mode should be used.
     */
    protected function shouldSimulate(): bool
    {
        return $this->simulationMode;
    }

    /**
     * Deterministic simulation generator for unit tests.
     */
    protected function simulateVerification(string $livePhotoBase64): array
    {
        $decoded = '';
        $parts = explode(' ', $livePhotoBase64);
        foreach ($parts as $part) {
            try {
                $raw = str_contains($part, ',') ? explode(',', $part, 2)[1] : $part;
                $dec = base64_decode($raw, true) ?: '';
                $decoded .= ' '.$dec.' '.$part;
            } catch (Throwable) {
                // Ignore decoding error
            }
        }

        $checkString = strtolower($livePhotoBase64.' '.$decoded);

        if (str_contains($checkString, 'spoof') || str_contains($checkString, 'screen') || str_contains($checkString, 'paper')) {
            return [
                'success' => false,
                'verified' => false,
                'error' => 'liveness_failed',
                'similarity_score' => 0.0,
                'threshold' => $this->similarityThreshold,
                'is_live' => false,
                'liveness_score' => 0.22,
                'message' => 'Liveness check failed: Monochromatic or low-saturation printout detected.',
            ];
        }

        if (str_contains($checkString, 'mismatch') || str_contains($checkString, 'stranger')) {
            return [
                'success' => false,
                'verified' => false,
                'error' => 'face_mismatch',
                'similarity_score' => 0.38,
                'threshold' => $this->similarityThreshold,
                'is_live' => true,
                'liveness_score' => 0.88,
                'message' => 'Face does not match registered employee profile (Match score: 38.0%, required: 60.0%).',
            ];
        }

        if (str_contains($checkString, 'no_face')) {
            return [
                'success' => false,
                'verified' => false,
                'error' => 'no_face_detected',
                'similarity_score' => 0.0,
                'threshold' => $this->similarityThreshold,
                'is_live' => false,
                'message' => 'No face detected in live feed.',
            ];
        }

        return [
            'success' => true,
            'verified' => true,
            'similarity_score' => 0.92,
            'threshold' => $this->similarityThreshold,
            'is_live' => true,
            'liveness_score' => 0.94,
            'message' => 'Face verified successfully (Match score: 92.0%).',
        ];
    }
}
