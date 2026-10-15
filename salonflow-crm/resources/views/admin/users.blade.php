<x-layouts.app :currentTenant="$currentTenant" :currentBranch="$currentBranch">
    <x-slot name="title">System Users & Access</x-slot>

    <x-page-header title="System Users & Credentials"
                   :subtitle="!empty($isAllCompanies) ? 'Platform workspace overview of administrative accounts, role bindings, and branch assignments across all companies' : 'Manage salon administrative accounts, stylist logins, role bindings, and branch assignments for ' . ($currentTenant['name'] ?? 'Company')">
        <x-slot name="actions">
            <button type="button" onclick="openCreateUserModal()" class="btn-primary text-xs flex items-center gap-1.5 shadow-xs">
                <x-icon name="user-plus" class="w-3.5 h-3.5" />
                <span>Create User</span>
            </button>
        </x-slot>
    </x-page-header>

    @if(session('success'))
        <div class="mb-4 p-3 bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs rounded-xl flex items-center justify-between shadow-2xs">
            <span class="flex items-center gap-2">
                <span>✓</span>
                <span>{{ session('success') }}</span>
            </span>
            <button type="button" onclick="this.parentElement.remove()" class="text-emerald-500 hover:text-emerald-800 font-bold">✕</button>
        </div>
    @endif

    @if(session('error'))
        <div class="mb-4 p-3 bg-rose-50 border border-rose-200 text-rose-800 text-xs rounded-xl flex items-center justify-between shadow-2xs">
            <span class="flex items-center gap-2">
                <span>⚠️</span>
                <span>{{ session('error') }}</span>
            </span>
            <button type="button" onclick="this.parentElement.remove()" class="text-rose-500 hover:text-rose-800 font-bold">✕</button>
        </div>
    @endif

    @if($errors->any())
        <div class="mb-4 p-3.5 bg-rose-50 border border-rose-200 text-rose-800 text-xs rounded-xl shadow-2xs">
            <div class="font-bold flex items-center gap-1.5 mb-1 text-rose-900">
                <span>⚠️</span> Please correct the following errors:
            </div>
            <ul class="list-disc pl-5 space-y-0.5">
                @foreach($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif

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

    <!-- Search & Filter Controls -->
    <div class="salon-card p-3.5 mb-5 bg-white border border-gray-200 rounded-xl shadow-2xs">
        <form method="GET" action="{{ route('admin.users') }}" class="flex flex-wrap items-center justify-between gap-3 text-xs">
            <div class="flex flex-wrap items-center gap-2.5 flex-1 min-w-[280px]">
                <!-- Search Box -->
                <div class="relative flex-1 min-w-[180px] max-w-sm">
                    <input type="text"
                           name="search"
                           value="{{ request('search') }}"
                           placeholder="Search user name, email, phone..."
                           class="w-full bg-gray-50 border border-gray-200 rounded-lg pl-8 pr-3 py-1.5 text-xs text-gray-900 placeholder-gray-400 focus:outline-none focus:ring-1 focus:ring-navy focus:bg-white transition-all">
                    <span class="absolute left-2.5 top-1/2 -translate-y-1/2 text-gray-400">
                        <x-icon name="search" class="w-3.5 h-3.5" />
                    </span>
                </div>

                <!-- Company Filter (Only in All Companies Mode) -->
                @if(!empty($isAllCompanies))
                    <select name="filter_tenant_id" class="bg-gray-50 border border-gray-200 rounded-lg px-2.5 py-1.5 text-xs text-gray-700 focus:outline-none focus:ring-1 focus:ring-navy focus:bg-white max-w-[210px] truncate">
                        <option value="">🏛️ All Companies ({{ $totalCount ?? count($users) }})</option>
                        @foreach($allCompanies as $comp)
                            <option value="{{ $comp->id }}" {{ request('filter_tenant_id') == $comp->id ? 'selected' : '' }}>
                                🏛️ {{ $comp->business_name }}
                                @if(isset($companyCounts[$comp->id]))
                                    ({{ $companyCounts[$comp->id] }})
                                @endif
                            </option>
                        @endforeach
                    </select>
                @endif

                <!-- Role Filter -->
                <select name="role_id" class="bg-gray-50 border border-gray-200 rounded-lg px-2.5 py-1.5 text-xs text-gray-700 focus:outline-none focus:ring-1 focus:ring-navy focus:bg-white max-w-[170px] truncate">
                    <option value="">All Assigned Roles</option>
                    @foreach($availableRoles as $r)
                        <option value="{{ $r->id }}" {{ request('role_id') == $r->id ? 'selected' : '' }}>
                            {{ $r->display_name ?: $r->name }}
                        </option>
                    @endforeach
                </select>

                <!-- Status Filter -->
                <select name="status" class="bg-gray-50 border border-gray-200 rounded-lg px-2.5 py-1.5 text-xs text-gray-700 focus:outline-none focus:ring-1 focus:ring-navy focus:bg-white">
                    <option value="">All Statuses</option>
                    <option value="active" {{ request('status') === 'active' ? 'selected' : '' }}>Active</option>
                    <option value="inactive" {{ request('status') === 'inactive' ? 'selected' : '' }}>Inactive</option>
                </select>

                <!-- Filter & Reset Buttons -->
                <button type="submit" class="btn-primary text-xs py-1.5 px-3">Filter</button>
                @if(request()->hasAny(['search', 'filter_tenant_id', 'role_id', 'status', 'account_type']))
                    <a href="{{ route('admin.users') }}" class="btn-secondary text-xs py-1.5 px-2.5">Clear</a>
                @endif
            </div>

            <!-- Scope Counter Badge -->
            <div class="text-[11px] text-gray-500 shrink-0">
                <span>Showing <strong class="text-gray-900">{{ count($users) }}</strong> {{ !empty($isAllCompanies) ? 'user accounts across all companies' : 'company team accounts' }}</span>
            </div>
        </form>
    </div>

    <!-- Users Table -->
    <div class="salon-card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-gray-50/75 border-b border-gray-200 text-gray-500 uppercase tracking-wider font-semibold text-[11px]">
                    <tr>
                        <th class="px-5 py-3.5">User</th>
                        @if(!empty($isAllCompanies))
                            <th class="px-5 py-3.5">Company</th>
                        @endif
                        <th class="px-5 py-3.5">Assigned Role</th>
                        <th class="px-5 py-3.5">Branch Location</th>
                        <th class="px-5 py-3.5">Last Active</th>
                        <th class="px-5 py-3.5">Status</th>
                        <th class="px-5 py-3.5 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 text-gray-700">
                    @forelse($users as $u)
                        <tr class="hover:bg-gray-50/75 transition-colors">
                            <!-- User Column -->
                            <td class="px-5 py-3.5 whitespace-nowrap">
                                <div class="flex items-center gap-2.5">
                                    <div class="w-8 h-8 rounded-full {{ $u['is_super_admin'] ? 'bg-[#161E54] text-white font-bold' : 'bg-navy text-white font-bold' }} text-xs flex items-center justify-center shrink-0">
                                        {{ $u['avatar'] }}
                                    </div>
                                    <div>
                                        <div class="flex items-center gap-1.5">
                                            <p class="font-bold text-gray-900">{{ $u['name'] }}</p>
                                            @if(!empty($u['is_owner']))
                                                <span class="text-[9px] font-bold font-mono px-1 py-0.2 rounded bg-amber-100 text-amber-800">OWNER</span>
                                            @endif
                                            @if(!empty($u['is_super_admin']))
                                                <span class="text-[9px] font-bold font-mono px-1 py-0.2 rounded bg-indigo-100 text-indigo-800">SUPER ADMIN</span>
                                            @endif
                                        </div>
                                        <p class="text-[11px] text-gray-400 font-mono">{{ $u['email'] }}</p>
                                    </div>
                                </div>
                            </td>

                            <!-- Company Column (in All Companies Mode) -->
                            @if(!empty($isAllCompanies))
                                <td class="px-5 py-3.5 whitespace-nowrap">
                                    @if(!empty($u['tenant_id']))
                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded text-[11px] font-semibold bg-gray-100 text-gray-800 border border-gray-200">
                                            🏛️ {{ $u['company_name'] }}
                                        </span>
                                    @else
                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded text-[11px] font-mono text-gray-500 bg-gray-50 border border-gray-200">
                                            ⚡ {{ $u['company_name'] }}
                                        </span>
                                    @endif
                                </td>
                            @endif

                            <!-- Assigned Role Column -->
                            <td class="px-5 py-3.5 whitespace-nowrap">
                                <span class="bg-indigo-50 text-indigo-700 font-semibold px-2 py-0.5 rounded border border-indigo-200 text-[11px]">
                                    {{ $u['role'] }}
                                </span>
                            </td>

                            <!-- Branch Location Column -->
                            <td class="px-5 py-3.5 whitespace-nowrap text-gray-600">
                                <span class="flex items-center gap-1">
                                    <span>📍</span>
                                    <span>{{ $u['branch'] }}</span>
                                </span>
                            </td>

                            <!-- Last Active Column -->
                            <td class="px-5 py-3.5 whitespace-nowrap font-mono text-gray-500 text-[11px]">
                                {{ $u['last_active'] }}
                            </td>

                            <!-- Status Column -->
                            <td class="px-5 py-3.5 whitespace-nowrap">
                                <x-status-badge :status="$u['status']" />
                            </td>

                            <!-- Actions Column -->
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
                                    <form method="POST" action="{{ route('admin.users.toggle-status', ['user' => $u['id'], 'tenant_id' => $u['tenant_id']]) }}" class="inline"
                                          onsubmit="return confirm('{{ ($u['raw_status'] ?? 'active') === 'active' ? 'Deactivate' : 'Activate' }} user {{ $u['name'] }} in {{ $u['company_name'] }}?');">
                                        @csrf
                                        @method('PATCH')
                                        <input type="hidden" name="tenant_id" value="{{ $u['tenant_id'] }}">
                                        <button type="submit" class="px-2 py-1 text-[11px] rounded border {{ ($u['raw_status'] ?? 'active') === 'active' ? 'border-amber-200 text-amber-700 hover:bg-amber-50' : 'border-emerald-200 text-emerald-600 hover:bg-emerald-50' }} font-medium">
                                            {{ ($u['raw_status'] ?? 'active') === 'active' ? 'Deactivate' : 'Activate' }}
                                        </button>
                                    </form>
                                    <form method="POST" action="{{ route('admin.users.destroy', ['user' => $u['id'], 'tenant_id' => $u['tenant_id']]) }}" class="inline"
                                          onsubmit="return confirm('Remove user {{ $u['name'] }} from {{ $u['company_name'] }}? All activity logs and transactions will be preserved.');">
                                        @csrf
                                        @method('DELETE')
                                        <input type="hidden" name="tenant_id" value="{{ $u['tenant_id'] }}">
                                        <button type="submit" class="px-2 py-1 text-[11px] rounded border border-rose-200 text-rose-600 hover:bg-rose-50 font-medium">
                                            Remove
                                        </button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ !empty($isAllCompanies) ? 7 : 6 }}" class="py-12 text-center text-gray-400 text-xs">
                                <div class="flex flex-col items-center justify-center gap-2">
                                    <span class="text-2xl">👥</span>
                                    <p class="font-medium text-gray-600">No users found matching your search or filters.</p>
                                    <p class="text-[11px] text-gray-400">Try adjusting your filters or search keywords.</p>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- Create User Modal -->
    <x-modal id="create-user-modal" title="Create Company User" maxWidth="max-w-lg" subtitle="Create user login account with immediate email and password credentials">
        <form method="POST" action="{{ route('admin.users.store') }}" class="space-y-3.5 text-xs">
            @csrf

            <!-- Target Company Selector in All Companies Mode -->
            @if(!empty($isAllCompanies))
                <div>
                    <label class="block font-semibold text-gray-900 mb-1">Target Company <span class="text-rose-500">*</span></label>
                    <select id="create-user-tenant" name="tenant_id" required class="w-full text-xs border border-gray-300 rounded-lg p-2 text-gray-900 focus:outline-none focus:ring-1 focus:ring-[#161E54]" onchange="onCompanySelectForCreate(this.value)">
                        <option value="">Select Target Company...</option>
                        @foreach($allCompanies as $comp)
                            <option value="{{ $comp->id }}">🏛️ {{ $comp->business_name }}</option>
                        @endforeach
                    </select>
                    <span class="text-[11px] text-gray-500 mt-0.5 block">Select the salon company where this user account will be granted access.</span>
                </div>
            @endif

            <div>
                <label class="block font-semibold text-gray-900 mb-1">Full Legal Name <span class="text-rose-500">*</span></label>
                <input type="text" name="name" placeholder="e.g. Liam Walker" class="w-full text-xs border border-gray-300 rounded-lg p-2 text-gray-900 focus:outline-none focus:ring-1 focus:ring-[#161E54]" required>
            </div>

            <div>
                <label class="block font-semibold text-gray-900 mb-1">Email Address <span class="text-rose-500">*</span></label>
                <input type="email" name="email" placeholder="liam@saloncompany.com" class="w-full text-xs border border-gray-300 rounded-lg p-2 text-gray-900 focus:outline-none focus:ring-1 focus:ring-[#161E54]" required>
                <span class="text-[11px] text-gray-500 mt-0.5 block">Used for authentication at /login. If account exists in another company, company membership will be attached.</span>
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block font-semibold text-gray-900 mb-1">Phone Number</label>
                    <input type="text" name="phone" placeholder="+94 77 000 0000" class="w-full text-xs border border-gray-300 rounded-lg p-2 text-gray-900 focus:outline-none focus:ring-1 focus:ring-[#161E54]">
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
                    <select id="create-user-role" name="role_id" required class="w-full text-xs border border-gray-300 rounded-lg p-2 text-gray-900 focus:outline-none focus:ring-1 focus:ring-[#161E54]">
                        @if(isset($availableRoles) && $availableRoles->isNotEmpty())
                            @foreach($availableRoles as $r)
                                <option value="{{ $r->id }}">{{ $r->display_name ?: $r->name }}</option>
                            @endforeach
                        @else
                            <option value="">Select Company First...</option>
                        @endif
                    </select>
                </div>

                <div>
                    <label class="block font-semibold text-gray-900 mb-1">Assigned Branch</label>
                    <select id="create-user-branch" name="branch_id" class="w-full text-xs border border-gray-300 rounded-lg p-2 text-gray-900 focus:outline-none focus:ring-1 focus:ring-[#161E54]">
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
            <input type="hidden" name="tenant_id" id="reset-password-tenant-id">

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
            <input type="hidden" name="tenant_id" id="edit-user-tenant-id">

            <div id="edit-user-company-badge-container" class="p-2.5 bg-gray-50 border border-gray-200 rounded-lg text-xs font-medium text-gray-700 flex items-center justify-between">
                <span>Company:</span>
                <strong id="edit-user-company-badge" class="font-bold text-[#161E54]"></strong>
            </div>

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
                <input type="text" id="edit-user-phone" name="phone" placeholder="+94 77 000 0000" class="w-full text-xs border border-gray-300 rounded-lg p-2">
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
        const companiesBundle = @json($companiesData ?? []);
        const isAllCompaniesMode = {{ !empty($isAllCompanies) ? 'true' : 'false' }};

        function openCreateUserModal() {
            if (isAllCompaniesMode) {
                const tenantSelect = document.getElementById('create-user-tenant');
                if (tenantSelect && tenantSelect.value) {
                    onCompanySelectForCreate(tenantSelect.value);
                } else {
                    // reset roles and branches
                    document.getElementById('create-user-role').innerHTML = '<option value="">Select Company First...</option>';
                    document.getElementById('create-user-branch').innerHTML = '<option value="">All Branches</option>';
                }
            }
            window.openModal('create-user-modal');
        }

        function onCompanySelectForCreate(tenantId) {
            const roleSelect = document.getElementById('create-user-role');
            const branchSelect = document.getElementById('create-user-branch');

            if (!tenantId || !companiesBundle[tenantId]) {
                roleSelect.innerHTML = '<option value="">Select Company First...</option>';
                branchSelect.innerHTML = '<option value="">All Branches</option>';
                return;
            }

            const comp = companiesBundle[tenantId];

            // Populate roles
            let roleHtml = '';
            if (comp.roles && comp.roles.length > 0) {
                comp.roles.forEach(r => {
                    roleHtml += `<option value="${r.id}">${r.name}</option>`;
                });
            } else {
                roleHtml = '<option value="2">Branch Manager</option><option value="3">Senior Stylist</option><option value="4">Receptionist</option>';
            }
            roleSelect.innerHTML = roleHtml;

            // Populate branches
            let branchHtml = '<option value="">All Branches</option>';
            if (comp.branches && comp.branches.length > 0) {
                comp.branches.forEach(b => {
                    branchHtml += `<option value="${b.id}">${b.name}</option>`;
                });
            }
            branchSelect.innerHTML = branchHtml;
        }

        function openEditUserModal(u) {
            document.getElementById('edit-user-form').action = `/admin/users/${u.id}?tenant_id=${u.tenant_id || ''}`;
            document.getElementById('edit-user-tenant-id').value = u.tenant_id || '';
            document.getElementById('edit-user-name').value = u.name || '';
            document.getElementById('edit-user-email').value = u.email || '';
            document.getElementById('edit-user-phone').value = u.phone || '';

            const companyBadgeContainer = document.getElementById('edit-user-company-badge-container');
            const companyBadge = document.getElementById('edit-user-company-badge');
            if (u.company_name) {
                companyBadge.innerText = u.company_name;
                companyBadgeContainer.style.display = 'flex';
            } else {
                companyBadgeContainer.style.display = 'none';
            }

            // Populate company specific roles and branches if in bundle
            const roleSelect = document.getElementById('edit-user-role');
            const branchSelect = document.getElementById('edit-user-branch');

            if (u.tenant_id && companiesBundle[u.tenant_id]) {
                const comp = companiesBundle[u.tenant_id];

                let roleHtml = '';
                if (comp.roles && comp.roles.length > 0) {
                    comp.roles.forEach(r => {
                        const sel = (u.role_id && r.id == u.role_id) ? 'selected' : '';
                        roleHtml += `<option value="${r.id}" ${sel}>${r.name}</option>`;
                    });
                }
                roleSelect.innerHTML = roleHtml;

                let branchHtml = '<option value="">All Branches</option>';
                if (comp.branches && comp.branches.length > 0) {
                    comp.branches.forEach(b => {
                        const sel = (u.branch_id && b.id == u.branch_id) ? 'selected' : '';
                        branchHtml += `<option value="${b.id}" ${sel}>${b.name}</option>`;
                    });
                }
                branchSelect.innerHTML = branchHtml;
            } else {
                if (u.role_id) {
                    roleSelect.value = u.role_id;
                }
                if (u.branch_id) {
                    branchSelect.value = u.branch_id;
                } else {
                    branchSelect.value = '';
                }
            }

            document.getElementById('edit-user-status').value = u.raw_status || 'active';
            window.openModal('edit-user-modal');
        }

        function openResetPasswordModal(u) {
            document.getElementById('reset-password-form').action = `/admin/users/${u.id}/reset-password?tenant_id=${u.tenant_id || ''}`;
            document.getElementById('reset-password-tenant-id').value = u.tenant_id || '';
            document.getElementById('reset-password-username').value = `${u.name} (${u.email}) [${u.company_name || 'System'}]`;
            document.getElementById('reset_pwd_val').value = '';
            document.getElementById('reset_pwd_confirm_val').value = '';
            window.openModal('reset-password-modal');
        }
    </script>
    @endpush
</x-layouts.app>
