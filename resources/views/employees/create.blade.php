@extends('layouts.app')

@php
    $selectedCompId = (int) old('company_id', $candidate?->company_id ?? $targetCompanyId);
    $companyMeta = $companies->mapWithKeys(function ($c) {
        $slug = strtolower($c->name);
        $domain = 'highbrowhr.com';
        if (str_contains($slug, 'saparito')) {
            $domain = 'saparitohospitality.com';
        } elseif (str_contains($slug, 'aripl')) {
            $domain = 'aripl.com';
        }

        return [$c->id => [
            'id' => $c->id,
            'name' => $c->name,
            'city' => $c->city ?? 'India',
            'is_saparito' => str_contains($slug, 'saparito'),
            'email_domain' => $domain,
        ]];
    });

    $departmentsJson = $allDepartments->map(function ($d) {
        return [
            'id' => (int) $d->id,
            'company_id' => (int) $d->company_id,
            'name' => $d->name,
            'code' => $d->code,
        ];
    })->values();

    $locationsJson = ($allCompanyLocations ?? collect())->values();

    $reportingManagersJson = ($reportingManagers ?? collect())->map(function ($manager) {
        return [
            'user_id' => (int) $manager->user_id,
            'company_id' => (int) $manager->company_id,
            'name' => $manager->full_name,
            'code' => $manager->employee_code,
        ];
    })->values();
@endphp

@section('content')
<script>
    window.allDepartmentsData = {!! json_encode($departmentsJson) !!};
    window.allCompanyLocationsData = {!! json_encode($locationsJson) !!};
    window.allReportingManagersData = {!! json_encode($reportingManagersJson) !!};
    window.companyMetaData = {!! json_encode($companyMeta) !!};
    window.initialTempDocsData = {!! json_encode($tempDocs ?? []) !!};

    function employeeCreateManager(config) {
        return {
            selectedCompanyId: config.selectedCompanyId,
            companyMeta: config.companyMeta || window.companyMetaData || {},
            tempDocs: config.tempDocs || window.initialTempDocsData || {},
            uploadingDocs: {},

            get currentMeta() {
                return this.companyMeta[this.selectedCompanyId] || {};
            },

            get isSaparito() {
                return !!this.currentMeta.is_saparito;
            },

            get emailDomain() {
                return this.currentMeta.email_domain || 'highbrowhr.com';
            },

            get defaultCity() {
                return this.currentMeta.city || 'Headquarters';
            },

            onCompanyChange(newCompanyId) {
                this.selectedCompanyId = parseInt(newCompanyId, 10);
                this.filterDepartments(this.selectedCompanyId);
                this.filterLocations(this.selectedCompanyId);
                this.filterReportingManagers(this.selectedCompanyId);
            },

            filterReportingManagers(companyId, preferredManagerId = null) {
                const sel = document.getElementById('reporting_manager_id');
                if (!sel) return;

                const currentVal = preferredManagerId !== null ? String(preferredManagerId) : String(sel.value || '');
                const companyManagers = (window.allReportingManagersData || []).filter(m => String(m.company_id) === String(companyId));

                sel.innerHTML = '';
                const def = document.createElement('option');
                def.value = '';
                def.textContent = companyManagers.length > 0
                    ? '-- Select Reporting Manager (Optional) --'
                    : '-- No active employees in this company --';
                sel.appendChild(def);

                let matchedId = null;
                if (currentVal && companyManagers.some(m => String(m.user_id) === currentVal)) {
                    matchedId = currentVal;
                }

                companyManagers.forEach(m => {
                    const opt = document.createElement('option');
                    opt.value = m.user_id;
                    opt.setAttribute('data-company-id', m.company_id);
                    opt.textContent = m.name + (m.code ? ` (${m.code})` : '');
                    if (matchedId && String(m.user_id) === String(matchedId)) {
                        opt.selected = true;
                    }
                    sel.appendChild(opt);
                });

                sel.value = matchedId || '';
            },

            filterLocations(companyId, preferredLocationId = null) {
                const sel = document.getElementById('location_id');
                if (!sel) return;

                const currentVal = preferredLocationId !== null ? String(preferredLocationId) : String(sel.value || '');
                const companyLocs = (window.allCompanyLocationsData || []).filter(l => String(l.company_id) === String(companyId));

                sel.innerHTML = '';
                const def = document.createElement('option');
                def.value = '';
                def.textContent = companyLocs.length > 0 ? '-- Select Assigned Shop / Office --' : '-- No locations linked to this company --';
                sel.appendChild(def);

                let matchedId = null;
                if (currentVal && companyLocs.some(l => String(l.id) === currentVal)) {
                    matchedId = currentVal;
                } else {
                    const primaryLoc = companyLocs.find(l => l.is_primary);
                    if (primaryLoc) {
                        matchedId = String(primaryLoc.id);
                    }
                }

                companyLocs.forEach(l => {
                    const opt = document.createElement('option');
                    opt.value = l.id;
                    opt.textContent = l.name + (l.code ? ` (${l.code})` : '') + (l.is_primary ? ' ★ Primary' : '');
                    if (matchedId && String(l.id) === String(matchedId)) {
                        opt.selected = true;
                    }
                    sel.appendChild(opt);
                });

                if (!matchedId) {
                    sel.value = '';
                }
            },

            filterDepartments(companyId, preferredDeptId = null) {
                const sel = document.getElementById('department_id');
                if (!sel) return;

                // Find currently selected department object if any (to preserve selection by department name across company change)
                const currentVal = preferredDeptId !== null ? String(preferredDeptId) : String(sel.value || '');
                const currentDept = (window.allDepartmentsData || []).find(d => String(d.id) === currentVal);
                const currentName = currentDept ? currentDept.name.trim().toLowerCase() : null;

                sel.innerHTML = '';
                const def = document.createElement('option');
                def.value = '';
                def.textContent = '-- Select Department --';
                sel.appendChild(def);

                const companyDepts = (window.allDepartmentsData || []).filter(d => String(d.company_id) === String(companyId));
                let matchedId = null;

                if (companyDepts.some(d => String(d.id) === currentVal)) {
                    matchedId = currentVal;
                } else if (currentName) {
                    const nameMatch = companyDepts.find(d => d.name.trim().toLowerCase() === currentName);
                    if (nameMatch) {
                        matchedId = String(nameMatch.id);
                    }
                }

                companyDepts.forEach(d => {
                    const opt = document.createElement('option');
                    opt.value = d.id;
                    opt.setAttribute('data-company-id', d.company_id);
                    opt.textContent = d.name + (d.code ? ` (${d.code})` : '');
                    if (matchedId && String(d.id) === String(matchedId)) {
                        opt.selected = true;
                    }
                    sel.appendChild(opt);
                });

                if (!matchedId) {
                    sel.value = '';
                }
            },

            uploadTempDoc(event, docType) {
                const file = event.target.files[0];
                if (!file) return;

                this.uploadingDocs[docType] = true;
                const formData = new FormData();
                formData.append('document_type', docType);
                formData.append('file', file);
                formData.append('_token', '{{ csrf_token() }}');

                fetch('{{ route('employees.temp_upload_document') }}', {
                    method: 'POST',
                    body: formData,
                    headers: {
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                    }
                })
                .then(res => res.json())
                .then(data => {
                    this.uploadingDocs[docType] = false;
                    if (data.success) {
                        this.tempDocs[docType] = {
                            file_name: data.file_name,
                            file_size_formatted: data.file_size_formatted,
                        };
                        this.tempDocs = Object.assign({}, this.tempDocs);
                    } else {
                        alert(data.message || 'Upload failed.');
                    }
                })
                .catch(err => {
                    this.uploadingDocs[docType] = false;
                    console.error('AJAX upload notice:', err);
                });
            },

            removeTempDoc(docType) {
                if (!confirm('Are you sure you want to change or remove this document?')) return;

                delete this.tempDocs[docType];
                this.tempDocs = Object.assign({}, this.tempDocs);

                const inputEl = document.getElementById('input_' + docType);
                if (inputEl) inputEl.value = '';

                fetch('{{ route('employees.temp_remove_document') }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    body: JSON.stringify({ document_type: docType })
                }).catch(e => console.error(e));
            },

            init() {
                const companySelect = document.getElementById('company_id');
                if (companySelect && companySelect.value) {
                    this.selectedCompanyId = parseInt(companySelect.value, 10);
                }

                const initialDeptId = '{{ old('department_id', $candidate?->department_id) }}';
                const initialLocId = '{{ old('location_id') }}';
                const initialReportingManagerId = '{{ old('reporting_manager_id') }}';
                this.filterDepartments(this.selectedCompanyId, initialDeptId || null);
                this.filterLocations(this.selectedCompanyId, initialLocId || null);
                this.filterReportingManagers(this.selectedCompanyId, initialReportingManagerId || null);
            }
        };
    }

    function handleDocumentFileChange(input, previewId) {
        const preview = document.getElementById(previewId);
        if (!preview) return;
        if (input.files && input.files[0]) {
            const file = input.files[0];
            const sizeStr = file.size >= 1048576 
                ? (file.size / 1048576).toFixed(2) + ' MB' 
                : (file.size / 1024).toFixed(1) + ' KB';
            const nameEl = preview.querySelector('.doc-preview-name');
            if (nameEl) {
                nameEl.textContent = file.name + ' (' + sizeStr + ')';
            }
            preview.classList.remove('hidden');
        } else {
            preview.classList.add('hidden');
        }
    }
