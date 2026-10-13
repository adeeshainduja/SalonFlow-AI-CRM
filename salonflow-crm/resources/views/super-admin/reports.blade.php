<x-layouts.super-admin>
    <x-slot name="title">Platform Global Reports & Analytics</x-slot>

    <!-- Header Section -->
    <div class="mb-6 flex items-center justify-between">
        <div>
            <h1 class="text-xl sm:text-2xl font-bold text-white tracking-tight flex items-center gap-2">
                <span>Platform Reports & Telemetry</span>
            </h1>
            <p class="text-xs text-slate-400 mt-0.5">SaaS multi-tenant infrastructure utilization, tenant distribution, and system performance</p>
        </div>
    </div>

    <!-- Analytics Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-4 gap-4 mb-6">
        <div class="bg-slate-900 p-4 rounded-xl border border-slate-800">
            <span class="text-[11px] font-semibold text-slate-400 uppercase tracking-wider">Total Salons</span>
            <div class="text-2xl font-bold text-white font-mono mt-1">{{ $totalTenants }}</div>
            <span class="text-[10px] text-emerald-400 font-semibold mt-1 inline-block">100% Isolated Data</span>
        </div>
        <div class="bg-slate-900 p-4 rounded-xl border border-slate-800">
            <span class="text-[11px] font-semibold text-slate-400 uppercase tracking-wider">Branch Locations</span>
            <div class="text-2xl font-bold text-white font-mono mt-1">{{ $totalBranches }}</div>
            <span class="text-[10px] text-slate-400 mt-1 inline-block">Avg {{ round($totalBranches / max(1, $totalTenants), 1) }} per tenant</span>
        </div>
        <div class="bg-slate-900 p-4 rounded-xl border border-slate-800">
            <span class="text-[11px] font-semibold text-slate-400 uppercase tracking-wider">Registered Staff</span>
            <div class="text-2xl font-bold text-amber-400 font-mono mt-1">{{ $totalStaff }}</div>
            <span class="text-[10px] text-slate-400 mt-1 inline-block">Active staff records</span>
        </div>
        <div class="bg-slate-900 p-4 rounded-xl border border-slate-800">
            <span class="text-[11px] font-semibold text-slate-400 uppercase tracking-wider">Platform Accounts</span>
            <div class="text-2xl font-bold text-emerald-400 font-mono mt-1">{{ $totalUsers }}</div>
            <span class="text-[10px] text-slate-400 mt-1 inline-block">Role-based users</span>
        </div>
    </div>

    <!-- Platform Breakdown Table -->
    <div class="bg-slate-900 rounded-xl border border-slate-800 p-5">
        <h3 class="text-xs font-bold text-slate-300 uppercase tracking-wider mb-4">Tenant Resource Utilization Breakdown</h3>
        <div class="space-y-3 text-xs">
            @foreach(\App\Models\Tenant::with(['branches', 'staff', 'users'])->get() as $t)
                <div class="p-3 bg-slate-950 rounded-lg border border-slate-800 flex items-center justify-between">
                    <div>
                        <div class="font-bold text-white">{{ $t->business_name }} ({{ $t->name }})</div>
                        <div class="text-[11px] text-slate-400 mt-0.5">
                            {{ $t->branches->count() }} branches • {{ $t->staff->count() }} staff • {{ $t->users->count() }} users • Currency: {{ $t->currency }}
                        </div>
                    </div>
                    <span class="px-2 py-0.5 rounded text-[10px] font-mono font-bold bg-emerald-500/20 text-emerald-300">
                        {{ ucfirst($t->status) }}
                    </span>
                </div>
            @endforeach
        </div>
    </div>
</x-layouts.super-admin>
