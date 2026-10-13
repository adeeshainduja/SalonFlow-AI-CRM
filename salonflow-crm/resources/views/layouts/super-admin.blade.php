<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ $title ?? 'Platform Administration' }} - SalonFlow Super Admin</title>

    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=instrument-sans:400,500,600,700" rel="stylesheet" />

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="h-full bg-slate-950 text-slate-100 antialiased font-sans">
    <div class="min-h-full flex flex-col">

        <!-- Super Admin Sidebar -->
        <aside id="sa-sidebar"
               class="fixed top-0 bottom-0 left-0 z-50 w-64 bg-slate-900 border-r border-slate-800 text-white flex flex-col transition-transform duration-300 ease-in-out -translate-x-full lg:translate-x-0">

            <!-- Brand Header -->
            <div class="h-16 flex items-center justify-between px-5 border-b border-slate-800 shrink-0">
                <a href="{{ route('super-admin.dashboard') }}" class="flex items-center gap-3">
                    <div class="w-9 h-9 rounded-lg bg-amber-500/20 text-amber-400 border border-amber-500/30 flex items-center justify-center font-bold text-base">
                        ⚡
                    </div>
                    <div class="flex flex-col">
                        <span class="font-bold text-sm tracking-wide text-white flex items-center gap-1.5">
                            SalonFlow SaaS
                            <span class="text-[9px] font-mono bg-amber-500/20 text-amber-300 border border-amber-500/30 px-1 py-0.2 rounded">ROOT</span>
                        </span>
                        <span class="text-[10px] text-slate-400">Super Admin Console</span>
                    </div>
                </a>
            </div>

            <!-- Navigation Links -->
            <div class="flex-1 overflow-y-auto py-4 px-3 space-y-1">
                <div class="px-3 pb-1 text-[10px] font-semibold tracking-wider text-slate-400 uppercase">Platform Overview</div>

                <a href="{{ route('super-admin.dashboard') }}"
                   class="flex items-center gap-3 px-3 py-2 rounded-lg text-xs font-medium transition-all {{ request()->routeIs('super-admin.dashboard') ? 'bg-amber-500 text-slate-950 font-semibold' : 'text-slate-300 hover:text-white hover:bg-slate-800' }}">
                    <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/></svg>
                    <span>Platform Dashboard</span>
                </a>

                <div class="pt-3 px-3 pb-1 text-[10px] font-semibold tracking-wider text-slate-400 uppercase">Tenant Management</div>

                <a href="{{ route('super-admin.companies.index') }}"
                   class="flex items-center justify-between px-3 py-2 rounded-lg text-xs font-medium transition-all {{ request()->routeIs('super-admin.companies.*') && !request()->routeIs('super-admin.companies.create') ? 'bg-slate-800 text-amber-400 border border-amber-500/30' : 'text-slate-300 hover:text-white hover:bg-slate-800' }}">
                    <span class="flex items-center gap-3">
                        <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/></svg>
                        <span>Company Directory</span>
                    </span>
                    <span class="text-[10px] font-mono px-1.5 py-0.2 rounded bg-slate-800 text-slate-400">{{ \App\Models\Tenant::count() }}</span>
                </a>

                <a href="{{ route('super-admin.companies.create') }}"
                   class="flex items-center gap-3 px-3 py-2 rounded-lg text-xs font-medium transition-all {{ request()->routeIs('super-admin.companies.create') ? 'bg-slate-800 text-amber-400 border border-amber-500/30' : 'text-slate-300 hover:text-white hover:bg-slate-800' }}">
                    <svg class="w-4 h-4 shrink-0 text-emerald-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                    <span>Provision Company</span>
                </a>

                <a href="{{ route('super-admin.company-admins') }}"
                   class="flex items-center gap-3 px-3 py-2 rounded-lg text-xs font-medium transition-all {{ request()->routeIs('super-admin.company-admins*') ? 'bg-slate-800 text-amber-400 border border-amber-500/30' : 'text-slate-300 hover:text-white hover:bg-slate-800' }}">
                    <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg>
                    <span>Company Admins</span>
                </a>

                <div class="pt-3 px-3 pb-1 text-[10px] font-semibold tracking-wider text-slate-400 uppercase">Platform Infrastructure</div>

                <a href="{{ route('super-admin.users') }}"
                   class="flex items-center gap-3 px-3 py-2 rounded-lg text-xs font-medium transition-all {{ request()->routeIs('super-admin.users*') ? 'bg-slate-800 text-amber-400 border border-amber-500/30' : 'text-slate-300 hover:text-white hover:bg-slate-800' }}">
                    <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"/></svg>
                    <span>Platform Users</span>
                </a>

                <a href="{{ route('super-admin.reports') }}"
                   class="flex items-center gap-3 px-3 py-2 rounded-lg text-xs font-medium transition-all {{ request()->routeIs('super-admin.reports*') ? 'bg-slate-800 text-amber-400 border border-amber-500/30' : 'text-slate-300 hover:text-white hover:bg-slate-800' }}">
                    <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/></svg>
                    <span>Global Reports</span>
                </a>

                <a href="{{ route('super-admin.audit-logs') }}"
                   class="flex items-center gap-3 px-3 py-2 rounded-lg text-xs font-medium transition-all {{ request()->routeIs('super-admin.audit-logs*') ? 'bg-slate-800 text-amber-400 border border-amber-500/30' : 'text-slate-300 hover:text-white hover:bg-slate-800' }}">
                    <svg class="w-4 h-4 shrink-0 text-amber-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                    <span>Platform Audit Logs</span>
                </a>

                <a href="{{ route('super-admin.settings') }}"
                   class="flex items-center gap-3 px-3 py-2 rounded-lg text-xs font-medium transition-all {{ request()->routeIs('super-admin.settings*') ? 'bg-slate-800 text-amber-400 border border-amber-500/30' : 'text-slate-300 hover:text-white hover:bg-slate-800' }}">
                    <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                    <span>Platform Settings</span>
                </a>
            </div>

            <!-- Bottom Exit to CRM -->
            <div class="p-3 border-t border-slate-800 bg-slate-950/60 shrink-0 space-y-2">
                <a href="{{ route('dashboard') }}" class="w-full flex items-center justify-between px-3 py-2 rounded-lg text-xs font-semibold text-slate-300 hover:text-white bg-slate-800 hover:bg-slate-700 transition-colors">
                    <span class="flex items-center gap-2">
                        <span>🏛️</span>
                        <span>Enter Salon CRM</span>
                    </span>
                    <span class="text-[10px] text-slate-400">Tenant View ↗</span>
                </a>

                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="w-full flex items-center gap-2 px-3 py-1.5 rounded-lg text-xs text-rose-400 hover:text-rose-300 hover:bg-rose-500/10 transition-colors">
                        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/></svg>
                        <span>Logout Super Admin</span>
                    </button>
                </form>
            </div>
        </aside>

        <!-- Main Wrapper -->
        <div class="lg:pl-64 flex flex-col min-h-screen">

            <!-- Super Admin Topbar -->
            <header class="h-16 bg-slate-900 border-b border-slate-800 sticky top-0 z-30 flex items-center justify-between px-4 lg:px-6">
                <div class="flex items-center gap-3">
                    <button type="button" onclick="document.getElementById('sa-sidebar').classList.toggle('-translate-x-full');" class="lg:hidden p-2 text-slate-400 hover:text-white">
                        <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/></svg>
                    </button>
                    <div>
                        <h2 class="text-sm font-bold text-white flex items-center gap-2">
                            SalonFlow SaaS Platform Root
                            <span class="text-[10px] font-mono bg-emerald-500/20 text-emerald-300 border border-emerald-500/30 px-1.5 py-0.5 rounded">All Nodes Operational</span>
                        </h2>
                    </div>
                </div>

                <div class="flex items-center gap-3">
                    @if(session('impersonated_tenant_id'))
                        <div class="flex items-center gap-2 px-2.5 py-1 rounded bg-amber-500/20 border border-amber-500/30 text-xs text-amber-300">
                            <span>🔍 Impersonating Tenant #{{ session('impersonated_tenant_id') }}</span>
                            <a href="{{ route('super-admin.stop-impersonating') }}" class="underline font-bold text-white hover:text-amber-200">Exit</a>
                        </div>
                    @endif

                    <a href="{{ route('dashboard') }}" class="hidden sm:inline-flex items-center gap-1.5 text-xs bg-slate-800 hover:bg-slate-700 text-slate-200 px-3 py-1.5 rounded-lg border border-slate-700 transition-colors">
                        <span>Go to Salon CRM</span>
                    </a>

                    <div class="flex items-center gap-2 pl-2 border-l border-slate-800">
                        <div class="w-8 h-8 rounded-full bg-amber-500 text-slate-950 font-bold text-xs flex items-center justify-center">
                            SA
                        </div>
                        <div class="hidden md:flex flex-col text-left">
                            <span class="text-xs font-semibold text-white leading-tight">{{ auth()->user()?->name ?? 'Platform Super Admin' }}</span>
                            <span class="text-[10px] text-amber-400 font-mono">Full SaaS Authority</span>
                        </div>
                    </div>
                </div>
            </header>

            <!-- Alerts Banner -->
            <div class="px-6 pt-4 max-w-7xl w-full mx-auto">
                @if(session('success'))
                    <div class="p-3.5 mb-4 rounded-xl bg-emerald-950/80 border border-emerald-700/50 text-emerald-200 text-xs flex items-start justify-between shadow-lg">
                        <div class="flex items-start gap-2.5">
                            <span class="text-emerald-400 text-base">✓</span>
                            <div>
                                <p class="font-semibold text-emerald-100">{{ session('success') }}</p>
                                @if(session('invitation_url'))
                                    <div class="mt-2 p-2.5 bg-slate-900 border border-slate-700 rounded-lg">
                                        <p class="text-[11px] text-slate-400 mb-1">Secure Password Setup Invitation Link for <span class="text-amber-300 font-mono">{{ session('admin_email') ?? session('invited_email') }}</span>:</p>
                                        <div class="flex items-center gap-2">
                                            <input type="text" id="invite-link-input" readonly value="{{ session('invitation_url') }}"
                                                   class="w-full bg-slate-950 border border-slate-800 rounded px-2 py-1 font-mono text-[11px] text-emerald-400">
                                            <button type="button" onclick="navigator.clipboard.writeText(document.getElementById('invite-link-input').value); alert('Invitation link copied to clipboard!');"
                                                    class="px-2.5 py-1 bg-amber-500 hover:bg-amber-400 text-slate-950 font-bold text-[11px] rounded shrink-0">
                                                Copy Link
                                            </button>
                                        </div>
                                    </div>
                                @endif
                            </div>
                        </div>
                        <button type="button" onclick="this.parentElement.remove()" class="text-emerald-400 hover:text-white text-base leading-none">&times;</button>
                    </div>
                @endif

                @if(session('info'))
                    <div class="p-3 mb-4 rounded-xl bg-indigo-950/80 border border-indigo-700/50 text-indigo-200 text-xs flex items-center justify-between">
                        <span>ℹ️ {{ session('info') }}</span>
                        <button type="button" onclick="this.parentElement.remove()" class="text-indigo-400 hover:text-white text-base leading-none">&times;</button>
                    </div>
                @endif

                @if($errors->any())
                    <div class="p-3.5 mb-4 rounded-xl bg-rose-950/80 border border-rose-700/50 text-rose-200 text-xs">
                        <p class="font-bold text-rose-100 mb-1">Please fix the following issues:</p>
                        <ul class="list-disc list-inside space-y-0.5 text-[11px]">
                            @foreach($errors->all() as $err)
                                <li>{{ $err }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif
            </div>

            <!-- Page Main Body -->
            <main class="flex-1 p-4 sm:p-6 lg:p-8 max-w-7xl w-full mx-auto">
                {{ $slot }}
            </main>

            <!-- Footer -->
            <footer class="border-t border-slate-800 bg-slate-950 py-3 px-6 text-center text-xs text-slate-500">
                <div class="max-w-7xl mx-auto flex flex-col sm:flex-row items-center justify-between gap-2">
                    <p>© {{ date('Y') }} SalonFlow AI CRM Platform Architecture. Security Level: Highest Privileged.</p>
                    <div class="flex items-center gap-3 font-mono text-[11px] text-slate-400">
                        <span>Multi-Tenant DB: salon_crm_saas</span>
                        <span>•</span>
                        <span>Role Scoping: Active</span>
                    </div>
                </div>
            </footer>
        </div>
    </div>
</body>
</html>
