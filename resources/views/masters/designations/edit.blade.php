@extends('layouts.app')

@section('content')
<div class="max-w-4xl mx-auto space-y-6">

    <!-- Header & Back Button -->
    <div class="flex items-center justify-between">
        <div class="flex items-center gap-3">
            <a href="{{ route('designations.index') }}" class="p-2 rounded-xl bg-white border border-slate-200 text-slate-600 hover:bg-slate-50 transition-colors shadow-2xs">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
            </a>
            <div>
                <h1 class="text-xl sm:text-2xl font-extrabold text-slate-900 tracking-tight">Edit Designation</h1>
                <p class="text-xs text-slate-500 mt-0.5">Update job title, code, departmental linkage, and operational status for <strong class="text-slate-700">{{ $designation->title }}</strong>.</p>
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
        <form method="POST" action="{{ route('designations.update', $designation) }}" class="space-y-6">
            @csrf
            @method('PUT')

            <!-- Company Indicator (Readonly) -->
            <div class="p-4 rounded-2xl bg-slate-50/80 border border-slate-200/80 flex items-center justify-between">
                <div>
                    <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 block">Target Company</span>
                    <span class="text-xs font-bold text-slate-800">{{ $designation->company->name ?? 'Company' }}</span>
                </div>
                <div class="text-right">
                    <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 block">Designation ID</span>
                    <span class="font-mono text-xs font-bold text-blue-600">#{{ $designation->id }}</span>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <!-- Designation Title -->
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1.5">
                        Designation Title <span class="text-rose-500">*</span>
                    </label>
                    <input type="text" name="title" value="{{ old('title', $designation->title) }}" required
                           class="w-full px-3.5 py-2.5 text-xs rounded-xl bg-slate-50 border border-slate-200 focus:outline-hidden focus:ring-2 focus:ring-blue-500 text-slate-800 font-medium">
                </div>

                <!-- Code -->
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1.5">
                        Position Code <span class="text-slate-400 font-normal">(Optional)</span>
                    </label>
                    <input type="text" name="code" value="{{ old('code', $designation->code) }}"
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
                        <option value="{{ $dept->id }}" {{ (string)old('department_id', $designation->department_id) === (string)$dept->id ? 'selected' : '' }}>
                            {{ $dept->name }} {{ $dept->code ? "({$dept->code})" : '' }} {{ ! $dept->is_active ? '[Inactive]' : '' }}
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
                <textarea name="description" rows="3"
                          class="w-full px-3.5 py-2.5 text-xs rounded-xl bg-slate-50 border border-slate-200 focus:outline-hidden focus:ring-2 focus:ring-blue-500 text-slate-800 font-medium">{{ old('description', $designation->description) }}</textarea>
            </div>

            <!-- Active Status Toggle -->
            <div class="pt-2">
                <label class="inline-flex items-center gap-3 cursor-pointer">
                    <input type="hidden" name="is_active" value="0">
                    <input type="checkbox" name="is_active" value="1" {{ old('is_active', $designation->is_active ? '1' : '0') == '1' ? 'checked' : '' }}
                           class="w-4 h-4 text-blue-600 bg-slate-100 border-slate-300 rounded-sm focus:ring-blue-500 focus:ring-2">
                    <span class="text-xs font-bold text-slate-800">Active Status</span>
                </label>
                <p class="text-[11px] text-slate-400 mt-0.5 ml-7">If inactive, this designation will not appear in new candidate or employee dropdowns, but existing assignments remain intact.</p>
            </div>

            <!-- Action Buttons -->
            <div class="flex items-center justify-end gap-3 pt-4 border-t border-slate-100">
                <a href="{{ route('designations.index') }}" class="px-4 py-2.5 rounded-xl border border-slate-200 text-slate-600 hover:bg-slate-50 font-bold text-xs transition-colors">
                    Cancel
                </a>
                <button type="submit" class="px-5 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-bold text-xs shadow-sm shadow-blue-500/20 transition-all hover:scale-102 cursor-pointer">
                    Update Designation
                </button>
            </div>
        </form>
    </div>

</div>
@endsection

