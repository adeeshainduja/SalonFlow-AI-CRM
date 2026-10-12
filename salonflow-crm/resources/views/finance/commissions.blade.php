<x-layouts.app :currentTenant="$currentTenant" :currentBranch="$currentBranch">
    <x-slot name="title">Commission Tracking & Rules</x-slot>

    <x-page-header title="Commissions & Incentive Tiers" subtitle="Configure service and retail commission structures and monitor stylist payout accruals">
        <x-slot name="actions">
            <button type="button" onclick="window.showToast('Commission payout batch dispatched to payroll!', 'success')" class="btn-primary text-xs">
                Settle Accrued Commissions
            </button>
        </x-slot>
    </x-page-header>

    <!-- Commission Rules Cards -->
    <div class="mb-6">
        <h3 class="text-xs font-bold text-gray-500 uppercase tracking-wider mb-3">Active Tiered Commission Rules</h3>
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            @foreach($rules as $rule)
                <div class="salon-card p-4">
                    <span class="text-xs font-bold text-gray-900 block truncate">{{ $rule['service_tier'] }}</span>
                    <div class="text-2xl font-bold text-emerald-700 font-mono my-1">{{ $rule['commission_rate'] }}</div>
                    <p class="text-[11px] text-gray-500">Min: {{ $rule['min_threshold'] }}</p>
                    <span class="mt-2 inline-block text-[10px] font-semibold bg-emerald-50 text-emerald-800 border border-emerald-200 px-1.5 py-0.5 rounded">
                        {{ $rule['accelerator'] }}
                    </span>
                </div>
            @endforeach
        </div>
    </div>

    <!-- Staff Commission Accrual Table -->
    <div class="salon-card overflow-hidden">
        <div class="p-4 border-b border-gray-200 flex items-center justify-between">
            <h3 class="text-xs font-bold text-gray-700 uppercase tracking-wider">Stylist Accruals This Period</h3>
            <span class="text-xs text-gray-400">Oct 01 - Oct 15, 2026</span>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-gray-50/75 border-b border-gray-200 text-gray-500 uppercase tracking-wider font-semibold text-[11px]">
                    <tr>
                        <th class="px-5 py-3.5">Stylist</th>
                        <th class="px-5 py-3.5">Specialty</th>
                        <th class="px-5 py-3.5">Service Sales</th>
                        <th class="px-5 py-3.5">Retail Sales</th>
                        <th class="px-5 py-3.5">Base Rate</th>
                        <th class="px-5 py-3.5 font-bold text-emerald-700">Accrued Commission</th>
                        <th class="px-5 py-3.5">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 text-gray-700 font-mono">
                    @foreach($staff as $s)
                        <tr class="hover:bg-gray-50/75 transition-colors">
                            <td class="px-5 py-3.5 whitespace-nowrap font-sans font-bold text-gray-900">
                                {{ $s['name'] }}
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap font-sans text-gray-500">
                                {{ $s['category'] }}
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap text-gray-800">
                                ${{ number_format($s['today_revenue'] * 3.5, 2) }}
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap text-gray-800">
                                $420.00
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap font-bold text-gray-900">
                                {{ $s['commission_rate'] }}%
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap font-bold text-emerald-700 text-sm">
                                ${{ number_format(($s['today_revenue'] * 3.5 * ($s['commission_rate'] / 100)) + 63, 2) }}
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap font-sans">
                                <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-amber-50 text-amber-700 border border-amber-200">
                                    Accruing
                                </span>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</x-layouts.app>
