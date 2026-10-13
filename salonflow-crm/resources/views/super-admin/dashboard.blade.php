<x-layouts.app>
    <x-slot name="title">Platform Overview & Dashboard</x-slot>

    <!-- Page Header -->
    <x-page-header title="Platform Overview & Dashboard" subtitle="Global SaaS tenant directory, operational metrics, and multi-tenant platform administration">
        <x-slot name="actions">
            <a href="{{ route('super-admin.companies.create') }}" class="btn-primary text-xs flex items-center gap-1.5 shadow-xs">
                <x-icon name="plus" class="w-3.5 h-3.5" />
                <span>Create Company</span>
            </a>
        </x-slot>
    </x-page-header>

    @if(session('success'))
        <div class="mb-4 p-3 bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs rounded-lg flex items-center justify-between">
            <span>{{ session('success') }}</span>
            <button type="button" onclick="this.parentElement.remove()" class="text-emerald-500 hover:text-emerald-800">✕</button>
        </div>
    @endif
    @if(session('info'))
        <div class="mb-4 p-3 bg-blue-50 border border-blue-200 text-blue-800 text-xs rounded-lg flex items-center justify-between">
            <span>{{ session('info') }}</span>
            <button type="button" onclick="this.parentElement.remove()" class="text-blue-500 hover:text-blue-800">✕</button>
        </div>
    @endif

    <!-- Performance Metric Tiles (White cards, Navy icons, Black numbers) -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4 mb-6">
        <x-metric-card
            label="Total Companies"
            :value="$stats['total_salons']"
            icon="branches"
            periodText="{{ $stats['active_salons'] }} Active • {{ $stats['suspended_salons'] }} Suspended"
        />

        <x-metric-card
            label="Active Companies"
            :value="$stats['active_salons']"
            icon="sparkles"
            periodText="Authorized operating salons"
        />

        <x-metric-card
            label="Company Administrators"
            :value="$stats['company_admins']"
            icon="staff"
            periodText="Assigned tenant owners"
        />

        <x-metric-card
            label="Company Users"
            :value="$stats['company_users']"
            icon="users"
            periodText="Staff & team members"
        />

        <x-metric-card
            label="Total Branches"
            :value="$stats['active_branches']"
            icon="branches"
            periodText="Operating salon locations"
        />
    </div>

    <!-- Platform Administration Launchpad -->
    <div class="salon-card p-4 mb-6 bg-white border border-gray-200 rounded-xl">
        <div class="text-xs font-bold text-gray-900 uppercase tracking-wider mb-3">Platform Administration Hub</div>
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 text-xs">
            <a href="{{ route('super-admin.companies.create') }}"
               class="p-3 rounded-lg border border-gray-200 bg-gray-50/50 hover:bg-white hover:border-navy hover:shadow-xs transition-all group flex items-start gap-3">
                <div class="w-8 h-8 rounded-lg bg-indigo-50 text-navy flex items-center justify-center shrink-0 group-hover:bg-[#161E54] group-hover:text-white transition-colors">
                    <x-icon name="plus" class="w-4 h-4" />
                </div>
                <div>
                    <span class="font-bold text-gray-900 block group-hover:text-navy">Create Company</span>
                    <span class="text-[11px] text-gray-500">Provision tenant & assign admin</span>
                </div>
            </a>

            <a href="{{ route('super-admin.company-admins') }}"
               class="p-3 rounded-lg border border-gray-200 bg-gray-50/50 hover:bg-white hover:border-navy hover:shadow-xs transition-all group flex items-start gap-3">
                <div class="w-8 h-8 rounded-lg bg-indigo-50 text-navy flex items-center justify-center shrink-0 group-hover:bg-[#161E54] group-hover:text-white transition-colors">
                    <x-icon name="staff" class="w-4 h-4" />
                </div>
                <div>
                    <span class="font-bold text-gray-900 block group-hover:text-navy">Company Administrators</span>
                    <span class="text-[11px] text-gray-500">Manage tenant owners & invites</span>
                </div>
            </a>

            <a href="{{ route('super-admin.users') }}"
               class="p-3 rounded-lg border border-gray-200 bg-gray-50/50 hover:bg-white hover:border-navy hover:shadow-xs transition-all group flex items-start gap-3">
                <div class="w-8 h-8 rounded-lg bg-indigo-50 text-navy flex items-center justify-center shrink-0 group-hover:bg-[#161E54] group-hover:text-white transition-colors">
                    <x-icon name="users" class="w-4 h-4" />
                </div>
                <div>
                    <span class="font-bold text-gray-900 block group-hover:text-navy">Platform Users</span>
                    <span class="text-[11px] text-gray-500">Super Admins & tenant accounts</span>
                </div>
            </a>

            <a href="{{ route('super-admin.audit-logs') }}"
               class="p-3 rounded-lg border border-gray-200 bg-gray-50/50 hover:bg-white hover:border-navy hover:shadow-xs transition-all group flex items-start gap-3">
                <div class="w-8 h-8 rounded-lg bg-indigo-50 text-navy flex items-center justify-center shrink-0 group-hover:bg-[#161E54] group-hover:text-white transition-colors">
                    <x-icon name="activity" class="w-4 h-4" />
                </div>
                <div>
                    <span class="font-bold text-gray-900 block group-hover:text-navy">Activity Logs</span>
                    <span class="text-[11px] text-gray-500">Audit trail & security telemetry</span>
                </div>
            </a>
        </div>
    </div>

    <!-- Two-Column Layout: Registered Companies & Platform Audit Logs -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

        <!-- Registered Companies Directory (2/3 width) -->
        <div class="lg:col-span-2 salon-card overflow-hidden bg-white border border-gray-200 rounded-xl">
            <div class="p-4 border-b border-gray-200 flex items-center justify-between">
                <div>
                    <h3 class="text-xs font-bold text-gray-900 uppercase tracking-wider flex items-center gap-2">
                        <x-icon name="branches" class="w-4 h-4 text-navy" />
                        <span>Registered Companies Directory</span>
                    </h3>
                    <p class="text-[11px] text-gray-500 mt-0.5">Select any company workspace to enter or manage its operations</p>
                </div>
                <a href="{{ route('super-admin.companies.index') }}" class="text-xs font-semibold text-navy hover:underline">
                    View All ({{ $stats['total_salons'] }}) →
                </a>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="bg-gray-50/75 border-b border-gray-200 text-gray-500 uppercase tracking-wider font-semibold text-[11px]">
                        <tr>
                            <th class="px-5 py-3">Company Name</th>
                            <th class="px-5 py-3">Admin</th>
                            <th class="px-5 py-3">Branches</th>
                            <th class="px-5 py-3">Status</th>
                            <th class="px-5 py-3 text-right">Workspace Access</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 text-gray-700">
                        @forelse($recentTenants as $t)
                            @php
                                $owner = $t->users->where('pivot.is_owner', true)->first();
                            @endphp
                            <tr class="hover:bg-gray-50/75 transition-colors">
                                <td class="px-5 py-3.5 whitespace-nowrap">
                                    <div class="flex items-center gap-2.5">
                                        <div class="w-8 h-8 rounded-lg bg-navy/10 text-navy font-bold text-xs flex items-center justify-center shrink-0">
                                            {{ strtoupper(substr($t->business_name, 0, 1)) }}
                                        </div>
                                        <div>
                                            <a href="{{ route('super-admin.companies.show', $t) }}" class="font-bold text-gray-900 hover:text-navy">
                                                {{ $t->business_name }}
                                            </a>
                                            <div class="text-[11px] text-gray-400 font-mono">{{ $t->name }} • {{ $t->currency }}</div>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-5 py-3.5 whitespace-nowrap">
                                    @if($owner)
                                        <div class="font-medium text-gray-900">{{ $owner->name }}</div>
                                        <div class="text-[11px] text-gray-400 font-mono">{{ $owner->email }}</div>
                                    @else
                                        <span class="text-gray-400 italic text-[11px]">Unassigned</span>
                                    @endif
                                </td>
                                <td class="px-5 py-3.5 whitespace-nowrap font-mono text-gray-700">
                                    {{ $t->branches->count() }} locations
                                </td>
                                <td class="px-5 py-3.5 whitespace-nowrap">
                                    <x-status-badge :status="$t->status" />
                                </td>
                                <td class="px-5 py-3.5 whitespace-nowrap text-right space-x-1.5">
                                    <a href="{{ route('super-admin.impersonate', $t) }}"
                                       class="btn-primary text-[11px] py-1 px-2.5 inline-flex items-center gap-1"
                                       title="Enter authorized company workspace">
                                        <span>Enter Workspace</span>
                                        <x-icon name="external-link" class="w-3 h-3" />
                                    </a>
                                    <a href="{{ route('super-admin.companies.show', $t) }}" class="btn-secondary text-[11px] py-1 px-2.5 inline-block">
                                        Manage
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="py-8 text-center text-gray-500">
                                    <div class="max-w-xs mx-auto">
                                        <x-icon name="branches" class="w-8 h-8 text-gray-400 mx-auto mb-2 opacity-50" />
                                        <p class="font-semibold text-gray-800 text-xs">No companies registered yet</p>
                                        <p class="text-[11px] text-gray-500 mt-0.5">Click Create Company to provision your first SaaS salon tenant.</p>
                                        <div class="mt-3">
                                            <a href="{{ route('super-admin.companies.create') }}" class="btn-primary text-xs py-1.5 px-3">
                                                Create Company
                                            </a>
                                        </div>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Recent Audit Trail (1/3 width) -->
        <div class="salon-card overflow-hidden bg-white border border-gray-200 rounded-xl flex flex-col">
            <div class="p-4 border-b border-gray-200 flex items-center justify-between">
                <div>
                    <h3 class="text-xs font-bold text-gray-900 uppercase tracking-wider flex items-center gap-2">
                        <x-icon name="activity" class="w-4 h-4 text-navy" />
                        <span>Platform Security Trail</span>
                    </h3>
                    <p class="text-[11px] text-gray-500 mt-0.5">Audited events & administrative actions</p>
                </div>
                <a href="{{ route('super-admin.audit-logs') }}" class="text-xs font-semibold text-navy hover:underline">
                    View Logs →
                </a>
            </div>

            <div class="divide-y divide-gray-100 flex-1 overflow-y-auto max-h-[380px] text-xs">
                @forelse($recentLogs as $log)
                    <div class="p-3.5 hover:bg-gray-50 transition-colors">
                        <div class="flex items-center justify-between gap-2 mb-1">
                            <span class="font-mono text-[10px] font-bold text-navy bg-navy/5 border border-navy/10 px-1.5 py-0.5 rounded">
                                {{ $log->action }}
                            </span>
                            <span class="text-[10px] text-gray-400">{{ $log->created_at->diffForHumans() }}</span>
                        </div>
                        <p class="text-[11px] text-gray-700">
                            Actor: <strong class="text-gray-900">{{ $log->user ? $log->user->name : 'System' }}</strong>
                            @if($log->tenant)
                                • <span class="text-gray-500">{{ $log->tenant->business_name }}</span>
                            @endif
                        </p>
                    </div>
                @empty
                    <div class="p-8 text-center text-gray-400 text-xs">
                        No platform audit logs recorded yet.
                    </div>
                @endforelse
            </div>
        </div>

    </div>
</x-layouts.app>
