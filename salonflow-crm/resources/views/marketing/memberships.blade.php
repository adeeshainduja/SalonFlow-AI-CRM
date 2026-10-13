<x-layouts.app :currentTenant="$currentTenant" :currentBranch="$currentBranch">
    <x-slot name="title">Treatment Packages & Client Memberships</x-slot>

    <x-page-header title="Treatment Packages & Series" subtitle="Bundled salon service packages, prepaid blowout series, and annual glow subscriptions">
        <x-slot name="actions">
            <button type="button" onclick="window.openModal('create-package-modal')" class="btn-primary text-xs">
                <x-icon name="plus" class="w-3.5 h-3.5" /> New Treatment Bundle
            </button>
        </x-slot>
    </x-page-header>

    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-5">
        @forelse($packages as $pkg)
            <div class="salon-card p-5 flex flex-col justify-between">
                <div>
                    <div class="flex items-start justify-between gap-2 mb-2">
                        <span class="text-[10px] uppercase font-bold text-indigo-700 bg-indigo-50 border border-indigo-200 px-2 py-0.5 rounded">
                            {{ $pkg['validity'] }}
                        </span>
                        <x-status-badge :status="$pkg['status']" />
                    </div>

                    <h3 class="text-sm font-bold text-gray-900 mt-2">{{ $pkg['name'] }}</h3>
                    <div class="text-2xl font-extrabold text-navy font-mono my-2">${{ number_format($pkg['price'], 2) }}</div>
                    <p class="text-xs text-gray-500">Standard Tier • {{ $pkg['savings'] }}</p>

                    <div class="my-3 p-2.5 bg-gray-50 rounded-lg border border-gray-100 text-xs space-y-1">
                        <span class="text-gray-400 text-[10px] uppercase font-semibold">Included Sessions:</span>
                        <p class="text-gray-800 font-medium">{{ $pkg['sessions'] }}</p>
                    </div>
                </div>

                <div class="pt-3 border-t border-gray-100 flex items-center justify-between text-xs">
                    <span class="font-bold text-gray-700 font-mono">{{ $pkg['subscribers_count'] }} Active Clients</span>
                    <a href="{{ route('pos.index') }}" class="btn-secondary text-[11px] px-2 py-1">
                        Sell at POS
                    </a>
                </div>
            </div>
        @empty
            <div class="col-span-full py-16 text-center salon-card">
                <div class="w-16 h-16 mx-auto mb-4 rounded-2xl bg-indigo-50 border border-indigo-100 flex items-center justify-center text-navy">
                    <x-icon name="gift" class="w-8 h-8" />
                </div>
                <h3 class="text-base font-bold text-gray-900 mb-1">No membership plans created</h3>
                <p class="text-xs text-gray-500 max-w-sm mx-auto mb-5">
                    Bundle services into monthly memberships or prepaid passes to build recurring client loyalty.
                </p>
                <button type="button" onclick="window.openModal('create-package-modal')" class="btn-primary text-xs inline-flex items-center gap-1.5">
                    <x-icon name="plus" class="w-3.5 h-3.5" /> Create First Membership Plan
                </button>
            </div>
        @endforelse
    </div>

    <!-- Create Package Modal -->
    <x-modal id="create-package-modal" title="Create Treatment Bundle Series" maxWidth="max-w-md" subtitle="Offer prepaid multi-session treatment packages to clients">
        <form action="{{ route('marketing.memberships.store') }}" method="POST" class="space-y-3">
            @csrf
            <div>
                <label class="block text-xs font-semibold text-gray-700 mb-1">Plan Title <span class="text-red-500">*</span></label>
                <input type="text" name="name" placeholder="e.g. Monthly Blowout & Treatment Club" class="w-full text-xs border border-gray-300 rounded-lg p-2 focus:ring-1 focus:ring-navy" required>
            </div>
            <div class="grid grid-cols-2 gap-2">
                <div>
                    <label class="block text-xs font-semibold text-gray-700 mb-1">Plan Price ($) <span class="text-red-500">*</span></label>
                    <input type="number" step="0.01" min="0" name="price" placeholder="150.00" class="w-full text-xs border border-gray-300 rounded-lg p-2 focus:ring-1 focus:ring-navy" required>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-700 mb-1">Duration (Days) <span class="text-red-500">*</span></label>
                    <input type="number" name="duration_days" placeholder="30" value="30" class="w-full text-xs border border-gray-300 rounded-lg p-2 focus:ring-1 focus:ring-navy" required>
                </div>
            </div>
            <div>
                <label class="block text-xs font-semibold text-gray-700 mb-1">Description / Perks</label>
                <textarea name="description" rows="2" placeholder="e.g. Includes 2 blowouts per month, 10% off retail products" class="w-full text-xs border border-gray-300 rounded-lg p-2 focus:ring-1 focus:ring-navy"></textarea>
            </div>
            <div class="pt-2 flex justify-end gap-2">
                <button type="button" onclick="window.closeModal('create-package-modal')" class="btn-secondary text-xs">Cancel</button>
                <button type="submit" class="btn-primary text-xs">Publish Package</button>
            </div>
        </form>
    </x-modal>
</x-layouts.app>
