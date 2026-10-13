<x-layouts.super-admin>
    <x-slot name="title">Company Administrators</x-slot>

    <!-- Header Section -->
    <div class="mb-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-xl sm:text-2xl font-bold text-white tracking-tight flex items-center gap-2">
                <span>Company Administrators Management</span>
                <span class="text-xs font-mono bg-amber-500/20 text-amber-300 border border-amber-500/30 px-2 py-0.5 rounded">{{ $admins->count() }} Admins</span>
            </h1>
            <p class="text-xs text-slate-400 mt-0.5">Manage salon owners, assign tenant responsibilities, and re-issue password setup links</p>
        </div>

        <button type="button" onclick="document.getElementById('assign-admin-modal').classList.remove('hidden')"
                class="text-xs font-bold px-3.5 py-2 rounded-lg bg-amber-500 hover:bg-amber-400 text-slate-950 transition-colors flex items-center gap-1.5 shadow-lg shadow-amber-500/10">
            <span>🔗</span> Assign Admin to Company
        </button>
    </div>

    <!-- Company Admins Table -->
    <div class="bg-slate-900 rounded-xl border border-slate-800 overflow-hidden shadow-xl">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-950/80 border-b border-slate-800 text-slate-400 uppercase text-[10px] font-semibold tracking-wider">
                    <tr>
                        <th class="px-5 py-3.5">Administrator</th>
                        <th class="px-5 py-3.5">Contact Details</th>
                        <th class="px-5 py-3.5">Assigned Company / Companies</th>
                        <th class="px-5 py-3.5">Account Status</th>
                        <th class="px-5 py-3.5 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-800 text-slate-300">
                    @forelse($admins as $adm)
                        <tr class="hover:bg-slate-800/40 transition-colors">
                            <td class="px-5 py-3.5 whitespace-nowrap">
                                <div class="flex items-center gap-3">
                                    <div class="w-8 h-8 rounded-full bg-amber-500 text-slate-950 font-bold text-xs flex items-center justify-center shrink-0">
                                        {{ strtoupper(substr($adm->name, 0, 2)) }}
                                    </div>
                                    <div>
                                        <div class="font-bold text-white">{{ $adm->name }}</div>
                                        <span class="text-[10px] text-amber-400 font-mono">Company Owner</span>
                                    </div>
                                </div>
                            </td>

                            <td class="px-5 py-3.5 whitespace-nowrap">
                                <div class="font-mono text-slate-200">{{ $adm->email }}</div>
                                <div class="text-[11px] text-slate-500">{{ $adm->phone ?: 'No phone' }}</div>
                            </td>

                            <td class="px-5 py-3.5">
                                <div class="flex flex-wrap gap-1.5">
                                    @foreach($adm->tenants as $ten)
                                        <a href="{{ route('super-admin.companies.show', $ten) }}"
                                           class="inline-flex items-center gap-1 px-2 py-0.5 rounded bg-slate-800 text-slate-200 hover:text-amber-300 border border-slate-700 text-[11px]">
                                            <span>🏛️</span>
                                            <span>{{ $ten->business_name }}</span>
                                        </a>
                                    @endforeach
                                </div>
                            </td>

                            <td class="px-5 py-3.5 whitespace-nowrap">
                                <span class="px-2 py-0.5 rounded text-[10px] font-bold font-mono {{ $adm->status === 'active' ? 'bg-emerald-500/20 text-emerald-300' : 'bg-rose-500/20 text-rose-300' }}">
                                    {{ ucfirst($adm->status) }}
                                </span>
                            </td>

                            <td class="px-5 py-3.5 whitespace-nowrap text-right space-x-1">
                                <form method="POST" action="{{ route('super-admin.company-admins.regenerate-invite', $adm) }}" class="inline-block">
                                    @csrf
                                    <button type="submit" class="px-2.5 py-1 rounded bg-slate-800 hover:bg-slate-700 text-slate-200 border border-slate-700 text-[11px]">
                                        Generate Setup Link
                                    </button>
                                </form>

                                @if($adm->tenants->isNotEmpty())
                                    <a href="{{ route('super-admin.impersonate', $adm->tenants->first()) }}"
                                       class="px-2.5 py-1 rounded bg-amber-500/20 text-amber-300 hover:bg-amber-500/30 border border-amber-500/30 text-[11px] font-semibold inline-block">
                                        Enter Salon Context ↗
                                    </a>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-5 py-8 text-center text-slate-500 text-xs">No company administrators found.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- Modal: Assign Admin to Company -->
    <div id="assign-admin-modal" class="fixed inset-0 z-50 bg-black/70 backdrop-blur-xs flex items-center justify-center p-4 hidden">
        <div class="bg-slate-900 border border-slate-800 rounded-xl p-6 max-w-md w-full shadow-2xl text-xs">
            <div class="flex items-center justify-between pb-3 border-b border-slate-800 mb-4">
                <h3 class="font-bold text-white text-sm">Assign Administrator to Company</h3>
                <button type="button" onclick="document.getElementById('assign-admin-modal').classList.add('hidden')" class="text-slate-400 hover:text-white text-base">&times;</button>
            </div>

            <form method="POST" action="{{ route('super-admin.company-admins.assign') }}" class="space-y-4">
                @csrf

                <div>
                    <label class="block text-slate-400 mb-1 font-medium">Select User</label>
                    <select name="user_id" required class="w-full bg-slate-950 border border-slate-800 rounded-lg px-3 py-2 text-white focus:outline-none focus:border-amber-500">
                        @foreach($admins as $u)
                            <option value="{{ $u->id }}">{{ $u->name }} ({{ $u->email }})</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-slate-400 mb-1 font-medium">Select Target Salon Company</label>
                    <select name="tenant_id" required class="w-full bg-slate-950 border border-slate-800 rounded-lg px-3 py-2 text-white focus:outline-none focus:border-amber-500">
                        @foreach($companies as $c)
                            <option value="{{ $c->id }}">{{ $c->business_name }} ({{ $c->name }})</option>
                        @endforeach
                    </select>
                </div>

                <div class="pt-3 border-t border-slate-800 flex justify-end gap-2">
                    <button type="button" onclick="document.getElementById('assign-admin-modal').classList.add('hidden')" class="px-3 py-1.5 rounded bg-slate-800 text-slate-300">
                        Cancel
                    </button>
                    <button type="submit" class="px-3.5 py-1.5 rounded bg-amber-500 hover:bg-amber-400 text-slate-950 font-bold">
                        Assign Company Admin
                    </button>
                </div>
            </form>
        </div>
    </div>
</x-layouts.super-admin>
