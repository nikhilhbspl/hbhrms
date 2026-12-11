<?php

namespace App\Http\Controllers;

use App\Models\Employee;
use App\Services\FaceVerificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class EmployeeFaceController extends Controller
{
    public function __construct(
        protected FaceVerificationService $faceVerificationService
    ) {}

    /**
     * Check face detection and quality in live camera feed.
     */
    public function detect(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'image_base64' => 'required|string',
        ]);

        $result = $this->faceVerificationService->detectFace($validated['image_base64']);

        return response()->json($result);
    }

    /**
     * Register / Enroll new biometric face profile for an employee.
     */
    public function registerFace(Request $request, Employee $employee): JsonResponse
    {
        $currentUser = Auth::user();

        // Multi-tenant authorization check
        if (! $currentUser->isSuperAdmin() && (int) $employee->company_id !== $currentUser->activeCompanyId()) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized action for this company employee.',
            ], 403);
        }

        $validated = $request->validate([
            'image_base64' => 'required|string',
        ], [
            'image_base64.required' => 'Webcam snapshot is required to register biometric face profile.',
        ]);

        $result = $this->faceVerificationService->enrollEmployeeFace(
            $employee,
            $validated['image_base64'],
            $currentUser
        );

        return response()->json($result, $result['success'] ? 200 : 422);
    }

    /**
     * Deactivate an employee's face profile.
     */
    public function deactivateFace(Request $request, Employee $employee): JsonResponse
    {
        $currentUser = Auth::user();

        if (! $currentUser->isSuperAdmin() && (int) $employee->company_id !== $currentUser->activeCompanyId()) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized action for this company employee.',
            ], 403);
        }

        $validated = $request->validate([
            'reason' => 'required|string|min:5|max:500',
        ], [
            'reason.required' => 'A mandatory reason is required to deactivate a biometric face profile.',
            'reason.min' => 'Reason must be at least 5 characters long for audit compliance.',
        ]);

        $deactivated = $this->faceVerificationService->deactivateFaceProfile(
            $employee,
            $currentUser,
            $validated['reason']
        );

        if (! $deactivated) {
            return response()->json([
                'success' => false,
                'message' => 'No active face profile found to deactivate.',
            ], 404);
        }

        return response()->json([
            'success' => true,
            'message' => 'Employee biometric face profile deactivated successfully.',
        ]);
    }

    /**
     * Serve the stored biometric enrollment face sample for an employee.
     */
    public function viewPhoto(Employee $employee): BinaryFileResponse
    {
        Gate::authorize('view', $employee);

        $profile = $employee->faceProfile()->first();
        $path = $profile?->sample_photo_path;

        if (! $path) {
            abort(404, 'Biometric face photograph not found.');
        }

        if (Storage::disk('local')->exists($path)) {
            $fullPath = Storage::disk('local')->path($path);
        } elseif (file_exists(storage_path('app/'.$path))) {
            $fullPath = storage_path('app/'.$path);
        } else {
            abort(404, 'Biometric face photograph not found.');
        }

        return response()->file($fullPath, [
            'Content-Type' => 'image/jpeg',
            'Cache-Control' => 'private, no-cache, must-revalidate',
        ]);
    }

    /**
     * Get face verification logs and audit trail for an employee.
     */
    public function history(Employee $employee): JsonResponse
    {
        $currentUser = Auth::user();

        if (! $currentUser->isSuperAdmin() && (int) $employee->company_id !== $currentUser->activeCompanyId()) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized action.',
            ], 403);
        }

        $logs = $employee->faceVerificationLogs()
            ->latest()
            ->limit(30)
            ->get()
            ->map(fn ($log) => [
                'id' => $log->id,
                'punch_type' => ucfirst($log->punch_type),
                'verification_status' => $log->verification_status,
                'status_label' => $log->status_label,
                'status_badge_classes' => $log->status_badge_classes,
                'similarity_score' => $log->similarity_score !== null ? round($log->similarity_score * 100, 1).'%' : '—',
                'threshold_applied' => round($log->threshold_applied * 100, 1).'%',
                'is_liveness_verified' => $log->is_liveness_verified,
                'liveness_score' => $log->liveness_score !== null ? round($log->liveness_score * 100, 1).'%' : '—',
                'ip_address' => $log->ip_address ?? '—',
                'error_details' => $log->error_details,
                'created_at' => $log->created_at->format('d M Y, h:i A'),
            ]);

        $activeProfile = $employee->faceProfile;

        return response()->json([
            'success' => true,
            'is_registered' => (bool) $activeProfile,
            'profile' => $activeProfile ? [
                'registered_at' => $activeProfile->registered_at?->format('d M Y, h:i A'),
                'registered_by' => $activeProfile->registeredBy?->name ?? 'System Admin',
                'quality_score' => round($activeProfile->quality_score * 100, 1).'%',
                'model_version' => $activeProfile->model_version,
            ] : null,
            'logs' => $logs,
        ]);
    }
}
