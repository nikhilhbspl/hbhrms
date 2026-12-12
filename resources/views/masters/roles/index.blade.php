@extends('layouts.app')

@section('content')
<div class="max-w-7xl mx-auto space-y-6">

    <!-- Top Header & Breadcrumb -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 bg-gradient-to-r from-blue-50/80 via-indigo-50/40 to-slate-50 border border-slate-200/90 rounded-3xl p-6 sm:p-7 shadow-xs">
        <div>
            <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-blue-100/80 border border-blue-200/80 text-[11px] font-bold uppercase tracking-wider text-blue-700 mb-2">
                <span>🛡️</span>
                <span>Role Management</span>
            </div>
            <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight text-slate-900">
                Role Master
            </h1>
            <p class="text-xs sm:text-sm text-slate-600 mt-1 max-w-2xl leading-relaxed">
                Define tenant-specific roles, assign granular Spatie module permissions, and inspect user allocations.
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2.5">
            @can('permissions.view')
                <a href="{{ route('permissions.index') }}" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-white hover:bg-slate-100 text-slate-700 font-semibold text-xs sm:text-sm border border-slate-200/90 shadow-xs transition-all whitespace-nowrap">
                    <svg class="w-4 h-4 text-slate-500" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg>
                    <span>Permission Matrix &rarr;</span>
                </a>
            @endcan

            @can('roles.create')
                <a href="{{ route('roles.create') }}" class="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-bold text-xs sm:text-sm shadow-sm shadow-blue-500/20 transition-all hover:scale-102 cursor-pointer whitespace-nowrap">
                    <svg class="w-4 h-4 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                    </svg>
                    <span>Create Role</span>
                </a>
            @endcan
        </div>
    </div>

    <!-- Stat Metric Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-xs">
            <span class="text-xs font-bold text-slate-500 uppercase tracking-wider">Total Roles</span>
            <div class="text-2xl sm:text-3xl font-extrabold text-slate-900 mt-1">{{ $stats['total'] }}</div>
            <span class="text-[11px] text-slate-400 mt-1 block font-medium">Configured in Workspace</span>
        </div>
        <div class="bg-white p-5 rounded-2xl border border-blue-200/80 shadow-xs">
            <span class="text-xs font-bold text-blue-600 uppercase tracking-wider">System Templates</span>
            <div class="text-2xl sm:text-3xl font-extrabold text-blue-700 mt-1">{{ $stats['system'] }}</div>
            <span class="text-[11px] text-slate-400 mt-1 block font-medium">Pre-provisioned Roles</span>
        </div>
        <div class="bg-white p-5 rounded-2xl border border-purple-200/80 shadow-xs">
            <span class="text-xs font-bold text-purple-600 uppercase tracking-wider">Custom Roles</span>
            <div class="text-2xl sm:text-3xl font-extrabold text-purple-700 mt-1">{{ $stats['custom'] }}</div>
            <span class="text-[11px] text-slate-400 mt-1 block font-medium">Tenant Defined</span>
        </div>
    </div>

    <!-- Search Bar -->
    <div class="bg-white rounded-3xl border border-slate-200/90 p-4 shadow-xs">
        <form method="GET" action="{{ route('roles.index') }}" class="flex flex-col sm:flex-row items-center gap-3">
            <div class="relative flex-1 w-full">
                <input type="text" name="search" value="{{ $search }}" placeholder="Search role name..." 
                       class="w-full pl-9 pr-3 py-2 text-xs rounded-xl bg-slate-50 border border-slate-200 focus:outline-hidden focus:ring-2 focus:ring-blue-500 text-slate-800">
                <svg class="w-4 h-4 text-slate-400 absolute left-2.5 top-2.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                </svg>
            </div>
            <div class="flex items-center gap-2 w-full sm:w-auto">
                <button type="submit" class="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white font-bold text-xs rounded-xl shadow-xs transition-all">
                    Search
                </button>
                @if ($search)
                    <a href="{{ route('roles.index') }}" class="px-3 py-2 bg-slate-100 hover:bg-slate-200 text-slate-600 font-semibold text-xs rounded-xl transition-all">
                        Reset
                    </a>
                @endif
            </div>
        </form>
    </div>

    <!-- Roles Table Card -->
    <div class="bg-white rounded-3xl border border-slate-200/90 shadow-xs overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-50/80 text-slate-500 uppercase tracking-wider text-[10px] font-bold border-b border-slate-100">
                    <tr>
                        <th class="py-3.5 px-4">Role Name</th>
                        <th class="py-3.5 px-3">Description</th>
                        <th class="py-3.5 px-3 text-center">Assigned Users</th>
                        <th class="py-3.5 px-3 text-center">Active Permissions</th>
                        <th class="py-3.5 px-3 text-center">Classification</th>
                        <th class="py-3.5 px-4 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 font-medium text-slate-700">
                    @forelse ($roles as $r)
                        <tr class="hover:bg-slate-50/80 transition-colors">
                            <td class="py-3.5 px-4">
                                <div class="flex items-center gap-2.5">
                                    <span class="text-base">{{ $r->is_system ? '🛡️' : '🏷️' }}</span>
                                    <div>
                                        <div class="font-bold text-slate-900 text-xs">{{ $r->name }}</div>
                                        <div class="text-[10px] text-slate-400 font-mono">guard: {{ $r->guard_name }}</div>
                                    </div>
                                </div>
                            </td>
                            <td class="py-3.5 px-3 text-slate-600 text-xs max-w-xs truncate">
                                {{ $r->description ?? 'No description provided.' }}
                            </td>
                            <td class="py-3.5 px-3 text-center">
                                <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-bold {{ $r->users_count > 0 ? 'bg-blue-50 text-blue-700 border border-blue-200' : 'bg-slate-100 text-slate-400 border border-slate-200' }}">
                                    <span>👥</span>
                                    <span>{{ $r->users_count }}</span>
                                </span>
                            </td>
                            <td class="py-3.5 px-3 text-center">
                                <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                    <span>✓</span>
                                    <span>{{ $r->permissions->count() }} active</span>
                                </span>
                            </td>
                            <td class="py-3.5 px-3 text-center">
                                @if ($r->is_system)
                                    <span class="px-2 py-0.5 rounded-md text-[10px] font-bold bg-purple-50 text-purple-700 border border-purple-200">
                                        System Protected
                                    </span>
                                @else
                                    <span class="px-2 py-0.5 rounded-md text-[10px] font-bold bg-slate-100 text-slate-600 border border-slate-200">
                                        Custom
                                    </span>
                                @endif
                            </td>
                            <td class="py-3.5 px-4 text-right">
                                <div class="inline-flex items-center gap-1.5">
                                    <a href="{{ route('roles.show', $r) }}" title="View Details" 
                                       class="p-1.5 rounded-lg text-slate-400 hover:text-blue-600 hover:bg-blue-50 transition-colors">
                                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                    </a>

                                    @can('update', $r)
                                        <a href="{{ route('roles.edit', $r) }}" title="Edit Role & Permissions" 
                                           class="p-1.5 rounded-lg text-slate-400 hover:text-indigo-600 hover:bg-indigo-50 transition-colors">
                                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                                        </a>
                                    @endcan

                                    @can('permissions.edit')
                                        <a href="{{ route('permissions.index', ['role_id' => $r->id]) }}" title="Permission Matrix Configurator" 
                                           class="p-1.5 rounded-lg text-slate-400 hover:text-emerald-600 hover:bg-emerald-50 transition-colors">
                                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg>
                                        </a>
                                    @endcan

                                    @can('delete', $r)
                                        @if (! $r->is_system && $r->users_count === 0)
                                            <form method="POST" action="{{ route('roles.destroy', $r) }}" class="inline" onsubmit="return confirm('Are you sure you want to permanently delete role {{ addslashes($r->name) }}?');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" title="Delete Unassigned Role" class="p-1.5 rounded-lg text-slate-400 hover:text-rose-600 hover:bg-rose-50 transition-colors cursor-pointer">
                                                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                                </button>
                                            </form>
                                        @else
                                            <span title="{{ $r->is_system ? 'System protected role cannot be deleted' : 'Cannot delete role with assigned users' }}" class="p-1.5 text-slate-300 cursor-not-allowed">
                                                🔒
                                            </span>
                                        @endif
                                    @endcan
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-12 text-center text-slate-400">
                                <span class="text-3xl block mb-2">🛡️</span>
                                <span class="font-bold text-slate-600 block text-sm">No Roles Found</span>
                                <span class="text-xs">Create custom roles to configure specific permission bundles.</span>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($roles->hasPages())
            <div class="p-4 border-t border-slate-100 bg-slate-50/50">
                {{ $roles->links() }}
            </div>
        @endif
    </div>

</div>
@endsection

