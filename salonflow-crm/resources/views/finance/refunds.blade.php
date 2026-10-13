<x-layouts.app :currentTenant="$currentTenant" :currentBranch="$currentBranch">
    <x-slot name="title">Refunds & Returns Management</x-slot>

    <x-page-header title="Refunds & Returns" subtitle="Review customer refund requests, store credits, reverse invoice adjustments, and reasons">
        <x-slot name="actions">
            <button type="button" onclick="window.openModal('new-refund-modal')" class="btn-primary text-xs">
                <x-icon name="plus" class="w-3.5 h-3.5" /> Initiate Refund
            </button>
        </x-slot>
    </x-page-header>

    <div class="salon-card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-gray-50/75 border-b border-gray-200 text-gray-500 uppercase tracking-wider font-semibold text-[11px]">
                    <tr>
                        <th class="px-5 py-3.5">Refund #</th>
                        <th class="px-5 py-3.5">Original Invoice</th>
                        <th class="px-5 py-3.5">Customer</th>
                        <th class="px-5 py-3.5">Amount</th>
                        <th class="px-5 py-3.5">Reason</th>
                        <th class="px-5 py-3.5">Tender Returned</th>
                        <th class="px-5 py-3.5">Date</th>
                        <th class="px-5 py-3.5">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 text-gray-700">
                    @foreach($refunds as $r)
                        <tr class="hover:bg-gray-50/75 transition-colors">
                            <td class="px-5 py-3.5 whitespace-nowrap font-mono font-bold text-navy">
                                {{ $r['refund_no'] }}
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap font-mono text-gray-500">
                                {{ $r['invoice_no'] }}
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap font-bold text-gray-900">
                                {{ $r['customer'] }}
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap font-mono font-bold text-rose-700">
                                -${{ number_format($r['amount'], 2) }}
                            </td>
                            <td class="px-5 py-3.5 text-gray-600 max-w-xs">
                                {{ $r['reason'] }}
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap text-gray-600">
                                {{ $r['payment_method'] }}
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap font-mono text-gray-500 text-[11px]">
                                {{ $r['date'] }}
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap">
                                <x-status-badge :status="$r['status']" />
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <!-- New Refund Modal -->
    <x-modal id="new-refund-modal" title="Initiate Transaction Refund" maxWidth="max-w-md" subtitle="Process reverse refund or store credit">
        <form method="POST" action="{{ route('finance.refunds.store') }}" class="space-y-3">
            @csrf
            <div>
                <label class="block text-xs font-semibold text-gray-700 mb-1">Original Invoice #</label>
                <input type="text" name="invoice_number" placeholder="INV-2026-1001" class="w-full text-xs border border-gray-300 rounded-lg p-2 font-mono" required>
            </div>
            <div>
                <label class="block text-xs font-semibold text-gray-700 mb-1">Refund Amount ($)</label>
                <input type="number" step="0.01" name="amount" placeholder="45.00" class="w-full text-xs border border-gray-300 rounded-lg p-2" required>
            </div>
            <div>
                <label class="block text-xs font-semibold text-gray-700 mb-1">Return Method</label>
                <select name="payment_method" class="w-full text-xs border border-gray-300 rounded-lg p-2">
                    <option value="Card">Original Credit Card</option>
                    <option value="Store Credit">Store Credit (Salon Points Balance)</option>
                    <option value="Cash">Cash from Drawer</option>
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold text-gray-700 mb-1">Reason for Adjustment</label>
                <textarea name="reason" rows="2" placeholder="e.g. Returned unopened serum, booking deposit refund..." class="w-full text-xs border border-gray-300 rounded-lg p-2" required></textarea>
            </div>
            <div class="pt-2 flex justify-end gap-2">
                <button type="button" onclick="window.closeModal('new-refund-modal')" class="btn-secondary text-xs">Cancel</button>
                <button type="submit" class="btn-primary text-xs">Process Refund</button>
            </div>
        </form>
    </x-modal>
</x-layouts.app>
