@extends('layouts.app')

@section('content')
<div class="max-w-4xl mx-auto space-y-6">

    <!-- Header & Back Button -->
    <div class="flex items-center justify-between">
        <div class="flex items-center gap-3">
            <a href="{{ route('users.index') }}" class="p-2 rounded-xl bg-white border border-slate-200 text-slate-600 hover:bg-slate-50 transition-colors shadow-2xs">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
            </a>
            <div>
                <h1 class="text-xl sm:text-2xl font-extrabold text-slate-900 tracking-tight">Edit User Account</h1>
                <p class="text-xs text-slate-500 mt-0.5">Update profile information, department assignments, and permission roles for {{ $user->name }}.</p>
            </div>
        </div>
    </div>

    <!-- Self-Lockout Notice -->
    @if (auth()->id() === $user->id)
        <div class="p-4 rounded-2xl bg-amber-50 border border-amber-200 text-amber-800 text-xs flex items-center gap-3">
            <span class="text-lg">⚠️</span>
            <span>You are currently editing your own logged-in account. For security, you cannot deactivate this account or demote its administrative role.</span>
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
    <div class="bg-white rounded-3xl border border-slate-200/90 shadow-xs p-6 sm:p-8">
        <form method="POST" action="{{ route('users.update', $user) }}" class="space-y-6">
            @csrf
            @method('PUT')

            <!-- Section 1: Personal & Account Info -->
            <div>
                <h2 class="text-xs font-bold text-slate-400 uppercase tracking-wider mb-4">1. Account Details</h2>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <!-- Full Name -->
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">
                            Full Name <span class="text-rose-500">*</span>
                        </label>
                        <input type="text" name="name" value="{{ old('name', $user->name) }}" required
                               class="w-full px-3.5 py-2.5 text-xs rounded-xl bg-slate-50 border border-slate-200 focus:outline-hidden focus:ring-2 focus:ring-blue-500 text-slate-800 font-medium">
                    </div>

                    <!-- Email -->
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">
                            Email Address <span class="text-rose-500">*</span>
                        </label>
                        <input type="email" name="email" value="{{ old('email', $user->email) }}" required
                               class="w-full px-3.5 py-2.5 text-xs rounded-xl bg-slate-50 border border-slate-200 focus:outline-hidden focus:ring-2 focus:ring-blue-500 text-slate-800 font-medium">
                    </div>

                    <!-- Mobile -->
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">
                            Mobile Number
                        </label>
                        <input type="text" name="phone" value="{{ old('phone', $user->phone) }}" placeholder="+91 98765 43210"
                               class="w-full px-3.5 py-2.5 text-xs rounded-xl bg-slate-50 border border-slate-200 focus:outline-hidden focus:ring-2 focus:ring-blue-500 text-slate-800 font-medium">
                    </div>

                    <!-- Password (Optional on update) -->
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">
                            Change Password <span class="text-slate-400 font-normal">(Leave blank to keep current)</span>
                        </label>
                        <input type="password" name="password" minlength="6" placeholder="Leave empty to retain existing"
                               class="w-full px-3.5 py-2.5 text-xs rounded-xl bg-slate-50 border border-slate-200 focus:outline-hidden focus:ring-2 focus:ring-blue-500 text-slate-800 font-medium">
                    </div>
                </div>
            </div>

            <!-- Section 2: Organization & Access Mapping -->
            <div class="pt-6 border-t border-slate-100">
                <h2 class="text-xs font-bold text-slate-400 uppercase tracking-wider mb-4">2. Role & Department Assignment</h2>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <!-- Role Selection -->
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">
                            Assigned Role <span class="text-rose-500">*</span>
                        </label>
                        <select name="role_id" required class="w-full px-3.5 py-2.5 text-xs rounded-xl bg-slate-50 border border-slate-200 focus:outline-hidden focus:ring-2 focus:ring-blue-500 text-slate-800 font-medium">
                            @foreach ($roles as $r)
                                <option value="{{ $r->id }}" {{ (string)old('role_id', $currentRoleId) === (string)$r->id ? 'selected' : '' }}>
                                    {{ $r->name }} {{ $r->is_system ? '(System)' : '' }}
                                </option>
                            @endforeach
                        </select>
                        <span class="text-[11px] text-slate-400 mt-1 block">Controls module authorization and Spatie permissions.</span>
                    </div>

                    <!-- Department Selection -->
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">
                            Department
                        </label>
                        <select name="department_id" class="w-full px-3.5 py-2.5 text-xs rounded-xl bg-slate-50 border border-slate-200 focus:outline-hidden focus:ring-2 focus:ring-blue-500 text-slate-800 font-medium">
                            <option value="">No Department Assigned</option>
                            @foreach ($departments as $dept)
                                <option value="{{ $dept->id }}" {{ (string)old('department_id', $user->department_id) === (string)$dept->id ? 'selected' : '' }}>
                                    {{ $dept->name }} {{ $dept->code ? '(' . $dept->code . ')' : '' }}
                                </option>
                            @endforeach
                        </select>
                        <span class="text-[11px] text-slate-400 mt-1 block">Organizational unit the user belongs to.</span>
                    </div>

                    <!-- Status -->
                    <div class="sm:col-span-2">
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">Account Status</label>
                        <div class="flex items-center gap-6 mt-2">
                            <label class="flex items-center gap-2 text-xs font-medium text-slate-700 cursor-pointer">
                                <input type="radio" name="is_active" value="1" {{ old('is_active', (int)$user->is_active) == 1 ? 'checked' : '' }} class="text-blue-600 focus:ring-blue-500">
                                <span class="flex items-center gap-1.5">
                                    <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                                    <span>Active (User can sign in)</span>
                                </span>
                            </label>
                            <label class="flex items-center gap-2 text-xs font-medium text-slate-700 cursor-pointer">
                                <input type="radio" name="is_active" value="0" {{ old('is_active', (int)$user->is_active) === 0 ? 'checked' : '' }} class="text-rose-600 focus:ring-rose-500">
                                <span class="flex items-center gap-1.5">
                                    <span class="w-2 h-2 rounded-full bg-rose-500"></span>
                                    <span>Disabled (Login blocked)</span>
                                </span>
                            </label>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Section 3: Individual User Permission Overrides -->
            <div class="pt-6 border-t border-slate-100">
                <input type="hidden" name="direct_permissions_present" value="1">
                <div class="flex items-center justify-between mb-3">
                    <div>
                        <h2 class="text-xs font-bold text-slate-400 uppercase tracking-wider">3. Individual User Permission Overrides (Optional)</h2>
                        <p class="text-[11px] text-slate-500 mt-0.5">Grant extra permissions directly to this user (for example, authorizing a non-Sales user to access Meeting Register).</p>
                    </div>
                </div>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    @foreach (($permissionModules ?? []) as $modKey => $mod)
                        <div class="rounded-2xl border border-slate-200/80 bg-slate-50/60 p-4">
                            <div class="text-xs font-bold text-slate-800 mb-2">{{ $mod['label'] }}</div>
                            <div class="grid grid-cols-2 gap-2">
                                @foreach ($mod['permissions'] as $permName => $permLabel)
                                    @php
                                        $checkedDirect = in_array($permName, old('direct_permissions', $directPermissions ?? []), true);
                                    @endphp
                                    <label class="flex items-center gap-2 text-[11px] font-medium text-slate-700 cursor-pointer rounded-lg bg-white px-2.5 py-1.5 border border-slate-200/80 hover:border-blue-300">
                                        <input type="checkbox"
                                               name="direct_permissions[]"
                                               value="{{ $permName }}"
                                               {{ $checkedDirect ? 'checked' : '' }}
                                               class="rounded border-slate-300 text-blue-600 focus:ring-blue-500">
                                        <span class="truncate">{{ $permLabel }}</span>
                                    </label>
                                @endforeach
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

            <!-- Submit buttons -->
            <div class="pt-6 border-t border-slate-100 flex items-center justify-end gap-3">
                <a href="{{ route('users.index') }}" class="px-5 py-2.5 rounded-xl text-xs font-semibold text-slate-600 hover:bg-slate-100 transition-colors">
                    Cancel
                </a>
                <button type="submit" class="px-6 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-bold text-xs shadow-md shadow-blue-500/20 transition-all hover:shadow-lg">
                    Save Changes
                </button>
            </div>
        </form>
    </div>

</div>
@endsection

