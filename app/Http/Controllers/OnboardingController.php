<?php

namespace App\Http\Controllers;

use App\Mail\OnboardingInvitationMail;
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
use App\Models\User;
use App\Services\ExperienceLetterService;
use App\Services\TenantMailerService;
use App\Support\CompanyContext;
use App\Support\PermissionCatalog;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Http\UploadedFile;
use Symfony\Component\HttpFoundation\File\UploadedFile as SymfonyUploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class OnboardingController extends Controller
{
    /**
     * Display the HR Manager Onboarding Management Portal.
     */
    public function index(Request $request): View
    {
        $this->ensureHrAccess();

        $currentUser = Auth::user();
        $context = app(CompanyContext::class);
        $accessibleIds = $currentUser->isSuperAdmin()
            ? Company::where('is_active', true)->pluck('id')->all()
            : $context->accessibleCompanyIds();

        $rawCompanyFilter = $request->query('company_id');
        $requestedCompanyId = is_numeric($rawCompanyFilter) ? (int) $rawCompanyFilter : null;
        $effectiveIds = $currentUser->isSuperAdmin()
            ? ($requestedCompanyId ? [$requestedCompanyId] : $accessibleIds)
            : $context->filterCompanyIds($requestedCompanyId);

        $companies = Company::whereIn('id', $accessibleIds)
            ->where('is_active', true)
            ->orderByDesc('is_default')
            ->orderBy('id')
            ->get();

        $selectedCompanyId = $currentUser->isSuperAdmin()
            ? ($requestedCompanyId ?: 'all')
            : ($context->companyId() !== null
                ? $context->companyId()
                : ($requestedCompanyId && in_array($requestedCompanyId, $accessibleIds, true) ? $requestedCompanyId : 'all'));

        $statusFilter = $request->query('status');
        $search = $request->query('search');
        $fromDate = $request->query('from_date');
        $toDate = $request->query('to_date');
        $dateField = $request->query('date_field', 'created_at');

        $query = $this->buildCandidateQuery($request);
        $candidates = $query->paginate(15)->withQueryString();

        // Statistics for Onboarding (respecting selected/accessible companies and date filter)
        $statsQuery = Candidate::query()->whereIn('company_id', $effectiveIds);
        if ($fromDate) {
            $allowedDateField = in_array($dateField, ['created_at', 'submitted_at', 'invitation_sent_at', 'tentative_joining_date'], true) ? $dateField : 'created_at';
            $statsQuery->whereDate($allowedDateField, '>=', $fromDate);
        }
        if ($toDate) {
            $allowedDateField = in_array($dateField, ['created_at', 'submitted_at', 'invitation_sent_at', 'tentative_joining_date'], true) ? $dateField : 'created_at';
            $statsQuery->whereDate($allowedDateField, '<=', $toDate);
        }

        $allCandidates = $statsQuery->get();

        $stats = [
            'total_candidates' => $allCandidates->count(),
            'invitations_sent' => $allCandidates->whereIn('onboarding_status', ['link_sent', 'pending', 'submitted', 'under_review', 'approved', 'rejected'])
                ->filter(fn ($c) => $c->invitation_sent_at !== null || in_array($c->onboarding_status, ['link_sent', 'pending', 'submitted', 'under_review', 'approved'], true))
                ->count(),
            'pending_submissions' => $allCandidates->whereIn('onboarding_status', ['link_generated', 'link_sent', 'pending'])->count(),
            'submitted_forms' => $allCandidates->where('onboarding_status', 'submitted')->count(),
            'forms_under_review' => $allCandidates->where('onboarding_status', 'under_review')->count(),
            'approved_candidates' => $allCandidates->where('onboarding_status', 'approved')->count(),
            'rejected_candidates' => $allCandidates->where('onboarding_status', 'rejected')->count(),
        ];

        // Breakdown per company
        $companyBreakdown = [];
        foreach ($companies as $comp) {
            $compQuery = Candidate::query()->where('company_id', $comp->id);
            if ($fromDate) {
                $allowedDateField = in_array($dateField, ['created_at', 'submitted_at', 'invitation_sent_at', 'tentative_joining_date'], true) ? $dateField : 'created_at';
                $compQuery->whereDate($allowedDateField, '>=', $fromDate);
            }
            if ($toDate) {
                $allowedDateField = in_array($dateField, ['created_at', 'submitted_at', 'invitation_sent_at', 'tentative_joining_date'], true) ? $dateField : 'created_at';
                $compQuery->whereDate($allowedDateField, '<=', $toDate);
            }
            $compCandidates = $compQuery->get();

            $companyBreakdown[$comp->id] = [
                'company' => $comp,
                'total' => $compCandidates->count(),
                'pending' => $compCandidates->whereIn('onboarding_status', ['link_generated', 'link_sent', 'pending'])->count(),
                'submitted' => $compCandidates->where('onboarding_status', 'submitted')->count(),
                'under_review' => $compCandidates->where('onboarding_status', 'under_review')->count(),
                'approved' => $compCandidates->where('onboarding_status', 'approved')->count(),
            ];
        }

        $currentUser = Auth::user();
        $userCompanyId = $context->companyId() ?? ($currentUser->company_id ?: ($companies->first()?->id ?? 1));

        $modalDepartments = Department::where('is_active', true)
            ->orderBy('name')
            ->get();

        $modalRoles = Role::where('name', '!=', PermissionCatalog::SUPER_ADMIN_ROLE)
            ->orderBy('name')
            ->get();

        $modalDesignations = $modalRoles;

        return view('onboarding.index', [
            'candidates' => $candidates,
            'companies' => $companies,
            'modalDepartments' => $modalDepartments,
            'modalRoles' => $modalRoles,
            'modalDesignations' => $modalDesignations,
            'selectedCompanyId' => $selectedCompanyId,
            'statusFilter' => $statusFilter,
            'search' => $search,
            'fromDate' => $fromDate,
            'toDate' => $toDate,
            'dateField' => $dateField,
            'stats' => $stats,
            'companyBreakdown' => $companyBreakdown,
        ]);
    }

    /**
     * Export candidate onboarding records as Excel (.xls) or CSV based on active filters and date range.
     */
    public function export(Request $request): StreamedResponse|Response
    {
        $this->ensureHrAccess();

        $format = strtolower($request->query('format', 'csv'));
        $candidates = $this->buildCandidateQuery($request)->get();

        $filenameBase = 'onboarding_candidates_'.now()->format('Y-m-d_His');

        if ($format === 'excel' || $format === 'xlsx' || $format === 'xls') {
            return $this->exportExcel($candidates, $filenameBase.'.xls');
        }

        return $this->exportCsv($candidates, $filenameBase.'.csv');
    }

    /**
     * Build candidate query with multi-company, status, search, and date filters.
     */
    private function buildCandidateQuery(Request $request)
    {
        $currentUser = Auth::user();
        $context = app(CompanyContext::class);
        $accessibleIds = $currentUser?->isSuperAdmin()
            ? Company::where('is_active', true)->pluck('id')->all()
            : $context->accessibleCompanyIds();
        $requestedCompanyId = is_numeric($request->query('company_id')) ? (int) $request->query('company_id') : null;
        $effectiveIds = $currentUser?->isSuperAdmin()
            ? ($requestedCompanyId ? [$requestedCompanyId] : $accessibleIds)
            : $context->filterCompanyIds($requestedCompanyId);

        $statusFilter = $request->query('status');
        $search = $request->query('search');
        $fromDate = $request->query('from_date');
        $toDate = $request->query('to_date');
        $dateField = $request->query('date_field', 'created_at');

        $allowedDateFields = [
            'created_at' => 'created_at',
            'submitted_at' => 'submitted_at',
            'invitation_sent_at' => 'invitation_sent_at',
            'tentative_joining_date' => 'tentative_joining_date',
        ];
        $targetDateField = $allowedDateFields[$dateField] ?? 'created_at';

        $query = Candidate::query()
            ->with(['company', 'department', 'role', 'latestToken', 'documents', 'statusHistories'])
            ->latest('id');

        $query->whereIn('company_id', $effectiveIds);

        if ($statusFilter && $statusFilter !== 'all') {
            $query->where('onboarding_status', $statusFilter);
        }

        if ($search) {
            $query->where(function ($q) use ($search): void {
                $q->where('first_name', 'like', "%{$search}%")
                    ->orWhere('last_name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('mobile', 'like', "%{$search}%")
                    ->orWhere('designation', 'like', "%{$search}%")
                    ->orWhereHas('role', fn ($rq) => $rq->where('name', 'like', "%{$search}%"));
            });
        }

        if ($fromDate) {
            $query->whereDate($targetDateField, '>=', $fromDate);
        }

        if ($toDate) {
            $query->whereDate($targetDateField, '<=', $toDate);
        }

        return $query;
    }

    /**
     * Column headers for exported CSV and Excel sheets.
     */
    private function getExportHeaders(): array
    {
        return [
            'Candidate ID',
            'Company Name',
            'First Name',
            'Last Name',
            'Full Name',
            'Email ID',
            'Mobile Number',
            'Alternate Contact Number',
            'Role',
            'Department',
            'Employment Type',
            'Work Location',
            'Onboarding Status',
            'Date of Birth',
            'Gender',
            'Highest Education',
            'Current Residential Address',
            'Permanent Address',
            'Reference Name',
            'Medical Details',
            'Nominee Name',
            'Nominee Relationship',
            'Nominee Contact Number',
            'Nominee Address',
            'Aadhaar Number',
            'PAN Number',
            'Work Experience',
            'Expected CTC (INR)',
            'Offered CTC (INR)',
            'Invitation Sent At',
            'Submitted At',
            'Tentative Joining Date',
            'Actual Joining Date',
            'Registered Date',
            'Attached Documents Count',
            'Attached Documents List',
            'Internal HR Notes',
        ];
    }

    /**
     * Map candidate model instance to export row array.
     */
    private function mapCandidateToRow(Candidate $candidate): array
    {
        $docsList = $candidate->documents->pluck('title')->implode(', ');

        return [
            '#CAND-'.str_pad($candidate->id, 4, '0', STR_PAD_LEFT),
            $candidate->company?->name ?? '—',
            $candidate->first_name,
            $candidate->last_name ?? '',
            $candidate->full_name,
            $candidate->email,
            $candidate->mobile,
            $candidate->alternate_contact_number ?? '—',
            $candidate->role_name,
            $candidate->department?->name ?? '—',
            ucwords(str_replace('_', ' ', $candidate->employment_type ?? 'full_time')),
            $candidate->work_location ?? 'Headquarters',
            $candidate->status_label,
            $candidate->date_of_birth ? $candidate->date_of_birth->format('d-m-Y') : '—',
            $candidate->gender ?? '—',
            $candidate->highest_education ?? '—',
            $candidate->current_address ?? '—',
            $candidate->permanent_address ?? '—',
            $candidate->reference_2_name ?? '—',
            $candidate->medical_details ?? '—',
            $candidate->nominee_name ?? '—',
            $candidate->nominee_relationship ?? '—',
            $candidate->nominee_contact_number ?? '—',
            $candidate->nominee_address ?? '—',
            $candidate->aadhaar_number ?? '—',
            $candidate->pan_number ?? '—',
            $candidate->has_work_experience ? 'Experienced Professional' : 'Fresher',
            $candidate->expected_ctc ? number_format((float) $candidate->expected_ctc, 2, '.', '') : '—',
            $candidate->offered_ctc ? number_format((float) $candidate->offered_ctc, 2, '.', '') : '—',
            $candidate->invitation_sent_at ? $candidate->invitation_sent_at->format('d-m-Y H:i') : '—',
            $candidate->submitted_at ? $candidate->submitted_at->format('d-m-Y H:i') : '—',
            $candidate->tentative_joining_date ? $candidate->tentative_joining_date->format('d-m-Y') : '—',
            $candidate->actual_joining_date ? $candidate->actual_joining_date->format('d-m-Y') : '—',
            $candidate->created_at ? $candidate->created_at->format('d-m-Y H:i') : '—',
            $candidate->documents->count(),
            $docsList ?: 'No attachments',
            $candidate->internal_notes ?? '',
        ];
    }

    /**
     * Stream CSV download with UTF-8 BOM.
     */
    private function exportCsv($candidates, string $filename): StreamedResponse
    {
        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
            'Pragma' => 'no-cache',
            'Cache-Control' => 'must-revalidate, post-check=0, pre-check=0',
            'Expires' => '0',
        ];

        return response()->stream(function () use ($candidates): void {
            $handle = fopen('php://output', 'w');

            // UTF-8 BOM for Microsoft Excel compatibility
            fwrite($handle, "\xEF\xBB\xBF");

            // Write CSV headers
            fputcsv($handle, $this->getExportHeaders());

            // Write candidate rows
            foreach ($candidates as $cand) {
                fputcsv($handle, $this->mapCandidateToRow($cand));
            }

            fclose($handle);
        }, 200, $headers);
    }

    /**
     * Return formatted Excel (.xls) table response.
     */
    private function exportExcel($candidates, string $filename): Response
    {
        $headers = [
            'Content-Type' => 'application/vnd.ms-excel; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
            'Pragma' => 'no-cache',
            'Cache-Control' => 'must-revalidate, post-check=0, pre-check=0',
            'Expires' => '0',
        ];

        $html = '<html xmlns:o="urn:schemas-microsoft-com:office:office" xmlns:x="urn:schemas-microsoft-com:office:excel" xmlns="http://www.w3.org/TR/REC-html40">';
        $html .= '<head><meta charset="utf-8">';
        $html .= '<!--[if gte mso 9]><xml><x:ExcelWorkbook><x:ExcelWorksheets><x:ExcelWorksheet><x:Name>Onboarding Candidates</x:Name><x:WorksheetOptions><x:DisplayGridlines/></x:WorksheetOptions></x:ExcelWorksheet></x:ExcelWorksheets></x:ExcelWorkbook></xml><![endif]-->';
        $html .= '<style>
            th { background-color: #0F172A; color: #FFFFFF; font-weight: bold; border: 1px solid #475569; padding: 10px; font-family: Calibri, Arial, sans-serif; font-size: 11pt; white-space: nowrap; text-align: left; }
            td { border: 1px solid #CBD5E1; padding: 8px; font-family: Calibri, Arial, sans-serif; font-size: 10pt; vertical-align: top; mso-number-format: "\@"; }
            .num { mso-number-format: "0.00"; text-align: right; }
            tr:nth-child(even) td { background-color: #F8FAFC; }
        </style></head><body>';
        $html .= '<table border="1">';
        $html .= '<thead><tr>';
        foreach ($this->getExportHeaders() as $th) {
            $html .= '<th>'.htmlspecialchars($th).'</th>';
        }
        $html .= '</tr></thead><tbody>';

        foreach ($candidates as $cand) {
            $html .= '<tr>';
            foreach ($this->mapCandidateToRow($cand) as $idx => $val) {
                $isNumericCtc = in_array($idx, [27, 28], true) && is_numeric($val);
                $class = $isNumericCtc ? ' class="num"' : '';
                $formattedVal = nl2br(htmlspecialchars((string) $val));
                $html .= '<td'.$class.'>'.$formattedVal.'</td>';
            }
            $html .= '</tr>';
        }

        $html .= '</tbody></table></body></html>';

        return response($html, 200, $headers);
    }

    /**
     * Generate a new candidate onboarding invitation link for a selected company.
     */
    public function generateLink(Request $request): RedirectResponse
    {
        $context = app(CompanyContext::class);
        $allowedCompanyIds = Auth::user()?->isSuperAdmin()
            ? Company::where('is_active', true)->pluck('id')->all()
            : ($context->companyId() ? [$context->companyId()] : $context->accessibleCompanyIds());
        $requestedCompanyId = (int) $request->input('company_id', $context->companyId() ?? (Auth::user()?->company_id ?? 0));

        $validated = $request->validate([
            'company_id' => ['required', Rule::in($allowedCompanyIds), Rule::exists('companies', 'id')],
            'candidate_name' => 'required|string|max:150',
            'role_id' => 'nullable|exists:roles,id',
            'designation_id' => ['nullable', Rule::exists('designations', 'id')->where('company_id', $requestedCompanyId)],
            'role' => 'nullable|string|max:150',
            'designation' => 'nullable|string|max:150',
            'department_id' => ['nullable', Rule::exists('departments', 'id')->where('company_id', $requestedCompanyId)],
            'mobile' => 'required|string|max:25',
            'email' => 'required|email|max:150',
        ]);

        if (empty($validated['role_id']) && empty($validated['designation_id']) && empty($validated['role']) && empty($validated['designation'])) {
            $request->validate(['role_id' => 'required']);
        }

        $company = Company::whereKey($validated['company_id'])->firstOrFail();

        $roleId = $validated['role_id'] ?? null;
        $designationId = $validated['designation_id'] ?? null;
        $roleName = null;
        $departmentId = $validated['department_id'] ?? null;

        if ($roleId) {
            $role = Role::find($roleId);
            if ($role) {
                $roleName = $role->name;
                $desig = Designation::where('company_id', $company->id)->where('title', $role->name)->first();
                $designationId = $desig?->id;
                $departmentId = $departmentId ?: $desig?->department_id;
            }
        } elseif ($designationId) {
            $desig = Designation::find($designationId);
            if ($desig) {
                $roleName = $desig->title;
                $role = Role::where('name', $desig->title)->first();
                $roleId = $role?->id;
                $departmentId = $departmentId ?: $desig->department_id;
            }
        } elseif (! empty($validated['role']) || ! empty($validated['designation'])) {
            $roleName = trim($validated['role'] ?? $validated['designation']);
            $role = Role::firstOrCreate(
                ['name' => $roleName, 'guard_name' => 'web'],
                ['company_id' => null]
            );
            $roleId = $role->id;
            $desig = Designation::firstOrCreate(
                ['company_id' => $company->id, 'title' => $roleName],
                ['is_active' => true]
            );
            $designationId = $desig->id;
            $departmentId = $departmentId ?: $desig->department_id;
        }

        $nameParts = explode(' ', trim($validated['candidate_name']), 2);
        $firstName = $nameParts[0];
        $lastName = $nameParts[1] ?? '';

        $plainToken = Str::random(40);

        $candidate = DB::transaction(function () use ($validated, $company, $firstName, $lastName, $plainToken, $roleId, $designationId, $roleName, $departmentId) {
            $candidate = Candidate::create([
                'company_id' => $company->id,
                'department_id' => $departmentId,
                'role_id' => $roleId,
                'designation_id' => $designationId,
                'first_name' => $firstName,
                'last_name' => $lastName,
                'email' => $validated['email'],
                'mobile' => $validated['mobile'],
                'designation' => $roleName,
                'onboarding_status' => 'link_generated',
                'current_stage' => 'selected',
                'invitation_sent_at' => Carbon::now(),
                'recruiter_id' => Auth::id(),
                'form_locked' => false,
            ]);

            OnboardingToken::create([
                'company_id' => $company->id,
                'candidate_id' => $candidate->id,
                'token' => $plainToken,
                'token_hash' => hash('sha256', $plainToken),
                'expires_at' => Carbon::now()->addDays(30),
            ]);

            OnboardingRecord::create([
                'company_id' => $company->id,
                'candidate_id' => $candidate->id,
                'portal_invitation_sent_at' => Carbon::now(),
                'completion_percentage' => 10,
            ]);

            CandidateStatusHistory::create([
                'company_id' => $company->id,
                'candidate_id' => $candidate->id,
                'from_stage' => null,
                'to_stage' => 'link_generated',
                'changed_by' => Auth::id(),
                'remarks' => "Onboarding link generated for candidate for {$company->name}.",
            ]);

            return $candidate;
        });

        $onboardingUrl = route('portal.show', ['token' => $plainToken]);

        // WhatsApp pre-formatted message
        $waPhone = preg_replace('/\D/', '', $candidate->mobile);
        $waMessage = "Hello {$validated['candidate_name']},\n\nCongratulations on your opportunity with *{$company->name}*!\n\nPlease complete your official Employee Joining Form using this secure link:\n{$onboardingUrl}\n\nHighbrowHR Team";
        $whatsappUrl = 'https://api.whatsapp.com/send?phone='.$waPhone.'&text='.urlencode($waMessage);

        // Email pre-formatted mailto link
        $emailSubject = "Employee Joining Form – {$company->name}";
        $emailBody = "Dear {$validated['candidate_name']},\n\nWelcome to {$company->name}!\n\nAs part of your onboarding formalities, please fill out your Employee Joining Form and upload your mandatory Aadhaar card through the secure link below:\n\n{$onboardingUrl}\n\nIf you have any questions, feel free to reply to this email.\n\nWarm regards,\nHR Department\n{$company->name}";
        $emailUrl = 'mailto:'.$candidate->email.'?subject='.rawurlencode($emailSubject).'&body='.rawurlencode($emailBody);

        $tenantMailer = app(TenantMailerService::class);
        $tenantId = $tenantMailer->resolveTenantId($candidate);
        $mailWarning = null;
        if ($tenantId && $tenantMailer->getActiveSettingForTenant($tenantId)) {
            $mailResult = $tenantMailer->sendForTenant(
                tenantId: $tenantId,
                recipientEmail: $candidate->email,
                mailable: new OnboardingInvitationMail($candidate, $company->name, $onboardingUrl),
                mailType: 'onboarding_invitation',
                companyId: (int) $candidate->company_id,
                candidateId: (int) $candidate->id,
                subjectHint: $emailSubject,
            );
            if (! $mailResult['sent']) {
                $mailWarning = $mailResult['error'];
            }
        }

        $redirect = redirect()->route('onboarding.index')
            ->with('success', "Onboarding link created successfully for {$candidate->full_name} ({$company->name})!")
            ->with('generated_link_data', [
                'candidate_id' => $candidate->id,
                'candidate_name' => $candidate->full_name,
                'company_name' => $company->name,
                'company_id' => $company->id,
                'role_id' => $candidate->role_id,
                'role' => $candidate->role_name,
                'designation' => $candidate->role_name,
                'mobile' => $candidate->mobile,
                'email' => $candidate->email,
                'onboarding_url' => $onboardingUrl,
                'whatsapp_url' => $whatsappUrl,
                'email_url' => $emailUrl,
                'token' => $plainToken,
            ]);

        return $mailWarning ? $redirect->with('warning', $mailWarning) : $redirect;
    }

    /**
     * Send the onboarding joining form link to the candidate via the tenant's configured SMTP server.
     */
    public function sendInvitationEmail(Candidate $candidate): RedirectResponse
    {
        $this->authorize('view', $candidate);

        $candidate->loadMissing(['company', 'latestToken']);
        $tokenStr = $candidate->latestToken?->token;

        if (! $tokenStr) {
            return redirect()->back()->with('error', 'No active onboarding invitation link exists for this candidate.');
        }

        $tenantMailer = app(TenantMailerService::class);
        $tenantId = $tenantMailer->resolveTenantId($candidate);

        if (! $tenantId) {
            return redirect()->back()->with('error', 'Unable to resolve tenant for SMTP delivery.');
        }

        $companyName = $candidate->company?->name ?? 'HighbrowHR';
        $onboardingUrl = route('portal.show', ['token' => $tokenStr]);

        $result = $tenantMailer->sendForTenant(
            tenantId: $tenantId,
            recipientEmail: $candidate->email,
            mailable: new OnboardingInvitationMail($candidate, $companyName, $onboardingUrl),
            mailType: 'onboarding_invitation',
            companyId: (int) $candidate->company_id,
            candidateId: (int) $candidate->id,
            subjectHint: "Employee Joining Form – {$companyName}",
        );

        if (! $result['sent']) {
            return redirect()->back()->with('error', $result['error'] ?? 'Failed to send onboarding email via tenant SMTP.');
        }

        if ($candidate->onboarding_status === 'link_generated') {
            $candidate->update([
                'onboarding_status' => 'link_sent',
                'invitation_sent_at' => Carbon::now(),
            ]);
        }

        CandidateStatusHistory::create([
            'company_id' => $candidate->company_id,
            'candidate_id' => $candidate->id,
            'from_stage' => 'link_generated',
            'to_stage' => 'link_sent',
            'changed_by' => Auth::id(),
            'remarks' => "Onboarding link emailed to {$candidate->email} from {$result['from_address']}",
        ]);

        return redirect()->back()->with('success', "Onboarding invitation emailed to {$candidate->email} from {$result['from_address']}.");
    }

    /**
     * Mark an invitation as shared via WhatsApp, Email, or copied.
     */
    public function markShared(Request $request, Candidate $candidate): RedirectResponse
    {
        $channel = $request->input('channel', 'direct');

        if ($candidate->onboarding_status === 'link_generated') {
            $candidate->update([
                'onboarding_status' => 'link_sent',
                'invitation_sent_at' => Carbon::now(),
            ]);
        }

        CandidateStatusHistory::create([
            'company_id' => $candidate->company_id,
            'candidate_id' => $candidate->id,
            'from_stage' => 'link_generated',
            'to_stage' => 'link_sent',
            'changed_by' => Auth::id(),
            'remarks' => 'Onboarding link shared via '.ucfirst($channel),
        ]);

        return redirect()->back()->with('success', 'Invitation marked as shared via '.ucfirst($channel));
    }

    /**
     * View candidate complete details.
     */
    public function show(Candidate $candidate): View
    {
        $candidate->load(['company', 'latestToken', 'documents', 'statusHistories.changer']);

        $existingSignatureBase64 = null;
        if (session()->has('exp_sig_'.$candidate->id)) {
            $existingSignatureBase64 = session('exp_sig_'.$candidate->id);
        } elseif (session()->has('exp_sig_company_'.$candidate->company_id)) {
            $existingSignatureBase64 = session('exp_sig_company_'.$candidate->company_id);
        } else {
            $potentialPaths = [
                storage_path('app/signatures/candidate_'.$candidate->id.'_signatory.png'),
                storage_path('app/signatures/company_'.$candidate->company_id.'_signatory.png'),
                storage_path('app/private/signatures/candidate_'.$candidate->id.'_signatory.png'),
                storage_path('app/private/signatures/company_'.$candidate->company_id.'_signatory.png'),
            ];
            foreach ($potentialPaths as $p) {
                if (file_exists($p)) {
                    $mime = mime_content_type($p) ?: 'image/png';
                    $existingSignatureBase64 = 'data:'.$mime.';base64,'.base64_encode((string) file_get_contents($p));
                    break;
                }
            }
        }

        return view('onboarding.show', [
            'candidate' => $candidate,
            'existingSignatureBase64' => $existingSignatureBase64,
        ]);
    }

    /**
     * Show edit form for a candidate.
     */
    public function edit(Candidate $candidate): View
    {
        $candidate->load(['company', 'department', 'role', 'designationRelation', 'documents']);
        $context = app(CompanyContext::class);
        $companies = Auth::user()?->isSuperAdmin()
            ? Company::where('is_active', true)->orderBy('name')->get()
            : Company::whereIn('id', $context->companyId() ? [$context->companyId()] : $context->accessibleCompanyIds())
                ->where('is_active', true)
                ->orderByDesc('is_default')
                ->orderBy('name')
                ->get();
        $departments = Department::where('company_id', $candidate->company_id)
            ->where(fn ($q) => $q->where('is_active', true)->orWhere('id', $candidate->department_id))
            ->orderBy('name')
            ->get();
        $roles = Role::where('name', '!=', PermissionCatalog::SUPER_ADMIN_ROLE)
            ->orderBy('name')
            ->get();

        return view('onboarding.edit', [
            'candidate' => $candidate,
            'companies' => $companies,
            'departments' => $departments,
            'roles' => $roles,
            'designations' => $roles,
        ]);
    }

    /**
     * Update candidate information and attachments.
     */
    public function update(Request $request, Candidate $candidate): RedirectResponse
    {
        $context = app(CompanyContext::class);
        $allowedCompanyIds = Auth::user()?->isSuperAdmin()
            ? Company::where('is_active', true)->pluck('id')->all()
            : ($context->companyId() ? [$context->companyId()] : $context->accessibleCompanyIds());
        $targetCompanyId = (int) $request->input('company_id', $candidate->company_id);

        $validated = $request->validate([
            // Personal & Contact
            'first_name' => 'required|string|max:100',
            'last_name' => 'nullable|string|max:100',
            'email' => 'required|email|max:150',
            'mobile' => 'required|string|max:25',
            'alternate_contact_number' => ['nullable', 'string', 'max:25', 'regex:/^[0-9+\s\-()]{7,25}$/'],
            'date_of_birth' => 'nullable|date',
            'gender' => 'nullable|in:Male,Female,Other',
            'highest_education' => 'nullable|string|max:100',
            'reference_2_name' => 'nullable|string|max:150',
            'current_address' => 'nullable|string|max:1000',
            'permanent_address' => 'nullable|string|max:1000',
            'medical_details' => 'nullable|string|max:2000',

            // Employment & Organization
            'company_id' => ['required', Rule::in($allowedCompanyIds), Rule::exists('companies', 'id')],
            'department_id' => ['nullable', Rule::exists('departments', 'id')->where('company_id', $targetCompanyId)],
            'role_id' => 'nullable|exists:roles,id',
            'designation_id' => ['nullable', Rule::exists('designations', 'id')->where('company_id', $targetCompanyId)],
            'role' => 'nullable|string|max:150',
            'designation' => 'nullable|string|max:150',
            'employment_type' => 'nullable|string|max:50',
            'work_location' => 'nullable|string|max:150',
            'tentative_joining_date' => 'nullable|date',
            'actual_joining_date' => 'nullable|date',
            'expected_ctc' => 'nullable|numeric|min:0',
            'offered_ctc' => 'nullable|numeric|min:0',
            'has_work_experience' => 'nullable|boolean',
            'onboarding_status' => 'required|string|in:draft,invited,form_opened,submitted,documents_pending,under_review,approved,rejected,joined',
            'internal_notes' => 'nullable|string|max:3000',

            // Nominee Details
            'nominee_name' => 'nullable|string|max:150',
            'nominee_relationship' => 'nullable|string|max:100',
            'nominee_contact_number' => ['nullable', 'string', 'max:25', 'regex:/^[0-9+\s\-()]{7,25}$/'],
            'nominee_address' => 'nullable|string|max:1000',

            // National Identity
            'aadhaar_number' => 'nullable|string|max:20',
            'pan_number' => 'nullable|string|max:20',

            // Attachments
            'passport_photo' => 'nullable|file|mimes:jpg,jpeg,png|max:5120',
            'digital_signature' => 'nullable|file|mimes:jpg,jpeg,png|max:5120',
            'aadhaar_card' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:5120',
            'pan_card' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:5120',
            'bank_passbook' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:5120',
            'cancelled_cheque' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:5120',
            'salary_slips' => 'nullable|file|mimes:pdf|max:5120',
        ]);

        if (empty($validated['role_id']) && empty($validated['designation_id']) && empty($validated['role']) && empty($validated['designation'])) {
            $request->validate(['role_id' => 'required']);
        }

        $roleId = $validated['role_id'] ?? null;
        $designationId = $validated['designation_id'] ?? null;
        $roleName = null;

        if ($roleId) {
            $role = Role::find($roleId);
            if ($role) {
                $roleName = $role->name;
                $desig = Designation::where('company_id', $validated['company_id'])->where('title', $role->name)->first();
                $designationId = $desig?->id;
            }
        } elseif ($designationId) {
            $desig = Designation::find($designationId);
            if ($desig) {
                $roleName = $desig->title;
                $role = Role::where('company_id', $validated['company_id'])->where('name', $desig->title)->first();
                $roleId = $role?->id;
            }
        } elseif (! empty($validated['role']) || ! empty($validated['designation'])) {
            $roleName = trim($validated['role'] ?? $validated['designation']);
            $role = Role::firstOrCreate(
                ['name' => $roleName, 'company_id' => $validated['company_id'], 'guard_name' => 'web'],
                ['is_active' => true]
            );
            $roleId = $role->id;
            $desig = Designation::firstOrCreate(
                ['company_id' => $validated['company_id'], 'title' => $roleName],
                ['is_active' => true]
            );
            $designationId = $desig->id;
        }

        $prevStatus = $candidate->onboarding_status;
        $prevDetails = "Name: {$candidate->full_name}, Email: {$candidate->email}, Mobile: {$candidate->mobile}";

        $updateData = [
            'company_id' => $validated['company_id'],
            'department_id' => $validated['department_id'] ?? null,
            'role_id' => $roleId ?? $candidate->role_id,
            'designation_id' => $designationId ?? $candidate->designation_id,
            'first_name' => $validated['first_name'],
            'last_name' => $validated['last_name'] ?? '',
            'email' => $validated['email'],
            'mobile' => $validated['mobile'],
            'alternate_contact_number' => $validated['alternate_contact_number'] ?? null,
            'designation' => $roleName ?? $candidate->role_name,
            'employment_type' => ! empty($validated['employment_type']) ? $validated['employment_type'] : ($candidate->employment_type ?: 'full_time'),
            'work_location' => ! empty($validated['work_location']) ? $validated['work_location'] : ($candidate->work_location ?: 'Headquarters'),
            'tentative_joining_date' => $validated['tentative_joining_date'] ?? null,
            'actual_joining_date' => $validated['actual_joining_date'] ?? null,
            'expected_ctc' => $validated['expected_ctc'] ?? null,
            'offered_ctc' => $validated['offered_ctc'] ?? null,
            'has_work_experience' => $request->boolean('has_work_experience'),
            'onboarding_status' => $validated['onboarding_status'],
            'internal_notes' => $validated['internal_notes'] ?? null,
            'date_of_birth' => $validated['date_of_birth'] ?? null,
            'gender' => $validated['gender'] ?? null,
            'highest_education' => $validated['highest_education'] ?? null,
            'current_address' => $validated['current_address'] ?? null,
            'permanent_address' => $validated['permanent_address'] ?? null,
            'reference_2_name' => $validated['reference_2_name'] ?? null,
            'medical_details' => $validated['medical_details'] ?? null,
            'nominee_name' => $validated['nominee_name'] ?? null,
            'nominee_relationship' => $validated['nominee_relationship'] ?? null,
            'nominee_contact_number' => $validated['nominee_contact_number'] ?? null,
            'nominee_address' => $validated['nominee_address'] ?? null,
        ];

        if (! empty($validated['aadhaar_number'])) {
            $updateData['aadhaar_number'] = preg_replace('/\s+/', '', $validated['aadhaar_number']);
        }

        if (! empty($validated['pan_number'])) {
            $updateData['pan_number'] = strtoupper(trim($validated['pan_number']));
        }

        $candidate->update($updateData);

        // Keep associated employee record in sync if already converted
        Employee::where('candidate_id', $candidate->id)->update([
            'role_id' => $candidate->role_id,
            'designation_id' => $candidate->designation_id,
            'department_id' => $candidate->department_id,
        ]);

        // Process file attachments (re-upload / replace or add)
        $docDefinitions = [
            'passport_photo' => ['title' => 'Passport Size Photograph', 'is_mandatory' => true],
            'digital_signature' => ['title' => 'Digital Signature', 'is_mandatory' => true],
            'aadhaar_card' => ['title' => 'Aadhaar Card', 'is_mandatory' => true],
            'pan_card' => ['title' => 'PAN Card', 'is_mandatory' => false],
            'bank_passbook' => ['title' => 'Bank Passbook Copy', 'is_mandatory' => false],
            'cancelled_cheque' => ['title' => 'Cancelled Cheque', 'is_mandatory' => false],
            'salary_slips' => ['title' => "Last 3 Months' Salary Slips", 'is_mandatory' => false],
        ];

        $uploadDir = "onboarding_documents/{$candidate->id}";
        $uploadedDocs = [];

        foreach ($docDefinitions as $field => $meta) {
            if ($request->hasFile($field)) {
                $file = $request->file($field);
                $originalName = $file->getClientOriginalName();
                $mimeType = $file->getClientMimeType();
                $size = $file->getSize();

                $safeFileName = $field.'_'.time().'_'.Str::random(10).'.'.$file->getClientOriginalExtension();
                $storedPath = $file->storeAs($uploadDir, $safeFileName, 'local');

                if ($field === 'passport_photo') {
                    $candidate->update(['photo_path' => $storedPath]);
                }

                // Delete existing document record of same type if re-uploaded
                OnboardingDocument::where('candidate_id', $candidate->id)
                    ->where('document_type', $field)
                    ->delete();

                OnboardingDocument::create([
                    'company_id' => $candidate->company_id,
                    'candidate_id' => $candidate->id,
                    'document_type' => $field,
                    'title' => $meta['title'],
                    'is_mandatory' => $meta['is_mandatory'],
                    'file_path' => $storedPath,
                    'file_name' => $originalName,
                    'file_size_bytes' => $size,
                    'file_mime_type' => $mimeType,
                    'status' => 'verified',
                    'verified_by' => Auth::id(),
                    'verified_at' => Carbon::now(),
                    'uploaded_at' => Carbon::now(),
                ]);

                $uploadedDocs[] = $meta['title'];
            }
        }

        $uploadNotice = ! empty($uploadedDocs) ? ' (Updated attachments: '.implode(', ', $uploadedDocs).')' : '';

        CandidateStatusHistory::create([
            'company_id' => $candidate->company_id,
            'candidate_id' => $candidate->id,
            'from_stage' => $prevStatus,
            'to_stage' => $candidate->onboarding_status,
            'changed_by' => Auth::id(),
            'remarks' => "Candidate information and records updated by HR Manager.{$uploadNotice}",
        ]);

        if ($candidate->onboarding_status === 'approved') {
            Employee::createFromCandidate($candidate);
        }

        return redirect()->route('onboarding.show', $candidate)
            ->with('success', 'Candidate details and attachments updated successfully.');
    }

    /**
     * Update onboarding status directly.
     */
    public function updateStatus(Request $request, Candidate $candidate): RedirectResponse
    {
        $validated = $request->validate([
            'status' => 'required|in:link_generated,link_sent,pending,submitted,under_review,approved,rejected',
            'remarks' => 'nullable|string|max:1000',
        ]);

        $prevStatus = $candidate->onboarding_status;
        $newStatus = $validated['status'];

        $candidate->update([
            'onboarding_status' => $newStatus,
            'current_stage' => match ($newStatus) {
                'approved' => 'ready_to_join',
                'under_review' => 'documents_under_verification',
                'submitted' => 'documents_pending',
                'rejected' => 'rejected',
                default => $candidate->current_stage,
            },
        ]);

        CandidateStatusHistory::create([
            'company_id' => $candidate->company_id,
            'candidate_id' => $candidate->id,
            'from_stage' => $prevStatus,
            'to_stage' => $newStatus,
            'changed_by' => Auth::id(),
            'remarks' => $validated['remarks'] ?? "Status updated from {$prevStatus} to {$newStatus} by HR.",
        ]);

        if ($newStatus === 'approved') {
            Employee::createFromCandidate($candidate);
        }

        return redirect()->back()->with('success', "Status updated to {$candidate->status_label}.");
    }

    /**
     * Approve candidate onboarding submission.
     */
    public function approve(Request $request, Candidate $candidate): RedirectResponse
    {
        $remarks = $request->input('remarks', 'All candidate documents and onboarding details approved.');

        $prevStatus = $candidate->onboarding_status;
        $candidate->update([
            'onboarding_status' => 'approved',
            'current_stage' => 'ready_to_join',
        ]);

        // Mark mandatory documents verified
        OnboardingDocument::where('candidate_id', $candidate->id)
            ->update([
                'status' => 'verified',
                'verified_by' => Auth::id(),
                'verified_at' => Carbon::now(),
            ]);

        $candidate->onboardingRecord?->update([
            'completion_percentage' => 100,
            'verification_completed_at' => Carbon::now(),
            'is_ready_for_conversion' => true,
        ]);

        CandidateStatusHistory::create([
            'company_id' => $candidate->company_id,
            'candidate_id' => $candidate->id,
            'from_stage' => $prevStatus,
            'to_stage' => 'approved',
            'changed_by' => Auth::id(),
            'remarks' => "Candidate Approved: {$remarks}",
        ]);

        $employee = Employee::createFromCandidate($candidate);

        return redirect()->back()->with('success', "🎉 Candidate {$candidate->full_name} has been approved and enrolled as Employee ({$employee->employee_code})! Portal login credentials generated (Email: {$employee->official_email} / ID: {$employee->employee_code}, Default Password: ".User::DEFAULT_PORTAL_PASSWORD.').');
    }

    /**
     * Reject candidate onboarding submission.
     */
    public function reject(Request $request, Candidate $candidate): RedirectResponse
    {
        $validated = $request->validate([
            'rejection_reason' => 'required|string|max:1000',
        ]);

        $prevStatus = $candidate->onboarding_status;
        $candidate->update([
            'onboarding_status' => 'rejected',
            'current_stage' => 'rejected',
        ]);

        CandidateStatusHistory::create([
            'company_id' => $candidate->company_id,
            'candidate_id' => $candidate->id,
            'from_stage' => $prevStatus,
            'to_stage' => 'rejected',
            'changed_by' => Auth::id(),
            'remarks' => "Candidate Rejected: {$validated['rejection_reason']}",
        ]);

        return redirect()->back()->with('info', "Candidate {$candidate->full_name} submission marked as Rejected.");
    }

    /**
     * Reopen candidate form for resubmission / corrections.
     */
    public function reopen(Request $request, Candidate $candidate): RedirectResponse
    {
        $candidate->update([
            'form_locked' => false,
            'onboarding_status' => 'pending',
            'reopened_at' => Carbon::now(),
            'reopened_by' => Auth::id(),
        ]);

        CandidateStatusHistory::create([
            'company_id' => $candidate->company_id,
            'candidate_id' => $candidate->id,
            'from_stage' => 'submitted',
            'to_stage' => 'pending',
            'changed_by' => Auth::id(),
            'remarks' => 'Onboarding form reopened by HR Manager for candidate corrections.',
        ]);

        return redirect()->back()->with('success', "Onboarding form for {$candidate->full_name} has been reopened. Candidate can now edit and resubmit their form via their link.");
    }

    /**
     * Delete an onboarding candidate record.
     *
     * Restrictions:
     * - Only users with the 'Delete Onboarding' / 'onboarding.delete' permission can delete records.
     * - Approved onboarding records can NEVER be deleted under any circumstances, even by Company Admin.
     * - Maintains deleted_by audit information in the database.
     */
    public function destroy(Request $request, Candidate $candidate): RedirectResponse|JsonResponse
    {
        // 1. Strict restriction: Approved records must NEVER be deleted
        if ($candidate->onboarding_status === 'approved') {
            if ($request->wantsJson() || $request->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Approved onboarding records cannot be deleted.',
                ], 422);
            }

            return redirect()->back()->with('error', 'Approved onboarding records cannot be deleted.');
        }

        // 2. Permission and company authorization check
        $this->authorize('delete', $candidate);

        $candidateName = $candidate->full_name;
        $prevStatus = $candidate->onboarding_status;

        DB::transaction(function () use ($candidate, $prevStatus): void {
            $userId = Auth::id();

            // Record status audit history before deletion
            CandidateStatusHistory::create([
                'company_id' => $candidate->company_id,
                'candidate_id' => $candidate->id,
                'from_stage' => $prevStatus,
                'to_stage' => 'deleted',
                'changed_by' => $userId,
                'remarks' => 'Candidate onboarding record deleted by '.Auth::user()->name,
            ]);

            // Soft-delete onboarding record relation if present
            if ($candidate->onboardingRecord) {
                $candidate->onboardingRecord->deleted_by = $userId;
                $candidate->onboardingRecord->save();
                $candidate->onboardingRecord->delete();
            }

            // Set deleted_by and soft-delete candidate
            $candidate->deleted_by = $userId;
            $candidate->save();
            $candidate->delete();
        });

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => "Onboarding record for '{$candidateName}' has been deleted successfully.",
            ]);
        }

        return redirect()->route('onboarding.index')
            ->with('success', "Onboarding record for '{$candidateName}' has been deleted successfully.");
    }

    /**
     * Secure view of uploaded candidate document (Inline display).
     */
    public function viewDocument(OnboardingDocument $document): BinaryFileResponse
    {
        $this->ensureHrAccess();

        $path = $this->resolveDocumentPath($document);

        return response()->file($path, [
            'Content-Type' => $document->file_mime_type ?? 'application/pdf',
            'Content-Disposition' => 'inline; filename="'.$document->file_name.'"',
        ]);
    }

    /**
     * Secure download of uploaded candidate document.
     */
    public function downloadDocument(OnboardingDocument $document): BinaryFileResponse
    {
        $this->ensureHrAccess();

        $path = $this->resolveDocumentPath($document);

        return response()->download($path, $document->file_name);
    }

    /**
     * Candidate Public Portal: Display the Employee Joining Form (Passwordless Magic Link).
     */
    public function showJoiningForm(string $token): View
    {
        $tokenRecord = OnboardingToken::where('token', $token)
            ->orWhere('token_hash', hash('sha256', $token))
            ->first();

        if (! $tokenRecord) {
            abort(404, 'Invalid or expired onboarding link. Please contact HR for assistance.');
        }

        if ($tokenRecord->is_revoked || ($tokenRecord->expires_at && $tokenRecord->expires_at->isPast())) {
            return view('portal.expired', [
                'tokenRecord' => $tokenRecord,
                'company' => $tokenRecord->company,
            ]);
        }

        $candidate = $tokenRecord->candidate;
        $company = $candidate->company;

        // If form is locked (already submitted and not reopened by HR)
        if ($candidate->form_locked) {
            return view('portal.submitted', [
                'candidate' => $candidate,
                'company' => $company,
                'token' => $token,
            ]);
        }

        // Update status to pending if it was just generated/sent
        if (in_array($candidate->onboarding_status, ['link_generated', 'link_sent'], true)) {
            $candidate->update(['onboarding_status' => 'pending']);
        }

        $tokenRecord->update(['last_accessed_at' => Carbon::now()]);

        $departments = Department::where('company_id', $company->id)
            ->where(fn ($q) => $q->where('is_active', true)->orWhere('id', $candidate->department_id))
            ->orderBy('name')
            ->get();

        $roles = Role::query()
            ->where('name', '!=', PermissionCatalog::SUPER_ADMIN_ROLE)
            ->orderBy('name')
            ->get();

        $designations = $roles;
        $tempDocs = $this->collectVerifiedPortalTempDocs(request(), $candidate);

        return view('portal.joining_form', [
            'candidate' => $candidate,
            'company' => $company,
            'token' => $token,
            'departments' => $departments,
            'roles' => $roles,
            'designations' => $designations,
            'tempDocs' => $tempDocs,
        ]);
    }

    /**
     * Candidate Public Portal: Immediately upload and persist a single onboarding document safely.
     */
    public function tempUploadDocument(Request $request, string $token): JsonResponse
    {
        $tokenRecord = $this->resolvePortalToken($token);

        if (! $tokenRecord || ! $tokenRecord->isValid()) {
            return response()->json([
                'success' => false,
                'expired' => true,
                'message' => 'Your onboarding invitation link is invalid or has expired. Please contact HR for a new link.',
            ], 410);
        }

        $candidate = $tokenRecord->candidate;
        if ($candidate->form_locked) {
            return response()->json([
                'success' => false,
                'locked' => true,
                'message' => 'This joining form has already been submitted.',
                'redirect_url' => route('portal.show', ['token' => $token]),
            ], 409);
        }

        $definitions = $this->portalDocumentDefinitions();
        $docType = (string) $request->input('document_type', '');

        if (! array_key_exists($docType, $definitions)) {
            return response()->json([
                'success' => false,
                'message' => 'Unknown document type selected for upload.',
            ], 422);
        }

        $meta = $definitions[$docType];
        $docLabel = $meta['title'];

        $file = $request->files->get('file');
        if (! $file) {
            return response()->json([
                'success' => false,
                'document_type' => $docType,
                'message' => "{$docLabel}: No readable file was received. Please ensure the file exists on your device and select it again.",
            ], 422);
        }

        if (! $file->isValid()) {
            Log::warning('Onboarding portal uploaded file was invalid', [
                'candidate_id' => $candidate->id,
                'document_type' => $docType,
                'upload_error_code' => $file->getError(),
                'upload_error_message' => $file->getErrorMessage(),
            ]);

            return response()->json([
                'success' => false,
                'document_type' => $docType,
                'message' => "{$docLabel}: Upload failed or the file could not be read (make sure it is under 5 MB and still exists on your device).",
            ], 422);
        }

        $ext = strtolower($file->getClientOriginalExtension());
        if (! in_array($ext, $meta['extensions'], true)) {
            $allowedList = strtoupper(implode(', ', $meta['extensions']));

            return response()->json([
                'success' => false,
                'document_type' => $docType,
                'message' => "{$docLabel}: Unsupported file format. Allowed formats: {$allowedList}.",
            ], 422);
        }

        $sizeBytes = (int) ($file->getSize() ?: 0);
        if ($sizeBytes > 5120 * 1024) {
            return response()->json([
                'success' => false,
                'document_type' => $docType,
                'message' => "{$docLabel}: File size exceeds the 5 MB limit. Please upload a smaller file.",
            ], 422);
        }

        try {
            $originalName = $file->getClientOriginalName();
            $mimeType = $this->resolveSafeUploadMimeType($file);
            $tempFilename = "{$docType}_".Str::random(24).'.'.$ext;
            $relativePath = "onboarding_temp/{$candidate->id}/{$tempFilename}";
            $tempPath = $this->persistPortalUploadedFile($file, $relativePath);

            if (! $tempPath) {
                throw new \RuntimeException('Failed to write temporary document to storage.');
            }

            $sizeFormatted = $sizeBytes >= 1048576
                ? number_format($sizeBytes / 1048576, 2).' MB'
                : number_format($sizeBytes / 1024, 1).' KB';

            $previousToken = (string) $request->input('previous_temp_token', '');
            if ($previousToken !== '') {
                $previousPayload = $this->decryptPortalTempToken($previousToken, $candidate->id, $docType);
                if ($previousPayload && $previousPayload['file_path'] !== $tempPath) {
                    $this->deletePortalStoredFile($previousPayload['file_path']);
                }
            }

            $payload = [
                'candidate_id' => $candidate->id,
                'document_type' => $docType,
                'file_path' => $tempPath,
                'file_name' => $originalName,
                'file_size_bytes' => $sizeBytes,
                'file_size_formatted' => $sizeFormatted,
                'file_mime_type' => $mimeType,
                'expires_at' => Carbon::now()->addDays(2)->timestamp,
            ];

            $tempToken = Crypt::encryptString(json_encode($payload, JSON_THROW_ON_ERROR));
            $payload['temp_token'] = $tempToken;

            try {
                $sessionKey = "portal_temp_docs.{$candidate->id}";
                $existingSessionDocs = session($sessionKey, []);
                if (! empty($existingSessionDocs[$docType]['file_path']) && $existingSessionDocs[$docType]['file_path'] !== $tempPath) {
                    $this->deletePortalStoredFile($existingSessionDocs[$docType]['file_path']);
                }
                $existingSessionDocs[$docType] = $payload;
                session([$sessionKey => $existingSessionDocs]);
            } catch (\Throwable $sessionEx) {
                Log::warning('Onboarding portal session temp metadata update skipped; signed token still active', [
                    'candidate_id' => $candidate->id,
                    'document_type' => $docType,
                    'exception' => $sessionEx->getMessage(),
                ]);
            }

            return response()->json([
                'success' => true,
                'document_type' => $docType,
                'title' => $docLabel,
                'file_name' => $originalName,
                'file_size_formatted' => $sizeFormatted,
                'temp_token' => $tempToken,
            ]);
        } catch (\Throwable $e) {
            Log::error('Onboarding portal temporary document upload failed', [
                'candidate_id' => $candidate->id,
                'company_id' => $candidate->company_id,
                'document_type' => $docType,
                'exception' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
            ]);

            return response()->json([
                'success' => false,
                'document_type' => $docType,
                'retryable' => true,
                'message' => "{$docLabel}: We couldn't save this file right now due to a temporary server error. Please try uploading it again.",
            ], 500);
        }
    }

    /**
     * Candidate Public Portal: Remove a staged temporary uploaded document.
     */
    public function tempRemoveDocument(Request $request, string $token): JsonResponse
    {
        $tokenRecord = $this->resolvePortalToken($token);

        if (! $tokenRecord || ! $tokenRecord->isValid()) {
            return response()->json([
                'success' => false,
                'expired' => true,
                'message' => 'Your onboarding invitation link is invalid or has expired.',
            ], 410);
        }

        $candidate = $tokenRecord->candidate;
        $docType = (string) $request->input('document_type', '');
        $sessionKey = "portal_temp_docs.{$candidate->id}";
        $existingSessionDocs = session($sessionKey, []);

        if (! empty($existingSessionDocs[$docType]['file_path'])) {
            $this->deletePortalStoredFile($existingSessionDocs[$docType]['file_path']);
        }
        unset($existingSessionDocs[$docType]);
        session([$sessionKey => $existingSessionDocs]);

        $tempToken = (string) $request->input('temp_token', '');
        if ($tempToken !== '') {
            $payload = $this->decryptPortalTempToken($tempToken, $candidate->id, $docType);
            if ($payload) {
                $this->deletePortalStoredFile($payload['file_path']);
            }
        }

        return response()->json(['success' => true]);
    }

    /**
     * Refresh CSRF token cleanly when a candidate's session expires mid-form.
     */
    public function refreshPortalCsrf(Request $request, string $token): JsonResponse
    {
        $tokenRecord = $this->resolvePortalToken($token);

        if (! $tokenRecord || ! $tokenRecord->isValid()) {
            return response()->json([
                'success' => false,
                'expired' => true,
                'message' => 'Your onboarding invitation link is invalid or has expired.',
            ], 410);
        }

        $request->session()->regenerateToken();

        return response()->json([
            'success' => true,
            'csrf_token' => csrf_token(),
        ]);
    }

    /**
     * Candidate Public Portal: Handle Joining Form Submission with File Uploads.
     */
    public function submitJoiningForm(Request $request, string $token): View|RedirectResponse|JsonResponse
    {
        $tokenRecord = $this->resolvePortalToken($token);

        if (! $tokenRecord || ! $tokenRecord->isValid()) {
            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'retryable' => false,
                    'message' => 'Your onboarding invitation link is invalid or has expired. Please contact HR for a new invitation.',
                ], 410);
            }

            abort(404, 'Invalid or expired onboarding link.');
        }

        $candidate = $tokenRecord->candidate;
        $company = $candidate->company;

        // Prevent duplicate submission if locked
        if ($candidate->form_locked) {
            if ($request->expectsJson()) {
                return response()->json([
                    'success' => true,
                    'already_submitted' => true,
                    'message' => 'Your joining form has already been submitted.',
                    'redirect_url' => route('portal.show', ['token' => $token]),
                ]);
            }

            return redirect()->route('portal.show', ['token' => $token]);
        }

        $docDefinitions = $this->portalDocumentDefinitions();

        // Catch low-level PHP upload errors (e.g., partial uploads / ini limits) per document
        $fileErrors = [];
        foreach ($docDefinitions as $field => $meta) {
            $uploadedFile = $request->files->get($field);
            if ($uploadedFile && method_exists($uploadedFile, 'isValid') && ! $uploadedFile->isValid()) {
                Log::warning('Onboarding submission received invalid uploaded file', [
                    'candidate_id' => $candidate->id,
                    'document_type' => $field,
                    'upload_error_code' => $uploadedFile->getError(),
                    'upload_error_message' => $uploadedFile->getErrorMessage(),
                ]);

                $fileErrors[$field] = "{$meta['title']} failed to upload properly. Please re-select the file (max 5 MB) and retry.";
            }
        }

        if ($fileErrors !== []) {
            throw ValidationException::withMessages($fileErrors);
        }

        // Resolve any verified pre-uploaded temporary files (direct uploads remain optional)
        $verifiedTempDocs = $this->collectVerifiedPortalTempDocs($request, $candidate);

        $isSaparito = str_contains(strtolower($company->name), 'saparito');

        // Validate form input according to requirements:
        // A. Employee Information: Mandatory Designation, Full Name, DOB, Gender, Mobile, Email, Current Address, Permanent Address, Highest Education, Aadhaar Number.
        //    Alternate Contact Number: text/tel validated.
        // B. Reference 2 Name: text input.
        // C. Medical Details: mandatory ONLY for SAPARITO HOSPITALITY SERVICES employees.
        // D. Nominee Details: Nominee Name, Relationship, Nominee Contact Number, Nominee Address.
        // E. Mandatory Uploads: Aadhaar Card, Digital Signature, Passport Size Photograph (JPG/JPEG/PNG).
        $validated = $request->validate([
            'role_id' => 'nullable|exists:roles,id',
            'designation_id' => 'nullable|exists:designations,id',
            'role' => 'nullable|string|max:150',
            'designation' => 'nullable|string|max:150',
            'department_id' => 'nullable|exists:departments,id',
            'full_name' => 'required|string|max:150',
            'date_of_birth' => 'required|date|before:today',
            'gender' => 'required|in:Male,Female,Other',
            'mobile' => 'required|string|max:20',
            'alternate_contact_number' => ['nullable', 'string', 'max:25', 'regex:/^[0-9+\s\-()]{7,25}$/'],
            'email' => 'required|email|max:150',
            'current_address' => 'required|string|max:1000',
            'permanent_address' => 'required|string|max:1000',
            'highest_education' => 'required|string|max:100',
            'reference_2_name' => 'nullable|string|max:150',
            'medical_details' => $isSaparito ? 'required|string|max:2000' : 'nullable|string|max:2000',
            'nominee_name' => 'nullable|string|max:150',
            'nominee_relationship' => 'nullable|string|max:100',
            'nominee_contact_number' => ['nullable', 'string', 'max:25', 'regex:/^[0-9+\s\-()]{7,25}$/'],
            'nominee_address' => 'nullable|string|max:1000',
            'aadhaar_number' => ['required', 'string', 'regex:/^[0-9\s]{12,16}$/'],
            'pan_number' => ['nullable', 'string', 'regex:/^[A-Z]{5}[0-9]{4}[A-Z]{1}$/i'],
            'has_work_experience' => 'nullable|boolean',
            'declaration_accepted' => 'accepted',

            // Files (all optional; formats & max sizes still enforced when provided)
            'aadhaar_card' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:5120',
            'digital_signature' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:5120',
            'passport_photo' => 'nullable|file|mimes:jpg,jpeg,png|max:5120',
            'pan_card' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:5120',
            'bank_passbook' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:5120',
            'cancelled_cheque' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:5120',
            'salary_slips' => 'nullable|file|mimes:pdf|max:5120',
        ], [
            'aadhaar_card.required' => 'Uploading your Aadhaar Card is mandatory.',
            'aadhaar_card.mimes' => 'Aadhaar Card must be in PDF, JPG, JPEG, or PNG format.',
            'aadhaar_card.max' => 'Aadhaar Card file size must not exceed 5 MB.',
            'digital_signature.required' => 'Uploading your Digital Signature is mandatory.',
            'digital_signature.mimes' => 'Digital Signature must be in PDF, JPG, JPEG, or PNG format.',
            'digital_signature.max' => 'Digital Signature file size must not exceed 5 MB.',
            'passport_photo.required' => 'Uploading your Passport Size Photograph is mandatory.',
            'passport_photo.mimes' => 'Passport Size Photograph must be an image in JPG, JPEG, or PNG format.',
            'passport_photo.max' => 'Passport Size Photograph file size must not exceed 5 MB.',
            'pan_card.mimes' => 'PAN Card Copy must be in PDF, JPG, JPEG, or PNG format.',
            'pan_card.max' => 'PAN Card Copy file size must not exceed 5 MB.',
            'bank_passbook.mimes' => 'Bank Passbook Copy must be in PDF, JPG, JPEG, or PNG format.',
            'bank_passbook.max' => 'Bank Passbook Copy file size must not exceed 5 MB.',
            'cancelled_cheque.mimes' => 'Cancelled Cheque must be in PDF, JPG, JPEG, or PNG format.',
            'cancelled_cheque.max' => 'Cancelled Cheque file size must not exceed 5 MB.',
            'salary_slips.mimes' => 'Salary Slips must be a consolidated PDF file.',
            'salary_slips.max' => 'Salary Slips file size must not exceed 5 MB.',
            'permanent_address.required' => 'Permanent Address is mandatory.',
            'medical_details.required' => 'Medical details are required for SAPARITO HOSPITALITY SERVICES onboarding.',
            'alternate_contact_number.regex' => 'Please enter a valid alternate contact number format.',
            'nominee_contact_number.regex' => 'Please enter a valid nominee contact number format.',
            'declaration_accepted.accepted' => 'You must accept the Employee Declaration & Terms to proceed.',
            'aadhaar_number.regex' => 'Please enter a valid 12-digit Aadhaar Number.',
            'pan_number.regex' => 'Please enter a valid 10-character PAN Number (e.g. ABCDE1234F).',
        ]);

        if (empty($validated['role_id']) && empty($validated['designation_id']) && empty($validated['role']) && empty($validated['designation'])) {
            $request->validate(['role_id' => 'required']);
        }

        $roleId = $validated['role_id'] ?? null;
        $designationId = $validated['designation_id'] ?? null;
        $roleName = null;
        $departmentId = $validated['department_id'] ?? null;

        if ($roleId) {
            $role = Role::find($roleId);
            if ($role) {
                $roleName = $role->name;
                $desig = Designation::where('company_id', $company->id)->where('title', $role->name)->first();
                $designationId = $desig?->id;
                $departmentId = $departmentId ?: $desig?->department_id;
            }
        } elseif ($designationId) {
            $desig = Designation::find($designationId);
            if ($desig) {
                $roleName = $desig->title;
                $role = Role::where('name', $desig->title)->first();
                $roleId = $role?->id;
                $departmentId = $departmentId ?: $desig->department_id;
            }
        } elseif (! empty($validated['role']) || ! empty($validated['designation'])) {
            $roleName = trim($validated['role'] ?? $validated['designation']);
            $role = Role::firstOrCreate(
                ['name' => $roleName, 'guard_name' => 'web'],
                ['company_id' => null]
            );
            $roleId = $role->id;
            $desig = Designation::firstOrCreate(
                ['company_id' => $company->id, 'title' => $roleName],
                ['is_active' => true]
            );
            $designationId = $desig->id;
            $departmentId = $departmentId ?: $desig->department_id;
        }

        $nameParts = explode(' ', trim($validated['full_name']), 2);
        $firstName = $nameParts[0];
        $lastName = $nameParts[1] ?? '';

        $createdPermanentPaths = [];

        try {
            DB::transaction(function () use (
                $request,
                $candidate,
                $company,
                $validated,
                $firstName,
                $lastName,
                $isSaparito,
                $roleId,
                $designationId,
                $roleName,
                $departmentId,
                $docDefinitions,
                $verifiedTempDocs,
                &$createdPermanentPaths
            ): void {
                // 1. Update Candidate record
                $candidate->update([
                    'first_name' => $firstName,
                    'last_name' => $lastName,
                    'department_id' => $departmentId,
                    'role_id' => $roleId,
                    'designation_id' => $designationId,
                    'designation' => $roleName,
                    'date_of_birth' => $validated['date_of_birth'],
                    'gender' => $validated['gender'],
                    'mobile' => $validated['mobile'],
                    'alternate_contact_number' => $validated['alternate_contact_number'] ?? null,
                    'email' => $validated['email'],
                    'current_address' => $validated['current_address'],
                    'permanent_address' => $validated['permanent_address'],
                    'highest_education' => $validated['highest_education'],
                    'reference_2_name' => $validated['reference_2_name'] ?? null,
                    'medical_details' => $isSaparito ? ($validated['medical_details'] ?? null) : null,
                    'nominee_name' => $validated['nominee_name'] ?? null,
                    'nominee_relationship' => $validated['nominee_relationship'] ?? null,
                    'nominee_contact_number' => $validated['nominee_contact_number'] ?? null,
                    'nominee_address' => $validated['nominee_address'] ?? null,
                    'aadhaar_number' => preg_replace('/\s+/', '', $validated['aadhaar_number']),
                    'pan_number' => ! empty($validated['pan_number']) ? strtoupper(trim($validated['pan_number'])) : null,
                    'has_work_experience' => $request->boolean('has_work_experience'),
                    'terms_accepted_at' => Carbon::now(),
                    'onboarding_status' => 'submitted',
                    'current_stage' => 'documents_under_verification',
                    'submitted_at' => Carbon::now(),
                    'form_locked' => true,
                ]);

                // 2. Process direct uploads or promote verified temporary uploads safely
                $uploadDir = "onboarding_documents/{$candidate->id}";

                foreach ($docDefinitions as $field => $meta) {
                    $storedPath = null;
                    $originalName = null;
                    $mimeType = null;
                    $size = null;

                    if ($request->hasFile($field)) {
                        $file = $request->file($field);
                        $originalName = $file->getClientOriginalName();
                        $mimeType = $this->resolveSafeUploadMimeType($file);
                        $size = $file->getSize();
                        $safeFileName = $field.'_'.time().'_'.Str::random(10).'.'.$file->getClientOriginalExtension();
                        $relativeDest = "{$uploadDir}/{$safeFileName}";
                        $storedPath = $this->persistPortalUploadedFile($file, $relativeDest);

                        if (! $storedPath) {
                            throw new \RuntimeException("Unable to store uploaded document [{$field}].");
                        }
                    } elseif (isset($verifiedTempDocs[$field])) {
                        $temp = $verifiedTempDocs[$field];
                        $ext = pathinfo((string) $temp['file_path'], PATHINFO_EXTENSION) ?: 'bin';
                        $safeFileName = $field.'_'.time().'_'.Str::random(10).'.'.$ext;
                        $candidateDest = "{$uploadDir}/{$safeFileName}";

                        if (! $this->promotePortalStoredFile($temp['file_path'], $candidateDest)) {
                            throw new \RuntimeException("Unable to finalize uploaded document [{$field}].");
                        }

                        $storedPath = $candidateDest;
                        $originalName = $temp['file_name'];
                        $mimeType = $temp['file_mime_type'];
                        $size = $temp['file_size_bytes'];
                    }

                    if ($storedPath) {
                        $createdPermanentPaths[] = $storedPath;

                        if ($field === 'passport_photo') {
                            $candidate->update(['photo_path' => $storedPath]);
                        }

                        OnboardingDocument::where('candidate_id', $candidate->id)
                            ->where('document_type', $field)
                            ->delete();

                        OnboardingDocument::create([
                            'company_id' => $company->id,
                            'candidate_id' => $candidate->id,
                            'document_type' => $field,
                            'title' => $meta['title'],
                            'is_mandatory' => $meta['is_mandatory'],
                            'file_path' => $storedPath,
                            'file_name' => $originalName,
                            'file_size_bytes' => $size,
                            'file_mime_type' => $mimeType,
                            'status' => 'under_review',
                            'uploaded_at' => Carbon::now(),
                        ]);
                    }
                }

                // 3. Status History
                CandidateStatusHistory::create([
                    'company_id' => $company->id,
                    'candidate_id' => $candidate->id,
                    'from_stage' => 'pending',
                    'to_stage' => 'submitted',
                    'changed_by' => null,
                    'remarks' => "Candidate submitted Employee Joining Form for {$company->name}.",
                ]);

                // 4. Update tracking
                $candidate->onboardingRecord?->update([
                    'form_completed_at' => Carbon::now(),
                    'documents_submitted_at' => Carbon::now(),
                    'completion_percentage' => 70,
                ]);
            });
        } catch (\Throwable $e) {
            foreach ($createdPermanentPaths as $orphanPath) {
                $this->deletePortalStoredFile($orphanPath);
            }

            Log::error('Onboarding portal joining form submission failed', [
                'candidate_id' => $candidate->id,
                'company_id' => $company->id,
                'exception' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
            ]);

            $friendlyError = 'We could not save your joining form right now due to a temporary server or database issue. All your entered details and uploaded documents have been safely preserved. Please click Retry Submission.';

            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'retryable' => true,
                    'message' => $friendlyError,
                ], 500);
            }

            return redirect()->back()
                ->withInput()
                ->with('portal_error', $friendlyError);
        }

        // Remove temporary files ONLY after DB commit succeeded
        foreach ($verifiedTempDocs as $temp) {
            if (! empty($temp['file_path'])) {
                $this->deletePortalStoredFile($temp['file_path']);
            }
        }
        session()->forget("portal_temp_docs.{$candidate->id}");

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Joining form submitted successfully!',
                'redirect_url' => route('portal.show', ['token' => $token]),
            ]);
        }

        return view('portal.submitted', [
            'candidate' => $candidate->fresh(['company', 'documents']),
            'company' => $company,
            'token' => $token,
            'justSubmitted' => true,
        ]);
    }

    /**
     * Resolve an invitation token by raw value or SHA-256 hash.
     */
    private function resolvePortalToken(string $token): ?OnboardingToken
    {
        return OnboardingToken::with('candidate.company')
            ->where('token', $token)
            ->orWhere('token_hash', hash('sha256', $token))
            ->first();
    }

    /**
     * Metadata definitions for all onboarding portal documents.
     *
     * @return array<string, array{title: string, is_mandatory: bool, extensions: array<int, string>}>
     */
    private function portalDocumentDefinitions(): array
    {
        return [
            'aadhaar_card' => ['title' => 'Aadhaar Card', 'is_mandatory' => false, 'extensions' => ['pdf', 'jpg', 'jpeg', 'png']],
            'digital_signature' => ['title' => 'Digital Signature', 'is_mandatory' => false, 'extensions' => ['pdf', 'jpg', 'jpeg', 'png']],
            'passport_photo' => ['title' => 'Passport Size Photograph', 'is_mandatory' => false, 'extensions' => ['jpg', 'jpeg', 'png']],
            'pan_card' => ['title' => 'PAN Card Copy', 'is_mandatory' => false, 'extensions' => ['pdf', 'jpg', 'jpeg', 'png']],
            'bank_passbook' => ['title' => 'Bank Passbook Copy', 'is_mandatory' => false, 'extensions' => ['pdf', 'jpg', 'jpeg', 'png']],
            'cancelled_cheque' => ['title' => 'Cancelled Cheque', 'is_mandatory' => false, 'extensions' => ['pdf', 'jpg', 'jpeg', 'png']],
            'salary_slips' => ['title' => "Last 3 Months' Salary Slips", 'is_mandatory' => false, 'extensions' => ['pdf']],
        ];
    }

    /**
     * Resolve verified pre-uploaded temporary files from session or signed request tokens.
     *
     * @return array<string, array<string, mixed>>
     */
    private function collectVerifiedPortalTempDocs(Request $request, Candidate $candidate): array
    {
        $verified = [];
        $sessionDocs = session("portal_temp_docs.{$candidate->id}", []);
        $submittedTokens = (array) $request->input('temp_doc_tokens', []);

        foreach (array_keys($this->portalDocumentDefinitions()) as $field) {
            if (! empty($submittedTokens[$field]) && is_string($submittedTokens[$field])) {
                $payload = $this->decryptPortalTempToken($submittedTokens[$field], $candidate->id, $field);
                if ($payload && $this->portalStoredFileExists($payload['file_path'])) {
                    $payload['temp_token'] = $submittedTokens[$field];
                    $verified[$field] = $payload;

                    continue;
                }
            }

            if (! empty($sessionDocs[$field]['file_path']) && $this->portalStoredFileExists($sessionDocs[$field]['file_path'])) {
                $verified[$field] = $sessionDocs[$field];
            }
        }

        return $verified;
    }

    /**
     * Safely resolve MIME type even on servers without ext-fileinfo or with strict tmp permissions.
     */
    private function resolveSafeUploadMimeType(SymfonyUploadedFile $file): string
    {
        $clientMime = $file->getClientMimeType();

        try {
            $guessed = $file->getMimeType();
            if (is_string($guessed) && $guessed !== '') {
                return $guessed;
            }
        } catch (\Throwable) {
            // Safely fall back when php_fileinfo is missing or restricted
        }

        return is_string($clientMime) && $clientMime !== '' ? $clientMime : 'application/octet-stream';
    }

    /**
     * Persist an uploaded portal file to the private local disk with a safe fallback to storage/app.
     */
    private function persistPortalUploadedFile(SymfonyUploadedFile $file, string $relativePath): ?string
    {
        $directory = trim(dirname($relativePath), './\\');
        $filename = basename($relativePath);

        try {
            $stored = $file->storeAs($directory, $filename, 'local');
            if (is_string($stored) && $stored !== '' && Storage::disk('local')->exists($stored)) {
                return $stored;
            }
        } catch (\Throwable) {
            // Fall through to stream/binary write fallback
        }

        $realPath = $file->getRealPath();
        $contents = $realPath && is_readable($realPath) ? file_get_contents($realPath) : false;
        if ($contents === false) {
            return null;
        }

        try {
            Storage::disk('local')->makeDirectory($directory);
            if (Storage::disk('local')->put($relativePath, $contents)) {
                return $relativePath;
            }
        } catch (\Throwable) {
            // Fall through to storage_path('app') fallback
        }

        $fallbackPath = storage_path('app/'.$relativePath);
        $fallbackDir = dirname($fallbackPath);
        if (! is_dir($fallbackDir) && ! @mkdir($fallbackDir, 0775, true) && ! is_dir($fallbackDir)) {
            return null;
        }

        return @file_put_contents($fallbackPath, $contents) !== false ? $relativePath : null;
    }

    /**
     * Check whether a stored portal file exists on local disk or legacy app storage fallback.
     */
    private function portalStoredFileExists(string $relativePath): bool
    {
        return Storage::disk('local')->exists($relativePath) || file_exists(storage_path('app/'.$relativePath));
    }

    /**
     * Delete a stored portal file from local disk or legacy app storage fallback.
     */
    private function deletePortalStoredFile(string $relativePath): void
    {
        if (Storage::disk('local')->exists($relativePath)) {
            Storage::disk('local')->delete($relativePath);
        }

        $fallbackPath = storage_path('app/'.$relativePath);
        if (file_exists($fallbackPath)) {
            @unlink($fallbackPath);
        }
    }

    /**
     * Copy a stored temporary document into permanent onboarding document storage.
     */
    private function promotePortalStoredFile(string $sourceRelativePath, string $destRelativePath): bool
    {
        if (Storage::disk('local')->exists($sourceRelativePath)) {
            try {
                if (Storage::disk('local')->copy($sourceRelativePath, $destRelativePath)) {
                    return true;
                }
            } catch (\Throwable) {
                // Fall through to binary copy
            }
        }

        $contents = null;
        if (Storage::disk('local')->exists($sourceRelativePath)) {
            $contents = Storage::disk('local')->get($sourceRelativePath);
        } elseif (file_exists(storage_path('app/'.$sourceRelativePath))) {
            $contents = file_get_contents(storage_path('app/'.$sourceRelativePath));
        }

        if (! is_string($contents)) {
            return false;
        }

        try {
            Storage::disk('local')->makeDirectory(trim(dirname($destRelativePath), './\\'));
            if (Storage::disk('local')->put($destRelativePath, $contents)) {
                return true;
            }
        } catch (\Throwable) {
            // Fall through to storage_path('app') fallback
        }

        $fallbackDest = storage_path('app/'.$destRelativePath);
        $fallbackDir = dirname($fallbackDest);
        if (! is_dir($fallbackDir) && ! @mkdir($fallbackDir, 0775, true) && ! is_dir($fallbackDir)) {
            return false;
        }

        return @file_put_contents($fallbackDest, $contents) !== false;
    }

    /**
     * Decrypt and verify an encrypted temp-upload payload for a specific candidate and slot.
     *
     * @return array<string, mixed>|null
     */
    private function decryptPortalTempToken(string $encryptedToken, int $candidateId, string $docType): ?array
    {
        try {
            $decoded = json_decode(Crypt::decryptString($encryptedToken), true, 512, JSON_THROW_ON_ERROR);

            if (! is_array($decoded)) {
                return null;
            }

            if ((int) ($decoded['candidate_id'] ?? 0) !== $candidateId || ($decoded['document_type'] ?? '') !== $docType) {
                return null;
            }

            if ((int) ($decoded['expires_at'] ?? 0) < Carbon::now()->timestamp) {
                return null;
            }

            if (empty($decoded['file_path']) || ! is_string($decoded['file_path'])) {
                return null;
            }

            return $decoded;
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * Preview candidate Experience Letter (HTML or PDF).
     */
    public function previewExperienceLetter(Request $request, Candidate $candidate, ExperienceLetterService $service): Response|RedirectResponse
    {
        $this->ensureHrAccess();

        if (! $service->isEligible($candidate)) {
            if ($request->wantsJson()) {
                abort(403, "Experience Letter is only available for Approved candidates. Current status: '{$candidate->status_label}'.");
            }

            return redirect()->route('onboarding.show', $candidate)
                ->with('error', "Experience Letter can only be generated for Approved candidates. Candidate current status is '{$candidate->status_label}'.");
        }

        $options = $this->extractExperienceLetterOptions($request, $candidate);

        if ($request->query('format') === 'html') {
            return response($service->renderHtml($candidate, $options), 200, [
                'Content-Type' => 'text/html; charset=UTF-8',
            ]);
        }

        try {
            $pdfContent = $service->generatePdf($candidate, $options);
            $filename = $service->getPdfFilename($candidate);

            return response($pdfContent, 200, [
                'Content-Type' => 'application/pdf',
                'Content-Disposition' => "inline; filename=\"{$filename}\"",
                'Cache-Control' => 'no-cache, private',
            ]);
        } catch (\Throwable $e) {
            return redirect()->route('onboarding.show', $candidate)
                ->with('error', 'Unable to generate Experience Letter PDF: '.$e->getMessage());
        }
    }

    /**
     * Download candidate Experience Letter as PDF.
     */
    public function downloadExperienceLetter(Request $request, Candidate $candidate, ExperienceLetterService $service): Response|RedirectResponse
    {
        $this->ensureHrAccess();

        if (! $service->isEligible($candidate)) {
            if ($request->wantsJson()) {
                abort(403, "Experience Letter is only available for Approved candidates. Current status: '{$candidate->status_label}'.");
            }

            return redirect()->route('onboarding.show', $candidate)
                ->with('error', "Experience Letter can only be generated for Approved candidates. Candidate current status is '{$candidate->status_label}'.");
        }

        $options = $this->extractExperienceLetterOptions($request, $candidate);

        try {
            $pdfContent = $service->generatePdf($candidate, $options);
            $filename = $service->getPdfFilename($candidate);

            return response($pdfContent, 200, [
                'Content-Type' => 'application/pdf',
                'Content-Disposition' => "attachment; filename=\"{$filename}\"",
                'Content-Length' => strlen($pdfContent),
                'Cache-Control' => 'no-cache, private',
            ]);
        } catch (\Throwable $e) {
            return redirect()->route('onboarding.show', $candidate)
                ->with('error', 'Unable to generate Experience Letter PDF: '.$e->getMessage());
        }
    }

    /**
     * Upload and asynchronously persist authorized digital signature for experience letter.
     */
    public function uploadExperienceLetterSignature(Request $request, Candidate $candidate): JsonResponse
    {
        $this->ensureHrAccess();

        $base64 = null;
        $binary = null;

        if ($request->hasFile('signature_file')) {
            $file = $request->file('signature_file');
            $mime = $file->getMimeType() ?: ($file->getClientMimeType() ?: 'image/png');
            $binary = $file->get();
            $base64 = 'data:'.$mime.';base64,'.base64_encode($binary);
        } elseif ($request->filled('signature_base64')) {
            $base64 = (string) $request->input('signature_base64');
            if (preg_match('/^data:image\/(\w+);base64,(.+)$/', $base64, $matches)) {
                $binary = base64_decode($matches[2]);
            }
        }

        if ($base64) {
            session(['exp_sig_'.$candidate->id => $base64]);
            session(['exp_sig_company_'.$candidate->company_id => $base64]);

            if ($binary) {
                $sigDirs = [storage_path('app/signatures'), storage_path('app/private/signatures')];
                foreach ($sigDirs as $sigDir) {
                    if (! file_exists($sigDir)) {
                        mkdir($sigDir, 0755, true);
                    }
                    file_put_contents($sigDir.'/company_'.$candidate->company_id.'_signatory.png', $binary);
                    file_put_contents($sigDir.'/candidate_'.$candidate->id.'_signatory.png', $binary);
                }
            }

            return response()->json([
                'success' => true,
                'signature_base64' => $base64,
                'message' => 'Authorized signature attached and saved successfully.',
            ]);
        }

        return response()->json([
            'success' => false,
            'message' => 'No signature file provided.',
        ], 422);
    }

    /**
     * Remove authorized digital signature from session and persistent storage.
     */
    public function removeExperienceLetterSignature(Request $request, Candidate $candidate): JsonResponse
    {
        $this->ensureHrAccess();

        session()->forget('exp_sig_'.$candidate->id);
        session()->forget('exp_sig_company_'.$candidate->company_id);

        $filesToDelete = [
            storage_path('app/signatures/candidate_'.$candidate->id.'_signatory.png'),
            storage_path('app/signatures/company_'.$candidate->company_id.'_signatory.png'),
            storage_path('app/private/signatures/candidate_'.$candidate->id.'_signatory.png'),
            storage_path('app/private/signatures/company_'.$candidate->company_id.'_signatory.png'),
        ];
        foreach ($filesToDelete as $f) {
            if (file_exists($f)) {
                @unlink($f);
            }
        }

        return response()->json([
            'success' => true,
            'message' => 'Signature removed successfully.',
        ]);
    }

    /**
     * Extract and validate Experience Letter customization options.
     *
     * @return array<string, mixed>
     */
    private function extractExperienceLetterOptions(Request $request, Candidate $candidate): array
    {
        // When submitted via POST, presence of 'include_seal' dictates state (or defaults to false if form omitted it).
        // For direct GET requests without parameters, default to true.
        $includeSeal = $request->has('include_seal')
            ? $request->boolean('include_seal')
            : ($request->isMethod('GET') ? true : false);

        $options = [
            'last_working_date' => $request->input('last_working_date'),
            'signatory_name' => $request->input('signatory_name'),
            'signatory_designation' => $request->input('signatory_designation'),
            'ref_number' => $request->input('ref_number'),
            'include_seal' => $includeSeal,
            'signature_base64' => null,
        ];

        // 1. If user explicitly cleared or removed the signature
        if ($request->boolean('clear_signature')) {
            session()->forget('exp_sig_'.$candidate->id);
            session()->forget('exp_sig_company_'.$candidate->company_id);

            $filesToDelete = [
                storage_path('app/signatures/candidate_'.$candidate->id.'_signatory.png'),
                storage_path('app/signatures/company_'.$candidate->company_id.'_signatory.png'),
                storage_path('app/private/signatures/candidate_'.$candidate->id.'_signatory.png'),
                storage_path('app/private/signatures/company_'.$candidate->company_id.'_signatory.png'),
            ];
            foreach ($filesToDelete as $f) {
                if (file_exists($f)) {
                    @unlink($f);
                }
            }

            return $options;
        }

        // 2. Newly uploaded signature file takes highest priority
        if ($request->hasFile('signature_file')) {
            $file = $request->file('signature_file');
            $mime = $file->getMimeType() ?: ($file->getClientMimeType() ?: 'image/png');
            $contents = $file->get();
            $base64 = 'data:'.$mime.';base64,'.base64_encode($contents);
            $options['signature_base64'] = $base64;

            // Save to session and disk
            session(['exp_sig_'.$candidate->id => $base64]);
            session(['exp_sig_company_'.$candidate->company_id => $base64]);

            $sigDirs = [storage_path('app/signatures'), storage_path('app/private/signatures')];
            foreach ($sigDirs as $sigDir) {
                if (! file_exists($sigDir)) {
                    mkdir($sigDir, 0755, true);
                }
                file_put_contents($sigDir.'/company_'.$candidate->company_id.'_signatory.png', $contents);
                file_put_contents($sigDir.'/candidate_'.$candidate->id.'_signatory.png', $contents);
            }

            return $options;
        }

        // 3. User passed a base64 signature from client-side file upload
        if ($request->filled('signature_base64') && str_starts_with((string) $request->input('signature_base64'), 'data:image')) {
            $base64 = (string) $request->input('signature_base64');
            $options['signature_base64'] = $base64;

            session(['exp_sig_'.$candidate->id => $base64]);
            session(['exp_sig_company_'.$candidate->company_id => $base64]);

            if (preg_match('/^data:image\/(\w+);base64,(.+)$/', $base64, $matches)) {
                $sigBinary = base64_decode($matches[2]);
                $sigDirs = [storage_path('app/signatures'), storage_path('app/private/signatures')];
                foreach ($sigDirs as $sigDir) {
                    if (! file_exists($sigDir)) {
                        mkdir($sigDir, 0755, true);
                    }
                    file_put_contents($sigDir.'/company_'.$candidate->company_id.'_signatory.png', $sigBinary);
                    file_put_contents($sigDir.'/candidate_'.$candidate->id.'_signatory.png', $sigBinary);
                }
            }

            return $options;
        }

        // 4. For GET preview / tab refresh only, check if an authorized signature was uploaded in current session or disk
        if ($request->isMethod('GET')) {
            if (session()->has('exp_sig_'.$candidate->id)) {
                $options['signature_base64'] = session('exp_sig_'.$candidate->id);
            } elseif (session()->has('exp_sig_company_'.$candidate->company_id)) {
                $options['signature_base64'] = session('exp_sig_company_'.$candidate->company_id);
            } else {
                $potentialPaths = [
                    storage_path('app/signatures/candidate_'.$candidate->id.'_signatory.png'),
                    storage_path('app/signatures/company_'.$candidate->company_id.'_signatory.png'),
                    storage_path('app/private/signatures/candidate_'.$candidate->id.'_signatory.png'),
                    storage_path('app/private/signatures/company_'.$candidate->company_id.'_signatory.png'),
                ];

                foreach ($potentialPaths as $sigPath) {
                    if (file_exists($sigPath)) {
                        $mime = mime_content_type($sigPath) ?: 'image/png';
                        $options['signature_base64'] = 'data:'.$mime.';base64,'.base64_encode((string) file_get_contents($sigPath));
                        break;
                    }
                }
            }
        }

        // Note: Never fallback to candidate onboarding documents or default/placeholder images.
        // If no file was uploaded, $options['signature_base64'] remains null.
        return $options;
    }

    /**
     * Resolve private file storage path.
     */
    private function resolveDocumentPath(OnboardingDocument $document): string
    {
        $diskPath = Storage::disk('local')->path($document->file_path);

        if (file_exists($diskPath)) {
            return $diskPath;
        }

        // Check fallback location in public / samples
        $samplePath = storage_path('app/'.$document->file_path);
        if (file_exists($samplePath)) {
            return $samplePath;
        }

        abort(404, 'The requested document file could not be found.');
    }

    /**
     * Ensure current user has HR Manager or Admin permissions.
     */
    private function ensureHrAccess(): void
    {
        if (! Auth::check()) {
            abort(403, 'Unauthorized access.');
        }

        $user = Auth::user();
        if (! in_array($user->role, ['hr_manager', 'company_admin', 'super_admin'], true) && ! $user->can('onboarding.view')) {
            abort(403, 'Access denied. Only HR Managers and Administrators can perform this action.');
        }
    }
}
