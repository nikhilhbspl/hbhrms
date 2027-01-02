@extends('layouts.app')

@section('title', 'Edit ' . $candidate->candidate_name . ' (' . $candidate->candidate_code . ')')

@section('content')
@php
    $departmentOptions = $departments->map(fn ($d) => [
        'id' => $d->id,
        'company_id' => $d->company_id,
        'name' => $d->name,
        'code' => $d->code,
        'rep_id' => $d->recruitment_representative_id,
    ])->values();

    $reviewerOptions = $reviewers->map(fn ($u) => [
        'id' => $u->id,
        'company_id' => $u->company_id,
        'department_id' => $u->department_id,
        'name' => $u->name,
        'email' => $u->email,
    ])->values();

    $initialCompanyId = (string) old('company_id', $candidate->company_id);
    $initialDepartmentId = (string) old('department_id', $candidate->department_id);
    $initialReviewerId = (string) old('department_reviewer_id', $candidate->department_reviewer_id ?? '');

    $initialDepartments = $departments->filter(
        fn ($d) => $initialCompanyId === '' || (string) $d->company_id === $initialCompanyId || (string) $d->id === $initialDepartmentId
    );

    $initialReviewers = $reviewers->filter(
        fn ($u) => $initialCompanyId === '' || (string) $u->company_id === $initialCompanyId || (string) $u->id === $initialReviewerId
    );

    $deptSlots = $deptInterview?->time_slots ?? [];
    $adminSlots = $adminInterview?->time_slots ?? [];
@endphp

