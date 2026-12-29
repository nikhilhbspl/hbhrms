<?php

namespace App\Http\Controllers;

use App\Models\Candidate;
use App\Models\Company;
use App\Models\CompanyLocation;
use App\Models\Department;
use App\Models\Designation;
use App\Models\Employee;
use App\Models\EmployeeShift;
use App\Models\EmployeeShiftAssignment;
use App\Models\Location;
use App\Models\OnboardingDocument;
use App\Models\Role;
use App\Models\User;
use App\Services\JoiningFormPdfService;
use App\Services\RolePermissionService;
use App\Support\CompanyContext;
use App\Support\PermissionCatalog;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;
use ZipArchive;

class EmployeeController extends Controller
{
    public function __construct(
        protected JoiningFormPdfService $pdfService
    ) {}

    /**
     * Display a listing of employees with search, filters, metrics, and pagination.
     */
    public function index(Request $request): View
    {
        $this->authorize('viewAny', Employee::class);

        $currentUser = Auth::user();
        $context = app(CompanyContext::class);
        $accessibleIds = $currentUser->isSuperAdmin()
            ? Company::where('is_active', true)->pluck('id')->all()
            : $context->accessibleCompanyIds();

        $search = $request->query('search');
        $rawCompanyFilter = $request->query('company_id');
        $requestedCompanyId = is_numeric($rawCompanyFilter) ? (int) $rawCompanyFilter : null;
        $effectiveIds = $currentUser->isSuperAdmin()
            ? ($requestedCompanyId ? [$requestedCompanyId] : $accessibleIds)
            : $context->filterCompanyIds($requestedCompanyId);

        $companyFilter = $currentUser->isSuperAdmin()
            ? $rawCompanyFilter
            : ($context->companyId() !== null
                ? $context->companyId()
                : ($requestedCompanyId && in_array($requestedCompanyId, $accessibleIds, true) ? $requestedCompanyId : 'all'));
        $deptFilter = $request->query('department_id');
        $roleFilter = $request->query('role_id') ?: $request->query('designation_id');
        $desigFilter = $roleFilter;
        $statusFilter = $request->query('status');
        $presetFilter = $request->query('date_preset');
        $fromDate = $request->query('from_date');
        $toDate = $request->query('to_date');

        $isMultiCompany = $currentUser->isSuperAdmin() || $context->isConsolidated();

        // Auto-enroll any approved onboarding candidates that have not yet been enrolled as employees
        $unconvertedQuery = Candidate::query()
            ->where('onboarding_status', 'approved')
            ->where(function ($query): void {
                $query->whereNull('current_stage')
                    ->orWhereNotIn('current_stage', ['joined', 'employee_deleted']);
            })
            ->doesntHave('employee')
            ->whereIn('company_id', $effectiveIds);
        foreach ($unconvertedQuery->get() as $approvedCand) {
            Employee::createFromCandidate($approvedCand);
        }

        $query = Employee::query()
            ->with(['company', 'department', 'role', 'designation', 'candidate'])
            ->whereIn('company_id', $effectiveIds);

        // Search Filter
        if ($search) {
            $query->where(function ($q) use ($search): void {
                $q->where('first_name', 'like', "%{$search}%")
                    ->orWhere('last_name', 'like', "%{$search}%")
                    ->orWhere('employee_code', 'like', "%{$search}%")
                    ->orWhere('mobile', 'like', "%{$search}%")
                    ->orWhere('official_email', 'like', "%{$search}%")
                    ->orWhere('personal_email', 'like', "%{$search}%")
                    ->orWhereHas('role', fn ($sub) => $sub->where('name', 'like', "%{$search}%"))
                    ->orWhereHas('designation', fn ($sub) => $sub->where('title', 'like', "%{$search}%"))
                    ->orWhereHas('department', fn ($sub) => $sub->where('name', 'like', "%{$search}%"));
            });
        }

        // Department Filter
        if ($deptFilter) {
            $query->where('department_id', $deptFilter);
        }

        // Role / Designation Filter
        if ($roleFilter) {
            $query->where(function ($q) use ($roleFilter): void {
                $q->where('role_id', $roleFilter)
                    ->orWhere('designation_id', $roleFilter);
            });
        }

        // Status Filter
        if ($statusFilter && $statusFilter !== 'all') {
            $query->where('employment_status', $statusFilter);
        }

        // Date of Joining Presets & Custom Range
        if ($presetFilter === 'today') {
            $query->whereDate('date_of_joining', Carbon::today());
        } elseif ($presetFilter === 'last_7_days') {
            $query->whereDate('date_of_joining', '>=', Carbon::now()->subDays(7));
        } elseif ($presetFilter === 'this_month') {
            $query->whereYear('date_of_joining', Carbon::now()->year)
                ->whereMonth('date_of_joining', Carbon::now()->month);
        } else {
            if ($fromDate) {
                $query->whereDate('date_of_joining', '>=', $fromDate);
            }
            if ($toDate) {
                $query->whereDate('date_of_joining', '<=', $toDate);
            }
        }

        $employees = $query->latest('date_of_joining')->paginate(15)->withQueryString();

        // Top Statistics Calculation
        $statsBase = Employee::query()->whereIn('company_id', $effectiveIds);

        $stats = [
            'total' => (clone $statsBase)->count(),
            'active_confirmed' => (clone $statsBase)->whereIn('employment_status', ['active', 'confirmed'])->count(),
            'probation' => (clone $statsBase)->where('employment_status', 'probation')->count(),
            'joined_this_month' => (clone $statsBase)
                ->whereYear('date_of_joining', Carbon::now()->year)
                ->whereMonth('date_of_joining', Carbon::now()->month)
                ->count(),
        ];

        // Dropdown Data
        $companies = Company::whereIn('id', $accessibleIds)
            ->where('is_active', true)
            ->orderByDesc('is_default')
            ->orderBy('name')
            ->get();

        $departments = Department::query()
            ->whereIn('company_id', $effectiveIds)
            ->orderBy('name')
            ->get();

        $currentUser = Auth::user();

        $roles = Role::query()
            ->when(! $currentUser?->isSuperAdmin(), fn ($q) => $q->where('name', '!=', PermissionCatalog::SUPER_ADMIN_ROLE))
            ->orderBy('name')
            ->get();

        $designations = $roles;

        return view('employees.index', compact(
            'employees',
            'stats',
            'companies',
            'departments',
            'roles',
            'designations',
            'search',
            'companyFilter',
            'deptFilter',
            'roleFilter',
            'desigFilter',
            'statusFilter',
            'presetFilter',
            'fromDate',
            'toDate'
        ));
    }

