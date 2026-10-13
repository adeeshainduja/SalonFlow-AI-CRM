<x-layouts.super-admin>
    <x-slot name="title">Platform Overview & Dashboard</x-slot>

    <!-- Header Section -->
    <div class="mb-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-xl sm:text-2xl font-bold text-white tracking-tight flex items-center gap-2">
                <span>Platform Executive Dashboard</span>
                <span class="text-xs font-mono bg-amber-500/20 text-amber-300 border border-amber-500/30 px-2 py-0.5 rounded">Multi-Tenant Core</span>
            </h1>
            <p class="text-xs text-slate-400 mt-1">Global SaaS health metrics, salon tenant provisioning, and cross-company audit logging</p>
        </div>

        <div class="flex items-center gap-2">
            <a href="{{ route('super-admin.companies.create') }}"
               class="text-xs font-semibold px-3.5 py-2 rounded-lg bg-amber-500 hover:bg-amber-400 text-slate-950 transition-colors flex items-center gap-1.5 shadow-lg shadow-amber-500/10">
                <span>➕</span> Provision New Salon Company
            </a>
        </div>
    </div>

    <!-- Platform KPI Metrics -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4 mb-8">
        <div class="bg-slate-900/90 p-4 rounded-xl border border-slate-800 hover:border-slate-700 transition-all">
            <span class="text-[11px] font-semibold text-slate-400 uppercase tracking-wider">Total Companies</span>
            <div class="text-2xl font-bold text-white font-mono mt-1">{{ $stats['total_salons'] }}</div>
            <div class="flex items-center justify-between text-[10px] mt-1.5 pt-1.5 border-t border-slate-800">
                <span class="text-emerald-400 font-semibold">{{ $stats['active_salons'] }} Active</span>
                <span class="text-rose-400 font-semibold">{{ $stats['suspended_salons'] }} Suspended</span>
            </div>
        </div>

        <div class="bg-slate-900/90 p-4 rounded-xl border border-slate-800 hover:border-slate-700 transition-all">
            <span class="text-[11px] font-semibold text-slate-400 uppercase tracking-wider">Operating Branches</span>
            <div class="text-2xl font-bold text-white font-mono mt-1">{{ $stats['active_branches'] }} Locations</div>
            <span class="text-[10px] text-slate-400 mt-1 inline-block">Distributed across tenants</span>
        </div>

        <div class="bg-slate-900/90 p-4 rounded-xl border border-slate-800 hover:border-slate-700 transition-all">
            <span class="text-[11px] font-semibold text-slate-400 uppercase tracking-wider">Active Staff</span>
            <div class="text-2xl font-bold text-amber-400 font-mono mt-1">{{ $stats['active_staff'] }} Stylists</div>
            <span class="text-[10px] text-slate-400 mt-1 inline-block">With active schedules</span>
        </div>

        <div class="bg-slate-900/90 p-4 rounded-xl border border-slate-800 hover:border-slate-700 transition-all">
            <span class="text-[11px] font-semibold text-slate-400 uppercase tracking-wider">Company Admins</span>
            <div class="text-2xl font-bold text-emerald-400 font-mono mt-1">{{ $stats['company_admins'] }} Owners</div>
            <span class="text-[10px] text-slate-400 mt-1 inline-block">Verified tenant administrators</span>
        </div>

        <div class="bg-slate-900/90 p-4 rounded-xl border border-slate-800 hover:border-slate-700 transition-all">
            <span class="text-[11px] font-semibold text-slate-400 uppercase tracking-wider">Infrastructure Health</span>
            <div class="text-sm font-bold text-emerald-300 font-mono mt-2 flex items-center gap-1.5">
                <span class="w-2 h-2 rounded-full bg-emerald-400 animate-pulse"></span>
                99.98% MySQL Uptime
            </div>
            <span class="text-[10px] text-slate-400 mt-1 inline-block">Database: salon_crm_saas</span>
        </div>
    </div>

    <!-- Quick Action Launchpad -->
    <div class="bg-slate-900 rounded-xl border border-slate-800 p-4 mb-8">
        <h3 class="text-xs font-bold text-slate-300 uppercase tracking-wider mb-3">Super Admin Operations Launchpad</h3>
        <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
            <a href="{{ route('super-admin.companies.create') }}" class="p-3 rounded-lg bg-slate-950 border border-slate-800 hover:border-amber-500/40 text-left transition-colors group">
                <div class="text-lg mb-1">🏛️</div>
                <div class="text-xs font-bold text-white group-hover:text-amber-300">Create New Company</div>
                <div class="text-[11px] text-slate-400">Validate, seed tenant, and invite admin</div>
            </a>
            <a href="{{ route('super-admin.company-admins') }}" class="p-3 rounded-lg bg-slate-950 border border-slate-800 hover:border-amber-500/40 text-left transition-colors group">
                <div class="text-lg mb-1">👑</div>
                <div class="text-xs font-bold text-white group-hover:text-amber-300">Company Administrators</div>
                <div class="text-[11px] text-slate-400">Reassign or re-send setup tokens</div>
            </a>
            <a href="{{ route('super-admin.audit-logs') }}" class="p-3 rounded-lg bg-slate-950 border border-slate-800 hover:border-amber-500/40 text-left transition-colors group">
                <div class="text-lg mb-1">🛡️</div>
                <div class="text-xs font-bold text-white group-hover:text-amber-300">Security Audit Logs</div>
                <div class="text-[11px] text-slate-400">Audit all company & platform actions</div>
            </a>
            <a href="{{ route('super-admin.users') }}" class="p-3 rounded-lg bg-slate-950 border border-slate-800 hover:border-amber-500/40 text-left transition-colors group">
                <div class="text-lg mb-1">👥</div>
                <div class="text-xs font-bold text-white group-hover:text-amber-300">Platform Users</div>
                <div class="text-[11px] text-slate-400">Global users & super admin provisioning</div>
            </a>
        </div>
    </div>

    <!-- Two-Column Section: Recent Companies & Recent Audit Logs -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">

        <!-- Recent Companies Table -->
        <div class="bg-slate-900 rounded-xl border border-slate-800 overflow-hidden shadow-xl">
            <div class="p-4 border-b border-slate-800 flex items-center justify-between">
                <h3 class="text-xs font-bold text-slate-300 uppercase tracking-wider flex items-center gap-2">
                    <span>🏛️</span> Active Companies Directory
                </h3>
                <a href="{{ route('super-admin.companies.index') }}" class="text-xs text-amber-400 hover:underline">View All ({{ $stats['total_salons'] }}) →</a>
            </div>

            <div class="divide-y divide-slate-800/80">
                @forelse($recentTenants as $t)
                    @php $owner = $t->users->where('pivot.is_owner', true)->first(); @endphp
                    <div class="p-3.5 hover:bg-slate-800/40 transition-colors flex items-center justify-between gap-3">
                        <div class="flex items-center gap-3">
                            <div class="w-8 h-8 rounded-lg bg-amber-500/20 text-amber-400 border border-amber-500/30 flex items-center justify-center font-bold text-xs shrink-0">
                                {{ strtoupper(substr($t->business_name, 0, 1)) }}
                            </div>
                            <div>
                                <a href="{{ route('super-admin.companies.show', $t) }}" class="text-xs font-bold text-white hover:text-amber-300">{{ $t->business_name }}</a>
                                <div class="text-[11px] text-slate-400 flex items-center gap-2 mt-0.5">
                                    <span>Owner: <strong class="text-slate-300">{{ $owner?->name ?? 'Unassigned' }}</strong></span>
                                    <span>•</span>
                                    <span>{{ $t->branches->count() }} branches</span>
                                </div>
                            </div>
                        </div>

                        <div class="flex items-center gap-2 shrink-0">
                            <span class="px-2 py-0.5 rounded text-[10px] font-bold font-mono {{ $t->status === 'active' ? 'bg-emerald-500/20 text-emerald-300 border border-emerald-500/30' : 'bg-rose-500/20 text-rose-300 border border-rose-500/30' }}">
                                {{ ucfirst($t->status) }}
                            </span>
                            <a href="{{ route('super-admin.companies.show', $t) }}" class="p-1 rounded bg-slate-800 hover:bg-slate-700 text-slate-300 text-xs px-2">
                                Manage
                            </a>
                            <a href="{{ route('super-admin.impersonate', $t) }}" class="p-1 rounded bg-amber-500/20 hover:bg-amber-500/30 text-amber-300 border border-amber-500/30 text-[11px] px-2" title="Impersonate & Access Salon Context">
                                Enter ↗
                            </a>
                        </div>
                    </div>
                @empty
                    <div class="p-6 text-center text-xs text-slate-500">No companies found in database.</div>
                @endforelse
            </div>
        </div>

        <!-- Recent Audit Logs -->
        <div class="bg-slate-900 rounded-xl border border-slate-800 overflow-hidden shadow-xl">
            <div class="p-4 border-b border-slate-800 flex items-center justify-between">
                <h3 class="text-xs font-bold text-slate-300 uppercase tracking-wider flex items-center gap-2">
                    <span>🛡️</span> Live Platform Audit Trail
                </h3>
                <a href="{{ route('super-admin.audit-logs') }}" class="text-xs text-amber-400 hover:underline">Full Log →</a>
            </div>

            <div class="divide-y divide-slate-800/80">
                @forelse($recentLogs as $log)
                    <div class="p-3 hover:bg-slate-800/40 transition-colors flex items-start justify-between gap-3 text-xs">
                        <div>
                            <div class="font-medium text-slate-200">
                                <span class="text-amber-400 font-mono text-[11px]">{{ ucwords(str_replace('_', ' ', $log->action)) }}</span>
                                <span class="text-slate-400">• {{ $log->entity_type }} #{{ $log->entity_id }}</span>
                            </div>
                            <div class="text-[11px] text-slate-400 mt-0.5">
                                Actor: <span class="text-slate-300">{{ $log->user?->name ?? 'System' }}</span>
                                @if($log->tenant)
                                    | Tenant: <span class="text-slate-300">{{ $log->tenant->business_name }}</span>
                                @endif
                            </div>
                        </div>
                        <span class="text-[10px] font-mono text-slate-400 shrink-0">{{ $log->created_at->diffForHumans() }}</span>
                    </div>
                @empty
                    <div class="p-6 text-center text-xs text-slate-500">No audit logs recorded yet.</div>
                @endforelse
            </div>
        </div>
    </div>
</x-layouts.super-admin>