<div class="max-w-5xl mx-auto space-y-6" x-data="recruitmentEditForm()">
    {{-- Header --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 pb-2 border-b border-slate-200">
        <div>
            <div class="flex flex-wrap items-center gap-2.5">
                <h1 class="text-2xl font-black text-slate-900 tracking-tight">Edit Recruitment Candidate</h1>
                <span class="px-2.5 py-0.5 rounded-full text-xs font-mono font-bold bg-blue-50 text-blue-700 border border-blue-200">
                    {{ $candidate->candidate_code }}
                </span>
            </div>
            <p class="text-xs text-slate-500 mt-1">
                Update candidate profile, department assignment, resume attachment, workflow status, and interview evaluations. Reference code and upload history remain preserved.
            </p>
        </div>

        <div class="flex items-center gap-2">
            <a href="{{ route('recruitment.show', $candidate) }}"
               class="px-3.5 py-2 rounded-xl bg-white hover:bg-slate-50 text-slate-700 font-bold text-xs border border-slate-200 shadow-2xs">
                ← Back to Candidate Profile
            </a>
        </div>
    </div>

    @if ($errors->any())
        <div class="rounded-2xl bg-rose-50 border border-rose-200 p-4 text-rose-800 text-xs space-y-1">
            <p class="font-bold text-sm">Please review the following errors:</p>
            <ul class="list-disc list-inside space-y-0.5">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="POST"
          action="{{ route('recruitment.update', $candidate) }}"
          enctype="multipart/form-data"
          @submit="submitting = true"
          class="space-y-6">
        @csrf
        @method('PUT')

        {{-- Section 1: Company & Department Assignment --}}
        <div class="bg-white rounded-2xl border border-slate-200 shadow-xs p-6 space-y-4">
            <div class="border-b border-slate-100 pb-3">
                <h2 class="text-sm font-extrabold text-slate-900 uppercase tracking-wider">1. Company &amp; Department Assignment</h2>
                <p class="text-xs text-slate-500 mt-0.5">Uploaded By: <strong>{{ $candidate->uploader?->name ?? 'System' }}</strong> &bull; Created {{ $candidate->created_at?->format('d M Y, h:i A') }}</p>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                @if ($companies->count() > 1)
                    <div>
                        <label for="company_id" class="block text-xs font-bold text-slate-700 mb-1.5">
                            Company <span class="text-rose-500">*</span>
                        </label>
                        <select id="company_id"
                                name="company_id"
                                x-model="selectedCompanyId"
                                @change="onCompanyChange()"
                                required
                                class="w-full px-3.5 py-2.5 text-xs rounded-xl bg-slate-50 border border-slate-200 text-slate-800 font-medium focus:outline-none focus:ring-2 focus:ring-blue-500">
                            @foreach ($companies as $comp)
                                <option value="{{ $comp->id }}" @selected($initialCompanyId === (string) $comp->id)>
                                    {{ $comp->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                @else
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">Company</label>
                        <input type="text" value="{{ $candidate->company?->name }}" disabled
                               class="w-full px-3.5 py-2.5 text-xs rounded-xl bg-slate-100 border border-slate-200 text-slate-500 font-semibold">
                        <input type="hidden" name="company_id" value="{{ $candidate->company_id }}">
                    </div>
                @endif

                <div>
                    <label for="department_id" class="block text-xs font-bold text-slate-700 mb-1.5">
                        Concerned Department <span class="text-rose-500">*</span>
                    </label>
                    <select id="department_id"
                            name="department_id"
                            x-ref="departmentSelect"
                            x-model="selectedDepartmentId"
                            @change="onDepartmentChange()"
                            required
                            class="w-full px-3.5 py-2.5 text-xs rounded-xl bg-slate-50 border border-slate-200 text-slate-800 font-medium focus:outline-none focus:ring-2 focus:ring-blue-500">
                        <option value="">-- Select Concerned Department --</option>
                        @foreach ($initialDepartments as $dept)
                            <option value="{{ $dept->id }}" @selected($initialDepartmentId === (string) $dept->id)>
                                {{ $dept->name }}{{ $dept->code ? ' (' . $dept->code . ')' : '' }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="sm:col-span-2">
                    <label for="department_reviewer_id" class="block text-xs font-bold text-slate-700 mb-1.5">
                        Department Recruitment Representative
                    </label>
                    <select id="department_reviewer_id"
                            name="department_reviewer_id"
                            x-ref="reviewerSelect"
                            x-model="selectedReviewerId"
                            class="w-full px-3.5 py-2.5 text-xs rounded-xl bg-slate-50 border border-slate-200 text-slate-800 font-medium focus:outline-none focus:ring-2 focus:ring-blue-500">
                        <option value="">-- Use Department Default / Team --</option>
                        @foreach ($initialReviewers as $rev)
                            <option value="{{ $rev->id }}" @selected($initialReviewerId === (string) $rev->id)>
                                {{ $rev->name }} ({{ $rev->email }})
                            </option>
                        @endforeach
                    </select>
                </div>
            </div>
        </div>

        {{-- Section 2: Personal, Contact & Resume Details --}}
        <div class="bg-white rounded-2xl border border-slate-200 shadow-xs p-6 space-y-4">
            <div class="border-b border-slate-100 pb-3">
                <h2 class="text-sm font-extrabold text-slate-900 uppercase tracking-wider">2. Personal, Contact &amp; Resume Details</h2>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="candidate_name" class="block text-xs font-bold text-slate-700 mb-1.5">
                        Candidate Full Name <span class="text-rose-500">*</span>
                    </label>
                    <input id="candidate_name" type="text" name="candidate_name"
                           value="{{ old('candidate_name', $candidate->candidate_name) }}" required
                           class="w-full px-3.5 py-2.5 text-xs rounded-xl bg-slate-50 border border-slate-200 text-slate-800 font-medium focus:outline-none focus:ring-2 focus:ring-blue-500">
                </div>

                <div>
                    <label for="position_applied" class="block text-xs font-bold text-slate-700 mb-1.5">
                        Position / Job Role <span class="text-rose-500">*</span>
                    </label>
                    <input id="position_applied" type="text" name="position_applied"
                           value="{{ old('position_applied', $candidate->position_applied) }}" required
                           class="w-full px-3.5 py-2.5 text-xs rounded-xl bg-slate-50 border border-slate-200 text-slate-800 font-medium focus:outline-none focus:ring-2 focus:ring-blue-500">
                </div>

                <div>
                    <label for="date_of_birth" class="block text-xs font-bold text-slate-700 mb-1.5">
                        Date of Birth
                    </label>
                    <input id="date_of_birth" type="date" name="date_of_birth"
                           value="{{ old('date_of_birth', $candidate->date_of_birth?->format('Y-m-d')) }}"
                           class="w-full px-3.5 py-2.5 text-xs rounded-xl bg-slate-50 border border-slate-200 text-slate-800 font-medium focus:outline-none focus:ring-2 focus:ring-blue-500">
                </div>

                <div>
                    <label for="gender" class="block text-xs font-bold text-slate-700 mb-1.5">
                        Gender
                    </label>
                    <select id="gender" name="gender"
                            class="w-full px-3.5 py-2.5 text-xs rounded-xl bg-slate-50 border border-slate-200 text-slate-800 font-medium focus:outline-none focus:ring-2 focus:ring-blue-500">
                        <option value="">-- Select Gender --</option>
                        @foreach (['Male', 'Female', 'Other', 'Prefer not to say'] as $genderOpt)
                            <option value="{{ $genderOpt }}" @selected(old('gender', $candidate->gender) === $genderOpt)>{{ $genderOpt }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="email" class="block text-xs font-bold text-slate-700 mb-1.5">
                        Email Address <span class="text-rose-500">*</span>
                    </label>
                    <input id="email" type="email" name="email"
                           value="{{ old('email', $candidate->email) }}" required
                           class="w-full px-3.5 py-2.5 text-xs rounded-xl bg-slate-50 border border-slate-200 text-slate-800 font-medium focus:outline-none focus:ring-2 focus:ring-blue-500">
                </div>

                <div>
                    <label for="phone" class="block text-xs font-bold text-slate-700 mb-1.5">
                        Mobile Number <span class="text-rose-500">*</span>
                    </label>
                    <input id="phone" type="text" name="phone"
                           value="{{ old('phone', $candidate->phone) }}" required
                           class="w-full px-3.5 py-2.5 text-xs rounded-xl bg-slate-50 border border-slate-200 text-slate-800 font-medium focus:outline-none focus:ring-2 focus:ring-blue-500">
                </div>

                <div class="sm:col-span-2">
                    <label for="address" class="block text-xs font-bold text-slate-700 mb-1.5">
                        Address
                    </label>
                    <textarea id="address" name="address" rows="2"
                              placeholder="Residential city / street address..."
                              class="w-full px-3.5 py-2.5 text-xs rounded-xl bg-slate-50 border border-slate-200 text-slate-800 font-medium focus:outline-none focus:ring-2 focus:ring-blue-500">{{ old('address', $candidate->address) }}</textarea>
                </div>

                <div class="sm:col-span-2">
                    <label for="resume" class="block text-xs font-bold text-slate-700 mb-1.5">
                        Replace Resume Attachment (Optional — PDF, DOC, DOCX, Max 5 MB)
                    </label>
                    @if ($candidate->resume_path)
                        <div class="mb-2 flex items-center justify-between px-3.5 py-2 rounded-xl bg-slate-50 border border-slate-200 text-xs">
                            <span class="text-slate-600 truncate">
                                Current File: <strong class="text-slate-900">{{ $candidate->resume_original_name ?: 'Uploaded Resume' }}</strong>
                            </span>
                            <a href="{{ route('recruitment.resume', $candidate) }}" target="_blank" class="font-bold text-blue-600 hover:text-blue-800 ml-3 shrink-0">
                                View Current &nearr;
                            </a>
                        </div>
                    @endif
                    <input id="resume" type="file" name="resume" accept=".pdf,.doc,.docx"
                           class="w-full px-3.5 py-2.5 text-xs rounded-xl bg-slate-50 border border-slate-200 text-slate-800 font-medium file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:bg-blue-600 file:text-white file:text-xs file:font-bold">
                </div>

                <div class="sm:col-span-2">
                    <label for="notes" class="block text-xs font-bold text-slate-700 mb-1.5">
                        HR Notes &amp; Remarks
                    </label>
                    <textarea id="notes" name="notes" rows="3"
                              placeholder="Source channel, notice period, salary expectations, or initial remarks..."
                              class="w-full px-3.5 py-2.5 text-xs rounded-xl bg-slate-50 border border-slate-200 text-slate-800 font-medium focus:outline-none focus:ring-2 focus:ring-blue-500">{{ old('notes', $candidate->notes) }}</textarea>
                </div>
            </div>
        </div>

        {{-- Section 3: Recruitment Workflow Stage & Decisions --}}
        <div class="bg-white rounded-2xl border border-slate-200 shadow-xs p-6 space-y-4">
            <div class="border-b border-slate-100 pb-3">
                <h2 class="text-sm font-extrabold text-slate-900 uppercase tracking-wider">3. Workflow Stage &amp; Screening / Final Decisions</h2>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div>
                    <label for="status" class="block text-xs font-bold text-slate-700 mb-1.5">
                        Workflow Stage / Status <span class="text-rose-500">*</span>
                    </label>
                    <select id="status" name="status" required
                            class="w-full px-3.5 py-2.5 text-xs rounded-xl bg-slate-50 border border-slate-200 text-slate-800 font-medium focus:outline-none focus:ring-2 focus:ring-blue-500">
                        @foreach ($statusOptions as $value => $label)
                            <option value="{{ $value }}" @selected(old('status', $candidate->status) === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="screening_decision" class="block text-xs font-bold text-slate-700 mb-1.5">
                        Dept Screening Decision
                    </label>
                    <select id="screening_decision" name="screening_decision"
                            class="w-full px-3.5 py-2.5 text-xs rounded-xl bg-slate-50 border border-slate-200 text-slate-800 font-medium focus:outline-none focus:ring-2 focus:ring-blue-500">
                        <option value="">-- Not Set --</option>
                        <option value="shortlisted" @selected(old('screening_decision', $candidate->screening_decision) === 'shortlisted')>Shortlisted</option>
                        <option value="rejected" @selected(old('screening_decision', $candidate->screening_decision) === 'rejected')>Rejected</option>
                    </select>
                </div>

                <div>
                    <label for="final_decision" class="block text-xs font-bold text-slate-700 mb-1.5">
                        Admin Final Decision
                    </label>
                    <select id="final_decision" name="final_decision"
                            class="w-full px-3.5 py-2.5 text-xs rounded-xl bg-slate-50 border border-slate-200 text-slate-800 font-medium focus:outline-none focus:ring-2 focus:ring-blue-500">
                        <option value="">-- Pending --</option>
                        <option value="selected" @selected(old('final_decision', $candidate->final_decision) === 'selected')>Selected</option>
                        <option value="rejected" @selected(old('final_decision', $candidate->final_decision) === 'rejected')>Rejected</option>
                    </select>
                </div>

                <div class="sm:col-span-3 grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="screening_remarks" class="block text-xs font-bold text-slate-700 mb-1.5">Screening Remarks</label>
                        <textarea id="screening_remarks" name="screening_remarks" rows="2"
                                  placeholder="Screening observations..."
                                  class="w-full px-3.5 py-2.5 text-xs rounded-xl bg-slate-50 border border-slate-200 text-slate-800 font-medium">{{ old('screening_remarks', $candidate->screening_remarks) }}</textarea>
                    </div>
                    <div>
                        <label for="final_remarks" class="block text-xs font-bold text-slate-700 mb-1.5">Final Decision Remarks</label>
                        <textarea id="final_remarks" name="final_remarks" rows="2"
                                  placeholder="Final selection or closure notes..."
                                  class="w-full px-3.5 py-2.5 text-xs rounded-xl bg-slate-50 border border-slate-200 text-slate-800 font-medium">{{ old('final_remarks', $candidate->final_remarks) }}</textarea>
                    </div>
                </div>
            </div>
        </div>

        {{-- Section 4: Department Interview Schedule & Ratings --}}
        <div class="bg-white rounded-2xl border border-slate-200 shadow-xs p-6 space-y-4">
            <div class="border-b border-slate-100 pb-3">
                <h2 class="text-sm font-extrabold text-slate-900 uppercase tracking-wider">4. Department Interview Schedule &amp; Ratings</h2>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-5 gap-3">
                <div>
                    <label for="dept_proposed_date" class="block text-[11px] font-bold text-slate-700 mb-1">Proposed Date</label>
                    <input id="dept_proposed_date" type="date" name="dept_proposed_date"
                           value="{{ old('dept_proposed_date', $deptInterview?->proposed_date?->format('Y-m-d')) }}"
                           class="w-full px-3 py-2 text-xs rounded-xl bg-slate-50 border border-slate-200">
                </div>
                <div>
                    <label for="dept_slot_1" class="block text-[11px] font-bold text-slate-700 mb-1">Slot 1</label>
                    <input id="dept_slot_1" type="text" name="dept_slot_1" value="{{ old('dept_slot_1', $deptSlots[0] ?? '') }}" placeholder="10:30 AM - 11:15 AM"
                           class="w-full px-3 py-2 text-xs rounded-xl bg-slate-50 border border-slate-200">
                </div>
                <div>
                    <label for="dept_slot_2" class="block text-[11px] font-bold text-slate-700 mb-1">Slot 2</label>
                    <input id="dept_slot_2" type="text" name="dept_slot_2" value="{{ old('dept_slot_2', $deptSlots[1] ?? '') }}" placeholder="02:30 PM - 03:15 PM"
                           class="w-full px-3 py-2 text-xs rounded-xl bg-slate-50 border border-slate-200">
                </div>
                <div>
                    <label for="dept_slot_3" class="block text-[11px] font-bold text-slate-700 mb-1">Slot 3</label>
                    <input id="dept_slot_3" type="text" name="dept_slot_3" value="{{ old('dept_slot_3', $deptSlots[2] ?? '') }}" placeholder="04:30 PM - 05:15 PM"
                           class="w-full px-3 py-2 text-xs rounded-xl bg-slate-50 border border-slate-200">
                </div>
                <div>
                    <label for="dept_selected_slot" class="block text-[11px] font-bold text-slate-700 mb-1">Conducted Slot</label>
                    <input id="dept_selected_slot" type="text" name="dept_selected_slot" value="{{ old('dept_selected_slot', $deptInterview?->selected_slot) }}"
                           class="w-full px-3 py-2 text-xs rounded-xl bg-slate-50 border border-slate-200">
                </div>
            </div>

            <div class="grid grid-cols-2 sm:grid-cols-5 gap-3">
                @foreach ([
                    'dept_technical_rating' => ['label' => 'Technical', 'val' => $deptInterview?->technical_rating],
                    'dept_communication_rating' => ['label' => 'Communication', 'val' => $deptInterview?->communication_rating],
                    'dept_problem_solving_rating' => ['label' => 'Problem Solving', 'val' => $deptInterview?->problem_solving_rating],
                    'dept_culture_fit_rating' => ['label' => 'Culture Fit', 'val' => $deptInterview?->culture_fit_rating],
                    'dept_overall_rating' => ['label' => 'Overall', 'val' => $deptInterview?->overall_rating],
                ] as $field => $meta)
                    <div>
                        <label for="{{ $field }}" class="block text-[11px] font-bold text-slate-700 mb-1">{{ $meta['label'] }} (1-5)</label>
                        <select id="{{ $field }}" name="{{ $field }}" class="w-full px-3 py-2 text-xs rounded-xl bg-slate-50 border border-slate-200">
                            <option value="">--</option>
                            @for ($s = 5; $s >= 1; $s--)
                                <option value="{{ $s }}" @selected((string) old($field, $meta['val']) === (string) $s)>{{ $s }} / 5</option>
                            @endfor
                        </select>
                    </div>
                @endforeach
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                <div>
                    <label for="dept_strengths" class="block text-[11px] font-bold text-slate-700 mb-1">Strengths</label>
                    <textarea id="dept_strengths" name="dept_strengths" rows="2" class="w-full px-3 py-2 text-xs rounded-xl bg-slate-50 border border-slate-200">{{ old('dept_strengths', $deptInterview?->strengths) }}</textarea>
                </div>
                <div>
                    <label for="dept_concerns" class="block text-[11px] font-bold text-slate-700 mb-1">Concerns</label>
                    <textarea id="dept_concerns" name="dept_concerns" rows="2" class="w-full px-3 py-2 text-xs rounded-xl bg-slate-50 border border-slate-200">{{ old('dept_concerns', $deptInterview?->concerns) }}</textarea>
                </div>
                <div>
                    <label for="dept_feedback_summary" class="block text-[11px] font-bold text-slate-700 mb-1">Feedback Summary</label>
                    <textarea id="dept_feedback_summary" name="dept_feedback_summary" rows="2" class="w-full px-3 py-2 text-xs rounded-xl bg-slate-50 border border-slate-200">{{ old('dept_feedback_summary', $deptInterview?->feedback_summary) }}</textarea>
                </div>
            </div>
        </div>

        {{-- Section 5: Admin Interview Schedule & Ratings --}}
        <div class="bg-white rounded-2xl border border-slate-200 shadow-xs p-6 space-y-4">
            <div class="border-b border-slate-100 pb-3">
                <h2 class="text-sm font-extrabold text-slate-900 uppercase tracking-wider">5. Admin Interview Schedule &amp; Ratings</h2>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-5 gap-3">
                <div>
                    <label for="admin_proposed_date" class="block text-[11px] font-bold text-slate-700 mb-1">Proposed Date</label>
                    <input id="admin_proposed_date" type="date" name="admin_proposed_date"
                           value="{{ old('admin_proposed_date', $adminInterview?->proposed_date?->format('Y-m-d')) }}"
                           class="w-full px-3 py-2 text-xs rounded-xl bg-slate-50 border border-slate-200">
                </div>
                <div>
                    <label for="admin_slot_1" class="block text-[11px] font-bold text-slate-700 mb-1">Slot 1</label>
                    <input id="admin_slot_1" type="text" name="admin_slot_1" value="{{ old('admin_slot_1', $adminSlots[0] ?? '') }}" placeholder="11:00 AM - 11:45 AM"
                           class="w-full px-3 py-2 text-xs rounded-xl bg-slate-50 border border-slate-200">
                </div>
                <div>
                    <label for="admin_slot_2" class="block text-[11px] font-bold text-slate-700 mb-1">Slot 2</label>
                    <input id="admin_slot_2" type="text" name="admin_slot_2" value="{{ old('admin_slot_2', $adminSlots[1] ?? '') }}" placeholder="03:00 PM - 03:45 PM"
                           class="w-full px-3 py-2 text-xs rounded-xl bg-slate-50 border border-slate-200">
                </div>
                <div>
                    <label for="admin_slot_3" class="block text-[11px] font-bold text-slate-700 mb-1">Slot 3</label>
                    <input id="admin_slot_3" type="text" name="admin_slot_3" value="{{ old('admin_slot_3', $adminSlots[2] ?? '') }}" placeholder="05:00 PM - 05:45 PM"
                           class="w-full px-3 py-2 text-xs rounded-xl bg-slate-50 border border-slate-200">
                </div>
                <div>
                    <label for="admin_selected_slot" class="block text-[11px] font-bold text-slate-700 mb-1">Conducted Slot</label>
                    <input id="admin_selected_slot" type="text" name="admin_selected_slot" value="{{ old('admin_selected_slot', $adminInterview?->selected_slot) }}"
                           class="w-full px-3 py-2 text-xs rounded-xl bg-slate-50 border border-slate-200">
                </div>
            </div>

            <div class="grid grid-cols-2 sm:grid-cols-5 gap-3">
                @foreach ([
                    'admin_technical_rating' => ['label' => 'Technical', 'val' => $adminInterview?->technical_rating],
                    'admin_communication_rating' => ['label' => 'Communication', 'val' => $adminInterview?->communication_rating],
                    'admin_problem_solving_rating' => ['label' => 'Problem Solving', 'val' => $adminInterview?->problem_solving_rating],
                    'admin_culture_fit_rating' => ['label' => 'Culture Fit', 'val' => $adminInterview?->culture_fit_rating],
                    'admin_overall_rating' => ['label' => 'Overall', 'val' => $adminInterview?->overall_rating],
                ] as $field => $meta)
                    <div>
                        <label for="{{ $field }}" class="block text-[11px] font-bold text-slate-700 mb-1">{{ $meta['label'] }} (1-5)</label>
                        <select id="{{ $field }}" name="{{ $field }}" class="w-full px-3 py-2 text-xs rounded-xl bg-slate-50 border border-slate-200">
                            <option value="">--</option>
                            @for ($s = 5; $s >= 1; $s--)
                                <option value="{{ $s }}" @selected((string) old($field, $meta['val']) === (string) $s)>{{ $s }} / 5</option>
                            @endfor
                        </select>
                    </div>
                @endforeach
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                <div>
                    <label for="admin_strengths" class="block text-[11px] font-bold text-slate-700 mb-1">Strengths</label>
                    <textarea id="admin_strengths" name="admin_strengths" rows="2" class="w-full px-3 py-2 text-xs rounded-xl bg-slate-50 border border-slate-200">{{ old('admin_strengths', $adminInterview?->strengths) }}</textarea>
                </div>
                <div>
                    <label for="admin_concerns" class="block text-[11px] font-bold text-slate-700 mb-1">Concerns</label>
                    <textarea id="admin_concerns" name="admin_concerns" rows="2" class="w-full px-3 py-2 text-xs rounded-xl bg-slate-50 border border-slate-200">{{ old('admin_concerns', $adminInterview?->concerns) }}</textarea>
                </div>
                <div>
                    <label for="admin_feedback_summary" class="block text-[11px] font-bold text-slate-700 mb-1">Feedback Summary</label>
                    <textarea id="admin_feedback_summary" name="admin_feedback_summary" rows="2" class="w-full px-3 py-2 text-xs rounded-xl bg-slate-50 border border-slate-200">{{ old('admin_feedback_summary', $adminInterview?->feedback_summary) }}</textarea>
                </div>
            </div>
        </div>

        <div class="flex items-center justify-end gap-3 pb-4">
            <a href="{{ route('recruitment.show', $candidate) }}"
               class="px-5 py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold">
                Cancel
            </a>
            <button type="submit"
                    :disabled="submitting"
                    class="px-6 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 disabled:opacity-60 text-white text-xs font-bold shadow-sm cursor-pointer">
                <span x-text="submitting ? 'Saving Changes...' : 'Save Candidate Changes'"></span>
            </button>
        </div>
    </form>
</div>

<script>
function recruitmentEditForm() {
    const allDepartments = @json($departmentOptions);
    const allReviewers = @json($reviewerOptions);

    return {
        selectedCompanyId: @json($initialCompanyId),
        selectedDepartmentId: @json($initialDepartmentId),
        selectedReviewerId: @json($initialReviewerId),
        submitting: false,

        onCompanyChange() {
            const matchingDepts = allDepartments.filter(
                d => !this.selectedCompanyId || String(d.company_id) === String(this.selectedCompanyId)
            );
            const matchingRevs = allReviewers.filter(
                u => !this.selectedCompanyId || String(u.company_id) === String(this.selectedCompanyId) || String(u.id) === String(this.selectedReviewerId)
            );

            const deptSelect = this.$refs.departmentSelect;
            if (deptSelect) {
                const prevDept = String(this.selectedDepartmentId);
                deptSelect.innerHTML = '<option value="">-- Select Concerned Department --</option>';
                matchingDepts.forEach(d => {
                    const opt = document.createElement('option');
                    opt.value = String(d.id);
                    opt.textContent = d.name + (d.code ? ' (' + d.code + ')' : '');
                    deptSelect.appendChild(opt);
                });
                const keepsDept = matchingDepts.some(d => String(d.id) === prevDept);
                this.selectedDepartmentId = keepsDept ? prevDept : '';
                deptSelect.value = this.selectedDepartmentId;
            }

            const revSelect = this.$refs.reviewerSelect;
            if (revSelect) {
                const prevRev = String(this.selectedReviewerId);
                revSelect.innerHTML = '<option value="">-- Use Department Default / Team --</option>';
                matchingRevs.forEach(u => {
                    const opt = document.createElement('option');
                    opt.value = String(u.id);
                    opt.textContent = u.name + ' (' + u.email + ')';
                    revSelect.appendChild(opt);
                });
                const keepsRev = matchingRevs.some(u => String(u.id) === prevRev);
                this.selectedReviewerId = keepsRev ? prevRev : '';
                revSelect.value = this.selectedReviewerId;
            }
        },

        onDepartmentChange() {
            const dept = allDepartments.find(d => String(d.id) === String(this.selectedDepartmentId));
            if (dept && dept.rep_id) {
                this.selectedReviewerId = String(dept.rep_id);
                if (this.$refs.reviewerSelect) {
                    this.$refs.reviewerSelect.value = this.selectedReviewerId;
                }
            }
        }
    };
}
</script>
@endsection
