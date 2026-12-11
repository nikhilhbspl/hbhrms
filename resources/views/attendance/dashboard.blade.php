@extends('layouts.app')

@section('content')
<div class="space-y-6" x-data="attendanceDashboard()">

    <!-- Header Section -->
    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4 pb-2 border-b border-slate-200">
        <div class="min-w-0">
            <div class="flex items-center gap-2.5">
                <h1 class="text-2xl font-black text-slate-900 tracking-tight">
                    {{ ($canViewAll ?? true) ? 'Attendance Dashboard' : 'My Daily Attendance' }}
                </h1>
                <span class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-blue-50 text-blue-700 border border-blue-200">
                    {{ ($canViewAll ?? true) ? 'Real-time' : 'Personal Log' }}
                </span>
            </div>
            <p class="text-xs text-slate-500 mt-0.5">
                @if ($canViewAll ?? true)
                    Centralized multi-company and multi-location attendance monitoring with selfie & geofence verification.
                @else
                    View your daily check-in/check-out records, working hours, and face & geofence verification status.
                @endif
            </p>
        </div>

        <div class="flex items-center gap-2 shrink-0 flex-nowrap">
            @if(auth()->user()?->can('attendance.export') || auth()->user()?->can('attendance.view_all'))
                <a href="{{ route('attendance.export.daily', request()->query()) }}"
                   class="px-3.5 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs shadow-md shadow-emerald-600/20 flex items-center gap-1.5 transition-colors whitespace-nowrap shrink-0"
                   title="Export all filtered daily attendance records to Excel (.xlsx)">
                    <svg class="w-4 h-4 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                    </svg>
                    <span>Export Excel</span>
                </a>
            @endif

            <a href="{{ route('attendance.kiosk') }}" target="_blank"
               class="px-3.5 py-2 rounded-xl bg-gradient-to-r from-blue-600 to-indigo-600 hover:from-blue-700 hover:to-indigo-700 text-white font-bold text-xs shadow-md shadow-blue-500/20 flex items-center gap-2 transition-all whitespace-nowrap shrink-0">
                <span>📷</span>
                <span>Launch Kiosk Station</span>
            </a>

            @can('attendance.export')
                <a href="{{ route('attendance.reports.monthly') }}"
                   class="px-3.5 py-2 rounded-xl bg-white hover:bg-slate-50 text-slate-700 font-bold text-xs border border-slate-200 shadow-2xs flex items-center gap-1.5 transition-colors whitespace-nowrap shrink-0">
                    <svg class="w-4 h-4 text-slate-500" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                    <span>Monthly Reports</span>
                </a>
            @endcan
        </div>
    </div>

    <!-- Sub-navigation Pills -->
    <div class="flex items-center gap-2 border-b border-slate-200 pb-3 overflow-x-auto text-xs">
        <a href="{{ route('attendance.dashboard') }}"
           class="px-3 py-1.5 rounded-xl font-bold bg-blue-600 text-white shadow-2xs">
            Daily Attendance
        </a>
        @can('attendance.shift.manage')
            <a href="{{ route('attendance.shifts.index') }}"
               class="px-3 py-1.5 rounded-xl font-semibold text-slate-600 hover:bg-slate-100 transition-colors">
                Shift Management
            </a>
        @endcan
        @can('attendance.location.manage')
            <a href="{{ route('attendance.locations.index') }}"
               class="px-3 py-1.5 rounded-xl font-semibold text-slate-600 hover:bg-slate-100 transition-colors">
                Locations & Shops
            </a>
        @endcan
        @can('attendance.adjust')
            <a href="{{ route('attendance.adjustments.index') }}"
               class="px-3 py-1.5 rounded-xl font-semibold text-slate-600 hover:bg-slate-100 transition-colors">
                Audit Adjustments
            </a>
        @endcan
        @can('attendance.export')
            <a href="{{ route('attendance.reports.monthly') }}"
               class="px-3 py-1.5 rounded-xl font-semibold text-slate-600 hover:bg-slate-100 transition-colors">
                Salary Calculation Report
            </a>
        @endcan
    </div>

    <!-- Summary Metrics Cards -->
    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3.5">
        
        <!-- Total Staff -->
        <div class="bg-white rounded-2xl p-4 border border-slate-200 shadow-2xs space-y-1">
            <span class="text-[11px] font-bold text-slate-400 uppercase tracking-wider block">Total Staff</span>
            <div class="text-2xl font-black text-slate-900">{{ $metrics['total_employees'] }}</div>
            <span class="text-[10px] text-slate-400">Active roster</span>
        </div>

        <!-- Present Today -->
        <div class="bg-white rounded-2xl p-4 border border-emerald-100 shadow-2xs space-y-1">
            <span class="text-[11px] font-bold text-emerald-600 uppercase tracking-wider block">Present Today</span>
            <div class="text-2xl font-black text-emerald-700">{{ $metrics['present_today'] }}</div>
            <span class="text-[10px] text-emerald-600 font-semibold">Marked attendance</span>
        </div>

        <!-- Absent Today -->
        <div class="bg-white rounded-2xl p-4 border border-rose-100 shadow-2xs space-y-1">
            <span class="text-[11px] font-bold text-rose-600 uppercase tracking-wider block">Absent</span>
            <div class="text-2xl font-black text-rose-700">{{ $metrics['absent_today'] }}</div>
            <span class="text-[10px] text-rose-500 font-semibold">Not checked in</span>
        </div>

        <!-- Late Arrivals -->
        <div class="bg-white rounded-2xl p-4 border border-amber-100 shadow-2xs space-y-1">
            <span class="text-[11px] font-bold text-amber-600 uppercase tracking-wider block">Late Arrivals</span>
            <div class="text-2xl font-black text-amber-700">{{ $metrics['late_arrivals'] }}</div>
            <span class="text-[10px] text-amber-600 font-semibold">Exceeded grace</span>
        </div>

        <!-- Currently Working -->
        <div class="bg-white rounded-2xl p-4 border border-sky-100 shadow-2xs space-y-1">
            <span class="text-[11px] font-bold text-sky-600 uppercase tracking-wider block">In Progress</span>
            <div class="text-2xl font-black text-sky-700">{{ $metrics['currently_working'] }}</div>
            <span class="text-[10px] text-sky-600 font-semibold">On shift now</span>
        </div>

        <!-- Geofence Exceptions -->
        <div class="bg-white rounded-2xl p-4 border border-purple-100 shadow-2xs space-y-1">
            <span class="text-[11px] font-bold text-purple-600 uppercase tracking-wider block">Geofence Flag</span>
            <div class="text-2xl font-black text-purple-700">{{ $metrics['geofence_exceptions'] }}</div>
            <span class="text-[10px] text-purple-600 font-semibold">Requires review</span>
        </div>

    </div>

    <!-- Filter & Search Bar -->
    <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-2xs">
        <form method="GET" action="{{ route('attendance.dashboard') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-3">
            
            <!-- Date Filter -->
            <div>
                <label class="block text-[11px] font-bold text-slate-500 mb-1">Attendance Date</label>
                <input type="date" name="date" value="{{ $targetDate }}" onchange="this.form.submit()"
                       class="w-full px-3 py-2 rounded-xl bg-slate-50 border border-slate-200 text-xs font-semibold text-slate-800 focus:outline-none focus:ring-2 focus:ring-blue-500">
            </div>

            <!-- Company Filter -->
            @if (($canViewAll ?? true) && $companies->count() > 1)
                <div>
                    <label class="block text-[11px] font-bold text-slate-500 mb-1">Company / Client</label>
                    <select name="company_id" onchange="this.form.submit()"
                            class="w-full px-3 py-2 rounded-xl bg-slate-50 border border-slate-200 text-xs font-semibold text-slate-800 focus:outline-none focus:ring-2 focus:ring-blue-500">
                        <option value="all" {{ empty($selectedCompanyId) || $selectedCompanyId === 'all' ? 'selected' : '' }}>All Companies</option>
                        @foreach ($companies as $comp)
                            <option value="{{ $comp->id }}" {{ (string)$selectedCompanyId === (string)$comp->id ? 'selected' : '' }}>
                                {{ $comp->name }}
                            </option>
                        @endforeach
                    </select>
                </div>
            @endif

            <!-- Location Filter -->
            @if ($canViewAll ?? true)
                <div>
                    <label class="block text-[11px] font-bold text-slate-500 mb-1">Shop / Office</label>
                    <select name="location_id" onchange="this.form.submit()"
                            class="w-full px-3 py-2 rounded-xl bg-slate-50 border border-slate-200 text-xs font-semibold text-slate-800 focus:outline-none focus:ring-2 focus:ring-blue-500">
                        <option value="all">All Locations</option>
                        @foreach ($locations as $loc)
                            <option value="{{ $loc->id }}" {{ (string)$selectedLocationId === (string)$loc->id ? 'selected' : '' }}>
                                {{ $loc->name }}
                            </option>
                        @endforeach
                    </select>
                </div>
            @endif

            <!-- Shift Filter -->
            <div>
                <label class="block text-[11px] font-bold text-slate-500 mb-1">Shift</label>
                <select name="shift_id" onchange="this.form.submit()"
                        class="w-full px-3 py-2 rounded-xl bg-slate-50 border border-slate-200 text-xs font-semibold text-slate-800 focus:outline-none focus:ring-2 focus:ring-blue-500">
                    <option value="all">All Shifts</option>
                    @foreach ($shifts as $s)
                        <option value="{{ $s->id }}" {{ (string)$selectedShiftId === (string)$s->id ? 'selected' : '' }}>
                            {{ $s->name }} ({{ $s->formatted_timings }})
                        </option>
                    @endforeach
                </select>
            </div>

            <!-- Status Filter -->
            <div>
                <label class="block text-[11px] font-bold text-slate-500 mb-1">Status</label>
                <select name="status" onchange="this.form.submit()"
                        class="w-full px-3 py-2 rounded-xl bg-slate-50 border border-slate-200 text-xs font-semibold text-slate-800 focus:outline-none focus:ring-2 focus:ring-blue-500">
                    <option value="all">All Statuses</option>
                    <option value="present" {{ $selectedStatus === 'present' ? 'selected' : '' }}>Present</option>
                    <option value="late" {{ $selectedStatus === 'late' ? 'selected' : '' }}>Late</option>
                    <option value="half_day" {{ $selectedStatus === 'half_day' ? 'selected' : '' }}>Half Day</option>
                    <option value="in_progress" {{ $selectedStatus === 'in_progress' ? 'selected' : '' }}>In Progress</option>
                </select>
            </div>

            <!-- Search Filter -->
            @if ($canViewAll ?? true)
                <div class="flex items-end gap-2">
                    <div class="w-full">
                        <label class="block text-[11px] font-bold text-slate-500 mb-1">Search Employee</label>
                        <input type="text" name="search" value="{{ $search }}" placeholder="Code or Name..."
                               class="w-full px-3 py-2 rounded-xl bg-slate-50 border border-slate-200 text-xs text-slate-800 focus:outline-none focus:ring-2 focus:ring-blue-500">
                    </div>
                    <button type="submit" class="px-3 py-2 rounded-xl bg-slate-800 hover:bg-slate-700 text-white text-xs font-bold transition-colors">
                        🔍
                    </button>
                </div>
            @endif

        </form>
    </div>

    <!-- Daily Attendance Records Table -->
    <div class="bg-white rounded-2xl border border-slate-200 shadow-2xs overflow-hidden">
        <div class="px-5 py-3 border-b border-slate-100 flex items-center justify-between bg-white flex-wrap gap-2">
            <div class="text-xs font-bold text-slate-700 flex items-center gap-2">
                <span>Daily Records</span>
                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-slate-100 text-slate-600">
                    {{ $attendanceRecords->total() }} {{ Str::plural('record', $attendanceRecords->total()) }}
                </span>
            </div>
            @if(auth()->user()?->can('attendance.export') || auth()->user()?->can('attendance.view_all'))
                <a href="{{ route('attendance.export.daily', request()->query()) }}"
                   class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-emerald-50 hover:bg-emerald-100 text-emerald-700 text-xs font-bold border border-emerald-200 transition-colors"
                   title="Export all {{ $attendanceRecords->total() }} filtered records to Excel (.xlsx)">
                    <svg class="w-3.5 h-3.5 text-emerald-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                    </svg>
                    <span>Export Excel</span>
                </a>
            @endif
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-xs">
                <thead>
                    <tr class="bg-slate-50/80 border-b border-slate-200 text-[11px] uppercase tracking-wider text-slate-500 font-extrabold">
                        <th class="py-3 px-4">Employee</th>
                        <th class="py-3 px-4">Company & Location</th>
                        <th class="py-3 px-4">Shift</th>
                        <th class="py-3 px-4">Check In</th>
                        <th class="py-3 px-4">Check Out</th>
                        <th class="py-3 px-4">Duration</th>
                        <th class="py-3 px-4">Status</th>
                        <th class="py-3 px-4">Verification</th>
                        <th class="py-3 px-4 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($attendanceRecords as $record)
                        <tr class="hover:bg-slate-50/80 transition-colors">
                            
                            <!-- Employee Code & Name -->
                            <td class="py-3.5 px-4">
                                <div class="flex items-center gap-2.5">
                                    <div class="w-8 h-8 rounded-full bg-slate-900 text-white font-extrabold text-[11px] flex items-center justify-center flex-shrink-0">
                                        {{ strtoupper(substr($record->employee?->first_name ?? 'E', 0, 1)) }}
                                    </div>
                                    <div>
                                        <div class="font-extrabold text-slate-900 text-xs hover:text-blue-600">
                                            {{ $record->employee?->full_name }}
                                        </div>
                                        <span class="text-[10px] font-mono text-slate-400 font-bold">{{ $record->employee?->employee_code }}</span>
                                    </div>
                                </div>
                            </td>

                            <!-- Company & Location -->
                            <td class="py-3.5 px-4">
                                <div class="font-bold text-slate-800">{{ $record->location?->name ?? 'Head Office' }}</div>
                                <div class="text-[10px] text-slate-400">{{ $record->employee?->company?->name }}</div>
                            </td>

                            <!-- Shift -->
                            <td class="py-3.5 px-4 font-semibold text-slate-700">
                                {{ $record->shift?->name ?? 'General Shift' }}
                            </td>

                            <!-- Check In (Time + Photo preview) -->
                            <td class="py-3.5 px-4">
                                @if ($record->check_in_at)
                                    <div class="flex items-center gap-2">
                                        @if ($record->check_in_photo_path)
                                            <img src="{{ route('attendance.photo', [$record, 'check_in']) }}" alt="Selfie"
                                                 @click="openPhotoModal('{{ route('attendance.photo', [$record, 'check_in']) }}', '{{ $record->employee?->full_name }} - Check In')"
                                                 class="w-7 h-7 rounded-lg object-cover border border-slate-200 shadow-2xs cursor-pointer hover:scale-110 transition-transform">
                                        @endif
                                        <div>
                                            <span class="font-bold text-slate-900 block">{{ $record->check_in_at->format('h:i A') }}</span>
                                            @if ($record->check_in_status === 'late')
                                                <span class="text-[10px] font-bold text-amber-600 block">Late (+{{ $record->late_formatted }})</span>
                                            @endif
                                        </div>
                                    </div>
                                @else
                                    <span class="text-slate-400">—</span>
                                @endif
                            </td>

                            <!-- Check Out (Time + Photo preview) -->
                            <td class="py-3.5 px-4">
                                @if ($record->check_out_at)
                                    <div class="flex items-center gap-2">
                                        @if ($record->check_out_photo_path)
                                            <img src="{{ route('attendance.photo', [$record, 'check_out']) }}" alt="Selfie"
                                                 @click="openPhotoModal('{{ route('attendance.photo', [$record, 'check_out']) }}', '{{ $record->employee?->full_name }} - Check Out')"
                                                 class="w-7 h-7 rounded-lg object-cover border border-slate-200 shadow-2xs cursor-pointer hover:scale-110 transition-transform">
                                        @endif
                                        <div>
                                            <span class="font-bold text-slate-900 block">{{ $record->check_out_at->format('h:i A') }}</span>
                                            @if ($record->check_out_status === 'early')
                                                <span class="text-[10px] font-bold text-rose-500 block">Early ({{ $record->early_formatted }})</span>
                                            @elseif ($record->check_out_status === 'overtime')
                                                <span class="text-[10px] font-bold text-indigo-600 block">OT ({{ $record->overtime_formatted }})</span>
                                            @endif
                                        </div>
                                    </div>
                                @else
                                    <span class="text-slate-400 font-italic">In progress</span>
                                @endif
                            </td>

                            <!-- Working Duration -->
                            <td class="py-3.5 px-4 font-mono font-bold text-slate-800">
                                {{ $record->working_hours_formatted }}
                            </td>

                            <!-- Attendance Status -->
                            <td class="py-3.5 px-4">
                                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-bold border {{ $record->status_badge_classes }}">
                                    {{ ucfirst(str_replace('_', ' ', $record->attendance_status)) }}
                                </span>
                            </td>

                            <!-- Face & GPS Verification -->
                            <td class="py-3.5 px-4">
                                <div class="flex flex-col gap-1 items-start">
                                    <!-- Face Verification Badge -->
                                    @if ($record->face_verification_status === 'verified')
                                        <span class="inline-flex items-center gap-1 text-[10px] font-bold text-emerald-700 bg-emerald-50 border border-emerald-200 px-2 py-0.5 rounded-full" title="Face matched & Liveness verified">
                                            <span>👤✓</span> Face Verified
                                        </span>
                                    @elseif ($record->face_verification_status === 'failed')
                                        <span class="inline-flex items-center gap-1 text-[10px] font-bold text-rose-700 bg-rose-50 border border-rose-200 px-2 py-0.5 rounded-full">
                                            <span>👤⚠️</span> Face Failed
                                        </span>
                                    @else
                                        <span class="inline-flex items-center gap-1 text-[10px] font-bold text-slate-600 bg-slate-50 border border-slate-200 px-2 py-0.5 rounded-full">
                                            <span>👤</span> {{ ucfirst($record->face_verification_status ?? 'Pending') }}
                                        </span>
                                    @endif

                                    <!-- GPS Geofence Badge -->
                                    @if ($record->verification_status === 'verified')
                                        <span class="inline-flex items-center gap-1 text-[10px] font-bold text-emerald-700 bg-emerald-50 border border-emerald-200 px-2 py-0.5 rounded-full" title="Inside shop geofence radius">
                                            <span>📍✓</span> GPS Verified
                                        </span>
                                    @elseif ($record->verification_status === 'manual_override')
                                        <span class="inline-flex items-center gap-1 text-[10px] font-bold text-blue-700 bg-blue-50 border border-blue-200 px-2 py-0.5 rounded-full">
                                            <span>✍️</span> HR Adjusted
                                        </span>
                                    @elseif ($record->verification_status === 'location_failed' || $record->verification_status === 'pending_review')
                                        <span class="inline-flex items-center gap-1 text-[10px] font-bold text-amber-700 bg-amber-50 border border-amber-200 px-2 py-0.5 rounded-full">
                                            <span>📍⚠️</span> No GPS
                                        </span>
                                    @else
                                        <span class="inline-flex items-center gap-1 text-[10px] font-bold text-rose-700 bg-rose-50 border border-rose-200 px-2 py-0.5 rounded-full" title="Punch outside registered geofence radius">
                                            <span>📍⚠️</span> Geofence Flag
                                        </span>
                                    @endif
                                </div>
                            </td>

                            <!-- Actions -->
                            <td class="py-3.5 px-4 text-right">
                                <div class="inline-flex items-center gap-1.5">
                                    <button type="button" @click="fetchRecordDetails({{ $record->id }})"
                                            title="View Full Punch Evidence"
                                            class="px-2.5 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold transition-colors cursor-pointer">
                                        View
                                    </button>

                                    @can('attendance.adjust')
                                        <button type="button" @click="openAdjustModal({{ $record->id }}, '{{ $record->employee?->full_name }}')"
                                                title="Adjust Attendance"
                                                class="px-2.5 py-1.5 rounded-lg bg-blue-50 hover:bg-blue-600 text-blue-700 hover:text-white border border-blue-200 text-xs font-semibold transition-colors cursor-pointer">
                                            Adjust
                                        </button>
                                    @endcan
                                </div>
                            </td>

                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="py-12 text-center text-slate-400">
                                <div class="w-12 h-12 rounded-2xl bg-slate-100 text-slate-400 flex items-center justify-center mx-auto text-xl mb-2">📋</div>
                                <p class="text-sm font-bold text-slate-600">No attendance records found for this date.</p>
                                <p class="text-xs text-slate-400 mt-0.5">Employees can check in via the Desktop Kiosk station.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($attendanceRecords->hasPages())
            <div class="px-4 py-3 border-t border-slate-200 bg-slate-50">
                {{ $attendanceRecords->links() }}
            </div>
        @endif
    </div>

    <!-- MODAL 1: VIEW FULL PUNCH DETAILS -->
    <div x-show="detailsModal" x-cloak
         class="fixed inset-0 z-50 overflow-y-auto bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4">
        <div class="bg-white rounded-3xl max-w-xl w-full p-6 shadow-2xl border border-slate-200 space-y-4" @click.away="detailsModal = false">
            <div class="flex items-center justify-between pb-2 border-b border-slate-100">
                <div>
                    <h3 class="text-base font-extrabold text-slate-900" x-text="activeRecord?.full_name"></h3>
                    <p class="text-xs text-slate-400 font-mono" x-text="activeRecord?.employee_code + ' · ' + activeRecord?.company_name"></p>
                </div>
                <button type="button" @click="detailsModal = false" class="text-slate-400 hover:text-slate-600 text-lg">✕</button>
            </div>

            <!-- Photos Comparison -->
            <div class="grid grid-cols-2 gap-4">
                <div class="bg-slate-50 rounded-2xl p-3 border border-slate-200 text-center space-y-2">
                    <span class="text-[11px] font-bold text-slate-500 uppercase block">Check In Selfie</span>
                    <template x-if="activeRecord?.check_in_photo_url">
                        <img :src="activeRecord.check_in_photo_url" class="w-full aspect-4/3 object-cover rounded-xl shadow-xs">
                    </template>
                    <template x-if="!activeRecord?.check_in_photo_url">
                        <div class="w-full aspect-4/3 bg-slate-200 rounded-xl flex items-center justify-center text-xs text-slate-400">No Photo</div>
                    </template>
                    <div class="text-[11px] font-bold text-slate-800" x-text="activeRecord?.check_in_at ? 'Time: ' + activeRecord.check_in_at : 'Not recorded'"></div>
                </div>

                <div class="bg-slate-50 rounded-2xl p-3 border border-slate-200 text-center space-y-2">
                    <span class="text-[11px] font-bold text-slate-500 uppercase block">Check Out Selfie</span>
                    <template x-if="activeRecord?.check_out_photo_url">
                        <img :src="activeRecord.check_out_photo_url" class="w-full aspect-4/3 object-cover rounded-xl shadow-xs">
                    </template>
                    <template x-if="!activeRecord?.check_out_photo_url">
                        <div class="w-full aspect-4/3 bg-slate-200 rounded-xl flex items-center justify-center text-xs text-slate-400">No Photo</div>
                    </template>
                    <div class="text-[11px] font-bold text-slate-800" x-text="activeRecord?.check_out_at ? 'Time: ' + activeRecord.check_out_at : 'In progress'"></div>
                </div>
            </div>

            <!-- Punch Audit Summary -->
            <div class="p-3.5 bg-slate-50 rounded-2xl border border-slate-200 text-xs space-y-2">
                <div class="flex justify-between">
                    <span class="text-slate-500">Location / Shop:</span>
                    <span class="font-bold text-slate-800" x-text="activeRecord?.location_name"></span>
                </div>
                <div class="flex justify-between">
                    <span class="text-slate-500">Assigned Shift:</span>
                    <span class="font-bold text-slate-800" x-text="activeRecord?.shift_name + ' (' + activeRecord?.shift_timings + ')'"></span>
                </div>
                <div class="flex justify-between">
                    <span class="text-slate-500">Total Working Duration:</span>
                    <span class="font-bold text-slate-800 font-mono" x-text="activeRecord?.working_hours"></span>
                </div>
                <template x-if="activeRecord?.late_duration && activeRecord.late_duration !== '—'">
                    <div class="flex justify-between">
                        <span class="text-amber-600 font-semibold">Late Arrival:</span>
                        <span class="font-bold text-amber-600 font-mono" x-text="activeRecord.late_duration"></span>
                    </div>
                </template>
                <template x-if="activeRecord?.early_duration && activeRecord.early_duration !== '—'">
                    <div class="flex justify-between">
                        <span class="text-rose-600 font-semibold">Early Departure:</span>
                        <span class="font-bold text-rose-600 font-mono" x-text="activeRecord.early_duration"></span>
                    </div>
                </template>
                <div class="flex justify-between">
                    <span class="text-slate-500">Face Verification:</span>
                    <span class="font-bold text-[10px]" :class="activeRecord?.face_verification_status === 'verified' ? 'text-emerald-700' : 'text-rose-600'" x-text="activeRecord?.face_verification_status === 'verified' ? '✓ Biometric Verified' : '⚠️ Pending / Unverified'"></span>
                </div>
                <div class="flex justify-between">
                    <span class="text-slate-500">GPS / Geofence:</span>
                    <span class="font-bold uppercase text-[10px]" :class="activeRecord?.verification_status === 'verified' ? 'text-emerald-700' : (activeRecord?.verification_status === 'location_failed' ? 'text-amber-600' : 'text-rose-600')" x-text="activeRecord?.verification_status_label || activeRecord?.verification_status"></span>
                </div>
                <template x-if="activeRecord?.distance_meters !== null && activeRecord?.distance_meters !== undefined">
                    <div class="flex justify-between text-[11px]">
                        <span class="text-slate-400">Distance to Office:</span>
                        <span class="font-semibold text-slate-700" x-text="activeRecord.distance_meters + 'm (Radius: ' + (activeRecord.geofence_radius || 100) + 'm)'"></span>
                    </div>
                </template>
            </div>

            <button type="button" @click="detailsModal = false" class="w-full py-2.5 rounded-xl bg-slate-800 text-white font-bold text-xs">
                Close
            </button>
        </div>
    </div>

    <!-- MODAL 2: HR ADJUSTMENT FORM -->
    <div x-show="adjustModal" x-cloak
         class="fixed inset-0 z-50 overflow-y-auto bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4">
        <div class="bg-white rounded-3xl max-w-md w-full p-6 shadow-2xl border border-slate-200 space-y-4" @click.away="adjustModal = false">
            <div>
                <h3 class="text-base font-extrabold text-slate-900">Adjust Attendance Record</h3>
                <p class="text-xs text-slate-500">Manual override with auditable reason for <strong class="text-slate-800" x-text="activeRecordName"></strong>.</p>
            </div>

            <form :action="'{{ url('/attendance/records') }}/' + activeRecordId + '/adjust'" method="POST" class="space-y-3 text-xs">
                @csrf
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block font-bold text-slate-600 mb-1">Check In Time</label>
                        <input type="time" name="new_check_in_at"
                               class="w-full p-2.5 rounded-xl bg-slate-50 border border-slate-200 font-semibold text-slate-800">
                    </div>
                    <div>
                        <label class="block font-bold text-slate-600 mb-1">Check Out Time</label>
                        <input type="time" name="new_check_out_at"
                               class="w-full p-2.5 rounded-xl bg-slate-50 border border-slate-200 font-semibold text-slate-800">
                    </div>
                </div>

                <div>
                    <label class="block font-bold text-slate-600 mb-1">Attendance Status <span class="text-rose-500">*</span></label>
                    <select name="new_status" required
                            class="w-full p-2.5 rounded-xl bg-slate-50 border border-slate-200 font-semibold text-slate-800">
                        <option value="present">Present</option>
                        <option value="late">Late</option>
                        <option value="half_day">Half Day</option>
                        <option value="absent">Absent</option>
                        <option value="on_leave">On Leave</option>
                        <option value="holiday">Holiday</option>
                        <option value="weekly_off">Weekly Off</option>
                    </select>
                </div>

                <div>
                    <label class="block font-bold text-slate-600 mb-1">Reason for Adjustment <span class="text-rose-500">*</span></label>
                    <input type="text" name="reason" required placeholder="e.g. Forgot to punch checkout / Desktop offline"
                           class="w-full p-2.5 rounded-xl bg-slate-50 border border-slate-200 text-slate-800">
                </div>

                <div>
                    <label class="block font-bold text-slate-600 mb-1">Remarks (Optional)</label>
                    <textarea name="remarks" rows="2" placeholder="Additional HR notes..."
                              class="w-full p-2.5 rounded-xl bg-slate-50 border border-slate-200 text-slate-800"></textarea>
                </div>

                <div class="flex items-center gap-2 pt-2">
                    <button type="button" @click="adjustModal = false" class="w-1/2 py-2.5 rounded-xl text-slate-600 hover:bg-slate-100 font-semibold">
                        Cancel
                    </button>
                    <button type="submit" class="w-1/2 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-bold shadow-md">
                        Save Adjustment
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- MODAL 3: FULL PHOTO LIGHTBOX -->
    <div x-show="photoModal" x-cloak
         class="fixed inset-0 z-50 bg-black/80 backdrop-blur-md flex items-center justify-center p-4" @click="photoModal = false">
        <div class="max-w-lg w-full bg-slate-900 p-4 rounded-3xl space-y-3" @click.stop>
            <div class="flex justify-between items-center text-white">
                <span class="text-xs font-bold" x-text="photoModalTitle"></span>
                <button type="button" @click="photoModal = false" class="text-slate-400 hover:text-white">✕</button>
            </div>
            <img :src="photoModalUrl" class="w-full rounded-2xl aspect-4/3 object-cover shadow-2xl">
        </div>
    </div>

</div>

<script>
    function attendanceDashboard() {
        return {
            detailsModal: false,
            adjustModal: false,
            photoModal: false,
            photoModalUrl: '',
            photoModalTitle: '',
            activeRecord: null,
            activeRecordId: null,
            activeRecordName: '',

            async fetchRecordDetails(recordId) {
                try {
                    const res = await fetch(`{{ url('/attendance/records') }}/${recordId}`);
                    const data = await res.json();
                    if (data.success) {
                        this.activeRecord = data.record;
                        this.detailsModal = true;
                    }
                } catch (e) {
                    alert('Could not load record details.');
                }
            },

            openAdjustModal(recordId, name) {
                this.activeRecordId = recordId;
                this.activeRecordName = name;
                this.adjustModal = true;
            },

            openPhotoModal(url, title) {
                this.photoModalUrl = url;
                this.photoModalTitle = title;
                this.photoModal = true;
            }
        };
    }
</script>
@endsection
