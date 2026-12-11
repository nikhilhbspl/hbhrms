@extends('layouts.app')

@section('content')
<div class="space-y-6">

    <!-- Header Section -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 pb-2 border-b border-slate-200">
        <div>
            <div class="flex items-center gap-2.5">
                <h1 class="text-2xl font-black text-slate-900 tracking-tight">Location Management</h1>
                <span class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-blue-50 text-blue-700 border border-blue-200">
                    Geofenced
                </span>
            </div>
            <p class="text-xs text-slate-500 mt-0.5">
                Configure physical office and shop branches with latitude/longitude coordinates and geofence radius.
            </p>
        </div>

        <div class="flex items-center gap-2.5">
            <a href="{{ route('attendance.dashboard') }}" class="px-3.5 py-2 rounded-xl bg-white hover:bg-slate-50 text-slate-700 font-bold text-xs border border-slate-200 shadow-2xs transition-colors">
                ← Back to Dashboard
            </a>
            <a href="{{ route('attendance.locations.create') }}" class="px-4 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-bold text-xs shadow-md shadow-blue-500/20 flex items-center gap-1.5 transition-all">
                <span>+</span> Add Location
            </a>
        </div>
    </div>

    <!-- Locations Table -->
    <div class="bg-white rounded-2xl border border-slate-200 shadow-2xs overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-xs">
                <thead>
                    <tr class="bg-slate-50 border-b border-slate-200 text-[11px] uppercase tracking-wider text-slate-500 font-extrabold">
                        <th class="py-3 px-4">Location Name & Code</th>
                        <th class="py-3 px-4">Assigned Companies</th>
                        <th class="py-3 px-4">Address & City</th>
                        <th class="py-3 px-4">GPS Coordinates</th>
                        <th class="py-3 px-4">Geofence Radius</th>
                        <th class="py-3 px-4">Staff Count</th>
                        <th class="py-3 px-4">Status</th>
                        <th class="py-3 px-4 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($locations as $loc)
                        <tr class="hover:bg-slate-50/80 transition-colors">
                            <td class="py-3.5 px-4 font-extrabold text-slate-900">
                                <div>{{ $loc->name }}</div>
                                <span class="text-[10px] font-mono text-slate-400 font-bold">{{ $loc->code }}</span>
                            </td>

                            <td class="py-3.5 px-4">
                                <div class="flex flex-wrap gap-1">
                                    @foreach ($loc->companies as $comp)
                                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-slate-100 text-slate-700 border border-slate-200">
                                            {{ $comp->name }}
                                        </span>
                                    @endforeach
                                </div>
                            </td>

                            <td class="py-3.5 px-4 text-slate-600">
                                <div>{{ $loc->address ?: '—' }}</div>
                                <span class="text-[11px] text-slate-400">{{ $loc->city }}</span>
                            </td>

                            <td class="py-3.5 px-4 font-mono text-[11px] text-slate-700">
                                @if ($loc->latitude && $loc->longitude)
                                    <div>Lat: {{ number_format($loc->latitude, 5) }}</div>
                                    <div>Lng: {{ number_format($loc->longitude, 5) }}</div>
                                @else
                                    <span class="text-slate-400">Not configured</span>
                                @endif
                            </td>

                            <td class="py-3.5 px-4 font-bold text-slate-800">
                                {{ $loc->geofence_radius_meters }} meters
                            </td>

                            <td class="py-3.5 px-4 font-bold text-slate-700">
                                {{ $loc->employees_count }} staff
                            </td>

                            <td class="py-3.5 px-4">
                                @if ($loc->is_active)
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
                                    <a href="{{ route('attendance.locations.edit', $loc) }}"
                                       class="px-2.5 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold transition-colors">
                                        Edit
                                    </a>

                                    <form action="{{ route('attendance.locations.status.toggle', $loc) }}" method="POST" class="inline">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="px-2.5 py-1.5 rounded-lg border text-xs font-semibold transition-colors cursor-pointer {{ $loc->is_active ? 'border-amber-200 bg-amber-50 text-amber-700 hover:bg-amber-100' : 'border-emerald-200 bg-emerald-50 text-emerald-700 hover:bg-emerald-100' }}">
                                            {{ $loc->is_active ? 'Deactivate' : 'Activate' }}
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="py-8 text-center text-slate-400">
                                No locations registered yet. Click "Add Location" to create one.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

</div>
@endsection
