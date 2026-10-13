<x-layouts.super-admin>
    <x-slot name="title">Platform Users Management</x-slot>

    <!-- Header Section -->
    <div class="mb-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-xl sm:text-2xl font-bold text-white tracking-tight flex items-center gap-2">
                <span>Platform Users Management</span>
                <span class="text-xs font-mono bg-slate-800 text-slate-300 border border-slate-700 px-2 py-0.5 rounded">{{ $users->count() }} Accounts</span>
            </h1>
            <p class="text-xs text-slate-400 mt-0.5">Platform Super Administrators, salon company users, and tenant-scoped security memberships</p>
        </div>

        <button type="button" onclick="document.getElementById('create-super-admin-modal').classList.remove('hidden')"
                class="text-xs font-bold px-3.5 py-2 rounded-lg bg-amber-500 hover:bg-amber-400 text-slate-950 transition-colors flex items-center gap-1.5 shadow-lg shadow-amber-500/10">
            <span>⚡</span> Create Platform Super Admin
        </button>
    </div>

    <!-- Filter Bar -->
    <div class="bg-slate-900 p-3.5 rounded-xl border border-slate-800 mb-6 flex flex-col sm:flex-row items-center justify-between gap-3 text-xs">
        <form method="GET" action="{{ route('super-admin.users') }}" class="flex items-center gap-2 w-full sm:w-auto">
            <input type="text" name="search" value="{{ request('search') }}" placeholder="Search user name or email..."
                   class="bg-slate-950 border border-slate-800 rounded-lg px-3 py-1.5 text-white placeholder-slate-500 focus:outline-none focus:border-amber-500 w-64">

            <select name="filter" class="bg-slate-950 border border-slate-800 rounded-lg px-3 py-1.5 text-slate-300">
                <option value="">All Account Types</option>
                <option value="super_admins" {{ request('filter') === 'super_admins' ? 'selected' : '' }}>Platform Super Admins</option>
                <option value="company_users" {{ request('filter') === 'company_users' ? 'selected' : '' }}>Company Tenant Users</option>
            </select>

            <button type="submit" class="px-3 py-1.5 rounded-lg bg-slate-800 hover:bg-slate-700 text-white font-medium">Filter</button>
            @if(request('search') || request('filter'))
                <a href="{{ route('super-admin.users') }}" class="px-2 py-1.5 text-slate-400 hover:text-white">Clear</a>
            @endif
        </form>

        <div class="text-[11px] text-slate-400">
            <span>Privilege Scopes: <strong class="text-amber-400">Platform Super Admin</strong> vs <strong class="text-slate-300">Tenant-Scoped Users</strong></span>
        </div>
    </div>

    <!-- Users Table -->
    <div class="bg-slate-900 rounded-xl border border-slate-800 overflow-hidden shadow-xl">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-950/80 border-b border-slate-800 text-slate-400 uppercase text-[10px] font-semibold tracking-wider">
                    <tr>
                        <th class="px-5 py-3.5">User</th>
                        <th class="px-5 py-3.5">Account Authority</th>
                        <th class="px-5 py-3.5">Associated Company / Tenants</th>
                        <th class="px-5 py-3.5">Created Date</th>
                        <th class="px-5 py-3.5">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-800 text-slate-300">
                    @forelse($users as $u)
                        <tr class="hover:bg-slate-800/40 transition-colors">
                            <td class="px-5 py-3.5 whitespace-nowrap">
                                <div class="flex items-center gap-3">
                                    <div class="w-8 h-8 rounded-full {{ $u->is_super_admin ? 'bg-amber-500 text-slate-950 font-bold' : 'bg-slate-800 text-slate-200' }} text-xs flex items-center justify-center shrink-0">
                                        {{ strtoupper(substr($u->name, 0, 2)) }}
                                    </div>
                                    <div>
                                        <div class="font-bold text-white">{{ $u->name }}</div>
                                        <div class="font-mono text-[11px] text-slate-400">{{ $u->email }}</div>
                                    </div>
                                </div>
                            </td>

                            <td class="px-5 py-3.5 whitespace-nowrap">
                                @if($u->is_super_admin)
                                    <span class="px-2 py-0.5 rounded text-[10px] font-bold font-mono bg-amber-500/20 text-amber-300 border border-amber-500/30">
                                        ⚡ PLATFORM SUPER ADMIN
                                    </span>
                                @else
                                    <span class="px-2 py-0.5 rounded text-[10px] font-medium bg-slate-800 text-slate-300 border border-slate-700">
                                        Tenant Member
                                    </span>
                                @endif
                            </td>

                            <td class="px-5 py-3.5">
                                @if($u->is_super_admin)
                                    <span class="text-amber-400/90 text-[11px] italic">Global access across all tenants</span>
                                @else
                                    <div class="flex flex-wrap gap-1">
                                        @forelse($u->tenants as $ten)
                                            <span class="px-1.5 py-0.5 rounded bg-slate-800 text-slate-300 text-[10px]">
                                                {{ $ten->business_name }}
                                                @if($ten->pivot->is_owner)
                                                    <span class="text-amber-400 font-bold text-[9px]">(Owner)</span>
                                                @endif
                                            </span>
                                        @empty
                                            <span class="text-slate-500 italic text-[11px]">No tenant membership</span>
                                        @endforelse
                                    </div>
                                @endif
                            </td>

                            <td class="px-5 py-3.5 whitespace-nowrap font-mono text-[11px] text-slate-400">
                                {{ $u->created_at->format('Y-m-d') }}
                            </td>

                            <td class="px-5 py-3.5 whitespace-nowrap">
                                <span class="px-2 py-0.5 rounded text-[10px] font-bold font-mono {{ $u->status === 'active' ? 'bg-emerald-500/20 text-emerald-300' : 'bg-rose-500/20 text-rose-300' }}">
                                    {{ ucfirst($u->status) }}
                                </span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-5 py-8 text-center text-slate-500 text-xs">No users found.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- Modal: Create Super Admin -->
    <div id="create-super-admin-modal" class="fixed inset-0 z-50 bg-black/70 backdrop-blur-xs flex items-center justify-center p-4 hidden">
        <div class="bg-slate-900 border border-slate-800 rounded-xl p-6 max-w-md w-full shadow-2xl text-xs">
            <div class="flex items-center justify-between pb-3 border-b border-slate-800 mb-4">
                <h3 class="font-bold text-white text-sm flex items-center gap-2">
                    <span>⚡</span> Provision Platform Super Admin
                </h3>
                <button type="button" onclick="document.getElementById('create-super-admin-modal').classList.add('hidden')" class="text-slate-400 hover:text-white text-base">&times;</button>
            </div>

            <form method="POST" action="{{ route('super-admin.users.store-super-admin') }}" class="space-y-4">
                @csrf

                <div>
                    <label class="block text-slate-400 mb-1 font-medium">Administrator Full Name <span class="text-rose-400">*</span></label>
                    <input type="text" name="name" required placeholder="e.g. Master Administrator"
                           class="w-full bg-slate-950 border border-slate-800 rounded-lg px-3 py-2 text-white focus:outline-none focus:border-amber-500">
                </div>

                <div>
                    <label class="block text-slate-400 mb-1 font-medium">Super Admin Email <span class="text-rose-400">*</span></label>
                    <input type="email" name="email" required placeholder="admin@salonflow.internal"
                           class="w-full bg-slate-950 border border-slate-800 rounded-lg px-3 py-2 text-white focus:outline-none focus:border-amber-500">
                </div>

                <div>
                    <label class="block text-slate-400 mb-1 font-medium">Phone</label>
                    <input type="text" name="phone" placeholder="+1 (555) 000-0001"
                           class="w-full bg-slate-950 border border-slate-800 rounded-lg px-3 py-2 text-white focus:outline-none focus:border-amber-500">
                </div>

                <div>
                    <label class="block text-slate-400 mb-1 font-medium">Secure Password (min 8 chars) <span class="text-rose-400">*</span></label>
                    <input type="password" name="password" required minlength="8"
                           class="w-full bg-slate-950 border border-slate-800 rounded-lg px-3 py-2 text-white focus:outline-none focus:border-amber-500">
                </div>

                <div class="pt-3 border-t border-slate-800 flex justify-end gap-2">
                    <button type="button" onclick="document.getElementById('create-super-admin-modal').classList.add('hidden')" class="px-3 py-1.5 rounded bg-slate-800 text-slate-300">
                        Cancel
                    </button>
                    <button type="submit" class="px-3.5 py-1.5 rounded bg-amber-500 hover:bg-amber-400 text-slate-950 font-bold">
                        Create Super Admin
                    </button>
                </div>
            </form>
        </div>
    </div>
</x-layouts.super-admin>
