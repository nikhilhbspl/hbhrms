@extends('layouts.app')

@php
    $dashDefaultCompId = (int) ($activeCompanyId ?? $company->id);
@endphp

@section('content')
<script>
    window.dashboardMasterRoles = @json($roles->map(fn($r) => ['id' => $r->id, 'name' => $r->name]));

    function dashboardManager(initData) {
        return {
            generateModal: false,
            selectedCompanyId: initData.selectedCompanyId,
            candidateName: '',
            roleId: '',
            mobile: '',
            email: '',
            copied: false,
            copyLink(url) {
                navigator.clipboard.writeText(url);
                this.copied = true;
                setTimeout(() => this.copied = false, 2500);
            },
            updateDashboardRoles(companyId) {
                const sel = document.getElementById('dashboard_role_id');
                if (!sel) return;
                const currentVal = sel.value;
                sel.innerHTML = '';
                const def = document.createElement('option');
                def.value = '';
                def.textContent = '-- Select Role from Master --';
                sel.appendChild(def);

                const roles = window.dashboardMasterRoles || [];
                roles.forEach(r => {
                    const opt = document.createElement('option');
                    opt.value = r.id;
                    opt.textContent = r.name;
                    if (String(r.id) === String(currentVal)) {
                        opt.selected = true;
                    }
                    sel.appendChild(opt);
                });
            }
        };
    }
</script>

