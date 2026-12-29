@extends('layouts.app')

@section('content')
<div class="max-w-6xl mx-auto space-y-6" x-data="{ 
    showAadhaar: false,
    showPan: false,
    approveModal: false,
    rejectModal: false,
    reopenModal: false,
    statusModal: false,
    previewModal: false,
    previewSrc: '',
    previewTitle: '',
    copied: false,
    experienceLetterModal: false,
    expLastWorkingDate: '{{ now()->format('Y-m-d') }}',
    expJoiningDate: '{{ ($candidate->actual_joining_date ?? $candidate->tentative_joining_date ?? $candidate->created_at)?->format('Y-m-d') ?? now()->format('Y-m-d') }}',
    expSignatoryName: '{{ addslashes(Auth::user()?->name ?? 'Jaya Jaiswal') }}',
    expSignatoryDesignation: 'HR Manager',
    expRefNumber: '{{ (str_contains(strtolower($candidate->company?->name ?? ''), 'saparito') ? 'SHS/EXP' : (str_contains(strtolower($candidate->company?->name ?? ''), 'aripl') ? 'ARIPL/EXP' : 'HBTS/EXP')) . '/' . now()->format('Y') . '/' . str_pad((string)$candidate->id, 4, '0', STR_PAD_LEFT) }}',
    expIncludeSeal: true,
    expDurationText: '',
    expSignatureBase64: '{{ $existingSignatureBase64 ? addslashes($existingSignatureBase64) : '' }}',
    expSignaturePreview: '{{ $existingSignatureBase64 ? addslashes($existingSignatureBase64) : '' }}',
    expSigStatus: '{{ $existingSignatureBase64 ? 'Saved Signatory Signature loaded' : '' }}',
    expSigUploading: false,
    expClearSignature: false,
    copyLink(url) {
        navigator.clipboard.writeText(url);
        this.copied = true;
        setTimeout(() => this.copied = false, 2500);
    },
    openExpModal() {
        this.experienceLetterModal = true;
        this.updateDuration();
    },
    handleSignatureFile(event) {
        const file = event.target.files[0];
        if (!file) return;

        this.expClearSignature = false;
        this.expSigUploading = true;
        this.expSigStatus = 'Uploading signature...';

        const reader = new FileReader();
        reader.onload = (e) => {
            this.expSignatureBase64 = e.target.result;
            this.expSignaturePreview = e.target.result;
        };
        reader.readAsDataURL(file);

        const formData = new FormData();
        formData.append('_token', '{{ csrf_token() }}');
        formData.append('signature_file', file);

        fetch('{{ route('onboarding.experience_letter.signature.upload', $candidate) }}', {
            method: 'POST',
            body: formData,
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json'
            }
        })
        .then(res => res.json())
        .then(data => {
            this.expSigUploading = false;
            if (data.success) {
                this.expSigStatus = 'Signature saved on server';
                if (data.signature_base64) {
                    this.expSignatureBase64 = data.signature_base64;
                    this.expSignaturePreview = data.signature_base64;
                }
            } else {
                this.expSigStatus = 'Attached locally';
            }
        })
        .catch(() => {
            this.expSigUploading = false;
            this.expSigStatus = 'Attached locally';
        });
    },
    removeSignature() {
        this.expSignatureBase64 = '';
        this.expSignaturePreview = '';
        this.expSigStatus = '';
        this.expClearSignature = true;
        const fileInput = document.getElementById('signature_file_input');
        if (fileInput) fileInput.value = '';

        const formData = new FormData();
        formData.append('_token', '{{ csrf_token() }}');

        fetch('{{ route('onboarding.experience_letter.signature.remove', $candidate) }}', {
            method: 'POST',
            body: formData,
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json'
            }
        }).catch(() => {});
    },
    updateDuration() {
        if (!this.expJoiningDate || !this.expLastWorkingDate) {
            this.expDurationText = '—';
            return;
        }
        const d1 = new Date(this.expJoiningDate);
        const d2 = new Date(this.expLastWorkingDate);
        if (isNaN(d1.getTime()) || isNaN(d2.getTime())) {
            this.expDurationText = '—';
            return;
        }
        let start = d1 < d2 ? d1 : d2;
        let end = d1 < d2 ? d2 : d1;
        let years = end.getFullYear() - start.getFullYear();
        let months = end.getMonth() - start.getMonth();
        let days = end.getDate() - start.getDate();
        if (days < 0) {
            months--;
        }
        if (months < 0) {
            years--;
            months += 12;
        }
        const parts = [];
        if (years > 0) parts.push(years + (years === 1 ? ' Year' : ' Years'));
        if (months > 0) parts.push(months + (months === 1 ? ' Month' : ' Months'));
        if (parts.length === 0) {
            let diffDays = Math.max(1, Math.round((end - start) / (1000 * 60 * 60 * 24)));
            parts.push(diffDays + (diffDays === 1 ? ' Day' : ' Days'));
        }
        this.expDurationText = parts.join(', ');
    },
    submitExpLetter(mode) {
        const form = document.getElementById('expLetterForm');
        if (!form) return;
        if (!form.reportValidity()) return;

        const originalAction = form.action;
        const originalTarget = form.target;

        if (mode === 'preview') {
            form.action = '{{ route('onboarding.experience_letter.preview', $candidate) }}';
            form.target = '_blank';
        } else {
            form.action = '{{ route('onboarding.experience_letter.download', $candidate) }}';
            form.target = '_self';
        }

        form.submit();

        setTimeout(() => {
            form.action = originalAction;
            form.target = originalTarget;
        }, 300);
    }
}">

    <!-- Breadcrumb & Back button -->
    <div class="flex items-center justify-between">
        <a href="{{ route('onboarding.index') }}" class="inline-flex items-center gap-1.5 text-xs font-bold text-slate-500 hover:text-blue-600 transition-colors">
            &larr; Back to Candidate Onboarding Listing
        </a>
        <div class="flex items-center gap-2">
            @if ($candidate->recruitmentCandidate && auth()->user()?->can('view', $candidate->recruitmentCandidate))
                <a href="{{ route('recruitment.show', $candidate->recruitmentCandidate) }}"
                   class="px-3 py-1.5 rounded-xl bg-indigo-50 hover:bg-indigo-100 text-indigo-700 border border-indigo-200 text-xs font-bold transition-all">
                    📋 Pre-Onboarding History
                </a>
            @endif
            @php
                $tokenStr = $candidate->latestToken?->token;
                $onboardingUrl = $tokenStr ? route('portal.show', ['token' => $tokenStr]) : null;
            @endphp
            @if ($onboardingUrl)
                <button type="button" @click="copyLink('{{ $onboardingUrl }}')" 
                        class="px-3 py-1.5 rounded-xl text-xs font-bold transition-all border flex items-center gap-1.5 cursor-pointer"
                        :class="copied ? 'bg-emerald-50 text-emerald-700 border-emerald-300' : 'bg-white text-slate-700 border-slate-200 hover:bg-slate-50'">
                    <span x-text="copied ? '✓ Link Copied!' : '📋 Copy Candidate Link'"></span>
                </button>
                <a href="{{ $onboardingUrl }}" target="_blank" class="px-3 py-1.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold">
                    Preview Form &nearr;
                </a>
                <form method="POST" action="{{ route('onboarding.send_email', $candidate) }}" class="inline">
                    @csrf
                    <button type="submit" class="px-3 py-1.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold transition-colors cursor-pointer">
                        ✉️ Email Joining Link
                    </button>
                </form>
            @endif
        </div>
    </div>

    <!-- Top Candidate Profile Header Card -->
    <div class="bg-white rounded-3xl p-6 sm:p-8 border border-slate-200/80 shadow-xs">
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-6 pb-6 border-b border-slate-100">
            <div class="flex items-start gap-4">
                <div class="w-16 h-16 rounded-2xl bg-gradient-to-br from-slate-900 to-blue-900 text-white font-extrabold text-2xl flex items-center justify-center shadow-md flex-shrink-0">
                    {{ strtoupper(substr($candidate->first_name, 0, 1) . substr($candidate->last_name ?? '', 0, 1)) }}
                </div>
                <div class="space-y-1">
                    <div class="flex flex-wrap items-center gap-2">
                        <h1 class="text-2xl font-extrabold text-slate-900 tracking-tight">
                            {{ $candidate->full_name }}
                        </h1>
                        <span class="inline-flex items-center gap-1 px-3 py-1 rounded-full text-xs font-extrabold border {{ $candidate->status_badge_classes }}">
                            {{ $candidate->status_label }}
                        </span>
                    </div>

                    <p class="text-sm font-semibold text-slate-600">
                        {{ $candidate->role_name }}
                    </p>

                    <div class="flex flex-wrap items-center gap-4 text-xs text-slate-500 pt-1">
                        @if (str_contains(strtolower($candidate->company?->name ?? ''), 'saparito'))
                            <span class="inline-flex items-center gap-1 font-bold text-amber-800 bg-amber-50 px-2.5 py-0.5 rounded-full border border-amber-200">
                                🏨 SAPARITO HOSPITALITY SERVICES
                            </span>
                        @elseif (str_contains(strtolower($candidate->company?->name ?? ''), 'aripl'))
                            <span class="inline-flex items-center gap-1 font-bold text-blue-800 bg-blue-50 px-2.5 py-0.5 rounded-full border border-blue-200">
                                🏢 aRIPL
                            </span>
                        @else
                            <span class="inline-flex items-center gap-1 font-bold text-slate-800 bg-slate-100 px-2.5 py-0.5 rounded-full">
                                {{ $candidate->company?->name }}
                            </span>
                        @endif

                        <span>📱 {{ $candidate->mobile }}</span>
                        <span>✉️ {{ $candidate->email }}</span>
                        <span>🆔 Candidate #{{ str_pad($candidate->id, 4, '0', STR_PAD_LEFT) }}</span>
                    </div>
                </div>
            </div>

            <!-- Action Buttons for HR Manager -->
            <div class="flex flex-wrap items-center gap-2.5">
                <a href="{{ route('onboarding.edit', $candidate) }}" 
                   class="px-4 py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold transition-all">
                    ✏️ Edit Information
                </a>

                @if ($candidate->onboarding_status === 'approved' && $candidate->employee)
                    <a href="{{ route('employees.show', $candidate->employee) }}" 
                       class="px-4 py-2.5 rounded-xl bg-blue-50 hover:bg-blue-100 text-blue-700 text-xs font-bold border border-blue-200 transition-all flex items-center gap-1.5 shadow-2xs">
                        <span>👤</span>
                        <span>Employee Profile ({{ $candidate->employee->employee_code }})</span>
                    </a>
                @endif

                @if ($candidate->onboarding_status === 'approved')
                    <button type="button" @click="openExpModal()" 
                            class="px-4 py-2.5 rounded-xl bg-gradient-to-r from-orange-500 to-amber-600 hover:from-orange-600 hover:to-amber-700 text-white text-xs font-bold shadow-sm shadow-orange-500/20 transition-all cursor-pointer flex items-center gap-1.5">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                        Experience Letter
                    </button>
                @else
                    <button type="button" disabled
                            title="Experience Letter is available only when candidate status is Approved"
                            class="px-4 py-2.5 rounded-xl bg-slate-100 text-slate-400 text-xs font-bold border border-slate-200 cursor-not-allowed opacity-60 flex items-center gap-1.5">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>
                        Experience Letter (Approved Only)
                    </button>
                @endif

                @if ($candidate->onboarding_status !== 'approved')
                    <button type="button" @click="approveModal = true" 
                            class="px-4 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold shadow-sm shadow-emerald-500/20 transition-all cursor-pointer">
                        ✓ Approve Candidate
                    </button>
                @endif

                @if ($candidate->onboarding_status !== 'rejected')
                    <button type="button" @click="rejectModal = true" 
                            class="px-4 py-2.5 rounded-xl bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 text-xs font-bold transition-all cursor-pointer">
                        ✕ Reject
                    </button>
                @endif

                @if ($candidate->form_locked)
                    <button type="button" @click="reopenModal = true" 
                            class="px-4 py-2.5 rounded-xl bg-amber-50 hover:bg-amber-100 text-amber-800 border border-amber-200 text-xs font-bold transition-all cursor-pointer">
                        🔓 Reopen Form
                    </button>
                @endif

                <button type="button" @click="statusModal = true" 
                        class="px-3.5 py-2.5 rounded-xl bg-slate-800 hover:bg-slate-900 text-white text-xs font-bold transition-all cursor-pointer">
                    Change Status
                </button>

                @can('delete', $candidate)
                    <form method="POST" action="{{ route('onboarding.destroy', $candidate) }}" class="inline" onsubmit="return confirm('Are you sure you want to delete this onboarding record for {{ addslashes($candidate->full_name) }}? This action cannot be undone.');">
                        @csrf
                        @method('DELETE')
                        <button type="submit" 
                                title="Delete Onboarding Record"
                                class="px-3.5 py-2.5 rounded-xl bg-rose-600 hover:bg-rose-700 text-white text-xs font-bold transition-all cursor-pointer inline-flex items-center gap-1.5 shadow-sm shadow-rose-500/20">
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                            </svg>
                            <span>Delete Record</span>
                        </button>
                    </form>
                @endcan
            </div>
        </div>

        <!-- Progress Tracking Bar -->
        <div class="mt-6 pt-2">
            <div class="flex items-center justify-between text-xs font-bold text-slate-700 mb-2">
                <span>Onboarding Stage Progression</span>
                <span class="text-blue-600">{{ $candidate->status_label }}</span>
            </div>
            @php
                $stagesOrder = ['link_generated', 'link_sent', 'pending', 'submitted', 'under_review', 'approved'];
                $currentIdx = array_search($candidate->onboarding_status, $stagesOrder);
                if ($currentIdx === false) { $currentIdx = $candidate->onboarding_status === 'rejected' ? 4 : 0; }
            @endphp
            <div class="grid grid-cols-6 gap-2 text-center text-[10px] font-bold">
                @foreach (['Link Generated', 'Link Sent', 'Pending', 'Submitted', 'Under Review', 'Approved'] as $idx => $stageName)
                    <div>
                        <div class="h-2 rounded-full mb-1 transition-all {{ $idx <= $currentIdx ? ($candidate->onboarding_status === 'approved' ? 'bg-emerald-500' : 'bg-blue-600') : 'bg-slate-100' }}"></div>
                        <span class="{{ $idx <= $currentIdx ? 'text-slate-900' : 'text-slate-400' }}">{{ $stageName }}</span>
                    </div>
                @endforeach
            </div>
        </div>
    </div>

    <!-- TWO COLUMN CONTENT GRID -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

        <!-- LEFT COLUMN (2 Cols): Personal & Employee Joining Details -->
        <div class="lg:col-span-2 space-y-6">

            <!-- Section A: Employee & Personal Details -->
            <div class="bg-white rounded-3xl p-6 sm:p-7 border border-slate-200/80 shadow-xs space-y-5">
                <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                    <div class="flex items-center gap-2">
                        <span class="text-lg">📋</span>
                        <h2 class="text-base font-extrabold text-slate-900">A. Employee & Personal Details</h2>
                    </div>
                    <span class="text-[11px] font-bold text-slate-400 uppercase tracking-wider">Joining Form Records</span>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-xs">
                    
                    <!-- Role -->
                    <div class="p-3.5 rounded-2xl bg-slate-50 border border-slate-100">
                        <span class="text-slate-400 font-semibold block uppercase text-[10px]">1. Role</span>
                        <span class="text-sm font-bold text-slate-900 block mt-0.5">{{ $candidate->role_name }}</span>
                    </div>

                    <!-- Full Name -->
                    <div class="p-3.5 rounded-2xl bg-slate-50 border border-slate-100">
                        <span class="text-slate-400 font-semibold block uppercase text-[10px]">2. Full Name</span>
                        <span class="text-sm font-bold text-slate-900 block mt-0.5">{{ $candidate->full_name }}</span>
                    </div>

                    <!-- Date of Birth -->
                    <div class="p-3.5 rounded-2xl bg-slate-50 border border-slate-100">
                        <span class="text-slate-400 font-semibold block uppercase text-[10px]">3. Date of Birth</span>
                        <span class="text-sm font-bold text-slate-900 block mt-0.5">
                            {{ $candidate->date_of_birth ? $candidate->date_of_birth->format('d M, Y') : '—' }}
                        </span>
                    </div>

                    <!-- Gender -->
                    <div class="p-3.5 rounded-2xl bg-slate-50 border border-slate-100">
                        <span class="text-slate-400 font-semibold block uppercase text-[10px]">4. Gender</span>
                        <span class="text-sm font-bold text-slate-900 block mt-0.5">{{ $candidate->gender ?? '—' }}</span>
                    </div>

                    <!-- Mobile Number -->
                    <div class="p-3.5 rounded-2xl bg-slate-50 border border-slate-100">
                        <span class="text-slate-400 font-semibold block uppercase text-[10px]">5. Mobile Number</span>
                        <span class="text-sm font-bold text-slate-900 block mt-0.5">{{ $candidate->mobile }}</span>
                    </div>

                    <!-- Alternate Contact Number -->
                    <div class="p-3.5 rounded-2xl bg-slate-50 border border-slate-100">
                        <span class="text-slate-400 font-semibold block uppercase text-[10px]">Alternate Contact</span>
                        <span class="text-sm font-bold text-slate-900 block mt-0.5">{{ $candidate->alternate_contact_number ?? '—' }}</span>
                    </div>

                    <!-- Email ID -->
                    <div class="p-3.5 rounded-2xl bg-slate-50 border border-slate-100">
                        <span class="text-slate-400 font-semibold block uppercase text-[10px]">6. Email ID</span>
                        <span class="text-sm font-bold text-slate-900 block mt-0.5">{{ $candidate->email }}</span>
                    </div>

                    <!-- Highest Education -->
                    <div class="p-3.5 rounded-2xl bg-slate-50 border border-slate-100">
                        <span class="text-slate-400 font-semibold block uppercase text-[10px]">8. Highest Education</span>
                        <span class="text-sm font-bold text-slate-900 block mt-0.5">{{ $candidate->highest_education ?? '—' }}</span>
                    </div>

                    <!-- Reference Name -->
                    <div class="p-3.5 rounded-2xl bg-slate-50 border border-slate-100">
                        <span class="text-slate-400 font-semibold block uppercase text-[10px]">Reference Name</span>
                        <span class="text-sm font-bold text-slate-900 block mt-0.5">{{ $candidate->reference_2_name ?? '—' }}</span>
                    </div>

                    <!-- Previous Experience -->
                    <div class="p-3.5 rounded-2xl bg-slate-50 border border-slate-100">
                        <span class="text-slate-400 font-semibold block uppercase text-[10px]">Work Experience</span>
                        <span class="text-sm font-bold text-slate-900 block mt-0.5">
                            {{ $candidate->has_work_experience ? '✓ Experienced Professional' : 'Fresher / Entry Level' }}
                        </span>
                    </div>

                    <!-- Aadhaar Number (Sensitive Data Protection - Masked with decrypt view) -->
                    <div class="p-3.5 rounded-2xl bg-slate-50 border border-slate-100">
                        <div class="flex items-center justify-between">
                            <span class="text-slate-400 font-semibold uppercase text-[10px]">9. Aadhaar Number *</span>
                            <button type="button" @click="showAadhaar = !showAadhaar" class="text-[11px] font-bold text-blue-600 hover:underline">
                                <span x-text="showAadhaar ? 'Hide' : 'Reveal'"></span>
                            </button>
                        </div>
                        <div class="mt-1">
                            <span x-show="!showAadhaar" class="text-sm font-bold font-mono text-slate-800 tracking-wider">
                                {{ $candidate->masked_aadhaar }}
                            </span>
                            <span x-show="showAadhaar" x-cloak class="text-sm font-bold font-mono text-emerald-700 tracking-wider">
                                {{ $candidate->aadhaar_number }}
                            </span>
                        </div>
                    </div>

                    <!-- PAN Number (Sensitive Data Protection) -->
                    <div class="p-3.5 rounded-2xl bg-slate-50 border border-slate-100">
                        <div class="flex items-center justify-between">
                            <span class="text-slate-400 font-semibold uppercase text-[10px]">PAN Card Number</span>
                            @if ($candidate->pan_number)
                                <button type="button" @click="showPan = !showPan" class="text-[11px] font-bold text-blue-600 hover:underline">
                                    <span x-text="showPan ? 'Hide' : 'Reveal'"></span>
                                </button>
                            @endif
                        </div>
                        <div class="mt-1">
                            @if ($candidate->pan_number)
                                <span x-show="!showPan" class="text-sm font-bold font-mono text-slate-800 tracking-wider">
                                    {{ $candidate->masked_pan }}
                                </span>
                                <span x-show="showPan" x-cloak class="text-sm font-bold font-mono text-emerald-700 tracking-wider">
                                    {{ $candidate->pan_number }}
                                </span>
                            @else
                                <span class="text-slate-400 italic">Not provided</span>
                            @endif
                        </div>
                    </div>

                    <!-- Current Address -->
                    <div class="p-3.5 rounded-2xl bg-slate-50 border border-slate-100">
                        <span class="text-slate-400 font-semibold block uppercase text-[10px]">7. Current Address</span>
                        <p class="text-xs font-semibold text-slate-800 mt-1 leading-relaxed">
                            {{ $candidate->current_address ?? '—' }}
                        </p>
                    </div>

                    <!-- Permanent Address -->
                    <div class="p-3.5 rounded-2xl bg-slate-50 border border-slate-100">
                        <span class="text-slate-400 font-semibold block uppercase text-[10px]">Permanent Address *</span>
                        <p class="text-xs font-semibold text-slate-800 mt-1 leading-relaxed">
                            {{ $candidate->permanent_address ?? '—' }}
                        </p>
                    </div>

                    <!-- Medical Details (ONLY FOR SAPARITO HOSPITALITY SERVICES) -->
                    @if (str_contains(strtolower($candidate->company?->name ?? ''), 'saparito'))
                        <div class="sm:col-span-2 p-3.5 rounded-2xl bg-amber-50/70 border border-amber-200">
                            <div class="flex items-center gap-1.5 mb-1">
                                <span class="text-amber-700 font-bold">🩺</span>
                                <span class="text-amber-900 font-extrabold uppercase text-[10px] tracking-wider">Medical Details (SAPARITO HOSPITALITY SERVICES Only)</span>
                            </div>
                            <p class="text-xs font-semibold text-slate-800 mt-1 leading-relaxed whitespace-pre-line">
                                {{ $candidate->medical_details ?? 'No medical declaration recorded' }}
                            </p>
                        </div>
                    @endif

                </div>
            </div>

            <!-- Section: Nominee Details Card -->
            <div class="bg-white rounded-3xl p-6 sm:p-7 border border-slate-200/80 shadow-xs space-y-4">
                <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                    <div class="flex items-center gap-2">
                        <span class="text-lg">🤝</span>
                        <h2 class="text-base font-extrabold text-slate-900">Nominee Details</h2>
                    </div>
                    <span class="text-[11px] font-bold text-slate-400 uppercase tracking-wider">Statutory & Emergency</span>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-xs">
                    <div class="p-3.5 rounded-2xl bg-slate-50 border border-slate-100">
                        <span class="text-slate-400 font-semibold block uppercase text-[10px]">Nominee Name</span>
                        <span class="text-sm font-bold text-slate-900 block mt-0.5">{{ $candidate->nominee_name ?? '—' }}</span>
                    </div>

                    <div class="p-3.5 rounded-2xl bg-slate-50 border border-slate-100">
                        <span class="text-slate-400 font-semibold block uppercase text-[10px]">Relationship with Employee</span>
                        <span class="text-sm font-bold text-slate-900 block mt-0.5">{{ $candidate->nominee_relationship ?? '—' }}</span>
                    </div>

                    <div class="p-3.5 rounded-2xl bg-slate-50 border border-slate-100">
                        <span class="text-slate-400 font-semibold block uppercase text-[10px]">Nominee Contact Number</span>
                        <span class="text-sm font-bold text-slate-900 block mt-0.5">{{ $candidate->nominee_contact_number ?? '—' }}</span>
                    </div>

                    <div class="p-3.5 rounded-2xl bg-slate-50 border border-slate-100">
                        <span class="text-slate-400 font-semibold block uppercase text-[10px]">Nominee Address</span>
                        <p class="text-xs font-semibold text-slate-800 mt-1 leading-relaxed">{{ $candidate->nominee_address ?? '—' }}</p>
                    </div>
                </div>
            </div>

            <!-- Section B: Uploaded Documents Section -->
            @php
                $photoDoc = $candidate->documents->firstWhere('document_type', 'passport_photo');
                $signatureDoc = $candidate->documents->firstWhere('document_type', 'digital_signature');
            @endphp
            <div class="bg-white rounded-3xl p-6 sm:p-7 border border-slate-200/80 shadow-xs space-y-5">
                <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                    <div class="flex items-center gap-2">
                        <span class="text-lg">📁</span>
                        <h2 class="text-base font-extrabold text-slate-900">B. Uploaded Document Verification</h2>
                    </div>
                    <span class="text-xs font-bold text-slate-500">
                        {{ $candidate->documents->count() }} Files Attached
                    </span>
                </div>

                <!-- Showcase Preview Cards for Passport Photo & Digital Signature -->
                <div class="grid grid-cols-1 xl:grid-cols-2 gap-4">
                    <!-- Passport Size Photograph Preview -->
                    <div class="p-4 rounded-2xl border border-slate-200/90 bg-slate-50/70 hover:bg-slate-50 transition-all flex flex-col sm:flex-row sm:items-center justify-between gap-3.5 min-w-0">
                        <div class="flex items-center gap-3.5 min-w-0 flex-1">
                            <div class="w-14 h-14 min-w-[3.5rem] max-w-[3.5rem] rounded-xl overflow-hidden bg-white border border-slate-200 shadow-2xs flex items-center justify-center p-0.5 flex-shrink-0">
                                @if ($photoDoc)
                                    <img src="{{ route('onboarding.documents.view', $photoDoc) }}" 
                                         alt="Passport Photograph" 
                                         class="w-full h-full object-cover rounded-lg cursor-pointer hover:scale-105 transition-transform"
                                         @click="previewModal = true; previewSrc = '{{ route('onboarding.documents.view', $photoDoc) }}'; previewTitle = 'Passport Size Photograph'">
                                @else
                                    <span class="text-xl">👤</span>
                                @endif
                            </div>
                            <div class="min-w-0 flex-1 space-y-0.5">
                                <div class="flex items-center gap-2 flex-wrap">
                                    <h4 class="text-xs font-bold text-slate-900">Passport Photograph</h4>
                                    <span class="px-1.5 py-0.5 rounded-md text-[9px] font-extrabold uppercase bg-rose-50 text-rose-700 border border-rose-200 flex-shrink-0">Mandatory</span>
                                </div>
                                <p class="text-[11px] text-slate-500 font-mono truncate max-w-full" title="{{ $photoDoc?->file_name ?? 'passport_photo.jpg' }}">
                                    {{ $photoDoc ? ($photoDoc->file_name ?? 'passport_photo.jpg') : 'Pending Upload' }}
                                </p>
                            </div>
                        </div>
                        @if ($photoDoc)
                            <div class="flex items-center gap-2 flex-shrink-0 self-end sm:self-center">
                                <button type="button" @click="previewModal = true; previewSrc = '{{ route('onboarding.documents.view', $photoDoc) }}'; previewTitle = 'Passport Size Photograph'"
                                        class="px-3 py-1.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold transition-all shadow-xs cursor-pointer flex items-center gap-1.5 whitespace-nowrap">
                                    <span>👁️</span> <span>Preview</span>
                                </button>
                                <a href="{{ route('onboarding.documents.download', $photoDoc) }}" 
                                   title="Download Photograph"
                                   class="p-2 rounded-xl bg-white hover:bg-slate-100 text-slate-700 border border-slate-200 text-xs font-bold transition-all shadow-2xs flex-shrink-0">
                                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.88V16.5M7.5 12l4.5 4.5m0 0l4.5-4.5M12 3v13.5" />
                                    </svg>
                                </a>
                            </div>
                        @endif
                    </div>

                    <!-- Digital Signature Preview -->
                    <div class="p-4 rounded-2xl border border-slate-200/90 bg-slate-50/70 hover:bg-slate-50 transition-all flex flex-col sm:flex-row sm:items-center justify-between gap-3.5 min-w-0">
                        <div class="flex items-center gap-3.5 min-w-0 flex-1">
                            <div class="w-14 h-14 min-w-[3.5rem] max-w-[3.5rem] rounded-xl overflow-hidden bg-white border border-slate-200 shadow-2xs flex items-center justify-center p-1 flex-shrink-0">
                                @if ($signatureDoc)
                                    @if (str_contains($signatureDoc->file_mime_type ?? '', 'image') || in_array(pathinfo($signatureDoc->file_name, PATHINFO_EXTENSION), ['jpg','jpeg','png']))
                                        <img src="{{ route('onboarding.documents.view', $signatureDoc) }}" 
                                             alt="Digital Signature" 
                                             class="w-full h-full object-contain rounded-lg cursor-pointer hover:scale-105 transition-transform"
                                             @click="previewModal = true; previewSrc = '{{ route('onboarding.documents.view', $signatureDoc) }}'; previewTitle = 'Digital Signature'">
                                    @else
                                        <span class="text-xs font-extrabold text-purple-700 bg-purple-50 px-2 py-1 rounded">PDF</span>
                                    @endif
                                @else
                                    <span class="text-xl">✍️</span>
                                @endif
                            </div>
                            <div class="min-w-0 flex-1 space-y-0.5">
                                <div class="flex items-center gap-2 flex-wrap">
                                    <h4 class="text-xs font-bold text-slate-900">Digital Signature</h4>
                                    <span class="px-1.5 py-0.5 rounded-md text-[9px] font-extrabold uppercase bg-rose-50 text-rose-700 border border-rose-200 flex-shrink-0">Mandatory</span>
                                </div>
                                <p class="text-[11px] text-slate-500 font-mono truncate max-w-full" title="{{ $signatureDoc?->file_name ?? 'digital_signature' }}">
                                    {{ $signatureDoc ? ($signatureDoc->file_name ?? 'digital_signature') : 'Pending Upload' }}
                                </p>
                            </div>
                        </div>
                        @if ($signatureDoc)
                            <div class="flex items-center gap-2 flex-shrink-0 self-end sm:self-center">
                                <button type="button" @click="previewModal = true; previewSrc = '{{ route('onboarding.documents.view', $signatureDoc) }}'; previewTitle = 'Digital Signature'"
                                        class="px-3 py-1.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold transition-all shadow-xs cursor-pointer flex items-center gap-1.5 whitespace-nowrap">
                                    <span>👁️</span> <span>Preview</span>
                                </button>
                                <a href="{{ route('onboarding.documents.download', $signatureDoc) }}" 
                                   title="Download Signature"
                                   class="p-2 rounded-xl bg-white hover:bg-slate-100 text-slate-700 border border-slate-200 text-xs font-bold transition-all shadow-2xs flex-shrink-0">
                                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.88V16.5M7.5 12l4.5 4.5m0 0l4.5-4.5M12 3v13.5" />
                                    </svg>
                                </a>
                            </div>
                        @endif
                    </div>
                </div>

                <div class="space-y-3 pt-2">
                    <h3 class="text-[11px] font-bold uppercase tracking-wider text-slate-400">All Attached Documents</h3>
                    @forelse ($candidate->documents as $doc)
                        <div class="p-3.5 rounded-2xl border transition-all flex flex-col sm:flex-row sm:items-center justify-between gap-3 {{ $doc->status === 'verified' ? 'bg-emerald-50/50 border-emerald-200' : ($doc->status === 'under_review' ? 'bg-amber-50/40 border-amber-200/80' : 'bg-slate-50 border-slate-200') }}">
                            <div class="flex items-center gap-3 min-w-0 flex-1">
                                <div class="w-10 h-10 rounded-xl flex items-center justify-center font-bold text-xs flex-shrink-0 {{ $doc->status === 'verified' ? 'bg-emerald-500 text-white' : ($doc->status === 'under_review' ? 'bg-amber-500 text-white' : 'bg-slate-200 text-slate-700') }}">
                                    {{ str_contains($doc->file_mime_type ?? '', 'pdf') ? 'PDF' : (str_contains($doc->file_mime_type ?? '', 'image') ? 'IMG' : 'DOC') }}
                                </div>
                                <div class="min-w-0 flex-1">
                                    <div class="flex items-center gap-2 flex-wrap">
                                        <h4 class="text-xs font-extrabold text-slate-900 leading-tight">{{ $doc->title }}</h4>
                                        @if ($doc->is_mandatory)
                                            <span class="px-1.5 py-0.2 rounded-md text-[9px] font-extrabold uppercase bg-rose-100 text-rose-700">Mandatory</span>
                                        @endif
                                    </div>
                                    <p class="text-[11px] text-slate-500 mt-0.5 truncate">
                                        <span class="font-mono text-slate-700">{{ $doc->file_name ?? basename($doc->file_path) }}</span> • 
                                        {{ number_format(($doc->file_size_bytes ?? 0) / 1024, 1) }} KB
                                    </p>
                                    @if ($doc->uploaded_at)
                                        <span class="text-[10px] text-slate-400 block mt-0.5">Uploaded on {{ $doc->uploaded_at->format('d M Y, h:i A') }}</span>
                                    @endif
                                </div>
                            </div>

                            <!-- Document actions -->
                            <div class="flex items-center gap-2 flex-shrink-0">
                                @if (str_contains($doc->file_mime_type ?? '', 'image') || in_array(pathinfo($doc->file_name, PATHINFO_EXTENSION), ['jpg','jpeg','png']))
                                    <button type="button" @click="previewModal = true; previewSrc = '{{ route('onboarding.documents.view', $doc) }}'; previewTitle = '{{ addslashes($doc->title) }}'"
                                            class="px-3 py-1.5 rounded-xl bg-blue-50 hover:bg-blue-100 text-blue-700 text-xs font-bold transition-all cursor-pointer">
                                        👁️ Preview
                                    </button>
                                @else
                                    <a href="{{ route('onboarding.documents.view', $doc) }}" target="_blank" 
                                       class="px-3 py-1.5 rounded-xl bg-blue-50 hover:bg-blue-100 text-blue-700 text-xs font-bold transition-all">
                                        👁️ View
                                    </a>
                                @endif
                                <a href="{{ route('onboarding.documents.download', $doc) }}" 
                                   class="px-3 py-1.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-800 text-xs font-bold transition-all">
                                    ⬇️ Download
                                </a>
                            </div>
                        </div>
                    @empty
                        <div class="py-8 text-center text-slate-400">
                            <p class="text-xs font-semibold">No documents uploaded yet by the candidate.</p>
                        </div>
                    @endforelse
                </div>
            </div>

            <!-- Section C: Terms & Declaration Acceptance Audit -->
            <div class="bg-white rounded-3xl p-6 sm:p-7 border border-slate-200/80 shadow-xs">
                <div class="flex items-center gap-2 pb-3 border-b border-slate-100 mb-4">
                    <span class="text-lg">📜</span>
                    <h2 class="text-base font-extrabold text-slate-900">C. Terms & Conditions Acceptance</h2>
                </div>

                <div class="p-4 rounded-2xl bg-emerald-50/60 border border-emerald-200 flex items-start gap-3">
                    <div class="text-emerald-600 text-lg">✓</div>
                    <div class="text-xs text-slate-700 space-y-1">
                        <p class="font-bold text-emerald-900">Employee Declaration Verified</p>
                        <p class="text-slate-600 leading-relaxed">
                            Candidate confirmed agreement to the company code of conduct, employment policy, and certified all provided documents are genuine and accurate.
                        </p>
                        <div class="text-[11px] text-slate-400 font-mono pt-1">
                            Accepted at: {{ $candidate->terms_accepted_at ? $candidate->terms_accepted_at->format('d M, Y h:i:s A') : ($candidate->submitted_at ? $candidate->submitted_at->format('d M, Y h:i:s A') : 'Pending Submission') }}
                        </div>
                    </div>
                </div>
            </div>

        </div>

        <!-- RIGHT COLUMN (1 Col): Status History, Audit Trail & Metadata -->
        <div class="space-y-6">

            <!-- Submission Summary Card -->
            <div class="bg-white rounded-3xl p-6 border border-slate-200/80 shadow-xs space-y-4">
                <h3 class="text-xs font-bold text-slate-400 uppercase tracking-wider">Submission Summary</h3>

                <div class="space-y-3 text-xs">
                    <div class="flex justify-between py-2 border-b border-slate-100">
                        <span class="text-slate-500">Company</span>
                        <strong class="text-slate-900 text-right">{{ $candidate->company?->name }}</strong>
                    </div>
                    <div class="flex justify-between py-2 border-b border-slate-100">
                        <span class="text-slate-500">Invitation Date</span>
                        <strong class="text-slate-900">{{ $candidate->invitation_sent_at ? $candidate->invitation_sent_at->format('d M, Y') : '—' }}</strong>
                    </div>
                    <div class="flex justify-between py-2 border-b border-slate-100">
                        <span class="text-slate-500">Form Submission</span>
                        <strong class="text-slate-900">{{ $candidate->submitted_at ? $candidate->submitted_at->format('d M, Y h:i A') : 'Pending' }}</strong>
                    </div>
                    <div class="flex justify-between py-2 border-b border-slate-100">
                        <span class="text-slate-500">Form Lock State</span>
                        <span class="font-bold {{ $candidate->form_locked ? 'text-rose-600' : 'text-emerald-600' }}">
                            {{ $candidate->form_locked ? '🔒 Locked (Submitted)' : '🔓 Open for Editing' }}
                        </span>
                    </div>
                    @if ($candidate->reopened_at)
                        <div class="flex justify-between py-2 border-b border-slate-100 text-amber-700">
                            <span>Reopened At</span>
                            <strong>{{ $candidate->reopened_at->format('d M, Y') }}</strong>
                        </div>
                    @endif
                </div>

                @if ($candidate->form_locked)
                    <button type="button" @click="reopenModal = true" 
                            class="w-full py-2.5 px-4 rounded-xl bg-amber-50 hover:bg-amber-100 text-amber-800 border border-amber-200 text-xs font-bold transition-all text-center cursor-pointer">
                        Reopen Form for Candidate &rarr;
                    </button>
                @endif
            </div>

            <!-- Audit History Timeline -->
            <div class="bg-white rounded-3xl p-6 border border-slate-200/80 shadow-xs space-y-4">
                <div class="flex items-center justify-between pb-2 border-b border-slate-100">
                    <h3 class="text-xs font-bold text-slate-400 uppercase tracking-wider">Audit & Status History</h3>
                    <span class="text-[10px] font-bold text-slate-400">{{ $candidate->statusHistories->count() }} Entries</span>
                </div>

                <div class="relative pl-6 space-y-4 before:absolute before:left-2 before:top-2 before:bottom-2 before:w-0.5 before:bg-slate-200">
                    @forelse ($candidate->statusHistories->sortByDesc('id') as $history)
                        <div class="relative text-xs">
                            <div class="absolute -left-6 top-1 w-2.5 h-2.5 rounded-full bg-blue-600 ring-4 ring-white"></div>
                            <div class="font-bold text-slate-800">
                                {{ ucfirst(str_replace('_', ' ', $history->to_stage ?? 'Updated')) }}
                            </div>
                            <p class="text-[11px] text-slate-600 mt-0.5">{{ $history->remarks }}</p>
                            <span class="text-[10px] text-slate-400 block mt-1">
                                {{ $history->created_at ? $history->created_at->format('d M, Y h:i A') : '—' }} 
                                @if ($history->changer)
                                    by {{ $history->changer->name }}
                                @endif
                            </span>
                        </div>
                    @empty
                        <p class="text-xs text-slate-400">No activity recorded yet.</p>
                    @endforelse
                </div>
            </div>

        </div>

    </div>

    <!-- MODAL: APPROVE -->
    <div x-show="approveModal" class="fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4" x-cloak>
        <div class="bg-white rounded-3xl max-w-sm w-full p-6 shadow-2xl border border-slate-200 space-y-4" @click.away="approveModal = false">
            <div class="w-12 h-12 rounded-2xl bg-emerald-100 text-emerald-600 flex items-center justify-center text-xl font-bold mx-auto">✓</div>
            <div class="text-center">
                <h3 class="text-base font-extrabold text-slate-900">Approve Candidate</h3>
                <p class="text-xs text-slate-500 mt-1">Confirm approval for {{ $candidate->full_name }}?</p>
            </div>
            <form action="{{ route('onboarding.approve', $candidate) }}" method="POST" class="space-y-3">
                @csrf
                <textarea name="remarks" rows="2" placeholder="Approval notes / instructions..." class="w-full p-2.5 text-xs rounded-xl bg-slate-50 border border-slate-200 text-slate-800 focus:outline-hidden"></textarea>
                <div class="flex gap-2">
                    <button type="button" @click="approveModal = false" class="w-1/2 py-2 rounded-xl text-xs font-semibold text-slate-600 hover:bg-slate-100">Cancel</button>
                    <button type="submit" class="w-1/2 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs shadow-md">Confirm</button>
                </div>
            </form>
        </div>
    </div>

    <!-- MODAL: REJECT -->
    <div x-show="rejectModal" class="fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4" x-cloak>
        <div class="bg-white rounded-3xl max-w-sm w-full p-6 shadow-2xl border border-slate-200 space-y-4" @click.away="rejectModal = false">
            <div class="w-12 h-12 rounded-2xl bg-rose-100 text-rose-600 flex items-center justify-center text-xl font-bold mx-auto">✕</div>
            <div class="text-center">
                <h3 class="text-base font-extrabold text-slate-900">Reject Candidate</h3>
                <p class="text-xs text-slate-500 mt-1">Please provide reason for rejection:</p>
            </div>
            <form action="{{ route('onboarding.reject', $candidate) }}" method="POST" class="space-y-3">
                @csrf
                <textarea name="rejection_reason" required rows="3" placeholder="Rejection reason..." class="w-full p-2.5 text-xs rounded-xl bg-slate-50 border border-slate-200 text-slate-800 focus:outline-hidden"></textarea>
                <div class="flex gap-2">
                    <button type="button" @click="rejectModal = false" class="w-1/2 py-2 rounded-xl text-xs font-semibold text-slate-600 hover:bg-slate-100">Cancel</button>
                    <button type="submit" class="w-1/2 py-2 rounded-xl bg-rose-600 hover:bg-rose-700 text-white font-bold text-xs shadow-md">Reject</button>
                </div>
            </form>
        </div>
    </div>

    <!-- MODAL: REOPEN FORM -->
    <div x-show="reopenModal" class="fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4" x-cloak>
        <div class="bg-white rounded-3xl max-w-sm w-full p-6 shadow-2xl border border-slate-200 space-y-4" @click.away="reopenModal = false">
            <div class="w-12 h-12 rounded-2xl bg-amber-100 text-amber-600 flex items-center justify-center text-xl font-bold mx-auto">🔓</div>
            <div class="text-center">
                <h3 class="text-base font-extrabold text-slate-900">Reopen Form for Candidate</h3>
                <p class="text-xs text-slate-500 mt-1">
                    This will unlock the candidate link so they can edit information and upload revised documents.
                </p>
            </div>
            <form action="{{ route('onboarding.reopen', $candidate) }}" method="POST" class="space-y-3">
                @csrf
                <div class="flex gap-2 pt-2">
                    <button type="button" @click="reopenModal = false" class="w-1/2 py-2 rounded-xl text-xs font-semibold text-slate-600 hover:bg-slate-100">Cancel</button>
                    <button type="submit" class="w-1/2 py-2 rounded-xl bg-amber-600 hover:bg-amber-700 text-white font-bold text-xs shadow-md">Reopen Form</button>
                </div>
            </form>
        </div>
    </div>

    <!-- MODAL: CHANGE STATUS DIRECTLY -->
    <div x-show="statusModal" class="fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4" x-cloak>
        <div class="bg-white rounded-3xl max-w-sm w-full p-6 shadow-2xl border border-slate-200 space-y-4" @click.away="statusModal = false">
            <div class="text-center">
                <h3 class="text-base font-extrabold text-slate-900">Update Onboarding Status</h3>
                <p class="text-xs text-slate-400 mt-1">Select a new onboarding lifecycle status</p>
            </div>
            <form action="{{ route('onboarding.status.update', $candidate) }}" method="POST" class="space-y-3">
                @csrf
                @method('PATCH')
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Select Status</label>
                    <select name="status" class="w-full px-3 py-2 text-xs rounded-xl bg-slate-50 border border-slate-200 text-slate-800">
                        @foreach (['link_generated' => 'Link Generated', 'link_sent' => 'Link Sent', 'pending' => 'Pending', 'submitted' => 'Submitted', 'under_review' => 'Under Review', 'approved' => 'Approved', 'rejected' => 'Rejected'] as $val => $lbl)
                            <option value="{{ $val }}" {{ $candidate->onboarding_status === $val ? 'selected' : '' }}>{{ $lbl }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Remarks (Optional)</label>
                    <textarea name="remarks" rows="2" placeholder="Status change remarks..." class="w-full p-2.5 text-xs rounded-xl bg-slate-50 border border-slate-200 text-slate-800"></textarea>
                </div>
                <div class="flex gap-2 pt-2">
                    <button type="button" @click="statusModal = false" class="w-1/2 py-2 rounded-xl text-xs font-semibold text-slate-600 hover:bg-slate-100">Cancel</button>
                    <button type="submit" class="w-1/2 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-bold text-xs shadow-md">Update Status</button>
                </div>
            </form>
        </div>
    </div>

    <!-- MODAL: IMAGE / DOCUMENT PREVIEW -->
    <div x-show="previewModal" class="fixed inset-0 z-50 bg-slate-900/80 backdrop-blur-xs flex items-center justify-center p-4" x-cloak>
        <div class="bg-white rounded-3xl max-w-2xl w-full p-6 shadow-2xl border border-slate-200" @click.away="previewModal = false">
            <div class="flex items-center justify-between pb-3 border-b border-slate-100 mb-4">
                <h3 class="text-sm font-extrabold text-slate-900" x-text="previewTitle"></h3>
                <button @click="previewModal = false" class="text-slate-400 hover:text-slate-600 text-lg font-bold">
                    &times;
                </button>
            </div>
            <div class="flex items-center justify-center bg-slate-50 rounded-2xl p-4 max-h-[70vh] overflow-auto">
                <img :src="previewSrc" :alt="previewTitle" class="max-h-[60vh] max-w-full object-contain rounded-lg shadow-xs">
            </div>
            <div class="mt-4 flex items-center justify-between pt-2 border-t border-slate-100">
                <button type="button" @click="previewModal = false" class="px-4 py-2 rounded-xl bg-slate-100 text-slate-700 font-bold text-xs hover:bg-slate-200">
                    Close Preview
                </button>
                <a :href="previewSrc" target="_blank" class="px-4 py-2 rounded-xl bg-blue-600 text-white font-bold text-xs hover:bg-blue-700">
                    Open In New Tab &nearr;
                </a>
            </div>
        </div>
    </div>

    <!-- MODAL: GENERATE & DOWNLOAD EXPERIENCE LETTER -->
    <div x-show="experienceLetterModal" class="fixed inset-0 z-50 bg-slate-900/70 backdrop-blur-xs flex items-center justify-center p-4 overflow-y-auto" x-cloak>
        <div class="bg-white rounded-3xl max-w-2xl w-full p-6 sm:p-7 shadow-2xl border border-slate-200 space-y-5 my-8" @click.away="experienceLetterModal = false">
            <!-- Modal Header -->
            <div class="flex items-center justify-between pb-4 border-b border-slate-100">
                <div class="flex items-center gap-3">
                    <div class="w-11 h-11 rounded-2xl bg-orange-100 text-orange-600 flex items-center justify-center text-xl font-bold shadow-xs">
                        📜
                    </div>
                    <div>
                        <h3 class="text-base font-extrabold text-slate-900">Generate Employee Experience Letter</h3>
                        <p class="text-xs text-slate-500">Official certificate on verified company letterhead</p>
                    </div>
                </div>
                <button @click="experienceLetterModal = false" class="text-slate-400 hover:text-slate-600 text-xl font-bold p-1">
                    &times;
                </button>
            </div>

            <!-- Employee Info Card -->
            <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200/80 space-y-2.5 text-xs">
                <div class="flex items-center justify-between">
                    <span class="text-slate-500">Employee Details:</span>
                    <span class="font-bold px-2 py-0.5 rounded-full text-[11px] bg-emerald-50 text-emerald-700 border border-emerald-200">
                        Status: Approved ✓
                    </span>
                </div>
                <div class="grid grid-cols-2 sm:grid-cols-3 gap-3 pt-1">
                    <div>
                        <div class="text-[10px] uppercase font-bold text-slate-400 tracking-wider">Candidate / Employee</div>
                        <div class="font-extrabold text-slate-900 text-xs mt-0.5">{{ $candidate->full_name }}</div>
                        <div class="text-slate-500 text-[11px]">#CAND-{{ str_pad($candidate->id, 4, '0', STR_PAD_LEFT) }}</div>
                    </div>
                    <div>
                        <div class="text-[10px] uppercase font-bold text-slate-400 tracking-wider">Role & Dept</div>
                        <div class="font-bold text-slate-800 text-xs mt-0.5">{{ $candidate->role_name }}</div>
                        <div class="text-slate-500 text-[11px]">{{ $candidate->department?->name ?? 'Operations' }}</div>
                    </div>
                    <div>
                        <div class="text-[10px] uppercase font-bold text-slate-400 tracking-wider">Company Letterhead</div>
                        <div class="font-bold text-orange-700 text-xs mt-0.5">
                            @if (str_contains(strtolower($candidate->company?->name ?? ''), 'saparito'))
                                SAPARITO HOSPITALITY SERVICES
                            @elseif (str_contains(strtolower($candidate->company?->name ?? ''), 'aripl'))
                                aRIPL
                            @else
                                {{ $candidate->company?->name }}
                            @endif
                        </div>
                        <div class="text-slate-500 text-[11px]">A4 Portrait PDF</div>
                    </div>
                </div>
            </div>

            <!-- Form -->
            <form id="expLetterForm" action="{{ route('onboarding.experience_letter.download', $candidate) }}" method="POST" enctype="multipart/form-data" class="space-y-4">
                @csrf
                <input type="hidden" name="signature_base64" :value="expSignatureBase64">
                <input type="hidden" name="clear_signature" :value="expClearSignature ? '1' : '0'">
                <input type="hidden" name="include_seal" :value="expIncludeSeal ? '1' : '0'">

                <!-- Dates & Automatic Duration Calculation -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">
                            Date of Joining <span class="text-slate-400 font-normal">(Recorded)</span>
                        </label>
                        <input type="date" x-model="expJoiningDate" @change="updateDuration()" 
                               class="w-full px-3 py-2 text-xs rounded-xl bg-slate-50 border border-slate-200 font-medium text-slate-800 focus:outline-none focus:ring-2 focus:ring-orange-500/20 focus:border-orange-500">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">
                            Last Working Date <span class="text-rose-500">*</span>
                        </label>
                        <input type="date" name="last_working_date" x-model="expLastWorkingDate" @change="updateDuration()" required
                               class="w-full px-3 py-2 text-xs rounded-xl bg-slate-50 border border-slate-200 font-medium text-slate-800 focus:outline-none focus:ring-2 focus:ring-orange-500/20 focus:border-orange-500">
                    </div>
                </div>

                <!-- Live Duration Pill (Feature 1: Automatic Employment Duration) -->
                <div class="p-3 rounded-xl bg-amber-50/70 border border-amber-200 flex items-center justify-between text-xs">
                    <div class="flex items-center gap-2">
                        <span class="text-amber-700 font-bold">⏱️ Calculated Employment Duration:</span>
                        <span class="font-extrabold text-amber-900 bg-white px-2.5 py-0.5 rounded-lg border border-amber-200 shadow-2xs" x-text="expDurationText"></span>
                    </div>
                    <span class="text-[11px] text-amber-600 font-medium">Auto-computed</span>
                </div>

                <!-- Reference & Signatory Configuration -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">
                            Letter Reference Number
                        </label>
                        <input type="text" name="ref_number" x-model="expRefNumber" 
                               class="w-full px-3 py-2 text-xs rounded-xl bg-slate-50 border border-slate-200 font-medium text-slate-800 focus:outline-none focus:ring-2 focus:ring-orange-500/20 focus:border-orange-500">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">
                            Authorized Signatory Name
                        </label>
                        <input type="text" name="signatory_name" x-model="expSignatoryName" required
                               class="w-full px-3 py-2 text-xs rounded-xl bg-slate-50 border border-slate-200 font-medium text-slate-800 focus:outline-none focus:ring-2 focus:ring-orange-500/20 focus:border-orange-500">
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">
                            Signatory Designation
                        </label>
                        <input type="text" name="signatory_designation" x-model="expSignatoryDesignation" required
                               class="w-full px-3 py-2 text-xs rounded-xl bg-slate-50 border border-slate-200 font-medium text-slate-800 focus:outline-none focus:ring-2 focus:ring-orange-500/20 focus:border-orange-500">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">
                            Authorized Digital Signature <span class="text-slate-400 font-normal">(Optional File)</span>
                        </label>
                        <input type="file" id="signature_file_input" name="signature_file" accept="image/png,image/jpeg,image/webp" @change="handleSignatureFile($event)"
                               class="w-full text-xs text-slate-500 file:mr-2 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-bold file:bg-orange-50 file:text-orange-700 hover:file:bg-orange-100 cursor-pointer">
                        
                        <!-- Selected Signature Live Thumbnail Preview -->
                        <div x-show="expSignaturePreview" class="mt-2.5 p-2 rounded-xl bg-orange-50/70 border border-orange-200 flex items-center justify-between" x-cloak>
                            <div class="flex items-center gap-2.5">
                                <img :src="expSignaturePreview" alt="Signature Preview" class="h-9 max-w-[130px] object-contain border border-slate-200 bg-white rounded-lg p-1 shadow-2xs">
                                <div>
                                    <div class="text-[11px] font-bold text-slate-800 flex items-center gap-1">
                                        <span class="text-emerald-600 font-extrabold" x-show="!expSigUploading">✔</span>
                                        <span class="text-amber-600" x-show="expSigUploading">⏳</span>
                                        <span x-text="expSigStatus || 'Signature Attached'"></span>
                                    </div>
                                    <div class="text-[10px] text-slate-500">Will appear above Authorized Signatory</div>
                                </div>
                            </div>
                            <button type="button" @click="removeSignature()" class="text-xs font-bold text-rose-600 hover:text-rose-800 px-2 py-1 rounded-lg hover:bg-rose-100/60 transition-colors cursor-pointer">
                                ✕ Remove
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Digital Seal Checkbox (Feature 2: Digital Signature & Verification) -->
                <div class="flex items-center gap-2 pt-1">
                    <input type="checkbox" id="include_seal" value="1" x-model="expIncludeSeal"
                           class="w-4 h-4 text-orange-600 rounded border-slate-300 focus:ring-orange-500">
                    <label for="include_seal" class="text-xs text-slate-700 font-semibold cursor-pointer select-none">
                        Include Digital Approval & Verification mark on the letter
                    </label>
                </div>

                <!-- Action Buttons: Preview & Download (Feature 3: PDF Preview) -->
                <div class="flex items-center justify-end gap-3 pt-3 border-t border-slate-100">
                    <button type="button" @click="experienceLetterModal = false" 
                            class="px-4 py-2.5 rounded-xl text-xs font-semibold text-slate-600 hover:bg-slate-100 transition-colors">
                        Cancel
                    </button>

                    <button type="button" 
                            @click="submitExpLetter('preview')"
                            class="px-4 py-2.5 rounded-xl bg-slate-800 hover:bg-slate-900 text-white text-xs font-bold transition-all flex items-center gap-1.5 shadow-sm cursor-pointer">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                        Preview PDF
                    </button>

                    <button type="button" 
                            @click="submitExpLetter('download')"
                            class="px-5 py-2.5 rounded-xl bg-gradient-to-r from-orange-500 to-amber-600 hover:from-orange-600 hover:to-amber-700 text-white text-xs font-bold transition-all flex items-center gap-1.5 shadow-sm shadow-orange-500/25 cursor-pointer">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                        Download Experience Letter (PDF)
                    </button>
                </div>
            </form>
        </div>
    </div>

</div>
@endsection

