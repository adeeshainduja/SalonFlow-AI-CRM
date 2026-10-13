<x-layouts.app>
    <x-slot name="title">Platform Audit Logs</x-slot>

    <!-- Page Header -->
    <x-page-header title="Platform Security Audit Trail" subtitle="Immutable compliance record of all sensitive operations, tenant provisioning, context switches, and permission changes" :breadcrumbs="['Administration' => null, 'Activity Log' => null]" />

    <!-- Filter Bar -->
    <div class="salon-card p-3.5 mb-6 bg-white border border-gray-200 rounded-xl">
        <form method="GET" action="{{ route('super-admin.audit-logs') }}" class="flex flex-col sm:flex-row items-center gap-3 text-xs">
            <div class="flex-1 w-full">
                <input type="text"
                       name="action"
                       value="{{ request('action') }}"
                       placeholder="Filter by action (e.g. company_created, user_login, tenant_impersonate)..."
                       class="w-full bg-gray-50 border border-gray-200 rounded-lg px-3 py-2 text-xs text-gray-900 placeholder-gray-400 focus:outline-none focus:ring-1 focus:ring-navy focus:bg-white">
            </div>

            <div class="w-full sm:w-64">
                <select name="tenant_id" class="w-full bg-gray-50 border border-gray-200 rounded-lg px-3 py-2 text-xs text-gray-700 focus:outline-none focus:ring-1 focus:ring-navy focus:bg-white">
                    <option value="">All Companies / Global Actions</option>
                    @foreach($tenants as $ten)
                        <option value="{{ $ten->id }}" {{ request('tenant_id') == $ten->id ? 'selected' : '' }}>
                            {{ $ten->business_name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <button type="submit" class="btn-primary text-xs py-2 px-4 shrink-0">
                Apply Filters
            </button>

            @if(request('action') || request('tenant_id'))
                <a href="{{ route('super-admin.audit-logs') }}" class="btn-secondary text-xs py-2 px-3 shrink-0">
                    Clear
                </a>
            @endif
        </form>
    </div>

    <!-- Audit Logs Table -->
    <div class="salon-card overflow-hidden bg-white border border-gray-200 rounded-xl">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-gray-50/75 border-b border-gray-200 text-gray-500 uppercase text-[10px] font-semibold tracking-wider">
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
                <tbody class="divide-y divide-gray-100 text-gray-700">
                    @forelse($logs as $log)
                        <tr class="hover:bg-gray-50/75 transition-colors">
                            <td class="px-5 py-3.5 whitespace-nowrap font-mono text-[11px] text-gray-500">
                                <div>{{ $log->created_at->format('Y-m-d H:i:s') }}</div>
                                <div class="text-[10px] text-gray-400">{{ $log->created_at->diffForHumans() }}</div>
                            </td>

                            <td class="px-5 py-3.5 whitespace-nowrap">
                                <span class="px-2 py-0.5 rounded text-[10px] font-bold font-mono bg-navy/10 text-navy border border-navy/20">
                                    {{ $log->action }}
                                </span>
                            </td>

                            <td class="px-5 py-3.5 whitespace-nowrap font-medium text-gray-900">
                                {{ $log->entity_type }}
                                @if($log->entity_id)
                                    <span class="text-gray-400 font-mono text-[11px]">#{{ $log->entity_id }}</span>
                                @endif
                            </td>

                            <td class="px-5 py-3.5 whitespace-nowrap">
                                @if($log->user)
                                    <div class="font-medium text-gray-900">{{ $log->user->name }}</div>
                                    <div class="font-mono text-[10px] text-gray-400">{{ $log->user->email }}</div>
                                @else
                                    <span class="text-gray-400 italic">System Automation</span>
                                @endif
                            </td>

                            <td class="px-5 py-3.5 whitespace-nowrap">
                                @if($log->tenant)
                                    <span class="text-gray-900 font-medium">{{ $log->tenant->business_name }}</span>
                                @else
                                    <span class="text-gray-400 italic text-[11px]">Platform Core Scope</span>
                                @endif
                            </td>

                            <td class="px-5 py-3.5 whitespace-nowrap font-mono text-[11px] text-gray-500">
                                {{ $log->ip_address ?: '127.0.0.1' }}
                            </td>

                            <td class="px-5 py-3.5 whitespace-nowrap text-right">
                                @if($log->new_values || $log->old_values)
                                    <button type="button"
                                            onclick="alert(JSON.stringify(@js($log->new_values ?? $log->old_values), null, 2))"
                                            class="btn-secondary text-[11px] py-1 px-2">
                                        View Payload
                                    </button>
                                @else
                                    <span class="text-gray-300">—</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="py-12 text-center text-gray-400 text-xs">
                                No security audit log records found matching your filters.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</x-layouts.app>
