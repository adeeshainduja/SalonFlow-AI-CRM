<x-layouts.app :currentTenant="$currentTenant" :currentBranch="$currentBranch">
    <x-slot name="title">Purchase Orders & Goods Receipts</x-slot>

    <x-page-header title="Purchase Orders & Receiving" subtitle="Track supplier replenishment, approve draft purchase orders, and verify received shipment parcels">
        <x-slot name="actions">
            <button type="button" onclick="window.openModal('create-po-modal')" class="btn-primary text-xs">
                <x-icon name="plus" class="w-3.5 h-3.5" /> Create Purchase Order
            </button>
        </x-slot>
    </x-page-header>

    <div class="salon-card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-gray-50/75 border-b border-gray-200 text-gray-500 uppercase tracking-wider font-semibold text-[11px]">
                    <tr>
                        <th class="px-5 py-3.5">PO Number</th>
                        <th class="px-5 py-3.5">Supplier</th>
                        <th class="px-5 py-3.5">Item Lines</th>
                        <th class="px-5 py-3.5">Order Total</th>
                        <th class="px-5 py-3.5">Order Date</th>
                        <th class="px-5 py-3.5">ETA Delivery</th>
                        <th class="px-5 py-3.5">Created By</th>
                        <th class="px-5 py-3.5">Status</th>
                        <th class="px-5 py-3.5 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 text-gray-700">
                    @foreach($purchaseOrders as $po)
                        <tr class="hover:bg-gray-50/75 transition-colors">
                            <td class="px-5 py-3.5 whitespace-nowrap font-mono font-bold text-navy">
                                {{ $po['po_number'] }}
                            </td>
                            <td class="px-5 py-3.5 font-bold text-gray-900">
                                {{ $po['supplier'] }}
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap font-mono text-gray-600">
                                {{ $po['items_count'] }} products
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap font-mono font-bold text-gray-900 text-xs">
                                ${{ number_format($po['total_cost'], 2) }}
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap font-mono text-gray-500 text-[11px]">
                                {{ $po['ordered_date'] }}
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap font-mono text-indigo-700 font-semibold text-[11px]">
                                {{ $po['expected_delivery'] }}
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap text-gray-500">
                                {{ $po['created_by'] }}
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap">
                                <x-status-badge :status="$po['status']" />
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap text-right space-x-1">
                                @if($po['status'] === 'Ordered')
                                    <button type="button" onclick="receiveGoodsModalDemo('{{ $po['po_number'] }}')" class="btn-primary text-[11px] px-2.5 py-1">
                                        Receive Goods ✓
                                    </button>
                                @else
                                    <button type="button" onclick="window.showToast('Viewing PO details {{ $po['po_number'] }}', 'info')" class="btn-secondary text-[11px] px-2 py-1">
                                        Details →
                                    </button>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <!-- Create PO Modal -->
    <x-modal id="create-po-modal" title="Create Purchase Order" maxWidth="max-w-lg" subtitle="Draft replenishment request for vendor">
        <form onsubmit="event.preventDefault(); window.closeModal('create-po-modal'); window.showToast('PO drafted & sent for authorization!', 'success');" class="space-y-3">
            <div>
                <label class="block text-xs font-semibold text-gray-700 mb-1">Select Supplier</label>
                <select class="w-full text-xs border border-gray-300 rounded-lg p-2" required>
                    <option>Luxe Cosmetics Group</option>
                    <option>DermaBotanica Laboratory</option>
                    <option>ProNails & Spa Direct</option>
                </select>
            </div>
            <div class="grid grid-cols-2 gap-2">
                <div>
                    <label class="block text-xs font-semibold text-gray-700 mb-1">Expected Delivery Date</label>
                    <input type="date" value="{{ date('Y-m-d', strtotime('+3 days')) }}" class="w-full text-xs border border-gray-300 rounded-lg p-2" required>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-700 mb-1">Destination Branch</label>
                    <select class="w-full text-xs border border-gray-300 rounded-lg p-2">
                        <option>Alpha Downtown Flagship</option>
                        <option>Alpha Uptown Boutique</option>
                    </select>
                </div>
            </div>
            <div>
                <label class="block text-xs font-semibold text-gray-700 mb-1">Product Lines & Units</label>
                <textarea rows="3" placeholder="e.g. 24x Rosehip Cleanser ($12/unit), 12x Hyaluronic Serum ($24/unit)..." class="w-full text-xs border border-gray-300 rounded-lg p-2" required></textarea>
            </div>
            <div class="pt-2 flex justify-end gap-2">
                <button type="button" onclick="window.closeModal('create-po-modal')" class="btn-secondary text-xs">Cancel</button>
                <button type="submit" class="btn-primary text-xs">Save & Dispatch PO</button>
            </div>
        </form>
    </x-modal>

    <!-- Receive Goods Modal -->
    <x-modal id="receive-goods-modal" title="Receive Goods Shipment" maxWidth="max-w-md" subtitle="Confirm arrived stock against manifest">
        <div class="space-y-3 text-xs">
            <div class="p-3 bg-gray-50 rounded-lg border border-gray-200">
                <span class="text-gray-500">Order:</span> <strong id="receive-po-label" class="font-mono text-navy">PO-2026-041</strong>
                <p class="text-gray-600 mt-1">Vendor: Luxe Cosmetics Group</p>
            </div>
            <div class="space-y-2">
                <label class="flex items-center gap-2 cursor-pointer">
                    <input type="checkbox" checked class="rounded text-navy">
                    <span>18x Caviar Repair Shampoo 250ml (Condition: Good)</span>
                </label>
                <label class="flex items-center gap-2 cursor-pointer">
                    <input type="checkbox" checked class="rounded text-navy">
                    <span>12x Moroccan Argan Elixir Serum 100ml (Condition: Good)</span>
                </label>
            </div>
        </div>
        <x-slot name="footer">
            <button type="button" onclick="window.closeModal('receive-goods-modal')" class="btn-secondary text-xs">Cancel</button>
            <button type="button" onclick="window.closeModal('receive-goods-modal'); window.showToast('Goods received & inventory quantities updated!', 'success');" class="btn-primary text-xs">
                Confirm All Goods Received
            </button>
        </x-slot>
    </x-modal>

    @push('scripts')
    <script>
        function receiveGoodsModalDemo(poNo) {
            document.getElementById('receive-po-label').innerText = poNo;
            window.openModal('receive-goods-modal');
        }
    </script>
    @endpush
</x-layouts.app>
