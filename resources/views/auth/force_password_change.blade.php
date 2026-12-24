<!DOCTYPE html>
<html lang="en" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Change Default Password — HighbrowHR</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.14.8/dist/cdn.min.js"></script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        body { font-family: 'Plus Jakarta Sans', system-ui, -apple-system, sans-serif; }
        [x-cloak] { display: none !important; }
    </style>
</head>
<body class="min-h-screen bg-gradient-to-br from-slate-50 via-blue-50/40 to-indigo-50/70 text-slate-800 antialiased flex items-center justify-center p-4"
      x-data="{ showCurrent: false, showNew: false, showConfirm: false, submitting: false }">

    <div class="w-full max-w-md space-y-6">
        <div class="flex flex-col items-center text-center">
            <div class="flex h-14 w-14 items-center justify-center rounded-2xl bg-white p-2 shadow-md shadow-slate-200/80 ring-1 ring-slate-200/80 mb-3">
                <img src="{{ asset('images/logo.png') }}" alt="HBTS Logo" class="h-full w-full object-contain">
            </div>
            <h1 class="text-2xl font-extrabold tracking-tight text-slate-900">
                Highbrow<span class="text-blue-600">HR</span>
            </h1>
            <p class="mt-1 text-xs font-medium text-slate-500">Account Security &amp; First-Time Login</p>
        </div>

        <div class="rounded-3xl bg-white/95 backdrop-blur-sm p-7 sm:p-8 shadow-xl shadow-slate-900/[0.06] ring-1 ring-slate-200/90 space-y-5">
            <div class="border-b border-slate-100 pb-4">
                <div class="inline-flex items-center gap-1.5 rounded-full bg-amber-50 border border-amber-200 px-2.5 py-0.5 text-[11px] font-bold text-amber-800 mb-2">
                    <span class="h-1.5 w-1.5 rounded-full bg-amber-500"></span>
                    Password Change Required
                </div>
                <h2 class="text-lg font-extrabold tracking-tight text-slate-900">Set Your New Password</h2>
                <p class="mt-1 text-xs text-slate-500 leading-relaxed">
                    Signed in as <strong class="text-slate-800">{{ $user->name }}</strong>
                    ({{ $user->employee_code ?: $user->email }}). Please replace the default password with a personal password to continue.
                </p>
            </div>

            @if (session('info'))
                <div role="status" class="rounded-2xl bg-blue-50 border border-blue-200 p-3.5 text-blue-800 text-xs font-medium">
                    {{ session('info') }}
                </div>
            @endif

            @if ($errors->any())
                <div role="alert" class="rounded-2xl bg-rose-50 border border-rose-200 p-3.5 text-rose-800 text-xs space-y-1">
                    <p class="font-bold">Please fix the following:</p>
                    <ul class="list-disc list-inside space-y-0.5">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form method="POST" action="{{ route('password.force.update') }}" class="space-y-4" @submit="submitting = true">
                @csrf

                <div>
                    <label for="current_password" class="block text-xs font-bold text-slate-700 mb-1.5">
                        Current (Default) Password
                    </label>
                    <div class="relative">
                        <input id="current_password"
                               :type="showCurrent ? 'text' : 'password'"
                               name="current_password"
                               required
                               autofocus
                               placeholder="Enter current default password"
                               class="w-full px-3.5 py-2.5 pr-11 text-sm rounded-xl border border-slate-200 bg-slate-50/50 focus:bg-white text-slate-900 focus:outline-none focus:border-blue-600 focus:ring-4 focus:ring-blue-500/15">
                        <button type="button"
                                @click="showCurrent = !showCurrent"
                                class="absolute inset-y-0 right-0 px-3.5 text-xs font-semibold text-slate-400 hover:text-slate-700 cursor-pointer"
                                x-text="showCurrent ? 'Hide' : 'Show'"></button>
                    </div>
                </div>

                <div>
                    <label for="password" class="block text-xs font-bold text-slate-700 mb-1.5">
                        New Password <span class="text-slate-400 font-normal">(min 8 characters)</span>
                    </label>
                    <div class="relative">
                        <input id="password"
                               :type="showNew ? 'text' : 'password'"
                               name="password"
                               required
                               minlength="8"
                               placeholder="Create a strong new password"
                               class="w-full px-3.5 py-2.5 pr-11 text-sm rounded-xl border border-slate-200 bg-slate-50/50 focus:bg-white text-slate-900 focus:outline-none focus:border-blue-600 focus:ring-4 focus:ring-blue-500/15">
                        <button type="button"
                                @click="showNew = !showNew"
                                class="absolute inset-y-0 right-0 px-3.5 text-xs font-semibold text-slate-400 hover:text-slate-700 cursor-pointer"
                                x-text="showNew ? 'Hide' : 'Show'"></button>
                    </div>
                </div>

                <div>
                    <label for="password_confirmation" class="block text-xs font-bold text-slate-700 mb-1.5">
                        Confirm New Password
                    </label>
                    <div class="relative">
                        <input id="password_confirmation"
                               :type="showConfirm ? 'text' : 'password'"
                               name="password_confirmation"
                               required
                               minlength="8"
                               placeholder="Re-enter your new password"
                               class="w-full px-3.5 py-2.5 pr-11 text-sm rounded-xl border border-slate-200 bg-slate-50/50 focus:bg-white text-slate-900 focus:outline-none focus:border-blue-600 focus:ring-4 focus:ring-blue-500/15">
                        <button type="button"
                                @click="showConfirm = !showConfirm"
                                class="absolute inset-y-0 right-0 px-3.5 text-xs font-semibold text-slate-400 hover:text-slate-700 cursor-pointer"
                                x-text="showConfirm ? 'Hide' : 'Show'"></button>
                    </div>
                </div>

                <button type="submit"
                        :disabled="submitting"
                        class="w-full py-3 px-4 rounded-xl bg-gradient-to-r from-blue-600 to-indigo-600 hover:from-blue-700 hover:to-indigo-700 disabled:opacity-60 text-white text-sm font-bold shadow-md shadow-blue-600/20 transition-all cursor-pointer">
                    <span x-text="submitting ? 'Updating Password...' : 'Update Password & Continue'"></span>
                </button>
            </form>

            <div class="pt-3 border-t border-slate-100 text-center">
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="text-xs font-semibold text-slate-500 hover:text-slate-800 cursor-pointer">
                        Sign out
                    </button>
                </form>
            </div>
        </div>
    </div>
</body>
</html>
