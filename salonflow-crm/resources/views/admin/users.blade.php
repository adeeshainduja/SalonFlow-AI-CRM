<x-layouts.app :currentTenant="$currentTenant" :currentBranch="$currentBranch">
    <x-slot name="title">System Users & Access</x-slot>

    <x-page-header title="System Users & Credentials" subtitle="Manage salon administrative accounts, stylist logins, role bindings, and branch assignments">
        <x-slot name="actions">
            <button type="button" onclick="window.openModal('invite-user-modal')" class="btn-primary text-xs">
                <x-icon name="user-plus" class="w-3.5 h-3.5" /> Invite User
            </button>
        </x-slot>
    </x-page-header>

    <div class="salon-card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-gray-50/75 border-b border-gray-200 text-gray-500 uppercase tracking-wider font-semibold text-[11px]">
                    <tr>
                        <th class="px-5 py-3.5">User</th>
                        <th class="px-5 py-3.5">Assigned Role</th>
                        <th class="px-5 py-3.5">Branch Location</th>
                        <th class="px-5 py-3.5">Last Active</th>
                        <th class="px-5 py-3.5">Status</th>
                        <th class="px-5 py-3.5 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 text-gray-700">
                    @foreach($users as $u)
                        <tr class="hover:bg-gray-50/75 transition-colors">
                            <td class="px-5 py-3.5 whitespace-nowrap">
                                <div class="flex items-center gap-2.5">
                                    <div class="w-8 h-8 rounded-full bg-navy text-white font-bold text-xs flex items-center justify-center">
                                        {{ $u['avatar'] }}
                                    </div>
                                    <div>
                                        <p class="font-bold text-gray-900">{{ $u['name'] }}</p>
                                        <p class="text-[11px] text-gray-400">{{ $u['email'] }}</p>
                                    </div>
                                </div>
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap">
                                <span class="bg-indigo-50 text-indigo-700 font-semibold px-2 py-0.5 rounded border border-indigo-200 text-[11px]">
                                    {{ $u['role'] }}
                                </span>
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap text-gray-600">
                                {{ $u['branch'] }}
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap font-mono text-gray-500 text-[11px]">
                                {{ $u['last_active'] }}
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap">
                                <x-status-badge :status="$u['status']" />
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap text-right space-x-1">
                                <button type="button" onclick="window.showToast('User permissions modal demo', 'info')" class="btn-secondary text-[11px] px-2 py-1">
                                    Edit Access
                                </button>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <!-- Invite User Modal -->
    <x-modal id="invite-user-modal" title="Invite Salon User" maxWidth="max-w-md" subtitle="Send invitation link with assigned permission role">
        <form onsubmit="event.preventDefault(); window.closeModal('invite-user-modal'); window.showToast('Invitation email sent!', 'success');" class="space-y-3">
            <div>
                <label class="block text-xs font-semibold text-gray-700 mb-1">Full Name</label>
                <input type="text" placeholder="Full legal name" class="w-full text-xs border border-gray-300 rounded-lg p-2" required>
            </div>
            <div>
                <label class="block text-xs font-semibold text-gray-700 mb-1">Email Address</label>
                <input type="email" placeholder="user@salonalpha.fake" class="w-full text-xs border border-gray-300 rounded-lg p-2" required>
            </div>
            <div class="grid grid-cols-2 gap-2">
                <div>
                    <label class="block text-xs font-semibold text-gray-700 mb-1">Role</label>
                    <select class="w-full text-xs border border-gray-300 rounded-lg p-2">
                        <option>Branch Manager</option>
                        <option>Senior Stylist</option>
                        <option>Receptionist</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-700 mb-1">Branch</label>
                    <select class="w-full text-xs border border-gray-300 rounded-lg p-2">
                        <option>Alpha Downtown Flagship</option>
                        <option>Alpha Uptown Boutique</option>
                    </select>
                </div>
            </div>
            <div class="pt-2 flex justify-end gap-2">
                <button type="button" onclick="window.closeModal('invite-user-modal')" class="btn-secondary text-xs">Cancel</button>
                <button type="submit" class="btn-primary text-xs">Send Invite</button>
            </div>
        </form>
    </x-modal>
</x-layouts.app>