<div class="max-w-7xl mx-auto space-y-8" x-data="dashboardManager({ selectedCompanyId: {{ $dashDefaultCompId }} })" x-init="updateDashboardRoles(selectedCompanyId)">

    <!-- Top Dashboard Header & Greeting (Soft / Faint Elegant Styling) -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 bg-gradient-to-r from-blue-50/80 via-indigo-50/40 to-slate-50 border border-slate-200/90 rounded-3xl p-6 sm:p-7 shadow-xs relative overflow-hidden">
        <!-- Subtle background accent blur -->
        <div class="absolute -right-10 -top-10 w-56 h-56 bg-blue-100/50 rounded-full blur-3xl pointer-events-none"></div>

        <div class="relative z-10">
            <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-blue-100/80 border border-blue-200/80 text-[11px] font-bold uppercase tracking-wider text-blue-700 mb-2">
                <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span>
                HR Manager Dashboard
            </div>
            <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight text-slate-900">
                Welcome back, {{ auth()->user()->name ?? 'HR Manager' }} 👋
            </h1>
            <p class="text-xs sm:text-sm text-slate-600 mt-1.5 max-w-2xl leading-relaxed">
                @if (!empty($isConsolidatedCompanyContext) && $companies->count() > 1)
                    Consolidated onboarding and HR data across <span class="font-bold text-blue-800 bg-blue-100/70 px-2 py-0.5 rounded-md border border-blue-200">All Companies ({{ $companies->count() }})</span>.
                @else
                    Company-specific onboarding and HR data for <span class="font-bold text-blue-800 bg-blue-100/70 px-2 py-0.5 rounded-md border border-blue-200">{{ $company?->name ?? 'Company' }}</span>.
                @endif
            </p>
        </div>

        <div class="relative z-10 flex flex-wrap items-center gap-3">
            <button @click="generateModal = true; $nextTick(() => updateDashboardRoles(selectedCompanyId))" class="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-bold text-xs sm:text-sm shadow-sm shadow-blue-500/20 transition-all hover:scale-102 cursor-pointer whitespace-nowrap flex-shrink-0">
                <svg class="w-4 h-4 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                </svg>
                <span>Generate Onboarding Link</span>
            </button>
            <a href="{{ route('onboarding.index') }}" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-white hover:bg-slate-100 text-slate-700 font-semibold text-xs sm:text-sm border border-slate-200/90 shadow-xs transition-all whitespace-nowrap">
                <span>Go to Onboarding Module &rarr;</span>
            </a>
        </div>
    </div>

    <!-- ========================================================================= -->
    <!-- 2. HR MANAGER DASHBOARD: THE 6 CORE ONBOARDING STATISTICS (Requirement 2) -->
    <!-- ========================================================================= -->
    <div>
        <div class="flex items-center justify-between mb-4">
            <div>
                <h2 class="text-base font-bold text-slate-900 tracking-tight">Onboarding Statistics</h2>
                <p class="text-xs text-slate-500">
                    {{ (!empty($isConsolidatedCompanyContext) && $companies->count() > 1) ? 'Consolidated live metrics across All Companies' : 'Live metrics for ' . ($company?->name ?? 'Company') }}
                </p>
            </div>
            <span class="text-xs font-semibold text-slate-400">Updated just now</span>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-6 gap-4">
            
            <!-- 1. Total Candidates -->
            <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-xs hover:border-slate-300 transition-all">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-bold text-slate-500 uppercase tracking-wider">Total Candidates</span>
                    <div class="w-9 h-9 rounded-xl bg-slate-100 text-slate-700 flex items-center justify-center font-bold text-sm">
                        👥
                    </div>
                </div>
                <div class="mt-3">
                    <span class="text-3xl font-extrabold text-slate-900">{{ $onboardingStats['total_candidates'] }}</span>
                    <span class="text-[11px] text-slate-400 block mt-1 font-medium">Active company</span>
                </div>
                <div class="w-full bg-slate-100 h-1.5 rounded-full mt-3 overflow-hidden">
                    <div class="bg-slate-700 h-full rounded-full" style="width: 100%;"></div>
                </div>
            </div>

            <!-- 2. Total Invitations Sent -->
            <div class="bg-white p-5 rounded-2xl border border-sky-200/80 shadow-xs hover:border-sky-300 transition-all">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-bold text-sky-700 uppercase tracking-wider">Invitations Sent</span>
                    <div class="w-9 h-9 rounded-xl bg-sky-50 text-sky-600 flex items-center justify-center font-bold text-sm">
                        ✉️
                    </div>
                </div>
                <div class="mt-3">
                    <span class="text-3xl font-extrabold text-sky-600">{{ $onboardingStats['invitations_sent'] }}</span>
                    <span class="text-[11px] text-sky-600/70 block mt-1 font-medium">WhatsApp & Email</span>
                </div>
                <div class="w-full bg-sky-100 h-1.5 rounded-full mt-3 overflow-hidden">
                    <div class="bg-sky-500 h-full rounded-full" style="width: {{ $onboardingStats['total_candidates'] ? min(100, round(($onboardingStats['invitations_sent'] / $onboardingStats['total_candidates']) * 100)) : 0 }}%;"></div>
                </div>
            </div>

            <!-- 3. Pending Submissions -->
            <div class="bg-white p-5 rounded-2xl border border-amber-200/80 shadow-xs hover:border-amber-300 transition-all">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-bold text-amber-700 uppercase tracking-wider">Pending Forms</span>
                    <div class="w-9 h-9 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center font-bold text-sm">
                        ⏳
                    </div>
                </div>
                <div class="mt-3">
                    <span class="text-3xl font-extrabold text-amber-600">{{ $onboardingStats['pending_submissions'] }}</span>
                    <span class="text-[11px] text-amber-600/70 block mt-1 font-medium">Awaiting candidate</span>
                </div>
                <div class="w-full bg-amber-100 h-1.5 rounded-full mt-3 overflow-hidden">
                    <div class="bg-amber-500 h-full rounded-full" style="width: {{ $onboardingStats['total_candidates'] ? min(100, round(($onboardingStats['pending_submissions'] / $onboardingStats['total_candidates']) * 100)) : 0 }}%;"></div>
                </div>
            </div>

            <!-- 4. Submitted Forms -->
            <div class="bg-white p-5 rounded-2xl border border-blue-200/80 shadow-xs hover:border-blue-300 transition-all">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-bold text-blue-700 uppercase tracking-wider">Submitted Forms</span>
                    <div class="w-9 h-9 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center font-bold text-sm">
                        📥
                    </div>
                </div>
                <div class="mt-3">
                    <span class="text-3xl font-extrabold text-blue-600">{{ $onboardingStats['submitted_forms'] }}</span>
                    <span class="text-[11px] text-blue-600/70 block mt-1 font-medium">Ready for review</span>
                </div>
                <div class="w-full bg-blue-100 h-1.5 rounded-full mt-3 overflow-hidden">
                    <div class="bg-blue-600 h-full rounded-full" style="width: {{ $onboardingStats['total_candidates'] ? min(100, round(($onboardingStats['submitted_forms'] / $onboardingStats['total_candidates']) * 100)) : 0 }}%;"></div>
                </div>
            </div>

            <!-- 5. Forms Under Review -->
            <div class="bg-white p-5 rounded-2xl border border-indigo-200/80 shadow-xs hover:border-indigo-300 transition-all">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-bold text-indigo-700 uppercase tracking-wider">Under Review</span>
                    <div class="w-9 h-9 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center font-bold text-sm">
                        🔍
                    </div>
                </div>
                <div class="mt-3">
                    <span class="text-3xl font-extrabold text-indigo-600">{{ $onboardingStats['forms_under_review'] }}</span>
                    <span class="text-[11px] text-indigo-600/70 block mt-1 font-medium">Doc verification</span>
                </div>
                <div class="w-full bg-indigo-100 h-1.5 rounded-full mt-3 overflow-hidden">
                    <div class="bg-indigo-600 h-full rounded-full" style="width: {{ $onboardingStats['total_candidates'] ? min(100, round(($onboardingStats['forms_under_review'] / $onboardingStats['total_candidates']) * 100)) : 0 }}%;"></div>
                </div>
            </div>

            <!-- 6. Approved Candidates -->
            <div class="bg-white p-5 rounded-2xl border border-emerald-200/80 shadow-xs hover:border-emerald-300 transition-all">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-bold text-emerald-700 uppercase tracking-wider">Approved</span>
                    <div class="w-9 h-9 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center font-bold text-sm">
                        ✅
                    </div>
                </div>
                <div class="mt-3">
                    <span class="text-3xl font-extrabold text-emerald-600">{{ $onboardingStats['approved_candidates'] }}</span>
                    <span class="text-[11px] text-emerald-600/70 block mt-1 font-medium">Ready to join</span>
                </div>
                <div class="w-full bg-emerald-100 h-1.5 rounded-full mt-3 overflow-hidden">
                    <div class="bg-emerald-500 h-full rounded-full" style="width: {{ $onboardingStats['total_candidates'] ? min(100, round(($onboardingStats['approved_candidates'] / $onboardingStats['total_candidates']) * 100)) : 0 }}%;"></div>
                </div>
            </div>

        </div>
    </div>

    <!-- ========================================================================= -->
    <!-- 3. Active company summary -->
    <!-- ========================================================================= -->
    <div>
        <div class="flex items-center justify-between mb-4">
            <div>
                <h2 class="text-base font-bold text-slate-900 tracking-tight">
                    {{ (!empty($isConsolidatedCompanyContext) && $companies->count() > 1) ? 'Consolidated Company Overview' : 'Active Company Overview' }}
                </h2>
                <p class="text-xs text-slate-500">
                    @if (!empty($isConsolidatedCompanyContext) && $companies->count() > 1)
                        Live onboarding breakdown across all {{ $companies->count() }} active companies in your tenant
                    @else
                        Company-specific onboarding records for {{ $company?->name ?? 'Company' }}
                    @endif
                </p>
            </div>
            <a href="{{ route('onboarding.index') }}" class="text-xs font-bold text-blue-600 hover:text-blue-800">
                View Full Onboarding List &rarr;
            </a>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">

            @if ($companies->count() <= 1)
                @foreach ($companies as $activeCompany)
                    @php
                        $activeCompanyStats = $multiCompanyStats[$activeCompany->id] ?? [];
                    @endphp
                    <div class="bg-white rounded-3xl border border-blue-200/80 p-6 shadow-sm md:col-span-2">
                        <div class="flex flex-col gap-5 sm:flex-row sm:items-center sm:justify-between">
                            <div>
                                <span class="text-[10px] uppercase font-bold tracking-wider text-blue-700 bg-blue-50 px-2.5 py-0.5 rounded-full border border-blue-200">Active company</span>
                                <h3 class="mt-2 text-lg font-extrabold text-slate-900">{{ $activeCompany->name }}</h3>
                                <p class="mt-1 text-xs text-slate-500">{{ $activeCompany->city ?: 'Location not set' }}</p>
                            </div>
                            <div class="grid grid-cols-2 gap-3 text-center sm:grid-cols-4">
                                <div class="rounded-xl bg-slate-50 px-4 py-3"><span class="block text-[10px] font-bold uppercase text-slate-400">Total</span><span class="text-lg font-extrabold text-slate-800">{{ $activeCompanyStats['total'] ?? 0 }}</span></div>
                                <div class="rounded-xl bg-amber-50 px-4 py-3"><span class="block text-[10px] font-bold uppercase text-amber-600">Pending</span><span class="text-lg font-extrabold text-amber-600">{{ $activeCompanyStats['pending'] ?? 0 }}</span></div>
                                <div class="rounded-xl bg-blue-50 px-4 py-3"><span class="block text-[10px] font-bold uppercase text-blue-600">Submitted</span><span class="text-lg font-extrabold text-blue-600">{{ $activeCompanyStats['submitted'] ?? 0 }}</span></div>
                                <div class="rounded-xl bg-emerald-50 px-4 py-3"><span class="block text-[10px] font-bold uppercase text-emerald-600">Approved</span><span class="text-lg font-extrabold text-emerald-600">{{ $activeCompanyStats['approved'] ?? 0 }}</span></div>
                            </div>
                        </div>
                    </div>
                @endforeach
            @else
                <div class="grid grid-cols-1 md:grid-cols-2 {{ $companies->count() >= 3 ? 'lg:grid-cols-3' : 'lg:grid-cols-2' }} gap-6 md:col-span-2">
                    @foreach ($companies as $listedCompany)
                        @php
                            $companyStats = $multiCompanyStats[$listedCompany->id] ?? [];
                            $isDefaultCompany = (bool) ($listedCompany->is_default ?? false);
                        @endphp
                        <div class="bg-white rounded-3xl border {{ $isDefaultCompany ? 'border-blue-200/80' : 'border-amber-200/80' }} p-6 shadow-sm hover:shadow-md transition-all relative overflow-hidden flex flex-col justify-between">
                            <div>
                                <div class="flex items-start justify-between gap-2">
                                    <div>
                                        <span class="text-[10px] uppercase font-bold tracking-wider {{ $isDefaultCompany ? 'text-blue-700 bg-blue-50 border-blue-200' : 'text-amber-700 bg-amber-50 border-amber-200' }} px-2.5 py-0.5 rounded-full border">
                                            {{ $isDefaultCompany ? 'Default Company' : 'Active Company' }}
                                        </span>
                                        <h3 class="text-base font-extrabold text-slate-900 mt-1.5">{{ $listedCompany->name }}</h3>
                                        <p class="text-xs text-slate-400">{{ $listedCompany->city ?: 'Location not set' }}</p>
                                    </div>
                                </div>

                                <div class="grid grid-cols-4 gap-2 mt-5 p-3.5 rounded-2xl bg-slate-50 border border-slate-100 text-center">
                                    <div>
                                        <span class="text-[10px] font-bold text-slate-400 uppercase block">Total</span>
                                        <span class="text-lg font-extrabold text-slate-800">{{ $companyStats['total'] ?? 0 }}</span>
                                    </div>
                                    <div>
                                        <span class="text-[10px] font-bold text-amber-600 uppercase block">Pending</span>
                                        <span class="text-lg font-extrabold text-amber-600">{{ $companyStats['pending'] ?? 0 }}</span>
                                    </div>
                                    <div>
                                        <span class="text-[10px] font-bold text-blue-600 uppercase block">Submitted</span>
                                        <span class="text-lg font-extrabold text-blue-600">{{ $companyStats['submitted'] ?? 0 }}</span>
                                    </div>
                                    <div>
                                        <span class="text-[10px] font-bold text-emerald-600 uppercase block">Approved</span>
                                        <span class="text-lg font-extrabold text-emerald-600">{{ $companyStats['approved'] ?? 0 }}</span>
                                    </div>
                                </div>
                            </div>

                            <div class="mt-5 pt-4 border-t border-slate-100 flex items-center justify-between gap-3">
                                <a href="{{ route('onboarding.index', ['company_id' => $listedCompany->id]) }}" class="text-xs font-bold {{ $isDefaultCompany ? 'text-blue-700 hover:text-blue-800' : 'text-amber-700 hover:text-amber-800' }} flex items-center gap-1">
                                    <span>View Candidates</span> &rarr;
                                </a>
                                <button @click="selectedCompanyId = {{ $listedCompany->id }}; generateModal = true;" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl {{ $isDefaultCompany ? 'bg-blue-600 hover:bg-blue-700' : 'bg-amber-600 hover:bg-amber-700' }} text-white font-semibold text-xs shadow-xs cursor-pointer whitespace-nowrap">
                                    <svg class="w-3.5 h-3.5 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                                    </svg>
                                    <span>Generate Link</span>
                                </button>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif

        </div>
    </div>

    <!-- ========================================================================= -->
    <!-- RECENT ONBOARDING ACTIVITY / SUBMISSIONS TABLE -->
    <!-- ========================================================================= -->
    <div class="bg-white rounded-3xl border border-slate-200/80 p-6 shadow-xs">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 pb-5 border-b border-slate-100">
            <div>
                <h3 class="text-base font-bold text-slate-900">Recent Candidate Activity</h3>
                <p class="text-xs text-slate-500">Live submission progress and pending HR reviews</p>
            </div>
            <a href="{{ route('onboarding.index') }}" class="inline-flex items-center gap-1.5 text-xs font-bold text-blue-600 hover:underline">
                View All in Onboarding Portal &rarr;
            </a>
        </div>

        <div class="overflow-x-auto mt-4">
            <table class="w-full text-left text-xs text-slate-700">
                <thead class="bg-slate-50 text-slate-400 font-bold uppercase text-[10px] tracking-wider border-b border-slate-200/60">
                    <tr>
                        <th class="py-3 px-4">Candidate</th>
                        <th class="py-3 px-4">Company</th>
                        <th class="py-3 px-4">Role</th>
                        <th class="py-3 px-4">Mobile & Email</th>
                        <th class="py-3 px-4">Status</th>
                        <th class="py-3 px-4 text-right">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 font-medium">
                    @forelse ($allOnboardingCandidates->take(7) as $cand)
                        <tr class="hover:bg-slate-50/80 transition-colors">
                            <td class="py-3 px-4">
                                <div class="flex items-center gap-2.5">
                                    <div class="w-8 h-8 rounded-full bg-slate-900 text-white font-bold text-xs flex items-center justify-center flex-shrink-0">
                                        {{ strtoupper(substr($cand->first_name, 0, 1) . substr($cand->last_name ?? '', 0, 1)) }}
                                    </div>
                                    <div>
                                        <a href="{{ route('onboarding.show', $cand) }}" class="font-bold text-slate-900 hover:text-blue-600 block">
                                            {{ $cand->full_name }}
                                        </a>
                                        <span class="text-[11px] text-slate-400">ID: #CAND-{{ str_pad($cand->id, 4, '0', STR_PAD_LEFT) }}</span>
                                    </div>
                                </div>
                            </td>
                            <td class="py-3 px-4">
                                @if (str_contains(strtolower($cand->company?->name ?? ''), 'saparito'))
                                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[11px] font-bold bg-amber-50 text-amber-800 border border-amber-200">
                                        🏨 SAPARITO
                                    </span>
                                @elseif (str_contains(strtolower($cand->company?->name ?? ''), 'aripl'))
                                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[11px] font-bold bg-blue-50 text-blue-800 border border-blue-200">
                                        🏢 aRIPL
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[11px] font-bold bg-slate-100 text-slate-700">
                                        {{ $cand->company?->name ?? 'Default Company' }}
                                    </span>
                                @endif
                            </td>
                            <td class="py-3 px-4 font-semibold text-slate-800">
                                {{ $cand->role_name }}
                            </td>
                            <td class="py-3 px-4 text-[11px]">
                                <div class="text-slate-800 font-medium">{{ $cand->mobile }}</div>
                                <div class="text-slate-400">{{ $cand->email }}</div>
                            </td>
                            <td class="py-3 px-4">
                                <span class="inline-flex items-center px-2.5 py-1 rounded-full text-[11px] font-bold border {{ $cand->status_badge_classes }}">
                                    {{ $cand->status_label }}
                                </span>
                            </td>
                            <td class="py-3 px-4 text-right">
                                <a href="{{ route('onboarding.show', $cand) }}" class="inline-flex items-center gap-1 px-3 py-1 rounded-lg bg-slate-100 hover:bg-blue-600 hover:text-white text-slate-700 text-xs font-semibold transition-all">
                                    <span>Review</span> &rarr;
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-8 text-center text-slate-400">
                                No candidates found. Click "+ Generate Onboarding Link" above to send the first invitation!
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- ========================================================================= -->
    <!-- MODAL: GENERATE ONBOARDING LINK (Multi-Company Option) -->
    <!-- ========================================================================= -->
    <div x-show="generateModal" 
         class="fixed inset-0 z-50 overflow-y-auto bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4" 
         x-cloak>
        <div class="bg-white rounded-3xl max-w-lg w-full p-6 sm:p-8 shadow-2xl border border-slate-200" 
             @click.away="generateModal = false">
            
            <div class="flex items-center justify-between pb-4 border-b border-slate-100">
                <div class="flex items-center gap-2.5">
                    <div class="w-10 h-10 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center text-lg">
                        🔗
                    </div>
                    <div>
                        <h3 class="text-base font-extrabold text-slate-900">Generate Onboarding Link</h3>
                        <p class="text-xs text-slate-400">Select company to generate unique passwordless link</p>
                    </div>
                </div>
                <button @click="generateModal = false" class="text-slate-400 hover:text-slate-600 text-lg font-bold">
                    &times;
                </button>
            </div>

            <form action="{{ route('onboarding.generate_link') }}" method="POST" class="space-y-4 mt-5">
                @csrf

                <!-- Company Selection (Requirement 3: SAPARITO HOSPITALITY SERVICES vs aRIPL) -->
                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">
                        Select Company <span class="text-rose-500">*</span>
                    </label>
                    <div class="grid grid-cols-2 sm:grid-cols-3 gap-3">
                        @foreach ($companies as $comp)
                            <label class="relative flex flex-col p-3 rounded-2xl border cursor-pointer transition-all text-center"
                                   :class="selectedCompanyId == {{ $comp->id }} ? 'bg-blue-50/80 border-blue-500 ring-2 ring-blue-500/20' : 'bg-slate-50 border-slate-200 hover:bg-slate-100'">
                                <input type="radio" name="company_id" value="{{ $comp->id }}" class="sr-only" 
                                       x-model="selectedCompanyId"
                                       @change="updateDashboardRoles(selectedCompanyId)"
                                       required>
                                <span class="text-lg mb-1">{{ str_contains(strtolower($comp->name), 'saparito') ? '🏨' : '🏢' }}</span>
                                <span class="text-xs font-bold text-slate-900 leading-tight">{{ $comp->name }}</span>
                                <span class="text-[10px] text-slate-400 mt-0.5">{{ $comp->city ?? 'India' }}</span>
                            </label>
                        @endforeach
                    </div>
                </div>

                <!-- Candidate Name -->
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">
                        Candidate Full Name <span class="text-rose-500">*</span>
                    </label>
                    <input type="text" name="candidate_name" required placeholder="e.g. Rajesh Kumar" 
                           class="w-full px-3.5 py-2 text-xs rounded-xl bg-slate-50 border border-slate-200 focus:outline-hidden focus:ring-2 focus:ring-blue-500 text-slate-800">
                </div>

                <!-- Role (Master-based Dropdown) -->
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">
                        Role / Position <span class="text-rose-500">*</span>
                    </label>
                    <select name="role_id" id="dashboard_role_id" required 
                            class="w-full px-3.5 py-2 text-xs rounded-xl bg-slate-50 border border-slate-200 focus:outline-hidden focus:ring-2 focus:ring-blue-500 text-slate-800 font-medium">
                        <option value="">-- Select Role from Master --</option>
                        @foreach ($roles as $r)
                            <option value="{{ $r->id }}">{{ $r->name }}</option>
                        @endforeach
                    </select>
                    <p class="text-[10px] text-slate-400 mt-0.5">Dynamically loaded roles.</p>
                </div>

                <!-- Contact Details -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">
                            Mobile Number <span class="text-rose-500">*</span>
                        </label>
                        <input type="text" name="mobile" required placeholder="e.g. +91 98765 43210" 
                               class="w-full px-3.5 py-2 text-xs rounded-xl bg-slate-50 border border-slate-200 focus:outline-hidden focus:ring-2 focus:ring-blue-500 text-slate-800">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">
                            Email ID <span class="text-rose-500">*</span>
                        </label>
                        <input type="email" name="email" required placeholder="e.g. candidate@example.com" 
                               class="w-full px-3.5 py-2 text-xs rounded-xl bg-slate-50 border border-slate-200 focus:outline-hidden focus:ring-2 focus:ring-blue-500 text-slate-800">
                    </div>
                </div>

                <div class="pt-3 border-t border-slate-100 flex items-center justify-end gap-3">
                    <button type="button" @click="generateModal = false" class="px-4 py-2 rounded-xl text-xs font-semibold text-slate-600 hover:bg-slate-100 transition-colors">
                        Cancel
                    </button>
                    <button type="submit" class="px-5 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-bold text-xs shadow-md shadow-blue-500/20 transition-all">
                        Generate & Open Link Options
                    </button>
                </div>
            </form>

        </div>
    </div>

</div>
@endsection
