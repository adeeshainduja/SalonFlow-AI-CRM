<x-layouts.super-admin>
    <x-slot name="title">{{ $company->business_name }} - Details</x-slot>

    <!-- Header Section -->
    <div class="mb-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <div class="flex items-center gap-2 text-xs text-slate-400 mb-1">
                <a href="{{ route('super-admin.companies.index') }}" class="hover:text-amber-400">Companies</a>
                <span>/</span>
                <span class="text-white">{{ $company->business_name }}</span>
            </div>
            <h1 class="text-xl sm:text-2xl font-bold text-white tracking-tight flex items-center gap-2.5">
                <span>{{ $company->business_name }}</span>
                <span class="px-2 py-0.5 rounded text-[11px] font-bold font-mono {{ $company->status === 'active' ? 'bg-emerald-500/20 text-emerald-300 border border-emerald-500/30' : 'bg-rose-500/20 text-rose-300 border border-rose-500/30' }}">
                    {{ ucfirst($company->status) }}
                </span>
            </h1>
            <p class="text-xs text-slate-400 mt-0.5 font-mono">Tenant ID: #{{ $company->id }} • Identifier: {{ $company->name }} • Registered: {{ $company->created_at->format('M d, Y') }}</p>
        </div>

        <div class="flex items-center gap-2">
            <a href="{{ route('super-admin.impersonate', $company) }}"
               class="text-xs font-bold px-3.5 py-2 rounded-lg bg-amber-500 hover:bg-amber-400 text-slate-950 transition-colors flex items-center gap-1.5 shadow-lg shadow-amber-500/10">
                <span>🔍</span> Access Company Context (Impersonate) ↗
            </a>

            <a href="{{ route('super-admin.companies.edit', $company) }}"
               class="text-xs bg-slate-800 hover:bg-slate-700 text-slate-200 border border-slate-700 px-3 py-2 rounded-lg">
                Edit Company
            </a>

            <form method="POST" action="{{ route('super-admin.companies.toggle-status', $company) }}" class="inline-block" onsubmit="return confirm('Toggle status for this company?')">
                @csrf
                <button type="submit" class="text-xs {{ $company->status === 'active' ? 'bg-rose-950/60 text-rose-300 border border-rose-800/60 hover:bg-rose-900' : 'bg-emerald-950/60 text-emerald-300 border border-emerald-800/60 hover:bg-emerald-900' }} px-3 py-2 rounded-lg">
                    {{ $company->status === 'active' ? 'Deactivate Company' : 'Activate Company' }}
                </button>
            </form>
        </div>
    </div>

    <!-- Company Quick Metrics Overview -->
    <div class="grid grid-cols-2 sm:grid-cols-4 gap-4 mb-6">
        <div class="bg-slate-900 p-4 rounded-xl border border-slate-800">
            <span class="text-[11px] font-semibold text-slate-400 uppercase tracking-wider">Branches</span>
            <div class="text-2xl font-bold text-white font-mono mt-1">{{ $company->branches->count() }}</div>
            <span class="text-[10px] text-slate-400 mt-1 inline-block">Physical locations</span>
        </div>
        <div class="bg-slate-900 p-4 rounded-xl border border-slate-800">
            <span class="text-[11px] font-semibold text-slate-400 uppercase tracking-wider">Assigned Staff</span>
            <div class="text-2xl font-bold text-amber-400 font-mono mt-1">{{ $companyStaff->count() }}</div>
            <span class="text-[10px] text-slate-400 mt-1 inline-block">Stylists & therapists</span>
        </div>
        <div class="bg-slate-900 p-4 rounded-xl border border-slate-800">
            <span class="text-[11px] font-semibold text-slate-400 uppercase tracking-wider">Company Users</span>
            <div class="text-2xl font-bold text-emerald-400 font-mono mt-1">{{ $company->users->count() }}</div>
            <span class="text-[10px] text-slate-400 mt-1 inline-block">Team memberships</span>
        </div>
        <div class="bg-slate-900 p-4 rounded-xl border border-slate-800">
            <span class="text-[11px] font-semibold text-slate-400 uppercase tracking-wider">Currency & Time</span>
            <div class="text-lg font-bold text-white font-mono mt-1.5">{{ $company->currency }} • {{ $company->country }}</div>
            <span class="text-[10px] text-slate-400 mt-1 inline-block">{{ $company->timezone }}</span>
        </div>
    </div>

    <!-- Two-Column Layout -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-8">

        <!-- Company Metadata Column (1/3) -->
        <div class="bg-slate-900 rounded-xl border border-slate-800 p-5 space-y-4">
            <h3 class="text-xs font-bold text-slate-300 uppercase tracking-wider pb-2 border-b border-slate-800">
                Company Information
            </h3>

            <div class="space-y-3 text-xs">
                <div>
                    <span class="text-[11px] text-slate-400 block">Official Email</span>
                    <span class="font-medium text-white">{{ $company->email }}</span>
                </div>
                <div>
                    <span class="text-[11px] text-slate-400 block">Phone</span>
                    <span class="font-medium text-white">{{ $company->phone ?: 'Not configured' }}</span>
                </div>
                <div>
                    <span class="text-[11px] text-slate-400 block">Headquarters Address</span>
                    <span class="font-medium text-white">{{ $company->address ?: 'Not configured' }}</span>
                </div>
                <div>
                    <span class="text-[11px] text-slate-400 block">Default Currency</span>
                    <span class="font-mono text-emerald-400 font-bold">{{ $company->currency }}</span>
                </div>
                <div>
                    <span class="text-[11px] text-slate-400 block">Timezone</span>
                    <span class="font-mono text-slate-300">{{ $company->timezone }}</span>
                </div>
            </div>

            <!-- Settings Summary -->
            <div class="pt-4 border-t border-slate-800">
                <h4 class="text-xs font-bold text-slate-300 uppercase tracking-wider mb-2">Configured Settings</h4>
                <div class="space-y-1.5 text-xs">
                    @forelse($company->settings as $st)
                        <div class="flex items-center justify-between py-1 border-b border-slate-800/50">
                            <span class="font-mono text-slate-400 text-[11px]">{{ $st->key }}</span>
                            <span class="font-mono text-slate-200 text-[11px]">{{ Str::limit($st->value, 20) }}</span>
                        </div>
                    @empty
                        <span class="text-slate-500 italic text-[11px]">No custom settings initialized.</span>
                    @endforelse
                </div>
            </div>
        </div>

        <!-- Detailed Lists (2/3) -->
        <div class="lg:col-span-2 space-y-6">

            <!-- Company Administrators & Users -->
            <div class="bg-slate-900 rounded-xl border border-slate-800 overflow-hidden shadow-xl">
                <div class="p-4 border-b border-slate-800 flex items-center justify-between">
                    <h3 class="text-xs font-bold text-slate-300 uppercase tracking-wider flex items-center gap-2">
                        <span>👑</span> Company Administrators & Users
                    </h3>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs">
                        <thead class="bg-slate-950/80 border-b border-slate-800 text-slate-400 uppercase text-[10px] font-semibold">
                            <tr>
                                <th class="px-4 py-3">User</th>
                                <th class="px-4 py-3">Email</th>
                                <th class="px-4 py-3">Tenant Role</th>
                                <th class="px-4 py-3">Status</th>
                                <th class="px-4 py-3 text-right">Invitation Link</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-800 text-slate-300">
                            @forelse($company->users as $u)
                                <tr class="hover:bg-slate-800/40 transition-colors">
                                    <td class="px-4 py-3 font-semibold text-white">
                                        <div class="flex items-center gap-2">
                                            <span>{{ $u->name }}</span>
                                            @if($u->pivot->is_owner)
                                                <span class="text-[9px] font-bold font-mono px-1 py-0.2 rounded bg-amber-500/20 text-amber-300 border border-amber-500/30">OWNER</span>
                                            @endif
                                        </div>
                                    </td>
                                    <td class="px-4 py-3 text-slate-400 font-mono text-[11px]">{{ $u->email }}</td>
                                    <td class="px-4 py-3">
                                        @php
                                            $r = $u->roles->where('pivot.tenant_id', $company->id)->first();
                                        @endphp
                                        <span class="text-slate-200">{{ $r?->display_name ?? ($u->pivot->is_owner ? 'Salon Owner' : 'Staff') }}</span>
                                    </td>
                                    <td class="px-4 py-3">
                                        <span class="px-2 py-0.5 rounded text-[10px] font-bold {{ $u->status === 'active' ? 'bg-emerald-500/20 text-emerald-300' : 'bg-rose-500/20 text-rose-300' }}">
                                            {{ ucfirst($u->status) }}
                                        </span>
                                    </td>
                                    <td class="px-4 py-3 text-right">
                                        <form method="POST" action="{{ route('super-admin.company-admins.regenerate-invite', $u) }}" class="inline-block">
                                            @csrf
                                            <button type="submit" class="px-2 py-1 rounded bg-slate-800 hover:bg-slate-700 text-slate-200 border border-slate-700 text-[11px]">
                                                Reset Password Token
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="px-4 py-6 text-center text-slate-500 text-xs">No users assigned to this company.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Operating Branches Table -->
            <div class="bg-slate-900 rounded-xl border border-slate-800 overflow-hidden shadow-xl">
                <div class="p-4 border-b border-slate-800 flex items-center justify-between">
                    <h3 class="text-xs font-bold text-slate-300 uppercase tracking-wider flex items-center gap-2">
                        <span>📍</span> Operating Branches
                    </h3>
                </div>

                <div class="divide-y divide-slate-800 text-xs">
                    @forelse($company->branches as $b)
                        <div class="p-3.5 hover:bg-slate-800/40 transition-colors flex items-center justify-between">
                            <div>
                                <div class="font-bold text-white flex items-center gap-2">
                                    <span>{{ $b->name }}</span>
                                    @if($b->is_main_branch)
                                        <span class="text-[9px] font-mono bg-indigo-500/20 text-indigo-300 border border-indigo-500/30 px-1 rounded">MAIN LOCATION</span>
                                    @endif
                                </div>
                                <div class="text-[11px] text-slate-400 mt-0.5">
                                    {{ $b->address ?: 'No address specified' }} • Phone: {{ $b->phone ?: 'None' }}
                                </div>
                            </div>
                            <span class="px-2 py-0.5 rounded text-[10px] font-bold font-mono bg-emerald-500/20 text-emerald-300">
                                {{ ucfirst($b->status) }}
                            </span>
                        </div>
                    @empty
                        <div class="p-4 text-center text-slate-500 text-xs">No branches configured.</div>
                    @endforelse
                </div>
            </div>

            <!-- Company Audit Logs -->
            <div class="bg-slate-900 rounded-xl border border-slate-800 overflow-hidden shadow-xl">
                <div class="p-4 border-b border-slate-800">
                    <h3 class="text-xs font-bold text-slate-300 uppercase tracking-wider flex items-center gap-2">
                        <span>🛡️</span> Company Audit Trail
                    </h3>
                </div>

                <div class="divide-y divide-slate-800/80 text-xs">
                    @forelse($auditLogs as $log)
                        <div class="p-3 hover:bg-slate-800/40 transition-colors flex items-start justify-between gap-3">
                            <div>
                                <div class="font-medium text-slate-200">
                                    <span class="text-amber-400 font-mono text-[11px]">{{ ucwords(str_replace('_', ' ', $log->action)) }}</span>
                                    <span class="text-slate-400">• {{ $log->entity_type }} #{{ $log->entity_id }}</span>
                                </div>
                                <div class="text-[11px] text-slate-400 mt-0.5">
                                    User: <span class="text-slate-300">{{ $log->user?->name ?? 'System' }}</span> | IP: {{ $log->ip_address }}
                                </div>
                            </div>
                            <span class="text-[10px] font-mono text-slate-400 shrink-0">{{ $log->created_at->diffForHumans() }}</span>
                        </div>
                    @empty
                        <div class="p-4 text-center text-slate-500 text-xs">No audit logs for this company.</div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
</x-layouts.super-admin>
