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
        @forelse($offers as $off)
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
                    <span class="text-[11px] text-gray-400 font-medium">Active Promotion</span>
                </div>
            </div>
        @empty
            <div class="col-span-full py-16 text-center salon-card">
                <div class="w-16 h-16 mx-auto mb-4 rounded-2xl bg-indigo-50 border border-indigo-100 flex items-center justify-center text-navy">
                    <x-icon name="tag" class="w-8 h-8" />
                </div>
                <h3 class="text-base font-bold text-gray-900 mb-1">No promotional offers yet</h3>
                <p class="text-xs text-gray-500 max-w-sm mx-auto mb-5">
                    Launch seasonal coupons, client referral codes, or service vouchers to drive repeat visits.
                </p>
                <button type="button" onclick="window.openModal('create-offer-modal')" class="btn-primary text-xs inline-flex items-center gap-1.5">
                    <x-icon name="plus" class="w-3.5 h-3.5" /> Create First Offer
                </button>
            </div>
        @endforelse
    </div>

    <!-- Create Offer Modal -->
    <x-modal id="create-offer-modal" title="Create Promotional Coupon" maxWidth="max-w-md" subtitle="Generate discount voucher for clients">
        <form action="{{ route('marketing.offers.store') }}" method="POST" class="space-y-3">
            @csrf
            <div>
                <label class="block text-xs font-semibold text-gray-700 mb-1">Promo Code (Uppercase) <span class="text-red-500">*</span></label>
                <input type="text" name="code" placeholder="e.g. WINTERGLOW25" class="w-full text-xs border border-gray-300 rounded-lg p-2 font-mono uppercase focus:ring-1 focus:ring-navy" required>
            </div>
            <div>
                <label class="block text-xs font-semibold text-gray-700 mb-1">Campaign Title <span class="text-red-500">*</span></label>
                <input type="text" name="name" placeholder="e.g. Winter Holiday Glamour Special" class="w-full text-xs border border-gray-300 rounded-lg p-2 focus:ring-1 focus:ring-navy" required>
            </div>
            <div class="grid grid-cols-2 gap-2">
                <div>
                    <label class="block text-xs font-semibold text-gray-700 mb-1">Discount Type</label>
                    <select name="discount_type" class="w-full text-xs border border-gray-300 rounded-lg p-2 focus:ring-1 focus:ring-navy">
                        <option value="percentage">Percentage Off (%)</option>
                        <option value="fixed_amount">Fixed Amount Off (Rs.)</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-700 mb-1">Value <span class="text-red-500">*</span></label>
                    <input type="number" step="0.01" min="0" name="discount_value" placeholder="20 or 25.00" class="w-full text-xs border border-gray-300 rounded-lg p-2 focus:ring-1 focus:ring-navy" required>
                </div>
            </div>
            <div>
                <label class="block text-xs font-semibold text-gray-700 mb-1">Valid Until Date</label>
                <input type="date" name="valid_until" value="{{ date('Y-m-d', strtotime('+30 days')) }}" class="w-full text-xs border border-gray-300 rounded-lg p-2 focus:ring-1 focus:ring-navy">
            </div>
            <div class="pt-2 flex justify-end gap-2">
                <button type="button" onclick="window.closeModal('create-offer-modal')" class="btn-secondary text-xs">Cancel</button>
                <button type="submit" class="btn-primary text-xs">Publish Offer</button>
            </div>
        </form>
    </x-modal>
</x-layouts.app>
