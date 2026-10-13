<x-layouts.app :currentTenant="$currentTenant" :currentBranch="$currentBranch">
    <x-slot name="title">Branch Stock Transfers</x-slot>

    <x-page-header title="Inter-Branch Stock Transfers" subtitle="Rebalance inventory and dispatch supplies between locations">
        <x-slot name="actions">
            <button type="button" onclick="window.openModal('create-transfer-modal')" class="btn-primary text-xs">
                <x-icon name="plus" class="w-3.5 h-3.5" /> Request Stock Transfer
            </button>
        </x-slot>
    </x-page-header>

    <div class="salon-card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-gray-50/75 border-b border-gray-200 text-gray-500 uppercase tracking-wider font-semibold text-[11px]">
                    <tr>
                        <th class="px-5 py-3.5">Transfer Ref #</th>
                        <th class="px-5 py-3.5">Origin Location</th>
                        <th class="px-5 py-3.5">Destination Location</th>
                        <th class="px-5 py-3.5">Items Dispatched</th>
                        <th class="px-5 py-3.5">Requested By</th>
                        <th class="px-5 py-3.5">Date</th>
                        <th class="px-5 py-3.5">Status</th>
                        <th class="px-5 py-3.5 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 text-gray-700">
                    @forelse($transfers as $t)
                        <tr class="hover:bg-gray-50/75 transition-colors">
                            <td class="px-5 py-3.5 whitespace-nowrap font-mono font-bold text-navy">
                                {{ $t['transfer_no'] }}
                            </td>
                            <td class="px-5 py-3.5 font-medium text-gray-900">
                                {{ $t['from_branch'] }}
                            </td>
                            <td class="px-5 py-3.5 font-medium text-gray-900">
                                {{ $t['to_branch'] }}
                            </td>
                            <td class="px-5 py-3.5 text-gray-700 font-mono text-[11px]">
                                {{ $t['items_summary'] }}
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap text-gray-500">
                                {{ $t['requested_by'] }}
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap font-mono text-gray-500 text-[11px]">
                                {{ $t['date'] }}
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap">
                                <x-status-badge :status="$t['status']" />
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap text-right">
                                <button type="button" onclick="window.showToast('Transfer manifest printed.', 'info')" class="btn-secondary text-[11px] px-2 py-1">
                                    Manifest →
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="px-5 py-12 text-center text-gray-500">
                                <x-icon name="truck" class="w-8 h-8 text-gray-300 mx-auto mb-2" />
                                <p class="font-medium text-gray-700">No stock transfers found</p>
                                <p class="text-xs text-gray-400 mt-1">Inter-branch inventory movement orders will appear here.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- Create Transfer Modal -->
    <x-modal id="create-transfer-modal" title="Request Inter-Branch Transfer" maxWidth="max-w-md" subtitle="Move inventory items between branches">
        <form method="POST" action="{{ route('inventory.stock-transfers.store') }}" class="space-y-3">
            @csrf
            <div class="grid grid-cols-2 gap-2">
                <div>
                    <label class="block text-xs font-semibold text-gray-700 mb-1">Source Branch</label>
                    <select name="source_branch_id" class="w-full text-xs border border-gray-300 rounded-lg p-2" required>
                        @foreach($branches as $b)
                            <option value="{{ $b['id'] }}" {{ $loop->first ? 'selected' : '' }}>{{ $b['name'] }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-700 mb-1">Destination Branch</label>
                    <select name="destination_branch_id" class="w-full text-xs border border-gray-300 rounded-lg p-2" required>
                        @foreach($branches as $b)
                            <option value="{{ $b['id'] }}" {{ $loop->last ? 'selected' : '' }}>{{ $b['name'] }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            <div>
                <label class="block text-xs font-semibold text-gray-700 mb-1">Items to Transfer</label>
                <textarea name="notes" rows="3" placeholder="e.g. 6x Organic Cuticle Oil Pen, 4x Caviar Shampoo" class="w-full text-xs border border-gray-300 rounded-lg p-2" required></textarea>
            </div>
            <div class="pt-2 flex justify-end gap-2">
                <button type="button" onclick="window.closeModal('create-transfer-modal')" class="btn-secondary text-xs">Cancel</button>
                <button type="submit" class="btn-primary text-xs">Initiate Transfer</button>
            </div>
        </form>
    </x-modal>
</x-layouts.app>
