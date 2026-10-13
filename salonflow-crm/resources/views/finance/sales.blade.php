<x-layouts.app :currentTenant="$currentTenant" :currentBranch="$currentBranch">
    <x-slot name="title">Sales Transactions & Invoices</x-slot>

    <x-page-header title="Sales Ledger & Invoice Audits" subtitle="Itemized receipt records, customer charges, tips, discounts, and payment methods for {{ $currentTenant['name'] }}">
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
                        <th class="px-5 py-3.5">Paid / Bal</th>
                        <th class="px-5 py-3.5">Tender Method</th>
                        <th class="px-5 py-3.5">Status</th>
                        <th class="px-5 py-3.5 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 text-gray-700">
                    @forelse($sales as $s)
                        <tr class="hover:bg-gray-50/75 transition-colors">
                            <td class="px-5 py-3.5 whitespace-nowrap font-mono font-bold text-navy">
                                <a href="javascript:void(0)" onclick="openInvoiceModal({{ json_encode($s) }})" class="hover:underline">
                                    {{ $s['invoice_no'] }}
                                </a>
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap font-bold text-gray-900">
                                <div>{{ $s['customer'] }}</div>
                                @if(!empty($s['customer_phone']) && $s['customer_phone'] !== 'N/A')
                                    <div class="text-[10px] text-gray-400 font-mono font-normal">{{ $s['customer_phone'] }}</div>
                                @endif
                            </td>
                            <td class="px-5 py-3.5">
                                <span class="font-medium text-gray-800 line-clamp-1 max-w-xs">{{ $s['items_summary'] }}</span>
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap font-mono">
                                @currency($s['subtotal'])
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap font-mono text-emerald-700">
                                -@currency($s['discount'])
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap font-mono text-gray-500">
                                @currency($s['tax'])
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap font-mono font-bold text-gray-900">
                                @currency($s['total'])
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap font-mono text-[11px]">
                                <span class="text-emerald-700 font-bold">@currency($s['paid_amount'] ?? $s['total'])</span>
                                @if(isset($s['outstanding']) && $s['outstanding'] > 0)
                                    <span class="text-rose-600 block">Bal: @currency($s['outstanding'])</span>
                                @endif
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap text-gray-600 font-mono">
                                {{ $s['payment_method'] }}
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap">
                                <x-status-badge :status="$s['status']" />
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap text-right space-x-1">
                                <button type="button" onclick="openInvoiceModal({{ json_encode($s) }})"
                                        class="btn-secondary text-[11px] px-2 py-1">
                                    Invoice Details →
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="11" class="text-center py-12">
                                <div class="w-12 h-12 mx-auto mb-3 rounded-full bg-gray-100 flex items-center justify-center text-xl text-gray-400">💳</div>
                                <p class="text-xs font-semibold text-gray-900 mb-1">No sales recorded for this period.</p>
                                <p class="text-[11px] text-gray-500 mb-4 max-w-sm mx-auto">Open the POS terminal to process appointments, retail checkout, and customer payments.</p>
                                <a href="{{ route('pos.index') }}" class="btn-primary text-xs inline-flex items-center gap-1.5">
                                    <span>🛒</span> Open POS Terminal
                                </a>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- Invoice Preview Modal -->
    <x-modal id="invoice-preview-modal" title="Sale Invoice & Fiscal Details" maxWidth="max-w-md">
        <div class="space-y-3 text-xs p-1" id="printable-invoice-content">
            <div class="p-3 bg-gray-50 rounded-lg border border-gray-200 space-y-1.5">
                <div class="flex justify-between"><span class="text-gray-500">Invoice:</span> <strong id="inv-modal-number" class="font-mono text-navy">INV-0000</strong></div>
                <div class="flex justify-between"><span class="text-gray-500">Customer:</span> <span id="inv-modal-customer" class="font-bold">Walk-in</span></div>
                <div class="flex justify-between"><span class="text-gray-500">Date/Time:</span> <span id="inv-modal-date" class="font-mono">{{ now()->format('Y-m-d h:i A') }}</span></div>
                <div class="flex justify-between"><span class="text-gray-500">Cashier:</span> <span id="inv-modal-cashier">Front Desk</span></div>
            </div>

            <!-- Itemized lines -->
            <div>
                <span class="text-gray-500 font-bold uppercase tracking-wider text-[10px] block mb-1">Itemized Services & Retail</span>
                <div class="border border-gray-200 rounded-lg overflow-hidden">
                    <table class="w-full text-left text-xs">
                        <thead class="bg-gray-50 text-gray-500 text-[10px]">
                            <tr><th class="p-2">Item</th><th class="p-2 text-center">Qty</th><th class="p-2 text-right">Price</th></tr>
                        </thead>
                        <tbody id="inv-modal-items" class="divide-y divide-gray-100 font-mono">
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Totals -->
            <div class="p-3 bg-gray-50 rounded-lg border border-gray-200 space-y-1 font-mono text-xs">
                <div class="flex justify-between"><span>Subtotal:</span> <span id="inv-modal-subtotal">Rs. 0.00</span></div>
                <div class="flex justify-between text-emerald-700"><span>Discount:</span> <span id="inv-modal-discount">-Rs. 0.00</span></div>
                <div class="flex justify-between text-gray-500"><span>Tax:</span> <span id="inv-modal-tax">Rs. 0.00</span></div>
                <div class="flex justify-between font-bold text-gray-900 text-sm pt-1 border-t border-gray-200"><span>Grand Total:</span> <span id="inv-modal-total" class="text-navy">Rs. 0.00</span></div>
            </div>
        </div>

        <div class="pt-3 border-t border-gray-200 flex justify-end gap-2">
            <button type="button" onclick="window.closeModal('invoice-preview-modal')" class="btn-secondary text-xs">Close</button>
            <button type="button" onclick="window.print()" class="btn-primary text-xs">Print Receipt</button>
        </div>
    </x-modal>

    @push('scripts')
    <script>
        function openInvoiceModal(sale) {
            document.getElementById('inv-modal-number').innerText = sale.invoice_no;
            document.getElementById('inv-modal-customer').innerText = sale.customer;
            document.getElementById('inv-modal-date').innerText = sale.date || 'Today';
            document.getElementById('inv-modal-cashier').innerText = sale.cashier || 'Front Desk';

            document.getElementById('inv-modal-subtotal').innerText = 'Rs. ' + Number(sale.subtotal).toLocaleString('en-LK', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
            document.getElementById('inv-modal-discount').innerText = '-Rs. ' + Number(sale.discount).toLocaleString('en-LK', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
            document.getElementById('inv-modal-tax').innerText = 'Rs. ' + Number(sale.tax).toLocaleString('en-LK', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
            document.getElementById('inv-modal-total').innerText = 'Rs. ' + Number(sale.total).toLocaleString('en-LK', { minimumFractionDigits: 2, maximumFractionDigits: 2 });

            const tbody = document.getElementById('inv-modal-items');
            tbody.innerHTML = '';

            const items = sale.items || [];
            if (items.length === 0) {
                tbody.innerHTML = `<tr><td colspan="3" class="p-2 text-center text-gray-400 font-sans">${sale.items_summary || 'Salon Services'}</td></tr>`;
            } else {
                items.forEach(it => {
                    const tr = document.createElement('tr');
                    tr.innerHTML = `
                        <td class="p-2 font-sans font-medium">${it.name} ${it.stylist ? '<span class="text-gray-400 text-[10px]">(' + it.stylist + ')</span>' : ''}</td>
                        <td class="p-2 text-center">${it.quantity}</td>
                        <td class="p-2 text-right">Rs. ${Number(it.total).toLocaleString('en-LK', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}</td>
                    `;
                    tbody.appendChild(tr);
                });
            }

            window.openModal('invoice-preview-modal');
        }
    </script>
    @endpush
</x-layouts.app>
