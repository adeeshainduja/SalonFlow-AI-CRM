<x-layouts.app :currentTenant="$currentTenant" :currentBranch="$currentBranch">
    <x-slot name="title">Loyalty & Rewards Program</x-slot>

    <x-page-header title="Loyalty & VIP Rewards" subtitle="Customer retention point tiers, redemption catalog, and rewards accrual rules">
        <x-slot name="actions">
            <button type="button" onclick="window.showToast('Loyalty tier rules updated!', 'success')" class="btn-primary text-xs">
                Update Rules
            </button>
        </x-slot>
    </x-page-header>

    <!-- Tier Levels Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
        @foreach($tiers as $t)
            <div class="salon-card p-4">
                <span class="text-xs font-bold text-gray-900 block truncate">{{ $t['name'] }}</span>
                <div class="text-xl font-bold text-indigo-700 font-mono my-1">{{ $t['min_points'] }}+ pts</div>
                <p class="text-[11px] text-gray-500 font-semibold">{{ $t['earn_rate'] }}</p>
                <div class="mt-3 pt-2 border-t border-gray-100 text-[11px] text-gray-600">
                    {{ $t['perks'] }}
                </div>
            </div>
        @endforeach
    </div>

    <!-- Customer Points Ledger Table -->
    <div class="salon-card overflow-hidden">
        <div class="p-4 border-b border-gray-200 flex items-center justify-between">
            <h3 class="text-xs font-bold text-gray-700 uppercase tracking-wider">Top Customer Loyalty Balances</h3>
            <span class="text-xs text-gray-400">Total points in circulation: 24,800 pts</span>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-gray-50/75 border-b border-gray-200 text-gray-500 uppercase tracking-wider font-semibold text-[11px]">
                    <tr>
                        <th class="px-5 py-3.5">Customer</th>
                        <th class="px-5 py-3.5">Tier</th>
                        <th class="px-5 py-3.5">Available Balance</th>
                        <th class="px-5 py-3.5">Completed Visits</th>
                        <th class="px-5 py-3.5">Total Lifetime Value</th>
                        <th class="px-5 py-3.5 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 text-gray-700">
                    @foreach($customers as $c)
                        <tr class="hover:bg-gray-50/75 transition-colors">
                            <td class="px-5 py-3.5 whitespace-nowrap font-bold text-gray-900">
                                {{ $c['name'] }}
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap">
                                <x-status-badge :status="$c['membership']" />
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap font-mono font-bold text-indigo-700 text-sm">
                                {{ number_format($c['loyalty_points']) }} pts
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap font-mono">
                                {{ $c['total_visits'] }} visits
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap font-mono font-bold text-gray-900">
                                ${{ number_format($c['total_spend'], 2) }}
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap text-right">
                                <button type="button" onclick="window.showToast('Adjusted points for {{ $c['name'] }}', 'success')" class="btn-secondary text-[11px] px-2.5 py-1">
                                    + Add Bonus Pts
                                </button>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</x-layouts.app>
