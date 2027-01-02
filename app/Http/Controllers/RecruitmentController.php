<?php

namespace App\Http\Controllers;

use App\Models\Candidate;
use App\Models\CandidateStatusHistory;
use App\Models\Company;
use App\Models\Department;
use App\Models\Designation;
use App\Models\OnboardingRecord;
use App\Models\OnboardingToken;
use App\Models\RecruitmentActivityLog;
use App\Models\RecruitmentCandidate;
use App\Models\RecruitmentInterview;
use App\Models\Role;
use App\Models\User;
use App\Services\RecruitmentNotificationService;
use App\Support\CompanyContext;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class RecruitmentController extends Controller
{
    public function __construct(
        private readonly RecruitmentNotificationService $notificationService
    ) {}

    /**
     * Display the Pre-Onboarding Recruitment & Interview Pipeline scoped by role & company.
     */
    public function index(Request $request): View
    {
        $this->authorize('viewAny', RecruitmentCandidate::class);

        $currentUser = Auth::user();
        $context = app(CompanyContext::class);
        $accessibleIds = $currentUser->isSuperAdmin()
            ? Company::where('is_active', true)->pluck('id')->all()
            : $context->accessibleCompanyIds();

        $rawCompanyFilter = $request->query('company_id');
        $requestedCompanyId = is_numeric($rawCompanyFilter) ? (int) $rawCompanyFilter : null;
        $effectiveCompanyIds = $currentUser->isSuperAdmin()
            ? ($requestedCompanyId ? [$requestedCompanyId] : $accessibleIds)
            : $context->filterCompanyIds($requestedCompanyId);

        $isFullAccess = $currentUser->isSuperAdmin()
            || $currentUser->isTenantAdmin()
            || $currentUser->can('recruitment.upload')
            || $currentUser->can('recruitment.admin_review')
            || $currentUser->can('recruitment.candidate.edit')
            || $currentUser->can('recruitment.candidate.delete');

        $canViewArchived = $currentUser->can('viewArchived', RecruitmentCandidate::class);
        $showArchived = $canViewArchived && $request->boolean('archived');

        $userDeptId = $this->resolveUserDepartmentId($currentUser);

        $baseQuery = RecruitmentCandidate::query()
            ->when(! empty($effectiveCompanyIds), fn (Builder $q) => $q->whereIn('company_id', $effectiveCompanyIds))
            ->when(empty($effectiveCompanyIds) && ! $currentUser->isSuperAdmin(), fn (Builder $q) => $q->whereRaw('1 = 0'))
            ->when(! $isFullAccess, function (Builder $q) use ($currentUser, $userDeptId): void {
                $q->where(function (Builder $sub) use ($currentUser, $userDeptId): void {
                    $sub->where('department_reviewer_id', $currentUser->id)
                        ->orWhereHas('department', fn (Builder $dq) => $dq->where('recruitment_representative_id', $currentUser->id));

                    if ($userDeptId !== null) {
                        $sub->orWhere('department_id', $userDeptId);
                    }
                });
            });

        $metrics = [
            'total' => (clone $baseQuery)->count(),
            'pending_screening' => (clone $baseQuery)->where('status', RecruitmentCandidate::STATUS_UPLOADED)->count(),
            'dept_interview' => (clone $baseQuery)->where('status', RecruitmentCandidate::STATUS_SHORTLISTED_DEPT)->count(),
            'admin_round' => (clone $baseQuery)->whereIn('status', [
                RecruitmentCandidate::STATUS_FORWARDED_ADMIN,
                RecruitmentCandidate::STATUS_ADMIN_SCHEDULED,
            ])->count(),
            'selected' => (clone $baseQuery)->where('status', RecruitmentCandidate::STATUS_SELECTED)->count(),
            'rejected' => (clone $baseQuery)->whereIn('status', [
                RecruitmentCandidate::STATUS_REJECTED_SCREENING,
                RecruitmentCandidate::STATUS_REJECTED_DEPT,
                RecruitmentCandidate::STATUS_REJECTED_FINAL,
            ])->count(),
        ];

        $archivedCount = $canViewArchived ? (clone $baseQuery)->onlyTrashed()->count() : 0;

        $statusFilter = trim((string) $request->query('status', ''));
        $departmentFilter = $request->filled('department_id') ? (int) $request->query('department_id') : null;
        $search = trim((string) $request->query('search', ''));

        $listQuery = (clone $baseQuery)
            ->when($showArchived, fn (Builder $q) => $q->onlyTrashed())
            ->with(['company', 'department', 'uploader', 'departmentReviewer', 'deleter', 'interviews', 'onboardingCandidate'])
            ->when($statusFilter !== '' && $statusFilter !== 'all', fn (Builder $q) => $q->where('status', $statusFilter))
            ->when($departmentFilter !== null, fn (Builder $q) => $q->where('department_id', $departmentFilter))
            ->when($search !== '', function (Builder $q) use ($search): void {
                $q->where(function (Builder $sub) use ($search): void {
                    $sub->where('candidate_name', 'like', "%{$search}%")
                        ->orWhere('candidate_code', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhere('position_applied', 'like', "%{$search}%");
                });
            })
            ->latest('id');

        $candidates = $listQuery->paginate(15)->withQueryString();

        $companies = Company::whereIn('id', $accessibleIds)
            ->where('is_active', true)
            ->orderByDesc('is_default')
            ->orderBy('name')
            ->get();

        $departments = Department::query()
            ->when(! empty($effectiveCompanyIds), fn (Builder $q) => $q->whereIn('company_id', $effectiveCompanyIds))
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        return view('recruitment.index', [
            'candidates' => $candidates,
            'metrics' => $metrics,
            'companies' => $companies,
            'departments' => $departments,
            'isFullAccess' => $isFullAccess,
            'canViewArchived' => $canViewArchived,
            'showArchived' => $showArchived,
            'archivedCount' => $archivedCount,
            'filters' => [
                'company_id' => $requestedCompanyId,
                'department_id' => $departmentFilter,
                'status' => $statusFilter,
                'search' => $search,
            ],
        ]);
    }

    /**
     * Step 1 Form: Upload Candidate Resume by HR.
     */
    public function create(Request $request): View
    {
        $this->authorize('upload', RecruitmentCandidate::class);

        $currentUser = Auth::user();
        $context = app(CompanyContext::class);
        $accessibleIds = $currentUser->isSuperAdmin()
            ? Company::where('is_active', true)->pluck('id')->all()
            : $context->accessibleCompanyIds();

        $effectiveCompanyIds = $currentUser->isSuperAdmin()
            ? $accessibleIds
            : $context->filterCompanyIds($request->filled('company_id') ? (int) $request->query('company_id') : null);

        $companies = Company::whereIn('id', $accessibleIds)
            ->where('is_active', true)
            ->orderByDesc('is_default')
            ->orderBy('name')
            ->get();

        $defaultCompanyId = $context->companyId()
            ?? ($companies->first()?->id ?? $currentUser->company_id);

        $departments = Department::query()
            ->with('recruitmentRepresentative:id,name,email')
            ->whereIn('company_id', ! empty($effectiveCompanyIds) ? $effectiveCompanyIds : [$defaultCompanyId ?: 0])
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        $reviewers = User::withoutGlobalScopes()
            ->excludeSuperAdmins()
            ->where('is_active', true)
            ->when(! $currentUser->isSuperAdmin() && $currentUser->tenant_id, fn (Builder $q) => $q->where('tenant_id', $currentUser->tenant_id))
            ->whereIn('company_id', ! empty($accessibleIds) ? $accessibleIds : [$defaultCompanyId ?: 0])
            ->orderBy('name')
            ->get(['id', 'name', 'email', 'company_id', 'department_id']);

        return view('recruitment.create', [
            'companies' => $companies,
            'defaultCompanyId' => $defaultCompanyId,
            'departments' => $departments,
            'reviewers' => $reviewers,
        ]);
    }

    /**
     * Step 1 Submit: Store Resume, Assign Department Reviewer, and Notify Admin + Department Rep.
     */
    public function store(Request $request): RedirectResponse
    {
        $this->authorize('upload', RecruitmentCandidate::class);

        $currentUser = Auth::user();
        $context = app(CompanyContext::class);
        $allowedCompanyIds = $currentUser->isSuperAdmin()
            ? Company::where('is_active', true)->pluck('id')->all()
            : $context->accessibleCompanyIds();

        $requestedCompanyId = $request->filled('company_id') ? (int) $request->input('company_id') : null;
        $targetCompanyId = ($requestedCompanyId && in_array($requestedCompanyId, $allowedCompanyIds, true))
            ? $requestedCompanyId
            : ($context->companyId() ?? (int) ($currentUser->company_id ?: ($allowedCompanyIds[0] ?? 0)));

        $company = Company::where('id', $targetCompanyId)->where('is_active', true)->firstOrFail();

        $validated = $request->validate([
            'company_id' => ['nullable', 'integer'],
            'department_id' => [
                'required',
                Rule::exists('departments', 'id')->where(fn ($q) => $q->where('company_id', $company->id)),
            ],
            'department_reviewer_id' => [
                'nullable',
                Rule::exists('users', 'id')->where(function ($q) use ($company): void {
                    $q->where('is_active', true)
                        ->where(fn ($r) => $r->whereNull('role')->orWhere('role', '!=', 'super_admin'));

                    if ($company->tenant_id) {
                        $q->where('tenant_id', $company->tenant_id);
                    } else {
                        $q->where('company_id', $company->id);
                    }
                }),
                function (string $attribute, mixed $value, \Closure $fail): void {
                    $candidateReviewer = User::withoutGlobalScopes()->find($value);
                    if ($candidateReviewer && $candidateReviewer->isSuperAdminAccount()) {
                        $fail('Super Admin cannot be assigned as a department recruitment representative.');
                    }
                },
            ],
            'candidate_name' => ['required', 'string', 'max:150'],
            'date_of_birth' => ['nullable', 'date', 'before:today'],
            'gender' => ['nullable', 'string', 'max:30'],
            'email' => ['required', 'email', 'max:150'],
            'phone' => ['required', 'string', 'max:30'],
            'address' => ['nullable', 'string', 'max:1000'],
            'position_applied' => ['required', 'string', 'max:150'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'resume' => ['required', 'file', 'mimes:pdf,doc,docx', 'max:5120'],
        ], [
            'department_id.required' => 'Please select the concerned department before uploading the resume.',
            'resume.required' => 'Please attach the candidate resume file (PDF, DOC, or DOCX).',
            'resume.mimes' => 'Resume must be a PDF, DOC, or DOCX document.',
        ]);

        $department = Department::where('company_id', $company->id)->findOrFail($validated['department_id']);
        $reviewerId = ! empty($validated['department_reviewer_id'])
            ? (int) $validated['department_reviewer_id']
            : ($department->recruitment_representative_id ? (int) $department->recruitment_representative_id : null);

        $resumeFile = $request->file('resume');
        $ext = strtolower($resumeFile->getClientOriginalExtension() ?: 'pdf');
        $safeFilename = 'resume_'.time().'_'.Str::random(10).'.'.$ext;
        $storedPath = $resumeFile->storeAs("recruitment_resumes/{$company->id}", $safeFilename, 'local');

        $mimeType = $resumeFile->getClientMimeType() ?: 'application/pdf';
        $sizeBytes = (int) ($resumeFile->getSize() ?: 0);

        $candidate = DB::transaction(function () use (
            $company,
            $department,
            $currentUser,
            $reviewerId,
            $validated,
            $storedPath,
            $resumeFile,
            $mimeType,
            $sizeBytes
        ): RecruitmentCandidate {
            return RecruitmentCandidate::create([
                'company_id' => $company->id,
                'department_id' => $department->id,
                'uploaded_by' => $currentUser->id,
                'department_reviewer_id' => $reviewerId,
                'candidate_code' => RecruitmentCandidate::generateUniqueCode($company->id),
                'candidate_name' => trim($validated['candidate_name']),
                'date_of_birth' => $validated['date_of_birth'] ?? null,
                'gender' => ! empty($validated['gender']) ? trim((string) $validated['gender']) : null,
                'email' => trim($validated['email']),
                'phone' => trim($validated['phone']),
                'address' => ! empty($validated['address']) ? trim((string) $validated['address']) : null,
                'position_applied' => trim($validated['position_applied']),
                'notes' => $validated['notes'] ?? null,
                'resume_path' => $storedPath,
                'resume_original_name' => $resumeFile->getClientOriginalName(),
                'resume_mime_type' => $mimeType,
                'resume_size_bytes' => $sizeBytes,
                'status' => RecruitmentCandidate::STATUS_UPLOADED,
            ]);
        });

        $mailResult = $this->notificationService->notifyResumeUploaded($candidate, $currentUser);

        $redirect = redirect()->route('recruitment.show', $candidate)
            ->with('success', "Resume uploaded for {$candidate->candidate_name} ({$candidate->candidate_code}). Notifications dispatched for Admin and the {$department->name} representative.");

        return ! empty($mailResult['warning']) ? $redirect->with('warning', $mailResult['warning']) : $redirect;
    }

    /**
     * Show complete Recruitment Candidate Profile, Screening, Interview Forms & History.
     */
    public function show(RecruitmentCandidate $recruitmentCandidate): View
    {
        $this->authorize('view', $recruitmentCandidate);

        $recruitmentCandidate->load([
            'company',
            'department.recruitmentRepresentative',
            'uploader',
            'updater',
            'deleter',
            'departmentReviewer',
            'adminReviewer',
            'screener',
            'finalDecider',
            'onboardingCandidate',
            'interviews.interviewer',
            'activityLogs.actor',
        ]);

        return view('recruitment.show', [
            'candidate' => $recruitmentCandidate,
            'deptInterview' => $recruitmentCandidate->departmentInterview(),
            'adminInterview' => $recruitmentCandidate->adminInterview(),
        ]);
    }

    /**
     * Show the Edit Candidate form with full pre-populated details and interview history.
     */
    public function edit(RecruitmentCandidate $recruitmentCandidate): View
    {
        $this->authorize('update', $recruitmentCandidate);

        $recruitmentCandidate->load([
            'company',
            'department.recruitmentRepresentative',
            'uploader',
            'updater',
            'departmentReviewer',
            'adminReviewer',
            'onboardingCandidate',
            'interviews.interviewer',
        ]);

        $currentUser = Auth::user();
        $context = app(CompanyContext::class);

        $allowedCompanyIds = $currentUser->isSuperAdmin()
            ? Company::where('is_active', true)->pluck('id')->all()
            : $context->filterCompanyIds();

        if (! in_array((int) $recruitmentCandidate->company_id, $allowedCompanyIds, true)) {
            abort(403, 'This candidate does not belong to your active company context.');
        }

        // Preserve tenant isolation; when in single-company mode, lock company choices to active company.
        $companyIdsForForm = $currentUser->isSuperAdmin()
            ? Company::where('tenant_id', $recruitmentCandidate->tenant_id ?: $recruitmentCandidate->company?->tenant_id)
                ->where('is_active', true)
                ->pluck('id')
                ->all()
            : $allowedCompanyIds;

        $companies = Company::whereIn('id', $companyIdsForForm !== [] ? $companyIdsForForm : [(int) $recruitmentCandidate->company_id])
            ->where('is_active', true)
            ->orderByDesc('is_default')
            ->orderBy('name')
            ->get();

        $departments = Department::query()
            ->with('recruitmentRepresentative:id,name,email')
            ->whereIn('company_id', $companies->pluck('id')->all())
            ->where(function (Builder $q) use ($recruitmentCandidate): void {
                $q->where('is_active', true);
                if ($recruitmentCandidate->department_id) {
                    $q->orWhere('id', $recruitmentCandidate->department_id);
                }
            })
            ->orderBy('name')
            ->get();

        $reviewers = User::withoutGlobalScopes()
            ->excludeSuperAdmins()
            ->where(function (Builder $q) use ($recruitmentCandidate): void {
                $q->where('is_active', true);
                if ($recruitmentCandidate->department_reviewer_id) {
                    $q->orWhere('id', $recruitmentCandidate->department_reviewer_id);
                }
            })
            ->when(
                $recruitmentCandidate->tenant_id ?: $recruitmentCandidate->company?->tenant_id,
                fn (Builder $q, $tenantId) => $q->where('tenant_id', $tenantId)
            )
            ->orderBy('name')
            ->get(['id', 'name', 'email', 'company_id', 'department_id']);

        $deptInterview = RecruitmentInterview::withoutGlobalScopes()
            ->where('recruitment_candidate_id', $recruitmentCandidate->id)
            ->where('round_type', RecruitmentInterview::ROUND_DEPARTMENT)
            ->with('interviewer')
            ->latest('id')
            ->first();

        $adminInterview = RecruitmentInterview::withoutGlobalScopes()
            ->where('recruitment_candidate_id', $recruitmentCandidate->id)
            ->where('round_type', RecruitmentInterview::ROUND_ADMIN)
            ->with('interviewer')
            ->latest('id')
            ->first();

        return view('recruitment.edit', [
            'candidate' => $recruitmentCandidate,
            'companies' => $companies,
            'departments' => $departments,
            'reviewers' => $reviewers,
            'statusOptions' => RecruitmentCandidate::statusOptions(),
            'deptInterview' => $deptInterview,
            'adminInterview' => $adminInterview,
        ]);
    }

    /**
     * Update an existing recruitment candidate record, optional resume replacement, and interview details.
     */
    public function update(Request $request, RecruitmentCandidate $recruitmentCandidate): RedirectResponse
    {
        $this->authorize('update', $recruitmentCandidate);

        $currentUser = Auth::user();
        $context = app(CompanyContext::class);

        $allowedCompanyIds = $currentUser->isSuperAdmin()
            ? Company::where('is_active', true)->pluck('id')->all()
            : $context->filterCompanyIds();

        $requestedCompanyId = $request->filled('company_id')
            ? (int) $request->input('company_id')
            : (int) $recruitmentCandidate->company_id;

        if (! in_array($requestedCompanyId, $allowedCompanyIds, true)) {
            abort(403, 'Unauthorized company selected for this recruitment record.');
        }

        $targetCompany = Company::where('id', $requestedCompanyId)->where('is_active', true)->firstOrFail();

        $candidateTenantId = (int) ($recruitmentCandidate->tenant_id ?: $recruitmentCandidate->company?->tenant_id);
        if (! $currentUser->isSuperAdmin() && $candidateTenantId > 0 && (int) $targetCompany->tenant_id !== $candidateTenantId) {
            abort(403, 'Cross-tenant company reassignment is strictly prohibited.');
        }

        $validated = $request->validate([
            'company_id' => ['required', 'integer'],
            'department_id' => [
                'required',
                Rule::exists('departments', 'id')->where(fn ($q) => $q->where('company_id', $targetCompany->id)),
            ],
            'department_reviewer_id' => [
                'nullable',
                Rule::exists('users', 'id')->where(function ($q) use ($targetCompany): void {
                    $q->where('is_active', true)
                        ->where(fn ($r) => $r->whereNull('role')->orWhere('role', '!=', 'super_admin'));

                    if ($targetCompany->tenant_id) {
                        $q->where('tenant_id', $targetCompany->tenant_id);
                    } else {
                        $q->where('company_id', $targetCompany->id);
                    }
                }),
                function (string $attribute, mixed $value, \Closure $fail): void {
                    $reviewer = User::withoutGlobalScopes()->find($value);
                    if ($reviewer && $reviewer->isSuperAdminAccount()) {
                        $fail('Super Admin cannot be assigned as a department recruitment representative.');
                    }
                },
            ],
            'candidate_name' => ['required', 'string', 'max:150'],
            'date_of_birth' => ['nullable', 'date', 'before:today'],
            'gender' => ['nullable', 'string', 'max:30'],
            'email' => ['required', 'email', 'max:150'],
            'phone' => ['required', 'string', 'max:30'],
            'address' => ['nullable', 'string', 'max:1000'],
            'position_applied' => ['required', 'string', 'max:150'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'resume' => ['nullable', 'file', 'mimes:pdf,doc,docx', 'max:5120'],
            'status' => ['required', Rule::in(array_keys(RecruitmentCandidate::statusOptions()))],
            'screening_decision' => ['nullable', Rule::in(['shortlisted', 'rejected'])],
            'screening_remarks' => ['nullable', 'string', 'max:2000'],
            'final_decision' => ['nullable', Rule::in(['selected', 'rejected'])],
            'final_remarks' => ['nullable', 'string', 'max:2000'],

            // Department Interview Fields
            'dept_proposed_date' => ['nullable', 'date'],
            'dept_slot_1' => ['nullable', 'string', 'max:60'],
            'dept_slot_2' => ['nullable', 'string', 'max:60'],
            'dept_slot_3' => ['nullable', 'string', 'max:60'],
            'dept_selected_slot' => ['nullable', 'string', 'max:80'],
            'dept_technical_rating' => ['nullable', 'integer', 'between:1,5'],
            'dept_communication_rating' => ['nullable', 'integer', 'between:1,5'],
            'dept_problem_solving_rating' => ['nullable', 'integer', 'between:1,5'],
            'dept_culture_fit_rating' => ['nullable', 'integer', 'between:1,5'],
            'dept_overall_rating' => ['nullable', 'integer', 'between:1,5'],
            'dept_strengths' => ['nullable', 'string', 'max:2000'],
            'dept_concerns' => ['nullable', 'string', 'max:2000'],
            'dept_feedback_summary' => ['nullable', 'string', 'max:3000'],

            // Admin Interview Fields
            'admin_proposed_date' => ['nullable', 'date'],
            'admin_slot_1' => ['nullable', 'string', 'max:60'],
            'admin_slot_2' => ['nullable', 'string', 'max:60'],
            'admin_slot_3' => ['nullable', 'string', 'max:60'],
            'admin_selected_slot' => ['nullable', 'string', 'max:80'],
            'admin_technical_rating' => ['nullable', 'integer', 'between:1,5'],
            'admin_communication_rating' => ['nullable', 'integer', 'between:1,5'],
            'admin_problem_solving_rating' => ['nullable', 'integer', 'between:1,5'],
            'admin_culture_fit_rating' => ['nullable', 'integer', 'between:1,5'],
            'admin_overall_rating' => ['nullable', 'integer', 'between:1,5'],
            'admin_strengths' => ['nullable', 'string', 'max:2000'],
            'admin_concerns' => ['nullable', 'string', 'max:2000'],
            'admin_feedback_summary' => ['nullable', 'string', 'max:3000'],
        ]);

        $newResumeData = [];
        if ($request->hasFile('resume')) {
            $resumeFile = $request->file('resume');
            $ext = strtolower($resumeFile->getClientOriginalExtension() ?: 'pdf');
            $safeFilename = 'resume_'.time().'_'.Str::random(10).'.'.$ext;
            $storedPath = $resumeFile->storeAs("recruitment_resumes/{$targetCompany->id}", $safeFilename, 'local');

            $newResumeData = [
                'resume_path' => $storedPath,
                'resume_original_name' => $resumeFile->getClientOriginalName(),
                'resume_mime_type' => $resumeFile->getClientMimeType() ?: 'application/pdf',
                'resume_size_bytes' => (int) ($resumeFile->getSize() ?: 0),
            ];
        }

        $department = Department::where('company_id', $targetCompany->id)->findOrFail($validated['department_id']);
        $reviewerId = $request->filled('department_reviewer_id')
            ? (int) $validated['department_reviewer_id']
            : ($recruitmentCandidate->department_reviewer_id
                ?: ($department->recruitment_representative_id ? (int) $department->recruitment_representative_id : null));

        DB::transaction(function () use ($request, $recruitmentCandidate, $targetCompany, $department, $reviewerId, $validated, $newResumeData, $currentUser): void {
            $originalCompanyId = (int) $recruitmentCandidate->company_id;
            $targetCompanyId = (int) $targetCompany->id;

            $updatePayload = [
                'department_id' => $department->id,
                'department_reviewer_id' => $reviewerId,
                'candidate_name' => trim($validated['candidate_name']),
                'date_of_birth' => $request->filled('date_of_birth')
                    ? $validated['date_of_birth']
                    : $recruitmentCandidate->date_of_birth?->format('Y-m-d'),
                'gender' => $request->filled('gender')
                    ? trim((string) $validated['gender'])
                    : $recruitmentCandidate->gender,
                'email' => trim($validated['email']),
                'phone' => trim($validated['phone']),
                'address' => $request->filled('address')
                    ? trim((string) $validated['address'])
                    : $recruitmentCandidate->address,
                'position_applied' => trim($validated['position_applied']),
                'notes' => $request->filled('notes')
                    ? trim((string) $validated['notes'])
                    : $recruitmentCandidate->notes,
                'status' => $validated['status'],
                'screening_decision' => $request->filled('screening_decision')
                    ? $validated['screening_decision']
                    : $recruitmentCandidate->screening_decision,
                'screening_remarks' => $request->filled('screening_remarks')
                    ? trim((string) $validated['screening_remarks'])
                    : $recruitmentCandidate->screening_remarks,
                'final_decision' => $request->filled('final_decision')
                    ? $validated['final_decision']
                    : $recruitmentCandidate->final_decision,
                'final_remarks' => $request->filled('final_remarks')
                    ? trim((string) $validated['final_remarks'])
                    : $recruitmentCandidate->final_remarks,
                'updated_by' => $currentUser->id,
                ...$newResumeData,
            ];

            $recruitmentCandidate->update($updatePayload);

            // Synchronize company reassignment strictly within the same tenant if authorized under All Companies/Super Admin.
            if ($targetCompanyId !== $originalCompanyId) {
                DB::table('recruitment_candidates')
                    ->where('id', $recruitmentCandidate->id)
                    ->update([
                        'company_id' => $targetCompanyId,
                        'tenant_id' => $targetCompany->tenant_id,
                    ]);
                DB::table('recruitment_interviews')
                    ->where('recruitment_candidate_id', $recruitmentCandidate->id)
                    ->update([
                        'company_id' => $targetCompanyId,
                        'tenant_id' => $targetCompany->tenant_id,
                    ]);
                DB::table('recruitment_activity_logs')
                    ->where('recruitment_candidate_id', $recruitmentCandidate->id)
                    ->update([
                        'company_id' => $targetCompanyId,
                        'tenant_id' => $targetCompany->tenant_id,
                    ]);
                $recruitmentCandidate->refresh();
            }

            $this->upsertInterviewFromEdit($request, $recruitmentCandidate, RecruitmentInterview::ROUND_DEPARTMENT, 'dept_', $validated, $currentUser);
            $this->upsertInterviewFromEdit($request, $recruitmentCandidate, RecruitmentInterview::ROUND_ADMIN, 'admin_', $validated, $currentUser);

            RecruitmentActivityLog::create([
                'company_id' => $recruitmentCandidate->company_id,
                'recruitment_candidate_id' => $recruitmentCandidate->id,
                'actor_id' => $currentUser->id,
                'stage' => $recruitmentCandidate->status,
                'action' => 'Candidate Record Updated',
                'remarks' => "Updated by {$currentUser->name} (Status: {$recruitmentCandidate->status_label}).",
                'metadata' => [
                    'updated_by' => $currentUser->id,
                    'resume_replaced' => $newResumeData !== [],
                ],
            ]);
        });

        return redirect()->route('recruitment.show', $recruitmentCandidate)
            ->with('success', "Candidate {$recruitmentCandidate->candidate_name} ({$recruitmentCandidate->candidate_code}) updated successfully.");
    }

    /**
     * Soft-delete an eligible recruitment candidate while preserving history and enforcing stage/onboarding locks.
     */
    public function destroy(Request $request, RecruitmentCandidate $recruitmentCandidate): RedirectResponse|JsonResponse
    {
        $currentUser = Auth::user();

        if (! $currentUser->isSuperAdmin() && ! $currentUser->can('recruitment.candidate.delete')) {
            abort(403, 'You do not have permission to delete recruitment candidates.');
        }

        if (! $this->canAccessCandidateContext($currentUser, $recruitmentCandidate)) {
            abort(403, 'You are not authorized to delete candidates outside your tenant or active company.');
        }

        $restriction = $recruitmentCandidate->deletionRestrictionReason();
        if ($restriction !== null) {
            if ($request->wantsJson() || $request->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => $restriction,
                ], 422);
            }

            return redirect()->back()->with('error', $restriction);
        }

        $candidateName = $recruitmentCandidate->candidate_name;
        $candidateCode = $recruitmentCandidate->candidate_code;

        DB::transaction(function () use ($recruitmentCandidate, $currentUser, $candidateName, $candidateCode): void {
            $recruitmentCandidate->update([
                'deleted_by' => $currentUser->id,
                'updated_by' => $currentUser->id,
            ]);

            RecruitmentActivityLog::create([
                'company_id' => $recruitmentCandidate->company_id,
                'recruitment_candidate_id' => $recruitmentCandidate->id,
                'actor_id' => $currentUser->id,
                'stage' => $recruitmentCandidate->status,
                'action' => 'Candidate Record Archived (Soft Deleted)',
                'remarks' => "Candidate {$candidateName} ({$candidateCode}) deleted by {$currentUser->name}. Historical interview records and files preserved.",
                'metadata' => [
                    'deleted_by' => $currentUser->id,
                ],
            ]);

            $recruitmentCandidate->delete();
        });

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => "Candidate {$candidateName} ({$candidateCode}) deleted successfully.",
            ]);
        }

        return redirect()->route('recruitment.index')
            ->with('success', "Candidate {$candidateName} ({$candidateCode}) removed from active recruitment pipeline.");
    }

    /**
     * Restore a soft-deleted recruitment candidate for authorized administrators.
     */
    public function restore(int $id): RedirectResponse
    {
        $candidate = RecruitmentCandidate::onlyTrashed()->findOrFail($id);
        $this->authorize('restore', $candidate);

        $currentUser = Auth::user();

        DB::transaction(function () use ($candidate, $currentUser): void {
            $candidate->restore();
            $candidate->update([
                'deleted_by' => null,
                'updated_by' => $currentUser->id,
            ]);

            RecruitmentActivityLog::create([
                'company_id' => $candidate->company_id,
                'recruitment_candidate_id' => $candidate->id,
                'actor_id' => $currentUser->id,
                'stage' => $candidate->status,
                'action' => 'Candidate Record Restored',
                'remarks' => "Candidate {$candidate->candidate_name} ({$candidate->candidate_code}) restored from archive by {$currentUser->name}.",
            ]);
        });

        return redirect()->route('recruitment.index')
            ->with('success', "Candidate {$candidate->candidate_name} ({$candidate->candidate_code}) restored to active recruitment pipeline.");
    }

    /**
     * Securely download or view the uploaded candidate resume.
     */
    public function downloadResume(RecruitmentCandidate $recruitmentCandidate): BinaryFileResponse
    {
        $this->authorize('view', $recruitmentCandidate);

        $path = $recruitmentCandidate->resume_path;
        if (! $path) {
            abort(404, 'Candidate resume not found.');
        }

        if (Storage::disk('local')->exists($path)) {
            $fullPath = Storage::disk('local')->path($path);
        } elseif (file_exists(storage_path('app/'.$path))) {
            $fullPath = storage_path('app/'.$path);
        } else {
            abort(404, 'Candidate resume file could not be located.');
        }

        return response()->file($fullPath, [
            'Content-Type' => $recruitmentCandidate->resume_mime_type ?: 'application/pdf',
            'Content-Disposition' => 'inline; filename="'.$recruitmentCandidate->resume_original_name.'"',
            'Cache-Control' => 'private, no-cache, must-revalidate',
        ]);
    }

    /**
     * Step 2: Department-Level Resume Screening (Shortlisted with Date & 2-3 Slots OR Rejected).
     */
    public function screen(Request $request, RecruitmentCandidate $recruitmentCandidate): RedirectResponse
    {
        $this->authorize('screen', $recruitmentCandidate);

        if ($recruitmentCandidate->status !== RecruitmentCandidate::STATUS_UPLOADED) {
            return redirect()->back()->with('error', 'Resume screening has already been completed for this candidate.');
        }

        $rules = [
            'decision' => ['required', Rule::in(['shortlisted', 'rejected'])],
            'screening_remarks' => ['nullable', 'string', 'max:2000'],
        ];

        if ($request->input('decision') === 'shortlisted') {
            $rules['proposed_date'] = ['required', 'date', 'after_or_equal:today'];
            $rules['slot_1'] = ['required', 'string', 'max:60'];
            $rules['slot_2'] = ['required', 'string', 'max:60'];
            $rules['slot_3'] = ['nullable', 'string', 'max:60'];
        } else {
            $rules['screening_remarks'] = ['required', 'string', 'max:2000'];
        }

        $validated = $request->validate($rules, [
            'proposed_date.required' => 'Please select a proposed interview date when shortlisting.',
            'slot_1.required' => 'Please provide at least 2 available interview time slots.',
            'slot_2.required' => 'Please provide at least 2 available interview time slots.',
            'screening_remarks.required' => 'Please provide remarks explaining why the resume was rejected.',
        ]);

        $currentUser = Auth::user();
        $decision = $validated['decision'];
        $interview = null;

        DB::transaction(function () use ($recruitmentCandidate, $validated, $decision, $currentUser, &$interview): void {
            if ($decision === 'rejected') {
                $recruitmentCandidate->update([
                    'status' => RecruitmentCandidate::STATUS_REJECTED_SCREENING,
                    'screening_decision' => 'rejected',
                    'screening_remarks' => trim((string) $validated['screening_remarks']),
                    'screened_by' => $currentUser->id,
                    'screened_at' => Carbon::now(),
                ]);

                return;
            }

            $slots = $this->normalizeTimeSlots([
                $validated['slot_1'] ?? null,
                $validated['slot_2'] ?? null,
                $validated['slot_3'] ?? null,
            ]);

            $recruitmentCandidate->update([
                'status' => RecruitmentCandidate::STATUS_SHORTLISTED_DEPT,
                'screening_decision' => 'shortlisted',
                'screening_remarks' => ! empty($validated['screening_remarks']) ? trim((string) $validated['screening_remarks']) : null,
                'screened_by' => $currentUser->id,
                'screened_at' => Carbon::now(),
                'department_reviewer_id' => $recruitmentCandidate->department_reviewer_id ?: $currentUser->id,
            ]);

            $interview = RecruitmentInterview::create([
                'company_id' => $recruitmentCandidate->company_id,
                'recruitment_candidate_id' => $recruitmentCandidate->id,
                'round_type' => RecruitmentInterview::ROUND_DEPARTMENT,
                'interviewer_id' => $currentUser->id,
                'proposed_date' => $validated['proposed_date'],
                'time_slots' => $slots,
                'decision' => 'pending',
            ]);
        });

        $mailResult = $this->notificationService->notifyDepartmentScreeningDecision(
            $recruitmentCandidate->fresh(),
            $decision,
            $interview,
            $currentUser
        );

        $flash = $decision === 'shortlisted'
            ? "Candidate {$recruitmentCandidate->candidate_name} shortlisted! Proposed interview date & slots shared with HR."
            : "Candidate {$recruitmentCandidate->candidate_name} rejected at screening. HR notification processed and the workflow is closed.";

        $redirect = redirect()->route('recruitment.show', $recruitmentCandidate)->with('success', $flash);

        return ! empty($mailResult['warning']) ? $redirect->with('warning', $mailResult['warning']) : $redirect;
    }

    /**
     * Step 3: Department Interview & Feedback (1-5 Ratings + Forward to Admin Round Yes/No).
     */
    public function submitDepartmentInterviewFeedback(Request $request, RecruitmentCandidate $recruitmentCandidate): RedirectResponse
    {
        $this->authorize('screen', $recruitmentCandidate);

        if ($recruitmentCandidate->status !== RecruitmentCandidate::STATUS_SHORTLISTED_DEPT) {
            return redirect()->back()->with('error', 'Department interview feedback can only be submitted for shortlisted candidates.');
        }

        $validated = $request->validate([
            'selected_slot' => ['nullable', 'string', 'max:80'],
            'technical_rating' => ['required', 'integer', 'between:1,5'],
            'communication_rating' => ['required', 'integer', 'between:1,5'],
            'problem_solving_rating' => ['required', 'integer', 'between:1,5'],
            'culture_fit_rating' => ['required', 'integer', 'between:1,5'],
            'overall_rating' => ['required', 'integer', 'between:1,5'],
            'strengths' => ['nullable', 'string', 'max:2000'],
            'concerns' => ['nullable', 'string', 'max:2000'],
            'feedback_summary' => ['required', 'string', 'max:3000'],
            'forward_to_admin' => ['required', Rule::in(['yes', 'no'])],
        ]);

        $currentUser = Auth::user();
        $forwardToAdmin = $validated['forward_to_admin'] === 'yes';

        $interview = DB::transaction(function () use ($recruitmentCandidate, $validated, $currentUser, $forwardToAdmin): RecruitmentInterview {
            $deptInterview = $recruitmentCandidate->departmentInterview();

            $payload = [
                'interviewer_id' => $currentUser->id,
                'selected_slot' => ! empty($validated['selected_slot']) ? trim($validated['selected_slot']) : ($deptInterview?->time_slots[0] ?? null),
                'technical_rating' => (int) $validated['technical_rating'],
                'communication_rating' => (int) $validated['communication_rating'],
                'problem_solving_rating' => (int) $validated['problem_solving_rating'],
                'culture_fit_rating' => (int) $validated['culture_fit_rating'],
                'overall_rating' => (int) $validated['overall_rating'],
                'strengths' => $validated['strengths'] ?? null,
                'concerns' => $validated['concerns'] ?? null,
                'feedback_summary' => trim($validated['feedback_summary']),
                'decision' => $forwardToAdmin ? 'forward_to_admin' : 'rejected',
                'submitted_at' => Carbon::now(),
            ];

            if ($deptInterview) {
                $deptInterview->update($payload);
            } else {
                $deptInterview = RecruitmentInterview::create(array_merge($payload, [
                    'company_id' => $recruitmentCandidate->company_id,
                    'recruitment_candidate_id' => $recruitmentCandidate->id,
                    'round_type' => RecruitmentInterview::ROUND_DEPARTMENT,
                    'proposed_date' => Carbon::today()->toDateString(),
                ]));
            }

            $recruitmentCandidate->update([
                'status' => $forwardToAdmin
                    ? RecruitmentCandidate::STATUS_FORWARDED_ADMIN
                    : RecruitmentCandidate::STATUS_REJECTED_DEPT,
            ]);

            return $deptInterview->fresh();
        });

        $mailResult = $this->notificationService->notifyDepartmentInterviewCompleted(
            $recruitmentCandidate->fresh(),
            $interview,
            $forwardToAdmin,
            $currentUser
        );

        $flash = $forwardToAdmin
            ? "Department interview feedback saved. {$recruitmentCandidate->candidate_name} has been forwarded to the Admin Interview Round."
            : "Department interview feedback saved. {$recruitmentCandidate->candidate_name} was not forwarded to Admin, and HR notification was processed.";

        $redirect = redirect()->route('recruitment.show', $recruitmentCandidate)->with('success', $flash);

        return ! empty($mailResult['warning']) ? $redirect->with('warning', $mailResult['warning']) : $redirect;
    }

    /**
     * Step 4A: Admin Schedules Admin Interview Round Date & 2-3 Available Time Slots.
     */
    public function scheduleAdminInterview(Request $request, RecruitmentCandidate $recruitmentCandidate): RedirectResponse
    {
        $this->authorize('adminReview', $recruitmentCandidate);

        if (! in_array($recruitmentCandidate->status, [
            RecruitmentCandidate::STATUS_FORWARDED_ADMIN,
            RecruitmentCandidate::STATUS_ADMIN_SCHEDULED,
        ], true)) {
            return redirect()->back()->with('error', 'Admin interview scheduling is only available for candidates forwarded to the Admin Round.');
        }

        $validated = $request->validate([
            'proposed_date' => ['required', 'date', 'after_or_equal:today'],
            'slot_1' => ['required', 'string', 'max:60'],
            'slot_2' => ['required', 'string', 'max:60'],
            'slot_3' => ['nullable', 'string', 'max:60'],
        ], [
            'slot_1.required' => 'Please provide at least 2 available interview time slots.',
            'slot_2.required' => 'Please provide at least 2 available interview time slots.',
        ]);

        $currentUser = Auth::user();
        $slots = $this->normalizeTimeSlots([
            $validated['slot_1'],
            $validated['slot_2'],
            $validated['slot_3'] ?? null,
        ]);

        $interview = DB::transaction(function () use ($recruitmentCandidate, $validated, $slots, $currentUser): RecruitmentInterview {
            $adminInterview = $recruitmentCandidate->adminInterview();
            $attrs = [
                'interviewer_id' => $currentUser->id,
                'proposed_date' => $validated['proposed_date'],
                'time_slots' => $slots,
                'decision' => 'pending',
            ];

            if ($adminInterview) {
                $adminInterview->update($attrs);
            } else {
                $adminInterview = RecruitmentInterview::create(array_merge($attrs, [
                    'company_id' => $recruitmentCandidate->company_id,
                    'recruitment_candidate_id' => $recruitmentCandidate->id,
                    'round_type' => RecruitmentInterview::ROUND_ADMIN,
                ]));
            }

            $recruitmentCandidate->update([
                'status' => RecruitmentCandidate::STATUS_ADMIN_SCHEDULED,
                'admin_reviewer_id' => $currentUser->id,
            ]);

            return $adminInterview->fresh();
        });

        $mailResult = $this->notificationService->notifyAdminInterviewScheduled(
            $recruitmentCandidate->fresh(),
            $interview,
            $currentUser
        );

        $redirect = redirect()->route('recruitment.show', $recruitmentCandidate)
            ->with('success', 'Admin interview date and time slots scheduled.');

        return ! empty($mailResult['warning']) ? $redirect->with('warning', $mailResult['warning']) : $redirect;
    }

    /**
     * Step 4B & Step 5: Admin Interview Feedback (1-5 Ratings) & Final Decision (Selected / Rejected).
     */
    public function submitAdminDecision(Request $request, RecruitmentCandidate $recruitmentCandidate): RedirectResponse
    {
        $this->authorize('adminReview', $recruitmentCandidate);

        if (! in_array($recruitmentCandidate->status, [
            RecruitmentCandidate::STATUS_FORWARDED_ADMIN,
            RecruitmentCandidate::STATUS_ADMIN_SCHEDULED,
        ], true)) {
            return redirect()->back()->with('error', 'Final Admin decision can only be recorded for candidates in the Admin Round.');
        }

        $rules = [
            'selected_slot' => ['nullable', 'string', 'max:80'],
            'technical_rating' => ['required', 'integer', 'between:1,5'],
            'communication_rating' => ['required', 'integer', 'between:1,5'],
            'problem_solving_rating' => ['required', 'integer', 'between:1,5'],
            'culture_fit_rating' => ['required', 'integer', 'between:1,5'],
            'overall_rating' => ['required', 'integer', 'between:1,5'],
            'strengths' => ['nullable', 'string', 'max:2000'],
            'concerns' => ['nullable', 'string', 'max:2000'],
            'feedback_summary' => ['required', 'string', 'max:3000'],
            'final_decision' => ['required', Rule::in(['selected', 'rejected'])],
            'final_remarks' => ['nullable', 'string', 'max:2000'],
        ];

        $existingAdminInterview = $recruitmentCandidate->adminInterview();
        if (! $existingAdminInterview) {
            $rules['proposed_date'] = ['nullable', 'date'];
            $rules['slot_1'] = ['nullable', 'string', 'max:60'];
            $rules['slot_2'] = ['nullable', 'string', 'max:60'];
            $rules['slot_3'] = ['nullable', 'string', 'max:60'];
        }

        $validated = $request->validate($rules);
        $currentUser = Auth::user();
        $decision = $validated['final_decision'];

        $interview = DB::transaction(function () use ($recruitmentCandidate, $existingAdminInterview, $validated, $decision, $currentUser): RecruitmentInterview {
            $slots = $this->normalizeTimeSlots([
                $validated['slot_1'] ?? null,
                $validated['slot_2'] ?? null,
                $validated['slot_3'] ?? null,
            ]);

            $payload = [
                'interviewer_id' => $currentUser->id,
                'selected_slot' => ! empty($validated['selected_slot'])
                    ? trim($validated['selected_slot'])
                    : ($existingAdminInterview?->time_slots[0] ?? ($slots[0] ?? null)),
                'technical_rating' => (int) $validated['technical_rating'],
                'communication_rating' => (int) $validated['communication_rating'],
                'problem_solving_rating' => (int) $validated['problem_solving_rating'],
                'culture_fit_rating' => (int) $validated['culture_fit_rating'],
                'overall_rating' => (int) $validated['overall_rating'],
                'strengths' => $validated['strengths'] ?? null,
                'concerns' => $validated['concerns'] ?? null,
                'feedback_summary' => trim($validated['feedback_summary']),
                'decision' => $decision,
                'submitted_at' => Carbon::now(),
            ];

            if ($existingAdminInterview) {
                $existingAdminInterview->update($payload);
                $adminInterview = $existingAdminInterview->fresh();
            } else {
                $adminInterview = RecruitmentInterview::create(array_merge($payload, [
                    'company_id' => $recruitmentCandidate->company_id,
                    'recruitment_candidate_id' => $recruitmentCandidate->id,
                    'round_type' => RecruitmentInterview::ROUND_ADMIN,
                    'proposed_date' => $validated['proposed_date'] ?? Carbon::today()->toDateString(),
                    'time_slots' => $slots,
                ]));
            }

            $recruitmentCandidate->update([
                'status' => $decision === 'selected'
                    ? RecruitmentCandidate::STATUS_SELECTED
                    : RecruitmentCandidate::STATUS_REJECTED_FINAL,
                'admin_reviewer_id' => $currentUser->id,
                'final_decision' => $decision,
                'final_remarks' => ! empty($validated['final_remarks']) ? trim((string) $validated['final_remarks']) : null,
                'final_decided_by' => $currentUser->id,
                'final_decided_at' => Carbon::now(),
            ]);

            return $adminInterview;
        });

        $mailResult = $this->notificationService->notifyAdminFinalDecision(
            $recruitmentCandidate->fresh(),
            $interview,
            $decision,
            $currentUser
        );

        $flash = $decision === 'selected'
            ? "Candidate {$recruitmentCandidate->candidate_name} marked as Selected! HR can now proceed with Employee Onboarding."
            : "Candidate {$recruitmentCandidate->candidate_name} rejected in final Admin round. HR notification processed and the workflow is closed.";

        $redirect = redirect()->route('recruitment.show', $recruitmentCandidate)->with('success', $flash);

        return ! empty($mailResult['warning']) ? $redirect->with('warning', $mailResult['warning']) : $redirect;
    }

    /**
     * Step 6: Initiate Existing Employee Onboarding Module ONLY for Admin-Selected Candidates.
     */
    public function proceedToOnboarding(RecruitmentCandidate $recruitmentCandidate): RedirectResponse
    {
        if (! $recruitmentCandidate->isEligibleForOnboarding()) {
            abort(403, 'Only candidates marked as Selected by Admin (and not yet onboarded) can proceed to Onboarding.');
        }

        $this->authorize('proceedToOnboarding', $recruitmentCandidate);

        $currentUser = Auth::user();

        $onboardingCandidate = DB::transaction(function () use ($recruitmentCandidate, $currentUser): Candidate {
            $nameParts = explode(' ', trim($recruitmentCandidate->candidate_name), 2);
            $firstName = $nameParts[0];
            $lastName = $nameParts[1] ?? '';

            $matchedRole = Role::query()
                ->whereRaw('LOWER(name) = ?', [strtolower(trim($recruitmentCandidate->position_applied))])
                ->first();
            $matchedDesig = Designation::query()
                ->where('company_id', $recruitmentCandidate->company_id)
                ->whereRaw('LOWER(title) = ?', [strtolower(trim($recruitmentCandidate->position_applied))])
                ->first();

            $candidate = Candidate::create([
                'company_id' => $recruitmentCandidate->company_id,
                'department_id' => $recruitmentCandidate->department_id,
                'role_id' => $matchedRole?->id,
                'designation_id' => $matchedDesig?->id,
                'first_name' => $firstName,
                'last_name' => $lastName,
                'email' => $recruitmentCandidate->email,
                'mobile' => $recruitmentCandidate->phone,
                'designation' => $recruitmentCandidate->position_applied,
                'recruiter_id' => $currentUser->id,
                'onboarding_status' => 'link_generated',
                'current_stage' => 'link_generated',
                'invitation_sent_at' => Carbon::now(),
                'internal_notes' => "Promoted from Recruitment ({$recruitmentCandidate->candidate_code}).",
            ]);

            if ($recruitmentCandidate->resume_path) {
                $ext = pathinfo($recruitmentCandidate->resume_path, PATHINFO_EXTENSION) ?: 'pdf';
                $destPath = "onboarding_documents/{$candidate->id}/resume_".time().".{$ext}";
                if (Storage::disk('local')->exists($recruitmentCandidate->resume_path)) {
                    Storage::disk('local')->copy($recruitmentCandidate->resume_path, $destPath);
                    $candidate->update(['resume_path' => $destPath]);
                }
            }

            OnboardingRecord::create([
                'company_id' => $candidate->company_id,
                'candidate_id' => $candidate->id,
                'completion_percentage' => 15,
            ]);

            $rawToken = Str::random(40);
            OnboardingToken::create([
                'company_id' => $candidate->company_id,
                'candidate_id' => $candidate->id,
                'token' => $rawToken,
                'token_hash' => hash('sha256', $rawToken),
                'expires_at' => Carbon::now()->addDays(7),
                'is_revoked' => false,
            ]);

            CandidateStatusHistory::create([
                'company_id' => $candidate->company_id,
                'candidate_id' => $candidate->id,
                'from_stage' => 'selected',
                'to_stage' => 'link_generated',
                'changed_by' => $currentUser->id,
                'remarks' => "Promoted from Pre-Onboarding Recruitment ({$recruitmentCandidate->candidate_code}) after Admin selection.",
            ]);

            $recruitmentCandidate->update([
                'onboarding_candidate_id' => $candidate->id,
                'onboarding_initiated_at' => Carbon::now(),
            ]);

            return $candidate;
        });

        $this->notificationService->logOnboardingInitiated($recruitmentCandidate->fresh(), $currentUser);

        return redirect()->route('onboarding.show', $onboardingCandidate)
            ->with('success', "Onboarding initiated for Selected candidate {$recruitmentCandidate->candidate_name}! Onboarding magic link is ready below.");
    }

    /**
     * @param  array<int, string|null>  $rawSlots
     * @return list<string>
     */
    private function normalizeTimeSlots(array $rawSlots): array
    {
        $slots = [];
        foreach ($rawSlots as $slot) {
            $trimmed = trim((string) $slot);
            if ($trimmed !== '') {
                $slots[] = $trimmed;
            }
        }

        return array_values(array_unique($slots));
    }

    private function resolveUserDepartmentId(User $user): ?int
    {
        if ($user->department_id) {
            return (int) $user->department_id;
        }

        $employee = $user->resolvedEmployee();

        return $employee?->department_id ? (int) $employee->department_id : null;
    }

    private function canAccessCandidateContext(User $user, RecruitmentCandidate $candidate): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }

        $actorTenantId = (int) ($user->tenant_id ?: $user->company?->tenant_id);
        $candidateTenantId = (int) ($candidate->tenant_id ?: $candidate->company?->tenant_id);

        if ($actorTenantId <= 0 || $candidateTenantId <= 0 || $actorTenantId !== $candidateTenantId) {
            return false;
        }

        return $user->canAccessCompanyInContext((int) $candidate->company_id);
    }

    /**
     * Update or create interview round details cleanly during candidate editing without losing historical links.
     *
     * @param  array<string, mixed>  $validated
     */
    private function upsertInterviewFromEdit(
        Request $request,
        RecruitmentCandidate $candidate,
        string $roundType,
        string $prefix,
        array $validated,
        User $actor
    ): void {
        $slots = $this->normalizeTimeSlots([
            $validated[$prefix.'slot_1'] ?? null,
            $validated[$prefix.'slot_2'] ?? null,
            $validated[$prefix.'slot_3'] ?? null,
        ]);

        $hasData = $request->filled($prefix.'proposed_date')
            || $slots !== []
            || $request->filled($prefix.'selected_slot')
            || $request->filled($prefix.'technical_rating')
            || $request->filled($prefix.'communication_rating')
            || $request->filled($prefix.'problem_solving_rating')
            || $request->filled($prefix.'culture_fit_rating')
            || $request->filled($prefix.'overall_rating')
            || $request->filled($prefix.'strengths')
            || $request->filled($prefix.'concerns')
            || $request->filled($prefix.'feedback_summary');

        $existing = RecruitmentInterview::withoutGlobalScopes()
            ->where('recruitment_candidate_id', $candidate->id)
            ->where('round_type', $roundType)
            ->latest('id')
            ->first();

        if (! $existing && ! $hasData) {
            return;
        }

        $payload = [
            'proposed_date' => $request->filled($prefix.'proposed_date')
                ? $validated[$prefix.'proposed_date']
                : $existing?->proposed_date?->format('Y-m-d'),
            'time_slots' => $slots !== [] ? $slots : ($existing?->time_slots ?? []),
            'selected_slot' => $request->filled($prefix.'selected_slot')
                ? trim((string) $validated[$prefix.'selected_slot'])
                : $existing?->selected_slot,
            'technical_rating' => $request->filled($prefix.'technical_rating')
                ? (int) $validated[$prefix.'technical_rating']
                : $existing?->technical_rating,
            'communication_rating' => $request->filled($prefix.'communication_rating')
                ? (int) $validated[$prefix.'communication_rating']
                : $existing?->communication_rating,
            'problem_solving_rating' => $request->filled($prefix.'problem_solving_rating')
                ? (int) $validated[$prefix.'problem_solving_rating']
                : $existing?->problem_solving_rating,
            'culture_fit_rating' => $request->filled($prefix.'culture_fit_rating')
                ? (int) $validated[$prefix.'culture_fit_rating']
                : $existing?->culture_fit_rating,
            'overall_rating' => $request->filled($prefix.'overall_rating')
                ? (int) $validated[$prefix.'overall_rating']
                : $existing?->overall_rating,
            'strengths' => $request->filled($prefix.'strengths')
                ? trim((string) $validated[$prefix.'strengths'])
                : $existing?->strengths,
            'concerns' => $request->filled($prefix.'concerns')
                ? trim((string) $validated[$prefix.'concerns'])
                : $existing?->concerns,
            'feedback_summary' => $request->filled($prefix.'feedback_summary')
                ? trim((string) $validated[$prefix.'feedback_summary'])
                : $existing?->feedback_summary,
        ];

        if (! empty($payload['feedback_summary']) && ! $existing?->submitted_at) {
            $payload['submitted_at'] = Carbon::now();
        }

        if ($existing) {
            $existing->update($payload);
        } else {
            RecruitmentInterview::withoutGlobalScopes()->create(array_merge($payload, [
                'tenant_id' => $candidate->tenant_id,
                'company_id' => $candidate->company_id,
                'recruitment_candidate_id' => $candidate->id,
                'round_type' => $roundType,
                'interviewer_id' => $actor->id,
                'decision' => 'pending',
            ]));
        }
    }
}
