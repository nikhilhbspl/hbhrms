@extends('layouts.app')

@section('content')
<div class="max-w-5xl mx-auto space-y-6">

    <!-- Header & Back Button -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div class="flex items-center gap-3">
            <a href="{{ route('roles.index') }}" class="p-2 rounded-xl bg-white border border-slate-200 text-slate-600 hover:bg-slate-50 transition-colors shadow-2xs">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
            </a>
            <div>
                <h1 class="text-xl sm:text-2xl font-extrabold text-slate-900 tracking-tight">{{ $role->name }}</h1>
                <p class="text-xs text-slate-500 mt-0.5">Role Overview & Permission Breakdown</p>
            </div>
        </div>

        <div class="flex items-center gap-2">
            @can('update', $role)
                <a href="{{ route('roles.edit', $role) }}" class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-bold text-xs shadow-xs transition-all">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                    <span>Edit Permissions</span>
                </a>
            @endcan
        </div>
    </div>

    <!-- Main Overview Card -->
    <div class="bg-white rounded-3xl border border-slate-200/90 shadow-xs p-6 sm:p-8 space-y-6">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-6 border-b border-slate-100">
            <div class="flex items-center gap-4">
                <div class="w-16 h-16 rounded-2xl bg-gradient-to-br from-indigo-500 to-purple-600 text-white font-extrabold flex items-center justify-center text-2xl shadow-md shadow-indigo-500/20">
                    🛡️
                </div>
                <div>
                    <h2 class="text-lg font-bold text-slate-900">{{ $role->name }}</h2>
                    <p class="text-xs text-slate-500 mt-0.5">{{ $role->description ?? 'No description provided.' }}</p>
                    <div class="flex flex-wrap items-center gap-2 mt-2">
                        @if ($role->is_system)
                            <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-purple-50 text-purple-700 border border-purple-200">
                                System Protected Role
                            </span>
                        @else
                            <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-slate-100 text-slate-600 border border-slate-200">
                                Custom Role
                            </span>
                        @endif
                        <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-blue-50 text-blue-700 border border-blue-200">
                            {{ $role->permissions->count() }} active permissions
                        </span>
                        <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                            {{ $role->users->count() }} assigned users
                        </span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Permissions Breakdown By Module -->
        <div class="space-y-4">
            <h3 class="text-sm font-bold text-slate-900">Module Access Rights</h3>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                @php
                    $assignedNames = $role->permissions->pluck('name')->flip()->toArray();
                @endphp
                @foreach ($modules as $modKey => $mod)
                    <div class="p-4 rounded-2xl bg-slate-50/70 border border-slate-100">
                        <div class="flex items-center justify-between pb-2 border-b border-slate-200/60 mb-2">
                            <span class="font-bold text-slate-800 text-xs">{{ $mod['label'] }}</span>
                            <span class="text-[10px] text-slate-400">{{ $mod['description'] }}</span>
                        </div>
                        <div class="flex flex-wrap gap-1.5">
                            @foreach ($mod['permissions'] as $pName => $pLabel)
                                @if (isset($assignedNames[$pName]))
                                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                        <span>✓</span>
                                        <span>{{ $pLabel }}</span>
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg text-[10px] font-medium bg-slate-100/70 text-slate-400 border border-slate-200/60 line-through">
                                        <span>✕</span>
                                        <span>{{ $pLabel }}</span>
                                    </span>
                                @endif
                            @endforeach
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

        <!-- Assigned Users List -->
        <div class="pt-6 border-t border-slate-100">
            <h3 class="text-sm font-bold text-slate-900 mb-3">Assigned Users ({{ $role->users->count() }})</h3>
            @if ($role->users->isEmpty())
                <p class="text-xs text-slate-400">No users currently assigned to this role.</p>
            @else
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
                    @foreach ($role->users as $u)
                        <div class="p-3 rounded-2xl bg-slate-50 border border-slate-100 flex items-center justify-between">
                            <div class="flex items-center gap-2.5">
                                <div class="w-8 h-8 rounded-xl bg-blue-100 text-blue-700 font-bold flex items-center justify-center text-xs">
                                    {{ strtoupper(substr($u->name, 0, 1)) }}
                                </div>
                                <div>
                                    <div class="font-bold text-slate-800 text-xs">{{ $u->name }}</div>
                                    <div class="text-[10px] text-slate-400">{{ $u->department?->name ?? 'No department' }}</div>
                                </div>
                            </div>
                            <a href="{{ route('users.show', $u) }}" class="text-slate-400 hover:text-blue-600 text-xs">View &rarr;</a>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </div>

</div>
@endsection

