@extends('layouts.app')

@section('content')
<div class="mx-auto max-w-7xl space-y-6">
    <section class="flex flex-col gap-4 rounded-3xl border border-slate-200 bg-gradient-to-r from-blue-50 to-white p-6 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <p class="text-xs font-bold uppercase tracking-wider text-blue-700">{{ $tenant->name }}</p>
            <h1 class="mt-1 text-2xl font-extrabold text-slate-900">Company Management</h1>
            <p class="mt-1 text-sm text-slate-600">All active companies are visible together by default. You can also filter or switch to focus on a single company.</p>
        </div>
        <div class="flex flex-wrap items-center gap-2.5">
            @if ($activeCompanyId !== null && $companies->where('is_active', true)->count() > 1)
                <form method="POST" action="{{ route('tenant.companies.switch_all') }}">
                    @csrf
                    <button type="submit" class="inline-flex items-center justify-center rounded-xl border border-blue-200 bg-white px-4 py-2.5 text-sm font-bold text-blue-700 shadow-xs hover:bg-blue-50 cursor-pointer">
                        Show All Companies
                    </button>
                </form>
            @endif
            <a href="{{ route('tenant.companies.create') }}" class="inline-flex items-center justify-center rounded-xl bg-blue-600 px-4 py-2.5 text-sm font-bold text-white shadow-sm hover:bg-blue-700">Add company</a>
        </div>
    </section>

    <section class="overflow-hidden rounded-3xl border border-slate-200 bg-white shadow-sm">
        <div class="overflow-x-auto">
            <table class="w-full min-w-[760px] text-left text-sm">
                <thead class="bg-slate-50 text-xs font-bold uppercase tracking-wide text-slate-500">
                    <tr>
                        <th class="px-5 py-4">Company</th>
                        <th class="px-5 py-4">Contact</th>
                        <th class="px-5 py-4">Users / Employees</th>
                        <th class="px-5 py-4">Status</th>
                        <th class="px-5 py-4 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($companies as $company)
                        <tr>
                            <td class="px-5 py-4">
                                <div class="font-bold text-slate-900">{{ $company->name }}</div>
                                <div class="mt-1 text-xs text-slate-500">{{ $company->is_default ? 'Default company' : $company->slug }}</div>
                            </td>
                            <td class="px-5 py-4 text-slate-600">
                                <div>{{ $company->official_email }}</div>
                                <div class="mt-1 text-xs text-slate-400">{{ $company->phone ?: 'No phone provided' }}</div>
                            </td>
                            <td class="px-5 py-4 text-slate-600">{{ $company->users_count }} / {{ $company->employees_count }}</td>
                            <td class="px-5 py-4">
                                <span class="rounded-full px-2.5 py-1 text-xs font-bold {{ $company->is_active ? 'bg-emerald-50 text-emerald-700' : 'bg-rose-50 text-rose-700' }}">{{ $company->is_active ? 'Active' : 'Inactive' }}</span>
                            </td>
                            <td class="px-5 py-4">
                                <div class="flex items-center justify-end gap-2">
                                    @if ($company->is_active)
                                        <form method="POST" action="{{ route('tenant.companies.switch', $company) }}">
                                            @csrf
                                            <button type="submit" class="rounded-lg border border-blue-200 px-3 py-2 text-xs font-bold text-blue-700 hover:bg-blue-50">{{ (int) $activeCompanyId === (int) $company->id ? 'Focused' : 'Switch' }}</button>
                                        </form>
                                    @endif
                                    <a href="{{ route('tenant.companies.edit', $company) }}" class="rounded-lg border border-slate-200 px-3 py-2 text-xs font-bold text-slate-700 hover:bg-slate-50">Edit</a>
                                    @unless ($company->is_default)
                                        <form method="POST" action="{{ route('tenant.companies.status.toggle', $company) }}">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit" class="rounded-lg border px-3 py-2 text-xs font-bold {{ $company->is_active ? 'border-rose-200 text-rose-700 hover:bg-rose-50' : 'border-emerald-200 text-emerald-700 hover:bg-emerald-50' }}">{{ $company->is_active ? 'Deactivate' : 'Activate' }}</button>
                                        </form>
                                    @endunless
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-5 py-12 text-center text-sm text-slate-500">No companies are configured for this tenant.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
</div>
@endsection
