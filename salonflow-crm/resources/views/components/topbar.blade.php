@props(['currentTenant' => null, 'currentBranch' => null])

@php
    $user = auth()->user();
    $tenant = $currentTenant ?? null;
    
    if (!$tenant) {
        $contextTenant = \App\Services\TenantContext::getTenant();
        if ($contextTenant) {
            $tenant = [
                'id' => $contextTenant->id,
                'name' => $contextTenant->business_name,
                'currency' => $contextTenant->currency,
            ];
        } else {
            $tenant = ['id' => null, 'name' => 'Platform Workspace (All Companies)', 'currency' => 'Rs.'];
        }
    }
    
    if ($user && $user->isSuperAdmin()) {
        $tenants = \App\Models\Tenant::all()->map(fn($t) => ['id' => $t->id, 'name' => $t->business_name])->toArray();
    } elseif ($user) {
        $tenants = $user->tenants()->wherePivot('status', 'active')->get()->map(fn($t) => ['id' => $t->id, 'name' => $t->business_name])->toArray();
    } else {
        $tenants = [];
    }

    $branches = [];
    if (!empty($tenant['id'])) {
        $dbBranches = \App\Models\Branch::where('tenant_id', $tenant['id'])->get();
        if ($dbBranches->isNotEmpty()) {
            $branches = $dbBranches->map(fn($b) => ['id' => $b->id, 'name' => $b->name])->toArray();
        }
    }
    $activeBranch = $currentBranch ?? null;
    if (!$activeBranch && session('active_branch_id')) {
        $found = collect($branches)->firstWhere('id', session('active_branch_id'));
        if ($found) {
            $activeBranch = $found;
        }
    }
    if (!$activeBranch && $user && !empty($tenant['id'])) {
        $userStaff = $user->staff()->where('tenant_id', $tenant['id'])->first();
        if ($userStaff && $userStaff->branches->isNotEmpty()) {
            $sb = $userStaff->branches->first();
            $activeBranch = ['id' => $sb->id, 'name' => $sb->name];
        }
    }
    $activeBranch = $activeBranch ?? ($branches[0] ?? ['id' => null, 'name' => 'Main Flagship Branch']);
    $effectiveRole = $user ? $user->getEffectiveRole($tenant['id'] ?? null) : 'Guest';
@endphp

