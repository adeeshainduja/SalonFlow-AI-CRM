<x-layouts.app :currentTenant="$currentTenant" :currentBranch="$currentBranch">
    <x-slot name="title">Supplier Bills & Accounts Payable</x-slot>

    <x-page-header title="Supplier Bills & Payables" subtitle="Manage inventory purchase bills, accounts payable liabilities, and vendor payment disbursements for {{ $currentTenant['name'] }}">
        <x-slot name="actions">
            <a href="{{ route('inventory.purchase-orders') }}" class="btn-secondary text-xs">
                ← View Purchase Orders
            </a>
            <button type="button" onclick="window.exportTableToCSV('bills-table', 'supplier-bills.csv')" class="btn-secondary text-xs">
                <x-icon name="download" class="w-3.5 h-3.5" /> Export Bills
            </button>
        </x-slot>
    </x-page-header>

    @if(session('success'))
        <div class="mb-4 p-3 bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs rounded-lg flex items-center justify-between">
            <div class="flex items-center gap-2">
                <span>✓</span>
                <span>{{ session('success') }}</span>
            </div>
            <button type="button" onclick="this.parentElement.remove()" class="text-emerald-500 hover:text-emerald-800">✕</button>
        </div>
    @endif
    @if(session('error'))
        <div class="mb-4 p-3 bg-rose-50 border border-rose-200 text-rose-800 text-xs rounded-lg flex items-center justify-between">
            <span>{{ session('error') }}</span>
            <button type="button" onclick="this.parentElement.remove()" class="text-rose-500 hover:text-rose-800">✕</button>
        </div>
    @endif

    <!-- Summary KPIs -->
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-6">
        <div class="salon-card p-4 border-l-4 border-amber-500">
            <span class="text-[11px] font-semibold text-gray-500 uppercase tracking-wider">Total Outstanding Payables</span>
            <div class="text-lg font-bold font-mono text-amber-700 mt-0.5">
                Rs. {{ number_format($outstandingPayables, 2) }}
            </div>
            <span class="text-[10px] text-gray-400 font-mono">{{ $unpaidCount }} unpaid/partial bills</span>
        </div>

        <div class="salon-card p-4 border-l-4 border-emerald-500">
            <span class="text-[11px] font-semibold text-gray-500 uppercase tracking-wider">Settled to Vendors</span>
            <div class="text-lg font-bold font-mono text-emerald-700 mt-0.5">
                Rs. {{ number_format($settledAmount, 2) }}
            </div>
            <span class="text-[10px] text-gray-400">Total bills settled</span>
        </div>

        <div class="salon-card p-4 border-l-4 border-indigo-500">
            <span class="text-[11px] font-semibold text-gray-500 uppercase tracking-wider">Total Supplier Invoiced</span>
            <div class="text-lg font-bold font-mono text-gray-900 mt-0.5">
                Rs. {{ number_format($totalInvoiced, 2) }}
            </div>
            <span class="text-[10px] text-gray-400">Inventory capitalized to asset</span>
        </div>
    </div>

    <!-- Bills Table -->
    <div class="salon-card overflow-hidden">
        <div class="overflow-x-auto">
            <table id="bills-table" class="w-full text-left text-xs">
                <thead class="bg-gray-50/75 border-b border-gray-200 text-gray-500 uppercase tracking-wider font-semibold text-[11px]">
                    <tr>
                        <th class="px-5 py-3.5">Bill #</th>
                        <th class="px-5 py-3.5">Supplier</th>
                        <th class="px-5 py-3.5">PO Ref</th>
                        <th class="px-5 py-3.5">Bill Date</th>
                        <th class="px-5 py-3.5">Due Date</th>
                        <th class="px-5 py-3.5 font-mono text-right">Total Amount</th>
                        <th class="px-5 py-3.5 font-mono text-right">Amount Paid</th>
                        <th class="px-5 py-3.5 font-mono text-right">Balance Due</th>
                        <th class="px-5 py-3.5 text-center">Status</th>
                        <th class="px-5 py-3.5 text-right">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 text-gray-700">
                    @forelse($bills as $b)
                        <tr class="hover:bg-gray-50/75 transition-colors">
                            <td class="px-5 py-3.5 whitespace-nowrap font-mono font-bold text-gray-900">
                                {{ $b->bill_number }}
                            </td>
                            <td class="px-5 py-3.5">
                                <div class="font-bold text-gray-900">{{ $b->supplier?->name ?? 'Vendor' }}</div>
                                @if($b->supplier_invoice_number)
                                    <div class="text-[10px] text-gray-400 font-mono">Inv: {{ $b->supplier_invoice_number }}</div>
                                @endif
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap text-[11px]">
                                @if($b->purchaseOrder)
                                    <a href="{{ route('inventory.purchase-orders.show', $b->purchase_order_id) }}" class="text-navy hover:underline font-mono">
                                        {{ $b->purchaseOrder->order_number }}
                                    </a>
                                @else
                                    <span class="text-gray-400">—</span>
                                @endif
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap font-mono text-gray-500 text-[11px]">
                                {{ $b->bill_date?->format('Y-m-d') }}
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap font-mono text-gray-500 text-[11px]">
                                {{ $b->due_date?->format('Y-m-d') ?: 'Immediate' }}
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap font-mono text-right font-medium text-gray-900">
                                Rs. {{ number_format($b->total_amount, 2) }}
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap font-mono text-right text-emerald-700">
                                Rs. {{ number_format($b->amount_paid, 2) }}
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap font-mono text-right font-bold text-xs {{ $b->balance_amount > 0 ? 'text-rose-700' : 'text-gray-400' }}">
                                Rs. {{ number_format($b->balance_amount, 2) }}
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap text-center">
                                @if($b->status === 'PAID')
                                    <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-emerald-50 text-emerald-800 border border-emerald-300">
                                        PAID
                                    </span>
                                @elseif($b->status === 'PARTIALLY_PAID')
                                    <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-amber-50 text-amber-800 border border-amber-300">
                                        PARTIAL
                                    </span>
                                @else
                                    <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-rose-50 text-rose-800 border border-rose-300">
                                        UNPAID
                                    </span>
                                @endif
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap text-right">
                                @if($b->status !== 'PAID')
                                    <button type="button" onclick="openPaySupplierBillModal({{ $b->id }}, '{{ addslashes($b->bill_number) }}', '{{ addslashes($b->supplier?->name ?? 'Vendor') }}', {{ $b->balance_amount }})" class="btn-primary text-[10px] py-1 px-2.5">
                                        Pay Bill
                                    </button>
                                @else
                                    <span class="text-gray-400 text-[11px]">✓ Settled</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="10" class="px-5 py-12 text-center text-gray-400">
                                No supplier bills recorded. Receive goods on a Purchase Order to generate supplier bills.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- Pay Supplier Bill Modal -->
    <x-modal id="modal-pay-supplier-bill" title="Pay Supplier Bill" maxWidth="max-w-md" subtitle="Record outgoing vendor payment settlement">
        <form id="pay-supplier-form" method="POST" action="" class="space-y-4">
            @csrf
            <div class="p-3 bg-gray-50 border border-gray-200 rounded-lg space-y-1">
                <div class="text-xs text-gray-500 font-medium">Paying Supplier Bill:</div>
                <div id="modal-bill-title" class="font-bold text-gray-900 text-sm"></div>
                <div class="flex items-center justify-between text-xs pt-1 border-t border-gray-200/60">
                    <span class="text-gray-500">Remaining Balance:</span>
                    <span id="modal-bill-balance" class="font-mono font-bold text-rose-700"></span>
                </div>
            </div>

            <div>
                <label class="block text-xs font-semibold text-gray-700 mb-1">Payment Amount (Rs.) *</label>
                <input type="number" step="0.01" min="0.01" id="modal-pay-amount" name="amount" required class="input-field text-xs w-full font-mono font-bold">
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-semibold text-gray-700 mb-1">Pay From Account *</label>
                    <select name="finance_account_id" required class="input-field text-xs w-full">
                        @foreach($accounts as $acc)
                            <option value="{{ $acc->id }}">{{ $acc->name }} (Rs. {{ number_format($acc->current_balance, 2) }})</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-700 mb-1">Payment Method *</label>
                    <select name="payment_method" required class="input-field text-xs w-full">
                        <option value="Bank Transfer">Bank Transfer</option>
                        <option value="Cash">Cash</option>
                        <option value="Cheque">Cheque</option>
                    </select>
                </div>
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-semibold text-gray-700 mb-1">Payment Date *</label>
                    <input type="date" name="payment_date" required value="{{ date('Y-m-d') }}" class="input-field text-xs w-full">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-700 mb-1">Reference / Cheque #</label>
                    <input type="text" name="transaction_reference" placeholder="e.g. CHQ-5501" class="input-field text-xs w-full">
                </div>
            </div>

            <div class="pt-2 flex items-center justify-end gap-2">
                <button type="button" onclick="window.closeModal('modal-pay-supplier-bill')" class="btn-secondary text-xs">Cancel</button>
                <button type="submit" class="btn-primary text-xs">Confirm & Disburse Payment</button>
            </div>
        </form>
    </x-modal>

    <script>
        function openPaySupplierBillModal(billId, billNumber, supplierName, balance) {
            document.getElementById('pay-supplier-form').action = '/finance/supplier-bills/' + billId + '/pay';
            document.getElementById('modal-bill-title').innerText = billNumber + ' (' + supplierName + ')';
            document.getElementById('modal-bill-balance').innerText = 'Rs. ' + balance.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
            document.getElementById('modal-pay-amount').value = balance.toFixed(2);
            document.getElementById('modal-pay-amount').max = balance.toFixed(2);
            window.openModal('modal-pay-supplier-bill');
        }
    </script>
</x-layouts.app>
