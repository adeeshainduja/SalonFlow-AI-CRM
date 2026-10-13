<x-layouts.app :currentTenant="$currentTenant" :currentBranch="$currentBranch">
    <x-slot name="title">Roles & Access Control Matrix</x-slot>

    <x-page-header title="Roles & Permission Matrix" subtitle="Fine-grained RBAC permissions for managers, stylists, colorists, and front desk cashiers">
        <x-slot name="actions">
            <button type="button" onclick="window.openModal('create-custom-role-modal')" class="btn-primary text-xs">
                <span>➕</span> Create Custom Role
            </button>
        </x-slot>
    </x-page-header>

    @if(session('success'))
        <div class="mb-4 p-3 rounded-lg bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs">
            {{ session('success') }}
        </div>
    @endif

    <!-- Role Definitions Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
        @foreach($roles as $r)
            <div class="salon-card p-4">
                <div class="flex items-center justify-between mb-1">
                    <span class="text-xs font-bold text-gray-900">{{ $r['name'] }}</span>
                    <span class="text-[10px] font-mono text-gray-500">{{ $r['users_count'] }} users</span>
                </div>
                <p class="text-[11px] text-gray-500 mt-1 leading-snug">{{ $r['description'] }}</p>
                <div class="mt-2 pt-2 border-t border-gray-100 flex items-center justify-between text-[10px]">
                    <span class="font-mono text-gray-400">{{ $r['is_system'] ? 'System Template' : 'Tenant Custom' }}</span>
                </div>
            </div>
        @endforeach
    </div>

    <!-- Fine-Grained Permission Matrix Grid -->
    <div class="salon-card overflow-hidden">
        <div class="p-4 border-b border-gray-200 flex items-center justify-between">
            <h3 class="text-xs font-bold text-gray-700 uppercase tracking-wider">Module Security & Capability Grid</h3>
            <span class="text-[11px] text-gray-500">Configured for {{ $currentTenant['name'] }}</span>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-gray-50/75 border-b border-gray-200 text-gray-500 uppercase tracking-wider font-semibold text-[11px]">
                    <tr>
                        <th class="px-5 py-3.5">Module Function</th>
                        <th class="px-5 py-3.5 text-center">Salon Owner</th>
                        <th class="px-5 py-3.5 text-center">Branch Manager</th>
                        <th class="px-5 py-3.5 text-center">Senior Stylist</th>
                        <th class="px-5 py-3.5 text-center">Receptionist</th>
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
                                    {{ str_replace(['.', '_'], ' ', $p) }}
                                </td>
                                <td class="px-5 py-2.5 text-center">
                                    <input type="checkbox" checked disabled class="rounded text-navy">
                                </td>
                                <td class="px-5 py-2.5 text-center">
                                    <input type="checkbox" checked class="rounded text-navy">
                                </td>
                                <td class="px-5 py-2.5 text-center">
                                    <input type="checkbox" {{ in_array($p, ['view', 'create', 'view_loyalty', 'view_all', 'appointments.view', 'customers.view', 'services.view']) ? 'checked' : '' }} class="rounded text-navy">
                                </td>
                                <td class="px-5 py-2.5 text-center">
                                    <input type="checkbox" {{ in_array($p, ['view', 'create_sale', 'apply_discount', 'create', 'reschedule', 'pos.access', 'pos.checkout', 'appointments.view', 'appointments.create']) ? 'checked' : '' }} class="rounded text-navy">
                                </td>
                            </tr>
                        @endforeach
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <!-- Create Custom Role Modal -->
    <x-modal id="create-custom-role-modal" title="Create Custom Company Role" maxWidth="max-w-md" subtitle="Create tenant-scoped role with customized permissions">
        <form method="POST" action="{{ route('admin.roles.store') }}" class="space-y-3 text-xs">
            @csrf
            <div>
                <label class="block font-semibold text-gray-700 mb-1">Role Title <span class="text-rose-500">*</span></label>
                <input type="text" name="name" required placeholder="e.g. Lead Colorist & Educator"
                       class="w-full border border-gray-300 rounded-lg p-2 focus:ring-1 focus:ring-navy">
            </div>
            <div>
                <label class="block font-semibold text-gray-700 mb-1">Description</label>
                <input type="text" name="description" placeholder="Brief explanation of responsibilities"
                       class="w-full border border-gray-300 rounded-lg p-2 focus:ring-1 focus:ring-navy">
            </div>
            <div>
                <label class="block font-semibold text-gray-700 mb-1">Permissions to Grant</label>
                <div class="max-h-40 overflow-y-auto space-y-1.5 p-2 bg-gray-50 border border-gray-200 rounded-lg">
                    <label class="flex items-center gap-2">
                        <input type="checkbox" name="permissions[]" value="appointments.view" checked class="rounded text-navy">
                        <span>View Appointments</span>
                    </label>
                    <label class="flex items-center gap-2">
                        <input type="checkbox" name="permissions[]" value="appointments.create" checked class="rounded text-navy">
                        <span>Create Appointments</span>
                    </label>
                    <label class="flex items-center gap-2">
                        <input type="checkbox" name="permissions[]" value="customers.view" checked class="rounded text-navy">
                        <span>View Customer Profiles</span>
                    </label>
                    <label class="flex items-center gap-2">
                        <input type="checkbox" name="permissions[]" value="services.view" checked class="rounded text-navy">
                        <span>View Service Menu</span>
                    </label>
                    <label class="flex items-center gap-2">
                        <input type="checkbox" name="permissions[]" value="pos.access" class="rounded text-navy">
                        <span>Access POS Register</span>
                    </label>
                    <label class="flex items-center gap-2">
                        <input type="checkbox" name="permissions[]" value="inventory.view" class="rounded text-navy">
                        <span>View Inventory & Stock</span>
                    </label>
                </div>
            </div>
            <div class="pt-2 flex justify-end gap-2 border-t border-gray-100">
                <button type="button" onclick="window.closeModal('create-custom-role-modal')" class="btn-secondary text-xs">Cancel</button>
                <button type="submit" class="btn-primary text-xs">Create Role</button>
            </div>
        </form>
    </x-modal>
</x-layouts.app>
