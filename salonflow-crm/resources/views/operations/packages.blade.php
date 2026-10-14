<x-layouts.app :currentTenant="$currentTenant" :currentBranch="$currentBranch">
    <x-slot name="title">Packages & Prepaid Treatment Management</x-slot>

    <x-page-header title="Packages & Prepaid Treatment Passports" subtitle="Create bundled multi-service packages and prepaid multi-session customer balances">
        <x-slot name="actions">
            <a href="{{ route('operations.services') }}" class="btn-secondary text-xs">
                ✂️ Services Menu
            </a>
            <button type="button" onclick="window.openModal('create-package-modal')" class="btn-primary text-xs">
                <x-icon name="plus" class="w-3.5 h-3.5" /> Create New Package
            </button>
        </x-slot>
    </x-page-header>

    @if($errors->any())
        <div class="mb-5 p-3.5 bg-rose-50 border border-rose-200 rounded-lg text-xs text-rose-800">
            <div class="font-bold mb-1 flex items-center gap-1.5">
                <span>⚠️</span> Please correct the following errors:
            </div>
            <ul class="list-disc list-inside space-y-0.5">
                @foreach($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <!-- Packages Cards Grid -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5 mb-8">
        @forelse($packages as $pkg)
            <div class="salon-card p-5 bg-white border border-gray-200 shadow-2xs flex flex-col justify-between hover:border-gray-300 transition-colors">
                <div>
                    <div class="flex items-center justify-between mb-2">
                        <span class="text-[10px] font-mono uppercase px-2 py-0.5 rounded font-bold border {{ $pkg->type === 'prepaid' ? 'bg-amber-50 text-amber-800 border-amber-200' : 'bg-indigo-50 text-indigo-700 border-indigo-200' }}">
                            {{ $pkg->type === 'prepaid' ? 'Prepaid Sessions Passport' : 'Service Bundle' }}
                        </span>
                        <span class="text-[10px] font-bold px-2 py-0.5 rounded border {{ $pkg->is_active ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : 'bg-gray-100 text-gray-500 border-gray-200' }}">
                            {{ $pkg->is_active ? 'Active' : 'Inactive' }}
                        </span>
                    </div>

                    <h3 class="text-base font-bold text-gray-900">{{ $pkg->name }}</h3>
                    <p class="text-xs text-gray-500 mt-1 line-clamp-2">{{ $pkg->description ?: 'Exclusive salon combination package.' }}</p>

                    <!-- Included Services List -->
                    <div class="mt-4 pt-3 border-t border-gray-100">
                        <span class="text-[10px] font-bold text-gray-400 uppercase tracking-wider block mb-1.5">Included Treatments:</span>
                        <div class="space-y-1">
                            @forelse($pkg->items as $it)
                                <div class="flex items-center justify-between text-xs text-gray-700 bg-gray-50 px-2 py-1 rounded">
                                    <span>{{ $it->service?->name ?? 'Service' }}</span>
                                    <span class="font-mono text-gray-500 font-bold">x{{ $it->quantity }}</span>
                                </div>
                            @empty
                                <div class="text-[11px] text-gray-400 italic">No services linked.</div>
                            @endforelse
                        </div>
                    </div>
                </div>

                <div class="mt-5 pt-3 border-t border-gray-100">
                    <div class="flex items-center justify-between mb-3">
                        <div>
                            <span class="text-[10px] uppercase font-semibold text-gray-400 block">Package Price</span>
                            <span class="text-xl font-bold text-navy font-mono">
                                @currency($pkg->price)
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

                    <div class="flex items-center justify-end gap-1.5 pt-2 border-t border-gray-50 text-xs">
                        <button type="button" onclick="openEditPackageModal({{ json_encode($pkg) }}, {{ json_encode($pkg->items->pluck('service_id')) }})" class="btn-secondary text-[11px] px-2 py-1">
                            Edit
                        </button>
                        <form action="{{ route('operations.packages.toggle-status', $pkg->id) }}" method="POST" class="inline">
                            @csrf
                            @method('PATCH')
                            <button type="submit" class="px-2 py-1 text-[11px] font-semibold rounded border {{ $pkg->is_active ? 'text-amber-800 border-amber-200 hover:bg-amber-50' : 'text-emerald-700 border-emerald-200 hover:bg-emerald-50' }}">
                                {{ $pkg->is_active ? 'Deactivate' : 'Activate' }}
                            </button>
                        </form>
                        <form action="{{ route('operations.packages.delete', $pkg->id) }}" method="POST" class="inline" onsubmit="return confirm('Are you sure you want to delete package \'{{ addslashes($pkg->name) }}\'? This cannot be undone.');">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="px-2 py-1 text-[11px] font-semibold text-rose-700 border border-rose-200 rounded hover:bg-rose-50">
                                Delete
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        @empty
            <div class="col-span-3 salon-card p-12 text-center text-gray-400 text-xs">
                <div class="w-12 h-12 mx-auto mb-3 rounded-full bg-gray-100 flex items-center justify-center text-xl text-gray-400">📦</div>
                <p class="text-sm font-semibold text-gray-700">No Packages Created Yet</p>
                <p class="mt-1 text-gray-500">Configure multi-treatment service bundles or prepaid treatment session passports for clients.</p>
                <div class="mt-4">
                    <button type="button" onclick="window.openModal('create-package-modal')" class="btn-primary text-xs">
                        + Create First Package
                    </button>
                </div>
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
            <span class="text-xs text-gray-400 font-medium">{{ $customerPackages->count() }} active client balances</span>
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
                                <span class="text-[11px] text-gray-400 block font-normal">{{ $cp->customer?->phone ? format_phone($cp->customer->phone) : '' }}</span>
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
                                {{ $cp->expires_at ? format_date($cp->expires_at) : 'No Expiry' }}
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
        <form id="create-package-form" action="{{ route('operations.packages.store') }}" method="POST" onsubmit="return validatePackageForm('create-package-form')" class="space-y-3.5 text-xs">
            @csrf
            <div>
                <label class="block font-semibold text-gray-700 mb-1">Package Name *</label>
                <input type="text" name="name" required placeholder="e.g. Bridal Glow Luxury Package, 5-Session Facial Passport" class="w-full p-2 border border-gray-300 rounded-lg text-xs focus:ring-1 focus:ring-navy">
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block font-semibold text-gray-700 mb-1">Package Type *</label>
                    <select name="type" id="create-pkg-type" required class="w-full p-2 border border-gray-300 rounded-lg text-xs" onchange="togglePrepaidFields(this.value, 'create')">
                        <option value="bundle" selected>Service Bundle (All-in-one sale)</option>
                        <option value="prepaid">Prepaid Treatment Sessions</option>
                    </select>
                </div>
                <div>
                    <label class="block font-semibold text-gray-700 mb-1">Package Price (Rs.) *</label>
                    <input type="number" step="0.01" name="price" required placeholder="12500.00" class="w-full p-2 border border-gray-300 rounded-lg text-xs font-mono">
                </div>
            </div>

            <div id="create-prepaid-options-row" class="grid grid-cols-2 gap-3" style="display: none;">
                <div>
                    <label class="block font-semibold text-gray-700 mb-1">Total Sessions Count *</label>
                    <input type="number" name="sessions_count" value="5" min="1" class="w-full p-2 border border-gray-300 rounded-lg text-xs font-mono">
                </div>
                <div>
                    <label class="block font-semibold text-gray-700 mb-1">Validity (Days) *</label>
                    <input type="number" name="validity_days" value="90" min="1" class="w-full p-2 border border-gray-300 rounded-lg text-xs font-mono">
                </div>
            </div>

            <div>
                <label class="block font-semibold text-gray-700 mb-1">
                    Included Services * <span class="text-[11px] font-normal text-gray-500">(Select at least one)</span>
                </label>
                @if($services->isEmpty())
                    <div class="p-3 bg-amber-50 border border-amber-200 rounded-lg text-amber-800 text-xs flex items-center justify-between">
                        <div>
                            <p class="font-bold">No active services found in your salon.</p>
                            <p class="text-[11px] mt-0.5">Please create at least one service before setting up packages.</p>
                        </div>
                        <a href="{{ route('operations.services') }}" class="btn-primary text-xs py-1 px-2.5 whitespace-nowrap ml-2">
                            Create Service →
                        </a>
                    </div>
                @else
                    <div class="max-h-40 overflow-y-auto border border-gray-200 rounded-lg p-2 space-y-1.5 bg-gray-50">
                        @foreach($services as $svc)
                            <label class="flex items-center justify-between p-1.5 hover:bg-white rounded cursor-pointer transition-colors border border-transparent hover:border-gray-200">
                                <div class="flex items-center gap-2">
                                    <input type="checkbox" name="service_ids[]" value="{{ $svc->id }}" class="rounded border-gray-300 text-navy focus:ring-navy">
                                    <span class="text-gray-800 font-medium">{{ $svc->name }}</span>
                                </div>
                                <span class="font-mono text-gray-500 text-[11px]">@currency($svc->price)</span>
                            </label>
                        @endforeach
                    </div>
                @endif
            </div>

            <div>
                <label class="block font-semibold text-gray-700 mb-1">Description / Notes</label>
                <textarea name="description" rows="2" placeholder="Explain inclusions, savings, and terms..." class="w-full p-2 border border-gray-300 rounded-lg text-xs"></textarea>
            </div>

            <div class="pt-3 border-t border-gray-100 flex items-center justify-end gap-2">
                <button type="button" onclick="window.closeModal('create-package-modal')" class="btn-secondary text-xs">Cancel</button>
                <button type="submit" class="btn-primary text-xs" {{ $services->isEmpty() ? 'disabled' : '' }}>Save Package</button>
            </div>
        </form>
    </x-modal>

    <!-- Edit Package Modal -->
    <x-modal id="edit-package-modal" title="Edit Package" maxWidth="max-w-lg" subtitle="Update package details and included treatment services">
        <form id="edit-package-form" method="POST" onsubmit="return validatePackageForm('edit-package-form')" class="space-y-3.5 text-xs">
            @csrf
            @method('PUT')
            <div>
                <label class="block font-semibold text-gray-700 mb-1">Package Name *</label>
                <input type="text" name="name" id="edit-pkg-name" required class="w-full p-2 border border-gray-300 rounded-lg text-xs focus:ring-1 focus:ring-navy">
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block font-semibold text-gray-700 mb-1">Package Type *</label>
                    <select name="type" id="edit-pkg-type" required class="w-full p-2 border border-gray-300 rounded-lg text-xs" onchange="togglePrepaidFields(this.value, 'edit')">
                        <option value="bundle">Service Bundle (All-in-one sale)</option>
                        <option value="prepaid">Prepaid Treatment Sessions</option>
                    </select>
                </div>
                <div>
                    <label class="block font-semibold text-gray-700 mb-1">Package Price (Rs.) *</label>
                    <input type="number" step="0.01" name="price" id="edit-pkg-price" required class="w-full p-2 border border-gray-300 rounded-lg text-xs font-mono">
                </div>
            </div>

            <div id="edit-prepaid-options-row" class="grid grid-cols-2 gap-3" style="display: none;">
                <div>
                    <label class="block font-semibold text-gray-700 mb-1">Total Sessions Count *</label>
                    <input type="number" name="sessions_count" id="edit-pkg-sessions" min="1" class="w-full p-2 border border-gray-300 rounded-lg text-xs font-mono">
                </div>
                <div>
                    <label class="block font-semibold text-gray-700 mb-1">Validity (Days) *</label>
                    <input type="number" name="validity_days" id="edit-pkg-validity" min="1" class="w-full p-2 border border-gray-300 rounded-lg text-xs font-mono">
                </div>
            </div>

            <div>
                <label class="block font-semibold text-gray-700 mb-1">
                    Included Services * <span class="text-[11px] font-normal text-gray-500">(Select at least one)</span>
                </label>
                <div class="max-h-40 overflow-y-auto border border-gray-200 rounded-lg p-2 space-y-1.5 bg-gray-50">
                    @foreach($services as $svc)
                        <label class="flex items-center justify-between p-1.5 hover:bg-white rounded cursor-pointer transition-colors border border-transparent hover:border-gray-200">
                            <div class="flex items-center gap-2">
                                <input type="checkbox" name="service_ids[]" value="{{ $svc->id }}" id="edit-svc-cb-{{ $svc->id }}" class="edit-pkg-svc-cb rounded border-gray-300 text-navy focus:ring-navy">
                                <span class="text-gray-800 font-medium">{{ $svc->name }}</span>
                            </div>
                            <span class="font-mono text-gray-500 text-[11px]">@currency($svc->price)</span>
                        </label>
                    @endforeach
                </div>
            </div>

            <div>
                <label class="block font-semibold text-gray-700 mb-1">Description / Notes</label>
                <textarea name="description" id="edit-pkg-desc" rows="2" class="w-full p-2 border border-gray-300 rounded-lg text-xs"></textarea>
            </div>

            <div class="flex items-center gap-2 pt-1">
                <input type="checkbox" name="is_active" id="edit-pkg-active" value="1" class="rounded border-gray-300 text-navy focus:ring-navy">
                <label for="edit-pkg-active" class="font-semibold text-gray-700">Active Package</label>
            </div>

            <div class="pt-3 border-t border-gray-100 flex items-center justify-end gap-2">
                <button type="button" onclick="window.closeModal('edit-package-modal')" class="btn-secondary text-xs">Cancel</button>
                <button type="submit" class="btn-primary text-xs">Update Package</button>
            </div>
        </form>
    </x-modal>

    @push('scripts')
    <script>
        function togglePrepaidFields(type, prefix) {
            const row = document.getElementById(`${prefix}-prepaid-options-row`);
            if (row) {
                if (type === 'prepaid') {
                    row.style.display = 'grid';
                } else {
                    row.style.display = 'none';
                }
            }
        }

        function validatePackageForm(formId) {
            const form = document.getElementById(formId);
            if (!form) return true;
            const checkedBoxes = form.querySelectorAll('input[name="service_ids[]"]:checked');
            if (checkedBoxes.length === 0) {
                alert('Please select at least one included service for this package.');
                return false;
            }
            return true;
        }

        function openEditPackageModal(pkg, selectedServiceIds) {
            const form = document.getElementById('edit-package-form');
            form.action = `/operations/packages/${pkg.id}`;
            document.getElementById('edit-pkg-name').value = pkg.name || '';
            document.getElementById('edit-pkg-type').value = pkg.type || 'bundle';
            document.getElementById('edit-pkg-price').value = pkg.price || '';
            document.getElementById('edit-pkg-sessions').value = pkg.sessions_count || 1;
            document.getElementById('edit-pkg-validity').value = pkg.validity_days || 90;
            document.getElementById('edit-pkg-desc').value = pkg.description || '';
            document.getElementById('edit-pkg-active').checked = Boolean(pkg.is_active);

            togglePrepaidFields(pkg.type || 'bundle', 'edit');

            // Reset and check included services
            document.querySelectorAll('.edit-pkg-svc-cb').forEach(cb => {
                cb.checked = selectedServiceIds.includes(parseInt(cb.value));
            });

            window.openModal('edit-package-modal');
        }
    </script>
    @endpush
</x-layouts.app>
