@extends('layouts.app')

@section('content')
<div class="max-w-6xl mx-auto space-y-6" x-data="employeeProfilePage()">

    <!-- Top Header & Action Buttons -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div class="flex items-center gap-3">
            <a href="{{ route('employees.index') }}" class="p-2 rounded-xl bg-white border border-slate-200 text-slate-600 hover:bg-slate-50 transition-colors shadow-2xs">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
            </a>
            <div>
                <div class="flex items-center gap-2.5 flex-wrap">
                    <h1 class="text-xl sm:text-2xl font-extrabold text-slate-900 tracking-tight">{{ $employee->full_name }}</h1>
                    <span class="font-mono text-xs font-bold px-2.5 py-0.5 rounded-md bg-slate-100 text-slate-800 border border-slate-200">
                        {{ $employee->employee_code }}
                    </span>
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wider border {{ $employee->status_badge_classes }}">
                        {{ $employee->status_label }}
                    </span>
                </div>
                <p class="text-xs text-slate-500 mt-0.5">
                    Tenant: <span class="font-semibold text-slate-700">{{ $employee->company?->name }}</span> &bull; 
                    Department: <span class="font-semibold text-slate-700">{{ $employee->department_name }}</span> &bull; 
                    Role: <span class="font-semibold text-slate-700">{{ $employee->role_name }}</span>
                </p>
            </div>
        </div>

        <div class="flex items-center gap-2 flex-wrap">
            <!-- Download Joining Form PDF -->
            <a href="{{ route('employees.joining_form.download', $employee) }}" 
               class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-emerald-50 hover:bg-emerald-100 text-emerald-700 font-bold text-xs border border-emerald-200 transition-all shadow-2xs hover:scale-102">
                <svg class="w-4 h-4 text-emerald-600" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                </svg>
                <span>Download Joining Form</span>
            </a>

            <!-- Download All Documents ZIP -->
            <a href="{{ route('employees.documents.download_all', $employee) }}" 
               class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-white hover:bg-slate-50 text-slate-700 font-bold text-xs border border-slate-200 transition-all shadow-2xs">
                <svg class="w-4 h-4 text-slate-500" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                <span>Download Documents ZIP</span>
            </a>

            <!-- Change Status -->
            @can('employees.edit')
                <button type="button" @click="statusModal = true" 
                        class="px-3.5 py-2 rounded-xl bg-white border border-slate-200 text-slate-700 hover:bg-slate-50 font-bold text-xs transition-colors cursor-pointer shadow-2xs">
                    Change Status
                </button>

                <!-- Edit Employee -->
                <a href="{{ route('employees.edit', $employee) }}" 
                   class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-bold text-xs shadow-sm shadow-blue-500/20 transition-all hover:scale-102">
                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                    <span>Edit Profile</span>
                </a>
            @endcan
        </div>
    </div>

    <!-- Profile Overview Grid -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

        <!-- Column 1: Core Avatar & Employment Stats Card -->
        <div class="space-y-6">
            <!-- Profile Identity Card -->
            <div class="bg-white rounded-3xl border border-slate-200/90 shadow-xs p-6 text-center space-y-4">
                <div class="w-24 h-24 rounded-3xl bg-gradient-to-tr from-blue-600 to-indigo-500 text-white font-black text-3xl flex items-center justify-center mx-auto shadow-md shadow-blue-500/20">
                    {{ strtoupper(substr($employee->first_name, 0, 1)) }}{{ strtoupper(substr($employee->last_name, 0, 1)) }}
                </div>
                <div>
                    <h2 class="text-lg font-extrabold text-slate-900">{{ $employee->full_name }}</h2>
                    <p class="text-xs font-semibold text-blue-600">{{ $employee->role_name }}</p>
                    <p class="text-[11px] text-slate-400 mt-0.5">{{ $employee->department_name }} &bull; {{ $employee->company?->name }}</p>
                </div>

                <div class="pt-4 border-t border-slate-100 flex items-center justify-around text-center">
                    <div>
                        <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block">Employee ID</span>
                        <span class="text-xs font-mono font-bold text-slate-800">{{ $employee->employee_code }}</span>
                    </div>
                    <div class="w-px h-8 bg-slate-200"></div>
                    <div>
                        <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block">Joined Date</span>
                        <span class="text-xs font-bold text-slate-800">{{ $employee->date_of_joining ? $employee->date_of_joining->format('d M Y') : '—' }}</span>
                    </div>
                </div>
            </div>

            <!-- Employment Metadata Card -->
            <div class="bg-white rounded-3xl border border-slate-200/90 shadow-xs p-6 space-y-3">
                <h3 class="text-xs font-bold text-slate-400 uppercase tracking-wider">Employment Details</h3>
                <dl class="space-y-2.5 text-xs">
                    <div class="flex justify-between py-1 border-b border-slate-50">
                        <dt class="text-slate-500">Employment Type</dt>
                        <dd class="font-semibold text-slate-800">{{ ucwords(str_replace('_', ' ', $employee->employment_type ?? 'Full Time')) }}</dd>
                    </div>
                    <div class="flex justify-between py-1 border-b border-slate-50">
                        <dt class="text-slate-500">Assigned Location</dt>
                        <dd class="font-semibold text-slate-800 text-right">
                            @if ($employee->location)
                                {{ $employee->location->name }}
                                @if ($employee->location->code)
                                    <span class="text-[10px] font-mono text-slate-400">({{ $employee->location->code }})</span>
                                @endif
                            @else
                                <span class="text-slate-400">Not Assigned</span>
                            @endif
                        </dd>
                    </div>
                    <div class="flex justify-between py-1 border-b border-slate-50">
                        <dt class="text-slate-500">Work Location</dt>
                        <dd class="font-semibold text-slate-800">{{ $employee->work_location ?? 'Headquarters' }}</dd>
                    </div>
                    <div class="flex justify-between py-1 border-b border-slate-50">
                        <dt class="text-slate-500">Annual CTC</dt>
                        <dd class="font-mono font-bold text-slate-900">₹ {{ number_format((float) ($employee->ctc ?? 0), 2) }}</dd>
                    </div>
                    <div class="flex justify-between py-1 border-b border-slate-50">
                        <dt class="text-slate-500">Prior Experience</dt>
                        <dd class="font-semibold text-slate-800">{{ $employee->has_work_experience ? 'Experienced' : 'Fresher' }}</dd>
                    </div>
                    <div class="flex justify-between py-1">
                        <dt class="text-slate-500">Enrollment Date</dt>
                        <dd class="text-slate-700">{{ $employee->created_at->format('d M Y') }}</dd>
                    </div>
                </dl>
            </div>

            <!-- Biometric Face Profile Card -->
            <div class="bg-white rounded-3xl border border-slate-200/90 shadow-xs p-6 space-y-4">
                <div class="flex items-center justify-between">
                    <h3 class="text-xs font-bold text-slate-400 uppercase tracking-wider flex items-center gap-1.5">
                        <span>👤</span> Biometric Face Profile
                    </h3>
                    @if ($employee->hasActiveFaceProfile())
                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                            Active & Enrolled
                        </span>
                    @else
                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold bg-rose-50 text-rose-700 border border-rose-200">
                            Not Enrolled
                        </span>
                    @endif
                </div>

                @php $faceProfile = $employee->faceProfile; @endphp

                @if ($faceProfile)
                    @if ($faceProfile->sample_photo_path)
                        <div data-face-preview class="flex flex-col items-center p-3.5 rounded-2xl bg-slate-50 border border-slate-200/80 space-y-2">
                            <a href="{{ route('employees.face.photo', $employee) }}?v={{ $faceProfile->updated_at?->timestamp ?? $faceProfile->id }}"
                               target="_blank"
                               title="Open Enrolled Face Photo"
                               class="group relative block w-32 h-32 rounded-2xl overflow-hidden border-2 border-emerald-200 bg-white shadow-xs">
                                <img src="{{ route('employees.face.photo', $employee) }}?v={{ $faceProfile->updated_at?->timestamp ?? $faceProfile->id }}"
                                     alt="{{ $employee->full_name }} Biometric Face"
                                     onerror="this.closest('[data-face-preview]')?.classList.add('hidden')"
                                     class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-200">
                                <span class="absolute inset-x-0 bottom-0 bg-slate-900/65 text-white text-[10px] font-bold text-center py-0.5 opacity-0 group-hover:opacity-100 transition-opacity">
                                    View Full Image
                                </span>
                            </a>
                            <span class="text-[11px] font-semibold text-slate-500">Enrolled Biometric Face</span>
                        </div>
                    @endif

                    <div class="p-3.5 rounded-2xl bg-slate-50 border border-slate-200/80 space-y-2 text-xs">
                        <div class="flex justify-between">
                            <span class="text-slate-500">Quality Score:</span>
                            <span class="font-bold text-emerald-600 font-mono">{{ round($faceProfile->quality_score * 100, 1) }}% (High Fidelity)</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-slate-500">Model Topology:</span>
                            <span class="font-bold text-slate-800 font-mono text-[11px]">{{ $faceProfile->model_version }}</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-slate-500">Enrolled On:</span>
                            <span class="font-semibold text-slate-700">{{ $faceProfile->registered_at ? $faceProfile->registered_at->format('d M Y, h:i A') : '—' }}</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-slate-500">Registered By:</span>
                            <span class="font-semibold text-slate-700">{{ $faceProfile->registeredBy?->name ?? 'HR Admin' }}</span>
                        </div>
                    </div>
                @else
                    <div class="p-3.5 rounded-2xl bg-amber-50/70 border border-amber-200/80 text-xs text-amber-800 space-y-1">
                        <p class="font-bold">⚠️ Biometric Enrollment Required</p>
                        <p class="text-[11px] text-amber-700 leading-relaxed">
                            This employee cannot record Check In or Check Out punches at the desktop attendance kiosk until their face is registered.
                        </p>
                    </div>
                @endif

                <div class="space-y-2 pt-1">
                    @can('employees.edit')
                        <button type="button" @click="startEnrollWebcam()"
                                class="w-full py-2.5 px-4 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-bold text-xs shadow-sm shadow-blue-500/20 transition-all flex items-center justify-center gap-1.5 cursor-pointer">
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 13a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                            <span>{{ $employee->hasActiveFaceProfile() ? 'Re-enroll / Update Face' : 'Register Face via Webcam' }}</span>
                        </button>

                        @if ($employee->hasActiveFaceProfile())
                            <button type="button" @click="faceDeactivateModal = true"
                                    class="w-full py-2 px-3 rounded-xl bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 text-xs font-semibold transition-colors cursor-pointer">
                                Deactivate Face Profile
                            </button>
                        @endif
                    @endcan

                    <button type="button" @click="openFaceHistory()"
                            class="w-full py-2 px-3 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold transition-colors cursor-pointer flex items-center justify-center gap-1.5">
                        <svg class="w-3.5 h-3.5 text-slate-500" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        <span>View Verification Audit Log</span>
                    </button>
                </div>
            </div>
        </div>

        <!-- Column 2 & 3: Detailed Information Cards -->
        <div class="lg:col-span-2 space-y-6">

            <!-- Personal & Contact Credentials -->
            <div class="bg-white rounded-3xl border border-slate-200/90 shadow-xs p-6 sm:p-7 space-y-4">
                <h3 class="text-xs font-bold text-slate-400 uppercase tracking-wider">Personal & Contact Credentials</h3>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-xs">
                    <div>
                        <span class="text-slate-400 block text-[11px]">Official Email</span>
                        <span class="font-semibold text-slate-800">{{ $employee->official_email }}</span>
                    </div>
                    <div>
                        <span class="text-slate-400 block text-[11px]">Personal Email</span>
                        <span class="font-semibold text-slate-800">{{ $employee->personal_email ?: '—' }}</span>
                    </div>
                    <div>
                        <span class="text-slate-400 block text-[11px]">Primary Mobile</span>
                        <span class="font-mono font-semibold text-slate-800">{{ $employee->mobile }}</span>
                    </div>
                    <div>
                        <span class="text-slate-400 block text-[11px]">Alternate Contact</span>
                        <span class="font-mono font-semibold text-slate-800">{{ $employee->alternate_contact_number ?: '—' }}</span>
                    </div>
                    <div>
                        <span class="text-slate-400 block text-[11px]">Gender</span>
                        <span class="font-semibold text-slate-800">{{ $employee->gender ?: ($employee->candidate?->gender ?: '—') }}</span>
                    </div>
                    <div>
                        <span class="text-slate-400 block text-[11px]">Date of Birth</span>
                        <span class="font-semibold text-slate-800">
                            @php $dob = $employee->date_of_birth ?? $employee->candidate?->date_of_birth; @endphp
                            {{ $dob ? \Carbon\Carbon::parse($dob)->format('d M Y') : '—' }}
                        </span>
                    </div>
                    <div class="sm:col-span-2">
                        <span class="text-slate-400 block text-[11px]">Highest Education</span>
                        <span class="font-semibold text-slate-800">{{ $employee->highest_education ?: ($employee->candidate?->highest_education ?: '—') }}</span>
                    </div>
                    <div class="sm:col-span-2">
                        <span class="text-slate-400 block text-[11px]">Current Residential Address</span>
                        <span class="text-slate-800 leading-relaxed block">{{ $employee->current_address ?: ($employee->candidate?->current_address ?: '—') }}</span>
                    </div>
                    <div class="sm:col-span-2">
                        <span class="text-slate-400 block text-[11px]">Permanent Domicile Address</span>
                        <span class="text-slate-800 leading-relaxed block">{{ $employee->permanent_address ?: ($employee->candidate?->permanent_address ?: '—') }}</span>
                    </div>
                </div>
            </div>

            <!-- Statutory Numbers & Banking Details -->
            <div class="bg-white rounded-3xl border border-slate-200/90 shadow-xs p-6 sm:p-7 space-y-4">
                <h3 class="text-xs font-bold text-slate-400 uppercase tracking-wider">Statutory Identity & Banking</h3>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-xs">
                    <div>
                        <span class="text-slate-400 block text-[11px]">Masked Aadhaar Number</span>
                        <span class="font-mono font-bold text-slate-900">{{ $employee->masked_aadhaar }}</span>
                    </div>
                    <div>
                        <span class="text-slate-400 block text-[11px]">Masked PAN Number</span>
                        <span class="font-mono font-bold text-slate-900">{{ $employee->masked_pan }}</span>
                    </div>
                    <div>
                        <span class="text-slate-400 block text-[11px]">Salary Bank Account</span>
                        <span class="font-mono text-slate-800">
                            @if ($employee->bank_account_number)
                                {{ substr($employee->bank_account_number, 0, 4) }}****{{ substr($employee->bank_account_number, -4) }}
                            @else
                                —
                            @endif
                        </span>
                    </div>
                    <div>
                        <span class="text-slate-400 block text-[11px]">Bank IFSC Code</span>
                        <span class="font-mono font-bold text-slate-800">{{ $employee->bank_ifsc_code ?: '—' }}</span>
                    </div>
                </div>
            </div>

            <!-- Emergency Nominee & Medical Details -->
            <div class="bg-white rounded-3xl border border-slate-200/90 shadow-xs p-6 sm:p-7 space-y-4">
                <h3 class="text-xs font-bold text-slate-400 uppercase tracking-wider">Emergency Nominee & Medical Details</h3>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-xs">
                    <div>
                        <span class="text-slate-400 block text-[11px]">Nominee Name</span>
                        <span class="font-semibold text-slate-800">{{ $employee->nominee_name ?: ($employee->candidate?->nominee_name ?: '—') }}</span>
                    </div>
                    <div>
                        <span class="text-slate-400 block text-[11px]">Nominee Relationship</span>
                        <span class="font-semibold text-slate-800">{{ $employee->nominee_relationship ?: ($employee->candidate?->nominee_relationship ?: '—') }}</span>
                    </div>
                    <div>
                        <span class="text-slate-400 block text-[11px]">Nominee Contact</span>
                        <span class="font-mono font-semibold text-slate-800">{{ $employee->nominee_contact_number ?: ($employee->candidate?->nominee_contact_number ?: '—') }}</span>
                    </div>
                    <div>
                        <span class="text-slate-400 block text-[11px]">Nominee Address</span>
                        <span class="text-slate-800">{{ $employee->nominee_address ?: ($employee->candidate?->nominee_address ?: '—') }}</span>
                    </div>
                    @if ($employee->medical_details || ($employee->candidate && $employee->candidate->medical_details))
                        <div class="sm:col-span-2">
                            <span class="text-slate-400 block text-[11px]">Medical Declaration Notes</span>
                            <span class="text-slate-800 bg-amber-50/60 p-2.5 rounded-xl border border-amber-200/70 block mt-1">
                                {{ $employee->medical_details ?? $employee->candidate->medical_details }}
                            </span>
                        </div>
                    @endif
                </div>
            </div>

            <!-- Uploaded Documents Gallery -->
            <div class="bg-white rounded-3xl border border-slate-200/90 shadow-xs p-6 sm:p-7 space-y-4">
                <div class="flex items-center justify-between">
                    <h3 class="text-xs font-bold text-slate-400 uppercase tracking-wider">Uploaded Onboarding Documents</h3>
                    <a href="{{ route('employees.documents.download_all', $employee) }}" class="text-xs font-bold text-blue-600 hover:underline">
                        Download All (.zip)
                    </a>
                </div>

                @php $docs = $employee->candidate ? $employee->candidate->documents : collect(); @endphp
                @if ($docs->isNotEmpty())
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        @foreach ($docs as $doc)
                            <div class="p-3.5 rounded-2xl bg-slate-50 border border-slate-200 flex items-center justify-between">
                                <div class="min-w-0 pr-2">
                                    <h4 class="text-xs font-bold text-slate-800 truncate">{{ $doc->title }}</h4>
                                    <span class="text-[10px] text-slate-400 block">{{ $doc->file_name }}</span>
                                </div>
                                <div class="flex items-center gap-1.5 flex-shrink-0">
                                    <a href="{{ route('onboarding.documents.view', $doc) }}" target="_blank" class="px-2.5 py-1 text-[11px] font-bold rounded-lg bg-white border border-slate-200 text-slate-700 hover:bg-slate-100">
                                        View
                                    </a>
                                    <a href="{{ route('onboarding.documents.download', $doc) }}" class="px-2.5 py-1 text-[11px] font-bold rounded-lg bg-blue-50 border border-blue-200 text-blue-700 hover:bg-blue-100">
                                        Download
                                    </a>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @else
                    <div class="p-4 text-center text-xs text-slate-400 rounded-2xl bg-slate-50 border border-slate-200/80">
                        No physical document uploads linked to this employee profile.
                    </div>
                @endif
            </div>

            <!-- Danger Zone: Delete Employee -->
            @can('employees.delete')
                <div class="bg-white rounded-3xl border border-rose-200 shadow-xs p-6 space-y-3">
                    <h3 class="text-xs font-bold text-rose-600 uppercase tracking-wider">Danger Zone</h3>
                    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                        <div>
                            <h4 class="text-xs font-bold text-slate-900">Permanently Remove Employee</h4>
                            <p class="text-[11px] text-slate-500 mt-0.5">Delete this employee profile from active staff records.</p>
                        </div>
                        <form method="POST" action="{{ route('employees.destroy', $employee) }}" onsubmit="return confirm('Are you sure you want to delete employee {{ addslashes($employee->full_name) }}?');">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="px-4 py-2 rounded-xl bg-rose-50 text-rose-700 hover:bg-rose-100 border border-rose-200 text-xs font-bold transition-colors cursor-pointer whitespace-nowrap">
                                Delete Employee
                            </button>
                        </form>
                    </div>
                </div>
            @endcan

        </div>
    </div>

    <!-- Change Status Modal -->
    <div x-show="statusModal" x-cloak
         class="fixed inset-0 z-50 overflow-y-auto bg-slate-900/70 backdrop-blur-xs flex items-center justify-center p-4 sm:p-6"
         role="dialog" aria-modal="true">
        <div class="relative bg-white rounded-3xl max-w-md w-full p-6 shadow-2xl border border-slate-100 space-y-4 my-auto"
             @click.outside="statusModal = false">
            <form action="{{ route('employees.status.update', $employee) }}" method="POST">
                @csrf
                @method('PATCH')
                <div class="space-y-4">
                    <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                        <h3 class="text-base font-extrabold text-slate-900">Change Employment Status</h3>
                        <button type="button" @click="statusModal = false" class="text-slate-400 hover:text-slate-600 text-xl font-bold cursor-pointer">&times;</button>
                    </div>
                    <p class="text-xs text-slate-600">
                        Updating employment status for <strong class="text-slate-900">{{ $employee->full_name }}</strong>.
                    </p>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">New Employment Status</label>
                        <select name="status" x-model="activeStatus" class="w-full px-3.5 py-2.5 text-xs rounded-xl bg-slate-50 border border-slate-200 focus:outline-hidden focus:ring-2 focus:ring-blue-500 font-medium">
                            <option value="probation">On Probation</option>
                            <option value="active">Active</option>
                            <option value="confirmed">Confirmed</option>
                            <option value="notice_period">Notice Period</option>
                            <option value="resigned">Resigned</option>
                            <option value="relieved">Relieved</option>
                            <option value="terminated">Terminated</option>
                        </select>
                    </div>
                    <div class="pt-4 flex items-center justify-end gap-2 border-t border-slate-100">
                        <button type="button" @click="statusModal = false" class="px-4 py-2 text-xs font-semibold text-slate-600 hover:bg-slate-100 rounded-xl transition-colors cursor-pointer">
                            Cancel
                        </button>
                        <button type="submit" class="px-5 py-2 text-xs font-bold text-white bg-blue-600 hover:bg-blue-700 rounded-xl transition-colors shadow-xs cursor-pointer">
                            Update Status
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal 1: Face Biometric Enrollment via Webcam / Photo Upload -->
    <div x-show="faceRegisterModal" x-cloak
         class="fixed inset-0 z-50 overflow-y-auto bg-slate-900/80 backdrop-blur-md flex items-center justify-center p-4 sm:p-6"
         role="dialog" aria-modal="true">
        <div class="relative bg-white rounded-3xl max-w-lg w-full p-6 shadow-2xl border border-slate-200 space-y-4 my-auto"
             @click.outside="stopEnrollWebcam()">
            
            <!-- Header -->
            <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                <div>
                    <h3 class="text-base font-extrabold text-slate-900">Biometric Face Enrollment</h3>
                    <p class="text-xs text-slate-500">Register facial portrait for <strong class="text-slate-800">{{ $employee->full_name }}</strong></p>
                </div>
                <button type="button" @click="stopEnrollWebcam()" class="text-slate-400 hover:text-slate-600 text-xl font-bold cursor-pointer">&times;</button>
            </div>

            <!-- Mode Switcher Tabs (Webcam vs File Upload) -->
            <div class="flex items-center gap-1 bg-slate-100 p-1 rounded-2xl text-xs font-bold">
                <button type="button" @click="enrollMode = 'webcam'; startEnrollWebcam();"
                        :class="enrollMode === 'webcam' ? 'bg-white text-blue-600 shadow-xs' : 'text-slate-600 hover:text-slate-900'"
                        class="flex-1 py-1.5 rounded-xl transition-all flex items-center justify-center gap-1.5 cursor-pointer">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 10l4.553-2.276A1 1 0 0121 8.618v6.764a1 1 0 01-1.447.894L15 14M5 18h8a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v8a2 2 0 002 2z"/></svg>
                    <span>Live Webcam</span>
                </button>
                <button type="button" @click="enrollMode = 'upload'"
                        :class="enrollMode === 'upload' ? 'bg-white text-blue-600 shadow-xs' : 'text-slate-600 hover:text-slate-900'"
                        class="flex-1 py-1.5 rounded-xl transition-all flex items-center justify-center gap-1.5 cursor-pointer">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/></svg>
                    <span>Upload Portrait Photo</span>
                </button>
            </div>

            <!-- Alert messages -->
            <div x-show="enrollError" x-cloak class="p-3 rounded-xl bg-rose-50 border border-rose-200 text-rose-700 text-xs font-semibold flex items-center gap-2">
                <span>⚠️</span> <span x-text="enrollError"></span>
            </div>
            <div x-show="enrollSuccess" x-cloak class="p-3 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-700 text-xs font-semibold flex items-center gap-2">
                <span>✅</span> <span x-text="enrollSuccess"></span>
            </div>

            <!-- Viewfinder Mode 1: Live Webcam Feed -->
            <div x-show="enrollMode === 'webcam'">
                <div class="relative aspect-4/3 w-full rounded-2xl overflow-hidden bg-black border-2 border-slate-800 flex items-center justify-center">
                    <video x-ref="enrollVideo" autoplay playsinline muted class="w-full h-full object-cover transform -scale-x-100"></video>
                    <canvas x-ref="enrollCanvas" class="hidden" width="640" height="480"></canvas>

                    <!-- Oval Guide Overlay -->
                    <div class="absolute inset-0 pointer-events-none flex items-center justify-center">
                        <div class="w-44 h-60 border-2 border-dashed border-blue-400/80 rounded-[50%] flex items-center justify-center">
                            <span class="text-[10px] font-bold bg-slate-900/80 text-blue-300 px-2.5 py-1 rounded-full backdrop-blur-xs">Center Face Here</span>
                        </div>
                    </div>

                    <!-- Processing overlay -->
                    <div x-show="enrollLoading" x-cloak class="absolute inset-0 bg-slate-900/85 backdrop-blur-xs flex flex-col items-center justify-center p-6 text-center space-y-2">
                        <div class="w-10 h-10 border-3 border-blue-500 border-t-transparent rounded-full animate-spin"></div>
                        <span class="text-xs font-bold text-white" x-text="enrollStatusText"></span>
                    </div>
                </div>
            </div>

            <!-- Viewfinder Mode 2: File Upload -->
            <div x-show="enrollMode === 'upload'" class="space-y-3">
                <div class="relative aspect-4/3 w-full rounded-2xl overflow-hidden bg-slate-50 border-2 border-dashed border-slate-300 flex items-center justify-center text-center p-4">
                    <template x-if="selectedFilePreview">
                        <img :src="selectedFilePreview" alt="Face preview" class="w-full h-full object-cover rounded-xl">
                    </template>
                    <template x-if="!selectedFilePreview">
                        <div class="space-y-2">
                            <div class="w-12 h-12 rounded-2xl bg-blue-50 text-blue-600 flex items-center justify-center mx-auto text-xl">👤</div>
                            <div class="text-xs font-bold text-slate-700">Choose Face Portrait File</div>
                            <p class="text-[11px] text-slate-400">Supported formats: JPG, PNG (Clear frontal portrait)</p>
                        </div>
                    </template>
                </div>

                <input type="file" accept="image/*" @change="handleFileUpload($event)"
                       class="w-full text-xs text-slate-500 file:mr-3 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-bold file:bg-blue-50 file:text-blue-700 hover:file:bg-blue-100 cursor-pointer">
            </div>

            <div class="text-[11px] text-slate-500 flex items-center justify-between">
                <span>Direct gaze, ambient lighting & no sunglasses.</span>
                <span class="font-mono font-bold text-blue-600">ArcFace 512-d</span>
            </div>

            <!-- Footer actions -->
            <div class="pt-3 flex items-center justify-end gap-2 border-t border-slate-100">
                <button type="button" @click="stopEnrollWebcam()" class="px-4 py-2 text-xs font-semibold text-slate-600 hover:bg-slate-100 rounded-xl transition-colors cursor-pointer">
                    Cancel
                </button>
                <button type="button" @click="captureAndEnroll()" :disabled="enrollLoading"
                        class="px-5 py-2.5 text-xs font-bold text-white bg-blue-600 hover:bg-blue-700 rounded-xl transition-all shadow-md shadow-blue-500/20 flex items-center gap-1.5 cursor-pointer disabled:opacity-50">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 13a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                    <span x-text="enrollMode === 'upload' ? 'Upload & Enroll Face' : 'Capture & Enroll Face'"></span>
                </button>
            </div>
        </div>
    </div>

    <!-- Modal 2: Deactivate Face Profile -->
    <div x-show="faceDeactivateModal" x-cloak
         class="fixed inset-0 z-50 overflow-y-auto bg-slate-900/70 backdrop-blur-xs flex items-center justify-center p-4 sm:p-6"
         role="dialog" aria-modal="true">
        <div class="relative bg-white rounded-3xl max-w-md w-full p-6 shadow-2xl border border-slate-100 space-y-4 my-auto"
             @click.outside="faceDeactivateModal = false">
            <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                <h3 class="text-base font-extrabold text-slate-900">Deactivate Face Profile</h3>
                <button type="button" @click="faceDeactivateModal = false" class="text-slate-400 hover:text-slate-600 text-xl font-bold cursor-pointer">&times;</button>
            </div>

            <p class="text-xs text-slate-600">
                Deactivating face profile for <strong class="text-slate-900">{{ $employee->full_name }}</strong>. The employee will not be able to punch at attendance kiosks until a new face is enrolled.
            </p>

            <div x-show="deactivateError" x-cloak class="p-3 rounded-xl bg-rose-50 border border-rose-200 text-rose-700 text-xs font-semibold" x-text="deactivateError"></div>

            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1.5">Mandatory Audit Reason <span class="text-rose-500">*</span></label>
                <textarea x-model="deactivateReason" rows="3" required placeholder="e.g. Employee requested re-enrollment / facial appearance changed / profile compromised"
                          class="w-full px-3.5 py-2.5 text-xs rounded-xl bg-slate-50 border border-slate-200 focus:outline-hidden focus:ring-2 focus:ring-rose-500"></textarea>
            </div>

            <div class="pt-4 flex items-center justify-end gap-2 border-t border-slate-100">
                <button type="button" @click="faceDeactivateModal = false" class="px-4 py-2 text-xs font-semibold text-slate-600 hover:bg-slate-100 rounded-xl transition-colors cursor-pointer">
                    Cancel
                </button>
                <button type="button" @click="submitDeactivation()" :disabled="deactivateLoading"
                        class="px-5 py-2 text-xs font-bold text-white bg-rose-600 hover:bg-rose-700 rounded-xl transition-colors shadow-xs cursor-pointer disabled:opacity-50">
                    <span x-show="!deactivateLoading">Confirm Deactivation</span>
                    <span x-show="deactivateLoading" x-cloak>Processing...</span>
                </button>
            </div>
        </div>
    </div>

    <!-- Modal 3: Face Verification Audit History -->
    <div x-show="faceHistoryModal" x-cloak
         class="fixed inset-0 z-50 overflow-y-auto bg-slate-900/70 backdrop-blur-xs flex items-center justify-center p-4 sm:p-6"
         role="dialog" aria-modal="true">
        <div class="relative bg-white rounded-3xl max-w-2xl w-full p-6 shadow-2xl border border-slate-200 space-y-4 my-auto"
             @click.outside="faceHistoryModal = false">
            <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                <div>
                    <h3 class="text-base font-extrabold text-slate-900">Biometric Verification Audit Log</h3>
                    <p class="text-xs text-slate-500">Immutable biometric verification logs for <strong class="text-slate-800">{{ $employee->full_name }}</strong></p>
                </div>
                <button type="button" @click="faceHistoryModal = false" class="text-slate-400 hover:text-slate-600 text-xl font-bold cursor-pointer">&times;</button>
            </div>

            <div x-show="faceHistoryLoading" class="py-12 text-center">
                <div class="w-8 h-8 border-3 border-blue-500 border-t-transparent rounded-full animate-spin mx-auto mb-2"></div>
                <span class="text-xs font-semibold text-slate-500">Loading biometric audit trail...</span>
            </div>

            <div x-show="!faceHistoryLoading" class="max-h-96 overflow-y-auto rounded-2xl border border-slate-200">
                <table class="w-full text-left text-xs">
                    <thead class="bg-slate-50 border-b border-slate-200 text-slate-600 font-bold uppercase text-[10px]">
                        <tr>
                            <th class="py-2.5 px-3">Date & Time</th>
                            <th class="py-2.5 px-3">Action</th>
                            <th class="py-2.5 px-3">Status</th>
                            <th class="py-2.5 px-3">Match Score</th>
                            <th class="py-2.5 px-3">Liveness</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <template x-for="log in faceHistoryLogs" :key="log.id">
                            <tr class="hover:bg-slate-50/50">
                                <td class="py-2.5 px-3 font-medium text-slate-800" x-text="log.created_at"></td>
                                <td class="py-2.5 px-3 font-semibold text-slate-700" x-text="log.punch_type"></td>
                                <td class="py-2.5 px-3">
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold border"
                                          :class="log.status_badge_classes" x-text="log.status_label"></span>
                                </td>
                                <td class="py-2.5 px-3 font-mono font-bold" x-text="log.similarity_score"></td>
                                <td class="py-2.5 px-3 font-mono" x-text="log.is_liveness_verified ? 'Live (✓)' : 'Failed (✗)'"></td>
                            </tr>
                        </template>
                        <template x-if="faceHistoryLogs.length === 0">
                            <tr>
                                <td colspan="5" class="py-8 text-center text-slate-400">No biometric verification logs found.</td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>

            <div class="pt-2 flex justify-end">
                <button type="button" @click="faceHistoryModal = false" class="px-4 py-2 text-xs font-semibold text-slate-700 bg-slate-100 hover:bg-slate-200 rounded-xl cursor-pointer">
                    Close
                </button>
            </div>
        </div>
    </div>

