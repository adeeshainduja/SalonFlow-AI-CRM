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
            $tenant = ['id' => null, 'name' => 'Platform Workspace', 'currency' => '$'];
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
    $activeBranch = $currentBranch ?? ($branches[0] ?? ['id' => null, 'name' => 'No Branch Assigned']);
@endphp

@if(session('impersonated_tenant_id'))
    <div class="bg-amber-500 text-slate-950 font-semibold px-4 py-1.5 text-xs flex items-center justify-between shadow-xs sticky top-0 z-40 border-b border-amber-600">
        <div class="flex items-center gap-2">
            <span>⚡ <strong>SUPER ADMIN CONTEXT:</strong> Currently managing workspace <span class="underline">{{ $tenant['name'] }}</span></span>
        </div>
        <a href="{{ route('super-admin.stop-impersonating') }}" class="font-bold text-xs bg-[#161E54] hover:bg-[#0F153B] text-white px-3 py-1 rounded transition-colors shadow-2xs">
            Exit Company Context ✕
        </a>
    </div>
@endif

<header class="h-16 bg-white border-b border-gray-200 sticky top-0 z-30 flex items-center justify-between px-4 lg:px-6">

    <!-- Left: Mobile Toggle & Global Search -->
    <div class="flex items-center gap-3 lg:gap-5 flex-1 max-w-xl">
        <!-- Mobile Sidebar Toggle -->
        <button id="mobile-menu-toggle" type="button" class="lg:hidden p-2 text-gray-500 hover:text-gray-900 rounded-lg hover:bg-gray-100 focus:outline-none">
            <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
            </svg>
        </button>

        <!-- Global Search Trigger -->
        <div class="relative w-full max-w-md">
            <button type="button"
                    onclick="window.openModal('global-search-modal')"
                    class="w-full flex items-center justify-between pl-3 pr-2.5 py-1.5 text-xs text-gray-500 bg-gray-50 hover:bg-gray-100 border border-gray-200 rounded-lg transition-all text-left">
                <span class="flex items-center gap-2 truncate">
                    <x-icon name="search" class="w-4 h-4 text-gray-400 shrink-0" />
                    <span class="text-gray-400">Search customers, bookings, services...</span>
                </span>
                <kbd class="hidden sm:inline-flex items-center gap-0.5 font-mono text-[10px] text-gray-400 bg-white border border-gray-200 px-1.5 py-0.5 rounded shadow-2xs">⌘K</kbd>
            </button>
        </div>
    </div>

    <!-- Right: Tenant/Branch Selector, AI Assistant, Date/Time, Quick Create, Notifications, Profile -->
    <div class="flex items-center gap-2 lg:gap-3">

        <!-- Multi-Tenant Salon Selector -->
        @if($user && $user->isSuperAdmin())
            <div class="hidden md:flex items-center">
                <select id="tenant-select"
                        onchange="if(this.value){ window.location.href = '{{ url('/super-admin/impersonate') }}/' + this.value; } else { window.location.href = '{{ route('super-admin.stop-impersonating') }}'; }"
                        class="text-xs font-semibold text-gray-700 bg-gray-50 border border-gray-200 rounded-lg px-2.5 py-1.5 focus:outline-none focus:ring-1 focus:ring-navy cursor-pointer">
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
                        class="text-xs font-semibold text-gray-700 bg-gray-50 border border-gray-200 rounded-lg px-2.5 py-1.5 focus:outline-none focus:ring-1 focus:ring-navy cursor-pointer">
                    @foreach($tenants as $t)
                        <option value="{{ $t['id'] }}" {{ ($tenant['id'] ?? null) == $t['id'] ? 'selected' : '' }}>
                            🏛️ {{ $t['name'] }}
                        </option>
                    @endforeach
                </select>
            </div>
        @endif

        <!-- Branch Selector -->
        @if(!empty($branches))
            <div class="flex items-center">
                <select id="branch-select"
                        onchange="window.showToast('Branch switched to ' + this.options[this.selectedIndex].text, 'info');"
                        class="text-xs font-medium text-gray-700 bg-white border border-gray-200 rounded-lg px-2.5 py-1.5 focus:outline-none focus:ring-1 focus:ring-navy cursor-pointer shadow-2xs">
                    @foreach($branches as $b)
                        <option value="{{ $b['id'] }}" {{ ($activeBranch['id'] ?? null) == $b['id'] ? 'selected' : '' }}>
                            📍 {{ $b['name'] }}
                        </option>
                    @endforeach
                </select>
            </div>
        @endif

        <!-- Live Date & Clock -->
        <div class="hidden xl:flex items-center gap-1.5 px-2.5 py-1 bg-gray-50 border border-gray-200 rounded-lg text-xs text-gray-600">
            <x-icon name="calendar" class="w-3.5 h-3.5 text-gray-400" />
            <span class="font-medium text-gray-800">{{ now()->format('M d, Y') }}</span>
            <span class="text-gray-300">•</span>
            <span id="live-time-display" class="font-mono text-gray-500">{{ now()->format('h:i A') }}</span>
        </div>

        <!-- AI Assistant Quick Launch -->
        <button type="button"
                onclick="window.openModal('ai-quick-drawer')"
                class="flex items-center gap-1.5 px-2.5 py-1.5 rounded-lg text-xs font-medium text-indigo-700 bg-indigo-50 border border-indigo-200 hover:bg-indigo-100 transition-colors cursor-pointer group"
                title="Open AI Business Assistant">
            <span class="relative flex h-2 w-2">
                <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-indigo-400 opacity-75"></span>
                <span class="relative inline-flex rounded-full h-2 w-2 bg-indigo-600"></span>
            </span>
            <x-icon name="sparkles" class="w-3.5 h-3.5 text-indigo-600 group-hover:scale-110 transition-transform" />
            <span class="hidden sm:inline font-semibold">Ask AI</span>
        </button>

        <!-- Quick Create Dropdown -->
        <div class="relative" x-data="{ open: false }">
            <button type="button"
                    onclick="const el = document.getElementById('quick-create-menu'); el.classList.toggle('hidden');"
                    class="flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-medium text-white shadow-2xs hover:opacity-95 transition-opacity"
                    style="background-color: #161E54;">
                <x-icon name="plus" class="w-3.5 h-3.5 stroke-2" />
                <span class="hidden sm:inline font-semibold">New</span>
                <x-icon name="chevron-down" class="w-3 h-3 text-gray-300" />
            </button>
            <div id="quick-create-menu" class="hidden absolute right-0 mt-2 w-48 bg-white border border-gray-200 rounded-lg shadow-xl py-1 z-50 text-xs">
                <button type="button" onclick="window.openModal('quick-modal-appointment'); document.getElementById('quick-create-menu').classList.add('hidden');"
                        class="w-full text-left px-3 py-2 text-gray-700 hover:bg-gray-50 flex items-center gap-2">
                    <x-icon name="calendar" class="w-4 h-4 text-indigo-600" /> New Appointment
                </button>
                <a href="{{ route('pos.index') }}" class="w-full text-left px-3 py-2 text-gray-700 hover:bg-gray-50 flex items-center gap-2">
                    <x-icon name="pos" class="w-4 h-4 text-emerald-600" /> Open POS Sale
                </a>
                <button type="button" onclick="window.openModal('quick-modal-customer'); document.getElementById('quick-create-menu').classList.add('hidden');"
                        class="w-full text-left px-3 py-2 text-gray-700 hover:bg-gray-50 flex items-center gap-2">
                    <x-icon name="customers" class="w-4 h-4 text-blue-600" /> Add Customer
                </button>
                <button type="button" onclick="window.openModal('quick-modal-expense'); document.getElementById('quick-create-menu').classList.add('hidden');"
                        class="w-full text-left px-3 py-2 text-gray-700 hover:bg-gray-50 flex items-center gap-2 border-t border-gray-100">
                    <x-icon name="expenses" class="w-4 h-4 text-amber-600" /> Record Expense
                </button>
            </div>
        </div>

        <!-- Notifications Popover -->
        <div class="relative">
            <button type="button"
                    onclick="const el = document.getElementById('notifications-menu'); el.classList.toggle('hidden');"
                    class="p-2 text-gray-500 hover:text-gray-900 rounded-lg hover:bg-gray-100 relative focus:outline-none">
                <x-icon name="bell" class="w-4 h-4" />
                <span class="absolute top-1.5 right-1.5 w-2 h-2 bg-rose-500 rounded-full"></span>
            </button>
            <div id="notifications-menu" class="hidden absolute right-0 mt-2 w-80 bg-white border border-gray-200 rounded-lg shadow-xl py-2 z-50">
                <div class="px-4 py-1.5 border-b border-gray-100 flex items-center justify-between">
                    <span class="text-xs font-bold text-gray-900">Notifications</span>
                    <span class="text-[10px] text-gray-500">3 unread</span>
                </div>
                <div class="divide-y divide-gray-100 text-xs">
                    <div class="px-4 py-2.5 hover:bg-gray-50 flex gap-2.5">
                        <span class="w-2 h-2 rounded-full bg-emerald-500 mt-1 shrink-0"></span>
                        <div>
                            <p class="font-medium text-gray-900">AI Call Agent booked appointment</p>
                            <p class="text-gray-500 text-[11px]">Sarah Jenkins for Signature Balayage at 10:00 AM</p>
                            <span class="text-[10px] text-gray-400">12 min ago</span>
                        </div>
                    </div>
                    <div class="px-4 py-2.5 hover:bg-gray-50 flex gap-2.5">
                        <span class="w-2 h-2 rounded-full bg-amber-500 mt-1 shrink-0"></span>
                        <div>
                            <p class="font-medium text-gray-900">Low Stock Alert</p>
                            <p class="text-gray-500 text-[11px]">Rosehip Botanical Cleanser (2 left in stock)</p>
                            <span class="text-[10px] text-gray-400">45 min ago</span>
                        </div>
                    </div>
                    <div class="px-4 py-2.5 hover:bg-gray-50 flex gap-2.5">
                        <span class="w-2 h-2 rounded-full bg-blue-500 mt-1 shrink-0"></span>
                        <div>
                            <p class="font-medium text-gray-900">New Client Review (5.0 ★)</p>
                            <p class="text-gray-500 text-[11px]">"Elena is a miracle worker with blonde toner!"</p>
                            <span class="text-[10px] text-gray-400">2 hours ago</span>
                        </div>
                    </div>
                </div>
                <div class="px-4 pt-2 border-t border-gray-100 text-center">
                    <a href="{{ route('admin.activity-log') }}" class="text-[11px] text-navy font-semibold hover:underline">View activity log</a>
                </div>
            </div>
        </div>

        <!-- User Profile Dropdown -->
        <div class="relative">
            <button type="button"
                    onclick="const el = document.getElementById('user-profile-menu'); el.classList.toggle('hidden');"
                    class="flex items-center gap-2 p-1 rounded-lg hover:bg-gray-100 focus:outline-none">
                <div class="w-8 h-8 rounded-full text-white text-xs font-semibold flex items-center justify-center border border-gray-300 shadow-2xs"
                     style="background-color: #161E54;">
                    {{ strtoupper(substr($user?->name ?? 'User', 0, 2)) }}
                </div>
                <div class="hidden md:flex flex-col text-left">
                    <span class="text-xs font-semibold text-gray-900 leading-tight">{{ $user?->name ?? 'User' }}</span>
                    <span class="text-[10px] text-gray-500">
                        {{ $user?->isSuperAdmin() ? 'Platform Super Admin' : ($user ? 'Company Member' : 'Guest') }}
                    </span>
                </div>
                <x-icon name="chevron-down" class="w-3 h-3 text-gray-400 hidden md:block" />
            </button>
            <div id="user-profile-menu" class="hidden absolute right-0 mt-2 w-56 bg-white border border-gray-200 rounded-lg shadow-xl py-1 z-50 text-xs">
                <div class="px-3 py-2 border-b border-gray-100">
                    <p class="font-semibold text-gray-900">{{ $user?->name ?? 'User' }}</p>
                    <p class="text-gray-500 text-[11px] truncate">{{ $user?->email ?? '' }}</p>
                    <span class="inline-block mt-1 text-[10px] font-semibold {{ $user?->isSuperAdmin() ? 'bg-amber-100 text-amber-800' : 'bg-emerald-50 text-emerald-700' }} px-1.5 py-0.5 rounded">
                        {{ $user?->isSuperAdmin() ? 'Platform Super Admin' : ($user ? 'Company Administrator' : 'Guest') }}
                    </span>
                </div>
                <a href="{{ route('admin.settings') }}" class="flex items-center gap-2 px-3 py-2 text-gray-700 hover:bg-gray-50">
                    <x-icon name="settings" class="w-4 h-4 text-gray-400" /> Salon Settings
                </a>
                <a href="{{ route('admin.roles') }}" class="flex items-center gap-2 px-3 py-2 text-gray-700 hover:bg-gray-50">
                    <x-icon name="roles" class="w-4 h-4 text-gray-400" /> Roles & Permissions
                </a>
                @if($user && $user->isSuperAdmin())
                    <a href="{{ route('super-admin.dashboard') }}" class="flex items-center gap-2 px-3 py-2 text-amber-700 hover:bg-amber-50 font-semibold">
                        <x-icon name="admin" class="w-4 h-4 text-amber-500" /> Platform Super Admin Console
                    </a>
                @endif
                <div class="border-t border-gray-100 my-1"></div>
                @if($user)
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="w-full text-left flex items-center gap-2 px-3 py-2 text-rose-600 hover:bg-rose-50">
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
</header>
