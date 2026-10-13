<x-layouts.super-admin>
    <x-slot name="title">Company Directory & Multi-Tenant Registry</x-slot>

    <!-- Header Section -->
    <div class="mb-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-xl sm:text-2xl font-bold text-white tracking-tight flex items-center gap-2">
                <span>Salon Companies Directory</span>
                <span class="text-xs font-mono bg-slate-800 text-slate-300 border border-slate-700 px-2 py-0.5 rounded">{{ $tenants->count() }} Registered</span>
            </h1>
            <p class="text-xs text-slate-400 mt-1">Tenant isolation directory, subscription states, and audited company context switching</p>
        </div>

        <div class="flex items-center gap-2">
            <a href="{{ route('super-admin.companies.create') }}"
               class="text-xs font-semibold px-3.5 py-2 rounded-lg bg-amber-500 hover:bg-amber-400 text-slate-950 transition-colors flex items-center gap-1.5 shadow-lg shadow-amber-500/10">
                <span>➕</span> Provision New Company
            </a>
        </div>
    </div>

    <!-- Filter & Search Bar -->
    <form method="GET" action="{{ route('super-admin.companies.index') }}" class="bg-slate-900 p-3.5 rounded-xl border border-slate-800 mb-6 flex flex-col sm:flex-row items-center gap-3 text-xs">
        <div class="relative flex-1 w-full">
            <input type="text" name="search" value="{{ request('search') }}" placeholder="Search company by name, slug, or email..."
                   class="w-full bg-slate-950 border border-slate-800 rounded-lg px-3 py-2 text-xs text-white placeholder-slate-500 focus:outline-none focus:border-amber-500">
        </div>

        <div class="flex items-center gap-2 w-full sm:w-auto">
            <select name="status" class="bg-slate-950 border border-slate-800 rounded-lg px-3 py-2 text-xs text-slate-300 focus:outline-none focus:border-amber-500">
                <option value="">All Statuses</option>
                <option value="active" {{ request('status') === 'active' ? 'selected' : '' }}>Active</option>
                <option value="suspended" {{ request('status') === 'suspended' ? 'selected' : '' }}>Suspended</option>
            </select>

            <button type="submit" class="px-3.5 py-2 rounded-lg bg-slate-800 hover:bg-slate-700 text-white font-medium shrink-0">
                Filter
            </button>
            @if(request('search') || request('status'))
                <a href="{{ route('super-admin.companies.index') }}" class="px-2.5 py-2 text-slate-400 hover:text-white shrink-0">Clear</a>
            @endif
        </div>
    </form>

    <!-- Company Directory Table -->
    <div class="bg-slate-900 rounded-xl border border-slate-800 overflow-hidden shadow-xl">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-950/80 border-b border-slate-800 text-slate-400 uppercase text-[10px] font-semibold tracking-wider">
                    <tr>
                        <th class="px-5 py-3.5">Company Name & Identifier</th>
                        <th class="px-5 py-3.5">Assigned Company Admin</th>
                        <th class="px-5 py-3.5">Branches</th>
                        <th class="px-5 py-3.5">Staff</th>
                        <th class="px-5 py-3.5">Currency / Region</th>
                        <th class="px-5 py-3.5">Status</th>
                        <th class="px-5 py-3.5 text-right">Administrative Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-800 text-slate-300">
                    @forelse($tenants as $ten)
                        @php
                            $owner = $ten->users->where('pivot.is_owner', true)->first();
                        @endphp
                        <tr class="hover:bg-slate-800/40 transition-colors">
                            <td class="px-5 py-3.5 whitespace-nowrap">
                                <div class="flex items-center gap-3">
                                    <div class="w-8 h-8 rounded-lg bg-amber-500/20 text-amber-400 border border-amber-500/30 flex items-center justify-center font-bold text-xs shrink-0">
                                        {{ strtoupper(substr($ten->business_name, 0, 1)) }}
                                    </div>
                                    <div>
                                        <a href="{{ route('super-admin.companies.show', $ten) }}" class="font-bold text-white hover:text-amber-300 text-xs">
                                            {{ $ten->business_name }}
                                        </a>
                                        <div class="text-[11px] font-mono text-slate-400 mt-0.5">
                                            <span>slug: {{ $ten->name }}</span>
                                            <span class="mx-1">•</span>
                                            <span>{{ $ten->email }}</span>
                                        </div>
                                    </div>
                                </div>
                            </td>

                            <td class="px-5 py-3.5 whitespace-nowrap">
                                @if($owner)
                                    <div class="text-white font-medium">{{ $owner->name }}</div>
                                    <div class="text-[11px] text-slate-400">{{ $owner->email }}</div>
                                @else
                                    <span class="text-amber-400/80 italic text-[11px]">Unassigned</span>
                                @endif
                            </td>

                            <td class="px-5 py-3.5 whitespace-nowrap font-mono text-slate-200">
                                {{ $ten->branches->count() }} locations
                            </td>

                            <td class="px-5 py-3.5 whitespace-nowrap font-mono text-slate-200">
                                {{ $ten->staff()->count() }} staff
                            </td>

                            <td class="px-5 py-3.5 whitespace-nowrap text-slate-400">
                                <div><strong class="text-slate-200">{{ $ten->currency }}</strong> ({{ $ten->country }})</div>
                                <div class="text-[10px] text-slate-400">{{ $ten->timezone }}</div>
                            </td>

                            <td class="px-5 py-3.5 whitespace-nowrap">
                                <span class="px-2 py-0.5 rounded text-[10px] font-bold font-mono {{ $ten->status === 'active' ? 'bg-emerald-500/20 text-emerald-300 border border-emerald-500/30' : 'bg-rose-500/20 text-rose-300 border border-rose-500/30' }}">
                                    {{ ucfirst($ten->status) }}
                                </span>
                            </td>

                            <td class="px-5 py-3.5 whitespace-nowrap text-right space-x-1.5">
                                <a href="{{ route('super-admin.companies.show', $ten) }}"
                                   class="px-2.5 py-1 rounded bg-slate-800 hover:bg-slate-700 text-slate-200 border border-slate-700 text-[11px] inline-block font-medium">
                                    Details
                                </a>

                                <a href="{{ route('super-admin.companies.edit', $ten) }}"
                                   class="px-2.5 py-1 rounded bg-slate-800 hover:bg-slate-700 text-slate-200 border border-slate-700 text-[11px] inline-block font-medium">
                                    Edit
                                </a>

                                <form method="POST" action="{{ route('super-admin.companies.toggle-status', $ten) }}" class="inline-block" onsubmit="return confirm('Toggle status for {{ $ten->business_name }}?')">
                                    @csrf
                                    <button type="submit" class="px-2 py-1 rounded {{ $ten->status === 'active' ? 'bg-rose-950/60 text-rose-300 border border-rose-800/60 hover:bg-rose-900' : 'bg-emerald-950/60 text-emerald-300 border border-emerald-800/60 hover:bg-emerald-900' }} text-[11px]">
                                        {{ $ten->status === 'active' ? 'Deactivate' : 'Activate' }}
                                    </button>
                                </form>

                                <a href="{{ route('super-admin.impersonate', $ten) }}"
                                   class="px-2.5 py-1 rounded bg-amber-500/20 text-amber-300 hover:bg-amber-500/30 border border-amber-500/30 text-[11px] font-semibold inline-block"
                                   title="Securely enter company management interface">
                                    Impersonate ↗
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-5 py-8 text-center text-slate-400 text-xs">
                                No companies found matching the filter criteria.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</x-layouts.super-admin>