<header class="bg-white border-b border-[#E5E7EB] sticky top-0 z-30">
    <!-- Primary Topbar Row -->
    <div class="h-16 px-4 lg:px-6 flex items-center justify-between gap-2 lg:gap-4">

        <!-- Left Controls: 1. Sidebar Toggle, 2. Global Search, Mobile Company Identifier -->
        <div class="flex items-center gap-2.5 sm:gap-3 flex-1 min-w-0">
            <!-- 1. Sidebar Toggle -->
            <button id="mobile-menu-toggle" type="button"
                    onclick="toggleAppSidebar(event)"
                    class="h-9 w-9 flex items-center justify-center text-[#4A4A4A] hover:text-[#111111] rounded-lg border border-[#E5E7EB] bg-white hover:bg-gray-50 focus:outline-none transition-colors shrink-0 cursor-pointer"
                    title="Toggle Sidebar Menu">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                </svg>
            </button>

            <!-- 2. Global Search (Desktop / Laptop / Tablet) -->
            <div class="hidden md:flex items-center w-full max-w-xs xl:max-w-sm">
                <button type="button"
                        onclick="window.openModal('global-search-modal')"
                        class="h-9 w-full flex items-center justify-between pl-3 pr-2.5 text-xs text-[#4A4A4A] bg-gray-50 hover:bg-gray-100 border border-[#E5E7EB] rounded-lg transition-all text-left cursor-pointer">
                    <span class="flex items-center gap-2 truncate">
                        <x-icon name="search" class="w-4 h-4 text-[#4A4A4A] shrink-0" />
                        <span class="text-[#4A4A4A] truncate">Search customers, bookings, services...</span>
                    </span>
                    <kbd class="hidden sm:inline-flex items-center gap-0.5 font-mono text-[10px] text-[#4A4A4A] bg-white border border-[#E5E7EB] px-1.5 py-0.5 rounded shadow-2xs shrink-0 ml-1">⌘K</kbd>
                </button>
            </div>

            <!-- Mobile Compact Identification -->
            <div class="md:hidden flex items-center gap-1.5 min-w-0 flex-1 px-1">
                <span class="text-xs shrink-0">🏛️</span>
                <span class="text-xs font-bold text-[#111111] truncate" title="{{ $tenant['name'] }}">
                    {{ $tenant['name'] }}
                </span>
            </div>
        </div>

        <!-- Right Controls: 3. Company Selector, 4. Branch Selector, 5. Date & Time, 6. New Button, 7. User Profile -->
        <div class="flex items-center gap-2 lg:gap-3 shrink-0">

            <!-- 3. Company Selector -->
            @if($user && $user->isSuperAdmin())
                <div class="hidden md:flex items-center">
                    <select id="tenant-select"
                            onchange="if(this.value){ window.location.href = '{{ url('/super-admin/impersonate') }}/' + this.value + '?redirect_to=' + encodeURIComponent(window.location.href); } else { window.location.href = '{{ route('super-admin.stop-impersonating') }}?redirect_to=' + encodeURIComponent(window.location.href); }"
                            class="h-9 text-xs font-semibold text-[#111111] bg-gray-50 hover:bg-gray-100 border border-[#E5E7EB] rounded-lg px-2.5 focus:outline-none focus:ring-1 focus:ring-[#161E54] cursor-pointer max-w-[140px] lg:max-w-[180px] xl:max-w-[220px] truncate"
                            title="Switch Company">
                        <option value="" {{ empty(session('impersonated_tenant_id')) ? 'selected' : '' }}>
                            🏛️ Platform Workspace (All Companies)
                        </option>
                        @foreach($tenants as $t)
                            <option value="{{ $t['id'] }}" {{ session('impersonated_tenant_id') == $t['id'] ? 'selected' : '' }}>
                                🏛️ {{ $t['name'] }}
                            </option>
                        @endforeach
                    </select>
                </div>
            @elseif(!empty($tenants))
                <div class="hidden md:flex items-center">
                    <select id="tenant-select"
                            onchange="const url = new URL(window.location.href); url.searchParams.set('tenant_id', this.value); window.location.href = url.toString();"
                            class="h-9 text-xs font-semibold text-[#111111] bg-gray-50 hover:bg-gray-100 border border-[#E5E7EB] rounded-lg px-2.5 focus:outline-none focus:ring-1 focus:ring-[#161E54] cursor-pointer max-w-[140px] lg:max-w-[180px] xl:max-w-[220px] truncate"
                            title="Switch Company">
                        @foreach($tenants as $t)
                            <option value="{{ $t['id'] }}" {{ ($tenant['id'] ?? null) == $t['id'] ? 'selected' : '' }}>
                                🏛️ {{ $t['name'] }}
                            </option>
                        @endforeach
                    </select>
                </div>
            @endif

            <!-- 4. Branch Selector -->
            @if(!empty($branches))
                <div class="hidden md:flex items-center">
                    <select id="branch-select"
                            onchange="window.showToast('Branch switched to ' + this.options[this.selectedIndex].text, 'info');"
                            class="h-9 text-xs font-medium text-[#111111] bg-white hover:bg-gray-50 border border-[#E5E7EB] rounded-lg px-2.5 focus:outline-none focus:ring-1 focus:ring-[#161E54] cursor-pointer shadow-2xs max-w-[110px] lg:max-w-[140px] truncate"
                            title="Switch Branch">
                        @foreach($branches as $b)
                            <option value="{{ $b['id'] }}" {{ ($activeBranch['id'] ?? null) == $b['id'] ? 'selected' : '' }}>
                                📍 {{ $b['name'] }}
                            </option>
                        @endforeach
                    </select>
                </div>
            @endif

            <!-- 5. Date & Time -->
            <div class="hidden lg:flex items-center gap-1.5 h-9 px-2.5 bg-gray-50 border border-[#E5E7EB] rounded-lg text-xs text-[#4A4A4A] whitespace-nowrap shrink-0">
                <x-icon name="calendar" class="w-3.5 h-3.5 text-[#4A4A4A] shrink-0" />
                <span class="font-medium text-[#111111]">{{ now()->format('M d, Y') }}</span>
                <span class="text-gray-300">•</span>
                <span id="live-time-display" class="live-time-display font-mono text-[#4A4A4A]">{{ now()->format('h:i A') }}</span>
            </div>

            <!-- 6. Quick Create "New" Button -->
            @php
                $canCreateAnything = $user && (
                    $user->isSuperAdmin() ||
                    $user->isCompanyAdmin($tenant['id'] ?? null) ||
                    $user->hasPermission('appointments.create', $tenant['id'] ?? null) ||
                    $user->hasPermission('pos.create', $tenant['id'] ?? null) ||
                    $user->hasPermission('pos.access', $tenant['id'] ?? null) ||
                    $user->hasPermission('customers.create', $tenant['id'] ?? null) ||
                    $user->hasPermission('finance_expenses.create', $tenant['id'] ?? null)
                );
            @endphp
            @if($canCreateAnything)
            <div class="relative shrink-0">
                <button type="button"
                        id="quick-create-btn"
                        onclick="const el = document.getElementById('quick-create-menu'); el.classList.toggle('hidden');"
                        class="h-9 flex items-center gap-1.5 px-3 rounded-lg text-xs font-semibold text-white shadow-2xs hover:opacity-95 transition-opacity cursor-pointer shrink-0"
                        style="background-color: #161E54;"
                        title="Create New Record">
                    <x-icon name="plus" class="w-3.5 h-3.5 stroke-2" />
                    <span class="font-semibold">New</span>
                    <x-icon name="chevron-down" class="w-3 h-3 text-gray-300" />
                </button>
                <div id="quick-create-menu" class="hidden absolute right-0 mt-2 w-48 bg-white border border-[#E5E7EB] rounded-lg shadow-xl py-1 z-50 text-xs">
                    @if($user && ($user->isCompanyAdmin($tenant['id'] ?? null) || $user->hasPermission('appointments.create', $tenant['id'] ?? null)))
                        <button type="button" onclick="window.openModal('quick-modal-appointment'); document.getElementById('quick-create-menu').classList.add('hidden');"
                                class="w-full text-left px-3 py-2 text-[#111111] hover:bg-gray-50 flex items-center gap-2 cursor-pointer">
                            <x-icon name="calendar" class="w-4 h-4 text-indigo-600" /> New Appointment
                        </button>
                    @endif
                    @if($user && ($user->isCompanyAdmin($tenant['id'] ?? null) || $user->hasPermission('pos.create', $tenant['id'] ?? null) || $user->hasPermission('pos.access', $tenant['id'] ?? null)))
                        <a href="{{ route('pos.index') }}" class="w-full text-left px-3 py-2 text-[#111111] hover:bg-gray-50 flex items-center gap-2">
                            <x-icon name="pos" class="w-4 h-4 text-emerald-600" /> Open POS Sale
                        </a>
                    @endif
                    @if($user && ($user->isCompanyAdmin($tenant['id'] ?? null) || $user->hasPermission('customers.create', $tenant['id'] ?? null)))
                        <button type="button" onclick="window.openModal('quick-modal-customer'); document.getElementById('quick-create-menu').classList.add('hidden');"
                                class="w-full text-left px-3 py-2 text-[#111111] hover:bg-gray-50 flex items-center gap-2 cursor-pointer">
                            <x-icon name="customers" class="w-4 h-4 text-blue-600" /> Add Customer
                        </button>
                    @endif
                    @if($user && ($user->isCompanyAdmin($tenant['id'] ?? null) || $user->hasPermission('finance_expenses.create', $tenant['id'] ?? null)))
                        <button type="button" onclick="window.openModal('quick-modal-expense'); document.getElementById('quick-create-menu').classList.add('hidden');"
                                class="w-full text-left px-3 py-2 text-[#111111] hover:bg-gray-50 flex items-center gap-2 border-t border-gray-100 cursor-pointer">
                            <x-icon name="expenses" class="w-4 h-4 text-amber-600" /> Record Expense
                        </button>
                    @endif
                </div>
            </div>
            @endif

            <!-- 7. User Profile Dropdown -->
            <div class="relative shrink-0">
                <button type="button"
                        id="user-profile-btn"
                        onclick="const el = document.getElementById('user-profile-menu'); el.classList.toggle('hidden');"
                        class="h-9 flex items-center gap-2 p-1 pr-2 rounded-lg hover:bg-gray-100 border border-transparent hover:border-[#E5E7EB] focus:outline-none shrink-0 transition-colors cursor-pointer"
                        title="User Account">
                    <div class="w-7 h-7 rounded-full text-white text-xs font-semibold flex items-center justify-center border border-gray-300 shadow-2xs shrink-0"
                         style="background-color: #161E54;">
                        {{ strtoupper(substr($user?->name ?? 'User', 0, 2)) }}
                    </div>
                    <div class="hidden sm:flex flex-col text-left leading-tight max-w-[120px] lg:max-w-[160px] truncate">
                        <span class="text-xs font-semibold text-[#111111] truncate">{{ $user?->name ?? 'User' }}</span>
                        <span class="text-[10px] text-[#4A4A4A] truncate font-medium">
                            {{ $effectiveRole }}
                        </span>
                    </div>
                    <x-icon name="chevron-down" class="w-3 h-3 text-[#4A4A4A] hidden sm:block shrink-0" />
                </button>
                <div id="user-profile-menu" class="hidden absolute right-0 mt-2 w-64 bg-white border border-[#E5E7EB] rounded-lg shadow-xl py-1 z-50 text-xs">
                    <div class="px-3.5 py-2.5 border-b border-gray-100">
                        <div class="flex items-center gap-2 mb-2">
                            <div class="w-8 h-8 rounded-full text-white text-xs font-semibold flex items-center justify-center border border-gray-300 shadow-2xs shrink-0"
                                 style="background-color: #161E54;">
                                {{ strtoupper(substr($user?->name ?? 'User', 0, 2)) }}
                            </div>
                            <div class="min-w-0 flex-1">
                                <p class="font-bold text-[#111111] truncate">{{ $user?->name ?? 'User' }}</p>
                                <p class="text-[#4A4A4A] text-[11px] truncate">{{ $user?->email ?? '' }}</p>
                            </div>
                        </div>
                        <div class="flex items-center justify-between gap-1 pt-1 border-t border-gray-100">
                            <span class="text-[10px] text-gray-500 font-medium">Role:</span>
                            <span class="inline-block text-[10px] font-semibold px-2 py-0.5 rounded {{ $effectiveRole === 'Super Admin' ? 'bg-amber-100 text-amber-800' : ($effectiveRole === 'Salon Owner' ? 'bg-indigo-100 text-indigo-800' : ($effectiveRole === 'Branch Manager' ? 'bg-blue-100 text-blue-800' : 'bg-emerald-50 text-emerald-700')) }}">
                                {{ $effectiveRole }}
                            </span>
                        </div>
                        <div class="flex items-center justify-between gap-1 pt-1 text-[11px] text-gray-600 truncate">
                            <span class="text-[10px] text-gray-500 font-medium">Company:</span>
                            <span class="font-medium text-[#111111] truncate max-w-[150px]" title="{{ $tenant['name'] }}">🏛️ {{ $tenant['name'] }}</span>
                        </div>
                        <div class="flex items-center justify-between gap-1 pt-0.5 text-[11px] text-gray-600 truncate">
                            <span class="text-[10px] text-gray-500 font-medium">Branch:</span>
                            <span class="font-medium text-[#111111] truncate max-w-[150px]" title="{{ $activeBranch['name'] ?? 'Main Branch' }}">📍 {{ $activeBranch['name'] ?? 'Main Branch' }}</span>
                        </div>
                    </div>

                    @if($user && $user->isSuperAdmin() && session('impersonated_tenant_id'))
                        <div class="px-3 py-2 bg-amber-50/70 border-b border-gray-100 flex flex-col gap-0.5">
                            <span class="text-[10px] text-amber-800 font-semibold uppercase tracking-wider">Active Workspace</span>
                            <span class="font-bold text-[#111111] truncate" title="{{ $tenant['name'] }}">🏛️ {{ $tenant['name'] }}</span>
                        </div>
                        <a href="{{ route('super-admin.stop-impersonating.get') }}" class="flex items-center gap-2 px-3 py-2 text-rose-600 hover:bg-rose-50 font-semibold">
                            <x-icon name="logout" class="w-4 h-4 text-rose-500" /> Exit Company Context
                        </a>
                        <div class="border-t border-gray-100 my-1"></div>
                    @endif

                    <!-- User Account Actions -->
                    <button type="button"
                            onclick="window.openModal('user-profile-modal'); document.getElementById('user-profile-menu').classList.add('hidden');"
                            class="w-full text-left flex items-center gap-2 px-3 py-2 text-[#4A4A4A] hover:text-[#111111] hover:bg-gray-50 cursor-pointer">
                        <x-icon name="user" class="w-4 h-4 text-gray-400" /> My Profile
                    </button>
                    <button type="button"
                            onclick="window.openModal('change-password-modal'); document.getElementById('user-profile-menu').classList.add('hidden');"
                            class="w-full text-left flex items-center gap-2 px-3 py-2 text-[#4A4A4A] hover:text-[#111111] hover:bg-gray-50 cursor-pointer">
                        <x-icon name="lock" class="w-4 h-4 text-gray-400" /> Change Password
                    </button>

                    @if($user && ($user->isCompanyAdmin($tenant['id'] ?? null) || $user->hasPermission('admin_settings.view', $tenant['id'] ?? null)))
                        <a href="{{ route('admin.settings') }}" class="flex items-center gap-2 px-3 py-2 text-[#4A4A4A] hover:text-[#111111] hover:bg-gray-50">
                            <x-icon name="settings" class="w-4 h-4 text-gray-400" /> Salon Settings
                        </a>
                    @endif

                    @if($user && ($user->isCompanyAdmin($tenant['id'] ?? null) || $user->hasPermission('admin_roles.view', $tenant['id'] ?? null)))
                        <a href="{{ route('admin.roles') }}" class="flex items-center gap-2 px-3 py-2 text-[#4A4A4A] hover:text-[#111111] hover:bg-gray-50">
                            <x-icon name="roles" class="w-4 h-4 text-gray-400" /> Roles & Permissions
                        </a>
                    @endif

                    @if($user && $user->isSuperAdmin())
                        <a href="{{ route('super-admin.dashboard') }}" class="flex items-center gap-2 px-3 py-2 text-amber-700 hover:bg-amber-50 font-semibold">
                            <x-icon name="admin" class="w-4 h-4 text-amber-500" /> Platform Super Admin Console
                        </a>
                    @endif

                    <div class="border-t border-gray-100 my-1"></div>
                    @if($user)
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" class="w-full text-left flex items-center gap-2 px-3 py-2 text-rose-600 hover:bg-rose-50 cursor-pointer">
                                <x-icon name="logout" class="w-4 h-4 text-rose-500" /> Sign Out
                            </button>
                        </form>
                    @else
                        <a href="{{ route('login') }}" class="flex items-center gap-2 px-3 py-2 text-indigo-600 hover:bg-indigo-50 font-semibold">
                            <x-icon name="login" class="w-4 h-4 text-indigo-600" /> Sign In
                        </a>
                    @endif
                </div>
            </div>

        </div>
    </div>

    <!-- User Profile Modal -->
    <x-modal id="user-profile-modal" title="My Account Profile" maxWidth="max-w-md" subtitle="Authenticated user information and active company role">
        <div class="space-y-4 text-xs">
            <div class="flex items-center gap-3 p-3 bg-gray-50 border border-gray-200 rounded-lg">
                <div class="w-12 h-12 rounded-full text-white text-base font-bold flex items-center justify-center border border-gray-300 shadow-2xs shrink-0"
                     style="background-color: #161E54;">
                    {{ strtoupper(substr($user?->name ?? 'User', 0, 2)) }}
                </div>
                <div class="min-w-0 flex-1">
                    <h4 class="font-bold text-gray-900 text-sm truncate">{{ $user?->name ?? 'User' }}</h4>
                    <p class="text-gray-500 text-xs truncate">{{ $user?->email ?? '' }}</p>
                    <span class="inline-block mt-1 text-[10px] font-semibold px-2 py-0.5 rounded {{ $effectiveRole === 'Super Admin' ? 'bg-amber-100 text-amber-800' : ($effectiveRole === 'Salon Owner' ? 'bg-indigo-100 text-indigo-800' : ($effectiveRole === 'Branch Manager' ? 'bg-blue-100 text-blue-800' : 'bg-emerald-50 text-emerald-700')) }}">
                        {{ $effectiveRole }}
                    </span>
                </div>
            </div>

            <div class="grid grid-cols-2 gap-3 text-xs">
                <div class="p-2.5 bg-gray-50 rounded-lg border border-gray-200">
                    <span class="text-[10px] uppercase font-semibold text-gray-500 block mb-0.5">Active Company</span>
                    <span class="font-bold text-gray-900 block truncate" title="{{ $tenant['name'] }}">🏛️ {{ $tenant['name'] }}</span>
                </div>
                <div class="p-2.5 bg-gray-50 rounded-lg border border-gray-200">
                    <span class="text-[10px] uppercase font-semibold text-gray-500 block mb-0.5">Assigned Branch</span>
                    <span class="font-bold text-gray-900 block truncate" title="{{ $activeBranch['name'] ?? 'Main Branch' }}">📍 {{ $activeBranch['name'] ?? 'Main Branch' }}</span>
                </div>
                <div class="p-2.5 bg-gray-50 rounded-lg border border-gray-200">
                    <span class="text-[10px] uppercase font-semibold text-gray-500 block mb-0.5">Phone</span>
                    <span class="font-medium text-gray-900 block truncate">{{ $user?->phone ?: 'Not provided' }}</span>
                </div>
                <div class="p-2.5 bg-gray-50 rounded-lg border border-gray-200">
                    <span class="text-[10px] uppercase font-semibold text-gray-500 block mb-0.5">Account Status</span>
                    <span class="font-semibold text-emerald-700 block">{{ ucfirst($user?->status ?? 'active') }}</span>
                </div>
            </div>

            <div class="pt-3 border-t border-gray-200 flex items-center justify-between">
                <button type="button"
                        onclick="window.closeModal('user-profile-modal'); window.openModal('change-password-modal');"
                        class="btn-secondary text-xs flex items-center gap-1.5">
                    <x-icon name="lock" class="w-3.5 h-3.5 text-gray-500" /> Change Password
                </button>
                <button type="button" onclick="window.closeModal('user-profile-modal')" class="btn-primary text-xs">
                    Close
                </button>
            </div>
        </div>
    </x-modal>

    <!-- Mobile Secondary Toolbar: Search, Company Selector, Branch Selector, Date/Time -->
    <div class="md:hidden border-t border-[#E5E7EB] bg-[#F7F8FB] px-3 py-2 flex items-center gap-2 overflow-x-auto">
        <!-- 2. Global Search (Mobile) -->
        <button type="button"
                onclick="window.openModal('global-search-modal')"
                class="h-8 flex items-center gap-1.5 px-2.5 text-xs text-[#4A4A4A] bg-white border border-[#E5E7EB] rounded-lg shrink-0 shadow-2xs hover:bg-gray-50 cursor-pointer">
            <x-icon name="search" class="w-3.5 h-3.5 text-[#4A4A4A] shrink-0" />
            <span>Search</span>
        </button>

        <!-- 3. Company Selector (Mobile) -->
        @if($user && $user->isSuperAdmin())
            <select id="tenant-select-mobile"
                    onchange="if(this.value){ window.location.href = '{{ url('/super-admin/impersonate') }}/' + this.value + '?redirect_to=' + encodeURIComponent(window.location.href); } else { window.location.href = '{{ route('super-admin.stop-impersonating') }}?redirect_to=' + encodeURIComponent(window.location.href); }"
                    class="h-8 text-xs font-semibold text-[#111111] bg-white border border-[#E5E7EB] rounded-lg px-2 focus:outline-none focus:ring-1 focus:ring-[#161E54] shrink-0 max-w-[150px] truncate shadow-2xs cursor-pointer">
                <option value="" {{ empty(session('impersonated_tenant_id')) ? 'selected' : '' }}>
                    🏛️ All Companies
                </option>
                @foreach($tenants as $t)
                    <option value="{{ $t['id'] }}" {{ session('impersonated_tenant_id') == $t['id'] ? 'selected' : '' }}>
                        🏛️ {{ $t['name'] }}
                    </option>
                @endforeach
            </select>
        @elseif(!empty($tenants))
            <select id="tenant-select-mobile"
                    onchange="const url = new URL(window.location.href); url.searchParams.set('tenant_id', this.value); window.location.href = url.toString();"
                    class="h-8 text-xs font-semibold text-[#111111] bg-white border border-[#E5E7EB] rounded-lg px-2 focus:outline-none focus:ring-1 focus:ring-[#161E54] shrink-0 max-w-[150px] truncate shadow-2xs cursor-pointer">
                @foreach($tenants as $t)
                    <option value="{{ $t['id'] }}" {{ ($tenant['id'] ?? null) == $t['id'] ? 'selected' : '' }}>
                        🏛️ {{ $t['name'] }}
                    </option>
                @endforeach
            </select>
        @endif

        <!-- 4. Branch Selector (Mobile) -->
        @if(!empty($branches))
            <select id="branch-select-mobile"
                    onchange="window.showToast('Branch switched to ' + this.options[this.selectedIndex].text, 'info');"
                    class="h-8 text-xs font-medium text-[#111111] bg-white border border-[#E5E7EB] rounded-lg px-2 focus:outline-none focus:ring-1 focus:ring-[#161E54] shrink-0 max-w-[120px] truncate shadow-2xs cursor-pointer">
                @foreach($branches as $b)
                    <option value="{{ $b['id'] }}" {{ ($activeBranch['id'] ?? null) == $b['id'] ? 'selected' : '' }}>
                        📍 {{ $b['name'] }}
                    </option>
                @endforeach
            </select>
        @endif

        <!-- 5. Date & Time (Mobile) -->
        <div class="h-8 flex items-center gap-1.5 px-2 bg-white border border-[#E5E7EB] rounded-lg text-xs text-[#4A4A4A] whitespace-nowrap shrink-0 shadow-2xs">
            <x-icon name="calendar" class="w-3 h-3 text-[#4A4A4A] shrink-0" />
            <span class="font-medium text-[#111111] text-[11px]">{{ now()->format('M d') }}</span>
            <span class="text-gray-300">•</span>
            <span id="live-time-display-mobile" class="live-time-display font-mono text-[#4A4A4A] text-[11px]">{{ now()->format('h:i A') }}</span>
        </div>
    </div>
