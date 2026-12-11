@extends('layouts.app')

@section('content')
<div class="max-w-5xl mx-auto space-y-6">

    <!-- Header & Back Button -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div class="flex items-center gap-3">
            <a href="{{ route('users.index') }}" class="p-2 rounded-xl bg-white border border-slate-200 text-slate-600 hover:bg-slate-50 transition-colors shadow-2xs">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
            </a>
            <div>
                <h1 class="text-xl sm:text-2xl font-extrabold text-slate-900 tracking-tight">{{ $user->name }}</h1>
                <p class="text-xs text-slate-500 mt-0.5">User Profile & Access Overview</p>
            </div>
        </div>

        <div class="flex items-center gap-2">
            @can('update', $user)
                <a href="{{ route('users.edit', $user) }}" class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-bold text-xs shadow-xs transition-all">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                    <span>Edit Profile</span>
                </a>
            @endcan
        </div>
    </div>

    <!-- Main Card -->
    <div class="bg-white rounded-3xl border border-slate-200/90 shadow-xs p-6 sm:p-8 space-y-6">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-6 border-b border-slate-100">
            <div class="flex items-center gap-4">
                <div class="w-16 h-16 rounded-2xl bg-gradient-to-br from-blue-600 to-indigo-700 text-white font-extrabold flex items-center justify-center text-xl shadow-md shadow-blue-500/20">
                    {{ strtoupper(substr($user->name, 0, 1)) }}
                </div>
                <div>
                    <h2 class="text-lg font-bold text-slate-900">{{ $user->name }}</h2>
                    <div class="text-xs text-slate-500 font-mono mt-0.5">{{ $user->email }}</div>
                    <div class="flex flex-wrap items-center gap-2 mt-2">
                        <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-lg text-xs font-bold {{ str_contains(strtolower($user->role), 'admin') ? 'bg-purple-50 text-purple-700 border border-purple-200' : 'bg-blue-50 text-blue-700 border border-blue-200' }}">
                            <span>🛡️</span>
                            <span>{{ $user->displayRoleName() }}</span>
                        </span>
                        @if ($user->department)
                            <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-lg text-xs font-semibold bg-slate-100 text-slate-700">
                                <span>🏢</span>
                                <span>{{ $user->department->name }}</span>
                            </span>
                        @endif
                        @if ($user->is_active)
                            <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                Active
                            </span>
                        @else
                            <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-rose-50 text-rose-700 border border-rose-200">
                                Disabled
                            </span>
                        @endif
                    </div>
                </div>
            </div>
        </div>

        <!-- Detail Grid -->
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 text-xs">
            <div class="p-4 rounded-2xl bg-slate-50 border border-slate-100">
                <span class="text-slate-400 font-semibold block uppercase text-[10px] tracking-wider">Tenant Company</span>
                <span class="font-bold text-slate-800 text-sm mt-0.5 block">{{ $user->company?->name ?? 'Global Platform' }}</span>
            </div>
            <div class="p-4 rounded-2xl bg-slate-50 border border-slate-100">
                <span class="text-slate-400 font-semibold block uppercase text-[10px] tracking-wider">Mobile Number</span>
                <span class="font-bold text-slate-800 text-sm mt-0.5 block">{{ $user->phone ?? 'Not provided' }}</span>
            </div>
            <div class="p-4 rounded-2xl bg-slate-50 border border-slate-100">
                <span class="text-slate-400 font-semibold block uppercase text-[10px] tracking-wider">Created At</span>
                <span class="font-bold text-slate-800 text-sm mt-0.5 block">{{ $user->created_at ? $user->created_at->format('d M Y, h:i A') : '—' }}</span>
            </div>
        </div>

        <!-- Assigned Role & Effective Permissions -->
        <div class="pt-6 border-t border-slate-100">
            <div class="flex items-center justify-between mb-4">
                <div>
                    <h3 class="text-sm font-bold text-slate-900">Effective Spatie Permissions</h3>
                    <p class="text-xs text-slate-500">Granted via active role <span class="font-bold text-slate-700">{{ $user->displayRoleName() }}</span>.</p>
                </div>
            </div>

            @php
                $role = $user->roles->first();
                $permissions = $role ? $role->permissions : collect();
            @endphp

            @if ($permissions->isEmpty())
                <div class="p-6 rounded-2xl bg-slate-50 border border-dashed border-slate-200 text-center text-xs text-slate-400">
                    No active permissions granted to this role.
                </div>
            @else
                <div class="flex flex-wrap gap-2">
                    @foreach ($permissions as $p)
                        <span class="px-2.5 py-1 rounded-lg text-[11px] font-semibold bg-blue-50 text-blue-700 border border-blue-200/80 font-mono">
                            ✓ {{ $p->name }}
                        </span>
                    @endforeach
                </div>
            @endif
        </div>
    </div>

</div>
@endsection

