@extends('layouts.app')

@section('content')
<div class="max-w-7xl mx-auto space-y-6" x-data="{
    activeTab: 'configurator',
    selectAllModule(moduleKey, checked) {
        document.querySelectorAll('input[data-module=\'' + moduleKey + '\']').forEach(el => {
            if (!el.disabled) el.checked = checked;
        });
    },
    toggleAll(checked) {
        document.querySelectorAll('input[name=\'permissions[]\']').forEach(el => {
            if (!el.disabled) el.checked = checked;
        });
    }
}">

    <!-- Top Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 bg-gradient-to-r from-blue-50/80 via-indigo-50/40 to-slate-50 border border-slate-200/90 rounded-3xl p-6 sm:p-7 shadow-xs">
        <div>
            <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-blue-100/80 border border-blue-200/80 text-[11px] font-bold uppercase tracking-wider text-blue-700 mb-2">
                <span>🔐</span>
                <span>Permission Management</span>
            </div>
            <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight text-slate-900">
                Role Permissions Configurator & Matrix
            </h1>
            <p class="text-xs sm:text-sm text-slate-600 mt-1 max-w-2xl leading-relaxed">
                Configure module-level access control with Spatie permissions, enforce backend gates, and view cross-role permission matrices.
            </p>
        </div>

        <!-- Mode Toggle -->
        <div class="flex items-center p-1 bg-white border border-slate-200 rounded-2xl shadow-xs">
            <button type="button" @click="activeTab = 'configurator'" 
                    :class="activeTab === 'configurator' ? 'bg-blue-600 text-white font-bold' : 'text-slate-600 hover:text-slate-900'"
                    class="px-4 py-2 rounded-xl text-xs transition-all cursor-pointer">
                ⚙️ Role Configurator
            </button>
            <button type="button" @click="activeTab = 'matrix'" 
                    :class="activeTab === 'matrix' ? 'bg-blue-600 text-white font-bold' : 'text-slate-600 hover:text-slate-900'"
                    class="px-4 py-2 rounded-xl text-xs transition-all cursor-pointer">
                📊 Cross-Role Matrix
            </button>
        </div>
    </div>

    <!-- VIEW 1: ROLE CONFIGURATOR -->
    <div x-show="activeTab === 'configurator'" class="space-y-6">

        <!-- Role Selector Pills -->
        <div class="bg-white rounded-3xl border border-slate-200/90 p-4 shadow-xs">
            <div class="flex items-center justify-between pb-2 mb-3 border-b border-slate-100">
                <span class="text-[11px] font-bold text-slate-400 uppercase tracking-wider">Select Role to Configure</span>
                <span class="text-xs text-slate-400 font-medium">{{ $roles->count() }} roles available</span>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                @foreach ($roles as $r)
                    <a href="{{ route('permissions.index', ['role_id' => $r->id]) }}" 
                       class="inline-flex items-center gap-2 px-3.5 py-2 rounded-xl text-xs font-bold transition-all {{ ($selectedRole?->id === $r->id) ? 'bg-blue-600 text-white shadow-sm shadow-blue-500/20' : 'bg-slate-50 text-slate-700 hover:bg-slate-100 border border-slate-200' }}">
                        <span>{{ $r->is_system ? '🛡️' : '🏷️' }}</span>
                        <span>{{ $r->name }}</span>
                        <span class="px-1.5 py-0.2 rounded-md text-[10px] {{ ($selectedRole?->id === $r->id) ? 'bg-white/20 text-white' : 'bg-slate-200 text-slate-600' }}">
                            {{ $r->permissions->count() }}
                        </span>
                    </a>
                @endforeach
            </div>
        </div>

        @if ($selectedRole)
            <!-- Role Active Banner -->
            <div class="bg-white rounded-3xl border border-slate-200/90 p-5 shadow-xs flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div class="flex items-center gap-3.5">
                    <div class="w-12 h-12 rounded-2xl bg-gradient-to-br from-blue-600 to-indigo-600 text-white font-extrabold flex items-center justify-center text-lg shadow-sm shadow-blue-500/20">
                        🛡️
                    </div>
                    <div>
                        <div class="flex items-center gap-2">
                            <h2 class="text-base font-bold text-slate-900">{{ $selectedRole->name }}</h2>
                            @if ($selectedRole->is_system)
                                <span class="px-2 py-0.5 rounded-md text-[10px] font-bold bg-purple-50 text-purple-700 border border-purple-200">
                                    System Role
                                </span>
                            @endif
                        </div>
                        <p class="text-xs text-slate-500 mt-0.5">{{ $selectedRole->description ?? 'Custom defined tenant role' }}</p>
                    </div>
                </div>

                @can('permissions.edit')
                    <div class="flex items-center gap-2">
                        <button type="button" @click="toggleAll(true)" class="px-3 py-1.5 rounded-xl bg-blue-50 text-blue-700 hover:bg-blue-100 text-xs font-semibold border border-blue-200 transition-colors">
                            Select All
                        </button>
                        <button type="button" @click="toggleAll(false)" class="px-3 py-1.5 rounded-xl bg-slate-100 text-slate-600 hover:bg-slate-200 text-xs font-semibold transition-colors">
                            Deselect All
                        </button>
                    </div>
                @endcan
            </div>

            <!-- Permission Form -->
            <form method="POST" action="{{ route('permissions.update', $selectedRole) }}" class="space-y-6">
                @csrf
                @method('PUT')

                <!-- Module Cards Grid -->
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    @foreach ($modules as $modKey => $mod)
                        <div class="bg-white p-6 rounded-3xl border border-slate-200/90 shadow-xs space-y-4">
                            <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                                <div>
                                    <h3 class="font-bold text-slate-900 text-sm flex items-center gap-2">
                                        <span>📁</span>
                                        <span>{{ $mod['label'] }}</span>
                                    </h3>
                                    <p class="text-xs text-slate-400 mt-0.5">{{ $mod['description'] }}</p>
                                </div>
                                @can('permissions.edit')
                                    <div class="flex items-center gap-1.5 text-xs font-semibold">
                                        <button type="button" @click="selectAllModule('{{ $modKey }}', true)" class="text-blue-600 hover:underline">All</button>
                                        <span class="text-slate-300">|</span>
                                        <button type="button" @click="selectAllModule('{{ $modKey }}', false)" class="text-slate-500 hover:underline">None</button>
                                    </div>
                                @endcan
                            </div>

                            <div class="grid grid-cols-2 gap-2.5">
                                @foreach ($mod['permissions'] as $pName => $pLabel)
                                    @php
                                        $isChecked = in_array($pName, $assignedPermissions, true);
                                        $isLockoutProtected = $selectedRole->isProtectedTenantAdminRole() && in_array($pName, \App\Support\PermissionCatalog::requiredAdminLockoutPermissions(), true);
                                    @endphp
                                    <label class="flex items-center gap-2.5 p-2.5 rounded-xl bg-slate-50/80 border border-slate-200/70 text-xs font-medium text-slate-700 hover:border-blue-300 hover:bg-blue-50/50 transition-all cursor-pointer {{ $isLockoutProtected ? 'ring-1 ring-amber-300 bg-amber-50/30' : '' }}">
                                        <input type="checkbox" name="permissions[]" value="{{ $pName }}" data-module="{{ $modKey }}"
                                               {{ $isChecked ? 'checked' : '' }}
                                               @cannot('permissions.edit') disabled @endcannot
                                               class="rounded border-slate-300 text-blue-600 focus:ring-blue-500 w-4 h-4 disabled:opacity-60">
                                        <span class="font-semibold text-slate-800 text-xs">{{ $pLabel }}</span>
                                        @if ($isLockoutProtected)
                                            <span class="text-[10px] text-amber-600 font-bold ml-auto" title="Admin Safeguard">🔒</span>
                                        @endif
                                    </label>
                                @endforeach
                            </div>
                        </div>
                    @endforeach
                </div>

                <!-- Floating Bottom Action Bar -->
                <div class="sticky bottom-4 z-20 bg-white/95 backdrop-blur-md rounded-2xl border border-slate-200/90 p-4 shadow-lg flex items-center justify-between gap-4">
                    <div class="text-xs text-slate-500 hidden sm:block">
                        Changes are immediately saved and Spatie permission cache will be flushed.
                    </div>
                    <div class="flex items-center gap-3 ml-auto">
                        @can('roles.view')
                            <a href="{{ route('roles.index') }}" class="px-4 py-2 text-xs font-semibold text-slate-600 hover:bg-slate-100 rounded-xl transition-colors">
                                Back to Roles
                            </a>
                        @endcan
                        @can('permissions.edit')
                            <button type="submit" class="px-6 py-2.5 bg-blue-600 hover:bg-blue-700 text-white font-bold text-xs rounded-xl shadow-md shadow-blue-500/20 transition-all hover:scale-102">
                                Save Permissions for {{ $selectedRole->name }}
                            </button>
                        @endcan
                    </div>
                </div>
            </form>
        @endif
    </div>

    <!-- VIEW 2: CROSS-ROLE MATRIX -->
    <div x-show="activeTab === 'matrix'" class="space-y-6" x-cloak>
        <div class="bg-white rounded-3xl border border-slate-200/90 shadow-xs overflow-hidden p-4 sm:p-6">
            <div class="mb-4">
                <h2 class="text-base font-bold text-slate-900">Cross-Role Permission Matrix</h2>
                <p class="text-xs text-slate-500 mt-0.5">Comprehensive grid comparison of permissions across all tenant roles.</p>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs border border-slate-200 rounded-2xl overflow-hidden">
                    <thead class="bg-slate-50 text-slate-700 font-bold text-xs border-b border-slate-200">
                        <tr>
                            <th class="py-3 px-4 w-1/3">Module & Permission</th>
                            @foreach ($roles as $r)
                                <th class="py-3 px-3 text-center whitespace-nowrap">
                                    <div class="font-bold text-slate-900">{{ $r->name }}</div>
                                    <div class="text-[10px] text-slate-400 font-normal">{{ $r->is_system ? 'System' : 'Custom' }}</div>
                                </th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 font-medium">
                        @foreach ($modules as $modKey => $mod)
                            <tr class="bg-slate-100/70 font-bold text-slate-800 text-xs">
                                <td colspan="{{ 1 + $roles->count() }}" class="py-2.5 px-4">
                                    📁 {{ $mod['label'] }}
                                </td>
                            </tr>
                            @foreach ($mod['permissions'] as $pName => $pLabel)
                                <tr class="hover:bg-slate-50/60 transition-colors">
                                    <td class="py-2 px-4 pl-8 text-slate-700 text-xs">
                                        <div class="font-semibold">{{ $pLabel }}</div>
                                        <div class="text-[10px] text-slate-400 font-mono">{{ $pName }}</div>
                                    </td>
                                    @foreach ($roles as $r)
                                        <td class="py-2 px-3 text-center">
                                            @if (isset($rolePermissionMatrix[$r->id][$pName]))
                                                <span class="inline-flex items-center justify-center w-6 h-6 rounded-full bg-emerald-100 text-emerald-700 font-bold text-xs">
                                                    ✓
                                                </span>
                                            @else
                                                <span class="inline-flex items-center justify-center w-6 h-6 rounded-full bg-slate-100 text-slate-300 font-bold text-xs">
                                                    ·
                                                </span>
                                            @endif
                                        </td>
                                    @endforeach
                                </tr>
                            @endforeach
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>

</div>
@endsection

