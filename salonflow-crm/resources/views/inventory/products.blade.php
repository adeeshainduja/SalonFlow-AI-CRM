<x-layouts.app :currentTenant="$currentTenant" :currentBranch="$currentBranch">
    <x-slot name="title">Retail & Professional Products</x-slot>

    <x-page-header title="Product Catalog & SKUs" subtitle="Manage retail merchandise, backbar professional supplies, wholesale cost, and retail pricing">
        <x-slot name="actions">
            <button type="button" onclick="window.exportTableToCSV('products-table', 'product-catalog.csv')" class="btn-secondary text-xs">
                <x-icon name="download" class="w-3.5 h-3.5" /> Export Catalog
            </button>
            <button type="button" onclick="window.openModal('quick-modal-product')" class="btn-primary text-xs">
                <x-icon name="plus" class="w-3.5 h-3.5" /> Add Product
            </button>
        </x-slot>
    </x-page-header>

    <div class="salon-card overflow-hidden">
        <div class="overflow-x-auto">
            <table id="products-table" class="w-full text-left text-xs">
                <thead class="bg-gray-50/75 border-b border-gray-200 text-gray-500 uppercase tracking-wider font-semibold text-[11px]">
                    <tr>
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
                    @foreach($products as $p)
                        @php
                            $margin = $p['retail_price'] > 0 ? round((($p['retail_price'] - $p['cost_price']) / $p['retail_price']) * 100) : 0;
                        @endphp
                        <tr class="hover:bg-gray-50/75 transition-colors">
                            <td class="px-5 py-3.5 whitespace-nowrap font-mono font-bold text-navy">
                                <div>{{ $p['sku'] }}</div>
                                <div class="text-[10px] text-gray-400 font-normal">{{ $p['barcode'] }}</div>
                            </td>
                            <td class="px-5 py-3.5 font-bold text-gray-900">
                                {{ $p['name'] }}
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap">
                                <span class="bg-gray-100 text-gray-700 px-2 py-0.5 rounded font-medium text-[11px] border border-gray-200">
                                    {{ $p['category'] }}
                                </span>
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap font-mono text-gray-500">
                                ${{ number_format($p['cost_price'], 2) }}
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap font-mono font-bold text-gray-900">
                                ${{ number_format($p['retail_price'], 2) }}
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
                                <button type="button" onclick="window.showToast('Product editor opened demo', 'info')" class="btn-secondary text-[11px] px-2 py-1">
                                    Edit
                                </button>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</x-layouts.app>