    /**
     * Show the form for creating a new employee.
     */
    public function create(Request $request): View
    {
        $this->authorize('create', Employee::class);

        $currentUser = Auth::user();
        $context = app(CompanyContext::class);
        $allowedCompanyIds = $currentUser->isSuperAdmin()
            ? Company::where('is_active', true)->pluck('id')->all()
            : ($context->companyId() ? [$context->companyId()] : $context->accessibleCompanyIds());

        $companies = Company::whereIn('id', $allowedCompanyIds)
            ->where('is_active', true)
            ->orderByDesc('is_default')
            ->orderBy('id')
            ->get();

        if ($request->filled('company_id')) {
            abort_unless(in_array((int) $request->input('company_id'), $allowedCompanyIds, true), 404);
            $activeCompanyId = (int) $request->input('company_id');
        } else {
            $activeCompanyId = $context->companyId()
                ?? ($currentUser->company_id && in_array((int) $currentUser->company_id, $allowedCompanyIds, true)
                    ? (int) $currentUser->company_id
                    : (int) ($companies->first()?->id ?? 0));
        }

        $reportingManagers = Employee::query()
            ->whereIn('company_id', $allowedCompanyIds)
            ->whereIn('employment_status', ['active', 'confirmed'])
            ->whereNotNull('user_id')
            ->whereHas('user', fn ($query) => $query->excludeSuperAdmins()
                ->where('is_active', true)
                ->whereColumn('users.company_id', 'employees.company_id'))
            ->orderBy('first_name')
            ->orderBy('last_name')
            ->get(['id', 'company_id', 'user_id', 'first_name', 'last_name', 'employee_code']);

        $targetCompanyId = (int) $activeCompanyId;

        $allDepartments = Department::where('is_active', true)
            ->whereIn('company_id', $allowedCompanyIds)
            ->orderBy('name')
            ->get();

        $departments = $allDepartments->where('company_id', $targetCompanyId);

        // Preload active company-scoped locations across companies for dynamic filtering
        $allCompanyLocations = CompanyLocation::with('location')
            ->whereIn('company_id', $allowedCompanyIds)
            ->where('is_active', true)
            ->whereHas('location', fn ($q) => $q->where('is_active', true))
            ->get()
            ->map(fn (CompanyLocation $cl): array => [
                'id' => (int) $cl->location_id,
                'company_id' => (int) $cl->company_id,
                'name' => $cl->location->name,
                'code' => $cl->location->code,
                'city' => $cl->location->city,
                'is_primary' => (bool) $cl->is_primary,
            ])
            ->sortBy('name')
            ->values();

        $roles = Role::query()
            ->when(! $currentUser?->isSuperAdmin(), fn ($q) => $q->where('name', '!=', PermissionCatalog::SUPER_ADMIN_ROLE))
            ->orderBy('name')
            ->get();

        $designations = $roles;

        // Optional prefill from approved Candidate
        $candidate = null;
        if ($request->filled('candidate_id')) {
            $candidate = Candidate::find($request->query('candidate_id'));
            if ($candidate && $candidate->company_id) {
                $targetCompanyId = (int) $candidate->company_id;
                $departments = $allDepartments->where('company_id', $targetCompanyId);
            }
        }

        $suggestedCodes = [];
        foreach ($companies as $comp) {
            $suggestedCodes[$comp->id] = Employee::generateUniqueCode($comp->id);
        }
        $suggestedCode = $suggestedCodes[$targetCompanyId] ?? Employee::generateUniqueCode($targetCompanyId);

        $tempDocs = session('temp_emp_docs', []);
        if ($candidate) {
            foreach ($candidate->documents as $doc) {
                if (empty($tempDocs[$doc->document_type])) {
                    $sizeFormatted = $doc->file_size_bytes >= 1048576
                        ? number_format($doc->file_size_bytes / 1048576, 2).' MB'
                        : number_format($doc->file_size_bytes / 1024, 1).' KB';
                    $tempDocs[$doc->document_type] = [
                        'file_name' => $doc->file_name,
                        'file_size_formatted' => $sizeFormatted,
                        'is_candidate_doc' => true,
                    ];
                }
            }
        }

        return view('employees.create', compact(
            'companies',
            'reportingManagers',
            'allDepartments',
            'allCompanyLocations',
            'departments',
            'roles',
            'designations',
            'targetCompanyId',
            'candidate',
            'suggestedCode',
            'suggestedCodes',
            'tempDocs'
        ));
    }

