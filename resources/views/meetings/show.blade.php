@extends('layouts.app')

@section('content')
<div class="max-w-5xl mx-auto space-y-6">

    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 pb-3 border-b border-slate-200">
        <div>
            <div class="flex items-center gap-2.5 flex-wrap">
                <h1 class="text-2xl font-black text-slate-900 tracking-tight">{{ $meeting->client_name }}</h1>
                <span class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                    Registered Meeting
                </span>
            </div>
            <p class="text-xs text-slate-500 mt-1">
                {{ $meeting->meeting_date?->format('l, d M Y') }} • {{ $meeting->formatted_time_range }}
                @if ($meeting->duration_label)
                    ({{ $meeting->duration_label }})
                @endif
            </p>
        </div>

        <a href="{{ route('meetings.index') }}"
           class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-white hover:bg-slate-50 text-slate-700 font-bold text-xs border border-slate-200 shadow-xs transition-colors self-start sm:self-auto">
            <svg class="w-4 h-4 text-slate-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
            </svg>
            <span>Back to Meeting Register</span>
        </a>
    </div>

    @if (session('success'))
        <div class="rounded-2xl bg-emerald-50 border border-emerald-200 px-4 py-3 text-xs font-bold text-emerald-800">
            {{ session('success') }}
        </div>
    @endif

    @if (session('info'))
        <div class="rounded-2xl bg-blue-50 border border-blue-200 px-4 py-3 text-xs font-bold text-blue-800">
            {{ session('info') }}
        </div>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">

        <!-- Left Column: Details & MOM -->
        <div class="lg:col-span-7 space-y-6">
            <div class="bg-white rounded-2xl border border-slate-200 shadow-xs p-5 space-y-4">
                <h2 class="text-sm font-extrabold text-slate-900 uppercase tracking-wider">Meeting Overview</h2>

                <dl class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-xs">
                    <div class="p-3 rounded-xl bg-slate-50 border border-slate-100">
                        <dt class="font-bold text-slate-400 uppercase tracking-wider text-[10px]">Employee</dt>
                        <dd class="font-bold text-slate-900 text-sm mt-0.5">
                            {{ $meeting->employee?->full_name ?? 'Unknown' }}
                        </dd>
                        <dd class="text-slate-500">{{ $meeting->employee?->employee_code }}</dd>
                    </div>

                    <div class="p-3 rounded-xl bg-slate-50 border border-slate-100">
                        <dt class="font-bold text-slate-400 uppercase tracking-wider text-[10px]">Department &amp; Company</dt>
                        <dd class="font-bold text-slate-900 text-sm mt-0.5">
                            {{ $meeting->department?->name ?? '-' }}
                        </dd>
                        <dd class="text-slate-500">{{ $meeting->company?->name ?? '-' }}</dd>
                    </div>

                    <div class="p-3 rounded-xl bg-slate-50 border border-slate-100">
                        <dt class="font-bold text-slate-400 uppercase tracking-wider text-[10px]">Reporting Manager</dt>
                        <dd class="font-bold text-slate-900 text-sm mt-0.5">
                            {{ $meeting->reportingManager?->name ?? 'Not Assigned' }}
                        </dd>
                    </div>

                    <div class="p-3 rounded-xl bg-slate-50 border border-slate-100">
                        <dt class="font-bold text-slate-400 uppercase tracking-wider text-[10px]">Meeting Timing</dt>
                        <dd class="font-bold text-slate-900 text-sm mt-0.5">
                            {{ $meeting->formatted_time_range }}
                        </dd>
                        @if ($meeting->duration_label)
                            <dd class="text-blue-600 font-semibold">Duration: {{ $meeting->duration_label }}</dd>
                        @endif
                    </div>
                </dl>

                <div class="pt-2 border-t border-slate-100 space-y-2">
                    <p class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Meeting Subject</p>
                    <p class="text-base font-bold text-slate-900">{{ $meeting->subject }}</p>
                </div>

                <div class="pt-2 border-t border-slate-100 space-y-2">
                    <p class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Minutes of Meeting (MOM)</p>
                    <div class="rounded-xl bg-slate-50 border border-slate-200 p-4 text-sm text-slate-700 leading-relaxed whitespace-pre-line">
                        {{ $meeting->minutes_of_meeting }}
                    </div>
                </div>
            </div>
        </div>

        <!-- Right Column: Selfie Photo & GPS Verification -->
        <div class="lg:col-span-5 space-y-6">
            <div class="bg-white rounded-2xl border border-slate-200 shadow-xs p-5 space-y-3">
                <h2 class="text-sm font-extrabold text-slate-900 uppercase tracking-wider">Meeting Selfie</h2>
                @if ($meeting->selfie_path)
                    <div class="rounded-2xl overflow-hidden border border-slate-200 bg-slate-900 aspect-4/3">
                        <img src="{{ route('meetings.photo', $meeting) }}"
                             alt="Meeting selfie for {{ $meeting->client_name }}"
                             class="w-full h-full object-cover">
                    </div>
                @else
                    <div class="rounded-xl bg-slate-50 border border-slate-200 p-6 text-center text-xs text-slate-500">
                        No selfie photo attached.
                    </div>
                @endif
            </div>

            <div class="bg-white rounded-2xl border border-slate-200 shadow-xs p-5 space-y-3">
                <h2 class="text-sm font-extrabold text-slate-900 uppercase tracking-wider">Captured GPS Location</h2>
                <div class="rounded-xl bg-slate-50 border border-slate-200 p-4 space-y-2.5 text-xs">
                    <div>
                        <span class="font-bold text-slate-500 block mb-0.5">Address</span>
                        <span class="text-slate-800 font-medium">{{ $meeting->location_address ?: 'Address unavailable' }}</span>
                    </div>

                    <div class="flex items-center justify-between pt-2 border-t border-slate-200">
                        <div>
                            <span class="font-bold text-slate-500 block">Latitude / Longitude</span>
                            <span class="font-mono font-bold text-slate-900">
                                {{ number_format((float) $meeting->latitude, 6) }}, {{ number_format((float) $meeting->longitude, 6) }}
                            </span>
                        </div>
                        <a href="https://www.google.com/maps?q={{ $meeting->latitude }},{{ $meeting->longitude }}"
                           target="_blank"
                           rel="noopener noreferrer"
                           class="px-3 py-1.5 rounded-lg bg-blue-600 hover:bg-blue-700 text-white font-bold text-xs transition-colors">
                            Open Map
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
