@extends('layouts.app')

@section('content')
<div class="space-y-6" x-data="shiftManagementApp()">

    <!-- Header Section -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 pb-2 border-b border-slate-200">
        <div>
            <div class="flex items-center gap-2.5">
                <h1 class="text-2xl font-black text-slate-900 tracking-tight">Shift Management</h1>
                <span class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-indigo-50 text-indigo-700 border border-indigo-200">
                    Configurable
                </span>
            </div>
            <p class="text-xs text-slate-500 mt-0.5">
                Manage company and shop shifts, grace periods, overnight shifts, weekly offs, and employee assignments.
            </p>
        </div>

        <div class="flex items-center gap-2.5">
            <a href="{{ route('attendance.dashboard') }}" class="px-3.5 py-2 rounded-xl bg-white hover:bg-slate-50 text-slate-700 font-bold text-xs border border-slate-200 shadow-2xs transition-colors">
                ← Back to Dashboard
            </a>
            <a href="{{ route('attendance.shifts.create') }}" class="px-4 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-bold text-xs shadow-md shadow-blue-500/20 flex items-center gap-1.5 transition-all">
                <span>+</span> Create Shift
            </a>
        </div>
    </div>

    <!-- Quick Assign Employee to Shift Card -->
    <div class="bg-gradient-to-r from-blue-50 to-indigo-50 border border-blue-100 rounded-3xl p-5 shadow-2xs">
        <h3 class="text-xs font-black uppercase tracking-wider text-blue-900 mb-2">Assign Shift to Employee</h3>
        <form method="POST" action="{{ route('attendance.shifts.assign') }}" class="grid grid-cols-1 sm:grid-cols-4 gap-3 text-xs items-end">
            @csrf
            <div>
                <label class="block font-bold text-slate-700 mb-1">Select Employee <span class="text-rose-500">*</span></label>
                <select name="employee_id" required class="w-full p-2.5 rounded-xl bg-white border border-slate-200 font-semibold text-slate-800">
                    <option value="">-- Choose Employee --</option>
                    @foreach ($employees as $emp)
                        <option value="{{ $emp->id }}">
                            {{ $emp->full_name }} ({{ $emp->employee_code }}) · {{ $emp->company?->name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block font-bold text-slate-700 mb-1">Select Shift <span class="text-rose-500">*</span></label>
                <select name="shift_id" required class="w-full p-2.5 rounded-xl bg-white border border-slate-200 font-semibold text-slate-800">
                    <option value="">-- Choose Shift --</option>
                    @foreach ($shifts as $s)
                        <option value="{{ $s->id }}">
                            {{ $s->name }} ({{ $s->formatted_timings }})
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block font-bold text-slate-700 mb-1">Effective From Date <span class="text-rose-500">*</span></label>
                <input type="date" name="effective_from" value="{{ date('Y-m-d') }}" required
                       class="w-full p-2.5 rounded-xl bg-white border border-slate-200 font-semibold text-slate-800">
            </div>

            <div>
                <button type="submit" class="w-full py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-bold text-xs shadow-md shadow-blue-500/20 transition-all cursor-pointer">
                    Apply Assignment
                </button>
            </div>
        </form>
    </div>

    <!-- Shifts Table -->
    <div class="bg-white rounded-2xl border border-slate-200 shadow-2xs overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-xs">
                <thead>
                    <tr class="bg-slate-50 border-b border-slate-200 text-[11px] uppercase tracking-wider text-slate-500 font-extrabold">
                        <th class="py-3 px-4">Shift Name & Code</th>
                        <th class="py-3 px-4">Company</th>
                        <th class="py-3 px-4">Shop / Location</th>
                        <th class="py-3 px-4">Timings</th>
                        <th class="py-3 px-4">Grace & Break</th>
                        <th class="py-3 px-4">Weekly Offs</th>
                        <th class="py-3 px-4">Status</th>
                        <th class="py-3 px-4 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($shifts as $shift)
                        <tr class="hover:bg-slate-50/80 transition-colors">
                            <td class="py-3.5 px-4 font-extrabold text-slate-900">
                                <div class="flex items-center gap-1.5 flex-wrap">
                                    <button type="button"
                                            @click="openShiftEmployeesModal({{ $shift->id }}, '{{ addslashes($shift->name) }}')"
                                            title="Click to view assigned employees"
                                            class="text-left font-black text-slate-900 hover:text-blue-600 hover:underline cursor-pointer transition-colors inline-flex items-center gap-1.5 group">
                                        <span>{{ $shift->name }}</span>
                                        <svg class="w-3.5 h-3.5 text-slate-400 group-hover:text-blue-600 transition-colors shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"/>
                                        </svg>
                                    </button>
                                    @if ($shift->is_overnight)
                                        <span class="px-1.5 py-0.5 rounded text-[10px] font-bold bg-purple-100 text-purple-700">🌙 Night</span>
                                    @endif
                                </div>
                                <div class="flex items-center gap-2 mt-0.5">
                                    <span class="text-[10px] font-mono text-slate-400 font-bold">{{ $shift->code }}</span>
                                    <span class="text-slate-300">·</span>
                                    <button type="button"
                                            @click="openShiftEmployeesModal({{ $shift->id }}, '{{ addslashes($shift->name) }}')"
                                            class="text-[10px] font-bold text-blue-600 hover:text-blue-800 hover:underline cursor-pointer">
                                        {{ $shift->assignments_count }} {{ Str::plural('employee', $shift->assignments_count) }}
                                    </button>
                                </div>
                            </td>

                            <td class="py-3.5 px-4 font-semibold text-slate-700">
                                {{ $shift->company?->name }}
                            </td>

                            <td class="py-3.5 px-4 text-slate-600">
                                {{ $shift->location?->name ?? 'All Company Locations' }}
                            </td>

                            <td class="py-3.5 px-4 font-bold text-slate-900 font-mono">
                                {{ $shift->formatted_timings }}
                            </td>

                            <td class="py-3.5 px-4 text-slate-600">
                                <div>Grace: {{ $shift->grace_period_minutes }}m</div>
                                <div class="text-[11px] text-slate-400">Break: {{ $shift->break_duration_minutes }}m</div>
                            </td>

                            <td class="py-3.5 px-4">
                                <div class="flex flex-wrap gap-1">
                                    @foreach ($shift->weekly_offs ?? ['Sunday'] as $off)
                                        <span class="px-1.5 py-0.5 rounded text-[10px] font-bold bg-slate-100 text-slate-700">
                                            {{ $off }}
                                        </span>
                                    @endforeach
                                </div>
                            </td>

                            <td class="py-3.5 px-4">
                                @if ($shift->is_active)
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                        Active
                                    </span>
                                @else
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-slate-100 text-slate-500 border border-slate-200">
                                        Inactive
                                    </span>
                                @endif
                            </td>

                            <td class="py-3.5 px-4 text-right">
                                <div class="inline-flex items-center gap-1.5">
                                    <a href="{{ route('attendance.shifts.edit', $shift) }}"
                                       class="px-2.5 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold transition-colors">
                                        Edit
                                    </a>

                                    <form action="{{ route('attendance.shifts.status.toggle', $shift) }}" method="POST" class="inline">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="px-2.5 py-1.5 rounded-lg border text-xs font-semibold transition-colors cursor-pointer {{ $shift->is_active ? 'border-amber-200 bg-amber-50 text-amber-700 hover:bg-amber-100' : 'border-emerald-200 bg-emerald-50 text-emerald-700 hover:bg-emerald-100' }}">
                                            {{ $shift->is_active ? 'Deactivate' : 'Activate' }}
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="py-8 text-center text-slate-400">
                                No shifts configured yet. Click "Create Shift" to add your first shift timing.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($shifts->hasPages())
            <div class="px-4 py-3 border-t border-slate-200 bg-slate-50">
                {{ $shifts->links() }}
            </div>
        @endif
    </div>

    <!-- Modal: Assigned Employees to Shift -->
    <div x-show="showEmployeesModal" x-cloak
         class="fixed inset-0 z-50 overflow-y-auto bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4"
         @keydown.escape.window="showEmployeesModal = false">
        
        <div class="bg-white rounded-3xl max-w-2xl w-full p-6 shadow-2xl border border-slate-200 space-y-4"
             @click.away="showEmployeesModal = false">
            
            <!-- Modal Header -->
            <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                <div class="min-w-0 pr-4">
                    <div class="flex items-center gap-2 flex-wrap">
                        <span class="text-xs px-2 py-0.5 rounded-full font-bold bg-blue-50 text-blue-700 border border-blue-200" x-text="activeShiftCode || 'SHIFT'"></span>
                        <h3 class="text-lg font-black text-slate-900 tracking-tight truncate" x-text="activeShiftName"></h3>
                        <template x-if="activeShiftOvernight">
                            <span class="px-1.5 py-0.5 rounded text-[10px] font-bold bg-purple-100 text-purple-700">🌙 Night</span>
                        </template>
                    </div>
                    <p class="text-xs text-slate-500 mt-1 flex items-center gap-2 flex-wrap" x-show="activeShiftTimings">
                        <span>⏰ <strong class="text-slate-700" x-text="activeShiftTimings"></strong></span>
                        <span class="text-slate-300">·</span>
                        <span>🏢 <span x-text="activeShiftCompany"></span></span>
                        <span class="text-slate-300">·</span>
                        <span>📍 <span x-text="activeShiftLocation"></span></span>
                    </p>
                </div>
                <button type="button" @click="showEmployeesModal = false"
                        class="w-8 h-8 rounded-full bg-slate-100 hover:bg-slate-200 text-slate-500 hover:text-slate-700 flex items-center justify-center text-sm font-bold transition-colors cursor-pointer shrink-0">
                    ✕
                </button>
            </div>

            <!-- Modal Body -->
            <div>
                <!-- Loading State -->
                <div x-show="loading" class="py-12 text-center text-slate-500 space-y-2">
                    <div class="inline-block w-6 h-6 border-2 border-blue-600 border-t-transparent rounded-full animate-spin"></div>
                    <p class="text-xs font-semibold">Fetching assigned employees...</p>
                </div>

                <!-- Error Message -->
                <div x-show="errorMessage && !loading" x-cloak
                     class="p-3.5 rounded-2xl bg-rose-50 border border-rose-200 text-rose-700 text-xs font-semibold flex items-center gap-2">
                    <span>⚠️</span>
                    <span x-text="errorMessage"></span>
                </div>

                <!-- Empty State (Requirement: "No employees assigned to this shift.") -->
                <div x-show="!loading && !errorMessage && assignedEmployees.length === 0" x-cloak
                     class="py-12 text-center text-slate-400">
                    <div class="w-12 h-12 rounded-2xl bg-slate-100 text-slate-400 flex items-center justify-center mx-auto text-xl mb-2">👥</div>
                    <p class="text-sm font-bold text-slate-700">No employees assigned to this shift.</p>
                    <p class="text-xs text-slate-400 mt-1">Use the "Assign Shift to Employee" form above to assign employees to this schedule.</p>
                </div>

                <!-- Employees Table List -->
                <div x-show="!loading && !errorMessage && assignedEmployees.length > 0" x-cloak
                     class="overflow-hidden rounded-2xl border border-slate-200 shadow-2xs">
                    <div class="max-h-80 overflow-y-auto">
                        <table class="w-full text-left border-collapse text-xs">
                            <thead class="bg-slate-50 sticky top-0 border-b border-slate-200 text-[11px] uppercase tracking-wider text-slate-500 font-extrabold z-10">
                                <tr>
                                    <th class="py-2.5 px-3.5">Employee</th>
                                    <th class="py-2.5 px-3.5">Company</th>
                                    <th class="py-2.5 px-3.5">Shop / Location</th>
                                    <th class="py-2.5 px-3.5 text-right">Effective From</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                <template x-for="emp in assignedEmployees" :key="emp.id">
                                    <tr class="hover:bg-slate-50/80 transition-colors">
                                        <td class="py-3 px-3.5">
                                            <div class="flex items-center gap-2.5">
                                                <div class="w-7 h-7 rounded-full bg-slate-900 text-white font-extrabold text-[10px] flex items-center justify-center shrink-0"
                                                     x-text="(emp.first_name ? emp.first_name.charAt(0) : 'E').toUpperCase()">
                                                </div>
                                                <div>
                                                    <div class="font-extrabold text-slate-900 text-xs" x-text="emp.full_name"></div>
                                                    <span class="text-[10px] font-mono text-slate-400 font-bold" x-text="emp.employee_code"></span>
                                                </div>
                                            </div>
                                        </td>
                                        <td class="py-3 px-3.5 font-semibold text-slate-700" x-text="emp.company_name"></td>
                                        <td class="py-3 px-3.5 text-slate-600">
                                            <div class="font-semibold text-slate-800" x-text="emp.location_name"></div>
                                            <div class="text-[10px] text-slate-400" x-show="emp.department_name && emp.department_name !== '—'" x-text="emp.department_name"></div>
                                        </td>
                                        <td class="py-3 px-3.5 text-right font-mono text-slate-600 font-semibold" x-text="emp.effective_from"></td>
                                    </tr>
                                </template>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Modal Footer -->
            <div class="flex items-center justify-between pt-3 border-t border-slate-100 text-xs">
                <div>
                    <span x-show="!loading && assignedEmployees.length > 0" class="font-bold text-slate-600">
                        <span x-text="assignedEmployees.length"></span>
                        <span x-text="assignedEmployees.length === 1 ? 'employee currently assigned' : 'employees currently assigned'"></span>
                    </span>
                </div>
                <button type="button" @click="showEmployeesModal = false"
                        class="px-4 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-xs transition-colors cursor-pointer">
                    Close
                </button>
            </div>

        </div>
    </div>

</div>

<script>
function shiftManagementApp() {
    return {
        showEmployeesModal: false,
        loading: false,
        errorMessage: '',
        activeShiftId: null,
        activeShiftName: '',
        activeShiftCode: '',
        activeShiftTimings: '',
        activeShiftCompany: '',
        activeShiftLocation: '',
        activeShiftOvernight: false,
        assignedEmployees: [],

        async openShiftEmployeesModal(shiftId, shiftName) {
            this.showEmployeesModal = true;
            this.loading = true;
            this.errorMessage = '';
            this.activeShiftId = shiftId;
            this.activeShiftName = shiftName;
            this.activeShiftCode = '';
            this.activeShiftTimings = '';
            this.activeShiftCompany = '';
            this.activeShiftLocation = '';
            this.activeShiftOvernight = false;
            this.assignedEmployees = [];

            try {
                const response = await fetch(`{{ url('/attendance/shifts') }}/${shiftId}/employees`, {
                    headers: {
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest'
                    }
                });

                if (!response.ok) {
                    throw new Error(`Failed to load shift employees (HTTP ${response.status})`);
                }

                const data = await response.json();
                if (data.success) {
                    this.activeShiftName = data.shift.name;
                    this.activeShiftCode = data.shift.code;
                    this.activeShiftTimings = data.shift.timings;
                    this.activeShiftCompany = data.shift.company_name;
                    this.activeShiftLocation = data.shift.location_name;
                    this.activeShiftOvernight = data.shift.is_overnight;
                    this.assignedEmployees = data.employees || [];
                } else {
                    this.errorMessage = data.message || 'Failed to fetch assigned employees.';
                }
            } catch (err) {
                console.error(err);
                this.errorMessage = 'Network error while loading assigned employees.';
            } finally {
                this.loading = false;
            }
        }
    };
}
</script>
@endsection
