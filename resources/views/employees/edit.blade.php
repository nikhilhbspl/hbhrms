@extends('layouts.app')

@section('content')
<div class="max-w-5xl mx-auto space-y-6">

    <!-- Header & Navigation -->
    <div class="flex items-center justify-between">
        <div class="flex items-center gap-3">
            <a href="{{ route('employees.show', $employee) }}" class="p-2 rounded-xl bg-white border border-slate-200 text-slate-600 hover:bg-slate-50 transition-colors shadow-2xs">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
            </a>
            <div>
                <h1 class="text-xl sm:text-2xl font-extrabold text-slate-900 tracking-tight">Edit Employee Profile</h1>
                <p class="text-xs text-slate-500 mt-0.5">Update organizational credentials, contact channels, and employment status for {{ $employee->full_name }}.</p>
            </div>
        </div>

        <div class="flex items-center gap-2">
            <span class="font-mono text-xs font-bold px-2.5 py-1 rounded-lg bg-slate-100 text-slate-800 border border-slate-200">
                {{ $employee->employee_code }}
            </span>
        </div>
    </div>

    <!-- Validation Errors -->
    @if ($errors->any())
        <div class="p-5 rounded-2xl bg-rose-50 border border-rose-200 text-rose-800 text-xs">
            <div class="font-bold mb-1.5 flex items-center gap-2">
                <svg class="w-4 h-4 text-rose-600 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                <span>Please fix the following validation errors:</span>
            </div>
            <ul class="list-disc list-inside space-y-0.5 ml-2">
                @foreach ($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <!-- Form -->
    <form method="POST" action="{{ route('employees.update', $employee) }}" class="space-y-6">
        @csrf
        @method('PUT')

        <!-- SECTION 1: Organization & Role Placement -->
        <div class="bg-white rounded-3xl border border-slate-200/90 shadow-xs p-6 sm:p-8 space-y-5">
            <div class="flex items-center gap-2.5 pb-3 border-b border-slate-100">
                <div class="w-7 h-7 rounded-lg bg-blue-600 text-white flex items-center justify-center font-bold text-xs">1</div>
                <div>
                    <h2 class="text-sm font-bold text-slate-900">Organization & Role Placement</h2>
                    <p class="text-[11px] text-slate-500">Master-based department, role, and compensation.</p>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                <!-- Company (Read-only) -->
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1.5">Company / Tenant</label>
                    <input type="text" readonly value="{{ $employee->company?->name }}" 
                           class="w-full px-3.5 py-2.5 text-xs rounded-xl bg-slate-100 border border-slate-200 text-slate-700 font-semibold cursor-not-allowed">
                </div>

                <!-- Department Master Dropdown -->
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1.5">
                        Department <span class="text-rose-500">*</span>
                    </label>
                    <select name="department_id" required class="w-full px-3.5 py-2.5 text-xs rounded-xl bg-slate-50 border border-slate-200 focus:outline-hidden focus:ring-2 focus:ring-blue-500 text-slate-800 font-medium">
                        @foreach ($departments as $dept)
                            <option value="{{ $dept->id }}" {{ old('department_id', $employee->department_id) == $dept->id ? 'selected' : '' }}>
                                {{ $dept->name }} {{ $dept->code ? "({$dept->code})" : '' }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <!-- Role Master Dropdown -->
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1.5">
                        Role <span class="text-rose-500">*</span>
                    </label>
                    <select name="role_id" required class="w-full px-3.5 py-2.5 text-xs rounded-xl bg-slate-50 border border-slate-200 focus:outline-hidden focus:ring-2 focus:ring-blue-500 text-slate-800 font-medium">
                        @foreach ($roles ?? $designations as $role)
                            <option value="{{ $role->id }}" {{ old('role_id', $employee->role_id ?? $employee->designation_id) == $role->id ? 'selected' : '' }}>
                                {{ $role->name ?? $role->title }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <!-- Reporting Manager Dropdown (Scoped to Employee's Company) -->
                <div>
                    <label for="reporting_manager_id" class="block text-xs font-bold text-slate-700 mb-1.5">Reporting Manager</label>
                    <select name="reporting_manager_id" id="reporting_manager_id"
                            class="w-full px-3.5 py-2.5 text-xs rounded-xl bg-slate-50 border border-slate-200 focus:outline-hidden focus:ring-2 focus:ring-blue-500 text-slate-800 font-medium">
                        <option value="">-- Select Reporting Manager (Optional) --</option>
                        @foreach ($reportingManagers as $manager)
                            <option value="{{ $manager->user_id }}" {{ (string) old('reporting_manager_id', $employee->reporting_manager_id) === (string) $manager->user_id ? 'selected' : '' }}>
                                {{ $manager->full_name }} ({{ $manager->employee_code }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <!-- Date of Joining -->
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1.5">
                        Date of Joining <span class="text-rose-500">*</span>
                    </label>
                    <input type="date" name="date_of_joining" value="{{ old('date_of_joining', $employee->date_of_joining ? $employee->date_of_joining->format('Y-m-d') : '') }}" required
                           class="w-full px-3.5 py-2.5 text-xs rounded-xl bg-slate-50 border border-slate-200 focus:outline-hidden focus:ring-2 focus:ring-blue-500 text-slate-800 font-medium">
                </div>

                <!-- Employment Status -->
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1.5">
                        Employment Status <span class="text-rose-500">*</span>
                    </label>
                    <select name="employment_status" required class="w-full px-3.5 py-2.5 text-xs rounded-xl bg-slate-50 border border-slate-200 focus:outline-hidden focus:ring-2 focus:ring-blue-500 text-slate-800 font-medium">
                        <option value="probation" {{ old('employment_status', $employee->employment_status) === 'probation' ? 'selected' : '' }}>On Probation</option>
                        <option value="active" {{ old('employment_status', $employee->employment_status) === 'active' ? 'selected' : '' }}>Active</option>
                        <option value="confirmed" {{ old('employment_status', $employee->employment_status) === 'confirmed' ? 'selected' : '' }}>Confirmed</option>
                        <option value="notice_period" {{ old('employment_status', $employee->employment_status) === 'notice_period' ? 'selected' : '' }}>Notice Period</option>
                        <option value="resigned" {{ old('employment_status', $employee->employment_status) === 'resigned' ? 'selected' : '' }}>Resigned</option>
                        <option value="relieved" {{ old('employment_status', $employee->employment_status) === 'relieved' ? 'selected' : '' }}>Relieved</option>
                        <option value="terminated" {{ old('employment_status', $employee->employment_status) === 'terminated' ? 'selected' : '' }}>Terminated</option>
                    </select>
                </div>

                <!-- Employment Type -->
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1.5">Employment Type</label>
                    <select name="employment_type" class="w-full px-3.5 py-2.5 text-xs rounded-xl bg-slate-50 border border-slate-200 focus:outline-hidden focus:ring-2 focus:ring-blue-500 text-slate-800 font-medium">
                        <option value="full_time" {{ old('employment_type', $employee->employment_type) === 'full_time' ? 'selected' : '' }}>Full Time</option>
                        <option value="part_time" {{ old('employment_type', $employee->employment_type) === 'part_time' ? 'selected' : '' }}>Part Time</option>
                        <option value="contract" {{ old('employment_type', $employee->employment_type) === 'contract' ? 'selected' : '' }}>Contract</option>
                        <option value="internship" {{ old('employment_type', $employee->employment_type) === 'internship' ? 'selected' : '' }}>Internship</option>
                    </select>
                </div>

                <!-- Assigned Shop / Office Location (Scoped to Employee's Company) -->
                <div>
                    <label for="location_id" class="block text-xs font-bold text-slate-700 mb-1.5">
                        Assigned Location (Shop / Office)
                    </label>
                    <select name="location_id" id="location_id"
                            class="w-full px-3.5 py-2.5 text-xs rounded-xl bg-slate-50 border border-slate-200 focus:outline-hidden focus:ring-2 focus:ring-blue-500 text-slate-800 font-medium">
                        <option value="">-- Select Assigned Shop / Office --</option>
                        @foreach ($locations ?? [] as $loc)
                            <option value="{{ $loc->id }}" {{ (string) old('location_id', $employee->location_id) === (string) $loc->id ? 'selected' : '' }}>
                                {{ $loc->name }} {{ $loc->code ? "({$loc->code})" : '' }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <!-- Work Location -->
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1.5">Work Location (Display Label)</label>
                    <input type="text" name="work_location" value="{{ old('work_location', $employee->work_location) }}" placeholder="e.g. Headquarters"
                           class="w-full px-3.5 py-2.5 text-xs rounded-xl bg-slate-50 border border-slate-200 focus:outline-hidden focus:ring-2 focus:ring-blue-500 text-slate-800 font-medium">
                </div>

                <!-- Annual CTC -->
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1.5">
                        Annual CTC (₹ INR) <span class="text-rose-500">*</span>
                    </label>
                    <input type="number" step="0.01" name="ctc" value="{{ old('ctc', $employee->ctc) }}" required placeholder="e.g. 600000"
                           class="w-full px-3.5 py-2.5 text-xs rounded-xl bg-slate-50 border border-slate-200 focus:outline-hidden focus:ring-2 focus:ring-blue-500 text-slate-800 font-medium font-mono">
                </div>
            </div>
        </div>

        <!-- SECTION 2: Personal & Contact Information -->
        <div class="bg-white rounded-3xl border border-slate-200/90 shadow-xs p-6 sm:p-8 space-y-5">
            <div class="flex items-center gap-2.5 pb-3 border-b border-slate-100">
                <div class="w-7 h-7 rounded-lg bg-blue-600 text-white flex items-center justify-center font-bold text-xs">2</div>
                <div>
                    <h2 class="text-sm font-bold text-slate-900">Personal & Contact Information</h2>
                    <p class="text-[11px] text-slate-500">Contact details and addresses.</p>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1.5">
                        First Name <span class="text-rose-500">*</span>
                    </label>
                    <input type="text" name="first_name" value="{{ old('first_name', $employee->first_name) }}" required
                           class="w-full px-3.5 py-2.5 text-xs rounded-xl bg-slate-50 border border-slate-200 focus:outline-hidden focus:ring-2 focus:ring-blue-500 text-slate-800 font-medium">
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1.5">Last Name</label>
                    <input type="text" name="last_name" value="{{ old('last_name', $employee->last_name) }}"
                           class="w-full px-3.5 py-2.5 text-xs rounded-xl bg-slate-50 border border-slate-200 focus:outline-hidden focus:ring-2 focus:ring-blue-500 text-slate-800 font-medium">
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1.5">
                        Gender <span class="text-rose-500">*</span>
                    </label>
                    <select name="gender" required class="w-full px-3.5 py-2.5 text-xs rounded-xl bg-slate-50 border border-slate-200 focus:outline-hidden focus:ring-2 focus:ring-blue-500 text-slate-800 font-medium">
                        <option value="Male" {{ old('gender', $employee->gender) === 'Male' ? 'selected' : '' }}>Male</option>
                        <option value="Female" {{ old('gender', $employee->gender) === 'Female' ? 'selected' : '' }}>Female</option>
                        <option value="Other" {{ old('gender', $employee->gender) === 'Other' ? 'selected' : '' }}>Other</option>
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1.5">
                        Date of Birth <span class="text-rose-500">*</span>
                    </label>
                    <input type="date" name="date_of_birth" value="{{ old('date_of_birth', $employee->date_of_birth ? $employee->date_of_birth->format('Y-m-d') : '') }}" required
                           class="w-full px-3.5 py-2.5 text-xs rounded-xl bg-slate-50 border border-slate-200 focus:outline-hidden focus:ring-2 focus:ring-blue-500 text-slate-800 font-medium">
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1.5">
                        Official Work Email <span class="text-rose-500">*</span>
                    </label>
                    <input type="email" name="official_email" value="{{ old('official_email', $employee->official_email) }}" required
                           class="w-full px-3.5 py-2.5 text-xs rounded-xl bg-slate-50 border border-slate-200 focus:outline-hidden focus:ring-2 focus:ring-blue-500 text-slate-800 font-medium">
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1.5">Personal Email</label>
                    <input type="email" name="personal_email" value="{{ old('personal_email', $employee->personal_email) }}"
                           class="w-full px-3.5 py-2.5 text-xs rounded-xl bg-slate-50 border border-slate-200 focus:outline-hidden focus:ring-2 focus:ring-blue-500 text-slate-800 font-medium">
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1.5">
                        Mobile Number <span class="text-rose-500">*</span>
                    </label>
                    <input type="text" name="mobile" value="{{ old('mobile', $employee->mobile) }}" required
                           class="w-full px-3.5 py-2.5 text-xs rounded-xl bg-slate-50 border border-slate-200 focus:outline-hidden focus:ring-2 focus:ring-blue-500 text-slate-800 font-medium">
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1.5">Alternate Contact</label>
                    <input type="text" name="alternate_contact_number" value="{{ old('alternate_contact_number', $employee->alternate_contact_number) }}"
                           class="w-full px-3.5 py-2.5 text-xs rounded-xl bg-slate-50 border border-slate-200 focus:outline-hidden focus:ring-2 focus:ring-blue-500 text-slate-800 font-medium">
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1.5">
                        Highest Qualification <span class="text-rose-500">*</span>
                    </label>
                    <input type="text" name="highest_education" value="{{ old('highest_education', $employee->highest_education) }}" required
                           class="w-full px-3.5 py-2.5 text-xs rounded-xl bg-slate-50 border border-slate-200 focus:outline-hidden focus:ring-2 focus:ring-blue-500 text-slate-800 font-medium">
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 pt-2">
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1.5">
                        Current Address <span class="text-rose-500">*</span>
                    </label>
                    <textarea name="current_address" rows="3" required
                              class="w-full px-3.5 py-2.5 text-xs rounded-xl bg-slate-50 border border-slate-200 focus:outline-hidden focus:ring-2 focus:ring-blue-500 text-slate-800 font-medium">{{ old('current_address', $employee->current_address) }}</textarea>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1.5">
                        Permanent Address <span class="text-rose-500">*</span>
                    </label>
                    <textarea name="permanent_address" rows="3" required
                              class="w-full px-3.5 py-2.5 text-xs rounded-xl bg-slate-50 border border-slate-200 focus:outline-hidden focus:ring-2 focus:ring-blue-500 text-slate-800 font-medium">{{ old('permanent_address', $employee->permanent_address) }}</textarea>
                </div>
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1.5">Reference 2 Name / Contact</label>
                <input type="text" name="reference_2_name" value="{{ old('reference_2_name', $employee->reference_2_name) }}"
                       class="w-full px-3.5 py-2.5 text-xs rounded-xl bg-slate-50 border border-slate-200 focus:outline-hidden focus:ring-2 focus:ring-blue-500 text-slate-800 font-medium">
            </div>
        </div>

        <!-- SECTION 3: Emergency Nominee & Medical Details -->
        <div class="bg-white rounded-3xl border border-slate-200/90 shadow-xs p-6 sm:p-8 space-y-5">
            <div class="flex items-center gap-2.5 pb-3 border-b border-slate-100">
                <div class="w-7 h-7 rounded-lg bg-blue-600 text-white flex items-center justify-center font-bold text-xs">3</div>
                <div>
                    <h2 class="text-sm font-bold text-slate-900">Emergency Nominee & Medical Details</h2>
                    <p class="text-[11px] text-slate-500">Statutory next-of-kin nominee and fitness declaration.</p>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1.5">Nominee Full Name</label>
                    <input type="text" name="nominee_name" value="{{ old('nominee_name', $employee->nominee_name) }}"
                           class="w-full px-3.5 py-2.5 text-xs rounded-xl bg-slate-50 border border-slate-200 focus:outline-hidden focus:ring-2 focus:ring-blue-500 text-slate-800 font-medium">
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1.5">Nominee Relationship</label>
                    <input type="text" name="nominee_relationship" value="{{ old('nominee_relationship', $employee->nominee_relationship) }}"
                           class="w-full px-3.5 py-2.5 text-xs rounded-xl bg-slate-50 border border-slate-200 focus:outline-hidden focus:ring-2 focus:ring-blue-500 text-slate-800 font-medium">
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1.5">Nominee Contact Number</label>
                    <input type="text" name="nominee_contact_number" value="{{ old('nominee_contact_number', $employee->nominee_contact_number) }}"
                           class="w-full px-3.5 py-2.5 text-xs rounded-xl bg-slate-50 border border-slate-200 focus:outline-hidden focus:ring-2 focus:ring-blue-500 text-slate-800 font-medium">
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1.5">Nominee Residential Address</label>
                    <textarea name="nominee_address" rows="2"
                              class="w-full px-3.5 py-2.5 text-xs rounded-xl bg-slate-50 border border-slate-200 focus:outline-hidden focus:ring-2 focus:ring-blue-500 text-slate-800 font-medium">{{ old('nominee_address', $employee->nominee_address) }}</textarea>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1.5">Medical Declaration Notes</label>
                    <textarea name="medical_details" rows="2"
                              class="w-full px-3.5 py-2.5 text-xs rounded-xl bg-slate-50 border border-slate-200 focus:outline-hidden focus:ring-2 focus:ring-blue-500 text-slate-800 font-medium">{{ old('medical_details', $employee->medical_details) }}</textarea>
                </div>
            </div>
        </div>

        <!-- SECTION 4: Statutory & Banking Details -->
        <div class="bg-white rounded-3xl border border-slate-200/90 shadow-xs p-6 sm:p-8 space-y-5">
            <div class="flex items-center gap-2.5 pb-3 border-b border-slate-100">
                <div class="w-7 h-7 rounded-lg bg-blue-600 text-white flex items-center justify-center font-bold text-xs">4</div>
                <div>
                    <h2 class="text-sm font-bold text-slate-900">Statutory Identity & Banking Details</h2>
                    <p class="text-[11px] text-slate-500">Government identity and disbursement credentials.</p>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1.5">
                        Aadhaar Number <span class="text-rose-500">*</span>
                    </label>
                    <input type="text" name="aadhaar_number" value="{{ old('aadhaar_number', $employee->aadhaar_number) }}" required maxlength="16"
                           class="w-full px-3.5 py-2.5 text-xs rounded-xl bg-slate-50 border border-slate-200 focus:outline-hidden focus:ring-2 focus:ring-blue-500 text-slate-800 font-mono font-medium">
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1.5">PAN Number</label>
                    <input type="text" name="pan_number" value="{{ old('pan_number', $employee->pan_number) }}" maxlength="10"
                           class="w-full px-3.5 py-2.5 text-xs rounded-xl bg-slate-50 border border-slate-200 focus:outline-hidden focus:ring-2 focus:ring-blue-500 text-slate-800 font-mono font-bold uppercase">
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1.5">Bank Account Number</label>
                    <input type="text" name="bank_account_number" value="{{ old('bank_account_number', $employee->bank_account_number) }}"
                           class="w-full px-3.5 py-2.5 text-xs rounded-xl bg-slate-50 border border-slate-200 focus:outline-hidden focus:ring-2 focus:ring-blue-500 text-slate-800 font-mono">
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1.5">Bank IFSC Code</label>
                    <input type="text" name="bank_ifsc_code" value="{{ old('bank_ifsc_code', $employee->bank_ifsc_code) }}" maxlength="11"
                           class="w-full px-3.5 py-2.5 text-xs rounded-xl bg-slate-50 border border-slate-200 focus:outline-hidden focus:ring-2 focus:ring-blue-500 text-slate-800 font-mono font-bold uppercase">
                </div>
            </div>
        </div>

        <!-- Buttons -->
        <div class="flex items-center justify-end gap-3 pt-4">
            <a href="{{ route('employees.show', $employee) }}" class="px-5 py-2.5 rounded-xl border border-slate-200 text-slate-600 hover:bg-slate-50 text-xs font-bold transition-colors">
                Cancel
            </a>
            <button type="submit" class="px-6 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold shadow-sm shadow-blue-500/20 transition-all hover:scale-102 cursor-pointer">
                Save Changes
            </button>
        </div>
    </form>
</div>
@endsection

