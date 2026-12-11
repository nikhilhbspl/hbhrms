@extends('layouts.app')

@section('content')
<div class="max-w-7xl mx-auto space-y-6">

    <!-- Top Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 bg-gradient-to-r from-blue-50/80 via-indigo-50/40 to-slate-50 border border-slate-200/90 rounded-3xl p-6 sm:p-7 shadow-xs">
        <div>
            <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-blue-100/80 border border-blue-200/80 text-[11px] font-bold uppercase tracking-wider text-blue-700 mb-2">
                <span>🏢</span>
                <span>Department Management</span>
            </div>
            <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight text-slate-900">
                Department Master
            </h1>
            <p class="text-xs sm:text-sm text-slate-600 mt-1 max-w-2xl leading-relaxed">
                Manage company-specific departments, organizational structures, codes, and member headcounts.
            </p>
        </div>

        @can('departments.create')
            <div class="flex items-center gap-3">
                <a href="{{ route('departments.create') }}" class="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-bold text-xs sm:text-sm shadow-sm shadow-blue-500/20 transition-all hover:scale-102 cursor-pointer whitespace-nowrap">
                    <svg class="w-4 h-4 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                    </svg>
                    <span>Add Department</span>
                </a>
            </div>
        @endcan
    </div>

    <!-- Stat Metric Cards -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-xs">
            <span class="text-xs font-bold text-slate-500 uppercase tracking-wider">Total Departments</span>
            <div class="text-2xl sm:text-3xl font-extrabold text-slate-900 mt-1">{{ $stats['total'] }}</div>
            <span class="text-[11px] text-slate-400 mt-1 block font-medium">Divisions & Units</span>
        </div>
        <div class="bg-white p-5 rounded-2xl border border-emerald-200/80 shadow-xs">
            <span class="text-xs font-bold text-emerald-600 uppercase tracking-wider">Active Departments</span>
            <div class="text-2xl sm:text-3xl font-extrabold text-emerald-700 mt-1">{{ $stats['active'] }}</div>
            <span class="text-[11px] text-slate-400 mt-1 block font-medium">Operational Units</span>
        </div>
        <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-xs">
            <span class="text-xs font-bold text-slate-400 uppercase tracking-wider">Inactive / Archived</span>
            <div class="text-2xl sm:text-3xl font-extrabold text-slate-600 mt-1">{{ $stats['inactive'] }}</div>
            <span class="text-[11px] text-slate-400 mt-1 block font-medium">Deactivated Units</span>
        </div>
        <div class="bg-white p-5 rounded-2xl border border-blue-200/80 shadow-xs">
            <span class="text-xs font-bold text-blue-600 uppercase tracking-wider">Assigned Members</span>
            <div class="text-2xl sm:text-3xl font-extrabold text-blue-700 mt-1">{{ $stats['total_members'] }}</div>
            <span class="text-[11px] text-slate-400 mt-1 block font-medium">Total Users Across Units</span>
        </div>
    </div>

    <!-- Search & Filter Bar -->
    <div class="bg-white rounded-3xl border border-slate-200/90 p-4 shadow-xs">
        <form method="GET" action="{{ route('departments.index') }}" class="flex flex-col sm:flex-row items-center gap-3">
            <div class="relative flex-1 w-full">
                <input type="text" name="search" value="{{ $search }}" placeholder="Search by department name, code, or description..." 
                       class="w-full pl-9 pr-3 py-2 text-xs rounded-xl bg-slate-50 border border-slate-200 focus:outline-hidden focus:ring-2 focus:ring-blue-500 text-slate-800">
                <svg class="w-4 h-4 text-slate-400 absolute left-2.5 top-2.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                </svg>
            </div>

            <div class="w-full sm:w-44">
                <select name="status" class="w-full px-3 py-2 text-xs rounded-xl bg-slate-50 border border-slate-200 focus:outline-hidden focus:ring-2 focus:ring-blue-500 text-slate-800">
                    <option value="">All Statuses</option>
                    <option value="active" {{ $statusFilter === 'active' ? 'selected' : '' }}>Active</option>
                    <option value="inactive" {{ $statusFilter === 'inactive' ? 'selected' : '' }}>Inactive</option>
                </select>
            </div>

            <div class="flex items-center gap-2 w-full sm:w-auto">
                <button type="submit" class="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white font-bold text-xs rounded-xl shadow-xs transition-all">
                    Search
                </button>
                @if ($search || $statusFilter !== null)
                    <a href="{{ route('departments.index') }}" class="px-3 py-2 bg-slate-100 hover:bg-slate-200 text-slate-600 font-semibold text-xs rounded-xl transition-all">
                        Reset
                    </a>
                @endif
            </div>
        </form>
    </div>

    <!-- Departments Table Card -->
    <div class="bg-white rounded-3xl border border-slate-200/90 shadow-xs overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-50/80 text-slate-500 uppercase tracking-wider text-[10px] font-bold border-b border-slate-100">
                    <tr>
                        <th class="py-3.5 px-4">Department</th>
                        <th class="py-3.5 px-3">Code</th>
                        <th class="py-3.5 px-3">Description</th>
                        <th class="py-3.5 px-3 text-center">Users</th>
                        <th class="py-3.5 px-3 text-center">Employees</th>
                        <th class="py-3.5 px-3 text-center">Candidates</th>
                        <th class="py-3.5 px-3 text-center">Status</th>
                        <th class="py-3.5 px-4 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 font-medium text-slate-700">
                    @forelse ($departments as $dept)
                        @php
                            $totalAssigned = $dept->users_count + $dept->employees_count + $dept->candidates_count;
                        @endphp
                        <tr class="hover:bg-slate-50/80 transition-colors">
                            <td class="py-3.5 px-4">
                                <div class="flex items-center gap-3">
                                    <div class="w-9 h-9 rounded-xl bg-blue-50 text-blue-700 font-bold flex items-center justify-center text-xs flex-shrink-0">
                                        🏢
                                    </div>
                                    <div>
                                        <div class="font-bold text-slate-900 text-xs">{{ $dept->name }}</div>
                                        <div class="text-[10px] text-slate-400">ID: #{{ $dept->id }}</div>
                                    </div>
                                </div>
                            </td>
                            <td class="py-3.5 px-3">
                                @if ($dept->code)
                                    <span class="px-2 py-0.5 rounded-md font-mono text-[10px] font-bold bg-slate-100 text-slate-700">
                                        {{ $dept->code }}
                                    </span>
                                @else
                                    <span class="text-slate-300">—</span>
                                @endif
                            </td>
                            <td class="py-3.5 px-3 text-slate-600 text-xs max-w-xs truncate">
                                {{ $dept->description ?? 'No description provided.' }}
                            </td>
                            <td class="py-3.5 px-3 text-center">
                                <span class="px-2 py-0.5 rounded-md text-[11px] font-bold {{ $dept->users_count > 0 ? 'bg-blue-50 text-blue-700 border border-blue-200' : 'bg-slate-50 text-slate-400' }}">
                                    {{ $dept->users_count }}
                                </span>
                            </td>
                            <td class="py-3.5 px-3 text-center">
                                <span class="px-2 py-0.5 rounded-md text-[11px] font-bold {{ $dept->employees_count > 0 ? 'bg-indigo-50 text-indigo-700 border border-indigo-200' : 'bg-slate-50 text-slate-400' }}">
                                    {{ $dept->employees_count }}
                                </span>
                            </td>
                            <td class="py-3.5 px-3 text-center">
                                <span class="px-2 py-0.5 rounded-md text-[11px] font-bold {{ $dept->candidates_count > 0 ? 'bg-amber-50 text-amber-700 border border-amber-200' : 'bg-slate-50 text-slate-400' }}">
                                    {{ $dept->candidates_count }}
                                </span>
                            </td>
                            <td class="py-3.5 px-3 text-center">
                                @if ($dept->is_active)
                                    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse"></span>
                                        Active
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-slate-100 text-slate-500 border border-slate-200">
                                        Inactive
                                    </span>
                                @endif
                            </td>
                            <td class="py-3.5 px-4 text-right">
                                <div class="inline-flex items-center gap-1.5">
                                    <a href="{{ route('departments.show', $dept) }}" title="View Department" 
                                       class="p-1.5 rounded-lg text-slate-400 hover:text-blue-600 hover:bg-blue-50 transition-colors">
                                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                    </a>

                                    @can('update', $dept)
                                        <a href="{{ route('departments.edit', $dept) }}" title="Edit Department" 
                                           class="p-1.5 rounded-lg text-slate-400 hover:text-indigo-600 hover:bg-indigo-50 transition-colors">
                                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                                        </a>

                                        <form method="POST" action="{{ route('departments.status.toggle', $dept) }}" class="inline">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit" title="{{ $dept->is_active ? 'Deactivate Department' : 'Activate Department' }}" 
                                                    class="p-1.5 rounded-lg text-slate-400 hover:text-emerald-600 hover:bg-emerald-50 transition-colors cursor-pointer">
                                                @if ($dept->is_active)
                                                    <svg class="w-4 h-4 text-emerald-600" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636"/></svg>
                                                @else
                                                    <svg class="w-4 h-4 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                                @endif
                                            </button>
                                        </form>
                                    @endcan

                                    @can('delete', $dept)
                                        @if ($totalAssigned === 0)
                                            <form method="POST" action="{{ route('departments.destroy', $dept) }}" class="inline" onsubmit="return confirm('Are you sure you want to permanently delete department {{ addslashes($dept->name) }}?');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" title="Delete Unassigned Department" class="p-1.5 rounded-lg text-slate-400 hover:text-rose-600 hover:bg-rose-50 transition-colors cursor-pointer">
                                                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                                </button>
                                            </form>
                                        @else
                                            <span title="Cannot delete department with {{ $totalAssigned }} assigned records" class="p-1.5 text-slate-300 cursor-not-allowed">
                                                🔒
                                            </span>
                                        @endif
                                    @endcan
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="py-12 text-center text-slate-400">
                                <span class="text-3xl block mb-2">🏢</span>
                                <span class="font-bold text-slate-600 block text-sm">No Departments Found</span>
                                <span class="text-xs">Add company departments to organize your workforce.</span>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($departments->hasPages())
            <div class="p-4 border-t border-slate-100 bg-slate-50/50">
                {{ $departments->links() }}
            </div>
        @endif
    </div>

</div>
@endsection

