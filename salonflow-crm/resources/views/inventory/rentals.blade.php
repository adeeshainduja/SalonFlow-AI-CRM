<x-layouts.app>
    <x-slot name="title">Rental Returns & Product Tracking</x-slot>

    <x-page-header title="Rental Products & Return Tracking" subtitle="Monitor rented equipment and designer bridal attire, verify customer identities, and manage returns">
        <x-slot name="actions">
            <div class="flex items-center gap-2">
                <a href="{{ route('rentals.index', ['status' => 'all']) }}" class="px-3 py-1.5 rounded-lg text-xs font-bold {{ $statusFilter === 'all' ? 'bg-[#161E54] text-white' : 'bg-gray-100 text-gray-700 hover:bg-gray-200' }}">
                    All Rentals
                </a>
                <a href="{{ route('rentals.index', ['status' => 'reserved']) }}" class="px-3 py-1.5 rounded-lg text-xs font-bold {{ $statusFilter === 'reserved' ? 'bg-[#161E54] text-white' : 'bg-gray-100 text-gray-700 hover:bg-gray-200' }}">
                    Reserved
                </a>
                <a href="{{ route('rentals.index', ['status' => 'rented_out']) }}" class="px-3 py-1.5 rounded-lg text-xs font-bold {{ $statusFilter === 'rented_out' ? 'bg-[#161E54] text-white' : 'bg-gray-100 text-gray-700 hover:bg-gray-200' }}">
                    Rented Out
                </a>
                <a href="{{ route('rentals.index', ['status' => 'overdue']) }}" class="px-3 py-1.5 rounded-lg text-xs font-bold {{ $statusFilter === 'overdue' ? 'bg-rose-600 text-white' : 'bg-rose-50 text-rose-700 hover:bg-rose-100' }}">
                    Overdue
                </a>
                <a href="{{ route('rentals.index', ['status' => 'returned']) }}" class="px-3 py-1.5 rounded-lg text-xs font-bold {{ $statusFilter === 'returned' ? 'bg-[#161E54] text-white' : 'bg-gray-100 text-gray-700 hover:bg-gray-200' }}">
                    Returned
                </a>
            </div>
        </x-slot>
    </x-page-header>

    <!-- Rental Items Table -->
    <div class="salon-card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-xs text-left">
                <thead class="bg-gray-50 text-gray-600 font-bold uppercase tracking-wider text-[10px] border-b border-gray-200">
                    <tr>
                        <th class="p-3.5">Rental #</th>
                        <th class="p-3.5">Customer & ID</th>
                        <th class="p-3.5">Product Item</th>
                        <th class="p-3.5">Rental Dates</th>
                        <th class="p-3.5">Daily Rate & Deposit</th>
                        <th class="p-3.5">Condition</th>
                        <th class="p-3.5">Status</th>
                        <th class="p-3.5 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse($rentals as $rental)
                        <tr class="hover:bg-gray-50 transition-colors">
                            <td class="p-3.5 font-mono font-bold text-gray-900">
                                {{ $rental['rental_number'] }}
                                @if($rental['session_number'])
                                    <span class="block text-[10px] text-gray-400 font-normal">Session: {{ $rental['session_number'] }}</span>
                                @endif
                            </td>
                            <td class="p-3.5">
                                <div class="font-bold text-gray-900">{{ $rental['customer_name'] }}</div>
                                <div class="font-mono text-gray-500 text-[11px]">{{ $rental['customer_phone'] }}</div>
                                <div class="mt-1">
                                    @if($rental['has_verification'])
                                        <span class="inline-flex items-center gap-1 text-[10px] font-bold text-emerald-700 bg-emerald-50 px-1.5 py-0.2 rounded border border-emerald-200">
                                            ✓ ID Verified (NIC/Passport)
                                        </span>
                                    @else
                                        <span class="inline-flex items-center gap-1 text-[10px] font-bold text-rose-700 bg-rose-50 px-1.5 py-0.2 rounded border border-rose-200">
                                            ⚠ ID Not Verified
                                        </span>
                                    @endif
                                </div>
                            </td>
                            <td class="p-3.5">
                                <div class="font-bold text-gray-800">{{ $rental['item_name'] }}</div>
                                <div class="font-mono text-gray-400 text-[10px]">{{ $rental['sku'] }}</div>
                            </td>
                            <td class="p-3.5 font-mono text-gray-600">
                                <div>Start: {{ $rental['start_date'] }}</div>
                                <div class="text-rose-700 font-semibold">Due: {{ $rental['due_date'] }}</div>
                                @if($rental['actual_return_date'])
                                    <div class="text-emerald-700 font-semibold">Ret: {{ $rental['actual_return_date'] }}</div>
                                @endif
                            </td>
                            <td class="p-3.5 font-mono">
                                <div class="font-bold text-gray-900">{{ format_currency($rental['daily_rate']) }}/day ({{ $rental['total_days'] }}d)</div>
                                <div class="text-gray-500 text-[11px]">Deposit: {{ format_currency($rental['deposit_amount']) }}</div>
                                @if($rental['late_fee'] > 0 || $rental['damage_fee'] > 0)
                                    <div class="text-rose-600 font-bold text-[10px] mt-0.5">
                                        Fees: +{{ format_currency($rental['late_fee'] + $rental['damage_fee']) }}
                                    </div>
                                @endif
                            </td>
                            <td class="p-3.5">
                                <div class="text-gray-700">Out: <strong class="text-gray-900">{{ $rental['condition_out'] }}</strong></div>
                                @if($rental['condition_in'])
                                    <div class="text-gray-700">In: <strong class="text-indigo-900">{{ $rental['condition_in'] }}</strong></div>
                                @endif
                            </td>
                            <td class="p-3.5">
                                @if($rental['status'] === 'reserved')
                                    <span class="px-2 py-0.5 rounded text-[11px] font-bold bg-blue-100 text-blue-800 uppercase">
                                        Reserved
                                    </span>
                                @elseif($rental['status'] === 'rented_out')
                                    <span class="px-2 py-0.5 rounded text-[11px] font-bold bg-amber-100 text-amber-800 uppercase">
                                        Rented Out
                                    </span>
                                @elseif($rental['status'] === 'overdue')
                                    <span class="px-2 py-0.5 rounded text-[11px] font-bold bg-rose-600 text-white uppercase animate-pulse">
                                        Overdue
                                    </span>
                                @elseif($rental['status'] === 'returned')
                                    <span class="px-2 py-0.5 rounded text-[11px] font-bold bg-emerald-100 text-emerald-800 uppercase">
                                        Returned
                                    </span>
                                @else
                                    <span class="px-2 py-0.5 rounded text-[11px] font-bold bg-gray-100 text-gray-700 uppercase">
                                        {{ $rental['status'] }}
                                    </span>
                                @endif
                            </td>
                            <td class="p-3.5 text-right space-x-1">
                                @if($rental['status'] === 'reserved')
                                    @if(!$rental['has_verification'])
                                        <button type="button" onclick="openIdVerificationModal({{ $rental['customer_id'] }}, {{ $rental['id'] }}, '{{ addslashes($rental['customer_name']) }}')"
                                                class="px-2.5 py-1 bg-amber-500 hover:bg-amber-600 text-white rounded font-bold text-xs">
                                            Verify ID →
                                        </button>
                                    @else
                                        <button type="button" onclick="handoverRental({{ $rental['id'] }})"
                                                class="px-2.5 py-1 bg-[#161E54] hover:opacity-90 text-white rounded font-bold text-xs">
                                            Handover Item →
                                        </button>
                                    @endif
                                @elseif(in_array($rental['status'], ['rented_out', 'overdue']))
                                    <button type="button" onclick="openReturnModal({{ $rental['id'] }}, '{{ addslashes($rental['item_name']) }}', '{{ addslashes($rental['customer_name']) }}', {{ $rental['daily_rate'] }})"
                                            class="px-2.5 py-1 bg-emerald-600 hover:bg-emerald-700 text-white rounded font-bold text-xs">
                                        Process Return →
                                    </button>
                                @else
                                    <span class="text-gray-400 text-[11px]">Completed</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="p-8 text-center text-gray-400 text-xs">
                                No rental items found matching the selected status.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- Modal 1: Identity Verification Modal -->
    <x-modal id="modal-verify-id" title="Customer Identity Verification" maxWidth="max-w-md" subtitle="Secure government ID upload for rental compliance (private encrypted storage)">
        <form id="form-verify-id" onsubmit="submitIdVerification(event)" enctype="multipart/form-data" class="space-y-4">
            @csrf
            <input type="hidden" id="ver-customer-id" name="customer_id">
            <input type="hidden" id="ver-rental-id" name="rental_transaction_id">

            <div>
                <label class="block text-xs font-semibold text-gray-700 mb-1">Customer</label>
                <input type="text" id="ver-customer-name" readonly class="w-full text-xs border border-gray-200 rounded-lg p-2 bg-gray-50 font-bold text-gray-900">
            </div>

            <div>
                <label class="block text-xs font-semibold text-gray-700 mb-1">Document Type <span class="text-rose-500">*</span></label>
                <select name="id_type" class="w-full text-xs border border-gray-300 rounded-lg p-2 bg-white font-medium" required>
                    <option value="nic">National Identity Card (NIC)</option>
                    <option value="passport">Passport</option>
                    <option value="driving_license">Driving License</option>
                </select>
            </div>

            <div>
                <label class="block text-xs font-semibold text-gray-700 mb-1">ID Number <span class="text-rose-500">*</span></label>
                <input type="text" name="id_number" placeholder="e.g. 199012345678 or N1234567" required
                       class="w-full text-xs border border-gray-300 rounded-lg p-2 font-mono uppercase focus:ring-1 focus:ring-[#161E54]">
            </div>

            <div>
                <label class="block text-xs font-semibold text-gray-700 mb-1">Upload ID Photo (Private Storage)</label>
                <input type="file" name="id_photo" accept="image/*" class="w-full text-xs border border-gray-300 rounded-lg p-2 bg-gray-50">
                <p class="text-[10px] text-gray-500 mt-1">Encrypted on server. Never exposed on public URLs or receipts.</p>
            </div>

            <div class="p-3 bg-amber-50 rounded-lg border border-amber-200 text-[11px] text-amber-900">
                <strong>Customer Privacy Notice:</strong> Identity documents are strictly gathered for physical equipment protection and rental liability verification.
            </div>

            <div class="flex items-center justify-end gap-2 pt-2 border-t border-gray-100">
                <button type="button" onclick="window.closeModal('modal-verify-id')" class="btn-secondary text-xs">Cancel</button>
                <button type="submit" class="btn-primary text-xs font-bold">Save & Verify Identity</button>
            </div>
        </form>
    </x-modal>

    <!-- Modal 2: Return Process Modal -->
    <x-modal id="modal-process-return" title="Process Rental Item Return" maxWidth="max-w-md" subtitle="Inspect physical condition, apply late/damage charges and restore item availability">
        <form id="form-process-return" onsubmit="submitRentalReturn(event)" class="space-y-4">
            @csrf
            <input type="hidden" id="ret-rental-id" name="rental_id">

            <div class="p-3 bg-gray-50 rounded-lg border border-gray-200 text-xs">
                <div>Item: <strong id="ret-item-name" class="text-gray-900"></strong></div>
                <div>Customer: <strong id="ret-cust-name" class="text-gray-900"></strong></div>
            </div>

            <div>
                <label class="block text-xs font-semibold text-gray-700 mb-1">Return Condition <span class="text-rose-500">*</span></label>
                <select name="condition_in" class="w-full text-xs border border-gray-300 rounded-lg p-2 bg-white font-medium" required>
                    <option value="Good">Good / Like New</option>
                    <option value="Minor Wear">Minor Wear (Acceptable)</option>
                    <option value="Requires Cleaning">Requires Professional Cleaning</option>
                    <option value="Damaged">Damaged (Assessment Required)</option>
                </select>
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-semibold text-gray-700 mb-1">Late Fee (Rs.)</label>
                    <input type="number" step="0.01" name="late_fee" value="0.00" class="w-full text-xs border border-gray-300 rounded-lg p-2 font-mono">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-700 mb-1">Damage Fee (Rs.)</label>
                    <input type="number" step="0.01" name="damage_fee" value="0.00" class="w-full text-xs border border-gray-300 rounded-lg p-2 font-mono">
                </div>
            </div>

            <div>
                <label class="block text-xs font-semibold text-gray-700 mb-1">Inspection Notes</label>
                <textarea name="notes" rows="2" placeholder="Describe any scratches, missing parts or clean return..." class="w-full text-xs border border-gray-300 rounded-lg p-2"></textarea>
            </div>

            <div class="flex items-center justify-end gap-2 pt-2 border-t border-gray-100">
                <button type="button" onclick="window.closeModal('modal-process-return')" class="btn-secondary text-xs">Cancel</button>
                <button type="submit" class="btn-primary text-xs font-bold bg-emerald-600 hover:bg-emerald-700 text-white">Confirm Return & Restore Stock</button>
            </div>
        </form>
    </x-modal>

    <script>
        function openIdVerificationModal(customerId, rentalId, customerName) {
            document.getElementById('ver-customer-id').value = customerId;
            document.getElementById('ver-rental-id').value = rentalId;
            document.getElementById('ver-customer-name').value = customerName;
            window.openModal('modal-verify-id');
        }

        function submitIdVerification(e) {
            e.preventDefault();
            const form = document.getElementById('form-verify-id');
            const formData = new FormData(form);

            fetch('{{ route("rentals.verify-identity") }}', {
                method: 'POST',
                body: formData,
                headers: {
                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                }
            })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    alert(data.message);
                    window.location.reload();
                } else {
                    alert(data.message || 'Error verifying customer identity');
                }
            })
            .catch(err => {
                console.error(err);
                alert('Network error.');
            });
        }

        function handoverRental(rentalId) {
            if (!confirm('Confirm handover of physical rental item to customer?')) return;

            fetch(`/rentals/${rentalId}/handover`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                }
            })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    alert(data.message);
                    window.location.reload();
                } else {
                    alert(data.message || 'Handover blocked.');
                }
            })
            .catch(err => {
                console.error(err);
                alert('Network error.');
            });
        }

        function openReturnModal(rentalId, itemName, customerName, dailyRate) {
            document.getElementById('ret-rental-id').value = rentalId;
            document.getElementById('ret-item-name').textContent = itemName;
            document.getElementById('ret-cust-name').textContent = customerName;
            window.openModal('modal-process-return');
        }

        function submitRentalReturn(e) {
            e.preventDefault();
            const form = document.getElementById('form-process-return');
            const rentalId = document.getElementById('ret-rental-id').value;
            const formData = new FormData(form);

            fetch(`/rentals/${rentalId}/return`, {
                method: 'POST',
                body: JSON.stringify({
                    condition_in: formData.get('condition_in'),
                    late_fee: formData.get('late_fee'),
                    damage_fee: formData.get('damage_fee'),
                    notes: formData.get('notes'),
                }),
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                }
            })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    alert(data.message);
                    window.location.reload();
                } else {
                    alert(data.message || 'Error processing return');
                }
            })
            .catch(err => {
                console.error(err);
                alert('Network error.');
            });
        }
    </script>
</x-layouts.app>