    /**
     * Store a newly created employee in storage.
     */
    public function store(Request $request): RedirectResponse
    {
        $this->authorize('create', Employee::class);

        $currentUser = Auth::user();
        $context = app(CompanyContext::class);
        $allowedCompanyIds = $currentUser->isSuperAdmin()
            ? Company::where('is_active', true)->pluck('id')->all()
            : ($context->companyId() ? [$context->companyId()] : $context->accessibleCompanyIds());
        $targetCompanyId = (int) $request->input('company_id');
        abort_unless($targetCompanyId && in_array($targetCompanyId, $allowedCompanyIds, true), 404);

        $company = Company::findOrFail($targetCompanyId);
        $isSaparito = str_contains(strtolower($company->name), 'saparito');

        // 1. Defensive Department Remap:
        // If department_id belongs to another company (e.g. user selected it before changing company),
        // automatically remap to the corresponding department with matching name or code under the target company.
        if ($request->filled('department_id')) {
            $inputDeptId = (int) $request->input('department_id');
            $deptCheck = Department::where('id', $inputDeptId)->where('company_id', $company->id)->first();
            if (! $deptCheck) {
                $foreignDept = Department::find($inputDeptId);
                if ($foreignDept) {
                    $matchedDept = Department::where('company_id', $company->id)
                        ->where(function ($q) use ($foreignDept): void {
                            $q->where('name', $foreignDept->name)
                                ->orWhere('code', $foreignDept->code);
                        })
                        ->first();
                    if ($matchedDept) {
                        $request->merge(['department_id' => $matchedDept->id]);
                    }
                }
            }
        }

        // 2. Document Upload Stash:
        // Automatically save any uploaded documents to temporary session storage BEFORE validation.
        // If any validation error occurs, previously uploaded files remain available and are not lost!
        $uploadFieldNames = [
            'passport_photo',
            'digital_signature',
            'aadhaar_card',
            'pan_card',
            'bank_passbook',
            'cancelled_cheque',
            'salary_slips',
        ];

        $tempDocs = session('temp_emp_docs', []);
        $sessionId = session()->getId() ?: Str::random(16);

        foreach ($uploadFieldNames as $field) {
            if ($request->hasFile($field)) {
                $file = $request->file($field);
                if ($file->isValid()) {
                    $ext = strtolower($file->getClientOriginalExtension());
                    $tempFilename = "{$field}_".Str::random(24).'.'.$ext;
                    $tempPath = $file->storeAs("temp_uploads/{$sessionId}", $tempFilename, 'local');

                    if (! empty($tempDocs[$field]['file_path']) && Storage::disk('local')->exists($tempDocs[$field]['file_path'])) {
                        Storage::disk('local')->delete($tempDocs[$field]['file_path']);
                    }

                    $sizeFormatted = $file->getSize() >= 1048576
                        ? number_format($file->getSize() / 1048576, 2).' MB'
                        : number_format($file->getSize() / 1024, 1).' KB';

                    $tempDocs[$field] = [
                        'file_path' => $tempPath,
                        'file_name' => $file->getClientOriginalName(),
                        'file_size_bytes' => $file->getSize(),
                        'file_size_formatted' => $sizeFormatted,
                        'file_mime_type' => $file->getMimeType() ?: $file->getClientMimeType(),
                    ];
                }
            }
        }

        session(['temp_emp_docs' => $tempDocs]);

        // 3. Validation
        $candidate = ! empty($request->input('candidate_id')) ? Candidate::find($request->input('candidate_id')) : null;

        $validator = Validator::make($request->all(), [
            // Organization & Placement
            'company_id' => ['required', Rule::in([$targetCompanyId]), Rule::exists('companies', 'id')],
            'reporting_manager_id' => [
                'nullable',
                'integer',
                Rule::exists('employees', 'user_id')
                    ->where('company_id', $company->id)
                    ->whereIn('employment_status', ['active', 'confirmed']),
                Rule::exists('users', 'id')
                    ->where('company_id', $company->id)
                    ->where('is_active', true),
            ],
            'department_id' => [
                'required',
                Rule::exists('departments', 'id')->where('company_id', $company->id),
            ],
            'role_id' => 'nullable|exists:roles,id',
            'designation_id' => ['nullable', Rule::exists('designations', 'id')->where('company_id', $company->id)],
            'location_id' => [
                'nullable',
                Rule::exists('company_locations', 'location_id')->where('company_id', $company->id),
            ],
            'employment_type' => 'nullable|string|max:50',
            'work_location' => 'nullable|string|max:150',
            'date_of_joining' => 'required|date',
            'ctc' => 'required|numeric|min:0',
            'employment_status' => 'required|in:probation,active,confirmed,notice_period,resigned,relieved,terminated',

            // Personal Information
            'first_name' => 'required|string|max:100',
            'last_name' => 'nullable|string|max:100',
            'gender' => 'required|in:Male,Female,Other',
            'date_of_birth' => 'required|date|before:today',
            'mobile' => 'required|string|max:25',
            'alternate_contact_number' => ['nullable', 'string', 'max:25', 'regex:/^[0-9+\s\-()]{7,25}$/'],
            'official_email' => 'required|email|max:150',
            'personal_email' => 'nullable|email|max:150',
            'current_address' => 'required|string|max:1000',
            'permanent_address' => 'required|string|max:1000',
            'highest_education' => 'required|string|max:100',
            'reference_2_name' => 'nullable|string|max:150',
            'has_work_experience' => 'nullable|boolean',

            // Medical & Nominee
            'medical_details' => $isSaparito ? 'required|string|max:2000' : 'nullable|string|max:2000',
            'nominee_name' => 'nullable|string|max:150',
            'nominee_relationship' => 'nullable|string|max:100',
            'nominee_contact_number' => ['nullable', 'string', 'max:25', 'regex:/^[0-9+\s\-()]{7,25}$/'],
            'nominee_address' => 'nullable|string|max:1000',

            // Statutory & Bank
            'aadhaar_number' => ['required', 'string', 'regex:/^[0-9\s]{12,16}$/'],
            'pan_number' => ['nullable', 'string', 'regex:/^[A-Z]{5}[0-9]{4}[A-Z]{1}$/i'],
            'bank_account_number' => 'nullable|string|max:50',
            'bank_ifsc_code' => 'nullable|string|max:20',

            // Document Uploads
            'passport_photo' => 'nullable|file|mimes:jpg,jpeg,png|max:5120',
            'digital_signature' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:5120',
            'aadhaar_card' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:5120',
            'pan_card' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:5120',
            'bank_passbook' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:5120',
            'cancelled_cheque' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:5120',
            'salary_slips' => 'nullable|file|mimes:pdf|max:5120',
            'candidate_id' => 'nullable|exists:candidates,id',
        ]);

        // Enforce mandatory documents only if not already provided via upload, session temp doc, or candidate record
        $validator->after(function ($validator) use ($request, $tempDocs, $candidate): void {
            $mandatoryDocs = [
                'passport_photo' => 'Passport Photograph',
                'digital_signature' => 'Digital Signature',
                'aadhaar_card' => 'Aadhaar Card Copy',
            ];

            foreach ($mandatoryDocs as $field => $label) {
                $hasNew = $request->hasFile($field);
                $hasTemp = ! empty($tempDocs[$field]['file_path']) && Storage::disk('local')->exists($tempDocs[$field]['file_path']);
                $hasCand = $candidate && $candidate->documents()->where('document_type', $field)->exists();

                if (! $hasNew && ! $hasTemp && ! $hasCand) {
                    $validator->errors()->add($field, "The {$label} is required.");
                }
            }
        });

        $validated = $validator->validate();

        $department = Department::findOrFail($validated['department_id']);

        $role = null;
        $designation = null;

        if (! empty($validated['role_id'])) {
            $role = Role::find($validated['role_id']);
            if ($role) {
                $designation = Designation::where('company_id', $company->id)->where('title', $role->name)->first()
                    ?? Designation::firstOrCreate(
                        ['company_id' => $company->id, 'title' => $role->name],
                        ['department_id' => $department->id, 'is_active' => true]
                    );
            }
        } elseif (! empty($validated['designation_id'])) {
            $designation = Designation::find($validated['designation_id']);
            if ($designation) {
                $role = Role::where('name', $designation->title)->first()
                    ?? Role::firstOrCreate(
                        ['name' => $designation->title, 'guard_name' => 'web'],
                        ['company_id' => null, 'description' => "Role for {$designation->title}"]
                    );
            }
        }

        if (! $role && ! $designation) {
            return redirect()->back()->withInput()->with('error', 'Please select a valid role.');
        }

        $employee = DB::transaction(function () use ($request, $validated, $company, $role, $designation, $department, $tempDocs): Employee {
            // Automatically generate unique sequential employee ID for this company
            $employeeCode = Employee::generateUniqueCode($company->id);

            // 1. Resolve or create associated Candidate record for seamless unified documents
            $candidate = null;
            if (! empty($validated['candidate_id'])) {
                $candidate = Candidate::find($validated['candidate_id']);
            }

            if (! $candidate) {
                $candidate = Candidate::create([
                    'company_id' => $company->id,
                    'first_name' => trim($validated['first_name']),
                    'last_name' => trim($validated['last_name'] ?? ''),
                    'email' => (! empty($validated['personal_email']) ? $validated['personal_email'] : null) ?: $validated['official_email'],
                    'mobile' => $validated['mobile'],
                    'alternate_contact_number' => $validated['alternate_contact_number'] ?? null,
                    'date_of_birth' => $validated['date_of_birth'],
                    'gender' => $validated['gender'],
                    'department_id' => $department->id,
                    'role_id' => $role?->id,
                    'designation_id' => $designation?->id,
                    'designation' => $role?->name ?? $designation?->title,
                    'employment_type' => $validated['employment_type'] ?? 'full_time',
                    'work_location' => $validated['work_location'] ?? 'Headquarters',
                    'tentative_joining_date' => $validated['date_of_joining'],
                    'actual_joining_date' => $validated['date_of_joining'],
                    'offered_ctc' => $validated['ctc'],
                    'has_work_experience' => $request->boolean('has_work_experience'),
                    'current_address' => $validated['current_address'],
                    'permanent_address' => $validated['permanent_address'],
                    'highest_education' => $validated['highest_education'],
                    'medical_details' => $validated['medical_details'] ?? null,
                    'reference_2_name' => $validated['reference_2_name'] ?? null,
                    'nominee_name' => $validated['nominee_name'] ?? null,
                    'nominee_relationship' => $validated['nominee_relationship'] ?? null,
                    'nominee_contact_number' => $validated['nominee_contact_number'] ?? null,
                    'nominee_address' => $validated['nominee_address'] ?? null,
                    'aadhaar_number' => preg_replace('/\s+/', '', $validated['aadhaar_number']),
                    'pan_number' => ! empty($validated['pan_number']) ? strtoupper(trim($validated['pan_number'])) : null,
                    'onboarding_status' => 'approved',
                    'current_stage' => 'joined',
                    'recruiter_id' => Auth::id(),
                ]);
            } else {
                $candidate->update([
                    'department_id' => $department->id,
                    'role_id' => $role?->id,
                    'designation_id' => $designation?->id,
                    'designation' => $role?->name ?? $designation?->title,
                    'onboarding_status' => 'approved',
                    'current_stage' => 'joined',
                    'actual_joining_date' => $validated['date_of_joining'],
                ]);
            }

            // 2. Handle File Uploads (both newly uploaded and retained from temporary session)
            $uploadFields = [
                'passport_photo' => ['title' => 'Passport Size Photograph', 'mandatory' => true],
                'digital_signature' => ['title' => 'Digital Signature', 'mandatory' => true],
                'aadhaar_card' => ['title' => 'Aadhaar Card', 'mandatory' => true],
                'pan_card' => ['title' => 'PAN Card', 'mandatory' => false],
                'bank_passbook' => ['title' => 'Bank Passbook / Cancelled Cheque', 'mandatory' => false],
                'cancelled_cheque' => ['title' => 'Cancelled Cheque', 'mandatory' => false],
                'salary_slips' => ['title' => 'Previous Salary Slips', 'mandatory' => false],
            ];

            foreach ($uploadFields as $field => $meta) {
                $storedPath = null;
                $originalName = null;
                $fileSizeBytes = 0;
                $fileMimeType = null;
                $isTemp = false;
                $tempPathToDelete = null;

                if ($request->hasFile($field)) {
                    $file = $request->file($field);
                    $filename = Str::random(32).'.'.$file->getClientOriginalExtension();
                    $storedPath = $file->storeAs("documents/{$company->id}/candidate_{$candidate->id}", $filename, 'local');
                    $originalName = $file->getClientOriginalName();
                    $fileSizeBytes = $file->getSize();
                    $fileMimeType = $file->getMimeType() ?: $file->getClientMimeType();
                } elseif (! empty($tempDocs[$field]['file_path']) && Storage::disk('local')->exists($tempDocs[$field]['file_path'])) {
                    $t = $tempDocs[$field];
                    $ext = pathinfo($t['file_name'] ?? $t['file_path'], PATHINFO_EXTENSION) ?: 'dat';
                    $filename = Str::random(32).'.'.$ext;
                    $storedPath = "documents/{$company->id}/candidate_{$candidate->id}/{$filename}";
                    Storage::disk('local')->copy($t['file_path'], $storedPath);
                    $originalName = $t['file_name'];
                    $fileSizeBytes = $t['file_size_bytes'];
                    $fileMimeType = $t['file_mime_type'];
                    $isTemp = true;
                    $tempPathToDelete = $t['file_path'];
                }

                if ($storedPath && $originalName) {
                    // Delete previous doc of this type if updating
                    $candidate->documents()->where('document_type', $field)->delete();

                    OnboardingDocument::create([
                        'company_id' => $company->id,
                        'candidate_id' => $candidate->id,
                        'document_type' => $field,
                        'title' => $meta['title'],
                        'is_mandatory' => $meta['mandatory'],
                        'file_path' => $storedPath,
                        'file_name' => $originalName,
                        'file_size_bytes' => $fileSizeBytes,
                        'file_mime_type' => $fileMimeType,
                        'status' => 'verified',
                        'verified_by' => Auth::id(),
                        'verified_at' => Carbon::now(),
                        'uploaded_at' => Carbon::now(),
                    ]);

                    if ($field === 'passport_photo') {
                        $candidate->update(['photo_path' => $storedPath]);
                    }

                    if ($isTemp && $tempPathToDelete && Storage::disk('local')->exists($tempPathToDelete)) {
                        Storage::disk('local')->delete($tempPathToDelete);
                    }
                }
            }

            // 3. Resolve Location and provision kiosk User account
            $primaryLocation = CompanyLocation::with('location')
                ->where('company_id', $company->id)
                ->where('is_primary', true)
                ->first()
                ?? CompanyLocation::with('location')->where('company_id', $company->id)->first();
            $locationId = ! empty($validated['location_id'])
                ? (int) $validated['location_id']
                : $primaryLocation?->location_id;
            $selectedLocation = $locationId ? Location::find($locationId) : null;

            $kioskUser = User::firstOrCreate(
                ['employee_code' => $employeeCode],
                [
                    'name' => trim($validated['first_name'].' '.($validated['last_name'] ?? '')),
                    'email' => trim($validated['official_email']),
                    'password' => Hash::make(User::DEFAULT_PORTAL_PASSWORD),
                    'must_change_password' => true,
                    'tenant_id' => $company->tenant_id,
                    'company_id' => $company->id,
                    'department_id' => $department->id,
                    'role' => 'employee',
                    'is_active' => true,
                ]
            );
            if ($company->tenant_id && ! $kioskUser->tenant_id) {
                $kioskUser->forceFill(['tenant_id' => $company->tenant_id])->save();
            }
            if (Schema::hasTable('company_user') && $company->tenant_id) {
                DB::table('company_user')->insertOrIgnore([
                    'tenant_id' => $company->tenant_id,
                    'company_id' => $company->id,
                    'user_id' => $kioskUser->id,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
            app(RolePermissionService::class)->syncLegacyRole($kioskUser);

            // 4. Create the Employee record
            $employeeRecord = Employee::create([
                'company_id' => $company->id,
                'candidate_id' => $candidate->id,
                'user_id' => $kioskUser->id,
                'location_id' => $locationId,
                'employee_code' => $employeeCode,
                'first_name' => trim($validated['first_name']),
                'last_name' => trim($validated['last_name'] ?? ''),
                'gender' => $validated['gender'],
                'date_of_birth' => $validated['date_of_birth'],
                'official_email' => trim($validated['official_email']),
                'personal_email' => ! empty($validated['personal_email']) ? trim($validated['personal_email']) : null,
                'mobile' => trim($validated['mobile']),
                'alternate_contact_number' => $validated['alternate_contact_number'] ?? null,
                'current_address' => $validated['current_address'],
                'permanent_address' => $validated['permanent_address'],
                'highest_education' => $validated['highest_education'],
                'department_id' => $department->id,
                'role_id' => $role?->id,
                'designation_id' => $designation?->id,
                'reporting_manager_id' => $validated['reporting_manager_id'] ?? null,
                'date_of_joining' => $validated['date_of_joining'],
                'ctc' => $validated['ctc'],
                'employment_type' => $validated['employment_type'] ?? 'full_time',
                'work_location' => $validated['work_location'] ?? ($selectedLocation?->name ?? 'Headquarters'),
                'has_work_experience' => $request->boolean('has_work_experience'),
                'employment_status' => $validated['employment_status'],
                'medical_details' => $validated['medical_details'] ?? null,
                'reference_2_name' => $validated['reference_2_name'] ?? null,
                'nominee_name' => $validated['nominee_name'] ?? null,
                'nominee_relationship' => $validated['nominee_relationship'] ?? null,
                'nominee_contact_number' => $validated['nominee_contact_number'] ?? null,
                'nominee_address' => $validated['nominee_address'] ?? null,
                'bank_account_number' => $validated['bank_account_number'] ?? null,
                'bank_ifsc_code' => ! empty($validated['bank_ifsc_code']) ? strtoupper(trim($validated['bank_ifsc_code'])) : null,
                'pan_number' => ! empty($validated['pan_number']) ? strtoupper(trim($validated['pan_number'])) : null,
                'aadhaar_number' => preg_replace('/\s+/', '', $validated['aadhaar_number']),
            ]);

            // 5. Auto-assign default shift
            $defaultShift = EmployeeShift::where('company_id', $company->id)
                ->where('is_active', true)
                ->when($locationId, fn ($q) => $q->where(fn ($sub) => $sub->where('location_id', $locationId)->orWhereNull('location_id')))
                ->orderByRaw('location_id IS NOT NULL DESC')
                ->first();

            if ($defaultShift) {
                EmployeeShiftAssignment::firstOrCreate(
                    [
                        'company_id' => $company->id,
                        'employee_id' => $employeeRecord->id,
                        'shift_id' => $defaultShift->id,
                        'effective_from' => $employeeRecord->date_of_joining ?? Carbon::today()->toDateString(),
                    ],
                    ['is_active' => true]
                );
            }

            return $employeeRecord;
        });

        session()->forget('temp_emp_docs');
        Storage::disk('local')->deleteDirectory("temp_uploads/{$sessionId}");

        return redirect()->route('employees.index', ['company_id' => $company->id])
            ->with('success', "🎉 Employee '{$employee->full_name}' ({$employee->employee_code}) enrolled successfully under {$company->name}! Portal login credentials generated (Email: {$employee->official_email} / ID: {$employee->employee_code}, Default Password: ".User::DEFAULT_PORTAL_PASSWORD.').');
    }

    /**
     * Stash uploaded document in temporary storage during employee creation.
     */
    public function tempUploadDocument(Request $request): JsonResponse
    {
        $this->authorize('create', Employee::class);

        $validated = $request->validate([
            'document_type' => 'required|string|in:passport_photo,digital_signature,aadhaar_card,pan_card,bank_passbook,cancelled_cheque,salary_slips',
            'file' => 'required|file|max:5120',
        ]);

        $docType = $validated['document_type'];
        $file = $request->file('file');

        $allowedExtensions = match ($docType) {
            'passport_photo' => ['jpg', 'jpeg', 'png'],
            'salary_slips' => ['pdf'],
            default => ['pdf', 'jpg', 'jpeg', 'png'],
        };

        $ext = strtolower($file->getClientOriginalExtension());
        if (! in_array($ext, $allowedExtensions)) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid file format. Allowed formats: '.strtoupper(implode(', ', $allowedExtensions)),
            ], 422);
        }

        $sessionId = session()->getId() ?: Str::random(16);
        $tempFilename = "{$docType}_".Str::random(24).'.'.$ext;
        $tempPath = $file->storeAs("temp_uploads/{$sessionId}", $tempFilename, 'local');

        $tempDocs = session('temp_emp_docs', []);
        if (! empty($tempDocs[$docType]['file_path']) && Storage::disk('local')->exists($tempDocs[$docType]['file_path'])) {
            Storage::disk('local')->delete($tempDocs[$docType]['file_path']);
        }

        $sizeFormatted = $file->getSize() >= 1048576
            ? number_format($file->getSize() / 1048576, 2).' MB'
            : number_format($file->getSize() / 1024, 1).' KB';

        $tempDocs[$docType] = [
            'file_path' => $tempPath,
            'file_name' => $file->getClientOriginalName(),
            'file_size_bytes' => $file->getSize(),
            'file_size_formatted' => $sizeFormatted,
            'file_mime_type' => $file->getMimeType() ?: $file->getClientMimeType(),
        ];

        session(['temp_emp_docs' => $tempDocs]);

        return response()->json([
            'success' => true,
            'document_type' => $docType,
            'file_name' => $file->getClientOriginalName(),
            'file_size_formatted' => $sizeFormatted,
        ]);
    }

