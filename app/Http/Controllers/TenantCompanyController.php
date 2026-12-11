<?php

namespace App\Http\Controllers;

use App\Models\Company;
use App\Models\Department;
use App\Models\Designation;
use App\Models\Scopes\CompanyScope;
use App\Models\Tenant;
use App\Models\User;
use App\Services\RolePermissionService;
use App\Support\CompanyContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

class TenantCompanyController extends Controller
{
    public function __construct(private RolePermissionService $rolePermissionService) {}

    public function index(): View
    {
        $user = Auth::user();
        $tenant = $this->tenantFor($user);
        $this->authorizeCompanyManagement($user, $tenant);

        $companies = $tenant->companies()
            ->withCount([
                'users',
                'employees' => fn ($query) => $query->withoutGlobalScope(CompanyScope::class),
            ])
            ->orderByDesc('is_default')
            ->orderBy('name')
            ->get();
        $activeCompanyId = app(CompanyContext::class)->companyId();

        return view('tenant.companies.index', compact('tenant', 'companies', 'activeCompanyId'));
    }

    public function create(): View
    {
        $user = Auth::user();
        $tenant = $this->tenantFor($user);
        $this->authorizeCompanyManagement($user, $tenant);

        return view('tenant.companies.form', ['tenant' => $tenant, 'company' => new Company]);
    }

    public function store(Request $request): RedirectResponse
    {
        $user = Auth::user();
        $tenant = $this->tenantFor($user);
        $this->authorizeCompanyManagement($user, $tenant);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'official_email' => ['required', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
            'website' => ['nullable', 'url', 'max:255'],
            'address' => ['nullable', 'string', 'max:2000'],
            'city' => ['nullable', 'string', 'max:100'],
            'state' => ['nullable', 'string', 'max:100'],
            'country' => ['required', 'string', 'max:100'],
            'tax_identifier' => ['nullable', 'string', 'max:100'],
        ]);

        DB::transaction(function () use ($validated, $tenant): void {
            $slug = Str::slug($validated['name']);
            $baseSlug = $slug;
            $suffix = 2;
            while (Company::query()->where('slug', $slug)->exists()) {
                $slug = $baseSlug.'-'.$suffix++;
            }

            $company = $tenant->companies()->create([
                ...$validated,
                'slug' => $slug,
                'subdomain' => $slug,
                'is_active' => true,
                'is_default' => false,
            ]);

            $sourceCompanyId = app(CompanyContext::class)->permissionTeamId()
                ?? (Auth::user()->company_id ? (int) Auth::user()->company_id : null);
            if ($sourceCompanyId) {
                $this->rolePermissionService->copyUserTeamAssignments(
                    Auth::user(),
                    $sourceCompanyId,
                    (int) $company->id,
                    (int) $tenant->id,
                );
            }

            $engineering = new Department([
                'company_id' => $company->id,
                'name' => 'Engineering',
                'code' => 'ENG',
                'is_active' => true,
            ]);
            $engineering->forceFill(['tenant_id' => $tenant->id]);
            $engineering->saveQuietly();

            $designation = new Designation([
                'company_id' => $company->id,
                'department_id' => $engineering->id,
                'title' => 'Software Engineer',
                'code' => 'SE',
                'is_active' => true,
            ]);
            $designation->forceFill(['tenant_id' => $tenant->id]);
            $designation->saveQuietly();
        });

        return redirect()->route('tenant.companies.index')->with('success', 'Company created successfully.');
    }

    public function edit(Company $company): View
    {
        $user = Auth::user();
        $tenant = $this->tenantFor($user);
        $this->authorizeCompanyManagement($user, $tenant);
        $this->ensureCompanyBelongsToTenant($company, $tenant);

        return view('tenant.companies.form', compact('tenant', 'company'));
    }

    public function update(Request $request, Company $company): RedirectResponse
    {
        $user = Auth::user();
        $tenant = $this->tenantFor($user);
        $this->authorizeCompanyManagement($user, $tenant);
        $this->ensureCompanyBelongsToTenant($company, $tenant);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'official_email' => ['required', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
            'website' => ['nullable', 'url', 'max:255'],
            'address' => ['nullable', 'string', 'max:2000'],
            'city' => ['nullable', 'string', 'max:100'],
            'state' => ['nullable', 'string', 'max:100'],
            'country' => ['required', 'string', 'max:100'],
            'tax_identifier' => ['nullable', 'string', 'max:100'],
        ]);

        $company->update($validated);

        return redirect()->route('tenant.companies.index')->with('success', 'Company details updated.');
    }

    public function toggleStatus(Company $company): RedirectResponse
    {
        $user = Auth::user();
        $tenant = $this->tenantFor($user);
        $this->authorizeCompanyManagement($user, $tenant);
        $this->ensureCompanyBelongsToTenant($company, $tenant);

        if ($company->is_default && $company->is_active) {
            return back()->with('error', 'The default company cannot be deactivated.');
        }

        $company->update(['is_active' => ! $company->is_active]);

        return back()->with('success', 'Company status updated.');
    }

    public function switch(Request $request, Company $company): RedirectResponse
    {
        $user = Auth::user();
        $tenant = $this->tenantFor($user);
        $this->ensureCompanyBelongsToTenant($company, $tenant);

        abort_unless($company->is_active, 404);
        abort_unless($tenant->allow_multiple_companies || $company->is_default, 404);

        $hasMembership = $user->canAccessAllTenantCompanies()
            || (int) $user->company_id === (int) $company->id
            || $user->authorizedCompanies()->where('companies.id', $company->id)->exists();

        abort_unless($hasMembership, 404);

        $request->session()->put('active_company_id', (int) $company->id);

        return redirect()->route('dashboard')->with('success', 'Active company changed to '.$company->name.'.');
    }

    public function switchAll(Request $request): RedirectResponse
    {
        $user = Auth::user();
        $tenant = $this->tenantFor($user);

        abort_unless($tenant->allow_multiple_companies, 404);
        abort_unless(count(app(CompanyContext::class)->accessibleCompanyIds()) > 1 || $user->canAccessAllTenantCompanies(), 404);

        $request->session()->put('active_company_id', 'all');

        return redirect()->route('dashboard')->with('success', 'Viewing consolidated data across all companies in '.$tenant->name.'.');
    }

    private function tenantFor(User $user): Tenant
    {
        $tenant = $user->tenant;
        if (! $tenant && $user->company_id) {
            $tenant = Company::query()->whereKey($user->company_id)->first()?->tenant;
        }

        abort_unless($tenant && (int) $tenant->id === (int) $user->tenant_id, 403);

        return $tenant;
    }

    private function authorizeCompanyManagement(User $user, Tenant $tenant): void
    {
        abort_unless($user->isTenantAdmin() && $tenant->allow_multiple_companies, 403);
    }

    private function ensureCompanyBelongsToTenant(Company $company, Tenant $tenant): void
    {
        abort_unless((int) $company->tenant_id === (int) $tenant->id, 404);
    }
}
