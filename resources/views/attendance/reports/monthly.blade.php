@extends('layouts.app')

@section('content')
<div class="space-y-6">

    <!-- Header Section -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 pb-2 border-b border-slate-200">
        <div>
            <div class="flex items-center gap-2.5">
                <h1 class="text-2xl font-black text-slate-900 tracking-tight">Monthly Attendance Register</h1>
                <span class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-indigo-50 text-indigo-700 border border-indigo-200">
                    {{ $reportData['month_label'] }}
                </span>
            </div>
            <p class="text-xs text-slate-500 mt-0.5">
                Consolidated monthly attendance matrix and salary calculation metrics for {{ $company->name }}.
            </p>
        </div>

        <div class="flex items-center gap-2.5 flex-wrap">
            <a href="{{ route('attendance.reports.export', request()->query()) }}"
               class="px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs shadow-md shadow-emerald-600/20 flex items-center gap-2 transition-all">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                </svg>
                <span>Export CSV for Payroll</span>
            </a>

            <button type="button" onclick="window.print()"
                    class="px-3.5 py-2 rounded-xl bg-white hover:bg-slate-50 text-slate-700 font-bold text-xs border border-slate-200 shadow-2xs flex items-center gap-1.5 transition-colors">
                <svg class="w-4 h-4 text-slate-500" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/>
                </svg>
                <span>Print Register</span>
            </button>

            <a href="{{ route('attendance.dashboard') }}"
               class="px-3.5 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-xs transition-colors">
                <span>&larr; Back to Dashboard</span>
            </a>
        </div>
    </div>

    <!-- Sub-navigation Pills -->
    <div class="flex items-center gap-2 border-b border-slate-200 pb-3 overflow-x-auto text-xs">
        <a href="{{ route('attendance.dashboard') }}"
           class="px-3 py-1.5 rounded-xl font-semibold text-slate-600 hover:bg-slate-100 transition-colors">
            Daily Attendance
        </a>
        <a href="{{ route('attendance.shifts.index') }}"
           class="px-3 py-1.5 rounded-xl font-semibold text-slate-600 hover:bg-slate-100 transition-colors">
            Shift Management
        </a>
        <a href="{{ route('attendance.locations.index') }}"
           class="px-3 py-1.5 rounded-xl font-semibold text-slate-600 hover:bg-slate-100 transition-colors">
            Locations & Shops
        </a>
        <a href="{{ route('attendance.adjustments.index') }}"
           class="px-3 py-1.5 rounded-xl font-semibold text-slate-600 hover:bg-slate-100 transition-colors">
            Audit Adjustments
        </a>
        <a href="{{ route('attendance.reports.monthly') }}"
           class="px-3 py-1.5 rounded-xl font-bold bg-blue-600 text-white shadow-2xs">
            Salary Register
        </a>
    </div>

    <!-- Filter Form -->
    <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-xs">
        <form method="GET" action="{{ route('attendance.reports.monthly') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3 items-end">
            
            @if ($isMultiCompany)
                <div>
                    <label class="block text-[11px] font-bold text-slate-500 uppercase tracking-wider mb-1">Company / Tenant</label>
                    <select name="company_id" class="w-full text-xs font-semibold rounded-xl border-slate-200 focus:border-blue-500 focus:ring-blue-500 bg-slate-50">
                        @foreach ($companies as $comp)
                            <option value="{{ $comp->id }}" {{ $company->id == $comp->id ? 'selected' : '' }}>
                                {{ $comp->name }} ({{ $comp->code }})
                            </option>
                        @endforeach
                    </select>
                </div>
            @else
                <input type="hidden" name="company_id" value="{{ $company->id }}">
            @endif

            <!-- Month -->
            <div>
                <label class="block text-[11px] font-bold text-slate-500 uppercase tracking-wider mb-1">Month</label>
                <select name="month" class="w-full text-xs font-semibold rounded-xl border-slate-200 focus:border-blue-500 focus:ring-blue-500 bg-slate-50">
                    @for ($m = 1; $m <= 12; $m++)
                        @php
                            $monthObj = \Carbon\Carbon::create(2026, $m, 1);
                        @endphp
                        <option value="{{ $m }}" {{ $month == $m ? 'selected' : '' }}>
                            {{ $monthObj->format('F') }}
                        </option>
                    @endfor
                </select>
            </div>

            <!-- Year -->
            <div>
                <label class="block text-[11px] font-bold text-slate-500 uppercase tracking-wider mb-1">Year</label>
                <select name="year" class="w-full text-xs font-semibold rounded-xl border-slate-200 focus:border-blue-500 focus:ring-blue-500 bg-slate-50">
                    @for ($y = \Carbon\Carbon::now()->year - 1; $y <= \Carbon\Carbon::now()->year + 1; $y++)
                        <option value="{{ $y }}" {{ $year == $y ? 'selected' : '' }}>
                            {{ $y }}
                        </option>
                    @endfor
                </select>
            </div>

            <!-- Location -->
            <div>
                <label class="block text-[11px] font-bold text-slate-500 uppercase tracking-wider mb-1">Location / Shop</label>
                <select name="location_id" class="w-full text-xs font-semibold rounded-xl border-slate-200 focus:border-blue-500 focus:ring-blue-500 bg-slate-50">
                    <option value="">All Locations</option>
                    @foreach ($locations as $loc)
                        <option value="{{ $loc->id }}" {{ $selectedLocationId == $loc->id ? 'selected' : '' }}>
                            {{ $loc->name }} ({{ $loc->code }})
                        </option>
                    @endforeach
                </select>
            </div>

            <!-- Department -->
            <div>
                <label class="block text-[11px] font-bold text-slate-500 uppercase tracking-wider mb-1">Department</label>
                <select name="department_id" class="w-full text-xs font-semibold rounded-xl border-slate-200 focus:border-blue-500 focus:ring-blue-500 bg-slate-50">
                    <option value="">All Departments</option>
                    @foreach ($departments as $dept)
                        <option value="{{ $dept->id }}" {{ $selectedDeptId == $dept->id ? 'selected' : '' }}>
                            {{ $dept->name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <!-- Actions -->
            <div class="sm:col-span-2 lg:col-span-5 flex items-center justify-end gap-2 pt-2 border-t border-slate-100">
                <a href="{{ route('attendance.reports.monthly', ['company_id' => $company->id]) }}"
                   class="px-3.5 py-1.5 rounded-xl border border-slate-200 text-slate-600 hover:bg-slate-50 text-xs font-bold transition-colors">
                    Reset Filters
                </a>
                <button type="submit"
                        class="px-4 py-1.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-bold text-xs shadow-xs transition-colors">
                    Generate Matrix
                </button>
            </div>
        </form>
    </div>

    <!-- Summary KPI Cards -->
    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3.5">
        <div class="p-4 rounded-2xl bg-white border border-slate-200 shadow-xs">
            <span class="text-[11px] font-bold text-slate-400 uppercase tracking-wider block">Employees</span>
            <div class="text-2xl font-black text-slate-800 mt-1">
                {{ $reportData['metrics']['total_employees'] }}
            </div>
            <span class="text-[11px] text-slate-500 font-medium">In selected filters</span>
        </div>

        <div class="p-4 rounded-2xl bg-white border border-slate-200 shadow-xs">
            <span class="text-[11px] font-bold text-emerald-600 uppercase tracking-wider block">Total Present</span>
            <div class="text-2xl font-black text-emerald-600 mt-1">
                {{ $reportData['metrics']['total_present_overall'] }}
            </div>
            <span class="text-[11px] text-slate-500 font-medium">Accumulated days</span>
        </div>

        <div class="p-4 rounded-2xl bg-white border border-slate-200 shadow-xs">
            <span class="text-[11px] font-bold text-rose-600 uppercase tracking-wider block">Total Absent</span>
            <div class="text-2xl font-black text-rose-600 mt-1">
                {{ $reportData['metrics']['total_absent_overall'] }}
            </div>
            <span class="text-[11px] text-slate-500 font-medium">Accumulated days</span>
        </div>

        <div class="p-4 rounded-2xl bg-white border border-slate-200 shadow-xs">
            <span class="text-[11px] font-bold text-blue-600 uppercase tracking-wider block">Calendar Days</span>
            <div class="text-2xl font-black text-blue-600 mt-1">
                {{ $reportData['total_calendar_days'] }}
            </div>
            <span class="text-[11px] text-slate-500 font-medium">{{ $reportData['month_label'] }}</span>
        </div>

        <div class="p-4 rounded-2xl bg-white border border-indigo-100 shadow-xs bg-indigo-50/20">
            <span class="text-[11px] font-bold text-indigo-600 uppercase tracking-wider block">Monthly Gross CTC</span>
            <div class="text-xl font-black text-indigo-900 mt-1">
                ₹{{ number_format($reportData['metrics']['total_gross_payroll'] ?? 0, 2) }}
            </div>
            <span class="text-[11px] text-slate-500 font-medium">Total base monthly CTC</span>
        </div>

        <div class="p-4 rounded-2xl bg-emerald-50/40 border border-emerald-200 shadow-xs">
            <span class="text-[11px] font-bold text-emerald-700 uppercase tracking-wider block">Calculated Net Salary</span>
            <div class="text-xl font-black text-emerald-800 mt-1">
                ₹{{ number_format($reportData['metrics']['total_net_payroll'] ?? 0, 2) }}
            </div>
            <span class="text-[11px] text-emerald-600 font-medium">After attendance deductions</span>
        </div>
    </div>

    <!-- Attendance Matrix Table -->
    <div class="bg-white rounded-2xl border border-slate-200 shadow-xs overflow-hidden">
        <div class="p-4 border-b border-slate-200 flex items-center justify-between flex-wrap gap-2">
            <div>
                <h2 class="text-sm font-bold text-slate-800">Monthly Attendance Register Matrix</h2>
                <p class="text-xs text-slate-500">
                    Use these figures for monthly payroll & salary processing. Days and hours are calculated using verified kiosk punches.
                </p>
            </div>
            <span class="text-xs font-semibold text-slate-500 bg-slate-100 px-3 py-1 rounded-lg">
                Total Personnel: {{ count($reportData['employees']) }}
            </span>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-xs">
                <thead>
                    <tr class="bg-slate-50 border-b border-slate-200 text-slate-600 font-bold uppercase tracking-wider text-[10px]">
                        <th class="py-3 px-3.5 whitespace-nowrap">Employee</th>
                        <th class="py-3 px-3 whitespace-nowrap">Department & Role</th>
                        <th class="py-3 px-3 whitespace-nowrap">Location / Shop</th>
                        <th class="py-3 px-2.5 text-center whitespace-nowrap" title="Calendar Days in Month">Cal.</th>
                        <th class="py-3 px-2.5 text-center whitespace-nowrap" title="Standard Working Days">Std Work</th>
                        <th class="py-3 px-2.5 text-center whitespace-nowrap bg-emerald-50 text-emerald-800" title="Present Days">Present</th>
                        <th class="py-3 px-2.5 text-center whitespace-nowrap bg-rose-50 text-rose-800" title="Absent Days">Absent</th>
                        <th class="py-3 px-2.5 text-center whitespace-nowrap" title="Half Days">Half</th>
                        <th class="py-3 px-2.5 text-center whitespace-nowrap" title="Late Arrival Days">Late</th>
                        <th class="py-3 px-2.5 text-center whitespace-nowrap" title="Early Departures">Early</th>
                        <th class="py-3 px-2.5 text-center whitespace-nowrap" title="Weekly Offs">WO</th>
                        <th class="py-3 px-2.5 text-center whitespace-nowrap" title="Paid Holidays">Hol.</th>
                        <th class="py-3 px-3 text-right whitespace-nowrap bg-blue-50/50 text-blue-900" title="Total Working Hours">Total Hrs</th>
                        <th class="py-3 px-3 text-right whitespace-nowrap bg-slate-100 text-slate-700" title="Monthly Gross CTC Salary">Gross CTC</th>
                        <th class="py-3 px-2.5 text-center whitespace-nowrap bg-indigo-50 text-indigo-800" title="Payable Days (Calendar - LOP)">Payable Days</th>
                        <th class="py-3 px-2.5 text-right whitespace-nowrap bg-rose-50 text-rose-800" title="Loss of Pay Deduction">LOP Deduct.</th>
                        <th class="py-3 px-3.5 text-right whitespace-nowrap bg-emerald-100 text-emerald-950 font-black" title="Calculated Salary Payout">Calculated Salary</th>
                        <th class="py-3 px-2.5 text-right whitespace-nowrap bg-purple-50 text-purple-900" title="Overtime Hours">OT (hrs)</th>
                        <th class="py-3 px-2.5 text-center whitespace-nowrap" title="Missing Punches">Missed</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 font-medium text-slate-700">
                    @forelse ($reportData['employees'] as $row)
                        <tr class="hover:bg-slate-50/80 transition-colors">
                            <td class="py-3 px-3.5 whitespace-nowrap">
                                <div class="font-bold text-slate-900">{{ $row['full_name'] }}</div>
                                <div class="text-[11px] text-slate-400 font-mono">{{ $row['employee_code'] }}</div>
                            </td>
                            <td class="py-3 px-3 whitespace-nowrap">
                                <div class="text-slate-800">{{ $row['department_name'] }}</div>
                                <div class="text-[11px] text-slate-400">{{ $row['role_name'] }}</div>
                            </td>
                            <td class="py-3 px-3 whitespace-nowrap">
                                <span class="px-2 py-0.5 rounded-lg text-[11px] font-semibold bg-slate-100 text-slate-700 border border-slate-200">
                                    {{ $row['location_name'] }}
                                </span>
                            </td>
                            <td class="py-3 px-2.5 text-center font-semibold text-slate-500">
                                {{ $row['calendar_days'] }}
                            </td>
                            <td class="py-3 px-2.5 text-center font-semibold text-slate-700">
                                {{ $row['standard_working_days'] }}
                            </td>
                            <td class="py-3 px-2.5 text-center font-bold text-emerald-700 bg-emerald-50/50">
                                {{ $row['present_days'] }}
                            </td>
                            <td class="py-3 px-2.5 text-center font-bold text-rose-700 bg-rose-50/50">
                                {{ $row['absent_days'] }}
                            </td>
                            <td class="py-3 px-2.5 text-center font-semibold text-amber-700">
                                {{ $row['half_days'] }}
                            </td>
                            <td class="py-3 px-2.5 text-center font-semibold text-amber-600">
                                {{ $row['late_days'] }}
                            </td>
                            <td class="py-3 px-2.5 text-center font-semibold text-slate-600">
                                {{ $row['early_departures'] }}
                            </td>
                            <td class="py-3 px-2.5 text-center font-semibold text-slate-500">
                                {{ $row['weekly_offs'] }}
                            </td>
                            <td class="py-3 px-2.5 text-center font-semibold text-blue-600">
                                {{ $row['holidays'] }}
                            </td>
                            <td class="py-3 px-3 text-right font-bold text-blue-900 bg-blue-50/40">
                                {{ $row['total_working_hours'] }}h
                            </td>
                            <td class="py-3 px-3 whitespace-nowrap text-right font-bold text-slate-800 bg-slate-50/50">
                                ₹{{ number_format($row['gross_salary'] ?? 0, 2) }}
                            </td>
                            <td class="py-3 px-2.5 text-center font-bold text-indigo-700 bg-indigo-50/40">
                                {{ $row['payable_days'] ?? 0 }} d
                            </td>
                            <td class="py-3 px-2.5 whitespace-nowrap text-right font-semibold text-rose-600 bg-rose-50/30">
                                @if (($row['deduction_amount'] ?? 0) > 0)
                                    -₹{{ number_format($row['deduction_amount'], 2) }}
                                @else
                                    <span class="text-slate-300">₹0.00</span>
                                @endif
                            </td>
                            <td class="py-3 px-3.5 whitespace-nowrap text-right font-extrabold bg-emerald-50/50">
                                <span class="inline-block px-2.5 py-1 rounded-lg bg-emerald-100 text-emerald-800 font-black text-xs shadow-2xs">
                                    ₹{{ number_format($row['calculated_salary'] ?? 0, 2) }}
                                </span>
                            </td>
                            <td class="py-3 px-2.5 text-right font-bold text-purple-700 bg-purple-50/40">
                                {{ $row['overtime_hours'] > 0 ? $row['overtime_hours'].'h' : '—' }}
                            </td>
                            <td class="py-3 px-2.5 text-center">
                                @if ($row['missing_punches'] > 0)
                                    <span class="px-1.5 py-0.5 rounded text-[10px] font-bold bg-rose-100 text-rose-700">
                                        {{ $row['missing_punches'] }}
                                    </span>
                                @else
                                    <span class="text-slate-300">0</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="19" class="py-12 text-center text-slate-400">
                                <svg class="w-12 h-12 mx-auto mb-3 text-slate-300" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                                </svg>
                                <p class="text-sm font-bold text-slate-600">No employee records found for this period</p>
                                <p class="text-xs text-slate-400 mt-1">Try selecting a different company, location, or department.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

</div>
@endsection
