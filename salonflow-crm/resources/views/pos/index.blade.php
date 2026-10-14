<x-layouts.app :currentTenant="$currentTenant" :currentBranch="$currentBranch">
    <x-slot name="title">Point of Sale (POS) Terminal</x-slot>

    <!-- Currency and Tenant Context for JS -->
    @php
        $currSymbol = $currentTenant['currency'] ?? 'Rs.';
        $currCode = $currentTenant['currency_code'] ?? 'LKR';
    @endphp

    <!-- POS Header Bar -->
    <div class="mb-5 flex flex-col md:flex-row md:items-center md:justify-between gap-4 bg-white p-4 rounded-xl border border-gray-200 shadow-2xs">
        <div class="flex items-center gap-4">
            <div class="w-10 h-10 rounded-xl bg-[#161E54] text-white flex items-center justify-center font-bold text-sm shadow-sm">
                POS
            </div>
            <div>
                <div class="flex items-center gap-2">
                    <span class="w-2.5 h-2.5 rounded-full bg-emerald-500 animate-pulse"></span>
                    <span class="text-xs font-bold text-gray-900 tracking-tight">Register #01 Active</span>
                    <span class="text-gray-300">•</span>
                    <span class="text-xs text-gray-600 font-semibold">{{ $currentBranch['name'] ?? 'Main Branch' }}</span>
                    <span class="text-gray-300">•</span>
                    <span class="text-[11px] bg-indigo-50 text-indigo-700 font-mono px-2 py-0.5 rounded border border-indigo-100">
                        {{ $currentTenant['name'] }} ({{ $currCode }})
                    </span>
                </div>
                <p class="text-[11px] text-gray-400 mt-0.5">
                    Logged in as: <strong class="text-gray-700">{{ auth()->user()?->name ?? 'Cashier / Receptionist' }}</strong> • Dynamic Pricing Engine Live
                </p>
            </div>
        </div>

        <div class="flex items-center gap-2 flex-wrap">
            <button type="button" onclick="openParkedSalesModal()" id="parked-sales-btn"
                    class="btn-secondary text-xs relative flex items-center gap-1.5">
                <x-icon name="waitlist" class="w-3.5 h-3.5 text-gray-500" />
                <span>Parked Tickets</span>
                <span id="parked-count-badge" class="ml-1 text-[10px] bg-amber-500 text-white font-bold px-1.5 py-0.2 rounded-full hidden">0</span>
            </button>
            <button type="button" onclick="window.openModal('quick-modal-closing')" class="btn-secondary text-xs flex items-center gap-1.5">
                <x-icon name="receipt" class="w-3.5 h-3.5 text-gray-500" />
                <span>Daily Closing</span>
            </button>
        </div>
    </div>

    <!-- ======================================================== -->
    <!-- MULTI-CUSTOMER OPERATIONAL SESSIONS BAR                  -->
    <!-- ======================================================== -->
    <div class="mb-5 bg-white p-3.5 rounded-xl border border-gray-200 shadow-2xs">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-2.5">
            <div class="flex items-center gap-2">
                <span class="text-xs font-bold text-gray-800 uppercase tracking-wider flex items-center gap-1.5">
                    <x-icon name="customers" class="w-4 h-4 text-[#161E54]" />
                    Active Customer Sessions
                </span>
                <span id="active-sessions-count" class="text-[10px] font-mono font-bold bg-[#161E54] text-white px-2 py-0.5 rounded-full">
                    0 Active
                </span>
            </div>

            <div class="flex items-center gap-2">
                <!-- Auto-Save Status Badge -->
                <div id="autosave-status-badge" class="flex items-center gap-1.5 text-[11px] font-semibold text-emerald-700 bg-emerald-50 px-2.5 py-1 rounded-full border border-emerald-200">
                    <span class="w-2 h-2 rounded-full bg-emerald-500" id="autosave-dot"></span>
                    <span id="autosave-text">All Changes Saved</span>
                </div>

                <!-- Start New Session Button -->
                <button type="button" onclick="startNewSession()" class="btn-primary text-xs py-1 px-3 flex items-center gap-1 shadow-2xs font-bold">
                    <span>+ New Customer Session</span>
                </button>
            </div>
        </div>

        <!-- Open Sessions Scrollable List -->
        <div id="open-sessions-carousel" class="flex items-center gap-2 overflow-x-auto pb-1 pt-1 min-h-[46px]">
            <div class="text-xs text-gray-400 py-2 italic" id="sessions-empty-text">Loading active sessions...</div>
        </div>
    </div>

    <!-- ======================================================== -->
    <!-- STEP 1: CUSTOMER IDENTIFICATION & CLIENT HISTORY BAR     -->
    <!-- ======================================================== -->
    <div class="mb-5 bg-white p-4 rounded-xl border border-gray-200 shadow-2xs">
        <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
            <!-- Left: Search Inputs -->
            <div class="flex-1">
                <div class="flex items-center justify-between mb-2">
                    <span class="text-xs font-bold text-gray-800 uppercase tracking-wider flex items-center gap-1.5">
                        <x-icon name="customers" class="w-4 h-4 text-[#161E54]" />
                        Step 1: Identify Customer (Required for Checkout)
                    </span>
                    <button type="button" onclick="openNewCustomerModal()" class="text-xs text-[#161E54] font-semibold hover:underline flex items-center gap-1">
                        + Register New Customer
                    </button>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-12 gap-2">
                    <div class="sm:col-span-4">
                        <input type="text" id="cust-search-name" placeholder="Enter customer name"
                               class="w-full text-xs border border-gray-300 rounded-lg px-3 py-2 bg-gray-50 focus:bg-white focus:ring-1 focus:ring-[#161E54] focus:outline-none">
                    </div>
                    <div class="sm:col-span-5">
                        <input type="text" id="cust-search-phone" placeholder="Enter telephone number (e.g. +94771234567)"
                               class="w-full text-xs border border-gray-300 rounded-lg px-3 py-2 bg-gray-50 focus:bg-white focus:ring-1 focus:ring-[#161E54] focus:outline-none">
                    </div>
                    <div class="sm:col-span-3">
                        <button type="button" onclick="searchCustomer()" id="btn-find-customer"
                                class="w-full py-2 px-3 text-xs font-bold text-white rounded-lg flex items-center justify-center gap-1.5 shadow-xs transition-colors hover:opacity-95"
                                style="background-color: #161E54;">
                            <x-icon name="search" class="w-3.5 h-3.5" />
                            <span>Find Customer</span>
                        </button>
                    </div>
                </div>
            </div>

            <!-- Right: Active Customer Indicator / Summary -->
            <div id="active-customer-box" class="lg:w-80 p-3 rounded-lg border border-dashed border-gray-300 bg-gray-50 flex items-center justify-between">
                <div class="flex items-center gap-2.5">
                    <div class="w-8 h-8 rounded-full bg-gray-200 text-gray-600 flex items-center justify-center font-bold text-xs" id="active-cust-avatar">
                        ?
                    </div>
                    <div>
                        <div class="text-xs font-bold text-gray-900" id="active-cust-name">No Customer Selected</div>
                        <div class="text-[11px] text-gray-500 font-mono" id="active-cust-phone">Search phone or name above</div>
                    </div>
                </div>
                <div id="active-cust-actions" class="hidden flex items-center gap-1">
                    <button type="button" onclick="viewActiveCustomerHistory()" title="View Client History"
                            class="p-1.5 rounded text-gray-500 hover:text-[#161E54] hover:bg-white border border-gray-200 text-xs">
                        📜
                    </button>
                    <button type="button" onclick="clearActiveCustomer()" title="Deselect"
                            class="p-1.5 rounded text-gray-400 hover:text-rose-600 hover:bg-white border border-gray-200 text-xs">
                        ✕
                    </button>
                </div>
            </div>
        </div>

        <!-- Search Results Drawer (Shows when multiple customers match or 1 matches) -->
        <div id="customer-search-results" class="hidden mt-3 pt-3 border-t border-gray-200 space-y-2"></div>

        <!-- Active Prepaid Package Alert Banner (if customer has remaining package balance) -->
        <div id="customer-prepaid-package-banner" class="hidden mt-3 p-3 bg-emerald-50 border border-emerald-200 rounded-lg flex items-center justify-between text-xs text-emerald-950">
            <div class="flex items-center gap-2">
                <span class="w-2 h-2 rounded-full bg-emerald-600 animate-ping"></span>
                <span>Active Prepaid Package: <strong id="prepaid-pkg-name">Prepaid Sessions</strong> (<span id="prepaid-pkg-sessions">0</span> sessions remaining)</span>
            </div>
            <button type="button" onclick="redeemActivePackage()" class="btn-secondary text-[11px] py-1 px-2.5 text-emerald-800 bg-white border border-emerald-300 hover:bg-emerald-100 font-bold">
                Use Existing Package Session (Rs. 0.00)
            </button>
        </div>
    </div>

    <!-- ======================================================== -->
    <!-- POS MAIN WORK AREA: CATALOG & ACTIVE CART                -->
    <!-- ======================================================== -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">

        <!-- ========================================== -->
        <!-- LEFT CATALOG: TABS & ITEMS GRID (7-8 COLS) -->
        <!-- ========================================== -->
        <div class="lg:col-span-7 xl:col-span-8 space-y-4">

            <!-- Catalog Control Bar (Tabs & Search) -->
            <div class="salon-card p-4 space-y-3">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <!-- Search Input -->
                    <div class="relative flex-1">
                        <x-icon name="search" class="w-4 h-4 text-gray-400 absolute left-3 top-2.5" />
                        <input type="text"
                               id="pos-search-input"
                               placeholder="Search services, packages, products..."
                               oninput="filterCatalogItems()"
                               class="w-full pl-9 pr-3 py-2 text-xs bg-gray-50 border border-gray-200 rounded-lg focus:outline-none focus:ring-1 focus:ring-[#161E54] focus:bg-white">
                    </div>

                    <!-- STEP 2: Main Item Type Tabs (Services | Packages | Retail Products) -->
                    <div class="inline-flex items-center p-1 rounded-lg bg-gray-100 text-xs shrink-0 font-medium">
                        <button type="button" onclick="switchCatalogTab('services', this)" id="tab-btn-services"
                                class="catalog-main-tab px-3 py-1.5 rounded-md font-bold text-gray-900 bg-white shadow-2xs transition-all">
                            Services ({{ count($services) }})
                        </button>
                        <button type="button" onclick="switchCatalogTab('packages', this)" id="tab-btn-packages"
                                class="catalog-main-tab px-3 py-1.5 rounded-md text-gray-500 hover:text-gray-900 transition-all">
                            Packages ({{ count($packages) }})
                        </button>
                        <button type="button" onclick="switchCatalogTab('products', this)" id="tab-btn-products"
                                class="catalog-main-tab px-3 py-1.5 rounded-md text-gray-500 hover:text-gray-900 transition-all">
                            Retail Products ({{ count($products) }})
                        </button>
                        <button type="button" onclick="switchCatalogTab('rentals', this)" id="tab-btn-rentals"
                                class="catalog-main-tab px-3 py-1.5 rounded-md text-gray-500 hover:text-gray-900 transition-all">
                            Rental Products ({{ count($rentalProducts) }})
                        </button>
                    </div>
                </div>

                <!-- Sub-Category Filter Carousel -->
                <div id="catalog-category-filter" class="flex items-center gap-1.5 overflow-x-auto pb-1 text-xs">
                    <button type="button" onclick="filterByCategory('all', this)" class="cat-pill px-3 py-1 rounded-full text-xs font-semibold bg-[#161E54] text-white whitespace-nowrap">
                        All Items
                    </button>
                    <!-- Dynamically populated categories or common categories -->
                    <button type="button" onclick="filterByCategory('Hair', this)" class="cat-pill px-3 py-1 rounded-full text-xs text-gray-600 bg-gray-100 hover:bg-gray-200 whitespace-nowrap">
                        💇 Hair Services
                    </button>
                    <button type="button" onclick="filterByCategory('Skin', this)" class="cat-pill px-3 py-1 rounded-full text-xs text-gray-600 bg-gray-100 hover:bg-gray-200 whitespace-nowrap">
                        ✨ Skin & Facials
                    </button>
                    <button type="button" onclick="filterByCategory('Nails', this)" class="cat-pill px-3 py-1 rounded-full text-xs text-gray-600 bg-gray-100 hover:bg-gray-200 whitespace-nowrap">
                        💅 Nails & Spa
                    </button>
                    <button type="button" onclick="filterByCategory('Retail', this)" class="cat-pill px-3 py-1 rounded-full text-xs text-gray-600 bg-gray-100 hover:bg-gray-200 whitespace-nowrap">
                        🧴 Retail Care
                    </button>
                </div>
            </div>

            <!-- ========================================== -->
            <!-- TAB 1: SERVICES GRID                       -->
            <!-- ========================================== -->
            <div id="catalog-services-container" class="grid grid-cols-2 sm:grid-cols-3 xl:grid-cols-4 gap-3">
                @forelse($services as $svc)
                    <div class="catalog-item-card salon-card salon-card-hover p-3 flex flex-col justify-between cursor-pointer group"
                         data-type="services"
                         data-category="{{ $svc['category'] }}"
                         data-name="{{ $svc['name'] }}"
                         onclick="openServiceConfiguration({{ $svc['id'] }})">
                        <div>
                            <div class="flex items-center justify-between text-[10px] text-gray-400 mb-1">
                                <span class="bg-indigo-50 text-indigo-700 font-semibold px-1.5 py-0.2 rounded border border-indigo-200">
                                    {{ $svc['category'] }}
                                </span>
                                <span>{{ $svc['duration'] }}m</span>
                            </div>
                            <h4 class="text-xs font-bold text-gray-900 group-hover:text-[#161E54] transition-colors line-clamp-2 leading-snug">
                                {{ $svc['name'] }}
                            </h4>
                            <div class="mt-1 flex items-center gap-1">
                                @if($svc['methods_count'] > 0)
                                    <span class="text-[9px] bg-purple-50 text-purple-700 px-1 py-0.2 rounded font-mono">{{ $svc['methods_count'] }} methods</span>
                                @endif
                                @if($svc['options_count'] > 0)
                                    <span class="text-[9px] bg-emerald-50 text-emerald-700 px-1 py-0.2 rounded font-mono">Options</span>
                                @endif
                            </div>
                        </div>
                        <div class="mt-3 pt-2 border-t border-gray-100 flex items-center justify-between">
                            <div>
                                <span class="text-[10px] text-gray-400 block leading-tight">Starting at</span>
                                <span class="text-xs font-bold text-gray-900 font-mono">{{ $currSymbol }}{{ number_format($svc['price'], 2) }}</span>
                            </div>
                            <button type="button" class="px-2 py-1 bg-gray-100 text-gray-700 group-hover:bg-[#161E54] group-hover:text-white rounded text-[11px] font-bold transition-colors">
                                Configure →
                            </button>
                        </div>
                    </div>
                @empty
                    <div class="col-span-full py-12 text-center text-gray-400 text-xs">
                        No active services found for this company. Create services in Operations → Services!
                    </div>
                @endforelse
            </div>

            <!-- ========================================== -->
            <!-- TAB 2: PACKAGES GRID (Bundles & Prepaid)   -->
            <!-- ========================================== -->
            <div id="catalog-packages-container" class="hidden grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-3 gap-3">
                @forelse($packages as $pkg)
                    <div class="catalog-item-card salon-card salon-card-hover p-4 flex flex-col justify-between"
                         data-type="packages"
                         data-category="Packages"
                         data-name="{{ $pkg['name'] }}">
                        <div>
                            <div class="flex items-center justify-between text-[10px] mb-1.5">
                                <span class="px-2 py-0.5 rounded font-bold uppercase tracking-wider {{ $pkg['type'] === 'prepaid' ? 'bg-amber-100 text-amber-800' : 'bg-emerald-100 text-emerald-800' }}">
                                    {{ $pkg['type'] === 'prepaid' ? 'Type B: Prepaid Package' : 'Type A: Service Bundle' }}
                                </span>
                                @if($pkg['sessions_count'])
                                    <span class="font-mono text-gray-500 font-bold">{{ $pkg['sessions_count'] }} Sessions</span>
                                @endif
                            </div>
                            <h4 class="text-sm font-bold text-gray-900 leading-snug">{{ $pkg['name'] }}</h4>
                            <p class="text-xs text-gray-500 mt-1 line-clamp-2">{{ $pkg['description'] ?: 'Comprehensive treatment package.' }}</p>
                            @if($pkg['included_services'])
                                <div class="mt-2 p-2 bg-gray-50 rounded border border-gray-100 text-[11px] text-gray-600">
                                    <strong class="text-gray-700">Includes:</strong> {{ $pkg['included_services'] }}
                                </div>
                            @endif
                        </div>
                        <div class="mt-4 pt-3 border-t border-gray-100 flex items-center justify-between">
                            <span class="text-sm font-bold text-[#161E54] font-mono">{{ $currSymbol }}{{ number_format($pkg['price'], 2) }}</span>
                            <button type="button" onclick="addPackageToCart({{ json_encode($pkg) }})"
                                    class="px-3 py-1.5 bg-[#161E54] text-white rounded-lg text-xs font-semibold hover:opacity-90 transition-opacity">
                                + Add Package
                            </button>
                        </div>
                    </div>
                @empty
                    <div class="col-span-full py-12 text-center text-gray-400 text-xs">
                        No packages configured yet for this company. Create packages in Company Admin!
                    </div>
                @endforelse
            </div>

            <!-- ========================================== -->
            <!-- TAB 3: RETAIL PRODUCTS GRID                -->
            <!-- ========================================== -->
            <div id="catalog-products-container" class="hidden grid grid-cols-2 sm:grid-cols-3 xl:grid-cols-4 gap-3">
                @forelse($products as $prod)
                    <div class="catalog-item-card salon-card salon-card-hover p-3 flex flex-col justify-between"
                         data-type="products"
                         data-category="{{ $prod['category'] }}"
                         data-name="{{ $prod['name'] }}">
                        <div>
                            <div class="flex items-center justify-between text-[10px] text-gray-400 mb-1.5">
                                <span class="bg-amber-50 text-amber-700 font-semibold px-1.5 py-0.2 rounded border border-amber-200">Retail</span>
                                <span class="{{ $prod['stock'] <= 3 ? 'text-rose-600 font-bold' : 'text-gray-500' }}">
                                    {{ $prod['stock'] }} in stock
                                </span>
                            </div>
                            <div class="flex items-start gap-2 mb-1">
                                <div class="w-10 h-10 rounded-lg bg-gray-50 border border-gray-200 overflow-hidden flex-shrink-0 flex items-center justify-center">
                                    <img src="{{ $prod['image_url'] ?? asset('images/product-placeholder.svg') }}"
                                         alt="{{ $prod['name'] }}"
                                         class="w-full h-full object-cover">
                                </div>
                                <div class="flex-1 min-w-0">
                                    <h4 class="text-xs font-bold text-gray-900 line-clamp-2 leading-snug">{{ $prod['name'] }}</h4>
                                    <p class="text-[10px] text-gray-400 font-mono mt-0.5">{{ $prod['sku'] }}</p>
                                </div>
                            </div>
                        </div>
                        <div class="mt-3 pt-2 border-t border-gray-100 flex items-center justify-between">
                            <span class="text-xs font-bold text-gray-900 font-mono">{{ $currSymbol }}{{ number_format($prod['retail_price'], 2) }}</span>
                            <button type="button"
                                    {{ $prod['stock'] <= 0 ? 'disabled' : '' }}
                                    onclick="addProductToCart({{ json_encode($prod) }})"
                                    class="px-2.5 py-1 bg-gray-100 text-gray-700 hover:bg-[#161E54] hover:text-white rounded text-xs font-bold transition-colors disabled:opacity-40 disabled:cursor-not-allowed">
                                + Add
                            </button>
                        </div>
                    </div>
                @empty
                    <div class="col-span-full py-12 text-center text-gray-400 text-xs">
                        No retail products found for this company. Add products in Inventory!
                    </div>
                @endforelse
            </div>

            <!-- ========================================== -->
            <!-- TAB 4: RENTAL PRODUCTS GRID                -->
            <!-- ========================================== -->
            <div id="catalog-rentals-container" class="hidden grid grid-cols-2 sm:grid-cols-3 xl:grid-cols-4 gap-3">
                @forelse($rentalProducts as $rent)
                    <div class="catalog-item-card salon-card salon-card-hover p-3 flex flex-col justify-between"
                         data-type="rentals"
                         data-category="{{ $rent['category'] }}"
                         data-name="{{ $rent['name'] }}">
                        <div>
                            <div class="flex items-center justify-between text-[10px] text-gray-400 mb-1">
                                <span class="bg-amber-50 text-amber-800 font-semibold px-1.5 py-0.2 rounded border border-amber-200">
                                    {{ $rent['category'] }}
                                </span>
                                <span class="font-mono text-emerald-600 font-bold">{{ $rent['stock'] }} in stock</span>
                            </div>
                            <h4 class="text-xs font-bold text-gray-900 line-clamp-2 leading-snug">{{ $rent['name'] }}</h4>
                            <p class="text-[10px] text-gray-400 font-mono mt-0.5">{{ $rent['sku'] }}</p>
                        </div>
                        <div class="mt-3 pt-2 border-t border-gray-100 flex items-center justify-between">
                            <div>
                                <span class="text-[10px] text-gray-400 block leading-tight">Daily Rate</span>
                                <span class="text-xs font-bold text-gray-900 font-mono">{{ $currSymbol }}{{ number_format($rent['daily_rate'], 2) }}/d</span>
                            </div>
                            <button type="button"
                                    onclick="promptAddRentalToCart({{ json_encode($rent) }})"
                                    class="px-2.5 py-1 bg-amber-500 hover:bg-amber-600 text-white rounded text-xs font-bold transition-colors">
                                + Rent
                            </button>
                        </div>
                    </div>
                @empty
                    <div class="col-span-full py-12 text-center text-gray-400 text-xs">
                        No rental products found. Add products with type='rental' in Inventory!
                    </div>
                @endforelse
            </div>

        </div>

        <!-- ========================================== -->
        <!-- RIGHT: ACTIVE CART SIDEBAR (4-5 COLS)      -->
        <!-- ========================================== -->
        <div class="lg:col-span-5 xl:col-span-4 salon-card p-4 sticky top-20">

            <!-- Customer Bar in Cart -->
            <div class="mb-3 pb-3 border-b border-gray-200">
                <div class="flex items-center justify-between mb-1.5">
                    <span class="text-xs font-bold text-gray-700 uppercase tracking-wider">Sale Customer</span>
                    <button type="button" onclick="focusCustomerSearch()" class="text-[11px] text-[#161E54] font-semibold hover:underline">
                        Change Customer
                    </button>
                </div>
                <div id="cart-customer-display" class="p-2.5 rounded-lg bg-gray-50 border border-gray-200 text-xs">
                    <div class="flex items-center justify-between">
                        <span class="font-bold text-gray-900" id="cart-cust-name-text">No Customer Selected</span>
                        <span id="cart-cust-badge" class="text-[10px] bg-amber-100 text-amber-800 font-bold px-1.5 py-0.5 rounded">Required</span>
                    </div>
                    <p class="text-[11px] text-gray-500 font-mono mt-0.5" id="cart-cust-phone-text">Please search phone or register</p>
                </div>
            </div>

            <!-- Cart Line Items -->
            <div class="mb-4">
                <div class="flex items-center justify-between text-xs font-bold text-gray-500 uppercase tracking-wider mb-2">
                    <span>Cart Items (<span id="cart-items-count">0</span>)</span>
                    <button type="button" onclick="clearCart()" class="text-rose-600 hover:text-rose-800 text-[11px] font-semibold lowercase">
                        clear all
                    </button>
                </div>

                <!-- Empty State -->
                <div id="cart-empty-state" class="py-12 text-center text-gray-400 text-xs">
                    <x-icon name="shopping-bag" class="w-8 h-8 mx-auto mb-2 text-gray-300" />
                    <p class="font-medium text-gray-600">Cart is empty</p>
                    <p class="text-[11px] text-gray-400 mt-0.5">Select services, packages, or products to build order</p>
                </div>

                <!-- Dynamic Cart Items Container -->
                <div id="cart-items-list" class="space-y-3 max-h-[380px] overflow-y-auto pr-1"></div>
            </div>

            <!-- Pricing Breakdown -->
            <div class="border-t border-gray-200 pt-3 space-y-2 text-xs">
                <div class="flex items-center justify-between text-gray-600">
                    <span>Services & Products Subtotal</span>
                    <span id="cart-subtotal" class="font-mono font-medium text-gray-900">{{ $currSymbol }}0.00</span>
                </div>

                <div class="flex items-center justify-between text-gray-600">
                    <span>Manual Custom Charges</span>
                    <span id="cart-charges-total" class="font-mono font-medium text-indigo-700">+{{ $currSymbol }}0.00</span>
                </div>

                <!-- Discount Selector -->
                <div class="flex items-center justify-between gap-2">
                    <span class="text-gray-600">Discount</span>
                    <div class="flex items-center gap-1">
                        <select id="pos-discount-select" onchange="recalculateCart()" class="text-[11px] border border-gray-200 rounded px-1.5 py-0.5 bg-gray-50">
                            <option value="0">None (0%)</option>
                            <option value="5">Promo (5% Off)</option>
                            <option value="10">VIP Client (10% Off)</option>
                            <option value="20">Manager Special (20% Off)</option>
                            <option value="fixed_500">Flat -{{ $currSymbol }}500.00</option>
                        </select>
                        <span id="cart-discount-val" class="font-mono font-medium text-emerald-700">-{{ $currSymbol }}0.00</span>
                    </div>
                </div>

                <div class="flex items-center justify-between text-gray-600">
                    <span>VAT / Tax ({{ (float)($taxRate ?? 0) > 0 ? (float)$taxRate . '%' : 'N/A' }})</span>
                    <span id="cart-tax" class="font-mono font-medium text-gray-900">{{ $currSymbol }}0.00</span>
                </div>

                <!-- Grand Total Due -->
                <div class="border-t border-gray-200 pt-2 flex items-baseline justify-between text-base font-bold text-gray-900">
                    <span>Total Due</span>
                    <span id="cart-grand-total" class="font-mono text-xl text-[#161E54]">{{ $currSymbol }}0.00</span>
                </div>
            </div>

            <!-- Operational Session Status & Stage Actions -->
            <div class="mt-4 space-y-2">
                <!-- Session Status Badge -->
                <div class="flex items-center justify-between p-2 rounded-lg bg-gray-50 border border-gray-200 text-xs">
                    <div>
                        <span class="text-[10px] text-gray-500 uppercase font-semibold">Active Session:</span>
                        <div id="session-num-badge" class="font-mono font-bold text-[#161E54]">NEW SESSION</div>
                    </div>
                    <div class="text-right">
                        <span id="session-status-badge" class="px-2 py-0.5 rounded text-[10px] font-bold uppercase tracking-wider bg-gray-200 text-gray-700">
                            Draft (Unpaid)
                        </span>
                    </div>
                </div>

                <!-- STAGE A BUTTON: Confirm & Send to Service -->
                <button type="button" id="btn-confirm-service" onclick="confirmAndSendToService()" disabled
                        class="w-full py-2.5 rounded-lg font-bold text-white text-xs transition-all shadow-sm flex items-center justify-center gap-2 cursor-pointer disabled:opacity-40 disabled:cursor-not-allowed hover:opacity-95"
                        style="background-color: #161E54;">
                    <x-icon name="workflows" class="w-4 h-4" />
                    <span>Confirm & Send to Service (Unpaid)</span>
                </button>

                <!-- STAGE B BUTTON: Final Payment (Cash / Card) -->
                <button type="button" id="btn-final-payment" onclick="openCheckoutModal()" disabled
                        class="w-full py-2.5 rounded-lg font-bold text-white text-xs transition-all shadow-md flex items-center justify-center gap-2 cursor-pointer disabled:opacity-40 disabled:cursor-not-allowed hover:opacity-95 bg-emerald-600 hover:bg-emerald-700">
                    <x-icon name="pos" class="w-4 h-4" />
                    <span>Final Payment (Cash / Card) • <span id="btn-total-label">{{ $currSymbol }}0.00</span></span>
                </button>

                <!-- Sub-Actions Grid -->
                <div class="grid grid-cols-2 gap-2">
                    <button type="button" onclick="saveAndServeNextCustomer()" id="btn-save-next"
                            class="btn-secondary text-xs w-full justify-center">
                        Save & Serve Next
                    </button>
                    <button type="button" onclick="cancelCurrentSession()" id="btn-cancel-session"
                            class="btn-secondary text-xs w-full justify-center text-rose-700 hover:text-rose-800">
                        Cancel Session
                    </button>
                </div>
            </div>

        </div>

    </div>

    <!-- ======================================================== -->
    <!-- MODAL: CONFIGURE SERVICE (STEPS 3 - 6)                   -->
    <!-- ======================================================== -->
    <x-modal id="pos-service-modal" title="Configure Service" maxWidth="max-w-2xl" subtitle="Customize method, options, stylist and custom additional charges">
        <div class="space-y-5" id="service-modal-content">

            <!-- Service Header Information -->
            <div class="p-3 bg-gray-50 border border-gray-200 rounded-lg flex items-center justify-between">
                <div>
                    <h3 class="font-bold text-sm text-gray-900" id="cfg-service-name">Service Name</h3>
                    <p class="text-xs text-gray-500" id="cfg-service-desc">Service details</p>
                </div>
                <div class="text-right">
                    <span class="text-[10px] text-gray-400 uppercase font-semibold">Base Price</span>
                    <div class="font-mono font-bold text-sm text-gray-900" id="cfg-service-base-price">{{ $currSymbol }}0.00</div>
                </div>
            </div>

            <!-- SECTION 1: SERVICE METHOD SELECTION -->
            <div id="cfg-methods-section">
                <label class="block text-xs font-bold text-gray-800 uppercase tracking-wider mb-2">
                    1. Select Service Method <span class="text-rose-500">*</span>
                </label>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2" id="cfg-methods-list">
                    <!-- Injected dynamically via JS -->
                </div>
            </div>

            <!-- SECTION 2: APPLICABLE SERVICE OPTIONS (Hair Length, Density, etc.) -->
            <div id="cfg-options-section" class="space-y-3">
                <!-- Injected dynamically per Option Group -->
            </div>

            <!-- SECTION 3: SELECT STYLIST BY NAME -->
            <div>
                <label class="block text-xs font-bold text-gray-800 uppercase tracking-wider mb-2">
                    3. Select Hair Stylist by Name <span class="text-rose-500">*</span>
                </label>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2" id="cfg-stylists-list">
                    <!-- Injected dynamically with actual staff names, levels and premiums -->
                </div>
            </div>

            <!-- SECTION 4: MANUAL CUSTOM ADDITIONAL CHARGES -->
            <div class="p-4 bg-gray-50 border border-gray-200 rounded-xl space-y-3">
                <div class="flex items-center justify-between">
                    <div>
                        <h4 class="text-xs font-bold text-gray-800 uppercase tracking-wider">
                            4. Custom Additional Charges (Per Item)
                        </h4>
                        <p class="text-[11px] text-gray-500">
                            Enter any manual charges such as Extra Colour Product, Extra Processing Time, etc.
                        </p>
                    </div>
                    <span class="text-xs font-mono font-bold text-[#161E54]" id="cfg-charges-total-badge">+{{ $currSymbol }}0.00</span>
                </div>

                <!-- Input Row -->
                <div class="grid grid-cols-1 sm:grid-cols-12 gap-2 items-end">
                    <div class="sm:col-span-7">
                        <label class="block text-[11px] font-semibold text-gray-600 mb-1">Charge Description</label>
                        <input type="text" id="cfg-new-charge-desc" placeholder="Enter additional charge description (e.g. Extra Colour Product)"
                               class="w-full text-xs border border-gray-300 rounded-lg p-2 bg-white focus:ring-1 focus:ring-[#161E54]">
                    </div>
                    <div class="sm:col-span-3">
                        <label class="block text-[11px] font-semibold text-gray-600 mb-1">Charge Amount ({{ $currCode }})</label>
                        <input type="number" step="0.01" min="0" id="cfg-new-charge-amount" placeholder="0.00"
                               class="w-full text-xs border border-gray-300 rounded-lg p-2 bg-white font-mono focus:ring-1 focus:ring-[#161E54]">
                    </div>
                    <div class="sm:col-span-2">
                        <button type="button" onclick="addCustomCharge()"
                                class="w-full py-2 bg-[#161E54] text-white text-xs font-bold rounded-lg hover:opacity-90 transition-opacity">
                            + Add Charge
                        </button>
                    </div>
                </div>

                <!-- List of Entered Custom Charges -->
                <div id="cfg-charges-list" class="space-y-1.5 pt-1">
                    <p class="text-[11px] text-gray-400 italic" id="cfg-charges-empty-text">No additional custom charges added.</p>
                </div>
            </div>

            <!-- SECTION 5: AUTOMATIC PRICE BREAKDOWN -->
            <div class="p-4 bg-indigo-50/70 border border-indigo-200 rounded-xl space-y-2 text-xs">
                <span class="font-bold text-gray-800 uppercase tracking-wider block text-[11px]">
                    5. Itemized Price Breakdown
                </span>

                <div class="flex items-center justify-between text-gray-600">
                    <span>Starting Price (Selected Method / Base):</span>
                    <span id="breakdown-method-price" class="font-mono font-medium text-gray-900">{{ $currSymbol }}0.00</span>
                </div>

                <div class="flex items-center justify-between text-gray-600">
                    <span>Applicable Option Adjustments:</span>
                    <span id="breakdown-options-adjustment" class="font-mono font-medium text-gray-900">+{{ $currSymbol }}0.00</span>
                </div>

                <div class="flex items-center justify-between text-gray-600">
                    <span>Selected Stylist Premium:</span>
                    <span id="breakdown-stylist-premium" class="font-mono font-medium text-gray-900">+{{ $currSymbol }}0.00</span>
                </div>

                <div class="flex items-center justify-between text-gray-600">
                    <span>Custom Charges Total:</span>
                    <span id="breakdown-custom-charges" class="font-mono font-medium text-indigo-700">+{{ $currSymbol }}0.00</span>
                </div>

                <div class="border-t border-indigo-200 pt-2 flex items-baseline justify-between font-bold text-sm text-gray-900">
                    <span>Final Service Price (Before Tax/Discounts):</span>
                    <span id="breakdown-final-price" class="font-mono text-base text-[#161E54] font-extrabold">{{ $currSymbol }}0.00</span>
                </div>
            </div>

        </div>

        <x-slot name="footer">
            <button type="button" onclick="window.closeModal('pos-service-modal')" class="btn-secondary text-xs">
                Cancel
            </button>
            <button type="button" onclick="confirmServiceAddToCart()" id="btn-add-configured-service"
                    class="py-2.5 px-4 rounded-lg font-bold text-white text-xs shadow-sm hover:opacity-95 transition-opacity"
                    style="background-color: #161E54;">
                Add Configured Service to Cart →
            </button>
        </x-slot>
    </x-modal>

    <!-- ======================================================== -->
    <!-- MODAL: REGISTER NEW CUSTOMER                            -->
    <!-- ======================================================== -->
    <x-modal id="new-customer-modal" title="New Customer Registration" maxWidth="max-w-md" subtitle="Client profile will be scoped to current company">
        <form onsubmit="handleCustomerRegistration(event)" class="space-y-3">
            <div>
                <label class="block text-xs font-semibold text-gray-700 mb-1">Full Name <span class="text-rose-500">*</span></label>
                <input type="text" id="reg-cust-name" placeholder="e.g. Kasun Jayawardena" required
                       class="w-full text-xs border border-gray-300 rounded-lg p-2 focus:ring-1 focus:ring-[#161E54]">
            </div>

            <div>
                <label class="block text-xs font-semibold text-gray-700 mb-1">Telephone Number <span class="text-rose-500">*</span></label>
                <input type="text" id="reg-cust-phone" placeholder="e.g. +94 77 123 4567" required
                       class="w-full text-xs border border-gray-300 rounded-lg p-2 focus:ring-1 focus:ring-[#161E54]">
            </div>

            <div class="grid grid-cols-2 gap-2">
                <div>
                    <label class="block text-xs font-semibold text-gray-700 mb-1">Email Address</label>
                    <input type="email" id="reg-cust-email" placeholder="client@example.com"
                           class="w-full text-xs border border-gray-300 rounded-lg p-2 focus:ring-1 focus:ring-[#161E54]">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-700 mb-1">Gender</label>
                    <select id="reg-cust-gender" class="w-full text-xs border border-gray-300 rounded-lg p-2">
                        <option value="Female">Female</option>
                        <option value="Male">Male</option>
                        <option value="Other">Other</option>
                    </select>
                </div>
            </div>

            <div>
                <label class="block text-xs font-semibold text-gray-700 mb-1">Preferences / Salon Notes</label>
                <textarea id="reg-cust-notes" rows="2" placeholder="e.g. Sensitive scalp, prefers warm water..."
                          class="w-full text-xs border border-gray-300 rounded-lg p-2 focus:ring-1 focus:ring-[#161E54]"></textarea>
            </div>

            <div class="pt-3 border-t border-gray-100 flex items-center justify-end gap-2">
                <button type="button" onclick="window.closeModal('new-customer-modal')" class="btn-secondary text-xs">
                    Cancel
                </button>
                <button type="submit" id="btn-save-cust" class="py-2 px-4 rounded-lg font-bold text-white text-xs bg-[#161E54] hover:opacity-90">
                    Save Customer & Continue →
                </button>
            </div>
        </form>
    </x-modal>

    <!-- ======================================================== -->
    <!-- MODAL: DETAILED CUSTOMER PROFILE & HISTORY              -->
    <!-- ======================================================== -->
    <x-modal id="customer-history-modal" title="Customer History & Profile" maxWidth="max-w-2xl" subtitle="Appointments, purchases, prepaid balances and loyalty">
        <div class="space-y-4 text-xs" id="history-modal-body">
            <!-- Dynamically populated -->
        </div>
        <x-slot name="footer">
            <button type="button" onclick="window.closeModal('customer-history-modal')" class="btn-secondary text-xs">
                Close
            </button>
        </x-slot>
    </x-modal>

    <!-- ======================================================== -->
    <!-- MODAL: CHECKOUT & PAYMENT PROCESSING                     -->
    <!-- ======================================================== -->
    <x-modal id="pos-checkout-modal" title="Complete Checkout & Payment" maxWidth="max-w-lg" subtitle="Select payment tender and record transaction">
        <div class="space-y-4">
            <!-- Amount Header -->
            <div class="p-4 bg-gray-50 border border-gray-200 rounded-lg text-center">
                <span class="text-xs text-gray-500 uppercase tracking-wider font-semibold">Total Amount Due</span>
                <div id="modal-checkout-amount" class="text-3xl font-extrabold text-[#161E54] font-mono mt-1">{{ $currSymbol }}0.00</div>
                <div class="text-[11px] text-gray-500 mt-1" id="modal-checkout-client-name">Client: Walk-in Client</div>
            </div>

            <!-- Payment Methods Grid -->
            <div>
                <label class="block text-xs font-semibold text-gray-700 mb-2">Select Tender Type</label>
                @php
                    $availableMethods = !empty($configuredPaymentMethods) ? $configuredPaymentMethods : [];
                    if (!empty($availableMethods) && !in_array('Split', $availableMethods) && count($availableMethods) > 1) {
                        $availableMethods[] = 'Split';
                    }
                @endphp
                @if(empty($availableMethods))
                    <div class="p-3 bg-amber-50 border border-amber-200 rounded-lg text-amber-800 text-xs flex items-center gap-2">
                        <x-icon name="sparkles" class="w-4 h-4 text-amber-600 shrink-0" />
                        <span><strong>Configuration Warning:</strong> No payment methods are currently configured for this company. Please configure payment methods in <a href="{{ route('finance.settings') }}" class="underline font-semibold hover:text-amber-950">Finance Settings</a> before checking out.</span>
                    </div>
                @else
                    <div class="grid grid-cols-3 sm:grid-cols-6 gap-2">
                        @foreach($availableMethods as $idx => $m)
                            <button type="button" onclick="selectPaymentMethod('{{ $m }}', this)"
                                    class="payment-method-btn p-2.5 rounded-lg border {{ $m === 'Cash' || ($idx === 0 && !in_array('Cash', $availableMethods)) ? 'border-2 border-[#161E54] bg-indigo-50/50 text-[#161E54] font-bold' : 'border-gray-200 hover:bg-gray-50 text-gray-700 font-medium' }} text-xs flex flex-col items-center gap-1 transition-all">
                                @if(str_contains(strtolower($m), 'cash'))
                                    <x-icon name="currency-dollar" class="w-4 h-4 text-emerald-600" />
                                @elseif(str_contains(strtolower($m), 'qr') || str_contains(strtolower($m), 'lanka'))
                                    <x-icon name="sparkles" class="w-4 h-4 text-amber-600" />
                                @elseif(str_contains(strtolower($m), 'bank') || str_contains(strtolower($m), 'transfer'))
                                    <x-icon name="finance" class="w-4 h-4 text-purple-600" />
                                @elseif(str_contains(strtolower($m), 'split'))
                                    <x-icon name="workflows" class="w-4 h-4 text-indigo-600" />
                                @else
                                    <x-icon name="sales" class="w-4 h-4 text-[#161E54]" />
                                @endif
                                <span class="truncate max-w-full text-[11px]">{{ $m }}</span>
                            </button>
                        @endforeach
                    </div>
                @endif
            </div>

            <!-- Cash Tender Calculator -->
            <div id="cash-tender-calculator" class="hidden p-3 bg-emerald-50/60 border border-emerald-200 rounded-lg space-y-2 text-xs">
                <div class="flex items-center justify-between">
                    <span class="font-medium text-emerald-900">Cash Received ({{ $currCode }}):</span>
                    <input type="number" id="cash-received-input" value="" placeholder="0.00" oninput="calculateChange()"
                           class="w-32 text-right font-mono font-bold text-sm border border-emerald-300 rounded p-1 bg-white">
                </div>
                <div class="flex items-center justify-between font-bold text-emerald-950 pt-1 border-t border-emerald-200">
                    <span>Change Due to Client:</span>
                    <span id="cash-change-due" class="font-mono text-base text-emerald-700">{{ $currSymbol }}0.00</span>
                </div>
            </div>

            <!-- Split Payment Details -->
            <div id="split-tender-calculator" class="hidden p-3 bg-indigo-50/60 border border-indigo-200 rounded-lg space-y-2 text-xs">
                <div class="flex items-center justify-between">
                    <span class="font-medium text-indigo-900">Card Amount ({{ $currCode }}):</span>
                    <input type="number" id="split-card-amount" placeholder="0.00" oninput="calculateSplit()" class="w-32 text-right font-mono font-bold border border-indigo-300 rounded p-1 bg-white">
                </div>
                <div class="flex items-center justify-between">
                    <span class="font-medium text-indigo-900">Remaining via Cash:</span>
                    <span id="split-cash-amount" class="font-mono font-bold text-indigo-950">{{ $currSymbol }}0.00</span>
                </div>
            </div>

            <!-- Attributed Commission Staff -->
            <div>
                <label class="block text-xs font-semibold text-gray-700 mb-1">Primary Attributed Stylist</label>
                <select id="checkout-staff-select" class="w-full text-xs border border-gray-300 rounded-lg p-2 bg-white">
                    @foreach($staff as $st)
                        <option value="{{ $st['id'] }}">{{ $st['name'] }} ({{ $st['level_name'] ?? $st['role'] }})</option>
                    @endforeach
                </select>
            </div>

            <!-- Order Notes -->
            <div>
                <label class="block text-xs font-semibold text-gray-700 mb-1">Invoice Notes (Optional)</label>
                <input type="text" id="checkout-notes" placeholder="e.g. VIP discount approved by manager"
                       class="w-full text-xs border border-gray-300 rounded-lg p-2 bg-white">
            </div>
        </div>

        <x-slot name="footer">
            <button type="button" onclick="window.closeModal('pos-checkout-modal')" class="btn-secondary text-xs">
                Back
            </button>
            <button type="button" onclick="submitCompleteCheckout()" id="btn-complete-sale"
                    class="py-2.5 px-4 rounded-lg font-bold text-white text-xs shadow-sm hover:opacity-95"
                    style="background-color: #161E54;">
                Complete Sale & Generate Invoice →
            </button>
        </x-slot>
    </x-modal>

    <!-- ======================================================== -->
    <!-- MODAL: PRINTABLE SALE INVOICE & RECEIPT                  -->
    <!-- ======================================================== -->
    <x-modal id="pos-receipt-modal" title="Invoice & Verified Receipt" maxWidth="max-w-md" subtitle="Financial record securely saved and isolated">
        <div id="printable-receipt-content" class="bg-white p-5 border border-dashed border-gray-300 rounded-lg text-xs space-y-3 font-mono text-gray-800">
            <!-- Header -->
            <div class="text-center pb-3 border-b border-gray-200">
                <h3 class="font-bold text-base text-gray-900 uppercase tracking-tight">{{ $currentTenant['name'] }}</h3>
                <p class="text-[11px] text-gray-600 font-sans font-semibold">{{ $currentBranch['name'] }}</p>
                <p class="text-[10px] text-gray-400 font-sans">{{ $currentBranch['address'] ?: 'Official Branch Location' }}</p>
                <p class="text-[10px] text-gray-400">Tel: {{ $currentBranch['phone'] ?: $currentTenant['phone'] }}</p>
            </div>

            <!-- Metadata -->
            <div class="text-[11px] space-y-1 text-gray-600 py-1">
                <div class="flex justify-between"><span>INVOICE:</span> <strong id="receipt-invoice-no" class="text-gray-900">INV-2026-0001</strong></div>
                <div class="flex justify-between"><span>DATE:</span> <span id="receipt-date-time">{{ now()->setTimezone(sl_timezone())->format('d/m/Y h:i A') }}</span></div>
                <div class="flex justify-between"><span>CLIENT:</span> <span id="receipt-customer-name" class="font-bold text-gray-900">Kasun Jayawardena</span></div>
                <div class="flex justify-between"><span>PRIMARY STAFF:</span> <span id="receipt-staff-name">Nishani Perera</span></div>
                <div class="flex justify-between"><span>PAYMENT TENDER:</span> <span id="receipt-tender-type">Card</span></div>
            </div>

            <!-- Table of Items with Methods, Options, Stylist and Custom Charges -->
            <div class="border-t border-b border-gray-200 py-2.5">
                <div class="flex justify-between font-bold text-[11px] mb-1.5 text-gray-900 border-b border-gray-100 pb-1">
                    <span>ITEM & CONFIGURATION</span>
                    <span>AMOUNT</span>
                </div>
                <div id="receipt-items-container" class="space-y-2 text-[11px]">
                    <!-- Injected dynamically -->
                </div>
            </div>

            <!-- Totals -->
            <div class="space-y-1 text-right text-[11px] pt-1">
                <div class="flex justify-between text-gray-600"><span>SUBTOTAL:</span> <span id="receipt-subtotal">{{ $currSymbol }}0.00</span></div>
                <div class="flex justify-between text-gray-600"><span>DISCOUNT:</span> <span id="receipt-discount">-{{ $currSymbol }}0.00</span></div>
                <div class="flex justify-between text-gray-600"><span>TAX / VAT ({{ (float)($taxRate ?? 0) > 0 ? (float)$taxRate . '%' : '0%' }}):</span> <span id="receipt-tax">{{ $currSymbol }}0.00</span></div>
                <div class="flex justify-between text-sm font-bold text-gray-900 pt-1.5 border-t border-gray-200">
                    <span>TOTAL CHARGED:</span> <span id="receipt-grand-total">{{ $currSymbol }}0.00</span>
                </div>
                <div class="flex justify-between text-gray-600 text-[10px]" id="receipt-change-row">
                    <span>CHANGE GIVEN:</span> <span id="receipt-change-val">{{ $currSymbol }}0.00</span>
                </div>
            </div>

            <!-- Footer Message -->
            <div class="text-center pt-3 border-t border-gray-200 text-[10px] text-gray-400 font-sans">
                <p class="font-medium text-gray-500">Thank you for letting us pamper you!</p>
                <p class="mt-0.5">salonflow.io • Multi-Tenant Enterprise CRM</p>
            </div>
        </div>

        <x-slot name="footer">
            <button type="button" onclick="printReceiptTicket()" class="btn-secondary text-xs flex items-center gap-1.5">
                <x-icon name="printer" class="w-3.5 h-3.5" />
                <span>Print Invoice</span>
            </button>
            <button type="button" onclick="finishSaleAndReset()" class="py-2 px-4 rounded-lg font-bold text-white text-xs bg-[#161E54] hover:opacity-90">
                Start New Sale
            </button>
        </x-slot>
    </x-modal>

    <!-- ======================================================== -->
    <!-- MODAL: PARKED TICKETS                                    -->
    <!-- ======================================================== -->
    <x-modal id="pos-parked-modal" title="Parked Sales Tickets" maxWidth="max-w-lg" subtitle="Resume or cancel paused client tickets saved in database">
        <div id="parked-tickets-list" class="space-y-2.5 text-xs max-h-[60vh] overflow-y-auto pr-1">
            <p class="text-gray-400 text-center py-4">Loading parked tickets...</p>
        </div>
        <x-slot name="footer">
            <button type="button" onclick="window.closeModal('pos-parked-modal')" class="btn-secondary text-xs">Close</button>
        </x-slot>
    </x-modal>

    <!-- ======================================================== -->
    <!-- MODAL: ADD RENTAL PRODUCT TO SESSION                     -->
    <!-- ======================================================== -->
    <x-modal id="pos-rental-modal" title="Add Rental Item to Session" maxWidth="max-w-md" subtitle="Configure rental duration, dates, and security deposit">
        <form id="pos-rental-form" onsubmit="confirmAddRentalToCart(event)" class="space-y-4">
            <input type="hidden" id="rental-prod-id">

            <div class="p-3 bg-amber-50 rounded-lg border border-amber-200 text-xs">
                <div class="font-bold text-gray-900" id="rental-modal-name">Bridal Jewellery Set</div>
                <div class="flex justify-between text-gray-600 mt-1">
                    <span>Daily Rental Rate:</span>
                    <strong class="font-mono text-gray-900" id="rental-modal-rate">{{ $currSymbol }}0.00/day</strong>
                </div>
                <div class="flex justify-between text-gray-600 mt-0.5">
                    <span>Estimated Security Deposit:</span>
                    <span class="font-mono text-gray-700" id="rental-modal-deposit">{{ $currSymbol }}0.00</span>
                </div>
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-semibold text-gray-700 mb-1">Rental Start Date</label>
                    <input type="date" id="rental-start-date" value="{{ date('Y-m-d') }}" onchange="recalcRentalDates()" required class="w-full text-xs border border-gray-300 rounded-lg p-2 font-medium bg-white">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-700 mb-1">Duration (Days)</label>
                    <input type="number" id="rental-days" min="1" max="90" value="1" oninput="recalcRentalDates()" required class="w-full text-xs border border-gray-300 rounded-lg p-2 font-bold text-center bg-white">
                </div>
            </div>

            <div>
                <label class="block text-xs font-semibold text-gray-700 mb-1">Expected Return Due Date</label>
                <input type="date" id="rental-due-date" readonly class="w-full text-xs border border-gray-200 rounded-lg p-2 font-mono bg-gray-50 text-gray-700">
            </div>

            <div>
                <label class="block text-xs font-semibold text-gray-700 mb-1">Initial Item Condition</label>
                <select id="rental-condition-out" class="w-full text-xs border border-gray-300 rounded-lg p-2 bg-white">
                    <option value="Good">Good / Like New</option>
                    <option value="Pristine">Pristine / Showroom</option>
                    <option value="Minor Wear">Minor Wear (Documented)</option>
                </select>
            </div>

            <div class="p-2.5 bg-blue-50 border border-blue-200 rounded-lg text-[11px] text-blue-900">
                <strong>Identity Check Reminder:</strong> Customer NIC/Passport verification is required before physical item handover.
            </div>

            <div class="flex items-center justify-end gap-2 pt-2 border-t border-gray-100">
                <button type="button" onclick="window.closeModal('pos-rental-modal')" class="btn-secondary text-xs">Cancel</button>
                <button type="submit" class="btn-primary text-xs font-bold bg-amber-600 hover:bg-amber-700 text-white">Add Rental to Cart</button>
            </div>
        </form>
    </x-modal>

    <!-- ======================================================== -->
    <!-- POS JAVASCRIPT LOGIC & DYNAMIC ENGINE                    -->
    <!-- ======================================================== -->
    @push('scripts')
    <script>
        const CURR_SYMBOL = "{{ $currSymbol }}";
        const CURR_CODE = "{{ $currCode }}";
        const COMPANY_TAX_RATE = {{ json_encode((float) ($taxRate ?? 0.0)) }};
        const COMPANY_TAX_INCLUSIVE = {{ json_encode((bool) ($taxInclusive ?? true)) }};
        const CONFIGURED_PAYMENT_METHODS = @json($availableMethods ?? []);
        const CSRF_TOKEN = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

        // Global State
        let activeCustomer = null;
        let cart = [];
        let parkedSales = [];
        let selectedPaymentMethod = CONFIGURED_PAYMENT_METHODS.length > 0 ? (CONFIGURED_PAYMENT_METHODS.includes('Cash') ? 'Cash' : CONFIGURED_PAYMENT_METHODS[0]) : '';

        // Multi-Customer Operational Sessions State
        let currentSessionId = null;
        let currentSessionNumber = null;
        let currentSessionStatus = 'draft'; // draft, confirmed, in_service, ready_for_payment, completed
        let currentSessionLockVersion = 1;
        let activeSessions = [];
        let autoSaveTimer = null;
        let isAutoSaving = false;
        let isHydratingSession = false;
        let isDirty = false;
        const AUTOSAVE_DELAY_MS = 1200;

        // Service Configuration State (while modal is active)
        let currentConfigService = null;
        let selectedMethodId = null;
        let selectedOptionValueIds = {}; // groupId => valueId
        let selectedStaffId = null;
        let currentCustomCharges = [];
        let editingCartIndex = null;

        // ========================================================
        // 1. UTILITIES & FORMATTING
        // ========================================================
        function formatMoney(amount) {
            const sym = CURR_SYMBOL ? (CURR_SYMBOL.endsWith(' ') ? CURR_SYMBOL : (CURR_SYMBOL === 'Rs.' || CURR_SYMBOL === 'LKR' ? CURR_SYMBOL + ' ' : CURR_SYMBOL)) : 'Rs. ';
            return sym + Number(amount || 0).toLocaleString('en-LK', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        }

        function switchCatalogTab(tabName, btn) {
            document.querySelectorAll('.catalog-main-tab').forEach(b => {
                b.classList.remove('font-bold', 'text-gray-900', 'bg-white', 'shadow-2xs');
                b.classList.add('text-gray-500');
            });
            btn.classList.add('font-bold', 'text-gray-900', 'bg-white', 'shadow-2xs');
            btn.classList.remove('text-gray-500');

            document.getElementById('catalog-services-container').classList.toggle('hidden', tabName !== 'services');
            document.getElementById('catalog-packages-container').classList.toggle('hidden', tabName !== 'packages');
            document.getElementById('catalog-products-container').classList.toggle('hidden', tabName !== 'products');
            const rentalsContainer = document.getElementById('catalog-rentals-container');
            if (rentalsContainer) {
                rentalsContainer.classList.toggle('hidden', tabName !== 'rentals');
            }
        }

        function filterCatalogItems() {
            const query = document.getElementById('pos-search-input').value.toLowerCase().trim();
            document.querySelectorAll('.catalog-item-card').forEach(card => {
                const name = (card.getAttribute('data-name') || '').toLowerCase();
                const cat = (card.getAttribute('data-category') || '').toLowerCase();
                const match = !query || name.includes(query) || cat.includes(query);
                card.style.display = match ? '' : 'none';
            });
        }

        function filterByCategory(cat, btn) {
            document.querySelectorAll('.cat-pill').forEach(b => {
                b.classList.remove('bg-[#161E54]', 'text-white');
                b.classList.add('bg-gray-100', 'text-gray-600');
            });
            btn.classList.add('bg-[#161E54]', 'text-white');
            btn.classList.remove('bg-gray-100', 'text-gray-600');

            document.querySelectorAll('.catalog-item-card').forEach(card => {
                const itemCat = card.getAttribute('data-category') || '';
                const match = (cat === 'all') || itemCat.toLowerCase().includes(cat.toLowerCase());
                card.style.display = match ? '' : 'none';
            });
        }

        // ========================================================
        // 2. STEP 1: CUSTOMER IDENTIFICATION & REGISTRATION
        // ========================================================
        async function searchCustomer() {
            const name = document.getElementById('cust-search-name').value.trim();
            const phone = document.getElementById('cust-search-phone').value.trim();
            const query = phone || name;

            if (!query) {
                window.showToast('Please enter customer telephone or name to search', 'warning');
                return;
            }

            const btn = document.getElementById('btn-find-customer');
            btn.disabled = true;
            btn.innerText = 'Searching...';

            try {
                const res = await fetch(`{{ route('pos.customers.search') }}?query=${encodeURIComponent(query)}`);
                const data = await res.json();

                btn.disabled = false;
                btn.innerHTML = `<svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg> <span>Find Customer</span>`;

                if (!data.success || !data.customers || data.customers.length === 0) {
                    renderNoCustomerFound(query);
                    return;
                }

                if (data.customers.length === 1) {
                    selectCustomer(data.customers[0]);
                    window.showToast(`Identified customer: ${data.customers[0].name}`, 'success');
                } else {
                    renderMultipleCustomerMatches(data.customers);
                }
            } catch (e) {
                btn.disabled = false;
                btn.innerText = 'Find Customer';
                window.showToast('Failed to search customers: ' + e.message, 'error');
            }
        }

        function renderNoCustomerFound(query) {
            const container = document.getElementById('customer-search-results');
            container.classList.remove('hidden');
            container.innerHTML = `
                <div class="p-3 bg-amber-50 border border-amber-200 rounded-lg flex items-center justify-between text-xs text-amber-900">
                    <div>
                        <span class="font-bold">No customer found for "${query}".</span>
                        <p class="text-[11px] text-amber-700 mt-0.5">Would you like to register this client?</p>
                    </div>
                    <button type="button" onclick="openNewCustomerModal('${query}')" class="btn-primary text-xs py-1.5 px-3">
                        + Register New Customer
                    </button>
                </div>
            `;
        }

        function renderMultipleCustomerMatches(customers) {
            const container = document.getElementById('customer-search-results');
            container.classList.remove('hidden');
            container.innerHTML = `
                <div class="p-2.5 bg-gray-50 border border-gray-200 rounded-lg space-y-2">
                    <span class="text-xs font-bold text-gray-700">Multiple Matching Customers Found (${customers.length})</span>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                        ${customers.map(c => `
                            <div class="p-2.5 bg-white border border-gray-200 rounded-lg flex items-center justify-between hover:border-[#161E54]">
                                <div>
                                    <div class="font-bold text-gray-900 text-xs">${c.name}</div>
                                    <div class="text-[11px] text-gray-500 font-mono">${c.phone}</div>
                                    <div class="text-[10px] text-indigo-600 mt-0.5">${c.loyalty_points || 0} pts • ${c.visit_count || 0} visits</div>
                                </div>
                                <button type="button" onclick='selectCustomer(${JSON.stringify(c)})' class="btn-primary text-xs py-1 px-2.5">
                                    Select
                                </button>
                            </div>
                        `).join('')}
                    </div>
                </div>
            `;
        }

        function selectCustomer(cust) {
            activeCustomer = cust;
            document.getElementById('customer-search-results').classList.add('hidden');
            if (document.getElementById('cust-search-name')) document.getElementById('cust-search-name').value = '';
            if (document.getElementById('cust-search-phone')) document.getElementById('cust-search-phone').value = '';

            // Update Header Display
            document.getElementById('active-cust-avatar').innerText = (cust.name || 'C').charAt(0).toUpperCase();
            document.getElementById('active-cust-avatar').classList.remove('bg-gray-200', 'text-gray-600');
            document.getElementById('active-cust-avatar').classList.add('bg-[#161E54]', 'text-white');
            document.getElementById('active-cust-name').innerText = cust.name;
            document.getElementById('active-cust-phone').innerText = cust.phone + (cust.email ? ' • ' + cust.email : '');
            document.getElementById('active-cust-actions').classList.remove('hidden');

            // Update Cart Display
            document.getElementById('cart-cust-name-text').innerText = cust.name;
            document.getElementById('cart-cust-phone-text').innerText = cust.phone;
            document.getElementById('cart-cust-badge').className = 'text-[10px] bg-emerald-100 text-emerald-800 font-bold px-1.5 py-0.5 rounded';
            document.getElementById('cart-cust-badge').innerText = `${cust.loyalty_points || 0} Points`;

            // Active Prepaid Package Banner
            const pkgBanner = document.getElementById('customer-prepaid-package-banner');
            if (cust.active_packages && cust.active_packages.length > 0) {
                const pkg = cust.active_packages[0];
                document.getElementById('prepaid-pkg-name').innerText = pkg.package_name;
                document.getElementById('prepaid-pkg-sessions').innerText = pkg.remaining_sessions;
                pkgBanner.classList.remove('hidden');
            } else {
                pkgBanner.classList.add('hidden');
            }

            recalculateCart();
        }

        function clearActiveCustomer() {
            activeCustomer = null;
            if (document.getElementById('cust-search-name')) document.getElementById('cust-search-name').value = '';
            if (document.getElementById('cust-search-phone')) document.getElementById('cust-search-phone').value = '';
            document.getElementById('active-cust-avatar').innerText = '?';
            document.getElementById('active-cust-avatar').className = 'w-8 h-8 rounded-full bg-gray-200 text-gray-600 flex items-center justify-center font-bold text-xs';
            document.getElementById('active-cust-name').innerText = 'No Customer Selected';
            document.getElementById('active-cust-phone').innerText = 'Search phone or name above';
            document.getElementById('active-cust-actions').classList.add('hidden');

            document.getElementById('cart-cust-name-text').innerText = 'No Customer Selected';
            document.getElementById('cart-cust-phone-text').innerText = 'Please search phone or register';
            document.getElementById('cart-cust-badge').className = 'text-[10px] bg-amber-100 text-amber-800 font-bold px-1.5 py-0.5 rounded';
            document.getElementById('cart-cust-badge').innerText = 'Required';

            document.getElementById('customer-prepaid-package-banner').classList.add('hidden');
            recalculateCart();
        }

        function openNewCustomerModal(prefill = '') {
            if (prefill.match(/^[0-9+\s\-()]+$/)) {
                document.getElementById('reg-cust-phone').value = prefill;
                document.getElementById('reg-cust-name').value = '';
            } else {
                document.getElementById('reg-cust-name').value = prefill;
                document.getElementById('reg-cust-phone').value = '';
            }
            window.openModal('new-customer-modal');
        }

        async function handleCustomerRegistration(e) {
            e.preventDefault();
            const saveBtn = document.getElementById('btn-save-cust');
            saveBtn.disabled = true;
            saveBtn.innerText = 'Saving...';

            const payload = {
                name: document.getElementById('reg-cust-name').value.trim(),
                phone: document.getElementById('reg-cust-phone').value.trim(),
                email: document.getElementById('reg-cust-email').value.trim(),
                gender: document.getElementById('reg-cust-gender').value,
                notes: document.getElementById('reg-cust-notes').value.trim(),
            };

            try {
                const res = await fetch("{{ route('pos.customers.register') }}", {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': CSRF_TOKEN,
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify(payload)
                });
                const data = await res.json();
                saveBtn.disabled = false;
                saveBtn.innerText = 'Save Customer & Continue →';

                if (data.success && data.customer) {
                    window.closeModal('new-customer-modal');
                    selectCustomer(data.customer);
                    window.showToast(data.message, 'success');
                } else {
                    window.showToast(data.message || 'Registration failed.', 'error');
                }
            } catch (err) {
                saveBtn.disabled = false;
                saveBtn.innerText = 'Save Customer & Continue →';
                window.showToast('Network error while registering customer.', 'error');
            }
        }

        function viewActiveCustomerHistory() {
            if (!activeCustomer) return;
            const body = document.getElementById('history-modal-body');

            const appts = activeCustomer.appointments || [];
            const prevSvcs = activeCustomer.previous_services || [];
            const pkgs = activeCustomer.active_packages || [];

            body.innerHTML = `
                <div class="p-3 bg-gray-50 border border-gray-200 rounded-lg flex items-center justify-between">
                    <div>
                        <div class="font-bold text-sm text-gray-900">${activeCustomer.name}</div>
                        <div class="text-[11px] text-gray-500 font-mono">${activeCustomer.phone} • ${activeCustomer.email || 'No email'}</div>
                    </div>
                    <div class="text-right">
                        <span class="text-xs font-bold text-indigo-700 bg-indigo-50 border border-indigo-200 px-2 py-0.5 rounded font-mono">
                            ${activeCustomer.loyalty_points || 0} Loyalty Points
                        </span>
                    </div>
                </div>

                <!-- Active Prepaid Packages -->
                <div>
                    <h4 class="font-bold text-gray-800 uppercase tracking-wider text-[11px] mb-1.5">Prepaid Treatment Packages</h4>
                    ${pkgs.length === 0 ? '<p class="text-gray-400 italic">No prepaid packages active.</p>' : `
                        <div class="space-y-1.5">
                            ${pkgs.map(p => `
                                <div class="p-2 rounded border border-emerald-200 bg-emerald-50/50 flex items-center justify-between">
                                    <div>
                                        <span class="font-bold text-emerald-950">${p.package_name}</span>
                                        <p class="text-[10px] text-emerald-700 font-mono">${p.remaining_sessions} / ${p.total_sessions} sessions left • Expires: ${p.expires_at}</p>
                                    </div>
                                    <button type="button" onclick="redeemActivePackage(); window.closeModal('customer-history-modal');" class="btn-primary text-xs py-1 px-2">
                                        Redeem Session
                                    </button>
                                </div>
                            `).join('')}
                        </div>
                    `}
                </div>

                <!-- Previous Services -->
                <div>
                    <h4 class="font-bold text-gray-800 uppercase tracking-wider text-[11px] mb-1.5">Recent Services Received</h4>
                    ${prevSvcs.length === 0 ? '<p class="text-gray-400 italic">No past service visits recorded yet.</p>' : `
                        <div class="space-y-1 max-h-32 overflow-y-auto">
                            ${prevSvcs.map(s => `
                                <div class="p-1.5 bg-gray-50 rounded border border-gray-100 flex justify-between text-[11px]">
                                    <span class="font-medium text-gray-800">${s.name} ${s.method ? `(${s.method})` : ''}</span>
                                    <span class="text-gray-400">${s.date} • ${s.stylist || 'Specialist'}</span>
                                </div>
                            `).join('')}
                        </div>
                    `}
                </div>
            `;

            window.openModal('customer-history-modal');
        }

        function focusCustomerSearch() {
            document.getElementById('cust-search-phone').focus();
        }

        // ========================================================
        // 3. STEPS 3 - 6: DYNAMIC SERVICE CONFIGURATION MODAL
        // ========================================================
        async function openServiceConfiguration(serviceId, existingCartItem = null, cartIndex = null) {
            try {
                const res = await fetch(`/pos/services/${serviceId}/configuration`);
                const data = await res.json();

                if (!data.success) {
                    window.showToast('Could not load service details: ' + (data.message || 'Error'), 'error');
                    return;
                }

                currentConfigService = data;
                editingCartIndex = cartIndex;

                // Populate Header
                document.getElementById('cfg-service-name').innerText = data.service.name;
                document.getElementById('cfg-service-desc').innerText = data.service.description || `${data.service.duration_minutes} min treatment`;
                document.getElementById('cfg-service-base-price').innerText = formatMoney(data.service.base_price);

                // 1. Methods
                const methodsContainer = document.getElementById('cfg-methods-list');
                const methodsSection = document.getElementById('cfg-methods-section');

                if (data.methods && data.methods.length > 0) {
                    methodsSection.classList.remove('hidden');
                    selectedMethodId = existingCartItem ? existingCartItem.method_id : data.methods[0].id;
                    methodsContainer.innerHTML = data.methods.map(m => `
                        <div class="method-card p-2.5 rounded-lg border-2 cursor-pointer transition-all ${m.id === selectedMethodId ? 'border-[#161E54] bg-indigo-50/50' : 'border-gray-200 bg-white hover:border-gray-300'}"
                             onclick="selectMethod(${m.id})">
                            <div class="flex items-center justify-between">
                                <span class="font-bold text-gray-900 text-xs">${m.name}</span>
                                <span class="font-mono font-bold text-xs text-[#161E54]">${formatMoney(m.price)}</span>
                            </div>
                            ${m.description ? `<p class="text-[10px] text-gray-400 mt-0.5">${m.description}</p>` : ''}
                        </div>
                    `).join('');
                } else {
                    methodsSection.classList.add('hidden');
                    selectedMethodId = null;
                }

                // 2. Option Groups (Hair Length, Hair Density, etc.)
                const optionsSection = document.getElementById('cfg-options-section');
                optionsSection.innerHTML = '';
                selectedOptionValueIds = existingCartItem ? { ...existingCartItem.option_value_ids } : {};

                if (data.option_groups && data.option_groups.length > 0) {
                    data.option_groups.forEach((group, gIdx) => {
                        const defaultValId = selectedOptionValueIds[group.id] || (group.values[0] ? group.values[0].id : null);
                        if (defaultValId) {
                            selectedOptionValueIds[group.id] = defaultValId;
                        }

                        const groupHtml = `
                            <div>
                                <label class="block text-xs font-bold text-gray-800 uppercase tracking-wider mb-1.5">
                                    2.${gIdx + 1} ${group.name} ${group.is_required ? '<span class="text-rose-500">*</span>' : ''}
                                </label>
                                <div class="grid grid-cols-2 sm:grid-cols-4 gap-2">
                                    ${group.values.map(v => `
                                        <button type="button"
                                                onclick="selectOptionValue(${group.id}, ${v.id})"
                                                id="opt-btn-${group.id}-${v.id}"
                                                class="option-pill p-2 rounded-lg border text-xs text-left transition-all ${selectedOptionValueIds[group.id] === v.id ? 'border-[#161E54] bg-[#161E54] text-white font-bold' : 'border-gray-200 bg-white text-gray-800 hover:bg-gray-50'}">
                                            <span class="block text-xs truncate">${v.name}</span>
                                            <span class="block text-[10px] font-mono opacity-80">${v.price_adjustment > 0 ? '+' + formatMoney(v.price_adjustment) : '+0.00'}</span>
                                        </button>
                                    `).join('')}
                                </div>
                            </div>
                        `;
                        optionsSection.insertAdjacentHTML('beforeend', groupHtml);
                    });
                }

                // 3. Stylists by Name
                const stylistsContainer = document.getElementById('cfg-stylists-list');
                if (data.staff && data.staff.length > 0) {
                    selectedStaffId = existingCartItem ? existingCartItem.staff_id : data.staff[0].id;
                    stylistsContainer.innerHTML = data.staff.map(st => `
                        <div class="stylist-card p-2.5 rounded-lg border-2 cursor-pointer transition-all ${st.id === selectedStaffId ? 'border-[#161E54] bg-indigo-50/50' : 'border-gray-200 bg-white hover:border-gray-300'}"
                             onclick="selectStylist(${st.id})">
                            <div class="flex items-center justify-between">
                                <div class="flex items-center gap-2">
                                    <div class="w-7 h-7 rounded-full text-white flex items-center justify-center font-bold text-xs" style="background-color: ${st.color || '#161E54'}">
                                        ${st.name.charAt(0)}
                                    </div>
                                    <div>
                                        <div class="font-bold text-xs text-gray-900">${st.name}</div>
                                        <div class="text-[10px] text-gray-500">${st.level_name}</div>
                                    </div>
                                </div>
                                <span class="font-mono font-bold text-xs ${st.premium > 0 ? 'text-indigo-700' : 'text-gray-400'}">
                                    ${st.premium > 0 ? '+' + formatMoney(st.premium) : '+0.00'}
                                </span>
                            </div>
                        </div>
                    `).join('');
                } else {
                    stylistsContainer.innerHTML = '<p class="text-xs text-gray-400 col-span-2">No qualified staff found.</p>';
                    selectedStaffId = null;
                }

                // 4. Custom Charges
                currentCustomCharges = existingCartItem && existingCartItem.custom_charges ? [...existingCartItem.custom_charges] : [];
                renderCustomChargesList();

                // 5. Calculate & Refresh Breakdown
                recalculateServiceModalBreakdown();

                // Open Modal
                window.openModal('pos-service-modal');
            } catch (err) {
                window.showToast('Failed to open service configuration: ' + err.message, 'error');
            }
        }

        function selectMethod(methodId) {
            selectedMethodId = methodId;
            document.querySelectorAll('.method-card').forEach(card => {
                card.classList.remove('border-[#161E54]', 'bg-indigo-50/50');
                card.classList.add('border-gray-200', 'bg-white');
            });
            event.currentTarget.classList.add('border-[#161E54]', 'bg-indigo-50/50');
            event.currentTarget.classList.remove('border-gray-200', 'bg-white');
            recalculateServiceModalBreakdown();
        }

        function selectOptionValue(groupId, valueId) {
            selectedOptionValueIds[groupId] = valueId;
            const group = currentConfigService.option_groups.find(g => g.id === groupId);
            if (group) {
                group.values.forEach(v => {
                    const btn = document.getElementById(`opt-btn-${groupId}-${v.id}`);
                    if (btn) {
                        if (v.id === valueId) {
                            btn.className = 'option-pill p-2 rounded-lg border text-xs text-left transition-all border-[#161E54] bg-[#161E54] text-white font-bold';
                        } else {
                            btn.className = 'option-pill p-2 rounded-lg border text-xs text-left transition-all border-gray-200 bg-white text-gray-800 hover:bg-gray-50';
                        }
                    }
                });
            }
            recalculateServiceModalBreakdown();
        }

        function selectStylist(staffId) {
            selectedStaffId = staffId;
            document.querySelectorAll('.stylist-card').forEach(card => {
                card.classList.remove('border-[#161E54]', 'bg-indigo-50/50');
                card.classList.add('border-gray-200', 'bg-white');
            });
            event.currentTarget.classList.add('border-[#161E54]', 'bg-indigo-50/50');
            event.currentTarget.classList.remove('border-gray-200', 'bg-white');
            recalculateServiceModalBreakdown();
        }

        function addCustomCharge() {
            const descInput = document.getElementById('cfg-new-charge-desc');
            const amtInput = document.getElementById('cfg-new-charge-amount');

            const desc = descInput.value.trim();
            const amt = parseFloat(amtInput.value);

            if (!desc) {
                window.showToast('Please enter a charge description (e.g. Extra Colour Product)', 'warning');
                descInput.focus();
                return;
            }

            if (isNaN(amt) || amt < 0) {
                window.showToast('Please enter a valid positive charge amount', 'warning');
                amtInput.focus();
                return;
            }

            currentCustomCharges.push({ description: desc, amount: amt });
            descInput.value = '';
            amtInput.value = '';

            renderCustomChargesList();
            recalculateServiceModalBreakdown();
            window.showToast(`Added charge: ${desc} (+${formatMoney(amt)})`, 'info', 1500);
        }

        function removeCustomCharge(index) {
            currentCustomCharges.splice(index, 1);
            renderCustomChargesList();
            recalculateServiceModalBreakdown();
        }

        function renderCustomChargesList() {
            const list = document.getElementById('cfg-charges-list');
            const totalBadge = document.getElementById('cfg-charges-total-badge');

            if (currentCustomCharges.length === 0) {
                list.innerHTML = '<p class="text-[11px] text-gray-400 italic" id="cfg-charges-empty-text">No additional custom charges added.</p>';
                totalBadge.innerText = '+ ' + formatMoney(0);
                return;
            }

            const total = currentCustomCharges.reduce((acc, c) => acc + c.amount, 0);
            totalBadge.innerText = '+ ' + formatMoney(total);

            list.innerHTML = currentCustomCharges.map((c, idx) => `
                <div class="p-2 rounded bg-white border border-gray-200 flex items-center justify-between text-xs">
                    <div class="flex items-center gap-2">
                        <span class="w-1.5 h-1.5 rounded-full bg-indigo-600"></span>
                        <span class="font-medium text-gray-900">${c.description}</span>
                    </div>
                    <div class="flex items-center gap-2">
                        <span class="font-mono font-bold text-gray-900">+${formatMoney(c.amount)}</span>
                        <button type="button" onclick="removeCustomCharge(${idx})" title="Remove"
                                class="text-gray-400 hover:text-rose-600 font-bold px-1">✕</button>
                    </div>
                </div>
            `).join('');
        }

        function recalculateServiceModalBreakdown() {
            if (!currentConfigService) return;

            // 1. Method Price
            let startingPrice = currentConfigService.service.base_price;
            let methodName = 'Base Service';
            if (selectedMethodId && currentConfigService.methods) {
                const method = currentConfigService.methods.find(m => m.id === selectedMethodId);
                if (method) {
                    startingPrice = method.price;
                    methodName = method.name;
                }
            }

            // 2. Options Adjustment
            let optionsAdjustment = 0;
            if (currentConfigService.option_groups) {
                currentConfigService.option_groups.forEach(g => {
                    const valId = selectedOptionValueIds[g.id];
                    if (valId) {
                        const val = g.values.find(v => v.id === valId);
                        if (val) optionsAdjustment += val.price_adjustment;
                    }
                });
            }

            // 3. Stylist Premium
            let stylistPremium = 0;
            let stylistName = 'Stylist';
            if (selectedStaffId && currentConfigService.staff) {
                const st = currentConfigService.staff.find(s => s.id === selectedStaffId);
                if (st) {
                    stylistPremium = st.premium;
                    stylistName = st.name;
                }
            }

            // 4. Custom Charges
            const customChargesTotal = currentCustomCharges.reduce((acc, c) => acc + c.amount, 0);

            // Final Service Price
            const finalServicePrice = startingPrice + optionsAdjustment + stylistPremium + customChargesTotal;

            // Render Breakdown
            document.getElementById('breakdown-method-price').innerText = formatMoney(startingPrice);
            document.getElementById('breakdown-options-adjustment').innerText = '+ ' + formatMoney(optionsAdjustment);
            document.getElementById('breakdown-stylist-premium').innerText = '+ ' + formatMoney(stylistPremium);
            document.getElementById('breakdown-custom-charges').innerText = '+ ' + formatMoney(customChargesTotal);
            document.getElementById('breakdown-final-price').innerText = formatMoney(finalServicePrice);

            const addBtn = document.getElementById('btn-add-configured-service');
            addBtn.innerText = `Add Configured Service • ${formatMoney(finalServicePrice)}`;
        }

        function confirmServiceAddToCart() {
            if (!currentConfigService) return;

            // Method Details
            let method = null;
            if (selectedMethodId && currentConfigService.methods) {
                method = currentConfigService.methods.find(m => m.id === selectedMethodId);
            }

            // Option Details
            const selectedOptionsList = [];
            if (currentConfigService.option_groups) {
                currentConfigService.option_groups.forEach(g => {
                    const valId = selectedOptionValueIds[g.id];
                    if (valId) {
                        const val = g.values.find(v => v.id === valId);
                        if (val) {
                            selectedOptionsList.push({
                                group_name: g.name,
                                option_name: val.name,
                                value_id: val.id,
                                price_adjustment: val.price_adjustment
                            });
                        }
                    }
                });
            }

            // Stylist Details
            let stylist = null;
            if (selectedStaffId && currentConfigService.staff) {
                stylist = currentConfigService.staff.find(s => s.id === selectedStaffId);
            }

            const startingPrice = method ? method.price : currentConfigService.service.base_price;
            const optionsAdjustment = selectedOptionsList.reduce((acc, o) => acc + o.price_adjustment, 0);
            const stylistPremium = stylist ? stylist.premium : 0;
            const customChargesTotal = currentCustomCharges.reduce((acc, c) => acc + c.amount, 0);
            const finalPrice = startingPrice + optionsAdjustment + stylistPremium + customChargesTotal;

            const cartItem = {
                cart_id: 'cart_svc_' + Date.now() + Math.random().toString(36).substring(2, 5),
                type: 'service',
                service_id: currentConfigService.service.id,
                name: currentConfigService.service.name,
                method_id: selectedMethodId,
                method_name: method ? method.name : null,
                method_price: startingPrice,
                option_value_ids: { ...selectedOptionValueIds },
                selected_options: selectedOptionsList,
                options_adjustment: optionsAdjustment,
                staff_id: selectedStaffId,
                stylist_name: stylist ? stylist.name : 'Salon Specialist',
                stylist_level: stylist ? stylist.level_name : 'Stylist',
                stylist_premium: stylistPremium,
                custom_charges: [...currentCustomCharges],
                custom_charges_total: customChargesTotal,
                unit_price: finalPrice,
                quantity: 1,
                line_total: finalPrice,
            };

            if (editingCartIndex !== null && cart[editingCartIndex]) {
                cart[editingCartIndex] = cartItem;
                editingCartIndex = null;
                window.showToast('Service configuration updated!', 'success');
            } else {
                cart.push(cartItem);
                window.showToast(`Added ${cartItem.name} to cart (${formatMoney(finalPrice)})`, 'success');
            }

            window.closeModal('pos-service-modal');
            renderCart();
        }

        // ========================================================
        // 4. PACKAGES & RETAIL PRODUCTS CART ADDITIONS
        // ========================================================
        function addPackageToCart(pkg) {
            cart.push({
                cart_id: 'cart_pkg_' + Date.now() + Math.random().toString(36).substring(2, 5),
                type: 'package',
                id: pkg.id,
                name: pkg.name,
                package_type: pkg.type,
                included_services: pkg.included_services,
                sessions_count: pkg.sessions_count,
                unit_price: pkg.price,
                quantity: 1,
                line_total: pkg.price,
            });
            window.showToast(`Added package: ${pkg.name}`, 'success');
            renderCart();
        }

        function addProductToCart(prod) {
            const existing = cart.find(i => i.type === 'product' && i.id === prod.id);
            if (existing) {
                if (existing.quantity >= prod.stock) {
                    window.showToast(`Cannot add more. Available stock is ${prod.stock}.`, 'warning');
                    return;
                }
                existing.quantity++;
                existing.line_total = existing.quantity * existing.unit_price;
            } else {
                cart.push({
                    cart_id: 'cart_prd_' + Date.now() + Math.random().toString(36).substring(2, 5),
                    type: 'product',
                    id: prod.id,
                    name: prod.name,
                    sku: prod.sku,
                    unit_price: prod.retail_price,
                    stock: prod.stock,
                    quantity: 1,
                    line_total: prod.retail_price,
                });
            }
            window.showToast(`Added product: ${prod.name}`, 'info', 1500);
            renderCart();
        }

        function redeemActivePackage() {
            if (!activeCustomer || !activeCustomer.active_packages || activeCustomer.active_packages.length === 0) {
                window.showToast('No active prepaid package available for this customer.', 'warning');
                return;
            }
            const pkg = activeCustomer.active_packages[0];

            cart.push({
                cart_id: 'cart_redemp_' + Date.now(),
                type: 'package_redemption',
                customer_package_id: pkg.id,
                name: `Prepaid Session: ${pkg.package_name}`,
                unit_price: 0.00,
                quantity: 1,
                line_total: 0.00,
            });

            window.showToast('Prepaid treatment session redeemed at Rs. 0.00 base charge!', 'success');
            renderCart();
        }

        // ========================================================
        // 5. CART RENDERING & TOTALS
        // ========================================================
        function removeCartItem(index) {
            cart.splice(index, 1);
            renderCart();
        }

        function updateCartQty(index, delta) {
            const item = cart[index];
            if (!item) return;

            if (item.type === 'product' && delta > 0 && item.stock && item.quantity >= item.stock) {
                window.showToast(`Only ${item.stock} in stock for ${item.name}`, 'warning');
                return;
            }

            item.quantity += delta;
            if (item.quantity <= 0) {
                cart.splice(index, 1);
            } else {
                item.line_total = item.quantity * item.unit_price;
            }
            renderCart();
        }

        function clearCart() {
            cart = [];
            renderCart();
        }

        function renderCart() {
            const list = document.getElementById('cart-items-list');
            const empty = document.getElementById('cart-empty-state');
            const countBadge = document.getElementById('cart-items-count');

            if (cart.length === 0) {
                if (empty) empty.classList.remove('hidden');
                if (list) list.innerHTML = '';
                if (countBadge) countBadge.innerText = '0';
                updateTotals(0, 0, 0, 0, 0);
                updateSessionHeaderUI();
                return;
            }

            if (empty) empty.classList.add('hidden');
            if (countBadge) countBadge.innerText = cart.reduce((acc, i) => acc + i.quantity, 0);

            list.innerHTML = cart.map((item, idx) => {
                if (item.type === 'service') {
                    return `
                        <div class="p-3 rounded-lg border border-gray-200 bg-gray-50 flex flex-col gap-2">
                            <div class="flex items-start justify-between gap-2">
                                <div>
                                    <span class="font-bold text-gray-900 block text-xs">${item.name}</span>
                                    ${item.method_name ? `<span class="text-[11px] text-[#161E54] font-semibold block">• Method: ${item.method_name} (${formatMoney(item.method_price)})</span>` : ''}
                                    ${item.selected_options && item.selected_options.length > 0 ? `
                                        <div class="text-[10px] text-gray-600 space-y-0.5">
                                            ${item.selected_options.map(o => `<span>• ${o.group_name}: ${o.option_name} (+${formatMoney(o.price_adjustment)})</span>`).join('<br>')}
                                        </div>
                                    ` : ''}
                                    <span class="text-[10px] text-purple-700 block font-medium mt-0.5">• Stylist: ${item.stylist_name} (${item.stylist_level || 'Stylist'} +${formatMoney(item.stylist_premium || 0)})</span>
                                    ${item.custom_charges && item.custom_charges.length > 0 ? `
                                        <div class="mt-1 p-1.5 rounded bg-indigo-50/70 border border-indigo-100 text-[10px] text-indigo-950">
                                            <strong class="text-indigo-900 block">Custom Charges:</strong>
                                            ${item.custom_charges.map(c => `<div>+ ${c.description}: ${formatMoney(c.amount)}</div>`).join('')}
                                        </div>
                                    ` : ''}
                                </div>
                                <button type="button" onclick="removeCartItem(${idx})" class="text-gray-400 hover:text-rose-600 text-xs font-bold p-1">✕</button>
                            </div>
                            <div class="flex items-center justify-between pt-2 border-t border-gray-200">
                                <button type="button" onclick="openServiceConfiguration(${item.service_id || item.id}, ${JSON.stringify(item).replace(/"/g, '&quot;')}, ${idx})"
                                        class="text-[11px] text-[#161E54] font-semibold hover:underline flex items-center gap-1">
                                    ✏️ Edit Configuration
                                </button>
                                <span class="font-bold font-mono text-gray-900 text-xs">${formatMoney(item.line_total)}</span>
                            </div>
                        </div>
                    `;
                } else if (item.type === 'package') {
                    return `
                        <div class="p-3 rounded-lg border border-emerald-200 bg-emerald-50/40 flex flex-col gap-1.5">
                            <div class="flex items-start justify-between gap-2">
                                <div>
                                    <span class="text-[10px] font-bold uppercase tracking-wider text-emerald-800 bg-emerald-100 px-1.5 py-0.2 rounded">Package</span>
                                    <span class="font-bold text-gray-900 block text-xs mt-0.5">${item.name}</span>
                                    <span class="text-[10px] text-gray-500">${item.included_services || 'Bundle Services'}</span>
                                </div>
                                <button type="button" onclick="removeCartItem(${idx})" class="text-gray-400 hover:text-rose-600 text-xs font-bold p-1">✕</button>
                            </div>
                            <div class="flex items-center justify-between pt-1 border-t border-emerald-100">
                                <span class="text-[11px] text-gray-500">Qty: ${item.quantity}</span>
                                <span class="font-bold font-mono text-gray-900 text-xs">${formatMoney(item.line_total)}</span>
                            </div>
                        </div>
                    `;
                } else if (item.type === 'package_redemption') {
                    return `
                        <div class="p-3 rounded-lg border border-purple-200 bg-purple-50/40 flex items-center justify-between">
                            <div>
                                <span class="text-[10px] font-bold uppercase tracking-wider text-purple-800 bg-purple-100 px-1.5 py-0.2 rounded">Redemption</span>
                                <span class="font-bold text-gray-900 block text-xs mt-0.5">${item.name}</span>
                                <span class="text-[10px] text-purple-700 font-mono">Deducted from Client Prepaid Package</span>
                            </div>
                            <div class="flex items-center gap-2">
                                <span class="font-bold font-mono text-emerald-700 text-xs">${formatMoney(0)}</span>
                                <button type="button" onclick="removeCartItem(${idx})" class="text-gray-400 hover:text-rose-600 text-xs font-bold p-1">✕</button>
                            </div>
                        </div>
                    `;
                } else if (item.type === 'rental') {
                    const days = item.rental_metadata?.total_days || 1;
                    const due = item.rental_metadata?.due_date || '';
                    return `
                        <div class="p-3 rounded-lg border border-amber-300 bg-amber-50/50 flex flex-col gap-1.5">
                            <div class="flex items-start justify-between gap-2">
                                <div>
                                    <span class="text-[10px] font-bold uppercase tracking-wider text-amber-800 bg-amber-100 px-1.5 py-0.2 rounded">Rental Product</span>
                                    <span class="font-bold text-gray-900 block text-xs mt-0.5">${item.name}</span>
                                    <span class="text-[10px] text-gray-600 font-mono">${days} day(s) • Return due: ${due}</span>
                                </div>
                                <button type="button" onclick="removeCartItem(${idx})" class="text-gray-400 hover:text-rose-600 text-xs font-bold p-1">✕</button>
                            </div>
                            <div class="flex items-center justify-between pt-1 border-t border-amber-200">
                                <span class="text-[10px] text-amber-800 font-semibold">Physical Return Required</span>
                                <span class="font-bold font-mono text-gray-900 text-xs">${formatMoney(item.line_total)}</span>
                            </div>
                        </div>
                    `;
                } else {
                    return `
                        <div class="p-2.5 rounded-lg border border-gray-200 bg-white flex flex-col gap-1.5">
                            <div class="flex items-start justify-between gap-2">
                                <div>
                                    <span class="font-bold text-gray-900 block text-xs">${item.name}</span>
                                    <span class="text-[10px] text-gray-400 font-mono">${item.sku || 'Retail Product'} • ${formatMoney(item.unit_price)} each</span>
                                </div>
                                <button type="button" onclick="removeCartItem(${idx})" class="text-gray-400 hover:text-rose-600 text-xs font-bold p-1">✕</button>
                            </div>
                            <div class="flex items-center justify-between pt-1 border-t border-gray-100">
                                <div class="flex items-center gap-1.5 bg-gray-50 border border-gray-200 rounded px-1.5 py-0.5">
                                    <button type="button" onclick="updateCartQty(${idx}, -1)" class="text-gray-500 font-bold px-1 hover:text-[#161E54]">-</button>
                                    <span class="font-mono font-bold text-gray-900 text-xs w-4 text-center">${item.quantity}</span>
                                    <button type="button" onclick="updateCartQty(${idx}, 1)" class="text-gray-500 font-bold px-1 hover:text-[#161E54]">+</button>
                                </div>
                                <span class="font-bold font-mono text-gray-900 text-xs">${formatMoney(item.line_total)}</span>
                            </div>
                        </div>
                    `;
                }
            }).join('');

            recalculateCart();
            updateSessionHeaderUI();
            if (!isHydratingSession) {
                triggerDebouncedAutoSave();
            }
        }

        function recalculateCart() {
            let itemTotal = 0;
            let customChargesTotal = 0;

            cart.forEach(item => {
                const lineTotal = Number(item.line_total) || (Number(item.unit_price || 0) * Number(item.quantity || 1)) || 0;
                itemTotal += lineTotal;
                if (item.custom_charges_total) {
                    customChargesTotal += Number(item.custom_charges_total);
                }
            });

            // Discount
            const discountSelect = document.getElementById('pos-discount-select');
            let discountVal = 0;
            if (discountSelect) {
                const val = discountSelect.value;
                if (val === '5') discountVal = itemTotal * 0.05;
                else if (val === '10') discountVal = itemTotal * 0.10;
                else if (val === '20') discountVal = itemTotal * 0.20;
                else if (val === 'fixed_500') discountVal = Math.min(500, itemTotal);
            }

            const afterDiscount = Math.max(0, itemTotal - discountVal);
            let subtotal = 0;
            let tax = 0;
            let total = 0;

            if (COMPANY_TAX_INCLUSIVE) {
                tax = COMPANY_TAX_RATE > 0 ? (afterDiscount - (afterDiscount / (1 + (COMPANY_TAX_RATE / 100)))) : 0;
                subtotal = afterDiscount - tax;
                total = afterDiscount;
            } else {
                tax = COMPANY_TAX_RATE > 0 ? (afterDiscount * (COMPANY_TAX_RATE / 100)) : 0;
                subtotal = afterDiscount;
                total = afterDiscount + tax;
            }

            updateTotals(subtotal, customChargesTotal, discountVal, tax, total);
        }

        function updateTotals(subtotal, chargesTotal, discount, tax, total) {
            document.getElementById('cart-subtotal').innerText = formatMoney(subtotal);
            document.getElementById('cart-charges-total').innerText = '+' + formatMoney(chargesTotal);
            document.getElementById('cart-discount-val').innerText = '-' + formatMoney(discount);
            document.getElementById('cart-tax').innerText = formatMoney(tax);
            document.getElementById('cart-grand-total').innerText = formatMoney(total);
            document.getElementById('btn-total-label').innerText = formatMoney(total);
            document.getElementById('modal-checkout-amount').innerText = formatMoney(total);
        }

        // ========================================================
        // 6. CHECKOUT & TENDER PROCESSING
        // ========================================================
        function openCheckoutModal() {
            if (!CONFIGURED_PAYMENT_METHODS || CONFIGURED_PAYMENT_METHODS.length === 0) {
                window.showToast('No payment methods are configured for this company. Please configure payment methods in Finance Settings before checkout.', 'error');
                return;
            }
            if (!activeCustomer) {
                window.showToast('Please identify a customer before checkout (Step 1).', 'warning');
                focusCustomerSearch();
                return;
            }
            if (cart.length === 0) {
                window.showToast('Your shopping cart is empty.', 'warning');
                return;
            }

            document.getElementById('modal-checkout-client-name').innerText = `Client: ${activeCustomer.name} (${activeCustomer.phone})`;
            const defaultMethod = CONFIGURED_PAYMENT_METHODS.includes('Cash') ? 'Cash' : CONFIGURED_PAYMENT_METHODS[0];
            selectPaymentMethod(defaultMethod, document.querySelector('.payment-method-btn'));
            window.openModal('pos-checkout-modal');
        }

        function selectPaymentMethod(method, btn) {
            selectedPaymentMethod = method;
            document.querySelectorAll('.payment-method-btn').forEach(b => {
                b.classList.remove('border-2', 'border-[#161E54]', 'bg-indigo-50/50', 'text-[#161E54]', 'font-bold');
                b.classList.add('border', 'border-gray-200', 'text-gray-700', 'font-medium');
            });
            if (btn) {
                btn.classList.add('border-2', 'border-[#161E54]', 'bg-indigo-50/50', 'text-[#161E54]', 'font-bold');
                btn.classList.remove('border', 'border-gray-200', 'text-gray-700', 'font-medium');
            }

            const cashBox = document.getElementById('cash-tender-calculator');
            const splitBox = document.getElementById('split-tender-calculator');

            cashBox.classList.add('hidden');
            splitBox.classList.add('hidden');

            if (method === 'Cash') {
                cashBox.classList.remove('hidden');
                document.getElementById('cash-received-input').focus();
            } else if (method === 'Split') {
                splitBox.classList.remove('hidden');
                document.getElementById('split-card-amount').focus();
            }
        }

        function calculateChange() {
            const input = parseFloat(document.getElementById('cash-received-input').value) || 0;
            const subtotal = cart.reduce((acc, i) => acc + i.line_total, 0);
            const discountSelect = document.getElementById('pos-discount-select');
            let discountVal = 0;
            if (discountSelect) {
                const val = discountSelect.value;
                if (val === '5') discountVal = subtotal * 0.05;
                else if (val === '10') discountVal = subtotal * 0.10;
                else if (val === '20') discountVal = subtotal * 0.20;
                else if (val === 'fixed_500') discountVal = Math.min(500, subtotal);
            }
            const total = (subtotal - discountVal) * 1.10;
            const change = Math.max(0, input - total);
            document.getElementById('cash-change-due').innerText = formatMoney(change);
        }

        function calculateSplit() {
            const cardAmt = parseFloat(document.getElementById('split-card-amount').value) || 0;
            const subtotal = cart.reduce((acc, i) => acc + i.line_total, 0);
            const discountSelect = document.getElementById('pos-discount-select');
            let discountVal = 0;
            if (discountSelect) {
                const val = discountSelect.value;
                if (val === '5') discountVal = subtotal * 0.05;
                else if (val === '10') discountVal = subtotal * 0.10;
                else if (val === '20') discountVal = subtotal * 0.20;
                else if (val === 'fixed_500') discountVal = Math.min(500, subtotal);
            }
            const total = (subtotal - discountVal) * 1.10;
            const cashRemaining = Math.max(0, total - cardAmt);
            document.getElementById('split-cash-amount').innerText = formatMoney(cashRemaining);
        }

        async function submitCompleteCheckout() {
            const checkoutBtn = document.getElementById('btn-complete-sale');
            checkoutBtn.disabled = true;
            checkoutBtn.innerText = 'Processing Payment & Generating Invoice...';

            const subtotal = cart.reduce((acc, i) => acc + i.line_total, 0);
            const discountSelect = document.getElementById('pos-discount-select');
            let discountVal = 0;
            if (discountSelect) {
                const val = discountSelect.value;
                if (val === '5') discountVal = subtotal * 0.05;
                else if (val === '10') discountVal = subtotal * 0.10;
                else if (val === '20') discountVal = subtotal * 0.20;
                else if (val === 'fixed_500') discountVal = Math.min(500, subtotal);
            }

            const staffSelect = document.getElementById('checkout-staff-select');
            const staffId = staffSelect ? parseInt(staffSelect.value) : null;
            const notes = document.getElementById('checkout-notes').value.trim();

            const itemsPayload = cart.map(item => {
                if (item.type === 'service') {
                    const optVals = [];
                    if (item.option_value_ids) {
                        Object.values(item.option_value_ids).forEach(v => {
                            if (v) optVals.push(v);
                        });
                    }
                    return {
                        type: 'service',
                        id: item.service_id,
                        quantity: 1,
                        method_id: item.method_id,
                        option_value_ids: optVals,
                        staff_id: item.staff_id || staffId,
                        custom_charges: item.custom_charges || [],
                    };
                } else if (item.type === 'package') {
                    return {
                        type: 'package',
                        id: item.id,
                        quantity: 1,
                    };
                } else if (item.type === 'package_redemption') {
                    return {
                        type: 'package_redemption',
                        id: item.customer_package_id,
                        quantity: 1,
                    };
                } else {
                    return {
                        type: 'product',
                        id: item.id,
                        quantity: item.quantity,
                    };
                }
            });

            const tendersPayload = [];
            const afterDiscount = Math.max(0, subtotal - discountVal);
            const total = afterDiscount * 1.10;

            // If active operational session exists, finalize via Stage B session payment
            if (currentSessionId) {
                try {
                    const tenderMethod = (selectedPaymentMethod.toLowerCase() === 'card') ? 'Card' : 'Cash';
                    const cashRcvd = (tenderMethod === 'Cash') ? (parseFloat(document.getElementById('cash-received-input').value) || total) : total;

                    const payPayload = {
                        payment_method: tenderMethod,
                        paid_amount: cashRcvd,
                        transaction_reference: (tenderMethod === 'Card') ? 'POS-CARD-TERMINAL' : null,
                    };

                    const res = await fetch(`/pos/sessions/${currentSessionId}/pay`, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': CSRF_TOKEN,
                            'Accept': 'application/json'
                        },
                        body: JSON.stringify(payPayload)
                    });

                    const data = await res.json();
                    checkoutBtn.disabled = false;
                    checkoutBtn.innerText = 'Complete Sale & Generate Invoice →';

                    if (data.success && data.sale) {
                        window.closeModal('pos-checkout-modal');
                        window.showToast(`Payment successful! Invoice ${data.sale.invoice_number} generated.`, 'success');
                        populateAndShowReceipt(data.sale);
                        startNewSession();
                        fetchActiveSessions();
                        return;
                    } else {
                        window.showToast(data.message || 'Payment failed.', 'error');
                        return;
                    }
                } catch (err) {
                    checkoutBtn.disabled = false;
                    checkoutBtn.innerText = 'Complete Sale & Generate Invoice →';
                    window.showToast('Network error during checkout: ' + err.message, 'error');
                    return;
                }
            }

            if (selectedPaymentMethod === 'Cash') {
                const cashRcvd = parseFloat(document.getElementById('cash-received-input').value) || total;
                tendersPayload.push({ method: 'Cash', amount: total, tender_amount: cashRcvd });
            } else if (selectedPaymentMethod === 'Split') {
                const cardAmt = parseFloat(document.getElementById('split-card-amount').value) || 0;
                const cashAmt = Math.max(0, total - cardAmt);
                tendersPayload.push({ method: 'Card', amount: cardAmt });
                tendersPayload.push({ method: 'Cash', amount: cashAmt });
            } else {
                tendersPayload.push({ method: selectedPaymentMethod, amount: total });
            }

            const payload = {
                customer_id: activeCustomer ? activeCustomer.id : null,
                items: itemsPayload,
                discount_amount: discountVal,
                tax_rate: COMPANY_TAX_RATE,
                payment_method: selectedPaymentMethod,
                paid_amount: total,
                tenders: tendersPayload,
                notes: notes,
            };

            try {
                const res = await fetch("{{ route('pos.checkout') }}", {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': CSRF_TOKEN,
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify(payload)
                });
                const data = await res.json();
                checkoutBtn.disabled = false;
                checkoutBtn.innerText = 'Complete Sale & Generate Invoice →';

                if (data.success && data.sale) {
                    window.closeModal('pos-checkout-modal');
                    window.showToast(`Invoice ${data.sale.invoice_number} created successfully!`, 'success');
                    populateAndShowReceipt(data.sale);
                } else {
                    window.showToast(data.message || 'Checkout failed.', 'error');
                }
            } catch (err) {
                checkoutBtn.disabled = false;
                checkoutBtn.innerText = 'Complete Sale & Generate Invoice →';
                window.showToast('Network error during checkout: ' + err.message, 'error');
            }
        }

        // ========================================================
        // 7. PRINTABLE INVOICE & RECEIPT MODAL
        // ========================================================
        function populateAndShowReceipt(sale) {
            document.getElementById('receipt-invoice-no').innerText = sale.invoice_number;
            document.getElementById('receipt-date-time').innerText = sale.sale_date || new Date().toLocaleString();
            document.getElementById('receipt-customer-name').innerText = activeCustomer ? activeCustomer.name : 'Walk-in Client';

            const staffSelect = document.getElementById('checkout-staff-select');
            document.getElementById('receipt-staff-name').innerText = staffSelect.options[staffSelect.selectedIndex].text.split('(')[0].trim();
            document.getElementById('receipt-tender-type').innerText = selectedPaymentMethod;

            document.getElementById('receipt-subtotal').innerText = formatMoney(sale.subtotal);
            document.getElementById('receipt-discount').innerText = '-' + formatMoney(sale.discount_amount);
            document.getElementById('receipt-tax').innerText = formatMoney(sale.tax_amount);
            document.getElementById('receipt-grand-total').innerText = formatMoney(sale.total_amount);

            // Change row
            const changeDue = document.getElementById('cash-change-due').innerText;
            if (selectedPaymentMethod === 'Cash' && changeDue !== formatMoney(0)) {
                document.getElementById('receipt-change-row').classList.remove('hidden');
                document.getElementById('receipt-change-val').innerText = changeDue;
            } else {
                document.getElementById('receipt-change-row').classList.add('hidden');
            }

            // Itemized table with options & custom charges
            const itemsContainer = document.getElementById('receipt-items-container');
            itemsContainer.innerHTML = sale.items.map(item => `
                <div class="space-y-0.5">
                    <div class="flex justify-between font-bold text-gray-900">
                        <span>${item.quantity}x ${item.name}</span>
                        <span>${formatMoney(item.total_amount)}</span>
                    </div>
                    ${item.method_name ? `<div class="text-[10px] text-gray-500 pl-2">• Method: ${item.method_name}</div>` : ''}
                    ${item.options && item.options.length > 0 ? `
                        <div class="text-[10px] text-gray-500 pl-2">
                            ${item.options.map(o => `• ${o.group}: ${o.option} (+${formatMoney(o.adjustment)})`).join('<br>')}
                        </div>
                    ` : ''}
                    ${item.stylist_name ? `<div class="text-[10px] text-purple-700 pl-2 font-medium">• Stylist: ${item.stylist_name}</div>` : ''}
                    ${item.charges && item.charges.length > 0 ? `
                        <div class="text-[10px] text-indigo-700 pl-2">
                            ${item.charges.map(c => `• Charge: ${c.description} (+${formatMoney(c.amount)})`).join('<br>')}
                        </div>
                    ` : ''}
                </div>
            `).join('');

            window.openModal('pos-receipt-modal');
        }

        function printReceiptTicket() {
            window.print();
        }

        function finishSaleAndReset() {
            window.closeModal('pos-receipt-modal');
            clearCart();
            clearActiveCustomer();
            document.getElementById('cust-search-name').value = '';
            document.getElementById('cust-search-phone').value = '';
            window.showToast('POS Terminal reset for next client.', 'info');
        }

        // ========================================================
        // 8. PARKED TICKETS WORKFLOW (DATABASE-BACKED)
        // ========================================================
        async function fetchParkedTickets() {
            try {
                const res = await fetch("{{ route('pos.parked.list') }}");
                if (res.ok) {
                    const data = await res.json();
                    if (data.success) {
                        parkedSales = data.tickets || [];
                        updateParkedBadge();
                    }
                }
            } catch (err) {
                console.error('Failed to fetch parked tickets:', err);
            }
        }

        async function parkCurrentSale() {
            if (cart.length === 0) return;

            const parkBtn = document.getElementById('park-sale-btn');
            if (parkBtn) {
                parkBtn.disabled = true;
                parkBtn.innerHTML = '<span>⏳ Parking...</span>';
            }

            let subtotal = 0;
            cart.forEach(item => {
                subtotal += (item.line_total || 0);
            });

            const discountSelect = document.getElementById('pos-discount-select');
            let discountVal = 0;
            if (discountSelect) {
                const val = discountSelect.value;
                if (val === '5') discountVal = subtotal * 0.05;
                else if (val === '10') discountVal = subtotal * 0.10;
                else if (val === '20') discountVal = subtotal * 0.20;
                else if (val === 'fixed_500') discountVal = Math.min(500, subtotal);
            }

            const afterDiscount = Math.max(0, subtotal - discountVal);
            const tax = afterDiscount * (COMPANY_TAX_RATE / 100);
            const total = afterDiscount + tax;

            const payload = {
                customer_id: activeCustomer ? activeCustomer.id : null,
                customer: activeCustomer,
                items: cart,
                subtotal: subtotal,
                discount_amount: discountVal,
                tax_amount: tax,
                total_amount: total,
                notes: `Parked at ${new Date().toLocaleTimeString()}`,
            };

            try {
                const res = await fetch("{{ route('pos.park') }}", {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': CSRF_TOKEN,
                    },
                    body: JSON.stringify(payload),
                });

                const data = await res.json();

                if (res.ok && data.success) {
                    clearCart();
                    clearActiveCustomer();
                    await fetchParkedTickets();
                    window.showToast(data.message, 'success');
                } else {
                    window.showToast(data.message || 'Failed to park ticket. Please try again.', 'error');
                    if (parkBtn) {
                        parkBtn.disabled = false;
                        parkBtn.innerHTML = '<span>⏸️ Park Ticket</span>';
                    }
                }
            } catch (err) {
                console.error('Error parking sale:', err);
                window.showToast('Network error while parking ticket.', 'error');
                if (parkBtn) {
                    parkBtn.disabled = false;
                    parkBtn.innerHTML = '<span>⏸️ Park Ticket</span>';
                }
            }
        }

        function updateParkedBadge() {
            const badge = document.getElementById('parked-count-badge');
            if (!badge) return;
            if (parkedSales.length > 0) {
                badge.innerText = parkedSales.length;
                badge.classList.remove('hidden');
            } else {
                badge.classList.add('hidden');
            }
        }

        async function openParkedSalesModal() {
            await fetchParkedTickets();
            const list = document.getElementById('parked-tickets-list');
            if (parkedSales.length === 0) {
                list.innerHTML = '<div class="py-8 text-center text-gray-400"><div class="w-10 h-10 mx-auto mb-2 rounded-full bg-gray-100 flex items-center justify-center text-gray-400">⏸️</div><p class="font-medium text-gray-600">No parked tickets</p><p class="text-[11px] mt-0.5">Tickets parked from the cart will appear here.</p></div>';
            } else {
                list.innerHTML = parkedSales.map((t) => `
                    <div class="p-3 bg-white border border-gray-200 rounded-lg hover:border-gray-300 transition-colors shadow-2xs">
                        <div class="flex items-start justify-between gap-2 mb-1.5">
                            <div>
                                <span class="font-mono font-bold text-xs bg-amber-50 text-amber-900 border border-amber-200 px-2 py-0.5 rounded">
                                    ${t.invoice_number}
                                </span>
                                <span class="ml-2 font-bold text-gray-900">${t.customer_name}</span>
                                ${t.customer_phone ? `<span class="text-[11px] text-gray-400 ml-1">(${t.customer_phone})</span>` : ''}
                            </div>
                            <span class="font-mono font-bold text-navy text-sm">
                                ${t.total_formatted}
                            </span>
                        </div>
                        <div class="text-[11px] text-gray-500 mb-2.5">
                            <span>🛒 ${t.items_count} items: <strong class="text-gray-700">${t.items_summary}</strong></span>
                            <div class="text-[10px] text-gray-400 mt-0.5">
                                Parked at: <span class="font-mono">${t.parked_time}</span> • Cashier: ${t.cashier_name}
                            </div>
                        </div>
                        <div class="flex items-center justify-end gap-2 pt-2 border-t border-gray-100">
                            <button type="button" onclick="cancelParkedSale(${t.id}, '${t.invoice_number}')" class="px-2.5 py-1 text-[11px] font-semibold text-rose-700 hover:text-rose-800 border border-rose-200 hover:bg-rose-50 rounded transition-colors">
                                Cancel Ticket
                            </button>
                            <button type="button" onclick="resumeParkedSale(${t.id})" class="btn-primary text-xs px-3 py-1">
                                Resume Cart →
                            </button>
                        </div>
                    </div>
                `).join('');
            }
            window.openModal('pos-parked-modal');
        }

        async function resumeParkedSale(saleId) {
            if (cart.length > 0) {
                if (!confirm('Resuming this parked ticket will overwrite the current cart. Would you like to continue?')) {
                    return;
                }
            }

            try {
                const res = await fetch(`/pos/parked-tickets/${saleId}/resume`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': CSRF_TOKEN,
                    },
                });

                const data = await res.json();

                if (res.ok && data.success) {
                    cart = data.items || [];
                    if (data.customer) {
                        selectCustomer(data.customer);
                    } else {
                        clearActiveCustomer();
                    }
                    renderCart();
                    await fetchParkedTickets();
                    window.closeModal('pos-parked-modal');
                    window.showToast(data.message, 'success');
                } else {
                    window.showToast(data.message || 'Unable to resume ticket.', 'error');
                }
            } catch (err) {
                console.error('Error resuming parked ticket:', err);
                window.showToast('Network error while resuming parked ticket.', 'error');
            }
        }

        async function cancelParkedSale(saleId, invoiceNum) {
            if (!confirm(`Are you sure you want to cancel and discard parked ticket ${invoiceNum}?`)) {
                return;
            }

            try {
                const res = await fetch(`/pos/parked-tickets/${saleId}`, {
                    method: 'DELETE',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': CSRF_TOKEN,
                    },
                });

                const data = await res.json();

                if (res.ok && data.success) {
                    await fetchParkedTickets();
                    openParkedSalesModal();
                    window.showToast(data.message, 'info');
                } else {
                    window.showToast(data.message || 'Unable to cancel parked ticket.', 'error');
                }
            } catch (err) {
                console.error('Error cancelling parked ticket:', err);
                window.showToast('Network error while cancelling ticket.', 'error');
            }
        }

        // ========================================================
        // 9. MULTI-CUSTOMER OPERATIONAL SESSIONS & AUTO-SAVE ENGINE
        // ========================================================
        let activeRentalProduct = null;

        function setAutoSaveStatus(state, message) {
            const badge = document.getElementById('autosave-status-badge');
            const dot = document.getElementById('autosave-dot');
            const text = document.getElementById('autosave-text');
            if (!badge || !dot || !text) return;

            if (state === 'saving') {
                dot.className = 'w-2 h-2 rounded-full bg-amber-500 animate-ping';
                text.innerText = message || 'Saving to Server...';
                badge.className = 'flex items-center gap-1.5 text-[11px] font-semibold text-amber-800 bg-amber-50 px-2.5 py-1 rounded-full border border-amber-200';
            } else if (state === 'saved') {
                dot.className = 'w-2 h-2 rounded-full bg-emerald-500';
                text.innerText = message || 'All Changes Saved';
                badge.className = 'flex items-center gap-1.5 text-[11px] font-semibold text-emerald-700 bg-emerald-50 px-2.5 py-1 rounded-full border border-emerald-200';
            } else if (state === 'failed') {
                dot.className = 'w-2 h-2 rounded-full bg-rose-500';
                text.innerText = message || 'Save Failed (Retry)';
                badge.className = 'flex items-center gap-1.5 text-[11px] font-semibold text-rose-700 bg-rose-50 px-2.5 py-1 rounded-full border border-rose-200 cursor-pointer';
                badge.onclick = () => executeAutoSave();
            } else if (state === 'unsaved') {
                dot.className = 'w-2 h-2 rounded-full bg-amber-400';
                text.innerText = message || 'Unsaved Changes';
                badge.className = 'flex items-center gap-1.5 text-[11px] font-semibold text-amber-700 bg-amber-50/50 px-2.5 py-1 rounded-full border border-amber-100';
            }
        }

        function triggerDebouncedAutoSave() {
            isDirty = true;
            setAutoSaveStatus('unsaved', 'Unsaved Changes (Syncing...)');
            if (autoSaveTimer) clearTimeout(autoSaveTimer);
            autoSaveTimer = setTimeout(executeAutoSave, AUTOSAVE_DELAY_MS);
        }

        async function executeAutoSave() {
            if (isAutoSaving || isHydratingSession) return;
            // Only save if we have either a customer or items in cart
            if (!activeCustomer && cart.length === 0) {
                setAutoSaveStatus('saved', 'Empty Session Ready');
                return;
            }

            isAutoSaving = true;
            setAutoSaveStatus('saving', 'Saving...');

            const discountSelect = document.getElementById('pos-discount-select');
            let discountVal = 0;
            const subtotal = cart.reduce((acc, i) => acc + (Number(i.line_total) || (Number(i.unit_price || 0) * Number(i.quantity || 1)) || 0), 0);
            if (discountSelect) {
                const val = discountSelect.value;
                if (val === '5') discountVal = subtotal * 0.05;
                else if (val === '10') discountVal = subtotal * 0.10;
                else if (val === '20') discountVal = subtotal * 0.20;
                else if (val === 'fixed_500') discountVal = Math.min(500, subtotal);
            }

            const itemsPayload = cart.map(item => {
                const optVals = [];
                if (item.option_value_ids) {
                    if (Array.isArray(item.option_value_ids)) {
                        optVals.push(...item.option_value_ids.filter(Boolean));
                    } else {
                        Object.values(item.option_value_ids).forEach(v => {
                            if (v) optVals.push(v);
                        });
                    }
                }

                return {
                    id: item.session_item_id || null, // PosSessionItem DB primary key
                    session_item_id: item.session_item_id || null,
                    item_id: item.service_id || item.product_id || item.package_id || item.id,
                    service_id: item.service_id || (item.type === 'service' ? item.id : null),
                    product_id: item.product_id || ((item.type === 'product' || item.type === 'rental') ? item.id : null),
                    package_id: item.package_id || (item.type === 'package' ? item.id : null),
                    type: item.type,
                    item_type: item.type,
                    name: item.name,
                    unit_price: Number(item.unit_price) || 0,
                    quantity: Number(item.quantity) || 1,
                    method_id: item.method_id || null,
                    method_name: item.method_name || null,
                    option_value_ids: optVals,
                    staff_id: item.staff_id || null,
                    scheduled_start_at: item.scheduled_start_at || null,
                    custom_charges: item.custom_charges || [],
                    rental_metadata: item.rental_metadata || {},
                };
            });

            const payload = {
                session_id: currentSessionId,
                customer_id: activeCustomer ? activeCustomer.id : null,
                lock_version: currentSessionLockVersion,
                discount_amount: discountVal,
                notes: `Auto-saved at ${new Date().toLocaleTimeString()}`,
                items: itemsPayload,
            };

            try {
                const res = await fetch("{{ route('pos.sessions.autosave') }}", {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': CSRF_TOKEN,
                    },
                    body: JSON.stringify(payload),
                });

                const data = await res.json();
                isAutoSaving = false;

                if (res.status === 409) {
                    setAutoSaveStatus('failed', 'Conflict Detected');
                    window.showToast('Session was modified on another terminal. Reloading latest updates...', 'warning');
                    if (currentSessionId) switchSession(currentSessionId, true);
                    return;
                }

                if (res.ok && data.success && data.session) {
                    currentSessionId = data.session.id;
                    currentSessionNumber = data.session.session_number;
                    currentSessionLockVersion = data.session.lock_version;
                    currentSessionStatus = data.session.status;

                    // Synchronize session_item_id on cart items from server response
                    if (data.session.items && Array.isArray(data.session.items)) {
                        data.session.items.forEach((srvItem, idx) => {
                            if (cart[idx]) {
                                cart[idx].session_item_id = srvItem.id;
                            }
                        });
                    }

                    isDirty = false;
                    setAutoSaveStatus('saved', 'All Changes Saved');
                    updateSessionHeaderUI();
                    fetchActiveSessions();
                } else {
                    setAutoSaveStatus('failed', 'Save Failed');
                    console.error('AutoSave failed:', data.message);
                }
            } catch (err) {
                isAutoSaving = false;
                setAutoSaveStatus('failed', 'Network Offline');
                console.error('AutoSave network error:', err);
            }
        }

        async function fetchActiveSessions() {
            try {
                const res = await fetch("{{ route('pos.sessions.active') }}");
                if (res.ok) {
                    const data = await res.json();
                    if (data.success) {
                        activeSessions = data.sessions || [];
                        renderActiveSessionsCarousel();
                    }
                }
            } catch (err) {
                console.error('Failed to fetch active customer sessions:', err);
            }
        }

        function renderActiveSessionsCarousel() {
            const container = document.getElementById('open-sessions-carousel');
            const countBadge = document.getElementById('active-sessions-count');
            if (!container) return;

            if (countBadge) {
                countBadge.innerText = `${activeSessions.length} Active`;
            }

            if (activeSessions.length === 0) {
                container.innerHTML = `
                    <div class="text-xs text-gray-400 py-1 px-2 italic flex items-center gap-1.5" id="sessions-empty-text">
                        <span>No other active sessions. Select customer and items to auto-create session.</span>
                    </div>
                `;
                return;
            }

            container.innerHTML = activeSessions.map(s => {
                const isSelected = (currentSessionId === s.id);
                let badgeColor = 'bg-gray-100 text-gray-700 border-gray-200';
                if (s.status === 'in_service') badgeColor = 'bg-purple-100 text-purple-800 border-purple-200';
                else if (s.status === 'confirmed') badgeColor = 'bg-blue-100 text-blue-800 border-blue-200';
                else if (s.status === 'ready_for_payment') badgeColor = 'bg-amber-100 text-amber-800 border-amber-300 font-bold';

                return `
                    <div onclick="switchSession(${s.id})"
                         class="cursor-pointer flex-shrink-0 p-2 rounded-lg border transition-all text-xs flex items-center gap-2.5 ${isSelected ? 'border-[#161E54] bg-indigo-50/70 shadow-sm ring-1 ring-[#161E54]' : 'border-gray-200 bg-white hover:border-gray-300'}">
                        <div class="w-7 h-7 rounded-full ${isSelected ? 'bg-[#161E54] text-white' : 'bg-gray-100 text-gray-700'} flex items-center justify-center font-bold text-xs">
                            ${(s.customer_name || 'C').charAt(0).toUpperCase()}
                        </div>
                        <div>
                            <div class="flex items-center gap-1.5">
                                <span class="font-bold text-gray-900">${s.customer_name || 'Walk-in'}</span>
                                <span class="font-mono text-[10px] text-gray-400 font-semibold">${s.session_number}</span>
                            </div>
                            <div class="flex items-center gap-1.5 text-[10px] mt-0.5">
                                <span class="px-1.5 py-0.2 rounded border font-semibold ${badgeColor}">
                                    ${s.status_label || s.status}
                                </span>
                                <span class="font-mono font-bold text-gray-700">${formatMoney(s.total_amount)}</span>
                                <span class="text-gray-400">(${s.items_count} items)</span>
                            </div>
                        </div>
                    </div>
                `;
            }).join('');
        }

        async function switchSession(targetSessionId, force = false) {
            if (!force && currentSessionId === targetSessionId) return;

            // If current cart has unsaved changes, flush auto-save first
            if (!isHydratingSession && isDirty && (activeCustomer || cart.length > 0)) {
                await executeAutoSave();
            }

            isHydratingSession = true;
            if (autoSaveTimer) clearTimeout(autoSaveTimer);

            try {
                const res = await fetch(`/pos/sessions/${targetSessionId}`);
                const data = await res.json();

                if (res.ok && data.success && data.session) {
                    const sess = data.session;
                    currentSessionId = sess.id;
                    currentSessionNumber = sess.session_number;
                    currentSessionStatus = sess.status;
                    currentSessionLockVersion = sess.lock_version;
                    isDirty = false;

                    // Clear customer search fields so stale input does not linger
                    if (document.getElementById('cust-search-name')) document.getElementById('cust-search-name').value = '';
                    if (document.getElementById('cust-search-phone')) document.getElementById('cust-search-phone').value = '';
                    if (document.getElementById('customer-search-results')) document.getElementById('customer-search-results').classList.add('hidden');

                    // Set Customer
                    if (sess.customer) {
                        selectCustomer(sess.customer);
                    } else {
                        clearActiveCustomer();
                    }

                    // Reconstruct Cart Items with Unified Schema
                    cart = (sess.items || []).map(i => {
                        const rawType = (i.type || i.item_type || 'service').toLowerCase();
                        const itemId = i.item_id || i.id || 0;
                        const itemName = i.name || i.item_name || 'Item';
                        const unitPrice = Number(i.unit_price) || 0;
                        const qty = Number(i.quantity) || 1;
                        const lineTotal = Number(i.total_amount ?? i.line_total ?? (unitPrice * qty)) || 0;
                        const staffId = i.staff_id || null;
                        const staffName = i.staff_name || i.stylist_name || (staffId ? 'Assigned Staff' : null);

                        return {
                            cart_id: 'cart_' + rawType + '_' + (i.id || Date.now()) + '_' + Math.random().toString(36).substring(2, 5),
                            session_item_id: i.id || null, // PosSessionItem DB primary key
                            type: rawType,
                            item_type: rawType,
                            id: itemId,
                            item_id: itemId,
                            service_id: rawType === 'service' ? itemId : null,
                            product_id: (rawType === 'product' || rawType === 'rental') ? itemId : null,
                            package_id: rawType === 'package' ? itemId : null,
                            name: itemName,
                            item_name: itemName,
                            unit_price: unitPrice,
                            price: unitPrice,
                            quantity: qty,
                            qty: qty,
                            line_total: lineTotal,
                            subtotal: Number(i.subtotal) || lineTotal,
                            tax_amount: Number(i.tax_amount) || 0,
                            discount_amount: Number(i.discount_amount) || 0,
                            staff_id: staffId,
                            stylist_name: staffName || 'Salon Specialist',
                            staff_name: staffName,
                            stylist_level: i.stylist_level || 'Specialist',
                            stylist_premium: Number(i.stylist_premium) || 0,
                            method_id: i.method_id || null,
                            method_name: i.method_name || null,
                            method_price: Number(i.method_price) || unitPrice,
                            option_value_ids: i.option_value_ids || {},
                            selected_options: i.options_snapshot || i.selected_options || [],
                            options_adjustment: Number(i.options_adjustment) || 0,
                            custom_charges: i.charges_snapshot || i.custom_charges || [],
                            custom_charges_total: Number(i.custom_charges_total) || 0,
                            rental_metadata: i.rental_metadata || null,
                            status: i.status || 'pending',
                        };
                    });

                    renderCart();
                    updateSessionHeaderUI();
                    renderActiveSessionsCarousel();
                    setAutoSaveStatus('saved', 'Session Loaded');
                    window.showToast(`Switched to session ${currentSessionNumber}`, 'info');
                } else {
                    window.showToast(data.message || 'Failed to switch customer session.', 'error');
                }
            } catch (err) {
                console.error('Error switching session:', err);
                window.showToast('Network error while switching session.', 'error');
            } finally {
                // Stabilize hydration before enabling auto-save
                setTimeout(() => {
                    isHydratingSession = false;
                    isDirty = false;
                }, 300);
            }
        }

        async function startNewSession() {
            if (isDirty && (activeCustomer || cart.length > 0)) {
                await executeAutoSave();
            }

            currentSessionId = null;
            currentSessionNumber = null;
            currentSessionStatus = 'draft';
            currentSessionLockVersion = 1;
            isDirty = false;

            clearActiveCustomer();
            clearCart();
            updateSessionHeaderUI();
            setAutoSaveStatus('saved', 'New Session Ready');
            fetchActiveSessions();
            focusCustomerSearch();
            window.showToast('Ready for new customer order.', 'info');
        }

        function updateSessionHeaderUI() {
            const numBadge = document.getElementById('session-num-badge');
            const statusBadge = document.getElementById('session-status-badge');
            const confirmBtn = document.getElementById('btn-confirm-service');
            const finalPayBtn = document.getElementById('btn-final-payment');

            if (numBadge) {
                numBadge.innerText = currentSessionNumber || 'NEW SESSION';
            }

            if (statusBadge) {
                if (currentSessionStatus === 'draft') {
                    statusBadge.innerText = 'Draft (Unpaid)';
                    statusBadge.className = 'px-2 py-0.5 rounded text-[10px] font-bold uppercase tracking-wider bg-gray-100 text-gray-700 border border-gray-200';
                } else if (currentSessionStatus === 'confirmed') {
                    statusBadge.innerText = 'Confirmed (Unpaid)';
                    statusBadge.className = 'px-2 py-0.5 rounded text-[10px] font-bold uppercase tracking-wider bg-blue-100 text-blue-800 border border-blue-200';
                } else if (currentSessionStatus === 'in_service') {
                    statusBadge.innerText = 'In Service (Unpaid)';
                    statusBadge.className = 'px-2 py-0.5 rounded text-[10px] font-bold uppercase tracking-wider bg-purple-100 text-purple-800 border border-purple-200 animate-pulse';
                } else if (currentSessionStatus === 'ready_for_payment') {
                    statusBadge.innerText = 'Ready for Payment';
                    statusBadge.className = 'px-2 py-0.5 rounded text-[10px] font-bold uppercase tracking-wider bg-amber-100 text-amber-800 border border-amber-300 font-extrabold ring-2 ring-amber-400';
                } else if (currentSessionStatus === 'completed') {
                    statusBadge.innerText = 'Paid / Closed';
                    statusBadge.className = 'px-2 py-0.5 rounded text-[10px] font-bold uppercase tracking-wider bg-emerald-100 text-emerald-800 border border-emerald-200';
                }
            }

            const hasCustomer = !!activeCustomer;
            const hasItems = cart.length > 0;
            const hasServices = cart.some(i => i.type === 'service' || i.type === 'package');

            if (confirmBtn) {
                const canConfirm = hasCustomer && (hasServices || hasItems) && currentSessionStatus !== 'completed';
                confirmBtn.disabled = !canConfirm;
                if (currentSessionStatus === 'in_service' || currentSessionStatus === 'confirmed') {
                    confirmBtn.querySelector('span').innerText = 'Update Session & Sync Services';
                } else {
                    confirmBtn.querySelector('span').innerText = 'Confirm & Send to Service (Unpaid)';
                }
            }

            if (finalPayBtn) {
                const canPay = hasCustomer && hasItems && currentSessionStatus !== 'completed';
                finalPayBtn.disabled = !canPay;
                if (currentSessionStatus === 'ready_for_payment') {
                    finalPayBtn.classList.add('ring-4', 'ring-emerald-300', 'animate-bounce');
                } else {
                    finalPayBtn.classList.remove('ring-4', 'ring-emerald-300', 'animate-bounce');
                }
            }
        }

        async function confirmAndSendToService() {
            if (!activeCustomer) {
                window.showToast('Please identify or register a customer before confirming service (Step 1).', 'warning');
                focusCustomerSearch();
                return;
            }

            if (cart.length === 0) {
                window.showToast('Cart is empty. Select services or packages first.', 'warning');
                return;
            }

            const confirmBtn = document.getElementById('btn-confirm-service');
            confirmBtn.disabled = true;
            confirmBtn.querySelector('span').innerText = 'Confirming & Creating Service Tasks...';

            // First ensure session is saved on server
            if (!currentSessionId || isDirty) {
                await executeAutoSave();
            }

            try {
                const res = await fetch(`/pos/sessions/${currentSessionId}/confirm`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': CSRF_TOKEN,
                    },
                });

                const data = await res.json();
                confirmBtn.disabled = false;

                if (res.ok && data.success && data.session) {
                    currentSessionStatus = data.session.status;
                    currentSessionLockVersion = data.session.lock_version;
                    updateSessionHeaderUI();
                    fetchActiveSessions();
                    window.showToast('Order confirmed! Customer sent to service. Bill remains unpaid.', 'success');
                } else {
                    window.showToast(data.message || 'Failed to confirm session.', 'error');
                    updateSessionHeaderUI();
                }
            } catch (err) {
                confirmBtn.disabled = false;
                updateSessionHeaderUI();
                console.error('Error confirming session:', err);
                window.showToast('Network error while confirming session.', 'error');
            }
        }

        async function saveAndServeNextCustomer() {
            if (activeCustomer || cart.length > 0) {
                await executeAutoSave();
            }
            startNewSession();
        }

        async function cancelCurrentSession() {
            if (!currentSessionId) {
                clearCart();
                clearActiveCustomer();
                window.showToast('Draft order cleared.', 'info');
                return;
            }

            if (!confirm(`Are you sure you want to cancel session ${currentSessionNumber}? Any assigned staff tasks will be cancelled.`)) {
                return;
            }

            try {
                const res = await fetch(`/pos/sessions/${currentSessionId}`, {
                    method: 'DELETE',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': CSRF_TOKEN,
                    },
                });

                const data = await res.json();
                if (res.ok && data.success) {
                    window.showToast(data.message, 'info');
                    startNewSession();
                } else {
                    window.showToast(data.message || 'Unable to cancel session.', 'error');
                }
            } catch (err) {
                console.error('Error cancelling session:', err);
                window.showToast('Network error while cancelling session.', 'error');
            }
        }

        // ========================================================
        // 10. RENTAL PRODUCTS WORKFLOW
        // ========================================================
        function promptAddRentalToCart(product) {
            activeRentalProduct = product;
            document.getElementById('rental-prod-id').value = product.id;
            document.getElementById('rental-modal-name').innerText = product.name;
            document.getElementById('rental-modal-rate').innerText = `${CURR_SYMBOL}${Number(product.daily_rate).toFixed(2)} / day`;
            document.getElementById('rental-modal-deposit').innerText = `${CURR_SYMBOL}${Number(product.daily_rate * 2).toFixed(2)}`;

            const today = new Date().toISOString().split('T')[0];
            document.getElementById('rental-start-date').value = today;
            document.getElementById('rental-days').value = 1;
            recalcRentalDates();

            window.openModal('pos-rental-modal');
        }

        function recalcRentalDates() {
            const startDateStr = document.getElementById('rental-start-date').value;
            const days = parseInt(document.getElementById('rental-days').value) || 1;
            if (!startDateStr) return;

            const start = new Date(startDateStr);
            const due = new Date(start);
            due.setDate(start.getDate() + days);

            document.getElementById('rental-due-date').value = due.toISOString().split('T')[0];
        }

        function confirmAddRentalToCart(e) {
            e.preventDefault();
            if (!activeRentalProduct) return;

            const days = parseInt(document.getElementById('rental-days').value) || 1;
            const startDate = document.getElementById('rental-start-date').value;
            const dueDate = document.getElementById('rental-due-date').value;
            const condition = document.getElementById('rental-condition-out').value;
            const dailyRate = Number(activeRentalProduct.daily_rate) || 0;
            const lineTotal = dailyRate * days;

            cart.push({
                cart_id: 'cart_rent_' + Date.now() + Math.random().toString(36).substring(2, 5),
                type: 'rental',
                product_id: activeRentalProduct.id,
                id: activeRentalProduct.id,
                name: activeRentalProduct.name,
                unit_price: lineTotal,
                quantity: 1,
                line_total: lineTotal,
                rental_metadata: {
                    daily_rate: dailyRate,
                    total_days: days,
                    start_date: startDate,
                    due_date: dueDate,
                    condition_out: condition,
                    deposit_amount: dailyRate * 2,
                }
            });

            window.closeModal('pos-rental-modal');
            window.showToast(`Added rental: ${activeRentalProduct.name} (${days} days)`, 'success');
            renderCart();
        }

        // ========================================================
        // 11. INITIALIZATION ON DOM READY
        // ========================================================
        document.addEventListener('DOMContentLoaded', function () {
            fetchParkedTickets();
            fetchActiveSessions();
            updateSessionHeaderUI();
            setAutoSaveStatus('saved', 'Register Active');
        });
    </script>
    @endpush
</x-layouts.app>
