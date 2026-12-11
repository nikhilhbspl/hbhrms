@extends('layouts.app')

@section('content')
<div class="max-w-xl mx-auto py-16 text-center space-y-4">
    <div class="w-16 h-16 rounded-2xl bg-amber-100 text-amber-600 flex items-center justify-center mx-auto text-2xl font-bold">
        👤
    </div>
    <h1 class="text-xl font-black text-slate-900">{{ $pageTitle ?? 'Daily Status Report (DSR)' }} — No Employee Profile Linked</h1>
    <p class="text-xs text-slate-500 max-w-md mx-auto leading-relaxed">
        Your user account is not linked to an active employee record. Submitting or viewing personal DSR entries requires an associated employee profile.
    </p>

    <div class="pt-4 flex items-center justify-center flex-wrap gap-3">
        @can('dsr.admin.view')
            <a href="{{ route('dsr.admin') }}" class="px-4 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-bold text-xs shadow-xs transition-colors">
                Open Central DSR Monitor
            </a>
        @endcan

        @if (!empty($isManager))
            <a href="{{ route('dsr.team') }}" class="px-4 py-2 rounded-xl bg-purple-600 hover:bg-purple-700 text-white font-bold text-xs shadow-xs transition-colors">
                Open Team DSRs
            </a>
        @endif

        <a href="{{ route('dashboard') }}" class="px-4 py-2 rounded-xl bg-slate-900 hover:bg-slate-800 text-white font-bold text-xs shadow-xs transition-colors">
            Return to Dashboard
        </a>
    </div>
</div>
@endsection
