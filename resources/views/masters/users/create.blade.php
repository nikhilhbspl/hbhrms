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
                <h1 class="text-xl sm:text-2xl font-extrabold text-slate-900 tracking-tight">Create Tenant User</h1>
                <p class="text-xs text-slate-500 mt-0.5">Add a new user account with role-based access to your workspace.</p>
            </div>
        </div>
    </div>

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
        <form method="POST" action="{{ route('users.store') }}" class="space-y-6">
            @csrf

            <!-- Section 1: Personal & Account Info -->
            <div>
                <h2 class="text-xs font-bold text-slate-400 uppercase tracking-wider mb-4">1. Account Details</h2>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <!-- Full Name -->
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">
                            Full Name <span class="text-rose-500">*</span>
                        </label>
                        <input type="text" name="name" value="{{ old('name') }}" required placeholder="e.g. Rahul Sharma"
                               class="w-full px-3.5 py-2.5 text-xs rounded-xl bg-slate-50 border border-slate-200 focus:outline-hidden focus:ring-2 focus:ring-blue-500 text-slate-800 font-medium">
                    </div>

                    <!-- Email -->
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">
                            Email Address <span class="text-rose-500">*</span>
                        </label>
                        <input type="email" name="email" value="{{ old('email') }}" required placeholder="e.g. rahul.sharma@company.com"
                               class="w-full px-3.5 py-2.5 text-xs rounded-xl bg-slate-50 border border-slate-200 focus:outline-hidden focus:ring-2 focus:ring-blue-500 text-slate-800 font-medium">
                    </div>

                    <!-- Mobile -->
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">
                            Mobile Number
                        </label>
                        <input type="text" name="phone" value="{{ old('phone') }}" placeholder="e.g. +91 98765 43210"
                               class="w-full px-3.5 py-2.5 text-xs rounded-xl bg-slate-50 border border-slate-200 focus:outline-hidden focus:ring-2 focus:ring-blue-500 text-slate-800 font-medium">
                    </div>

                    <!-- Automatic Default Password Notice -->
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">
                            Initial Portal Password
                        </label>
                        <div class="px-3.5 py-2.5 text-xs rounded-xl bg-blue-50/80 border border-blue-200 text-blue-900 font-semibold flex items-center justify-between gap-2">
                            <span>Auto-assigned: <code class="font-mono font-extrabold text-blue-700">Password@123</code></span>
                            <span class="text-[10px] px-2 py-0.5 rounded-full bg-white text-blue-700 border border-blue-200">Changed on 1st login</span>
                        </div>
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
                            <option value="">Select a Role</option>
                            @foreach ($roles as $r)
                                <option value="{{ $r->id }}" {{ (string)old('role_id') === (string)$r->id ? 'selected' : '' }}>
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
                                <option value="{{ $dept->id }}" {{ (string)old('department_id') === (string)$dept->id ? 'selected' : '' }}>
                                    {{ $dept->name }} {{ $dept->code ? '(' . $dept->code . ')' : '' }}
                                </option>
                            @endforeach
                        </select>
                        <span class="text-[11px] text-slate-400 mt-1 block">Organizational unit the user belongs to.</span>
                    </div>

                    <!-- Company / Tenant (Read-only for Tenant Admin) -->
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">Company / Tenant</label>
                        <input type="text" readonly disabled value="{{ auth()->user()->company?->name ?? 'Primary Tenant' }}"
                               class="w-full px-3.5 py-2.5 text-xs rounded-xl bg-slate-100 border border-slate-200 text-slate-600 font-semibold cursor-not-allowed">
                        <span class="text-[11px] text-slate-400 mt-1 block">Strictly isolated to your company.</span>
                    </div>

                    <!-- Status -->
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">Account Status</label>
                        <div class="flex items-center gap-4 mt-2">
                            <label class="flex items-center gap-2 text-xs font-medium text-slate-700 cursor-pointer">
                                <input type="radio" name="is_active" value="1" {{ old('is_active', '1') == '1' ? 'checked' : '' }} class="text-blue-600 focus:ring-blue-500">
                                <span>Active (Can log in)</span>
                            </label>
                            <label class="flex items-center gap-2 text-xs font-medium text-slate-700 cursor-pointer">
                                <input type="radio" name="is_active" value="0" {{ old('is_active') === '0' ? 'checked' : '' }} class="text-rose-600 focus:ring-rose-500">
                                <span>Disabled</span>
                            </label>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Submit buttons -->
            <div class="pt-6 border-t border-slate-100 flex items-center justify-end gap-3">
                <a href="{{ route('users.index') }}" class="px-5 py-2.5 rounded-xl text-xs font-semibold text-slate-600 hover:bg-slate-100 transition-colors">
                    Cancel
                </a>
                <button type="submit" class="px-6 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-bold text-xs shadow-md shadow-blue-500/20 transition-all hover:shadow-lg">
                    Create User Account
                </button>
            </div>
        </form>
    </div>

</div>
@endsection

