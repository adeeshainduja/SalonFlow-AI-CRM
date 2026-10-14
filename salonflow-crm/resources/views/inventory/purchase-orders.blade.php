<x-layouts.app :currentTenant="$currentTenant" :currentBranch="$currentBranch">
    <x-slot name="title">Purchase Orders & Goods Receipts</x-slot>

    <x-page-header title="Purchase Orders & Receiving Management" subtitle="Complete multi-stage PO lifecycle: Draft, Approval, Procurement, Partial Goods Receiving, and Automated Inventory Stock Inflow">
        <x-slot name="actions">
            <button type="button" onclick="window.exportTableToCSV('po-table', 'purchase-orders.csv')" class="btn-secondary text-xs">
                <x-icon name="download" class="w-3.5 h-3.5" /> Export POs
            </button>
            <button type="button" onclick="window.openModal('create-po-modal')" class="btn-primary text-xs">
                <x-icon name="plus" class="w-3.5 h-3.5" /> Create Purchase Order
            </button>
        </x-slot>
    </x-page-header>

    @if(session('success'))
        <div class="mb-4 p-3 bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs rounded-lg flex items-center justify-between">
            <span>{{ session('success') }}</span>
            <button type="button" onclick="this.parentElement.remove()" class="text-emerald-500 hover:text-emerald-800">✕</button>
        </div>
    @endif
    @if(session('error'))
        <div class="mb-4 p-3 bg-rose-50 border border-rose-200 text-rose-800 text-xs rounded-lg flex items-center justify-between">
            <span>{{ session('error') }}</span>
            <button type="button" onclick="this.parentElement.remove()" class="text-rose-500 hover:text-rose-800">✕</button>
        </div>
    @endif

    <!-- Main Purchase Orders Table -->
    <div class="salon-card overflow-hidden">
        <div class="overflow-x-auto">
            <table id="po-table" class="w-full text-left text-xs">
                <thead class="bg-gray-50/75 border-b border-gray-200 text-gray-500 uppercase tracking-wider font-semibold text-[11px]">
                    <tr>
                        <th class="px-5 py-3.5">PO Number</th>
                        <th class="px-5 py-3.5">Supplier & Branch</th>
                        <th class="px-5 py-3.5">Ordered Items</th>
                        <th class="px-5 py-3.5">Received Progress</th>
                        <th class="px-5 py-3.5">Order Total</th>
                        <th class="px-5 py-3.5">Order Date</th>
                        <th class="px-5 py-3.5">ETA Delivery</th>
                        <th class="px-5 py-3.5">Status & Payment</th>
                        <th class="px-5 py-3.5 text-right">Lifecycle Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 text-gray-700">
                    @forelse($purchaseOrders as $po)
                        @php
                            $rawStatus = $po['raw_status'] ?? 'draft';
                            $statusColors = [
                                'draft' => 'bg-gray-100 text-gray-700 border-gray-300',
                                'pending_approval' => 'bg-amber-50 text-amber-800 border-amber-300',
                                'approved' => 'bg-blue-50 text-blue-800 border-blue-300',
                                'ordered' => 'bg-purple-50 text-purple-800 border-purple-300',
                                'partially_received' => 'bg-cyan-50 text-cyan-800 border-cyan-300',
                                'received' => 'bg-emerald-50 text-emerald-800 border-emerald-300',
                                'cancelled' => 'bg-rose-50 text-rose-800 border-rose-300',
                                'rejected' => 'bg-red-50 text-red-800 border-red-300',
                            ];
                            $badgeClass = $statusColors[$rawStatus] ?? 'bg-gray-100 text-gray-700 border-gray-300';
                        @endphp
                        <tr class="hover:bg-gray-50/75 transition-colors">
                            <td class="px-5 py-3.5 whitespace-nowrap font-mono font-bold text-navy">
                                <a href="javascript:void(0)" onclick="openPODetailsModal({{ json_encode($po) }})" class="hover:underline">
                                    {{ $po['po_number'] }}
                                </a>
                            </td>
                            <td class="px-5 py-3.5 font-bold text-gray-900">
                                <div>{{ $po['supplier'] }}</div>
                                <div class="text-[10px] text-gray-500 font-normal">📍 {{ $po['branch'] ?? 'Main Branch' }}</div>
                                @if(!empty($po['supplier_email']))
                                    <div class="text-[10px] text-gray-400 font-normal font-mono">{{ $po['supplier_email'] }}</div>
                                @endif
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap font-mono text-gray-600">
                                {{ $po['items_count'] }} line items
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap">
                                @if(isset($po['total_ordered']) && $po['total_ordered'] > 0)
                                    <div class="flex items-center gap-2">
                                        <div class="w-16 bg-gray-200 rounded-full h-1.5 overflow-hidden">
                                            @php
                                                $pct = round(($po['total_received'] / $po['total_ordered']) * 100);
                                            @endphp
                                            <div class="bg-navy h-1.5 rounded-full" style="width: {{ $pct }}%"></div>
                                        </div>
                                        <span class="text-[11px] font-mono text-gray-600">{{ $po['total_received'] }}/{{ $po['total_ordered'] }}</span>
                                    </div>
                                    <div class="text-[10px] text-gray-400 font-mono mt-0.5">Rem: {{ $po['total_remaining'] ?? 0 }}</div>
                                    @if(!empty($po['receipts']))
                                        <div class="text-[10px] text-emerald-600 font-semibold">📦 {{ count($po['receipts']) }} receipt(s)</div>
                                    @endif
                                @else
                                    <span class="text-[11px] text-gray-400">Pending intake</span>
                                @endif
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap font-mono font-bold text-gray-900 text-xs">
                                @currency($po['total_cost'])
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap font-mono text-gray-500 text-[11px]">
                                {{ $po['ordered_date'] }}
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap font-mono text-indigo-700 font-semibold text-[11px]">
                                {{ $po['expected_delivery'] }}
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap">
                                <div class="space-y-1">
                                    <span class="inline-block px-2 py-0.5 rounded-md text-[11px] font-bold border {{ $badgeClass }}">
                                        {{ $po['status'] }}
                                    </span>
                                    @php
                                        $payStatus = $po['payment_status'] ?? 'Unbilled';
                                        $payColors = [
                                            'Paid' => 'bg-emerald-50 text-emerald-800 border-emerald-300',
                                            'Partially Paid' => 'bg-amber-50 text-amber-800 border-amber-300',
                                            'Unpaid' => 'bg-rose-50 text-rose-800 border-rose-300',
                                            'Unbilled' => 'bg-gray-50 text-gray-600 border-gray-200',
                                        ];
                                        $payBadge = $payColors[$payStatus] ?? 'bg-gray-50 text-gray-600 border-gray-200';
                                    @endphp
                                    <div>
                                        <span class="inline-block px-1.5 py-0.5 rounded text-[10px] font-semibold border {{ $payBadge }}">
                                            💳 {{ $payStatus }}
                                        </span>
                                    </div>
                                </div>
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap text-right space-x-1">
                                <!-- Status-aware workflow buttons -->
                                @if($rawStatus === 'draft')
                                    <button type="button" onclick="submitStatusUpdate('{{ $po['id'] }}', 'pending_approval')" class="btn-primary text-[11px] px-2 py-1 bg-amber-600 hover:bg-amber-700 text-white">
                                        Submit
                                    </button>
                                    <button type="button" onclick="openEditPOModal({{ json_encode($po) }})" class="btn-secondary text-[11px] px-2 py-1">
                                        Edit
                                    </button>
                                    <button type="button" onclick="submitStatusUpdate('{{ $po['id'] }}', 'cancelled', 'Cancelled draft')" class="btn-secondary text-[11px] px-2 py-1 text-rose-600 hover:bg-rose-50">
                                        Cancel
                                    </button>
                                @elseif($rawStatus === 'pending_approval')
                                    <button type="button" onclick="submitStatusUpdate('{{ $po['id'] }}', 'approved')" class="btn-primary text-[11px] px-2 py-1 bg-blue-600 hover:bg-blue-700 text-white">
                                        Approve ✓
                                    </button>
                                    <button type="button" onclick="submitStatusUpdate('{{ $po['id'] }}', 'rejected', 'Supplier terms rejected')" class="btn-secondary text-[11px] px-2 py-1 text-red-600 hover:bg-red-50">
                                        Reject
                                    </button>
                                @elseif($rawStatus === 'approved')
                                    <button type="button" onclick="submitStatusUpdate('{{ $po['id'] }}', 'ordered')" class="btn-primary text-[11px] px-2 py-1 bg-purple-600 hover:bg-purple-700 text-white">
                                        Mark Ordered ✈
                                    </button>
                                    <button type="button" onclick="submitStatusUpdate('{{ $po['id'] }}', 'cancelled')" class="btn-secondary text-[11px] px-2 py-1 text-rose-600">
                                        Cancel
                                    </button>
                                @elseif(in_array($rawStatus, ['ordered', 'partially_received']))
                                    <button type="button" onclick="openReceiveGoodsModal({{ json_encode($po) }})" class="btn-primary text-[11px] px-2.5 py-1 bg-emerald-600 hover:bg-emerald-700 text-white">
                                        Receive Goods 📦
                                    </button>
                                @endif

                                <button type="button" onclick="openPODetailsModal({{ json_encode($po) }})" class="btn-secondary text-[11px] px-2 py-1">
                                    Details →
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="text-center py-8 text-gray-400">
                                No purchase orders on record. Click "Create Purchase Order" above to initiate stock replenishment.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- ======================================================== -->
    <!-- MODAL: CREATE PURCHASE ORDER                            -->
    <!-- ======================================================== -->
    <x-modal id="create-po-modal" title="Create Purchase Order" maxWidth="max-w-2xl" subtitle="Draft replenishment request with customized SKU line quantities and wholesale prices">
        <form method="POST" action="{{ route('inventory.purchase-orders.store') }}" class="space-y-4">
            @csrf
            <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                <div>
                    <label class="block text-xs font-semibold text-gray-700 mb-1">Select Supplier <span class="text-rose-500">*</span></label>
                    <select name="supplier_id" class="w-full text-xs border border-gray-300 rounded-lg p-2 bg-white" required>
                        @foreach($suppliers as $sup)
                            <option value="{{ $sup->id }}">{{ $sup->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-700 mb-1">Expected Delivery Date <span class="text-rose-500">*</span></label>
                    <input type="date" name="expected_date" value="{{ date('Y-m-d', strtotime('+3 days')) }}" class="w-full text-xs border border-gray-300 rounded-lg p-2" required>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-700 mb-1">Initial Status</label>
                    <select name="order_status" class="w-full text-xs border border-gray-300 rounded-lg p-2 bg-white">
                        <option value="draft" selected>Draft (Require Approval)</option>
                        <option value="ordered">Ordered Directly (Dispatched)</option>
                    </select>
                </div>
            </div>

            <!-- Dynamic Line Items Container -->
            <div>
                <div class="flex items-center justify-between mb-1.5">
                    <label class="block text-xs font-semibold text-gray-700">Order Line Items</label>
                    <button type="button" onclick="addPOLineItem('create-po-lines')" class="text-[11px] text-navy font-bold hover:underline">
                        + Add Product Line
                    </button>
                </div>
                <div id="create-po-lines" class="space-y-2 max-h-56 overflow-y-auto p-2 bg-gray-50 rounded-lg border border-gray-200">
                    <div class="po-line-row grid grid-cols-12 gap-2 items-center text-xs">
                        <div class="col-span-6">
                            <select name="product_id[]" class="w-full text-xs border border-gray-300 rounded p-1.5 bg-white" required>
                                @foreach($products as $prod)
                                    <option value="{{ $prod->id }}">{{ $prod->name }} (SKU: {{ $prod->sku }})</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-span-3">
                            <input type="number" min="1" name="quantity[]" value="12" placeholder="Qty" class="w-full text-xs border border-gray-300 rounded p-1.5 font-mono" required>
                        </div>
                        <div class="col-span-2">
                            <input type="number" step="0.01" min="0.01" name="unit_cost[]" value="15.00" placeholder="Unit Rs." class="w-full text-xs border border-gray-300 rounded p-1.5 font-mono" required>
                        </div>
                        <div class="col-span-1 text-center">
                            <button type="button" onclick="this.closest('.po-line-row').remove()" class="text-rose-500 hover:text-rose-700">✕</button>
                        </div>
                    </div>
                </div>
            </div>

            <div>
                <label class="block text-xs font-semibold text-gray-700 mb-1">Procurement Notes / Instructions</label>
                <textarea name="notes" rows="2" placeholder="Delivery instructions, batch expiration requirements..." class="w-full text-xs border border-gray-300 rounded-lg p-2"></textarea>
            </div>

            <div class="pt-3 border-t border-gray-200 flex justify-end gap-2">
                <button type="button" onclick="window.closeModal('create-po-modal')" class="btn-secondary text-xs">Cancel</button>
                <button type="submit" class="btn-primary text-xs">Save Purchase Order</button>
            </div>
        </form>
    </x-modal>

    <!-- ======================================================== -->
    <!-- MODAL: EDIT DRAFT PURCHASE ORDER                        -->
    <!-- ======================================================== -->
    <x-modal id="edit-po-modal" title="Edit Draft Purchase Order" maxWidth="max-w-2xl" subtitle="Modify supplier, scheduled arrival, line products, or quantities before submission">
        <form id="edit-po-form" method="POST" action="" class="space-y-4">
            @csrf
            <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-semibold text-gray-700 mb-1">Supplier</label>
                    <select id="edit-po-supplier" name="supplier_id" class="w-full text-xs border border-gray-300 rounded-lg p-2 bg-white" required>
                        @foreach($suppliers as $sup)
                            <option value="{{ $sup->id }}">{{ $sup->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-700 mb-1">Expected Delivery Date</label>
                    <input type="date" id="edit-po-date" name="expected_date" class="w-full text-xs border border-gray-300 rounded-lg p-2" required>
                </div>
            </div>

            <div>
                <div class="flex items-center justify-between mb-1.5">
                    <label class="block text-xs font-semibold text-gray-700">Line Items</label>
                    <button type="button" onclick="addPOLineItem('edit-po-lines')" class="text-[11px] text-navy font-bold hover:underline">
                        + Add Product Line
                    </button>
                </div>
                <div id="edit-po-lines" class="space-y-2 max-h-56 overflow-y-auto p-2 bg-gray-50 rounded-lg border border-gray-200">
                    <!-- Populated dynamically via JS -->
                </div>
            </div>

            <div>
                <label class="block text-xs font-semibold text-gray-700 mb-1">Notes</label>
                <textarea id="edit-po-notes" name="notes" rows="2" class="w-full text-xs border border-gray-300 rounded-lg p-2"></textarea>
            </div>

            <div class="pt-3 border-t border-gray-200 flex justify-end gap-2">
                <button type="button" onclick="window.closeModal('edit-po-modal')" class="btn-secondary text-xs">Cancel</button>
                <button type="submit" class="btn-primary text-xs">Update Draft Order</button>
            </div>
        </form>
    </x-modal>

    <!-- ======================================================== -->
    <!-- MODAL: GOODS RECEIVING INTERFACE (PARTIAL OR FULL)      -->
    <!-- ======================================================== -->
    <x-modal id="receive-goods-modal" title="Receive Goods Shipment" maxWidth="max-w-2xl" subtitle="Verify physically received stock counts. Confirmed units automatically update branch inventory and post stock movement receipts">
        <form id="receive-goods-form" method="POST" action="" class="space-y-4 text-xs">
            @csrf
            <div class="p-3 bg-gray-50 rounded-xl border border-gray-200 grid grid-cols-2 sm:grid-cols-4 gap-3">
                <div>
                    <span class="text-gray-400 block text-[10px] uppercase font-bold">PO Number</span>
                    <strong id="receive-modal-po-no" class="font-mono text-navy font-bold text-xs">PO-2026-041</strong>
                </div>
                <div>
                    <span class="text-gray-400 block text-[10px] uppercase font-bold">Supplier</span>
                    <strong id="receive-modal-supplier" class="text-gray-900 text-xs">Luxe Cosmetics</strong>
                </div>
                <div>
                    <span class="text-gray-400 block text-[10px] uppercase font-bold">Receipt Date</span>
                    <span class="font-mono text-gray-700 text-xs">{{ date('Y-m-d') }}</span>
                </div>
                <div>
                    <span class="text-gray-400 block text-[10px] uppercase font-bold">Receiving Branch</span>
                    <span class="text-gray-700 text-xs">{{ $currentBranch['name'] ?? 'Main Branch' }}</span>
                </div>
            </div>

            <div>
                <div class="flex items-center justify-between mb-2">
                    <span class="font-bold text-gray-800 text-xs">Shipment Verification & Quantities Received Now</span>
                    <span class="text-[11px] text-gray-500">Only positive confirmed units will update stock</span>
                </div>
                <div class="border border-gray-200 rounded-lg overflow-hidden">
                    <table class="w-full text-left text-xs">
                        <thead class="bg-gray-50 text-gray-600 font-semibold border-b border-gray-200 text-[11px]">
                            <tr>
                                <th class="p-2.5">Product SKU</th>
                                <th class="p-2.5 text-center">Ordered</th>
                                <th class="p-2.5 text-center">Prev. Received</th>
                                <th class="p-2.5 text-center">Remaining</th>
                                <th class="p-2.5 w-28 text-center text-navy font-bold">Receive Now</th>
                            </tr>
                        </thead>
                        <tbody id="receive-modal-items-tbody" class="divide-y divide-gray-100">
                            <!-- Populated via JS -->
                        </tbody>
                    </table>
                </div>
            </div>

            <div>
                <label class="block text-xs font-semibold text-gray-700 mb-1">Receiving Inspection Notes & Parcel Condition</label>
                <input type="text" name="receiving_notes" value="Verified in good order, packaging seal intact" class="w-full text-xs border border-gray-300 rounded-lg p-2">
            </div>

            <div class="pt-3 border-t border-gray-200 flex justify-end gap-2">
                <button type="button" onclick="window.closeModal('receive-goods-modal')" class="btn-secondary text-xs">Cancel</button>
                <button type="submit" class="btn-primary text-xs bg-emerald-600 hover:bg-emerald-700 text-white">
                    Confirm Goods Inward & Post Stock Movement
                </button>
            </div>
        </form>
    </x-modal>

    <!-- ======================================================== -->
    <!-- MODAL: PURCHASE ORDER DETAILS & RECEIPT AUDIT           -->
    <!-- ======================================================== -->
    <x-modal id="po-details-modal" title="Purchase Order Details & Receipts" maxWidth="max-w-2xl">
        <div class="space-y-4 text-xs">
            <div class="p-3 bg-gray-50 rounded-xl border border-gray-200 grid grid-cols-2 sm:grid-cols-3 gap-3">
                <div>
                    <span class="text-gray-400 block text-[10px] uppercase font-bold">PO Number</span>
                    <span id="detail-po-no" class="font-mono font-bold text-navy text-xs"></span>
                </div>
                <div>
                    <span class="text-gray-400 block text-[10px] uppercase font-bold">Receiving Status</span>
                    <span id="detail-po-status" class="font-bold text-xs"></span>
                </div>
                <div>
                    <span class="text-gray-400 block text-[10px] uppercase font-bold">Payment Status</span>
                    <span id="detail-po-payment" class="font-bold text-xs"></span>
                </div>
                <div>
                    <span class="text-gray-400 block text-[10px] uppercase font-bold">Supplier</span>
                    <span id="detail-po-supplier" class="text-gray-800 text-xs"></span>
                </div>
                <div>
                    <span class="text-gray-400 block text-[10px] uppercase font-bold">Receiving Branch</span>
                    <span id="detail-po-branch" class="text-gray-800 text-xs"></span>
                </div>
                <div>
                    <span class="text-gray-400 block text-[10px] uppercase font-bold">Order Total</span>
                    <span id="detail-po-total" class="font-mono font-bold text-gray-900 text-xs"></span>
                </div>
            </div>

            <div>
                <h4 class="font-bold text-gray-800 mb-1.5">Line Items Breakdown</h4>
                <div class="border border-gray-200 rounded-lg overflow-hidden">
                    <table class="w-full text-left text-xs">
                        <thead class="bg-gray-50 text-gray-500 font-semibold border-b border-gray-200 text-[11px]">
                            <tr>
                                <th class="p-2.5">Product</th>
                                <th class="p-2.5 text-center">Ordered</th>
                                <th class="p-2.5 text-center">Received</th>
                                <th class="p-2.5 text-center">Remaining</th>
                                <th class="p-2.5 text-right">Unit Cost</th>
                                <th class="p-2.5 text-right">Total Cost</th>
                            </tr>
                        </thead>
                        <tbody id="detail-items-tbody" class="divide-y divide-gray-100">
                        </tbody>
                    </table>
                </div>
            </div>

            <div>
                <h4 class="font-bold text-gray-800 mb-1.5">Goods Receipts Inflow History</h4>
                <div id="detail-receipts-container" class="space-y-1.5">
                    <!-- Populated via JS -->
                </div>
            </div>

            <div class="pt-3 border-t border-gray-200 flex justify-end">
                <button type="button" onclick="window.closeModal('po-details-modal')" class="btn-secondary text-xs">Close</button>
            </div>
        </div>
    </x-modal>

    <!-- Hidden form for status transitions -->
    <form id="po-status-form" method="POST" action="" class="hidden">
        @csrf
        <input type="hidden" name="status" id="status-form-status-val">
        <input type="hidden" name="reason" id="status-form-reason-val">
    </form>

    @push('scripts')
    <script>
        const allProductsList = @json($products);

        function submitStatusUpdate(poId, newStatus, reason = '') {
            if (!confirm(`Are you sure you want to transition this Purchase Order to '${newStatus.replace('_', ' ')}'?`)) {
                return;
            }
            const form = document.getElementById('po-status-form');
            form.action = `/inventory/purchase-orders/${poId}/status`;
            document.getElementById('status-form-status-val').value = newStatus;
            document.getElementById('status-form-reason-val').value = reason;
            form.submit();
        }

        function addPOLineItem(containerId) {
            const container = document.getElementById(containerId);
            const row = document.createElement('div');
            row.className = 'po-line-row grid grid-cols-12 gap-2 items-center text-xs';
            let optionsHtml = '';
            allProductsList.forEach(p => {
                optionsHtml += `<option value="${p.id}">${p.name} (SKU: ${p.sku})</option>`;
            });

            row.innerHTML = `
                <div class="col-span-6">
                    <select name="product_id[]" class="w-full text-xs border border-gray-300 rounded p-1.5 bg-white" required>
                        ${optionsHtml}
                    </select>
                </div>
                <div class="col-span-3">
                    <input type="number" min="1" name="quantity[]" value="10" placeholder="Qty" class="w-full text-xs border border-gray-300 rounded p-1.5 font-mono" required>
                </div>
                <div class="col-span-2">
                    <input type="number" step="0.01" min="0.01" name="unit_cost[]" value="15.00" placeholder="Unit Rs." class="w-full text-xs border border-gray-300 rounded p-1.5 font-mono" required>
                </div>
                <div class="col-span-1 text-center">
                    <button type="button" onclick="this.closest('.po-line-row').remove()" class="text-rose-500 hover:text-rose-700">✕</button>
                </div>
            `;
            container.appendChild(row);
        }

        function openReceiveGoodsModal(po) {
            document.getElementById('receive-modal-po-no').innerText = po.po_number;
            document.getElementById('receive-modal-supplier').innerText = po.supplier;
            document.getElementById('receive-goods-form').action = `/inventory/purchase-orders/${po.id}/receive`;

            const tbody = document.getElementById('receive-modal-items-tbody');
            tbody.innerHTML = '';

            const items = po.items || [];
            if (items.length === 0) {
                tbody.innerHTML = `<tr><td colspan="5" class="p-3 text-center text-gray-400">Order items details being refreshed. Confirm full receipt.</td></tr>`;
            } else {
                items.forEach(it => {
                    const remaining = Math.max(0, it.quantity_ordered - it.quantity_received);
                    const row = document.createElement('tr');
                    row.innerHTML = `
                        <td class="p-2.5 font-bold text-gray-800">${it.product_name}</td>
                        <td class="p-2.5 text-center font-mono text-gray-600">${it.quantity_ordered}</td>
                        <td class="p-2.5 text-center font-mono text-gray-500">${it.quantity_received}</td>
                        <td class="p-2.5 text-center font-mono font-bold text-indigo-700">${remaining}</td>
                        <td class="p-2.5 text-center">
                            <input type="number"
                                   name="received_items[${it.id}]"
                                   min="0"
                                   max="${remaining}"
                                   value="${remaining}"
                                   class="w-20 text-center text-xs font-mono font-bold border border-gray-300 rounded p-1 focus:ring-1 focus:ring-navy">
                        </td>
                    `;
                    tbody.appendChild(row);
                });
            }

            window.openModal('receive-goods-modal');
        }

        function openEditPOModal(po) {
            document.getElementById('edit-po-form').action = `/inventory/purchase-orders/${po.id}/update`;
            if (po.supplier_id) {
                document.getElementById('edit-po-supplier').value = po.supplier_id;
            }
            document.getElementById('edit-po-date').value = po.expected_delivery || '';
            document.getElementById('edit-po-notes').value = po.notes || '';

            const linesContainer = document.getElementById('edit-po-lines');
            linesContainer.innerHTML = '';

            const items = po.items || [];
            if (items.length === 0) {
                addPOLineItem('edit-po-lines');
            } else {
                items.forEach(it => {
                    const row = document.createElement('div');
                    row.className = 'po-line-row grid grid-cols-12 gap-2 items-center text-xs';
                    let optionsHtml = '';
                    allProductsList.forEach(p => {
                        const sel = (p.id == it.product_id) ? 'selected' : '';
                        optionsHtml += `<option value="${p.id}" ${sel}>${p.name}</option>`;
                    });
                    row.innerHTML = `
                        <div class="col-span-6">
                            <select name="product_id[]" class="w-full text-xs border border-gray-300 rounded p-1.5 bg-white">
                                ${optionsHtml}
                            </select>
                        </div>
                        <div class="col-span-3">
                            <input type="number" min="1" name="quantity[]" value="${it.quantity_ordered}" class="w-full text-xs border border-gray-300 rounded p-1.5 font-mono">
                        </div>
                        <div class="col-span-2">
                            <input type="number" step="0.01" min="0.01" name="unit_cost[]" value="${it.unit_cost}" class="w-full text-xs border border-gray-300 rounded p-1.5 font-mono">
                        </div>
                        <div class="col-span-1 text-center">
                            <button type="button" onclick="this.closest('.po-line-row').remove()" class="text-rose-500 hover:text-rose-700">✕</button>
                        </div>
                    `;
                    linesContainer.appendChild(row);
                });
            }

            window.openModal('edit-po-modal');
        }

        function openPODetailsModal(po) {
            document.getElementById('detail-po-no').innerText = po.po_number;
            document.getElementById('detail-po-status').innerText = po.receiving_status || po.status;
            document.getElementById('detail-po-payment').innerText = po.payment_status || 'Unbilled';
            document.getElementById('detail-po-supplier').innerText = po.supplier;
            document.getElementById('detail-po-branch').innerText = po.branch || 'Main Branch';
            document.getElementById('detail-po-total').innerText = 'Rs. ' + Number(po.total_cost).toLocaleString('en-LK', { minimumFractionDigits: 2, maximumFractionDigits: 2 });

            const tbody = document.getElementById('detail-items-tbody');
            tbody.innerHTML = '';
            (po.items || []).forEach(it => {
                const tr = document.createElement('tr');
                tr.innerHTML = `
                    <td class="p-2.5 font-bold text-gray-800">${it.product_name}</td>
                    <td class="p-2.5 text-center font-mono">${it.quantity_ordered}</td>
                    <td class="p-2.5 text-center font-mono text-emerald-600 font-bold">${it.quantity_received}</td>
                    <td class="p-2.5 text-center font-mono text-indigo-700">${it.quantity_remaining}</td>
                    <td class="p-2.5 text-right font-mono">Rs. ${Number(it.unit_cost).toLocaleString('en-LK', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}</td>
                    <td class="p-2.5 text-right font-mono font-bold">Rs. ${Number(it.total_cost).toLocaleString('en-LK', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}</td>
                `;
                tbody.appendChild(tr);
            });

            const rContainer = document.getElementById('detail-receipts-container');
            rContainer.innerHTML = '';
            const receipts = po.receipts || [];
            if (receipts.length === 0) {
                rContainer.innerHTML = `<div class="p-3 bg-gray-50 rounded text-gray-400 text-center">No goods receipts registered yet for this order.</div>`;
            } else {
                receipts.forEach(gr => {
                    const d = document.createElement('div');
                    d.className = 'p-2.5 bg-gray-50 rounded-lg border border-gray-200 flex items-center justify-between';
                    d.innerHTML = `
                        <div>
                            <span class="font-mono font-bold text-navy">${gr.receipt_number}</span>
                            <p class="text-[10px] text-gray-500">${gr.notes || 'Goods receipt verification'}</p>
                        </div>
                        <span class="font-mono text-gray-400 text-[10px]">${gr.received_date}</span>
                    `;
                    rContainer.appendChild(d);
                });
            }

            window.openModal('po-details-modal');
        }
    </script>
    @endpush
</x-layouts.app>
