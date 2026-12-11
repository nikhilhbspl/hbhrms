@extends('layouts.app')

@section('content')
<div class="max-w-5xl mx-auto space-y-6" x-data="{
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

    <!-- Header & Back Button -->
    <div class="flex items-center justify-between">
        <div class="flex items-center gap-3">
            <a href="{{ route('roles.index') }}" class="p-2 rounded-xl bg-white border border-slate-200 text-slate-600 hover:bg-slate-50 transition-colors shadow-2xs">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
            </a>
            <div>
                <h1 class="text-xl sm:text-2xl font-extrabold text-slate-900 tracking-tight">Edit Role: {{ $role->name }}</h1>
                <p class="text-xs text-slate-500 mt-0.5">Modify role details and configure Spatie access permissions.</p>
            </div>
        </div>

        <div class="flex items-center gap-2">
            <button type="button" @click="toggleAll(true)" class="px-3 py-1.5 rounded-xl bg-blue-50 text-blue-700 hover:bg-blue-100 text-xs font-semibold border border-blue-200 transition-colors">
                Select All
            </button>
            <button type="button" @click="toggleAll(false)" class="px-3 py-1.5 rounded-xl bg-slate-100 text-slate-600 hover:bg-slate-200 text-xs font-semibold transition-colors">
                Deselect All
            </button>
        </div>
    </div>

    <!-- System Role Notice -->
    @if ($role->is_system)
        <div class="p-4 rounded-2xl bg-purple-50 border border-purple-200 text-purple-900 text-xs flex items-center gap-3">
            <span class="text-lg">🛡️</span>
            <div>
                <span class="font-bold">System Role Notice:</span>
                <span>The role name for this pre-provisioned system role is protected. You can adjust module permissions below.</span>
            </div>
        </div>
    @endif

    <!-- Validation Errors -->
    @if ($errors->any())
        <div class="p-4 rounded-2xl bg-rose-50 border border-rose-200 text-rose-800 text-xs">
            <div class="font-bold mb-1">Please fix the following errors:</div>
            <ul class="list-disc list-inside space-y-0.5">
                @foreach ($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <!-- Form Card -->
    <form method="POST" action="{{ route('roles.update', $role) }}" class="space-y-6">
        @csrf
        @method('PUT')

        <!-- Role Metadata Card -->
        <div class="bg-white rounded-3xl border border-slate-200/90 shadow-xs p-6 sm:p-8 space-y-4">
            <h2 class="text-xs font-bold text-slate-400 uppercase tracking-wider">1. Role Information</h2>
            
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1.5">
                        Role Name <span class="text-rose-500">*</span>
                    </label>
                    <input type="text" name="name" value="{{ old('name', $role->name) }}" required
                           {{ $role->is_system ? 'readonly disabled' : '' }}
                           class="w-full px-3.5 py-2.5 text-xs rounded-xl {{ $role->is_system ? 'bg-slate-100 text-slate-500 cursor-not-allowed' : 'bg-slate-50 text-slate-800' }} border border-slate-200 focus:outline-hidden focus:ring-2 focus:ring-blue-500 font-medium">
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1.5">
                        Role Description
                    </label>
                    <input type="text" name="description" value="{{ old('description', $role->description) }}" placeholder="Brief summary of duties and responsibilities"
                           class="w-full px-3.5 py-2.5 text-xs rounded-xl bg-slate-50 border border-slate-200 focus:outline-hidden focus:ring-2 focus:ring-blue-500 text-slate-800 font-medium">
                </div>
            </div>
        </div>

        <!-- Modular Permissions Checkboxes Card -->
        <div class="bg-white rounded-3xl border border-slate-200/90 shadow-xs p-6 sm:p-8 space-y-6">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 pb-4 border-b border-slate-100">
                <div>
                    <h2 class="text-xs font-bold text-slate-400 uppercase tracking-wider">2. Module Permissions Assignment</h2>
                    <p class="text-xs text-slate-500 mt-0.5">Configure access permissions for users assigned to <span class="font-bold text-slate-800">{{ $role->name }}</span>.</p>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                @foreach ($modules as $modKey => $mod)
                    <div class="p-5 rounded-2xl bg-slate-50/70 border border-slate-200/80 space-y-3">
                        <div class="flex items-center justify-between pb-2 border-b border-slate-200/60">
                            <div>
                                <h3 class="font-bold text-slate-900 text-xs">{{ $mod['label'] }}</h3>
                                <p class="text-[10px] text-slate-400">{{ $mod['description'] }}</p>
                            </div>
                            <div class="flex items-center gap-1.5 text-[10px]">
                                <button type="button" @click="selectAllModule('{{ $modKey }}', true)" class="text-blue-600 hover:underline font-semibold cursor-pointer">All</button>
                                <span class="text-slate-300">|</span>
                                <button type="button" @click="selectAllModule('{{ $modKey }}', false)" class="text-slate-500 hover:underline cursor-pointer">None</button>
                            </div>
                        </div>

                        <div class="grid grid-cols-2 gap-2 pt-1">
                            @foreach ($mod['permissions'] as $pName => $pLabel)
                                @php
                                    $isChecked = in_array($pName, old('permissions', $assignedPermissions), true);
                                    $isLockoutProtected = $role->isProtectedTenantAdminRole() && in_array($pName, \App\Support\PermissionCatalog::requiredAdminLockoutPermissions(), true);
                                @endphp
                                <label class="flex items-center gap-2 p-2 rounded-xl bg-white border border-slate-200/70 text-xs font-medium text-slate-700 hover:border-blue-300 hover:bg-blue-50/40 transition-colors cursor-pointer {{ $isLockoutProtected ? 'ring-1 ring-amber-300 bg-amber-50/20' : '' }}">
                                    <input type="checkbox" name="permissions[]" value="{{ $pName }}" data-module="{{ $modKey }}"
                                           {{ $isChecked ? 'checked' : '' }}
                                           class="rounded border-slate-300 text-blue-600 focus:ring-blue-500 w-3.5 h-3.5">
                                    <span class="text-xs">{{ $pLabel }}</span>
                                    @if ($isLockoutProtected)
                                        <span class="text-[9px] text-amber-600 font-bold ml-auto" title="Admin Core Safeguard">🔒</span>
                                    @endif
                                </label>
                            @endforeach
                        </div>
                    </div>
                @endforeach
            </div>

            <!-- Submit Buttons -->
            <div class="pt-6 border-t border-slate-100 flex items-center justify-end gap-3">
                <a href="{{ route('roles.index') }}" class="px-5 py-2.5 rounded-xl text-xs font-semibold text-slate-600 hover:bg-slate-100 transition-colors">
                    Cancel
                </a>
                <button type="submit" class="px-6 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-bold text-xs shadow-md shadow-blue-500/20 transition-all hover:shadow-lg">
                    Update Role & Permissions
                </button>
            </div>
        </div>
    </form>

</div>
@endsection

