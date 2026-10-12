<x-layouts.app :currentTenant="$currentTenant" :currentBranch="$currentBranch">
    <x-slot name="title">Sales Transactions & Invoices</x-slot>

    <x-page-header title="Sales & Invoice Ledger" subtitle="Itemized receipt records, customer charges, tips, discounts, and payment methods">
        <x-slot name="actions">
            <button type="button" onclick="window.exportTableToCSV('sales-ledger-table', 'sales-ledger.csv')" class="btn-secondary text-xs">
                <x-icon name="download" class="w-3.5 h-3.5" /> Export Sales CSV
            </button>
            <a href="{{ route('pos.index') }}" class="btn-primary text-xs">
                <x-icon name="pos" class="w-3.5 h-3.5" /> Open POS Sale
            </a>
        </x-slot>
    </x-page-header>

    <div class="salon-card overflow-hidden">
        <div class="overflow-x-auto">
            <table id="sales-ledger-table" class="w-full text-left text-xs">
                <thead class="bg-gray-50/75 border-b border-gray-200 text-gray-500 uppercase tracking-wider font-semibold text-[11px]">
                    <tr>
                        <th class="px-5 py-3.5">Invoice #</th>
                        <th class="px-5 py-3.5">Customer</th>
                        <th class="px-5 py-3.5">Purchased Items</th>
                        <th class="px-5 py-3.5">Subtotal</th>
                        <th class="px-5 py-3.5">Discount</th>
                        <th class="px-5 py-3.5">Tax</th>
                        <th class="px-5 py-3.5">Grand Total</th>
                        <th class="px-5 py-3.5">Tender Method</th>
                        <th class="px-5 py-3.5">Status</th>
                        <th class="px-5 py-3.5 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 text-gray-700">
                    @foreach($sales as $s)
                        <tr class="hover:bg-gray-50/75 transition-colors">
                            <td class="px-5 py-3.5 whitespace-nowrap font-mono font-bold text-navy">
                                {{ $s['invoice_no'] }}
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap font-bold text-gray-900">
                                {{ $s['customer'] }}
                            </td>
                            <td class="px-5 py-3.5">
                                <span class="font-medium text-gray-800">{{ $s['items_summary'] }}</span>
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap font-mono">
                                ${{ number_format($s['subtotal'], 2) }}
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap font-mono text-emerald-700">
                                -${{ number_format($s['discount'], 2) }}
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap font-mono text-gray-500">
                                ${{ number_format($s['tax'], 2) }}
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap font-mono font-bold text-gray-900">
                                ${{ number_format($s['total'], 2) }}
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap text-gray-600">
                                {{ $s['payment_method'] }}
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap">
                                <x-status-badge :status="$s['status']" />
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap text-right space-x-1">
                                <button type="button" onclick="window.showToast('Viewing invoice {{ $s['invoice_no'] }}', 'info'); window.openModal('invoice-preview-modal');"
                                        class="btn-secondary text-[11px] px-2 py-1">
                                    Invoice →
                                </button>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <!-- Invoice Preview Modal -->
    <x-modal id="invoice-preview-modal" title="Invoice Summary" maxWidth="max-w-md" subtitle="Itemized receipt and fiscal details">
        <div class="space-y-3 text-xs font-mono p-2">
            <div class="p-3 bg-gray-50 rounded-lg border border-gray-200 space-y-1">
                <div class="flex justify-between"><span>Status:</span> <span class="text-emerald-700 font-bold">Paid in Full</span></div>
                <div class="flex justify-between"><span>Payment Method:</span> <span>Credit Card (Visa)</span></div>
                <div class="flex justify-between"><span>Date/Time:</span> <span>{{ now()->format('Y-m-d h:i A') }}</span></div>
            </div>
            <p class="text-center text-gray-500 text-[11px]">Print or export receipt copy for customer accounting.</p>
        </div>
        <x-slot name="footer">
            <button type="button" onclick="window.closeModal('invoice-preview-modal')" class="btn-secondary text-xs">Close</button>
            <button type="button" onclick="window.print()" class="btn-primary text-xs">Print Receipt</button>
        </x-slot>
    </x-modal>
</x-layouts.app>
