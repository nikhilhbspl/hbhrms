<?php

namespace App\Http\Controllers;

use App\Models\Candidate;
use App\Models\CandidateStatusHistory;
use App\Models\Company;
use App\Models\Department;
use App\Models\Designation;
use App\Models\Employee;
use App\Models\OnboardingDocument;
use App\Models\OnboardingRecord;
use App\Models\OnboardingToken;
use App\Models\Role;
use App\Models\Scopes\CompanyScope;
use App\Models\User;
use App\Support\CompanyContext;
use App\Support\PermissionCatalog;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /**
     * Display the HighbrowHR Dashboard.
     */
    public function index(Request $request): View
    {
        $user = auth()->user();
        $isSuperAdmin = $user->isSuperAdmin();
        $context = app(CompanyContext::class);
        $requestedCompanyId = is_numeric($request->query('company_id')) ? (int) $request->query('company_id') : null;

        if ($isSuperAdmin) {
            $allCompanies = Company::where('is_active', true)->orderBy('id')->get();
            $effectiveCompanyIds = $requestedCompanyId ? [$requestedCompanyId] : $allCompanies->pluck('id')->all();
            $company = $allCompanies->firstWhere('id', $requestedCompanyId ?? $user->company_id)
                ?? $allCompanies->firstWhere('is_default', true)
                ?? $allCompanies->firstOrFail();
        } else {
            $accessibleIds = $context->accessibleCompanyIds();
            $effectiveCompanyIds = $context->filterCompanyIds($requestedCompanyId);
            $allCompanies = Company::whereIn('id', $accessibleIds)
                ->where('is_active', true)
                ->orderByDesc('is_default')
                ->orderBy('id')
                ->get();
            $company = $allCompanies->firstWhere('id', $context->companyId() ?? $requestedCompanyId)
                ?? $allCompanies->firstWhere('is_default', true)
                ?? $allCompanies->firstOrFail();
        }

        $search = $request->query('search');
        $stageFilter = $request->query('stage');
        $deptFilter = $request->query('department');
        $viewMode = $request->query('view', 'pipeline'); // 'pipeline', 'kanban', 'documents', 'candidate_packet'

        // 6 Core Onboarding Statistics (Requirement 2 for HR Manager Dashboard)
        $onboardingQuery = $isSuperAdmin
            ? Candidate::withoutGlobalScope(CompanyScope::class)
            : Candidate::query();
        if (! empty($effectiveCompanyIds)) {
            $onboardingQuery->whereIn('company_id', $effectiveCompanyIds);
        }
        $onboardingQuery->with(['company', 'latestToken', 'documents']);
        $allOnboardingCandidates = $onboardingQuery->latest('id')->get();

        $onboardingStats = [
            'total_candidates' => $allOnboardingCandidates->count(),
            'invitations_sent' => $allOnboardingCandidates->filter(function ($c) {
                return $c->invitation_sent_at !== null || in_array($c->onboarding_status, ['link_sent', 'pending', 'submitted', 'under_review', 'approved', 'rejected'], true);
            })->count(),
            'pending_submissions' => $allOnboardingCandidates->whereIn('onboarding_status', ['link_generated', 'link_sent', 'pending'])->count(),
            'submitted_forms' => $allOnboardingCandidates->where('onboarding_status', 'submitted')->count(),
            'forms_under_review' => $allOnboardingCandidates->where('onboarding_status', 'under_review')->count(),
            'approved_candidates' => $allOnboardingCandidates->where('onboarding_status', 'approved')->count(),
            'rejected_candidates' => $allOnboardingCandidates->where('onboarding_status', 'rejected')->count(),
        ];

        $multiCompanyStats = [];
        foreach ($allCompanies as $comp) {
            $compCandidates = $allOnboardingCandidates->where('company_id', $comp->id);
            $multiCompanyStats[$comp->id] = [
                'company' => $comp,
                'total' => $compCandidates->count(),
                'invitations' => $compCandidates->filter(fn ($c) => $c->invitation_sent_at !== null || in_array($c->onboarding_status, ['link_sent', 'pending', 'submitted', 'under_review', 'approved'], true))->count(),
                'pending' => $compCandidates->whereIn('onboarding_status', ['link_generated', 'link_sent', 'pending'])->count(),
                'submitted' => $compCandidates->where('onboarding_status', 'submitted')->count(),
                'under_review' => $compCandidates->where('onboarding_status', 'under_review')->count(),
                'approved' => $compCandidates->where('onboarding_status', 'approved')->count(),
            ];
        }

        // Recent onboarding submissions
        $recentSubmissions = $allOnboardingCandidates
            ->whereIn('onboarding_status', ['submitted', 'under_review', 'approved'])
            ->take(6);

        // Standard candidates query for pipeline/kanban
        $candidatesQuery = Candidate::with(['department', 'designation', 'onboardingRecord', 'documents', 'offerLetters'])
            ->when(! empty($effectiveCompanyIds), fn ($q) => $q->whereIn('company_id', $effectiveCompanyIds))
            ->latest();

        if ($search) {
            $candidatesQuery->where(function ($q) use ($search): void {
                $q->where('first_name', 'like', "%{$search}%")
                    ->orWhere('last_name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
            });
        }

        if ($stageFilter) {
            $candidatesQuery->where('current_stage', $stageFilter);
        }

        if ($deptFilter) {
            $candidatesQuery->where('department_id', $deptFilter);
        }

        $candidates = $candidatesQuery->get();

        // Statistics
        $totalCandidates = Candidate::count();
        $pendingDocsCount = OnboardingDocument::whereIn('status', ['pending', 'under_review'])->count();
        $joiningThisWeek = Candidate::whereBetween('tentative_joining_date', [Carbon::now()->startOfWeek(), Carbon::now()->endOfWeek()])
            ->orWhereIn('current_stage', ['ready_to_join'])
            ->count();
        $completedOnboarding = Candidate::whereIn('current_stage', ['ready_to_join', 'joined'])->count();
        $hiredCount = Employee::count() + Candidate::where('current_stage', 'joined')->count();

        // Kanban Stage Grouping
        $kanbanColumns = [
            'selected' => [
                'title' => 'New Hire / Selected',
                'color' => 'slate',
                'badge' => 'bg-slate-100 text-slate-700',
                'candidates' => $candidates->where('current_stage', 'selected'),
            ],
            'offer_sent' => [
                'title' => 'Offered / Pending',
                'color' => 'blue',
                'badge' => 'bg-blue-100 text-blue-700',
                'candidates' => $candidates->whereIn('current_stage', ['offer_pending', 'offer_sent', 'offer_accepted']),
            ],
            'documents_under_verification' => [
                'title' => 'Document Verification',
                'color' => 'amber',
                'badge' => 'bg-amber-100 text-amber-700',
                'candidates' => $candidates->whereIn('current_stage', ['documents_pending', 'documents_under_verification', 'onboarding_in_progress']),
            ],
            'ready_to_join' => [
                'title' => 'Ready to Join',
                'color' => 'emerald',
                'badge' => 'bg-emerald-100 text-emerald-700',
                'candidates' => $candidates->where('current_stage', 'ready_to_join'),
            ],
            'joined' => [
                'title' => 'Joined & Converted',
                'color' => 'purple',
                'badge' => 'bg-purple-100 text-purple-700',
                'candidates' => $candidates->where('current_stage', 'joined'),
            ],
        ];

        // All pending documents across all candidates for Document Review view
        $allDocuments = OnboardingDocument::query()
            ->when($isSuperAdmin, fn ($query) => $query->withoutGlobalScopes())
            ->with(['candidate.designation', 'candidate.department'])
            ->latest()
            ->get();

        $departments = Department::all();
        $roles = Role::where('name', '!=', PermissionCatalog::SUPER_ADMIN_ROLE)->orderBy('name')->get();
        $designations = $roles;
        $employees = Employee::with(['department', 'role', 'designation'])->latest()->get();

        // Get an active candidate for the Candidate Self-Service packet preview
        $activeCandidate = $candidates->firstWhere('current_stage', 'documents_under_verification')
            ?? $candidates->firstWhere('current_stage', 'offer_accepted')
            ?? $candidates->first();

        $sampleToken = $activeCandidate ? $activeCandidate->tokens()->latest()->first() : null;

        return view('dashboard', [
            'company' => $company,
            'companies' => $allCompanies,
            'candidates' => $candidates,
            'totalCandidates' => $totalCandidates,
            'pendingDocsCount' => $pendingDocsCount,
            'joiningThisWeek' => $joiningThisWeek,
            'completedOnboarding' => $completedOnboarding,
            'hiredCount' => $hiredCount,
            'kanbanColumns' => $kanbanColumns,
            'allDocuments' => $allDocuments,
            'departments' => $departments,
            'roles' => $roles,
            'designations' => $designations,
            'employees' => $employees,
            'viewMode' => $viewMode,
            'search' => $search,
            'stageFilter' => $stageFilter,
            'deptFilter' => $deptFilter,
            'activeCandidate' => $activeCandidate,
            'sampleToken' => $sampleToken,
            // Onboarding statistics
            'onboardingStats' => $onboardingStats,
            'multiCompanyStats' => $multiCompanyStats,
            'recentSubmissions' => $recentSubmissions,
            'allOnboardingCandidates' => $allOnboardingCandidates,
        ]);
    }

    /**
     * Add a newly selected candidate.
     */
    public function storeCandidate(Request $request): RedirectResponse
    {
        $context = app(CompanyContext::class);
        $allowedCompanyIds = auth()->user()->isSuperAdmin()
            ? Company::where('is_active', true)->pluck('id')->all()
            : ($context->companyId() ? [$context->companyId()] : $context->accessibleCompanyIds());
        $requestedCompanyId = $request->filled('company_id') ? (int) $request->input('company_id') : null;
        $targetCompanyId = ($requestedCompanyId && in_array($requestedCompanyId, $allowedCompanyIds, true))
            ? $requestedCompanyId
            : ($context->companyId() ?? (auth()->user()->company_id ? (int) auth()->user()->company_id : ($allowedCompanyIds[0] ?? null)));

        $validated = $request->validate([
            'first_name' => 'required|string|max:100',
            'last_name' => 'required|string|max:100',
            'email' => 'required|email|max:255',
            'mobile' => 'required|string|max:30',
            'department_id' => ['required', Rule::exists('departments', 'id')->where('company_id', $targetCompanyId)],
            'role_id' => 'nullable|exists:roles,id',
            'designation_id' => ['nullable', Rule::exists('designations', 'id')->where('company_id', $targetCompanyId)],
            'offered_ctc' => 'required|numeric|min:1',
            'tentative_joining_date' => 'required|date',
            'work_location' => 'nullable|string|max:150',
        ]);

        if (empty($validated['role_id']) && empty($validated['designation_id'])) {
            $request->validate(['role_id' => 'required']);
        }

        $company = Company::whereKey($targetCompanyId)->firstOrFail();
        $hrUser = User::where('company_id', $company->id)->where('role', 'hr_manager')->first()
            ?? User::where('company_id', $company->id)->first();

        $roleId = $validated['role_id'] ?? null;
        $designationId = $validated['designation_id'] ?? null;

        if ($roleId && ! $designationId) {
            $roleObj = Role::find($roleId);
            $desigObj = Designation::where('company_id', $company->id)->where('title', $roleObj?->name)->first();
            $designationId = $desigObj?->id;
        } elseif ($designationId && ! $roleId) {
            $desigObj = Designation::find($designationId);
            $roleObj = Role::where('name', $desigObj?->title)->first();
            $roleId = $roleObj?->id;
        }

        DB::transaction(function () use ($validated, $company, $hrUser, $roleId, $designationId): void {
            $candidate = Candidate::create([
                'company_id' => $company->id,
                'first_name' => $validated['first_name'],
                'last_name' => $validated['last_name'],
                'email' => $validated['email'],
                'mobile' => $validated['mobile'],
                'department_id' => $validated['department_id'],
                'role_id' => $roleId,
                'designation_id' => $designationId,
                'recruiter_id' => $hrUser?->id,
                'offered_ctc' => $validated['offered_ctc'],
                'expected_ctc' => $validated['offered_ctc'] * 0.95,
                'tentative_joining_date' => $validated['tentative_joining_date'],
                'work_location' => $validated['work_location'] ?? 'Headquarters',
                'current_stage' => 'selected',
                'ai_match_score' => rand(82, 96),
                'rating' => 5,
            ]);

            // Status history
            CandidateStatusHistory::create([
                'company_id' => $company->id,
                'candidate_id' => $candidate->id,
                'from_stage' => null,
                'to_stage' => 'selected',
                'changed_by' => $hrUser?->id,
                'remarks' => 'Candidate added to pipeline by HR.',
            ]);

            // Onboarding tracking
            OnboardingRecord::create([
                'company_id' => $company->id,
                'candidate_id' => $candidate->id,
                'completion_percentage' => 15,
            ]);

            // Magic Link Token
            $plainToken = Str::random(40);
            OnboardingToken::create([
                'company_id' => $company->id,
                'candidate_id' => $candidate->id,
                'token' => $plainToken,
                'token_hash' => hash('sha256', $plainToken),
                'expires_at' => Carbon::now()->addDays(14),
            ]);

            // Mandatory Document Requirements
            $mandatoryDocs = [
                ['type' => 'pan_card', 'title' => 'PAN Card Copy'],
                ['type' => 'aadhaar_card', 'title' => 'Aadhaar / National ID Proof'],
                ['type' => 'education_certificate', 'title' => 'Degree / Educational Certificates'],
                ['type' => 'bank_cheque', 'title' => 'Cancelled Cheque / Bank Details'],
            ];

            foreach ($mandatoryDocs as $doc) {
                OnboardingDocument::create([
                    'company_id' => $company->id,
                    'candidate_id' => $candidate->id,
                    'document_type' => $doc['type'],
                    'title' => $doc['title'],
                    'is_mandatory' => true,
                    'status' => 'pending',
                ]);
            }
        });

        return redirect()->route('dashboard', ['view' => 'pipeline'])
            ->with('success', 'Candidate '.$validated['first_name'].' '.$validated['last_name'].' has been added to the onboarding pipeline!');
    }

    /**
     * Advance candidate pipeline stage.
     */
    public function updateCandidateStage(Request $request, Candidate $candidate): RedirectResponse
    {
        $validated = $request->validate([
            'new_stage' => 'required|string',
            'remarks' => 'nullable|string',
        ]);

        $prevStage = $candidate->current_stage;
        $candidate->update([
            'current_stage' => $validated['new_stage'],
        ]);

        $hrUser = User::where('company_id', $candidate->company_id)->where('role', 'hr_manager')->first()
            ?? User::where('company_id', $candidate->company_id)->first();

        CandidateStatusHistory::create([
            'company_id' => $candidate->company_id,
            'candidate_id' => $candidate->id,
            'from_stage' => $prevStage,
            'to_stage' => $validated['new_stage'],
            'changed_by' => $hrUser?->id,
            'remarks' => $validated['remarks'] ?? 'Stage advanced via dashboard.',
        ]);

        // Update completion percentage
        $percentage = match ($validated['new_stage']) {
            'selected' => 15,
            'offer_pending', 'offer_sent' => 35,
            'offer_accepted' => 50,
            'documents_pending', 'documents_under_verification' => 70,
            'onboarding_in_progress' => 85,
            'ready_to_join' => 100,
            'joined' => 100,
            default => 20,
        };

        $candidate->onboardingRecord?->update([
            'completion_percentage' => $percentage,
            'is_ready_for_conversion' => in_array($validated['new_stage'], ['ready_to_join', 'joined'], true),
        ]);

        return redirect()->back()->with('success', 'Updated '.$candidate->full_name.' stage to '.str_replace('_', ' ', ucfirst($validated['new_stage'])));
    }

    /**
     * Verify or reject a candidate document.
     */
    public function verifyDocument(Request $request, OnboardingDocument $document): RedirectResponse
    {
        $validated = $request->validate([
            'status' => 'required|in:verified,rejected,under_review,uploaded',
            'rejection_reason' => 'nullable|string',
        ]);

        $hrUser = User::where('company_id', $document->company_id)->where('role', 'hr_manager')->first()
            ?? User::where('company_id', $document->company_id)->first();

        $document->update([
            'status' => $validated['status'],
            'rejection_reason' => $validated['status'] === 'rejected' ? $validated['rejection_reason'] : null,
            'verified_by' => $validated['status'] === 'verified' ? $hrUser?->id : null,
            'verified_at' => $validated['status'] === 'verified' ? Carbon::now() : null,
        ]);

        // Check if all mandatory documents are now verified
        $candidate = $document->candidate;
        $unverifiedMandatoryCount = OnboardingDocument::where('candidate_id', $candidate->id)
            ->where('is_mandatory', true)
            ->where('status', '!=', 'verified')
            ->count();

        if ($unverifiedMandatoryCount === 0 && in_array($candidate->current_stage, ['documents_under_verification', 'documents_pending'], true)) {
            $candidate->update(['current_stage' => 'ready_to_join']);
            $candidate->onboardingRecord?->update([
                'verification_completed_at' => Carbon::now(),
                'is_ready_for_conversion' => true,
                'completion_percentage' => 100,
            ]);
        }

        return redirect()->back()->with('success', 'Document "'.$document->title.'" status updated to '.ucfirst($validated['status']));
    }

    /**
     * Convert candidate to employee.
     */
    public function convertToEmployee(Request $request, Candidate $candidate): RedirectResponse
    {
        $existingEmp = Employee::where('candidate_id', $candidate->id)->first();
        if ($existingEmp) {
            return redirect()->back()->with('info', $candidate->full_name.' is already converted as Employee: '.$existingEmp->employee_code);
        }

        $nextNum = Employee::count() + 1;
        $empCode = 'EMP'.str_pad((string) $nextNum, 4, '0', STR_PAD_LEFT);

        DB::transaction(function () use ($candidate, $empCode): void {
            Employee::create([
                'company_id' => $candidate->company_id,
                'candidate_id' => $candidate->id,
                'employee_code' => $empCode,
                'first_name' => $candidate->first_name,
                'last_name' => $candidate->last_name,
                'official_email' => strtolower($candidate->first_name.'.'.$candidate->last_name.'@highbrowhr.com'),
                'personal_email' => $candidate->email,
                'mobile' => $candidate->mobile,
                'department_id' => $candidate->department_id,
                'role_id' => $candidate->role_id ?? ($candidate->designation_id ? Role::where('name', Designation::find($candidate->designation_id)?->title)->value('id') : null),
                'designation_id' => $candidate->designation_id,
                'reporting_manager_id' => $candidate->reporting_manager_id,
                'date_of_joining' => Carbon::now()->toDateString(),
                'ctc' => $candidate->offered_ctc ?? 1800000,
                'employment_status' => 'probation',
                'pan_number' => 'ABCDE1234F',
                'aadhaar_number' => 'XXXX-XXXX-9012',
            ]);

            $candidate->update([
                'current_stage' => 'joined',
                'actual_joining_date' => Carbon::now()->toDateString(),
            ]);

            CandidateStatusHistory::create([
                'company_id' => $candidate->company_id,
                'candidate_id' => $candidate->id,
                'from_stage' => 'ready_to_join',
                'to_stage' => 'joined',
                'remarks' => "Successfully onboarded and converted to active employee (ID: {$empCode}).",
            ]);
        });

        return redirect()->route('dashboard', ['view' => 'pipeline'])
            ->with('success', "🎉 Congratulations! {$candidate->full_name} converted to Employee with ID: {$empCode}!");
    }

    /**
     * Candidate Self-Service Portal (Access via secure token).
     */
    public function portal(string $token): View
    {
        return app(OnboardingController::class)->showJoiningForm($token);
    }
}
