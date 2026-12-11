@extends('layouts.app')

@section('content')
<div class="max-w-4xl mx-auto space-y-6" x-data="{
    fillPreset(title, code, desc) {
        document.getElementById('title_input').value = title;
        document.getElementById('code_input').value = code;
        document.getElementById('desc_input').value = desc;
    }
}">

    <!-- Header & Back Button -->
    <div class="flex items-center justify-between">
        <div class="flex items-center gap-3">
            <a href="{{ route('designations.index') }}" class="p-2 rounded-xl bg-white border border-slate-200 text-slate-600 hover:bg-slate-50 transition-colors shadow-2xs">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
            </a>
            <div>
                <h1 class="text-xl sm:text-2xl font-extrabold text-slate-900 tracking-tight">Create New Designation</h1>
                <p class="text-xs text-slate-500 mt-0.5">Add a new job title or position for candidate onboarding and employee records.</p>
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
        <form method="POST" action="{{ route('designations.store') }}" class="space-y-6">
            @csrf

            <!-- Common Designation Presets -->
            <div class="p-4 rounded-2xl bg-slate-50/80 border border-slate-200/80">
                <div class="flex items-center justify-between mb-2">
                    <span class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Quick Fill Standard Designations</span>
                    <span class="text-[10px] text-slate-400">Click to autofill</span>
                </div>
                <div class="flex flex-wrap gap-2">
                    <button type="button" @click="fillPreset('Software Engineer', 'SE', 'Core software development, code implementation and bug fixes')"
                            class="px-2.5 py-1 rounded-lg bg-white border border-slate-200 text-slate-700 hover:border-blue-300 hover:bg-blue-50/50 text-xs font-medium transition-colors cursor-pointer">
                        Software Engineer
                    </button>
                    <button type="button" @click="fillPreset('HR Executive', 'HRE', 'Employee onboarding, document verification and payroll record keeping')"
                            class="px-2.5 py-1 rounded-lg bg-white border border-slate-200 text-slate-700 hover:border-blue-300 hover:bg-blue-50/50 text-xs font-medium transition-colors cursor-pointer">
                        HR Executive
                    </button>
                    <button type="button" @click="fillPreset('Accountant', 'ACCT', 'Bookkeeping, invoicing, ledger reconciliation and tax filings')"
                            class="px-2.5 py-1 rounded-lg bg-white border border-slate-200 text-slate-700 hover:border-blue-300 hover:bg-blue-50/50 text-xs font-medium transition-colors cursor-pointer">
                        Accountant
                    </button>
                    <button type="button" @click="fillPreset('Operations Manager', 'OM', 'Supervising facility operations, staff scheduling and service delivery')"
                            class="px-2.5 py-1 rounded-lg bg-white border border-slate-200 text-slate-700 hover:border-blue-300 hover:bg-blue-50/50 text-xs font-medium transition-colors cursor-pointer">
                        Operations Manager
                    </button>
                    <button type="button" @click="fillPreset('Store Manager', 'SM', 'Retail store operations, inventory tracking, and point-of-sale management')"
                            class="px-2.5 py-1 rounded-lg bg-white border border-slate-200 text-slate-700 hover:border-blue-300 hover:bg-blue-50/50 text-xs font-medium transition-colors cursor-pointer">
                        Store Manager
                    </button>
                    <button type="button" @click="fillPreset('Sales Associate', 'SA', 'Client engagement, order fulfillment and customer satisfaction')"
                            class="px-2.5 py-1 rounded-lg bg-white border border-slate-200 text-slate-700 hover:border-blue-300 hover:bg-blue-50/50 text-xs font-medium transition-colors cursor-pointer">
                        Sales Associate
                    </button>
                </div>
            </div>

            <!-- Super Admin Company Selection -->
            @if (auth()->user()->isSuperAdmin() && isset($companies) && $companies->count() > 0)
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1.5">
                        Target Tenant / Company <span class="text-rose-500">*</span>
                    </label>
                    <select name="company_id" required
                            class="w-full px-3.5 py-2.5 text-xs rounded-xl bg-slate-50 border border-slate-200 focus:outline-hidden focus:ring-2 focus:ring-blue-500 text-slate-800 font-medium">
                        <option value="">-- Select Company --</option>
                        @foreach ($companies as $comp)
                            <option value="{{ $comp->id }}" {{ old('company_id') == $comp->id ? 'selected' : '' }}>
                                {{ $comp->name }} ({{ $comp->code }})
                            </option>
                        @endforeach
                    </select>
                </div>
            @endif

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <!-- Designation Title -->
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1.5">
                        Designation Title <span class="text-rose-500">*</span>
                    </label>
                    <input type="text" id="title_input" name="title" value="{{ old('title') }}" required
                           placeholder="e.g. Senior Software Engineer"
                           class="w-full px-3.5 py-2.5 text-xs rounded-xl bg-slate-50 border border-slate-200 focus:outline-hidden focus:ring-2 focus:ring-blue-500 text-slate-800 font-medium">
                </div>

                <!-- Code -->
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1.5">
                        Position Code <span class="text-slate-400 font-normal">(Optional)</span>
                    </label>
                    <input type="text" id="code_input" name="code" value="{{ old('code') }}"
                           placeholder="e.g. SSE / OPS-EXEC"
                           class="w-full px-3.5 py-2.5 text-xs rounded-xl bg-slate-50 border border-slate-200 focus:outline-hidden focus:ring-2 focus:ring-blue-500 text-slate-800 font-medium font-mono uppercase">
                </div>
            </div>

            <!-- Department Selection -->
            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1.5">
                    Parent Department <span class="text-slate-400 font-normal">(Optional linkage)</span>
                </label>
                <select name="department_id"
                        class="w-full px-3.5 py-2.5 text-xs rounded-xl bg-slate-50 border border-slate-200 focus:outline-hidden focus:ring-2 focus:ring-blue-500 text-slate-800 font-medium">
                    <option value="">-- General / No Specific Department --</option>
                    @foreach ($departments as $dept)
                        <option value="{{ $dept->id }}" {{ old('department_id') == $dept->id ? 'selected' : '' }}>
                            {{ $dept->name }} {{ $dept->code ? "({$dept->code})" : '' }}
                        </option>
                    @endforeach
                </select>
                <p class="text-[11px] text-slate-400 mt-1">Designations can belong to a department or remain cross-functional.</p>
            </div>

            <!-- Description -->
            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1.5">
                    Description & Role Scope <span class="text-slate-400 font-normal">(Optional)</span>
                </label>
                <textarea id="desc_input" name="description" rows="3"
                          placeholder="Brief summary of duties, responsibilities, or eligibility..."
                          class="w-full px-3.5 py-2.5 text-xs rounded-xl bg-slate-50 border border-slate-200 focus:outline-hidden focus:ring-2 focus:ring-blue-500 text-slate-800 font-medium">{{ old('description') }}</textarea>
            </div>

            <!-- Active Status Toggle -->
            <div class="pt-2">
                <label class="inline-flex items-center gap-3 cursor-pointer">
                    <input type="hidden" name="is_active" value="0">
                    <input type="checkbox" name="is_active" value="1" {{ old('is_active', '1') == '1' ? 'checked' : '' }}
                           class="w-4 h-4 text-blue-600 bg-slate-100 border-slate-300 rounded-sm focus:ring-blue-500 focus:ring-2">
                    <span class="text-xs font-bold text-slate-800">Active Status</span>
                </label>
                <p class="text-[11px] text-slate-400 mt-0.5 ml-7">Active designations are selectable in candidate onboarding and employee joining forms.</p>
            </div>

            <!-- Action Buttons -->
            <div class="flex items-center justify-end gap-3 pt-4 border-t border-slate-100">
                <a href="{{ route('designations.index') }}" class="px-4 py-2.5 rounded-xl border border-slate-200 text-slate-600 hover:bg-slate-50 font-bold text-xs transition-colors">
                    Cancel
                </a>
                <button type="submit" class="px-5 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-bold text-xs shadow-sm shadow-blue-500/20 transition-all hover:scale-102 cursor-pointer">
                    Save Designation
                </button>
            </div>
        </form>
    </div>

</div>
@endsection

