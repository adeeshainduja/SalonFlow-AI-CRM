<x-layouts.app :currentTenant="$currentTenant" :currentBranch="$currentBranch">
    <x-slot name="title">Branch Stock & Movements</x-slot>

    <x-page-header title="Stock Levels & Inventory Movements" subtitle="Monitor current quantity on hand, minimum reorder thresholds, and physical inventory logs">
        <x-slot name="actions">
            <button type="button" onclick="window.openModal('stock-adjust-modal')" class="btn-primary text-xs">
                <x-icon name="plus" class="w-3.5 h-3.5" /> Adjust Stock Count
            </button>
        </x-slot>
    </x-page-header>

    <!-- Low Stock Alert Banner -->
    <div class="mb-6 p-4 rounded-xl border border-rose-200 bg-rose-50/50 flex flex-col sm:flex-row sm:items-center justify-between gap-3 text-xs">
        <div class="flex items-center gap-3">
            <div class="w-9 h-9 rounded-lg bg-rose-100 text-rose-600 flex items-center justify-center shrink-0">
                <x-icon name="alert-triangle" class="w-5 h-5" />
            </div>
            <div>
                <h4 class="font-bold text-rose-950">3 Products Below Reorder Level</h4>
                <p class="text-rose-700 text-[11px]">Hyaluronic Hydra Serum, Rosehip Cleanser, and Bond Fortifying Mask require restock.</p>
            </div>
        </div>
        <a href="{{ route('inventory.purchase-orders') }}" class="btn-primary text-xs bg-rose-700 hover:bg-rose-800 whitespace-nowrap">
            Generate PO to Suppliers →
        </a>
    </div>

    <!-- Live Stock Level Table -->
    <div class="salon-card overflow-hidden mb-6">
        <div class="p-4 border-b border-gray-200 flex items-center justify-between">
            <h3 class="text-xs font-bold text-gray-700 uppercase tracking-wider">Current Branch Stock Matrix</h3>
            <span class="text-xs text-gray-400 font-mono">{{ $currentBranch['name'] }}</span>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-gray-50/75 border-b border-gray-200 text-gray-500 uppercase tracking-wider font-semibold text-[11px]">
                    <tr>
                        <th class="px-5 py-3">Product Name</th>
                        <th class="px-5 py-3">SKU</th>
                        <th class="px-5 py-3">Category</th>
                        <th class="px-5 py-3">Available Quantity</th>
                        <th class="px-5 py-3">Min Alert Threshold</th>
                        <th class="px-5 py-3">Status</th>
                        <th class="px-5 py-3 text-right">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 text-gray-700">
                    @foreach($products as $p)
                        <tr class="hover:bg-gray-50/75 transition-colors">
                            <td class="px-5 py-3.5 font-bold text-gray-900">{{ $p['name'] }}</td>
                            <td class="px-5 py-3.5 font-mono text-gray-500">{{ $p['sku'] }}</td>
                            <td class="px-5 py-3.5 text-gray-600">{{ $p['category'] }}</td>
                            <td class="px-5 py-3.5 font-mono font-bold text-sm {{ $p['stock'] < 5 ? 'text-rose-600' : 'text-gray-900' }}">
                                {{ $p['stock'] }} units
                            </td>
                            <td class="px-5 py-3.5 font-mono text-gray-500">{{ $p['reorder_level'] }} units</td>
                            <td class="px-5 py-3.5"><x-status-badge :status="$p['status']" /></td>
                            <td class="px-5 py-3.5 text-right">
                                <button type="button" onclick="window.showToast('PO added for {{ $p['name'] }}', 'success')" class="btn-secondary text-[11px] px-2 py-1">
                                    Reorder
                                </button>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <!-- Stock Movement History Audit -->
    <div class="salon-card overflow-hidden">
        <div class="p-4 border-b border-gray-200">
            <h3 class="text-xs font-bold text-gray-700 uppercase tracking-wider">Recent Stock Movement Audit Trail</h3>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs font-mono">
                <thead class="bg-gray-50/75 border-b border-gray-200 text-gray-500 uppercase tracking-wider font-semibold text-[10px] font-sans">
                    <tr>
                        <th class="px-5 py-3">Timestamp</th>
                        <th class="px-5 py-3 font-sans">Product</th>
                        <th class="px-5 py-3 font-sans">Movement Type</th>
                        <th class="px-5 py-3">Qty Change</th>
                        <th class="px-5 py-3">Reference / Order</th>
                        <th class="px-5 py-3 font-sans">Recorded By</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 text-gray-700">
                    @forelse($movements as $m)
                        <tr class="hover:bg-gray-50/75">
                            <td class="px-5 py-3 whitespace-nowrap text-gray-500 text-[11px]">{{ $m['date'] }}</td>
                            <td class="px-5 py-3 whitespace-nowrap font-sans font-bold text-gray-900">{{ $m['product'] }}</td>
                            <td class="px-5 py-3 whitespace-nowrap font-sans text-gray-700">{{ $m['type'] }}</td>
                            <td class="px-5 py-3 whitespace-nowrap font-bold {{ $m['qty'] < 0 ? 'text-rose-600' : 'text-emerald-700' }}">
                                {{ $m['qty'] > 0 ? '+'.$m['qty'] : $m['qty'] }}
                            </td>
                            <td class="px-5 py-3 whitespace-nowrap text-navy">{{ $m['ref'] }}</td>
                            <td class="px-5 py-3 whitespace-nowrap font-sans text-gray-600">{{ $m['staff'] }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center py-12 font-sans">
                                <div class="w-12 h-12 mx-auto mb-3 rounded-full bg-gray-100 flex items-center justify-center text-xl text-gray-400">📊</div>
                                <p class="text-xs font-semibold text-gray-900 mb-1">No inventory records available.</p>
                                <p class="text-[11px] text-gray-500 mb-4 max-w-sm mx-auto">Stock movements from POS checkouts, purchase order receipts, and manual adjustments will appear here.</p>
                                <button type="button" onclick="window.openModal('stock-adjust-modal')" class="btn-primary text-xs">
                                    <span>➕</span> Adjust Physical Stock
                                </button>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- Stock Adjustment Modal -->
    <x-modal id="stock-adjust-modal" title="Adjust Physical Stock Count" maxWidth="max-w-md" subtitle="Record inventory reconciliation discrepancy or damage">
        <form method="POST" action="{{ route('inventory.stock.adjust') }}" class="space-y-3">
            @csrf
            <div>
                <label class="block text-xs font-semibold text-gray-700 mb-1">Select Product</label>
                <select name="product_id" class="w-full text-xs border border-gray-300 rounded-lg p-2" required>
                    @foreach($products as $p)
                        <option value="{{ $p['id'] }}">{{ $p['name'] }} (Current: {{ $p['stock'] }})</option>
                    @endforeach
                </select>
            </div>
            <div class="grid grid-cols-2 gap-2">
                <div>
                    <label class="block text-xs font-semibold text-gray-700 mb-1">Adjustment Type</label>
                    <select name="adjustment_type" class="w-full text-xs border border-gray-300 rounded-lg p-2">
                        <option value="Physical Count Recalibration">Physical Count Recalibration</option>
                        <option value="Damaged in Salon (-)">Damaged in Salon (-)</option>
                        <option value="Internal Backbar Usage (-)">Internal Backbar Usage (-)</option>
                        <option value="Return to Vendor (-)">Return to Vendor (-)</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-700 mb-1">New Total Qty</label>
                    <input type="number" name="new_quantity" placeholder="25" class="w-full text-xs border border-gray-300 rounded-lg p-2" required>
                </div>
            </div>
            <div>
                <label class="block text-xs font-semibold text-gray-700 mb-1">Audit Reason / Discrepancy Note</label>
                <textarea name="reason" rows="2" placeholder="Explain discrepancy for compliance..." class="w-full text-xs border border-gray-300 rounded-lg p-2" required></textarea>
            </div>
            <div class="pt-2 flex justify-end gap-2">
                <button type="button" onclick="window.closeModal('stock-adjust-modal')" class="btn-secondary text-xs">Cancel</button>
                <button type="submit" class="btn-primary text-xs">Confirm Adjustment</button>
            </div>
        </form>
    </x-modal>
</x-layouts.app>
