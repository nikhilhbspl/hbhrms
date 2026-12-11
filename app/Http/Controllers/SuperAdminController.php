<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Candidate;
use App\Models\Company;
use App\Models\Department;
use App\Models\Designation;
use App\Models\Employee;
use App\Models\OnboardingDocument;
use App\Models\Role;
use App\Models\Scopes\CompanyScope;
use App\Models\Tenant;
use App\Models\User;
use App\Services\RolePermissionService;
use App\Support\PermissionCatalog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\View\View;

class SuperAdminController extends Controller
{
    /**
     * Display Super Admin SaaS management dashboard.
     */
    public function index(Request $request): View
    {
        $currentTab = $request->query('tab', 'overview'); // 'overview', 'companies', 'admins', 'reports', 'audit'

        // 1. Companies and Tenants with counts
        $companies = Company::with('tenant')
            ->withCount(['users', 'candidates', 'employees'])
            ->latest()
            ->get();
        $tenants = Tenant::withCount('companies')
            ->with([
                'companies' => fn ($query) => $query->withCount(['candidates', 'employees'])->orderByDesc('is_default')->orderBy('name'),
                'users' => fn ($query) => $query->where('is_tenant_admin', true)->orderBy('id'),
            ])
            ->latest()
            ->get();

        // 2. Company Admins
        $companyAdmins = User::where('role', 'company_admin')
            ->with('company')
            ->latest()
            ->get();

        // 3. Detailed Company Reports & Metrics
        $companyReports = $companies->map(function ($comp) {
            $totalCandidates = Candidate::withoutGlobalScope(CompanyScope::class)->where('company_id', $comp->id)->count();
            $hiredCandidates = Candidate::withoutGlobalScope(CompanyScope::class)->where('company_id', $comp->id)->whereIn('current_stage', ['ready_to_join', 'joined'])->count();
            $pendingDocs = OnboardingDocument::withoutGlobalScopes()->where('company_id', $comp->id)->whereIn('status', ['pending', 'under_review'])->count();
            $verifiedDocs = OnboardingDocument::withoutGlobalScopes()->where('company_id', $comp->id)->where('status', 'verified')->count();
            $totalDocs = OnboardingDocument::withoutGlobalScopes()->where('company_id', $comp->id)->count();

            $conversionRate = $totalCandidates > 0 ? round(($hiredCandidates / $totalCandidates) * 100, 1) : 0;
            $docComplianceRate = $totalDocs > 0 ? round(($verifiedDocs / $totalDocs) * 100, 1) : 0;

            $primaryAdmin = User::where('company_id', $comp->id)->where('role', 'company_admin')->first();

            return [
                'company' => $comp,
                'admin' => $primaryAdmin,
                'total_candidates' => $totalCandidates,
                'hired_candidates' => $hiredCandidates,
                'pending_docs' => $pendingDocs,
                'verified_docs' => $verifiedDocs,
                'conversion_rate' => $conversionRate,
                'compliance_rate' => $docComplianceRate,
                'employees_count' => Employee::withoutGlobalScopes()->where('company_id', $comp->id)->count(),
                'status' => $comp->is_active ? 'Active' : 'Suspended',
            ];
        });

        // 4. Platform Summary Stats
        $stats = [
            'total_tenants' => $tenants->count(),
            'total_companies' => $companies->count(),
            'active_companies' => $companies->where('is_active', true)->count(),
            'total_candidates' => Candidate::withoutGlobalScope(CompanyScope::class)->count(),
            'total_employees' => Employee::withoutGlobalScopes()->count(),
            'total_admins' => $companyAdmins->count(),
            'total_users' => User::count(),
            'total_pending_docs' => OnboardingDocument::withoutGlobalScopes()->whereIn('status', ['pending', 'under_review'])->count(),
        ];

        // 5. Recent Activity Logs across all companies
        $recentActivities = ActivityLog::withoutGlobalScopes()
            ->with(['user', 'company'])
            ->latest()
            ->take(15)
            ->get();

        $superAdminUser = Auth::user() ?? User::where('role', 'super_admin')->first();

        return view('superadmin', [
            'companies' => $companies,
            'tenants' => $tenants,
            'companyAdmins' => $companyAdmins,
            'companyReports' => $companyReports,
            'stats' => $stats,
            'currentTab' => $currentTab,
            'recentActivities' => $recentActivities,
            'superAdminUser' => $superAdminUser,
        ]);
    }

