<x-layouts.app>
    <x-slot name="title">Company Directory & Multi-Tenant Registry</x-slot>

    <!-- Page Header -->
    <x-page-header title="Company Directory" subtitle="Multi-tenant salon companies registry, branch distribution, and authorized workspace access" :breadcrumbs="['Companies' => null]">
        <x-slot name="actions">
            <a href="{{ route('super-admin.companies.create') }}" class="btn-primary text-xs flex items-center gap-1.5">
                <x-icon name="plus" class="w-3.5 h-3.5" />
                <span>Create Company</span>
            </a>
        </x-slot>
    </x-page-header>

    @if(session('success'))
        <div class="mb-4 p-3 bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs rounded-lg flex items-center justify-between">
            <span>{{ session('success') }}</span>
            <button type="button" onclick="this.parentElement.remove()" class="text-emerald-500 hover:text-emerald-800">✕</button>
        </div>
    @endif
    @if(session('info'))
        <div class="mb-4 p-3 bg-blue-50 border border-blue-200 text-blue-800 text-xs rounded-lg flex items-center justify-between">
            <span>{{ session('info') }}</span>
            <button type="button" onclick="this.parentElement.remove()" class="text-blue-500 hover:text-blue-800">✕</button>
        </div>
    @endif

    <!-- Search & Filter Bar -->
    <div class="salon-card p-3.5 mb-6 bg-white border border-gray-200 rounded-xl">
        <form method="GET" action="{{ route('super-admin.companies.index') }}" class="flex flex-col sm:flex-row items-center gap-3 text-xs">
            <div class="relative flex-1 w-full">
                <input type="text"
                       name="search"
                       value="{{ request('search') }}"
                       placeholder="Search company by business name, code, or email..."
                       class="w-full bg-gray-50 border border-gray-200 rounded-lg px-3.5 py-2 text-xs text-gray-900 placeholder-gray-400 focus:outline-none focus:ring-1 focus:ring-navy focus:bg-white">
            </div>

            <div class="flex items-center gap-2 w-full sm:w-auto">
                <select name="status" class="bg-gray-50 border border-gray-200 rounded-lg px-3 py-2 text-xs text-gray-700 focus:outline-none focus:ring-1 focus:ring-navy focus:bg-white">
                    <option value="">All Statuses</option>
                    <option value="active" {{ request('status') === 'active' ? 'selected' : '' }}>Active</option>
                    <option value="suspended" {{ request('status') === 'suspended' ? 'selected' : '' }}>Suspended</option>
                </select>

                <button type="submit" class="btn-primary text-xs py-2 px-3.5 shrink-0">
                    Filter
                </button>
                @if(request('search') || request('status'))
                    <a href="{{ route('super-admin.companies.index') }}" class="btn-secondary text-xs py-2 px-3 shrink-0">
                        Clear
                    </a>
                @endif
            </div>
        </form>
    </div>

    <!-- Company Directory Table -->
    <div class="salon-card overflow-hidden bg-white border border-gray-200 rounded-xl">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-gray-50/75 border-b border-gray-200 text-gray-500 uppercase tracking-wider font-semibold text-[11px]">
                    <tr>
                        <th class="px-5 py-3.5">Company Name</th>
                        <th class="px-5 py-3.5">Company Code</th>
                        <th class="px-5 py-3.5">Country</th>
                        <th class="px-5 py-3.5">Currency</th>
                        <th class="px-5 py-3.5">Branches</th>
                        <th class="px-5 py-3.5">Company Admin</th>
                        <th class="px-5 py-3.5">Status</th>
                        <th class="px-5 py-3.5 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 text-gray-700">
                    @forelse($tenants as $ten)
                        @php
                            $owner = $ten->users->where('pivot.is_owner', true)->first();
                        @endphp
                        <tr class="hover:bg-gray-50/75 transition-colors">
                            <td class="px-5 py-3.5 whitespace-nowrap">
                                <div class="flex items-center gap-2.5">
                                    <div class="w-8 h-8 rounded-lg bg-navy/10 text-navy font-bold text-xs flex items-center justify-center shrink-0">
                                        {{ strtoupper(substr($ten->business_name, 0, 1)) }}
                                    </div>
                                    <div>
                                        <a href="{{ route('super-admin.companies.show', $ten) }}" class="font-bold text-gray-900 hover:text-navy">
                                            {{ $ten->business_name }}
                                        </a>
                                        <div class="text-[11px] text-gray-400 font-mono">{{ $ten->email }}</div>
                                    </div>
                                </div>
                            </td>

                            <td class="px-5 py-3.5 whitespace-nowrap font-mono font-semibold text-navy">
                                {{ $ten->name }}
                            </td>

                            <td class="px-5 py-3.5 whitespace-nowrap text-gray-700 font-medium">
                                {{ $ten->country ?: 'US' }}
                            </td>

                            <td class="px-5 py-3.5 whitespace-nowrap font-mono text-gray-700">
                                {{ $ten->currency }}
                            </td>

                            <td class="px-5 py-3.5 whitespace-nowrap font-mono text-gray-700">
                                {{ $ten->branches->count() }} locations
                            </td>

                            <td class="px-5 py-3.5 whitespace-nowrap">
                                @if($owner)
                                    <div class="font-medium text-gray-900">{{ $owner->name }}</div>
                                    <div class="text-[11px] text-gray-400 font-mono">{{ $owner->email }}</div>
                                @else
                                    <span class="text-amber-600 italic text-[11px] bg-amber-50 border border-amber-200 px-1.5 py-0.5 rounded">Unassigned</span>
                                @endif
                            </td>

                            <td class="px-5 py-3.5 whitespace-nowrap">
                                <x-status-badge :status="$ten->status" />
                            </td>

                            <td class="px-5 py-3.5 whitespace-nowrap text-right space-x-1">
                                <a href="{{ route('super-admin.companies.show', $ten) }}"
                                   class="btn-secondary text-[11px] px-2 py-1"
                                   title="View Company Details">
                                    View
                                </a>
                                <a href="{{ route('super-admin.companies.edit', $ten) }}"
                                   class="btn-secondary text-[11px] px-2 py-1"
                                   title="Edit Company">
                                    Edit
                                </a>
                                <a href="{{ route('super-admin.impersonate', $ten) }}"
                                   class="btn-primary text-[11px] px-2 py-1 inline-flex items-center gap-1"
                                   title="Enter Company Workspace">
                                    <span>Enter</span>
                                    <x-icon name="external-link" class="w-3 h-3" />
                                </a>
                                <form method="POST" action="{{ route('super-admin.companies.toggle-status', $ten) }}" class="inline-block" onsubmit="return confirm('Toggle status for {{ addslashes($ten->business_name) }}?')">
                                    @csrf
                                    <button type="submit"
                                            class="text-[11px] px-2 py-1 rounded border {{ $ten->status === 'active' ? 'border-rose-200 text-rose-700 bg-rose-50 hover:bg-rose-100' : 'border-emerald-200 text-emerald-700 bg-emerald-50 hover:bg-emerald-100' }}">
                                        {{ $ten->status === 'active' ? 'Deactivate' : 'Activate' }}
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="py-12 text-center text-gray-500">
                                <div class="max-w-sm mx-auto">
                                    <x-icon name="branches" class="w-10 h-10 text-gray-400 mx-auto mb-2 opacity-50" />
                                    <p class="font-bold text-gray-800 text-sm">No companies found</p>
                                    <p class="text-xs text-gray-500 mt-1">No salon companies have been provisioned yet or no records match your filter criteria.</p>
                                    <div class="mt-4">
                                        <a href="{{ route('super-admin.companies.create') }}" class="btn-primary text-xs py-2 px-4">
                                            Provision New Company
                                        </a>
                                    </div>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</x-layouts.app>
