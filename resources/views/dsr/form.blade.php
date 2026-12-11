@extends('layouts.app')

@section('title', ($isEdit ? 'Edit Draft Daily Report' : 'Submit Daily Report (DSR)') . ' — HighbrowHR')
@section('header_title', $isEdit ? 'Edit Draft Daily Report' : 'Daily Status Report (DSR)')

@section('content')
@php
    $selectedDate = old(
        'report_date',
        $isEdit && $report?->report_date
            ? $report->report_date->format('Y-m-d')
            : ($reportDate instanceof \Carbon\CarbonInterface ? $reportDate->format('Y-m-d') : ($reportDate ?? now()->format('Y-m-d')))
    );
    $formattedDate = \Carbon\Carbon::parse($selectedDate)->format('l, d M Y');
    $managerName = $employee->reportingManager?->name;
    $managerEmail = $employee->reportingManager?->email;
    $initialHours = old('total_hours', $isEdit && $report?->total_hours !== null && (float) $report->total_hours > 0 ? rtrim(rtrim(number_format((float) $report->total_hours, 2, '.', ''), '0'), '.') : '');
@endphp

<div class="max-w-3xl mx-auto py-4 sm:py-6 space-y-6" x-data="{ submitAction: 'submit', submitting: false }">

    <!-- Top Header & Back Action -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <div class="flex items-center gap-2.5 flex-wrap">
                <h1 class="text-xl sm:text-2xl font-extrabold text-slate-900 tracking-tight">
                    {{ $isEdit ? 'Edit Draft Daily Report' : 'Daily Status Report' }}
                </h1>
                @if ($isEdit)
                    <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-amber-100 text-amber-800 border border-amber-200 uppercase tracking-wide">
                        Draft
                    </span>
                @endif
            </div>
            <p class="text-xs sm:text-sm text-slate-500 mt-1">
                Share a quick summary of your work completed today. Takes about 1–2 minutes.
            </p>
        </div>
        <a href="{{ route('dsr.index') }}"
           class="inline-flex items-center justify-center gap-2 px-4 py-2 rounded-xl bg-white border border-slate-200 text-xs font-bold text-slate-700 hover:bg-slate-50 shadow-xs transition shrink-0">
            <svg class="w-4 h-4 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
            Back to DSR Dashboard
        </a>
    </div>

    <!-- Validation Error Banner -->
    @if ($errors->any())
        <div class="rounded-2xl bg-rose-50 border border-rose-200 p-4 shadow-xs">
            <div class="flex items-start gap-3">
                <div class="w-8 h-8 rounded-lg bg-rose-100 text-rose-600 flex items-center justify-center shrink-0 mt-0.5">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                </div>
                <div>
                    <h4 class="text-xs font-bold text-rose-900">Please check the form before continuing:</h4>
                    <ul class="mt-1.5 text-xs text-rose-700 list-disc list-inside space-y-0.5">
                        @foreach ($errors->all() as $err)
                            <li>{{ $err }}</li>
                        @endforeach
                    </ul>
                </div>
            </div>
        </div>
    @endif

    @if (session('error'))
        <div class="rounded-2xl bg-rose-50 border border-rose-200 px-4 py-3 text-xs font-semibold text-rose-800 shadow-xs">
            {{ session('error') }}
        </div>
    @endif

    <form method="POST"
          action="{{ $isEdit ? route('dsr.update', $report) : route('dsr.store') }}"
          @submit="submitting = true"
          class="space-y-6">
        @csrf
        @if ($isEdit)
            @method('PUT')
        @endif

        <input type="hidden" name="action" x-bind:value="submitAction" value="submit">
        <input type="hidden" name="report_date" value="{{ $selectedDate }}">

        <!-- Card 1: Employee Information (Auto-filled, Read-only) -->
        <div class="bg-white rounded-2xl border border-slate-200 p-5 sm:p-6 shadow-xs">
            <div class="flex items-center justify-between gap-2 pb-4 border-b border-slate-100">
                <div class="flex items-center gap-2">
                    <span class="w-7 h-7 rounded-lg bg-blue-50 text-blue-600 flex items-center justify-center">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                    </span>
                    <h2 class="text-xs font-black uppercase tracking-wider text-slate-700">Employee Information</h2>
                </div>
                <span class="px-2.5 py-0.5 rounded-full bg-slate-100 text-slate-600 text-[10px] font-bold uppercase tracking-wide">
                    Auto-filled
                </span>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 pt-4">
                <!-- Report Date -->
                <div class="rounded-xl bg-slate-50/90 border border-slate-200/80 px-3.5 py-3">
                    <div class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Report Date</div>
                    <div class="text-sm font-bold text-slate-900 mt-1">{{ $formattedDate }}</div>
                </div>

                <!-- Employee Name -->
                <div class="rounded-xl bg-slate-50/90 border border-slate-200/80 px-3.5 py-3">
                    <div class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Employee Name</div>
                    <div class="text-sm font-bold text-slate-900 mt-1 truncate" title="{{ $employee->full_name }}">
                        {{ $employee->full_name }}
                    </div>
                    @if ($employee->employee_code)
                        <div class="text-[11px] font-mono text-slate-500 mt-0.5">{{ $employee->employee_code }}</div>
                    @endif
                </div>

                <!-- Reporting Manager -->
                <div class="rounded-xl bg-slate-50/90 border border-slate-200/80 px-3.5 py-3">
                    <div class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Reporting Manager</div>
                    @if ($managerName)
                        <div class="text-sm font-bold text-slate-900 mt-1 truncate" title="{{ $managerName }}">
                            {{ $managerName }}
                        </div>
                        @if ($managerEmail)
                            <div class="text-[11px] text-slate-500 mt-0.5 truncate" title="{{ $managerEmail }}">{{ $managerEmail }}</div>
                        @endif
                    @else
                        <div class="text-xs font-medium text-slate-400 mt-1.5">Not Assigned</div>
                    @endif
                </div>
            </div>
        </div>

        <!-- Card 2: Daily Work Details -->
        <div class="bg-white rounded-2xl border border-slate-200 p-5 sm:p-6 shadow-xs space-y-6">

            <!-- B. Today's Work Description (Required) -->
            <div>
                <div class="flex items-center justify-between gap-2 mb-2">
                    <label for="overall_summary" class="text-sm font-bold text-slate-900 flex items-center gap-1.5">
                        Today's Work Description
                        <span class="text-rose-500">*</span>
                    </label>
                    <span class="px-2 py-0.5 rounded-md bg-rose-50 text-rose-700 border border-rose-200 text-[10px] font-bold uppercase tracking-wide">
                        Required
                    </span>
                </div>
                <textarea id="overall_summary"
                          name="overall_summary"
                          rows="6"
                          required
                          placeholder="List the work and key activities you completed today...&#10;&#10;Example:&#10;- Completed client onboarding verification and updated employee profiles&#10;- Resolved attendance export date filtering issue and verified results&#10;- Coordinated with reporting manager on upcoming project deliverables"
                          class="w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-sm text-slate-900 placeholder:text-slate-400 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 outline-hidden transition leading-relaxed">{{ old('overall_summary', $report?->overall_summary ?? '') }}</textarea>
                <p class="text-[11px] text-slate-500 mt-1.5">
                    You can enter multiple completed tasks or activities together in this box.
                </p>
            </div>

            <!-- C. Total Working Hours (Optional) -->
            <div class="pt-2 border-t border-slate-100">
                <div class="flex items-center justify-between gap-2 mb-2">
                    <label for="total_hours" class="text-sm font-bold text-slate-900">
                        Total Working Hours
                    </label>
                    <span class="px-2 py-0.5 rounded-md bg-slate-100 text-slate-600 text-[10px] font-bold uppercase tracking-wide">
                        Optional
                    </span>
                </div>
                <div class="max-w-xs relative">
                    <input type="number"
                           id="total_hours"
                           name="total_hours"
                           step="0.25"
                           min="0"
                           max="24"
                           value="{{ $initialHours }}"
                           placeholder="e.g. 8 or 8.5"
                           class="w-full rounded-xl border border-slate-300 bg-white pl-4 pr-14 py-2.5 text-sm font-semibold text-slate-900 placeholder:text-slate-400 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 outline-hidden transition">
                    <span class="absolute right-3.5 top-1/2 -translate-y-1/2 text-xs font-bold text-slate-400 pointer-events-none">
                        hrs
                    </span>
                </div>
                <p class="text-[11px] text-slate-500 mt-1.5">
                    Enter your total hours worked today (decimals such as 7.5 or 8.25 are allowed). Leave blank if not applicable.
                </p>
            </div>

            <!-- D. Blockers / Issues (Optional) -->
            <div class="pt-2 border-t border-slate-100">
                <div class="flex items-center justify-between gap-2 mb-2">
                    <label for="blockers" class="text-sm font-bold text-slate-900">
                        Blockers / Issues
                    </label>
                    <span class="px-2 py-0.5 rounded-md bg-slate-100 text-slate-600 text-[10px] font-bold uppercase tracking-wide">
                        Optional
                    </span>
                </div>
                <textarea id="blockers"
                          name="blockers"
                          rows="3"
                          placeholder="Mention any dependencies, technical issues, or challenges you faced today (leave blank if none)..."
                          class="w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-sm text-slate-900 placeholder:text-slate-400 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 outline-hidden transition leading-relaxed">{{ old('blockers', $report?->blockers ?? '') }}</textarea>
            </div>

            <!-- E. Tomorrow's Plan (Optional) -->
            <div class="pt-2 border-t border-slate-100">
                <div class="flex items-center justify-between gap-2 mb-2">
                    <label for="next_day_plan" class="text-sm font-bold text-slate-900">
                        Tomorrow's Plan
                    </label>
                    <span class="px-2 py-0.5 rounded-md bg-slate-100 text-slate-600 text-[10px] font-bold uppercase tracking-wide">
                        Optional
                    </span>
                </div>
                <textarea id="next_day_plan"
                          name="next_day_plan"
                          rows="3"
                          placeholder="Outline your key priorities or planned activities for the next working day (optional)..."
                          class="w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-sm text-slate-900 placeholder:text-slate-400 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 outline-hidden transition leading-relaxed">{{ old('next_day_plan', $report?->next_day_plan ?? '') }}</textarea>
            </div>
        </div>

        <!-- Submission Notice & Actions -->
        <div class="bg-slate-50 rounded-2xl border border-slate-200 p-4 sm:p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div class="text-xs text-slate-600 leading-relaxed">
                <span class="font-bold text-slate-800">Note:</span>
                Submitted reports are shared directly with your reporting manager and HR in read-only mode.
            </div>

            <div class="flex flex-col-reverse sm:flex-row items-stretch sm:items-center gap-3 shrink-0">
                <button type="submit"
                        @click="submitAction = 'draft'"
                        :disabled="submitting"
                        formnovalidate
                        class="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl bg-white border border-slate-300 text-xs font-bold text-slate-700 hover:bg-slate-100 transition disabled:opacity-50">
                    Save Draft
                </button>

                <button type="submit"
                        @click="submitAction = 'submit'"
                        :disabled="submitting"
                        class="inline-flex items-center justify-center gap-2 px-6 py-3 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-sm font-bold shadow-sm transition disabled:opacity-50">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                    <span x-text="submitting && submitAction === 'submit' ? 'Submitting...' : 'Submit Daily Report'">Submit Daily Report</span>
                </button>
            </div>
        </div>
    </form>
</div>
@endsection