</header>

<script>
    function toggleAppSidebar(e) {
        if (window.innerWidth >= 1024) {
            if (e) e.stopPropagation();
            const sidebar = document.getElementById('app-sidebar');
            const mainWrapper = document.querySelector('.lg\\:pl-64');
            if (sidebar) sidebar.classList.toggle('lg:-translate-x-full');
            if (mainWrapper) mainWrapper.classList.toggle('lg:pl-0');
        }
    }

    document.addEventListener('click', function (e) {
        const quickMenu = document.getElementById('quick-create-menu');
        const quickBtn = document.getElementById('quick-create-btn');
        if (quickMenu && !quickMenu.classList.contains('hidden')) {
            if (!quickMenu.contains(e.target) && !quickBtn?.contains(e.target)) {
                quickMenu.classList.add('hidden');
            }
        }
        const profileMenu = document.getElementById('user-profile-menu');
        const profileBtn = document.getElementById('user-profile-btn');
        if (profileMenu && !profileMenu.classList.contains('hidden')) {
            if (!profileMenu.contains(e.target) && !profileBtn?.contains(e.target)) {
                profileMenu.classList.add('hidden');
            }
        }
    });

    function updateLiveClocks() {
        const now = new Date();
        const timeStr = now.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });
        document.querySelectorAll('.live-time-display').forEach(el => {
            el.innerText = timeStr;
        });
    }
    setInterval(updateLiveClocks, 1000);
</script>
