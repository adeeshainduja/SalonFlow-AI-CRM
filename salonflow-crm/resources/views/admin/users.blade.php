<x-layouts.app :currentTenant="$currentTenant" :currentBranch="$currentBranch">
    <x-slot name="title">System Users & Access</x-slot>

    <x-page-header title="System Users & Credentials" subtitle="Manage salon administrative accounts, stylist logins, role bindings, and branch assignments">
        <x-slot name="actions">
            <button type="button" onclick="window.openModal('create-user-modal')" class="btn-primary text-xs flex items-center gap-1.5">
                <x-icon name="user-plus" class="w-3.5 h-3.5" /> Create User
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
                            <td class="px-5 py-3.5 whitespace-nowrap text-right space-x-1.5">
                                <button type="button" onclick="openEditUserModal({{ json_encode($u) }})" class="btn-secondary text-[11px] px-2 py-1">
                                    Edit
                                </button>
                                @if(!$u['is_super_admin'])
                                    <button type="button" onclick="openResetPasswordModal({{ json_encode($u) }})" class="btn-secondary text-[11px] px-2 py-1" title="Reset password for this user">
                                        Reset Password
                                    </button>
                                @endif
                                @if(!$u['is_owner'] && !$u['is_super_admin'] && $u['id'] !== auth()->id())
                                    <form method="POST" action="{{ route('admin.users.toggle-status', $u['id']) }}" class="inline"
                                          onsubmit="return confirm('{{ ($u['raw_status'] ?? 'active') === 'active' ? 'Deactivate' : 'Activate' }} user {{ $u['name'] }}?');">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="px-2 py-1 text-[11px] rounded border {{ ($u['raw_status'] ?? 'active') === 'active' ? 'border-amber-200 text-amber-700 hover:bg-amber-50' : 'border-emerald-200 text-emerald-600 hover:bg-emerald-50' }} font-medium">
                                            {{ ($u['raw_status'] ?? 'active') === 'active' ? 'Deactivate' : 'Activate' }}
                                        </button>
                                    </form>
                                    <form method="POST" action="{{ route('admin.users.destroy', $u['id']) }}" class="inline"
                                          onsubmit="return confirm('Remove user {{ $u['name'] }} from this company? All activity logs and transactions will be preserved.');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="px-2 py-1 text-[11px] rounded border border-rose-200 text-rose-600 hover:bg-rose-50 font-medium">
                                            Remove
                                        </button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <!-- Create User Modal -->
    <x-modal id="create-user-modal" title="Create Company User" maxWidth="max-w-lg" subtitle="Create user login account with immediate email and password credentials">
        <form method="POST" action="{{ route('admin.users.store') }}" class="space-y-3.5 text-xs">
            @csrf
            <div>
                <label class="block font-semibold text-gray-900 mb-1">Full Legal Name <span class="text-rose-500">*</span></label>
                <input type="text" name="name" placeholder="e.g. Liam Walker" class="w-full text-xs border border-gray-300 rounded-lg p-2 text-gray-900 focus:outline-none focus:ring-1 focus:ring-[#161E54]" required>
            </div>

            <div>
                <label class="block font-semibold text-gray-900 mb-1">Email Address <span class="text-rose-500">*</span></label>
                <input type="email" name="email" placeholder="liam@saloncompany.com" class="w-full text-xs border border-gray-300 rounded-lg p-2 text-gray-900 focus:outline-none focus:ring-1 focus:ring-[#161E54]" required>
                <span class="text-[11px] text-gray-500 mt-0.5 block">Used for authentication at /login.</span>
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block font-semibold text-gray-900 mb-1">Phone Number</label>
                    <input type="text" name="phone" placeholder="+1 (555) 000-0000" class="w-full text-xs border border-gray-300 rounded-lg p-2 text-gray-900 focus:outline-none focus:ring-1 focus:ring-[#161E54]">
                </div>

                <div>
                    <label class="block font-semibold text-gray-900 mb-1">Account Status <span class="text-rose-500">*</span></label>
                    <select name="status" required class="w-full text-xs border border-gray-300 rounded-lg p-2 text-gray-900 focus:outline-none focus:ring-1 focus:ring-[#161E54]">
                        <option value="active">Active (Can log in immediately)</option>
                        <option value="inactive">Inactive (Suspended)</option>
                    </select>
                </div>
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block font-semibold text-gray-900 mb-1">Company Role <span class="text-rose-500">*</span></label>
                    <select name="role_id" required class="w-full text-xs border border-gray-300 rounded-lg p-2 text-gray-900 focus:outline-none focus:ring-1 focus:ring-[#161E54]">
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
                    <label class="block font-semibold text-gray-900 mb-1">Assigned Branch</label>
                    <select name="branch_id" class="w-full text-xs border border-gray-300 rounded-lg p-2 text-gray-900 focus:outline-none focus:ring-1 focus:ring-[#161E54]">
                        <option value="">All Branches</option>
                        @if(isset($availableBranches))
                            @foreach($availableBranches as $br)
                                <option value="{{ $br->id }}">{{ $br->name }}</option>
                            @endforeach
                        @endif
                    </select>
                </div>
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block font-semibold text-gray-900 mb-1">Password <span class="text-rose-500">*</span></label>
                    <div class="relative">
                        <input type="password"
                               id="user_create_password"
                               name="password"
                               required
                               minlength="8"
                               placeholder="Min 8 characters"
                               class="w-full pr-10 text-xs border border-gray-300 rounded-lg p-2 text-gray-900 focus:outline-none focus:ring-1 focus:ring-[#161E54]">
                        <button type="button"
                                onclick="const inp = document.getElementById('user_create_password'); inp.type = inp.type === 'password' ? 'text' : 'password'; this.innerText = inp.type === 'password' ? 'Show' : 'Hide';"
                                class="absolute right-2.5 top-1/2 -translate-y-1/2 text-gray-400 hover:text-gray-700 text-xs font-semibold focus:outline-none cursor-pointer">
                            Show
                        </button>
                    </div>
                </div>

                <div>
                    <label class="block font-semibold text-gray-900 mb-1">Confirm Password <span class="text-rose-500">*</span></label>
                    <div class="relative">
                        <input type="password"
                               id="user_create_password_confirm"
                               name="password_confirmation"
                               required
                               minlength="8"
                               placeholder="Re-type password"
                               class="w-full pr-10 text-xs border border-gray-300 rounded-lg p-2 text-gray-900 focus:outline-none focus:ring-1 focus:ring-[#161E54]">
                        <button type="button"
                                onclick="const inp = document.getElementById('user_create_password_confirm'); inp.type = inp.type === 'password' ? 'text' : 'password'; this.innerText = inp.type === 'password' ? 'Show' : 'Hide';"
                                class="absolute right-2.5 top-1/2 -translate-y-1/2 text-gray-400 hover:text-gray-700 text-xs font-semibold focus:outline-none cursor-pointer">
                            Show
                        </button>
                    </div>
                </div>
            </div>

            <div class="p-2.5 bg-emerald-50 border border-emerald-200 rounded-lg text-[11px] text-emerald-800">
                <span>🛡️ <strong>Instant Login:</strong> The new user will be able to log in immediately with their email and password at <code class="font-mono bg-white px-1 py-0.5 rounded border border-emerald-200">/login</code>.</span>
            </div>

            <div class="pt-2 flex justify-end gap-2 border-t border-gray-100">
                <button type="button" onclick="window.closeModal('create-user-modal')" class="btn-secondary text-xs">Cancel</button>
                <button type="submit" class="btn-primary text-xs">Save User</button>
            </div>
        </form>
    </x-modal>

    <!-- Reset Password Modal -->
    <x-modal id="reset-password-modal" title="Reset User Password" maxWidth="max-w-md" subtitle="Assign a new secure password for this user">
        <form id="reset-password-form" method="POST" class="space-y-3.5 text-xs">
            @csrf
            <div>
                <label class="block font-semibold text-gray-700 mb-1">User Account</label>
                <input type="text" id="reset-password-username" disabled class="w-full text-xs border border-gray-200 bg-gray-50 rounded-lg p-2 text-gray-600 font-medium">
            </div>

            <div>
                <label class="block font-semibold text-gray-900 mb-1">New Password <span class="text-rose-500">*</span></label>
                <div class="relative">
                    <input type="password"
                           id="reset_pwd_val"
                           name="password"
                           required
                           minlength="8"
                           placeholder="Minimum 8 characters"
                           class="w-full pr-10 text-xs border border-gray-300 rounded-lg p-2 text-gray-900 focus:outline-none focus:ring-1 focus:ring-[#161E54]">
                    <button type="button"
                            onclick="const inp = document.getElementById('reset_pwd_val'); inp.type = inp.type === 'password' ? 'text' : 'password'; this.innerText = inp.type === 'password' ? 'Show' : 'Hide';"
                            class="absolute right-2.5 top-1/2 -translate-y-1/2 text-gray-400 hover:text-gray-700 text-xs font-semibold focus:outline-none cursor-pointer">
                        Show
                    </button>
                </div>
            </div>

            <div>
                <label class="block font-semibold text-gray-900 mb-1">Confirm New Password <span class="text-rose-500">*</span></label>
                <div class="relative">
                    <input type="password"
                           id="reset_pwd_confirm_val"
                           name="password_confirmation"
                           required
                           minlength="8"
                           placeholder="Confirm new password"
                           class="w-full pr-10 text-xs border border-gray-300 rounded-lg p-2 text-gray-900 focus:outline-none focus:ring-1 focus:ring-[#161E54]">
                    <button type="button"
                            onclick="const inp = document.getElementById('reset_pwd_confirm_val'); inp.type = inp.type === 'password' ? 'text' : 'password'; this.innerText = inp.type === 'password' ? 'Show' : 'Hide';"
                            class="absolute right-2.5 top-1/2 -translate-y-1/2 text-gray-400 hover:text-gray-700 text-xs font-semibold focus:outline-none cursor-pointer">
                        Show
                    </button>
                </div>
            </div>

            <div class="pt-2 flex justify-end gap-2 border-t border-gray-100">
                <button type="button" onclick="window.closeModal('reset-password-modal')" class="btn-secondary text-xs">Cancel</button>
                <button type="submit" class="btn-primary text-xs">Update Password</button>
            </div>
        </form>
    </x-modal>

    <!-- Edit User Modal -->
    <x-modal id="edit-user-modal" title="Edit Company User" maxWidth="max-w-md" subtitle="Update user role assignment, branch location and account status">
        <form id="edit-user-form" method="POST" class="space-y-3">
            @csrf
            @method('PUT')
            <div>
                <label class="block text-xs font-semibold text-gray-700 mb-1">Full Legal Name <span class="text-rose-500">*</span></label>
                <input type="text" id="edit-user-name" name="name" class="w-full text-xs border border-gray-300 rounded-lg p-2" required>
            </div>
            <div>
                <label class="block text-xs font-semibold text-gray-700 mb-1">Email Address</label>
                <input type="email" id="edit-user-email" disabled class="w-full text-xs border border-gray-200 bg-gray-50 rounded-lg p-2 text-gray-500">
            </div>
            <div>
                <label class="block text-xs font-semibold text-gray-700 mb-1">Phone Number</label>
                <input type="text" id="edit-user-phone" name="phone" placeholder="+1 (555) 000-0000" class="w-full text-xs border border-gray-300 rounded-lg p-2">
            </div>
            <div class="grid grid-cols-2 gap-2">
                <div>
                    <label class="block text-xs font-semibold text-gray-700 mb-1">Company Role <span class="text-rose-500">*</span></label>
                    <select id="edit-user-role" name="role_id" required class="w-full text-xs border border-gray-300 rounded-lg p-2">
                        @if(isset($availableRoles) && $availableRoles->isNotEmpty())
                            @foreach($availableRoles as $r)
                                <option value="{{ $r->id }}">{{ $r->display_name ?: $r->name }}</option>
                            @endforeach
                        @endif
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-700 mb-1">Assigned Branch</label>
                    <select id="edit-user-branch" name="branch_id" class="w-full text-xs border border-gray-300 rounded-lg p-2">
                        <option value="">All Branches</option>
                        @if(isset($availableBranches))
                            @foreach($availableBranches as $br)
                                <option value="{{ $br->id }}">{{ $br->name }}</option>
                            @endforeach
                        @endif
                    </select>
                </div>
            </div>
            <div>
                <label class="block text-xs font-semibold text-gray-700 mb-1">Account Status <span class="text-rose-500">*</span></label>
                <select id="edit-user-status" name="status" required class="w-full text-xs border border-gray-300 rounded-lg p-2">
                    <option value="active">Active</option>
                    <option value="inactive">Inactive</option>
                </select>
            </div>
            <div class="pt-2 flex justify-end gap-2 border-t border-gray-100">
                <button type="button" onclick="window.closeModal('edit-user-modal')" class="btn-secondary text-xs">Cancel</button>
                <button type="submit" class="btn-primary text-xs">Update User</button>
            </div>
        </form>
    </x-modal>

    @push('scripts')
    <script>
        function openEditUserModal(u) {
            document.getElementById('edit-user-form').action = `/admin/users/${u.id}`;
            document.getElementById('edit-user-name').value = u.name || '';
            document.getElementById('edit-user-email').value = u.email || '';
            document.getElementById('edit-user-phone').value = u.phone || '';
            if (u.role_id) {
                document.getElementById('edit-user-role').value = u.role_id;
            }
            if (u.branch_id) {
                document.getElementById('edit-user-branch').value = u.branch_id;
            } else {
                document.getElementById('edit-user-branch').value = '';
            }
            document.getElementById('edit-user-status').value = u.raw_status || 'active';
            window.openModal('edit-user-modal');
        }

        function openResetPasswordModal(u) {
            document.getElementById('reset-password-form').action = `/admin/users/${u.id}/reset-password`;
            document.getElementById('reset-password-username').value = `${u.name} (${u.email})`;
            document.getElementById('reset_pwd_val').value = '';
            document.getElementById('reset_pwd_confirm_val').value = '';
            window.openModal('reset-password-modal');
        }
    </script>
    @endpush
</x-layouts.app>
