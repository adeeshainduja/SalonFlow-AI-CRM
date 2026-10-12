<x-layouts.super-admin>
    <x-slot name="title">Platform Tenant Management</x-slot>

    <!-- Super Admin Header -->
    <div class="mb-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-xl sm:text-2xl font-bold text-white tracking-tight">Platform Tenant Management</h1>
            <p class="text-xs text-slate-400 mt-0.5">Global SaaS tenant directory, infrastructure load, and tenant account statuses</p>
        </div>

        <div class="flex items-center gap-2">
            <button type="button" onclick="window.showToast('Platform telemetry metrics refreshed!', 'info')" class="text-xs bg-slate-800 hover:bg-slate-700 text-slate-200 border border-slate-700 px-3 py-1.5 rounded-lg">
                Refresh Telemetry
            </button>
        </div>
    </div>

    <!-- Global Platform Stats -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4 mb-6">
        <div class="bg-slate-950 p-4 rounded-xl border border-slate-800">
            <span class="text-[11px] font-semibold text-slate-400 uppercase tracking-wider">Active Salons</span>
            <div class="text-2xl font-bold text-white font-mono mt-1">{{ $stats['total_salons'] }} Tenants</div>
            <span class="text-[10px] text-emerald-400 font-semibold mt-1 inline-block">+1 added this month</span>
        </div>
        <div class="bg-slate-950 p-4 rounded-xl border border-slate-800">
            <span class="text-[11px] font-semibold text-slate-400 uppercase tracking-wider">Operating Branches</span>
            <div class="text-2xl font-bold text-white font-mono mt-1">{{ $stats['active_branches'] }} Locations</div>
            <span class="text-[10px] text-slate-500 mt-1 inline-block">Distributed multi-tenant</span>
        </div>
        <div class="bg-slate-950 p-4 rounded-xl border border-slate-800">
            <span class="text-[11px] font-semibold text-slate-400 uppercase tracking-wider">Registered Stylists</span>
            <div class="text-2xl font-bold text-amber-400 font-mono mt-1">{{ $stats['active_staff'] }} Active</div>
            <span class="text-[10px] text-slate-500 mt-1 inline-block">Clocked in today</span>
        </div>
        <div class="bg-slate-950 p-4 rounded-xl border border-slate-800">
            <span class="text-[11px] font-semibold text-slate-400 uppercase tracking-wider">Platform Gross Volume</span>
            <div class="text-2xl font-bold text-emerald-400 font-mono mt-1">{{ $stats['total_platform_mrr'] }}</div>
            <span class="text-[10px] text-emerald-500 font-semibold mt-1 inline-block">+18% processing growth</span>
        </div>
        <div class="bg-slate-950 p-4 rounded-xl border border-slate-800">
            <span class="text-[11px] font-semibold text-slate-400 uppercase tracking-wider">Infrastructure Health</span>
            <div class="text-2xl font-bold text-white font-mono mt-1">{{ $stats['system_health'] }}</div>
            <span class="text-[10px] text-emerald-400 font-semibold mt-1 inline-block">All MySQL nodes healthy</span>
        </div>
    </div>

    <!-- Tenant Directory Table -->
    <div class="bg-slate-950 rounded-xl border border-slate-800 overflow-hidden shadow-xl">
        <div class="p-4 border-b border-slate-800 flex items-center justify-between">
            <h3 class="text-xs font-bold text-slate-300 uppercase tracking-wider">Tenant Directory & Service Level</h3>
            <span class="text-xs text-slate-500">Database: salon_crm_saas</span>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-900/80 border-b border-slate-800 text-slate-400 uppercase text-[10px] font-semibold">
                    <tr>
                        <th class="px-5 py-3.5">Tenant Name</th>
                        <th class="px-5 py-3.5">Owner & Contact</th>
                        <th class="px-5 py-3.5">Branches</th>
                        <th class="px-5 py-3.5">Staff Count</th>
                        <th class="px-5 py-3.5">Monthly Volume</th>
                        <th class="px-5 py-3.5">Provisioned Date</th>
                        <th class="px-5 py-3.5">Account Status</th>
                        <th class="px-5 py-3.5 text-right">Admin Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-800 text-slate-300">
                    @foreach($tenants as $ten)
                        <tr class="hover:bg-slate-900/50 transition-colors">
                            <td class="px-5 py-3.5 font-bold text-white whitespace-nowrap">
                                <div class="flex items-center gap-2.5">
                                    <div class="w-7 h-7 rounded bg-amber-500/20 text-amber-400 border border-amber-500/30 flex items-center justify-center font-bold text-xs">
                                        {{ substr($ten['name'], 0, 1) }}
                                    </div>
                                    <span>{{ $ten['name'] }}</span>
                                </div>
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap">
                                <p class="text-white font-medium">{{ $ten['owner'] }}</p>
                                <p class="text-[11px] text-slate-500">{{ $ten['email'] }}</p>
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap font-mono">
                                {{ $ten['branches'] }} locations
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap font-mono">
                                {{ $ten['staff'] }} staff
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap font-mono font-bold text-emerald-400">
                                {{ $ten['monthly_volume'] }}
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap font-mono text-slate-500 text-[11px]">
                                {{ $ten['created_at'] }}
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap">
                                <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-emerald-500/20 text-emerald-300 border border-emerald-500/30">
                                    {{ $ten['status'] }}
                                </span>
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap text-right space-x-1">
                                <button type="button" onclick="toggleTenantStatusDemo('{{ $ten['name'] }}')" class="bg-slate-800 hover:bg-slate-700 text-slate-200 border border-slate-700 text-[11px] px-2.5 py-1 rounded">
                                    Suspend / Activate
                                </button>
                                <a href="{{ route('dashboard', ['tenant_id' => $ten['id']]) }}" class="bg-amber-500/20 text-amber-300 hover:bg-amber-500/30 border border-amber-500/30 text-[11px] px-2.5 py-1 rounded inline-block">
                                    Impersonate ↗
                                </a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <script>
        function toggleTenantStatusDemo(name) {
            window.showToast(`Tenant status toggle simulated for ${name}.`, 'info');
        }
    </script>
</x-layouts.super-admin>