    /**
     * Remove temporary document from session and storage.
     */
    public function tempRemoveDocument(Request $request): JsonResponse
    {
        $this->authorize('create', Employee::class);

        $docType = (string) $request->input('document_type');
        $tempDocs = session('temp_emp_docs', []);

        if (! empty($tempDocs[$docType])) {
            if (! empty($tempDocs[$docType]['file_path']) && Storage::disk('local')->exists($tempDocs[$docType]['file_path'])) {
                Storage::disk('local')->delete($tempDocs[$docType]['file_path']);
            }
            unset($tempDocs[$docType]);
            session(['temp_emp_docs' => $tempDocs]);
        }

        return response()->json(['success' => true]);
    }

    /**
     * Display the specified employee profile.
     */
    public function show(Employee $employee): View
    {
        $this->authorize('view', $employee);

        $employee->load(['company', 'department', 'designation', 'location', 'candidate.documents']);

        return view('employees.show', compact('employee'));
    }

    /**
     * Show the form for editing the specified employee.
     */
    public function edit(Employee $employee): View
    {
        $this->authorize('update', $employee);

        $employee->load(['company', 'department', 'role', 'designation', 'location', 'candidate.documents']);

        $departments = Department::where('company_id', $employee->company_id)
            ->where(function ($q) use ($employee): void {
                $q->where('is_active', true)
                    ->when($employee->department_id, fn ($sub) => $sub->orWhere('id', $employee->department_id));
            })
            ->orderBy('name')
            ->get();

        $locations = Location::query()
            ->whereHas('companies', function ($q) use ($employee): void {
                $q->where('companies.id', $employee->company_id)
                    ->where('company_locations.is_active', true);
            })
            ->where(function ($q) use ($employee): void {
                $q->where('is_active', true)
                    ->when($employee->location_id, fn ($sub) => $sub->orWhere('id', $employee->location_id));
            })
            ->orderBy('name')
            ->get();

        $reportingManagers = Employee::query()
            ->where('company_id', $employee->company_id)
            ->whereNotNull('user_id')
            ->where('id', '!=', $employee->id)
            ->whereHas('user', fn ($query) => $query->excludeSuperAdmins()
                ->whereColumn('users.company_id', 'employees.company_id'))
            ->where(function ($query) use ($employee): void {
                $query->where(function ($activeManagers): void {
                    $activeManagers->whereIn('employment_status', ['active', 'confirmed'])
                        ->whereHas('user', fn ($userQuery) => $userQuery->where('is_active', true));
                })->orWhere('user_id', $employee->reporting_manager_id);
            })
            ->orderBy('first_name')
            ->orderBy('last_name')
            ->get(['id', 'company_id', 'user_id', 'first_name', 'last_name', 'employee_code']);

        $currentUser = Auth::user();

        $roles = Role::query()
            ->when(! $currentUser?->isSuperAdmin(), fn ($q) => $q->where('name', '!=', PermissionCatalog::SUPER_ADMIN_ROLE))
            ->orderBy('name')
            ->get();

        $designations = $roles;

        return view('employees.edit', compact('employee', 'departments', 'locations', 'roles', 'designations', 'reportingManagers'));
    }

