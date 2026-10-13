<x-layouts.app>
    <x-slot name="title">Platform Users Management</x-slot>

    <!-- Page Header -->
    <x-page-header title="Platform Users" subtitle="Global Super Administrators, tenant users, and role permissions hierarchy" :breadcrumbs="['Administration' => null, 'Platform Users' => null]">
        <x-slot name="actions">
            <button type="button" onclick="window.openModal('create-super-admin-modal')" class="btn-primary text-xs flex items-center gap-1.5 shadow-xs">
                <x-icon name="plus" class="w-3.5 h-3.5" />
                <span>Create Platform Super Admin</span>
            </button>
        </x-slot>
    </x-page-header>

    @if(session('success'))
        <div class="mb-4 p-3 bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs rounded-lg flex items-center justify-between">
            <span>{{ session('success') }}</span>
            <button type="button" onclick="this.parentElement.remove()" class="text-emerald-500 hover:text-emerald-800">✕</button>
        </div>
    @endif

    <!-- Search & Filter Bar -->
    <div class="salon-card p-3.5 mb-6 bg-white border border-gray-200 rounded-xl flex flex-col sm:flex-row items-center justify-between gap-3 text-xs">
        <form method="GET" action="{{ route('super-admin.users') }}" class="flex items-center gap-2 w-full sm:w-auto">
            <input type="text"
                   name="search"
                   value="{{ request('search') }}"
                   placeholder="Search user name or email..."
                   class="bg-gray-50 border border-gray-200 rounded-lg px-3 py-1.5 text-xs text-gray-900 placeholder-gray-400 focus:outline-none focus:ring-1 focus:ring-navy focus:bg-white w-64">

            <select name="filter" class="bg-gray-50 border border-gray-200 rounded-lg px-3 py-1.5 text-xs text-gray-700 focus:outline-none focus:ring-1 focus:ring-navy focus:bg-white">
                <option value="">All Account Types</option>
                <option value="super_admins" {{ request('filter') === 'super_admins' ? 'selected' : '' }}>Platform Super Admins</option>
                <option value="company_users" {{ request('filter') === 'company_users' ? 'selected' : '' }}>Company Tenant Users</option>
            </select>

            <button type="submit" class="btn-primary text-xs py-1.5 px-3">Filter</button>
            @if(request('search') || request('filter'))
                <a href="{{ route('super-admin.users') }}" class="btn-secondary text-xs py-1.5 px-2.5">Clear</a>
            @endif
        </form>

        <div class="text-[11px] text-gray-500">
            <span>Showing <strong class="text-gray-900">{{ $users->count() }}</strong> system accounts</span>
        </div>
    </div>

    <!-- Users Table -->
    <div class="salon-card overflow-hidden bg-white border border-gray-200 rounded-xl">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-gray-50/75 border-b border-gray-200 text-gray-500 uppercase tracking-wider font-semibold text-[11px]">
                    <tr>
                        <th class="px-5 py-3.5">User</th>
                        <th class="px-5 py-3.5">Account Authority</th>
                        <th class="px-5 py-3.5">Associated Company / Tenants</th>
                        <th class="px-5 py-3.5">Created Date</th>
                        <th class="px-5 py-3.5">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 text-gray-700">
                    @forelse($users as $u)
                        <tr class="hover:bg-gray-50/75 transition-colors">
                            <td class="px-5 py-3.5 whitespace-nowrap">
                                <div class="flex items-center gap-3">
                                    <div class="w-8 h-8 rounded-full {{ $u->is_super_admin ? 'bg-[#161E54] text-white font-bold' : 'bg-gray-100 text-gray-700' }} text-xs flex items-center justify-center shrink-0">
                                        {{ strtoupper(substr($u->name, 0, 2)) }}
                                    </div>
                                    <div>
                                        <div class="font-bold text-gray-900">{{ $u->name }}</div>
                                        <div class="font-mono text-[11px] text-gray-400">{{ $u->email }}</div>
                                    </div>
                                </div>
                            </td>

                            <td class="px-5 py-3.5 whitespace-nowrap">
                                @if($u->is_super_admin)
                                    <span class="px-2 py-0.5 rounded text-[10px] font-bold font-mono bg-navy/10 text-navy border border-navy/20">
                                        ⚡ PLATFORM SUPER ADMIN
                                    </span>
                                @else
                                    <span class="px-2 py-0.5 rounded text-[10px] font-medium bg-gray-100 text-gray-700 border border-gray-200">
                                        Tenant Member
                                    </span>
                                @endif
                            </td>

                            <td class="px-5 py-3.5">
                                @if($u->is_super_admin)
                                    <span class="text-gray-400 italic text-[11px]">Global Platform Scope (All Tenants)</span>
                                @elseif($u->tenants->isNotEmpty())
                                    <div class="flex flex-wrap gap-1">
                                        @foreach($u->tenants as $ten)
                                            <span class="px-2 py-0.5 rounded bg-gray-100 text-gray-800 border border-gray-200 text-[11px]">
                                                {{ $ten->business_name }}
                                                @if($ten->pivot->is_owner)
                                                    <strong class="text-navy ml-0.5">(Owner)</strong>
                                                @endif
                                            </span>
                                        @endforeach
                                    </div>
                                @else
                                    <span class="text-gray-400 italic text-[11px]">None assigned</span>
                                @endif
                            </td>

                            <td class="px-5 py-3.5 whitespace-nowrap font-mono text-[11px] text-gray-500">
                                {{ $u->created_at->format('Y-m-d') }}
                            </td>

                            <td class="px-5 py-3.5 whitespace-nowrap">
                                <x-status-badge :status="$u->status" />
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="py-12 text-center text-gray-400 text-xs">
                                No users found matching specified criteria.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- Modal: Create Platform Super Admin -->
    <x-modal id="create-super-admin-modal" title="Create Platform Super Admin" maxWidth="max-w-md" subtitle="Provision high-privilege cross-tenant administrative account">
        <form method="POST" action="{{ route('super-admin.users.store-super-admin') }}" class="space-y-4 text-xs">
            @csrf
            <div>
                <label class="block font-semibold text-gray-900 mb-1">Full Name <span class="text-rose-500">*</span></label>
                <input type="text" name="name" required placeholder="Administrator Name"
                       class="w-full px-3 py-2 bg-white border border-gray-300 rounded-lg text-gray-900 focus:outline-none focus:ring-1 focus:ring-navy focus:border-navy text-xs">
            </div>

            <div>
                <label class="block font-semibold text-gray-900 mb-1">Official Email <span class="text-rose-500">*</span></label>
                <input type="email" name="email" required placeholder="admin@platform.com"
                       class="w-full px-3 py-2 bg-white border border-gray-300 rounded-lg text-gray-900 focus:outline-none focus:ring-1 focus:ring-navy focus:border-navy text-xs">
            </div>

            <div>
                <label class="block font-semibold text-gray-900 mb-1">Initial Password <span class="text-rose-500">*</span></label>
                <input type="password" name="password" required placeholder="••••••••••••"
                       class="w-full px-3 py-2 bg-white border border-gray-300 rounded-lg text-gray-900 focus:outline-none focus:ring-1 focus:ring-navy focus:border-navy text-xs">
                <span class="text-[11px] text-gray-500 mt-1 block">Account will require password reset on initial login.</span>
            </div>

            <div>
                <label class="block font-semibold text-gray-900 mb-1">Confirm Password <span class="text-rose-500">*</span></label>
                <input type="password" name="password_confirmation" required placeholder="••••••••••••"
                       class="w-full px-3 py-2 bg-white border border-gray-300 rounded-lg text-gray-900 focus:outline-none focus:ring-1 focus:ring-navy focus:border-navy text-xs">
            </div>

            <div class="flex items-center justify-end gap-2 pt-2">
                <button type="button" onclick="window.closeModal('create-super-admin-modal')" class="btn-secondary text-xs">Cancel</button>
                <button type="submit" class="btn-primary text-xs">Provision Super Admin</button>
            </div>
        </form>
    </x-modal>
</x-layouts.app>
