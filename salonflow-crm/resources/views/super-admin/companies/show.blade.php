<x-layouts.app>
    <x-slot name="title">{{ $company->business_name }} - Details</x-slot>

    <!-- Page Header -->
    <x-page-header
        :title="$company->business_name"
        :subtitle="'Tenant ID: #' . $company->id . ' • Code: ' . $company->name . ' • Registered: ' . $company->created_at->format('M d, Y')"
        :breadcrumbs="['Companies' => route('super-admin.companies.index'), $company->business_name => null]">
        <x-slot name="actions">
            <a href="{{ route('super-admin.impersonate', $company) }}"
               class="btn-primary text-xs py-2 px-3.5 flex items-center gap-1.5 shadow-xs">
                <span>Enter Company Workspace</span>
                <x-icon name="external-link" class="w-3.5 h-3.5" />
            </a>

            <a href="{{ route('super-admin.companies.edit', $company) }}"
               class="btn-secondary text-xs py-2 px-3">
                Edit Company
            </a>

            <form method="POST" action="{{ route('super-admin.companies.toggle-status', $company) }}" class="inline-block" onsubmit="return confirm('Toggle status for this company?')">
                @csrf
                <button type="submit"
                        class="text-xs px-3 py-2 rounded-lg border font-medium transition-colors {{ $company->status === 'active' ? 'border-rose-200 text-rose-700 bg-rose-50 hover:bg-rose-100' : 'border-emerald-200 text-emerald-700 bg-emerald-50 hover:bg-emerald-100' }}">
                    {{ $company->status === 'active' ? 'Deactivate Company' : 'Activate Company' }}
                </button>
            </form>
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
                    <span>Single-Use Password Setup Invitation Created</span>
                </div>
                <span class="text-[10px] bg-indigo-100 text-indigo-800 px-2 py-0.5 rounded font-mono font-semibold">Expires in 7 days</span>
            </div>
            <p class="text-gray-600 mb-2.5">
                Send this single-use link to <strong>{{ session('admin_email') }}</strong> so they can securely set their initial account password:
            </p>
            <div class="flex items-center gap-2">
                <input type="text"
                       id="invite-link-copy"
                       readonly
                       value="{{ session('invitation_url') }}"
                       class="w-full bg-white border border-indigo-200 rounded-lg px-3 py-2 text-xs font-mono text-gray-800 select-all focus:outline-none">
                <button type="button"
                        onclick="navigator.clipboard.writeText(document.getElementById('invite-link-copy').value); window.showToast('Invitation link copied to clipboard!', 'success');"
                        class="btn-primary text-xs py-2 px-3 shrink-0">
                    Copy Link
                </button>
            </div>
        </div>
    @endif

    <!-- Performance Metrics Overview -->
    <div class="grid grid-cols-2 sm:grid-cols-4 gap-4 mb-6">
        <x-metric-card
            label="Branches"
            :value="$company->branches->count()"
            icon="branches"
            periodText="Physical operating locations"
        />

        <x-metric-card
            label="Assigned Staff"
            :value="$companyStaff->count()"
            icon="staff"
            periodText="Active salon employees"
        />

        <x-metric-card
            label="Company Users"
            :value="$company->users->count()"
            icon="users"
            periodText="Team accounts & admins"
        />

        <x-metric-card
            label="Currency & Region"
            :value="$company->currency . ' • ' . ($company->country ?: 'US')"
            icon="finance"
            periodText="{{ $company->timezone }}"
        />
    </div>

    <!-- Two-Column Information Section -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-8">

        <!-- Company Metadata Column (1/3) -->
        <div class="salon-card p-5 bg-white border border-gray-200 rounded-xl space-y-4">
            <h3 class="text-xs font-bold text-gray-900 uppercase tracking-wider pb-2 border-b border-gray-200">
                Company Details
            </h3>

            <div class="space-y-3 text-xs">
                <div>
                    <span class="text-[11px] text-gray-500 block">Official Contact Email</span>
                    <span class="font-medium text-gray-900">{{ $company->email }}</span>
                </div>
                <div>
                    <span class="text-[11px] text-gray-500 block">Phone Number</span>
                    <span class="font-medium text-gray-900">{{ $company->phone ?: 'Not provided' }}</span>
                </div>
                <div>
                    <span class="text-[11px] text-gray-500 block">Headquarters Address</span>
                    <span class="font-medium text-gray-900">{{ $company->address ?: 'Not provided' }}</span>
                </div>
                <div>
                    <span class="text-[11px] text-gray-500 block">Account Operational Status</span>
                    <div class="mt-1">
                        <x-status-badge :status="$company->status" />
                    </div>
                </div>
                <div>
                    <span class="text-[11px] text-gray-500 block">Tenant Slug Identifier</span>
                    <span class="font-mono text-xs font-bold text-navy">{{ $company->name }}</span>
                </div>
            </div>
        </div>

        <!-- Assigned Administrators & Branches (2/3) -->
        <div class="lg:col-span-2 space-y-6">

            <!-- Company Administrators Card -->
            <div class="salon-card p-5 bg-white border border-gray-200 rounded-xl">
                <div class="flex items-center justify-between pb-3 mb-3 border-b border-gray-200">
                    <h3 class="text-xs font-bold text-gray-900 uppercase tracking-wider">
                        Assigned Company Administrators
                    </h3>
                    <a href="{{ route('super-admin.company-admins') }}" class="text-xs font-semibold text-navy hover:underline">
                        Manage Admins →
                    </a>
                </div>

                <div class="divide-y divide-gray-100 text-xs">
                    @forelse($company->users->where('pivot.is_owner', true) as $admin)
                        <div class="py-3 flex items-center justify-between gap-3">
                            <div class="flex items-center gap-3">
                                <div class="w-8 h-8 rounded-full bg-navy/10 text-navy font-bold text-xs flex items-center justify-center shrink-0">
                                    {{ strtoupper(substr($admin->name, 0, 2)) }}
                                </div>
                                <div>
                                    <div class="font-bold text-gray-900">{{ $admin->name }}</div>
                                    <div class="text-[11px] text-gray-400 font-mono">{{ $admin->email }}</div>
                                </div>
                            </div>

                            <div class="flex items-center gap-2">
                                <span class="text-[10px] font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200 px-2 py-0.5 rounded">
                                    Owner
                                </span>
                                <form method="POST" action="{{ route('super-admin.company-admins.regenerate-invite', $admin) }}" class="inline-block">
                                    @csrf
                                    <button type="submit" class="btn-secondary text-[11px] py-1 px-2">
                                        Re-issue Setup Link
                                    </button>
                                </form>
                            </div>
                        </div>
                    @empty
                        <div class="py-6 text-center text-gray-400 text-xs">
                            No administrator currently assigned to this company.
                        </div>
                    @endforelse
                </div>
            </div>

            <!-- Operating Branches Table -->
            <div class="salon-card p-5 bg-white border border-gray-200 rounded-xl">
                <div class="flex items-center justify-between pb-3 mb-3 border-b border-gray-200">
                    <h3 class="text-xs font-bold text-gray-900 uppercase tracking-wider">
                        Company Branches ({{ $company->branches->count() }})
                    </h3>
                </div>

                <div class="overflow-x-auto text-xs">
                    <table class="w-full text-left">
                        <thead class="bg-gray-50/75 border-b border-gray-200 text-gray-500 uppercase tracking-wider font-semibold text-[10px]">
                            <tr>
                                <th class="px-3 py-2">Branch Name</th>
                                <th class="px-3 py-2">Contact</th>
                                <th class="px-3 py-2">Type</th>
                                <th class="px-3 py-2">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 text-gray-700">
                            @forelse($company->branches as $br)
                                <tr>
                                    <td class="px-3 py-2.5 font-medium text-gray-900">
                                        {{ $br->name }}
                                    </td>
                                    <td class="px-3 py-2.5 text-gray-500">
                                        {{ $br->phone ?: $company->phone ?: 'N/A' }}
                                    </td>
                                    <td class="px-3 py-2.5">
                                        @if($br->is_main_branch)
                                            <span class="text-[10px] font-semibold text-navy bg-navy/10 px-2 py-0.5 rounded">Flagship Primary</span>
                                        @else
                                            <span class="text-[10px] text-gray-500">Secondary</span>
                                        @endif
                                    </td>
                                    <td class="px-3 py-2.5">
                                        <x-status-badge :status="$br->status" />
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="py-4 text-center text-gray-400">No branches provisioned.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

        </div>
    </div>

    <!-- Company Audit Logs Trail -->
    <div class="salon-card overflow-hidden bg-white border border-gray-200 rounded-xl">
        <div class="p-4 border-b border-gray-200 flex items-center justify-between">
            <h3 class="text-xs font-bold text-gray-900 uppercase tracking-wider">
                Audited Actions for {{ $company->business_name }}
            </h3>
            <span class="text-[11px] text-gray-500">{{ $auditLogs->count() }} events</span>
        </div>

        <div class="overflow-x-auto text-xs">
            <table class="w-full text-left">
                <thead class="bg-gray-50/75 border-b border-gray-200 text-gray-500 uppercase tracking-wider font-semibold text-[10px]">
                    <tr>
                        <th class="px-4 py-2.5">Timestamp</th>
                        <th class="px-4 py-2.5">Action</th>
                        <th class="px-4 py-2.5">Actor</th>
                        <th class="px-4 py-2.5">IP Address</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 text-gray-700">
                    @forelse($auditLogs as $log)
                        <tr class="hover:bg-gray-50/75 transition-colors">
                            <td class="px-4 py-2.5 font-mono text-[11px] text-gray-500">
                                {{ $log->created_at->format('Y-m-d H:i:s') }}
                            </td>
                            <td class="px-4 py-2.5 font-mono font-bold text-navy">
                                {{ $log->action }}
                            </td>
                            <td class="px-4 py-2.5 text-gray-900 font-medium">
                                {{ $log->user ? $log->user->name : 'System' }}
                            </td>
                            <td class="px-4 py-2.5 font-mono text-gray-500">
                                {{ $log->ip_address ?: '127.0.0.1' }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="py-6 text-center text-gray-400">No audit events recorded for this company.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</x-layouts.app>
