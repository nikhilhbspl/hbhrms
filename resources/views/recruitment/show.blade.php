@extends('layouts.app')

@section('title', $candidate->candidate_name . ' — Pre-Onboarding Recruitment')

@section('content')
@php
    $statusMap = [
        \App\Models\RecruitmentCandidate::STATUS_UPLOADED => [
            'label' => 'Pending Dept Screening',
            'badge' => 'bg-amber-50 text-amber-700 border-amber-200',
        ],
        \App\Models\RecruitmentCandidate::STATUS_REJECTED_SCREENING => [
            'label' => 'Rejected in Screening',
            'badge' => 'bg-rose-50 text-rose-700 border-rose-200',
        ],
        \App\Models\RecruitmentCandidate::STATUS_SHORTLISTED_DEPT => [
            'label' => 'Dept Interview Scheduled',
            'badge' => 'bg-blue-50 text-blue-700 border-blue-200',
        ],
        \App\Models\RecruitmentCandidate::STATUS_REJECTED_DEPT => [
            'label' => 'Rejected in Dept Round',
            'badge' => 'bg-rose-50 text-rose-700 border-rose-200',
        ],
        \App\Models\RecruitmentCandidate::STATUS_FORWARDED_ADMIN => [
            'label' => 'Forwarded to Admin Round',
            'badge' => 'bg-indigo-50 text-indigo-700 border-indigo-200',
        ],
        \App\Models\RecruitmentCandidate::STATUS_ADMIN_SCHEDULED => [
            'label' => 'Admin Interview Scheduled',
            'badge' => 'bg-violet-50 text-violet-700 border-violet-200',
        ],
        \App\Models\RecruitmentCandidate::STATUS_SELECTED => [
            'label' => 'Selected for Onboarding',
            'badge' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
        ],
        \App\Models\RecruitmentCandidate::STATUS_REJECTED_FINAL => [
            'label' => 'Rejected in Admin Round',
            'badge' => 'bg-rose-50 text-rose-700 border-rose-200',
        ],
    ];
    $statusMeta = $statusMap[$candidate->status] ?? [
        'label' => ucfirst(str_replace('_', ' ', $candidate->status)),
        'badge' => 'bg-slate-100 text-slate-700 border-slate-200',
    ];

    $stepOrder = [
        \App\Models\RecruitmentCandidate::STATUS_UPLOADED => 1,
        \App\Models\RecruitmentCandidate::STATUS_REJECTED_SCREENING => 2,
        \App\Models\RecruitmentCandidate::STATUS_SHORTLISTED_DEPT => 2,
        \App\Models\RecruitmentCandidate::STATUS_REJECTED_DEPT => 3,
        \App\Models\RecruitmentCandidate::STATUS_FORWARDED_ADMIN => 4,
        \App\Models\RecruitmentCandidate::STATUS_ADMIN_SCHEDULED => 4,
        \App\Models\RecruitmentCandidate::STATUS_SELECTED => $candidate->onboardingCandidate ? 6 : 5,
        \App\Models\RecruitmentCandidate::STATUS_REJECTED_FINAL => 5,
    ];
    $currentStep = $stepOrder[$candidate->status] ?? 1;
    $isRejected = in_array($candidate->status, [
        \App\Models\RecruitmentCandidate::STATUS_REJECTED_SCREENING,
        \App\Models\RecruitmentCandidate::STATUS_REJECTED_DEPT,
        \App\Models\RecruitmentCandidate::STATUS_REJECTED_FINAL,
    ], true);

    $pipelineSteps = [
        1 => 'HR Resume Upload',
        2 => 'Dept Screening',
        3 => 'Dept Interview',
        4 => 'Admin Round',
        5 => 'Final Decision',
        6 => 'Onboarding',
    ];

    $ratingCriteria = [
        'technical_rating' => 'Technical / Role Fit',
        'communication_rating' => 'Communication Skills',
        'problem_solving_rating' => 'Problem Solving',
        'culture_fit_rating' => 'Cultural Alignment',
        'overall_rating' => 'Overall Impression',
    ];
@endphp

