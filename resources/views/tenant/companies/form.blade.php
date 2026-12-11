@extends('layouts.app')

@section('content')
<div class="mx-auto max-w-3xl space-y-6">
    <section class="rounded-3xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8">
        <p class="text-xs font-bold uppercase tracking-wider text-blue-700">{{ $tenant->name }}</p>
        <h1 class="mt-1 text-2xl font-extrabold text-slate-900">{{ $company->exists ? 'Edit company' : 'Create company' }}</h1>
        <p class="mt-2 text-sm text-slate-600">Only company profile details are editable here. Company records are retained when deactivated.</p>

        <form method="POST" action="{{ $company->exists ? route('tenant.companies.update', $company) : route('tenant.companies.store') }}" class="mt-7 space-y-5">
            @csrf
            @if ($company->exists)
                @method('PUT')
            @endif

            <div class="grid gap-5 sm:grid-cols-2">
                <div class="sm:col-span-2">
                    <label for="name" class="mb-1.5 block text-sm font-semibold text-slate-700">Company name</label>
                    <input id="name" name="name" required maxlength="255" value="{{ old('name', $company->name) }}" class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-100">
                    @error('name')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="official_email" class="mb-1.5 block text-sm font-semibold text-slate-700">Official email</label>
                    <input id="official_email" type="email" name="official_email" required maxlength="255" value="{{ old('official_email', $company->official_email) }}" class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-100">
                    @error('official_email')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="phone" class="mb-1.5 block text-sm font-semibold text-slate-700">Phone</label>
                    <input id="phone" name="phone" maxlength="50" value="{{ old('phone', $company->phone) }}" class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-100">
                </div>
                <div>
                    <label for="website" class="mb-1.5 block text-sm font-semibold text-slate-700">Website</label>
                    <input id="website" type="url" name="website" maxlength="255" value="{{ old('website', $company->website) }}" class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-100">
                </div>
                <div>
                    <label for="tax_identifier" class="mb-1.5 block text-sm font-semibold text-slate-700">Tax identifier</label>
                    <input id="tax_identifier" name="tax_identifier" maxlength="100" value="{{ old('tax_identifier', $company->tax_identifier) }}" class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-100">
                </div>
                <div class="sm:col-span-2">
                    <label for="address" class="mb-1.5 block text-sm font-semibold text-slate-700">Address</label>
                    <textarea id="address" name="address" rows="3" maxlength="2000" class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-100">{{ old('address', $company->address) }}</textarea>
                </div>
                <div>
                    <label for="city" class="mb-1.5 block text-sm font-semibold text-slate-700">City</label>
                    <input id="city" name="city" maxlength="100" value="{{ old('city', $company->city) }}" class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-100">
                </div>
                <div>
                    <label for="state" class="mb-1.5 block text-sm font-semibold text-slate-700">State</label>
                    <input id="state" name="state" maxlength="100" value="{{ old('state', $company->state) }}" class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-100">
                </div>
                <div>
                    <label for="country" class="mb-1.5 block text-sm font-semibold text-slate-700">Country</label>
                    <input id="country" name="country" required maxlength="100" value="{{ old('country', $company->country ?: 'India') }}" class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-100">
                </div>
            </div>

            <div class="flex items-center justify-end gap-3 border-t border-slate-100 pt-5">
                <a href="{{ route('tenant.companies.index') }}" class="rounded-xl px-4 py-2.5 text-sm font-semibold text-slate-600 hover:bg-slate-50">Cancel</a>
                <button type="submit" class="rounded-xl bg-blue-600 px-5 py-2.5 text-sm font-bold text-white hover:bg-blue-700">{{ $company->exists ? 'Save changes' : 'Create company' }}</button>
            </div>
        </form>
    </section>
</div>
@endsection