    /**
     * Update the specified employee in storage.
     */
    public function update(Request $request, Employee $employee): RedirectResponse
    {
        $this->authorize('update', $employee);

        $validated = $request->validate([
            'department_id' => ['required', Rule::exists('departments', 'id')->where('company_id', $employee->company_id)],
            'reporting_manager_id' => [
                'nullable',
                'integer',
                Rule::exists('employees', 'user_id')
                    ->where('company_id', $employee->company_id)
                    ->where(fn ($query) => $query->whereIn('employment_status', ['active', 'confirmed'])
                        ->orWhere('user_id', $employee->reporting_manager_id)),
                Rule::exists('users', 'id')
                    ->where('company_id', $employee->company_id)
                    ->where(fn ($query) => $query->where('is_active', true)
                        ->orWhere('id', $employee->reporting_manager_id)),
            ],
            'role_id' => 'nullable|exists:roles,id',
            'designation_id' => ['nullable', Rule::exists('designations', 'id')->where('company_id', $employee->company_id)],
            'location_id' => [
                'nullable',
                Rule::exists('company_locations', 'location_id')->where('company_id', $employee->company_id),
            ],
            'first_name' => 'required|string|max:100',
            'last_name' => 'nullable|string|max:100',
            'gender' => 'required|in:Male,Female,Other',
            'date_of_birth' => 'required|date|before:today',
            'mobile' => 'required|string|max:25',
            'alternate_contact_number' => ['nullable', 'string', 'max:25', 'regex:/^[0-9+\s\-()]{7,25}$/'],
            'official_email' => 'required|email|max:150',
            'personal_email' => 'nullable|email|max:150',
            'date_of_joining' => 'required|date',
            'employment_type' => 'nullable|string|max:50',
            'work_location' => 'nullable|string|max:150',
            'ctc' => 'required|numeric|min:0',
            'employment_status' => 'required|in:probation,active,confirmed,notice_period,resigned,relieved,terminated',
            'current_address' => 'required|string|max:1000',
            'permanent_address' => 'required|string|max:1000',
            'highest_education' => 'required|string|max:100',
            'reference_2_name' => 'nullable|string|max:150',
            'medical_details' => 'nullable|string|max:2000',
            'nominee_name' => 'nullable|string|max:150',
            'nominee_relationship' => 'nullable|string|max:100',
            'nominee_contact_number' => ['nullable', 'string', 'max:25', 'regex:/^[0-9+\s\-()]{7,25}$/'],
            'nominee_address' => 'nullable|string|max:1000',
            'bank_account_number' => 'nullable|string|max:50',
            'bank_ifsc_code' => 'nullable|string|max:20',
            'pan_number' => ['nullable', 'string', 'regex:/^[A-Z]{5}[0-9]{4}[A-Z]{1}$/i'],
            'aadhaar_number' => ['required', 'string', 'regex:/^[0-9\s]{12,16}$/'],
        ]);

        $department = Department::findOrFail($validated['department_id']);

        $role = null;
        $designation = null;

        if (! empty($validated['role_id'])) {
            $role = Role::find($validated['role_id']);
            if ($role) {
                $designation = Designation::where('company_id', $employee->company_id)->where('title', $role->name)->first()
                    ?? Designation::firstOrCreate(
                        ['company_id' => $employee->company_id, 'title' => $role->name],
                        ['department_id' => $department->id, 'is_active' => true]
                    );
            }
        } elseif (! empty($validated['designation_id'])) {
            $designation = Designation::find($validated['designation_id']);
            if ($designation) {
                $role = Role::where('name', $designation->title)->first()
                    ?? Role::firstOrCreate(
                        ['name' => $designation->title, 'guard_name' => 'web'],
                        ['company_id' => null, 'description' => "Role for {$designation->title}"]
                    );
            }
        }

        DB::transaction(function () use ($request, $employee, $validated, $role, $designation, $department): void {
            $locationId = $request->has('location_id')
                ? (! empty($validated['location_id']) ? (int) $validated['location_id'] : null)
                : $employee->location_id;

            $employee->update([
                'department_id' => $department->id,
                'role_id' => $role?->id,
                'designation_id' => $designation?->id,
                'reporting_manager_id' => array_key_exists('reporting_manager_id', $validated)
                    ? $validated['reporting_manager_id']
                    : $employee->reporting_manager_id,
                'location_id' => $locationId,
                'first_name' => trim($validated['first_name']),
                'last_name' => trim($validated['last_name'] ?? ''),
                'gender' => $validated['gender'],
                'date_of_birth' => $validated['date_of_birth'],
                'mobile' => trim($validated['mobile']),
                'alternate_contact_number' => $validated['alternate_contact_number'] ?? null,
                'official_email' => trim($validated['official_email']),
                'personal_email' => ! empty($validated['personal_email']) ? trim($validated['personal_email']) : null,
                'date_of_joining' => $validated['date_of_joining'],
                'employment_type' => $validated['employment_type'] ?? 'full_time',
                'work_location' => $validated['work_location'] ?? 'Headquarters',
                'ctc' => $validated['ctc'],
                'employment_status' => $validated['employment_status'],
                'current_address' => $validated['current_address'],
                'permanent_address' => $validated['permanent_address'],
                'highest_education' => $validated['highest_education'],
                'reference_2_name' => $validated['reference_2_name'] ?? null,
                'medical_details' => $validated['medical_details'] ?? null,
                'nominee_name' => $validated['nominee_name'] ?? null,
                'nominee_relationship' => $validated['nominee_relationship'] ?? null,
                'nominee_contact_number' => $validated['nominee_contact_number'] ?? null,
                'nominee_address' => $validated['nominee_address'] ?? null,
                'bank_account_number' => $validated['bank_account_number'] ?? null,
                'bank_ifsc_code' => ! empty($validated['bank_ifsc_code']) ? strtoupper(trim($validated['bank_ifsc_code'])) : null,
                'pan_number' => ! empty($validated['pan_number']) ? strtoupper(trim($validated['pan_number'])) : null,
                'aadhaar_number' => preg_replace('/\s+/', '', $validated['aadhaar_number']),
            ]);

            if ($employee->candidate) {
                $employee->candidate->update([
                    'department_id' => $department->id,
                    'role_id' => $role?->id,
                    'designation_id' => $designation?->id,
                    'designation' => $role?->name ?? $designation?->title,
                    'first_name' => $employee->first_name,
                    'last_name' => $employee->last_name,
                    'mobile' => $employee->mobile,
                    'actual_joining_date' => $employee->date_of_joining,
                    'offered_ctc' => $employee->ctc,
                ]);
            }
        });

        return redirect()->route('employees.show', $employee)
            ->with('success', "Employee '{$employee->full_name}' details updated successfully.");
    }

