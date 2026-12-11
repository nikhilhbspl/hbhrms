@extends('layouts.app')

@section('content')
<div class="max-w-6xl mx-auto space-y-6" x-data="{ activeTab: 'users' }">

    <!-- Header & Navigation -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div class="flex items-center gap-3">
            <a href="{{ route('departments.index') }}" class="p-2 rounded-xl bg-white border border-slate-200 text-slate-600 hover:bg-slate-50 transition-colors shadow-2xs">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
            </a>
            <div>
                <div class="flex items-center gap-2 flex-wrap">
                    <h1 class="text-xl sm:text-2xl font-extrabold text-slate-900 tracking-tight">{{ $department->name }}</h1>
                    @if ($department->code)
                        <span class="px-2 py-0.5 rounded-md bg-blue-50 text-blue-700 border border-blue-200 font-mono text-[11px] font-bold">
                            {{ $department->code }}
                        </span>
                    @endif
                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wider {{ $department->is_active ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-200 text-slate-700' }}">
                        {{ $department->is_active ? 'Active' : 'Inactive' }}
                    </span>
                </div>
                <p class="text-xs text-slate-500 mt-0.5">
                    Tenant: <span class="font-semibold text-slate-700">{{ $department->company->name ?? 'Default Company' }}</span> &bull; Created {{ $department->created_at->format('M d, Y') }}
                </p>
            </div>
        </div>

        <div class="flex items-center gap-2">
            @can('departments.edit')
                <form method="POST" action="{{ route('departments.status.toggle', $department) }}">
                    @csrf
                    @method('PATCH')
                    <button type="submit" class="px-3.5 py-2 rounded-xl bg-white border border-slate-200 text-slate-700 hover:bg-slate-50 text-xs font-bold transition-colors cursor-pointer shadow-2xs">
                        {{ $department->is_active ? 'Deactivate' : 'Activate' }}
                    </button>
                </form>

                <a href="{{ route('departments.edit', $department) }}" class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold shadow-sm shadow-blue-500/20 transition-all hover:scale-102">
                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                    <span>Edit Department</span>
                </a>
            @endcan
        </div>
    </div>

    <!-- Metric Stat Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <div class="bg-white p-5 rounded-3xl border border-slate-200/90 shadow-xs">
            <span class="text-xs font-bold text-slate-400 uppercase tracking-wider">System Users</span>
            <div class="text-2xl sm:text-3xl font-extrabold text-slate-900 mt-1">{{ $department->users->count() }}</div>
            <span class="text-[11px] text-slate-500 mt-0.5 block">Staff with administrative or system logins</span>
        </div>
        <div class="bg-white p-5 rounded-3xl border border-blue-200/80 shadow-xs">
            <span class="text-xs font-bold text-blue-600 uppercase tracking-wider">Employees</span>
            <div class="text-2xl sm:text-3xl font-extrabold text-blue-700 mt-1">{{ $department->employees->count() }}</div>
            <span class="text-[11px] text-slate-500 mt-0.5 block">Onboarded staff currently active in company</span>
        </div>
        <div class="bg-white p-5 rounded-3xl border border-emerald-200/80 shadow-xs">
            <span class="text-xs font-bold text-emerald-600 uppercase tracking-wider">Candidates in Pipeline</span>
            <div class="text-2xl sm:text-3xl font-extrabold text-emerald-700 mt-1">{{ $department->candidates->count() }}</div>
            <span class="text-[11px] text-slate-500 mt-0.5 block">Onboarding candidates tagged to department</span>
        </div>
    </div>

    <!-- Department Description Card -->
    <div class="bg-white rounded-3xl border border-slate-200/90 shadow-xs p-6 space-y-2">
        <h2 class="text-xs font-bold text-slate-400 uppercase tracking-wider">Department Scope & Overview</h2>
        <p class="text-xs text-slate-700 leading-relaxed">
            {{ $department->description ?: 'No operational description provided for this department.' }}
        </p>
    </div>

    <!-- Assigned Entities Section with Tab Switcher -->
    <div class="bg-white rounded-3xl border border-slate-200/90 shadow-xs overflow-hidden">
        <!-- Tabs Header -->
        <div class="flex items-center gap-2 border-b border-slate-200 px-6 pt-4 bg-slate-50/50">
            <button type="button" @click="activeTab = 'users'"
                    :class="activeTab === 'users' ? 'border-blue-600 text-blue-600 font-bold' : 'border-transparent text-slate-500 hover:text-slate-800 font-medium'"
                    class="pb-3 border-b-2 text-xs transition-colors flex items-center gap-2 cursor-pointer">
                <span>System Users</span>
                <span class="px-2 py-0.5 rounded-full text-[10px] bg-slate-100 text-slate-700 font-bold">{{ $department->users->count() }}</span>
            </button>
            <button type="button" @click="activeTab = 'employees'"
                    :class="activeTab === 'employees' ? 'border-blue-600 text-blue-600 font-bold' : 'border-transparent text-slate-500 hover:text-slate-800 font-medium'"
                    class="pb-3 border-b-2 text-xs transition-colors flex items-center gap-2 cursor-pointer">
                <span>Employees</span>
                <span class="px-2 py-0.5 rounded-full text-[10px] bg-slate-100 text-slate-700 font-bold">{{ $department->employees->count() }}</span>
            </button>
            <button type="button" @click="activeTab = 'candidates'"
                    :class="activeTab === 'candidates' ? 'border-blue-600 text-blue-600 font-bold' : 'border-transparent text-slate-500 hover:text-slate-800 font-medium'"
                    class="pb-3 border-b-2 text-xs transition-colors flex items-center gap-2 cursor-pointer">
                <span>Candidates</span>
                <span class="px-2 py-0.5 rounded-full text-[10px] bg-slate-100 text-slate-700 font-bold">{{ $department->candidates->count() }}</span>
            </button>
        </div>

        <!-- Tab 1: System Users -->
        <div x-show="activeTab === 'users'" class="p-6">
            @if ($department->users->isEmpty())
                <div class="text-center py-8 text-slate-400 text-xs">
                    No system users are currently assigned to this department.
                </div>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs">
                        <thead class="bg-slate-50 text-slate-500 uppercase tracking-wider text-[10px] font-bold border-b border-slate-100">
                            <tr>
                                <th class="py-3 px-4">User</th>
                                <th class="py-3 px-3">Role</th>
                                <th class="py-3 px-3">Phone</th>
                                <th class="py-3 px-3">Status</th>
                                <th class="py-3 px-3 text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach ($department->users as $user)
                                <tr class="hover:bg-slate-50/70">
                                    <td class="py-3 px-4">
                                        <div class="font-bold text-slate-900">{{ $user->name }}</div>
                                        <div class="text-[11px] text-slate-500">{{ $user->email }}</div>
                                    </td>
                                    <td class="py-3 px-3">
                                        <span class="px-2 py-0.5 rounded-md bg-blue-50 text-blue-700 font-semibold text-[11px]">
                                            {{ $user->displayRoleName() }}
                                        </span>
                                    </td>
                                    <td class="py-3 px-3 text-slate-600">{{ $user->phone ?: '-' }}</td>
                                    <td class="py-3 px-3">
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wider {{ $user->is_active ? 'bg-emerald-100 text-emerald-800' : 'bg-rose-100 text-rose-800' }}">
                                            {{ $user->is_active ? 'Active' : 'Inactive' }}
                                        </span>
                                    </td>
                                    <td class="py-3 px-3 text-right">
                                        <a href="{{ route('users.show', $user) }}" class="text-blue-600 hover:text-blue-800 font-bold hover:underline">
                                            View
                                        </a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>

        <!-- Tab 2: Employees -->
        <div x-show="activeTab === 'employees'" class="p-6">
            @if ($department->employees->isEmpty())
                <div class="text-center py-8 text-slate-400 text-xs">
                    No active employees are currently assigned to this department.
                </div>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs">
                        <thead class="bg-slate-50 text-slate-500 uppercase tracking-wider text-[10px] font-bold border-b border-slate-100">
                            <tr>
                                <th class="py-3 px-4">Employee</th>
                                <th class="py-3 px-3">Employee Code</th>
                                <th class="py-3 px-3">Designation</th>
                                <th class="py-3 px-3">Joining Date</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach ($department->employees as $emp)
                                <tr class="hover:bg-slate-50/70">
                                    <td class="py-3 px-4">
                                        <div class="font-bold text-slate-900">{{ $emp->name }}</div>
                                        <div class="text-[11px] text-slate-500">{{ $emp->email }}</div>
                                    </td>
                                    <td class="py-3 px-3 font-mono text-slate-700 font-semibold">
                                        {{ $emp->employee_code ?: '-' }}
                                    </td>
                                    <td class="py-3 px-3 text-slate-700">{{ $emp->designation ?: '-' }}</td>
                                    <td class="py-3 px-3 text-slate-600">
                                        {{ $emp->actual_joining_date ? $emp->actual_joining_date->format('M d, Y') : '-' }}
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>

        <!-- Tab 3: Candidates -->
        <div x-show="activeTab === 'candidates'" class="p-6">
            @if ($department->candidates->isEmpty())
                <div class="text-center py-8 text-slate-400 text-xs">
                    No onboarding candidates are currently assigned to this department.
                </div>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs">
                        <thead class="bg-slate-50 text-slate-500 uppercase tracking-wider text-[10px] font-bold border-b border-slate-100">
                            <tr>
                                <th class="py-3 px-4">Candidate</th>
                                <th class="py-3 px-3">Designation</th>
                                <th class="py-3 px-3">Stage / Status</th>
                                <th class="py-3 px-3">Created Date</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach ($department->candidates as $cand)
                                <tr class="hover:bg-slate-50/70">
                                    <td class="py-3 px-4">
                                        <div class="font-bold text-slate-900">{{ $cand->name }}</div>
                                        <div class="text-[11px] text-slate-500">{{ $cand->email }}</div>
                                    </td>
                                    <td class="py-3 px-3 text-slate-700">{{ $cand->designation ?: '-' }}</td>
                                    <td class="py-3 px-3">
                                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wider bg-slate-100 text-slate-700">
                                            {{ $cand->onboarding_status ?? 'Pending' }}
                                        </span>
                                    </td>
                                    <td class="py-3 px-3 text-slate-600">
                                        {{ $cand->created_at ? $cand->created_at->format('M d, Y') : '-' }}
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>

    <!-- Danger Zone / Department Deletion -->
    @can('departments.delete')
        @php
            $totalAssigned = $department->users->count() + $department->employees->count() + $department->candidates->count();
        @endphp
        <div class="bg-white rounded-3xl border border-rose-200/80 shadow-xs p-6 space-y-3">
            <h2 class="text-xs font-bold text-rose-600 uppercase tracking-wider">Danger Zone</h2>
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                <div>
                    <h3 class="font-bold text-slate-900 text-xs">Delete Department</h3>
                    @if ($totalAssigned > 0)
                        <p class="text-[11px] text-slate-500 mt-0.5">
                            This department cannot be deleted because it is currently assigned to {{ $totalAssigned }} member(s). You may deactivate it instead to prevent new assignments.
                        </p>
                    @else
                        <p class="text-[11px] text-slate-500 mt-0.5">
                            This department is unassigned and can be safely removed.
                        </p>
                    @endif
                </div>

                @if ($totalAssigned === 0)
                    <form method="POST" action="{{ route('departments.destroy', $department) }}"
                          onsubmit="return confirm('Are you sure you want to permanently delete department \'{{ $department->name }}\'?');">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="px-4 py-2 rounded-xl bg-rose-50 text-rose-700 hover:bg-rose-100 border border-rose-200 text-xs font-bold transition-colors cursor-pointer whitespace-nowrap">
                            Delete Department
                        </button>
                    </form>
                @else
                    <button type="button" disabled class="px-4 py-2 rounded-xl bg-slate-100 text-slate-400 border border-slate-200 text-xs font-bold cursor-not-allowed whitespace-nowrap">
                        Delete Disabled (Assigned)
                    </button>
                @endif
            </div>
        </div>
    @endcan
</div>
@endsection
