<x-layouts.app :currentTenant="$currentTenant" :currentBranch="$currentBranch">
    <x-slot name="title">Services & Menu Management</x-slot>

    <x-page-header title="Services & Treatment Menu" subtitle="Manage service offerings, methods, hair length options, pricing, and assigned specialists">
        <x-slot name="actions">
            <a href="{{ route('operations.packages') }}" class="btn-secondary text-xs">
                📦 Packages & Prepaid
            </a>
            <a href="{{ route('operations.stylist-levels') }}" class="btn-secondary text-xs">
                ✂️ Stylist Levels
            </a>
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
                    @forelse($services as $svc)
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
                                <a href="{{ route('operations.services.manage', $svc['id']) }}" class="btn-primary text-[11px] px-2.5 py-1">
                                    Methods & Options →
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="px-5 py-12 text-center">
                                <div class="w-12 h-12 mx-auto mb-3 rounded-full bg-gray-100 flex items-center justify-center text-xl text-gray-400">✂️</div>
                                <p class="text-xs font-semibold text-gray-900 mb-1">No services created. Add a service to get started.</p>
                                <p class="text-[11px] text-gray-500 mb-4 max-w-sm mx-auto">Create salon services with duration, pricing, stylist qualification levels, and optional add-on methods.</p>
                                <button type="button" onclick="window.openModal('create-service-modal')" class="btn-primary text-xs">
                                    <span>➕</span> Add Service
                                </button>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- Create / Edit Service Modal -->
    <x-modal id="create-service-modal" title="Create Service" maxWidth="max-w-lg" subtitle="Configure pricing, execution time, and stylist qualification">
        <form action="{{ route('operations.services.store') }}" method="POST" class="space-y-3">
            @csrf
            <div>
                <label class="block text-xs font-semibold text-gray-700 mb-1">Service Title *</label>
                <input type="text" name="name" id="svc-name-input" placeholder="e.g. Bespoke Botanical Scalp Treatment" class="w-full text-xs border border-gray-300 rounded-lg p-2 focus:ring-1 focus:ring-navy" required>
            </div>
            <div class="grid grid-cols-2 gap-2">
                <div>
                    <label class="block text-xs font-semibold text-gray-700 mb-1">Category</label>
                    <select name="category_id" class="w-full text-xs border border-gray-300 rounded-lg p-2">
                        @foreach($categories as $cat)
                            <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-700 mb-1">Base Price ($) *</label>
                    <input type="number" name="price" id="svc-price-input" step="0.01" placeholder="120.00" class="w-full text-xs border border-gray-300 rounded-lg p-2" required>
                </div>
            </div>
            <div class="grid grid-cols-2 gap-2">
                <div>
                    <label class="block text-xs font-semibold text-gray-700 mb-1">Duration (minutes) *</label>
                    <input type="number" name="duration_minutes" id="svc-duration-input" value="45" min="5" class="w-full text-xs border border-gray-300 rounded-lg p-2" required>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-700 mb-1">Estimated Cost ($)</label>
                    <input type="number" name="cost" step="0.01" value="0.00" class="w-full text-xs border border-gray-300 rounded-lg p-2">
                </div>
            </div>
            <div>
                <label class="block text-xs font-semibold text-gray-700 mb-1">Description</label>
                <textarea name="description" rows="2" class="w-full text-xs border border-gray-300 rounded-lg p-2" placeholder="Service overview..."></textarea>
            </div>
            <div class="pt-3 border-t border-gray-100 flex items-center justify-end gap-2">
                <button type="button" onclick="window.closeModal('create-service-modal')" class="btn-secondary text-xs">Cancel</button>
                <button type="submit" class="btn-primary text-xs">Save Service</button>
            </div>
        </form>
    </x-modal>

    <!-- Create Category Modal -->
    <x-modal id="service-category-modal" title="Add Service Category" maxWidth="max-w-md" subtitle="Group related salon treatments">
        <form action="{{ route('operations.services.categories.store') }}" method="POST" class="space-y-3">
            @csrf
            <div>
                <label class="block text-xs font-semibold text-gray-700 mb-1">Category Name *</label>
                <input type="text" name="name" placeholder="e.g. Lash & Brow Bar" class="w-full text-xs border border-gray-300 rounded-lg p-2" required>
            </div>
            <div>
                <label class="block text-xs font-semibold text-gray-700 mb-1">Display Sort Order</label>
                <input type="number" name="sort_order" value="1" class="w-full text-xs border border-gray-300 rounded-lg p-2">
            </div>
            <div class="pt-2 flex justify-end gap-2">
                <button type="button" onclick="window.closeModal('service-category-modal')" class="btn-secondary text-xs">Cancel</button>
                <button type="submit" class="btn-primary text-xs">Save Category</button>
            </div>
        </form>
    </x-modal>

    @push('scripts')
    <script>
        function openServiceModal() {
            window.openModal('create-service-modal');
        }
    </script>
    @endpush
</x-layouts.app>