    /**
     * Update employment status directly.
     */
    public function updateStatus(Request $request, Employee $employee): RedirectResponse
    {
        $this->authorize('update', $employee);

        $newStatus = $request->input('status') ?: $request->input('employment_status');
        $request->merge(['status' => $newStatus]);

        $validated = $request->validate([
            'status' => 'required|in:probation,active,confirmed,notice_period,resigned,relieved,terminated',
        ]);

        $employee->update(['employment_status' => $validated['status']]);

        return redirect()->back()
            ->with('success', "Employment status for '{$employee->full_name}' updated to '{$employee->status_label}'.");
    }

    /**
     * Remove the specified employee from storage.
     */
    public function destroy(Employee $employee): RedirectResponse
    {
        $this->authorize('delete', $employee);

        $name = $employee->full_name;
        $code = $employee->employee_code;

        DB::transaction(function () use ($employee): void {
            $linkedCandidate = $employee->candidate;
            $linkedUser = $employee->user;

            $employee->delete();

            if ($linkedCandidate) {
                $linkedCandidate->update([
                    'current_stage' => 'employee_deleted',
                ]);
            }

            if (
                $linkedUser
                && $linkedUser->role === 'employee'
                && ! $linkedUser->isTenantAdmin()
                && ! $linkedUser->isSuperAdmin()
                && ! $linkedUser->isHrManager()
            ) {
                $linkedUser->forceFill([
                    'is_active' => false,
                    'employee_code' => null,
                ])->save();
            }
        });

        return redirect()->route('employees.index')
            ->with('success', "Employee '{$name}' (ID: {$code}) was permanently removed.");
    }

