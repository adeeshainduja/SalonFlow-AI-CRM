<x-layouts.app :currentTenant="$currentTenant" :currentBranch="$currentBranch">
    <x-slot name="title">Finance & Cash Overview</x-slot>

    <x-page-header title="Financial Overview" subtitle="Consolidated revenue, operating expenditures, payment breakdown, and register balance">
        <x-slot name="actions">
            <button type="button" onclick="window.exportTableToCSV('finance-summary-table', 'finance-summary.csv')" class="btn-secondary text-xs">
                <x-icon name="download" class="w-3.5 h-3.5" /> Export P&L
            </button>
            <button type="button" onclick="window.openModal('quick-modal-expense')" class="btn-primary text-xs">
                <x-icon name="plus" class="w-3.5 h-3.5" /> Log Expense
            </button>
        </x-slot>
    </x-page-header>

    <!-- Key Finance Tiles -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
        <div class="salon-card p-4">
            <span class="text-xs font-semibold text-gray-500">Gross Sales Revenue</span>
            <div class="text-2xl font-bold text-gray-900 font-mono mt-1">${{ number_format($metrics['total_revenue'], 2) }}</div>
            <span class="text-[11px] text-emerald-700 font-semibold mt-1 inline-block">+14.2% vs previous period</span>
        </div>

        <div class="salon-card p-4">
            <span class="text-xs font-semibold text-gray-500">Operating Expenses (COGS & Overhead)</span>
            <div class="text-2xl font-bold text-gray-900 font-mono mt-1">${{ number_format($metrics['total_expenses'], 2) }}</div>
            <span class="text-[11px] text-gray-400 mt-1 inline-block">Includes payroll & salon supplies</span>
        </div>

        <div class="salon-card p-4">
            <span class="text-xs font-semibold text-gray-500">Operating Net Profit</span>
            <div class="text-2xl font-bold text-emerald-700 font-mono mt-1">${{ number_format($metrics['net_profit'], 2) }}</div>
            <span class="text-[11px] text-emerald-600 font-semibold mt-1 inline-block">66.2% Operating Margin</span>
        </div>

        <div class="salon-card p-4">
            <span class="text-xs font-semibold text-gray-500">Cash in Drawer (Active Float)</span>
            <div class="text-2xl font-bold text-navy font-mono mt-1">${{ number_format($metrics['cash_drawer'], 2) }}</div>
            <span class="text-[11px] text-gray-500 mt-1 inline-block">Card Total: ${{ number_format($metrics['card_total'], 2) }}</span>
        </div>
    </div>

    <!-- Payment Methods Breakdown & Recent Sales Ledger -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-6">
        <!-- Donut / Progress Breakdown of Payment Methods -->
        <div class="salon-card p-5">
            <h3 class="text-sm font-bold text-gray-900 tracking-tight mb-3">Tender Method Breakdown</h3>
            <div class="space-y-3 text-xs">
                <div>
                    <div class="flex justify-between font-medium mb-1">
                        <span>Credit / Debit Cards (Visa/MC)</span>
                        <span class="font-mono font-bold">$3,480.00 (71.8%)</span>
                    </div>
                    <div class="w-full bg-gray-100 rounded-full h-2 overflow-hidden">
                        <div class="bg-navy h-2 rounded-full" style="width: 71.8%"></div>
                    </div>
                </div>

                <div>
                    <div class="flex justify-between font-medium mb-1">
                        <span>Physical Cash</span>
                        <span class="font-mono font-bold">$1,120.00 (23.1%)</span>
                    </div>
                    <div class="w-full bg-gray-100 rounded-full h-2 overflow-hidden">
                        <div class="bg-emerald-600 h-2 rounded-full" style="width: 23.1%"></div>
                    </div>
                </div>

                <div>
                    <div class="flex justify-between font-medium mb-1">
                        <span>Apple Pay & Mobile Wallets</span>
                        <span class="font-mono font-bold">$250.00 (5.1%)</span>
                    </div>
                    <div class="w-full bg-gray-100 rounded-full h-2 overflow-hidden">
                        <div class="bg-indigo-600 h-2 rounded-full" style="width: 5.1%"></div>
                    </div>
                </div>
            </div>

            <div class="mt-5 p-3 rounded-lg bg-gray-50 border border-gray-100 text-[11px] text-gray-600">
                <span class="font-bold text-gray-800 block mb-0.5">End of Day Settlement:</span>
                Next automatic card payout batch initiates at 11:30 PM EST directly into primary salon merchant account.
            </div>
        </div>

        <!-- Recent Invoices table -->
        <div class="lg:col-span-2 salon-card p-5">
            <div class="flex items-center justify-between mb-3">
                <h3 class="text-sm font-bold text-gray-900 tracking-tight">Recent Sales Invoices</h3>
                <a href="{{ route('finance.sales') }}" class="text-xs text-navy font-semibold hover:underline">Full Sales Ledger →</a>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="bg-gray-50 border-b border-gray-100 text-gray-400 uppercase text-[10px] font-semibold">
                        <tr>
                            <th class="py-2 px-3">Invoice</th>
                            <th class="py-2 px-3">Customer</th>
                            <th class="py-2 px-3">Total</th>
                            <th class="py-2 px-3">Tender</th>
                            <th class="py-2 px-3">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 text-gray-700">
                        @foreach(array_slice($sales, 0, 4) as $s)
                            <tr class="hover:bg-gray-50/50">
                                <td class="py-2.5 px-3 font-mono font-bold text-navy">{{ $s['invoice_no'] }}</td>
                                <td class="py-2.5 px-3 font-medium text-gray-900">{{ $s['customer'] }}</td>
                                <td class="py-2.5 px-3 font-mono font-bold text-gray-900">${{ number_format($s['total'], 2) }}</td>
                                <td class="py-2.5 px-3 text-gray-500">{{ $s['payment_method'] }}</td>
                                <td class="py-2.5 px-3"><x-status-badge :status="$s['status']" /></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</x-layouts.app>
