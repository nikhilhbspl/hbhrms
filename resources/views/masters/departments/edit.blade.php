@extends('layouts.app')

@section('content')
<div class="max-w-4xl mx-auto space-y-6">

    <!-- Header & Back Button -->
    <div class="flex items-center justify-between">
        <div class="flex items-center gap-3">
            <a href="{{ route('departments.index') }}" class="p-2 rounded-xl bg-white border border-slate-200 text-slate-600 hover:bg-slate-50 transition-colors shadow-2xs">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
            </a>
            <div>
                <h1 class="text-xl sm:text-2xl font-extrabold text-slate-900 tracking-tight">Edit Department</h1>
                <p class="text-xs text-slate-500 mt-0.5">Update organizational unit specifications and active status.</p>
            </div>
        </div>

        <div class="flex items-center gap-2">
            <a href="{{ route('departments.show', $department) }}" class="px-3.5 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold transition-colors">
                View Details & Members
            </a>
        </div>
    </div>

    <!-- Tenant Context Banner -->
    <div class="flex items-center justify-between p-4 rounded-2xl bg-blue-50/70 border border-blue-100">
        <div class="flex items-center gap-3">
            <div class="w-9 h-9 rounded-xl bg-blue-600 text-white flex items-center justify-center font-bold text-xs">
                🏢
            </div>
            <div>
                <div class="text-xs font-bold text-blue-900">
                    Tenant Company: {{ $department->company->name ?? 'Default Company' }}
                </div>
                <div class="text-[11px] text-blue-700">
                    Department ID #{{ $department->id }} &bull; Created {{ $department->created_at->format('M d, Y') }}
                </div>
            </div>
        </div>
        <span class="inline-flex items-center px-2.5 py-1 rounded-full text-[10px] font-bold uppercase tracking-wider {{ $department->is_active ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-200 text-slate-700' }}">
            {{ $department->is_active ? 'Active' : 'Inactive' }}
        </span>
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
        <form method="POST" action="{{ route('departments.update', $department) }}" class="space-y-6">
            @csrf
            @method('PUT')

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <!-- Department Name -->
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1.5">
                        Department Name <span class="text-rose-500">*</span>
                    </label>
                    <input type="text" name="name" value="{{ old('name', $department->name) }}" required placeholder="e.g. Human Resources"
                           class="w-full px-3.5 py-2.5 text-xs rounded-xl bg-slate-50 border border-slate-200 focus:outline-hidden focus:ring-2 focus:ring-blue-500 text-slate-800 font-medium">
                </div>

                <!-- Department Code -->
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1.5">
                        Department Code
                    </label>
                    <input type="text" name="code" value="{{ old('code', $department->code) }}" placeholder="e.g. HR, OPS, FIN" maxlength="20"
                           class="w-full px-3.5 py-2.5 text-xs rounded-xl bg-slate-50 border border-slate-200 focus:outline-hidden focus:ring-2 focus:ring-blue-500 text-slate-800 font-medium uppercase">
                    <span class="text-[10px] text-slate-400 mt-1 block">Short identifier used on employee badges and documents.</span>
                </div>
            </div>

            <!-- Description -->
            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1.5">
                    Description / Scope of Responsibilities
                </label>
                <textarea name="description" rows="3" placeholder="Brief outline of this department's function in the organization..."
                          class="w-full px-3.5 py-2.5 text-xs rounded-xl bg-slate-50 border border-slate-200 focus:outline-hidden focus:ring-2 focus:ring-blue-500 text-slate-800 font-medium">{{ old('description', $department->description) }}</textarea>
            </div>

            <!-- Department Recruitment Representative -->
            @if (isset($users))
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1.5">
                        Recruitment / Interview Representative <span class="text-slate-400 font-normal">(Optional)</span>
                    </label>
                    <select name="recruitment_representative_id"
                            class="w-full px-3.5 py-2.5 text-xs rounded-xl bg-slate-50 border border-slate-200 focus:outline-hidden focus:ring-2 focus:ring-blue-500 text-slate-800 font-medium">
                        <option value="">-- No Default Representative --</option>
                        @foreach ($users as $u)
                            <option value="{{ $u->id }}" {{ (string) old('recruitment_representative_id', $department->recruitment_representative_id) === (string) $u->id ? 'selected' : '' }}>
                                {{ $u->name }} ({{ $u->email }})
                            </option>
                        @endforeach
                    </select>
                    <span class="text-[10px] text-slate-400 mt-1 block">Receives automatic email alerts when HR uploads resumes for this department.</span>
                </div>
            @endif

            <!-- Status Checkbox -->
            <div class="pt-2">
                <label class="flex items-center gap-2.5 cursor-pointer">
                    <input type="checkbox" name="is_active" value="1" {{ old('is_active', $department->is_active ? '1' : '0') == '1' ? 'checked' : '' }}
                           class="w-4 h-4 rounded text-blue-600 focus:ring-blue-500 border-slate-300">
                    <span class="text-xs font-semibold text-slate-700">Active Department</span>
                </label>
                <span class="text-[11px] text-slate-400 block mt-1 ml-6.5">Active departments are selectable during candidate onboarding and employee assignment.</span>
            </div>

            <!-- Submit & Cancel Buttons -->
            <div class="pt-6 border-t border-slate-100 flex items-center justify-end gap-3">
                <a href="{{ route('departments.index') }}" class="px-5 py-2.5 rounded-xl border border-slate-200 text-slate-600 hover:bg-slate-50 text-xs font-bold transition-colors">
                    Cancel
                </a>
                <button type="submit" class="px-6 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold shadow-sm shadow-blue-500/20 transition-all hover:scale-102 cursor-pointer">
                    Save Changes
                </button>
            </div>
        </form>
    </div>
</div>
@endsection

