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
            $tenant = ['id' => null, 'name' => (auth()->check() && auth()->user()->isSuperAdmin()) ? 'Platform Workspace (All Companies)' : 'SalonFlow SaaS'];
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

    $authUser = auth()->user();
    $can = function(string $perm) use ($authUser, $tenantId): bool {
        if (!$authUser) return false;
        if ($authUser->isSuperAdmin()) return true;
        if ($authUser->isCompanyAdmin($tenantId)) return true;
        return $authUser->hasPermission($perm, $tenantId);
    };

    $hasMain = $can('dashboard.view') || $can('pos.view') || $can('pos.create');
    $hasOps = $can('calendar.view') || $can('appointments.view') || $can('customers.view') || $can('services.view') || $can('packages.view') || $can('staff.view') || $can('stylist_levels.view') || $can('branches.view') || $can('rooms_resources.view') || $can('waitlist.view');
    $hasFinance = $can('finance_overview.view') || $can('finance_sales.view') || $can('finance_payroll.view') || $can('finance_expenses.view') || $can('finance_commissions.view') || $can('finance_refunds.view') || $can('finance.view_reports') || $can('finance.expenses') || $can('finance.payroll');
    $hasInventory = $can('inventory_products.view') || $can('inventory_stock.view') || $can('inventory_suppliers.view') || $can('inventory_purchase_orders.view') || $can('inventory_transfers.view');
    $hasAi = $can('ai_command_center.view') || $can('ai_receptionist.view') || $can('ai_call_agent.view') || $can('ai_chat_agent.view') || $can('ai_conversations.view');
    $hasMarketing = $can('marketing_offers.view') || $can('marketing_loyalty.view') || $can('marketing_memberships.view') || $can('marketing_campaigns.view') || $can('marketing_reviews.view');
    $hasReports = $can('reports_business.view') || $can('reports_ai.view') || $can('reports_export.view');
    $hasAdmin = ($authUser?->isSuperAdmin()) || $can('admin_users.view') || $can('admin_roles.view') || $can('admin_activity_log.view') || $can('admin_finance_rules.view') || $can('admin_settings.view') || $can('admin_website_settings.view');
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
        @if($hasMain)
        <div>
            <div class="px-3 pb-1 text-[11px] font-semibold tracking-wider text-gray-400 uppercase">Main</div>
            <div class="space-y-1">
                @if($can('dashboard.view'))
                <a href="{{ route('dashboard') }}"
                   class="flex items-center gap-3 px-3 py-2 rounded-lg text-sm transition-all {{ request()->routeIs('dashboard') ? 'sidebar-link-active' : 'text-gray-300 hover:text-white hover:bg-white/10' }}">
                    <x-icon name="dashboard" class="w-4 h-4 shrink-0" />
                    <span>Dashboard</span>
                </a>
                @endif
                @if($can('pos.view') || $can('pos.create'))
                <a href="{{ route('pos.index') }}"
                   class="flex items-center gap-3 px-3 py-2 rounded-lg text-sm transition-all {{ request()->routeIs('pos.*') ? 'sidebar-link-active' : 'text-gray-300 hover:text-white hover:bg-white/10' }}">
                    <x-icon name="pos" class="w-4 h-4 shrink-0 text-emerald-400" />
                    <span class="font-medium">POS Terminal</span>
                    <span class="ml-auto text-[10px] bg-emerald-500/20 text-emerald-300 border border-emerald-500/30 px-1.5 py-0.5 rounded font-mono">LIVE</span>
                </a>
                @endif
            </div>
        </div>
        @endif

        <!-- OPERATIONS (Accordion) -->
        @if($hasOps)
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
                @if($can('calendar.view'))
                <a href="{{ route('operations.calendar') }}" class="flex items-center gap-2.5 px-3 py-1.5 rounded-md text-xs transition-all {{ request()->routeIs('operations.calendar') ? 'sidebar-link-active' : 'text-gray-300 hover:text-white hover:bg-white/10' }}">
                    <x-icon name="calendar" class="w-3.5 h-3.5 opacity-80" /> Calendar
                </a>
                @endif
                @if($can('appointments.view'))
                <a href="{{ route('operations.appointments') }}" class="flex items-center gap-2.5 px-3 py-1.5 rounded-md text-xs transition-all {{ request()->routeIs('operations.appointments') ? 'sidebar-link-active' : 'text-gray-300 hover:text-white hover:bg-white/10' }}">
                    <x-icon name="appointments" class="w-3.5 h-3.5 opacity-80" /> Appointments
                </a>
                @endif
                @if($can('customers.view'))
                <a href="{{ route('operations.customers') }}" class="flex items-center gap-2.5 px-3 py-1.5 rounded-md text-xs transition-all {{ request()->routeIs('operations.customers') ? 'sidebar-link-active' : 'text-gray-300 hover:text-white hover:bg-white/10' }}">
                    <x-icon name="customers" class="w-3.5 h-3.5 opacity-80" /> Customers
                </a>
                @endif
                @if($can('services.view'))
                <a href="{{ route('operations.services') }}" class="flex items-center gap-2.5 px-3 py-1.5 rounded-md text-xs transition-all {{ request()->routeIs('operations.services*') ? 'sidebar-link-active' : 'text-gray-300 hover:text-white hover:bg-white/10' }}">
                    <x-icon name="services" class="w-3.5 h-3.5 opacity-80" /> Services
                </a>
                @endif
                @if($can('packages.view'))
                <a href="{{ route('operations.packages') }}" class="flex items-center gap-2.5 px-3 py-1.5 rounded-md text-xs transition-all {{ request()->routeIs('operations.packages*') ? 'sidebar-link-active' : 'text-gray-300 hover:text-white hover:bg-white/10' }}">
                    <x-icon name="services" class="w-3.5 h-3.5 opacity-80" /> Packages
                </a>
                @endif
                @if($can('staff.view'))
                <a href="{{ route('operations.staff') }}" class="flex items-center gap-2.5 px-3 py-1.5 rounded-md text-xs transition-all {{ request()->routeIs('operations.staff') ? 'sidebar-link-active' : 'text-gray-300 hover:text-white hover:bg-white/10' }}">
                    <x-icon name="staff" class="w-3.5 h-3.5 opacity-80" /> Staff
                </a>
                @endif
                <a href="{{ route('staff.tasks.index') }}" class="flex items-center gap-2.5 px-3 py-1.5 rounded-md text-xs transition-all {{ request()->routeIs('staff.tasks*') ? 'sidebar-link-active' : 'text-gray-300 hover:text-white hover:bg-white/10' }}">
                    <x-icon name="waitlist" class="w-3.5 h-3.5 opacity-80 text-amber-400" /> Stylist Tasks
                </a>
                @if($can('stylist_levels.view'))
                <a href="{{ route('operations.stylist-levels') }}" class="flex items-center gap-2.5 px-3 py-1.5 rounded-md text-xs transition-all {{ request()->routeIs('operations.stylist-levels*') ? 'sidebar-link-active' : 'text-gray-300 hover:text-white hover:bg-white/10' }}">
                    <x-icon name="staff" class="w-3.5 h-3.5 opacity-80" /> Stylist Levels
                </a>
                @endif
                @if($can('staff.view'))
                <a href="{{ route('operations.job-positions') }}" class="flex items-center gap-2.5 px-3 py-1.5 rounded-md text-xs transition-all {{ request()->routeIs('operations.job-positions*') ? 'sidebar-link-active' : 'text-gray-300 hover:text-white hover:bg-white/10' }}">
                    <x-icon name="briefcase" class="w-3.5 h-3.5 opacity-80" /> Job Positions
                </a>
                @endif
                @if($can('branches.view'))
                <a href="{{ route('operations.branches') }}" class="flex items-center gap-2.5 px-3 py-1.5 rounded-md text-xs transition-all {{ request()->routeIs('operations.branches') ? 'sidebar-link-active' : 'text-gray-300 hover:text-white hover:bg-white/10' }}">
                    <x-icon name="branches" class="w-3.5 h-3.5 opacity-80" /> Branches
                </a>
                @endif
                @if($can('rooms_resources.view'))
                <a href="{{ route('operations.rooms-resources') }}" class="flex items-center gap-2.5 px-3 py-1.5 rounded-md text-xs transition-all {{ request()->routeIs('operations.rooms-resources') ? 'sidebar-link-active' : 'text-gray-300 hover:text-white hover:bg-white/10' }}">
                    <x-icon name="rooms" class="w-3.5 h-3.5 opacity-80" /> Rooms & Resources
                </a>
                @endif
                @if($can('waitlist.view'))
                <a href="{{ route('operations.waitlist') }}" class="flex items-center gap-2.5 px-3 py-1.5 rounded-md text-xs transition-all {{ request()->routeIs('operations.waitlist') ? 'sidebar-link-active' : 'text-gray-300 hover:text-white hover:bg-white/10' }}">
                    <x-icon name="waitlist" class="w-3.5 h-3.5 opacity-80" /> Waitlist
                </a>
                @endif
            </div>
        </div>
        @endif

        <!-- FINANCE (Accordion) -->
        @if($hasFinance)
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
                @if($can('finance_overview.view') || $can('finance.view_reports'))
                <a href="{{ route('finance.overview') }}" class="flex items-center gap-2.5 px-3 py-1.5 rounded-md text-xs transition-all {{ request()->routeIs('finance.overview') ? 'sidebar-link-active' : 'text-gray-300 hover:text-white hover:bg-white/10' }}">
                    <x-icon name="finance" class="w-3.5 h-3.5 opacity-80" /> Overview
                </a>
                @endif
                @if($can('finance_sales.view') || $can('finance.view_reports'))
                <a href="{{ route('finance.sales') }}" class="flex items-center gap-2.5 px-3 py-1.5 rounded-md text-xs transition-all {{ request()->routeIs('finance.sales') ? 'sidebar-link-active' : 'text-gray-300 hover:text-white hover:bg-white/10' }}">
                    <x-icon name="sales" class="w-3.5 h-3.5 opacity-80" /> Sales
                </a>
                @endif
                @if($can('finance_incomes.view') || $can('finance.view_reports'))
                <a href="{{ route('finance.incomes.index') }}" class="flex items-center gap-2.5 px-3 py-1.5 rounded-md text-xs transition-all {{ request()->routeIs('finance.incomes.*') ? 'sidebar-link-active' : 'text-gray-300 hover:text-white hover:bg-white/10' }}">
                    <x-icon name="trending-up" class="w-3.5 h-3.5 opacity-80" /> Income
                </a>
                @endif
                @if($can('finance_expenses.view') || $can('finance.expenses'))
                <a href="{{ route('finance.expenses') }}" class="flex items-center gap-2.5 px-3 py-1.5 rounded-md text-xs transition-all {{ request()->routeIs('finance.expenses') ? 'sidebar-link-active' : 'text-gray-300 hover:text-white hover:bg-white/10' }}">
                    <x-icon name="expenses" class="w-3.5 h-3.5 opacity-80" /> Expenses
                </a>
                @endif
                @if($can('finance_payments.view') || $can('finance.view_reports'))
                <a href="{{ route('finance.payments.index') }}" class="flex items-center gap-2.5 px-3 py-1.5 rounded-md text-xs transition-all {{ request()->routeIs('finance.payments.*') ? 'sidebar-link-active' : 'text-gray-300 hover:text-white hover:bg-white/10' }}">
                    <x-icon name="receipt" class="w-3.5 h-3.5 opacity-80" /> Payments
                </a>
                @endif
                @if($can('finance_supplier_bills.view') || $can('finance.expenses'))
                <a href="{{ route('finance.supplier-bills.index') }}" class="flex items-center gap-2.5 px-3 py-1.5 rounded-md text-xs transition-all {{ request()->routeIs('finance.supplier-bills.*') ? 'sidebar-link-active' : 'text-gray-300 hover:text-white hover:bg-white/10' }}">
                    <x-icon name="suppliers" class="w-3.5 h-3.5 opacity-80" /> Supplier Bills
                </a>
                @endif
                @if($can('finance_statements.view') || $can('finance.view_reports'))
                <a href="{{ route('finance.statements.index') }}" class="flex items-center gap-2.5 px-3 py-1.5 rounded-md text-xs transition-all {{ request()->routeIs('finance.statements.*') ? 'sidebar-link-active' : 'text-gray-300 hover:text-white hover:bg-white/10' }}">
                    <x-icon name="reports" class="w-3.5 h-3.5 opacity-80" /> Statements
                </a>
                @endif
                @if($can('finance_payroll.view') || $can('finance.payroll'))
                <a href="{{ route('finance.payroll') }}" class="flex items-center gap-2.5 px-3 py-1.5 rounded-md text-xs transition-all {{ request()->routeIs('finance.payroll') ? 'sidebar-link-active' : 'text-gray-300 hover:text-white hover:bg-white/10' }}">
                    <x-icon name="payroll" class="w-3.5 h-3.5 opacity-80" /> Payroll
                </a>
                @endif
                @if($can('finance_commissions.view') || $can('finance.payroll'))
                <a href="{{ route('finance.commissions') }}" class="flex items-center gap-2.5 px-3 py-1.5 rounded-md text-xs transition-all {{ request()->routeIs('finance.commissions') ? 'sidebar-link-active' : 'text-gray-300 hover:text-white hover:bg-white/10' }}">
                    <x-icon name="commissions" class="w-3.5 h-3.5 opacity-80" /> Commissions
                </a>
                @endif
                @if($can('finance_refunds.view') || $can('finance.view_reports'))
                <a href="{{ route('finance.refunds') }}" class="flex items-center gap-2.5 px-3 py-1.5 rounded-md text-xs transition-all {{ request()->routeIs('finance.refunds') ? 'sidebar-link-active' : 'text-gray-300 hover:text-white hover:bg-white/10' }}">
                    <x-icon name="refunds" class="w-3.5 h-3.5 opacity-80" /> Refunds
                </a>
                @endif
                @if($can('settings.manage') || $can('finance.view_reports'))
                <a href="{{ route('finance.payment-methods.index') }}" class="flex items-center gap-2.5 px-3 py-1.5 rounded-md text-xs transition-all {{ request()->routeIs('finance.payment-methods.*') ? 'sidebar-link-active' : 'text-gray-300 hover:text-white hover:bg-white/10' }}">
                    <x-icon name="settings" class="w-3.5 h-3.5 opacity-80" /> Payment Methods
                </a>
                @endif
            </div>
        </div>
        @endif

        <!-- INVENTORY (Accordion) -->
        @if($hasInventory)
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
                @if($can('inventory_products.view'))
                <a href="{{ route('inventory.products') }}" class="flex items-center gap-2.5 px-3 py-1.5 rounded-md text-xs transition-all {{ request()->routeIs('inventory.products') ? 'sidebar-link-active' : 'text-gray-300 hover:text-white hover:bg-white/10' }}">
                    <x-icon name="products" class="w-3.5 h-3.5 opacity-80" /> Products
                </a>
                @endif
                @if($can('inventory_stock.view'))
                <a href="{{ route('inventory.stock') }}" class="flex items-center gap-2.5 px-3 py-1.5 rounded-md text-xs transition-all {{ request()->routeIs('inventory.stock') ? 'sidebar-link-active' : 'text-gray-300 hover:text-white hover:bg-white/10' }}">
                    <x-icon name="stock" class="w-3.5 h-3.5 opacity-80" /> Stock
                </a>
                @endif
                @if($can('inventory_suppliers.view'))
                <a href="{{ route('inventory.suppliers') }}" class="flex items-center gap-2.5 px-3 py-1.5 rounded-md text-xs transition-all {{ request()->routeIs('inventory.suppliers') ? 'sidebar-link-active' : 'text-gray-300 hover:text-white hover:bg-white/10' }}">
                    <x-icon name="suppliers" class="w-3.5 h-3.5 opacity-80" /> Suppliers
                </a>
                @endif
                @if($can('inventory_purchase_orders.view'))
                <a href="{{ route('inventory.purchase-orders') }}" class="flex items-center gap-2.5 px-3 py-1.5 rounded-md text-xs transition-all {{ request()->routeIs('inventory.purchase-orders') ? 'sidebar-link-active' : 'text-gray-300 hover:text-white hover:bg-white/10' }}">
                    <x-icon name="purchase_orders" class="w-3.5 h-3.5 opacity-80" /> Purchase Orders
                </a>
                @endif
                @if($can('inventory_transfers.view'))
                <a href="{{ route('inventory.stock-transfers') }}" class="flex items-center gap-2.5 px-3 py-1.5 rounded-md text-xs transition-all {{ request()->routeIs('inventory.stock-transfers') ? 'sidebar-link-active' : 'text-gray-300 hover:text-white hover:bg-white/10' }}">
                    <x-icon name="transfers" class="w-3.5 h-3.5 opacity-80" /> Stock Transfers
                </a>
                @endif
                <a href="{{ route('rentals.index') }}" class="flex items-center gap-2.5 px-3 py-1.5 rounded-md text-xs transition-all {{ request()->routeIs('rentals*') ? 'sidebar-link-active' : 'text-gray-300 hover:text-white hover:bg-white/10' }}">
                    <x-icon name="receipt" class="w-3.5 h-3.5 opacity-80 text-amber-400" /> Rentals & Returns
                </a>
            </div>
        </div>
        @endif

        <!-- AI AUTOMATION (Accordion) -->
        @if($hasAi)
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
                @if($can('ai_command_center.view'))
                <a href="{{ route('ai.command-center') }}" class="flex items-center gap-2.5 px-3 py-1.5 rounded-md text-xs transition-all {{ request()->routeIs('ai.command-center') ? 'sidebar-link-active' : 'text-gray-300 hover:text-white hover:bg-white/10' }}">
                    <x-icon name="ai" class="w-3.5 h-3.5 opacity-80 text-purple-300" /> AI Command Center
                </a>
                @endif
                @if($can('ai_receptionist.view'))
                <a href="{{ route('ai.receptionist') }}" class="flex items-center gap-2.5 px-3 py-1.5 rounded-md text-xs transition-all {{ request()->routeIs('ai.receptionist') ? 'sidebar-link-active' : 'text-gray-300 hover:text-white hover:bg-white/10' }}">
                    <x-icon name="bot" class="w-3.5 h-3.5 opacity-80" /> AI Receptionist
                </a>
                @endif
                @if($can('ai_call_agent.view'))
                <a href="{{ route('ai.call-agent') }}" class="flex items-center gap-2.5 px-3 py-1.5 rounded-md text-xs transition-all {{ request()->routeIs('ai.call-agent') ? 'sidebar-link-active' : 'text-gray-300 hover:text-white hover:bg-white/10' }}">
                    <x-icon name="phone" class="w-3.5 h-3.5 opacity-80" /> AI Call Agent
                </a>
                @endif
                @if($can('ai_chat_agent.view'))
                <a href="{{ route('ai.chat-agent') }}" class="flex items-center gap-2.5 px-3 py-1.5 rounded-md text-xs transition-all {{ request()->routeIs('ai.chat-agent') ? 'sidebar-link-active' : 'text-gray-300 hover:text-white hover:bg-white/10' }}">
                    <x-icon name="chat" class="w-3.5 h-3.5 opacity-80" /> AI Chat Agent
                </a>
                @endif
                @if($can('ai_conversations.view'))
                <a href="{{ route('ai.conversations') }}" class="flex items-center gap-2.5 px-3 py-1.5 rounded-md text-xs transition-all {{ request()->routeIs('ai.conversations') ? 'sidebar-link-active' : 'text-gray-300 hover:text-white hover:bg-white/10' }}">
                    <x-icon name="appointments" class="w-3.5 h-3.5 opacity-80" /> AI Conversations
                </a>
                @endif
                @if($can('ai_command_center.edit'))
                <a href="{{ route('ai.workflows') }}" class="flex items-center gap-2.5 px-3 py-1.5 rounded-md text-xs transition-all {{ request()->routeIs('ai.workflows') ? 'sidebar-link-active' : 'text-gray-300 hover:text-white hover:bg-white/10' }}">
                    <x-icon name="workflows" class="w-3.5 h-3.5 opacity-80" /> Workflows
                </a>
                @endif
            </div>
        </div>
        @endif

        <!-- MARKETING (Accordion) -->
        @if($hasMarketing)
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
                @if($can('marketing_offers.view'))
                <a href="{{ route('marketing.offers') }}" class="flex items-center gap-2.5 px-3 py-1.5 rounded-md text-xs transition-all {{ request()->routeIs('marketing.offers') ? 'sidebar-link-active' : 'text-gray-300 hover:text-white hover:bg-white/10' }}">
                    <x-icon name="offers" class="w-3.5 h-3.5 opacity-80" /> Offers & Promotions
                </a>
                @endif
                @if($can('marketing_loyalty.view'))
                <a href="{{ route('marketing.loyalty') }}" class="flex items-center gap-2.5 px-3 py-1.5 rounded-md text-xs transition-all {{ request()->routeIs('marketing.loyalty') ? 'sidebar-link-active' : 'text-gray-300 hover:text-white hover:bg-white/10' }}">
                    <x-icon name="loyalty" class="w-3.5 h-3.5 opacity-80" /> Loyalty & Rewards
                </a>
                @endif
                @if($can('marketing_memberships.view'))
                <a href="{{ route('marketing.memberships') }}" class="flex items-center gap-2.5 px-3 py-1.5 rounded-md text-xs transition-all {{ request()->routeIs('marketing.memberships') ? 'sidebar-link-active' : 'text-gray-300 hover:text-white hover:bg-white/10' }}">
                    <x-icon name="memberships" class="w-3.5 h-3.5 opacity-80" /> Memberships & Packages
                </a>
                @endif
                @if($can('marketing_campaigns.view'))
                <a href="{{ route('marketing.campaigns') }}" class="flex items-center gap-2.5 px-3 py-1.5 rounded-md text-xs transition-all {{ request()->routeIs('marketing.campaigns') ? 'sidebar-link-active' : 'text-gray-300 hover:text-white hover:bg-white/10' }}">
                    <x-icon name="marketing" class="w-3.5 h-3.5 opacity-80" /> Campaigns
                </a>
                @endif
                @if($can('marketing_reviews.view'))
                <a href="{{ route('marketing.reviews') }}" class="flex items-center gap-2.5 px-3 py-1.5 rounded-md text-xs transition-all {{ request()->routeIs('marketing.reviews') ? 'sidebar-link-active' : 'text-gray-300 hover:text-white hover:bg-white/10' }}">
                    <x-icon name="reviews" class="w-3.5 h-3.5 opacity-80" /> Reviews & Feedback
                </a>
                @endif
            </div>
        </div>
        @endif

        <!-- REPORTS (Accordion) -->
        @if($hasReports)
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
                @if($can('reports_business.view'))
                <a href="{{ route('reports.business') }}" class="flex items-center gap-2.5 px-3 py-1.5 rounded-md text-xs transition-all {{ request()->routeIs('reports.business') ? 'sidebar-link-active' : 'text-gray-300 hover:text-white hover:bg-white/10' }}">
                    <x-icon name="reports" class="w-3.5 h-3.5 opacity-80" /> Business Reports
                </a>
                @endif
                @if($can('reports_ai.view'))
                <a href="{{ route('reports.ai') }}" class="flex items-center gap-2.5 px-3 py-1.5 rounded-md text-xs transition-all {{ request()->routeIs('reports.ai') ? 'sidebar-link-active' : 'text-gray-300 hover:text-white hover:bg-white/10' }}">
                    <x-icon name="sparkles" class="w-3.5 h-3.5 opacity-80 text-purple-300" /> AI Reports
                </a>
                @endif
                @if($can('reports_export.view'))
                <a href="{{ route('reports.export') }}" class="flex items-center gap-2.5 px-3 py-1.5 rounded-md text-xs transition-all {{ request()->routeIs('reports.export') ? 'sidebar-link-active' : 'text-gray-300 hover:text-white hover:bg-white/10' }}">
                    <x-icon name="download" class="w-3.5 h-3.5 opacity-80" /> Export Reports
                </a>
                @endif
            </div>
        </div>
        @endif

        <!-- ADMINISTRATION (Accordion) -->
        @if($hasAdmin)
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
                @if($can('admin_users.view'))
                <a href="{{ route('admin.users') }}" class="flex items-center gap-2.5 px-3 py-1.5 rounded-md text-xs transition-all {{ request()->routeIs('admin.users') ? 'sidebar-link-active' : 'text-gray-300 hover:text-white hover:bg-white/10' }}">
                    <x-icon name="users" class="w-3.5 h-3.5 opacity-80" /> Users
                </a>
                @endif
                @if($can('admin_roles.view'))
                <a href="{{ route('admin.roles') }}" class="flex items-center gap-2.5 px-3 py-1.5 rounded-md text-xs transition-all {{ request()->routeIs('admin.roles') ? 'sidebar-link-active' : 'text-gray-300 hover:text-white hover:bg-white/10' }}">
                    <x-icon name="roles" class="w-3.5 h-3.5 opacity-80" /> Roles & Permissions
                </a>
                @endif
                @if($can('admin_activity_log.view') || (auth()->check() && auth()->user()->isSuperAdmin()))
                <a href="{{ (auth()->check() && auth()->user()->isSuperAdmin()) ? route('super-admin.audit-logs') : route('admin.activity-log') }}" class="flex items-center gap-2.5 px-3 py-1.5 rounded-md text-xs transition-all {{ request()->routeIs('admin.activity-log') || request()->routeIs('super-admin.audit-logs') ? 'sidebar-link-active' : 'text-gray-300 hover:text-white hover:bg-white/10' }}">
                    <x-icon name="activity" class="w-3.5 h-3.5 opacity-80" /> Activity Log
                </a>
                @endif
                @if($can('admin_finance_rules.view'))
                <a href="{{ route('finance.settings') }}" class="flex items-center gap-2.5 px-3 py-1.5 rounded-md text-xs transition-all {{ (request()->routeIs('finance.settings*') || request()->routeIs('finance.rules-settings*') || request()->routeIs('admin.finance-settings*')) ? 'sidebar-link-active' : 'text-gray-300 hover:text-white hover:bg-white/10' }}">
                    <x-icon name="finance" class="w-3.5 h-3.5 opacity-80" /> Finance Rules & Settings
                </a>
                @endif
                @if($can('admin_settings.view'))
                <a href="{{ (auth()->check() && auth()->user()->isSuperAdmin() && !session('impersonated_tenant_id')) ? route('super-admin.settings') : route('admin.settings') }}" class="flex items-center gap-2.5 px-3 py-1.5 rounded-md text-xs transition-all {{ (request()->routeIs('admin.settings') || request()->routeIs('super-admin.settings')) && !request()->routeIs('admin.website-settings') ? 'sidebar-link-active' : 'text-gray-300 hover:text-white hover:bg-white/10' }}">
                    <x-icon name="settings" class="w-3.5 h-3.5 opacity-80" /> Settings
                </a>
                @endif
                @if($can('admin_website_settings.view'))
                <a href="{{ route('admin.website-settings') }}" class="flex items-center gap-2.5 px-3 py-1.5 rounded-md text-xs transition-all {{ request()->routeIs('admin.website-settings*') ? 'sidebar-link-active' : 'text-gray-300 hover:text-white hover:bg-white/10' }}">
                    <x-icon name="globe" class="w-3.5 h-3.5 opacity-80" /> Website Settings
                </a>
                @endif
                <a href="{{ route('settings.api-credentials') }}" class="flex items-center gap-2.5 px-3 py-1.5 rounded-md text-xs transition-all {{ request()->routeIs('settings.api-credentials*') ? 'sidebar-link-active' : 'text-gray-300 hover:text-white hover:bg-white/10' }}">
                    <x-icon name="key" class="w-3.5 h-3.5 opacity-80" /> API Integrations
                </a>
                <a href="{{ $portalUrl }}" target="_blank" rel="noopener noreferrer" class="flex items-center justify-between px-3 py-1.5 rounded-md text-xs text-gray-300 hover:text-white hover:bg-white/10 transition-all group">
                    <span class="flex items-center gap-2.5">
                        <x-icon name="external-link" class="w-3.5 h-3.5 opacity-80 group-hover:text-indigo-300" /> Client Portal
                    </span>
                    <x-icon name="external-link" class="w-3 h-3 text-gray-400 group-hover:text-white opacity-70" />
                </a>
            </div>
        </div>
        @endif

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
