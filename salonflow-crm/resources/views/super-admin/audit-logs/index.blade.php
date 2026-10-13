<x-layouts.super-admin>
    <x-slot name="title">Platform Audit Logs</x-slot>

    <!-- Header Section -->
    <div class="mb-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-xl sm:text-2xl font-bold text-white tracking-tight flex items-center gap-2">
                <span>Platform Security Audit Trail</span>
                <span class="text-xs font-mono bg-amber-500/20 text-amber-300 border border-amber-500/30 px-2 py-0.5 rounded">Compliance & Security</span>
            </h1>
            <p class="text-xs text-slate-400 mt-0.5">Immutable record of all sensitive operations, tenant provisioning, context switches, and permission edits</p>
        </div>
    </div>

    <!-- Filter Bar -->
    <form method="GET" action="{{ route('super-admin.audit-logs') }}" class="bg-slate-900 p-3.5 rounded-xl border border-slate-800 mb-6 flex flex-col sm:flex-row items-center gap-3 text-xs">
        <div class="flex-1 w-full">
            <input type="text" name="action" value="{{ request('action') }}" placeholder="Filter by action (e.g. company_created, impersonate, user_login)..."
                   class="w-full bg-slate-950 border border-slate-800 rounded-lg px-3 py-2 text-white placeholder-slate-500 focus:outline-none focus:border-amber-500">
        </div>

        <div class="w-full sm:w-64">
            <select name="tenant_id" class="w-full bg-slate-950 border border-slate-800 rounded-lg px-3 py-2 text-slate-300 focus:outline-none focus:border-amber-500">
                <option value="">All Companies / Global Actions</option>
                @foreach($tenants as $ten)
                    <option value="{{ $ten->id }}" {{ request('tenant_id') == $ten->id ? 'selected' : '' }}>
                        {{ $ten->business_name }}
                    </option>
                @endforeach
            </select>
        </div>

        <button type="submit" class="px-4 py-2 rounded-lg bg-slate-800 hover:bg-slate-700 text-white font-medium shrink-0">
            Apply Filters
        </button>

        @if(request('action') || request('tenant_id'))
            <a href="{{ route('super-admin.audit-logs') }}" class="px-2.5 py-2 text-slate-400 hover:text-white shrink-0">Clear</a>
        @endif
    </form>

    <!-- Audit Logs Table -->
    <div class="bg-slate-900 rounded-xl border border-slate-800 overflow-hidden shadow-xl">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-950/80 border-b border-slate-800 text-slate-400 uppercase text-[10px] font-semibold tracking-wider">
                    <tr>
                        <th class="px-5 py-3.5">Timestamp</th>
                        <th class="px-5 py-3.5">Action Event</th>
                        <th class="px-5 py-3.5">Entity</th>
                        <th class="px-5 py-3.5">Actor User</th>
                        <th class="px-5 py-3.5">Tenant Scoped</th>
                        <th class="px-5 py-3.5">Network IP</th>
                        <th class="px-5 py-3.5 text-right">Payload Details</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-800 text-slate-300">
                    @forelse($logs as $log)
                        <tr class="hover:bg-slate-800/40 transition-colors">
                            <td class="px-5 py-3.5 whitespace-nowrap font-mono text-[11px] text-slate-400">
                                <div>{{ $log->created_at->format('Y-m-d H:i:s') }}</div>
                                <div class="text-[10px] text-slate-500">{{ $log->created_at->diffForHumans() }}</div>
                            </td>

                            <td class="px-5 py-3.5 whitespace-nowrap">
                                <span class="px-2 py-0.5 rounded text-[10px] font-bold font-mono bg-amber-500/20 text-amber-300 border border-amber-500/30">
                                    {{ $log->action }}
                                </span>
                            </td>

                            <td class="px-5 py-3.5 whitespace-nowrap font-medium text-white">
                                {{ $log->entity_type }}
                                @if($log->entity_id)
                                    <span class="text-slate-400 font-mono text-[11px]">#{{ $log->entity_id }}</span>
                                @endif
                            </td>

                            <td class="px-5 py-3.5 whitespace-nowrap">
                                @if($log->user)
                                    <div class="font-medium text-white">{{ $log->user->name }}</div>
                                    <div class="text-[11px] font-mono text-slate-500">{{ $log->user->email }}</div>
                                @else
                                    <span class="text-slate-500 italic text-[11px]">System / Daemon</span>
                                @endif
                            </td>

                            <td class="px-5 py-3.5 whitespace-nowrap">
                                @if($log->tenant)
                                    <span class="px-2 py-0.5 rounded bg-slate-800 text-slate-300 border border-slate-700 text-[11px]">
                                        {{ $log->tenant->business_name }}
                                    </span>
                                @else
                                    <span class="text-amber-400/80 font-mono text-[10px]">GLOBAL PLATFORM</span>
                                @endif
                            </td>

                            <td class="px-5 py-3.5 whitespace-nowrap font-mono text-[11px] text-slate-400">
                                {{ $log->ip_address ?: '127.0.0.1' }}
                            </td>

                            <td class="px-5 py-3.5 whitespace-nowrap text-right">
                                @if($log->new_values || $log->old_values)
                                    <button type="button"
                                            onclick="alert('Audit Payload:\n\n' + JSON.stringify({{ json_encode(['old' => $log->old_values, 'new' => $log->new_values]) }}, null, 2))"
                                            class="px-2 py-1 rounded bg-slate-800 hover:bg-slate-700 text-slate-200 border border-slate-700 text-[11px]">
                                        View JSON
                                    </button>
                                @else
                                    <span class="text-slate-600 text-[11px]">—</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-5 py-8 text-center text-slate-500 text-xs">No audit logs matching this query.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($logs->hasPages())
            <div class="p-4 border-t border-slate-800">
                {{ $logs->links() }}
            </div>
        @endif
    </div>
</x-layouts.super-admin>
