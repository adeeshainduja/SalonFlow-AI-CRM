<x-layouts.app :currentTenant="$currentTenant" :currentBranch="$currentBranch">
    <x-slot name="title">Services & Menu Management</x-slot>

    <x-page-header title="Services & Treatment Menu" subtitle="Manage service offerings, duration, processing buffers, pricing, and assigned specialists">
        <x-slot name="actions">
            <button type="button" onclick="window.openModal('service-category-modal')" class="btn-secondary text-xs">
                + New Category
            </button>
            <button type="button" onclick="window.openModal('create-service-modal')" class="btn-primary text-xs">
                <x-icon name="plus" class="w-3.5 h-3.5" /> Add Service
            </button>
        </x-slot>
    </x-page-header>

    <!-- Services Table Grouped by Category -->
    <div class="salon-card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-gray-50/75 border-b border-gray-200 text-gray-500 uppercase tracking-wider font-semibold text-[11px]">
                    <tr>
                        <th class="px-5 py-3.5">Service Name & Description</th>
                        <th class="px-5 py-3.5">Category</th>
                        <th class="px-5 py-3.5">Duration</th>
                        <th class="px-5 py-3.5">Buffer</th>
                        <th class="px-5 py-3.5">Price</th>
                        <th class="px-5 py-3.5">Assigned Specialists</th>
                        <th class="px-5 py-3.5">Status</th>
                        <th class="px-5 py-3.5 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 text-gray-700">
                    @foreach($services as $svc)
                        <tr class="hover:bg-gray-50/75 transition-colors">
                            <td class="px-5 py-3.5 max-w-sm">
                                <h4 class="font-bold text-gray-900 text-xs">{{ $svc['name'] }}</h4>
                                <p class="text-[11px] text-gray-500 line-clamp-1 mt-0.5">{{ $svc['description'] }}</p>
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap">
                                <span class="bg-gray-100 text-gray-700 px-2 py-0.5 rounded font-medium text-[11px] border border-gray-200">
                                    {{ $svc['category'] }}
                                </span>
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap font-mono">
                                {{ $svc['duration'] }} mins
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap font-mono text-gray-400">
                                +{{ $svc['buffer_time'] }}m buffer
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap font-bold text-gray-900 font-mono text-xs">
                                ${{ number_format($svc['price'], 2) }}
                            </td>
                            <td class="px-5 py-3.5">
                                <div class="flex items-center gap-1 flex-wrap">
                                    @foreach($svc['staff_assigned'] as $stf)
                                        <span class="text-[10px] bg-indigo-50 text-indigo-700 px-1.5 py-0.2 rounded border border-indigo-200">
                                            {{ $stf }}
                                        </span>
                                    @endforeach
                                </div>
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap">
                                <x-status-badge :status="$svc['status']" />
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap text-right space-x-1">
                                <button type="button" onclick="editServiceDemo('{{ $svc['name'] }}', '{{ $svc['price'] }}', '{{ $svc['duration'] }}')" class="btn-secondary text-[11px] px-2 py-1">
                                    Edit
                                </button>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <!-- Create / Edit Service Modal -->
    <x-modal id="create-service-modal" title="Create / Edit Service" maxWidth="max-w-lg" subtitle="Configure pricing, execution time, and stylist qualification">
        <form onsubmit="event.preventDefault(); window.closeModal('create-service-modal'); window.showToast('Service saved to treatment catalog!', 'success');" class="space-y-3">
            <div>
                <label class="block text-xs font-semibold text-gray-700 mb-1">Service Title</label>
                <input type="text" id="svc-name-input" placeholder="e.g. Bespoke Botanical Scalp Treatment" class="w-full text-xs border border-gray-300 rounded-lg p-2 focus:ring-1 focus:ring-navy" required>
            </div>
            <div class="grid grid-cols-2 gap-2">
                <div>
                    <label class="block text-xs font-semibold text-gray-700 mb-1">Category</label>
                    <select class="w-full text-xs border border-gray-300 rounded-lg p-2">
                        <option>Hair Treatments</option>
                        <option>Hair Styling</option>
                        <option>Hair Color</option>
                        <option>Facials & Skin</option>
                        <option>Nail Bar</option>
                        <option>Spa & Massage</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-700 mb-1">Retail Price ($)</label>
                    <input type="number" id="svc-price-input" step="0.01" placeholder="120.00" class="w-full text-xs border border-gray-300 rounded-lg p-2" required>
                </div>
            </div>
            <div class="grid grid-cols-2 gap-2">
                <div>
                    <label class="block text-xs font-semibold text-gray-700 mb-1">Duration (minutes)</label>
                    <input type="number" id="svc-duration-input" placeholder="60" class="w-full text-xs border border-gray-300 rounded-lg p-2" required>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-700 mb-1">Buffer Time (minutes)</label>
                    <input type="number" placeholder="15" value="15" class="w-full text-xs border border-gray-300 rounded-lg p-2">
                </div>
            </div>
            <div>
                <label class="block text-xs font-semibold text-gray-700 mb-1">Service Description</label>
                <textarea rows="2" placeholder="Explain the service steps, benefits, and results..." class="w-full text-xs border border-gray-300 rounded-lg p-2"></textarea>
            </div>
            <div class="pt-2 flex justify-end gap-2">
                <button type="button" onclick="window.closeModal('create-service-modal')" class="btn-secondary text-xs">Cancel</button>
                <button type="submit" class="btn-primary text-xs">Save Service</button>
            </div>
        </form>
    </x-modal>

    <!-- Create Category Modal -->
    <x-modal id="service-category-modal" title="Add Service Category" maxWidth="max-w-md" subtitle="Group related salon treatments">
        <form onsubmit="event.preventDefault(); window.closeModal('service-category-modal'); window.showToast('Service category created!', 'success');" class="space-y-3">
            <div>
                <label class="block text-xs font-semibold text-gray-700 mb-1">Category Name</label>
                <input type="text" placeholder="e.g. Lash & Brow Bar" class="w-full text-xs border border-gray-300 rounded-lg p-2" required>
            </div>
            <div>
                <label class="block text-xs font-semibold text-gray-700 mb-1">Display Sort Order</label>
                <input type="number" value="1" class="w-full text-xs border border-gray-300 rounded-lg p-2">
            </div>
            <div class="pt-2 flex justify-end gap-2">
                <button type="button" onclick="window.closeModal('service-category-modal')" class="btn-secondary text-xs">Cancel</button>
                <button type="submit" class="btn-primary text-xs">Save Category</button>
            </div>
        </form>
    </x-modal>

    @push('scripts')
    <script>
        function editServiceDemo(name, price, duration) {
            document.getElementById('svc-name-input').value = name;
            document.getElementById('svc-price-input').value = price;
            document.getElementById('svc-duration-input').value = duration;
            window.openModal('create-service-modal');
        }
    </script>
    @endpush
</x-layouts.app>
