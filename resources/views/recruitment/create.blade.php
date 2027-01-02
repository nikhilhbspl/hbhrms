@extends('layouts.app')

@section('content')
<div class="max-w-4xl mx-auto space-y-6" x-data="recruitmentUploadForm()">

    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 pb-2 border-b border-slate-200">
        <div>
            <div class="flex items-center gap-2">
                <h1 class="text-2xl font-black text-slate-900 tracking-tight">Upload Candidate Resume</h1>
                <span class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-blue-50 text-blue-700 border border-blue-200">
                    Step 1: HR Upload
                </span>
            </div>
            <p class="text-xs text-slate-500 mt-1">
                Uploading a resume automatically notifies Admin and the concerned Department Representative to initiate screening.
            </p>
        </div>

        <a href="{{ route('recruitment.index') }}"
           class="px-3.5 py-2 rounded-xl bg-white hover:bg-slate-50 text-slate-700 font-bold text-xs border border-slate-200 shadow-2xs self-start sm:self-auto">
            ← Back to Pipeline
        </a>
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

    <div class="bg-white rounded-3xl border border-slate-200 shadow-xs p-6 sm:p-8">
        <form method="POST"
              action="{{ route('recruitment.store') }}"
              enctype="multipart/form-data"
              @submit="submitting = true"
              class="space-y-6">
            @csrf

            <!-- Organization & Department Assignment -->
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
                                <option value="{{ $comp->id }}" @selected((int) old('company_id', $defaultCompanyId) === (int) $comp->id)>
                                    {{ $comp->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                @else
                    <input type="hidden" name="company_id" value="{{ $defaultCompanyId }}">
                @endif

                <div>
                    <label for="department_id" class="block text-xs font-bold text-slate-700 mb-1.5">
                        Concerned Department <span class="text-rose-500">*</span>
                    </label>
                    <select id="department_id"
                            name="department_id"
                            x-model="selectedDepartmentId"
                            @change="onDepartmentChange()"
                            required
                            class="w-full px-3.5 py-2.5 text-xs rounded-xl bg-slate-50 border border-slate-200 text-slate-800 font-medium focus:outline-none focus:ring-2 focus:ring-blue-500">
                        <option value="">-- Select Concerned Department --</option>
                        <template x-for="dept in filteredDepartments" :key="dept.id">
                            <option :value="String(dept.id)" x-text="dept.name + (dept.code ? ' (' + dept.code + ')' : '')"></option>
                        </template>
                    </select>
                </div>

                <div class="{{ $companies->count() > 1 ? 'sm:col-span-2' : '' }}">
                    <label for="department_reviewer_id" class="block text-xs font-bold text-slate-700 mb-1.5">
                        Department Recruitment Representative <span class="text-slate-400 font-normal">(Receives email &amp; screening access)</span>
                    </label>
                    <select id="department_reviewer_id"
                            name="department_reviewer_id"
                            x-model="selectedReviewerId"
                            class="w-full px-3.5 py-2.5 text-xs rounded-xl bg-slate-50 border border-slate-200 text-slate-800 font-medium focus:outline-none focus:ring-2 focus:ring-blue-500">
                        <option value="">-- Use Department Default / Team --</option>
                        <template x-for="rev in filteredReviewers" :key="rev.id">
                            <option :value="String(rev.id)" x-text="rev.name + ' (' + rev.email + ')'"></option>
                        </template>
                    </select>
                    <p class="text-[11px] text-slate-400 mt-1">
                        Auto-selected from Department Master if configured; Admin is also notified by default.
                    </p>
                </div>
            </div>

            <!-- Candidate Details -->
            <div class="pt-5 border-t border-slate-100 grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="candidate_name" class="block text-xs font-bold text-slate-700 mb-1.5">
                        Candidate Full Name <span class="text-rose-500">*</span>
                    </label>
                    <input id="candidate_name"
                           type="text"
                           name="candidate_name"
                           value="{{ old('candidate_name') }}"
                           required
                           placeholder="e.g. Rohan Kulkarni"
                           class="w-full px-3.5 py-2.5 text-xs rounded-xl bg-slate-50 border border-slate-200 text-slate-800 font-medium focus:outline-none focus:ring-2 focus:ring-blue-500">
                </div>

                <div>
                    <label for="position_applied" class="block text-xs font-bold text-slate-700 mb-1.5">
                        Position / Role Applied <span class="text-rose-500">*</span>
                    </label>
                    <input id="position_applied"
                           type="text"
                           name="position_applied"
                           value="{{ old('position_applied') }}"
                           required
                           placeholder="e.g. Senior Backend Engineer"
                           class="w-full px-3.5 py-2.5 text-xs rounded-xl bg-slate-50 border border-slate-200 text-slate-800 font-medium focus:outline-none focus:ring-2 focus:ring-blue-500">
                </div>

                <div>
                    <label for="email" class="block text-xs font-bold text-slate-700 mb-1.5">
                        Candidate Email <span class="text-rose-500">*</span>
                    </label>
                    <input id="email"
                           type="email"
                           name="email"
                           value="{{ old('email') }}"
                           required
                           placeholder="e.g. rohan.kulkarni@example.com"
                           class="w-full px-3.5 py-2.5 text-xs rounded-xl bg-slate-50 border border-slate-200 text-slate-800 font-medium focus:outline-none focus:ring-2 focus:ring-blue-500">
                </div>

                <div>
                    <label for="phone" class="block text-xs font-bold text-slate-700 mb-1.5">
                        Mobile Number <span class="text-rose-500">*</span>
                    </label>
                    <input id="phone"
                           type="text"
                           name="phone"
                           value="{{ old('phone') }}"
                           required
                           placeholder="e.g. +91 98765 43210"
                           class="w-full px-3.5 py-2.5 text-xs rounded-xl bg-slate-50 border border-slate-200 text-slate-800 font-medium focus:outline-none focus:ring-2 focus:ring-blue-500">
                </div>

                <div>
                    <label for="date_of_birth" class="block text-xs font-bold text-slate-700 mb-1.5">
                        Date of Birth <span class="text-slate-400 font-normal">(Optional)</span>
                    </label>
                    <input id="date_of_birth"
                           type="date"
                           name="date_of_birth"
                           value="{{ old('date_of_birth') }}"
                           class="w-full px-3.5 py-2.5 text-xs rounded-xl bg-slate-50 border border-slate-200 text-slate-800 font-medium focus:outline-none focus:ring-2 focus:ring-blue-500">
                </div>

                <div>
                    <label for="gender" class="block text-xs font-bold text-slate-700 mb-1.5">
                        Gender <span class="text-slate-400 font-normal">(Optional)</span>
                    </label>
                    <select id="gender"
                            name="gender"
                            class="w-full px-3.5 py-2.5 text-xs rounded-xl bg-slate-50 border border-slate-200 text-slate-800 font-medium focus:outline-none focus:ring-2 focus:ring-blue-500">
                        <option value="">-- Select Gender --</option>
                        @foreach (['Male', 'Female', 'Other', 'Prefer not to say'] as $genderOpt)
                            <option value="{{ $genderOpt }}" @selected(old('gender') === $genderOpt)>{{ $genderOpt }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="sm:col-span-2">
                    <label for="address" class="block text-xs font-bold text-slate-700 mb-1.5">
                        Address <span class="text-slate-400 font-normal">(Optional)</span>
                    </label>
                    <input id="address"
                           type="text"
                           name="address"
                           value="{{ old('address') }}"
                           placeholder="City, State / Residential Address"
                           class="w-full px-3.5 py-2.5 text-xs rounded-xl bg-slate-50 border border-slate-200 text-slate-800 font-medium focus:outline-none focus:ring-2 focus:ring-blue-500">
                </div>

                <div class="sm:col-span-2">
                    <label for="resume" class="block text-xs font-bold text-slate-700 mb-1.5">
                        Upload Resume (PDF, DOC, DOCX — Max 5 MB) <span class="text-rose-500">*</span>
                    </label>
                    <input id="resume"
                           type="file"
                           name="resume"
                           accept=".pdf,.doc,.docx"
                           required
                           class="w-full px-3.5 py-2.5 text-xs rounded-xl bg-slate-50 border border-slate-200 text-slate-800 font-medium file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:bg-blue-600 file:text-white file:text-xs file:font-bold">
                </div>

                <div class="sm:col-span-2">
                    <label for="notes" class="block text-xs font-bold text-slate-700 mb-1.5">
                        HR Screening Notes <span class="text-slate-400 font-normal">(Optional)</span>
                    </label>
                    <textarea id="notes"
                              name="notes"
                              rows="3"
                              placeholder="Source channel, notice period, salary expectations, or initial remarks..."
                              class="w-full px-3.5 py-2.5 text-xs rounded-xl bg-slate-50 border border-slate-200 text-slate-800 font-medium focus:outline-none focus:ring-2 focus:ring-blue-500">{{ old('notes') }}</textarea>
                </div>
            </div>

            <div class="pt-5 border-t border-slate-100 flex items-center justify-end gap-3">
                <a href="{{ route('recruitment.index') }}"
                   class="px-5 py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold">
                    Cancel
                </a>
                <button type="submit"
                        :disabled="submitting"
                        class="px-6 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 disabled:opacity-60 text-white text-xs font-bold shadow-sm cursor-pointer">
                    <span x-text="submitting ? 'Uploading & Sending Alerts...' : 'Upload Resume & Notify Team'"></span>
                </button>
            </div>
        </form>
    </div>
</div>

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

    $initialCompanyId = (string) old('company_id', $defaultCompanyId);
    $initialDepartmentId = (string) old('department_id', '');
    $initialReviewerId = (string) old('department_reviewer_id', '');
@endphp

<script>
function recruitmentUploadForm() {
    const allDepartments = @json($departmentOptions);

    const allReviewers = @json($reviewerOptions);

    return {
        selectedCompanyId: @json($initialCompanyId),
        selectedDepartmentId: @json($initialDepartmentId),
        selectedReviewerId: @json($initialReviewerId),
        submitting: false,

        get filteredDepartments() {
            return allDepartments.filter(d => !this.selectedCompanyId || String(d.company_id) === String(this.selectedCompanyId));
        },

        get filteredReviewers() {
            return allReviewers.filter(u => !this.selectedCompanyId || String(u.company_id) === String(this.selectedCompanyId));
        },

        onCompanyChange() {
            const exists = this.filteredDepartments.some(d => String(d.id) === String(this.selectedDepartmentId));
            if (!exists) {
                this.selectedDepartmentId = '';
                this.selectedReviewerId = '';
            }
        },

        onDepartmentChange() {
            const dept = allDepartments.find(d => String(d.id) === String(this.selectedDepartmentId));
            if (dept && dept.rep_id) {
                this.selectedReviewerId = String(dept.rep_id);
            }
        }
    };
}
</script>
@endsection
