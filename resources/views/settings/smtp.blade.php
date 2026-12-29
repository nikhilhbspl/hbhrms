@extends($isSuperAdminView ? 'layouts.app' : 'layouts.app')

@section('title', 'SMTP Email Configuration — ' . $tenant->name)

@section('content')
<div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 py-6 space-y-6">
    {{-- Header --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            @if ($isSuperAdminView)
                <a href="{{ route('superadmin.index', ['tab' => 'companies']) }}" class="inline-flex items-center gap-1.5 text-xs font-semibold text-purple-600 hover:text-purple-800 mb-1">
                    &larr; Back to Super Admin Console
                </a>
            @endif
            <div class="flex flex-wrap items-center gap-2.5">
                <h1 class="text-2xl font-bold text-slate-900">SMTP Email Configuration</h1>
                <span class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-indigo-50 text-indigo-700 border border-indigo-200">
                    {{ $tenant->name }}
                </span>
                @if ($setting && $setting->is_active)
                    <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200">
                        Active
                    </span>
                @elseif ($setting)
                    <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold bg-amber-50 text-amber-700 border border-amber-200">
                        Disabled
                    </span>
                @else
                    <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold bg-slate-100 text-slate-600 border border-slate-200">
                        Not Configured
                    </span>
                @endif
            </div>
            <p class="text-sm text-slate-500 mt-1">
                Configure tenant-isolated outgoing SMTP credentials and sender identity. All onboarding, recruitment, password reset, and alert emails for <strong>{{ $tenant->name }}</strong> use these settings.
            </p>
        </div>
    </div>

    {{-- Validation Errors --}}
    @if ($errors->any())
        <div class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
            <p class="font-semibold mb-1">Please fix the following validation errors:</p>
            <ul class="list-disc list-inside space-y-0.5">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        {{-- Left Column: SMTP Credentials Form --}}
        <div class="lg:col-span-2 bg-white rounded-2xl border border-slate-200 p-6 shadow-2xs space-y-5">
            <div class="flex items-center justify-between border-b border-slate-100 pb-4">
                <div>
                    <h2 class="text-base font-bold text-slate-900">Mail Server &amp; Sender Settings</h2>
                    <p class="text-xs text-slate-500">SMTP passwords are encrypted at rest and never displayed in plaintext.</p>
                </div>
                @if ($setting?->hasPassword())
                    <span class="px-2.5 py-1 rounded-lg bg-emerald-50 text-emerald-700 border border-emerald-200 text-[11px] font-semibold">
                        Encrypted Password Stored
                    </span>
                @endif
            </div>

            <form method="POST" action="{{ $updateRoute }}" class="space-y-4">
                @csrf
                @method('PUT')

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div class="sm:col-span-2">
                        <label for="mail_host" class="block text-xs font-semibold text-slate-700 mb-1">SMTP Host <span class="text-rose-500">*</span></label>
                        <input id="mail_host" type="text" name="mail_host"
                               value="{{ old('mail_host', $setting?->mail_host) }}"
                               placeholder="e.g. smtp.gmail.com or mail.hbtspl.com"
                               @disabled(! $canManage) required
                               class="w-full rounded-xl border-slate-300 text-sm focus:border-blue-500 focus:ring-blue-500">
                    </div>
                    <div>
                        <label for="mail_port" class="block text-xs font-semibold text-slate-700 mb-1">SMTP Port <span class="text-rose-500">*</span></label>
                        <input id="mail_port" type="number" name="mail_port" min="1" max="65535"
                               value="{{ old('mail_port', $setting?->mail_port ?? 587) }}"
                               @disabled(! $canManage) required
                               class="w-full rounded-xl border-slate-300 text-sm focus:border-blue-500 focus:ring-blue-500">
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="mail_username" class="block text-xs font-semibold text-slate-700 mb-1">SMTP Username <span class="text-rose-500">*</span></label>
                        <input id="mail_username" type="text" name="mail_username" autocomplete="off"
                               value="{{ old('mail_username', $setting?->mail_username) }}"
                               placeholder="e.g. hr@hbtspl.com"
                               @disabled(! $canManage) required
                               class="w-full rounded-xl border-slate-300 text-sm focus:border-blue-500 focus:ring-blue-500">
                    </div>
                    <div>
                        <label for="mail_password" class="block text-xs font-semibold text-slate-700 mb-1">
                            SMTP Password / App Password
                            @if (! $setting?->hasPassword())
                                <span class="text-rose-500">*</span>
                            @endif
                        </label>
                        <input id="mail_password" type="password" name="mail_password" autocomplete="new-password"
                               placeholder="{{ $setting?->hasPassword() ? '•••••••••••• (leave blank to keep existing)' : 'Enter SMTP / App password' }}"
                               @disabled(! $canManage) @required(! $setting?->hasPassword())
                               class="w-full rounded-xl border-slate-300 text-sm focus:border-blue-500 focus:ring-blue-500">
                        <p class="text-[11px] text-slate-500 mt-1">
                            For Google Workspace / Gmail (`smtp.gmail.com`), use a 16-character App Password (with 2-Step Verification enabled), not your regular email password.
                        </p>
                    </div>
                </div>

                <div>
                    <label for="encryption" class="block text-xs font-semibold text-slate-700 mb-1">Encryption <span class="text-rose-500">*</span></label>
                    <select id="encryption" name="encryption" @disabled(! $canManage) required
                            class="w-full rounded-xl border-slate-300 text-sm focus:border-blue-500 focus:ring-blue-500">
                        @foreach ($encryptionOptions as $value => $label)
                            <option value="{{ $value }}" @selected(old('encryption', $setting?->encryption ?? 'tls') === $value)>
                                {{ $label }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="from_address" class="block text-xs font-semibold text-slate-700 mb-1">Sender Email Address (From Email) <span class="text-rose-500">*</span></label>
                        <input id="from_address" type="email" name="from_address"
                               value="{{ old('from_address', $setting?->from_address) }}"
                               placeholder="e.g. hr@hbtspl.com"
                               @disabled(! $canManage) required
                               class="w-full rounded-xl border-slate-300 text-sm focus:border-blue-500 focus:ring-blue-500">
                    </div>
                    <div>
                        <label for="from_name" class="block text-xs font-semibold text-slate-700 mb-1">Sender Name (From Name) <span class="text-rose-500">*</span></label>
                        <input id="from_name" type="text" name="from_name"
                               value="{{ old('from_name', $setting?->from_name ?? $tenant->name) }}"
                               placeholder="e.g. Highbrow Technologies HR"
                               @disabled(! $canManage) required
                               class="w-full rounded-xl border-slate-300 text-sm focus:border-blue-500 focus:ring-blue-500">
                    </div>
                </div>

                <div class="flex items-center gap-2.5 pt-1">
                    <input type="hidden" name="is_active" value="0">
                    <input id="is_active" type="checkbox" name="is_active" value="1"
                           @checked(old('is_active', $setting ? $setting->is_active : true))
                           @disabled(! $canManage)
                           class="rounded border-slate-300 text-blue-600 focus:ring-blue-500">
                    <label for="is_active" class="text-xs font-semibold text-slate-700">
                        Enable tenant SMTP email delivery
                    </label>
                </div>

                @if ($canManage)
                    <div class="pt-4 border-t border-slate-100 flex justify-end">
                        <button type="submit"
                                class="px-5 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold shadow-xs transition-colors cursor-pointer">
                            Save SMTP Configuration
                        </button>
                    </div>
                @endif
            </form>
        </div>

        {{-- Right Column: Test SMTP Connection & Recent Delivery Logs --}}
        <div class="space-y-6">
            {{-- Send Test Email --}}
            <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-2xs space-y-4">
                <div>
                    <h3 class="text-sm font-bold text-slate-900">Test SMTP Connection</h3>
                    <p class="text-xs text-slate-500 mt-0.5">Verify live connectivity using your saved tenant SMTP configuration.</p>
                </div>

                @if ($setting?->last_tested_at)
                    <div class="p-3 rounded-xl border text-xs {{ $setting->last_test_status === 'passed' ? 'bg-emerald-50 border-emerald-200 text-emerald-800' : 'bg-rose-50 border-rose-200 text-rose-800' }}">
                        <p class="font-bold">
                            Last Test: {{ ucfirst($setting->last_test_status ?? 'Unknown') }}
                        </p>
                        <p class="mt-0.5">{{ $setting->last_test_message }}</p>
                        <p class="text-[11px] opacity-75 mt-1">{{ $setting->last_tested_at->format('d M Y, h:i A') }}</p>
                    </div>
                @endif

                @if ($canManage)
                    <form method="POST" action="{{ $testRoute }}" class="space-y-3">
                        @csrf
                        <div>
                            <label for="test_email" class="block text-xs font-semibold text-slate-700 mb-1">Recipient Test Email <span class="text-rose-500">*</span></label>
                            <input id="test_email" type="email" name="test_email"
                                   value="{{ old('test_email', auth()->user()?->email) }}"
                                   placeholder="recipient@company.com" required
                                   class="w-full rounded-xl border-slate-300 text-sm focus:border-blue-500 focus:ring-blue-500">
                        </div>
                        <button type="submit"
                                class="w-full px-4 py-2.5 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-xs font-bold transition-colors cursor-pointer">
                            Send Test Email
                        </button>
                    </form>
                @endif
            </div>

            {{-- Recent Tenant Email Audit Logs --}}
            <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-2xs space-y-3">
                <h3 class="text-sm font-bold text-slate-900">Recent Tenant Email Logs</h3>
                @if ($emailLogs->isEmpty())
                    <p class="text-xs text-slate-500">No outgoing emails logged for this tenant yet.</p>
                @else
                    <ul class="divide-y divide-slate-100 text-xs">
                        @foreach ($emailLogs as $log)
                            <li class="py-2.5 space-y-0.5">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="font-semibold text-slate-800 truncate">{{ $log->recipient_email }}</span>
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold {{ $log->status === 'sent' ? 'bg-emerald-50 text-emerald-700' : 'bg-rose-50 text-rose-700' }}">
                                        {{ ucfirst($log->status) }}
                                    </span>
                                </div>
                                <p class="text-slate-600 truncate">{{ $log->subject }}</p>
                                @if ($log->error_message)
                                    <p class="text-[11px] text-rose-600 break-words">{{ $log->error_message }}</p>
                                @endif
                                <p class="text-[10px] text-slate-400">
                                    {{ $log->mail_type }} &bull; {{ $log->created_at?->format('d M Y, h:i A') }}
                                </p>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection
