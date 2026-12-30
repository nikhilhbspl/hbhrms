<!DOCTYPE html>
<html lang="en" class="h-full bg-slate-900">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>HighbrowHR — Desktop Attendance Kiosk</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.14.8/dist/cdn.min.js"></script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        body { font-family: 'Plus Jakarta Sans', system-ui, -apple-system, sans-serif; }
        [x-cloak] { display: none !important; }
    </style>
</head>
<body class="h-full text-slate-100 antialiased flex flex-col justify-between overflow-x-hidden selection:bg-blue-500 selection:text-white"
      x-data="attendanceKiosk()">

    <!-- Top Header Bar -->
    <header class="bg-slate-800/80 backdrop-blur-md border-b border-slate-700/60 px-6 py-4 flex items-center justify-between sticky top-0 z-40">
        <div class="flex items-center gap-3">
            <div class="w-10 h-10 rounded-2xl bg-gradient-to-br from-blue-500 to-indigo-600 flex items-center justify-center font-black text-white shadow-lg shadow-blue-500/30 text-lg">
                H
            </div>
            <div>
                <div class="flex items-center gap-2">
                    <span class="text-base font-extrabold tracking-tight text-white">Highbrow<span class="text-blue-400">HR</span></span>
                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-blue-500/20 text-blue-300 border border-blue-500/30">DESKTOP KIOSK</span>
                </div>
                <p class="text-xs text-slate-400">Multi-Company Attendance Station</p>
            </div>
        </div>

        <!-- Clock & Station Details -->
        <div class="flex items-center gap-6">
            <div class="text-right hidden sm:block">
                <div class="text-lg font-black text-white tracking-wider" x-text="currentTime">{{ $serverTime }}</div>
                <div class="text-[11px] text-slate-400 font-semibold" x-text="currentDate">{{ $serverDate }}</div>
            </div>

            <a href="{{ route('dashboard') }}" class="px-3.5 py-1.5 rounded-xl bg-slate-700 hover:bg-slate-600 text-xs font-semibold text-slate-200 transition-colors flex items-center gap-1.5">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 16l-4-4m0 0l4-4m-4 4h14m-5 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h7a3 3 0 013 3v1"/></svg>
                <span>HR Portal</span>
            </a>
        </div>
    </header>

    <!-- Main Content Area -->
    <main class="flex-1 max-w-5xl w-full mx-auto p-4 sm:p-6 flex flex-col justify-center">

        @if (!$employee)
            <!-- ========================================================================= -->
            <!-- STATE A: EMPLOYEE AUTHENTICATION FORM -->
            <!-- ========================================================================= -->
            <div class="max-w-md w-full mx-auto bg-slate-800/90 border border-slate-700 rounded-3xl p-6 sm:p-8 shadow-2xl backdrop-blur-xl space-y-6">
                <div class="text-center space-y-1.5">
                    <div class="w-14 h-14 rounded-2xl bg-blue-600/20 text-blue-400 border border-blue-500/30 flex items-center justify-center mx-auto text-2xl mb-2">
                        📷
                    </div>
                    <h2 class="text-xl font-extrabold text-white">Employee Check-in Station</h2>
                    <p class="text-xs text-slate-400">Enter your Employee Code and password to access the attendance camera.</p>
                </div>

                <!-- Alert Message -->
                <div x-show="errorMessage" x-cloak
                     class="p-3.5 rounded-2xl bg-rose-500/10 border border-rose-500/30 text-rose-300 text-xs font-semibold flex items-center gap-2">
                    <svg class="w-4 h-4 flex-shrink-0 text-rose-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    <span x-text="errorMessage"></span>
                </div>

                <form @submit.prevent="submitLogin" class="space-y-4">
                    <div>
                        <label class="block text-xs font-bold text-slate-300 mb-1.5">Employee Code <span class="text-rose-400">*</span></label>
                        <div class="relative">
                            <input type="text" x-model="loginForm.employee_code" required autofocus placeholder="e.g. SHS-0001, HT-0001, ARIPL-0001"
                                   class="w-full px-4 py-3 rounded-2xl bg-slate-900 border border-slate-700 text-white font-mono uppercase text-sm placeholder-slate-500 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-all">
                        </div>
                    </div>

                    <div x-data="{ showPwd: false }">
                        <label for="kiosk-login-password" class="block text-xs font-bold text-slate-300 mb-1.5">Password <span class="text-rose-400">*</span></label>
                        <div class="relative">
                            <input id="kiosk-login-password"
                                   :type="showPwd ? 'text' : 'password'"
                                   x-model="loginForm.password"
                                   required
                                   placeholder="••••••••"
                                   class="w-full pl-4 pr-11 py-3 rounded-2xl bg-slate-900 border border-slate-700 text-white text-sm placeholder-slate-500 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-all">
                            <button type="button"
                                    @click="showPwd = !showPwd"
                                    :aria-label="showPwd ? 'Hide password' : 'Show password'"
                                    :aria-pressed="showPwd.toString()"
                                    class="absolute inset-y-0 right-0 flex items-center px-3.5 text-slate-400 hover:text-blue-500 focus:outline-none focus-visible:text-blue-500 cursor-pointer transition-colors">
                                <svg x-show="!showPwd" class="w-4.5 h-4.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M2.062 12.348a1 1 0 0 1 0-.696 10.75 10.75 0 0 1 19.876 0 1 1 0 0 1 0 .696 10.75 10.75 0 0 1-19.876 0"/>
                                    <circle cx="12" cy="12" r="3"/>
                                </svg>
                                <svg x-show="showPwd" x-cloak class="w-4.5 h-4.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M10.733 5.076a10.744 10.744 0 0 1 11.205 6.575 1 1 0 0 1 0 .696 10.747 10.747 0 0 1-1.444 2.49"/>
                                    <path d="M14.084 14.158a3 3 0 0 1-4.242-4.242"/>
                                    <path d="M17.479 17.499a10.75 10.75 0 0 1-15.417-5.151 1 1 0 0 1 0-.696 10.75 10.75 0 0 1 4.446-5.143"/>
                                    <path d="m2 2 20 20"/>
                                </svg>
                            </button>
                        </div>
                    </div>

                    <button type="submit" :disabled="loading"
                            class="w-full py-3.5 rounded-2xl bg-gradient-to-r from-blue-600 to-indigo-600 hover:from-blue-500 hover:to-indigo-500 text-white font-bold text-sm shadow-lg shadow-blue-500/30 transition-all flex items-center justify-center gap-2 cursor-pointer disabled:opacity-50">
                        <span x-show="!loading">Authenticate & Open Camera</span>
                        <span x-show="loading" x-cloak class="flex items-center gap-2">
                            <svg class="animate-spin h-4 w-4 text-white" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path></svg>
                            Verifying...
                        </span>
                    </button>
                </form>

                <div class="pt-2 text-center text-[11px] text-slate-500">
                    Highbrow Technologies · SAPARITO HOSPITALITY SERVICES · aRIPL
                </div>
            </div>

        @else
            <!-- ========================================================================= -->
            <!-- STATE B: AUTHENTICATED EMPLOYEE ATTENDANCE SCREEN -->
            <!-- ========================================================================= -->
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
                
                <!-- Left Column: Employee Identity & Shift Card -->
                <div class="lg:col-span-5 space-y-4">
                    <div class="bg-slate-800/90 border border-slate-700 rounded-3xl p-6 shadow-xl space-y-5">
                        <!-- Employee Profile Header -->
                        <div class="flex items-center gap-3.5">
                            <div class="w-14 h-14 rounded-2xl bg-gradient-to-br from-blue-600 to-indigo-700 text-white font-extrabold text-lg flex items-center justify-center shadow-md">
                                {{ strtoupper(substr($employee->first_name, 0, 1) . substr($employee->last_name ?? '', 0, 1)) }}
                            </div>
                            <div>
                                <h3 class="text-lg font-extrabold text-white">{{ $employee->full_name }}</h3>
                                <div class="flex items-center gap-2 mt-0.5">
                                    <span class="px-2 py-0.5 rounded-md text-[11px] font-mono font-bold bg-blue-500/20 text-blue-300 border border-blue-500/30">
                                        {{ $employee->employee_code }}
                                    </span>
                                    <span class="text-xs text-slate-400">{{ $employee->company?->name }}</span>
                                </div>
                            </div>
                        </div>

                        <!-- Placement & Location Details -->
                        <div class="space-y-2.5 pt-2 border-t border-slate-700/60 text-xs">
                            <div class="flex justify-between py-1 border-b border-slate-700/40">
                                <span class="text-slate-400">Assigned Location:</span>
                                <span class="font-bold text-white text-right">{{ $employee->location?->name ?? 'Corporate Head Office' }}</span>
                            </div>
                            <div class="flex justify-between py-1 border-b border-slate-700/40">
                                <span class="text-slate-400">Department & Role:</span>
                                <span class="font-bold text-slate-200">{{ $employee->department?->name }} · {{ $employee->role_name }}</span>
                            </div>
                            <div class="flex justify-between py-1 border-b border-slate-700/40">
                                <span class="text-slate-400">Assigned Shift:</span>
                                <span class="font-bold text-indigo-300">
                                    {{ $activeShift ? "{$activeShift->name} ({$activeShift->formatted_timings})" : 'General Shift' }}
                                </span>
                            </div>
                            <div class="flex justify-between py-1.5 items-center">
                                <span class="text-slate-400">Today's Status:</span>
                                <div>
                                    <!-- Not Checked In -->
                                    <span x-show="!record.has_checked_in"
                                          class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-amber-500/20 text-amber-300 border border-amber-500/30">
                                        Not Checked In
                                    </span>
                                    <!-- Checked In -->
                                    <span x-show="record.has_checked_in && !record.has_checked_out" x-cloak
                                          class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-sky-500/20 text-sky-300 border border-sky-500/30 flex items-center gap-1.5 animate-pulse">
                                        <span class="w-2 h-2 rounded-full bg-sky-400"></span>
                                        <span>Checked In (<span x-text="record.check_in_time"></span>)</span>
                                    </span>
                                    <!-- Checked Out -->
                                    <span x-show="record.has_checked_in && record.has_checked_out" x-cloak
                                          class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-emerald-500/20 text-emerald-300 border border-emerald-500/30">
                                        Checked Out (<span x-text="record.check_out_time"></span><span x-show="record.working_hours && record.working_hours !== '—'" x-text="' · ' + record.working_hours"></span>)
                                    </span>
                                </div>
                            </div>
                        </div>

                        <!-- Biometric Face Verification Status Badge -->
                        <div class="p-3 rounded-2xl bg-slate-900/60 border border-slate-700/80 flex items-center justify-between text-xs">
                            <div class="flex items-center gap-2">
                                @if ($isFaceRegistered)
                                    <div class="w-2.5 h-2.5 rounded-full bg-emerald-400"></div>
                                    <span class="text-slate-300">Face Biometric: <strong class="text-emerald-400">Registered & Active</strong></span>
                                @else
                                    <div class="w-2.5 h-2.5 rounded-full bg-rose-500 animate-pulse"></div>
                                    <span class="text-slate-300">Face Biometric: <strong class="text-rose-400">Not Registered</strong></span>
                                @endif
                            </div>
                            @if ($isFaceRegistered)
                                <span class="text-[10px] font-bold text-emerald-400 bg-emerald-500/10 px-2 py-0.5 rounded-full border border-emerald-500/20">ArcFace 1:1</span>
                            @else
                                <span class="text-[10px] font-bold text-rose-400 bg-rose-500/10 px-2 py-0.5 rounded-full border border-rose-500/20">Contact HR</span>
                            @endif
                        </div>

                        <!-- Geolocation Status Badge -->
                        <div class="p-3 rounded-2xl bg-slate-900/60 border border-slate-700/80 flex items-center justify-between text-xs">
                            <div class="flex items-center gap-2">
                                <div class="w-2.5 h-2.5 rounded-full"
                                     :class="{
                                         'bg-emerald-400 animate-pulse': geoVerified,
                                         'bg-amber-400': !geoVerified && geoCoords,
                                         'bg-rose-500': geoError || (!geoCoords && !geoLoading),
                                         'bg-blue-400 animate-ping': geoLoading
                                     }"></div>
                                <span class="text-slate-300" x-text="geoStatusText">Detecting Live Location...</span>
                            </div>
                            <button type="button" @click="fetchLiveLocation(true)" :disabled="geoLoading"
                                    class="text-[11px] font-bold text-blue-400 hover:text-blue-300 underline cursor-pointer disabled:opacity-50">
                                <span x-show="!geoLoading">Refresh GPS</span>
                                <span x-show="geoLoading" x-cloak>Locating...</span>
                            </button>
                        </div>

                        <!-- Switch Employee / Logout Button -->
                        <form action="{{ route('attendance.kiosk.logout') }}" method="POST">
                            @csrf
                            <button type="submit" class="w-full py-2.5 rounded-xl bg-slate-700 hover:bg-slate-600 text-slate-300 text-xs font-semibold transition-colors flex items-center justify-center gap-1.5 cursor-pointer">
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/></svg>
                                <span>Done / Switch Employee</span>
                            </button>
                        </form>
                    </div>
                </div>

                <!-- Right Column: Live Webcam Selfie & Action Buttons -->
                <div class="lg:col-span-7 bg-slate-800/90 border border-slate-700 rounded-3xl p-6 shadow-xl space-y-5">
                    
                    <div class="flex items-center justify-between">
                        <div>
                            <h3 class="text-base font-extrabold text-white">Live Selfie Verification</h3>
                            <p class="text-xs text-slate-400">Position your face inside the frame and mark your attendance.</p>
                        </div>
                        <span class="px-2.5 py-1 rounded-full text-[10px] font-bold bg-blue-500/20 text-blue-300 border border-blue-500/30 flex items-center gap-1.5">
                            <span class="w-2 h-2 rounded-full bg-blue-400 animate-pulse"></span>
                            LIVE WEBCAM
                        </span>
                    </div>

                    <!-- Webcam Feed Box -->
                    <div class="relative aspect-4/3 w-full max-w-md mx-auto rounded-2xl overflow-hidden bg-black border-2 border-slate-700 flex items-center justify-center shadow-inner group">
                        
                        <!-- Video element -->
                        <video x-ref="videoElement" autoplay playsinline muted class="w-full h-full object-cover transform -scale-x-100"></video>
                        
                        <!-- Hidden Canvas for frame snapshot -->
                        <canvas x-ref="canvasElement" class="hidden" width="640" height="480"></canvas>

                        <!-- Standard Face Outline Guide -->
                        <div class="absolute inset-0 pointer-events-none border-2 border-dashed border-blue-400/40 rounded-2xl m-8 flex items-center justify-center">
                            <div class="text-[11px] font-bold bg-slate-900/80 text-blue-300 px-3 py-1 rounded-full backdrop-blur-xs flex items-center gap-1.5">
                                <span>👤</span>
                                <span>Position your face inside the frame.</span>
                            </div>
                        </div>

                        <!-- Camera Error / Disabled Message -->
                        <div x-show="cameraError" x-cloak
                             class="absolute inset-0 bg-slate-900/90 flex flex-col items-center justify-center p-6 text-center space-y-3">
                            <div class="w-12 h-12 rounded-2xl bg-rose-500/20 text-rose-400 flex items-center justify-center text-xl">⚠️</div>
                            <p class="text-xs text-rose-300 font-semibold" x-text="cameraError"></p>
                            <button type="button" @click="startWebcam()" class="px-4 py-2 rounded-xl bg-blue-600 hover:bg-blue-500 text-xs font-bold text-white shadow-md cursor-pointer">
                                Retry Camera
                            </button>
                        </div>
                    </div>

                    <!-- Action Status Message -->
                    <div x-show="actionStatusText" x-cloak
                         class="p-3 rounded-2xl bg-blue-500/10 border border-blue-500/30 text-blue-300 text-xs font-semibold flex items-center gap-2">
                        <svg class="animate-spin h-4 w-4 text-blue-400" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path></svg>
                        <span x-text="actionStatusText"></span>
                    </div>

                    <!-- Punch Result Banner -->
                    <div x-show="punchResult" x-cloak
                         :class="punchResult?.success ? 'bg-emerald-500/10 border-emerald-500/30 text-emerald-300' : 'bg-rose-500/10 border-rose-500/30 text-rose-300'"
                         class="p-4 rounded-2xl border text-xs font-semibold flex items-center justify-between">
                        <div class="flex items-center gap-2.5">
                            <span class="text-base" x-text="punchResult?.success ? '✅' : '❌'"></span>
                            <span x-text="punchResult?.message"></span>
                        </div>
                        <div class="flex items-center gap-2">
                            <span x-show="countdown > 0" class="text-[11px] text-slate-400" x-text="'Next in ' + countdown + 's'"></span>
                            <button type="button" x-show="countdown > 0" @click="cancelCountdown()" class="text-[10px] text-slate-400 hover:text-white underline cursor-pointer">Stay</button>
                        </div>
                    </div>

                    <!-- PUNCH ACTIONS -->
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 pt-2">
                        
                        <!-- Check In Button -->
                        <button type="button"
                                @click="captureAndPunch('check_in')"
                                :disabled="loading || record.has_checked_in"
                                :class="!record.has_checked_in
                                    ? 'bg-gradient-to-r from-emerald-600 to-teal-600 hover:from-emerald-500 hover:to-teal-500 text-white shadow-emerald-600/30 hover:scale-[1.02] cursor-pointer'
                                    : 'bg-slate-700 text-slate-400 cursor-not-allowed opacity-60'"
                                class="py-4 px-6 rounded-2xl font-black text-sm tracking-wide transition-all shadow-lg flex items-center justify-center gap-2 disabled:opacity-40 disabled:cursor-not-allowed">
                            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M11 16l-4-4m0 0l4-4m-4 4h14m-5 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h7a3 3 0 013 3v1"/></svg>
                            <span x-text="record.has_checked_in ? 'ALREADY CHECKED IN' : 'CHECK IN'"></span>
                        </button>

                        <!-- Check Out Button -->
                        <button type="button"
                                @click="captureAndPunch('check_out')"
                                :disabled="loading || !record.has_checked_in || record.has_checked_out"
                                :class="record.has_checked_in && !record.has_checked_out
                                    ? 'bg-gradient-to-r from-rose-600 to-pink-600 hover:from-rose-500 hover:to-pink-500 text-white shadow-rose-600/30 hover:scale-[1.02] cursor-pointer'
                                    : 'bg-slate-700 text-slate-400 cursor-not-allowed opacity-60'"
                                class="py-4 px-6 rounded-2xl font-black text-sm tracking-wide transition-all shadow-lg flex items-center justify-center gap-2 disabled:opacity-40 disabled:cursor-not-allowed">
                            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/></svg>
                            <span x-text="record.has_checked_out ? 'ALREADY CHECKED OUT' : 'CHECK OUT'"></span>
                        </button>

                    </div>

                </div>

            </div>
        @endif

    </main>

    <!-- Modal: Mandatory First-time Password Change -->
    <div x-show="showPasswordModal" x-cloak
         class="fixed inset-0 z-50 overflow-y-auto bg-slate-950/80 backdrop-blur-md flex items-center justify-center p-4">
        <div class="bg-slate-800 border border-slate-700 rounded-3xl max-w-md w-full p-6 sm:p-8 shadow-2xl space-y-5">
            <div class="text-center space-y-1.5">
                <div class="w-12 h-12 rounded-2xl bg-amber-500/20 text-amber-400 flex items-center justify-center mx-auto text-xl font-bold">
                    🔐
                </div>
                <h3 class="text-lg font-extrabold text-white">Create Personal Password</h3>
                <p class="text-xs text-slate-400">For security on shared desktops, change your default temporary password on first login.</p>
            </div>

            <div x-show="passwordError" x-cloak class="p-3 rounded-xl bg-rose-500/10 border border-rose-500/30 text-rose-300 text-xs" x-text="passwordError"></div>

            <form @submit.prevent="submitPasswordChange" class="space-y-4">
                <div x-data="{ showPwd: false }">
                    <label for="kiosk-current-password" class="block text-xs font-bold text-slate-300 mb-1">Current / Default Password</label>
                    <div class="relative">
                        <input id="kiosk-current-password"
                               :type="showPwd ? 'text' : 'password'"
                               x-model="pwdForm.current_password"
                               required
                               placeholder="Default password given by HR"
                               class="w-full pl-4 pr-10 py-2.5 rounded-xl bg-slate-900 border border-slate-700 text-white text-xs focus:outline-none focus:ring-2 focus:ring-blue-500">
                        <button type="button"
                                @click="showPwd = !showPwd"
                                :aria-label="showPwd ? 'Hide password' : 'Show password'"
                                :aria-pressed="showPwd.toString()"
                                class="absolute inset-y-0 right-0 flex items-center px-3 text-slate-400 hover:text-blue-500 focus:outline-none cursor-pointer transition-colors">
                            <svg x-show="!showPwd" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M2.062 12.348a1 1 0 0 1 0-.696 10.75 10.75 0 0 1 19.876 0 1 1 0 0 1 0 .696 10.75 10.75 0 0 1-19.876 0"/>
                                <circle cx="12" cy="12" r="3"/>
                            </svg>
                            <svg x-show="showPwd" x-cloak class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M10.733 5.076a10.744 10.744 0 0 1 11.205 6.575 1 1 0 0 1 0 .696 10.747 10.747 0 0 1-1.444 2.49"/>
                                <path d="M14.084 14.158a3 3 0 0 1-4.242-4.242"/>
                                <path d="M17.479 17.499a10.75 10.75 0 0 1-15.417-5.151 1 1 0 0 1 0-.696 10.75 10.75 0 0 1 4.446-5.143"/>
                                <path d="m2 2 20 20"/>
                            </svg>
                        </button>
                    </div>
                </div>
                <div x-data="{ showPwd: false }">
                    <label for="kiosk-new-password" class="block text-xs font-bold text-slate-300 mb-1">New Password (min 6 characters)</label>
                    <div class="relative">
                        <input id="kiosk-new-password"
                               :type="showPwd ? 'text' : 'password'"
                               x-model="pwdForm.new_password"
                               required
                               minlength="6"
                               placeholder="Choose a secure password"
                               class="w-full pl-4 pr-10 py-2.5 rounded-xl bg-slate-900 border border-slate-700 text-white text-xs focus:outline-none focus:ring-2 focus:ring-blue-500">
                        <button type="button"
                                @click="showPwd = !showPwd"
                                :aria-label="showPwd ? 'Hide password' : 'Show password'"
                                :aria-pressed="showPwd.toString()"
                                class="absolute inset-y-0 right-0 flex items-center px-3 text-slate-400 hover:text-blue-500 focus:outline-none cursor-pointer transition-colors">
                            <svg x-show="!showPwd" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M2.062 12.348a1 1 0 0 1 0-.696 10.75 10.75 0 0 1 19.876 0 1 1 0 0 1 0 .696 10.75 10.75 0 0 1-19.876 0"/>
                                <circle cx="12" cy="12" r="3"/>
                            </svg>
                            <svg x-show="showPwd" x-cloak class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M10.733 5.076a10.744 10.744 0 0 1 11.205 6.575 1 1 0 0 1 0 .696 10.747 10.747 0 0 1-1.444 2.49"/>
                                <path d="M14.084 14.158a3 3 0 0 1-4.242-4.242"/>
                                <path d="M17.479 17.499a10.75 10.75 0 0 1-15.417-5.151 1 1 0 0 1 0-.696 10.75 10.75 0 0 1 4.446-5.143"/>
                                <path d="m2 2 20 20"/>
                            </svg>
                        </button>
                    </div>
                </div>
                <div x-data="{ showPwd: false }">
                    <label for="kiosk-confirm-password" class="block text-xs font-bold text-slate-300 mb-1">Confirm New Password</label>
                    <div class="relative">
                        <input id="kiosk-confirm-password"
                               :type="showPwd ? 'text' : 'password'"
                               x-model="pwdForm.new_password_confirmation"
                               required
                               minlength="6"
                               placeholder="Re-enter password"
                               class="w-full pl-4 pr-10 py-2.5 rounded-xl bg-slate-900 border border-slate-700 text-white text-xs focus:outline-none focus:ring-2 focus:ring-blue-500">
                        <button type="button"
                                @click="showPwd = !showPwd"
                                :aria-label="showPwd ? 'Hide password' : 'Show password'"
                                :aria-pressed="showPwd.toString()"
                                class="absolute inset-y-0 right-0 flex items-center px-3 text-slate-400 hover:text-blue-500 focus:outline-none cursor-pointer transition-colors">
                            <svg x-show="!showPwd" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M2.062 12.348a1 1 0 0 1 0-.696 10.75 10.75 0 0 1 19.876 0 1 1 0 0 1 0 .696 10.75 10.75 0 0 1-19.876 0"/>
                                <circle cx="12" cy="12" r="3"/>
                            </svg>
                            <svg x-show="showPwd" x-cloak class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M10.733 5.076a10.744 10.744 0 0 1 11.205 6.575 1 1 0 0 1 0 .696 10.747 10.747 0 0 1-1.444 2.49"/>
                                <path d="M14.084 14.158a3 3 0 0 1-4.242-4.242"/>
                                <path d="M17.479 17.499a10.75 10.75 0 0 1-15.417-5.151 1 1 0 0 1 0-.696 10.75 10.75 0 0 1 4.446-5.143"/>
                                <path d="m2 2 20 20"/>
                            </svg>
                        </button>
                    </div>
                </div>
                <button type="submit" :disabled="loading"
                        class="w-full py-3 rounded-xl bg-blue-600 hover:bg-blue-500 text-white font-bold text-xs shadow-md">
                    Update Password & Proceed
                </button>
            </form>
        </div>
    </div>

    <!-- Bottom Footer -->
    <footer class="bg-slate-900 border-t border-slate-800 py-3 px-6 text-center text-xs text-slate-500">
        HighbrowHR &copy; {{ date('Y') }} — Multi-Company Centralized Attendance Kiosk
    </footer>

    <!-- Alpine.js Kiosk Controller Logic -->
    <script>
        function attendanceKiosk() {
            return {
                currentTime: '{{ $serverTime }}',
                currentDate: '{{ $serverDate }}',
                loading: false,
                errorMessage: '',
                cameraError: '',
                actionStatusText: '',

                // Real-time Attendance Record State
                record: @json($recordData),

                // Assigned Location Info
                assignedLocation: @json($locationData),

                // Geolocation State
                geoLoading: false,
                geoStatusText: 'Detecting Location...',
                geoVerified: false,
                geoError: '',
                geoCoords: null,
                geoDistance: null,

                punchResult: null,
                countdown: 0,
                countdownInterval: null,

                // Voice Announcements via Browser SpeechSynthesis API (Female Voice)
                speak(text) {
                    if (!('speechSynthesis' in window)) return;
                    try {
                        // Prevent overlapping voice announcements: cancel any ongoing speech
                        window.speechSynthesis.cancel();

                        const utterance = new SpeechSynthesisUtterance(text);
                        utterance.lang = 'en-US';
                        utterance.rate = 0.95;
                        utterance.pitch = 1.15; // Pleasant, bright feminine pitch

                        const voices = window.speechSynthesis.getVoices();
                        if (voices && voices.length > 0) {
                            const femaleKeywords = [
                                'zira', 'jenny', 'aria', 'samantha', 'victoria', 
                                'karen', 'female', 'google us english', 'hazel', 'susan', 'catherine'
                            ];

                            const englishVoices = voices.filter(v => v.lang && v.lang.startsWith('en'));

                            // 1. Prioritize known clear female voices (e.g. Zira on Windows, Jenny in Edge, Google US in Chrome, Samantha on Mac)
                            let femaleVoice = englishVoices.find(v => {
                                const lower = (v.name || '').toLowerCase();
                                return femaleKeywords.some(kw => lower.includes(kw));
                            });

                            // 2. Fallback to any voice with female keyword
                            if (!femaleVoice) {
                                femaleVoice = voices.find(v => (v.name || '').toLowerCase().includes('female'));
                            }

                            // 3. Fallback to first available English voice
                            if (!femaleVoice && englishVoices.length > 0) {
                                femaleVoice = englishVoices[0];
                            }

                            if (femaleVoice) {
                                utterance.voice = femaleVoice;
                            }
                        }

                        window.speechSynthesis.speak(utterance);
                    } catch (e) {
                        console.warn('Speech synthesis error:', e);
                    }
                },

                // Login Form
                loginForm: {
                    employee_code: '',
                    password: ''
                },

                // Password Change Modal
                showPasswordModal: false,
                passwordError: '',
                pwdForm: {
                    employee_code: '',
                    current_password: '',
                    new_password: '',
                    new_password_confirmation: ''
                },

                init() {
                    // Pre-warm SpeechSynthesis voices
                    if ('speechSynthesis' in window) {
                        window.speechSynthesis.getVoices();
                        if ('onvoiceschanged' in window.speechSynthesis) {
                            window.speechSynthesis.onvoiceschanged = () => {
                                window.speechSynthesis.getVoices();
                            };
                        }
                    }

                    // Update clock every second in IST
                    setInterval(() => {
                        const d = new Date();
                        this.currentTime = d.toLocaleTimeString('en-US', { hour: '2-digit', minute: '2-digit', second: '2-digit', hour12: true });
                    }, 1000);

                    @if ($employee)
                        this.fetchLiveLocation(false).catch(() => {});
                        this.$nextTick(() => {
                            this.startWebcam();
                        });
                    @endif
                },

                cancelCountdown() {
                    if (this.countdownInterval) {
                        clearInterval(this.countdownInterval);
                        this.countdownInterval = null;
                    }
                    this.countdown = 0;
                },

                syncRecordState(formatted) {
                    if (!formatted) return;
                    this.record.has_checked_in = Boolean(formatted.has_checked_in);
                    this.record.has_checked_out = Boolean(formatted.has_checked_out);
                    this.record.check_in_time = formatted.check_in_time || this.record.check_in_time;
                    this.record.check_out_time = formatted.check_out_time || this.record.check_out_time;
                    this.record.working_hours = formatted.working_hours || this.record.working_hours;
                    this.record.status = formatted.attendance_status || this.record.status;
                    this.record.status_label = formatted.status_label || this.record.status_label;
                },

                // Haversine Distance in meters
                calculateDistance(lat1, lon1, lat2, lon2) {
                    const R = 6371000; // meters
                    const dLat = (lat2 - lat1) * Math.PI / 180;
                    const dLon = (lon2 - lon1) * Math.PI / 180;
                    const a = Math.sin(dLat / 2) * Math.sin(dLat / 2) +
                              Math.cos(lat1 * Math.PI / 180) * Math.cos(lat2 * Math.PI / 180) *
                              Math.sin(dLon / 2) * Math.sin(dLon / 2);
                    const c = 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1 - a));
                    return R * c;
                },

                // Real-time Geolocation Fetch
                fetchLiveLocation(forcePrompt = false) {
                    this.geoLoading = true;
                    this.geoError = '';
                    this.geoStatusText = 'Requesting live GPS location...';

                    return new Promise((resolve, reject) => {
                        if (!navigator.geolocation) {
                            this.geoLoading = false;
                            this.geoStatusText = 'GPS not supported on this device/browser.';
                            this.geoError = 'Geolocation not supported.';
                            this.geoVerified = false;
                            return reject(new Error('GPS location services are not supported on this browser.'));
                        }

                        const options = {
                            enableHighAccuracy: true,
                            timeout: 10000,
                            maximumAge: forcePrompt ? 0 : 5000
                        };

                        navigator.geolocation.getCurrentPosition(
                            (pos) => {
                                this.geoLoading = false;
                                const lat = pos.coords.latitude;
                                const lng = pos.coords.longitude;
                                const accuracy = Math.round(pos.coords.accuracy);
                                this.geoCoords = { lat, lng, accuracy };

                                // Compare with assigned location geofence
                                if (this.assignedLocation && this.assignedLocation.latitude !== null && this.assignedLocation.longitude !== null) {
                                    const dist = this.calculateDistance(lat, lng, this.assignedLocation.latitude, this.assignedLocation.longitude);
                                    this.geoDistance = Math.round(dist);
                                    const allowedRadius = this.assignedLocation.radius || 100;

                                    if (dist <= allowedRadius) {
                                        this.geoVerified = true;
                                        this.geoStatusText = `Verified at ${this.assignedLocation.name} (${Math.round(dist)}m from center, ±${accuracy}m)`;
                                    } else {
                                        this.geoVerified = false;
                                        this.geoStatusText = `Outside Geofence: ${Math.round(dist)}m away from ${this.assignedLocation.name} (Limit: ${allowedRadius}m)`;
                                    }
                                } else {
                                    this.geoVerified = true;
                                    this.geoStatusText = `Live GPS Acquired (±${accuracy}m accuracy)`;
                                }

                                resolve(this.geoCoords);
                            },
                            (err) => {
                                this.geoLoading = false;
                                this.geoVerified = false;
                                let msg = 'Unable to acquire GPS location.';
                                if (err.code === err.PERMISSION_DENIED) {
                                    msg = 'Location permission denied. Please allow location access in your browser settings to verify attendance.';
                                } else if (err.code === err.POSITION_UNAVAILABLE) {
                                    msg = 'GPS location is unavailable. Please check your device location services.';
                                } else if (err.code === err.TIMEOUT) {
                                    msg = 'GPS location request timed out. Please try refreshing GPS.';
                                }
                                this.geoError = msg;
                                this.geoStatusText = msg;
                                reject(new Error(msg));
                            },
                            options
                        );
                    });
                },

                // Start Webcam
                startWebcam() {
                    this.cameraError = '';
                    const video = this.$refs.videoElement;
                    if (!video) return;

                    if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
                        this.cameraError = 'Webcam access is not supported by this browser.';
                        return;
                    }

                    navigator.mediaDevices.getUserMedia({
                        video: { width: { ideal: 640 }, height: { ideal: 480 }, facingMode: 'user' },
                        audio: false
                    })
                    .then((stream) => {
                        video.srcObject = stream;
                    })
                    .catch((err) => {
                        this.cameraError = 'Webcam permission denied or no camera device found on this desktop.';
                    });
                },

                // Submit Login
                async submitLogin() {
                    this.loading = true;
                    this.errorMessage = '';

                    try {
                        const res = await fetch("{{ route('attendance.kiosk.authenticate') }}", {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'X-CSRF-TOKEN': '{{ csrf_token() }}'
                            },
                            body: JSON.stringify(this.loginForm)
                        });

                        const data = await res.json();
                        this.loading = false;

                        if (!res.ok || !data.success) {
                            this.errorMessage = data.message || 'Authentication failed.';
                            return;
                        }

                        if (data.must_change_password) {
                            this.pwdForm.employee_code = data.employee_code;
                            this.pwdForm.current_password = this.loginForm.password;
                            this.showPasswordModal = true;
                            return;
                        }

                        window.location.reload();
                    } catch (e) {
                        this.loading = false;
                        this.errorMessage = 'Network error while contacting attendance server.';
                    }
                },

                // Submit Password Change
                async submitPasswordChange() {
                    this.loading = true;
                    this.passwordError = '';

                    try {
                        const res = await fetch("{{ route('attendance.kiosk.change_password') }}", {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'X-CSRF-TOKEN': '{{ csrf_token() }}'
                            },
                            body: JSON.stringify(this.pwdForm)
                        });

                        const data = await res.json();
                        this.loading = false;

                        if (!res.ok || !data.success) {
                            this.passwordError = data.message || 'Password update failed.';
                            return;
                        }

                        this.showPasswordModal = false;
                        window.location.reload();
                    } catch (e) {
                        this.loading = false;
                        this.passwordError = 'Network error during password update.';
                    }
                },

                // Capture Face Frame & Submit Attendance Punch
                async captureAndPunch(punchType) {
                    this.punchResult = null;
                    this.loading = true;
                    this.actionStatusText = 'Obtaining real-time GPS location...';

                    // 1. Fetch fresh live GPS location
                    let liveLocation = null;
                    try {
                        liveLocation = await this.fetchLiveLocation(true);
                    } catch (locErr) {
                        this.loading = false;
                        this.actionStatusText = '';
                        this.punchResult = {
                            success: false,
                            message: locErr.message || 'Location verification is required to mark attendance. Please enable location permissions.'
                        };
                        this.speak('Please try again.');
                        return;
                    }

                    // 2. Check webcam availability
                    const video = this.$refs.videoElement;
                    const canvas = this.$refs.canvasElement;

                    if (!video || !canvas) {
                        this.loading = false;
                        this.actionStatusText = '';
                        this.punchResult = { success: false, message: 'Webcam element not initialized.' };
                        return;
                    }

                    const ctx = canvas.getContext('2d');
                    ctx.drawImage(video, 0, 0, canvas.width, canvas.height);
                    const photoBase64 = canvas.toDataURL('image/jpeg', 0.85);
                    this.actionStatusText = 'Verifying face biometrics...';

                    // 3. Submit Punch with Biometric Face Matching
                    try {
                        const payload = {
                            punch_type: punchType,
                            latitude: liveLocation.lat,
                            longitude: liveLocation.lng,
                            photo_base64: photoBase64
                        };

                        const res = await fetch("{{ route('attendance.kiosk.punch') }}", {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'X-CSRF-TOKEN': '{{ csrf_token() }}'
                            },
                            body: JSON.stringify(payload)
                        });

                        let data;
                        try {
                            data = await res.json();
                        } catch (parseErr) {
                            data = {
                                success: false,
                                message: `Server returned HTTP ${res.status} error. Please check server logs or retry.`
                            };
                        }

                        this.loading = false;
                        this.actionStatusText = '';

                        if (data.success) {
                            if (!data.message || !data.message.includes('Face verified')) {
                                data.message = 'Face verified successfully. ' + (data.message || '');
                            }
                            this.speak('Thank you.');
                        } else {
                            this.speak('Please try again.');
                        }

                        this.punchResult = data;

                        // Immediately sync state whether 200 or 422
                        if (data.record_formatted) {
                            this.syncRecordState(data.record_formatted);
                        }

                        if (data.success) {
                            // Start auto-logout timer for next employee in queue (max 5s)
                            this.countdown = 5;
                            if (this.countdownInterval) clearInterval(this.countdownInterval);
                            this.countdownInterval = setInterval(() => {
                                this.countdown--;
                                if (this.countdown <= 0) {
                                    clearInterval(this.countdownInterval);
                                    window.location.href = "{{ route('attendance.kiosk.logout') }}";
                                }
                            }, 1000);
                        }
                    } catch (err) {
                        this.loading = false;
                        this.actionStatusText = '';
                        this.punchResult = {
                            success: false,
                            message: err.message || 'Network error while recording attendance punch. Please try again.'
                        };
                        this.speak('Please try again.');
                    }
                }
            };
        }
    </script>
</body>
</html>