</div>

<script>
function employeeProfilePage() {
    return {
        statusModal: false,
        activeStatus: '{{ $employee->employment_status }}',
        faceRegisterModal: false,
        faceDeactivateModal: false,
        faceHistoryModal: false,
        faceHistoryLoading: false,
        faceHistoryLogs: [],
        deactivateReason: '',
        deactivateLoading: false,
        deactivateError: '',
        enrollLoading: false,
        enrollStatusText: '',
        enrollError: '',
        enrollSuccess: '',
        enrollStream: null,
        enrollMode: 'webcam',
        selectedFilePreview: null,
        selectedFileBase64: null,

        startEnrollWebcam() {
            this.enrollError = '';
            this.enrollSuccess = '';
            this.faceRegisterModal = true;
            this.enrollMode = 'webcam';
            this.$nextTick(() => {
                const video = this.$refs.enrollVideo;
                if (!video) return;
                if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
                    this.enrollError = 'Webcam is not supported on this browser/device. Please use the Upload Photo option.';
                    return;
                }
                navigator.mediaDevices.getUserMedia({
                    video: { width: { ideal: 640 }, height: { ideal: 480 }, facingMode: 'user' },
                    audio: false
                }).then(stream => {
                    this.enrollStream = stream;
                    video.srcObject = stream;
                    video.play().catch(() => {});
                }).catch(err => {
                    let msg = 'Camera access denied or webcam device not found.';
                    if (err.name === 'NotAllowedError' || err.name === 'PermissionDeniedError') {
                        msg = 'Camera permission blocked. Click the camera icon in your address bar to allow camera access, or switch to photo upload.';
                    } else if (err.name === 'NotFoundError' || err.name === 'DevicesNotFoundError') {
                        msg = 'No webcam found. Please switch to the Upload Portrait Photo tab.';
                    } else if (err.name === 'NotReadableError' || err.name === 'TrackStartError') {
                        msg = 'Webcam is currently in use by another app or browser tab. Please close it and retry.';
                    }
                    this.enrollError = msg;
                });
            });
        },

        stopEnrollWebcam() {
            if (this.enrollStream) {
                this.enrollStream.getTracks().forEach(track => track.stop());
                this.enrollStream = null;
            }
            this.faceRegisterModal = false;
            this.enrollLoading = false;
            this.selectedFilePreview = null;
            this.selectedFileBase64 = null;
        },

        handleFileUpload(event) {
            const file = event.target.files ? event.target.files[0] : null;
            if (!file) return;
            if (!file.type.startsWith('image/')) {
                this.enrollError = 'Please select a valid image file (JPG or PNG).';
                return;
            }
            const reader = new FileReader();
            reader.onload = (e) => {
                this.selectedFilePreview = e.target.result;
                this.selectedFileBase64 = e.target.result;
                this.enrollError = '';
            };
            reader.readAsDataURL(file);
        },

        async captureAndEnroll() {
            this.enrollError = '';
            this.enrollSuccess = '';
            let photoBase64 = null;

            if (this.enrollMode === 'upload') {
                if (!this.selectedFileBase64) {
                    this.enrollError = 'Please choose a photo file to enroll.';
                    return;
                }
                photoBase64 = this.selectedFileBase64;
            } else {
                const video = this.$refs.enrollVideo;
                const canvas = this.$refs.enrollCanvas;
                if (!video || !canvas) {
                    this.enrollError = 'Webcam not initialized.';
                    return;
                }

                const ctx = canvas.getContext('2d');
                ctx.drawImage(video, 0, 0, canvas.width, canvas.height);
                photoBase64 = canvas.toDataURL('image/jpeg', 0.90);
            }

            if (!photoBase64 || photoBase64.length < 50) {
                this.enrollError = 'No valid photo captured. Please ensure webcam feed or select an image file.';
                return;
            }

            this.enrollLoading = true;
            this.enrollStatusText = 'Extracting 512-d biometric embedding & testing anti-spoofing liveness...';

            try {
                const res = await fetch('{{ route('employees.face.register', $employee) }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    },
                    body: JSON.stringify({ image_base64: photoBase64 })
                });

                const data = await res.json();
                this.enrollLoading = false;

                if (res.ok && data.success) {
                    this.enrollSuccess = data.message || 'Face profile registered successfully!';
                    setTimeout(() => {
                        this.stopEnrollWebcam();
                        window.location.reload();
                    }, 1200);
                } else {
                    this.enrollError = data.message || 'Biometric registration failed. Please ensure good lighting and face camera directly.';
                }
            } catch (e) {
                this.enrollLoading = false;
                this.enrollError = 'Connection error contacting face verification server.';
            }
        },

        async submitDeactivation() {
            if (!this.deactivateReason || this.deactivateReason.length < 5) {
                this.deactivateError = 'Please enter a valid reason (at least 5 characters).';
                return;
            }
            this.deactivateLoading = true;
            this.deactivateError = '';

            try {
                const res = await fetch('{{ route('employees.face.deactivate', $employee) }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    },
                    body: JSON.stringify({ reason: this.deactivateReason })
                });

                const data = await res.json();
                this.deactivateLoading = false;

                if (res.ok && data.success) {
                    this.faceDeactivateModal = false;
                    window.location.reload();
                } else {
                    this.deactivateError = data.message || 'Failed to deactivate face profile.';
                }
            } catch (e) {
                this.deactivateLoading = false;
                this.deactivateError = 'Network error while deactivating face profile.';
            }
        },

        async openFaceHistory() {
            this.faceHistoryModal = true;
            this.faceHistoryLoading = true;
            try {
                const res = await fetch('{{ route('employees.face.history', $employee) }}');
                const data = await res.json();
                this.faceHistoryLoading = false;
                if (data.success) {
                    this.faceHistoryLogs = data.logs || [];
                }
            } catch (e) {
                this.faceHistoryLoading = false;
            }
        }
    };
}
</script>
@endsection

