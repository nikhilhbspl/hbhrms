@extends('layouts.app')

@section('content')
<div class="space-y-6" x-data="myDsrApp()">

    <!-- Header Section -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 pb-2 border-b border-slate-200">
        <div>
            <div class="flex items-center gap-2.5">
                <h1 class="text-2xl font-black text-slate-900 tracking-tight">My DSR Reports</h1>
                <span class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-blue-50 text-blue-700 border border-blue-200">
                    {{ $employee->full_name }} ({{ $employee->employee_code }})
                </span>
            </div>
            <p class="text-xs text-slate-500 mt-0.5">
                Complete history of your daily status reports. Submitted reports are permanently read-only and preserved for official records.
            </p>
        </div>

        <div class="flex items-center gap-2.5 flex-wrap">
            <a href="{{ route('dsr.create') }}"
               class="px-4 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-bold text-xs shadow-md shadow-blue-600/20 flex items-center gap-2 transition-all">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                </svg>
                <span>+ New DSR Report</span>
            </a>

            <a href="{{ route('dsr.index') }}"
               class="px-3.5 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-xs transition-colors">
                <span>&larr; Back to Dashboard</span>
            </a>
        </div>
    </div>

    <!-- Filter Form -->
    <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-xs">
        <form method="GET" action="{{ route('dsr.my-reports') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3 items-end">
            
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
                        <option value="{{ $m }}" {{ ($filters['month'] ?? '') == $m ? 'selected' : '' }}>
                            {{ \Carbon\Carbon::create(2026, $m, 1)->format('F') }}
                        </option>
                    @endfor
                </select>
            </div>

            <!-- Year Filter -->
            <div>
                <label class="block text-[11px] font-bold text-slate-500 uppercase tracking-wider mb-1">Year</label>
                <select name="year" class="w-full text-xs font-semibold rounded-xl border-slate-200 focus:border-blue-500 focus:ring-blue-500 bg-slate-50">
                    <option value="">All Years</option>
                    @for ($y = \Carbon\Carbon::now()->year - 1; $y <= \Carbon\Carbon::now()->year + 1; $y++)
                        <option value="{{ $y }}" {{ ($filters['year'] ?? '') == $y ? 'selected' : '' }}>
                            {{ $y }}
                        </option>
                    @endfor
                </select>
            </div>

            <!-- Status Filter -->
            <div>
                <label class="block text-[11px] font-bold text-slate-500 uppercase tracking-wider mb-1">Submission Status</label>
                <select name="status" class="w-full text-xs font-semibold rounded-xl border-slate-200 focus:border-blue-500 focus:ring-blue-500 bg-slate-50">
                    <option value="">All Statuses</option>
                    <option value="draft" {{ ($filters['status'] ?? '') === 'draft' ? 'selected' : '' }}>Draft</option>
                    <option value="submitted" {{ ($filters['status'] ?? '') === 'submitted' ? 'selected' : '' }}>Submitted (Locked)</option>
                </select>
            </div>

            <!-- Filter Buttons -->
            <div class="flex items-center gap-2">
                <button type="submit"
                        class="w-full px-4 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-bold text-xs shadow-xs transition-colors flex items-center justify-center gap-1.5">
                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z"/></svg>
                    <span>Apply Filter</span>
                </button>
                
                @if (!empty($filters['date']) || !empty($filters['month']) || !empty($filters['year']) || !empty($filters['status']))
                    <a href="{{ route('dsr.my-reports') }}"
                       class="px-3 py-2 rounded-xl border border-slate-200 text-slate-600 hover:bg-slate-50 text-xs font-bold transition-colors whitespace-nowrap">
                        Reset
                    </a>
                @endif
            </div>
        </form>
    </div>

    <!-- Reports Table Card -->
    <div class="bg-white rounded-2xl border border-slate-200 shadow-xs overflow-hidden">
        <div class="p-4 border-b border-slate-200 flex items-center justify-between flex-wrap gap-2">
            <div>
                <h2 class="text-sm font-bold text-slate-800">My Recorded Daily Status Reports</h2>
                <p class="text-xs text-slate-500">
                    Submitted reports are locked and visible to your Reporting Manager and HR. Click "View" to inspect full details.
                </p>
            </div>
            <span class="text-xs font-semibold text-slate-500 bg-slate-100 px-3 py-1 rounded-lg">
                Total Records: {{ $reports->total() }}
            </span>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-xs">
                <thead>
                    <tr class="bg-slate-50 border-b border-slate-200 text-slate-600 font-bold uppercase tracking-wider text-[10px]">
                        <th class="py-3 px-4 whitespace-nowrap">Report Date</th>
                        <th class="py-3 px-4">Work Description</th>
                        <th class="py-3 px-3 text-center whitespace-nowrap">Blockers / Issues</th>
                        <th class="py-3 px-3 text-right whitespace-nowrap">Total Hours</th>
                        <th class="py-3 px-3 text-center whitespace-nowrap">Submission Status</th>
                        <th class="py-3 px-4 text-right whitespace-nowrap">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 font-medium text-slate-700">
                    @forelse ($reports as $row)
                        <tr class="hover:bg-slate-50/80 transition-colors">
                            <td class="py-3.5 px-4 whitespace-nowrap">
                                <div class="font-bold text-slate-900 text-xs">{{ $row->report_date->format('d M Y') }}</div>
                                <div class="text-[11px] text-slate-400">{{ $row->report_date->format('l') }}</div>
                            </td>

                            <td class="py-3.5 px-4 max-w-md">
                                <div class="text-xs text-slate-800 line-clamp-2 leading-relaxed" title="{{ $row->overall_summary }}">
                                    {{ Str::limit($row->overall_summary ?: '—', 110) }}
                                </div>
                                @if ($row->next_day_plan)
                                    <div class="text-[11px] text-slate-400 truncate mt-0.5" title="Tomorrow's Plan: {{ $row->next_day_plan }}">
                                        Plan: {{ Str::limit($row->next_day_plan, 70) }}
                                    </div>
                                @endif
                            </td>

                            <td class="py-3.5 px-3 text-center whitespace-nowrap">
                                @if ($row->resolved_blockers)
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-rose-50 text-rose-700 border border-rose-200"
                                          title="{{ $row->resolved_blockers }}">
                                        Reported
                                    </span>
                                @else
                                    <span class="text-slate-400 text-[11px] font-medium">None</span>
                                @endif
                            </td>

                            <td class="py-3.5 px-3 text-right font-extrabold text-blue-900 whitespace-nowrap">
                                {{ number_format($row->total_hours, 2) }} hrs
                            </td>

                            <td class="py-3.5 px-3 text-center whitespace-nowrap">
                                @if ($row->isSubmitted())
                                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[10px] font-black uppercase tracking-wider bg-emerald-100 text-emerald-800 border border-emerald-300">
                                        <svg class="w-3 h-3 text-emerald-600" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                                        Submitted
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[10px] font-black uppercase tracking-wider bg-amber-100 text-amber-800 border border-amber-300">
                                        <svg class="w-3 h-3 text-amber-600" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                        Draft
                                    </span>
                                @endif
                            </td>

                            <td class="py-3.5 px-4 text-right whitespace-nowrap">
                                <div class="flex items-center justify-end gap-1.5">
                                    <!-- View Action (Always Available) -->
                                    <button type="button"
                                            @click="openModal({{ $row->id }})"
                                            class="px-2.5 py-1 rounded-lg bg-blue-50 hover:bg-blue-100 text-blue-700 font-bold text-xs flex items-center gap-1 transition-colors">
                                        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                        </svg>
                                        <span>View</span>
                                    </button>

                                    @if ($row->isDraft())
                                        <!-- Edit Action (Draft only) -->
                                        <a href="{{ route('dsr.edit', $row) }}"
                                           class="px-2.5 py-1 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-xs flex items-center gap-1 transition-colors">
                                            <svg class="w-3.5 h-3.5 text-slate-500" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                                            <span>Edit</span>
                                        </a>

                                        <!-- Delete Action (Draft only) -->
                                        <form method="POST" action="{{ route('dsr.destroy', $row) }}" class="inline"
                                              onsubmit="return confirm('Are you sure you want to permanently delete this draft report?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit"
                                                    class="p-1 rounded-lg hover:bg-rose-50 text-rose-500 hover:text-rose-700 transition-colors"
                                                    title="Delete Draft">
                                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-12 text-center text-slate-400">
                                <svg class="w-12 h-12 mx-auto mb-3 text-slate-300" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                                </svg>
                                <p class="text-sm font-bold text-slate-600">No DSR reports match your criteria</p>
                                <p class="text-xs text-slate-400 mt-1">Try clearing filters or create a new daily status report.</p>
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

    <!-- READ-ONLY MODAL -->
    <div x-show="modalOpen" 
         x-cloak
         @keydown.escape.window="modalOpen = false"
         class="fixed inset-0 z-50 overflow-y-auto bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4"
         aria-labelledby="modal-title" role="dialog" aria-modal="true">
        
        <div class="bg-white rounded-2xl text-left overflow-hidden shadow-2xl w-full max-w-3xl border border-slate-200 my-auto"
             @click.away="modalOpen = false"
             x-transition:enter="ease-out duration-200" x-transition:enter-start="opacity-0 scale-95" x-transition:enter-end="opacity-100 scale-100"
             x-transition:leave="ease-in duration-150" x-transition:leave-start="opacity-100 scale-100" x-transition:leave-end="opacity-0 scale-95">

                <!-- Modal Header -->
                <div class="p-5 border-b border-slate-200 flex items-center justify-between bg-slate-50/70">
                    <div>
                        <div class="flex items-center gap-2">
                            <h3 class="text-base font-black text-slate-900" id="modal-title">
                                Daily Status Report Details
                            </h3>
                            <template x-if="reportData && reportData.status === 'submitted'">
                                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-black uppercase tracking-wider bg-emerald-100 text-emerald-800 border border-emerald-300">
                                    Submitted (Locked)
                                </span>
                            </template>
                            <template x-if="reportData && reportData.status === 'draft'">
                                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-black uppercase tracking-wider bg-amber-100 text-amber-800 border border-amber-300">
                                    Draft
                                </span>
                            </template>
                        </div>
                        <p class="text-xs text-slate-500 mt-0.5" x-text="reportData ? 'Report Date: ' + reportData.report_date : ''"></p>
                    </div>

                    <button type="button" @click="modalOpen = false" class="text-slate-400 hover:text-slate-600 p-1">
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </div>

                <!-- Modal Body -->
                <div class="p-6 space-y-5 max-h-[75vh] overflow-y-auto">
                    <!-- Loading state -->
                    <div x-show="loading" class="py-12 text-center text-slate-400">
                        <svg class="animate-spin h-8 w-8 mx-auto mb-2 text-blue-600" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                        </svg>
                        <p class="text-xs font-bold text-slate-500">Loading Report Details...</p>
                    </div>

                    <div x-show="!loading && reportData" class="space-y-5">
                        
                        <!-- Metadata Pill Bar -->
                        <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 p-3.5 bg-slate-50 rounded-xl border border-slate-200 text-xs">
                            <div>
                                <span class="text-[10px] uppercase font-bold text-slate-400 block">Employee</span>
                                <span class="font-bold text-slate-900" x-text="reportData?.employee?.name"></span>
                                <span class="text-[10px] text-slate-400 block" x-text="reportData?.employee?.code"></span>
                            </div>
                            <div>
                                <span class="text-[10px] uppercase font-bold text-slate-400 block">Total Hours</span>
                                <span class="font-black text-blue-700 text-sm" x-text="reportData?.total_hours + ' hrs'"></span>
                            </div>
                            <div>
                                <span class="text-[10px] uppercase font-bold text-slate-400 block">Reporting Manager</span>
                                <span class="font-bold text-slate-800" x-text="reportData?.employee?.manager"></span>
                            </div>
                            <div>
                                <span class="text-[10px] uppercase font-bold text-slate-400 block">Submitted At</span>
                                <span class="font-semibold text-slate-700" x-text="reportData?.submitted_at ? reportData.submitted_at : 'Draft (Not submitted)'"></span>
                            </div>
                        </div>

                        <!-- Overall Work Summary -->
                        <div>
                            <h4 class="text-xs font-black uppercase tracking-wider text-slate-600 mb-1.5 flex items-center gap-1.5">
                                <svg class="w-4 h-4 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h7"/></svg>
                                Today's Work Description
                            </h4>
                            <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200 text-xs text-slate-800 whitespace-pre-wrap leading-relaxed"
                                 x-text="reportData?.overall_summary || 'No work description provided.'">
                            </div>
                        </div>

                        <!-- Blockers / Issues -->
                        <div>
                            <h4 class="text-xs font-black uppercase tracking-wider text-slate-600 mb-1.5 flex items-center gap-1.5">
                                <svg class="w-4 h-4 text-rose-500" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01M5.07 19h13.86c1.54 0 2.5-1.67 1.73-3L13.73 4c-.77-1.33-2.69-1.33-3.46 0L3.34 16c-.77 1.33.19 3 1.73 3z"/></svg>
                                Blockers / Issues
                            </h4>
                            <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200 text-xs text-slate-800 whitespace-pre-wrap leading-relaxed"
                                 x-text="reportData?.blockers || 'No blockers or issues reported.'">
                            </div>
                        </div>

                        <!-- Tasks Breakdown Table (Historical Multi-Task Reports) -->
                        <div x-show="reportData?.tasks && reportData.tasks.length > 0">
                            <h4 class="text-xs font-black uppercase tracking-wider text-slate-600 mb-1.5 flex items-center justify-between">
                                <span class="flex items-center gap-1.5">
                                    <svg class="w-4 h-4 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/></svg>
                                    Task Entries (<span x-text="reportData?.tasks?.length || 0"></span>)
                                </span>
                            </h4>

                            <div class="border border-slate-200 rounded-xl overflow-hidden">
                                <table class="w-full text-left text-xs">
                                    <thead class="bg-slate-100/70 border-b border-slate-200 text-slate-600 font-bold uppercase text-[10px]">
                                        <tr>
                                            <th class="py-2.5 px-3">#</th>
                                            <th class="py-2.5 px-3">Task Details</th>
                                            <th class="py-2.5 px-3">Project</th>
                                            <th class="py-2.5 px-2.5 text-center">Status</th>
                                            <th class="py-2.5 px-2.5 text-center">Time</th>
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
                                                    
                                                    <!-- Blocker alert inside task -->
                                                    <template x-if="task.blocker">
                                                        <div class="mt-1 p-2 rounded-lg bg-rose-50 border border-rose-200 text-rose-800 text-[11px]">
                                                            <strong>⚠️ Blocker / Issue:</strong> <span x-text="task.blocker"></span>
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
                            <h4 class="text-xs font-black uppercase tracking-wider text-slate-600 mb-1.5 flex items-center gap-1.5">
                                <svg class="w-4 h-4 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7l5 5m0 0l-5 5m5-5H6"/></svg>
                                Next Day Plan
                            </h4>
                            <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200 text-xs text-slate-800 whitespace-pre-wrap leading-relaxed"
                                 x-text="reportData?.next_day_plan || 'No next-day plan specified.'">
                            </div>
                        </div>

                    </div>
                </div>

                <!-- Modal Footer -->
                <div class="p-4 border-t border-slate-200 bg-slate-50/70 flex items-center justify-between">
                    <span class="text-[11px] text-slate-400 font-medium">
                        * Strictly Read-Only Mode. Once submitted, reports cannot be altered.
                    </span>

                    <div class="flex items-center gap-2">
                        <template x-if="reportData && reportData.id">
                            <a :href="'/dsr/' + reportData.id + '/print'" target="_blank"
                               class="px-3.5 py-1.5 rounded-xl bg-white hover:bg-slate-100 text-slate-700 font-bold text-xs border border-slate-200 flex items-center gap-1.5 transition-colors">
                                <svg class="w-3.5 h-3.5 text-slate-500" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                                <span>Print</span>
                            </a>
                        </template>

                        <button type="button" @click="modalOpen = false"
                                class="px-4 py-1.5 rounded-xl bg-slate-200 hover:bg-slate-300 text-slate-800 font-bold text-xs transition-colors">
                            Close
                        </button>
                    </div>
                </div>

            </div>
    </div>

</div>

<script>
function myDsrApp() {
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
