@php
    $isHrVariant = ($variant ?? 'default') === 'hr';
    $authUser = auth()->user();

    $hasEmployeeProfile = $authUser && (
        $authUser->employee()->exists()
        || \App\Models\Employee::where(function ($q) use ($authUser) {
            $q->where('user_id', $authUser->id)
                ->orWhere('official_email', $authUser->email);
        })->exists()
    );

    $hasDirectReports = $authUser && \App\Models\Employee::where('reporting_manager_id', $authUser->id)->exists();
    $canViewAdminDsr = $authUser && $authUser->can('dsr.admin.view');
    $canViewTeamDsr = $authUser && ($hasDirectReports || (! $canViewAdminDsr && $authUser->can('dsr.team.view')));
    $showPersonalDsr = $hasEmployeeProfile || (! $canViewAdminDsr && ! $canViewTeamDsr);

    $isDsrDashboardActive = request()->routeIs('dsr.index', 'dsr.create');
    $isMyReportsActive = request()->routeIs('dsr.my-reports', 'dsr.show', 'dsr.edit');
    $isTeamDsrActive = request()->routeIs('dsr.team');
    $isAdminDsrActive = request()->routeIs('dsr.admin');
@endphp

<!-- Daily Status Report (DSR) -->
<div x-data="{ open: {{ request()->routeIs('dsr.*') ? 'true' : 'false' }} }" class="space-y-1">
    <button type="button"
            @click="open = !open"
            class="w-full flex items-center justify-between px-3.5 {{ $isHrVariant ? 'py-3 transition-all' : 'py-2.5 transition-colors' }} rounded-xl cursor-pointer {{ request()->routeIs('dsr.*') ? 'bg-blue-50 text-blue-700 font-bold' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}">
        <div class="flex items-center gap-3">
            <svg class="{{ $isHrVariant ? 'w-5 h-5' : 'w-4 h-4' }} flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4" />
            </svg>
            <span class="{{ $isHrVariant ? 'text-sm' : '' }}">Daily Report (DSR)</span>
        </div>
        <svg class="w-3.5 h-3.5 text-slate-400 transition-transform duration-200 flex-shrink-0"
             :class="open ? 'rotate-180 text-blue-600' : ''"
             fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
        </svg>
    </button>

    <div x-show="open"
         x-cloak
         x-transition:enter="transition ease-out duration-200"
         x-transition:enter-start="opacity-0 -translate-y-1"
         x-transition:enter-end="opacity-100 translate-y-0"
         x-transition:leave="transition ease-in duration-150"
         x-transition:leave-start="opacity-100 translate-y-0"
         x-transition:leave-end="opacity-0 -translate-y-1"
         class="ml-4 pl-3 py-1 space-y-1 border-l-2 border-slate-100">

        @if ($showPersonalDsr)
            <a href="{{ route('dsr.index') }}"
               class="flex items-center gap-2.5 px-3 py-2 rounded-lg transition-colors {{ $isDsrDashboardActive ? 'bg-blue-600 text-white shadow-xs font-bold' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}">
                <svg class="w-3.5 h-3.5 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/></svg>
                <span>DSR Dashboard</span>
            </a>

            <a href="{{ route('dsr.my-reports') }}"
               class="flex items-center gap-2.5 px-3 py-2 rounded-lg transition-colors {{ $isMyReportsActive ? 'bg-blue-600 text-white shadow-xs font-bold' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}">
                <svg class="w-3.5 h-3.5 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2" /></svg>
                <span>My DSR Reports</span>
            </a>
        @endif

        @if ($canViewTeamDsr)
            <a href="{{ route('dsr.team') }}"
               class="flex items-center gap-2.5 px-3 py-2 rounded-lg transition-colors {{ $isTeamDsrActive ? 'bg-blue-600 text-white shadow-xs font-bold' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}">
                <svg class="w-3.5 h-3.5 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z" /></svg>
                <span>Team DSRs</span>
            </a>
        @endif

        @if ($canViewAdminDsr)
            <a href="{{ route('dsr.admin') }}"
               class="flex items-center gap-2.5 px-3 py-2 rounded-lg transition-colors {{ $isAdminDsrActive ? 'bg-blue-600 text-white shadow-xs font-bold' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}">
                <svg class="w-3.5 h-3.5 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z" /></svg>
                <span>Central DSR Monitor</span>
            </a>
        @endif
    </div>
</div>
