<x-layouts.app :currentTenant="$currentTenant" :currentBranch="$currentBranch">
    <x-slot name="title">Vendors & Suppliers</x-slot>

    <x-page-header title="Supplier Directory" subtitle="Vendor contact info, lead times, order agreements, and catalog affiliations">
        <x-slot name="actions">
            <button type="button" onclick="window.openModal('add-supplier-modal')" class="btn-primary text-xs">
                <x-icon name="plus" class="w-3.5 h-3.5" /> Add Supplier
            </button>
        </x-slot>
    </x-page-header>

    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
        @foreach($suppliers as $sup)
            <div class="salon-card p-5 flex flex-col justify-between">
                <div>
                    <div class="flex items-start justify-between gap-2 mb-2">
                        <div>
                            <h3 class="text-sm font-bold text-gray-900">{{ $sup['name'] }}</h3>
                            <span class="text-[11px] text-gray-500">{{ $sup['category'] }}</span>
                        </div>
                        <span class="text-xs font-bold text-amber-700 bg-amber-50 px-2 py-0.5 rounded border border-amber-200">
                            ★ {{ $sup['rating'] }}
                        </span>
                    </div>

                    <div class="my-3 space-y-1.5 text-xs text-gray-600 py-3 border-t border-b border-gray-100">
                        <div class="flex justify-between">
                            <span class="text-gray-400">Representative:</span>
                            <span class="font-medium text-gray-800">{{ $sup['contact_person'] }}</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-gray-400">Email:</span>
                            <span class="text-gray-700">{{ $sup['email'] }}</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-gray-400">Phone:</span>
                            <span class="font-mono text-gray-700">{{ $sup['phone'] }}</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-gray-400">Lead Time:</span>
                            <span class="font-bold text-gray-900">{{ $sup['lead_time'] }}</span>
                        </div>
                    </div>
                </div>

                <div class="pt-2 flex items-center justify-between text-xs">
                    <span class="text-gray-400">{{ $sup['active_orders'] }} active orders</span>
                    <a href="{{ route('inventory.purchase-orders') }}" class="btn-secondary text-[11px] px-2.5 py-1">
                        Create PO →
                    </a>
                </div>
            </div>
        @endforeach
    </div>

    <!-- Add Supplier Modal -->
    <x-modal id="add-supplier-modal" title="Add Vendor / Supplier" maxWidth="max-w-md" subtitle="Onboard manufacturing or wholesale partner">
        <form method="POST" action="{{ route('inventory.suppliers.store') }}" class="space-y-3">
            @csrf
            <div>
                <label class="block text-xs font-semibold text-gray-700 mb-1">Company / Brand Name</label>
                <input type="text" name="name" placeholder="e.g. Pure Botanical Laboratories" class="w-full text-xs border border-gray-300 rounded-lg p-2" required>
            </div>
            <div>
                <label class="block text-xs font-semibold text-gray-700 mb-1">Contact Representative</label>
                <input type="text" name="contact_name" placeholder="Representative name" class="w-full text-xs border border-gray-300 rounded-lg p-2" required>
            </div>
            <div class="grid grid-cols-2 gap-2">
                <div>
                    <label class="block text-xs font-semibold text-gray-700 mb-1">Email</label>
                    <input type="email" name="email" placeholder="orders@vendor.lk" class="w-full text-xs border border-gray-300 rounded-lg p-2" required>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-700 mb-1">Phone (+94)</label>
                    <input type="tel" name="phone" placeholder="011 234 5678 / 077 123 4567" class="w-full text-xs border border-gray-300 rounded-lg p-2 font-mono" required>
                </div>
            </div>
            <div>
                <label class="block text-xs font-semibold text-gray-700 mb-1">Business Address</label>
                <input type="text" name="address" placeholder="Street / Industrial Zone / Premises" class="w-full text-xs border border-gray-300 rounded-lg p-2">
            </div>
            <div class="grid grid-cols-2 gap-2">
                <div>
                    <label class="block text-xs font-semibold text-gray-700 mb-1">City / Town</label>
                    <input type="text" name="city" placeholder="e.g. Colombo 10" class="w-full text-xs border border-gray-300 rounded-lg p-2">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-700 mb-1">District</label>
                    <input type="text" name="district" placeholder="e.g. Colombo" class="w-full text-xs border border-gray-300 rounded-lg p-2">
                </div>
            </div>
            <div class="grid grid-cols-2 gap-2">
                <div>
                    <label class="block text-xs font-semibold text-gray-700 mb-1">Province</label>
                    <input type="text" name="province" placeholder="e.g. Western" class="w-full text-xs border border-gray-300 rounded-lg p-2">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-700 mb-1">Postal Code</label>
                    <input type="text" name="postal_code" placeholder="e.g. 01000" class="w-full text-xs border border-gray-300 rounded-lg p-2 font-mono">
                </div>
            </div>
            <div class="pt-2 flex justify-end gap-2">
                <button type="button" onclick="window.closeModal('add-supplier-modal')" class="btn-secondary text-xs">Cancel</button>
                <button type="submit" class="btn-primary text-xs">Save Supplier</button>
            </div>
        </form>
    </x-modal>
</x-layouts.app>