    /**
     * Download completed employee joining form as PDF.
     */
    public function downloadJoiningForm(Request $request, Employee $employee): Response|RedirectResponse
    {
        $this->authorize('view', $employee);

        if ($request->query('format') === 'html') {
            return response($this->pdfService->renderHtml($employee), 200, [
                'Content-Type' => 'text/html; charset=UTF-8',
            ]);
        }

        try {
            $pdfContent = $this->pdfService->generatePdf($employee);
            $filename = $this->pdfService->getPdfFilename($employee);

            return response($pdfContent, 200, [
                'Content-Type' => 'application/pdf',
                'Content-Disposition' => "attachment; filename=\"{$filename}\"",
                'Content-Length' => strlen($pdfContent),
                'Cache-Control' => 'no-cache, private',
            ]);
        } catch (\Throwable $e) {
            // Fallback to printable HTML if headless Chromium binary is unavailable
            return response($this->pdfService->renderHtml($employee), 200, [
                'Content-Type' => 'text/html; charset=UTF-8',
            ]);
        }
    }

    /**
     * Download all uploaded documents for the employee as a ZIP archive.
     */
    public function downloadAllDocuments(Employee $employee): BinaryFileResponse|RedirectResponse
    {
        $this->authorize('view', $employee);

        $documents = $employee->candidate ? $employee->candidate->documents : collect();

        if ($documents->isEmpty()) {
            return redirect()->back()->with('error', 'No uploaded documents found for this employee.');
        }

        $zipDir = storage_path('app/temp');
        if (! file_exists($zipDir)) {
            mkdir($zipDir, 0755, true);
        }

        $safeCode = preg_replace('/[^A-Za-z0-9]+/', '_', (string) $employee->employee_code);
        $zipPath = "{$zipDir}/documents_{$safeCode}_".time().'.zip';

        $zip = new ZipArchive;
        if ($zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            return redirect()->back()->with('error', 'Unable to create documents ZIP file.');
        }

        foreach ($documents as $doc) {
            $path = storage_path('app/'.$doc->file_path);
            if (file_exists($path)) {
                $ext = pathinfo($path, PATHINFO_EXTENSION);
                $entryName = Str::slug($doc->document_type).'_'.Str::slug($employee->full_name).'.'.$ext;
                $zip->addFile($path, $entryName);
            }
        }

        $zip->close();

        return response()->download($zipPath, "Documents_{$safeCode}.zip")->deleteFileAfterSend(true);
    }

