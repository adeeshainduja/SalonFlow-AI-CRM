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
            <button type="button" onclick="window.openModal('service-category-modal')" class="btn-secondary text-xs">
                <x-icon name="plus" class="w-3.5 h-3.5" /> Add Category
            </button>
            <button type="button" onclick="window.openModal('manage-categories-modal')" class="btn-secondary text-xs">
                📁 Categories ({{ $categories->count() }})
            </button>
            <button type="button" onclick="window.openModal('create-service-modal')" class="btn-primary text-xs">
                <x-icon name="plus" class="w-3.5 h-3.5" /> Add Service
            </button>
        </x-slot>
    </x-page-header>

    @if($errors->any())
        <div class="mb-4 p-3 bg-rose-50 border border-rose-200 rounded-lg text-xs text-rose-800">
            <div class="font-bold mb-1">Please correct the following errors:</div>
            <ul class="list-disc list-inside space-y-0.5">
                @foreach($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif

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
                                @currency($svc['price'])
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
                                <form action="{{ route('operations.services.toggle-status', $svc['id']) }}" method="POST" class="inline">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" class="btn-secondary text-[11px] px-2 py-1" title="{{ $svc['active'] ? 'Deactivate service' : 'Activate service' }}">
                                        {{ $svc['active'] ? 'Deactivate' : 'Activate' }}
                                    </button>
                                </form>
                                <a href="{{ route('operations.services.manage', $svc['id']) }}" class="btn-primary text-[11px] px-2.5 py-1">
                                    Methods & Options →
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="px-5 py-12 text-center">
                                <div class="w-12 h-12 mx-auto mb-3 rounded-full bg-gray-100 flex items-center justify-center text-xl text-gray-400">✂️</div>
                                <p class="text-xs font-semibold text-gray-900 mb-1">No services created yet.</p>
                                <p class="text-[11px] text-gray-500 mb-4 max-w-sm mx-auto">Create salon services with duration, pricing, stylist qualification levels, and optional add-on methods.</p>
                                <div class="flex items-center justify-center gap-2">
                                    <button type="button" onclick="window.openModal('service-category-modal')" class="btn-secondary text-xs">
                                        <span>📁</span> Add Category
                                    </button>
                                    <button type="button" onclick="window.openModal('create-service-modal')" class="btn-primary text-xs">
                                        <span>➕</span> Add Service
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- Create Service Modal -->
    <x-modal id="create-service-modal" title="Create Service" maxWidth="max-w-lg" subtitle="Configure pricing, execution time, and stylist qualification">
        <form action="{{ route('operations.services.store') }}" method="POST" class="space-y-3">
            @csrf
            <div>
                <label class="block text-xs font-semibold text-gray-700 mb-1">Service Title *</label>
                <input type="text" name="name" id="svc-name-input" placeholder="e.g. Bespoke Botanical Scalp Treatment" class="w-full text-xs border border-gray-300 rounded-lg p-2 focus:ring-1 focus:ring-navy" required>
            </div>
            <div class="grid grid-cols-2 gap-2">
                <div>
                    <div class="flex items-center justify-between mb-1">
                        <label class="block text-xs font-semibold text-gray-700">Category *</label>
                        <button type="button" onclick="window.openModal('service-category-modal')" class="text-[11px] text-navy font-semibold hover:underline">+ Add Category</button>
                    </div>
                    @if($categories->isEmpty())
                        <div class="p-2 mb-1 bg-amber-50 border border-amber-200 rounded text-[11px] text-amber-800">
                            No categories yet. <button type="button" onclick="window.openModal('service-category-modal')" class="font-bold underline">Add one now</button>
                        </div>
                        <select name="category_id" class="w-full text-xs border border-gray-300 rounded-lg p-2" required>
                            <option value="" disabled selected>No categories available</option>
                        </select>
                    @else
                        <select name="category_id" id="svc-category-select" class="w-full text-xs border border-gray-300 rounded-lg p-2" required>
                            <option value="" disabled selected>Select category...</option>
                            @foreach($categories as $cat)
                                <option value="{{ $cat->id }}" {{ $cat->is_active ? '' : 'disabled' }}>
                                    {{ $cat->name }} {{ $cat->is_active ? '' : '(Inactive)' }}
                                </option>
                            @endforeach
                        </select>
                    @endif
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-700 mb-1">Base Price (Rs.) *</label>
                    <input type="number" name="price" id="svc-price-input" step="0.01" placeholder="4500.00" class="w-full text-xs border border-gray-300 rounded-lg p-2" required>
                </div>
            </div>
            <div class="grid grid-cols-2 gap-2">
                <div>
                    <label class="block text-xs font-semibold text-gray-700 mb-1">Duration (minutes) *</label>
                    <input type="number" name="duration_minutes" id="svc-duration-input" value="45" min="5" class="w-full text-xs border border-gray-300 rounded-lg p-2" required>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-700 mb-1">Estimated Cost (Rs.)</label>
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
                <input type="text" name="name" placeholder="e.g. Hair Care, Facial & Skin, Nail Studio" class="w-full text-xs border border-gray-300 rounded-lg p-2" required>
            </div>
            <div>
                <label class="block text-xs font-semibold text-gray-700 mb-1">Description</label>
                <input type="text" name="description" placeholder="Brief summary of treatments in this category" class="w-full text-xs border border-gray-300 rounded-lg p-2">
            </div>
            <div>
                <label class="block text-xs font-semibold text-gray-700 mb-1">Display Sort Order</label>
                <input type="number" name="sort_order" value="{{ $categories->count() + 1 }}" class="w-full text-xs border border-gray-300 rounded-lg p-2">
            </div>
            <div class="pt-2 flex justify-end gap-2">
                <button type="button" onclick="window.closeModal('service-category-modal')" class="btn-secondary text-xs">Cancel</button>
                <button type="submit" class="btn-primary text-xs">Save Category</button>
            </div>
        </form>
    </x-modal>

    <!-- Manage Categories Modal -->
    <x-modal id="manage-categories-modal" title="Manage Service Categories" maxWidth="max-w-lg" subtitle="View, edit, or deactivate salon treatment categories">
        <div class="space-y-3">
            <div class="flex justify-between items-center pb-2 border-b border-gray-100">
                <span class="text-xs text-gray-500">{{ $categories->count() }} total categories</span>
                <button type="button" onclick="window.openModal('service-category-modal')" class="btn-primary text-xs py-1 px-2.5">
                    + Add New Category
                </button>
            </div>

            @if($categories->isEmpty())
                <p class="text-xs text-gray-400 text-center py-4">No categories created yet.</p>
            @else
                <div class="divide-y divide-gray-100 max-h-72 overflow-y-auto">
                    @foreach($categories as $cat)
                        <div class="py-2.5 flex items-center justify-between text-xs">
                            <div>
                                <span class="font-bold text-gray-900">{{ $cat->name }}</span>
                                <span class="text-[10px] text-gray-400 ml-1.5 font-mono">Order: {{ $cat->sort_order }}</span>
                                @if($cat->description)
                                    <p class="text-[11px] text-gray-500 mt-0.5">{{ $cat->description }}</p>
                                @endif
                            </div>
                            <div class="flex items-center gap-1.5">
                                <span class="px-2 py-0.5 rounded text-[10px] font-bold {{ $cat->is_active ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-gray-100 text-gray-500' }}">
                                    {{ $cat->is_active ? 'Active' : 'Inactive' }}
                                </span>
                                <button type="button" onclick="openEditCategoryModal({{ $cat->id }}, '{{ addslashes($cat->name) }}', '{{ addslashes($cat->description ?? '') }}', {{ $cat->sort_order }}, {{ $cat->is_active ? 'true' : 'false' }})" class="btn-secondary text-[11px] px-2 py-0.5">
                                    Edit
                                </button>
                                <form action="{{ route('operations.services.categories.toggle-status', $cat->id) }}" method="POST" class="inline">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" class="px-2 py-0.5 text-[11px] font-semibold rounded border {{ $cat->is_active ? 'text-amber-800 border-amber-200 hover:bg-amber-50' : 'text-emerald-700 border-emerald-200 hover:bg-emerald-50' }}">
                                        {{ $cat->is_active ? 'Deactivate' : 'Activate' }}
                                    </button>
                                </form>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
        <x-slot name="footer">
            <button type="button" onclick="window.closeModal('manage-categories-modal')" class="btn-secondary text-xs">Close</button>
        </x-slot>
    </x-modal>

    <!-- Edit Category Modal -->
    <x-modal id="edit-category-modal" title="Edit Service Category" maxWidth="max-w-md" subtitle="Update category details">
        <form id="edit-category-form" method="POST" class="space-y-3">
            @csrf
            @method('PUT')
            <div>
                <label class="block text-xs font-semibold text-gray-700 mb-1">Category Name *</label>
                <input type="text" name="name" id="edit-cat-name" class="w-full text-xs border border-gray-300 rounded-lg p-2" required>
            </div>
            <div>
                <label class="block text-xs font-semibold text-gray-700 mb-1">Description</label>
                <input type="text" name="description" id="edit-cat-desc" class="w-full text-xs border border-gray-300 rounded-lg p-2">
            </div>
            <div>
                <label class="block text-xs font-semibold text-gray-700 mb-1">Sort Order</label>
                <input type="number" name="sort_order" id="edit-cat-sort" class="w-full text-xs border border-gray-300 rounded-lg p-2">
            </div>
            <div class="flex items-center gap-2 pt-1">
                <input type="checkbox" name="is_active" id="edit-cat-active" value="1" class="rounded border-gray-300 text-navy focus:ring-navy">
                <label for="edit-cat-active" class="text-xs text-gray-700">Active Category</label>
            </div>
            <div class="pt-2 flex justify-end gap-2">
                <button type="button" onclick="window.closeModal('edit-category-modal')" class="btn-secondary text-xs">Cancel</button>
                <button type="submit" class="btn-primary text-xs">Update Category</button>
            </div>
        </form>
    </x-modal>

    @push('scripts')
    <script>
        function openEditCategoryModal(id, name, desc, sort, isActive) {
            document.getElementById('edit-category-form').action = `/operations/services/categories/${id}`;
            document.getElementById('edit-cat-name').value = name;
            document.getElementById('edit-cat-desc').value = desc;
            document.getElementById('edit-cat-sort').value = sort;
            document.getElementById('edit-cat-active').checked = isActive;
            window.openModal('edit-category-modal');
        }
    </script>
    @endpush
</x-layouts.app>
