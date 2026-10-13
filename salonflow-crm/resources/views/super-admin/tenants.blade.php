<x-layouts.app>
    <x-slot name="title">Platform Tenant Management</x-slot>

    <!-- Page Header -->
    <x-page-header title="Platform Tenant Management" subtitle="Global SaaS tenant directory, infrastructure load, and tenant account statuses" :breadcrumbs="['Administration' => null, 'Tenants' => null]">
        <x-slot name="actions">
            <a href="{{ route('super-admin.companies.create') }}" class="btn-primary text-xs flex items-center gap-1.5">
                <x-icon name="plus" class="w-3.5 h-3.5" />
                <span>Create Company</span>
            </a>
        </x-slot>
    </x-page-header>

    <!-- Global Platform Stats -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
        <x-metric-card
            label="Active Salons"
            :value="$stats['total_salons'] . ' Tenants'"
            icon="branches"
            periodText="Registered SaaS companies"
        />

        <x-metric-card
            label="Operating Branches"
            :value="$stats['active_branches'] . ' Locations'"
            icon="branches"
            periodText="Distributed multi-tenant"
        />

        <x-metric-card
            label="Registered Stylists"
            :value="$stats['active_staff'] . ' Active'"
            icon="staff"
            periodText="Operating staff members"
        />

        <x-metric-card
            label="Infrastructure Health"
            :value="$stats['system_health']"
            icon="sparkles"
            periodText="All MySQL database nodes healthy"
        />
    </div>

    <!-- Tenant Directory Table -->
    <div class="salon-card overflow-hidden bg-white border border-gray-200 rounded-xl">
        <div class="p-4 border-b border-gray-200 flex items-center justify-between">
            <h3 class="text-xs font-bold text-gray-900 uppercase tracking-wider">Tenant Directory & Service Level</h3>
            <span class="text-xs text-gray-500 font-mono">Database: salon_crm_saas</span>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-gray-50/75 border-b border-gray-200 text-gray-500 uppercase text-[11px] font-semibold tracking-wider">
                    <tr>
                        <th class="px-5 py-3.5">Tenant Name</th>
                        <th class="px-5 py-3.5">Owner & Contact</th>
                        <th class="px-5 py-3.5">Branches</th>
                        <th class="px-5 py-3.5">Staff</th>
                        <th class="px-5 py-3.5">Status</th>
                        <th class="px-5 py-3.5 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 text-gray-700">
                    @forelse($tenants as $ten)
                        <tr class="hover:bg-gray-50/75 transition-colors">
                            <td class="px-5 py-3.5 whitespace-nowrap">
                                <span class="font-bold text-gray-900">{{ $ten['name'] }}</span>
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap">
                                <div class="font-medium text-gray-900">{{ $ten['owner'] }}</div>
                                <div class="text-[11px] text-gray-400 font-mono">{{ $ten['email'] }}</div>
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap font-mono text-gray-700">
                                {{ $ten['branches'] }} locations
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap font-mono text-gray-700">
                                {{ $ten['staff'] }} staff
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap">
                                <x-status-badge :status="$ten['status']" />
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap text-right space-x-1">
                                <a href="{{ route('super-admin.companies.show', $ten['id']) }}" class="btn-secondary text-[11px] py-1 px-2.5">
                                    Manage
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-12 text-center text-gray-400 text-xs">
                                No tenants found.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</x-layouts.app>
