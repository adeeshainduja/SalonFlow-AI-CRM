<x-layouts.app>
    <x-slot name="title">Platform Global Reports & Analytics</x-slot>

    <!-- Page Header -->
    <x-page-header title="Platform Reports & Telemetry" subtitle="SaaS multi-tenant infrastructure utilization, tenant distribution, and system performance" :breadcrumbs="['Reports' => null, 'Platform Telemetry' => null]" />

    <!-- Analytics Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-4 gap-4 mb-6">
        <x-metric-card
            label="Total Salons"
            :value="$totalTenants"
            icon="branches"
            periodText="100% Isolated tenant schemas"
        />

        <x-metric-card
            label="Branch Locations"
            :value="$totalBranches"
            icon="branches"
            periodText="Avg {{ round($totalBranches / max(1, $totalTenants), 1) }} locations per tenant"
        />

        <x-metric-card
            label="Registered Staff"
            :value="$totalStaff"
            icon="staff"
            periodText="Active staff across companies"
        />

        <x-metric-card
            label="Platform Accounts"
            :value="$totalUsers"
            icon="users"
            periodText="Super Admins and team users"
        />
    </div>

    <!-- Platform Breakdown Table -->
    <div class="salon-card p-5 bg-white border border-gray-200 rounded-xl">
        <h3 class="text-xs font-bold text-gray-900 uppercase tracking-wider mb-4">
            Tenant Resource Utilization Breakdown
        </h3>
        <div class="space-y-3 text-xs">
            @forelse(\App\Models\Tenant::with(['branches', 'staff', 'users'])->get() as $t)
                <div class="p-3.5 bg-gray-50/75 rounded-lg border border-gray-200 flex items-center justify-between hover:bg-gray-100/75 transition-colors">
                    <div>
                        <div class="font-bold text-gray-900">{{ $t->business_name }} <span class="font-mono text-xs text-navy font-normal">({{ $t->name }})</span></div>
                        <div class="text-[11px] text-gray-500 mt-0.5">
                            {{ $t->branches->count() }} branches • {{ $t->staff->count() }} staff • {{ $t->users->count() }} users • Currency: {{ $t->currency }}
                        </div>
                    </div>
                    <div class="flex items-center gap-2">
                        <x-status-badge :status="$t->status" />
                        <a href="{{ route('super-admin.companies.show', $t) }}" class="btn-secondary text-[11px] py-1 px-2.5">
                            Manage
                        </a>
                    </div>
                </div>
            @empty
                <div class="py-8 text-center text-gray-400 text-xs">
                    No tenant companies registered yet.
                </div>
            @endforelse
        </div>
    </div>
</x-layouts.app>
