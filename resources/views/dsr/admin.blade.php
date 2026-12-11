@extends('layouts.app')

@section('content')
<div class="space-y-6" x-data="adminDsrApp()">

    <!-- Header Section -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 pb-2 border-b border-slate-200">
        <div>
            <div class="flex items-center gap-2.5">
                <h1 class="text-2xl font-black text-slate-900 tracking-tight">Centralized DSR Monitoring</h1>
                <span class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-slate-900 text-white">
                    HR & Admin Control Panel
                </span>
            </div>
            <p class="text-xs text-slate-500 mt-0.5">
                Monitor company-wide employee work progress, task completion, working hours, and pending submissions without approval overhead.
            </p>
        </div>

        <div class="flex items-center gap-2.5 flex-wrap">
            <!-- Export to Excel Button -->
            <a href="{{ route('dsr.export', request()->query()) }}"
               class="px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs shadow-md shadow-emerald-600/20 flex items-center gap-2 transition-all">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                </svg>
                <span>Export to Excel (.xlsx)</span>
            </a>

            <a href="{{ route('dsr.my-reports') }}"
               class="px-3.5 py-2 rounded-xl bg-white hover:bg-slate-50 text-slate-700 font-bold text-xs border border-slate-200 shadow-2xs flex items-center gap-1.5 transition-colors">
                <svg class="w-4 h-4 text-slate-500" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                <span>My Own DSR</span>
            </a>

            <a href="{{ route('dsr.index') }}"
               class="px-3.5 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-xs transition-colors">
                <span>&larr; Dashboard</span>
            </a>
        </div>
    </div>

    <!-- HR/Admin Summary KPI Widgets -->
    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-3.5">
        <div class="p-4 rounded-2xl bg-white border border-slate-200 shadow-xs">
            <span class="text-[11px] font-bold text-slate-400 uppercase tracking-wider block">Total Personnel</span>
            <div class="text-2xl font-black text-slate-800 mt-1">{{ $metrics['total_employees'] }}</div>
            <span class="text-[11px] text-slate-500 font-medium">In selected filter</span>
        </div>

        <div class="p-4 rounded-2xl bg-white border border-slate-200 shadow-xs">
            <span class="text-[11px] font-bold text-emerald-600 uppercase tracking-wider block">Submitted DSRs</span>
            <div class="text-2xl font-black text-emerald-600 mt-1">{{ $metrics['submitted_reports'] }}</div>
            <span class="text-[11px] text-slate-500 font-medium">Locked reports</span>
        </div>

        <div class="p-4 rounded-2xl bg-white border border-slate-200 shadow-xs">
            <span class="text-[11px] font-bold text-rose-600 uppercase tracking-wider block">Pending Today</span>
            <div class="text-2xl font-black text-rose-600 mt-1">{{ $metrics['pending_submissions'] }}</div>
            <span class="text-[11px] text-slate-500 font-medium">Working non-exempt</span>
        </div>

        <div class="p-4 rounded-2xl bg-white border border-slate-200 shadow-xs">
            <span class="text-[11px] font-bold text-blue-600 uppercase tracking-wider block">Recorded Hours</span>
            <div class="text-2xl font-black text-blue-600 mt-1">{{ number_format($metrics['total_recorded_hours'], 1) }}h</div>
            <span class="text-[11px] text-slate-500 font-medium">Total reported</span>
        </div>

        <div class="p-4 rounded-2xl bg-white border border-slate-200 shadow-xs">
            <span class="text-[11px] font-bold text-rose-600 uppercase tracking-wider block">Blockers Flagged</span>
            <div class="text-2xl font-black text-rose-600 mt-1">{{ $metrics['reports_with_blockers'] ?? 0 }}</div>
            <span class="text-[11px] text-slate-500 font-medium">Reports with issues</span>
        </div>
    </div>

    <!-- Filter Form Card -->
    <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-xs">
        <form method="GET" action="{{ route('dsr.admin') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 items-end">
            
            <!-- Company (if cross-tenant) -->
            @if (count($companies) > 1)
                <div>
                    <label class="block text-[11px] font-bold text-slate-500 uppercase tracking-wider mb-1">Company / Tenant</label>
                    <select name="company_id" class="w-full text-xs font-semibold rounded-xl border-slate-200 focus:border-blue-500 focus:ring-blue-500 bg-slate-50">
                        <option value="">All Companies</option>
                        @foreach ($companies as $comp)
                            <option value="{{ $comp->id }}" {{ ($filters['company_id'] ?? '') == $comp->id ? 'selected' : '' }}>
                                {{ $comp->name }}
                            </option>
                        @endforeach
                    </select>
                </div>
            @endif

            <!-- Department -->
            <div>
                <label class="block text-[11px] font-bold text-slate-500 uppercase tracking-wider mb-1">Department</label>
                <select name="department_id" class="w-full text-xs font-semibold rounded-xl border-slate-200 focus:border-blue-500 focus:ring-blue-500 bg-slate-50">
                    <option value="">All Departments</option>
                    @foreach ($departments as $dept)
                        <option value="{{ $dept->id }}" {{ ($filters['department_id'] ?? '') == $dept->id ? 'selected' : '' }}>
                            {{ $dept->name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <!-- Reporting Manager -->
            <div>
                <label class="block text-[11px] font-bold text-slate-500 uppercase tracking-wider mb-1">Reporting Manager</label>
                <select name="reporting_manager_id" class="w-full text-xs font-semibold rounded-xl border-slate-200 focus:border-blue-500 focus:ring-blue-500 bg-slate-50">
                    <option value="">All Managers</option>
                    @foreach ($managers as $mgr)
                        <option value="{{ $mgr->id }}" {{ ($filters['reporting_manager_id'] ?? '') == $mgr->id ? 'selected' : '' }}>
                            {{ $mgr->name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <!-- Specific Employee -->
            <div>
                <label class="block text-[11px] font-bold text-slate-500 uppercase tracking-wider mb-1">Employee</label>
                <select name="employee_id" class="w-full text-xs font-semibold rounded-xl border-slate-200 focus:border-blue-500 focus:ring-blue-500 bg-slate-50">
                    <option value="">All Personnel</option>
                    @foreach ($employees as $emp)
                        <option value="{{ $emp->id }}" {{ ($filters['employee_id'] ?? '') == $emp->id ? 'selected' : '' }}>
                            {{ $emp->full_name }} ({{ $emp->employee_code }})
                        </option>
                    @endforeach
                </select>
            </div>

            <!-- Date Filter -->
            <div>
                <label class="block text-[11px] font-bold text-slate-500 uppercase tracking-wider mb-1">Specific Date</label>
                <input type="date" name="date" value="{{ $filters['date'] ?? '' }}"
                       class="w-full text-xs font-semibold rounded-xl border-slate-200 focus:border-blue-500 focus:ring-blue-500 bg-slate-50">
            </div>

            <!-- Month Filter -->
            <div>
                <label class="block text-[11px] font-bold text-slate-500 uppercase tracking-wider mb-1">Month</label>
                <select name="month" class="w-full text-xs font-semibold rounded-xl border-slate-200 focus:border-blue-500 focus:ring-blue-500 bg-slate-50">
                    <option value="">All Months</option>
                    @for ($m = 1; $m <= 12; $m++)
                        <option value="{{ $m }}" {{ ($filters['month'] ?? $selected_month) == $m ? 'selected' : '' }}>
                            {{ \Carbon\Carbon::create(2026, $m, 1)->format('F') }}
                        </option>
                    @endfor
                </select>
            </div>

            <!-- Year Filter -->
            <div>
                <label class="block text-[11px] font-bold text-slate-500 uppercase tracking-wider mb-1">Year</label>
                <select name="year" class="w-full text-xs font-semibold rounded-xl border-slate-200 focus:border-blue-500 focus:ring-blue-500 bg-slate-50">
                    @for ($y = \Carbon\Carbon::now()->year - 1; $y <= \Carbon\Carbon::now()->year + 1; $y++)
                        <option value="{{ $y }}" {{ ($filters['year'] ?? $selected_year) == $y ? 'selected' : '' }}>
                            {{ $y }}
                        </option>
                    @endfor
                </select>
            </div>

            <!-- Status Filter -->
            <div>
                <label class="block text-[11px] font-bold text-slate-500 uppercase tracking-wider mb-1">Status</label>
                <select name="status" class="w-full text-xs font-semibold rounded-xl border-slate-200 focus:border-blue-500 focus:ring-blue-500 bg-slate-50">
                    <option value="">All Statuses</option>
                    <option value="submitted" {{ ($filters['status'] ?? '') === 'submitted' ? 'selected' : '' }}>Submitted Only</option>
                    <option value="draft" {{ ($filters['status'] ?? '') === 'draft' ? 'selected' : '' }}>Draft Only</option>
                </select>
            </div>

            <!-- Filter Actions -->
            <div class="sm:col-span-2 lg:col-span-4 flex items-center justify-end gap-2 pt-2 border-t border-slate-100">
                <a href="{{ route('dsr.admin') }}"
                   class="px-3.5 py-1.5 rounded-xl border border-slate-200 text-slate-600 hover:bg-slate-50 text-xs font-bold transition-colors">
                    Reset All Filters
                </a>

                <button type="submit"
                        class="px-5 py-1.5 rounded-xl bg-slate-900 hover:bg-slate-800 text-white font-bold text-xs shadow-xs transition-colors flex items-center gap-1.5">
                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z"/></svg>
                    <span>Filter Reports</span>
                </button>
            </div>
        </form>
    </div>

    <!-- Main Content Tabs / Sub-view -->
    <div x-data="{ tab: 'reports' }" class="space-y-4">
        
        <!-- Tab Navigation -->
        <div class="flex items-center gap-2 border-b border-slate-200 pb-2">
            <button type="button" @click="tab = 'reports'"
                    class="px-4 py-2 rounded-xl font-bold text-xs transition-all flex items-center gap-2"
                    :class="tab === 'reports' ? 'bg-slate-900 text-white shadow-xs' : 'text-slate-600 hover:bg-slate-100'">
                <span>Report Records</span>
                <span class="px-2 py-0.5 rounded-full text-[10px]"
                      :class="tab === 'reports' ? 'bg-slate-800 text-white' : 'bg-slate-200 text-slate-700'"
                      x-text="'{{ $reports->total() }}'"></span>
            </button>

            <button type="button" @click="tab = 'pending'"
                    class="px-4 py-2 rounded-xl font-bold text-xs transition-all flex items-center gap-2"
                    :class="tab === 'pending' ? 'bg-rose-600 text-white shadow-xs' : 'text-slate-600 hover:bg-slate-100'">
                <span>Pending Submissions Today</span>
                <span class="px-2 py-0.5 rounded-full text-[10px]"
                      :class="tab === 'pending' ? 'bg-rose-700 text-white' : 'bg-slate-200 text-slate-700'"
                      x-text="'{{ $metrics['pending_submissions'] }}'"></span>
            </button>
        </div>

        <!-- 1. Report Records Table -->
        <div x-show="tab === 'reports'" class="bg-white rounded-2xl border border-slate-200 shadow-xs overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse text-xs">
                    <thead>
                        <tr class="bg-slate-50 border-b border-slate-200 text-slate-600 font-bold uppercase tracking-wider text-[10px]">
                            <th class="py-3 px-4">Employee</th>
                            <th class="py-3 px-3">Company & Dept</th>
                            <th class="py-3 px-3">Manager</th>
                            <th class="py-3 px-3">Date</th>
                            <th class="py-3 px-4">Work Description</th>
                            <th class="py-3 px-2.5 text-center">Blockers</th>
                            <th class="py-3 px-3 text-right">Hours</th>
                            <th class="py-3 px-3 text-center">Status</th>
                            <th class="py-3 px-4 text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 font-medium text-slate-700">
                        @forelse ($reports as $row)
                            <tr class="hover:bg-slate-50/80 transition-colors">
                                <td class="py-3 px-4 whitespace-nowrap">
                                    <div class="font-bold text-slate-900">{{ $row->employee?->full_name }}</div>
                                    <div class="text-[11px] text-slate-400 font-mono">{{ $row->employee?->employee_code }}</div>
                                </td>

                                <td class="py-3 px-3 whitespace-nowrap">
                                    <div class="text-slate-800">{{ $row->employee?->company?->name ?? '—' }}</div>
                                    <div class="text-[11px] text-slate-400">{{ $row->employee?->department?->name ?? '—' }}</div>
                                </td>

                                <td class="py-3 px-3 whitespace-nowrap text-slate-600">
                                    {{ $row->reportingManager?->name ?? '—' }}
                                </td>

                                <td class="py-3 px-3 whitespace-nowrap">
                                    <div class="font-bold text-slate-900">{{ $row->report_date->format('d M Y') }}</div>
                                    <div class="text-[10px] text-slate-400">{{ $row->submitted_at ? $row->submitted_at->format('h:i A') : 'Draft' }}</div>
                                </td>

                                <td class="py-3 px-4 max-w-xs text-slate-700 text-[11px]" title="{{ $row->overall_summary }}">
                                    <div class="line-clamp-2">
                                        {{ Str::limit($row->overall_summary ?: '—', 80) }}
                                    </div>
                                </td>

                                <td class="py-3 px-2.5 text-center whitespace-nowrap">
                                    @if ($row->resolved_blockers)
                                        <span class="px-2 py-0.5 rounded-full text-[11px] font-bold bg-rose-50 text-rose-700 border border-rose-200"
                                              title="{{ $row->resolved_blockers }}">
                                            Reported
                                        </span>
                                    @else
                                        <span class="text-slate-400 text-[11px]">None</span>
                                    @endif
                                </td>

                                <td class="py-3 px-3 text-right font-extrabold text-blue-900 whitespace-nowrap">
                                    {{ number_format($row->total_hours, 2) }}h
                                </td>

                                <td class="py-3 px-3 text-center whitespace-nowrap">
                                    @if ($row->isSubmitted())
                                        <span class="px-2.5 py-1 rounded-full text-[10px] font-black uppercase tracking-wider bg-emerald-100 text-emerald-800 border border-emerald-300">
                                            Submitted
                                        </span>
                                    @else
                                        <span class="px-2.5 py-1 rounded-full text-[10px] font-black uppercase tracking-wider bg-amber-100 text-amber-800 border border-amber-300">
                                            Draft
                                        </span>
                                    @endif
                                </td>

                                <td class="py-3 px-4 text-right whitespace-nowrap">
                                    <div class="flex items-center justify-end gap-1.5">
                                        <button type="button" @click="openModal({{ $row->id }})"
                                                class="px-2.5 py-1 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-xs transition-colors">
                                            View
                                        </button>
                                        <a href="{{ route('dsr.print', $row) }}" target="_blank"
                                           class="p-1 rounded-lg hover:bg-slate-100 text-slate-500 hover:text-slate-700 transition-colors"
                                           title="Print PDF">
                                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="9" class="py-12 text-center text-slate-400">
                                    <p class="text-sm font-bold text-slate-600">No DSR reports match your criteria</p>
                                    <p class="text-xs text-slate-400 mt-1">Try broadening your company, department, or date filters.</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($reports->hasPages())
                <div class="p-4 border-t border-slate-100">
                    {{ $reports->links() }}
                </div>
            @endif
        </div>

        <!-- 2. Pending Submissions List -->
        <div x-show="tab === 'pending'" class="bg-white rounded-2xl border border-slate-200 shadow-xs overflow-hidden">
            <div class="p-4 border-b border-slate-200">
                <h3 class="text-sm font-bold text-slate-800">Pending DSR Submissions for {{ \Carbon\Carbon::parse($selected_date)->format('d M Y') }}</h3>
                <p class="text-xs text-slate-500">
                    Active employees who have not yet submitted a daily status report for this date.
                </p>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse text-xs">
                    <thead>
                        <tr class="bg-slate-50 border-b border-slate-200 text-slate-600 font-bold uppercase tracking-wider text-[10px]">
                            <th class="py-3 px-4">Employee</th>
                            <th class="py-3 px-3">Company</th>
                            <th class="py-3 px-3">Department & Role</th>
                            <th class="py-3 px-3">Reporting Manager</th>
                            <th class="py-3 px-3 text-center">Calendar Status</th>
                            <th class="py-3 px-4 text-center">Action / Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 font-medium text-slate-700">
                        @forelse ($pending_employees as $item)
                            @php $emp = $item['employee']; @endphp
                            <tr class="hover:bg-slate-50/80 transition-colors">
                                <td class="py-3 px-4 whitespace-nowrap">
                                    <div class="font-bold text-slate-900">{{ $emp->full_name }}</div>
                                    <div class="text-[11px] text-slate-400 font-mono">{{ $emp->employee_code }}</div>
                                </td>

                                <td class="py-3 px-3 whitespace-nowrap text-slate-800">
                                    {{ $emp->company?->name ?? '—' }}
                                </td>

                                <td class="py-3 px-3 whitespace-nowrap">
                                    <div class="text-slate-800">{{ $emp->department?->name ?? '—' }}</div>
                                    <div class="text-[11px] text-slate-400">{{ $emp->role_name ?? 'Employee' }}</div>
                                </td>

                                <td class="py-3 px-3 whitespace-nowrap text-slate-600">
                                    {{ $emp->reportingManager?->name ?? 'No manager' }}
                                </td>

                                <td class="py-3 px-3 text-center whitespace-nowrap">
                                    @if ($item['is_on_leave'])
                                        <span class="px-2.5 py-1 rounded-full text-[10px] font-bold bg-teal-50 text-teal-700 border border-teal-200">
                                            🌴 Approved Leave
                                        </span>
                                    @elseif ($item['is_holiday'])
                                        <span class="px-2.5 py-1 rounded-full text-[10px] font-bold bg-indigo-50 text-indigo-700 border border-indigo-200">
                                            🎉 Holiday ({{ $item['holiday_name'] }})
                                        </span>
                                    @elseif ($item['is_weekly_off'])
                                        <span class="px-2.5 py-1 rounded-full text-[10px] font-bold bg-slate-100 text-slate-700 border border-slate-200">
                                            🏖️ Weekly Off
                                        </span>
                                    @else
                                        <span class="px-2.5 py-1 rounded-full text-[10px] font-bold bg-amber-50 text-amber-700 border border-amber-200">
                                            ⚠️ Working Day
                                        </span>
                                    @endif
                                </td>

                                <td class="py-3 px-4 text-center whitespace-nowrap">
                                    @if ($item['is_exempt'])
                                        <span class="text-[11px] text-slate-400 italic">Exempt</span>
                                    @else
                                        <span class="px-2.5 py-1 rounded-lg text-xs font-bold bg-rose-50 text-rose-700 border border-rose-200">
                                            Pending Submission
                                        </span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="py-10 text-center text-slate-400">
                                    <p class="text-sm font-bold text-emerald-600">All authorized employees have submitted their DSRs!</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

    </div>

    <!-- READ-ONLY DETAILS MODAL -->
    <div x-show="modalOpen" 
         x-cloak
         @keydown.escape.window="modalOpen = false"
         class="fixed inset-0 z-50 overflow-y-auto bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4"
         role="dialog" aria-modal="true">
        
        <div class="bg-white rounded-2xl text-left overflow-hidden shadow-2xl w-full max-w-3xl border border-slate-200 my-auto"
             @click.away="modalOpen = false"
             x-transition:enter="ease-out duration-200" x-transition:enter-start="opacity-0 scale-95" x-transition:enter-end="opacity-100 scale-100"
             x-transition:leave="ease-in duration-150" x-transition:leave-start="opacity-100 scale-100" x-transition:leave-end="opacity-0 scale-95">

                <!-- Modal Header -->
                <div class="p-5 border-b border-slate-200 flex items-center justify-between bg-slate-50/70">
                    <div>
                        <div class="flex items-center gap-2">
                            <h3 class="text-base font-black text-slate-900">
                                Employee Daily Status Report
                            </h3>
                            <span class="px-2.5 py-0.5 rounded-full text-[10px] font-black uppercase tracking-wider bg-slate-900 text-white">
                                Central Monitor (Read-Only)
                            </span>
                        </div>
                        <p class="text-xs text-slate-500 mt-0.5" x-text="reportData ? reportData.employee?.name + ' (' + reportData.employee?.code + ') • ' + reportData.report_date : ''"></p>
                    </div>

                    <button type="button" @click="modalOpen = false" class="text-slate-400 hover:text-slate-600 p-1">
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </div>

                <!-- Modal Body -->
                <div class="p-6 space-y-5 max-h-[75vh] overflow-y-auto">
                    <div x-show="loading" class="py-12 text-center text-slate-400">
                        <svg class="animate-spin h-8 w-8 mx-auto mb-2 text-slate-800" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                        </svg>
                        <p class="text-xs font-bold text-slate-500">Loading Report Details...</p>
                    </div>

                    <div x-show="!loading && reportData" class="space-y-5">
                        
                        <!-- Metadata Pill Bar -->
                        <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 p-3.5 bg-slate-50 rounded-xl border border-slate-200 text-xs">
                            <div>
                                <span class="text-[10px] uppercase font-bold text-slate-400 block">Company</span>
                                <span class="font-bold text-slate-900" x-text="reportData?.employee?.company"></span>
                            </div>
                            <div>
                                <span class="text-[10px] uppercase font-bold text-slate-400 block">Department</span>
                                <span class="font-bold text-slate-800" x-text="reportData?.employee?.department"></span>
                            </div>
                            <div>
                                <span class="text-[10px] uppercase font-bold text-slate-400 block">Total Hours</span>
                                <span class="font-black text-blue-700 text-sm" x-text="reportData?.total_hours + ' hrs'"></span>
                            </div>
                            <div>
                                <span class="text-[10px] uppercase font-bold text-slate-400 block">Submitted At</span>
                                <span class="font-semibold text-slate-700" x-text="reportData?.submitted_at ? reportData.submitted_at : 'Draft'"></span>
                            </div>
                        </div>

                        <!-- Overall Work Summary -->
                        <div>
                            <h4 class="text-xs font-black uppercase tracking-wider text-slate-600 mb-1.5">Today's Work Description</h4>
                            <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200 text-xs text-slate-800 whitespace-pre-wrap leading-relaxed"
                                 x-text="reportData?.overall_summary || 'No work description provided.'">
                            </div>
                        </div>

                        <!-- Blockers / Issues -->
                        <div>
                            <h4 class="text-xs font-black uppercase tracking-wider text-slate-600 mb-1.5">Blockers / Issues</h4>
                            <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200 text-xs text-slate-800 whitespace-pre-wrap leading-relaxed"
                                 x-text="reportData?.blockers || 'No blockers or issues reported.'">
                            </div>
                        </div>

                        <!-- Tasks Table (Historical Multi-Task Reports) -->
                        <div x-show="reportData?.tasks && reportData.tasks.length > 0">
                            <h4 class="text-xs font-black uppercase tracking-wider text-slate-600 mb-1.5">
                                Task Breakdown (<span x-text="reportData?.tasks?.length || 0"></span>)
                            </h4>

                            <div class="border border-slate-200 rounded-xl overflow-hidden">
                                <table class="w-full text-left text-xs">
                                    <thead class="bg-slate-100/70 border-b border-slate-200 text-slate-600 font-bold uppercase text-[10px]">
                                        <tr>
                                            <th class="py-2.5 px-3">#</th>
                                            <th class="py-2.5 px-3">Task Title & Description</th>
                                            <th class="py-2.5 px-3">Project</th>
                                            <th class="py-2.5 px-2.5 text-center">Status</th>
                                            <th class="py-2.5 px-2.5 text-center">Timings</th>
                                            <th class="py-2.5 px-3 text-right">Hours</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-slate-100">
                                        <template x-for="(task, idx) in reportData?.tasks" :key="task.id">
                                            <tr class="hover:bg-slate-50/60">
                                                <td class="py-2.5 px-3 font-mono text-slate-400 text-[11px]" x-text="idx + 1"></td>
                                                <td class="py-2.5 px-3">
                                                    <div class="font-bold text-slate-900" x-text="task.title"></div>
                                                    <div class="text-[11px] text-slate-500 whitespace-pre-wrap mt-0.5" x-text="task.description" x-show="task.description"></div>
                                                    
                                                    <template x-if="task.blocker">
                                                        <div class="mt-1 p-2 rounded-lg bg-rose-50 border border-rose-200 text-rose-800 text-[11px]">
                                                            <strong>⚠️ Impediment / Blocker:</strong> <span x-text="task.blocker"></span>
                                                        </div>
                                                    </template>
                                                </td>
                                                <td class="py-2.5 px-3 text-slate-600 font-semibold text-[11px]" x-text="task.project"></td>
                                                <td class="py-2.5 px-2.5 text-center whitespace-nowrap">
                                                    <span class="px-2 py-0.5 rounded text-[10px] font-bold"
                                                          :class="{
                                                              'bg-emerald-100 text-emerald-800': task.status === 'completed',
                                                              'bg-amber-100 text-amber-800': task.status === 'in_progress',
                                                              'bg-rose-100 text-rose-800': task.status === 'blocked'
                                                          }"
                                                          x-text="task.status_label">
                                                    </span>
                                                </td>
                                                <td class="py-2.5 px-2.5 text-center text-slate-500 font-mono text-[11px] whitespace-nowrap">
                                                    <span x-text="task.start_time !== '—' ? task.start_time + ' - ' + task.end_time : '—'"></span>
                                                </td>
                                                <td class="py-2.5 px-3 text-right font-bold text-slate-900" x-text="task.hours + 'h'"></td>
                                            </tr>
                                        </template>
                                    </tbody>
                                </table>
                            </div>
                        </div>

                        <!-- Next Day Plan -->
                        <div>
                            <h4 class="text-xs font-black uppercase tracking-wider text-slate-600 mb-1.5">Next Day Plan</h4>
                            <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200 text-xs text-slate-800 whitespace-pre-wrap leading-relaxed"
                                 x-text="reportData?.next_day_plan || 'No next-day plan specified.'">
                            </div>
                        </div>

                    </div>
                </div>

                <!-- Modal Footer -->
                <div class="p-4 border-t border-slate-200 bg-slate-50/70 flex items-center justify-between">
                    <span class="text-[11px] text-slate-400 font-medium">
                        * Central HR/Admin Read-Only Portal. No approval or modification allowed.
                    </span>

                    <button type="button" @click="modalOpen = false"
                            class="px-4 py-1.5 rounded-xl bg-slate-200 hover:bg-slate-300 text-slate-800 font-bold text-xs transition-colors">
                        Close
                    </button>
                </div>

            </div>
    </div>

</div>

<script>
function adminDsrApp() {
    return {
        modalOpen: false,
        loading: false,
        reportData: null,
        openModal(id) {
            this.modalOpen = true;
            this.loading = true;
            this.reportData = null;

            fetch(`/dsr/${id}`, {
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                }
            })
            .then(res => res.json())
            .then(data => {
                this.loading = false;
                if (data.success) {
                    this.reportData = data.report;
                }
            })
            .catch(err => {
                this.loading = false;
                alert('Failed to load report details.');
            });
        }
    };
}
</script>
@endsection
