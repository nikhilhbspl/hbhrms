<!DOCTYPE html>
<html lang="en" class="h-full bg-slate-50">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $candidate->first_name }}'s Onboarding — HighbrowHR</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.14.8/dist/cdn.min.js"></script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        body { font-family: 'Plus Jakarta Sans', system-ui, sans-serif; }
    </style>
</head>
<body class="h-full text-slate-800 antialiased flex flex-col min-h-screen bg-slate-50">

    <!-- Top Candidate Portal Navigation -->
    <header class="bg-white border-b border-slate-200 sticky top-0 z-40 shadow-xs">
        <div class="max-w-4xl mx-auto px-4 sm:px-6 py-4 flex items-center justify-between">
            <div class="flex items-center gap-3">
                <img src="{{ asset('images/logo.png') }}" alt="Highbrow Technosoft" class="h-9 w-auto object-contain flex-shrink-0">
                <div>
                    <h1 class="text-sm font-bold text-slate-900 leading-none">HighbrowHR Candidate Portal</h1>
                    <span class="text-[11px] text-slate-400">Secure Token Authentication • Passwordless</span>
                </div>
            </div>
            <a href="{{ route('dashboard') }}" class="text-xs font-semibold text-blue-600 hover:underline">
                &larr; Back to HR Admin
            </a>
        </div>
    </header>

    <main class="flex-1 py-8 px-4 max-w-4xl mx-auto w-full space-y-6">

        <!-- Welcome Banner -->
        <div class="bg-gradient-to-r from-blue-600 to-indigo-700 rounded-3xl p-6 sm:p-8 text-white shadow-xl">
            <span class="text-xs uppercase font-extrabold tracking-widest text-blue-200">Onboarding Packet</span>
            <h2 class="text-2xl sm:text-3xl font-extrabold mt-1">Welcome aboard, {{ $candidate->first_name }}! 👋</h2>
            <p class="text-sm text-blue-100 mt-2 max-w-xl">
                We're excited to have you join as <span class="font-bold underline decoration-blue-300">{{ $candidate->designation->title ?? 'Software Engineer' }}</span>. Please complete your profile and upload your documents below.
            </p>

            <div class="mt-6 flex flex-wrap items-center gap-4 text-xs font-medium">
                <span class="bg-white/10 px-3 py-1.5 rounded-xl border border-white/20">
                    📍 Location: {{ $candidate->work_location ?? 'Bengaluru' }}
                </span>
                <span class="bg-white/10 px-3 py-1.5 rounded-xl border border-white/20">
                    📅 Joining Date: {{ $candidate->tentative_joining_date ? $candidate->tentative_joining_date->format('d M, Y') : 'TBD' }}
                </span>
                <span class="bg-emerald-400/20 text-emerald-200 px-3 py-1.5 rounded-xl border border-emerald-400/30">
                    ✓ Offer Accepted
                </span>
            </div>
        </div>

        <!-- Multi-Step Task List (Ref Image 2 & 3) -->
        <div class="bg-white rounded-3xl border border-slate-200/80 shadow-xs p-6 space-y-6">
            <div class="flex items-center justify-between border-b border-slate-100 pb-4">
                <div>
                    <h3 class="text-base font-bold text-slate-900">Your Onboarding Checklist</h3>
                    <p class="text-xs text-slate-400">Complete each task below to verify your employee profile.</p>
                </div>
                <span class="text-xs font-bold text-blue-600 bg-blue-50 px-3 py-1 rounded-full border border-blue-200">
                    {{ $candidate->onboardingRecord->completion_percentage ?? 60 }}% Completed
                </span>
            </div>

            <!-- Documents Checklist Form -->
            <div class="space-y-4">
                @foreach ($candidate->documents as $doc)
                    <div class="p-4 rounded-2xl border transition-all flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 {{ $doc->status === 'verified' ? 'bg-emerald-50/60 border-emerald-200' : ($doc->status === 'under_review' ? 'bg-amber-50/60 border-amber-200' : 'bg-slate-50 border-slate-200') }}">
                        <div class="flex items-start gap-3">
                            <div class="w-8 h-8 rounded-full flex items-center justify-center text-xs font-bold flex-shrink-0 mt-0.5 {{ $doc->status === 'verified' ? 'bg-emerald-500 text-white' : ($doc->status === 'under_review' ? 'bg-amber-500 text-white' : 'bg-slate-200 text-slate-600') }}">
                                {{ $doc->status === 'verified' ? '✓' : '📄' }}
                            </div>
                            <div>
                                <h4 class="text-sm font-bold text-slate-900">{{ $doc->title }}</h4>
                                <p class="text-xs text-slate-500">
                                    {{ $doc->is_mandatory ? 'Required Document' : 'Optional Document' }} • 
                                    @if ($doc->status === 'verified')
                                        <span class="text-emerald-600 font-semibold">Verified by HR</span>
                                    @elseif ($doc->status === 'under_review')
                                        <span class="text-amber-600 font-semibold">Currently Under HR Verification</span>
                                    @else
                                        <span class="text-slate-400">Pending upload</span>
                                    @endif
                                </p>
                                @if ($doc->rejection_reason)
                                    <div class="mt-2 text-xs text-rose-600 bg-rose-50 p-2.5 rounded-lg border border-rose-200">
                                        <strong>HR Feedback:</strong> {{ $doc->rejection_reason }}
                                    </div>
                                @endif
                            </div>
                        </div>

                        <div>
                            @if ($doc->status === 'verified')
                                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-emerald-100 text-emerald-800 text-xs font-bold">
                                    ✓ Approved
                                </span>
                            @else
                                <button class="px-3.5 py-1.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-semibold text-xs shadow-xs">
                                    Upload / Replace
                                </button>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>

            <!-- Company Handbook & Next Steps -->
            <div class="pt-4 border-t border-slate-100 flex items-center justify-between text-xs text-slate-500">
                <span>Need assistance? Contact HR at <strong class="text-slate-700">hr@highbrowhr.com</strong></span>
                <span class="text-emerald-600 font-bold">Token Active</span>
            </div>
        </div>

    </main>

</body>
</html>
