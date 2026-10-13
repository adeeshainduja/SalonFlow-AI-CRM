<x-layouts.app :currentTenant="$currentTenant" :currentBranch="$currentBranch">
    <x-slot name="title">Retail & Professional Products</x-slot>

    <x-page-header title="Product Catalog & SKUs" subtitle="Manage retail merchandise, backbar professional supplies, wholesale cost, retail pricing, and high-resolution product imagery">
        <x-slot name="actions">
            @if(auth()->user()?->hasPermission('inventory_products.export'))
            <button type="button" onclick="window.exportTableToCSV('products-table', 'product-catalog.csv')" class="btn-secondary text-xs">
                <x-icon name="download" class="w-3.5 h-3.5" /> Export Catalog
            </button>
            @endif
            @if(auth()->user()?->hasPermission('inventory_products.create'))
            <button type="button" onclick="window.openModal('modal-add-product-full')" class="btn-primary text-xs">
                <x-icon name="plus" class="w-3.5 h-3.5" /> Add Product
            </button>
            @endif
        </x-slot>
    </x-page-header>

    @if(session('success'))
        <div class="mb-4 p-3 bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs rounded-lg flex items-center justify-between">
            <span>{{ session('success') }}</span>
            <button type="button" onclick="this.parentElement.remove()" class="text-emerald-500 hover:text-emerald-800">✕</button>
        </div>
    @endif
    @if(session('error'))
        <div class="mb-4 p-3 bg-rose-50 border border-rose-200 text-rose-800 text-xs rounded-lg flex items-center justify-between">
            <span>{{ session('error') }}</span>
            <button type="button" onclick="this.parentElement.remove()" class="text-rose-500 hover:text-rose-800">✕</button>
        </div>
    @endif

    <div class="salon-card overflow-hidden">
        <div class="overflow-x-auto">
            <table id="products-table" class="w-full text-left text-xs">
                <thead class="bg-gray-50/75 border-b border-gray-200 text-gray-500 uppercase tracking-wider font-semibold text-[11px]">
                    <tr>
                        <th class="px-5 py-3.5 w-14">Image</th>
                        <th class="px-5 py-3.5">SKU & Barcode</th>
                        <th class="px-5 py-3.5">Product Name</th>
                        <th class="px-5 py-3.5">Category</th>
                        <th class="px-5 py-3.5">Cost Price</th>
                        <th class="px-5 py-3.5">Retail Price</th>
                        <th class="px-5 py-3.5">Margin</th>
                        <th class="px-5 py-3.5">Stock Level</th>
                        <th class="px-5 py-3.5">Supplier</th>
                        <th class="px-5 py-3.5">Status</th>
                        <th class="px-5 py-3.5 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 text-gray-700">
                    @forelse($products as $p)
                        @php
                            $margin = $p['retail_price'] > 0 ? round((($p['retail_price'] - $p['cost_price']) / $p['retail_price']) * 100) : 0;
                            $imageUrl = !empty($p['image_url']) ? $p['image_url'] : asset('images/product-placeholder.svg');
                        @endphp
                        <tr class="hover:bg-gray-50/75 transition-colors">
                            <td class="px-5 py-3.5 whitespace-nowrap">
                                <div class="w-11 h-11 rounded-lg bg-gray-50 border border-gray-200 overflow-hidden flex items-center justify-center shadow-2xs group relative cursor-pointer"
                                     onclick="previewImage('{{ $imageUrl }}', '{{ addslashes($p['name']) }}')">
                                    <img src="{{ $imageUrl }}" alt="{{ $p['name'] }}" class="w-full h-full object-cover">
                                    <div class="absolute inset-0 bg-black/30 opacity-0 group-hover:opacity-100 transition-opacity flex items-center justify-center text-white text-[10px]">
                                        🔍
                                    </div>
                                </div>
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap font-mono font-bold text-navy">
                                <div>{{ $p['sku'] }}</div>
                                <div class="text-[10px] text-gray-400 font-normal">{{ $p['barcode'] }}</div>
                            </td>
                            <td class="px-5 py-3.5 font-bold text-gray-900">
                                <div>{{ $p['name'] }}</div>
                                @if(!empty($p['description']))
                                    <div class="text-[10px] text-gray-400 font-normal line-clamp-1 max-w-xs">{{ $p['description'] }}</div>
                                @endif
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap">
                                <span class="bg-gray-100 text-gray-700 px-2 py-0.5 rounded font-medium text-[11px] border border-gray-200">
                                    {{ $p['category'] }}
                                </span>
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap font-mono text-gray-500">
                                @currency($p['cost_price'])
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap font-mono font-bold text-gray-900">
                                @currency($p['retail_price'])
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap font-mono font-bold text-emerald-700">
                                {{ $margin }}%
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap font-mono font-bold {{ $p['stock'] < 5 ? 'text-rose-600' : 'text-gray-900' }}">
                                {{ $p['stock'] }} units
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap text-gray-600">
                                {{ $p['supplier'] }}
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap">
                                <x-status-badge :status="$p['status']" />
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap text-right space-x-1">
                                @if(auth()->user()?->hasPermission('inventory_products.edit'))
                                <button type="button"
                                        onclick="openEditProductModal({{ json_encode($p) }})"
                                        class="btn-secondary text-[11px] px-2 py-1">
                                    Edit SKU & Image
                                </button>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="11" class="text-center py-12">
                                <div class="w-12 h-12 mx-auto mb-3 rounded-full bg-gray-100 flex items-center justify-center text-xl text-gray-400">📦</div>
                                <p class="text-xs font-semibold text-gray-900 mb-1">No products available. Create your first product.</p>
                                <p class="text-[11px] text-gray-500 mb-4 max-w-sm mx-auto">Add retail inventory items, hair care merchandise, and stock thresholds to sell products in POS.</p>
                                @if(auth()->user()?->hasPermission('inventory_products.create'))
                                <button type="button" onclick="window.openModal('modal-add-product-full')" class="btn-primary text-xs">
                                    <span>➕</span> Add Product
                                </button>
                                @endif
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- ======================================================== -->
    <!-- MODAL: ADD PRODUCT WITH HIGH-RES IMAGE UPLOAD           -->
    <!-- ======================================================== -->
    <x-modal id="modal-add-product-full" title="Add Retail & Backbar Product" maxWidth="max-w-xl" subtitle="Create SKU with photo preview, pricing margins and inventory alert thresholds">
        <form action="{{ route('inventory.products.store') }}" method="POST" enctype="multipart/form-data" class="space-y-4">
            @csrf
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <!-- Left: Product Image Upload & Live Preview -->
                <div class="md:col-span-1 space-y-2">
                    <label class="block text-xs font-semibold text-gray-700">Product Image</label>
                    <div class="border-2 border-dashed border-gray-300 rounded-xl p-3 text-center bg-gray-50 hover:bg-gray-100 transition-colors relative flex flex-col items-center justify-center min-h-[170px]" id="add-image-dropzone">
                        <img id="add-image-preview" src="{{ asset('images/product-placeholder.svg') }}" alt="Preview" class="w-24 h-24 object-cover rounded-lg border border-gray-200 mb-2 shadow-2xs">
                        <label for="add-product-file" class="btn-secondary text-[11px] py-1 px-2.5 cursor-pointer">
                            Select Photo
                        </label>
                        <input type="file" id="add-product-file" name="product_image" accept="image/jpeg,image/png,image/webp,image/jpg" class="hidden" onchange="handleImagePreview(this, 'add-image-preview', 'add-image-clear')">
                        <button type="button" id="add-image-clear" onclick="clearImagePreview('add-product-file', 'add-image-preview', 'add-image-clear')" class="hidden text-[10px] text-rose-600 hover:underline mt-1">
                            Remove selected
                        </button>
                    </div>
                    <p class="text-[10px] text-gray-400 leading-tight">Allowed: JPG, PNG, WebP. Max 5 MB. Isolates to company storage vault.</p>
                </div>

                <!-- Right: Product Information Form -->
                <div class="md:col-span-2 space-y-3">
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 mb-1">Product Name <span class="text-rose-500">*</span></label>
                        <input type="text" name="name" placeholder="e.g. Silk Protein Leave-In Serum 250ml" class="w-full text-xs border border-gray-300 rounded-lg p-2 focus:ring-1 focus:ring-navy" required>
                    </div>

                    <div class="grid grid-cols-2 gap-2">
                        <div>
                            <label class="block text-xs font-semibold text-gray-700 mb-1">Category</label>
                            <select name="category_id" class="w-full text-xs border border-gray-300 rounded-lg p-2 bg-white">
                                @foreach($categories as $cat)
                                    <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-gray-700 mb-1">SKU Code <span class="text-rose-500">*</span></label>
                            <input type="text" name="sku" placeholder="SKU-PRD-{{ rand(100, 999) }}" class="w-full text-xs border border-gray-300 rounded-lg p-2 font-mono" required>
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-2">
                        <div>
                            <label class="block text-xs font-semibold text-gray-700 mb-1">Cost Price (Rs.) <span class="text-rose-500">*</span></label>
                            <input type="number" step="0.01" min="0" name="cost_price" placeholder="1200.00" class="w-full text-xs border border-gray-300 rounded-lg p-2 font-mono" required>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-gray-700 mb-1">Retail Price (Rs.) <span class="text-rose-500">*</span></label>
                            <input type="number" step="0.01" min="0" name="unit_price" placeholder="3200.00" class="w-full text-xs border border-gray-300 rounded-lg p-2 font-mono" required>
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-2">
                        <div>
                            <label class="block text-xs font-semibold text-gray-700 mb-1">Initial Stock Intake</label>
                            <input type="number" min="0" name="initial_stock" value="15" class="w-full text-xs border border-gray-300 rounded-lg p-2">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-gray-700 mb-1">Min Alert Level</label>
                            <input type="number" min="0" name="min_stock_alert" value="5" class="w-full text-xs border border-gray-300 rounded-lg p-2">
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-gray-700 mb-1">Description & Ingredients</label>
                        <textarea name="description" rows="2" placeholder="Professional formulation details, backbar usage notes..." class="w-full text-xs border border-gray-300 rounded-lg p-2"></textarea>
                    </div>
                </div>
            </div>

            <div class="pt-3 border-t border-gray-200 flex justify-end gap-2">
                <button type="button" onclick="window.closeModal('modal-add-product-full')" class="btn-secondary text-xs">Cancel</button>
                <button type="submit" class="btn-primary text-xs">Save Product SKU</button>
            </div>
        </form>
    </x-modal>

    <!-- ======================================================== -->
    <!-- MODAL: EDIT PRODUCT SKU & IMAGE MANAGEMENT              -->
    <!-- ======================================================== -->
    <x-modal id="modal-edit-product" title="Edit Product Details & Image" maxWidth="max-w-xl" subtitle="Update retail pricing, SKU attributes, or upload a replacement product photo">
        <form id="edit-product-form" action="" method="POST" enctype="multipart/form-data" class="space-y-4">
            @csrf
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <!-- Left: Image Preview & Replacement -->
                <div class="md:col-span-1 space-y-2">
                    <label class="block text-xs font-semibold text-gray-700">Product Image</label>
                    <div class="border-2 border-dashed border-gray-300 rounded-xl p-3 text-center bg-gray-50 relative flex flex-col items-center justify-center min-h-[170px]">
                        <img id="edit-image-preview" src="{{ asset('images/product-placeholder.svg') }}" alt="Preview" class="w-24 h-24 object-cover rounded-lg border border-gray-200 mb-2 shadow-2xs">
                        <label for="edit-product-file" class="btn-secondary text-[11px] py-1 px-2.5 cursor-pointer">
                            Replace Image
                        </label>
                        <input type="file" id="edit-product-file" name="product_image" accept="image/jpeg,image/png,image/webp,image/jpg" class="hidden" onchange="handleImagePreview(this, 'edit-image-preview', 'edit-image-clear')">
                        <button type="button" id="edit-image-clear" onclick="clearImagePreview('edit-product-file', 'edit-image-preview', 'edit-image-clear')" class="hidden text-[10px] text-rose-600 hover:underline mt-1">
                            Reset selection
                        </button>
                        <label class="flex items-center gap-1.5 mt-2 text-[11px] text-gray-600 cursor-pointer">
                            <input type="checkbox" name="remove_image" value="1" id="edit-remove-image-checkbox" class="rounded text-rose-600">
                            <span>Remove existing photo</span>
                        </label>
                    </div>
                </div>

                <!-- Right: Fields -->
                <div class="md:col-span-2 space-y-3">
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 mb-1">Product Name</label>
                        <input type="text" id="edit-prod-name" name="name" class="w-full text-xs border border-gray-300 rounded-lg p-2 focus:ring-1 focus:ring-navy" required>
                    </div>

                    <div class="grid grid-cols-2 gap-2">
                        <div>
                            <label class="block text-xs font-semibold text-gray-700 mb-1">Category</label>
                            <select id="edit-prod-category" name="category_id" class="w-full text-xs border border-gray-300 rounded-lg p-2 bg-white">
                                @foreach($categories as $cat)
                                    <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-gray-700 mb-1">SKU Code</label>
                            <input type="text" id="edit-prod-sku" name="sku" class="w-full text-xs border border-gray-300 rounded-lg p-2 font-mono" required>
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-2">
                        <div>
                            <label class="block text-xs font-semibold text-gray-700 mb-1">Cost Price (Rs.)</label>
                            <input type="number" step="0.01" min="0" id="edit-prod-cost" name="cost_price" class="w-full text-xs border border-gray-300 rounded-lg p-2 font-mono" required>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-gray-700 mb-1">Retail Price (Rs.)</label>
                            <input type="number" step="0.01" min="0" id="edit-prod-price" name="unit_price" class="w-full text-xs border border-gray-300 rounded-lg p-2 font-mono" required>
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-2">
                        <div>
                            <label class="block text-xs font-semibold text-gray-700 mb-1">Min Alert Level</label>
                            <input type="number" min="0" id="edit-prod-alert" name="min_stock_alert" class="w-full text-xs border border-gray-300 rounded-lg p-2">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-gray-700 mb-1">Catalog Usage Type</label>
                            <select id="edit-prod-type" name="type" class="w-full text-xs border border-gray-300 rounded-lg p-2 bg-white">
                                <option value="retail">Retail Merchandise Only</option>
                                <option value="backbar">Backbar Consumable Only</option>
                                <option value="both">Both Retail & Backbar</option>
                            </select>
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-gray-700 mb-1">Description</label>
                        <textarea id="edit-prod-desc" name="description" rows="2" class="w-full text-xs border border-gray-300 rounded-lg p-2"></textarea>
                    </div>
                </div>
            </div>

            <div class="pt-3 border-t border-gray-200 flex justify-end gap-2">
                <button type="button" onclick="window.closeModal('modal-edit-product')" class="btn-secondary text-xs">Cancel</button>
                <button type="submit" class="btn-primary text-xs">Update Product</button>
            </div>
        </form>
    </x-modal>

    <!-- ======================================================== -->
    <!-- MODAL: IMAGE ENLARGED PREVIEW                           -->
    <!-- ======================================================== -->
    <x-modal id="modal-image-preview" title="Product Photo Preview" maxWidth="max-w-md">
        <div class="p-2 text-center space-y-3">
            <div class="w-full h-72 rounded-xl bg-gray-50 border border-gray-200 overflow-hidden flex items-center justify-center shadow-inner">
                <img id="enlarged-image" src="" alt="Product Photo" class="w-full h-full object-contain">
            </div>
            <h4 id="enlarged-product-name" class="font-bold text-gray-900 text-sm"></h4>
            <div class="pt-2">
                <button type="button" onclick="window.closeModal('modal-image-preview')" class="btn-secondary text-xs">Close</button>
            </div>
        </div>
    </x-modal>

    <script>
        function handleImagePreview(input, previewId, clearBtnId) {
            const preview = document.getElementById(previewId);
            const clearBtn = document.getElementById(clearBtnId);
            if (input.files && input.files[0]) {
                const file = input.files[0];

                // Validate file size (max 5 MB)
                if (file.size > 5 * 1024 * 1024) {
                    alert('Selected image exceeds maximum allowed file size of 5 MB.');
                    input.value = '';
                    return;
                }

                const reader = new FileReader();
                reader.onload = function(e) {
                    preview.src = e.target.result;
                    if (clearBtn) clearBtn.classList.remove('hidden');
                };
                reader.readAsDataURL(file);
            }
        }

        function clearImagePreview(inputId, previewId, clearBtnId) {
            const input = document.getElementById(inputId);
            const preview = document.getElementById(previewId);
            const clearBtn = document.getElementById(clearBtnId);
            if (input) input.value = '';
            if (preview) preview.src = "{{ asset('images/product-placeholder.svg') }}";
            if (clearBtn) clearBtn.classList.add('hidden');
        }

        function previewImage(url, name) {
            document.getElementById('enlarged-image').src = url;
            document.getElementById('enlarged-product-name').innerText = name;
            window.openModal('modal-image-preview');
        }

        function openEditProductModal(product) {
            const form = document.getElementById('edit-product-form');
            form.action = `/inventory/products/${product.id}/update`;

            document.getElementById('edit-prod-name').value = product.name || '';
            document.getElementById('edit-prod-sku').value = product.sku || '';
            document.getElementById('edit-prod-cost').value = product.cost_price || 0;
            document.getElementById('edit-prod-price').value = product.retail_price || 0;
            document.getElementById('edit-prod-alert').value = product.reorder_level || 5;
            document.getElementById('edit-prod-desc').value = product.description || '';

            if (product.category_id) {
                document.getElementById('edit-prod-category').value = product.category_id;
            }
            if (product.type) {
                document.getElementById('edit-prod-type').value = product.type;
            }

            const imgPreview = document.getElementById('edit-image-preview');
            imgPreview.src = product.image_url || "{{ asset('images/product-placeholder.svg') }}";

            document.getElementById('edit-product-file').value = '';
            document.getElementById('edit-remove-image-checkbox').checked = false;
            document.getElementById('edit-image-clear').classList.add('hidden');

            window.openModal('modal-edit-product');
        }
    </script>
</x-layouts.app>
