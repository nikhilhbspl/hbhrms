@extends('layouts.app')

@section('content')
<div class="space-y-6">

    <!-- Header Section -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 pb-2 border-b border-slate-200">
        <div>
            <div class="flex items-center gap-2.5">
                <h1 class="text-2xl font-black text-slate-900 tracking-tight">Daily Status Report (DSR)</h1>
                <span class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-blue-50 text-blue-700 border border-blue-200">
                    Employee Portal
                </span>
            </div>
            <p class="text-xs text-slate-500 mt-0.5">
                Log and track your daily work activities, task completion, and next-day planning.
            </p>
        </div>

        <div class="flex items-center gap-2.5 flex-wrap">
            <a href="{{ route('dsr.my-reports') }}"
               class="px-3.5 py-2 rounded-xl bg-white hover:bg-slate-50 text-slate-700 font-bold text-xs border border-slate-200 shadow-2xs flex items-center gap-1.5 transition-colors">
                <svg class="w-4 h-4 text-slate-500" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2" />
                </svg>
                <span>My DSR Reports</span>
            </a>

            @if ($isManager)
                <a href="{{ route('dsr.team') }}"
                   class="px-3.5 py-2 rounded-xl bg-purple-50 hover:bg-purple-100 text-purple-700 font-bold text-xs border border-purple-200 shadow-2xs flex items-center gap-1.5 transition-colors">
                    <svg class="w-4 h-4 text-purple-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z" />
                    </svg>
                    <span>Team DSRs</span>
                </a>
            @endif

            @if ($isAdmin)
                <a href="{{ route('dsr.admin') }}"
                   class="px-3.5 py-2 rounded-xl bg-slate-900 hover:bg-slate-800 text-white font-bold text-xs shadow-md flex items-center gap-1.5 transition-colors">
                    <svg class="w-4 h-4 text-slate-300" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z" />
                    </svg>
                    <span>HR / Admin Monitor</span>
                </a>
            @endif
        </div>
    </div>

    <!-- Today's DSR Status Hero Banner -->
    <div class="rounded-2xl p-6 border shadow-xs transition-all
        @if ($todayReport && $todayReport->isSubmitted())
            bg-emerald-500/5 border-emerald-200
        @elseif ($todayReport && $todayReport->isDraft())
            bg-amber-500/5 border-amber-200
        @elseif ($is_holiday || $is_weekly_off || $is_on_leave)
            bg-indigo-500/5 border-indigo-200
        @else
            bg-blue-600/5 border-blue-200
        @endif
    ">
        <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-6">
            <div class="space-y-2">
                <div class="flex items-center gap-2">
                    <span class="text-xs font-bold uppercase tracking-wider text-slate-500">
                        {{ $today_formatted }}
                    </span>

                    @if ($todayReport && $todayReport->isSubmitted())
                        <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-extrabold bg-emerald-100 text-emerald-800 border border-emerald-300">
                            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                            Submitted (Read-Only)
                        </span>
                    @elseif ($todayReport && $todayReport->isDraft())
                        <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-extrabold bg-amber-100 text-amber-800 border border-amber-300">
                            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                            Draft Saved
                        </span>
                    @elseif ($is_on_leave)
                        <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-extrabold bg-teal-100 text-teal-800 border border-teal-300">
                            🌴 On Approved Leave
                        </span>
                    @elseif ($is_holiday)
                        <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-extrabold bg-indigo-100 text-indigo-800 border border-indigo-300">
                            🎉 Company Holiday ({{ $holiday_name }})
                        </span>
                    @elseif ($is_weekly_off)
                        <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-extrabold bg-slate-100 text-slate-700 border border-slate-300">
                            🏖️ Weekly Off
                        </span>
                    @else
                        <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-extrabold bg-blue-100 text-blue-800 border border-blue-300">
                            ⏳ Submission Pending
                        </span>
                    @endif
                </div>

                <h2 class="text-xl font-black text-slate-900 tracking-tight">
                    @if ($todayReport && $todayReport->isSubmitted())
                        Today's DSR is Submitted & Verified
                    @elseif ($todayReport && $todayReport->isDraft())
                        Draft Report Saved in Progress
                    @elseif ($is_on_leave)
                        You are marked as on leave today
                    @elseif ($is_holiday)
                        Today is an official company holiday
                    @elseif ($is_weekly_off)
                        Today is your scheduled weekly off
                    @else
                        Record and submit your work for today
                    @endif
                </h2>

                <p class="text-xs text-slate-600 max-w-2xl leading-relaxed">
                    @if ($todayReport && $todayReport->isSubmitted())
                        Submitted on {{ $todayReport->submitted_at ? $todayReport->submitted_at->format('h:i A') : 'Today' }} with <strong>{{ number_format($todayReport->total_hours, 2) }} hrs</strong>. Submitted reports are permanently read-only and directly accessible to your Reporting Manager.
                    @elseif ($todayReport && $todayReport->isDraft())
                        You have saved a draft totaling {{ number_format($todayReport->total_hours, 2) }} hrs. Review and submit when finished with today's work.
                    @else
                        Log today's work description, optional working hours, blockers, and tomorrow's plan before end of shift.
                    @endif
                </p>
            </div>

            <div class="flex items-center gap-3 shrink-0">
                @if ($todayReport && $todayReport->isSubmitted())
                    <a href="{{ route('dsr.show', $todayReport) }}"
                       class="px-5 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs shadow-md shadow-emerald-600/20 flex items-center gap-2 transition-all">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                        <span>View Today's DSR</span>
                    </a>
                @elseif ($todayReport && $todayReport->isDraft())
                    <a href="{{ route('dsr.edit', $todayReport) }}"
                       class="px-5 py-2.5 rounded-xl bg-amber-600 hover:bg-amber-700 text-white font-bold text-xs shadow-md shadow-amber-600/20 flex items-center gap-2 transition-all">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                        <span>Continue Editing Draft</span>
                    </a>
                @else
                    <a href="{{ route('dsr.create') }}"
                       class="px-5 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-bold text-xs shadow-md shadow-blue-600/20 flex items-center gap-2 transition-all">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                        <span>Create Today's DSR</span>
                    </a>
                @endif
            </div>
        </div>
    </div>

    <!-- Monthly Summary Statistics KPI Cards -->
    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-3.5">
        <div class="p-4 rounded-2xl bg-white border border-slate-200 shadow-xs">
            <span class="text-[11px] font-bold text-slate-400 uppercase tracking-wider block">Submitted</span>
            <div class="text-2xl font-black text-slate-800 mt-1">
                {{ $metrics['total_submitted'] }}
            </div>
            <span class="text-[11px] text-slate-500 font-medium">Reports this month</span>
        </div>

        <div class="p-4 rounded-2xl bg-white border border-slate-200 shadow-xs">
            <span class="text-[11px] font-bold text-blue-600 uppercase tracking-wider block">Hours Worked</span>
            <div class="text-2xl font-black text-blue-600 mt-1">
                {{ number_format($metrics['total_hours_month'], 1) }}h
            </div>
            <span class="text-[11px] text-slate-500 font-medium">Logged in submitted DSRs</span>
        </div>

        <div class="p-4 rounded-2xl bg-white border border-slate-200 shadow-xs">
            <span class="text-[11px] font-bold text-emerald-600 uppercase tracking-wider block">Avg Hours / Day</span>
            <div class="text-2xl font-black text-emerald-600 mt-1">
                {{ number_format($metrics['avg_hours_day'] ?? 0, 1) }}h
            </div>
            <span class="text-[11px] text-slate-500 font-medium">Per submitted report</span>
        </div>

        <div class="p-4 rounded-2xl bg-white border border-slate-200 shadow-xs">
            <span class="text-[11px] font-bold text-rose-600 uppercase tracking-wider block">Blockers Flagged</span>
            <div class="text-2xl font-black text-rose-600 mt-1">
                {{ $metrics['reports_with_blockers'] ?? 0 }}
            </div>
            <span class="text-[11px] text-slate-500 font-medium">Reports with issues</span>
        </div>

        <div class="p-4 rounded-2xl bg-white border border-slate-200 shadow-xs">
            <span class="text-[11px] font-bold text-slate-500 uppercase tracking-wider block">Draft Reports</span>
            <div class="text-2xl font-black text-slate-700 mt-1">
                {{ $metrics['total_drafts'] }}
            </div>
            <span class="text-[11px] text-slate-400 font-medium">Unsubmitted drafts</span>
        </div>
    </div>

    <!-- Recent DSR History Section -->
    <div class="bg-white rounded-2xl border border-slate-200 shadow-xs overflow-hidden">
        <div class="p-4 border-b border-slate-200 flex items-center justify-between flex-wrap gap-2">
            <div>
                <h2 class="text-sm font-bold text-slate-800">Recent DSR Submissions</h2>
                <p class="text-xs text-slate-500">
                    Latest daily status reports submitted or drafted by you.
                </p>
            </div>

            <a href="{{ route('dsr.my-reports') }}"
               class="text-xs font-bold text-blue-600 hover:text-blue-700 hover:underline flex items-center gap-1">
                <span>View Full History</span>
                <span>&rarr;</span>
            </a>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-xs">
                <thead>
                    <tr class="bg-slate-50 border-b border-slate-200 text-slate-600 font-bold uppercase tracking-wider text-[10px]">
                        <th class="py-3 px-4">Report Date</th>
                        <th class="py-3 px-4">Work Description</th>
                        <th class="py-3 px-3 text-center">Blockers / Issues</th>
                        <th class="py-3 px-3 text-right">Total Hours</th>
                        <th class="py-3 px-3 text-center">Status</th>
                        <th class="py-3 px-4 text-right">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 font-medium text-slate-700">
                    @forelse ($recent_reports as $row)
                        <tr class="hover:bg-slate-50/80 transition-colors">
                            <td class="py-3 px-4 whitespace-nowrap">
                                <div class="font-bold text-slate-900">{{ $row->report_date->format('d M Y') }}</div>
                                <div class="text-[11px] text-slate-400">{{ $row->report_date->format('l') }}</div>
                            </td>

                            <td class="py-3 px-4 max-w-md">
                                <div class="text-xs text-slate-800 line-clamp-2" title="{{ $row->overall_summary }}">
                                    {{ Str::limit($row->overall_summary ?: '—', 95) }}
                                </div>
                            </td>

                            <td class="py-3 px-3 text-center whitespace-nowrap">
                                @if ($row->resolved_blockers)
                                    <span class="px-2 py-0.5 rounded-full text-[11px] font-bold bg-rose-50 text-rose-700 border border-rose-200"
                                          title="{{ $row->resolved_blockers }}">
                                        Reported
                                    </span>
                                @else
                                    <span class="text-slate-400 text-[11px]">None</span>
                                @endif
                            </td>

                            <td class="py-3 px-3 text-right font-extrabold text-blue-900">
                                {{ number_format($row->total_hours, 2) }} hrs
                            </td>

                            <td class="py-3 px-3 text-center">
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
                                <div class="flex items-center justify-end gap-2">
                                    <a href="{{ route('dsr.show', $row) }}"
                                       class="px-2.5 py-1 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-xs transition-colors">
                                        View
                                    </a>

                                    @if ($row->isDraft())
                                        <a href="{{ route('dsr.edit', $row) }}"
                                           class="px-2.5 py-1 rounded-lg bg-blue-50 hover:bg-blue-100 text-blue-700 font-bold text-xs transition-colors">
                                            Edit
                                        </a>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-10 text-center text-slate-400">
                                <p class="text-sm font-semibold text-slate-600">No DSR reports created yet</p>
                                <p class="text-xs text-slate-400 mt-1">Click "+ Create Today's DSR" to get started.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

</div>
@endsection
