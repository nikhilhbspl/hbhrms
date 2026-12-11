@extends('layouts.app')

@section('content')
<div class="space-y-6">

    <!-- Header Section -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 pb-2 border-b border-slate-200">
        <div>
            <div class="flex items-center gap-2.5">
                <h1 class="text-2xl font-black text-slate-900 tracking-tight">Daily Status Report</h1>
                @if ($report->isSubmitted())
                    <span class="px-2.5 py-0.5 rounded-full text-xs font-black uppercase tracking-wider bg-emerald-100 text-emerald-800 border border-emerald-300">
                        Submitted & Locked
                    </span>
                @else
                    <span class="px-2.5 py-0.5 rounded-full text-xs font-black uppercase tracking-wider bg-amber-100 text-amber-800 border border-amber-300">
                        Draft Mode
                    </span>
                @endif
            </div>
            <p class="text-xs text-slate-500 mt-0.5">
                Detailed view of report recorded for {{ $report->report_date->format('l, d F Y') }}.
            </p>
        </div>

        <div class="flex items-center gap-2.5 flex-wrap">
            <a href="{{ route('dsr.print', $report) }}" target="_blank"
               class="px-3.5 py-2 rounded-xl bg-white hover:bg-slate-50 text-slate-700 font-bold text-xs border border-slate-200 shadow-2xs flex items-center gap-1.5 transition-colors">
                <svg class="w-4 h-4 text-slate-500" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                <span>Print Report</span>
            </a>

            @if ($report->isDraft() && auth()->user()->employee && auth()->user()->employee->id === $report->employee_id)
                <a href="{{ route('dsr.edit', $report) }}"
                   class="px-3.5 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-bold text-xs shadow-md shadow-blue-600/20 flex items-center gap-1.5 transition-all">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                    <span>Edit Draft</span>
                </a>
            @endif

            <a href="javascript:history.back()"
               class="px-3.5 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-xs transition-colors">
                <span>&larr; Back</span>
            </a>
        </div>
    </div>

    <!-- Metadata Card -->
    <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-xs">
        <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-4">
            <div>
                <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 block">Personnel</span>
                <span class="text-sm font-black text-slate-900 block mt-0.5">{{ $report->employee?->full_name }}</span>
                <span class="text-[11px] font-mono text-slate-500">{{ $report->employee?->employee_code }}</span>
            </div>

            <div>
                <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 block">Company</span>
                <span class="text-xs font-bold text-slate-800 block mt-0.5">{{ $report->employee?->company?->name ?? '—' }}</span>
                <span class="text-[11px] text-slate-500">{{ $report->employee?->department?->name ?? '—' }}</span>
            </div>

            <div>
                <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 block">Designation</span>
                <span class="text-xs font-bold text-slate-800 block mt-0.5">{{ $report->employee?->role_name ?? ($report->employee?->role?->name ?? '—') }}</span>
                <span class="text-[11px] text-slate-500">{{ $report->employee?->employment_type ?? 'Full-time' }}</span>
            </div>

            <div>
                <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 block">Reporting Manager</span>
                <span class="text-xs font-bold text-slate-800 block mt-0.5">{{ $report->reportingManager?->name ?? '—' }}</span>
                <span class="text-[11px] text-slate-500">{{ $report->reportingManager?->email ?? '' }}</span>
            </div>

            <div>
                <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 block">Total Hours</span>
                <span class="text-xl font-black text-blue-700 block mt-0.5">{{ number_format($report->total_hours, 2) }} hrs</span>
                <span class="text-[11px] text-slate-500">{{ $report->tasks->isNotEmpty() ? $report->tasks->count() . ' recorded task(s)' : 'Reported working hours' }}</span>
            </div>

            <div>
                <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 block">Submitted At</span>
                <span class="text-xs font-bold text-slate-800 block mt-0.5">
                    {{ $report->submitted_at ? $report->submitted_at->format('d M Y, h:i A') : 'Not submitted (Draft)' }}
                </span>
                <span class="text-[11px] text-slate-500">{{ $report->isSubmitted() ? 'Locked for review' : 'Editable by owner' }}</span>
            </div>
        </div>
    </div>

    <!-- Overall Work Summary Card -->
    <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-xs space-y-3">
        <h3 class="text-xs font-black uppercase tracking-wider text-slate-600 flex items-center gap-2">
            <svg class="w-4 h-4 text-blue-600" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h7"/></svg>
            <span>Today's Work Description</span>
        </h3>
        <div class="p-4 rounded-xl bg-slate-50/80 border border-slate-200 text-xs text-slate-800 leading-relaxed whitespace-pre-wrap">
            {{ $report->overall_summary ?: 'No work description provided for this report.' }}
        </div>
    </div>

    <!-- Blockers / Issues Card -->
    <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-xs space-y-3">
        <h3 class="text-xs font-black uppercase tracking-wider text-slate-600 flex items-center gap-2">
            <svg class="w-4 h-4 text-rose-500" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01M5.07 19h13.86c1.54 0 2.5-1.67 1.73-3L13.73 4c-.77-1.33-2.69-1.33-3.46 0L3.34 16c-.77 1.33.19 3 1.73 3z"/></svg>
            <span>Blockers / Issues</span>
        </h3>
        <div class="p-4 rounded-xl {{ $report->resolved_blockers ? 'bg-rose-50/70 border-rose-200 text-rose-900' : 'bg-slate-50/80 border-slate-200 text-slate-500' }} border text-xs leading-relaxed whitespace-pre-wrap">
            {{ $report->resolved_blockers ?: 'No blockers or issues reported.' }}
        </div>
    </div>

    @if ($report->tasks->isNotEmpty())
    <!-- Tasks Breakdown Card (Historical Multi-Task Reports) -->
    <div class="bg-white rounded-2xl border border-slate-200 shadow-xs overflow-hidden">
        <div class="p-4 border-b border-slate-200 flex items-center justify-between flex-wrap gap-2">
            <div>
                <h3 class="text-sm font-bold text-slate-900">Task Breakdown</h3>
                <p class="text-xs text-slate-500">
                    Individual tasks performed, deliverables, hours logged, and impediment details.
                </p>
            </div>
            <div class="flex items-center gap-2">
                <span class="px-2.5 py-1 rounded-lg text-xs font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                    Completed: {{ $report->completed_tasks_count }}
                </span>
                <span class="px-2.5 py-1 rounded-lg text-xs font-bold bg-amber-50 text-amber-700 border border-amber-200">
                    In Progress: {{ $report->in_progress_tasks_count }}
                </span>
                <span class="px-2.5 py-1 rounded-lg text-xs font-bold bg-rose-50 text-rose-700 border border-rose-200">
                    Blocked: {{ $report->blocked_tasks_count }}
                </span>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-xs">
                <thead>
                    <tr class="bg-slate-50 border-b border-slate-200 text-slate-600 font-bold uppercase tracking-wider text-[10px]">
                        <th class="py-3 px-3.5 w-10 text-center">#</th>
                        <th class="py-3 px-3">Task Details</th>
                        <th class="py-3 px-3">Project / Dept</th>
                        <th class="py-3 px-2.5 text-center">Status</th>
                        <th class="py-3 px-2.5 text-center">Timings</th>
                        <th class="py-3 px-3.5 text-right">Hours</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 font-medium text-slate-700">
                    @forelse ($report->tasks as $idx => $task)
                        <tr class="hover:bg-slate-50/60 transition-colors">
                            <td class="py-3 px-3.5 text-center text-slate-400 font-mono text-[11px]">
                                {{ $idx + 1 }}
                            </td>

                            <td class="py-3 px-3">
                                <div class="font-bold text-slate-900 text-xs">{{ $task->task_title }}</div>
                                @if ($task->task_description)
                                    <div class="text-[11px] text-slate-500 mt-1 whitespace-pre-wrap leading-relaxed">
                                        {{ $task->task_description }}
                                    </div>
                                @endif

                                @if ($task->blocker_description)
                                    <div class="mt-2 p-2.5 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 text-[11px]">
                                        <div class="font-bold flex items-center gap-1 mb-0.5">
                                            <span>⚠️ Blocker / Impediment:</span>
                                        </div>
                                        <div>{{ $task->blocker_description }}</div>
                                    </div>
                                @endif
                            </td>

                            <td class="py-3 px-3 whitespace-nowrap">
                                <span class="px-2 py-0.5 rounded-lg text-[11px] font-semibold bg-slate-100 text-slate-700 border border-slate-200">
                                    {{ $task->project_name ?: '—' }}
                                </span>
                            </td>

                            <td class="py-3 px-2.5 text-center whitespace-nowrap">
                                @if ($task->work_status === 'completed')
                                    <span class="px-2 py-0.5 rounded text-[11px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                        Completed
                                    </span>
                                @elseif ($task->work_status === 'in_progress')
                                    <span class="px-2 py-0.5 rounded text-[11px] font-bold bg-amber-50 text-amber-700 border border-amber-200">
                                        In Progress
                                    </span>
                                @else
                                    <span class="px-2 py-0.5 rounded text-[11px] font-bold bg-rose-50 text-rose-700 border border-rose-200">
                                        Blocked
                                    </span>
                                @endif
                            </td>

                            <td class="py-3 px-2.5 text-center whitespace-nowrap text-slate-500 font-mono text-[11px]">
                                @if ($task->start_time || $task->end_time)
                                    {{ $task->start_time ?: '—' }} - {{ $task->end_time ?: '—' }}
                                @else
                                    —
                                @endif
                            </td>

                            <td class="py-3 px-3.5 text-right font-extrabold text-blue-900 whitespace-nowrap">
                                {{ number_format($task->hours_spent, 2) }}h
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-8 text-center text-slate-400">
                                No task entries found for this report.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
                <tfoot>
                    <tr class="bg-slate-50 border-t border-slate-200 font-bold text-slate-800">
                        <td colspan="5" class="py-3 px-4 text-right uppercase text-[10px] tracking-wider text-slate-500">
                            Total Recorded Hours:
                        </td>
                        <td class="py-3 px-3.5 text-right font-black text-blue-700 text-sm">
                            {{ number_format($report->total_hours, 2) }} hrs
                        </td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>
    @endif

    <!-- Next Day Plan Card -->
    <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-xs space-y-3">
        <h3 class="text-xs font-black uppercase tracking-wider text-slate-600 flex items-center gap-2">
            <svg class="w-4 h-4 text-indigo-600" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7l5 5m0 0l-5 5m5-5H6"/></svg>
            <span>Next Day Plan & Scheduled Priorities</span>
        </h3>
        <div class="p-4 rounded-xl bg-slate-50/80 border border-slate-200 text-xs text-slate-800 leading-relaxed whitespace-pre-wrap">
            {{ $report->next_day_plan ?: 'No next-day plan specified for this report.' }}
        </div>
    </div>

    <!-- Audit History Trail Card -->
    @if ($report->history->isNotEmpty())
        <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-xs space-y-3">
            <h3 class="text-xs font-black uppercase tracking-wider text-slate-500 flex items-center gap-2">
                <svg class="w-4 h-4 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                <span>Report Audit Trail</span>
            </h3>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead>
                        <tr class="text-[10px] font-bold text-slate-400 uppercase border-b border-slate-100">
                            <th class="py-2 px-3">Timestamp</th>
                            <th class="py-2 px-3">User</th>
                            <th class="py-2 px-3">Action</th>
                            <th class="py-2 px-3">IP Address</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-slate-600">
                        @foreach ($report->history as $h)
                            <tr>
                                <td class="py-2 px-3 whitespace-nowrap text-slate-400 font-mono text-[11px]">
                                    {{ $h->created_at->format('d M Y, h:i:s A') }}
                                </td>
                                <td class="py-2 px-3 font-semibold text-slate-800">
                                    {{ $h->user?->name ?? 'System' }}
                                </td>
                                <td class="py-2 px-3">
                                    <span class="px-2 py-0.5 rounded text-[10px] font-bold uppercase
                                        @if ($h->action === 'submitted') bg-emerald-100 text-emerald-800
                                        @elseif ($h->action === 'created') bg-blue-100 text-blue-800
                                        @elseif ($h->action === 'deleted_draft') bg-rose-100 text-rose-800
                                        @else bg-slate-100 text-slate-800 @endif
                                    ">
                                        {{ str_replace('_', ' ', $h->action) }}
                                    </span>
                                </td>
                                <td class="py-2 px-3 font-mono text-[11px] text-slate-400">
                                    {{ $h->ip_address ?: '—' }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif

</div>
@endsection
