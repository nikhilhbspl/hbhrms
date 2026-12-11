@extends('layouts.app')

@php
    $userCompId = auth()->user()?->company_id;
    $defaultModalCompanyId = $userCompId ?: ($selectedCompanyId && $selectedCompanyId !== 'all' ? (int)$selectedCompanyId : ($companies->first()?->id ?? 1));
@endphp

@section('content')
<script>
    window.modalMasterRoles = @json($modalRoles->map(fn($r) => ['id' => $r->id, 'name' => $r->name]));

    function onboardingManager(initData) {
        return {
            generateModal: false,
            shareModal: false,
            activeShareCandidate: null,
            approveModal: false,
            rejectModal: false,
            activeCandidateId: null,
            activeCandidateName: '',
            copied: false,
            selectedCompanyId: initData.selectedCompanyId,
            modalCompanyId: initData.modalCompanyId,
            copyLink(url) {
                navigator.clipboard.writeText(url);
                this.copied = true;
                setTimeout(() => this.copied = false, 2500);
            },
            openShareModal(candidate) {
                this.activeShareCandidate = candidate;
                this.shareModal = true;
            },
            openApproveModal(id, name) {
                this.activeCandidateId = id;
                this.activeCandidateName = name;
                this.approveModal = true;
            },
            openRejectModal(id, name) {
                this.activeCandidateId = id;
                this.activeCandidateName = name;
                this.rejectModal = true;
            },
            updateModalRoles(companyId) {
                const sel = document.getElementById('modal_role_id');
                if (!sel) return;
                const currentVal = sel.value;
                sel.innerHTML = '';
                const def = document.createElement('option');
                def.value = '';
                def.textContent = '-- Select Role from Master --';
                sel.appendChild(def);

                const roles = window.modalMasterRoles || [];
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

<div class="max-w-7xl mx-auto space-y-6" x-data="onboardingManager({ selectedCompanyId: '{{ $selectedCompanyId ?? 'all' }}', modalCompanyId: {{ (int) $defaultModalCompanyId }} })" x-init="updateModalRoles(modalCompanyId)">

    <!-- Page Header & Action Bar -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <div class="flex items-center gap-2">
                <h1 class="text-2xl font-bold tracking-tight text-slate-900">Onboarding Module</h1>
                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-extrabold uppercase bg-blue-100 text-blue-700">Multi-Company</span>
            </div>
            <p class="text-xs sm:text-sm text-slate-500 font-medium mt-0.5">
                Generate secure onboarding links, manage submissions, and review joining credentials for SAPARITO HOSPITALITY SERVICES and aRIPL.
            </p>
        </div>

        <div class="flex items-center gap-3 flex-shrink-0">
            <!-- Quick Excel Download Link -->
            <a href="{{ route('onboarding.export', array_merge(request()->query(), ['format' => 'xlsx'])) }}" 
               class="inline-flex items-center gap-1.5 px-3.5 py-2.5 rounded-xl bg-emerald-50 hover:bg-emerald-100 text-emerald-700 font-bold text-xs border border-emerald-200 transition-all shadow-2xs hover:scale-102"
               title="Download Filtered Records as Excel Spreadsheet">
                <svg class="w-4 h-4 text-emerald-600" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.88V16.5M7.5 12l4.5 4.5m0 0l4.5-4.5M12 3v13.5" />
                </svg>
                <span>Export Excel</span>
            </a>

            <button @click="generateModal = true; $nextTick(() => updateModalRoles(modalCompanyId))" 
                    class="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-bold text-xs sm:text-sm shadow-sm shadow-blue-500/20 transition-all hover:scale-102 cursor-pointer whitespace-nowrap">
                <svg class="w-4 h-4 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                </svg>
                <span>Generate Onboarding Link</span>
            </button>
        </div>
    </div>

    <!-- FLASH BANNER: Newly Generated Link with 1-Click WhatsApp / Email / Copy Sharing -->
    @if (session('generated_link_data'))
        @php $gen = session('generated_link_data'); @endphp
        <div class="bg-gradient-to-r from-blue-50/90 via-indigo-50/50 to-slate-50 rounded-3xl p-6 text-slate-800 shadow-xs border border-blue-200/90 animate-fade-in relative overflow-hidden" 
             x-data="{ linkCopied: false }">
            <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-6">
                <div class="space-y-1">
                    <div class="flex items-center gap-2">
                        <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wider bg-emerald-100 text-emerald-800 border border-emerald-300">
                            ✓ Link Generated Successfully
                        </span>
                        <span class="text-xs font-semibold text-slate-600">
                            Company: <strong class="text-slate-900">{{ $gen['company_name'] }}</strong>
                        </span>
                    </div>
                    <h3 class="text-lg font-extrabold text-slate-900 mt-1">
                        Unique Onboarding Link for {{ $gen['candidate_name'] }}
                    </h3>
                    <p class="text-xs text-slate-600">
                        Role: <span class="font-semibold text-slate-800">{{ $gen['role'] ?? $gen['designation'] }}</span> • 
                        Mobile: <span class="font-semibold text-slate-800">{{ $gen['mobile'] }}</span> • 
                        Email: <span class="font-semibold text-slate-800">{{ $gen['email'] }}</span>
                    </p>

                    <!-- URL Display Box -->
                    <div class="flex items-center gap-2 pt-2">
                        <input type="text" readonly value="{{ $gen['onboarding_url'] }}" 
                               class="w-full sm:max-w-md px-3 py-2 text-xs rounded-xl bg-white border border-slate-300 text-slate-800 font-mono select-all focus:outline-hidden">
                        
                        <!-- Copy Button -->
                        <button type="button" @click="navigator.clipboard.writeText('{{ $gen['onboarding_url'] }}'); linkCopied = true; setTimeout(() => linkCopied = false, 2500)" 
                                class="px-3.5 py-2 rounded-xl text-xs font-bold transition-all flex items-center gap-1.5 flex-shrink-0 cursor-pointer"
                                :class="linkCopied ? 'bg-emerald-600 text-white' : 'bg-blue-600 text-white hover:bg-blue-700'">
                            <span x-text="linkCopied ? '✓ Copied!' : '📋 Copy Link'"></span>
                        </button>
                    </div>
                </div>

                <!-- Sharing Action Buttons (Requirement 3: WhatsApp, Email, Copy) -->
                <div class="flex flex-wrap items-center gap-3 lg:border-l lg:border-slate-200 lg:pl-6">
                    <!-- WhatsApp Share -->
                    <a href="{{ $gen['whatsapp_url'] }}" target="_blank" 
                       class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-[#25D366] hover:bg-[#20ba5a] text-white font-bold text-xs shadow-sm transition-all hover:scale-103">
                        <svg class="w-4 h-4 fill-current" viewBox="0 0 24 24">
                            <path d="M.057 24l1.687-6.163c-1.041-1.804-1.588-3.849-1.587-5.946.003-6.556 5.338-11.891 11.893-11.891 3.181.001 6.167 1.24 8.413 3.488 2.245 2.248 3.481 5.236 3.48 8.414-.003 6.557-5.338 11.892-11.893 11.892-1.99-.001-3.951-.5-5.688-1.448l-6.305 1.654zm6.597-3.807c1.676.995 3.276 1.591 5.392 1.592 5.448 0 9.886-4.434 9.889-9.885.002-5.462-4.415-9.89-9.881-9.892-5.452 0-9.887 4.434-9.889 9.884-.001 2.225.651 3.891 1.746 5.634l-.999 3.648 3.742-.981zm11.387-5.464c-.074-.124-.272-.198-.57-.347-.297-.149-1.758-.868-2.031-.967-.272-.099-.47-.149-.669.149-.198.297-.768.967-.941 1.165-.173.198-.347.223-.644.074-.297-.149-1.255-.462-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.297-.347.446-.521.151-.172.2-.296.3-.495.099-.198.05-.372-.025-.521-.075-.148-.669-1.611-.916-2.206-.242-.579-.487-.501-.669-.51l-.57-.01c-.198 0-.52.074-.792.372s-1.04 1.016-1.04 2.479 1.065 2.876 1.213 3.074c.149.198 2.095 3.2 5.076 4.487.709.306 1.263.489 1.694.626.712.226 1.36.194 1.872.118.571-.085 1.758-.719 2.006-1.413.248-.695.248-1.29.173-1.414z"/>
                        </svg>
                        <span>Share via WhatsApp</span>
                    </a>

                    <!-- Email Share -->
                    <a href="{{ $gen['email_url'] }}" 
                       class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-slate-800 hover:bg-slate-900 text-white font-bold text-xs shadow-sm transition-all hover:scale-103">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/>
                        </svg>
                        <span>Share via Email</span>
                    </a>

                    <!-- Test Form Link -->
                    <a href="{{ $gen['onboarding_url'] }}" target="_blank" 
                       class="inline-flex items-center gap-1.5 px-3 py-2.5 rounded-xl bg-white hover:bg-slate-50 text-xs font-semibold text-slate-700 border border-slate-200 transition-colors">
                        <span>Preview Form</span> &nearr;
                    </a>
                </div>
            </div>
        </div>
    @endif

    <!-- ========================================================================= -->
    <!-- 3. MULTI-COMPANY OPTIONS: SAPARITO HOSPITALITY SERVICES & aRIPL TABS -->
    <!-- ========================================================================= -->
    <div class="bg-white rounded-2xl border border-slate-200 p-2 shadow-xs flex flex-wrap items-center justify-between gap-3">
        <!-- Company Filter Tabs -->
        <div class="flex flex-wrap items-center gap-1.5">
            <a href="{{ route('onboarding.index', ['company_id' => 'all', 'status' => $statusFilter, 'search' => $search, 'from_date' => $fromDate, 'to_date' => $toDate, 'date_field' => $dateField]) }}" 
               class="px-3.5 py-2 rounded-xl text-xs font-bold transition-all flex items-center gap-2 {{ empty($selectedCompanyId) || $selectedCompanyId === 'all' ? 'bg-slate-900 text-white shadow-xs' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}">
                <span>🌐 All Companies</span>
                <span class="px-1.5 py-0.5 rounded-full text-[10px] {{ empty($selectedCompanyId) || $selectedCompanyId === 'all' ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-600' }}">
                    {{ $stats['total_candidates'] }}
                </span>
            </a>

            @foreach ($companies as $comp)
                @php
                    $isSaparito = str_contains(strtolower($comp->name), 'saparito');
                    $isAripl = str_contains(strtolower($comp->name), 'aripl');
                    $isSelected = (string)$selectedCompanyId === (string)$comp->id;
                    $compCount = $companyBreakdown[$comp->id]['total'] ?? 0;
                @endphp
                <a href="{{ route('onboarding.index', ['company_id' => $comp->id, 'status' => $statusFilter, 'search' => $search, 'from_date' => $fromDate, 'to_date' => $toDate, 'date_field' => $dateField]) }}" 
                   class="px-3.5 py-2 rounded-xl text-xs font-bold transition-all flex items-center gap-2 {{ $isSelected ? ($isSaparito ? 'bg-amber-600 text-white shadow-xs' : ($isAripl ? 'bg-blue-600 text-white shadow-xs' : 'bg-slate-900 text-white')) : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}">
                    <span>{{ $isSaparito ? '🏨' : ($isAripl ? '🏢' : '🏬') }} {{ $comp->name }}</span>
                    <span class="px-1.5 py-0.5 rounded-full text-[10px] {{ $isSelected ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-600' }}">
                        {{ $compCount }}
                    </span>
                </a>
            @endforeach
        </div>

        <!-- Search Bar -->
        <form method="GET" action="{{ route('onboarding.index') }}" class="flex items-center gap-2 w-full sm:w-auto">
            <input type="hidden" name="company_id" value="{{ $selectedCompanyId }}">
            <input type="hidden" name="status" value="{{ $statusFilter }}">
            <input type="hidden" name="from_date" value="{{ $fromDate }}">
            <input type="hidden" name="to_date" value="{{ $toDate }}">
            <input type="hidden" name="date_field" value="{{ $dateField }}">
            <div class="relative w-full sm:w-64">
                <input type="text" name="search" value="{{ $search }}" placeholder="Search candidate, mobile, email..." 
                       class="w-full pl-8 pr-3 py-1.5 text-xs rounded-xl bg-slate-50 border border-slate-200 focus:outline-hidden focus:ring-2 focus:ring-blue-500 text-slate-800">
                <svg class="w-3.5 h-3.5 text-slate-400 absolute left-2.5 top-2.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                </svg>
            </div>
            @if ($search)
                <a href="{{ route('onboarding.index', ['company_id' => $selectedCompanyId, 'status' => $statusFilter, 'from_date' => $fromDate, 'to_date' => $toDate, 'date_field' => $dateField]) }}" 
                   class="px-2.5 py-1.5 text-xs text-rose-600 hover:underline">Clear</a>
            @endif
        </form>
    </div>

    <!-- ========================================================================= -->
    <!-- DATE FILTER & DOWNLOAD EXCEL / CSV MODULE -->
    <!-- ========================================================================= -->
    <div class="bg-white rounded-2xl border border-slate-200 p-3 sm:p-4 shadow-xs" 
         x-data="{
             setPreset(preset) {
                 const today = new Date();
                 const formatYMD = (d) => {
                     const y = d.getFullYear();
                     const m = String(d.getMonth() + 1).padStart(2, '0');
                     const day = String(d.getDate()).padStart(2, '0');
                     return `${y}-${m}-${day}`;
                 };
                 if (preset === 'today') {
                     $refs.fromDateInput.value = formatYMD(today);
                     $refs.toDateInput.value = formatYMD(today);
                 } else if (preset === 'last7') {
                     const past = new Date();
                     past.setDate(past.getDate() - 7);
                     $refs.fromDateInput.value = formatYMD(past);
                     $refs.toDateInput.value = formatYMD(today);
                 } else if (preset === 'thisMonth') {
                     const firstDay = new Date(today.getFullYear(), today.getMonth(), 1);
                     $refs.fromDateInput.value = formatYMD(firstDay);
                     $refs.toDateInput.value = formatYMD(today);
                 } else if (preset === 'lastMonth') {
                     const firstDayPrev = new Date(today.getFullYear(), today.getMonth() - 1, 1);
                     const lastDayPrev = new Date(today.getFullYear(), today.getMonth(), 0);
                     $refs.fromDateInput.value = formatYMD(firstDayPrev);
                     $refs.toDateInput.value = formatYMD(lastDayPrev);
                 } else if (preset === 'all') {
                     $refs.fromDateInput.value = '';
                     $refs.toDateInput.value = '';
                 }
                 $refs.dateFilterForm.submit();
             }
         }">
        <form method="GET" action="{{ route('onboarding.index') }}" x-ref="dateFilterForm" class="flex flex-col lg:flex-row lg:items-center justify-between gap-3">
            <input type="hidden" name="company_id" value="{{ $selectedCompanyId }}">
            <input type="hidden" name="status" value="{{ $statusFilter }}">
            <input type="hidden" name="search" value="{{ $search }}">

            <!-- Left Controls: Date Field, Range, Quick Presets -->
            <div class="flex flex-wrap items-center gap-x-2.5 gap-y-3.5 sm:gap-y-4">
                
                <!-- Date Filter Label -->
                <div class="flex items-center gap-1.5 text-xs font-bold text-slate-700 mr-0.5">
                    <span class="p-1 rounded-lg bg-blue-50 text-blue-600">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 012.25-2.25h13.5A2.25 2.25 0 0121 7.5v11.25m-18 0A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75m-18 0v-7.5A2.25 2.25 0 015.25 9h13.5A2.25 2.25 0 0121 11.25v7.5" />
                        </svg>
                    </span>
                    <span>Date Filter:</span>
                </div>

                <!-- Date Field Type -->
                <select name="date_field" class="px-2.5 py-1.5 text-xs rounded-xl bg-slate-50 border border-slate-200 text-slate-700 font-semibold focus:outline-hidden focus:ring-2 focus:ring-blue-500">
                    <option value="created_at" {{ ($dateField ?? 'created_at') === 'created_at' ? 'selected' : '' }}>Registration Date</option>
                    <option value="submitted_at" {{ ($dateField ?? '') === 'submitted_at' ? 'selected' : '' }}>Submission Date</option>
                    <option value="invitation_sent_at" {{ ($dateField ?? '') === 'invitation_sent_at' ? 'selected' : '' }}>Invitation Date</option>
                    <option value="tentative_joining_date" {{ ($dateField ?? '') === 'tentative_joining_date' ? 'selected' : '' }}>Joining Date</option>
                </select>

                <!-- From Date -->
                <div class="flex items-center gap-1.5">
                    <span class="text-[11px] font-semibold text-slate-400">From</span>
                    <input type="date" name="from_date" x-ref="fromDateInput" value="{{ $fromDate ?? '' }}" 
                           class="px-2.5 py-1.5 text-xs rounded-xl bg-slate-50 border border-slate-200 text-slate-800 font-medium focus:outline-hidden focus:ring-2 focus:ring-blue-500">
                </div>

                <!-- To Date -->
                <div class="flex items-center gap-1.5">
                    <span class="text-[11px] font-semibold text-slate-400">To</span>
                    <input type="date" name="to_date" x-ref="toDateInput" value="{{ $toDate ?? '' }}" 
                           class="px-2.5 py-1.5 text-xs rounded-xl bg-slate-50 border border-slate-200 text-slate-800 font-medium focus:outline-hidden focus:ring-2 focus:ring-blue-500">
                </div>

                <!-- Submit Filter Button -->
                <button type="submit" 
                        class="px-3.5 py-1.5 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-xs font-bold transition-all shadow-xs cursor-pointer flex items-center gap-1.5">
                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 3c2.755 0 5.455.232 8.083.678.533.09.917.556.917 1.096v1.044a2.25 2.25 0 01-.659 1.591l-5.432 5.432a2.25 2.25 0 00-.659 1.591v2.927a2.25 2.25 0 01-1.244 2.013L9.75 21v-6.568a2.25 2.25 0 00-.659-1.591L3.659 7.409A2.25 2.25 0 013 5.818V4.774c0-.54.384-1.006.917-1.096A48.32 48.32 0 0112 3z" />
                    </svg>
                    <span>Apply</span>
                </button>

                <!-- Quick Presets -->
                <div class="hidden sm:flex items-center gap-1 pl-1 border-l border-slate-200">
                    <button type="button" @click="setPreset('today')" class="px-2 py-1 text-[11px] font-semibold text-slate-500 hover:text-blue-600 hover:bg-slate-100 rounded-lg transition-colors cursor-pointer">Today</button>
                    <button type="button" @click="setPreset('last7')" class="px-2 py-1 text-[11px] font-semibold text-slate-500 hover:text-blue-600 hover:bg-slate-100 rounded-lg transition-colors cursor-pointer">Last 7D</button>
                    <button type="button" @click="setPreset('thisMonth')" class="px-2 py-1 text-[11px] font-semibold text-slate-500 hover:text-blue-600 hover:bg-slate-100 rounded-lg transition-colors cursor-pointer">This Month</button>
                </div>

                <!-- Clear Filter if Active -->
                @if (!empty($fromDate) || !empty($toDate))
                    <a href="{{ route('onboarding.index', ['company_id' => $selectedCompanyId, 'status' => $statusFilter, 'search' => $search]) }}" 
                       class="px-2.5 py-1.5 rounded-xl bg-rose-50 hover:bg-rose-100 text-rose-700 text-xs font-bold transition-colors flex items-center gap-1"
                       title="Reset Date Range">
                        <span>✕ Clear Date</span>
                    </a>
                @endif
            </div>

            <!-- Right Controls: Download Excel & CSV Options -->
            <div class="flex items-center gap-2 flex-shrink-0 pt-2 lg:pt-0 border-t lg:border-t-0 border-slate-100">
                <span class="text-[11px] font-bold text-slate-400 uppercase tracking-wider hidden sm:inline mr-1">Download:</span>

                <!-- Download Excel Sheet Button -->
                <button type="submit" 
                        formaction="{{ route('onboarding.export') }}" 
                        name="format" 
                        value="xlsx"
                        title="Download Filtered Data as Excel Spreadsheet"
                        class="px-3.5 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold transition-all shadow-sm shadow-emerald-600/20 flex items-center gap-1.5 cursor-pointer hover:scale-102">
                    <svg class="w-4 h-4 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.88V16.5M7.5 12l4.5 4.5m0 0l4.5-4.5M12 3v13.5" />
                    </svg>
                    <span>Download Excel</span>
                </button>

                <!-- Download CSV Sheet Button -->
                <button type="submit" 
                        formaction="{{ route('onboarding.export') }}" 
                        name="format" 
                        value="csv"
                        title="Download Filtered Data as CSV File"
                        class="px-3.5 py-2 rounded-xl bg-white hover:bg-slate-100 text-slate-700 text-xs font-bold border border-slate-200 transition-all shadow-2xs flex items-center gap-1.5 cursor-pointer hover:scale-102">
                    <svg class="w-4 h-4 flex-shrink-0 text-slate-500" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 00-3.375-3.375h-1.5A1.125 1.125 0 0113.5 7.125v-1.5a3.375 3.375 0 00-3.375-3.375H8.25m0 12.75h7.5m-7.5 3H12M10.5 2.25H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 00-9-9z" />
                    </svg>
                    <span>Download CSV</span>
                </button>
            </div>
        </form>
    </div>

    <!-- ========================================================================= -->
    <!-- 7. STATUS FILTER TABS (Requirement 7) -->
    <!-- ========================================================================= -->
    <div class="flex flex-wrap items-center gap-2 border-b border-slate-200 pb-3 text-xs font-semibold">
        @php
            $statuses = [
                'all' => ['label' => 'All Statuses', 'count' => $stats['total_candidates']],
                'link_generated' => ['label' => 'Link Generated', 'count' => $candidates->where('onboarding_status', 'link_generated')->count()],
                'link_sent' => ['label' => 'Link Sent', 'count' => $candidates->where('onboarding_status', 'link_sent')->count()],
                'pending' => ['label' => 'Pending', 'count' => $stats['pending_submissions']],
                'submitted' => ['label' => 'Submitted', 'count' => $stats['submitted_forms']],
                'under_review' => ['label' => 'Under Review', 'count' => $stats['forms_under_review']],
                'approved' => ['label' => 'Approved', 'count' => $stats['approved_candidates']],
                'rejected' => ['label' => 'Rejected', 'count' => $stats['rejected_candidates']],
            ];
        @endphp

        @foreach ($statuses as $key => $meta)
            @php
                $isActive = (empty($statusFilter) && $key === 'all') || ($statusFilter === $key);
            @endphp
            <a href="{{ route('onboarding.index', ['company_id' => $selectedCompanyId, 'status' => $key, 'search' => $search, 'from_date' => $fromDate, 'to_date' => $toDate, 'date_field' => $dateField]) }}" 
               class="px-3 py-1.5 rounded-lg transition-colors flex items-center gap-1.5 {{ $isActive ? 'bg-blue-50 text-blue-700 font-bold border border-blue-200' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}">
                <span>{{ $meta['label'] }}</span>
                <span class="text-[10px] px-1.5 py-0.2 rounded-full {{ $isActive ? 'bg-blue-600 text-white' : 'bg-slate-200/70 text-slate-600' }}">
                    {{ $meta['count'] }}
                </span>
            </a>
        @endforeach
    </div>

    <!-- ========================================================================= -->
    <!-- 6. CANDIDATE LISTING TABLE (Requirement 6) -->
    <!-- Displays: Candidate Name, Company Name, Designation, Mobile, Email, -->
    <!-- Invitation Date, Submission Date, Onboarding Status, Actions -->
    <!-- ========================================================================= -->
    <div class="bg-white rounded-3xl border border-slate-200/80 shadow-xs overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs text-slate-700">
                <thead class="bg-slate-50 text-slate-500 font-bold uppercase text-[10px] tracking-wider border-b border-slate-200">
                    <tr>
                        <th class="py-3.5 px-4">Candidate Name</th>
                        <th class="py-3.5 px-4">Company Name</th>
                        <th class="py-3.5 px-4">Role</th>
                        <th class="py-3.5 px-4">Mobile & Email</th>
                        <th class="py-3.5 px-4">Invitation Date</th>
                        <th class="py-3.5 px-4">Submission Date</th>
                        <th class="py-3.5 px-4">Onboarding Status</th>
                        <th class="py-3.5 px-4 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 font-medium">
                    @forelse ($candidates as $cand)
                        @php
                            $tokenStr = $cand->latestToken?->token;
                            $onboardingUrl = $tokenStr ? route('portal.show', ['token' => $tokenStr]) : null;
                        @endphp
                        <tr class="hover:bg-slate-50/80 transition-colors">
                            
                            <!-- 1. Candidate Name -->
                            <td class="py-3.5 px-4">
                                <div class="flex items-center gap-3">
                                    <div class="w-9 h-9 rounded-full bg-slate-900 text-white font-bold text-xs flex items-center justify-center flex-shrink-0 shadow-xs">
                                        {{ strtoupper(substr($cand->first_name, 0, 1) . substr($cand->last_name ?? '', 0, 1)) }}
                                    </div>
                                    <div>
                                        <a href="{{ route('onboarding.show', $cand) }}" class="font-extrabold text-slate-900 hover:text-blue-600 block text-sm">
                                            {{ $cand->full_name }}
                                        </a>
                                        <span class="text-[11px] text-slate-400">#CAND-{{ str_pad($cand->id, 4, '0', STR_PAD_LEFT) }}</span>
                                    </div>
                                </div>
                            </td>

                            <!-- 2. Company Name -->
                            <td class="py-3.5 px-4">
                                @if (str_contains(strtolower($cand->company?->name ?? ''), 'saparito'))
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-bold bg-amber-50 text-amber-900 border border-amber-200">
                                        <span>🏨</span> {{ $cand->company?->name }}
                                    </span>
                                @elseif (str_contains(strtolower($cand->company?->name ?? ''), 'aripl'))
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-bold bg-blue-50 text-blue-900 border border-blue-200">
                                        <span>🏢</span> {{ $cand->company?->name }}
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-bold bg-slate-100 text-slate-800 border border-slate-200">
                                        {{ $cand->company?->name ?? 'Default Company' }}
                                    </span>
                                @endif
                            </td>

                            <!-- 3. Role -->
                            <td class="py-3.5 px-4 font-semibold text-slate-800">
                                {{ $cand->role_name }}
                            </td>

                            <!-- 4. Mobile & Email -->
                            <td class="py-3.5 px-4 text-xs">
                                <div class="text-slate-800 font-semibold">{{ $cand->mobile }}</div>
                                <div class="text-slate-400 text-[11px]">{{ $cand->email }}</div>
                            </td>

                            <!-- 5. Invitation Date -->
                            <td class="py-3.5 px-4 text-xs text-slate-600">
                                {{ $cand->invitation_sent_at ? $cand->invitation_sent_at->format('d M, Y') : ($cand->created_at ? $cand->created_at->format('d M, Y') : '—') }}
                            </td>

                            <!-- 6. Submission Date -->
                            <td class="py-3.5 px-4 text-xs">
                                @if ($cand->submitted_at)
                                    <div class="font-bold text-slate-800">{{ $cand->submitted_at->format('d M, Y') }}</div>
                                    <div class="text-[10px] text-slate-400">{{ $cand->submitted_at->format('h:i A') }}</div>
                                @else
                                    <span class="text-slate-400 italic">Not submitted</span>
                                @endif
                            </td>

                            <!-- 7. Onboarding Status -->
                            <td class="py-3.5 px-4">
                                <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[11px] font-bold border {{ $cand->status_badge_classes }}">
                                    <span class="w-1.5 h-1.5 rounded-full {{ $cand->onboarding_status === 'approved' ? 'bg-emerald-500' : ($cand->onboarding_status === 'submitted' ? 'bg-blue-500' : ($cand->onboarding_status === 'under_review' ? 'bg-indigo-500' : ($cand->onboarding_status === 'rejected' ? 'bg-rose-500' : 'bg-amber-500'))) }}"></span>
                                    {{ $cand->status_label }}
                                </span>
                            </td>

                            <!-- 8. Actions (View / Edit / Approve / Reject / Share) -->
                            <td class="py-3.5 px-4 text-right">
                                <div class="inline-flex items-center gap-1">
                                    <!-- View -->
                                    <a href="{{ route('onboarding.show', $cand) }}" 
                                       title="View Candidate Full Profile & Documents"
                                       class="px-2.5 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold transition-colors">
                                        View
                                    </a>

                                    <!-- Edit -->
                                    <a href="{{ route('onboarding.edit', $cand) }}" 
                                       title="Edit Candidate Details"
                                       class="px-2.5 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold transition-colors">
                                        Edit
                                    </a>

                                    <!-- Experience Letter (Approved Candidates Only) -->
                                    @if ($cand->onboarding_status === 'approved')
                                        @if ($cand->employee)
                                            <a href="{{ route('employees.show', $cand->employee) }}" 
                                               title="View Employee Profile ({{ $cand->employee->employee_code }})"
                                               class="px-2.5 py-1.5 rounded-lg bg-blue-50 hover:bg-blue-600 text-blue-700 hover:text-white border border-blue-200 text-xs font-bold transition-all inline-flex items-center gap-1">
                                                <span>👤</span>
                                                <span>Employee</span>
                                            </a>
                                        @endif
                                        <a href="{{ route('onboarding.experience_letter.download', $cand) }}" 
                                           title="Download Experience Letter (PDF)"
                                           class="px-2.5 py-1.5 rounded-lg bg-orange-50 hover:bg-orange-600 text-orange-700 hover:text-white border border-orange-200 text-xs font-bold transition-all inline-flex items-center gap-1">
                                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                                            Exp. Letter
                                        </a>
                                    @endif

                                    <!-- Approve (if submitted or under review) -->
                                    @if ($cand->onboarding_status !== 'approved')
                                        <button type="button" @click="openApproveModal({{ $cand->id }}, '{{ addslashes($cand->full_name) }}')" 
                                                title="Approve Candidate"
                                                class="px-2.5 py-1.5 rounded-lg bg-emerald-50 hover:bg-emerald-600 text-emerald-700 hover:text-white border border-emerald-200 text-xs font-bold transition-all cursor-pointer">
                                            ✓ Approve
                                        </button>
                                    @endif

                                    <!-- Reject (if not already rejected) -->
                                    @if ($cand->onboarding_status !== 'rejected')
                                        <button type="button" @click="openRejectModal({{ $cand->id }}, '{{ addslashes($cand->full_name) }}')" 
                                                title="Reject Submission"
                                                class="px-2.5 py-1.5 rounded-lg bg-rose-50 hover:bg-rose-600 text-rose-700 hover:text-white border border-rose-200 text-xs font-semibold transition-all cursor-pointer">
                                            ✕ Reject
                                        </button>
                                    @endif

                                    <!-- Delete (Permission-based, non-approved candidates only) -->
                                    @can('delete', $cand)
                                        <form method="POST" action="{{ route('onboarding.destroy', $cand) }}" class="inline" onsubmit="return confirm('Are you sure you want to delete the onboarding record for {{ addslashes($cand->full_name) }}? This action cannot be undone.');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" 
                                                    title="Delete Onboarding Record"
                                                    class="px-2.5 py-1.5 rounded-lg bg-rose-50 hover:bg-rose-600 text-rose-700 hover:text-white border border-rose-200 text-xs font-semibold transition-all cursor-pointer inline-flex items-center gap-1">
                                                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                                </svg>
                                                <span>Delete</span>
                                            </button>
                                        </form>
                                    @endcan

                                    <!-- Share / Copy Link options -->
                                    @if ($onboardingUrl)
                                        <button type="button" 
                                                @click="openShareModal({ 
                                                    id: {{ $cand->id }}, 
                                                    name: '{{ addslashes($cand->full_name) }}', 
                                                    company: '{{ addslashes($cand->company?->name ?? '') }}', 
                                                    url: '{{ $onboardingUrl }}', 
                                                    mobile: '{{ $cand->mobile }}', 
                                                    email: '{{ $cand->email }}' 
                                                })"
                                                title="Share or Copy Onboarding Link" 
                                                class="p-1.5 rounded-lg text-slate-400 hover:text-blue-600 hover:bg-blue-50 border border-transparent hover:border-blue-200 transition-all cursor-pointer">
                                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8.684 13.342C8.886 12.938 9 12.482 9 12c0-.482-.114-.938-.316-1.342m0 2.684a3 3 0 110-2.684m0 2.684l6.632 3.316m-6.632-6l6.632-3.316m0 0a3 3 0 105.367-2.684 3 3 0 00-5.367 2.684zm0 9.316a3 3 0 105.368 2.684 3 3 0 00-5.368-2.684z"/>
                                            </svg>
                                        </button>
                                    @endif
                                </div>
                            </td>

                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="py-12 text-center text-slate-400">
                                <p class="text-sm font-semibold">No candidates found matching the selected filters.</p>
                                <p class="text-xs text-slate-400 mt-1">Try switching company or status filter, or generate a new candidate link above.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- Pagination -->
        @if ($candidates->hasPages())
            <div class="p-4 border-t border-slate-100">
                {{ $candidates->links() }}
            </div>
        @endif
    </div>

    <!-- ========================================================================= -->
    <!-- MODAL: GENERATE ONBOARDING LINK (Requirement 3) -->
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
                        <p class="text-xs text-slate-400">Select company to generate unique passwordless candidate link</p>
                    </div>
                </div>
                <button @click="generateModal = false" class="text-slate-400 hover:text-slate-600 text-lg font-bold">
                    &times;
                </button>
            </div>

            <form action="{{ route('onboarding.generate_link') }}" method="POST" class="space-y-4 mt-5">
                @csrf

                <!-- Company Selection: Requirement 3 (Company 1 vs Company 2) -->
                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">
                        Select Company <span class="text-rose-500">*</span>
                    </label>
                    <div class="grid grid-cols-2 sm:grid-cols-3 gap-3">
                        @foreach ($companies as $comp)
                            @php
                                $isSap = str_contains(strtolower($comp->name), 'saparito');
                            @endphp
                            <label class="relative flex flex-col p-3 rounded-2xl border cursor-pointer transition-all text-center"
                                   :class="modalCompanyId == {{ $comp->id }} ? 'bg-blue-50/80 border-blue-500 ring-2 ring-blue-500/20' : 'bg-slate-50 border-slate-200 hover:bg-slate-100'">
                                <input type="radio" name="company_id" value="{{ $comp->id }}" class="sr-only" 
                                       x-model="modalCompanyId" 
                                       @change="updateModalRoles(modalCompanyId)"
                                       required>
                                <span class="text-lg mb-1">{{ $isSap ? '🏨' : '🏢' }}</span>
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
                    <select name="role_id" id="modal_role_id" required 
                            class="w-full px-3.5 py-2 text-xs rounded-xl bg-slate-50 border border-slate-200 focus:outline-hidden focus:ring-2 focus:ring-blue-500 text-slate-800 font-medium">
                        <option value="">-- Select Role from Master --</option>
                        @foreach ($modalRoles as $r)
                            <option value="{{ $r->id }}">
                                {{ $r->name }}
                            </option>
                        @endforeach
                    </select>
                    <p class="text-[10px] text-slate-400 mt-0.5">Dynamically loaded from Role Master.</p>
                </div>

                <!-- Mobile & Email -->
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
                        Generate & Open Sharing Options
                    </button>
                </div>
            </form>

        </div>
    </div>

    <!-- ========================================================================= -->
    <!-- MODAL: SHARE CANDIDATE LINK (WhatsApp, Email, Copy Link) -->
    <!-- ========================================================================= -->
    <div x-show="shareModal" 
         class="fixed inset-0 z-50 overflow-y-auto bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4" 
         x-cloak>
        <div class="bg-white rounded-3xl max-w-md w-full p-6 shadow-2xl border border-slate-200 space-y-4" 
             @click.away="shareModal = false" 
             x-data="{ shareCopied: false }">
            
            <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                <div>
                    <h3 class="text-base font-bold text-slate-900">Share Onboarding Link</h3>
                    <p class="text-xs text-slate-400" x-text="'Candidate: ' + (activeShareCandidate?.name || '')"></p>
                </div>
                <button @click="shareModal = false" class="text-slate-400 hover:text-slate-600 text-lg font-bold">
                    &times;
                </button>
            </div>

            <!-- URL display & copy -->
            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Unique Candidate Link</label>
                <div class="flex items-center gap-2">
                    <input type="text" readonly :value="activeShareCandidate?.url || ''" 
                           class="w-full px-3 py-2 text-xs rounded-xl bg-slate-50 border border-slate-200 text-slate-800 font-mono select-all focus:outline-hidden">
                    <button type="button" @click="navigator.clipboard.writeText(activeShareCandidate?.url || ''); shareCopied = true; setTimeout(() => shareCopied = false, 2500)" 
                            class="px-3 py-2 rounded-xl text-xs font-bold transition-all flex items-center gap-1 flex-shrink-0 cursor-pointer"
                            :class="shareCopied ? 'bg-emerald-600 text-white' : 'bg-slate-800 text-white hover:bg-slate-900'">
                        <span x-text="shareCopied ? '✓ Copied' : 'Copy'"></span>
                    </button>
                </div>
            </div>

            <!-- Sharing buttons -->
            <div class="space-y-2 pt-2">
                <!-- WhatsApp -->
                <button type="button" 
                        @click="
                            let phone = (activeShareCandidate?.mobile || '').replace(/\D/g, '');
                            let msg = encodeURIComponent('Hello ' + (activeShareCandidate?.name || '') + ',\n\nWelcome to ' + (activeShareCandidate?.company || 'our company') + '! Please complete your official Employee Joining Form using this secure link:\n' + (activeShareCandidate?.url || '') + '\n\nHighbrowHR Team');
                            window.open('https://api.whatsapp.com/send?phone=' + phone + '&text=' + msg, '_blank');
                            fetch('{{ url('onboarding/candidates') }}/' + activeShareCandidate.id + '/share', { method: 'POST', headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}', 'Content-Type': 'application/json' }, body: JSON.stringify({ channel: 'whatsapp' }) });
                        " 
                        class="w-full py-2.5 px-4 rounded-xl bg-[#25D366] hover:bg-[#20ba5a] text-white font-bold text-xs flex items-center justify-center gap-2 shadow-sm transition-all cursor-pointer">
                    <svg class="w-4 h-4 fill-current" viewBox="0 0 24 24"><path d="M.057 24l1.687-6.163c-1.041-1.804-1.588-3.849-1.587-5.946.003-6.556 5.338-11.891 11.893-11.891 3.181.001 6.167 1.24 8.413 3.488 2.245 2.248 3.481 5.236 3.48 8.414-.003 6.557-5.338 11.892-11.893 11.892-1.99-.001-3.951-.5-5.688-1.448l-6.305 1.654zm6.597-3.807c1.676.995 3.276 1.591 5.392 1.592 5.448 0 9.886-4.434 9.889-9.885.002-5.462-4.415-9.89-9.881-9.892-5.452 0-9.887 4.434-9.889 9.884-.001 2.225.651 3.891 1.746 5.634l-.999 3.648 3.742-.981zm11.387-5.464c-.074-.124-.272-.198-.57-.347-.297-.149-1.758-.868-2.031-.967-.272-.099-.47-.149-.669.149-.198.297-.768.967-.941 1.165-.173.198-.347.223-.644.074-.297-.149-1.255-.462-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.297-.347.446-.521.151-.172.2-.296.3-.495.099-.198.05-.372-.025-.521-.075-.148-.669-1.611-.916-2.206-.242-.579-.487-.501-.669-.51l-.57-.01c-.198 0-.52.074-.792.372s-1.04 1.016-1.04 2.479 1.065 2.876 1.213 3.074c.149.198 2.095 3.2 5.076 4.487.709.306 1.263.489 1.694.626.712.226 1.36.194 1.872.118.571-.085 1.758-.719 2.006-1.413.248-.695.248-1.29.173-1.414z"/></svg>
                    <span>Share via WhatsApp</span>
                </button>

                <!-- Email -->
                <button type="button" 
                        @click="
                            let subject = encodeURIComponent('Employee Joining Form – ' + (activeShareCandidate?.company || ''));
                            let body = encodeURIComponent('Dear ' + (activeShareCandidate?.name || '') + ',\n\nWelcome to ' + (activeShareCandidate?.company || '') + '!\n\nPlease complete your Employee Joining Form via this secure link:\n' + (activeShareCandidate?.url || '') + '\n\nHR Department');
                            window.location.href = 'mailto:' + (activeShareCandidate?.email || '') + '?subject=' + subject + '&body=' + body;
                            fetch('{{ url('onboarding/candidates') }}/' + activeShareCandidate.id + '/share', { method: 'POST', headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}', 'Content-Type': 'application/json' }, body: JSON.stringify({ channel: 'email' }) });
                        " 
                        class="w-full py-2.5 px-4 rounded-xl bg-slate-800 hover:bg-slate-900 text-white font-bold text-xs flex items-center justify-center gap-2 shadow-sm transition-all cursor-pointer">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg>
                    <span>Share via Email</span>
                </button>
            </div>

            <div class="pt-2 text-center">
                <button type="button" @click="shareModal = false" class="text-xs text-slate-500 hover:underline">Close</button>
            </div>

        </div>
    </div>

    <!-- ========================================================================= -->
    <!-- MODAL: APPROVE CANDIDATE -->
    <!-- ========================================================================= -->
    <div x-show="approveModal" 
         class="fixed inset-0 z-50 overflow-y-auto bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4" 
         x-cloak>
        <div class="bg-white rounded-3xl max-w-sm w-full p-6 shadow-2xl border border-slate-200 space-y-4" 
             @click.away="approveModal = false">
            <div class="w-12 h-12 rounded-2xl bg-emerald-100 text-emerald-600 flex items-center justify-center text-xl font-bold mx-auto">
                ✓
            </div>
            <div class="text-center">
                <h3 class="text-base font-extrabold text-slate-900">Approve Candidate</h3>
                <p class="text-xs text-slate-500 mt-1">
                    Are you sure you want to approve onboarding for <strong class="text-slate-800" x-text="activeCandidateName"></strong>?
                </p>
            </div>

            <form :action="'{{ url('onboarding/candidates') }}/' + activeCandidateId + '/approve'" method="POST" class="space-y-3">
                @csrf
                <div>
                    <label class="block text-[11px] font-bold text-slate-600 mb-1">Approval Remarks (Optional)</label>
                    <textarea name="remarks" rows="2" placeholder="All documents verified and approved." 
                              class="w-full p-2.5 text-xs rounded-xl bg-slate-50 border border-slate-200 text-slate-800 focus:outline-hidden focus:ring-2 focus:ring-emerald-500"></textarea>
                </div>
                <div class="flex items-center gap-2 pt-2">
                    <button type="button" @click="approveModal = false" class="w-1/2 py-2 rounded-xl text-xs font-semibold text-slate-600 hover:bg-slate-100">Cancel</button>
                    <button type="submit" class="w-1/2 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs shadow-md">Confirm Approval</button>
                </div>
            </form>
        </div>
    </div>

    <!-- ========================================================================= -->
    <!-- MODAL: REJECT CANDIDATE -->
    <!-- ========================================================================= -->
    <div x-show="rejectModal" 
         class="fixed inset-0 z-50 overflow-y-auto bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4" 
         x-cloak>
        <div class="bg-white rounded-3xl max-w-sm w-full p-6 shadow-2xl border border-slate-200 space-y-4" 
             @click.away="rejectModal = false">
            <div class="w-12 h-12 rounded-2xl bg-rose-100 text-rose-600 flex items-center justify-center text-xl font-bold mx-auto">
                ✕
            </div>
            <div class="text-center">
                <h3 class="text-base font-extrabold text-slate-900">Reject Submission</h3>
                <p class="text-xs text-slate-500 mt-1">
                    Please provide a reason for rejecting <strong class="text-slate-800" x-text="activeCandidateName"></strong>:
                </p>
            </div>

            <form :action="'{{ url('onboarding/candidates') }}/' + activeCandidateId + '/reject'" method="POST" class="space-y-3">
                @csrf
                <div>
                    <label class="block text-[11px] font-bold text-slate-700 mb-1">Rejection Reason <span class="text-rose-500">*</span></label>
                    <textarea name="rejection_reason" required rows="3" placeholder="e.g. Incomplete or mismatched Aadhaar details." 
                              class="w-full p-2.5 text-xs rounded-xl bg-slate-50 border border-slate-200 text-slate-800 focus:outline-hidden focus:ring-2 focus:ring-rose-500"></textarea>
                </div>
                <div class="flex items-center gap-2 pt-2">
                    <button type="button" @click="rejectModal = false" class="w-1/2 py-2 rounded-xl text-xs font-semibold text-slate-600 hover:bg-slate-100">Cancel</button>
                    <button type="submit" class="w-1/2 py-2 rounded-xl bg-rose-600 hover:bg-rose-700 text-white font-bold text-xs shadow-md">Reject</button>
                </div>
            </form>
        </div>
    </div>

</div>
@endsection

