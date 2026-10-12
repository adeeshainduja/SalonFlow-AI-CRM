<x-layouts.app :currentTenant="$currentTenant" :currentBranch="$currentBranch">
    <x-slot name="title">Offers & Promotional Discounts</x-slot>

    <x-page-header title="Offers & Promotions" subtitle="Manage seasonal coupons, percentage discounts, VIP vouchers, and promo redemptions">
        <x-slot name="actions">
            <button type="button" onclick="window.openModal('create-offer-modal')" class="btn-primary text-xs">
                <x-icon name="plus" class="w-3.5 h-3.5" /> Create Promo Code
            </button>
        </x-slot>
    </x-page-header>

    <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
        @foreach($offers as $off)
            <div class="salon-card p-5 flex flex-col justify-between">
                <div>
                    <div class="flex items-start justify-between gap-2 mb-2">
                        <span class="font-mono font-bold text-xs bg-indigo-50 text-indigo-700 border border-indigo-200 px-2 py-0.5 rounded">
                            {{ $off['code'] }}
                        </span>
                        <x-status-badge :status="$off['status']" />
                    </div>

                    <h3 class="text-sm font-bold text-gray-900 mt-2">{{ $off['title'] }}</h3>
                    <div class="text-2xl font-extrabold text-navy font-mono my-2">{{ $off['discount'] }}</div>
                    <p class="text-xs text-gray-500">{{ $off['applicable'] }}</p>

                    <div class="mt-4 pt-3 border-t border-gray-100 flex justify-between text-xs text-gray-400">
                        <span>Valid until: <strong class="text-gray-700 font-mono">{{ $off['valid_until'] }}</strong></span>
                        <span><strong class="text-navy font-mono">{{ $off['redemptions'] }}</strong> claimed</span>
                    </div>
                </div>

                <div class="pt-3 border-t border-gray-100 flex items-center justify-between text-xs">
                    <button type="button" onclick="navigator.clipboard.writeText('{{ $off['code'] }}'); window.showToast('Copied code to clipboard!', 'success');" class="text-navy font-semibold hover:underline">
                        Copy Code
                    </button>
                    <button type="button" onclick="window.showToast('Offer settings demo', 'info')" class="btn-secondary text-[11px] px-2 py-1">
                        Edit Offer
                    </button>
                </div>
            </div>
        @endforeach
    </div>

    <!-- Create Offer Modal -->
    <x-modal id="create-offer-modal" title="Create Promotional Coupon" maxWidth="max-w-md" subtitle="Generate discount voucher for clients">
        <form onsubmit="event.preventDefault(); window.closeModal('create-offer-modal'); window.showToast('Promotional voucher activated!', 'success');" class="space-y-3">
            <div>
                <label class="block text-xs font-semibold text-gray-700 mb-1">Promo Code (Uppercase)</label>
                <input type="text" placeholder="e.g. WINTERGLOW25" class="w-full text-xs border border-gray-300 rounded-lg p-2 font-mono" required>
            </div>
            <div>
                <label class="block text-xs font-semibold text-gray-700 mb-1">Campaign Title</label>
                <input type="text" placeholder="e.g. Winter Holiday Glamour Special" class="w-full text-xs border border-gray-300 rounded-lg p-2" required>
            </div>
            <div class="grid grid-cols-2 gap-2">
                <div>
                    <label class="block text-xs font-semibold text-gray-700 mb-1">Discount Type</label>
                    <select class="w-full text-xs border border-gray-300 rounded-lg p-2">
                        <option>Percentage Off (%)</option>
                        <option>Fixed Amount Off ($)</option>
                        <option>Complimentary Service Add-on</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-700 mb-1">Value</label>
                    <input type="text" placeholder="20% or $25" class="w-full text-xs border border-gray-300 rounded-lg p-2" required>
                </div>
            </div>
            <div>
                <label class="block text-xs font-semibold text-gray-700 mb-1">Valid Until Date</label>
                <input type="date" value="{{ date('Y-m-d', strtotime('+30 days')) }}" class="w-full text-xs border border-gray-300 rounded-lg p-2">
            </div>
            <div class="pt-2 flex justify-end gap-2">
                <button type="button" onclick="window.closeModal('create-offer-modal')" class="btn-secondary text-xs">Cancel</button>
                <button type="submit" class="btn-primary text-xs">Publish Offer</button>
            </div>
        </form>
    </x-modal>
</x-layouts.app>
