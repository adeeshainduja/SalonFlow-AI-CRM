<x-layouts.app :currentTenant="$currentTenant" :currentBranch="$currentBranch">
    <x-slot name="title">Operating Expenses & Bills</x-slot>

    <x-page-header title="Expenses & Operational Costs" subtitle="Track inventory purchases, salon supplies, utilities, and commercial overhead">
        <x-slot name="actions">
            <button type="button" onclick="window.exportTableToCSV('expenses-table', 'expenses.csv')" class="btn-secondary text-xs">
                <x-icon name="download" class="w-3.5 h-3.5" /> Export Expenses
            </button>
            <button type="button" onclick="window.openModal('quick-modal-expense')" class="btn-primary text-xs">
                <x-icon name="plus" class="w-3.5 h-3.5" /> Log Expense
            </button>
        </x-slot>
    </x-page-header>

    <div class="salon-card overflow-hidden">
        <div class="overflow-x-auto">
            <table id="expenses-table" class="w-full text-left text-xs">
                <thead class="bg-gray-50/75 border-b border-gray-200 text-gray-500 uppercase tracking-wider font-semibold text-[11px]">
                    <tr>
                        <th class="px-5 py-3.5">Expense Item</th>
                        <th class="px-5 py-3.5">Category</th>
                        <th class="px-5 py-3.5">Vendor / Payee</th>
                        <th class="px-5 py-3.5">Branch</th>
                        <th class="px-5 py-3.5">Date</th>
                        <th class="px-5 py-3.5">Amount</th>
                        <th class="px-5 py-3.5">Logged By</th>
                        <th class="px-5 py-3.5">Approval</th>
                        <th class="px-5 py-3.5 text-right">Receipt</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 text-gray-700">
                    @foreach($expenses as $e)
                        <tr class="hover:bg-gray-50/75 transition-colors">
                            <td class="px-5 py-3.5 font-bold text-gray-900">
                                {{ $e['title'] }}
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap">
                                <span class="bg-gray-100 text-gray-700 px-2 py-0.5 rounded font-medium text-[11px] border border-gray-200">
                                    {{ $e['category'] }}
                                </span>
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap text-gray-600">
                                {{ $e['vendor'] }}
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap text-gray-500 text-[11px]">
                                {{ $e['branch'] }}
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap font-mono text-gray-500 text-[11px]">
                                {{ $e['date'] }}
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap font-bold text-gray-900 font-mono text-xs">
                                ${{ number_format($e['amount'], 2) }}
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap text-gray-500">
                                {{ $e['recorded_by'] }}
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap">
                                <x-status-badge :status="$e['status']" />
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap text-right">
                                <button type="button" onclick="window.showToast('Opening receipt preview {{ $e['receipt'] }}', 'info')" class="text-navy font-semibold hover:underline text-[11px]">
                                    📎 View PDF
                                </button>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</x-layouts.app>
