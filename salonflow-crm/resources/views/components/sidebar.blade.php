@props(['currentTenant' => null])

@php
    $tenant = $currentTenant ?? null;
    if (!$tenant) {
        $contextTenant = \App\Services\TenantContext::getTenant();
        if ($contextTenant) {
            $tenant = [
                'id' => $contextTenant->id,
                'name' => $contextTenant->business_name,
            ];
        } else {
            $tenant = ['id' => null, 'name' => 'SalonFlow SaaS'];
        }
    }
    $currentRoute = request()->route() ? request()->route()->getName() : '';
    $tenantId = is_array($tenant) ? ($tenant['id'] ?? null) : ($tenant->id ?? null);

    // Resolve public booking website URL from current company configuration
    $customWebsiteSetting = \App\Models\TenantSetting::where('tenant_id', $tenantId)
        ->whereIn('key', ['custom_website_url', 'website_url', 'booking_website_url'])
        ->whereNotNull('value')
        ->where('value', '!=', '')
        ->value('value');

    $portalUrl = !empty($customWebsiteSetting)
        ? $customWebsiteSetting
        : route('booking.index', ['tenant_id' => $tenantId]);
@endphp

<!-- Sidebar Backdrop for Mobile -->
<div id="mobile-sidebar-backdrop" class="fixed inset-0 z-40 bg-black/60 backdrop-blur-xs hidden lg:hidden"></div>

