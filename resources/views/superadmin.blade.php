<!DOCTYPE html>
<html lang="en" class="h-full bg-slate-50">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Super Admin Console — HighbrowHR SaaS Platform</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.14.8/dist/cdn.min.js"></script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        body { font-family: 'Plus Jakarta Sans', system-ui, -apple-system, sans-serif; }
    </style>
</head>
<body class="h-full text-slate-800 antialiased flex bg-slate-50 overflow-hidden" 
      x-data="{ 
          sidebarOpen: true, 
          mobileSidebarOpen: false,
          newTenantModal: false,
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

    <!-- SUPER ADMIN LEFTBAR / SIDEBAR (Ultra-Premium Light / Off-White) -->
    <aside class="fixed inset-y-0 left-0 z-50 flex flex-col bg-white border-r border-slate-200 transition-all duration-200 ease-in-out lg:static flex-shrink-0 shadow-xs"
           :class="{
               'translate-x-0 w-64': mobileSidebarOpen,
               '-translate-x-full': !mobileSidebarOpen && window.innerWidth < 1024,
               'lg:w-64 lg:flex': sidebarOpen,
               'lg:hidden': !sidebarOpen
           }">

        <!-- Super Admin Brand Header -->
        <div class="h-16 flex items-center justify-between px-5 border-b border-slate-100">
            <a href="{{ route('superadmin.index') }}" class="flex items-center gap-2.5 overflow-hidden group">
                <img src="{{ asset('images/logo.png') }}" alt="Highbrow Technosoft" class="h-10 w-auto object-contain flex-shrink-0 group-hover:scale-105 transition-transform">
                <div>
                    <span class="text-base font-extrabold tracking-tight text-slate-900 block leading-tight">
                        Highbrow<span class="text-purple-600">HR</span>
                    </span>
                    <span class="text-[10px] text-purple-600 font-bold block uppercase tracking-wider">Super Admin</span>
                </div>
            </a>

            <!-- Close button for mobile -->
            <button @click="mobileSidebarOpen = false" class="lg:hidden text-slate-400 hover:text-slate-600">
                ✕
            </button>
        </div>

        <!-- Super Admin Navigation Links -->
        <nav class="flex-1 overflow-y-auto p-3 space-y-1.5 text-xs font-semibold">
            
            <!-- Platform Overview -->
            <a href="{{ route('superadmin.index', ['tab' => 'overview']) }}" 
               class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl transition-all {{ $currentTab === 'overview' ? 'bg-purple-600 text-white shadow-sm shadow-purple-500/25 font-bold' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}">
                <svg class="w-4 h-4 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z"/></svg>
                <span>Platform Overview</span>
            </a>

            <!-- Tenant Management -->
            <a href="{{ route('superadmin.index', ['tab' => 'companies']) }}" 
               class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl transition-all {{ $currentTab === 'companies' ? 'bg-purple-600 text-white shadow-sm shadow-purple-500/25 font-bold' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}">
                <svg class="w-4 h-4 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/></svg>
                <span>Tenant Management</span>
            </a>

            <!-- Company Admins Directory -->
            <a href="{{ route('superadmin.index', ['tab' => 'admins']) }}" 
               class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl transition-all {{ $currentTab === 'admins' ? 'bg-purple-600 text-white shadow-sm shadow-purple-500/25 font-bold' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}">
                <svg class="w-4 h-4 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"/></svg>
                <span>Company Admins</span>
            </a>

            <!-- Company Admins Reports -->
            <a href="{{ route('superadmin.index', ['tab' => 'reports']) }}" 
               class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl transition-all {{ $currentTab === 'reports' ? 'bg-purple-600 text-white shadow-sm shadow-purple-500/25 font-bold' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}">
                <svg class="w-4 h-4 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/></svg>
                <span>Admin Reports & Metrics</span>
            </a>

            <!-- Section: Workspace Link -->
            <div class="pt-4 pb-1 px-3 text-[10px] font-bold text-slate-400 uppercase tracking-wider">
                Tenant Workspaces
            </div>

            <!-- Open Tenant Workspace -->
            <a href="{{ route('dashboard') }}" 
               class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl bg-blue-50/80 hover:bg-blue-100/80 text-blue-700 transition-colors border border-blue-200/80">
                <svg class="w-4 h-4 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/></svg>
                <span>Open HR Workspace</span>
            </a>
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

    <!-- RIGHT MAIN CONTENT WRAPPER (Off-White Background) -->
    <div class="flex-1 flex flex-col min-w-0 overflow-y-auto bg-slate-50">

        <!-- TOP BAR with SANDWICH BUTTON -->
        <header class="bg-white border-b border-slate-200 sticky top-0 z-30 min-h-[72px] sm:h-20 flex items-center justify-between px-6 sm:px-8 lg:px-10 shadow-xs">
            
            <!-- Left Side: Sandwich Button & Title -->
            <div class="flex items-center gap-4 sm:gap-5">
                
                <!-- SANDWICH (HAMBURGER) BUTTON -->
                <button @click="toggleSidebar()" 
                        title="Toggle Sidebar"
                        class="p-2.5 rounded-xl text-slate-600 hover:text-slate-900 hover:bg-slate-100 border border-slate-200 transition-all focus:outline-hidden focus:ring-2 focus:ring-purple-500 shadow-xs cursor-pointer">
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5" />
                    </svg>
                </button>

                <div>
                    <h1 class="text-xs sm:text-sm font-bold text-slate-900 flex items-center gap-2">
                        Super Admin Platform Console
                        <span class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-purple-50 text-purple-700 border border-purple-200">
                            {{ ucfirst($currentTab) }}
                        </span>
                    </h1>
                    <span class="text-[11px] text-slate-500 font-medium hidden sm:block">Multi-Tenant SaaS Management</span>
                </div>
            </div>

            <!-- Right Side: New Tenant, Switch to HR & Profile -->
            <div class="flex items-center gap-3.5 sm:gap-4">
                <button @click="newTenantModal = true" class="px-4 py-2 rounded-xl bg-purple-600 hover:bg-purple-700 text-white font-bold text-xs shadow-sm shadow-purple-500/25 flex items-center gap-2 transition-all">
                    <span>+ New Tenant</span>
                </button>

                <a href="{{ route('dashboard') }}" class="hidden sm:flex items-center gap-2 px-3.5 py-2 rounded-xl text-xs font-semibold bg-slate-100 hover:bg-slate-200 text-slate-700 border border-slate-200 transition-colors">
                    <span>🏢 Switch to HR</span>
                </a>

                <div class="flex items-center gap-3.5 pl-4 sm:pl-5 border-l border-slate-200">
                    <div class="flex items-center gap-2.5">
                        <div class="w-9 h-9 rounded-full bg-gradient-to-tr from-purple-600 to-indigo-600 text-white font-bold text-xs flex items-center justify-center ring-2 ring-purple-500/20 shadow-xs flex-shrink-0">
                            KA
                        </div>
                        <div class="hidden md:block text-left">
                            <div class="font-bold text-slate-900 text-xs leading-tight">{{ auth()->user()->name ?? 'Keshav Anand' }}</div>
                            <div class="text-[11px] text-purple-600 font-mono leading-tight mt-0.5">superadmin@highbrowhr.com</div>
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
            <div class="max-w-7xl mx-auto px-6 sm:px-8 lg:px-10 mt-6 w-full">
                <div class="p-4 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs flex items-center justify-between shadow-xs">
                    <span>✓ {{ session('success') }}</span>
                </div>
            </div>
        @endif

        @if (session('info'))
            <div class="max-w-7xl mx-auto px-6 sm:px-8 lg:px-10 mt-6 w-full">
                <div class="p-4 rounded-2xl bg-blue-50 border border-blue-200 text-blue-800 text-xs flex items-center justify-between shadow-xs">
                    <span>ℹ️ {{ session('info') }}</span>
                </div>
            </div>
        @endif

        <!-- MAIN CONTENT BY TAB (Off-White & White Surfaces) -->
        <main class="flex-1 max-w-7xl mx-auto px-6 sm:px-8 lg:px-10 py-8 w-full space-y-8">

            @if ($currentTab === 'overview')
                <!-- TAB 1: OVERVIEW & CREDENTIALS (Ultra-Premium Light / Off-White) -->
                <div class="bg-gradient-to-r from-purple-50 via-indigo-50/50 to-white border border-purple-200/80 rounded-3xl p-6 sm:p-7 shadow-xs space-y-6">
                    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                        <div>
                            <span class="text-[11px] font-bold uppercase tracking-wider text-purple-700 bg-purple-100/80 px-2.5 py-0.5 rounded-full border border-purple-200">HighbrowHR SaaS Platform</span>
                            <h2 class="text-xl sm:text-2xl font-extrabold text-slate-900 mt-2">Super Admin Overview & Credentials</h2>
                            <p class="text-xs text-slate-500">Global control tower for multi-tenant isolation, company admin operations, and onboarding analytics.</p>
                        </div>
                        <button @click="newTenantModal = true" class="px-4 py-2 rounded-xl bg-purple-600 hover:bg-purple-700 text-white font-bold text-xs shadow-sm shadow-purple-500/25 self-start sm:self-auto transition-all">
                            + Provision New Tenant
                        </button>
                    </div>

                    <!-- Credentials Cards Grid -->
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                        <div class="p-4 rounded-2xl bg-white border border-purple-200 shadow-xs space-y-2">
                            <span class="text-[10px] font-bold uppercase tracking-wider px-2 py-0.5 rounded-md bg-purple-50 text-purple-700 border border-purple-200">Super Admin (Keshav Anand)</span>
                            <div class="text-xs text-slate-600">
                                Name: <strong class="text-slate-900">Keshav Anand</strong><br>
                                Email: <strong class="text-slate-900 font-mono">superadmin@highbrowhr.com</strong><br>
                                Password: <strong class="text-slate-900 font-mono">password</strong><br>
                                Direct Link: <a href="{{ route('superadmin.index') }}" class="text-purple-600 underline font-mono">/super-admin</a>
                            </div>
                        </div>

                        <div class="p-4 rounded-2xl bg-white border border-blue-200 shadow-xs space-y-2">
                            <span class="text-[10px] font-bold uppercase tracking-wider px-2 py-0.5 rounded-md bg-blue-50 text-blue-700 border border-blue-200">Company Admin</span>
                            <div class="text-xs text-slate-600">
                                Email: <strong class="text-slate-900 font-mono">admin@highbrowhr.com</strong><br>
                                Password: <strong class="text-slate-900 font-mono">password</strong><br>
                                Direct Link: <a href="{{ route('dashboard') }}" class="text-blue-600 underline font-mono">/</a>
                            </div>
                        </div>

                        <div class="p-4 rounded-2xl bg-white border border-emerald-200 shadow-xs space-y-2">
                            <span class="text-[10px] font-bold uppercase tracking-wider px-2 py-0.5 rounded-md bg-emerald-50 text-emerald-700 border border-emerald-200">HR Manager</span>
                            <div class="text-xs text-slate-600">
                                Email: <strong class="text-slate-900 font-mono">hr@highbrowhr.com</strong><br>
                                Password: <strong class="text-slate-900 font-mono">password</strong><br>
                                Direct Link: <a href="{{ route('dashboard') }}" class="text-emerald-600 underline font-mono">/</a>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Global Platform Metrics -->
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                    <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-xs">
                        <span class="text-xs font-semibold text-slate-500 uppercase">Tenants</span>
                        <span class="text-3xl font-extrabold text-slate-900 mt-1 block">{{ $stats['total_tenants'] ?? $tenants->count() }}</span>
                        <span class="text-[11px] text-emerald-600 font-medium flex items-center gap-1 mt-1">
                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span> {{ $stats['total_companies'] }} Companies Across Tenants
                        </span>
                    </div>
                    <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-xs">
                        <span class="text-xs font-semibold text-slate-500 uppercase">Global Candidates</span>
                        <span class="text-3xl font-extrabold text-blue-600 mt-1 block">{{ $stats['total_candidates'] }}</span>
                        <span class="text-[11px] text-slate-400 mt-1 block">Across all tenant pipelines</span>
                    </div>
                    <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-xs">
                        <span class="text-xs font-semibold text-slate-500 uppercase">Converted Employees</span>
                        <span class="text-3xl font-extrabold text-emerald-600 mt-1 block">{{ $stats['total_employees'] }}</span>
                        <span class="text-[11px] text-emerald-600 mt-1 block font-medium">Active Day-1 Profiles</span>
                    </div>
                    <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-xs">
                        <span class="text-xs font-semibold text-slate-500 uppercase">Company Admins</span>
                        <span class="text-3xl font-extrabold text-purple-600 mt-1 block">{{ $stats['total_admins'] }}</span>
                        <span class="text-[11px] text-purple-600 mt-1 block font-medium">Managing Workspaces</span>
                    </div>
                </div>

            @elseif ($currentTab === 'companies')
                <!-- TAB 2: TENANT MANAGEMENT DIRECTORY (Light Theme) -->
                <div class="bg-white rounded-3xl border border-slate-200/80 overflow-hidden shadow-xs space-y-4 p-6">
                    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 border-b border-slate-100 pb-4">
                        <div>
                            <h3 class="text-base font-bold text-slate-900">Tenant Management</h3>
                            <p class="text-xs text-slate-500">Create and configure SaaS tenants. Each tenant automatically has a default company and can optionally manage multiple companies internally.</p>
                        </div>
                        <button @click="newTenantModal = true" class="px-4 py-2 rounded-xl bg-purple-600 hover:bg-purple-700 text-white font-bold text-xs shadow-xs shrink-0">
                            + New Tenant
                        </button>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-xs text-slate-600">
                            <thead class="bg-slate-50/70 text-slate-500 font-bold uppercase text-[10px] tracking-wider border-b border-slate-200">
                                <tr>
                                    <th class="py-3 px-4 whitespace-nowrap">Tenant</th>
                                    <th class="py-3 px-4 whitespace-nowrap">Default Company</th>
                                    <th class="py-3 px-4 whitespace-nowrap">Tenant Admin</th>
                                    <th class="py-3 px-4 text-center whitespace-nowrap">Companies</th>
                                    <th class="py-3 px-4 whitespace-nowrap">Allow Multiple Companies</th>
                                    <th class="py-3 px-4 whitespace-nowrap">Status</th>
                                    <th class="py-3 px-4 text-right whitespace-nowrap">Workspace</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @forelse ($tenants as $tenant)
                                    @php
                                        $defaultCompany = $tenant->companies->firstWhere('is_default', true) ?? $tenant->companies->first();
                                        $tenantAdminUser = $tenant->users->first();
                                    @endphp
                                    <tr class="hover:bg-slate-50/80 transition-colors">
                                        <td class="py-4 px-4 whitespace-nowrap">
                                            <div class="font-bold text-slate-900 text-sm">{{ $tenant->name }}</div>
                                            <div class="text-[10px] text-slate-400">Tenant ID: {{ $tenant->id }} · {{ $tenant->slug }}</div>
                                        </td>

                                        <td class="py-4 px-4 whitespace-nowrap">
                                            @if ($defaultCompany)
                                                <div class="font-semibold text-slate-800">{{ $defaultCompany->name }}</div>
                                                <div class="text-[10px] text-slate-400">{{ $defaultCompany->official_email }}</div>
                                            @else
                                                <span class="text-slate-400">—</span>
                                            @endif
                                        </td>

                                        <td class="py-4 px-4 whitespace-nowrap">
                                            @if ($tenantAdminUser)
                                                <div class="font-semibold text-slate-800">{{ $tenantAdminUser->name }}</div>
                                                <div class="text-[10px] text-purple-600 font-mono">{{ $tenantAdminUser->email }}</div>
                                            @else
                                                <span class="text-slate-400">Not Assigned</span>
                                            @endif
                                        </td>

                                        <td class="py-4 px-4 text-center whitespace-nowrap">
                                            <span class="inline-flex items-center px-2.5 py-1 rounded-full text-[11px] font-bold bg-blue-50 text-blue-700 border border-blue-200">
                                                {{ $tenant->companies_count }} {{ \Illuminate\Support\Str::plural('Company', $tenant->companies_count) }}
                                            </span>
                                        </td>

                                        <td class="py-4 px-4 whitespace-nowrap">
                                            <form method="POST" action="{{ route('superadmin.tenants.update', $tenant) }}" class="flex items-center gap-2">
                                                @csrf
                                                @method('PATCH')
                                                <select id="multi-company-{{ $tenant->id }}" name="allow_multiple_companies" class="rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs font-semibold text-slate-800">
                                                    <option value="1" {{ $tenant->allow_multiple_companies ? 'selected' : '' }}>Yes</option>
                                                    <option value="0" {{ ! $tenant->allow_multiple_companies ? 'selected' : '' }}>No</option>
                                                </select>
                                                <button type="submit" class="rounded-lg bg-purple-600 px-3 py-1.5 text-xs font-bold text-white hover:bg-purple-700 cursor-pointer">Save</button>
                                            </form>
                                        </td>

                                        <td class="py-4 px-4 whitespace-nowrap">
                                            <div class="flex items-center gap-2">
                                                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold {{ $tenant->is_active ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-rose-50 text-rose-700 border border-rose-200' }}">
                                                    {{ $tenant->is_active ? 'Active' : 'Suspended' }}
                                                </span>
                                                <form method="POST" action="{{ route('superadmin.tenants.status.toggle', $tenant) }}">
                                                    @csrf
                                                    @method('PATCH')
                                                    <button type="submit" class="rounded-lg border border-slate-300 px-2.5 py-1 text-[11px] font-bold text-slate-700 hover:bg-slate-100 cursor-pointer">
                                                        {{ $tenant->is_active ? 'Suspend' : 'Activate' }}
                                                    </button>
                                                </form>
                                            </div>
                                        </td>

                                        <td class="py-4 px-4 text-right whitespace-nowrap">
                                            <div class="inline-flex items-center gap-2">
                                                <a href="{{ route('superadmin.tenants.smtp.edit', $tenant) }}"
                                                   class="inline-flex items-center gap-1 px-3 py-1.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-xs border border-slate-200 transition-all whitespace-nowrap">
                                                    <span>SMTP</span>
                                                </a>
                                                @if ($defaultCompany)
                                                    <a href="{{ route('superadmin.impersonate', $defaultCompany) }}"
                                                       class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-bold text-xs shadow-xs hover:shadow-sm transition-all whitespace-nowrap">
                                                        <span>Open Workspace</span>
                                                        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/></svg>
                                                    </a>
                                                @endif
                                            </div>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="7" class="py-8 text-center text-slate-400">No tenants registered yet.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

            @elseif ($currentTab === 'admins')
                <!-- TAB 3: COMPANY ADMINS DIRECTORY (Light Theme) -->
                <div class="bg-white rounded-3xl border border-slate-200/80 overflow-hidden shadow-xs p-6 space-y-4">
                    <div class="flex items-center justify-between border-b border-slate-100 pb-4">
                        <div>
                            <h3 class="text-base font-bold text-slate-900">Company Admins Directory</h3>
                            <p class="text-xs text-slate-500">All registered company administrators managing their respective tenant onboarding pipelines.</p>
                        </div>
                        <span class="text-xs font-bold text-purple-700 bg-purple-50 px-3 py-1 rounded-full border border-purple-200">
                            {{ $companyAdmins->count() }} Company Admins
                        </span>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-xs text-slate-600 min-w-[850px]">
                            <thead class="bg-slate-50/70 text-slate-500 font-bold uppercase text-[10px] tracking-wider border-b border-slate-200">
                                <tr>
                                    <th class="py-3 px-4 whitespace-nowrap">Admin Name</th>
                                    <th class="py-3 px-4 whitespace-nowrap">Email</th>
                                    <th class="py-3 px-4 whitespace-nowrap">Assigned Company</th>
                                    <th class="py-3 px-4 whitespace-nowrap">Phone</th>
                                    <th class="py-3 px-4 whitespace-nowrap">Role</th>
                                    <th class="py-3 px-4 whitespace-nowrap">Account Status</th>
                                    <th class="py-3 px-4 text-right whitespace-nowrap w-44">Workspace</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @forelse ($companyAdmins as $admin)
                                    <tr class="hover:bg-slate-50/80 transition-colors">
                                        <td class="py-3.5 px-4 whitespace-nowrap">
                                            <div class="flex items-center gap-2.5">
                                                <div class="w-8 h-8 rounded-full bg-gradient-to-tr from-blue-500 to-indigo-600 text-white font-bold text-xs flex items-center justify-center shadow-xs">
                                                    {{ substr($admin->name, 0, 2) }}
                                                </div>
                                                <div>
                                                    <div class="font-bold text-slate-900 text-sm">{{ $admin->name }}</div>
                                                    <div class="text-[10px] text-slate-400">Joined {{ $admin->created_at->format('d M, Y') }}</div>
                                                </div>
                                            </div>
                                        </td>
                                        <td class="py-3.5 px-4 font-mono text-slate-700 whitespace-nowrap">{{ $admin->email }}</td>
                                        <td class="py-3.5 px-4 font-semibold text-purple-700 whitespace-nowrap">
                                            {{ $admin->company->name ?? 'Unassigned' }}
                                        </td>
                                        <td class="py-3.5 px-4 text-slate-600 whitespace-nowrap">{{ $admin->phone ?? '+91 99887 76655' }}</td>
                                        <td class="py-3.5 px-4 whitespace-nowrap">
                                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-blue-50 text-blue-700 border border-blue-200">
                                                Company Admin
                                            </span>
                                        </td>
                                        <td class="py-3.5 px-4 whitespace-nowrap">
                                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold {{ $admin->is_active ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-rose-50 text-rose-700 border border-rose-200' }}">
                                                {{ $admin->is_active ? 'Active' : 'Inactive' }}
                                            </span>
                                        </td>
                                        <td class="py-3.5 px-4 text-right whitespace-nowrap w-44">
                                            @if ($admin->company)
                                                <a href="{{ route('superadmin.impersonate', $admin->company) }}" 
                                                   class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-xl bg-purple-600 hover:bg-purple-700 text-white font-bold text-xs shadow-xs hover:shadow-sm transition-all whitespace-nowrap">
                                                    <span>Open Workspace</span>
                                                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/></svg>
                                                </a>
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="7" class="p-6 text-center text-slate-400">No company admins registered yet.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

            @elseif ($currentTab === 'reports')
                <!-- TAB 4: COMPANY ADMINS REPORTS & ONBOARDING ANALYTICS (Light Theme) -->
                <div class="space-y-6">
                    
                    <!-- Report Header -->
                    <div class="bg-white rounded-3xl border border-slate-200/80 p-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 shadow-xs">
                        <div>
                            <h3 class="text-lg font-bold text-slate-900">Company Admins Onboarding & Pipeline Report</h3>
                            <p class="text-xs text-slate-500">Cross-tenant analytics on hiring throughput, document verification compliance, and conversion rates.</p>
                        </div>
                        <div class="text-xs font-semibold text-purple-700 bg-purple-50 px-3.5 py-2 rounded-xl border border-purple-200 flex items-center gap-1.5">
                            <span>📊</span> Live Data Across All Tenants
                        </div>
                    </div>

                    <!-- Performance Report Table -->
                    <div class="bg-white rounded-3xl border border-slate-200/80 overflow-hidden shadow-xs p-4 sm:p-5">
                        <div class="overflow-x-auto">
                            <table class="w-full text-left text-xs text-slate-600">
                                <thead class="bg-slate-50/70 text-slate-500 font-bold uppercase text-[10px] tracking-wider border-b border-slate-200">
                                    <tr>
                                        <th class="py-3 px-3 whitespace-nowrap">Company</th>
                                        <th class="py-3 px-3 whitespace-nowrap">Company Admin</th>
                                        <th class="py-3 px-2 whitespace-nowrap text-center">Pipeline</th>
                                        <th class="py-3 px-2 whitespace-nowrap text-center">In Verification</th>
                                        <th class="py-3 px-2 whitespace-nowrap text-center">Ready / Hired</th>
                                        <th class="py-3 px-2.5 whitespace-nowrap">Conversion</th>
                                        <th class="py-3 px-2.5 whitespace-nowrap">Doc Compliance</th>
                                        <th class="py-3 px-3 text-right whitespace-nowrap">Workspace</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100">
                                    @foreach ($companyReports as $rep)
                                        <tr class="hover:bg-slate-50/80 transition-colors">
                                            <td class="py-3 px-3 font-bold text-slate-900 text-xs whitespace-nowrap">
                                                {{ $rep['company']->name }}
                                                <div class="text-[10px] text-slate-400 font-normal">Company ID: {{ $rep['company']->id }} · Tenant: {{ $rep['company']->tenant?->name ?? '—' }}</div>
                                            </td>
                                            <td class="py-3 px-3 whitespace-nowrap">
                                                <div class="font-semibold text-slate-800 text-xs">{{ $rep['admin']->name ?? 'Anand K' }}</div>
                                                <div class="text-[10px] text-purple-600 font-mono">{{ $rep['admin']->email ?? 'admin@highbrowhr.com' }}</div>
                                            </td>
                                            <td class="py-3 px-2 font-bold text-slate-900 text-sm text-center whitespace-nowrap">
                                                {{ $rep['total_candidates'] }}
                                            </td>
                                            <td class="py-3 px-2 text-center whitespace-nowrap">
                                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-50 text-amber-700 border border-amber-200">
                                                    {{ $rep['pending_docs'] }} pending
                                                </span>
                                            </td>
                                            <td class="py-3 px-2 font-bold text-emerald-600 text-sm text-center whitespace-nowrap">
                                                {{ $rep['hired_candidates'] }}
                                            </td>
                                            <td class="py-3 px-2.5 whitespace-nowrap">
                                                <div class="flex items-center gap-1.5">
                                                    <span class="font-bold text-purple-600 text-xs">{{ $rep['conversion_rate'] }}%</span>
                                                    <div class="w-12 h-1.5 bg-slate-100 rounded-full overflow-hidden">
                                                        <div class="bg-purple-600 h-full rounded-full" style="width: {{ $rep['conversion_rate'] }}%"></div>
                                                    </div>
                                                </div>
                                            </td>
                                            <td class="py-3 px-2.5 whitespace-nowrap">
                                                <div class="flex items-center gap-1.5">
                                                    <span class="font-bold text-emerald-600 text-xs">{{ $rep['compliance_rate'] }}%</span>
                                                    <div class="w-12 h-1.5 bg-slate-100 rounded-full overflow-hidden">
                                                        <div class="bg-emerald-500 h-full rounded-full" style="width: {{ $rep['compliance_rate'] }}%"></div>
                                                    </div>
                                                </div>
                                            </td>
                                            <td class="py-3 px-3 text-right whitespace-nowrap">
                                                <a href="{{ route('superadmin.impersonate', $rep['company']) }}" 
                                                   class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-bold text-xs shadow-xs hover:shadow-sm transition-all whitespace-nowrap">
                                                    <span>Open</span>
                                                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/></svg>
                                                </a>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <!-- Summary Analysis Cards -->
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                        <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-xs">
                            <span class="text-xs font-semibold text-slate-500 uppercase">Average Onboarding Time</span>
                            <span class="text-2xl font-bold text-slate-900 mt-1 block">4.2 Days</span>
                            <p class="text-[11px] text-slate-400 mt-1">From initial candidate selection to document signoff.</p>
                        </div>
                        <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-xs">
                            <span class="text-xs font-semibold text-slate-500 uppercase">Document Verification SLA</span>
                            <span class="text-2xl font-bold text-emerald-600 mt-1 block">94.8% on-time</span>
                            <p class="text-[11px] text-slate-400 mt-1">Company admins reviewing documents within 24 hours.</p>
                        </div>
                        <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-xs">
                            <span class="text-xs font-semibold text-slate-500 uppercase">Active Candidate Magic Links</span>
                            <span class="text-2xl font-bold text-blue-600 mt-1 block">{{ $stats['total_candidates'] }} Active</span>
                            <p class="text-[11px] text-slate-400 mt-1">Passwordless access tokens currently valid.</p>
                        </div>
                    </div>

                </div>
            @endif

        </main>

        <!-- Footer -->
        <footer class="bg-white border-t border-slate-200 py-3.5 px-6 text-xs text-slate-400 flex items-center justify-between mt-auto">
            <span>HighbrowHR SaaS Platform &copy; {{ date('Y') }} — Multi-Tenant Architecture</span>
            <div class="flex items-center gap-4 text-slate-500">
                <span class="flex items-center gap-1.5"><span class="w-2 h-2 rounded-full bg-emerald-500"></span> Global Services Online</span>
                <span>Tenant Isolation: Active</span>
            </div>
        </footer>

    </div>

    <!-- MODAL: PROVISION NEW TENANT (Clean White Card) -->
    <div x-show="newTenantModal" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs" x-cloak>
        <div class="bg-white border border-slate-200 rounded-3xl max-w-lg w-full p-6 space-y-5 shadow-2xl" @click.outside="newTenantModal = false">
            <div class="flex items-center justify-between border-b border-slate-100 pb-4">
                <div>
                    <h3 class="text-base font-bold text-slate-900">Provision New Tenant</h3>
                    <p class="text-xs text-slate-400">Creates a tenant, its default company, and the initial Tenant Admin.</p>
                </div>
                <button @click="newTenantModal = false" class="text-slate-400 hover:text-slate-600">✕</button>
            </div>

            <form method="POST" action="{{ route('superadmin.companies.store') }}" class="space-y-4 text-xs">
                @csrf
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Tenant Name (Default Company Name) *</label>
                    <input type="text" name="name" required placeholder="e.g. Acme Innovations Pvt Ltd" class="w-full px-3 py-2 rounded-xl bg-white border border-slate-300 text-slate-900 focus:ring-2 focus:ring-purple-500">
                </div>

                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Allow Multiple Companies *</label>
                    <select name="allow_multiple_companies" required class="w-full px-3 py-2 rounded-xl bg-white border border-slate-300 text-slate-900 focus:ring-2 focus:ring-purple-500">
                        <option value="1">Yes</option>
                        <option value="0">No</option>
                    </select>
                </div>

                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Official Email *</label>
                        <input type="email" name="official_email" required placeholder="contact@acme.com" class="w-full px-3 py-2 rounded-xl bg-white border border-slate-300 text-slate-900 focus:ring-2 focus:ring-purple-500">
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Phone Number</label>
                        <input type="text" name="phone" placeholder="+91 98765 43210" class="w-full px-3 py-2 rounded-xl bg-white border border-slate-300 text-slate-900 focus:ring-2 focus:ring-purple-500">
                    </div>
                </div>

                <div class="border-t border-slate-100 pt-3">
                    <span class="text-[11px] font-bold text-purple-700 uppercase tracking-wider block mb-2">Initial Company Admin Account</span>
                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">Admin Name *</label>
                            <input type="text" name="admin_name" required placeholder="e.g. Rajesh Kumar" class="w-full px-3 py-2 rounded-xl bg-white border border-slate-300 text-slate-900 focus:ring-2 focus:ring-purple-500">
                        </div>
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">Admin Email *</label>
                            <input type="email" name="admin_email" required placeholder="rajesh@acme.com" class="w-full px-3 py-2 rounded-xl bg-white border border-slate-300 text-slate-900 focus:ring-2 focus:ring-purple-500">
                        </div>
                    </div>
                    <div class="mt-3">
                        <label class="block font-semibold text-slate-700 mb-1">Admin Password *</label>
                        <input type="password" name="admin_password" required value="password" class="w-full px-3 py-2 rounded-xl bg-white border border-slate-300 text-slate-900 focus:ring-2 focus:ring-purple-500">
                    </div>
                </div>

                <div class="flex items-center justify-end gap-3 pt-4 border-t border-slate-100">
                    <button type="button" @click="newTenantModal = false" class="px-4 py-2 font-bold text-slate-600 hover:bg-slate-100 rounded-xl">Cancel</button>
                    <button type="submit" class="px-5 py-2.5 rounded-xl bg-purple-600 hover:bg-purple-700 text-white font-bold shadow-sm shadow-purple-500/25">
                        Provision Tenant &rarr;
                    </button>
                </div>
            </form>
        </div>
    </div>

</body>
</html>