    /**
     * Convert an approved onboarding candidate into an active employee without retyping data.
     */
    public function convertCandidate(Request $request, Candidate $candidate): RedirectResponse
    {
        $this->authorize('create', Employee::class);

        $employee = Employee::createFromCandidate($candidate);

        return redirect()->route('employees.show', $employee)
            ->with('success', "🎉 Candidate '{$candidate->full_name}' was converted into Employee {$employee->employee_code}! Login credentials generated (Email: {$employee->official_email} / ID: {$employee->employee_code}, Default Password: ".User::DEFAULT_PORTAL_PASSWORD.').');
    }

    /**
     * Export employee listing as Excel (.xls) or CSV.
     */
    public function export(Request $request): StreamedResponse|Response
    {
        $this->authorize('export', Employee::class);

        $currentUser = Auth::user();
        $context = app(CompanyContext::class);
        $accessibleIds = $currentUser->isSuperAdmin()
            ? Company::where('is_active', true)->pluck('id')->all()
            : $context->accessibleCompanyIds();
        $requestedCompanyId = is_numeric($request->query('company_id')) ? (int) $request->query('company_id') : null;
        $effectiveIds = $currentUser->isSuperAdmin()
            ? ($requestedCompanyId ? [$requestedCompanyId] : $accessibleIds)
            : $context->filterCompanyIds($requestedCompanyId);
        $format = strtolower($request->query('format', 'csv'));

        $query = Employee::query()
            ->with(['company', 'department', 'role', 'designation'])
            ->whereIn('company_id', $effectiveIds);

        if ($request->filled('search')) {
            $s = $request->query('search');
            $query->where(function ($q) use ($s): void {
                $q->where('first_name', 'like', "%{$s}%")
                    ->orWhere('last_name', 'like', "%{$s}%")
                    ->orWhere('employee_code', 'like', "%{$s}%")
                    ->orWhere('mobile', 'like', "%{$s}%")
                    ->orWhere('official_email', 'like', "%{$s}%");
            });
        }

        if ($request->filled('department_id')) {
            $query->where('department_id', $request->query('department_id'));
        }
        if ($request->filled('role_id')) {
            $rId = $request->query('role_id');
            $query->where(function ($q) use ($rId): void {
                $q->where('role_id', $rId)->orWhere('designation_id', $rId);
            });
        } elseif ($request->filled('designation_id')) {
            $dId = $request->query('designation_id');
            $query->where(function ($q) use ($dId): void {
                $q->where('role_id', $dId)->orWhere('designation_id', $dId);
            });
        }
        if ($request->filled('status') && $request->query('status') !== 'all') {
            $query->where('employment_status', $request->query('status'));
        }

        $employees = $query->orderBy('date_of_joining', 'desc')->get();
        $filename = 'employees_export_'.date('Ymd_His');

        $headers = [
            'Employee Code',
            'Full Name',
            'Company',
            'Department',
            'Role',
            'Official Email',
            'Personal Email',
            'Mobile',
            'Date of Joining',
            'Employment Status',
            'Employment Type',
            'Work Location',
            'Annual CTC',
            'Aadhaar Masked',
            'PAN Masked',
        ];

        if ($format === 'excel' || $format === 'xls') {
            $html = '<html xmlns:x="urn:schemas-microsoft-com:office:excel">';
            $html .= '<head><meta charset="utf-8"></head><body><table border="1">';
            $html .= '<tr style="background:#2563eb;color:#ffffff;font-weight:bold;">';
            foreach ($headers as $h) {
                $html .= '<th>'.htmlspecialchars($h).'</th>';
            }
            $html .= '</tr>';

            foreach ($employees as $emp) {
                $html .= '<tr>';
                $html .= '<td>'.htmlspecialchars($emp->employee_code).'</td>';
                $html .= '<td>'.htmlspecialchars($emp->full_name).'</td>';
                $html .= '<td>'.htmlspecialchars($emp->company?->name ?? '—').'</td>';
                $html .= '<td>'.htmlspecialchars($emp->department_name).'</td>';
                $html .= '<td>'.htmlspecialchars($emp->role_name).'</td>';
                $html .= '<td>'.htmlspecialchars($emp->official_email).'</td>';
                $html .= '<td>'.htmlspecialchars($emp->personal_email ?? '—').'</td>';
                $html .= '<td>'.htmlspecialchars($emp->mobile).'</td>';
                $html .= '<td>'.($emp->date_of_joining ? $emp->date_of_joining->format('d-m-Y') : '—').'</td>';
                $html .= '<td>'.htmlspecialchars($emp->status_label).'</td>';
                $html .= '<td>'.htmlspecialchars(ucwords(str_replace('_', ' ', $emp->employment_type ?? 'Full Time'))).'</td>';
                $html .= '<td>'.htmlspecialchars($emp->work_location ?? 'Headquarters').'</td>';
                $html .= '<td>₹ '.number_format((float) ($emp->ctc ?? 0), 2).'</td>';
                $html .= '<td>'.htmlspecialchars($emp->masked_aadhaar).'</td>';
                $html .= '<td>'.htmlspecialchars($emp->masked_pan).'</td>';
                $html .= '</tr>';
            }
            $html .= '</table></body></html>';

            return response($html, 200, [
                'Content-Type' => 'application/vnd.ms-excel; charset=UTF-8',
                'Content-Disposition' => "attachment; filename=\"{$filename}.xls\"",
            ]);
        }

        // CSV export via streaming
        return response()->stream(function () use ($headers, $employees): void {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, $headers);

            foreach ($employees as $emp) {
                fputcsv($handle, [
                    $emp->employee_code,
                    $emp->full_name,
                    $emp->company?->name ?? '—',
                    $emp->department_name,
                    $emp->role_name,
                    $emp->official_email,
                    $emp->personal_email ?? '—',
                    $emp->mobile,
                    $emp->date_of_joining ? $emp->date_of_joining->format('d-m-Y') : '—',
                    $emp->status_label,
                    ucwords(str_replace('_', ' ', $emp->employment_type ?? 'Full Time')),
                    $emp->work_location ?? 'Headquarters',
                    $emp->ctc,
                    $emp->masked_aadhaar,
                    $emp->masked_pan,
                ]);
            }

            fclose($handle);
        }, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}.csv\"",
        ]);
    }
}
