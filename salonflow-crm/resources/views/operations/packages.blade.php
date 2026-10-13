<x-layouts.app :currentTenant="$currentTenant" :currentBranch="$currentBranch">
    <x-slot name="title">Packages & Prepaid Treatment Management</x-slot>

    <x-page-header title="Packages & Prepaid Treatment Passports" subtitle="Create bundled multi-service packages and prepaid multi-session customer balances">
        <x-slot name="actions">
            <button type="button" onclick="window.openModal('create-package-modal')" class="btn-primary text-xs">
                <x-icon name="plus" class="w-3.5 h-3.5" /> Create New Package
            </button>
        </x-slot>
    </x-page-header>

    <!-- Packages Cards Grid -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5 mb-8">
        @forelse($packages as $pkg)
            <div class="salon-card p-5 bg-white border border-gray-200 shadow-2xs flex flex-col justify-between">
                <div>
                    <div class="flex items-center justify-between mb-2">
                        <span class="text-[10px] font-mono uppercase px-2 py-0.5 rounded font-bold border {{ $pkg->type === 'prepaid' ? 'bg-amber-50 text-amber-800 border-amber-200' : 'bg-indigo-50 text-indigo-700 border-indigo-200' }}">
                            {{ $pkg->type === 'prepaid' ? 'Prepaid Sessions Passport' : 'Service Bundle' }}
                        </span>
                        <span class="text-xs font-semibold text-emerald-700">Active</span>
                    </div>

                    <h3 class="text-base font-bold text-gray-900">{{ $pkg->name }}</h3>
                    <p class="text-xs text-gray-500 mt-1 line-clamp-2">{{ $pkg->description ?: 'Exclusive salon combination package.' }}</p>

                    <!-- Included Services List -->
                    <div class="mt-4 pt-3 border-t border-gray-100">
                        <span class="text-[10px] font-bold text-gray-400 uppercase tracking-wider block mb-1.5">Included Treatments:</span>
                        <div class="space-y-1">
                            @foreach($pkg->items as $it)
                                <div class="flex items-center justify-between text-xs text-gray-700 bg-gray-50 px-2 py-1 rounded">
                                    <span>{{ $it->service?->name ?? 'Service' }}</span>
                                    <span class="font-mono text-gray-500 font-bold">x{{ $it->quantity }}</span>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>

                <div class="mt-5 pt-3 border-t border-gray-100 flex items-center justify-between">
                    <div>
                        <span class="text-[10px] uppercase font-semibold text-gray-400 block">Package Price</span>
                        <span class="text-xl font-bold text-navy font-mono">
                            {{ $currentTenant['currency'] }}{{ number_format($pkg->price, 2) }}
                        </span>
                    </div>
                    <div class="text-right text-[11px] text-gray-500">
                        @if($pkg->type === 'prepaid')
                            <span class="block font-bold text-amber-800">🎟️ {{ $pkg->sessions_count }} Sessions</span>
                            <span class="text-gray-400">{{ $pkg->validity_days }} days validity</span>
                        @else
                            <span class="block font-bold text-indigo-900">📦 All-in-one bundle</span>
                        @endif
                    </div>
                </div>
            </div>
        @empty
            <div class="col-span-3 salon-card p-12 text-center text-gray-400 text-xs">
                <p class="text-sm font-semibold text-gray-600">No Packages Created Yet</p>
                <p class="mt-1">Click "+ Create New Package" to configure Service Bundles or Prepaid Treatment Passports.</p>
            </div>
        @endforelse
    </div>

    <!-- Customer Active Package Balances (Redemption History) -->
    <div class="salon-card overflow-hidden">
        <div class="p-4 border-b border-gray-100 flex items-center justify-between">
            <div>
                <h3 class="text-xs font-bold text-gray-800 uppercase tracking-wider">Active Customer Prepaid Balances</h3>
                <p class="text-[11px] text-gray-400 mt-0.5">Purchased treatment passports eligible for POS redemption</p>
            </div>
            <span class="text-xs text-gray-400">{{ $customerPackages->count() }} active client balances</span>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-gray-50 border-b border-gray-200 text-gray-500 uppercase tracking-wider font-semibold text-[11px]">
                    <tr>
                        <th class="px-5 py-3.5">Customer</th>
                        <th class="px-5 py-3.5">Package</th>
                        <th class="px-5 py-3.5">Total Sessions</th>
                        <th class="px-5 py-3.5">Used Sessions</th>
                        <th class="px-5 py-3.5">Remaining Sessions</th>
                        <th class="px-5 py-3.5">Expiration</th>
                        <th class="px-5 py-3.5">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 text-gray-700">
                    @forelse($customerPackages as $cp)
                        <tr class="hover:bg-gray-50/75 transition-colors">
                            <td class="px-5 py-3.5 font-bold text-gray-900">
                                {{ $cp->customer?->full_name ?? 'Client' }}
                                <span class="text-[11px] text-gray-400 block font-normal">{{ $cp->customer?->phone }}</span>
                            </td>
                            <td class="px-5 py-3.5 font-medium text-gray-800">
                                {{ $cp->package?->name ?? 'Prepaid Package' }}
                            </td>
                            <td class="px-5 py-3.5 font-mono text-gray-600">
                                {{ $cp->total_sessions }}
                            </td>
                            <td class="px-5 py-3.5 font-mono text-gray-500">
                                {{ $cp->used_sessions }}
                            </td>
                            <td class="px-5 py-3.5 font-mono font-bold text-emerald-700 text-sm">
                                {{ $cp->remaining_sessions }} left
                            </td>
                            <td class="px-5 py-3.5 font-mono text-gray-500">
                                {{ $cp->expires_at ? $cp->expires_at->format('M d, Y') : 'No Expiry' }}
                            </td>
                            <td class="px-5 py-3.5">
                                <span class="px-2 py-0.5 rounded text-[10px] font-bold uppercase font-mono {{ $cp->status === 'active' ? 'bg-emerald-100 text-emerald-800' : 'bg-gray-100 text-gray-600' }}">
                                    {{ $cp->status }}
                                </span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-5 py-6 text-center text-gray-400 text-xs">
                                No customer prepaid balances currently recorded.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- Create Package Modal -->
    <x-modal id="create-package-modal" title="Create Package" maxWidth="max-w-lg" subtitle="Configure bundled services or prepaid multi-session passport">
        <form action="{{ route('operations.packages.store') }}" method="POST" class="space-y-3 text-xs">
            @csrf
            <div>
                <label class="block font-semibold text-gray-700 mb-1">Package Name *</label>
                <input type="text" name="name" required placeholder="e.g. Bridal Glow Luxury Package, 5-Session Facial Passport" class="w-full p-2 border border-gray-300 rounded-lg text-xs">
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block font-semibold text-gray-700 mb-1">Package Type *</label>
                    <select name="type" required class="w-full p-2 border border-gray-300 rounded-lg text-xs" onchange="togglePrepaidFields(this.value)">
                        <option value="bundle">Service Bundle (All-in-one sale)</option>
                        <option value="prepaid">Prepaid Treatment Sessions</option>
                    </select>
                </div>
                <div>
                    <label class="block font-semibold text-gray-700 mb-1">Package Price ({{ $currentTenant['currency'] }}) *</label>
                    <input type="number" step="0.01" name="price" required placeholder="180.00" class="w-full p-2 border border-gray-300 rounded-lg text-xs font-mono">
                </div>
            </div>

            <div id="prepaid-options-row" class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block font-semibold text-gray-700 mb-1">Total Sessions Count *</label>
                    <input type="number" name="sessions_count" required value="1" min="1" class="w-full p-2 border border-gray-300 rounded-lg text-xs font-mono">
                </div>
                <div>
                    <label class="block font-semibold text-gray-700 mb-1">Validity (Days) *</label>
                    <input type="number" name="validity_days" required value="90" min="1" class="w-full p-2 border border-gray-300 rounded-lg text-xs font-mono">
                </div>
            </div>

            <div>
                <label class="block font-semibold text-gray-700 mb-1">Included Services * (Select at least one)</label>
                <div class="max-h-36 overflow-y-auto border border-gray-200 rounded-lg p-2 space-y-1 bg-gray-50">
                    @foreach($services as $svc)
                        <label class="flex items-center gap-2 p-1 hover:bg-white rounded cursor-pointer">
                            <input type="checkbox" name="service_ids[]" value="{{ $svc->id }}" class="rounded border-gray-300 text-navy focus:ring-navy">
                            <span class="text-gray-800">{{ $svc->name }} ({{ $currentTenant['currency'] }}{{ number_format($svc->price, 2) }})</span>
                        </label>
                    @endforeach
                </div>
            </div>

            <div>
                <label class="block font-semibold text-gray-700 mb-1">Description / Notes</label>
                <textarea name="description" rows="2" placeholder="Explain inclusions, savings, and terms..." class="w-full p-2 border border-gray-300 rounded-lg text-xs"></textarea>
            </div>

            <div class="pt-3 border-t border-gray-100 flex items-center justify-end gap-2">
                <button type="button" onclick="window.closeModal('create-package-modal')" class="btn-secondary text-xs">Cancel</button>
                <button type="submit" class="btn-primary text-xs">Save Package</button>
            </div>
        </form>
    </x-modal>

    @push('scripts')
    <script>
        function togglePrepaidFields(type) {
            const countInput = document.querySelector('input[name="sessions_count"]');
            if (type === 'bundle') {
                countInput.value = 1;
            } else {
                countInput.value = 5;
            }
        }
    </script>
    @endpush
</x-layouts.app>
