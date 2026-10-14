<x-layouts.app :currentTenant="$currentTenant" :currentBranch="$currentBranch">
    <x-slot name="title">Income Categories</x-slot>

    <x-page-header title="Income Categories" subtitle="Manage revenue streams and income classifications for {{ $currentTenant['name'] }}">
        <x-slot name="actions">
            <a href="{{ route('finance.incomes.index') }}" class="btn-secondary text-xs">
                ← Back to Incomes
            </a>
            <button type="button" onclick="window.openModal('modal-add-category')" class="btn-primary text-xs">
                <x-icon name="plus" class="w-3.5 h-3.5" /> Add Category
            </button>
        </x-slot>
    </x-page-header>

    @if(session('success'))
        <div class="mb-4 p-3 bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs rounded-lg flex items-center justify-between">
            <span>{{ session('success') }}</span>
            <button type="button" onclick="this.parentElement.remove()" class="text-emerald-500 hover:text-emerald-800">✕</button>
        </div>
    @endif

    <div class="salon-card overflow-hidden">
        <table class="w-full text-left text-xs">
            <thead class="bg-gray-50/75 border-b border-gray-200 text-gray-500 uppercase tracking-wider font-semibold text-[11px]">
                <tr>
                    <th class="px-5 py-3.5">Category Name</th>
                    <th class="px-5 py-3.5">Description</th>
                    <th class="px-5 py-3.5">Type</th>
                    <th class="px-5 py-3.5 text-center">Linked Incomes</th>
                    <th class="px-5 py-3.5 text-right">Status</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100 text-gray-700">
                @foreach($categories as $cat)
                    <tr class="hover:bg-gray-50/75 transition-colors">
                        <td class="px-5 py-3.5 font-bold text-gray-900">
                            {{ $cat->name }}
                        </td>
                        <td class="px-5 py-3.5 text-gray-500">
                            {{ $cat->description ?: 'Standard category' }}
                        </td>
                        <td class="px-5 py-3.5 whitespace-nowrap">
                            @if($cat->is_system)
                                <span class="bg-indigo-50 text-indigo-700 border border-indigo-200 px-2 py-0.5 rounded text-[10px] font-semibold">
                                    System Locked
                                </span>
                            @else
                                <span class="bg-gray-100 text-gray-600 border border-gray-200 px-2 py-0.5 rounded text-[10px]">
                                    Custom
                                </span>
                            @endif
                        </td>
                        <td class="px-5 py-3.5 whitespace-nowrap text-center font-mono font-semibold">
                            {{ $cat->incomes_count ?? 0 }}
                        </td>
                        <td class="px-5 py-3.5 whitespace-nowrap text-right">
                            <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-emerald-50 text-emerald-800 border border-emerald-300">
                                {{ $cat->status }}
                            </span>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <x-modal id="modal-add-category" title="New Income Category" maxWidth="max-w-md" subtitle="Create category for revenue tracking">
        <form method="POST" action="{{ route('finance.incomes.categories.store') }}" class="space-y-4">
            @csrf
            <div>
                <label class="block text-xs font-semibold text-gray-700 mb-1">Category Name *</label>
                <input type="text" name="name" required placeholder="e.g. Workshop Fees, Brand Partnerships" class="input-field text-xs w-full">
            </div>
            <div>
                <label class="block text-xs font-semibold text-gray-700 mb-1">Description</label>
                <textarea name="description" rows="3" placeholder="Brief note on when this category is used..." class="input-field text-xs w-full"></textarea>
            </div>
            <div class="pt-2 flex items-center justify-end gap-2">
                <button type="button" onclick="window.closeModal('modal-add-category')" class="btn-secondary text-xs">Cancel</button>
                <button type="submit" class="btn-primary text-xs">Save Category</button>
            </div>
        </form>
    </x-modal>
</x-layouts.app>
