<?php

namespace App\Http\Controllers;

use App\Models\Employee;
use App\Models\Scopes\CompanyScope;
use App\Models\User;
use App\Services\FaceVerificationService;
use App\Support\CompanyContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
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
    public function registerFace(Request $request, int|string $employee): JsonResponse
    {
        $currentUser = Auth::user();
        $targetEmployee = $this->findEmployeeWithoutCompanyScope($employee);

        if (! $currentUser || ! $this->canManageEmployeeFace($currentUser, $targetEmployee, 'employees.edit')) {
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

        $result = $this->runInEmployeeCompanyContext($targetEmployee, fn (): array => $this->faceVerificationService->enrollEmployeeFace(
            $targetEmployee,
            $validated['image_base64'],
            $currentUser
        ));

        return response()->json($result, $result['success'] ? 200 : 422);
    }

    /**
     * Deactivate an employee's face profile.
     */
    public function deactivateFace(Request $request, int|string $employee): JsonResponse
    {
        $currentUser = Auth::user();
        $targetEmployee = $this->findEmployeeWithoutCompanyScope($employee);

        if (! $currentUser || ! $this->canManageEmployeeFace($currentUser, $targetEmployee, 'employees.edit')) {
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

        $deactivated = $this->runInEmployeeCompanyContext($targetEmployee, fn (): bool => $this->faceVerificationService->deactivateFaceProfile(
            $targetEmployee,
            $currentUser,
            $validated['reason']
        ));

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
    public function viewPhoto(int|string $employee): BinaryFileResponse
    {
        $currentUser = Auth::user();
        $targetEmployee = $this->findEmployeeWithoutCompanyScope($employee);

        if (! $currentUser || ! $this->canManageEmployeeFace($currentUser, $targetEmployee, 'employees.view')) {
            abort(403, 'Unauthorized action for this company employee.');
        }

        $profile = $this->runInEmployeeCompanyContext(
            $targetEmployee,
            fn () => $targetEmployee->faceProfile()->first()
        );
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
    public function history(int|string $employee): JsonResponse
    {
        $currentUser = Auth::user();
        $targetEmployee = $this->findEmployeeWithoutCompanyScope($employee);

        if (! $currentUser || ! $this->canManageEmployeeFace($currentUser, $targetEmployee, 'employees.view')) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized action for this company employee.',
            ], 403);
        }

        $payload = $this->runInEmployeeCompanyContext($targetEmployee, function () use ($targetEmployee): array {
            $logs = $targetEmployee->faceVerificationLogs()
                ->latest()
                ->limit(30)
                ->get()
                ->map(fn ($log): array => [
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

            $activeProfile = $targetEmployee->faceProfile()->first();

            return [
                'success' => true,
                'is_registered' => (bool) $activeProfile,
                'profile' => $activeProfile ? [
                    'registered_at' => $activeProfile->registered_at?->format('d M Y, h:i A'),
                    'registered_by' => $activeProfile->registeredBy?->name ?? 'System Admin',
                    'quality_score' => round($activeProfile->quality_score * 100, 1).'%',
                    'model_version' => $activeProfile->model_version,
                ] : null,
                'logs' => $logs,
            ];
        });

        return response()->json($payload);
    }

    /**
     * Resolve an employee across companies (enabling tenant-level authorization checks).
     */
    private function findEmployeeWithoutCompanyScope(int|string $employeeId): Employee
    {
        $employee = Employee::withoutGlobalScope(CompanyScope::class)
            ->with(['company', 'faceProfile'])
            ->find((int) $employeeId);

        if (! $employee) {
            abort(404, 'Employee not found.');
        }

        return $employee;
    }

    /**
     * Enforce strict tenant isolation while allowing Admin & HR Manager across all companies in their tenant.
     */
    private function canManageEmployeeFace(User $actor, Employee $employee, string $permission): bool
    {
        if (! $actor->can($permission)) {
            return false;
        }

        if ($actor->isSuperAdmin()) {
            return true;
        }

        $actorTenantId = (int) ($actor->tenant_id ?: $actor->company?->tenant_id);
        $employeeTenantId = (int) ($employee->tenant_id ?: $employee->company?->tenant_id);

        if ($actorTenantId > 0 || $employeeTenantId > 0) {
            if ($actorTenantId <= 0 || $employeeTenantId <= 0 || $actorTenantId !== $employeeTenantId) {
                return false;
            }
        } elseif ((int) $employee->company_id !== (int) ($actor->activeCompanyId() ?: $actor->company_id)) {
            return false;
        }

        if ($actor->isCompanyAdmin() || $actor->isHrManager() || $actor->canAccessAllTenantCompanies()) {
            return $employee->company === null || (bool) $employee->company->is_active;
        }

        return $actor->canAccessCompanyInContext((int) $employee->company_id);
    }

    /**
     * Temporarily scope CompanyContext to the target employee's company for authorized multi-company face operations.
     *
     * @template TReturn
     *
     * @param  callable(): TReturn  $callback
     * @return TReturn
     */
    private function runInEmployeeCompanyContext(Employee $employee, callable $callback): mixed
    {
        $context = app(CompanyContext::class);
        $prevTenantId = $context->tenantId();
        $prevCompanyId = $context->companyId();
        $prevSuperAdmin = $context->isSuperAdmin();
        $prevAccessibleIds = $context->accessibleCompanyIds();
        $prevPermissionTeamId = $context->permissionTeamId();

        $targetTenantId = (int) ($employee->tenant_id ?: $employee->company?->tenant_id ?: $prevTenantId);
        $targetCompanyId = (int) $employee->company_id;
        $scopedIds = array_values(array_unique(array_merge($prevAccessibleIds, [$targetCompanyId])));

        $context->set(
            $targetTenantId ?: null,
            $targetCompanyId,
            $prevSuperAdmin,
            $scopedIds,
            $prevPermissionTeamId,
        );

        try {
            return $callback();
        } finally {
            $context->set(
                $prevTenantId,
                $prevCompanyId,
                $prevSuperAdmin,
                $prevAccessibleIds,
                $prevPermissionTeamId,
            );
        }
    }
}