</script>

<div class="max-w-5xl mx-auto space-y-6">

    <!-- Header & Navigation -->
    <div class="flex items-center justify-between">
        <div class="flex items-center gap-3">
            <a href="{{ route('employees.index') }}" class="p-2 rounded-xl bg-white border border-slate-200 text-slate-600 hover:bg-slate-50 transition-colors shadow-2xs">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
            </a>
            <div>
                <h1 class="text-xl sm:text-2xl font-extrabold text-slate-900 tracking-tight">Add New Employee</h1>
                <p class="text-xs text-slate-500 mt-0.5">Official employee joining form — enroll new personnel for {{ $companies->firstWhere('id', $targetCompanyId)?->name ?? 'the active company' }} with company-scoped department and role data.</p>
            </div>
        </div>
    </div>

    <!-- Pre-fill Candidate Notice if applicable -->
    @if ($candidate)
        <div class="p-4 rounded-2xl bg-indigo-50 border border-indigo-200 text-indigo-900 text-xs flex items-center justify-between">
            <div class="flex items-center gap-2">
                <span>★</span>
                <span>Pre-filling joining data from approved candidate <strong>{{ $candidate->full_name }}</strong> (ID: CAND{{ str_pad($candidate->id, 4, '0', STR_PAD_LEFT) }}).</span>
            </div>
            <a href="{{ route('employees.create') }}" class="text-[11px] font-bold text-indigo-700 hover:underline">Clear Candidate</a>
        </div>
    @endif

    <!-- Validation Errors -->
    @if ($errors->any())
        <div class="p-5 rounded-2xl bg-rose-50 border border-rose-200 text-rose-800 text-xs">
            <div class="font-bold mb-1.5 flex items-center gap-2">
                <svg class="w-4 h-4 text-rose-600 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                <span>Please correct the following errors before submitting:</span>
            </div>
            <ul class="list-disc list-inside space-y-0.5 ml-2">
                @foreach ($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <!-- Employee Joining Form Card -->
    <form method="POST" action="{{ route('employees.store') }}" enctype="multipart/form-data" class="space-y-6"
          x-data="employeeCreateManager({ selectedCompanyId: {{ $selectedCompId }} })"
          x-init="init()">
        @csrf
        @if ($candidate)
            <input type="hidden" name="candidate_id" value="{{ $candidate->id }}">
        @endif

        <!-- SECTION 1: Organization & Role Placement -->
        <div class="bg-white rounded-3xl border border-slate-200/90 shadow-xs p-6 sm:p-8 space-y-5">
            <div class="flex items-center gap-2.5 pb-3 border-b border-slate-100">
                <div class="w-7 h-7 rounded-lg bg-blue-600 text-white flex items-center justify-center font-bold text-xs">1</div>
                <div>
                    <h2 class="text-sm font-bold text-slate-900">Organization & Employment Placement</h2>
                    <p class="text-[11px] text-slate-500">Assign tenant entity, department, and official role from masters.</p>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                <!-- Company selection is limited to companies the authenticated user may access. -->
                <div>
                    <label for="company_id" class="block text-xs font-bold text-slate-700 mb-1.5">
                        Company / Tenant <span class="text-rose-500">*</span>
                    </label>
                    <select name="company_id" id="company_id" required 
                            @change="onCompanyChange($event.target.value)"
                            class="w-full px-3.5 py-2.5 text-xs rounded-xl bg-slate-50 border border-slate-200 focus:outline-hidden focus:ring-2 focus:ring-blue-500 text-slate-800 font-bold cursor-pointer">
                        @foreach ($companies as $comp)
                            <option value="{{ $comp->id }}" {{ $selectedCompId === (int)$comp->id ? 'selected' : '' }}>
                                {{ $comp->name }} ({{ $comp->city ?? 'India' }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <!-- Department Master Dropdown (Dynamically Filtered by Company) -->
                <div>
                    <label for="department_id" class="block text-xs font-bold text-slate-700 mb-1.5 flex items-center justify-between">
                        <span>Department <span class="text-rose-500">*</span></span>
                        <span class="text-[10px] text-slate-400">Master-Linked</span>
                    </label>
                    <select name="department_id" id="department_id" required 
                            class="w-full px-3.5 py-2.5 text-xs rounded-xl bg-slate-50 border border-slate-200 focus:outline-hidden focus:ring-2 focus:ring-blue-500 text-slate-800 font-medium">
                        <option value="">-- Select Department --</option>
                        @foreach ($allDepartments->where('company_id', $selectedCompId) as $dept)
                            <option value="{{ $dept->id }}" 
                                    data-company-id="{{ $dept->company_id }}"
                                    {{ (string)old('department_id', $candidate?->department_id) === (string)$dept->id ? 'selected' : '' }}>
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
                    <select name="role_id" id="role_id" required 
                            class="w-full px-3.5 py-2.5 text-xs rounded-xl bg-slate-50 border border-slate-200 focus:outline-hidden focus:ring-2 focus:ring-blue-500 text-slate-800 font-medium">
                        <option value="">-- Select Role from Master --</option>
                        @foreach ($roles ?? $designations as $role)
                            <option value="{{ $role->id }}" {{ (string)old('role_id', $candidate?->role_id ?? $candidate?->designation_id) === (string)$role->id ? 'selected' : '' }}>
                                {{ $role->name ?? $role->title }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <!-- Reporting Manager Dropdown (Dynamically Filtered by Company) -->
                <div>
                    <label for="reporting_manager_id" class="block text-xs font-bold text-slate-700 mb-1.5">Reporting Manager</label>
                    <select name="reporting_manager_id" id="reporting_manager_id"
                            class="w-full px-3.5 py-2.5 text-xs rounded-xl bg-slate-50 border border-slate-200 focus:outline-hidden focus:ring-2 focus:ring-blue-500 text-slate-800 font-medium">
                        <option value="">-- Select Reporting Manager (Optional) --</option>
                        @foreach ($reportingManagers->where('company_id', $selectedCompId) as $manager)
                            <option value="{{ $manager->user_id }}" data-company-id="{{ $manager->company_id }}"
                                {{ (string) old('reporting_manager_id') === (string) $manager->user_id ? 'selected' : '' }}>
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
                    <input type="date" name="date_of_joining" value="{{ old('date_of_joining', $candidate?->actual_joining_date ? $candidate->actual_joining_date->format('Y-m-d') : date('Y-m-d')) }}" required
                           class="w-full px-3.5 py-2.5 text-xs rounded-xl bg-slate-50 border border-slate-200 focus:outline-hidden focus:ring-2 focus:ring-blue-500 text-slate-800 font-medium">
                </div>

                <!-- Employment Status -->
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1.5">
                        Employment Status <span class="text-rose-500">*</span>
                    </label>
                    <select name="employment_status" required class="w-full px-3.5 py-2.5 text-xs rounded-xl bg-slate-50 border border-slate-200 focus:outline-hidden focus:ring-2 focus:ring-blue-500 text-slate-800 font-medium">
                        <option value="probation" {{ old('employment_status', 'probation') === 'probation' ? 'selected' : '' }}>On Probation</option>
                        <option value="active" {{ old('employment_status') === 'active' ? 'selected' : '' }}>Active</option>
                        <option value="confirmed" {{ old('employment_status') === 'confirmed' ? 'selected' : '' }}>Confirmed</option>
                        <option value="notice_period" {{ old('employment_status') === 'notice_period' ? 'selected' : '' }}>Notice Period</option>
                        <option value="resigned" {{ old('employment_status') === 'resigned' ? 'selected' : '' }}>Resigned</option>
                        <option value="relieved" {{ old('employment_status') === 'relieved' ? 'selected' : '' }}>Relieved</option>
                        <option value="terminated" {{ old('employment_status') === 'terminated' ? 'selected' : '' }}>Terminated</option>
                    </select>
                </div>

                <!-- Employment Type -->
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1.5">
                        Employment Type
                    </label>
                    <select name="employment_type" class="w-full px-3.5 py-2.5 text-xs rounded-xl bg-slate-50 border border-slate-200 focus:outline-hidden focus:ring-2 focus:ring-blue-500 text-slate-800 font-medium">
                        <option value="full_time" {{ old('employment_type', $candidate?->employment_type) === 'full_time' ? 'selected' : '' }}>Full Time</option>
                        <option value="part_time" {{ old('employment_type', $candidate?->employment_type) === 'part_time' ? 'selected' : '' }}>Part Time</option>
                        <option value="contract" {{ old('employment_type', $candidate?->employment_type) === 'contract' ? 'selected' : '' }}>Contract</option>
                        <option value="internship" {{ old('employment_type', $candidate?->employment_type) === 'internship' ? 'selected' : '' }}>Internship</option>
                    </select>
                </div>

                <!-- Assigned Shop / Office Location (Dynamically Filtered by Company) -->
                <div>
                    <label for="location_id" class="block text-xs font-bold text-slate-700 mb-1.5">
                        Assigned Location (Shop / Office)
                    </label>
                    <select name="location_id" id="location_id"
                            class="w-full px-3.5 py-2.5 text-xs rounded-xl bg-slate-50 border border-slate-200 focus:outline-hidden focus:ring-2 focus:ring-blue-500 text-slate-800 font-medium">
                        <option value="">-- Select Assigned Shop / Office --</option>
                    </select>
                </div>

                <!-- Work Location -->
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1.5">
                        Work Location (Display Label)
                    </label>
                    <input type="text" name="work_location" id="work_location"
                           value="{{ old('work_location', $candidate?->work_location ?? 'Headquarters') }}" 
                           :placeholder="'e.g. ' + defaultCity + ' Office / Headquarters'"
                           placeholder="e.g. Headquarters / Pune Office"
                           class="w-full px-3.5 py-2.5 text-xs rounded-xl bg-slate-50 border border-slate-200 focus:outline-hidden focus:ring-2 focus:ring-blue-500 text-slate-800 font-medium">
                </div>

                <!-- Annual CTC -->
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1.5">
                        Annual CTC (₹ INR) <span class="text-rose-500">*</span>
                    </label>
                    <input type="number" step="0.01" name="ctc" value="{{ old('ctc', $candidate?->offered_ctc ?? 600000) }}" required placeholder="e.g. 650000"
                           class="w-full px-3.5 py-2.5 text-xs rounded-xl bg-slate-50 border border-slate-200 focus:outline-hidden focus:ring-2 focus:ring-blue-500 text-slate-800 font-medium font-mono">
                </div>
            </div>
        </div>

        <!-- SECTION 2: Personal Profile & Contact Information -->
        <div class="bg-white rounded-3xl border border-slate-200/90 shadow-xs p-6 sm:p-8 space-y-5">
            <div class="flex items-center gap-2.5 pb-3 border-b border-slate-100">
                <div class="w-7 h-7 rounded-lg bg-blue-600 text-white flex items-center justify-center font-bold text-xs">2</div>
                <div>
                    <h2 class="text-sm font-bold text-slate-900">Personal & Contact Information</h2>
                    <p class="text-[11px] text-slate-500">Legal credentials, personal contacts, qualifications, and residency.</p>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                <!-- First Name -->
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1.5">
                        First Name <span class="text-rose-500">*</span>
                    </label>
                    <input type="text" name="first_name" value="{{ old('first_name', $candidate?->first_name) }}" required placeholder="e.g. Sourabh"
                           class="w-full px-3.5 py-2.5 text-xs rounded-xl bg-slate-50 border border-slate-200 focus:outline-hidden focus:ring-2 focus:ring-blue-500 text-slate-800 font-medium">
                </div>

                <!-- Last Name -->
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1.5">
                        Last Name
                    </label>
                    <input type="text" name="last_name" value="{{ old('last_name', $candidate?->last_name) }}" placeholder="e.g. Maharaj"
                           class="w-full px-3.5 py-2.5 text-xs rounded-xl bg-slate-50 border border-slate-200 focus:outline-hidden focus:ring-2 focus:ring-blue-500 text-slate-800 font-medium">
                </div>

                <!-- Gender -->
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1.5">
                        Gender <span class="text-rose-500">*</span>
                    </label>
                    <select name="gender" required class="w-full px-3.5 py-2.5 text-xs rounded-xl bg-slate-50 border border-slate-200 focus:outline-hidden focus:ring-2 focus:ring-blue-500 text-slate-800 font-medium">
                        <option value="Male" {{ old('gender', $candidate?->gender) === 'Male' ? 'selected' : '' }}>Male</option>
                        <option value="Female" {{ old('gender', $candidate?->gender) === 'Female' ? 'selected' : '' }}>Female</option>
                        <option value="Other" {{ old('gender', $candidate?->gender) === 'Other' ? 'selected' : '' }}>Other</option>
                    </select>
                </div>

                <!-- Date of Birth -->
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1.5">
                        Date of Birth <span class="text-rose-500">*</span>
                    </label>
                    <input type="date" name="date_of_birth" value="{{ old('date_of_birth', $candidate?->date_of_birth ? $candidate->date_of_birth->format('Y-m-d') : '') }}" required
                           class="w-full px-3.5 py-2.5 text-xs rounded-xl bg-slate-50 border border-slate-200 focus:outline-hidden focus:ring-2 focus:ring-blue-500 text-slate-800 font-medium">
                </div>

                <!-- Official Email -->
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1.5">
                        Official Work Email <span class="text-rose-500">*</span>
                    </label>
                    <input type="email" name="official_email" id="official_email"
                           value="{{ old('official_email', $candidate ? strtolower(Str::slug($candidate->first_name.'.'.$candidate->last_name)).'@highbrowhr.com' : '') }}" 
                           required 
                           :placeholder="'e.g. employee@' + emailDomain"
                           placeholder="e.g. employee@company.com"
                           class="w-full px-3.5 py-2.5 text-xs rounded-xl bg-slate-50 border border-slate-200 focus:outline-hidden focus:ring-2 focus:ring-blue-500 text-slate-800 font-medium">
                </div>

                <!-- Personal Email -->
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1.5">
                        Personal Email
                    </label>
                    <input type="email" name="personal_email" value="{{ old('personal_email', $candidate?->email) }}" placeholder="e.g. personal@gmail.com"
                           class="w-full px-3.5 py-2.5 text-xs rounded-xl bg-slate-50 border border-slate-200 focus:outline-hidden focus:ring-2 focus:ring-blue-500 text-slate-800 font-medium">
                </div>

                <!-- Mobile -->
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1.5">
                        Mobile Number <span class="text-rose-500">*</span>
                    </label>
                    <input type="text" name="mobile" value="{{ old('mobile', $candidate?->mobile) }}" required placeholder="e.g. 9876543210"
                           class="w-full px-3.5 py-2.5 text-xs rounded-xl bg-slate-50 border border-slate-200 focus:outline-hidden focus:ring-2 focus:ring-blue-500 text-slate-800 font-medium">
                </div>

                <!-- Alternate Contact Number -->
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1.5">
                        Alternate Contact Number
                    </label>
                    <input type="text" name="alternate_contact_number" value="{{ old('alternate_contact_number', $candidate?->alternate_contact_number) }}" placeholder="e.g. 9123456789"
                           class="w-full px-3.5 py-2.5 text-xs rounded-xl bg-slate-50 border border-slate-200 focus:outline-hidden focus:ring-2 focus:ring-blue-500 text-slate-800 font-medium">
                </div>

                <!-- Highest Education -->
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1.5">
                        Highest Qualification <span class="text-rose-500">*</span>
                    </label>
                    <input type="text" name="highest_education" value="{{ old('highest_education', $candidate?->highest_education) }}" required placeholder="e.g. B.Tech / MBA / Graduate"
                           class="w-full px-3.5 py-2.5 text-xs rounded-xl bg-slate-50 border border-slate-200 focus:outline-hidden focus:ring-2 focus:ring-blue-500 text-slate-800 font-medium">
                </div>
            </div>

            <!-- Addresses & References -->
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 pt-2">
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1.5">
                        Current Residential Address <span class="text-rose-500">*</span>
                    </label>
                    <textarea name="current_address" rows="3" required placeholder="Flat/House No., Street, Landmark, City, State, PIN"
                              class="w-full px-3.5 py-2.5 text-xs rounded-xl bg-slate-50 border border-slate-200 focus:outline-hidden focus:ring-2 focus:ring-blue-500 text-slate-800 font-medium">{{ old('current_address', $candidate?->current_address) }}</textarea>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1.5">
                        Permanent Address <span class="text-rose-500">*</span>
                    </label>
                    <textarea name="permanent_address" rows="3" required placeholder="Permanent domicile address with PIN code"
                              class="w-full px-3.5 py-2.5 text-xs rounded-xl bg-slate-50 border border-slate-200 focus:outline-hidden focus:ring-2 focus:ring-blue-500 text-slate-800 font-medium">{{ old('permanent_address', $candidate?->permanent_address) }}</textarea>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1.5">Reference 2 Name / Contact</label>
                    <input type="text" name="reference_2_name" value="{{ old('reference_2_name', $candidate?->reference_2_name) }}" placeholder="Professional reference name & phone"
                           class="w-full px-3.5 py-2.5 text-xs rounded-xl bg-slate-50 border border-slate-200 focus:outline-hidden focus:ring-2 focus:ring-blue-500 text-slate-800 font-medium">
                </div>

                <div class="flex items-center pt-6">
                    <label class="flex items-center gap-2 cursor-pointer">
                        <input type="checkbox" name="has_work_experience" value="1" {{ old('has_work_experience', $candidate?->has_work_experience) ? 'checked' : '' }}
                               class="w-4 h-4 rounded text-blue-600 focus:ring-blue-500 border-slate-300">
                        <span class="text-xs font-bold text-slate-700">Candidate has Prior Work Experience</span>
                    </label>
                </div>
            </div>
        </div>

        <!-- SECTION 3: Emergency Nominee & Medical Declaration -->
        <div class="bg-white rounded-3xl border border-slate-200/90 shadow-xs p-6 sm:p-8 space-y-5">
            <div class="flex items-center gap-2.5 pb-3 border-b border-slate-100">
                <div class="w-7 h-7 rounded-lg bg-blue-600 text-white flex items-center justify-center font-bold text-xs">3</div>
                <div>
                    <h2 class="text-sm font-bold text-slate-900">Emergency Nominee & Medical Details</h2>
                    <p class="text-[11px] text-slate-500">Statutory next-of-kin nominee and workplace medical declaration.</p>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1.5">Nominee Full Name</label>
                    <input type="text" name="nominee_name" value="{{ old('nominee_name', $candidate?->nominee_name) }}" placeholder="e.g. Ramesh Maharaj"
                           class="w-full px-3.5 py-2.5 text-xs rounded-xl bg-slate-50 border border-slate-200 focus:outline-hidden focus:ring-2 focus:ring-blue-500 text-slate-800 font-medium">
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1.5">Nominee Relationship</label>
                    <input type="text" name="nominee_relationship" value="{{ old('nominee_relationship', $candidate?->nominee_relationship) }}" placeholder="e.g. Father / Spouse"
                           class="w-full px-3.5 py-2.5 text-xs rounded-xl bg-slate-50 border border-slate-200 focus:outline-hidden focus:ring-2 focus:ring-blue-500 text-slate-800 font-medium">
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1.5">Nominee Contact Number</label>
                    <input type="text" name="nominee_contact_number" value="{{ old('nominee_contact_number', $candidate?->nominee_contact_number) }}" placeholder="e.g. 9876500000"
                           class="w-full px-3.5 py-2.5 text-xs rounded-xl bg-slate-50 border border-slate-200 focus:outline-hidden focus:ring-2 focus:ring-blue-500 text-slate-800 font-medium">
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1.5">Nominee Residential Address</label>
                    <textarea name="nominee_address" rows="2" placeholder="Nominee full address..."
                              class="w-full px-3.5 py-2.5 text-xs rounded-xl bg-slate-50 border border-slate-200 focus:outline-hidden focus:ring-2 focus:ring-blue-500 text-slate-800 font-medium">{{ old('nominee_address', $candidate?->nominee_address) }}</textarea>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1.5 flex items-center justify-between">
                        <span>
                            Medical Declaration / Health Conditions 
                            <span class="text-rose-500" x-show="isSaparito">*</span>
                            <span class="text-slate-400 font-normal text-[10px]" x-show="!isSaparito">(Optional)</span>
                        </span>
                    </label>
                    <textarea name="medical_details" id="medical_details" rows="2" 
                              :required="isSaparito"
                              placeholder="Any allergies, blood pressure, asthma, diabetes, or fitness notes..."
                              class="w-full px-3.5 py-2.5 text-xs rounded-xl bg-slate-50 border border-slate-200 focus:outline-hidden focus:ring-2 focus:ring-blue-500 text-slate-800 font-medium">{{ old('medical_details', $candidate?->medical_details) }}</textarea>
                    <span class="text-[10px] text-slate-400 mt-0.5 block" x-show="isSaparito">
                        Mandatory compliance requirement for SAPARITO HOSPITALITY SERVICES employees.
                    </span>
                    <span class="text-[10px] text-slate-400 mt-0.5 block" x-show="!isSaparito">
                        Optional for general enterprise employment.
                    </span>
                </div>
            </div>
        </div>

        <!-- SECTION 4: Statutory Identity & Bank Information -->
        <div class="bg-white rounded-3xl border border-slate-200/90 shadow-xs p-6 sm:p-8 space-y-5">
            <div class="flex items-center gap-2.5 pb-3 border-b border-slate-100">
                <div class="w-7 h-7 rounded-lg bg-blue-600 text-white flex items-center justify-center font-bold text-xs">4</div>
                <div>
                    <h2 class="text-sm font-bold text-slate-900">Statutory Numbers & Banking Details</h2>
                    <p class="text-[11px] text-slate-500">Government national identity and salary disbursement bank account.</p>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                <!-- Aadhaar -->
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1.5">
                        Aadhaar Number <span class="text-rose-500">*</span>
                    </label>
                    <input type="text" name="aadhaar_number" value="{{ old('aadhaar_number', $candidate?->aadhaar_number) }}" required placeholder="12-digit UIDAI number" maxlength="16"
                           class="w-full px-3.5 py-2.5 text-xs rounded-xl bg-slate-50 border border-slate-200 focus:outline-hidden focus:ring-2 focus:ring-blue-500 text-slate-800 font-mono font-medium">
                </div>

                <!-- PAN -->
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1.5">
                        PAN Number
                    </label>
                    <input type="text" name="pan_number" value="{{ old('pan_number', $candidate?->pan_number) }}" placeholder="e.g. ABCDE1234F" maxlength="10"
                           class="w-full px-3.5 py-2.5 text-xs rounded-xl bg-slate-50 border border-slate-200 focus:outline-hidden focus:ring-2 focus:ring-blue-500 text-slate-800 font-mono font-bold uppercase">
                </div>

                <!-- Bank Account -->
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1.5">
                        Bank Account Number
                    </label>
                    <input type="text" name="bank_account_number" value="{{ old('bank_account_number') }}" placeholder="Salary Account Number"
                           class="w-full px-3.5 py-2.5 text-xs rounded-xl bg-slate-50 border border-slate-200 focus:outline-hidden focus:ring-2 focus:ring-blue-500 text-slate-800 font-mono">
                </div>

                <!-- Bank IFSC -->
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1.5">
                        Bank IFSC Code
                    </label>
                    <input type="text" name="bank_ifsc_code" value="{{ old('bank_ifsc_code') }}" placeholder="e.g. HDFC0001234" maxlength="11"
                           class="w-full px-3.5 py-2.5 text-xs rounded-xl bg-slate-50 border border-slate-200 focus:outline-hidden focus:ring-2 focus:ring-blue-500 text-slate-800 font-mono font-bold uppercase">
                </div>
            </div>
        </div>

        <!-- SECTION 5: Mandatory Document Uploads -->
        <div class="bg-white rounded-3xl border border-slate-200/90 shadow-xs p-6 sm:p-8 space-y-5">
            <div class="flex items-center gap-2.5 pb-3 border-b border-slate-100">
                <div class="w-7 h-7 rounded-lg bg-blue-600 text-white flex items-center justify-center font-bold text-xs">5</div>
                <div>
                    <h2 class="text-sm font-bold text-slate-900">Mandatory Document Attachments</h2>
                    <p class="text-[11px] text-slate-500">Same upload requirements and formats as the candidate onboarding portal.</p>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                <!-- Passport Photo (Mandatory) -->
                <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200 space-y-2.5">
                    <div class="flex items-center justify-between">
                        <label class="block text-xs font-bold text-slate-800">
                            Passport Photograph <span class="text-rose-500">*</span>
                        </label>
                        <span class="text-[10px] text-slate-400">JPG, JPEG, PNG (max 5 MB)</span>
                    </div>

                    @if (!empty($tempDocs['passport_photo']['file_name']))
                        <div class="p-2.5 rounded-xl bg-emerald-50 border border-emerald-200 flex items-center justify-between gap-2">
                            <div class="flex items-center gap-2 min-w-0">
                                <svg class="w-4 h-4 text-emerald-600 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/>
                                </svg>
                                <div class="truncate">
                                    <p class="text-xs font-bold text-emerald-900 truncate">{{ $tempDocs['passport_photo']['file_name'] }}</p>
                                    <p class="text-[10px] text-emerald-700 font-medium">{{ $tempDocs['passport_photo']['file_size_formatted'] ?? 'Retained document' }} &bull; Ready</p>
                                </div>
                            </div>
                            <span class="text-[10px] font-bold text-emerald-700 bg-emerald-100/80 px-2 py-0.5 rounded-md flex-shrink-0">Saved</span>
                        </div>
                    @endif

                    <div>
                        <input type="file" name="passport_photo" id="input_passport_photo" accept=".jpg,.jpeg,.png"
                               {{ (empty($tempDocs['passport_photo']) && !($candidate && $candidate->documents()->where('document_type', 'passport_photo')->exists())) ? 'required' : '' }}
                               onchange="handleDocumentFileChange(this, 'preview_passport_photo')"
                               class="block w-full text-xs text-slate-500 file:mr-2.5 file:py-1.5 file:px-3 file:rounded-xl file:border-0 file:text-xs file:font-semibold file:bg-blue-50 file:text-blue-700 hover:file:bg-blue-100 cursor-pointer transition-colors">
                        <div id="preview_passport_photo" class="hidden mt-1.5 text-[11px] text-blue-600 font-semibold flex items-center gap-1.5 truncate">
                            <span>📎</span>
                            <span class="doc-preview-name truncate"></span>
                        </div>
                    </div>
                </div>

                <!-- Digital Signature (Mandatory) -->
                <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200 space-y-2.5">
                    <div class="flex items-center justify-between">
                        <label class="block text-xs font-bold text-slate-800">
                            Digital Signature <span class="text-rose-500">*</span>
                        </label>
                        <span class="text-[10px] text-slate-400">PDF, JPG, PNG (max 5 MB)</span>
                    </div>

                    @if (!empty($tempDocs['digital_signature']['file_name']))
                        <div class="p-2.5 rounded-xl bg-emerald-50 border border-emerald-200 flex items-center justify-between gap-2">
                            <div class="flex items-center gap-2 min-w-0">
                                <svg class="w-4 h-4 text-emerald-600 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/>
                                </svg>
                                <div class="truncate">
                                    <p class="text-xs font-bold text-emerald-900 truncate">{{ $tempDocs['digital_signature']['file_name'] }}</p>
                                    <p class="text-[10px] text-emerald-700 font-medium">{{ $tempDocs['digital_signature']['file_size_formatted'] ?? 'Retained document' }} &bull; Ready</p>
                                </div>
                            </div>
                            <span class="text-[10px] font-bold text-emerald-700 bg-emerald-100/80 px-2 py-0.5 rounded-md flex-shrink-0">Saved</span>
                        </div>
                    @endif

                    <div>
                        <input type="file" name="digital_signature" id="input_digital_signature" accept=".pdf,.jpg,.jpeg,.png"
                               {{ (empty($tempDocs['digital_signature']) && !($candidate && $candidate->documents()->where('document_type', 'digital_signature')->exists())) ? 'required' : '' }}
                               onchange="handleDocumentFileChange(this, 'preview_digital_signature')"
                               class="block w-full text-xs text-slate-500 file:mr-2.5 file:py-1.5 file:px-3 file:rounded-xl file:border-0 file:text-xs file:font-semibold file:bg-blue-50 file:text-blue-700 hover:file:bg-blue-100 cursor-pointer transition-colors">
                        <div id="preview_digital_signature" class="hidden mt-1.5 text-[11px] text-blue-600 font-semibold flex items-center gap-1.5 truncate">
                            <span>📎</span>
                            <span class="doc-preview-name truncate"></span>
                        </div>
                    </div>
                </div>

                <!-- Aadhaar Card Copy (Mandatory) -->
                <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200 space-y-2.5">
                    <div class="flex items-center justify-between">
                        <label class="block text-xs font-bold text-slate-800">
                            Aadhaar Card Copy <span class="text-rose-500">*</span>
                        </label>
                        <span class="text-[10px] text-slate-400">PDF, JPG, PNG (max 5 MB)</span>
                    </div>

                    @if (!empty($tempDocs['aadhaar_card']['file_name']))
                        <div class="p-2.5 rounded-xl bg-emerald-50 border border-emerald-200 flex items-center justify-between gap-2">
                            <div class="flex items-center gap-2 min-w-0">
                                <svg class="w-4 h-4 text-emerald-600 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/>
                                </svg>
                                <div class="truncate">
                                    <p class="text-xs font-bold text-emerald-900 truncate">{{ $tempDocs['aadhaar_card']['file_name'] }}</p>
                                    <p class="text-[10px] text-emerald-700 font-medium">{{ $tempDocs['aadhaar_card']['file_size_formatted'] ?? 'Retained document' }} &bull; Ready</p>
                                </div>
                            </div>
                            <span class="text-[10px] font-bold text-emerald-700 bg-emerald-100/80 px-2 py-0.5 rounded-md flex-shrink-0">Saved</span>
                        </div>
                    @endif

                    <div>
                        <input type="file" name="aadhaar_card" id="input_aadhaar_card" accept=".pdf,.jpg,.jpeg,.png"
                               {{ (empty($tempDocs['aadhaar_card']) && !($candidate && $candidate->documents()->where('document_type', 'aadhaar_card')->exists())) ? 'required' : '' }}
                               onchange="handleDocumentFileChange(this, 'preview_aadhaar_card')"
                               class="block w-full text-xs text-slate-500 file:mr-2.5 file:py-1.5 file:px-3 file:rounded-xl file:border-0 file:text-xs file:font-semibold file:bg-blue-50 file:text-blue-700 hover:file:bg-blue-100 cursor-pointer transition-colors">
                        <div id="preview_aadhaar_card" class="hidden mt-1.5 text-[11px] text-blue-600 font-semibold flex items-center gap-1.5 truncate">
                            <span>📎</span>
                            <span class="doc-preview-name truncate"></span>
                        </div>
                    </div>
                </div>

                <!-- PAN Card Copy (Optional) -->
                <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200 space-y-2.5">
                    <div class="flex items-center justify-between">
                        <label class="block text-xs font-bold text-slate-800">
                            PAN Card Copy
                        </label>
                        <span class="text-[10px] text-slate-400">PDF, JPG, PNG (max 5 MB)</span>
                    </div>

                    @if (!empty($tempDocs['pan_card']['file_name']))
                        <div class="p-2.5 rounded-xl bg-emerald-50 border border-emerald-200 flex items-center justify-between gap-2">
                            <div class="flex items-center gap-2 min-w-0">
                                <svg class="w-4 h-4 text-emerald-600 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/>
                                </svg>
                                <div class="truncate">
                                    <p class="text-xs font-bold text-emerald-900 truncate">{{ $tempDocs['pan_card']['file_name'] }}</p>
                                    <p class="text-[10px] text-emerald-700 font-medium">{{ $tempDocs['pan_card']['file_size_formatted'] ?? 'Retained document' }} &bull; Ready</p>
                                </div>
                            </div>
                            <span class="text-[10px] font-bold text-emerald-700 bg-emerald-100/80 px-2 py-0.5 rounded-md flex-shrink-0">Saved</span>
                        </div>
                    @endif

                    <div>
                        <input type="file" name="pan_card" id="input_pan_card" accept=".pdf,.jpg,.jpeg,.png"
                               onchange="handleDocumentFileChange(this, 'preview_pan_card')"
                               class="block w-full text-xs text-slate-500 file:mr-2.5 file:py-1.5 file:px-3 file:rounded-xl file:border-0 file:text-xs file:font-semibold file:bg-slate-100 file:text-slate-700 hover:file:bg-slate-200 cursor-pointer transition-colors">
                        <div id="preview_pan_card" class="hidden mt-1.5 text-[11px] text-blue-600 font-semibold flex items-center gap-1.5 truncate">
                            <span>📎</span>
                            <span class="doc-preview-name truncate"></span>
                        </div>
                    </div>
                </div>

                <!-- Bank Passbook / Cheque (Optional) -->
                <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200 space-y-2.5">
                    <div class="flex items-center justify-between">
                        <label class="block text-xs font-bold text-slate-800">
                            Bank Passbook / Cheque
                        </label>
                        <span class="text-[10px] text-slate-400">PDF, JPG, PNG (max 5 MB)</span>
                    </div>

                    @if (!empty($tempDocs['bank_passbook']['file_name']))
                        <div class="p-2.5 rounded-xl bg-emerald-50 border border-emerald-200 flex items-center justify-between gap-2">
                            <div class="flex items-center gap-2 min-w-0">
                                <svg class="w-4 h-4 text-emerald-600 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/>
                                </svg>
                                <div class="truncate">
                                    <p class="text-xs font-bold text-emerald-900 truncate">{{ $tempDocs['bank_passbook']['file_name'] }}</p>
                                    <p class="text-[10px] text-emerald-700 font-medium">{{ $tempDocs['bank_passbook']['file_size_formatted'] ?? 'Retained document' }} &bull; Ready</p>
                                </div>
                            </div>
                            <span class="text-[10px] font-bold text-emerald-700 bg-emerald-100/80 px-2 py-0.5 rounded-md flex-shrink-0">Saved</span>
                        </div>
                    @endif

                    <div>
                        <input type="file" name="bank_passbook" id="input_bank_passbook" accept=".pdf,.jpg,.jpeg,.png"
                               onchange="handleDocumentFileChange(this, 'preview_bank_passbook')"
                               class="block w-full text-xs text-slate-500 file:mr-2.5 file:py-1.5 file:px-3 file:rounded-xl file:border-0 file:text-xs file:font-semibold file:bg-slate-100 file:text-slate-700 hover:file:bg-slate-200 cursor-pointer transition-colors">
                        <div id="preview_bank_passbook" class="hidden mt-1.5 text-[11px] text-blue-600 font-semibold flex items-center gap-1.5 truncate">
                            <span>📎</span>
                            <span class="doc-preview-name truncate"></span>
                        </div>
                    </div>
                </div>

                <!-- Salary Slips (Optional) -->
                <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200 space-y-2.5">
                    <div class="flex items-center justify-between">
                        <label class="block text-xs font-bold text-slate-800">
                            Previous Salary Slips
                        </label>
                        <span class="text-[10px] text-slate-400">PDF document (max 5 MB)</span>
                    </div>

                    @if (!empty($tempDocs['salary_slips']['file_name']))
                        <div class="p-2.5 rounded-xl bg-emerald-50 border border-emerald-200 flex items-center justify-between gap-2">
                            <div class="flex items-center gap-2 min-w-0">
                                <svg class="w-4 h-4 text-emerald-600 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/>
                                </svg>
                                <div class="truncate">
                                    <p class="text-xs font-bold text-emerald-900 truncate">{{ $tempDocs['salary_slips']['file_name'] }}</p>
                                    <p class="text-[10px] text-emerald-700 font-medium">{{ $tempDocs['salary_slips']['file_size_formatted'] ?? 'Retained document' }} &bull; Ready</p>
                                </div>
                            </div>
                            <span class="text-[10px] font-bold text-emerald-700 bg-emerald-100/80 px-2 py-0.5 rounded-md flex-shrink-0">Saved</span>
                        </div>
                    @endif

                    <div>
                        <input type="file" name="salary_slips" id="input_salary_slips" accept=".pdf"
                               onchange="handleDocumentFileChange(this, 'preview_salary_slips')"
                               class="block w-full text-xs text-slate-500 file:mr-2.5 file:py-1.5 file:px-3 file:rounded-xl file:border-0 file:text-xs file:font-semibold file:bg-slate-100 file:text-slate-700 hover:file:bg-slate-200 cursor-pointer transition-colors">
                        <div id="preview_salary_slips" class="hidden mt-1.5 text-[11px] text-blue-600 font-semibold flex items-center gap-1.5 truncate">
                            <span>📎</span>
                            <span class="doc-preview-name truncate"></span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- SECTION 6: Declaration & Submit -->
        <div class="bg-white rounded-3xl border border-slate-200/90 shadow-xs p-6 sm:p-8 space-y-4">
            <label class="flex items-start gap-3 cursor-pointer">
                <input type="checkbox" name="declaration_accepted" value="1" required checked
                       class="w-4 h-4 rounded text-blue-600 focus:ring-blue-500 border-slate-300 mt-0.5">
                <div class="text-xs text-slate-600 leading-relaxed">
                    <strong class="text-slate-800">Authorized Personnel Declaration:</strong>
                    I confirm that the above employee details, master assignments, and statutory credentials have been thoroughly reviewed and verified in accordance with corporate policies and enrollment compliance rules.
                </div>
            </label>

            <div class="pt-4 border-t border-slate-100 flex items-center justify-end gap-3">
                <a href="{{ route('employees.index') }}" class="px-5 py-2.5 rounded-xl border border-slate-200 text-slate-600 hover:bg-slate-50 text-xs font-bold transition-colors">
                    Cancel
                </a>
                <button type="submit" class="px-6 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold shadow-sm shadow-blue-500/20 transition-all hover:scale-102 cursor-pointer">
                    Enroll & Create Employee
                </button>
            </div>
        </div>
    </form>
</div>
@endsection