<!-- Sidebar Container -->
<aside id="app-sidebar"
    class="fixed top-0 bottom-0 left-0 z-50 w-64 text-white flex flex-col transition-transform duration-300 ease-in-out -translate-x-full lg:translate-x-0 shadow-2xl border-r border-white/10"
    style="background-color: #161E54;">

    <!-- Brand Header -->
    <div class="h-16 flex items-center justify-between px-5 border-b border-white/10 shrink-0">
        <a href="{{ route('dashboard') }}" class="flex items-center gap-3 group">
            <div class="w-9 h-9 rounded-lg bg-white/10 flex items-center justify-center text-white border border-white/20 group-hover:scale-105 transition-transform">
                <x-icon name="sparkles" class="w-5 h-5 text-indigo-300" />
            </div>
            <div class="flex flex-col">
                <span class="font-bold text-base tracking-wide text-white flex items-center gap-1.5 leading-tight">
                    SalonFlow
                    <span class="text-[10px] font-semibold bg-indigo-500/30 text-indigo-200 border border-indigo-400/30 px-1.5 py-0.2 rounded">AI CRM</span>
                </span>
                <span class="text-[11px] text-gray-300 truncate max-w-[140px]">{{ $tenant['name'] }}</span>
            </div>
        </a>
    </div>

    <!-- Navigation Scroll Area -->
    <div class="flex-1 overflow-y-auto py-4 px-3 space-y-4">

        <!-- MAIN -->
        <div>
            <div class="px-3 pb-1 text-[11px] font-semibold tracking-wider text-gray-400 uppercase">Main</div>
            <div class="space-y-1">
                <a href="{{ route('dashboard') }}"
                   class="flex items-center gap-3 px-3 py-2 rounded-lg text-sm transition-all {{ request()->routeIs('dashboard') ? 'sidebar-link-active' : 'text-gray-300 hover:text-white hover:bg-white/10' }}">
                    <x-icon name="dashboard" class="w-4 h-4 shrink-0" />
                    <span>Dashboard</span>
                </a>
                <a href="{{ route('pos.index') }}"
                   class="flex items-center gap-3 px-3 py-2 rounded-lg text-sm transition-all {{ request()->routeIs('pos.*') ? 'sidebar-link-active' : 'text-gray-300 hover:text-white hover:bg-white/10' }}">
                    <x-icon name="pos" class="w-4 h-4 shrink-0 text-emerald-400" />
                    <span class="font-medium">POS Terminal</span>
                    <span class="ml-auto text-[10px] bg-emerald-500/20 text-emerald-300 border border-emerald-500/30 px-1.5 py-0.5 rounded font-mono">LIVE</span>
                </a>
            </div>
        </div>

        <!-- OPERATIONS (Accordion) -->
        <div>
            <button type="button"
                    data-sidebar-accordion="accordion-operations"
                    class="w-full flex items-center justify-between px-3 py-2 rounded-lg text-xs font-semibold tracking-wider text-gray-300 hover:text-white hover:bg-white/5 uppercase transition-colors">
                <span class="flex items-center gap-2">
                    <x-icon name="calendar" class="w-4 h-4 text-indigo-300" />
                    Operations
                </span>
                <x-icon name="chevron-right" class="w-3.5 h-3.5 transition-transform duration-200 text-gray-400" data-accordion-chevron />
            </button>
            <div id="accordion-operations" data-accordion-menu class="space-y-0.5 pl-3 mt-1 {{ request()->routeIs('operations.*') ? '' : 'hidden' }}">
                <a href="{{ route('operations.calendar') }}" class="flex items-center gap-2.5 px-3 py-1.5 rounded-md text-xs transition-all {{ request()->routeIs('operations.calendar') ? 'sidebar-link-active' : 'text-gray-300 hover:text-white hover:bg-white/10' }}">
                    <x-icon name="calendar" class="w-3.5 h-3.5 opacity-80" /> Calendar
                </a>
                <a href="{{ route('operations.appointments') }}" class="flex items-center gap-2.5 px-3 py-1.5 rounded-md text-xs transition-all {{ request()->routeIs('operations.appointments') ? 'sidebar-link-active' : 'text-gray-300 hover:text-white hover:bg-white/10' }}">
                    <x-icon name="appointments" class="w-3.5 h-3.5 opacity-80" /> Appointments
                </a>
                <a href="{{ route('operations.customers') }}" class="flex items-center gap-2.5 px-3 py-1.5 rounded-md text-xs transition-all {{ request()->routeIs('operations.customers') ? 'sidebar-link-active' : 'text-gray-300 hover:text-white hover:bg-white/10' }}">
                    <x-icon name="customers" class="w-3.5 h-3.5 opacity-80" /> Customers
                </a>
                <a href="{{ route('operations.services') }}" class="flex items-center gap-2.5 px-3 py-1.5 rounded-md text-xs transition-all {{ request()->routeIs('operations.services*') ? 'sidebar-link-active' : 'text-gray-300 hover:text-white hover:bg-white/10' }}">
                    <x-icon name="services" class="w-3.5 h-3.5 opacity-80" /> Services
                </a>
                <a href="{{ route('operations.packages') }}" class="flex items-center gap-2.5 px-3 py-1.5 rounded-md text-xs transition-all {{ request()->routeIs('operations.packages*') ? 'sidebar-link-active' : 'text-gray-300 hover:text-white hover:bg-white/10' }}">
                    <x-icon name="services" class="w-3.5 h-3.5 opacity-80" /> Packages
                </a>
                <a href="{{ route('operations.staff') }}" class="flex items-center gap-2.5 px-3 py-1.5 rounded-md text-xs transition-all {{ request()->routeIs('operations.staff') ? 'sidebar-link-active' : 'text-gray-300 hover:text-white hover:bg-white/10' }}">
                    <x-icon name="staff" class="w-3.5 h-3.5 opacity-80" /> Staff
                </a>
                <a href="{{ route('operations.stylist-levels') }}" class="flex items-center gap-2.5 px-3 py-1.5 rounded-md text-xs transition-all {{ request()->routeIs('operations.stylist-levels*') ? 'sidebar-link-active' : 'text-gray-300 hover:text-white hover:bg-white/10' }}">
                    <x-icon name="staff" class="w-3.5 h-3.5 opacity-80" /> Stylist Levels
                </a>
                <a href="{{ route('operations.branches') }}" class="flex items-center gap-2.5 px-3 py-1.5 rounded-md text-xs transition-all {{ request()->routeIs('operations.branches') ? 'sidebar-link-active' : 'text-gray-300 hover:text-white hover:bg-white/10' }}">
                    <x-icon name="branches" class="w-3.5 h-3.5 opacity-80" /> Branches
                </a>
                <a href="{{ route('operations.rooms-resources') }}" class="flex items-center gap-2.5 px-3 py-1.5 rounded-md text-xs transition-all {{ request()->routeIs('operations.rooms-resources') ? 'sidebar-link-active' : 'text-gray-300 hover:text-white hover:bg-white/10' }}">
                    <x-icon name="rooms" class="w-3.5 h-3.5 opacity-80" /> Rooms & Resources
                </a>
                <a href="{{ route('operations.waitlist') }}" class="flex items-center gap-2.5 px-3 py-1.5 rounded-md text-xs transition-all {{ request()->routeIs('operations.waitlist') ? 'sidebar-link-active' : 'text-gray-300 hover:text-white hover:bg-white/10' }}">
                    <x-icon name="waitlist" class="w-3.5 h-3.5 opacity-80" /> Waitlist
                </a>
            </div>
        </div>

        <!-- FINANCE (Accordion) -->
        <div>
            <button type="button"
                    data-sidebar-accordion="accordion-finance"
                    class="w-full flex items-center justify-between px-3 py-2 rounded-lg text-xs font-semibold tracking-wider text-gray-300 hover:text-white hover:bg-white/5 uppercase transition-colors">
                <span class="flex items-center gap-2">
                    <x-icon name="finance" class="w-4 h-4 text-emerald-300" />
                    Finance
                </span>
                <x-icon name="chevron-right" class="w-3.5 h-3.5 transition-transform duration-200 text-gray-400" data-accordion-chevron />
            </button>
            <div id="accordion-finance" data-accordion-menu class="space-y-0.5 pl-3 mt-1 {{ (request()->routeIs('finance.*') && !request()->routeIs('finance.settings*') && !request()->routeIs('finance.rules-settings*') && !request()->routeIs('admin.finance-settings*')) ? '' : 'hidden' }}">
                <a href="{{ route('finance.overview') }}" class="flex items-center gap-2.5 px-3 py-1.5 rounded-md text-xs transition-all {{ request()->routeIs('finance.overview') ? 'sidebar-link-active' : 'text-gray-300 hover:text-white hover:bg-white/10' }}">
                    <x-icon name="finance" class="w-3.5 h-3.5 opacity-80" /> Overview
                </a>
                <a href="{{ route('finance.sales') }}" class="flex items-center gap-2.5 px-3 py-1.5 rounded-md text-xs transition-all {{ request()->routeIs('finance.sales') ? 'sidebar-link-active' : 'text-gray-300 hover:text-white hover:bg-white/10' }}">
                    <x-icon name="sales" class="w-3.5 h-3.5 opacity-80" /> Sales
                </a>
                <a href="{{ route('finance.payroll') }}" class="flex items-center gap-2.5 px-3 py-1.5 rounded-md text-xs transition-all {{ request()->routeIs('finance.payroll') ? 'sidebar-link-active' : 'text-gray-300 hover:text-white hover:bg-white/10' }}">
                    <x-icon name="payroll" class="w-3.5 h-3.5 opacity-80" /> Payroll
                </a>
                <a href="{{ route('finance.expenses') }}" class="flex items-center gap-2.5 px-3 py-1.5 rounded-md text-xs transition-all {{ request()->routeIs('finance.expenses') ? 'sidebar-link-active' : 'text-gray-300 hover:text-white hover:bg-white/10' }}">
                    <x-icon name="expenses" class="w-3.5 h-3.5 opacity-80" /> Expenses
                </a>
                <a href="{{ route('finance.commissions') }}" class="flex items-center gap-2.5 px-3 py-1.5 rounded-md text-xs transition-all {{ request()->routeIs('finance.commissions') ? 'sidebar-link-active' : 'text-gray-300 hover:text-white hover:bg-white/10' }}">
                    <x-icon name="commissions" class="w-3.5 h-3.5 opacity-80" /> Commissions
                </a>
                <a href="{{ route('finance.refunds') }}" class="flex items-center gap-2.5 px-3 py-1.5 rounded-md text-xs transition-all {{ request()->routeIs('finance.refunds') ? 'sidebar-link-active' : 'text-gray-300 hover:text-white hover:bg-white/10' }}">
                    <x-icon name="refunds" class="w-3.5 h-3.5 opacity-80" /> Refunds
                </a>
            </div>
        </div>

        <!-- INVENTORY (Accordion) -->
        <div>
            <button type="button"
                    data-sidebar-accordion="accordion-inventory"
                    class="w-full flex items-center justify-between px-3 py-2 rounded-lg text-xs font-semibold tracking-wider text-gray-300 hover:text-white hover:bg-white/5 uppercase transition-colors">
                <span class="flex items-center gap-2">
                    <x-icon name="inventory" class="w-4 h-4 text-amber-300" />
                    Inventory
                </span>
                <x-icon name="chevron-right" class="w-3.5 h-3.5 transition-transform duration-200 text-gray-400" data-accordion-chevron />
            </button>
            <div id="accordion-inventory" data-accordion-menu class="space-y-0.5 pl-3 mt-1 {{ request()->routeIs('inventory.*') ? '' : 'hidden' }}">
                <a href="{{ route('inventory.products') }}" class="flex items-center gap-2.5 px-3 py-1.5 rounded-md text-xs transition-all {{ request()->routeIs('inventory.products') ? 'sidebar-link-active' : 'text-gray-300 hover:text-white hover:bg-white/10' }}">
                    <x-icon name="products" class="w-3.5 h-3.5 opacity-80" /> Products
                </a>
                <a href="{{ route('inventory.stock') }}" class="flex items-center gap-2.5 px-3 py-1.5 rounded-md text-xs transition-all {{ request()->routeIs('inventory.stock') ? 'sidebar-link-active' : 'text-gray-300 hover:text-white hover:bg-white/10' }}">
                    <x-icon name="stock" class="w-3.5 h-3.5 opacity-80" /> Stock
                </a>
                <a href="{{ route('inventory.suppliers') }}" class="flex items-center gap-2.5 px-3 py-1.5 rounded-md text-xs transition-all {{ request()->routeIs('inventory.suppliers') ? 'sidebar-link-active' : 'text-gray-300 hover:text-white hover:bg-white/10' }}">
                    <x-icon name="suppliers" class="w-3.5 h-3.5 opacity-80" /> Suppliers
                </a>
                <a href="{{ route('inventory.purchase-orders') }}" class="flex items-center gap-2.5 px-3 py-1.5 rounded-md text-xs transition-all {{ request()->routeIs('inventory.purchase-orders') ? 'sidebar-link-active' : 'text-gray-300 hover:text-white hover:bg-white/10' }}">
                    <x-icon name="purchase_orders" class="w-3.5 h-3.5 opacity-80" /> Purchase Orders
                </a>
                <a href="{{ route('inventory.stock-transfers') }}" class="flex items-center gap-2.5 px-3 py-1.5 rounded-md text-xs transition-all {{ request()->routeIs('inventory.stock-transfers') ? 'sidebar-link-active' : 'text-gray-300 hover:text-white hover:bg-white/10' }}">
                    <x-icon name="transfers" class="w-3.5 h-3.5 opacity-80" /> Stock Transfers
                </a>
            </div>
        </div>

        <!-- AI AUTOMATION (Accordion) -->
        <div>
            <button type="button"
                    data-sidebar-accordion="accordion-ai"
                    class="w-full flex items-center justify-between px-3 py-2 rounded-lg text-xs font-semibold tracking-wider text-gray-300 hover:text-white hover:bg-white/5 uppercase transition-colors">
                <span class="flex items-center gap-2">
                    <x-icon name="sparkles" class="w-4 h-4 text-purple-300" />
                    AI Automation
                    <span class="text-[9px] bg-purple-500/40 text-purple-200 px-1 py-0.2 rounded font-semibold">AI</span>
                </span>
                <x-icon name="chevron-right" class="w-3.5 h-3.5 transition-transform duration-200 text-gray-400" data-accordion-chevron />
            </button>
            <div id="accordion-ai" data-accordion-menu class="space-y-0.5 pl-3 mt-1 {{ request()->routeIs('ai.*') ? '' : 'hidden' }}">
                <a href="{{ route('ai.command-center') }}" class="flex items-center gap-2.5 px-3 py-1.5 rounded-md text-xs transition-all {{ request()->routeIs('ai.command-center') ? 'sidebar-link-active' : 'text-gray-300 hover:text-white hover:bg-white/10' }}">
                    <x-icon name="ai" class="w-3.5 h-3.5 opacity-80 text-purple-300" /> AI Command Center
                </a>
                <a href="{{ route('ai.receptionist') }}" class="flex items-center gap-2.5 px-3 py-1.5 rounded-md text-xs transition-all {{ request()->routeIs('ai.receptionist') ? 'sidebar-link-active' : 'text-gray-300 hover:text-white hover:bg-white/10' }}">
                    <x-icon name="bot" class="w-3.5 h-3.5 opacity-80" /> AI Receptionist
                </a>
                <a href="{{ route('ai.call-agent') }}" class="flex items-center gap-2.5 px-3 py-1.5 rounded-md text-xs transition-all {{ request()->routeIs('ai.call-agent') ? 'sidebar-link-active' : 'text-gray-300 hover:text-white hover:bg-white/10' }}">
                    <x-icon name="phone" class="w-3.5 h-3.5 opacity-80" /> AI Call Agent
                </a>
                <a href="{{ route('ai.chat-agent') }}" class="flex items-center gap-2.5 px-3 py-1.5 rounded-md text-xs transition-all {{ request()->routeIs('ai.chat-agent') ? 'sidebar-link-active' : 'text-gray-300 hover:text-white hover:bg-white/10' }}">
                    <x-icon name="chat" class="w-3.5 h-3.5 opacity-80" /> AI Chat Agent
                </a>
                <a href="{{ route('ai.conversations') }}" class="flex items-center gap-2.5 px-3 py-1.5 rounded-md text-xs transition-all {{ request()->routeIs('ai.conversations') ? 'sidebar-link-active' : 'text-gray-300 hover:text-white hover:bg-white/10' }}">
                    <x-icon name="appointments" class="w-3.5 h-3.5 opacity-80" /> AI Conversations
                </a>
                <a href="{{ route('ai.workflows') }}" class="flex items-center gap-2.5 px-3 py-1.5 rounded-md text-xs transition-all {{ request()->routeIs('ai.workflows') ? 'sidebar-link-active' : 'text-gray-300 hover:text-white hover:bg-white/10' }}">
                    <x-icon name="workflows" class="w-3.5 h-3.5 opacity-80" /> Workflows
                </a>
            </div>
        </div>

        <!-- MARKETING (Accordion) -->
        <div>
            <button type="button"
                    data-sidebar-accordion="accordion-marketing"
                    class="w-full flex items-center justify-between px-3 py-2 rounded-lg text-xs font-semibold tracking-wider text-gray-300 hover:text-white hover:bg-white/5 uppercase transition-colors">
                <span class="flex items-center gap-2">
                    <x-icon name="marketing" class="w-4 h-4 text-pink-300" />
                    Marketing
                </span>
                <x-icon name="chevron-right" class="w-3.5 h-3.5 transition-transform duration-200 text-gray-400" data-accordion-chevron />
            </button>
            <div id="accordion-marketing" data-accordion-menu class="space-y-0.5 pl-3 mt-1 {{ request()->routeIs('marketing.*') ? '' : 'hidden' }}">
                <a href="{{ route('marketing.offers') }}" class="flex items-center gap-2.5 px-3 py-1.5 rounded-md text-xs transition-all {{ request()->routeIs('marketing.offers') ? 'sidebar-link-active' : 'text-gray-300 hover:text-white hover:bg-white/10' }}">
                    <x-icon name="offers" class="w-3.5 h-3.5 opacity-80" /> Offers & Promotions
                </a>
                <a href="{{ route('marketing.loyalty') }}" class="flex items-center gap-2.5 px-3 py-1.5 rounded-md text-xs transition-all {{ request()->routeIs('marketing.loyalty') ? 'sidebar-link-active' : 'text-gray-300 hover:text-white hover:bg-white/10' }}">
                    <x-icon name="loyalty" class="w-3.5 h-3.5 opacity-80" /> Loyalty & Rewards
                </a>
                <a href="{{ route('marketing.memberships') }}" class="flex items-center gap-2.5 px-3 py-1.5 rounded-md text-xs transition-all {{ request()->routeIs('marketing.memberships') ? 'sidebar-link-active' : 'text-gray-300 hover:text-white hover:bg-white/10' }}">
                    <x-icon name="memberships" class="w-3.5 h-3.5 opacity-80" /> Memberships & Packages
                </a>
                <a href="{{ route('marketing.campaigns') }}" class="flex items-center gap-2.5 px-3 py-1.5 rounded-md text-xs transition-all {{ request()->routeIs('marketing.campaigns') ? 'sidebar-link-active' : 'text-gray-300 hover:text-white hover:bg-white/10' }}">
                    <x-icon name="marketing" class="w-3.5 h-3.5 opacity-80" /> Campaigns
                </a>
                <a href="{{ route('marketing.reviews') }}" class="flex items-center gap-2.5 px-3 py-1.5 rounded-md text-xs transition-all {{ request()->routeIs('marketing.reviews') ? 'sidebar-link-active' : 'text-gray-300 hover:text-white hover:bg-white/10' }}">
                    <x-icon name="reviews" class="w-3.5 h-3.5 opacity-80" /> Reviews & Feedback
                </a>
            </div>
        </div>

        <!-- REPORTS (Accordion) -->
        <div>
            <button type="button"
                    data-sidebar-accordion="accordion-reports"
                    class="w-full flex items-center justify-between px-3 py-2 rounded-lg text-xs font-semibold tracking-wider text-gray-300 hover:text-white hover:bg-white/5 uppercase transition-colors">
                <span class="flex items-center gap-2">
                    <x-icon name="reports" class="w-4 h-4 text-cyan-300" />
                    Reports
                </span>
                <x-icon name="chevron-right" class="w-3.5 h-3.5 transition-transform duration-200 text-gray-400" data-accordion-chevron />
            </button>
            <div id="accordion-reports" data-accordion-menu class="space-y-0.5 pl-3 mt-1 {{ request()->routeIs('reports.*') ? '' : 'hidden' }}">
                <a href="{{ route('reports.business') }}" class="flex items-center gap-2.5 px-3 py-1.5 rounded-md text-xs transition-all {{ request()->routeIs('reports.business') ? 'sidebar-link-active' : 'text-gray-300 hover:text-white hover:bg-white/10' }}">
                    <x-icon name="reports" class="w-3.5 h-3.5 opacity-80" /> Business Reports
                </a>
                <a href="{{ route('reports.ai') }}" class="flex items-center gap-2.5 px-3 py-1.5 rounded-md text-xs transition-all {{ request()->routeIs('reports.ai') ? 'sidebar-link-active' : 'text-gray-300 hover:text-white hover:bg-white/10' }}">
                    <x-icon name="sparkles" class="w-3.5 h-3.5 opacity-80 text-purple-300" /> AI Reports
                </a>
                <a href="{{ route('reports.export') }}" class="flex items-center gap-2.5 px-3 py-1.5 rounded-md text-xs transition-all {{ request()->routeIs('reports.export') ? 'sidebar-link-active' : 'text-gray-300 hover:text-white hover:bg-white/10' }}">
                    <x-icon name="download" class="w-3.5 h-3.5 opacity-80" /> Export Reports
                </a>
            </div>
        </div>

        <!-- ADMINISTRATION (Accordion) -->
        <div>
            <button type="button"
                    data-sidebar-accordion="accordion-admin"
                    class="w-full flex items-center justify-between px-3 py-2 rounded-lg text-xs font-semibold tracking-wider text-gray-300 hover:text-white hover:bg-white/5 uppercase transition-colors">
                <span class="flex items-center gap-2">
                    <x-icon name="admin" class="w-4 h-4 text-gray-300" />
                    Administration
                </span>
                <x-icon name="chevron-right" class="w-3.5 h-3.5 transition-transform duration-200 text-gray-400" data-accordion-chevron />
            </button>
            <div id="accordion-admin" data-accordion-menu class="space-y-0.5 pl-3 mt-1 {{ (request()->routeIs('admin.*') || request()->routeIs('super-admin.*') || request()->routeIs('finance.settings*') || request()->routeIs('finance.rules-settings*') || request()->routeIs('admin.finance-settings*')) ? '' : 'hidden' }}">
                @if(auth()->check() && auth()->user()->isSuperAdmin())
                <a href="{{ route('super-admin.companies.index') }}" class="flex items-center gap-2.5 px-3 py-1.5 rounded-md text-xs transition-all {{ request()->routeIs('super-admin.companies.*') && !request()->routeIs('super-admin.companies.create') ? 'sidebar-link-active' : 'text-gray-300 hover:text-white hover:bg-white/10' }}">
                    <x-icon name="branches" class="w-3.5 h-3.5 opacity-80" /> Companies
                </a>
                <a href="{{ route('super-admin.companies.create') }}" class="flex items-center gap-2.5 px-3 py-1.5 rounded-md text-xs transition-all {{ request()->routeIs('super-admin.companies.create') ? 'sidebar-link-active' : 'text-gray-300 hover:text-white hover:bg-white/10' }}">
                    <x-icon name="plus" class="w-3.5 h-3.5 opacity-80" /> Create Company
                </a>
                <a href="{{ route('super-admin.company-admins') }}" class="flex items-center gap-2.5 px-3 py-1.5 rounded-md text-xs transition-all {{ request()->routeIs('super-admin.company-admins*') ? 'sidebar-link-active' : 'text-gray-300 hover:text-white hover:bg-white/10' }}">
                    <x-icon name="staff" class="w-3.5 h-3.5 opacity-80" /> Company Administrators
                </a>
                <a href="{{ route('super-admin.users') }}" class="flex items-center gap-2.5 px-3 py-1.5 rounded-md text-xs transition-all {{ request()->routeIs('super-admin.users*') ? 'sidebar-link-active' : 'text-gray-300 hover:text-white hover:bg-white/10' }}">
                    <x-icon name="users" class="w-3.5 h-3.5 opacity-80" /> Platform Users
                </a>
                @endif
                <a href="{{ route('admin.users') }}" class="flex items-center gap-2.5 px-3 py-1.5 rounded-md text-xs transition-all {{ request()->routeIs('admin.users') ? 'sidebar-link-active' : 'text-gray-300 hover:text-white hover:bg-white/10' }}">
                    <x-icon name="users" class="w-3.5 h-3.5 opacity-80" /> Users
                </a>
                <a href="{{ route('admin.roles') }}" class="flex items-center gap-2.5 px-3 py-1.5 rounded-md text-xs transition-all {{ request()->routeIs('admin.roles') ? 'sidebar-link-active' : 'text-gray-300 hover:text-white hover:bg-white/10' }}">
                    <x-icon name="roles" class="w-3.5 h-3.5 opacity-80" /> Roles & Permissions
                </a>
                <a href="{{ (auth()->check() && auth()->user()->isSuperAdmin()) ? route('super-admin.audit-logs') : route('admin.activity-log') }}" class="flex items-center gap-2.5 px-3 py-1.5 rounded-md text-xs transition-all {{ request()->routeIs('admin.activity-log') || request()->routeIs('super-admin.audit-logs') ? 'sidebar-link-active' : 'text-gray-300 hover:text-white hover:bg-white/10' }}">
                    <x-icon name="activity" class="w-3.5 h-3.5 opacity-80" /> Activity Log
                </a>
                <a href="{{ route('finance.settings') }}" class="flex items-center gap-2.5 px-3 py-1.5 rounded-md text-xs transition-all {{ (request()->routeIs('finance.settings*') || request()->routeIs('finance.rules-settings*') || request()->routeIs('admin.finance-settings*')) ? 'sidebar-link-active' : 'text-gray-300 hover:text-white hover:bg-white/10' }}">
                    <x-icon name="finance" class="w-3.5 h-3.5 opacity-80" /> Finance Rules & Settings
                </a>
                <a href="{{ (auth()->check() && auth()->user()->isSuperAdmin() && !session('impersonated_tenant_id')) ? route('super-admin.settings') : route('admin.settings') }}" class="flex items-center gap-2.5 px-3 py-1.5 rounded-md text-xs transition-all {{ (request()->routeIs('admin.settings') || request()->routeIs('super-admin.settings')) && !request()->routeIs('admin.website-settings') ? 'sidebar-link-active' : 'text-gray-300 hover:text-white hover:bg-white/10' }}">
                    <x-icon name="settings" class="w-3.5 h-3.5 opacity-80" /> Settings
                </a>
                <a href="{{ route('admin.website-settings') }}" class="flex items-center gap-2.5 px-3 py-1.5 rounded-md text-xs transition-all {{ request()->routeIs('admin.website-settings*') ? 'sidebar-link-active' : 'text-gray-300 hover:text-white hover:bg-white/10' }}">
                    <x-icon name="globe" class="w-3.5 h-3.5 opacity-80" /> Website Settings
                </a>
                <a href="{{ $portalUrl }}" target="_blank" rel="noopener noreferrer" class="flex items-center justify-between px-3 py-1.5 rounded-md text-xs text-gray-300 hover:text-white hover:bg-white/10 transition-all group">
                    <span class="flex items-center gap-2.5">
                        <x-icon name="external-link" class="w-3.5 h-3.5 opacity-80 group-hover:text-indigo-300" /> Client Portal
                    </span>
                    <x-icon name="external-link" class="w-3 h-3 text-gray-400 group-hover:text-white opacity-70" />
                </a>
            </div>
        </div>

    </div>

    <!-- Sidebar Bottom Footer -->
    <div class="p-3 border-t border-white/10 bg-black/15 shrink-0">
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit"
                    class="w-full flex items-center gap-2 px-3 py-1.5 rounded-md text-xs text-rose-300/80 hover:text-rose-200 hover:bg-rose-500/10 transition-colors">
                <x-icon name="logout" class="w-3.5 h-3.5" />
                <span>Logout</span>
            </button>
        </form>
    </div>
</aside>
