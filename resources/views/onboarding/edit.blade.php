@extends('layouts.app')

@section('content')
<div class="max-w-5xl mx-auto space-y-6 pb-12">

    <!-- Back button & Breadcrumb -->
    <div class="flex items-center justify-between">
        <a href="{{ route('onboarding.show', $candidate) }}" class="inline-flex items-center gap-1.5 text-xs font-bold text-slate-500 hover:text-blue-600 transition-colors">
            &larr; Back to Candidate Details
        </a>
        <span class="text-xs font-semibold text-slate-400">
            Candidate #{{ str_pad($candidate->id, 4, '0', STR_PAD_LEFT) }} • {{ $candidate->full_name }}
        </span>
    </div>

    <!-- Edit Form Card -->
    <div class="bg-white rounded-3xl p-6 sm:p-8 border border-slate-200/80 shadow-xs">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-5 border-b border-slate-100 mb-6">
            <div>
                <h1 class="text-xl font-extrabold text-slate-900 tracking-tight">Edit Candidate Details & Attachments</h1>
                <p class="text-xs text-slate-500 mt-1">
                    Update onboarding information, employment details, statutory records, and attachments for 
                    <strong class="text-slate-800">{{ $candidate->full_name }}</strong>.
                </p>
            </div>
            <span class="inline-flex items-center self-start sm:self-center px-3 py-1 rounded-full text-xs font-bold border {{ $candidate->status_badge_classes }}">
                {{ $candidate->status_label }}
            </span>
        </div>

        @if ($errors->any())
            <div class="p-4 rounded-2xl bg-rose-50 border border-rose-200 text-rose-800 text-xs mb-6">
                <span class="font-bold block mb-1">Please correct the following errors:</span>
                <ul class="list-disc pl-4 space-y-0.5">
                    @foreach ($errors->all() as $err)
                        <li>{{ $err }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form action="{{ route('onboarding.update', $candidate) }}" method="POST" enctype="multipart/form-data" class="space-y-8">
            @csrf
            @method('PUT')

            <!-- SECTION A: COMPANY & EMPLOYMENT DETAILS -->
            <div class="space-y-4">
                <div class="flex items-center justify-between pb-2 border-b border-slate-100">
                    <h3 class="text-xs font-bold uppercase tracking-wider text-slate-500 flex items-center gap-1.5">
                        <span>🏢</span> A. Company & Employment Details
                    </h3>
                    <span class="text-[11px] font-semibold text-slate-400">Organization & Role</span>
                </div>

                @php
                    $departmentsData = $departments->map(fn ($d) => [
                        'id' => $d->id,
                        'name' => $d->name,
                        'code' => $d->code,
                        'description' => $d->description,
                        'company_id' => $d->company_id,
                    ])->values();
                @endphp

                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                    <!-- Company -->
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Company <span class="text-rose-500">*</span></label>
                        <select name="company_id" 
                                id="company_id_select"
                                required 
                                @change="$dispatch('company-selected', $event.target.value)"
                                class="w-full px-3.5 py-2.5 text-xs rounded-xl bg-slate-50 border border-slate-200 text-slate-800 focus:outline-hidden focus:ring-2 focus:ring-blue-500">
                            @foreach ($companies as $comp)
                                <option value="{{ $comp->id }}" {{ old('company_id', $candidate->company_id) == $comp->id ? 'selected' : '' }}>
                                    {{ $comp->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <!-- Department (Searchable Dropdown) -->
                    <div class="relative" 
                         x-data="{
                             open: false,
                             search: '',
                             selectedId: '{{ old('department_id', $candidate->department_id) }}',
                             selectedCompanyId: '{{ old('company_id', $candidate->company_id) }}',
                             allDepartments: {{ Js::from($departmentsData) }},
                             
                             init() {
                                 window.addEventListener('company-selected', (e) => {
                                     const newCompId = e.detail;
                                     if (newCompId !== this.selectedCompanyId) {
                                         const currentDept = this.allDepartments.find(d => String(d.id) === String(this.selectedId));
                                         this.selectedCompanyId = newCompId;
                                         if (currentDept) {
                                             const matchingInNew = this.allDepartments.find(d => String(d.company_id) === String(newCompId) && d.name.toLowerCase() === currentDept.name.toLowerCase());
                                             if (matchingInNew) {
                                                 this.selectedId = String(matchingInNew.id);
                                             } else {
                                                 this.selectedId = '';
                                             }
                                         }
                                     }
                                 });
                             },
                             
                             get currentCompanyDepartments() {
                                 if (!this.selectedCompanyId) return this.allDepartments;
                                 const list = this.allDepartments.filter(d => String(d.company_id) === String(this.selectedCompanyId));
                                 return list.length > 0 ? list : this.allDepartments;
                             },
                             
                             get filteredDepartments() {
                                 const q = this.search.trim().toLowerCase();
                                 if (!q) return this.currentCompanyDepartments;
                                 return this.currentCompanyDepartments.filter(d => 
                                     (d.name && d.name.toLowerCase().includes(q)) ||
                                     (d.code && d.code.toLowerCase().includes(q)) ||
                                     (d.description && d.description.toLowerCase().includes(q))
                                 );
                             },
                             
                             get selectedDept() {
                                 return this.allDepartments.find(d => String(d.id) === String(this.selectedId)) || null;
                             },
                             
                             toggleDropdown() {
                                 this.open = !this.open;
                                 if (this.open) {
                                     this.search = '';
                                     this.$nextTick(() => {
                                         if (this.$refs.deptSearchInput) this.$refs.deptSearchInput.focus();
                                     });
                                 }
                             },
                             
                             selectDepartment(dept) {
                                 this.selectedId = dept ? String(dept.id) : '';
                                 this.open = false;
                                 this.search = '';
                             },
                             
                             clearSelection() {
                                 this.selectedId = '';
                                 this.search = '';
                             },
                             
                             selectFirstMatch() {
                                 if (this.filteredDepartments.length > 0) {
                                     this.selectDepartment(this.filteredDepartments[0]);
                                 }
                             }
                         }">
                        <label class="block text-xs font-bold text-slate-700 mb-1 flex items-center justify-between">
                            <span>Department</span>
                            <span class="text-[10px] font-normal text-slate-400">Searchable list</span>
                        </label>
                        
                        <!-- Hidden input submitted with the form -->
                        <input type="hidden" name="department_id" :value="selectedId">

                        <!-- Dropdown Trigger Button -->
                        <div @click="toggleDropdown()" 
                             class="w-full px-3.5 py-2.5 text-xs rounded-xl bg-slate-50 border border-slate-200 text-slate-800 flex items-center justify-between cursor-pointer hover:bg-slate-100/80 focus:outline-hidden focus:ring-2 focus:ring-blue-500 transition-all select-none shadow-2xs"
                             :class="{ 'ring-2 ring-blue-500 border-blue-500 bg-white': open }">
                            <div class="flex items-center gap-2 truncate pr-2">
                                <span class="text-slate-400 text-xs flex-shrink-0">🏢</span>
                                <template x-if="selectedDept">
                                    <div class="flex items-center gap-1.5 truncate">
                                        <span class="font-extrabold text-slate-900 truncate" x-text="selectedDept.name"></span>
                                        <span x-show="selectedDept.code" class="px-1.5 py-0.2 rounded text-[9px] font-bold bg-blue-100 text-blue-700 uppercase flex-shrink-0" x-text="selectedDept.code"></span>
                                    </div>
                                </template>
                                <template x-if="!selectedDept">
                                    <span class="text-slate-400 font-medium">No Department Assigned</span>
                                </template>
                            </div>

                            <div class="flex items-center gap-1.5 flex-shrink-0 text-slate-400">
                                <button type="button" 
                                        x-show="selectedId" 
                                        @click.stop="clearSelection()" 
                                        title="Clear selection"
                                        class="hover:text-rose-500 p-0.5 rounded-md hover:bg-slate-200/60 transition-colors text-xs font-bold">
                                    &times;
                                </button>
                                <svg class="w-4 h-4 transition-transform duration-200" :class="{ 'rotate-180': open }" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path>
                                </svg>
                            </div>
                        </div>

                        <!-- Dropdown Panel -->
                        <div x-show="open" 
                             x-transition:enter="transition ease-out duration-100"
                             x-transition:enter-start="transform opacity-0 scale-95"
                             x-transition:enter-end="transform opacity-100 scale-100"
                             x-transition:leave="transition ease-in duration-75"
                             x-transition:leave-start="transform opacity-100 scale-100"
                             x-transition:leave-end="transform opacity-0 scale-95"
                             @click.outside="open = false"
                             @keydown.escape.window="open = false"
                             x-cloak
                             class="absolute left-0 right-0 top-full mt-1.5 z-50 bg-white rounded-2xl shadow-xl border border-slate-200/90 overflow-hidden min-w-[280px]">
                            
                            <!-- Search Bar Header -->
                            <div class="p-2.5 border-b border-slate-100 bg-slate-50/70">
                                <div class="relative">
                                    <span class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-slate-400 text-xs">
                                        🔍
                                    </span>
                                    <input type="text" 
                                           x-model="search" 
                                           x-ref="deptSearchInput" 
                                           @keydown.enter.prevent="selectFirstMatch()"
                                           placeholder="Search department (e.g. Sales, HR, Accounts)..." 
                                           class="w-full pl-8 pr-7 py-1.5 text-xs rounded-xl bg-white border border-slate-200 text-slate-800 focus:outline-hidden focus:ring-2 focus:ring-blue-500 placeholder-slate-400">
                                    <button type="button" 
                                            x-show="search.length > 0" 
                                            @click="search = ''; $refs.deptSearchInput.focus()" 
                                            class="absolute inset-y-0 right-0 pr-2.5 flex items-center text-slate-400 hover:text-slate-600 text-xs">
                                        &times;
                                    </button>
                                </div>
                                <div class="flex items-center justify-between text-[10px] text-slate-400 px-1 mt-1.5">
                                    <span x-text="filteredDepartments.length + ' departments available'"></span>
                                    <span x-show="search">Press Enter to select</span>
                                </div>
                            </div>

                            <!-- Options List -->
                            <div class="max-h-60 overflow-y-auto p-1.5 space-y-0.5 divide-y divide-slate-50">
                                <!-- Option 0: No Department -->
                                <button type="button" 
                                        @click="selectDepartment(null)" 
                                        class="w-full text-left px-3 py-2 rounded-xl text-xs flex items-center justify-between transition-colors cursor-pointer"
                                        :class="!selectedId ? 'bg-blue-50 text-blue-700 font-bold' : 'text-slate-600 hover:bg-slate-50'">
                                    <div class="flex items-center gap-2">
                                        <span class="text-slate-400 text-xs">∅</span>
                                        <span>No Department Assigned</span>
                                    </div>
                                    <span x-show="!selectedId" class="text-blue-600 font-bold">✓</span>
                                </button>

                                <!-- Department List -->
                                <template x-for="dept in filteredDepartments" :key="dept.id">
                                    <button type="button" 
                                            @click="selectDepartment(dept)" 
                                            class="w-full text-left px-3 py-2 rounded-xl text-xs flex items-center justify-between transition-colors group cursor-pointer"
                                            :class="String(selectedId) === String(dept.id) ? 'bg-blue-50 text-blue-900 font-bold' : 'text-slate-700 hover:bg-slate-50'">
                                        <div class="pr-2 min-w-0">
                                            <div class="flex items-center gap-1.5">
                                                <span class="truncate" x-text="dept.name"></span>
                                                <span x-show="dept.code" 
                                                      class="px-1.5 py-0.2 rounded text-[9px] font-bold tracking-wider uppercase flex-shrink-0"
                                                      :class="String(selectedId) === String(dept.id) ? 'bg-blue-200 text-blue-800' : 'bg-slate-100 text-slate-500 group-hover:bg-slate-200'"
                                                      x-text="dept.code"></span>
                                            </div>
                                            <div x-show="dept.description" class="text-[10px] text-slate-400 font-normal truncate mt-0.5" x-text="dept.description"></div>
                                        </div>
                                        <span x-show="String(selectedId) === String(dept.id)" class="text-blue-600 font-extrabold flex-shrink-0 text-sm">✓</span>
                                    </button>
                                </template>

                                <!-- Empty Search State -->
                                <div x-show="filteredDepartments.length === 0" class="py-6 text-center text-xs text-slate-400">
                                    <span class="block text-lg mb-1">🔍</span>
                                    No departments found matching "<span class="font-bold text-slate-600" x-text="search"></span>"
                                </div>
                            </div>
                        </div>

                        <!-- Fallback for no-JS environments -->
                        <noscript>
                            <select name="department_id" class="w-full px-3.5 py-2.5 text-xs rounded-xl bg-slate-50 border border-slate-200 text-slate-800">
                                <option value="">No Department Assigned</option>
                                @foreach ($departments as $dept)
                                    <option value="{{ $dept->id }}" {{ old('department_id', $candidate->department_id) == $dept->id ? 'selected' : '' }}>
                                        {{ $dept->name }}
                                    </option>
                                @endforeach
                            </select>
                        </noscript>
                    </div>

                    <!-- Role (Master-based) -->
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Role <span class="text-rose-500">*</span></label>
                        <select name="role_id" required 
                                class="w-full px-3.5 py-2.5 text-xs rounded-xl bg-slate-50 border border-slate-200 text-slate-800 focus:outline-hidden focus:ring-2 focus:ring-blue-500 font-medium">
                            <option value="">-- Select Role from Master --</option>
                            @foreach ($roles ?? $designations as $role)
                                <option value="{{ $role->id }}" 
                                        {{ (string)old('role_id', $candidate->role_id ?? $candidate->designation_id) === (string)$role->id || ($candidate->role_name === ($role->name ?? $role->title)) ? 'selected' : '' }}>
                                    {{ $role->name ?? $role->title }}
                                </option>
                            @endforeach
                        </select>
                        <input type="hidden" name="role" value="{{ old('role', $candidate->role_name) }}">
                        <span class="text-[10px] text-slate-400 mt-1 block">Configured via Role Master.</span>
                    </div>

                    <!-- Employment Type -->
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Employment Type <span class="text-rose-500">*</span></label>
                        @php
                            $currentEmpType = strtolower(str_replace(' ', '_', old('employment_type', $candidate->employment_type ?? 'full_time')));
                        @endphp
                        <select name="employment_type" required class="w-full px-3.5 py-2.5 text-xs rounded-xl bg-slate-50 border border-slate-200 text-slate-800 focus:outline-hidden focus:ring-2 focus:ring-blue-500">
                            <option value="full_time" {{ in_array($currentEmpType, ['full_time', 'full time']) ? 'selected' : '' }}>Full Time</option>
                            <option value="part_time" {{ in_array($currentEmpType, ['part_time', 'part time']) ? 'selected' : '' }}>Part Time</option>
                            <option value="contract" {{ $currentEmpType === 'contract' ? 'selected' : '' }}>Contract</option>
                            <option value="internship" {{ $currentEmpType === 'internship' ? 'selected' : '' }}>Internship</option>
                        </select>
                    </div>

                    <!-- Work Location -->
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Work Location</label>
                        <input type="text" name="work_location" value="{{ old('work_location', $candidate->work_location ?: 'Headquarters') }}" 
                               placeholder="e.g. Pune, Mumbai, Remote"
                               class="w-full px-3.5 py-2.5 text-xs rounded-xl bg-slate-50 border border-slate-200 text-slate-800 focus:outline-hidden focus:ring-2 focus:ring-blue-500">
                    </div>

                    <!-- Onboarding Status -->
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Onboarding Status <span class="text-rose-500">*</span></label>
                        <select name="onboarding_status" required class="w-full px-3.5 py-2.5 text-xs rounded-xl bg-slate-50 border border-slate-200 text-slate-800 font-bold focus:outline-hidden focus:ring-2 focus:ring-blue-500">
                            @foreach ([
                                'draft' => 'Draft',
                                'invited' => 'Invited',
                                'form_opened' => 'Form Opened',
                                'submitted' => 'Submitted',
                                'documents_pending' => 'Documents Pending',
                                'under_review' => 'Under Review',
                                'approved' => 'Approved',
                                'rejected' => 'Rejected',
                                'joined' => 'Joined / Converted'
                            ] as $val => $lbl)
                                <option value="{{ $val }}" {{ old('onboarding_status', $candidate->onboarding_status) === $val ? 'selected' : '' }}>
                                    {{ $lbl }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <!-- Tentative Joining Date -->
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Tentative Joining Date</label>
                        <input type="date" name="tentative_joining_date" 
                               value="{{ old('tentative_joining_date', $candidate->tentative_joining_date ? $candidate->tentative_joining_date->format('Y-m-d') : '') }}" 
                               class="w-full px-3.5 py-2.5 text-xs rounded-xl bg-slate-50 border border-slate-200 text-slate-800 focus:outline-hidden focus:ring-2 focus:ring-blue-500">
                    </div>

                    <!-- Actual Joining Date -->
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Actual Joining Date</label>
                        <input type="date" name="actual_joining_date" 
                               value="{{ old('actual_joining_date', $candidate->actual_joining_date ? $candidate->actual_joining_date->format('Y-m-d') : '') }}" 
                               class="w-full px-3.5 py-2.5 text-xs rounded-xl bg-slate-50 border border-slate-200 text-slate-800 focus:outline-hidden focus:ring-2 focus:ring-blue-500">
                    </div>

                    <!-- Previous Work Experience -->
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Experience Status</label>
                        <select name="has_work_experience" class="w-full px-3.5 py-2.5 text-xs rounded-xl bg-slate-50 border border-slate-200 text-slate-800 focus:outline-hidden focus:ring-2 focus:ring-blue-500">
                            <option value="0" {{ old('has_work_experience', $candidate->has_work_experience) ? '' : 'selected' }}>Fresher / Entry Level</option>
                            <option value="1" {{ old('has_work_experience', $candidate->has_work_experience) ? 'selected' : '' }}>Experienced Professional</option>
                        </select>
                    </div>

                    <!-- Expected CTC -->
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Expected CTC (₹ / Annum)</label>
                        <input type="number" step="0.01" name="expected_ctc" value="{{ old('expected_ctc', $candidate->expected_ctc) }}" 
                               placeholder="e.g. 600000"
                               class="w-full px-3.5 py-2.5 text-xs rounded-xl bg-slate-50 border border-slate-200 text-slate-800 font-mono focus:outline-hidden focus:ring-2 focus:ring-blue-500">
                    </div>

                    <!-- Offered CTC -->
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Offered CTC (₹ / Annum)</label>
                        <input type="number" step="0.01" name="offered_ctc" value="{{ old('offered_ctc', $candidate->offered_ctc) }}" 
                               placeholder="e.g. 650000"
                               class="w-full px-3.5 py-2.5 text-xs rounded-xl bg-slate-50 border border-slate-200 text-slate-800 font-mono focus:outline-hidden focus:ring-2 focus:ring-blue-500">
                    </div>

                    <!-- Internal Notes -->
                    <div class="sm:col-span-2 lg:col-span-3">
                        <label class="block text-xs font-bold text-slate-700 mb-1">Internal HR Notes & Remarks</label>
                        <textarea name="internal_notes" rows="2" placeholder="Private internal HR comments..."
                                  class="w-full px-3.5 py-2.5 text-xs rounded-xl bg-slate-50 border border-slate-200 text-slate-800 focus:outline-hidden focus:ring-2 focus:ring-blue-500">{{ old('internal_notes', $candidate->internal_notes) }}</textarea>
                    </div>
                </div>
            </div>

            <!-- SECTION B: PERSONAL & CONTACT DETAILS -->
            <div class="space-y-4 pt-4 border-t border-slate-100">
                <div class="flex items-center justify-between pb-2 border-b border-slate-100">
                    <h3 class="text-xs font-bold uppercase tracking-wider text-slate-500 flex items-center gap-1.5">
                        <span>👤</span> B. Personal & Contact Details
                    </h3>
                    <span class="text-[11px] font-semibold text-slate-400">Employee Demographics</span>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">First Name <span class="text-rose-500">*</span></label>
                        <input type="text" name="first_name" required value="{{ old('first_name', $candidate->first_name) }}" 
                               class="w-full px-3.5 py-2.5 text-xs rounded-xl bg-slate-50 border border-slate-200 text-slate-800 focus:outline-hidden focus:ring-2 focus:ring-blue-500">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Last Name</label>
                        <input type="text" name="last_name" value="{{ old('last_name', $candidate->last_name) }}" 
                               class="w-full px-3.5 py-2.5 text-xs rounded-xl bg-slate-50 border border-slate-200 text-slate-800 focus:outline-hidden focus:ring-2 focus:ring-blue-500">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Mobile Number <span class="text-rose-500">*</span></label>
                        <input type="text" name="mobile" required value="{{ old('mobile', $candidate->mobile) }}" 
                               class="w-full px-3.5 py-2.5 text-xs rounded-xl bg-slate-50 border border-slate-200 text-slate-800 focus:outline-hidden focus:ring-2 focus:ring-blue-500">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Alternate Contact Number</label>
                        <input type="text" name="alternate_contact_number" value="{{ old('alternate_contact_number', $candidate->alternate_contact_number) }}" 
                               placeholder="e.g. +91 98765 01234"
                               class="w-full px-3.5 py-2.5 text-xs rounded-xl bg-slate-50 border border-slate-200 text-slate-800 focus:outline-hidden focus:ring-2 focus:ring-blue-500">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Email ID <span class="text-rose-500">*</span></label>
                        <input type="email" name="email" required value="{{ old('email', $candidate->email) }}" 
                               class="w-full px-3.5 py-2.5 text-xs rounded-xl bg-slate-50 border border-slate-200 text-slate-800 focus:outline-hidden focus:ring-2 focus:ring-blue-500">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Date of Birth</label>
                        <input type="date" name="date_of_birth" value="{{ old('date_of_birth', $candidate->date_of_birth ? $candidate->date_of_birth->format('Y-m-d') : '') }}" 
                               class="w-full px-3.5 py-2.5 text-xs rounded-xl bg-slate-50 border border-slate-200 text-slate-800 focus:outline-hidden focus:ring-2 focus:ring-blue-500">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Gender</label>
                        <select name="gender" class="w-full px-3.5 py-2.5 text-xs rounded-xl bg-slate-50 border border-slate-200 text-slate-800 focus:outline-hidden focus:ring-2 focus:ring-blue-500">
                            <option value="">Select Gender</option>
                            <option value="Male" {{ old('gender', $candidate->gender) === 'Male' ? 'selected' : '' }}>Male</option>
                            <option value="Female" {{ old('gender', $candidate->gender) === 'Female' ? 'selected' : '' }}>Female</option>
                            <option value="Other" {{ old('gender', $candidate->gender) === 'Other' ? 'selected' : '' }}>Other</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Highest Education</label>
                        <input type="text" name="highest_education" value="{{ old('highest_education', $candidate->highest_education) }}" 
                               class="w-full px-3.5 py-2.5 text-xs rounded-xl bg-slate-50 border border-slate-200 text-slate-800 focus:outline-hidden focus:ring-2 focus:ring-blue-500">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Reference Name</label>
                        <input type="text" name="reference_2_name" value="{{ old('reference_2_name', $candidate->reference_2_name) }}" 
                               placeholder="Reference person full name"
                               class="w-full px-3.5 py-2.5 text-xs rounded-xl bg-slate-50 border border-slate-200 text-slate-800 focus:outline-hidden focus:ring-2 focus:ring-blue-500">
                    </div>

                    <div class="sm:col-span-2 lg:col-span-3">
                        <label class="block text-xs font-bold text-slate-700 mb-1">Current Residential Address</label>
                        <textarea name="current_address" rows="2" 
                                  class="w-full px-3.5 py-2.5 text-xs rounded-xl bg-slate-50 border border-slate-200 text-slate-800 focus:outline-hidden focus:ring-2 focus:ring-blue-500">{{ old('current_address', $candidate->current_address) }}</textarea>
                    </div>

                    <div class="sm:col-span-2 lg:col-span-3">
                        <label class="block text-xs font-bold text-slate-700 mb-1">Permanent Address</label>
                        <textarea name="permanent_address" rows="2" 
                                  class="w-full px-3.5 py-2.5 text-xs rounded-xl bg-slate-50 border border-slate-200 text-slate-800 focus:outline-hidden focus:ring-2 focus:ring-blue-500">{{ old('permanent_address', $candidate->permanent_address) }}</textarea>
                    </div>

                    <div class="sm:col-span-2 lg:col-span-3 p-4 rounded-2xl bg-amber-50/70 border border-amber-200">
                        <label class="block text-xs font-bold text-amber-900 mb-1 flex items-center gap-1.5">
                            <span>🩺</span> Medical Details (Mandatory for SAPARITO HOSPITALITY SERVICES)
                        </label>
                        <textarea name="medical_details" rows="2" 
                                  placeholder="Health declarations, allergies, or physical fitness records..."
                                  class="w-full px-3.5 py-2 text-xs rounded-xl bg-white border border-amber-200 text-slate-800 focus:outline-hidden focus:ring-2 focus:ring-amber-500">{{ old('medical_details', $candidate->medical_details) }}</textarea>
                    </div>
                </div>
            </div>

            <!-- SECTION C: NOMINEE DETAILS -->
            <div class="space-y-4 pt-4 border-t border-slate-100">
                <div class="flex items-center justify-between pb-2 border-b border-slate-100">
                    <h3 class="text-xs font-bold uppercase tracking-wider text-slate-500 flex items-center gap-1.5">
                        <span>🤝</span> C. Nominee Details (Statutory & Emergency)
                    </h3>
                    <span class="text-[11px] font-semibold text-slate-400">Beneficiary Information</span>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Nominee Full Name</label>
                        <input type="text" name="nominee_name" value="{{ old('nominee_name', $candidate->nominee_name) }}" 
                               class="w-full px-3.5 py-2.5 text-xs rounded-xl bg-slate-50 border border-slate-200 text-slate-800 focus:outline-hidden focus:ring-2 focus:ring-blue-500">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Relationship with Employee</label>
                        <select name="nominee_relationship" class="w-full px-3.5 py-2.5 text-xs rounded-xl bg-slate-50 border border-slate-200 text-slate-800 focus:outline-hidden focus:ring-2 focus:ring-blue-500">
                            <option value="">Select Relationship</option>
                            @foreach (['Spouse', 'Father', 'Mother', 'Son', 'Daughter', 'Brother', 'Sister', 'Guardian', 'Other'] as $rel)
                                <option value="{{ $rel }}" {{ old('nominee_relationship', $candidate->nominee_relationship) === $rel ? 'selected' : '' }}>{{ $rel }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Nominee Contact Number</label>
                        <input type="text" name="nominee_contact_number" value="{{ old('nominee_contact_number', $candidate->nominee_contact_number) }}" 
                               placeholder="e.g. +91 98765 01234"
                               class="w-full px-3.5 py-2.5 text-xs rounded-xl bg-slate-50 border border-slate-200 text-slate-800 focus:outline-hidden focus:ring-2 focus:ring-blue-500">
                    </div>

                    <div class="sm:col-span-2 lg:col-span-3">
                        <label class="block text-xs font-bold text-slate-700 mb-1">Nominee Address</label>
                        <textarea name="nominee_address" rows="2" 
                                  class="w-full px-3.5 py-2.5 text-xs rounded-xl bg-slate-50 border border-slate-200 text-slate-800 focus:outline-hidden focus:ring-2 focus:ring-blue-500">{{ old('nominee_address', $candidate->nominee_address) }}</textarea>
                    </div>
                </div>
            </div>

            <!-- SECTION D: NATIONAL IDENTIFICATION NUMBERS -->
            <div class="space-y-4 pt-4 border-t border-slate-100">
                <div class="flex items-center justify-between pb-2 border-b border-slate-100">
                    <h3 class="text-xs font-bold uppercase tracking-wider text-slate-500 flex items-center gap-1.5">
                        <span>🔒</span> D. National Identification Numbers (Encrypted)
                    </h3>
                    <span class="text-[11px] font-semibold text-slate-400">Statutory Tax & Identity IDs</span>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Aadhaar Card Number (12 Digits)</label>
                        <input type="text" name="aadhaar_number" value="{{ old('aadhaar_number', $candidate->aadhaar_number) }}" 
                               placeholder="1234 5678 9012"
                               class="w-full px-3.5 py-2.5 text-xs rounded-xl bg-slate-50 border border-slate-200 text-slate-800 font-mono focus:outline-hidden focus:ring-2 focus:ring-blue-500">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">PAN Card Number</label>
                        <input type="text" name="pan_number" value="{{ old('pan_number', $candidate->pan_number) }}" 
                               placeholder="ABCDE1234F"
                               class="w-full px-3.5 py-2.5 text-xs rounded-xl bg-slate-50 border border-slate-200 text-slate-800 font-mono uppercase focus:outline-hidden focus:ring-2 focus:ring-blue-500">
                    </div>
                </div>
            </div>

            <!-- SECTION E: ATTACHMENTS & UPLOADED DOCUMENTS -->
            @php
                $docDefinitions = [
                    'passport_photo' => [
                        'title' => 'Passport Size Photograph',
                        'mandatory' => true,
                        'accept' => 'image/png,image/jpeg,image/jpg',
                        'hint' => 'Accepted formats: JPG, JPEG, PNG. Max 5MB.',
                        'is_image' => true,
                    ],
                    'digital_signature' => [
                        'title' => 'Digital Signature',
                        'mandatory' => true,
                        'accept' => 'image/png,image/jpeg,image/jpg',
                        'hint' => 'Accepted formats: JPG, JPEG, PNG. Max 5MB.',
                        'is_image' => true,
                    ],
                    'aadhaar_card' => [
                        'title' => 'Aadhaar Card',
                        'mandatory' => true,
                        'accept' => '.pdf,image/png,image/jpeg,image/jpg',
                        'hint' => 'Accepted formats: PDF, JPG, PNG. Max 5MB.',
                        'is_image' => false,
                    ],
                    'pan_card' => [
                        'title' => 'PAN Card',
                        'mandatory' => false,
                        'accept' => '.pdf,image/png,image/jpeg,image/jpg',
                        'hint' => 'Accepted formats: PDF, JPG, PNG. Max 5MB.',
                        'is_image' => false,
                    ],
                    'bank_passbook' => [
                        'title' => 'Bank Passbook / Cheque Copy',
                        'mandatory' => false,
                        'accept' => '.pdf,image/png,image/jpeg,image/jpg',
                        'hint' => 'Accepted formats: PDF, JPG, PNG. Max 5MB.',
                        'is_image' => false,
                    ],
                    'cancelled_cheque' => [
                        'title' => 'Cancelled Cheque',
                        'mandatory' => false,
                        'accept' => '.pdf,image/png,image/jpeg,image/jpg',
                        'hint' => 'Accepted formats: PDF, JPG, PNG. Max 5MB.',
                        'is_image' => false,
                    ],
                    'salary_slips' => [
                        'title' => "Last 3 Months' Salary Slips",
                        'mandatory' => false,
                        'accept' => '.pdf',
                        'hint' => 'Accepted formats: PDF only. Max 5MB.',
                        'is_image' => false,
                    ],
                ];
            @endphp

            <div class="space-y-4 pt-4 border-t border-slate-100">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 pb-2 border-b border-slate-100">
                    <h3 class="text-xs font-bold uppercase tracking-wider text-slate-500 flex items-center gap-1.5">
                        <span>📎</span> E. Employee Attachments & Uploaded Documents
                    </h3>
                    <span class="text-[11px] font-semibold text-slate-400">
                        {{ $candidate->documents->count() }} Attached • HR can view, upload, or replace any document
                    </span>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    @foreach ($docDefinitions as $fieldKey => $docMeta)
                        @php
                            $existingDoc = $candidate->documents->firstWhere('document_type', $fieldKey);
                        @endphp
                        <div class="p-4 rounded-2xl border transition-all flex flex-col justify-between gap-3 {{ $existingDoc ? 'bg-slate-50/70 border-slate-200' : 'bg-white border-dashed border-slate-300' }}">
                            
                            <!-- Header & Current Status -->
                            <div>
                                <div class="flex items-center justify-between gap-2 mb-2">
                                    <div class="flex items-center gap-1.5 flex-wrap">
                                        <h4 class="text-xs font-extrabold text-slate-900">{{ $docMeta['title'] }}</h4>
                                        @if ($docMeta['mandatory'])
                                            <span class="px-1.5 py-0.2 rounded text-[9px] font-extrabold uppercase bg-rose-50 text-rose-700 border border-rose-200">
                                                Mandatory
                                            </span>
                                        @else
                                            <span class="px-1.5 py-0.2 rounded text-[9px] font-semibold uppercase bg-slate-100 text-slate-500 border border-slate-200">
                                                Optional
                                            </span>
                                        @endif
                                    </div>

                                    @if ($existingDoc)
                                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold {{ $existingDoc->status === 'verified' ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-amber-50 text-amber-700 border border-amber-200' }}">
                                            {{ ucfirst($existingDoc->status) }}
                                        </span>
                                    @else
                                        <span class="text-[10px] font-semibold text-slate-400">
                                            Not Uploaded
                                        </span>
                                    @endif
                                </div>

                                <!-- Current File Preview if present -->
                                @if ($existingDoc)
                                    <div class="flex items-center gap-3 p-2.5 rounded-xl bg-white border border-slate-200/80 mb-3">
                                        <div class="w-10 h-10 rounded-lg overflow-hidden bg-slate-100 border border-slate-200 flex items-center justify-center flex-shrink-0">
                                            @if ($docMeta['is_image'] && $existingDoc)
                                                <img src="{{ route('onboarding.documents.view', $existingDoc) }}" 
                                                     alt="{{ $docMeta['title'] }}" 
                                                     class="w-full h-full object-cover">
                                            @else
                                                <span class="text-xs font-bold font-mono text-slate-600">
                                                    {{ str_contains($existingDoc->file_mime_type ?? '', 'pdf') ? 'PDF' : 'DOC' }}
                                                </span>
                                            @endif
                                        </div>

                                        <div class="min-w-0 flex-1">
                                            <p class="text-xs font-bold text-slate-800 truncate" title="{{ $existingDoc->file_name }}">
                                                {{ $existingDoc->file_name }}
                                            </p>
                                            <p class="text-[10px] text-slate-400 font-mono mt-0.5">
                                                {{ number_format(($existingDoc->file_size_bytes ?? 0) / 1024, 1) }} KB
                                                @if ($existingDoc->uploaded_at)
                                                    • {{ $existingDoc->uploaded_at->format('d M, Y') }}
                                                @endif
                                            </p>
                                        </div>

                                        <div class="flex items-center gap-1.5 flex-shrink-0">
                                            <a href="{{ route('onboarding.documents.view', $existingDoc) }}" 
                                               target="_blank" 
                                               class="px-2.5 py-1.5 rounded-lg bg-blue-50 hover:bg-blue-100 text-blue-700 text-[11px] font-bold transition-all flex items-center gap-1"
                                               title="View Document">
                                                <span>👁️</span> <span>View</span>
                                            </a>
                                            <a href="{{ route('onboarding.documents.download', $existingDoc) }}" 
                                               class="p-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 border border-slate-200 text-xs font-bold transition-all"
                                               title="Download Document">
                                                ⬇️
                                            </a>
                                        </div>
                                    </div>
                                @endif
                            </div>

                            <!-- File Upload / Replacement Input -->
                            <div class="pt-2 border-t border-slate-200/60">
                                <label class="block text-[11px] font-bold text-slate-600 mb-1">
                                    {{ $existingDoc ? 'Replace Attachment (optional)' : 'Upload Attachment' }}
                                </label>
                                <input type="file" 
                                       name="{{ $fieldKey }}" 
                                       accept="{{ $docMeta['accept'] }}" 
                                       class="block w-full text-xs text-slate-500 file:mr-3 file:py-1.5 file:px-3 file:rounded-xl file:border-0 file:text-xs file:font-bold file:bg-blue-50 file:text-blue-700 hover:file:bg-blue-100 cursor-pointer">
                                <p class="text-[10px] text-slate-400 mt-1">
                                    {{ $docMeta['hint'] }}
                                </p>
                            </div>

                        </div>
                    @endforeach
                </div>
            </div>

            <!-- Form Action Footer -->
            <div class="pt-6 border-t border-slate-100 flex items-center justify-between">
                <a href="{{ route('onboarding.show', $candidate) }}" class="text-xs font-semibold text-slate-500 hover:text-slate-800 transition-colors">
                    &larr; Cancel & Discard Changes
                </a>
                <button type="submit" class="px-7 py-3 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-extrabold text-xs shadow-md shadow-blue-500/20 transition-all flex items-center gap-2 cursor-pointer">
                    <span>💾</span>
                    <span>Save All Changes & Attachments</span>
                </button>
            </div>
        </form>
    </div>

</div>
@endsection
