<x-layouts.app :currentTenant="$currentTenant" :currentBranch="$currentBranch">
    <x-slot name="title">Stylist Levels & Pricing Premiums</x-slot>

    <x-page-header title="Stylist Levels & Pricing Hierarchy" subtitle="Configure employee seniority tiers, default price premiums, and staff qualifications">
        <x-slot name="actions">
            <button type="button" onclick="window.openModal('create-level-modal')" class="btn-primary text-xs">
                <x-icon name="plus" class="w-3.5 h-3.5" /> Add Stylist Level
            </button>
        </x-slot>
    </x-page-header>

    <!-- Stylist Levels Cards Grid -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-6">
        @foreach($levels as $lvl)
            <div class="salon-card p-5 bg-white border border-gray-200 shadow-2xs flex flex-col justify-between">
                <div>
                    <div class="flex items-center justify-between mb-2">
                        <span class="text-[10px] font-mono uppercase bg-indigo-50 text-indigo-700 px-2 py-0.5 rounded font-bold border border-indigo-100">
                            {{ $lvl->code ?: 'TIER' }}
                        </span>
                        <span class="text-xs font-semibold {{ $lvl->is_active ? 'text-emerald-700' : 'text-gray-400' }}">
                            {{ $lvl->is_active ? 'Active' : 'Inactive' }}
                        </span>
                    </div>
                    <h3 class="text-base font-bold text-gray-900">{{ $lvl->name }}</h3>
                    <p class="text-xs text-gray-500 mt-1 line-clamp-2">{{ $lvl->description ?: 'Standard stylist seniority tier.' }}</p>
                </div>

                <div class="mt-4 pt-3 border-t border-gray-100 flex items-center justify-between">
                    <div>
                        <span class="text-[10px] uppercase font-semibold text-gray-400 block">Default Premium</span>
                        <span class="text-base font-bold text-navy font-mono">
                            +{{ $currentTenant['currency'] }}{{ number_format($lvl->default_premium, 2) }}
                        </span>
                    </div>
                    <span class="text-xs text-gray-500 font-medium bg-gray-50 px-2 py-1 rounded border border-gray-100">
                        {{ $lvl->staff_count }} staff assigned
                    </span>
                </div>
            </div>
        @endforeach
    </div>

    <!-- Staff Members & Assigned Levels Table -->
    <div class="salon-card overflow-hidden">
        <div class="p-4 border-b border-gray-100 flex items-center justify-between">
            <h3 class="text-xs font-bold text-gray-800 uppercase tracking-wider">Employee Seniority & Individual Overrides</h3>
            <span class="text-xs text-gray-400">{{ $staff->count() }} total team members</span>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-gray-50 border-b border-gray-200 text-gray-500 uppercase tracking-wider font-semibold text-[11px]">
                    <tr>
                        <th class="px-5 py-3.5">Stylist / Employee</th>
                        <th class="px-5 py-3.5">Assigned Level</th>
                        <th class="px-5 py-3.5">Level Premium</th>
                        <th class="px-5 py-3.5">Individual Premium Override</th>
                        <th class="px-5 py-3.5">Effective POS Premium</th>
                        <th class="px-5 py-3.5">Assigned Branches</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 text-gray-700">
                    @foreach($staff as $stf)
                        @php
                            $lvl = $stf->stylistLevel;
                            $effectivePremium = $stf->individual_premium > 0 ? $stf->individual_premium : ($lvl?->default_premium ?? 0.00);
                        @endphp
                        <tr class="hover:bg-gray-50/75 transition-colors">
                            <td class="px-5 py-3.5 font-bold text-gray-900 flex items-center gap-2.5">
                                <span class="w-7 h-7 rounded-full text-white flex items-center justify-center font-bold text-xs" style="background-color: {{ $stf->color_code ?: '#161E54' }};">
                                    {{ substr($stf->first_name, 0, 1) }}{{ substr($stf->last_name, 0, 1) }}
                                </span>
                                <div>
                                    <span>{{ $stf->full_name }}</span>
                                    <span class="text-[11px] text-gray-400 block font-normal">{{ $stf->email }}</span>
                                </div>
                            </td>
                            <td class="px-5 py-3.5">
                                <span class="text-xs font-semibold px-2 py-0.5 rounded bg-indigo-50 text-indigo-700 border border-indigo-200">
                                    {{ $lvl?->name ?? 'Standard' }}
                                </span>
                            </td>
                            <td class="px-5 py-3.5 font-mono text-gray-600">
                                +{{ $currentTenant['currency'] }}{{ number_format($lvl?->default_premium ?? 0, 2) }}
                            </td>
                            <td class="px-5 py-3.5 font-mono">
                                @if($stf->individual_premium > 0)
                                    <span class="text-amber-700 font-bold">+{{ $currentTenant['currency'] }}{{ number_format($stf->individual_premium, 2) }} (Override)</span>
                                @else
                                    <span class="text-gray-400">None (uses level)</span>
                                @endif
                            </td>
                            <td class="px-5 py-3.5 font-mono font-bold text-navy text-xs">
                                +{{ $currentTenant['currency'] }}{{ number_format($effectivePremium, 2) }}
                            </td>
                            <td class="px-5 py-3.5 text-gray-500 text-[11px]">
                                {{ $stf->branches->pluck('name')->join(', ') ?: 'All Locations' }}
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <!-- Create Stylist Level Modal -->
    <x-modal id="create-level-modal" title="Add Stylist Level" maxWidth="max-w-md" subtitle="Create employee seniority tier and default premium">
        <form action="{{ route('operations.stylist-levels.store') }}" method="POST" class="space-y-3 text-xs">
            @csrf
            <div>
                <label class="block font-semibold text-gray-700 mb-1">Level Name *</label>
                <input type="text" name="name" required placeholder="e.g. Master Stylist, Senior Stylist, Junior Stylist" class="w-full p-2 border border-gray-300 rounded-lg text-xs">
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block font-semibold text-gray-700 mb-1">Code / Slug</label>
                    <input type="text" name="code" placeholder="e.g. MASTER" class="w-full p-2 border border-gray-300 rounded-lg text-xs uppercase font-mono">
                </div>
                <div>
                    <label class="block font-semibold text-gray-700 mb-1">Default Premium ({{ $currentTenant['currency'] }}) *</label>
                    <input type="number" step="0.01" name="default_premium" required placeholder="30.00" class="w-full p-2 border border-gray-300 rounded-lg text-xs font-mono">
                </div>
            </div>
            <div>
                <label class="block font-semibold text-gray-700 mb-1">Description</label>
                <textarea name="description" rows="2" placeholder="Experience level, qualifications and client booking details..." class="w-full p-2 border border-gray-300 rounded-lg text-xs"></textarea>
            </div>
            <div class="pt-3 border-t border-gray-100 flex items-center justify-end gap-2">
                <button type="button" onclick="window.closeModal('create-level-modal')" class="btn-secondary text-xs">Cancel</button>
                <button type="submit" class="btn-primary text-xs">Save Stylist Level</button>
            </div>
        </form>
    </x-modal>
</x-layouts.app>
