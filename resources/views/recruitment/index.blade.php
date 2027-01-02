@extends('layouts.app')

@section('content')
<div class="max-w-7xl mx-auto space-y-6">

    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 pb-2 border-b border-slate-200">
        <div>
            <div class="flex items-center gap-2.5 flex-wrap">
                <h1 class="text-2xl font-black text-slate-900 tracking-tight">Pre-Onboarding Recruitment</h1>
                <span class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-blue-50 text-blue-700 border border-blue-200">
                    {{ $showArchived ? 'Archived Records' : ($isFullAccess ? 'Organization Pipeline' : 'Department Queue') }}
                </span>
            </div>
            <p class="text-xs text-slate-500 mt-1">
                Manage resume uploads, department screening &amp; interviews, Admin round evaluation, and selection before onboarding.
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2 self-start sm:self-auto">
            @if ($canViewArchived ?? false)
                @if ($showArchived)
                    <a href="{{ route('recruitment.index') }}"
                       class="inline-flex items-center gap-1.5 px-3.5 py-2.5 rounded-xl bg-white hover:bg-slate-50 text-slate-700 border border-slate-200 font-bold text-xs shadow-2xs transition-colors">
                        &larr; Active Pipeline
                    </a>
                @elseif (($archivedCount ?? 0) > 0)
                    <a href="{{ route('recruitment.index', ['archived' => 1]) }}"
                       class="inline-flex items-center gap-1.5 px-3.5 py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-xs transition-colors">
                        <span>Archived ({{ $archivedCount }})</span>
                    </a>
                @endif
            @endif

            @can('upload', \App\Models\RecruitmentCandidate::class)
                <a href="{{ route('recruitment.create') }}"
                   class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-bold text-xs shadow-sm transition-colors">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/>
                    </svg>
                    <span>Upload Candidate Resume</span>
                </a>
            @endcan
        </div>
    </div>

    @if (session('success'))
        <div class="rounded-2xl bg-emerald-50 border border-emerald-200 px-4 py-3 text-xs font-bold text-emerald-800">
            {{ session('success') }}
        </div>
    @endif

    @if (session('error'))
        <div class="rounded-2xl bg-rose-50 border border-rose-200 px-4 py-3 text-xs font-bold text-rose-800">
            {{ session('error') }}
        </div>
    @endif

    <!-- Summary Metric Cards -->
    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3.5">
        <div class="bg-white rounded-2xl p-4 border border-slate-200 shadow-2xs">
            <span class="text-[11px] font-bold uppercase tracking-wider text-slate-400 block">Total Resumes</span>
            <span class="text-2xl font-black text-slate-900 mt-1 block">{{ $metrics['total'] }}</span>
        </div>
        <div class="bg-white rounded-2xl p-4 border border-amber-100 shadow-2xs">
            <span class="text-[11px] font-bold uppercase tracking-wider text-amber-600 block">Pending Screening</span>
            <span class="text-2xl font-black text-amber-700 mt-1 block">{{ $metrics['pending_screening'] }}</span>
        </div>
        <div class="bg-white rounded-2xl p-4 border border-blue-100 shadow-2xs">
            <span class="text-[11px] font-bold uppercase tracking-wider text-blue-600 block">Dept Interview</span>
            <span class="text-2xl font-black text-blue-700 mt-1 block">{{ $metrics['dept_interview'] }}</span>
        </div>
        <div class="bg-white rounded-2xl p-4 border border-indigo-100 shadow-2xs">
            <span class="text-[11px] font-bold uppercase tracking-wider text-indigo-600 block">Admin Round</span>
            <span class="text-2xl font-black text-indigo-700 mt-1 block">{{ $metrics['admin_round'] }}</span>
        </div>
        <div class="bg-white rounded-2xl p-4 border border-emerald-100 shadow-2xs">
            <span class="text-[11px] font-bold uppercase tracking-wider text-emerald-600 block">Selected</span>
            <span class="text-2xl font-black text-emerald-700 mt-1 block">{{ $metrics['selected'] }}</span>
        </div>
        <div class="bg-white rounded-2xl p-4 border border-rose-100 shadow-2xs">
            <span class="text-[11px] font-bold uppercase tracking-wider text-rose-600 block">Closed / Rejected</span>
            <span class="text-2xl font-black text-rose-700 mt-1 block">{{ $metrics['rejected'] }}</span>
        </div>
    </div>

    <!-- Filters Bar -->
    <form method="GET" action="{{ route('recruitment.index') }}" class="bg-white rounded-2xl border border-slate-200 p-4 shadow-2xs">
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3">
            <div class="lg:col-span-2">
                <label class="block text-[11px] font-bold text-slate-500 mb-1">Search Candidate / Position</label>
                <input type="text"
                       name="search"
                       value="{{ $filters['search'] }}"
                       placeholder="Search name, code (REC-0001), email, or role..."
                       class="w-full px-3 py-2 rounded-xl bg-slate-50 border border-slate-200 text-xs font-medium text-slate-800 focus:outline-none focus:ring-2 focus:ring-blue-500">
            </div>

            <div>
                <label class="block text-[11px] font-bold text-slate-500 mb-1">Workflow Stage</label>
                <select name="status" class="w-full px-3 py-2 rounded-xl bg-slate-50 border border-slate-200 text-xs font-medium text-slate-800">
                    <option value="all">All Stages</option>
                    <option value="uploaded_pending_screening" @selected($filters['status'] === 'uploaded_pending_screening')>Pending Dept Screening</option>
                    <option value="shortlisted_dept_interview" @selected($filters['status'] === 'shortlisted_dept_interview')>Shortlisted for Dept Interview</option>
                    <option value="forwarded_to_admin" @selected($filters['status'] === 'forwarded_to_admin')>Forwarded to Admin Round</option>
                    <option value="admin_interview_scheduled" @selected($filters['status'] === 'admin_interview_scheduled')>Admin Interview Scheduled</option>
                    <option value="selected" @selected($filters['status'] === 'selected')>Selected (Ready for Onboarding)</option>
                    <option value="rejected_screening" @selected($filters['status'] === 'rejected_screening')>Rejected (Screening)</option>
                    <option value="rejected_dept_interview" @selected($filters['status'] === 'rejected_dept_interview')>Rejected (Dept Interview)</option>
                    <option value="rejected_final" @selected($filters['status'] === 'rejected_final')>Rejected (Final Round)</option>
                </select>
            </div>

            <div>
                <label class="block text-[11px] font-bold text-slate-500 mb-1">Department</label>
                <select name="department_id" class="w-full px-3 py-2 rounded-xl bg-slate-50 border border-slate-200 text-xs font-medium text-slate-800">
                    <option value="">All Departments</option>
                    @foreach ($departments as $dept)
                        <option value="{{ $dept->id }}" @selected((int) $filters['department_id'] === (int) $dept->id)>
                            {{ $dept->name }}
                        </option>
                    @endforeach
                </select>
            </div>

            @if ($companies->count() > 1)
                <div>
                    <label class="block text-[11px] font-bold text-slate-500 mb-1">Company</label>
                    <select name="company_id" class="w-full px-3 py-2 rounded-xl bg-slate-50 border border-slate-200 text-xs font-medium text-slate-800">
                        <option value="">All Companies</option>
                        @foreach ($companies as $comp)
                            <option value="{{ $comp->id }}" @selected((int) $filters['company_id'] === (int) $comp->id)>
                                {{ $comp->name }}
                            </option>
                        @endforeach
                    </select>
                </div>
            @endif
        </div>

        <div class="flex items-center justify-end gap-2 mt-3">
            <a href="{{ route('recruitment.index') }}"
               class="px-3.5 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold transition-colors">
                Reset
            </a>
            <button type="submit"
                    class="px-4 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold transition-colors cursor-pointer">
                Apply Filters
            </button>
        </div>
    </form>

    <!-- Candidates Table -->
    <div class="bg-white rounded-2xl border border-slate-200 shadow-xs overflow-hidden">
        @if ($candidates->isEmpty())
            <div class="p-10 text-center space-y-2">
                <p class="text-sm font-bold text-slate-700">No recruitment candidates found.</p>
                <p class="text-xs text-slate-500">Upload a candidate resume or adjust your active filters.</p>
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse text-xs">
                    <thead>
                        <tr class="bg-slate-50 border-b border-slate-200 text-[11px] font-bold uppercase tracking-wider text-slate-500">
                            <th class="py-3 px-4">Candidate</th>
                            <th class="py-3 px-4">Position &amp; Department</th>
                            <th class="py-3 px-4">Dept Representative</th>
                            <th class="py-3 px-4">Stage / Status</th>
                            <th class="py-3 px-4">Interview Ratings</th>
                            <th class="py-3 px-4 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($candidates as $cand)
                            @php
                                $deptInt = $cand->departmentInterview();
                                $adminInt = $cand->adminInterview();
                            @endphp
                            <tr class="hover:bg-slate-50/70 transition-colors">
                                <td class="py-3 px-4">
                                    <div class="font-bold text-slate-900">{{ $cand->candidate_name }}</div>
                                    <div class="text-[11px] text-slate-500">
                                        <span class="font-mono font-bold text-blue-600">{{ $cand->candidate_code }}</span>
                                        • {{ $cand->email }}
                                    </div>
                                </td>

                                <td class="py-3 px-4">
                                    <div class="font-bold text-slate-800">{{ $cand->position_applied }}</div>
                                    <div class="text-[11px] text-slate-500">
                                        {{ $cand->department?->name ?? '—' }}
                                        @if ($cand->company?->name)
                                            • {{ $cand->company->name }}
                                        @endif
                                    </div>
                                </td>

                                <td class="py-3 px-4">
                                    <div class="font-semibold text-slate-700">
                                        {{ $cand->departmentReviewer?->name ?? $cand->department?->recruitmentRepresentative?->name ?? 'Department Team' }}
                                    </div>
                                    <div class="text-[10px] text-slate-400">
                                        Uploaded {{ $cand->created_at?->format('d M Y') }}
                                    </div>
                                </td>

                                <td class="py-3 px-4 whitespace-nowrap">
                                    <span class="inline-flex items-center px-2.5 py-1 rounded-full text-[11px] font-bold border {{ $cand->status_badge_classes }}">
                                        {{ $cand->status_label }}
                                    </span>
                                    @if ($cand->onboarding_candidate_id)
                                        <span class="block text-[10px] text-emerald-700 font-bold mt-1">
                                            ✓ Onboarding Initiated
                                        </span>
                                    @endif
                                </td>

                                <td class="py-3 px-4 whitespace-nowrap">
                                    <div class="space-y-0.5 text-[11px]">
                                        <div>
                                            <span class="text-slate-400">Dept:</span>
                                            <span class="font-bold text-slate-800">
                                                {{ $deptInt?->overall_rating ? $deptInt->overall_rating . '/5' : '—' }}
                                            </span>
                                        </div>
                                        <div>
                                            <span class="text-slate-400">Admin:</span>
                                            <span class="font-bold text-slate-800">
                                                {{ $adminInt?->overall_rating ? $adminInt->overall_rating . '/5' : '—' }}
                                            </span>
                                        </div>
                                    </div>
                                </td>

                                <td class="py-3 px-4 text-right whitespace-nowrap">
                                    <div class="inline-flex items-center justify-end gap-1.5">
                                        @if ($showArchived)
                                            @can('restore', $cand)
                                                <form method="POST" action="{{ route('recruitment.restore', $cand->id) }}" class="inline"
                                                      onsubmit="return confirm('Restore candidate {{ addslashes($cand->candidate_name) }} ({{ $cand->candidate_code }}) to the active pipeline?');">
                                                    @csrf
                                                    <button type="submit"
                                                            class="inline-flex items-center px-3 py-1.5 rounded-lg bg-emerald-50 hover:bg-emerald-600 text-emerald-700 hover:text-white border border-emerald-200 font-bold text-[11px] transition-colors cursor-pointer">
                                                        Restore
                                                    </button>
                                                </form>
                                            @endcan
                                        @else
                                            <a href="{{ route('recruitment.resume', $cand) }}"
                                               target="_blank"
                                               class="inline-flex items-center px-2.5 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-[11px] transition-colors">
                                                Resume
                                            </a>
                                            <a href="{{ route('recruitment.show', $cand) }}"
                                               class="inline-flex items-center px-3 py-1.5 rounded-lg bg-blue-600 hover:bg-blue-700 text-white font-bold text-[11px] transition-colors">
                                                Open Workflow
                                            </a>

                                            @can('update', $cand)
                                                <a href="{{ route('recruitment.edit', $cand) }}"
                                                   title="Edit Candidate"
                                                   aria-label="Edit {{ $cand->candidate_name }}"
                                                   class="p-1.5 rounded-lg text-slate-600 hover:text-blue-600 hover:bg-slate-100 transition-colors">
                                                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                        <path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                                                    </svg>
                                                </a>
                                            @endcan

                                            @can('delete', $cand)
                                                <form method="POST"
                                                      action="{{ route('recruitment.destroy', $cand) }}"
                                                      class="inline"
                                                      x-data="{ deleting: false }"
                                                      @submit="if (!confirm('Are you sure you want to delete candidate {{ addslashes($cand->candidate_name) }} ({{ $cand->candidate_code }})? Interview history and audit records will remain archived.')) { $event.preventDefault(); return false; } deleting = true;">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit"
                                                            :disabled="deleting"
                                                            title="Delete Candidate"
                                                            aria-label="Delete {{ $cand->candidate_name }}"
                                                            class="p-1.5 rounded-lg text-rose-500 hover:text-white hover:bg-rose-600 border border-rose-200 bg-rose-50 transition-colors cursor-pointer disabled:opacity-50">
                                                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                            <path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                                                        </svg>
                                                    </button>
                                                </form>
                                            @endcan
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @if ($candidates->hasPages())
                <div class="px-4 py-3 border-t border-slate-100 bg-slate-50/50">
                    {{ $candidates->links() }}
                </div>
            @endif
        @endif
    </div>
</div>
@endsection
