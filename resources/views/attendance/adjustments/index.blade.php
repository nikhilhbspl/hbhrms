@extends('layouts.app')

@section('content')
<div class="space-y-6">

    <!-- Header Section -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 pb-2 border-b border-slate-200">
        <div>
            <div class="flex items-center gap-2.5">
                <h1 class="text-2xl font-black text-slate-900 tracking-tight">Attendance Adjustments & Audit Trail</h1>
                <span class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-amber-50 text-amber-700 border border-amber-200">
                    Audit Log
                </span>
            </div>
            <p class="text-xs text-slate-500 mt-0.5">
                Complete historical record of HR manual punch adjustments, previous vs new values, and authorization remarks.
            </p>
        </div>

        <div class="flex items-center gap-2.5">
            <a href="{{ route('attendance.dashboard') }}" class="px-3.5 py-2 rounded-xl bg-white hover:bg-slate-50 text-slate-700 font-bold text-xs border border-slate-200 shadow-2xs transition-colors">
                ← Back to Dashboard
            </a>
        </div>
    </div>

    <!-- Adjustments Table -->
    <div class="bg-white rounded-2xl border border-slate-200 shadow-2xs overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-xs">
                <thead>
                    <tr class="bg-slate-50 border-b border-slate-200 text-[11px] uppercase tracking-wider text-slate-500 font-extrabold">
                        <th class="py-3 px-4">Date & Employee</th>
                        <th class="py-3 px-4">Company</th>
                        <th class="py-3 px-4">Previous Punches</th>
                        <th class="py-3 px-4">Adjusted Punches</th>
                        <th class="py-3 px-4">Status Transition</th>
                        <th class="py-3 px-4">Reason & Remarks</th>
                        <th class="py-3 px-4">Audited By</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($adjustments as $adj)
                        <tr class="hover:bg-slate-50/80 transition-colors">
                            <td class="py-3.5 px-4 font-bold text-slate-900">
                                <div>{{ $adj->attendanceRecord?->attendance_date?->format('d M Y') ?? '—' }}</div>
                                <div class="text-[11px] font-normal text-slate-500">
                                    {{ $adj->employee?->full_name }} ({{ $adj->employee?->employee_code }})
                                </div>
                            </td>

                            <td class="py-3.5 px-4 font-semibold text-slate-700">
                                {{ $adj->employee?->company?->name }}
                            </td>

                            <td class="py-3.5 px-4 font-mono text-[11px] text-slate-500">
                                <div>In: {{ $adj->previous_check_in_at?->format('h:i A') ?? '—' }}</div>
                                <div>Out: {{ $adj->previous_check_out_at?->format('h:i A') ?? '—' }}</div>
                            </td>

                            <td class="py-3.5 px-4 font-mono text-[11px] font-bold text-blue-700">
                                <div>In: {{ $adj->new_check_in_at?->format('h:i A') ?? '—' }}</div>
                                <div>Out: {{ $adj->new_check_out_at?->format('h:i A') ?? '—' }}</div>
                            </td>

                            <td class="py-3.5 px-4">
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-slate-100 text-slate-600">
                                    {{ ucfirst($adj->previous_status ?: 'None') }}
                                </span>
                                →
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                    {{ ucfirst($adj->new_status) }}
                                </span>
                            </td>

                            <td class="py-3.5 px-4 text-slate-700">
                                <div class="font-bold text-slate-900">{{ $adj->reason }}</div>
                                @if ($adj->remarks)
                                    <div class="text-[11px] text-slate-400 mt-0.5">{{ $adj->remarks }}</div>
                                @endif
                            </td>

                            <td class="py-3.5 px-4 text-slate-600">
                                <div class="font-bold">{{ $adj->approvedBy?->name ?? 'HR Admin' }}</div>
                                <div class="text-[10px] text-slate-400">{{ $adj->actioned_at?->format('d M Y, h:i A') }}</div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="py-10 text-center text-slate-400">
                                No manual attendance adjustments recorded yet.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($adjustments->hasPages())
            <div class="px-4 py-3 border-t border-slate-200 bg-slate-50">
                {{ $adjustments->links() }}
            </div>
        @endif
    </div>

</div>
@endsection
