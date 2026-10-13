<x-layouts.app :currentTenant="$currentTenant" :currentBranch="$currentBranch">
    <x-slot name="title">Refunds & Returns Management</x-slot>

    <x-page-header title="Refunds & Returns" subtitle="Review customer refund requests, store credits, reverse invoice adjustments, and reasons">
        <x-slot name="actions">
            <button type="button" onclick="window.openModal('new-refund-modal')" class="btn-primary text-xs flex items-center gap-1.5 shadow-sm">
                <x-icon name="plus" class="w-3.5 h-3.5" /> Initiate Refund
            </button>
        </x-slot>
    </x-page-header>

    @if(session('success'))
        <div class="mb-4 bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs px-4 py-3 rounded-xl flex items-center justify-between">
            <div class="flex items-center gap-2">
                <svg class="w-4 h-4 text-emerald-600 shrink-0" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/></svg>
                <span>{{ session('success') }}</span>
            </div>
            <button onclick="this.parentElement.remove()" class="text-emerald-500 hover:text-emerald-700 font-bold">&times;</button>
        </div>
    @endif

    @if(session('error'))
        <div class="mb-4 bg-rose-50 border border-rose-200 text-rose-800 text-xs px-4 py-3 rounded-xl flex items-center justify-between">
            <div class="flex items-center gap-2">
                <svg class="w-4 h-4 text-rose-600 shrink-0" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/></svg>
                <span>{{ session('error') }}</span>
            </div>
            <button onclick="this.parentElement.remove()" class="text-rose-500 hover:text-rose-700 font-bold">&times;</button>
        </div>
    @endif

    <!-- Policy Banner & Key Metrics -->
    <div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-6">
        <div class="salon-card p-4">
            <p class="text-[11px] font-semibold text-gray-500 uppercase tracking-wider mb-1">Total Refunds Processed</p>
            <p class="text-xl font-bold font-mono text-rose-700">-@currency($totalRefundAmount ?? 0)</p>
            <p class="text-[11px] text-gray-400 mt-1">Tenant-wide reversed tenders</p>
        </div>
        <div class="salon-card p-4">
            <p class="text-[11px] font-semibold text-gray-500 uppercase tracking-wider mb-1">Refund Requests</p>
            <p class="text-xl font-bold text-gray-900">{{ count($refunds) }}</p>
            <p class="text-[11px] text-gray-400 mt-1">Completed credit/tender adjustments</p>
        </div>
        <div class="salon-card p-4">
            <p class="text-[11px] font-semibold text-gray-500 uppercase tracking-wider mb-1">Settled Invoices Eligible</p>
            <p class="text-xl font-bold text-indigo-700">{{ count($recentSales ?? []) }}</p>
            <p class="text-[11px] text-gray-400 mt-1">Paid customer sales in ledger</p>
        </div>
        <div class="salon-card p-4 border-l-4 border-navy">
            <p class="text-[11px] font-semibold text-gray-500 uppercase tracking-wider mb-1">Active Refund Policy</p>
            <div class="flex items-center gap-1.5 mt-1">
                <span class="inline-flex items-center px-2 py-0.5 rounded text-[11px] font-semibold bg-navy/10 text-navy font-mono">
                    {{ ucfirst(str_replace('_', ' ', $financeSettings['refund_adjustment_policy'] ?? 'clawback_full')) }}
                </span>
            </div>
            <p class="text-[10px] text-gray-500 mt-1">Unpaid staff commissions clawed back per company rules</p>
        </div>
    </div>

    <!-- Refunds Ledger Table -->
    <div class="salon-card overflow-hidden">
        <div class="px-5 py-3.5 border-b border-gray-100 flex flex-col sm:flex-row sm:items-center justify-between gap-3 bg-gray-50/50">
            <div>
                <h3 class="text-xs font-bold text-gray-900">Refunds & Credit Adjustments History</h3>
                <p class="text-[11px] text-gray-500">Every refund updates the sales balance, audit trail, and staff commissions according to tenant policies</p>
            </div>
            <div class="flex items-center gap-2">
                <input type="text" id="refundSearchInput" placeholder="Filter refunds or invoices..." onkeyup="filterRefundsTable()" class="text-xs border border-gray-200 rounded-lg px-3 py-1.5 focus:outline-none focus:border-navy w-56">
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs" id="refundsTable">
                <thead class="bg-gray-50/75 border-b border-gray-200 text-gray-500 uppercase tracking-wider font-semibold text-[11px]">
                    <tr>
                        <th class="px-5 py-3.5">Refund #</th>
                        <th class="px-5 py-3.5">Original Invoice</th>
                        <th class="px-5 py-3.5">Customer</th>
                        <th class="px-5 py-3.5">Amount</th>
                        <th class="px-5 py-3.5">Reason</th>
                        <th class="px-5 py-3.5">Tender Returned</th>
                        <th class="px-5 py-3.5">Processed By</th>
                        <th class="px-5 py-3.5">Date</th>
                        <th class="px-5 py-3.5">Status</th>
                        <th class="px-5 py-3.5 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 text-gray-700">
                    @forelse($refunds as $r)
                        <tr class="hover:bg-gray-50/75 transition-colors refund-row">
                            <td class="px-5 py-3.5 whitespace-nowrap font-mono font-bold text-navy">
                                {{ $r['refund_no'] }}
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap font-mono text-gray-600 font-semibold">
                                <a href="{{ route('finance.sales') }}?search={{ $r['invoice_no'] }}" class="text-indigo-600 hover:underline">
                                    {{ $r['invoice_no'] }}
                                </a>
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap font-bold text-gray-900">
                                {{ $r['customer'] }}
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap font-mono font-bold text-rose-700">
                                -@currency($r['amount'])
                            </td>
                            <td class="px-5 py-3.5 text-gray-600 max-w-xs truncate" title="{{ $r['reason'] }}">
                                {{ $r['reason'] }}
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap text-gray-600">
                                <span class="inline-flex items-center px-2 py-0.5 rounded text-[11px] font-semibold bg-gray-100 text-gray-700">
                                    {{ $r['payment_method'] }}
                                </span>
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap text-gray-600 text-[11px]">
                                {{ $r['processed_by'] ?? 'Front Desk' }}
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap font-mono text-gray-500 text-[11px]">
                                {{ $r['date'] }}
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap">
                                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                    {{ $r['status'] }}
                                </span>
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap text-right">
                                <button type="button" onclick="showRefundDetails({{ json_encode($r) }})" class="text-xs font-semibold text-navy hover:text-indigo-700 underline">
                                    Details
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="10" class="px-5 py-10 text-center text-gray-400">
                                <svg class="w-8 h-8 mx-auto mb-2 text-gray-300" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                                No refunds or returns issued for this salon tenant.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- Details Modal -->
    <x-modal id="refund-details-modal" title="Refund Record Summary" maxWidth="max-w-md" subtitle="Full audit details for processed return">
        <div class="space-y-3 text-xs" id="refundModalContent">
            <!-- Injected via JavaScript -->
        </div>
        <div class="pt-4 flex justify-end">
            <button type="button" onclick="window.closeModal('refund-details-modal')" class="btn-secondary text-xs">Close</button>
        </div>
    </x-modal>

    <!-- New Refund Modal -->
    <x-modal id="new-refund-modal" title="Initiate Transaction Refund" maxWidth="max-w-lg" subtitle="Process reverse refund or store credit with clawback audit">
        <form method="POST" action="{{ route('finance.refunds.store') }}" class="space-y-4">
            @csrf
            <div>
                <label class="block text-xs font-semibold text-gray-700 mb-1">Select Recent Paid Invoice or Enter Manually *</label>
                <div class="space-y-2">
                    <select id="invoiceSelectHelper" onchange="applySelectedInvoice(this)" class="w-full text-xs border border-gray-300 rounded-lg p-2 bg-gray-50 focus:bg-white focus:outline-none focus:border-navy">
                        <option value="">-- Choose from Recent Settled Invoices --</option>
                        @foreach($recentSales ?? [] as $sale)
                            <option value="{{ $sale->invoice_number }}" data-amount="{{ $sale->total_amount }}" data-customer="{{ $sale->customer?->full_name ?? 'Walk-in' }}">
                                {{ $sale->invoice_number }} — {{ $sale->customer?->full_name ?? 'Walk-in' }} ({{ format_currency($sale->total_amount) }})
                            </option>
                        @endforeach
                    </select>
                    <input type="text" id="invoiceNumberInput" name="invoice_number" placeholder="Or enter INV-2026-XXXX manually" class="w-full text-xs border border-gray-300 rounded-lg p-2 font-mono uppercase" required>
                </div>
                <p class="text-[11px] text-gray-400 mt-1">Invoice must belong to active tenant and possess positive settled balance.</p>
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-semibold text-gray-700 mb-1">Refund Amount (Rs.) *</label>
                    <input type="number" id="refundAmountInput" step="0.01" min="0.01" name="amount" placeholder="0.00" class="w-full text-xs border border-gray-300 rounded-lg p-2 font-mono font-bold" required>
                    <p class="text-[10px] text-gray-400 mt-0.5">Cannot exceed unrefunded invoice balance</p>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-700 mb-1">Return Method *</label>
                    <select name="payment_method" class="w-full text-xs border border-gray-300 rounded-lg p-2">
                        <option value="Original Tender">Original Tender / Card</option>
                        <option value="Cash">Cash from Register</option>
                        <option value="Store Credit">Store Credit (Points / Balance)</option>
                        <option value="Bank Transfer">Direct Bank Transfer</option>
                    </select>
                </div>
            </div>

            <div>
                <label class="block text-xs font-semibold text-gray-700 mb-1">Reason for Return / Adjustment *</label>
                <textarea name="reason" rows="2" placeholder="e.g. Unsatisfactory service styling, unopened returned retail product..." class="w-full text-xs border border-gray-300 rounded-lg p-2" required></textarea>
            </div>

            <div class="p-3 bg-amber-50 border border-amber-200 rounded-xl text-[11px] text-amber-800 space-y-1">
                <p class="font-bold flex items-center gap-1.5">
                    <svg class="w-4 h-4 text-amber-600 shrink-0" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z" clip-rule="evenodd"/></svg>
                    Multi-Tenant Financial Policy Enforced:
                </p>
                <p>According to this company's finance settings, staff commissions associated with refunded items will be treated as <strong>{{ strtoupper(str_replace('_', ' ', $financeSettings['refund_adjustment_policy'] ?? 'clawback_full')) }}</strong>.</p>
            </div>

            <div class="pt-2 flex justify-end gap-2 border-t border-gray-100">
                <button type="button" onclick="window.closeModal('new-refund-modal')" class="btn-secondary text-xs">Cancel</button>
                <button type="submit" class="btn-primary text-xs flex items-center gap-1.5">
                    <span>Process Refund</span>
                </button>
            </div>
        </form>
    </x-modal>

    <script>
        function applySelectedInvoice(selectEl) {
            const selected = selectEl.options[selectEl.selectedIndex];
            if (selected.value) {
                document.getElementById('invoiceNumberInput').value = selected.value;
                const amt = selected.getAttribute('data-amount');
                if (amt) {
                    document.getElementById('refundAmountInput').value = parseFloat(amt).toFixed(2);
                }
            }
        }

        function filterRefundsTable() {
            const query = (document.getElementById('refundSearchInput').value || '').toLowerCase();
            const rows = document.querySelectorAll('.refund-row');
            rows.forEach(row => {
                const text = row.innerText.toLowerCase();
                row.style.display = text.includes(query) ? '' : 'none';
            });
        }

        function showRefundDetails(refund) {
            const container = document.getElementById('refundModalContent');
            container.innerHTML = `
                <div class="bg-gray-50 p-3 rounded-lg border border-gray-200 space-y-2">
                    <div class="flex justify-between items-center border-b border-gray-200 pb-2">
                        <span class="text-gray-500 font-semibold">Refund Reference:</span>
                        <span class="font-mono font-bold text-navy">${refund.refund_no}</span>
                    </div>
                    <div class="flex justify-between items-center">
                        <span class="text-gray-500">Original Invoice:</span>
                        <span class="font-mono font-bold text-gray-800">${refund.invoice_no}</span>
                    </div>
                    <div class="flex justify-between items-center">
                        <span class="text-gray-500">Customer Name:</span>
                        <span class="font-semibold text-gray-900">${refund.customer}</span>
                    </div>
                    <div class="flex justify-between items-center">
                        <span class="text-gray-500">Reversed Amount:</span>
                        <span class="font-mono font-bold text-rose-700 text-sm">-Rs. ${parseFloat(refund.amount).toLocaleString('en-LK', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}</span>
                    </div>
                    <div class="flex justify-between items-center">
                        <span class="text-gray-500">Tender Method:</span>
                        <span class="font-semibold text-gray-700">${refund.payment_method}</span>
                    </div>
                    <div class="flex justify-between items-center">
                        <span class="text-gray-500">Processed By:</span>
                        <span class="text-gray-700">${refund.processed_by || 'Front Desk'}</span>
                    </div>
                    <div class="flex justify-between items-center">
                        <span class="text-gray-500">Date Logged:</span>
                        <span class="font-mono text-gray-600">${refund.date}</span>
                    </div>
                    <div class="flex justify-between items-center">
                        <span class="text-gray-500">Status:</span>
                        <span class="inline-flex px-2 py-0.5 text-[10px] font-bold rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200">${refund.status}</span>
                    </div>
                </div>
                <div>
                    <p class="text-gray-500 font-semibold mb-1">Reason for Adjustment:</p>
                    <p class="p-2.5 bg-white border border-gray-200 rounded-lg text-gray-700">${refund.reason}</p>
                </div>
            `;
            window.openModal('refund-details-modal');
        }
    </script>
</x-layouts.app>
