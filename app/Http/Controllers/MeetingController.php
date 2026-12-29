<?php

namespace App\Http\Controllers;

use App\Models\Company;
use App\Models\Department;
use App\Models\Employee;
use App\Models\Meeting;
use App\Models\User;
use App\Support\CompanyContext;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class MeetingController extends Controller
{
    /**
     * Display Meeting Register listing scoped by user's role, department, and permissions.
     */
    public function index(Request $request): View
    {
        $this->authorize('viewAny', Meeting::class);

        $user = Auth::user();
        $employee = $user->resolvedEmployee();
        $context = app(CompanyContext::class);

        $canViewAll = Gate::allows('viewAll', Meeting::class);
        $canViewTeam = Gate::allows('viewTeam', Meeting::class);
        $canCreate = Gate::allows('create', Meeting::class);

        $defaultScope = match (true) {
            $canViewAll => 'all',
            $canViewTeam && ! $user->isInSalesDepartment() => 'team',
            $employee !== null => 'my',
            $canViewTeam => 'team',
            default => 'all',
        };

        $scope = (string) $request->query('scope', $defaultScope);
        if (! in_array($scope, ['my', 'team', 'all'], true)) {
            $scope = $defaultScope;
        }

        if ($scope === 'all' && ! $canViewAll) {
            abort(403, 'You are not authorized to view all meeting records.');
        }

        if ($scope === 'team' && ! $canViewTeam) {
            abort(403, 'You are not authorized to view team meeting records.');
        }

        if ($scope === 'my' && ! $employee && ! $canViewAll && ! $canViewTeam) {
            abort(403, 'Employee profile is required to view personal meeting records.');
        }

        $accessibleCompanyIds = $user->isSuperAdmin()
            ? Company::where('is_active', true)->pluck('id')->all()
            : $context->accessibleCompanyIds();

        $rawCompanyId = $request->query('company_id');
        $requestedCompanyId = is_numeric($rawCompanyId) ? (int) $rawCompanyId : null;
        $effectiveCompanyIds = $user->isSuperAdmin()
            ? ($requestedCompanyId ? [$requestedCompanyId] : $accessibleCompanyIds)
            : $context->filterCompanyIds($requestedCompanyId);

        $query = Meeting::query()
            ->with(['employee.department', 'company', 'department', 'reportingManager'])
            ->when($effectiveCompanyIds !== [], fn ($q) => $q->whereIn('company_id', $effectiveCompanyIds))
            ->when($effectiveCompanyIds === [] && ! $user->isSuperAdmin(), fn ($q) => $q->whereRaw('1 = 0'));

        if ($scope === 'my') {
            $query->where('employee_id', $employee?->id ?? 0);
        } elseif ($scope === 'team' && ! $canViewAll) {
            $query->where(function ($subQuery) use ($user): void {
                $subQuery->where('reporting_manager_id', $user->id)
                    ->orWhereHas('employee', fn ($empQ) => $empQ->where('reporting_manager_id', $user->id));
            });
        }

        $clientFilter = trim((string) $request->query('client_name', ''));
        $employeeFilter = $request->filled('employee_id') ? (int) $request->query('employee_id') : null;
        $departmentFilter = $request->filled('department_id') ? (int) $request->query('department_id') : null;
        $managerFilter = $request->filled('reporting_manager_id') ? (int) $request->query('reporting_manager_id') : null;
        $dateFilter = $request->query('meeting_date');

        if ($clientFilter !== '') {
            $query->where(function ($sub) use ($clientFilter): void {
                $sub->where('client_name', 'like', "%{$clientFilter}%")
                    ->orWhere('subject', 'like', "%{$clientFilter}%");
            });
        }

        if ($employeeFilter && ($scope === 'all' || $scope === 'team')) {
            $query->where('employee_id', $employeeFilter);
        }

        if ($departmentFilter && $scope === 'all') {
            $query->where('department_id', $departmentFilter);
        }

        if ($managerFilter && $scope === 'all') {
            $query->where('reporting_manager_id', $managerFilter);
        }

        if (! empty($dateFilter)) {
            $query->whereDate('meeting_date', $dateFilter);
        }

        $metricsQuery = clone $query;
        $metrics = [
            'total_meetings' => (clone $metricsQuery)->count(),
            'today_meetings' => (clone $metricsQuery)->whereDate('meeting_date', Carbon::today())->count(),
            'unique_clients' => (clone $metricsQuery)->distinct()->count('client_name'),
        ];

        $meetings = $query
            ->orderByDesc('meeting_date')
            ->orderByDesc('from_time')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        $companies = $accessibleCompanyIds !== []
            ? Company::whereIn('id', $accessibleCompanyIds)->where('is_active', true)->orderByDesc('is_default')->orderBy('name')->get()
            : collect();

        $filterEmployees = collect();
        $filterDepartments = collect();
        $filterManagers = collect();

        if ($scope === 'all') {
            $filterEmployees = Employee::query()
                ->whereIn('company_id', $effectiveCompanyIds !== [] ? $effectiveCompanyIds : [0])
                ->orderBy('first_name')
                ->orderBy('last_name')
                ->get(['id', 'first_name', 'last_name', 'employee_code']);

            $filterDepartments = Department::query()
                ->whereIn('company_id', $effectiveCompanyIds !== [] ? $effectiveCompanyIds : [0])
                ->orderBy('name')
                ->get(['id', 'name']);

            $managerIds = Employee::query()
                ->whereIn('company_id', $effectiveCompanyIds !== [] ? $effectiveCompanyIds : [0])
                ->whereNotNull('reporting_manager_id')
                ->distinct()
                ->pluck('reporting_manager_id');

            $filterManagers = $managerIds->isNotEmpty()
                ? User::query()->excludeSuperAdmins()->whereIn('id', $managerIds)->orderBy('name')->get(['id', 'name'])
                : collect();
        } elseif ($scope === 'team') {
            $filterEmployees = Employee::query()
                ->whereIn('company_id', $effectiveCompanyIds !== [] ? $effectiveCompanyIds : [0])
                ->where('reporting_manager_id', $user->id)
                ->orderBy('first_name')
                ->orderBy('last_name')
                ->get(['id', 'first_name', 'last_name', 'employee_code']);
        }

        return view('meetings.index', [
            'meetings' => $meetings,
            'metrics' => $metrics,
            'scope' => $scope,
            'canViewAll' => $canViewAll,
            'canViewTeam' => $canViewTeam,
            'canCreate' => $canCreate,
            'hasEmployeeProfile' => $employee !== null,
            'companies' => $companies,
            'employees' => $filterEmployees,
            'departments' => $filterDepartments,
            'managers' => $filterManagers,
            'filters' => [
                'company_id' => $requestedCompanyId,
                'employee_id' => $employeeFilter,
                'department_id' => $departmentFilter,
                'reporting_manager_id' => $managerFilter,
                'client_name' => $clientFilter,
                'meeting_date' => $dateFilter,
            ],
        ]);
    }

    /**
     * Show the Meeting Registration form for the authenticated employee.
     */
    public function create(): View
    {
        $this->authorize('create', Meeting::class);

        $user = Auth::user();
        $employee = $user->resolvedEmployee();
        abort_unless($employee !== null, 403, 'An active employee profile is required to register meetings.');

        $employee->load(['department', 'company']);

        return view('meetings.create', [
            'employee' => $employee,
            'todayDate' => Carbon::today()->toDateString(),
            'submissionToken' => (string) Str::uuid(),
        ]);
    }

    /**
     * Store a newly registered sales meeting with selfie and GPS location.
     */
    public function store(Request $request): RedirectResponse
    {
        $this->authorize('create', Meeting::class);

        $user = Auth::user();
        $employee = $user->resolvedEmployee();
        abort_unless($employee !== null, 403, 'An active employee profile is required to register meetings.');

        $validated = $request->validate([
            'client_name' => ['required', 'string', 'max:200'],
            'from_time' => ['required', 'date_format:H:i'],
            'to_time' => ['required', 'date_format:H:i', 'after:from_time'],
            'subject' => ['required', 'string', 'max:255'],
            'minutes_of_meeting' => ['required', 'string', 'max:10000'],
            'selfie_base64' => ['required', 'string'],
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'location_address' => ['nullable', 'string', 'max:1000'],
            'submission_token' => ['nullable', 'string', 'max:64'],
        ], [
            'to_time.after' => 'To Time must be later than From Time.',
            'selfie_base64.required' => 'Please capture a live selfie using your device camera before submitting.',
            'latitude.required' => 'Current GPS location could not be captured. Please allow location access and retry.',
            'longitude.required' => 'Current GPS location could not be captured. Please allow location access and retry.',
        ]);

        $todayDate = Carbon::today()->toDateString();
        $token = ! empty($validated['submission_token']) ? trim((string) $validated['submission_token']) : null;

        if ($token) {
            $alreadySubmitted = Meeting::query()
                ->where('company_id', $employee->company_id)
                ->where('employee_id', $employee->id)
                ->where('submission_token', $token)
                ->first();

            if ($alreadySubmitted) {
                return redirect()->route('meetings.show', $alreadySubmitted)
                    ->with('info', 'This meeting submission was already recorded.');
            }
        }

        $duplicateSlot = Meeting::query()
            ->where('company_id', $employee->company_id)
            ->where('employee_id', $employee->id)
            ->whereDate('meeting_date', $todayDate)
            ->where('client_name', trim($validated['client_name']))
            ->where('from_time', $validated['from_time'])
            ->where('to_time', $validated['to_time'])
            ->first();

        if ($duplicateSlot) {
            throw ValidationException::withMessages([
                'client_name' => 'A meeting with this client and timing has already been registered for today.',
            ]);
        }

        $selfiePath = $this->storeSelfieImage($employee, $validated['selfie_base64']);

        $address = trim((string) ($validated['location_address'] ?? ''));
        if ($address === '') {
            $latFormatted = number_format((float) $validated['latitude'], 6);
            $lngFormatted = number_format((float) $validated['longitude'], 6);
            $address = "GPS Coordinates: {$latFormatted}, {$lngFormatted}";
        }

        $meeting = DB::transaction(function () use ($employee, $validated, $todayDate, $selfiePath, $address, $token): Meeting {
            return Meeting::create([
                'company_id' => $employee->company_id,
                'employee_id' => $employee->id,
                'department_id' => $employee->department_id,
                'reporting_manager_id' => $employee->reporting_manager_id,
                'meeting_date' => $todayDate,
                'client_name' => trim($validated['client_name']),
                'from_time' => $validated['from_time'],
                'to_time' => $validated['to_time'],
                'subject' => trim($validated['subject']),
                'minutes_of_meeting' => trim($validated['minutes_of_meeting']),
                'selfie_path' => $selfiePath,
                'latitude' => round((float) $validated['latitude'], 7),
                'longitude' => round((float) $validated['longitude'], 7),
                'location_address' => $address,
                'submission_token' => $token,
            ]);
        });

        return redirect()->route('meetings.show', $meeting)
            ->with('success', 'Meeting registered successfully.');
    }

    /**
     * Display full details for a single registered meeting.
     */
    public function show(Meeting $meeting): View
    {
        $this->authorize('view', $meeting);

        $meeting->load(['employee.department', 'company', 'department', 'reportingManager']);

        return view('meetings.show', [
            'meeting' => $meeting,
        ]);
    }

    /**
     * Securely stream the private meeting selfie photograph.
     */
    public function viewPhoto(Meeting $meeting): BinaryFileResponse
    {
        $this->authorize('view', $meeting);

        if (! $meeting->selfie_path || ! Storage::disk('local')->exists($meeting->selfie_path)) {
            abort(404, 'Meeting selfie photograph not found.');
        }

        $mimeType = Storage::disk('local')->mimeType($meeting->selfie_path) ?: 'image/jpeg';

        return response()->file(Storage::disk('local')->path($meeting->selfie_path), [
            'Content-Type' => $mimeType,
            'Cache-Control' => 'private, no-cache, must-revalidate',
        ]);
    }

    /**
     * Decode and persist a base64-encoded selfie snapshot safely onto private storage.
     */
    private function storeSelfieImage(Employee $employee, string $base64Input): string
    {
        $extension = 'jpg';
        $payload = trim($base64Input);

        if (preg_match('/^data:image\/(jpeg|jpg|png|webp);base64,(.+)$/is', $payload, $matches)) {
            $ext = strtolower($matches[1]);
            $extension = $ext === 'jpeg' ? 'jpg' : $ext;
            $payload = $matches[2];
        }

        $binary = base64_decode(str_replace(' ', '+', $payload), true);
        if ($binary === false || strlen($binary) < 32) {
            throw ValidationException::withMessages([
                'selfie_base64' => 'Captured selfie image is invalid or corrupted. Please retake your selfie.',
            ]);
        }

        $directory = sprintf('meetings/%d/%s', $employee->company_id, Carbon::today()->format('Y-m-d'));
        $filename = sprintf('%s_%s.%s', $employee->employee_code ?: 'emp_'.$employee->id, Str::random(12), $extension);
        $path = "{$directory}/{$filename}";

        Storage::disk('local')->put($path, $binary);

        return $path;
    }
}
