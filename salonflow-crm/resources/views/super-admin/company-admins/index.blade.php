<x-layouts.app>
    <x-slot name="title">Company Administrators</x-slot>

    <!-- Page Header -->
    <x-page-header title="Company Administrators" subtitle="Manage salon owners, issue single-use setup links, and control company administrator memberships" :breadcrumbs="['Administration' => null, 'Company Administrators' => null]">
        <x-slot name="actions">
            @if($companies->isNotEmpty())
                <button type="button" onclick="window.openModal('create-admin-modal')" class="btn-primary text-xs flex items-center gap-1.5 shadow-xs">
                    <x-icon name="plus" class="w-3.5 h-3.5" />
                    <span>Create Company Administrator</span>
                </button>
                @if($admins->isNotEmpty())
                    <button type="button" onclick="window.openModal('assign-admin-modal')" class="btn-secondary text-xs flex items-center gap-1.5">
                        <x-icon name="users" class="w-3.5 h-3.5" />
                        <span>Assign Existing</span>
                    </button>
                @endif
            @else
                <a href="{{ route('super-admin.companies.create') }}" class="btn-primary text-xs flex items-center gap-1.5">
                    <x-icon name="plus" class="w-3.5 h-3.5" />
                    <span>Create Company First</span>
                </a>
            @endif
        </x-slot>
    </x-page-header>

    @if(session('success'))
        <div class="mb-6 p-3.5 bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs rounded-xl flex items-center justify-between">
            <div class="flex items-center gap-2">
                <span class="font-bold">✓</span>
                <span>{{ session('success') }}</span>
            </div>
            <button type="button" onclick="this.parentElement.remove()" class="text-emerald-500 hover:text-emerald-800">✕</button>
        </div>
    @endif

    @if(session('invitation_url'))
        <div class="mb-6 p-4 bg-indigo-50 border border-indigo-200 rounded-xl text-xs text-indigo-900 shadow-xs">
            <div class="flex items-center justify-between mb-2">
                <div class="font-bold text-sm text-[#161E54] flex items-center gap-1.5">
                    <x-icon name="sparkles" class="w-4 h-4 text-indigo-600" />
                    <span>Single-Use Password Invitation Generated</span>
                </div>
                <span class="text-[10px] bg-indigo-100 text-indigo-800 px-2 py-0.5 rounded font-mono font-semibold">Active Token</span>
            </div>
            <p class="text-gray-600 mb-2.5">
                Send this link to the company administrator. They will use it to set their initial account password:
            </p>
            <div class="flex items-center gap-2">
                <input type="text"
                       id="invite-link-copy-box"
                       readonly
                       value="{{ session('invitation_url') }}"
                       class="w-full bg-white border border-indigo-200 rounded-lg px-3 py-2 text-xs font-mono text-gray-800 select-all focus:outline-none">
                <button type="button"
                        onclick="navigator.clipboard.writeText(document.getElementById('invite-link-copy-box').value); window.showToast('Invitation link copied to clipboard!', 'success');"
                        class="btn-primary text-xs py-2 px-3.5 shrink-0">
                    Copy Link
                </button>
            </div>
        </div>
    @endif

    <!-- Company Admins Table -->
    <div class="salon-card overflow-hidden bg-white border border-gray-200 rounded-xl">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-gray-50/75 border-b border-gray-200 text-gray-500 uppercase tracking-wider font-semibold text-[11px]">
                    <tr>
                        <th class="px-5 py-3.5">Administrator</th>
                        <th class="px-5 py-3.5">Contact Details</th>
                        <th class="px-5 py-3.5">Assigned Company</th>
                        <th class="px-5 py-3.5">Account Status</th>
                        <th class="px-5 py-3.5 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 text-gray-700">
                    @forelse($admins as $adm)
                        <tr class="hover:bg-gray-50/75 transition-colors">
                            <td class="px-5 py-3.5 whitespace-nowrap">
                                <div class="flex items-center gap-3">
                                    <div class="w-8 h-8 rounded-full bg-navy/10 text-navy font-bold text-xs flex items-center justify-center shrink-0">
                                        {{ strtoupper(substr($adm->name, 0, 2)) }}
                                    </div>
                                    <div>
                                        <div class="font-bold text-gray-900">{{ $adm->name }}</div>
                                        <span class="text-[10px] text-gray-400 font-mono">Company Administrator</span>
                                    </div>
                                </div>
                            </td>

                            <td class="px-5 py-3.5 whitespace-nowrap">
                                <div class="font-mono text-gray-900">{{ $adm->email }}</div>
                                <div class="text-[11px] text-gray-400">{{ $adm->phone ?: 'No phone provided' }}</div>
                            </td>

                            <td class="px-5 py-3.5">
                                <div class="flex flex-wrap gap-1.5">
                                    @foreach($adm->tenants as $ten)
                                        <a href="{{ route('super-admin.companies.show', $ten) }}"
                                           class="inline-flex items-center gap-1 px-2 py-0.5 rounded bg-gray-100 text-gray-800 hover:text-navy hover:bg-gray-200 border border-gray-200 text-[11px]">
                                            <span>🏛️</span>
                                            <span>{{ $ten->business_name }}</span>
                                        </a>
                                    @endforeach
                                </div>
                            </td>

                            <td class="px-5 py-3.5 whitespace-nowrap">
                                <x-status-badge :status="$adm->status" />
                            </td>

                            <td class="px-5 py-3.5 whitespace-nowrap text-right space-x-1.5">
                                <form method="POST" action="{{ route('super-admin.company-admins.regenerate-invite', $adm) }}" class="inline-block">
                                    @csrf
                                    <button type="submit" class="btn-secondary text-[11px] py-1 px-2.5">
                                        Re-issue Setup Link
                                    </button>
                                </form>
                                @if($adm->tenants->isNotEmpty())
                                    <a href="{{ route('super-admin.impersonate', $adm->tenants->first()) }}"
                                       class="btn-primary text-[11px] py-1 px-2.5 inline-flex items-center gap-1"
                                       title="Access salon workspace">
                                        <span>Enter Workspace</span>
                                        <x-icon name="external-link" class="w-3 h-3" />
                                    </a>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="py-12 text-center text-gray-500">
                                <div class="max-w-sm mx-auto">
                                    <x-icon name="staff" class="w-10 h-10 text-gray-400 mx-auto mb-2 opacity-50" />
                                    <p class="font-bold text-gray-800 text-sm">No company administrators created yet</p>
                                    <p class="text-xs text-gray-500 mt-1">Company Admins are created during company provisioning or can be added manually here.</p>
                                    @if($companies->isNotEmpty())
                                        <div class="mt-4">
                                            <button type="button" onclick="window.openModal('create-admin-modal')" class="btn-primary text-xs py-2 px-4">
                                                Create Company Administrator
                                            </button>
                                        </div>
                                    @else
                                        <div class="mt-4">
                                            <a href="{{ route('super-admin.companies.create') }}" class="btn-primary text-xs py-2 px-4">
                                                Create Company First
                                            </a>
                                        </div>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- Modal 1: Create Company Admin -->
    <x-modal id="create-admin-modal" title="Create Company Administrator" maxWidth="max-w-lg" subtitle="Create administrator user account with immediate email and password login">
        <form method="POST" action="{{ route('super-admin.company-admins.store') }}" class="space-y-4 text-xs">
            @csrf
            <div>
                <label class="block font-semibold text-gray-900 mb-1">Full Name <span class="text-rose-500">*</span></label>
                <input type="text" name="name" required placeholder="e.g. Rachel Adams"
                       class="w-full px-3 py-2 bg-white border border-gray-300 rounded-lg text-gray-900 focus:outline-none focus:ring-1 focus:ring-navy focus:border-navy text-xs">
            </div>

            <div>
                <label class="block font-semibold text-gray-900 mb-1">Email Address <span class="text-rose-500">*</span></label>
                <input type="email" name="email" required placeholder="rachel@salonbusiness.com"
                       class="w-full px-3 py-2 bg-white border border-gray-300 rounded-lg text-gray-900 focus:outline-none focus:ring-1 focus:ring-navy focus:border-navy text-xs">
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block font-semibold text-gray-900 mb-1">Phone Number</label>
                    <input type="text" name="phone" placeholder="+1 (555) 234-5678"
                           class="w-full px-3 py-2 bg-white border border-gray-300 rounded-lg text-gray-900 focus:outline-none focus:ring-1 focus:ring-navy focus:border-navy text-xs">
                </div>

                <div>
                    <label class="block font-semibold text-gray-900 mb-1">Account Status <span class="text-rose-500">*</span></label>
                    <select name="status" required class="w-full px-3 py-2 bg-white border border-gray-300 rounded-lg text-gray-900 focus:outline-none focus:ring-1 focus:ring-navy focus:border-navy text-xs">
                        <option value="active">Active (Can log in immediately)</option>
                        <option value="inactive">Inactive</option>
                    </select>
                </div>
            </div>

            <div>
                <label class="block font-semibold text-gray-900 mb-1">Assign to Salon Company <span class="text-rose-500">*</span></label>
                <select name="tenant_id" required class="w-full px-3 py-2 bg-white border border-gray-300 rounded-lg text-gray-900 focus:outline-none focus:ring-1 focus:ring-navy focus:border-navy text-xs">
                    <option value="">Select salon company...</option>
                    @foreach($companies as $c)
                        <option value="{{ $c->id }}">{{ $c->business_name }} ({{ $c->name }})</option>
                    @endforeach
                </select>
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block font-semibold text-gray-900 mb-1">Password <span class="text-rose-500">*</span></label>
                    <div class="relative">
                        <input type="password"
                               id="modal_admin_pwd"
                               name="password"
                               required
                               minlength="8"
                               placeholder="Min 8 characters"
                               class="w-full pr-10 px-3 py-2 bg-white border border-gray-300 rounded-lg text-gray-900 focus:outline-none focus:ring-1 focus:ring-navy focus:border-navy text-xs">
                        <button type="button"
                                onclick="const inp = document.getElementById('modal_admin_pwd'); inp.type = inp.type === 'password' ? 'text' : 'password'; this.innerText = inp.type === 'password' ? 'Show' : 'Hide';"
                                class="absolute right-2.5 top-1/2 -translate-y-1/2 text-gray-400 hover:text-gray-700 text-xs font-semibold focus:outline-none cursor-pointer">
                            Show
                        </button>
                    </div>
                </div>

                <div>
                    <label class="block font-semibold text-gray-900 mb-1">Confirm Password <span class="text-rose-500">*</span></label>
                    <div class="relative">
                        <input type="password"
                               id="modal_admin_pwd_confirm"
                               name="password_confirmation"
                               required
                               minlength="8"
                               placeholder="Confirm password"
                               class="w-full pr-10 px-3 py-2 bg-white border border-gray-300 rounded-lg text-gray-900 focus:outline-none focus:ring-1 focus:ring-navy focus:border-navy text-xs">
                        <button type="button"
                                onclick="const inp = document.getElementById('modal_admin_pwd_confirm'); inp.type = inp.type === 'password' ? 'text' : 'password'; this.innerText = inp.type === 'password' ? 'Show' : 'Hide';"
                                class="absolute right-2.5 top-1/2 -translate-y-1/2 text-gray-400 hover:text-gray-700 text-xs font-semibold focus:outline-none cursor-pointer">
                            Show
                        </button>
                    </div>
                </div>
            </div>

            <div class="p-2.5 bg-emerald-50 border border-emerald-200 rounded-lg text-[11px] text-emerald-800">
                <span>🛡️ <strong>Instant Login:</strong> The newly created Company Administrator will be able to log in immediately using this email and password at <code class="font-mono bg-white px-1 py-0.5 rounded border border-emerald-200">/login</code>.</span>
            </div>

            <div class="flex items-center justify-end gap-2 pt-2">
                <button type="button" onclick="window.closeModal('create-admin-modal')" class="btn-secondary text-xs">Cancel</button>
                <button type="submit" class="btn-primary text-xs">Create Administrator Account</button>
            </div>
        </form>
    </x-modal>

    <!-- Modal 2: Assign Existing Admin -->
    <x-modal id="assign-admin-modal" title="Assign Admin to Company" maxWidth="max-w-md" subtitle="Link an existing user account to a company workspace">
        <form method="POST" action="{{ route('super-admin.company-admins.assign') }}" class="space-y-4 text-xs">
            @csrf
            <div>
                <label class="block font-semibold text-gray-900 mb-1">Select Administrator <span class="text-rose-500">*</span></label>
                <select name="user_id" required class="w-full px-3 py-2 bg-white border border-gray-300 rounded-lg text-gray-900 focus:outline-none focus:ring-1 focus:ring-navy focus:border-navy text-xs">
                    <option value="">Choose user...</option>
                    @foreach($admins as $adm)
                        <option value="{{ $adm->id }}">{{ $adm->name }} ({{ $adm->email }})</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block font-semibold text-gray-900 mb-1">Select Company to Assign <span class="text-rose-500">*</span></label>
                <select name="tenant_id" required class="w-full px-3 py-2 bg-white border border-gray-300 rounded-lg text-gray-900 focus:outline-none focus:ring-1 focus:ring-navy focus:border-navy text-xs">
                    <option value="">Choose salon company...</option>
                    @foreach($companies as $c)
                        <option value="{{ $c->id }}">{{ $c->business_name }} ({{ $c->name }})</option>
                    @endforeach
                </select>
            </div>

            <div class="flex items-center justify-end gap-2 pt-2">
                <button type="button" onclick="window.closeModal('assign-admin-modal')" class="btn-secondary text-xs">Cancel</button>
                <button type="submit" class="btn-primary text-xs">Confirm Assignment</button>
            </div>
        </form>
    </x-modal>
</x-layouts.app>
