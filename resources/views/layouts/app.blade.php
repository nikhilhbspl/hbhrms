<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full bg-slate-50">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ config('app.name', 'HighbrowHR') }} — Candidate Onboarding & HRMS</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    
    <!-- Alpine.js -->
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.14.8/dist/cdn.min.js"></script>
    
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    
    <style>
        body { font-family: 'Plus Jakarta Sans', system-ui, -apple-system, sans-serif; }
        [x-cloak] { display: none !important; }
    </style>
</head>
<body class="h-full text-slate-800 antialiased bg-slate-50 flex overflow-hidden" 
      x-data="{ 
          sidebarOpen: true, 
          mobileSidebarOpen: false,
          toggleSidebar() {
              if (window.innerWidth >= 1024) {
                  this.sidebarOpen = !this.sidebarOpen;
              } else {
                  this.mobileSidebarOpen = !this.mobileSidebarOpen;
              }
          }
      }">

    <!-- Mobile Sidebar Backdrop -->
    <div x-show="mobileSidebarOpen" 
         x-transition:enter="transition-opacity ease-linear duration-300"
         x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100"
         x-transition:leave="transition-opacity ease-linear duration-300"
         x-transition:leave-start="opacity-100"
         x-transition:leave-end="opacity-0"
         class="fixed inset-0 z-40 bg-slate-900/60 backdrop-blur-xs lg:hidden" 
         @click="mobileSidebarOpen = false" x-cloak>
    </div>

    <!-- LEFTBAR / SIDEBAR -->
    <aside class="fixed inset-y-0 left-0 z-50 flex flex-col bg-white border-r border-slate-200 transition-all duration-200 ease-in-out lg:static flex-shrink-0 shadow-xs"
           :class="{
               'translate-x-0 w-64': mobileSidebarOpen,
               '-translate-x-full': !mobileSidebarOpen && window.innerWidth < 1024,
               'lg:w-64 lg:flex': sidebarOpen,
               'lg:hidden': !sidebarOpen
           }">

        <!-- Sidebar Brand Header -->
        <div class="h-16 flex items-center justify-between px-5 border-b border-slate-100">
            <a href="{{ route('dashboard') }}" class="flex items-center gap-2.5 overflow-hidden group">
                <img src="{{ asset('images/logo.png') }}" alt="Highbrow Technosoft" class="h-9 w-auto object-contain flex-shrink-0 group-hover:scale-105 transition-transform">
                <div>
                    <span class="text-base font-extrabold tracking-tight text-slate-900 block leading-tight">
                        Highbrow<span class="text-blue-600">HR</span>
                    </span>
                    <span class="text-[10px] text-slate-400 font-bold block uppercase tracking-wider">Candidate Onboarding</span>
                </div>
            </a>

            <!-- Close button for mobile -->
            <button @click="mobileSidebarOpen = false" class="lg:hidden text-slate-400 hover:text-slate-600">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>

        @php
            $isHrManager = auth()->check() && auth()->user()->role === 'hr_manager';
        @endphp

        <!-- Search Input (Only for non-HR Manager roles) -->
        @if (! $isHrManager)
            <div class="p-4 border-b border-slate-100">
                <div class="relative">
                    <input type="text" placeholder="Search Here..." 
                           class="w-full pl-8 pr-3 py-1.5 text-xs rounded-xl bg-slate-50 border border-slate-200 focus:outline-hidden focus:ring-2 focus:ring-blue-500 text-slate-800">
                    <svg class="w-3.5 h-3.5 text-slate-400 absolute left-2.5 top-2.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                    </svg>
                </div>
            </div>
        @endif

        <!-- Sidebar Navigation Menu Items -->
        <nav class="flex-1 overflow-y-auto p-3 space-y-1.5 text-xs font-semibold">
            
            @if ($isHrManager)
                <!-- ========================================================================= -->
                <!-- HR MANAGER SIDEBAR: EXACTLY TWO MENU OPTIONS: 1. Dashboard, 2. Onboarding -->
                <!-- ========================================================================= -->

                <!-- 1. Dashboard -->
                <a href="{{ route('dashboard') }}" 
                   class="flex items-center gap-3 px-3.5 py-3 rounded-xl transition-all {{ request()->routeIs('dashboard') && !request()->routeIs('onboarding.*') ? 'bg-blue-600 text-white shadow-sm shadow-blue-500/20 font-bold' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}">
                    <svg class="w-5 h-5 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/>
                    </svg>
                    <span class="text-sm">Dashboard</span>
                </a>

                @if (auth()->user()->isTenantAdmin() && auth()->user()->tenant?->allow_multiple_companies)
                    <a href="{{ route('tenant.companies.index') }}" class="flex items-center gap-3 px-3.5 py-3 rounded-xl text-slate-600 hover:bg-slate-100 hover:text-slate-900 transition-all {{ request()->routeIs('tenant.companies.*') ? 'bg-blue-600 text-white font-bold' : '' }}">
                        <span class="text-base">🏢</span>
                        <span class="text-sm">Company Management</span>
                    </a>
                @endif

                <!-- 2. Onboarding -->
                @can('onboarding.view')
                    <a href="{{ route('onboarding.index') }}" 
                       class="flex items-center gap-3 px-3.5 py-3 rounded-xl transition-all {{ request()->routeIs('onboarding.*') ? 'bg-blue-600 text-white shadow-sm shadow-blue-500/20 font-bold' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}">
                        <svg class="w-5 h-5 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z"/>
                        </svg>
                        <span class="text-sm">Onboarding</span>
                    </a>
                @endcan

                <!-- 3. Employee -->
                @can('employees.view')
                    <a href="{{ route('employees.index') }}" 
                       class="flex items-center gap-3 px-3.5 py-3 rounded-xl transition-all {{ request()->routeIs('employees.*') ? 'bg-blue-600 text-white shadow-sm shadow-blue-500/20 font-bold' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}">
                        <svg class="w-5 h-5 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z" />
                        </svg>
                        <span class="text-sm">Employee</span>
                    </a>
                @endcan

                <!-- 4. Attendance (Collapsible) -->
                @canany(['attendance.view', 'attendance.view_all'])
                    <div x-data="{ open: {{ request()->routeIs('attendance.*') ? 'true' : 'false' }} }" class="space-y-1">
                        <button type="button"
                                @click="open = !open"
                                class="w-full flex items-center justify-between px-3.5 py-3 rounded-xl transition-all cursor-pointer {{ request()->routeIs('attendance.*') ? 'bg-blue-50 text-blue-700 font-bold' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}">
                            <div class="flex items-center gap-3">
                                <svg class="w-5 h-5 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                                </svg>
                                <span class="text-sm">Attendance</span>
                            </div>
                            <svg class="w-3.5 h-3.5 text-slate-400 transition-transform duration-200 flex-shrink-0"
                                 :class="open ? 'rotate-180 text-blue-600' : ''"
                                 fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                            </svg>
                        </button>
                        
                        <!-- Submenu -->
                        <div x-show="open" 
                             x-cloak
                             x-transition:enter="transition ease-out duration-200"
                             x-transition:enter-start="opacity-0 -translate-y-1"
                             x-transition:enter-end="opacity-100 translate-y-0"
                             x-transition:leave="transition ease-in duration-150"
                             x-transition:leave-start="opacity-100 translate-y-0"
                             x-transition:leave-end="opacity-0 -translate-y-1"
                             class="ml-4 pl-3 py-1 space-y-1 border-l-2 border-slate-100">
                            
                            <a href="{{ route('attendance.dashboard') }}" 
                               class="flex items-center gap-2.5 px-3 py-2 rounded-lg transition-colors {{ request()->routeIs('attendance.dashboard') || request()->routeIs('attendance.records.*') ? 'bg-blue-600 text-white shadow-xs font-bold' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}">
                                <svg class="w-3.5 h-3.5 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z" />
                                </svg>
                                <span>Daily Attendance</span>
                            </a>

                            @can('attendance.shift.manage')
                                <a href="{{ route('attendance.shifts.index') }}" 
                                   class="flex items-center gap-2.5 px-3 py-2 rounded-lg transition-colors {{ request()->routeIs('attendance.shifts.*') ? 'bg-blue-600 text-white shadow-xs font-bold' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}">
                                    <svg class="w-3.5 h-3.5 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                                    </svg>
                                    <span>Shifts & Rosters</span>
                                </a>
                            @endcan

                            @can('attendance.location.manage')
                                <a href="{{ route('attendance.locations.index') }}" 
                                   class="flex items-center gap-2.5 px-3 py-2 rounded-lg transition-colors {{ request()->routeIs('attendance.locations.*') ? 'bg-blue-600 text-white shadow-xs font-bold' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}">
                                    <svg class="w-3.5 h-3.5 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" />
                                    </svg>
                                    <span>Locations & Shops</span>
                                </a>
                            @endcan

                            @can('attendance.export')
                                <a href="{{ route('attendance.reports.monthly') }}" 
                                   class="flex items-center gap-2.5 px-3 py-2 rounded-lg transition-colors {{ request()->routeIs('attendance.reports.*') ? 'bg-blue-600 text-white shadow-xs font-bold' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}">
                                    <svg class="w-3.5 h-3.5 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                                    </svg>
                                    <span>Salary Register</span>
                                </a>
                            @endcan

                            @can('attendance.adjust')
                                <a href="{{ route('attendance.adjustments.index') }}" 
                                   class="flex items-center gap-2.5 px-3 py-2 rounded-lg transition-colors {{ request()->routeIs('attendance.adjustments.*') ? 'bg-blue-600 text-white shadow-xs font-bold' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}">
                                    <svg class="w-3.5 h-3.5 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                                    </svg>
                                    <span>Audit Adjustments</span>
                                </a>
                            @endcan

                            <a href="{{ route('attendance.kiosk') }}" target="_blank"
                               class="flex items-center justify-between gap-2 px-3 py-2 rounded-lg text-emerald-700 bg-emerald-50 hover:bg-emerald-100 transition-colors font-semibold">
                                <div class="flex items-center gap-2">
                                    <span class="text-xs">📷</span>
                                    <span>Launch Kiosk</span>
                                </div>
                                <span class="text-[9px] bg-emerald-200 text-emerald-900 font-bold px-1.5 py-0.5 rounded">NEW</span>
                            </a>
                        </div>
                    </div>
                @endcan

                <!-- 5. Daily Status Report (DSR) for HR Manager -->
                @include('layouts.partials.dsr_sidebar', ['variant' => 'hr'])

            @else
                <!-- FULL NAVIGATION FOR SUPER ADMIN & COMPANY ADMIN -->

                <!-- Dashboard -->
                <a href="{{ route('dashboard') }}" 
                   class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl transition-colors {{ request()->routeIs('dashboard') && !request()->routeIs('onboarding.*') ? 'bg-blue-600 text-white shadow-sm shadow-blue-500/20' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}">
                    <svg class="w-4 h-4 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/></svg>
                    <span>Dashboard</span>
                </a>

                @if (auth()->user()->isTenantAdmin() && auth()->user()->tenant?->allow_multiple_companies)
                    <a href="{{ route('tenant.companies.index') }}" class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl transition-colors {{ request()->routeIs('tenant.companies.*') ? 'bg-blue-600 text-white shadow-sm shadow-blue-500/20 font-bold' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}">
                        <span class="text-base">🏢</span>
                        <span>Company Management</span>
                    </a>
                @endif

                <!-- Onboarding -->
                @can('onboarding.view')
                    <a href="{{ route('onboarding.index') }}" 
                       class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl transition-colors {{ request()->routeIs('onboarding.*') ? 'bg-blue-600 text-white shadow-sm shadow-blue-500/20' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}">
                        <svg class="w-4 h-4 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z"/></svg>
                        <span>Onboarding</span>
                    </a>
                @endcan

                <!-- Employee Management -->
                @can('employees.view')
                    <a href="{{ route('employees.index') }}" 
                       class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl transition-colors {{ request()->routeIs('employees.*') ? 'bg-blue-600 text-white shadow-sm shadow-blue-500/20 font-bold' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}">
                        <svg class="w-4 h-4 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z" />
                        </svg>
                        <span>Employee</span>
                    </a>
                @endcan

                <!-- Attendance Management (Collapsible) -->
                @canany(['attendance.view', 'attendance.view_all'])
                    <div x-data="{ open: {{ request()->routeIs('attendance.*') ? 'true' : 'false' }} }" class="space-y-1">
                        <button type="button"
                                @click="open = !open"
                                class="w-full flex items-center justify-between px-3.5 py-2.5 rounded-xl transition-colors cursor-pointer {{ request()->routeIs('attendance.*') ? 'bg-blue-50 text-blue-700 font-bold' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}">
                            <div class="flex items-center gap-3">
                                <svg class="w-4 h-4 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                                </svg>
                                <span>Attendance</span>
                            </div>
                            <svg class="w-3.5 h-3.5 text-slate-400 transition-transform duration-200 flex-shrink-0"
                                 :class="open ? 'rotate-180 text-blue-600' : ''"
                                 fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                            </svg>
                        </button>
                        
                        <!-- Submenu -->
                        <div x-show="open" 
                             x-cloak
                             x-transition:enter="transition ease-out duration-200"
                             x-transition:enter-start="opacity-0 -translate-y-1"
                             x-transition:enter-end="opacity-100 translate-y-0"
                             x-transition:leave="transition ease-in duration-150"
                             x-transition:leave-start="opacity-100 translate-y-0"
                             x-transition:leave-end="opacity-0 -translate-y-1"
                             class="ml-4 pl-3 py-1 space-y-1 border-l-2 border-slate-100">
                            
                            <!-- Daily Attendance Dashboard -->
                            <a href="{{ route('attendance.dashboard') }}" 
                               class="flex items-center gap-2.5 px-3 py-2 rounded-lg transition-colors {{ request()->routeIs('attendance.dashboard') || request()->routeIs('attendance.records.*') ? 'bg-blue-600 text-white shadow-xs font-bold' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}">
                                <svg class="w-3.5 h-3.5 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z" />
                                </svg>
                                <span>Daily Attendance</span>
                            </a>

                            <!-- Shifts & Rosters -->
                            @can('attendance.shift.manage')
                                <a href="{{ route('attendance.shifts.index') }}" 
                                   class="flex items-center gap-2.5 px-3 py-2 rounded-lg transition-colors {{ request()->routeIs('attendance.shifts.*') ? 'bg-blue-600 text-white shadow-xs font-bold' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}">
                                    <svg class="w-3.5 h-3.5 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                                    </svg>
                                    <span>Shifts & Rosters</span>
                                </a>
                            @endcan

                            <!-- Locations & Geofencing -->
                            @can('attendance.location.manage')
                                <a href="{{ route('attendance.locations.index') }}" 
                                   class="flex items-center gap-2.5 px-3 py-2 rounded-lg transition-colors {{ request()->routeIs('attendance.locations.*') ? 'bg-blue-600 text-white shadow-xs font-bold' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}">
                                    <svg class="w-3.5 h-3.5 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" />
                                    </svg>
                                    <span>Locations & Shops</span>
                                </a>
                            @endcan

                            <!-- Monthly Salary Calculation Report -->
                            @can('attendance.export')
                                <a href="{{ route('attendance.reports.monthly') }}" 
                                   class="flex items-center gap-2.5 px-3 py-2 rounded-lg transition-colors {{ request()->routeIs('attendance.reports.*') ? 'bg-blue-600 text-white shadow-xs font-bold' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}">
                                    <svg class="w-3.5 h-3.5 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                                    </svg>
                                    <span>Salary Register</span>
                                </a>
                            @endcan

                            <!-- Manual Punch Adjustments Audit -->
                            @can('attendance.adjust')
                                <a href="{{ route('attendance.adjustments.index') }}" 
                                   class="flex items-center gap-2.5 px-3 py-2 rounded-lg transition-colors {{ request()->routeIs('attendance.adjustments.*') ? 'bg-blue-600 text-white shadow-xs font-bold' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}">
                                    <svg class="w-3.5 h-3.5 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                                    </svg>
                                    <span>Audit Adjustments</span>
                                </a>
                            @endcan

                            <!-- Launch Kiosk Station -->
                            <a href="{{ route('attendance.kiosk') }}" target="_blank"
                               class="flex items-center justify-between gap-2 px-3 py-2 rounded-lg text-emerald-700 bg-emerald-50 hover:bg-emerald-100 transition-colors font-semibold">
                                <div class="flex items-center gap-2">
                                    <span class="text-xs">📷</span>
                                    <span>Launch Kiosk</span>
                                </div>
                                <span class="text-[9px] bg-emerald-200 text-emerald-900 font-bold px-1.5 py-0.5 rounded">NEW</span>
                            </a>
                        </div>
                    </div>
                @endcan

                <!-- Daily Status Report (DSR) -->
                @include('layouts.partials.dsr_sidebar', ['variant' => 'default'])

                <!-- User Management (Collapsible) -->
                @can('users.view')
                    <div x-data="{ open: {{ request()->routeIs('users.*') ? 'true' : 'false' }} }" class="space-y-1">
                        <button type="button"
                                @click="open = !open"
                                class="w-full flex items-center justify-between px-3.5 py-2.5 rounded-xl transition-colors cursor-pointer {{ request()->routeIs('users.*') ? 'bg-blue-50 text-blue-700 font-bold' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}">
                            <div class="flex items-center gap-3">
                                <svg class="w-4 h-4 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z" />
                                </svg>
                                <span>User Management</span>
                            </div>
                            <svg class="w-3.5 h-3.5 text-slate-400 transition-transform duration-200 flex-shrink-0"
                                 :class="open ? 'rotate-180 text-blue-600' : ''"
                                 fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                            </svg>
                        </button>
                        
                        <!-- Submenu -->
                        <div x-show="open" 
                             x-cloak
                             x-transition:enter="transition ease-out duration-200"
                             x-transition:enter-start="opacity-0 -translate-y-1"
                             x-transition:enter-end="opacity-100 translate-y-0"
                             x-transition:leave="transition ease-in duration-150"
                             x-transition:leave-start="opacity-100 translate-y-0"
                             x-transition:leave-end="opacity-0 -translate-y-1"
                             class="ml-4 pl-3 py-1 space-y-1 border-l-2 border-slate-100">
                            <a href="{{ route('users.index') }}" 
                               class="flex items-center gap-2.5 px-3 py-2 rounded-lg transition-colors {{ request()->routeIs('users.*') ? 'bg-blue-600 text-white shadow-xs font-bold' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}">
                                <svg class="w-3.5 h-3.5 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                                </svg>
                                <span>User Master</span>
                            </a>
                        </div>
                    </div>
                @endcan

                <!-- Role Management (Collapsible) -->
                @can('roles.view')
                    <div x-data="{ open: {{ request()->routeIs('roles.*') || request()->routeIs('permissions.*') ? 'true' : 'false' }} }" class="space-y-1">
                        <button type="button"
                                @click="open = !open"
                                class="w-full flex items-center justify-between px-3.5 py-2.5 rounded-xl transition-colors cursor-pointer {{ request()->routeIs('roles.*') || request()->routeIs('permissions.*') ? 'bg-blue-50 text-blue-700 font-bold' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}">
                            <div class="flex items-center gap-3">
                                <svg class="w-4 h-4 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" />
                                </svg>
                                <span>Role Management</span>
                            </div>
                            <svg class="w-3.5 h-3.5 text-slate-400 transition-transform duration-200 flex-shrink-0"
                                 :class="open ? 'rotate-180 text-blue-600' : ''"
                                 fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                            </svg>
                        </button>
                        
                        <!-- Submenu -->
                        <div x-show="open" 
                             x-cloak
                             x-transition:enter="transition ease-out duration-200"
                             x-transition:enter-start="opacity-0 -translate-y-1"
                             x-transition:enter-end="opacity-100 translate-y-0"
                             x-transition:leave="transition ease-in duration-150"
                             x-transition:leave-start="opacity-100 translate-y-0"
                             x-transition:leave-end="opacity-0 -translate-y-1"
                             class="ml-4 pl-3 py-1 space-y-1 border-l-2 border-slate-100">
                            <a href="{{ route('roles.index') }}" 
                               class="flex items-center gap-2.5 px-3 py-2 rounded-lg transition-colors {{ request()->routeIs('roles.*') ? 'bg-blue-600 text-white shadow-xs font-bold' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}">
                                <svg class="w-3.5 h-3.5 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" />
                                </svg>
                                <span>Role Master</span>
                            </a>
                            <a href="{{ route('permissions.index') }}" 
                               class="flex items-center gap-2.5 px-3 py-2 rounded-lg transition-colors {{ request()->routeIs('permissions.*') ? 'bg-blue-600 text-white shadow-xs font-bold' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}">
                                <svg class="w-3.5 h-3.5 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z" />
                                </svg>
                                <span>Permission Management</span>
                            </a>
                        </div>
                    </div>
                @endcan

                <!-- Department Management (Collapsible) -->
                @can('departments.view')
                    <div x-data="{ open: {{ request()->routeIs('departments.*') ? 'true' : 'false' }} }" class="space-y-1">
                        <button type="button"
                                @click="open = !open"
                                class="w-full flex items-center justify-between px-3.5 py-2.5 rounded-xl transition-colors cursor-pointer {{ request()->routeIs('departments.*') ? 'bg-blue-50 text-blue-700 font-bold' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}">
                            <div class="flex items-center gap-3">
                                <svg class="w-4 h-4 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" />
                                </svg>
                                <span>Department Management</span>
                            </div>
                            <svg class="w-3.5 h-3.5 text-slate-400 transition-transform duration-200 flex-shrink-0"
                                 :class="open ? 'rotate-180 text-blue-600' : ''"
                                 fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                            </svg>
                        </button>
                        
                        <!-- Submenu -->
                        <div x-show="open" 
                             x-cloak
                             x-transition:enter="transition ease-out duration-200"
                             x-transition:enter-start="opacity-0 -translate-y-1"
                             x-transition:enter-end="opacity-100 translate-y-0"
                             x-transition:leave="transition ease-in duration-150"
                             x-transition:leave-start="opacity-100 translate-y-0"
                             x-transition:leave-end="opacity-0 -translate-y-1"
                             class="ml-4 pl-3 py-1 space-y-1 border-l-2 border-slate-100">
                            <a href="{{ route('departments.index') }}" 
                               class="flex items-center gap-2.5 px-3 py-2 rounded-lg transition-colors {{ request()->routeIs('departments.*') ? 'bg-blue-600 text-white shadow-xs font-bold' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}">
                                <svg class="w-3.5 h-3.5 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" />
                                </svg>
                                <span>Department Master</span>
                            </a>
                        </div>
                    </div>
                @endcan

                <!-- Super Admin Console -->
                @if (auth()->check() && auth()->user()->isSuperAdmin())
                    <div class="pt-4 pb-1 px-3 text-[10px] font-bold text-slate-400 uppercase tracking-wider">
                        Platform Administration
                    </div>
                    <a href="{{ route('superadmin.index') }}" 
                       class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl bg-purple-50 text-purple-700 hover:bg-purple-100 transition-colors border border-purple-200">
                        <span class="text-xs flex-shrink-0">👑</span>
                        <span class="font-bold">Super Admin Console</span>
                    </a>
                @endif
            @endif

        </nav>

        <!-- Sidebar Footer / Logout -->
        <div class="p-3 border-t border-slate-100">
            <a href="{{ route('logout') }}" 
               class="flex items-center gap-3 px-3.5 py-2 rounded-xl text-rose-600 hover:bg-rose-50 font-semibold text-xs transition-colors">
                <svg class="w-4 h-4 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/></svg>
                <span>Sign Out</span>
            </a>
        </div>
    </aside>

    <!-- RIGHT MAIN CONTENT WRAPPER -->
    <div class="flex-1 flex flex-col min-w-0 overflow-y-auto">

        <!-- TOP BAR with HAMBURGER BUTTON -->
        <header class="bg-white border-b border-slate-200 sticky top-0 z-30 shadow-xs min-h-[72px] sm:h-20 flex items-center justify-between px-6 sm:px-8 lg:px-10">
            
            <!-- Left Side: Hamburger Button & Page Info -->
            <div class="flex items-center gap-4 sm:gap-5">
                
                <!-- HAMBURGER BUTTON (Desktop & Mobile toggle) -->
                <button @click="toggleSidebar()" 
                        title="Toggle Sidebar"
                        class="p-2.5 rounded-xl text-slate-600 hover:text-slate-900 hover:bg-slate-100 border border-slate-200/80 transition-all focus:outline-hidden focus:ring-2 focus:ring-blue-500 shadow-xs cursor-pointer">
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5" />
                    </svg>
                </button>

                <div class="hidden sm:block">
                    <span class="text-xs font-bold text-slate-900">
                        {{ $isHrManager ? 'Employee Onboarding & Verification Portal' : 'HighbrowHR Candidate Pipeline' }}
                    </span>
                    <span class="text-[11px] text-slate-400 block -mt-0.5 font-medium">
                        {{ auth()->user()?->tenant?->name ?? 'HighbrowHR' }} &bull; {{ $activeCompanyName ?? auth()->user()?->company?->name ?? 'Workspace' }}
                    </span>
                </div>
            </div>

            <!-- Right Side: Links, Switcher & User Profile -->
            <div class="flex items-center gap-3.5 sm:gap-4">
                @if ($tenantCompanies->count() > 1)
                    <details class="relative">
                        <summary class="list-none flex items-center gap-2 max-w-56 cursor-pointer rounded-xl border border-blue-200 bg-blue-50 px-3 py-2 text-xs font-bold text-blue-800 hover:bg-blue-100">
                            <span class="truncate">{{ $activeCompanyName ?? 'All Companies' }}</span>
                            <svg class="h-3.5 w-3.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="m19 9-7 7-7-7"/></svg>
                        </summary>
                        <div class="absolute right-0 mt-2 w-64 rounded-2xl border border-slate-200 bg-white p-2 shadow-xl">
                            <p class="px-3 py-2 text-[10px] font-bold uppercase tracking-wider text-slate-400">Company scope</p>
                            <form method="POST" action="{{ route('tenant.companies.switch_all') }}">
                                @csrf
                                <button type="submit" class="flex w-full items-center justify-between rounded-xl px-3 py-2.5 text-left text-xs font-semibold {{ $activeCompanyId === null ? 'bg-blue-50 text-blue-700' : 'text-slate-700 hover:bg-slate-50' }}">
                                    <span class="truncate">All Companies (Consolidated)</span>
                                    @if ($activeCompanyId === null)<span class="ml-2 text-[9px] uppercase tracking-wide text-blue-600">Active</span>@endif
                                </button>
                            </form>
                            @foreach ($tenantCompanies as $tenantCompany)
                                <form method="POST" action="{{ route('tenant.companies.switch', $tenantCompany) }}">
                                    @csrf
                                    <button type="submit" class="flex w-full items-center justify-between rounded-xl px-3 py-2.5 text-left text-xs font-semibold {{ (int) $activeCompanyId === (int) $tenantCompany->id ? 'bg-blue-50 text-blue-700' : 'text-slate-700 hover:bg-slate-50' }}">
                                        <span class="truncate">{{ $tenantCompany->name }}</span>
                                        @if ($tenantCompany->is_default)<span class="ml-2 text-[9px] uppercase tracking-wide text-slate-400">Default</span>@endif
                                    </button>
                                </form>
                            @endforeach
                            @if (auth()->user()->isTenantAdmin())
                                <a href="{{ route('tenant.companies.index') }}" class="mt-1 block border-t border-slate-100 px-3 py-2.5 text-xs font-bold text-blue-700 hover:bg-slate-50">Manage companies</a>
                            @endif
                        </div>
                    </details>
                @endif

                @if (auth()->check() && auth()->user()->isSuperAdmin())
                    <a href="{{ route('superadmin.index') }}" class="hidden sm:flex items-center gap-1.5 px-3.5 py-2 rounded-xl text-xs font-bold bg-purple-50 text-purple-700 hover:bg-purple-100 border border-purple-200 shadow-xs transition-all">
                        <span>👑 Super Admin</span>
                    </a>
                @endif

                <div class="flex items-center gap-3 pl-4 sm:pl-5 border-l border-slate-200">
                    <div class="w-8 h-8 rounded-full bg-blue-600 text-white font-bold text-xs flex items-center justify-center ring-2 ring-blue-500/20 flex-shrink-0">
                        {{ auth()->check() ? strtoupper(substr(auth()->user()->name, 0, 2)) : 'HR' }}
                    </div>
                    <div class="hidden md:block text-left">
                        <div class="text-xs font-bold text-slate-800 leading-tight">
                            {{ auth()->check() ? auth()->user()->name : 'HR Manager' }}
                        </div>
                        <div class="text-[10px] text-slate-400 font-medium leading-tight mt-0.5">
                            {{ auth()->check() ? ucfirst(str_replace('_', ' ', auth()->user()->role)) : 'HR Manager' }}
                        </div>
                    </div>
                    <a href="{{ route('logout') }}" title="Sign Out" class="ml-1 p-2 rounded-xl text-slate-400 hover:text-rose-600 hover:bg-rose-50 border border-transparent hover:border-rose-100 transition-all flex items-center justify-center">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/></svg>
                    </a>
                </div>
            </div>
        </header>

        <!-- Flash Notifications -->
        @if (session('success'))
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 mt-4 w-full">
                <div class="p-4 rounded-xl bg-emerald-50 border border-emerald-200 flex items-center justify-between text-emerald-800 shadow-sm" x-data="{ show: true }" x-show="show">
                    <div class="flex items-center gap-3 text-xs font-medium">
                        <span class="text-base font-bold text-emerald-600">✓</span>
                        <span>{{ session('success') }}</span>
                    </div>
                    <button @click="show = false" class="text-emerald-500 hover:text-emerald-700 font-bold">&times;</button>
                </div>
            </div>
        @endif

        @if (session('info'))
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 mt-4 w-full">
                <div class="p-4 rounded-xl bg-blue-50 border border-blue-200 flex items-center justify-between text-blue-800 shadow-sm" x-data="{ show: true }" x-show="show">
                    <span class="text-xs font-medium">{{ session('info') }}</span>
                    <button @click="show = false" class="text-blue-500 hover:text-blue-700 font-bold">&times;</button>
                </div>
            </div>
        @endif

        @if (session('error'))
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 mt-4 w-full">
                <div class="p-4 rounded-xl bg-rose-50 border border-rose-200 flex items-center justify-between text-rose-800 shadow-sm" x-data="{ show: true }" x-show="show">
                    <span class="text-xs font-medium">{{ session('error') }}</span>
                    <button @click="show = false" class="text-rose-500 hover:text-rose-700 font-bold">&times;</button>
                </div>
            </div>
        @endif

        <!-- Main Body Content -->
        <main class="flex-1 py-8 px-6 sm:px-8 lg:px-10">
            @yield('content')
        </main>

        <!-- Footer -->
        <footer class="bg-white border-t border-slate-200 py-3.5 px-6 text-xs text-slate-400 flex items-center justify-between">
            <span>HighbrowHR &copy; {{ date('Y') }} — Multi-Company Onboarding Module (SAPARITO HOSPITALITY SERVICES & aRIPL)</span>
            <div class="flex items-center gap-2 text-slate-500 font-medium">
                <span>Developed by Highbrow Technosoft Pvt Ltd</span>
            </div>
        </footer>

    </div>

</body>
</html>
