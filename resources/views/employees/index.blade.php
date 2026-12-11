@extends('layouts.app')

@section('content')
<div class="space-y-6" x-data="{
    statusModal: false,
    activeEmployeeId: null,
    activeEmployeeName: '',
    activeStatus: 'probation',
    openStatusModal(id, name, status) {
        this.activeEmployeeId = id;
        this.activeEmployeeName = name;
        this.activeStatus = status;
        this.statusModal = true;
    }
}">

    <!-- Page Header & Action Bar -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <div class="flex items-center gap-2">
                <h1 class="text-2xl font-bold tracking-tight text-slate-900">Employee Management</h1>
                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-extrabold uppercase bg-blue-100 text-blue-700">Staff Records</span>
            </div>
            <p class="text-xs sm:text-sm text-slate-500 font-medium mt-0.5">
                Centralized employee master: view credentials, manage roles, track joining dates, and export staff records.
            </p>
        </div>

        <div class="flex items-center gap-2.5 flex-wrap flex-shrink-0">
            <!-- Export Options Dropdown -->
            <div class="relative" x-data="{ open: false }" @click.outside="open = false">
                <button type="button" @click="open = !open" 
                        class="inline-flex items-center gap-1.5 px-3.5 py-2.5 rounded-xl bg-white hover:bg-slate-50 text-slate-700 font-bold text-xs border border-slate-200 transition-all shadow-2xs hover:scale-102 cursor-pointer">
                    <svg class="w-4 h-4 text-emerald-600" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.88V16.5M7.5 12l4.5 4.5m0 0l4.5-4.5M12 3v13.5" />
                    </svg>
                    <span>Export</span>
                    <svg class="w-3.5 h-3.5 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" /></svg>
                </button>

                <div x-show="open" x-cloak class="absolute right-0 mt-2 w-48 bg-white rounded-2xl shadow-lg border border-slate-100 py-1.5 z-30">
                    <a href="{{ route('employees.export', array_merge(request()->query(), ['format' => 'excel'])) }}" 
                       class="flex items-center gap-2.5 px-4 py-2 text-xs text-slate-700 hover:bg-slate-50 font-semibold">
                        <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                        <span>Download Excel (.xls)</span>
                    </a>
                    <a href="{{ route('employees.export', array_merge(request()->query(), ['format' => 'csv'])) }}" 
                       class="flex items-center gap-2.5 px-4 py-2 text-xs text-slate-700 hover:bg-slate-50 font-semibold">
                        <span class="w-2 h-2 rounded-full bg-blue-500"></span>
                        <span>Download CSV (.csv)</span>
                    </a>
                </div>
            </div>

            <!-- Add New Employee Button -->
            @can('employees.create')
                <a href="{{ route('employees.create') }}" 
                   class="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-bold text-xs sm:text-sm shadow-sm shadow-blue-500/20 transition-all hover:scale-102 cursor-pointer whitespace-nowrap">
                    <svg class="w-4 h-4 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                    </svg>
                    <span>+ Add New Employee</span>
                </a>
            @endcan
        </div>
    </div>

    <!-- Top Metric Cards -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white p-5 rounded-2xl border border-slate-200/90 shadow-xs">
            <span class="text-xs font-bold text-slate-400 uppercase tracking-wider">Total Headcount</span>
            <div class="text-2xl sm:text-3xl font-extrabold text-slate-900 mt-1">{{ $stats['total'] }}</div>
            <span class="text-[11px] text-slate-400 mt-0.5 block font-medium">All recorded staff</span>
        </div>
        <div class="bg-white p-5 rounded-2xl border border-emerald-200/80 shadow-xs">
            <span class="text-xs font-bold text-emerald-600 uppercase tracking-wider">Active & Confirmed</span>
            <div class="text-2xl sm:text-3xl font-extrabold text-emerald-700 mt-1">{{ $stats['active_confirmed'] }}</div>
            <span class="text-[11px] text-slate-400 mt-0.5 block font-medium">Regular personnel</span>
        </div>
        <div class="bg-white p-5 rounded-2xl border border-amber-200/80 shadow-xs">
            <span class="text-xs font-bold text-amber-600 uppercase tracking-wider">On Probation</span>
            <div class="text-2xl sm:text-3xl font-extrabold text-amber-700 mt-1">{{ $stats['probation'] }}</div>
            <span class="text-[11px] text-slate-400 mt-0.5 block font-medium">Trial period</span>
        </div>
        <div class="bg-white p-5 rounded-2xl border border-blue-200/80 shadow-xs">
            <span class="text-xs font-bold text-blue-600 uppercase tracking-wider">Joined This Month</span>
            <div class="text-2xl sm:text-3xl font-extrabold text-blue-700 mt-1">{{ $stats['joined_this_month'] }}</div>
            <span class="text-[11px] text-slate-400 mt-0.5 block font-medium">New enrollments</span>
        </div>
    </div>

    <!-- Filter & Search Toolbar Card -->
    <div class="bg-white rounded-3xl border border-slate-200/90 p-5 shadow-xs space-y-4">
        <form method="GET" action="{{ route('employees.index') }}" class="space-y-4">
            <!-- Row 1: Search, Company, Department, Role, Status -->
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3">
                <!-- Search -->
                <div class="relative">
                    <input type="text" name="search" value="{{ $search }}" placeholder="Search name, ID, phone, email..." 
                           class="w-full pl-9 pr-3 py-2 text-xs rounded-xl bg-slate-50 border border-slate-200 focus:outline-hidden focus:ring-2 focus:ring-blue-500 text-slate-800">
                    <svg class="w-4 h-4 text-slate-400 absolute left-2.5 top-2.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                    </svg>
                </div>

                <!-- Company Filter (For Super Admin and Platform Admins) -->
                @if ($companies->isNotEmpty())
                    <div>
                        <select name="company_id" class="w-full px-3 py-2 text-xs rounded-xl bg-slate-50 border border-slate-200 focus:outline-hidden focus:ring-2 focus:ring-blue-500 text-slate-800 font-medium">
                            <option value="all">All Companies</option>
                            @foreach ($companies as $comp)
                                <option value="{{ $comp->id }}" {{ $companyFilter == $comp->id ? 'selected' : '' }}>
                                    {{ $comp->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                @endif

                <!-- Department -->
                <div>
                    <select name="department_id" class="w-full px-3 py-2 text-xs rounded-xl bg-slate-50 border border-slate-200 focus:outline-hidden focus:ring-2 focus:ring-blue-500 text-slate-800 font-medium">
                        <option value="">All Departments</option>
                        @foreach ($departments as $dept)
                            <option value="{{ $dept->id }}" {{ $deptFilter == $dept->id ? 'selected' : '' }}>
                                {{ $dept->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <!-- Role -->
                <div>
                    <select name="role_id" class="w-full px-3 py-2 text-xs rounded-xl bg-slate-50 border border-slate-200 focus:outline-hidden focus:ring-2 focus:ring-blue-500 text-slate-800 font-medium">
                        <option value="">All Roles</option>
                        @foreach ($roles ?? $designations as $r)
                            <option value="{{ $r->id }}" {{ ($roleFilter ?? $desigFilter ?? '') == $r->id ? 'selected' : '' }}>
                                {{ $r->name ?? $r->title }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <!-- Employment Status -->
                <div>
                    <select name="status" class="w-full px-3 py-2 text-xs rounded-xl bg-slate-50 border border-slate-200 focus:outline-hidden focus:ring-2 focus:ring-blue-500 text-slate-800 font-medium">
                        <option value="all">All Statuses</option>
                        <option value="probation" {{ $statusFilter === 'probation' ? 'selected' : '' }}>On Probation</option>
                        <option value="active" {{ $statusFilter === 'active' ? 'selected' : '' }}>Active</option>
                        <option value="confirmed" {{ $statusFilter === 'confirmed' ? 'selected' : '' }}>Confirmed</option>
                        <option value="notice_period" {{ $statusFilter === 'notice_period' ? 'selected' : '' }}>Notice Period</option>
                        <option value="resigned" {{ $statusFilter === 'resigned' ? 'selected' : '' }}>Resigned</option>
                        <option value="relieved" {{ $statusFilter === 'relieved' ? 'selected' : '' }}>Relieved</option>
                        <option value="terminated" {{ $statusFilter === 'terminated' ? 'selected' : '' }}>Terminated</option>
                    </select>
                </div>
            </div>

            <!-- Row 2: Date Joining Presets & Custom Range -->
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 pt-3 border-t border-slate-100">
                <div class="flex items-center gap-2 flex-wrap">
                    <span class="text-[11px] font-bold text-slate-400 uppercase tracking-wider mr-1">Joining Date:</span>
                    <a href="{{ route('employees.index', array_merge(request()->query(), ['date_preset' => 'today', 'from_date' => null, 'to_date' => null])) }}"
                       class="px-2.5 py-1 rounded-lg text-xs font-semibold transition-colors {{ $presetFilter === 'today' ? 'bg-blue-600 text-white' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}">
                        Today
                    </a>
                    <a href="{{ route('employees.index', array_merge(request()->query(), ['date_preset' => 'last_7_days', 'from_date' => null, 'to_date' => null])) }}"
                       class="px-2.5 py-1 rounded-lg text-xs font-semibold transition-colors {{ $presetFilter === 'last_7_days' ? 'bg-blue-600 text-white' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}">
                        Last 7 Days
                    </a>
                    <a href="{{ route('employees.index', array_merge(request()->query(), ['date_preset' => 'this_month', 'from_date' => null, 'to_date' => null])) }}"
                       class="px-2.5 py-1 rounded-lg text-xs font-semibold transition-colors {{ $presetFilter === 'this_month' ? 'bg-blue-600 text-white' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}">
                        This Month
                    </a>
                </div>

                <div class="flex items-center gap-2 flex-wrap">
                    <div class="flex items-center gap-1.5 text-xs">
                        <span class="text-slate-400 font-medium">From:</span>
                        <input type="date" name="from_date" value="{{ $fromDate }}" class="px-2.5 py-1 text-xs rounded-xl bg-slate-50 border border-slate-200 text-slate-800">
                        <span class="text-slate-400 font-medium">To:</span>
                        <input type="date" name="to_date" value="{{ $toDate }}" class="px-2.5 py-1 text-xs rounded-xl bg-slate-50 border border-slate-200 text-slate-800">
                    </div>

                    <button type="submit" class="px-4 py-1.5 bg-blue-600 hover:bg-blue-700 text-white font-bold text-xs rounded-xl shadow-xs transition-all cursor-pointer">
                        Filter
                    </button>
                    @if ($search || $deptFilter || $desigFilter || $statusFilter || $presetFilter || $fromDate || $toDate || $companyFilter)
                        <a href="{{ route('employees.index') }}" class="px-3 py-1.5 bg-slate-100 hover:bg-slate-200 text-slate-600 font-semibold text-xs rounded-xl transition-all">
                            Reset
                        </a>
                    @endif
                </div>
            </div>
        </form>
    </div>

    <!-- Employees Table Card -->
    <div class="bg-white rounded-3xl border border-slate-200/90 shadow-xs overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-50/80 text-slate-500 uppercase tracking-wider text-[10px] font-bold border-b border-slate-100">
                    <tr>
                        <th class="py-3.5 px-4">Employee</th>
                        <th class="py-3.5 px-3">Employee ID</th>
                        <th class="py-3.5 px-3">Company</th>
                        <th class="py-3.5 px-3">Role</th>
                        <th class="py-3.5 px-3">Department</th>
                        <th class="py-3.5 px-3">Mobile</th>
                        <th class="py-3.5 px-3">Email Address</th>
                        <th class="py-3.5 px-3">Date of Joining</th>
                        <th class="py-3.5 px-3 text-center">Status</th>
                        <th class="py-3.5 px-4 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 font-medium text-slate-700">
                    @forelse ($employees as $emp)
                        <tr class="hover:bg-slate-50/60 transition-colors">
                            <!-- Name & Avatar -->
                            <td class="py-3.5 px-4">
                                <div class="flex items-center gap-3">
                                    <div class="w-8 h-8 rounded-full bg-blue-100 text-blue-700 font-extrabold flex items-center justify-center text-xs flex-shrink-0">
                                        {{ strtoupper(substr($emp->first_name, 0, 1)) }}{{ strtoupper(substr($emp->last_name, 0, 1)) }}
                                    </div>
                                    <div class="min-w-0">
                                        <a href="{{ route('employees.show', $emp) }}" class="font-bold text-slate-900 hover:text-blue-600 transition-colors block truncate">
                                            {{ $emp->full_name }}
                                        </a>
                                        <span class="text-[10px] text-slate-400 block truncate">{{ $emp->personal_email ?: 'No personal email' }}</span>
                                    </div>
                                </div>
                            </td>

                            <!-- Employee Code -->
                            <td class="py-3.5 px-3 whitespace-nowrap">
                                <span class="font-mono text-slate-900 font-bold px-2 py-0.5 rounded-md bg-slate-100 text-[11px] border border-slate-200/80">
                                    {{ $emp->employee_code }}
                                </span>
                            </td>

                            <!-- Company -->
                            <td class="py-3.5 px-3 whitespace-nowrap">
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-indigo-50 text-indigo-700 border border-indigo-200">
                                    {{ $emp->company?->name ?? 'Default Company' }}
                                </span>
                            </td>

                            <!-- Role -->
                            <td class="py-3.5 px-3 whitespace-nowrap">
                                <span class="font-semibold text-slate-800">{{ $emp->role_name }}</span>
                            </td>

                            <!-- Department -->
                            <td class="py-3.5 px-3 whitespace-nowrap">
                                <span class="px-2 py-0.5 rounded-md text-[11px] font-semibold bg-slate-100 text-slate-700">
                                    {{ $emp->department_name }}
                                </span>
                            </td>

                            <!-- Mobile -->
                            <td class="py-3.5 px-3 whitespace-nowrap font-mono text-slate-600 text-[11px]">
                                {{ $emp->mobile }}
                            </td>

                            <!-- Official Email -->
                            <td class="py-3.5 px-3 whitespace-nowrap text-slate-600 text-[11px]">
                                {{ $emp->official_email }}
                            </td>

                            <!-- Date of Joining -->
                            <td class="py-3.5 px-3 whitespace-nowrap text-slate-600 text-[11px]">
                                {{ $emp->date_of_joining ? $emp->date_of_joining->format('d M Y') : '—' }}
                            </td>

                            <!-- Employment Status Badge -->
                            <td class="py-3.5 px-3 text-center whitespace-nowrap">
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wider border {{ $emp->status_badge_classes }}">
                                    {{ $emp->status_label }}
                                </span>
                            </td>

                            <!-- Actions Menu -->
                            <td class="py-3.5 px-4 text-right whitespace-nowrap">
                                <div class="inline-flex items-center gap-1.5">
                                    <!-- View Details -->
                                    <a href="{{ route('employees.show', $emp) }}" 
                                       title="View Details"
                                       class="p-1.5 rounded-lg text-slate-600 hover:text-blue-600 hover:bg-slate-100 transition-colors">
                                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                    </a>

                                    <!-- Edit -->
                                    @can('employees.edit')
                                        <a href="{{ route('employees.edit', $emp) }}" 
                                           title="Edit Employee"
                                           class="p-1.5 rounded-lg text-slate-600 hover:text-blue-600 hover:bg-slate-100 transition-colors">
                                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                                        </a>

                                        <!-- Change Status Modal Trigger -->
                                        <button type="button" 
                                                @click="openStatusModal({{ $emp->id }}, '{{ addslashes($emp->full_name) }}', '{{ $emp->employment_status }}')"
                                                title="Change Employment Status"
                                                class="p-1.5 rounded-lg text-slate-600 hover:text-amber-600 hover:bg-slate-100 transition-colors cursor-pointer">
                                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                                        </button>
                                    @endcan

                                    <!-- Download Joining Form PDF -->
                                    <a href="{{ route('employees.joining_form.download', $emp) }}" 
                                       title="Download Completed Joining Form (PDF)"
                                       class="p-1.5 rounded-lg text-slate-600 hover:text-emerald-600 hover:bg-slate-100 transition-colors">
                                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                                    </a>

                                    <!-- Delete -->
                                    @can('employees.delete')
                                        <form method="POST" action="{{ route('employees.destroy', $emp) }}" class="inline" onsubmit="return confirm('Are you sure you want to delete employee {{ addslashes($emp->full_name) }} ({{ $emp->employee_code }})?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" title="Delete Employee" class="p-1.5 rounded-lg text-slate-400 hover:text-rose-600 hover:bg-rose-50 transition-colors cursor-pointer">
                                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                            </button>
                                        </form>
                                    @endcan
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="10" class="py-12 text-center text-slate-400">
                                <div class="w-12 h-12 rounded-2xl bg-slate-100 text-slate-400 flex items-center justify-center mx-auto mb-2 text-xl">
                                    👥
                                </div>
                                <div class="text-sm font-bold text-slate-700">No Employees Found</div>
                                <p class="text-xs text-slate-400 mt-1">Adjust search parameters or click "+ Add New Employee" to enroll new staff.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($employees->hasPages())
            <div class="p-4 border-t border-slate-100 bg-slate-50/50">
                {{ $employees->links() }}
            </div>
        @endif
    </div>

    <!-- Change Status Modal -->
    <div x-show="statusModal" x-cloak class="fixed inset-0 z-50 overflow-y-auto" aria-labelledby="modal-title" role="dialog" aria-modal="true">
        <div class="flex items-center justify-center min-h-screen px-4 pt-4 pb-20 text-center sm:block sm:p-0">
            <div x-show="statusModal" @click="statusModal = false" class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs transition-opacity"></div>
            <span class="hidden sm:inline-block sm:align-middle sm:h-screen">&#8203;</span>
            <div x-show="statusModal" class="inline-block align-bottom bg-white rounded-3xl text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-md sm:w-full border border-slate-100">
                <form :action="'{{ url('employees') }}/' + activeEmployeeId + '/status'" method="POST">
                    @csrf
                    @method('PATCH')
                    <div class="p-6 space-y-4">
                        <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                            <h3 class="text-base font-extrabold text-slate-900">Change Employment Status</h3>
                            <button type="button" @click="statusModal = false" class="text-slate-400 hover:text-slate-600">&times;</button>
                        </div>
                        <p class="text-xs text-slate-600">
                            Updating status for <strong class="text-slate-900" x-text="activeEmployeeName"></strong>.
                        </p>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1.5">Employment Status</label>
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
                            <button type="button" @click="statusModal = false" class="px-4 py-2 text-xs font-semibold text-slate-600 hover:bg-slate-100 rounded-xl transition-colors">
                                Cancel
                            </button>
                            <button type="submit" class="px-5 py-2 text-xs font-bold text-white bg-blue-600 hover:bg-blue-700 rounded-xl transition-colors shadow-xs">
                                Update Status
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>

</div>
@endsection

