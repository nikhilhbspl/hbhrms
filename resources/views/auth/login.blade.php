<!DOCTYPE html>
<html lang="en" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Sign In — HighbrowHR</title>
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
<body class="min-h-screen bg-gradient-to-br from-slate-50 via-blue-50/40 to-indigo-50/70 text-slate-800 antialiased selection:bg-blue-600 selection:text-white"
      x-data="{ showPassword: false, submitting: false, forgotOpen: false }"
      @pageshow.window="submitting = false">

    <div class="min-h-screen grid grid-cols-1 lg:grid-cols-12">

        <!-- Left Branding & Illustration Panel (Desktop) -->
        <aside class="hidden lg:flex lg:col-span-6 xl:col-span-7 relative overflow-hidden bg-gradient-to-br from-blue-700 via-indigo-700 to-slate-900 text-white p-10 xl:p-14 flex-col justify-between">
            <!-- Decorative ambient gradients & subtle grid -->
            <div class="pointer-events-none absolute -top-28 -left-28 h-96 w-96 rounded-full bg-blue-400/20 blur-3xl"></div>
            <div class="pointer-events-none absolute bottom-0 right-0 h-[28rem] w-[28rem] rounded-full bg-indigo-400/20 blur-3xl"></div>
            <div class="pointer-events-none absolute inset-0 opacity-[0.07]" style="background-image: radial-gradient(circle at 1px 1px, #ffffff 1px, transparent 0); background-size: 28px 28px;"></div>

            <!-- Top Brand Header -->
            <div class="relative z-10 flex items-center gap-3.5">
                <div class="flex h-12 w-12 items-center justify-center rounded-2xl bg-white p-1.5 shadow-lg shadow-slate-950/20 ring-1 ring-white/30">
                    <img src="{{ asset('images/logo.png') }}" alt="HBTS Logo" class="h-full w-full object-contain">
                </div>
                <div>
                    <span class="text-xl font-extrabold tracking-tight text-white">Highbrow<span class="text-sky-300">HR</span></span>
                    <span class="block text-[11px] font-medium text-blue-100/80 tracking-wide">Enterprise Workforce Platform</span>
                </div>
            </div>

            <!-- Middle Welcome Copy & HR Illustration -->
            <div class="relative z-10 my-auto py-8 max-w-xl">
                <div class="inline-flex items-center gap-2 rounded-full bg-white/10 px-3.5 py-1.5 text-xs font-semibold text-blue-100 ring-1 ring-white/15 backdrop-blur-sm mb-5">
                    <span class="h-2 w-2 rounded-full bg-emerald-400"></span>
                    Unified People Operations Portal
                </div>

                <h1 class="text-3xl xl:text-4xl font-extrabold tracking-tight text-white leading-[1.18]">
                    Manage your teams, onboarding, and attendance in one place.
                </h1>
                <p class="mt-4 text-sm xl:text-base text-blue-100/85 leading-relaxed max-w-lg">
                    Sign in to access employee records, digital onboarding workflows, biometric attendance logs, and daily status reports across your organization.
                </p>

                <!-- Clean Enterprise HR Workspace Illustration -->
                <div class="mt-8 rounded-3xl bg-white/10 p-5 ring-1 ring-white/15 backdrop-blur-md shadow-2xl shadow-slate-950/30">
                    <svg viewBox="0 0 520 220" fill="none" xmlns="http://www.w3.org/2000/svg" class="w-full h-auto" role="img" aria-label="HighbrowHR enterprise workspace illustration">
                        <!-- Main Dashboard Panel -->
                        <rect x="8" y="10" width="504" height="200" rx="18" fill="rgba(15, 23, 42, 0.55)" stroke="rgba(255,255,255,0.16)" stroke-width="1.5"/>
                        <!-- Top bar -->
                        <rect x="24" y="26" width="120" height="12" rx="6" fill="rgba(255,255,255,0.25)"/>
                        <circle cx="474" cy="32" r="10" fill="rgba(56, 189, 248, 0.35)" stroke="rgba(125, 211, 252, 0.7)"/>
                        <rect x="404" y="27" width="52" height="10" rx="5" fill="rgba(255,255,255,0.16)"/>

                        <!-- Left Employee Roster Card -->
                        <rect x="24" y="54" width="224" height="138" rx="14" fill="rgba(255,255,255,0.08)" stroke="rgba(255,255,255,0.12)"/>
                        <rect x="38" y="68" width="90" height="9" rx="4.5" fill="rgba(191, 219, 254, 0.7)"/>
                        <!-- Person row 1 -->
                        <circle cx="52" cy="100" r="11" fill="#38BDF8"/>
                        <path d="M48 100L51 103L57 97" stroke="#0F172A" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                        <rect x="72" y="94" width="94" height="7" rx="3.5" fill="rgba(255,255,255,0.78)"/>
                        <rect x="72" y="105" width="64" height="5" rx="2.5" fill="rgba(191, 219, 254, 0.45)"/>
                        <rect x="192" y="95" width="42" height="14" rx="7" fill="rgba(16, 185, 129, 0.25)" stroke="rgba(52, 211, 153, 0.55)"/>
                        <!-- Person row 2 -->
                        <circle cx="52" cy="134" r="11" fill="#818CF8"/>
                        <rect x="72" y="128" width="104" height="7" rx="3.5" fill="rgba(255,255,255,0.72)"/>
                        <rect x="72" y="139" width="58" height="5" rx="2.5" fill="rgba(191, 219, 254, 0.45)"/>
                        <rect x="192" y="129" width="42" height="14" rx="7" fill="rgba(56, 189, 248, 0.25)" stroke="rgba(125, 211, 252, 0.5)"/>
                        <!-- Person row 3 -->
                        <circle cx="52" cy="168" r="11" fill="#60A5FA"/>
                        <rect x="72" y="162" width="84" height="7" rx="3.5" fill="rgba(255,255,255,0.68)"/>
                        <rect x="72" y="173" width="70" height="5" rx="2.5" fill="rgba(191, 219, 254, 0.45)"/>
                        <rect x="192" y="163" width="42" height="14" rx="7" fill="rgba(16, 185, 129, 0.25)" stroke="rgba(52, 211, 153, 0.55)"/>

                        <!-- Top Right Attendance Metrics Card -->
                        <rect x="262" y="54" width="234" height="66" rx="14" fill="rgba(255,255,255,0.08)" stroke="rgba(255,255,255,0.12)"/>
                        <rect x="278" y="68" width="84" height="8" rx="4" fill="rgba(191, 219, 254, 0.65)"/>
                        <!-- Mini bars -->
                        <rect x="280" y="92" width="16" height="16" rx="4" fill="#38BDF8"/>
                        <rect x="304" y="84" width="16" height="24" rx="4" fill="#60A5FA"/>
                        <rect x="328" y="88" width="16" height="20" rx="4" fill="#818CF8"/>
                        <rect x="352" y="78" width="16" height="30" rx="4" fill="#34D399"/>
                        <rect x="376" y="86" width="16" height="22" rx="4" fill="#60A5FA"/>
                        <rect x="412" y="82" width="68" height="10" rx="5" fill="rgba(255,255,255,0.8)"/>
                        <rect x="412" y="97" width="46" height="6" rx="3" fill="rgba(191, 219, 254, 0.45)"/>

                        <!-- Bottom Right Onboarding & DSR Card -->
                        <rect x="262" y="130" width="234" height="62" rx="14" fill="rgba(255,255,255,0.08)" stroke="rgba(255,255,255,0.12)"/>
                        <circle cx="288" cy="161" r="14" fill="rgba(52, 211, 153, 0.22)" stroke="#34D399" stroke-width="1.5"/>
                        <path d="M282 161L286 165L294 157" stroke="#34D399" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/>
                        <rect x="314" y="150" width="126" height="8" rx="4" fill="rgba(255,255,255,0.8)"/>
                        <rect x="314" y="164" width="162" height="6" rx="3" fill="rgba(191, 219, 254, 0.42)"/>
                    </svg>
                </div>
            </div>

            <!-- Bottom Feature Pills -->
            <div class="relative z-10 flex flex-wrap items-center gap-2.5 text-xs text-blue-100/90">
                <span class="inline-flex items-center gap-1.5 rounded-xl bg-white/10 px-3 py-1.5 ring-1 ring-white/15">
                    <svg class="h-3.5 w-3.5 text-sky-300" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                    Onboarding &amp; Employees
                </span>
                <span class="inline-flex items-center gap-1.5 rounded-xl bg-white/10 px-3 py-1.5 ring-1 ring-white/15">
                    <svg class="h-3.5 w-3.5 text-sky-300" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    Smart Attendance
                </span>
                <span class="inline-flex items-center gap-1.5 rounded-xl bg-white/10 px-3 py-1.5 ring-1 ring-white/15">
                    <svg class="h-3.5 w-3.5 text-sky-300" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                    Daily Status Reports
                </span>
            </div>
        </aside>

        <!-- Right Login Form Panel -->
        <main class="lg:col-span-6 xl:col-span-5 flex flex-col justify-center items-center px-4 py-8 sm:px-8 lg:px-12 relative">
            <!-- Subtle decorative glow on right panel -->
            <div class="pointer-events-none absolute top-10 right-10 h-64 w-64 rounded-full bg-blue-200/35 blur-3xl"></div>
            <div class="pointer-events-none absolute bottom-10 left-10 h-64 w-64 rounded-full bg-indigo-200/35 blur-3xl"></div>

            <div class="relative z-10 w-full max-w-md">
                <!-- Compact Branding Header for Mobile / Tablet -->
                <div class="flex flex-col items-center text-center mb-6 lg:hidden">
                    <div class="flex h-14 w-14 items-center justify-center rounded-2xl bg-white p-2 shadow-md shadow-slate-200/80 ring-1 ring-slate-200/80 mb-3">
                        <img src="{{ asset('images/logo.png') }}" alt="HBTS Logo" class="h-full w-full object-contain">
                    </div>
                    <h2 class="text-2xl font-extrabold tracking-tight text-slate-900">
                        Highbrow<span class="text-blue-600">HR</span>
                    </h2>
                    <p class="mt-1 text-xs font-medium text-slate-500">Enterprise Workforce Platform</p>
                </div>

                <!-- Login Card -->
                <div class="rounded-3xl bg-white/95 backdrop-blur-sm p-7 sm:p-9 shadow-xl shadow-slate-900/[0.06] ring-1 ring-slate-200/90 space-y-6">
                    <!-- Card Header -->
                    <div class="flex items-start justify-between gap-4 border-b border-slate-100 pb-5">
                        <div>
                            <h2 class="text-xl font-extrabold tracking-tight text-slate-900">Welcome back</h2>
                            <p class="mt-1 text-xs sm:text-sm text-slate-500">Sign in to continue to your HighbrowHR workspace.</p>
                        </div>
                        <div class="hidden sm:flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-blue-50 ring-1 ring-blue-100 p-1.5">
                            <img src="{{ asset('images/logo.png') }}" alt="HBTS" class="h-full w-full object-contain">
                        </div>
                    </div>

                    <!-- Authentication / Validation Alerts -->
                    @if ($errors->any())
                        <div role="alert" class="rounded-2xl bg-rose-50 border border-rose-200/90 p-3.5 text-rose-800 text-xs flex items-start gap-2.5 shadow-2xs">
                            <svg class="w-4 h-4 shrink-0 text-rose-600 mt-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 11-18 0 9 9 0 0118 0zm-9 3.75h.008v.008H12v-.008z"/>
                            </svg>
                            <div class="space-y-1">
                                <p class="font-bold leading-snug">Unable to sign in</p>
                                <p class="text-rose-700 leading-relaxed">{{ $errors->first() }}</p>
                            </div>
                        </div>
                    @endif

                    @if (session('info'))
                        <div role="status" class="rounded-2xl bg-blue-50 border border-blue-200/90 p-3.5 text-blue-800 text-xs flex items-start gap-2.5 shadow-2xs">
                            <svg class="w-4 h-4 shrink-0 text-blue-600 mt-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M11.25 11.25l.041-.02a.75.75 0 011.063.852l-.708 2.836a.75.75 0 001.063.853l.041-.021M21 12a9 9 0 11-18 0 9 9 0 0118 0zm-9-3.75h.008v.008H12V8.25z"/>
                            </svg>
                            <span class="leading-relaxed font-medium">{{ session('info') }}</span>
                        </div>
                    @endif

                    @if (session('status'))
                        <div role="status" class="rounded-2xl bg-emerald-50 border border-emerald-200/90 p-3.5 text-emerald-800 text-xs flex items-start gap-2.5 shadow-2xs">
                            <svg class="w-4 h-4 shrink-0 text-emerald-600 mt-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                            </svg>
                            <span class="leading-relaxed font-medium">{{ session('status') }}</span>
                        </div>
                    @endif

                    <!-- Sign In Form -->
                    <form method="POST" action="{{ route('login.post') }}" class="space-y-4.5" @submit="submitting = true">
                        @csrf

                        <!-- Employee Email / Login ID -->
                        <div>
                            <label for="email" class="block text-xs font-bold text-slate-700 mb-1.5">
                                Employee Email / ID
                            </label>
                            <div class="relative group">
                                <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-slate-400 group-focus-within:text-blue-600 transition-colors">
                                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M21.75 6.75v10.5a2.25 2.25 0 01-2.25 2.25h-15a2.25 2.25 0 01-2.25-2.25V6.75m19.5 0A2.25 2.25 0 0019.5 4.5h-15a2.25 2.25 0 00-2.25 2.25m19.5 0v.243a2.25 2.25 0 01-1.07 1.916l-7.5 4.615a2.25 2.25 0 01-2.36 0L3.32 8.91a2.25 2.25 0 01-1.07-1.916V6.75"/>
                                    </svg>
                                </span>
                                <input id="email"
                                       type="text"
                                       name="email"
                                       value="{{ old('email') }}"
                                       required
                                       autofocus
                                       autocomplete="username"
                                       placeholder="name@company.com or Employee ID (e.g. HT-0001)"
                                       class="w-full pl-10 pr-3.5 py-2.5 text-sm rounded-xl border {{ $errors->has('email') ? 'border-rose-400 bg-rose-50/30' : 'border-slate-200 bg-slate-50/50 hover:border-slate-300 focus:bg-white' }} text-slate-900 placeholder:text-slate-400 font-medium shadow-2xs transition-all duration-150 focus:outline-none focus:border-blue-600 focus:ring-4 focus:ring-blue-500/15">
                            </div>
                        </div>

                        <!-- Password with Show / Hide -->
                        <div>
                            <div class="flex items-center justify-between mb-1.5">
                                <label for="password" class="block text-xs font-bold text-slate-700">Password</label>
                                <button type="button"
                                        @click="forgotOpen = !forgotOpen"
                                        class="text-xs font-semibold text-blue-600 hover:text-indigo-700 hover:underline focus:outline-none focus-visible:ring-2 focus-visible:ring-blue-500 rounded cursor-pointer transition-colors">
                                    Forgot password?
                                </button>
                            </div>
                            <div class="relative group">
                                <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-slate-400 group-focus-within:text-blue-600 transition-colors">
                                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 10-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 002.25-2.25v-6.75a2.25 2.25 0 00-2.25-2.25H6.75a2.25 2.25 0 00-2.25 2.25v6.75a2.25 2.25 0 002.25 2.25z"/>
                                    </svg>
                                </span>
                                <input id="password"
                                       :type="showPassword ? 'text' : 'password'"
                                       name="password"
                                       required
                                       autocomplete="current-password"
                                       placeholder="Enter your password"
                                       class="w-full pl-10 pr-11 py-2.5 text-sm rounded-xl border {{ $errors->has('password') ? 'border-rose-400 bg-rose-50/30' : 'border-slate-200 bg-slate-50/50 hover:border-slate-300 focus:bg-white' }} text-slate-900 placeholder:text-slate-400 font-medium shadow-2xs transition-all duration-150 focus:outline-none focus:border-blue-600 focus:ring-4 focus:ring-blue-500/15">
                                <button type="button"
                                        @click="showPassword = !showPassword"
                                        :aria-label="showPassword ? 'Hide password' : 'Show password'"
                                        :aria-pressed="showPassword.toString()"
                                        class="absolute inset-y-0 right-0 flex items-center px-3.5 text-slate-400 hover:text-slate-700 focus:outline-none focus-visible:text-blue-600 cursor-pointer transition-colors">
                                    <svg x-show="!showPassword" class="h-4.5 w-4.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 010-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178z"/>
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                    </svg>
                                    <svg x-show="showPassword" x-cloak class="h-4.5 w-4.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M3.98 8.223A10.477 10.477 0 001.934 12C3.226 16.338 7.244 19.5 12 19.5c.993 0 1.953-.138 2.863-.395M6.228 6.228A10.45 10.45 0 0112 4.5c4.756 0 8.773 3.162 10.065 7.498a10.523 10.523 0 01-4.293 5.774M6.228 6.228L3 3m3.228 3.228l3.65 3.65m7.894 7.894L21 21m-3.228-3.228l-3.65-3.65m0 0a3 3 0 10-4.243-4.243m4.242 4.242L9.88 9.88"/>
                                    </svg>
                                </button>
                            </div>

                            <!-- Inline Forgot Password Guidance -->
                            <div x-show="forgotOpen"
                                 x-cloak
                                 x-transition.opacity.duration.150ms
                                 class="mt-2.5 rounded-xl bg-slate-50 border border-slate-200 px-3.5 py-2.5 text-[11px] text-slate-600 leading-relaxed">
                                Please contact your <span class="font-semibold text-slate-800">Company Admin</span> or <span class="font-semibold text-slate-800">HR Administrator</span> to reset your account password.
                            </div>
                        </div>

                        <!-- Remember Me -->
                        <div class="flex items-center justify-between pt-0.5">
                            <label for="remember" class="inline-flex items-center gap-2.5 cursor-pointer select-none text-xs font-medium text-slate-600 hover:text-slate-900 transition-colors">
                                <input id="remember"
                                       type="checkbox"
                                       name="remember"
                                       {{ old('remember', true) ? 'checked' : '' }}
                                       class="h-4 w-4 rounded border-slate-300 text-blue-600 focus:ring-blue-500/30 focus:ring-offset-0 cursor-pointer">
                                <span>Remember this device</span>
                            </label>
                        </div>

                        <!-- Submit Button with Loading State -->
                        <button type="submit"
                                :disabled="submitting"
                                :class="submitting ? 'opacity-80 cursor-wait' : 'hover:from-blue-700 hover:to-indigo-700 hover:shadow-lg hover:shadow-blue-600/25 active:scale-[0.99] cursor-pointer'"
                                class="group w-full py-3 px-4 rounded-xl bg-gradient-to-r from-blue-600 to-indigo-600 text-white font-bold text-sm shadow-md shadow-blue-600/20 transition-all duration-150 flex items-center justify-center gap-2 focus:outline-none focus-visible:ring-4 focus-visible:ring-blue-500/30">
                            <svg x-show="submitting" x-cloak class="h-4 w-4 animate-spin text-white" fill="none" viewBox="0 0 24 24">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                            </svg>
                            <span x-text="submitting ? 'Signing in...' : 'Sign In to Dashboard'">Sign In to Dashboard</span>
                            <svg x-show="!submitting" class="h-4 w-4 transition-transform duration-150 group-hover:translate-x-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5L21 12m0 0l-7.5 7.5M21 12H3"/>
                            </svg>
                        </button>
                    </form>
                </div>

                <!-- Minimal Copyright -->
                <p class="mt-6 text-center text-[11px] text-slate-400">
                    &copy; {{ date('Y') }} HighbrowHR. All rights reserved.
                </p>
            </div>
        </main>

    </div>

</body>
</html>
