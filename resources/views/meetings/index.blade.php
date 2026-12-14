@extends('layouts.app')

@section('content')
<div class="space-y-6">

    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 pb-3 border-b border-slate-200">
        <div>
            <div class="flex items-center gap-2.5 flex-wrap">
                <h1 class="text-2xl font-black text-slate-900 tracking-tight">Meeting Register</h1>
                <span class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-blue-50 text-blue-700 border border-blue-200">
                    @if ($scope === 'all')
                        All Records
                    @elseif ($scope === 'team')
                        Team Meetings
                    @else
                        My Meetings
                    @endif
                </span>
            </div>
            <p class="text-xs text-slate-500 mt-1">
                Review registered client meetings, timings, Minutes of Meeting (MOM), selfie verification, and GPS locations.
            </p>
        </div>

        @if ($canCreate)
            <a href="{{ route('meetings.create') }}"
               class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-bold text-xs shadow-sm transition-colors self-start sm:self-auto">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" />
                </svg>
                <span>Register New Meeting</span>
            </a>
        @endif
    </div>

    @if (session('success'))
        <div class="rounded-2xl bg-emerald-50 border border-emerald-200 px-4 py-3 text-xs font-bold text-emerald-800 flex items-center gap-2">
            <svg class="w-4 h-4 text-emerald-600 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
            </svg>
            <span>{{ session('success') }}</span>
        </div>
    @endif

    @if (session('info'))
        <div class="rounded-2xl bg-blue-50 border border-blue-200 px-4 py-3 text-xs font-bold text-blue-800">
            {{ session('info') }}
        </div>
    @endif

    <!-- Scope Tabs -->
    <div class="flex flex-wrap items-center gap-2">
        @if ($hasEmployeeProfile)
            <a href="{{ route('meetings.index', ['scope' => 'my']) }}"
               class="px-3.5 py-2 rounded-xl text-xs font-bold border transition-colors {{ $scope === 'my' ? 'bg-slate-900 text-white border-slate-900 shadow-xs' : 'bg-white text-slate-600 border-slate-200 hover:bg-slate-50' }}">
                My Meetings
            </a>
        @endif

        @if ($canViewTeam)
            <a href="{{ route('meetings.index', ['scope' => 'team']) }}"
               class="px-3.5 py-2 rounded-xl text-xs font-bold border transition-colors {{ $scope === 'team' ? 'bg-slate-900 text-white border-slate-900 shadow-xs' : 'bg-white text-slate-600 border-slate-200 hover:bg-slate-50' }}">
                Team Meetings
            </a>
        @endif

        @if ($canViewAll)
            <a href="{{ route('meetings.index', ['scope' => 'all']) }}"
               class="px-3.5 py-2 rounded-xl text-xs font-bold border transition-colors {{ $scope === 'all' ? 'bg-slate-900 text-white border-slate-900 shadow-xs' : 'bg-white text-slate-600 border-slate-200 hover:bg-slate-50' }}">
                All Meeting Records
            </a>
        @endif
    </div>

    <!-- Summary Metric Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-2xs">
            <p class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Filtered Meetings</p>
            <p class="text-2xl font-black text-slate-900 mt-1">{{ $metrics['total_meetings'] }}</p>
        </div>
        <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-2xs">
            <p class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Today's Meetings</p>
            <p class="text-2xl font-black text-blue-600 mt-1">{{ $metrics['today_meetings'] }}</p>
        </div>
        <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-2xs">
            <p class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Unique Clients</p>
            <p class="text-2xl font-black text-emerald-600 mt-1">{{ $metrics['unique_clients'] }}</p>
        </div>
    </div>

    <!-- Filters Bar -->
    <form method="GET" action="{{ route('meetings.index') }}" class="bg-white rounded-2xl border border-slate-200 p-4 shadow-2xs space-y-3">
        <input type="hidden" name="scope" value="{{ $scope }}">
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-3">
            <div class="lg:col-span-2">
                <label class="block text-[11px] font-bold text-slate-500 mb-1">Client / Company or Subject</label>
                <input type="text"
                       name="client_name"
                       value="{{ $filters['client_name'] }}"
                       placeholder="Search client or subject..."
                       class="w-full px-3 py-2 rounded-xl border border-slate-200 text-xs text-slate-800 focus:border-blue-500 focus:outline-none">
            </div>

            <div>
                <label class="block text-[11px] font-bold text-slate-500 mb-1">Meeting Date</label>
                <input type="date"
                       name="meeting_date"
                       value="{{ $filters['meeting_date'] }}"
                       class="w-full px-3 py-2 rounded-xl border border-slate-200 text-xs text-slate-800 focus:border-blue-500 focus:outline-none">
            </div>

            @if ($companies->count() > 1)
                <div>
                    <label class="block text-[11px] font-bold text-slate-500 mb-1">Company</label>
                    <select name="company_id"
                            class="w-full px-3 py-2 rounded-xl border border-slate-200 text-xs text-slate-800 focus:border-blue-500 focus:outline-none">
                        <option value="">All Companies</option>
                        @foreach ($companies as $comp)
                            <option value="{{ $comp->id }}" @selected((int) $filters['company_id'] === (int) $comp->id)>
                                {{ $comp->name }}
                            </option>
                        @endforeach
                    </select>
                </div>
            @endif

            @if ($scope === 'all' || $scope === 'team')
                <div>
                    <label class="block text-[11px] font-bold text-slate-500 mb-1">Employee</label>
                    <select name="employee_id"
                            class="w-full px-3 py-2 rounded-xl border border-slate-200 text-xs text-slate-800 focus:border-blue-500 focus:outline-none">
                        <option value="">All Employees</option>
                        @foreach ($employees as $emp)
                            <option value="{{ $emp->id }}" @selected((int) $filters['employee_id'] === (int) $emp->id)>
                                {{ $emp->full_name }} ({{ $emp->employee_code }})
                            </option>
                        @endforeach
                    </select>
                </div>
            @endif

            @if ($scope === 'all')
                <div>
                    <label class="block text-[11px] font-bold text-slate-500 mb-1">Department</label>
                    <select name="department_id"
                            class="w-full px-3 py-2 rounded-xl border border-slate-200 text-xs text-slate-800 focus:border-blue-500 focus:outline-none">
                        <option value="">All Departments</option>
                        @foreach ($departments as $dept)
                            <option value="{{ $dept->id }}" @selected((int) $filters['department_id'] === (int) $dept->id)>
                                {{ $dept->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-[11px] font-bold text-slate-500 mb-1">Reporting Manager</label>
                    <select name="reporting_manager_id"
                            class="w-full px-3 py-2 rounded-xl border border-slate-200 text-xs text-slate-800 focus:border-blue-500 focus:outline-none">
                        <option value="">All Managers</option>
                        @foreach ($managers as $mgr)
                            <option value="{{ $mgr->id }}" @selected((int) $filters['reporting_manager_id'] === (int) $mgr->id)>
                                {{ $mgr->name }}
                            </option>
                        @endforeach
                    </select>
                </div>
            @endif
        </div>

        <div class="flex items-center justify-end gap-2 pt-1">
            <a href="{{ route('meetings.index', ['scope' => $scope]) }}"
               class="px-3.5 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold transition-colors">
                Reset
            </a>
            <button type="submit"
                    class="px-4 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold transition-colors cursor-pointer">
                Apply Filters
            </button>
        </div>
    </form>

    <!-- Meeting Records Table -->
    <div class="bg-white rounded-2xl border border-slate-200 shadow-xs overflow-hidden">
        @if ($meetings->isEmpty())
            <div class="p-10 text-center space-y-3">
                <div class="w-12 h-12 mx-auto rounded-2xl bg-slate-100 text-slate-400 flex items-center justify-center">
                    <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                    </svg>
                </div>
                <p class="text-sm font-bold text-slate-800">No meeting records found</p>
                <p class="text-xs text-slate-500">Adjust your filters or register a new client meeting.</p>
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-left">
                    <thead class="bg-slate-50">
                        <tr class="text-[11px] font-bold uppercase tracking-wider text-slate-500">
                            <th class="px-4 py-3">Date &amp; Timing</th>
                            <th class="px-4 py-3">Employee</th>
                            <th class="px-4 py-3">Client / Subject</th>
                            <th class="px-4 py-3">GPS Location</th>
                            <th class="px-4 py-3">Selfie</th>
                            <th class="px-4 py-3 text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-xs">
                        @foreach ($meetings as $meeting)
                            <tr class="hover:bg-slate-50/70 transition-colors">
                                <td class="px-4 py-3 whitespace-nowrap">
                                    <div class="font-bold text-slate-900">
                                        {{ $meeting->meeting_date?->format('d M Y') }}
                                    </div>
                                    <div class="text-[11px] text-slate-500">
                                        {{ $meeting->formatted_time_range }}
                                        @if ($meeting->duration_label)
                                            <span class="text-blue-600 font-semibold">({{ $meeting->duration_label }})</span>
                                        @endif
                                    </div>
                                </td>

                                <td class="px-4 py-3">
                                    <div class="font-bold text-slate-900">{{ $meeting->employee?->full_name ?? 'Unknown' }}</div>
                                    <div class="text-[11px] text-slate-500">
                                        {{ $meeting->department?->name ?? $meeting->employee?->department_name ?? '-' }}
                                        @if ($meeting->company?->name)
                                            • {{ $meeting->company->name }}
                                        @endif
                                    </div>
                                </td>

                                <td class="px-4 py-3 max-w-xs">
                                    <div class="font-bold text-slate-900 truncate">{{ $meeting->client_name }}</div>
                                    <div class="text-[11px] text-slate-600 truncate">{{ $meeting->subject }}</div>
                                </td>

                                <td class="px-4 py-3 max-w-xs">
                                    <div class="text-slate-700 truncate" title="{{ $meeting->location_address }}">
                                        {{ \Illuminate\Support\Str::limit($meeting->location_address ?: ($meeting->latitude . ', ' . $meeting->longitude), 52) }}
                                    </div>
                                    <div class="text-[10px] font-mono text-slate-400">
                                        {{ number_format((float) $meeting->latitude, 5) }}, {{ number_format((float) $meeting->longitude, 5) }}
                                    </div>
                                </td>

                                <td class="px-4 py-3 whitespace-nowrap">
                                    @if ($meeting->selfie_path)
                                        <a href="{{ route('meetings.show', $meeting) }}" class="inline-block">
                                            <img src="{{ route('meetings.photo', $meeting) }}"
                                                 alt="Selfie"
                                                 class="w-10 h-10 rounded-xl object-cover border border-slate-200 shadow-2xs">
                                        </a>
                                    @else
                                        <span class="text-slate-400">-</span>
                                    @endif
                                </td>

                                <td class="px-4 py-3 text-right whitespace-nowrap">
                                    <a href="{{ route('meetings.show', $meeting) }}"
                                       class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg bg-slate-100 hover:bg-blue-50 text-slate-700 hover:text-blue-700 font-bold text-xs transition-colors">
                                        View Details
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @if ($meetings->hasPages())
                <div class="px-4 py-3 border-t border-slate-100 bg-slate-50/50">
                    {{ $meetings->links() }}
                </div>
            @endif
        @endif
    </div>
</div>
@endsection
