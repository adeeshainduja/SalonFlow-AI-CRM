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
        @foreach($packages as $pkg)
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
                    <p class="text-xs text-gray-500">Retail Value: <strike class="text-gray-400 font-mono">${{ number_format($pkg['value'], 2) }}</strike> • Save {{ $pkg['savings'] }}</p>

                    <div class="my-3 p-2.5 bg-gray-50 rounded-lg border border-gray-100 text-xs space-y-1">
                        <span class="text-gray-400 text-[10px] uppercase font-semibold">Included Sessions:</span>
                        <p class="text-gray-800 font-medium">{{ $pkg['sessions'] }}</p>
                    </div>
                </div>

                <div class="pt-3 border-t border-gray-100 flex items-center justify-between text-xs">
                    <span class="font-bold text-gray-700 font-mono">{{ $pkg['subscribers_count'] }} Active Clients</span>
                    <button type="button" onclick="window.showToast('Selling package to client demo', 'info')" class="btn-secondary text-[11px] px-2 py-1">
                        Sell Package
                    </button>
                </div>
            </div>
        @endforeach
    </div>

    <!-- Create Package Modal -->
    <x-modal id="create-package-modal" title="Create Treatment Bundle Series" maxWidth="max-w-md" subtitle="Offer prepaid multi-session treatment packages to clients">
        <form onsubmit="event.preventDefault(); window.closeModal('create-package-modal'); window.showToast('Treatment bundle created!', 'success');" class="space-y-3">
            <div>
                <label class="block text-xs font-semibold text-gray-700 mb-1">Bundle Title</label>
                <input type="text" placeholder="e.g. 6x Hydra-Radiance Oxygen Facial Pass" class="w-full text-xs border border-gray-300 rounded-lg p-2" required>
            </div>
            <div class="grid grid-cols-2 gap-2">
                <div>
                    <label class="block text-xs font-semibold text-gray-700 mb-1">Package Price ($)</label>
                    <input type="number" step="0.01" placeholder="450.00" class="w-full text-xs border border-gray-300 rounded-lg p-2" required>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-700 mb-1">Session Count</label>
                    <input type="number" placeholder="6" value="6" class="w-full text-xs border border-gray-300 rounded-lg p-2" required>
                </div>
            </div>
            <div>
                <label class="block text-xs font-semibold text-gray-700 mb-1">Validity Period</label>
                <select class="w-full text-xs border border-gray-300 rounded-lg p-2">
                    <option>6 Months from Purchase</option>
                    <option>12 Months from Purchase</option>
                    <option>Monthly Auto-Renewing</option>
                </select>
            </div>
            <div class="pt-2 flex justify-end gap-2">
                <button type="button" onclick="window.closeModal('create-package-modal')" class="btn-secondary text-xs">Cancel</button>
                <button type="submit" class="btn-primary text-xs">Publish Package</button>
            </div>
        </form>
    </x-modal>
</x-layouts.app>
