<x-layouts.app :currentTenant="$currentTenant" :currentBranch="$currentBranch">
    <x-slot name="title">System Users & Access</x-slot>

    <x-page-header title="System Users & Credentials" subtitle="Manage salon administrative accounts, stylist logins, role bindings, and branch assignments">
        <x-slot name="actions">
            <button type="button" onclick="window.openModal('invite-user-modal')" class="btn-primary text-xs">
                <x-icon name="user-plus" class="w-3.5 h-3.5" /> Invite User
            </button>
        </x-slot>
    </x-page-header>

    @if(session('invitation_url'))
        <div class="mb-4 p-3.5 rounded-xl bg-indigo-50 border border-indigo-200 text-xs text-indigo-900 shadow-xs">
            <div class="font-bold flex items-center gap-1.5 mb-1">
                <span>⚡</span> Invitation Created for <span class="font-mono">{{ session('invited_email') }}</span>
            </div>
            <p class="text-gray-600 mb-2">Share this password setup link with the new team member:</p>
            <div class="flex items-center gap-2">
                <input type="text" id="company-invite-url" readonly value="{{ session('invitation_url') }}"
                       class="w-full bg-white border border-gray-300 rounded px-2.5 py-1.5 font-mono text-xs text-gray-800">
                <button type="button" onclick="navigator.clipboard.writeText(document.getElementById('company-invite-url').value); window.showToast('Invitation link copied!', 'success');"
                        class="btn-primary text-xs shrink-0">
                    Copy Link
                </button>
            </div>
        </div>
    @endif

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
                                        <div class="flex items-center gap-1.5">
                                            <p class="font-bold text-gray-900">{{ $u['name'] }}</p>
                                            @if(!empty($u['is_owner']))
                                                <span class="text-[9px] font-bold font-mono px-1 py-0.2 rounded bg-amber-100 text-amber-800">OWNER</span>
                                            @endif
                                        </div>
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
                                <button type="button" onclick="window.showToast('Permissions verified for {{ $u['name'] }}.', 'info')" class="btn-secondary text-[11px] px-2 py-1">
                                    Verified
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
        <form method="POST" action="{{ route('admin.users.store') }}" class="space-y-3">
            @csrf
            <div>
                <label class="block text-xs font-semibold text-gray-700 mb-1">Full Legal Name <span class="text-rose-500">*</span></label>
                <input type="text" name="name" placeholder="Full legal name" class="w-full text-xs border border-gray-300 rounded-lg p-2" required>
            </div>
            <div>
                <label class="block text-xs font-semibold text-gray-700 mb-1">Email Address <span class="text-rose-500">*</span></label>
                <input type="email" name="email" placeholder="user@company.com" class="w-full text-xs border border-gray-300 rounded-lg p-2" required>
            </div>
            <div>
                <label class="block text-xs font-semibold text-gray-700 mb-1">Phone Number</label>
                <input type="text" name="phone" placeholder="+1 (555) 000-0000" class="w-full text-xs border border-gray-300 rounded-lg p-2">
            </div>
            <div class="grid grid-cols-2 gap-2">
                <div>
                    <label class="block text-xs font-semibold text-gray-700 mb-1">Company Role <span class="text-rose-500">*</span></label>
                    <select name="role_id" required class="w-full text-xs border border-gray-300 rounded-lg p-2">
                        @if(isset($availableRoles) && $availableRoles->isNotEmpty())
                            @foreach($availableRoles as $r)
                                <option value="{{ $r->id }}">{{ $r->display_name ?: $r->name }}</option>
                            @endforeach
                        @else
                            <option value="2">Branch Manager</option>
                            <option value="3">Senior Stylist</option>
                            <option value="4">Receptionist</option>
                            <option value="5">Cashier</option>
                            <option value="6">Therapist</option>
                            <option value="7">Accountant</option>
                        @endif
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-700 mb-1">Assigned Branch</label>
                    <select name="branch_id" class="w-full text-xs border border-gray-300 rounded-lg p-2">
                        <option value="">All Branches</option>
                        @if(isset($availableBranches))
                            @foreach($availableBranches as $br)
                                <option value="{{ $br->id }}">{{ $br->name }}</option>
                            @endforeach
                        @endif
                    </select>
                </div>
            </div>
            <div class="pt-2 flex justify-end gap-2 border-t border-gray-100">
                <button type="button" onclick="window.closeModal('invite-user-modal')" class="btn-secondary text-xs">Cancel</button>
                <button type="submit" class="btn-primary text-xs">Send Invite & Create Account</button>
            </div>
        </form>
    </x-modal>
</x-layouts.app>