<div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 py-6 space-y-6">
    {{-- Top Navigation & Header --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div class="space-y-1">
            <a href="{{ route('recruitment.index') }}" class="inline-flex items-center gap-1.5 text-sm font-medium text-slate-500 hover:text-indigo-600 transition-colors">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5L3 12m0 0l7.5-7.5M3 12h18" />
                </svg>
                Back to Recruitment Pipeline
            </a>
            <div class="flex flex-wrap items-center gap-3">
                <h1 class="text-2xl font-bold text-slate-900">{{ $candidate->candidate_name }}</h1>
                <span class="px-2.5 py-1 text-xs font-semibold rounded-full bg-slate-100 text-slate-700 border border-slate-200">
                    {{ $candidate->candidate_code }}
                </span>
                <span class="px-3 py-1 text-xs font-semibold rounded-full border {{ $statusMeta['badge'] }}">
                    {{ $statusMeta['label'] }}
                </span>
            </div>
            <p class="text-sm text-slate-500">
                {{ $candidate->position_applied ?: 'Position Not Specified' }}
                @if ($candidate->department)
                    <span class="mx-1.5">&bull;</span> {{ $candidate->department->name }}
                @endif
                @if ($candidate->company)
                    <span class="mx-1.5">&bull;</span> {{ $candidate->company->name }}
                @endif
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-3">
            @can('update', $candidate)
                <a href="{{ route('recruitment.edit', $candidate) }}"
                   title="Edit Candidate"
                   class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg text-sm font-semibold text-slate-700 bg-white border border-slate-200 hover:bg-slate-50 shadow-xs transition-colors">
                    <svg class="w-4 h-4 text-blue-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                    </svg>
                    Edit
                </a>
            @endcan

            @can('delete', $candidate)
                <form method="POST"
                      action="{{ route('recruitment.destroy', $candidate) }}"
                      class="inline"
                      x-data="{ deleting: false }"
                      @submit="if (!confirm('Are you sure you want to delete candidate {{ addslashes($candidate->candidate_name) }} ({{ $candidate->candidate_code }})? Interview history and audit records will remain archived.')) { $event.preventDefault(); return false; } deleting = true;">
                    @csrf
                    @method('DELETE')
                    <button type="submit"
                            :disabled="deleting"
                            title="Delete Candidate"
                            class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg text-sm font-semibold text-rose-700 bg-rose-50 border border-rose-200 hover:bg-rose-600 hover:text-white shadow-xs transition-colors cursor-pointer disabled:opacity-50">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                        </svg>
                        Delete
                    </button>
                </form>
            @endcan

            @if ($candidate->resume_path)
                <a href="{{ route('recruitment.resume', $candidate) }}" target="_blank"
                   class="inline-flex items-center gap-2 px-4 py-2 rounded-lg text-sm font-semibold text-slate-700 bg-white border border-slate-200 hover:bg-slate-50 shadow-xs transition-colors">
                    <svg class="w-4 h-4 text-indigo-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                    </svg>
                    Download Resume ({{ strtoupper(pathinfo($candidate->resume_original_name ?? 'pdf', PATHINFO_EXTENSION) ?: 'FILE') }})
                </a>
            @endif

            @if ($candidate->onboardingCandidate)
                <a href="{{ route('onboarding.show', $candidate->onboardingCandidate) }}"
                   class="inline-flex items-center gap-2 px-4 py-2 rounded-lg text-sm font-semibold text-white bg-emerald-600 hover:bg-emerald-700 shadow-xs transition-colors">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M13 7l5 5m0 0l-5 5m5-5H6" />
                    </svg>
                    View Onboarding Profile
                </a>
            @elseif ($candidate->isEligibleForOnboarding())
                @can('proceedToOnboarding', $candidate)
                    <form method="POST" action="{{ route('recruitment.proceed_onboarding', $candidate) }}" onsubmit="return confirm('Initiate Employee Onboarding for {{ addslashes($candidate->candidate_name) }}?');">
                        @csrf
                        <button type="submit"
                                class="inline-flex items-center gap-2 px-4 py-2 rounded-lg text-sm font-semibold text-white bg-indigo-600 hover:bg-indigo-700 shadow-xs transition-colors cursor-pointer">
                            <span>Proceed to Employee Onboarding</span>
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M13 7l5 5m0 0l-5 5m5-5H6" />
                            </svg>
                        </button>
                    </form>
                @endcan
            @endif
        </div>
    </div>

    {{-- Warning & Validation Alerts --}}
    @if (session('warning'))
        <div class="rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800 flex items-center gap-2.5">
            <svg class="w-5 h-5 text-amber-600 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126zM12 15.75h.007v.008H12v-.008z" />
            </svg>
            <span>{{ session('warning') }}</span>
        </div>
    @endif

    @if ($errors->any())
        <div class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
            <p class="font-semibold mb-1">Please fix the following errors:</p>
            <ul class="list-disc list-inside space-y-0.5">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- 6-Step Pre-Onboarding Pipeline Stepper --}}
    <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-2xs">
        <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3">
            @foreach ($pipelineSteps as $stepNum => $stepLabel)
                @php
                    $isStepDone = !$isRejected && ($stepNum < $currentStep || ($stepNum === 6 && $candidate->onboardingCandidate));
                    $isStepCurrent = $stepNum === $currentStep;
                @endphp
                <div class="flex items-center gap-2.5 p-2.5 rounded-lg border {{ $isStepCurrent ? ($isRejected ? 'border-rose-300 bg-rose-50' : 'border-indigo-300 bg-indigo-50') : ($isStepDone ? 'border-emerald-200 bg-emerald-50/50' : 'border-slate-100 bg-slate-50/60') }}">
                    <div class="w-7 h-7 rounded-full flex items-center justify-center text-xs font-bold shrink-0 {{ $isStepCurrent ? ($isRejected ? 'bg-rose-600 text-white' : 'bg-indigo-600 text-white') : ($isStepDone ? 'bg-emerald-600 text-white' : 'bg-slate-200 text-slate-600') }}">
                        @if ($isStepDone)
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5" />
                            </svg>
                        @elseif ($isStepCurrent && $isRejected)
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                            </svg>
                        @else
                            {{ $stepNum }}
                        @endif
                    </div>
                    <div class="min-w-0">
                        <p class="text-[11px] uppercase tracking-wide font-semibold {{ $isStepCurrent ? ($isRejected ? 'text-rose-700' : 'text-indigo-700') : ($isStepDone ? 'text-emerald-700' : 'text-slate-400') }}">
                            Step {{ $stepNum }}
                        </p>
                        <p class="text-xs font-semibold truncate {{ $isStepCurrent || $isStepDone ? 'text-slate-800' : 'text-slate-500' }}">
                            {{ $stepLabel }}
                        </p>
                    </div>
                </div>
            @endforeach
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        {{-- Left Column: Main Action Forms & Interview History --}}
        <div class="lg:col-span-2 space-y-6">

            {{-- STEP 2 FORM: Department Resume Screening --}}
            @if ($candidate->status === \App\Models\RecruitmentCandidate::STATUS_UPLOADED)
                @can('screen', $candidate)
                    <div class="bg-white rounded-xl border border-slate-200 p-6 shadow-2xs" x-data="{ decision: '{{ old('decision', 'shortlisted') }}' }">
                        <div class="flex items-center justify-between mb-4">
                            <div>
                                <h2 class="text-lg font-bold text-slate-900">Step 2: Department Resume Screening</h2>
                                <p class="text-sm text-slate-500">Review the candidate resume and decide whether to shortlist for a Department Interview or close the application.</p>
                            </div>
                            <span class="px-2.5 py-1 rounded-md text-xs font-semibold bg-amber-50 text-amber-700 border border-amber-200">Action Required</span>
                        </div>

                        <form method="POST" action="{{ route('recruitment.screen', $candidate) }}" class="space-y-5">
                            @csrf
                            <div>
                                <label class="block text-sm font-semibold text-slate-700 mb-2">Screening Decision <span class="text-rose-500">*</span></label>
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                    <label class="flex items-center gap-3 p-3.5 rounded-xl border cursor-pointer transition-all"
                                           :class="decision === 'shortlisted' ? 'border-indigo-500 bg-indigo-50/70 ring-1 ring-indigo-500' : 'border-slate-200 hover:border-slate-300'">
                                        <input type="radio" name="decision" value="shortlisted" x-model="decision" class="text-indigo-600 focus:ring-indigo-500">
                                        <div>
                                            <span class="block text-sm font-semibold text-slate-900">Shortlisted (Yes)</span>
                                            <span class="block text-xs text-slate-500">Propose interview date &amp; 2–3 time slots</span>
                                        </div>
                                    </label>
                                    <label class="flex items-center gap-3 p-3.5 rounded-xl border cursor-pointer transition-all"
                                           :class="decision === 'rejected' ? 'border-rose-500 bg-rose-50/70 ring-1 ring-rose-500' : 'border-slate-200 hover:border-slate-300'">
                                        <input type="radio" name="decision" value="rejected" x-model="decision" class="text-rose-600 focus:ring-rose-500">
                                        <div>
                                            <span class="block text-sm font-semibold text-slate-900">Rejected (No)</span>
                                            <span class="block text-xs text-slate-500">Notify HR &amp; close recruitment process</span>
                                        </div>
                                    </label>
                                </div>
                            </div>

                            <div x-show="decision === 'shortlisted'" x-cloak class="space-y-4 p-4 rounded-xl bg-slate-50 border border-slate-200">
                                <h3 class="text-sm font-bold text-slate-800">Proposed Department Interview Schedule</h3>
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                    <div>
                                        <label for="dept_proposed_date" class="block text-xs font-semibold text-slate-700 mb-1">Proposed Interview Date <span class="text-rose-500">*</span></label>
                                        <input id="dept_proposed_date" type="date" name="proposed_date" min="{{ now()->format('Y-m-d') }}"
                                               value="{{ old('proposed_date', now()->addDay()->format('Y-m-d')) }}"
                                               :required="decision === 'shortlisted'"
                                               class="w-full rounded-lg border-slate-300 text-sm focus:border-indigo-500 focus:ring-indigo-500">
                                    </div>
                                    <div>
                                        <label for="dept_slot_1" class="block text-xs font-semibold text-slate-700 mb-1">Time Slot 1 <span class="text-rose-500">*</span></label>
                                        <input id="dept_slot_1" type="text" name="slot_1" value="{{ old('slot_1', '10:30 AM - 11:15 AM') }}"
                                               placeholder="e.g. 10:30 AM - 11:15 AM"
                                               :required="decision === 'shortlisted'"
                                               class="w-full rounded-lg border-slate-300 text-sm focus:border-indigo-500 focus:ring-indigo-500">
                                    </div>
                                    <div>
                                        <label for="dept_slot_2" class="block text-xs font-semibold text-slate-700 mb-1">Time Slot 2 <span class="text-rose-500">*</span></label>
                                        <input id="dept_slot_2" type="text" name="slot_2" value="{{ old('slot_2', '02:30 PM - 03:15 PM') }}"
                                               placeholder="e.g. 02:30 PM - 03:15 PM"
                                               :required="decision === 'shortlisted'"
                                               class="w-full rounded-lg border-slate-300 text-sm focus:border-indigo-500 focus:ring-indigo-500">
                                    </div>
                                    <div>
                                        <label for="dept_slot_3" class="block text-xs font-semibold text-slate-700 mb-1">Time Slot 3 <span class="text-slate-400">(Optional)</span></label>
                                        <input id="dept_slot_3" type="text" name="slot_3" value="{{ old('slot_3') }}"
                                               placeholder="e.g. 04:30 PM - 05:15 PM"
                                               class="w-full rounded-lg border-slate-300 text-sm focus:border-indigo-500 focus:ring-indigo-500">
                                    </div>
                                </div>
                            </div>

                            <div>
                                <label for="screening_remarks" class="block text-sm font-semibold text-slate-700 mb-1">
                                    Screening Remarks <span x-show="decision === 'rejected'" class="text-rose-500">*</span>
                                </label>
                                <textarea id="screening_remarks" name="screening_remarks" rows="3"
                                          :required="decision === 'rejected'"
                                          placeholder="Provide screening observations or rejection reason for HR..."
                                          class="w-full rounded-lg border-slate-300 text-sm focus:border-indigo-500 focus:ring-indigo-500">{{ old('screening_remarks') }}</textarea>
                            </div>

                            <div class="flex justify-end">
                                <button type="submit" class="px-5 py-2.5 rounded-lg text-sm font-semibold text-white bg-indigo-600 hover:bg-indigo-700 shadow-xs transition-colors cursor-pointer">
                                    Submit Screening Decision
                                </button>
                            </div>
                        </form>
                    </div>
                @endcan
            @endif

            {{-- STEP 3 FORM: Department Interview & Feedback --}}
            @if ($candidate->status === \App\Models\RecruitmentCandidate::STATUS_SHORTLISTED_DEPT)
                @can('screen', $candidate)
                    <div class="bg-white rounded-xl border border-slate-200 p-6 shadow-2xs">
                        <div class="flex items-center justify-between mb-4">
                            <div>
                                <h2 class="text-lg font-bold text-slate-900">Step 3: Department Interview Feedback</h2>
                                <p class="text-sm text-slate-500">Rate the candidate from 1 to 5 and decide whether to forward to the Admin Interview Round.</p>
                            </div>
                            <span class="px-2.5 py-1 rounded-md text-xs font-semibold bg-blue-50 text-blue-700 border border-blue-200">Dept Interview</span>
                        </div>

                        <form method="POST" action="{{ route('recruitment.dept_feedback', $candidate) }}" class="space-y-5">
                            @csrf

                            @if ($deptInterview && !empty($deptInterview->time_slots))
                                <div>
                                    <label for="dept_selected_slot" class="block text-sm font-semibold text-slate-700 mb-1">Conducted Time Slot</label>
                                    <select id="dept_selected_slot" name="selected_slot" class="w-full rounded-lg border-slate-300 text-sm focus:border-indigo-500 focus:ring-indigo-500">
                                        @foreach ($deptInterview->time_slots as $slot)
                                            <option value="{{ $slot }}" @selected(old('selected_slot', $deptInterview->selected_slot) === $slot)>
                                                {{ $deptInterview->proposed_date?->format('d M Y') }} &mdash; {{ $slot }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                            @endif

                            <div>
                                <label class="block text-sm font-semibold text-slate-700 mb-2">Evaluation Ratings (1 = Poor, 5 = Excellent) <span class="text-rose-500">*</span></label>
                                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
                                    @foreach ($ratingCriteria as $field => $label)
                                        <div class="p-3 rounded-lg bg-slate-50 border border-slate-200">
                                            <label for="dept_{{ $field }}" class="block text-xs font-semibold text-slate-700 mb-1">{{ $label }} <span class="text-rose-500">*</span></label>
                                            <select id="dept_{{ $field }}" name="{{ $field }}" required class="w-full rounded-lg border-slate-300 text-sm focus:border-indigo-500 focus:ring-indigo-500">
                                                @for ($score = 5; $score >= 1; $score--)
                                                    <option value="{{ $score }}" @selected((int) old($field, 4) === $score)>{{ $score }} / 5</option>
                                                @endfor
                                            </select>
                                        </div>
                                    @endforeach
                                </div>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                <div>
                                    <label for="dept_strengths" class="block text-xs font-semibold text-slate-700 mb-1">Key Strengths</label>
                                    <textarea id="dept_strengths" name="strengths" rows="2" placeholder="Notable technical or interpersonal strengths..."
                                              class="w-full rounded-lg border-slate-300 text-sm focus:border-indigo-500 focus:ring-indigo-500">{{ old('strengths') }}</textarea>
                                </div>
                                <div>
                                    <label for="dept_concerns" class="block text-xs font-semibold text-slate-700 mb-1">Areas of Concern</label>
                                    <textarea id="dept_concerns" name="concerns" rows="2" placeholder="Gaps, training needs, or concerns..."
                                              class="w-full rounded-lg border-slate-300 text-sm focus:border-indigo-500 focus:ring-indigo-500">{{ old('concerns') }}</textarea>
                                </div>
                            </div>

                            <div>
                                <label for="dept_feedback_summary" class="block text-sm font-semibold text-slate-700 mb-1">Overall Interview Feedback <span class="text-rose-500">*</span></label>
                                <textarea id="dept_feedback_summary" name="feedback_summary" rows="3" required
                                          placeholder="Detailed evaluation summary of the department interview..."
                                          class="w-full rounded-lg border-slate-300 text-sm focus:border-indigo-500 focus:ring-indigo-500">{{ old('feedback_summary') }}</textarea>
                            </div>

                            <div>
                                <label class="block text-sm font-semibold text-slate-700 mb-2">Forward to Admin Round? <span class="text-rose-500">*</span></label>
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                    <label class="flex items-center gap-3 p-3.5 rounded-xl border border-slate-200 hover:border-indigo-300 cursor-pointer">
                                        <input type="radio" name="forward_to_admin" value="yes" @checked(old('forward_to_admin', 'yes') === 'yes') class="text-indigo-600 focus:ring-indigo-500">
                                        <div>
                                            <span class="block text-sm font-semibold text-slate-900">Yes — Forward to Admin Round</span>
                                            <span class="block text-xs text-slate-500">Notify Admin with resume &amp; feedback</span>
                                        </div>
                                    </label>
                                    <label class="flex items-center gap-3 p-3.5 rounded-xl border border-slate-200 hover:border-rose-300 cursor-pointer">
                                        <input type="radio" name="forward_to_admin" value="no" @checked(old('forward_to_admin') === 'no') class="text-rose-600 focus:ring-rose-500">
                                        <div>
                                            <span class="block text-sm font-semibold text-slate-900">No — Reject Candidate</span>
                                            <span class="block text-xs text-slate-500">Notify HR &amp; close process</span>
                                        </div>
                                    </label>
                                </div>
                            </div>

                            <div class="flex justify-end">
                                <button type="submit" class="px-5 py-2.5 rounded-lg text-sm font-semibold text-white bg-indigo-600 hover:bg-indigo-700 shadow-xs transition-colors cursor-pointer">
                                    Submit Department Feedback
                                </button>
                            </div>
                        </form>
                    </div>
                @endcan
            @endif

            {{-- STEP 4 & 5 FORMS: Admin Round Scheduling & Final Decision --}}
            @if (in_array($candidate->status, [\App\Models\RecruitmentCandidate::STATUS_FORWARDED_ADMIN, \App\Models\RecruitmentCandidate::STATUS_ADMIN_SCHEDULED], true))
                @can('adminReview', $candidate)
                    {{-- Step 4a: Propose Admin Interview Slots --}}
                    @if ($candidate->status === \App\Models\RecruitmentCandidate::STATUS_FORWARDED_ADMIN)
                        <div class="bg-white rounded-xl border border-slate-200 p-6 shadow-2xs">
                            <div class="flex items-center justify-between mb-4">
                                <div>
                                    <h2 class="text-lg font-bold text-slate-900">Step 4: Schedule Admin Interview Round</h2>
                                    <p class="text-sm text-slate-500">Select an interview date and provide 2–3 available time slots for HR coordination.</p>
                                </div>
                                <span class="px-2.5 py-1 rounded-md text-xs font-semibold bg-indigo-50 text-indigo-700 border border-indigo-200">Schedule Round</span>
                            </div>

                            <form method="POST" action="{{ route('recruitment.admin_schedule', $candidate) }}" class="space-y-4">
                                @csrf
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                    <div>
                                        <label for="admin_sched_date" class="block text-xs font-semibold text-slate-700 mb-1">Admin Interview Date <span class="text-rose-500">*</span></label>
                                        <input id="admin_sched_date" type="date" name="proposed_date" min="{{ now()->format('Y-m-d') }}"
                                               value="{{ old('proposed_date', now()->addDay()->format('Y-m-d')) }}" required
                                               class="w-full rounded-lg border-slate-300 text-sm focus:border-indigo-500 focus:ring-indigo-500">
                                    </div>
                                    <div>
                                        <label for="admin_sched_slot1" class="block text-xs font-semibold text-slate-700 mb-1">Time Slot 1 <span class="text-rose-500">*</span></label>
                                        <input id="admin_sched_slot1" type="text" name="slot_1" value="{{ old('slot_1', '11:00 AM - 11:45 AM') }}" required
                                               placeholder="e.g. 11:00 AM - 11:45 AM"
                                               class="w-full rounded-lg border-slate-300 text-sm focus:border-indigo-500 focus:ring-indigo-500">
                                    </div>
                                    <div>
                                        <label for="admin_sched_slot2" class="block text-xs font-semibold text-slate-700 mb-1">Time Slot 2 <span class="text-rose-500">*</span></label>
                                        <input id="admin_sched_slot2" type="text" name="slot_2" value="{{ old('slot_2', '03:00 PM - 03:45 PM') }}" required
                                               placeholder="e.g. 03:00 PM - 03:45 PM"
                                               class="w-full rounded-lg border-slate-300 text-sm focus:border-indigo-500 focus:ring-indigo-500">
                                    </div>
                                    <div>
                                        <label for="admin_sched_slot3" class="block text-xs font-semibold text-slate-700 mb-1">Time Slot 3 <span class="text-slate-400">(Optional)</span></label>
                                        <input id="admin_sched_slot3" type="text" name="slot_3" value="{{ old('slot_3') }}"
                                               placeholder="e.g. 05:00 PM - 05:45 PM"
                                               class="w-full rounded-lg border-slate-300 text-sm focus:border-indigo-500 focus:ring-indigo-500">
                                    </div>
                                </div>
                                <div class="flex justify-end">
                                    <button type="submit" class="px-5 py-2.5 rounded-lg text-sm font-semibold text-white bg-indigo-600 hover:bg-indigo-700 shadow-xs transition-colors cursor-pointer">
                                        Save Admin Interview Slots
                                    </button>
                                </div>
                            </form>
                        </div>
                    @endif

                    {{-- Step 4b / 5: Admin Interview Feedback & Final Decision --}}
                    <div class="bg-white rounded-xl border border-slate-200 p-6 shadow-2xs">
                        <div class="flex items-center justify-between mb-4">
                            <div>
                                <h2 class="text-lg font-bold text-slate-900">Step 5: Admin Interview Feedback &amp; Final Decision</h2>
                                <p class="text-sm text-slate-500">Complete the 1–5 evaluation and mark the candidate Selected or Rejected. HR will be notified automatically.</p>
                            </div>
                            <span class="px-2.5 py-1 rounded-md text-xs font-semibold bg-violet-50 text-violet-700 border border-violet-200">Final Round</span>
                        </div>

                        <form method="POST" action="{{ route('recruitment.admin_decision', $candidate) }}" class="space-y-5">
                            @csrf

                            @if ($adminInterview && !empty($adminInterview->time_slots))
                                <div>
                                    <label for="admin_selected_slot" class="block text-sm font-semibold text-slate-700 mb-1">Conducted Time Slot</label>
                                    <select id="admin_selected_slot" name="selected_slot" class="w-full rounded-lg border-slate-300 text-sm focus:border-indigo-500 focus:ring-indigo-500">
                                        @foreach ($adminInterview->time_slots as $slot)
                                            <option value="{{ $slot }}" @selected(old('selected_slot', $adminInterview->selected_slot) === $slot)>
                                                {{ $adminInterview->proposed_date?->format('d M Y') }} &mdash; {{ $slot }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                            @else
                                <div class="p-4 rounded-xl bg-slate-50 border border-slate-200 space-y-3">
                                    <p class="text-xs font-semibold text-slate-600">Optional: Record Admin Interview Schedule Details if conducting immediately</p>
                                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                        <div>
                                            <label for="admin_direct_date" class="block text-xs font-semibold text-slate-700 mb-1">Interview Date</label>
                                            <input id="admin_direct_date" type="date" name="proposed_date" value="{{ old('proposed_date', now()->format('Y-m-d')) }}"
                                                   class="w-full rounded-lg border-slate-300 text-sm focus:border-indigo-500 focus:ring-indigo-500">
                                        </div>
                                        <div>
                                            <label for="admin_direct_slot1" class="block text-xs font-semibold text-slate-700 mb-1">Slot 1</label>
                                            <input id="admin_direct_slot1" type="text" name="slot_1" value="{{ old('slot_1') }}" placeholder="e.g. 11:00 AM - 11:45 AM"
                                                   class="w-full rounded-lg border-slate-300 text-sm focus:border-indigo-500 focus:ring-indigo-500">
                                        </div>
                                        <div>
                                            <label for="admin_direct_slot2" class="block text-xs font-semibold text-slate-700 mb-1">Slot 2</label>
                                            <input id="admin_direct_slot2" type="text" name="slot_2" value="{{ old('slot_2') }}" placeholder="e.g. 03:00 PM - 03:45 PM"
                                                   class="w-full rounded-lg border-slate-300 text-sm focus:border-indigo-500 focus:ring-indigo-500">
                                        </div>
                                        <div>
                                            <label for="admin_direct_slot3" class="block text-xs font-semibold text-slate-700 mb-1">Slot 3 (Optional)</label>
                                            <input id="admin_direct_slot3" type="text" name="slot_3" value="{{ old('slot_3') }}" placeholder="e.g. 04:30 PM - 05:15 PM"
                                                   class="w-full rounded-lg border-slate-300 text-sm focus:border-indigo-500 focus:ring-indigo-500">
                                        </div>
                                    </div>
                                </div>
                            @endif

                            <div>
                                <label class="block text-sm font-semibold text-slate-700 mb-2">Admin Evaluation Ratings (1 = Poor, 5 = Excellent) <span class="text-rose-500">*</span></label>
                                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
                                    @foreach ($ratingCriteria as $field => $label)
                                        <div class="p-3 rounded-lg bg-slate-50 border border-slate-200">
                                            <label for="admin_{{ $field }}" class="block text-xs font-semibold text-slate-700 mb-1">{{ $label }} <span class="text-rose-500">*</span></label>
                                            <select id="admin_{{ $field }}" name="{{ $field }}" required class="w-full rounded-lg border-slate-300 text-sm focus:border-indigo-500 focus:ring-indigo-500">
                                                @for ($score = 5; $score >= 1; $score--)
                                                    <option value="{{ $score }}" @selected((int) old($field, 4) === $score)>{{ $score }} / 5</option>
                                                @endfor
                                            </select>
                                        </div>
                                    @endforeach
                                </div>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                <div>
                                    <label for="admin_strengths" class="block text-xs font-semibold text-slate-700 mb-1">Key Strengths</label>
                                    <textarea id="admin_strengths" name="strengths" rows="2" placeholder="Leadership, ownership, domain knowledge..."
                                              class="w-full rounded-lg border-slate-300 text-sm focus:border-indigo-500 focus:ring-indigo-500">{{ old('strengths') }}</textarea>
                                </div>
                                <div>
                                    <label for="admin_concerns" class="block text-xs font-semibold text-slate-700 mb-1">Concerns / Notes</label>
                                    <textarea id="admin_concerns" name="concerns" rows="2" placeholder="Compensation expectations, notice period..."
                                              class="w-full rounded-lg border-slate-300 text-sm focus:border-indigo-500 focus:ring-indigo-500">{{ old('concerns') }}</textarea>
                                </div>
                            </div>

                            <div>
                                <label for="admin_feedback_summary" class="block text-sm font-semibold text-slate-700 mb-1">Admin Interview Feedback <span class="text-rose-500">*</span></label>
                                <textarea id="admin_feedback_summary" name="feedback_summary" rows="3" required
                                          placeholder="Overall executive interview evaluation..."
                                          class="w-full rounded-lg border-slate-300 text-sm focus:border-indigo-500 focus:ring-indigo-500">{{ old('feedback_summary') }}</textarea>
                            </div>

                            <div>
                                <label class="block text-sm font-semibold text-slate-700 mb-2">Final Decision <span class="text-rose-500">*</span></label>
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                    <label class="flex items-center gap-3 p-3.5 rounded-xl border border-slate-200 hover:border-emerald-300 cursor-pointer">
                                        <input type="radio" name="final_decision" value="selected" @checked(old('final_decision', 'selected') === 'selected') class="text-emerald-600 focus:ring-emerald-500">
                                        <div>
                                            <span class="block text-sm font-semibold text-slate-900">Selected</span>
                                            <span class="block text-xs text-slate-500">Eligible to proceed to Employee Onboarding</span>
                                        </div>
                                    </label>
                                    <label class="flex items-center gap-3 p-3.5 rounded-xl border border-slate-200 hover:border-rose-300 cursor-pointer">
                                        <input type="radio" name="final_decision" value="rejected" @checked(old('final_decision') === 'rejected') class="text-rose-600 focus:ring-rose-500">
                                        <div>
                                            <span class="block text-sm font-semibold text-slate-900">Rejected</span>
                                            <span class="block text-xs text-slate-500">Notify HR &amp; close recruitment record</span>
                                        </div>
                                    </label>
                                </div>
                            </div>

                            <div>
                                <label for="final_remarks" class="block text-xs font-semibold text-slate-700 mb-1">Final Remarks for HR</label>
                                <textarea id="final_remarks" name="final_remarks" rows="2" placeholder="Optional onboarding instructions or closure notes for HR..."
                                          class="w-full rounded-lg border-slate-300 text-sm focus:border-indigo-500 focus:ring-indigo-500">{{ old('final_remarks') }}</textarea>
                            </div>

                            <div class="flex justify-end">
                                <button type="submit" class="px-5 py-2.5 rounded-lg text-sm font-semibold text-white bg-indigo-600 hover:bg-indigo-700 shadow-xs transition-colors cursor-pointer">
                                    Submit Final Decision
                                </button>
                            </div>
                        </form>
                    </div>
                @endcan
            @endif

            {{-- Recorded Interview Evaluations (Dept & Admin) --}}
            <div class="space-y-4">
                @foreach ($candidate->interviews as $interview)
                    @php
                        $roundTitle = $interview->round_type === \App\Models\RecruitmentInterview::ROUND_DEPARTMENT
                            ? 'Department Interview Round'
                            : 'Admin Interview Round';
                        $isFeedbackSubmitted = $interview->submitted_at !== null;
                    @endphp
                    <div class="bg-white rounded-xl border border-slate-200 p-6 shadow-2xs space-y-4">
                        <div class="flex flex-wrap items-center justify-between gap-3">
                            <div>
                                <h3 class="text-base font-bold text-slate-900">{{ $roundTitle }}</h3>
                                <p class="text-xs text-slate-500">
                                    Interviewer: {{ $interview->interviewer?->name ?? 'Assigned Reviewer' }}
                                    @if ($interview->proposed_date)
                                        &bull; Proposed Date: {{ $interview->proposed_date->format('d M Y') }}
                                    @endif
                                    @if ($interview->selected_slot)
                                        &bull; Slot: {{ $interview->selected_slot }}
                                    @endif
                                </p>
                            </div>
                            <div class="flex items-center gap-2">
                                @if ($interview->average_score !== null)
                                    <span class="px-2.5 py-1 rounded-full text-xs font-bold bg-indigo-50 text-indigo-700 border border-indigo-200">
                                        Avg Rating: {{ $interview->average_score }} / 5
                                    </span>
                                @endif
                                <span class="px-2.5 py-1 rounded-full text-xs font-semibold {{ $isFeedbackSubmitted ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-slate-100 text-slate-700 border border-slate-200' }}">
                                    {{ ucfirst(str_replace('_', ' ', $interview->decision ?: 'Scheduled')) }}
                                </span>
                            </div>
                        </div>

                        @if (!empty($interview->time_slots))
                            <div class="flex flex-wrap items-center gap-2 text-xs">
                                <span class="font-semibold text-slate-500">Available Slots:</span>
                                @foreach ($interview->time_slots as $slot)
                                    <span class="px-2.5 py-1 rounded-md border {{ $interview->selected_slot === $slot ? 'bg-indigo-50 border-indigo-300 text-indigo-700 font-semibold' : 'bg-slate-50 border-slate-200 text-slate-600' }}">
                                        {{ $slot }}
                                    </span>
                                @endforeach
                            </div>
                        @endif

                        @if ($isFeedbackSubmitted)
                            <div class="grid grid-cols-2 sm:grid-cols-5 gap-2.5">
                                @foreach ($ratingCriteria as $field => $label)
                                    <div class="p-2.5 rounded-lg bg-slate-50 border border-slate-200 text-center">
                                        <p class="text-[11px] font-medium text-slate-500 truncate">{{ $label }}</p>
                                        <p class="text-base font-bold text-slate-900 mt-0.5">{{ $interview->{$field} ?? '-' }}<span class="text-xs text-slate-400 font-normal">/5</span></p>
                                    </div>
                                @endforeach
                            </div>

                            @if ($interview->feedback_summary)
                                <div class="p-3.5 rounded-lg bg-slate-50 border border-slate-200 text-sm text-slate-700">
                                    <p class="text-xs font-semibold uppercase tracking-wide text-slate-500 mb-1">Feedback Summary</p>
                                    <p class="whitespace-pre-line">{{ $interview->feedback_summary }}</p>
                                </div>
                            @endif

                            @if ($interview->strengths || $interview->concerns)
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-sm">
                                    @if ($interview->strengths)
                                        <div class="p-3 rounded-lg bg-emerald-50/50 border border-emerald-200">
                                            <p class="text-xs font-semibold text-emerald-700 mb-1">Strengths</p>
                                            <p class="text-slate-700 whitespace-pre-line">{{ $interview->strengths }}</p>
                                        </div>
                                    @endif
                                    @if ($interview->concerns)
                                        <div class="p-3 rounded-lg bg-amber-50/50 border border-amber-200">
                                            <p class="text-xs font-semibold text-amber-700 mb-1">Concerns</p>
                                            <p class="text-slate-700 whitespace-pre-line">{{ $interview->concerns }}</p>
                                        </div>
                                    @endif
                                </div>
                            @endif
                        @endif
                    </div>
                @endforeach
            </div>

            {{-- Screening Remarks Card if Screened --}}
            @if ($candidate->screening_remarks)
                <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-2xs">
                    <div class="flex items-center justify-between mb-2">
                        <h3 class="text-sm font-bold text-slate-900">Department Screening Remarks</h3>
                        @if ($candidate->screened_at)
                            <span class="text-xs text-slate-400">{{ $candidate->screened_at->format('d M Y, h:i A') }}</span>
                        @endif
                    </div>
                    <p class="text-sm text-slate-700 whitespace-pre-line">{{ $candidate->screening_remarks }}</p>
                    @if ($candidate->screener)
                        <p class="text-xs text-slate-500 mt-2">Reviewed by {{ $candidate->screener->name }}</p>
                    @endif
                </div>
            @endif

            {{-- Final Decision Card if Decided --}}
            @if ($candidate->final_remarks)
                <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-2xs">
                    <div class="flex items-center justify-between mb-2">
                        <h3 class="text-sm font-bold text-slate-900">Final Decision Remarks</h3>
                        @if ($candidate->final_decided_at)
                            <span class="text-xs text-slate-400">{{ $candidate->final_decided_at->format('d M Y, h:i A') }}</span>
                        @endif
                    </div>
                    <p class="text-sm text-slate-700 whitespace-pre-line">{{ $candidate->final_remarks }}</p>
                    @if ($candidate->finalDecider)
                        <p class="text-xs text-slate-500 mt-2">Decided by {{ $candidate->finalDecider->name }}</p>
                    @endif
                </div>
            @endif
        </div>

        {{-- Right Column: Candidate Summary & Audit History --}}
        <div class="space-y-6">
            {{-- Candidate Profile Card --}}
            <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-2xs space-y-4">
                <h3 class="text-sm font-bold uppercase tracking-wider text-slate-500">Candidate Details</h3>
                <dl class="space-y-3 text-sm">
                    <div class="flex justify-between gap-2">
                        <dt class="text-slate-500">Email</dt>
                        <dd class="font-medium text-slate-900 text-right break-all">{{ $candidate->email }}</dd>
                    </div>
                    <div class="flex justify-between gap-2">
                        <dt class="text-slate-500">Phone</dt>
                        <dd class="font-medium text-slate-900">{{ $candidate->phone ?: 'N/A' }}</dd>
                    </div>
                    @if ($candidate->date_of_birth)
                        <div class="flex justify-between gap-2">
                            <dt class="text-slate-500">Date of Birth</dt>
                            <dd class="font-medium text-slate-900">{{ $candidate->date_of_birth->format('d M Y') }}</dd>
                        </div>
                    @endif
                    @if ($candidate->gender)
                        <div class="flex justify-between gap-2">
                            <dt class="text-slate-500">Gender</dt>
                            <dd class="font-medium text-slate-900">{{ $candidate->gender }}</dd>
                        </div>
                    @endif
                    @if ($candidate->address)
                        <div class="flex justify-between gap-2">
                            <dt class="text-slate-500">Address</dt>
                            <dd class="font-medium text-slate-900 text-right">{{ $candidate->address }}</dd>
                        </div>
                    @endif
                    <div class="flex justify-between gap-2">
                        <dt class="text-slate-500">Company</dt>
                        <dd class="font-medium text-slate-900 text-right">{{ $candidate->company?->name ?? 'N/A' }}</dd>
                    </div>
                    <div class="flex justify-between gap-2">
                        <dt class="text-slate-500">Department</dt>
                        <dd class="font-medium text-slate-900 text-right">{{ $candidate->department?->name ?? 'N/A' }}</dd>
                    </div>
                    <div class="flex justify-between gap-2">
                        <dt class="text-slate-500">Dept Representative</dt>
                        <dd class="font-medium text-slate-900 text-right">{{ $candidate->departmentReviewer?->name ?? ($candidate->department?->recruitmentRepresentative?->name ?? 'Any Dept Reviewer') }}</dd>
                    </div>
                    <div class="flex justify-between gap-2">
                        <dt class="text-slate-500">Resume File</dt>
                        <dd class="font-medium text-slate-900 text-right truncate max-w-[180px]">{{ $candidate->resume_original_name ?: 'Uploaded Resume' }}</dd>
                    </div>
                    <div class="flex justify-between gap-2">
                        <dt class="text-slate-500">Uploaded By</dt>
                        <dd class="font-medium text-slate-900 text-right">{{ $candidate->uploader?->name ?? 'System' }}</dd>
                    </div>
                    <div class="flex justify-between gap-2">
                        <dt class="text-slate-500">Uploaded On</dt>
                        <dd class="font-medium text-slate-900">{{ $candidate->created_at?->format('d M Y, h:i A') }}</dd>
                    </div>
                    @if ($candidate->updater)
                        <div class="flex justify-between gap-2">
                            <dt class="text-slate-500">Last Updated By</dt>
                            <dd class="font-medium text-slate-900 text-right">{{ $candidate->updater->name }}</dd>
                        </div>
                    @endif
                </dl>

                @if ($candidate->notes)
                    <div class="pt-3 border-t border-slate-100">
                        <p class="text-xs font-semibold text-slate-500 mb-1">HR Notes</p>
                        <p class="text-sm text-slate-700 whitespace-pre-line">{{ $candidate->notes }}</p>
                    </div>
                @endif
            </div>

            {{-- Onboarding Readiness Banner --}}
            <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-2xs space-y-3">
                <h3 class="text-sm font-bold uppercase tracking-wider text-slate-500">Onboarding Eligibility</h3>
                @if ($candidate->onboardingCandidate)
                    <div class="p-3 rounded-lg bg-emerald-50 border border-emerald-200 text-sm text-emerald-800 space-y-2">
                        <p class="font-semibold">Moved to Employee Onboarding</p>
                        <p class="text-xs text-emerald-700">
                            Onboarding Record: <span class="font-mono font-semibold">#{{ str_pad((string) $candidate->onboardingCandidate->id, 4, '0', STR_PAD_LEFT) }}</span>
                        </p>
                        <a href="{{ route('onboarding.show', $candidate->onboardingCandidate) }}" class="inline-block text-xs font-semibold text-emerald-700 underline hover:text-emerald-900">
                            Open Onboarding Record &rarr;
                        </a>
                    </div>
                @elseif ($candidate->status === \App\Models\RecruitmentCandidate::STATUS_SELECTED)
                    <div class="p-3 rounded-lg bg-indigo-50 border border-indigo-200 text-sm text-indigo-800">
                        <p class="font-semibold">Approved for Onboarding</p>
                        <p class="text-xs text-indigo-700 mt-1">Admin has selected this candidate. HR can now initiate the Employee Onboarding workflow.</p>
                    </div>
                @elseif ($isRejected)
                    <div class="p-3 rounded-lg bg-rose-50 border border-rose-200 text-sm text-rose-800">
                        <p class="font-semibold">Process Closed</p>
                        <p class="text-xs text-rose-700 mt-1">Rejected candidates cannot proceed to Employee Onboarding.</p>
                    </div>
                @else
                    <div class="p-3 rounded-lg bg-slate-50 border border-slate-200 text-sm text-slate-700">
                        <p class="font-semibold">Pending Admin Selection</p>
                        <p class="text-xs text-slate-500 mt-1">Only candidates marked Selected by Admin can proceed to Employee Onboarding.</p>
                    </div>
                @endif
            </div>

            {{-- Recruitment & Notification Activity Timeline --}}
            <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-2xs space-y-4">
                <h3 class="text-sm font-bold uppercase tracking-wider text-slate-500">Activity &amp; Notification Log</h3>
                @if ($candidate->activityLogs->isEmpty())
                    <p class="text-xs text-slate-500">No activity recorded yet.</p>
                @else
                    <ol class="space-y-4 border-l border-slate-200 pl-4 ml-1.5">
                        @foreach ($candidate->activityLogs as $log)
                            @php
                                $notifiedEmails = is_array($log->metadata['notified_emails'] ?? null)
                                    ? $log->metadata['notified_emails']
                                    : [];
                            @endphp
                            <li class="relative">
                                <span class="w-2.5 h-2.5 rounded-full bg-indigo-500 ring-4 ring-white absolute -left-[21px] top-1"></span>
                                <p class="text-xs font-semibold text-slate-800">{{ $log->action }}</p>
                                @if ($log->remarks)
                                    <p class="text-xs text-slate-600 mt-0.5">{{ $log->remarks }}</p>
                                @endif
                                @if (!empty($notifiedEmails))
                                    <p class="text-[11px] text-indigo-600 mt-1 break-all">
                                        Notified: {{ implode(', ', $notifiedEmails) }}
                                    </p>
                                @endif
                                <p class="text-[11px] text-slate-400 mt-1">
                                    {{ $log->actor?->name ?? 'System' }} &bull; {{ $log->created_at?->format('d M Y, h:i A') }}
                                </p>
                            </li>
                        @endforeach
                    </ol>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection
