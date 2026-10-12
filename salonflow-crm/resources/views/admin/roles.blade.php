<x-layouts.app :currentTenant="$currentTenant" :currentBranch="$currentBranch">
    <x-slot name="title">Roles & Access Control Matrix</x-slot>

    <x-page-header title="Roles & Permission Matrix" subtitle="Fine-grained RBAC permissions for managers, stylists, colorists, and front desk cashiers">
        <x-slot name="actions">
            <button type="button" onclick="window.showToast('Role permissions matrix saved successfully!', 'success')" class="btn-primary text-xs">
                Save Permission Matrix
            </button>
        </x-slot>
    </x-page-header>

    <!-- Role Definitions Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
        @foreach($roles as $r)
            <div class="salon-card p-4">
                <div class="flex items-center justify-between mb-1">
                    <span class="text-xs font-bold text-gray-900">{{ $r['name'] }}</span>
                    <span class="text-[10px] font-mono text-gray-500">{{ $r['users_count'] }} users</span>
                </div>
                <p class="text-[11px] text-gray-500 mt-1 leading-snug">{{ $r['description'] }}</p>
            </div>
        @endforeach
    </div>

    <!-- Fine-Grained Permission Matrix Grid -->
    <div class="salon-card overflow-hidden">
        <div class="p-4 border-b border-gray-200">
            <h3 class="text-xs font-bold text-gray-700 uppercase tracking-wider">Module Security & Capability Grid</h3>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-gray-50/75 border-b border-gray-200 text-gray-500 uppercase tracking-wider font-semibold text-[11px]">
                    <tr>
                        <th class="px-5 py-3.5">Module Function</th>
                        <th class="px-5 py-3.5 text-center">Salon Owner</th>
                        <th class="px-5 py-3.5 text-center">Branch Manager</th>
                        <th class="px-5 py-3.5 text-center">Senior Stylist</th>
                        <th class="px-5 py-3.5 text-center">Front Desk</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 text-gray-700">
                    @foreach($modules as $moduleName => $perms)
                        <tr class="bg-gray-50/40 font-bold text-gray-900">
                            <td colspan="5" class="px-5 py-2 text-[11px] uppercase tracking-wider bg-gray-100/60 text-navy">
                                {{ $moduleName }}
                            </td>
                        </tr>
                        @foreach($perms as $p)
                            <tr class="hover:bg-gray-50/50">
                                <td class="px-5 py-2.5 font-mono text-[11px] text-gray-600 pl-8">
                                    {{ str_replace('_', ' ', $p) }}
                                </td>
                                <td class="px-5 py-2.5 text-center">
                                    <input type="checkbox" checked disabled class="rounded text-navy">
                                </td>
                                <td class="px-5 py-2.5 text-center">
                                    <input type="checkbox" checked class="rounded text-navy">
                                </td>
                                <td class="px-5 py-2.5 text-center">
                                    <input type="checkbox" {{ in_array($p, ['view', 'create', 'view_loyalty', 'view_all']) ? 'checked' : '' }} class="rounded text-navy">
                                </td>
                                <td class="px-5 py-2.5 text-center">
                                    <input type="checkbox" {{ in_array($p, ['view', 'create_sale', 'apply_discount', 'create', 'reschedule']) ? 'checked' : '' }} class="rounded text-navy">
                                </td>
                            </tr>
                        @endforeach
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</x-layouts.app>