    /**
     * Register a new tenant company on HighbrowHR SaaS.
     */
    public function storeCompany(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'official_email' => 'required|email|max:255',
            'phone' => 'nullable|string|max:50',
            'city' => 'nullable|string|max:100',
            'admin_name' => 'required|string|max:255',
            'admin_email' => 'required|email|max:255|unique:users,email',
            'admin_password' => 'required|string|min:6',
            'allow_multiple_companies' => 'sometimes|boolean',
        ]);

        DB::transaction(function () use ($validated): void {
            $slug = Str::slug($validated['name']);
            $count = Company::where('slug', 'like', "{$slug}%")->count();
            if ($count > 0) {
                $slug .= '-'.($count + 1);
            }

            $tenantSlug = $slug;
            $tenantCount = Tenant::where('slug', 'like', "{$tenantSlug}%")->count();
            if ($tenantCount > 0) {
                $tenantSlug .= '-'.($tenantCount + 1);
            }

            $tenant = Tenant::create([
                'name' => $validated['name'],
                'slug' => $tenantSlug,
                'allow_multiple_companies' => (bool) ($validated['allow_multiple_companies'] ?? false),
                'is_active' => true,
            ]);

            $company = Company::create([
                'tenant_id' => $tenant->id,
                'is_default' => true,
                'name' => $validated['name'],
                'slug' => $slug,
                'subdomain' => $slug,
                'official_email' => $validated['official_email'],
                'phone' => $validated['phone'] ?? null,
                'city' => $validated['city'] ?? 'Bengaluru',
                'country' => 'India',
                'is_active' => true,
            ]);

            // Create Company Admin User
            $admin = User::create([
                'company_id' => $company->id,
                'tenant_id' => $tenant->id,
                'is_tenant_admin' => true,
                'name' => $validated['admin_name'],
                'email' => $validated['admin_email'],
                'password' => Hash::make($validated['admin_password']),
                'role' => 'company_admin',
                'phone' => $validated['phone'] ?? null,
                'is_active' => true,
            ]);

            $tenantAdminRole = Role::query()
                ->where('name', PermissionCatalog::TENANT_ADMIN_ROLE)
                ->where('guard_name', 'web')
                ->first();

            if ($tenantAdminRole) {
                app(RolePermissionService::class)->assignTenantRole($admin, $tenantAdminRole);
            }

            DB::table('company_user')->insertOrIgnore([
                'tenant_id' => $tenant->id,
                'company_id' => $company->id,
                'user_id' => $admin->id,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            // Seed default departments
            $eng = Department::create([
                'company_id' => $company->id,
                'name' => 'Engineering',
                'code' => 'ENG',
            ]);

            Designation::create([
                'company_id' => $company->id,
                'department_id' => $eng->id,
                'title' => 'Software Engineer',
                'code' => 'SE',
            ]);
        });

        return redirect()->route('superadmin.index', ['tab' => 'companies'])
            ->with('success', 'Tenant company "'.$validated['name'].'" created successfully with its primary admin account!');
    }

    /**
     * Impersonate / 1-Click switch to a company's admin workspace.
     */
    public function impersonate(Company $company): RedirectResponse
    {
        $admin = User::where('company_id', $company->id)
            ->where('role', 'company_admin')
            ->first() ?? User::where('company_id', $company->id)->first();

        if ($admin) {
            request()->session()->forget('active_company_id');
            Auth::login($admin);
            request()->session()->put('active_company_id', (int) $company->id);

            return redirect()->route('dashboard')
                ->with('success', "Logged in as Company Admin ({$admin->name}) for {$company->name}.");
        }

        return redirect()->back()->with('info', "No Company Admin found for {$company->name}.");
    }

    /**
     * Toggle company tenant status.
     */
    public function toggleStatus(Company $company): RedirectResponse
    {
        if ($company->is_default && $company->is_active) {
            return redirect()->back()->with('error', 'The default company cannot be deactivated.');
        }

        $company->update(['is_active' => ! $company->is_active]);

        $status = $company->is_active ? 'Activated' : 'Suspended';

        return redirect()->back()->with('success', "Tenant {$company->name} has been {$status}.");
    }

    public function updateTenant(Request $request, Tenant $tenant): RedirectResponse
    {
        $validated = $request->validate([
            'allow_multiple_companies' => ['required', 'boolean'],
        ]);

        $tenant->update([
            'allow_multiple_companies' => (bool) $validated['allow_multiple_companies'],
        ]);

        return redirect()->route('superadmin.index', ['tab' => 'companies'])
            ->with('success', 'Tenant company configuration updated.');
    }

    public function toggleTenantStatus(Tenant $tenant): RedirectResponse
    {
        $tenant->update(['is_active' => ! $tenant->is_active]);

        return redirect()->route('superadmin.index', ['tab' => 'companies'])
            ->with('success', 'Tenant status updated.');
    }
}
