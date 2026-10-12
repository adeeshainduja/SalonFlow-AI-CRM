<x-layouts.app :currentTenant="$currentTenant" :currentBranch="$currentBranch">
    <x-slot name="title">Point of Sale (POS) Terminal</x-slot>

    <!-- POS Header -->
    <div class="mb-5 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 bg-white p-4 rounded-xl border border-gray-200 shadow-2xs">
        <div>
            <div class="flex items-center gap-2">
                <span class="w-2.5 h-2.5 rounded-full bg-emerald-500 animate-pulse"></span>
                <span class="text-xs font-bold text-gray-900 tracking-tight">Register #01 Active</span>
                <span class="text-gray-300">•</span>
                <span class="text-xs text-gray-500 font-mono">{{ $currentBranch['name'] }}</span>
            </div>
            <p class="text-[11px] text-gray-400 mt-0.5">Cashier: Alice Alpha (Owner) • Fast Touchscreen Ready</p>
        </div>

        <div class="flex items-center gap-2 flex-wrap">
            <button type="button" onclick="openParkedSalesModal()" id="parked-sales-btn"
                    class="btn-secondary text-xs relative">
                <x-icon name="waitlist" class="w-3.5 h-3.5 text-gray-500" />
                <span>Parked Tickets</span>
                <span id="parked-count-badge" class="ml-1 text-[10px] bg-amber-500 text-white font-bold px-1.5 py-0.2 rounded-full hidden">0</span>
            </button>
            <button type="button" onclick="window.openModal('quick-modal-closing')" class="btn-secondary text-xs">
                <x-icon name="receipt" class="w-3.5 h-3.5 text-gray-500" /> Daily Closing
            </button>
        </div>
    </div>

    <!-- POS Main Work Area -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">

        <!-- ========================================== -->
        <!-- LEFT CATALOG: SEARCH & ITEMS GRID (7 COLS) -->
        <!-- ========================================== -->
        <div class="lg:col-span-7 xl:col-span-8 space-y-4">

            <!-- Catalog Search & Type Tabs -->
            <div class="salon-card p-4 space-y-3">
                <div class="flex flex-col sm:flex-row sm:items-center gap-3">
                    <!-- Search Input -->
                    <div class="relative flex-1">
                        <x-icon name="search" class="w-4 h-4 text-gray-400 absolute left-3 top-2.5" />
                        <input type="text"
                               id="pos-search-input"
                               placeholder="Search services or retail products (e.g. Balayage, Shampoo, Facial)..."
                               oninput="filterPosCatalog()"
                               class="w-full pl-9 pr-3 py-2 text-xs bg-gray-50 border border-gray-200 rounded-lg focus:outline-none focus:ring-1 focus:ring-navy focus:bg-white">
                    </div>

                    <!-- Type Filter Tabs -->
                    <div class="inline-flex items-center p-1 rounded-lg bg-gray-100 text-xs shrink-0">
                        <button type="button" onclick="setCatalogType('all', this)" class="pos-type-tab px-3 py-1 rounded-md font-semibold text-gray-900 bg-white shadow-2xs">All</button>
                        <button type="button" onclick="setCatalogType('service', this)" class="pos-type-tab px-3 py-1 rounded-md text-gray-500 hover:text-gray-900">Services</button>
                        <button type="button" onclick="setCatalogType('product', this)" class="pos-type-tab px-3 py-1 rounded-md text-gray-500 hover:text-gray-900">Retail Products</button>
                    </div>
                </div>

                <!-- Category Pills Carousel -->
                <div class="flex items-center gap-1.5 overflow-x-auto pb-1 text-xs">
                    <button type="button" onclick="setPosCategory('all', this)" class="pos-cat-pill px-3 py-1 rounded-full text-xs font-semibold bg-navy text-white whitespace-nowrap">
                        All Categories
                    </button>
                    <button type="button" onclick="setPosCategory('Hair', this)" class="pos-cat-pill px-3 py-1 rounded-full text-xs text-gray-600 bg-gray-100 hover:bg-gray-200 whitespace-nowrap">
                        💇 Hair Services
                    </button>
                    <button type="button" onclick="setPosCategory('Facials & Skin', this)" class="pos-cat-pill px-3 py-1 rounded-full text-xs text-gray-600 bg-gray-100 hover:bg-gray-200 whitespace-nowrap">
                        ✨ Skin & Facials
                    </button>
                    <button type="button" onclick="setPosCategory('Nail Bar', this)" class="pos-cat-pill px-3 py-1 rounded-full text-xs text-gray-600 bg-gray-100 hover:bg-gray-200 whitespace-nowrap">
                        💅 Nails & Spa
                    </button>
                    <button type="button" onclick="setPosCategory('Hair Care', this)" class="pos-cat-pill px-3 py-1 rounded-full text-xs text-gray-600 bg-gray-100 hover:bg-gray-200 whitespace-nowrap">
                        🧴 Hair Products
                    </button>
                    <button type="button" onclick="setPosCategory('Skincare', this)" class="pos-cat-pill px-3 py-1 rounded-full text-xs text-gray-600 bg-gray-100 hover:bg-gray-200 whitespace-nowrap">
                        🌸 Skincare Retail
                    </button>
                </div>
            </div>

            <!-- Items Cards Grid -->
            <div id="pos-items-grid" class="grid grid-cols-2 sm:grid-cols-3 xl:grid-cols-4 gap-3">
                <!-- Services -->
                @foreach($services as $svc)
                    <div class="pos-item-card salon-card salon-card-hover p-3 flex flex-col justify-between cursor-pointer group"
                         data-type="service"
                         data-category="{{ $svc['category'] }}"
                         data-title="{{ $svc['name'] }}"
                         onclick="addToCart({{ json_encode(['id' => 'svc_'.$svc['id'], 'name' => $svc['name'], 'price' => $svc['price'], 'type' => 'Service', 'duration' => $svc['duration'].'m']) }})">
                        <div>
                            <div class="flex items-center justify-between text-[10px] text-gray-400 mb-1">
                                <span class="bg-indigo-50 text-indigo-700 font-semibold px-1.5 py-0.2 rounded border border-indigo-200">Service</span>
                                <span>{{ $svc['duration'] }} min</span>
                            </div>
                            <h4 class="text-xs font-bold text-gray-900 group-hover:text-navy transition-colors line-clamp-2 leading-snug">
                                {{ $svc['name'] }}
                            </h4>
                        </div>
                        <div class="mt-3 pt-2 border-t border-gray-100 flex items-center justify-between">
                            <span class="text-sm font-bold text-gray-900 font-mono">${{ number_format($svc['price'], 2) }}</span>
                            <span class="w-6 h-6 rounded bg-gray-100 text-gray-700 group-hover:bg-navy group-hover:text-white flex items-center justify-center font-bold text-xs transition-colors">
                                +
                            </span>
                        </div>
                    </div>
                @endforeach

                <!-- Retail Products -->
                @foreach($products as $prod)
                    <div class="pos-item-card salon-card salon-card-hover p-3 flex flex-col justify-between cursor-pointer group"
                         data-type="product"
                         data-category="{{ $prod['category'] }}"
                         data-title="{{ $prod['name'] }}"
                         onclick="addToCart({{ json_encode(['id' => 'prd_'.$prod['id'], 'name' => $prod['name'], 'price' => $prod['retail_price'], 'type' => 'Retail', 'stock' => $prod['stock']]) }})">
                        <div>
                            <div class="flex items-center justify-between text-[10px] text-gray-400 mb-1">
                                <span class="bg-amber-50 text-amber-700 font-semibold px-1.5 py-0.2 rounded border border-amber-200">Retail</span>
                                <span class="{{ $prod['stock'] < 5 ? 'text-rose-600 font-bold' : 'text-gray-400' }}">{{ $prod['stock'] }} in stock</span>
                            </div>
                            <h4 class="text-xs font-bold text-gray-900 group-hover:text-navy transition-colors line-clamp-2 leading-snug">
                                {{ $prod['name'] }}
                            </h4>
                            <p class="text-[10px] text-gray-400 font-mono mt-0.5">{{ $prod['sku'] }}</p>
                        </div>
                        <div class="mt-3 pt-2 border-t border-gray-100 flex items-center justify-between">
                            <span class="text-sm font-bold text-gray-900 font-mono">${{ number_format($prod['retail_price'], 2) }}</span>
                            <span class="w-6 h-6 rounded bg-gray-100 text-gray-700 group-hover:bg-navy group-hover:text-white flex items-center justify-center font-bold text-xs transition-colors">
                                +
                            </span>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

        <!-- ========================================== -->
        <!-- RIGHT: ACTIVE CART SIDEBAR (5 COLS) -->
        <!-- ========================================== -->
        <div class="lg:col-span-5 xl:col-span-4 salon-card p-4 sticky top-20">

            <!-- Customer Bar -->
            <div class="mb-3 pb-3 border-b border-gray-200">
                <div class="flex items-center justify-between mb-1.5">
                    <span class="text-xs font-bold text-gray-700">Client / Customer</span>
                    <button type="button" onclick="toggleWalkInCustomer()" id="walkin-toggle-btn"
                            class="text-[11px] text-indigo-700 font-medium hover:underline">
                        Switch to Walk-in
                    </button>
                </div>
                <div id="customer-select-wrapper">
                    <select id="pos-customer-select" onchange="onCustomerSelected(this)" class="w-full text-xs border border-gray-300 rounded-lg p-2 bg-gray-50 focus:ring-1 focus:ring-navy">
                        <option value="walkin">Walk-in Guest</option>
                        @foreach($customers as $c)
                            <option value="{{ $c['id'] }}" data-points="{{ $c['loyalty_points'] }}" data-membership="{{ $c['membership'] }}">
                                {{ $c['name'] }} ({{ $c['membership'] }} • {{ $c['loyalty_points'] }} pts)
                            </option>
                        @endforeach
                    </select>
                </div>
                <div id="customer-loyalty-banner" class="hidden mt-2 p-2 rounded bg-indigo-50 border border-indigo-100 text-[11px] text-indigo-900 flex justify-between items-center">
                    <span>VIP Balance: <strong id="customer-points-val">0</strong> points</span>
                    <span class="text-[10px] text-indigo-700 font-bold bg-white px-1.5 py-0.5 rounded border border-indigo-200">Tier Discount Active</span>
                </div>
            </div>

            <!-- Cart Line Items -->
            <div class="mb-4">
                <div class="flex items-center justify-between text-xs font-bold text-gray-500 uppercase tracking-wider mb-2">
                    <span>Order Items (<span id="cart-items-count">0</span>)</span>
                    <button type="button" onclick="clearCart()" class="text-rose-600 hover:text-rose-800 text-[11px] font-semibold lowercase">clear</button>
                </div>

                <!-- Empty State -->
                <div id="cart-empty-state" class="py-10 text-center text-gray-400 text-xs">
                    <x-icon name="shopping-bag" class="w-8 h-8 mx-auto mb-2 text-gray-300" />
                    <p class="font-medium text-gray-600">Shopping Cart is Empty</p>
                    <p class="text-[11px] text-gray-400 mt-0.5">Click services or products from catalog to start sale</p>
                </div>

                <!-- Dynamic Cart Items Container -->
                <div id="cart-items-list" class="space-y-2.5 max-h-64 overflow-y-auto pr-1"></div>
            </div>

            <!-- Pricing Breakdown -->
            <div class="border-t border-gray-200 pt-3 space-y-2 text-xs">
                <div class="flex items-center justify-between text-gray-600">
                    <span>Subtotal</span>
                    <span id="cart-subtotal" class="font-mono font-medium text-gray-900">$0.00</span>
                </div>

                <!-- Discount Input Row -->
                <div class="flex items-center justify-between gap-2">
                    <span class="text-gray-600">Discount</span>
                    <div class="flex items-center gap-1">
                        <select id="pos-discount-select" onchange="recalculateCart()" class="text-[11px] border border-gray-200 rounded px-1.5 py-0.5 bg-gray-50">
                            <option value="0">None</option>
                            <option value="10">Promo (10% Off)</option>
                            <option value="20">VIP Special (20% Off)</option>
                            <option value="fixed_25">Coupon -$25.00</option>
                        </select>
                        <span id="cart-discount-val" class="font-mono font-medium text-emerald-700">-$0.00</span>
                    </div>
                </div>

                <div class="flex items-center justify-between text-gray-600">
                    <span>Tax (VAT 10%)</span>
                    <span id="cart-tax" class="font-mono font-medium text-gray-900">$0.00</span>
                </div>

                <!-- Grand Total -->
                <div class="border-t border-gray-200 pt-2 flex items-baseline justify-between text-base font-bold text-gray-900">
                    <span>Total Due</span>
                    <span id="cart-grand-total" class="font-mono text-xl text-navy">$0.00</span>
                </div>
            </div>

            <!-- Action Buttons -->
            <div class="mt-4 space-y-2">
                <button type="button" id="pos-checkout-btn" onclick="openCheckoutModal()" disabled
                        class="w-full py-3 rounded-lg font-bold text-white text-sm transition-all shadow-md flex items-center justify-center gap-2 cursor-pointer disabled:opacity-40 disabled:cursor-not-allowed"
                        style="background-color: #161E54;">
                    <x-icon name="pos" class="w-4 h-4" />
                    <span>Charge <span id="btn-total-label">$0.00</span></span>
                </button>

                <div class="grid grid-cols-2 gap-2">
                    <button type="button" onclick="parkCurrentSale()" id="park-sale-btn" disabled
                            class="btn-secondary text-xs w-full justify-center disabled:opacity-40">
                        Park Ticket
                    </button>
                    <button type="button" onclick="initiateRefundModal()"
                            class="btn-secondary text-xs w-full justify-center text-rose-700 hover:text-rose-800">
                        Issue Refund
                    </button>
                </div>
            </div>

        </div>

    </div>

    <!-- ========================================== -->
    <!-- CHECKOUT PAYMENT MODAL -->
    <!-- ========================================== -->
    <x-modal id="pos-checkout-modal" title="Complete Checkout & Payment" maxWidth="max-w-lg" subtitle="Select payment tender and issue client receipt">
        <div class="space-y-4">
            <!-- Amount Header -->
            <div class="p-4 bg-gray-50 border border-gray-200 rounded-lg text-center">
                <span class="text-xs text-gray-500 uppercase tracking-wider font-semibold">Total Amount Due</span>
                <div id="modal-checkout-amount" class="text-3xl font-extrabold text-navy font-mono mt-1">$0.00</div>
            </div>

            <!-- Payment Methods Grid -->
            <div>
                <label class="block text-xs font-semibold text-gray-700 mb-2">Select Tender Type</label>
                <div class="grid grid-cols-3 gap-2">
                    <button type="button" onclick="selectPaymentMethod('Card', this)" class="payment-method-btn p-3 rounded-lg border-2 border-navy bg-indigo-50/50 text-navy text-xs font-bold flex flex-col items-center gap-1.5">
                        <x-icon name="sales" class="w-5 h-5 text-navy" />
                        <span>Credit / Debit</span>
                    </button>
                    <button type="button" onclick="selectPaymentMethod('Cash', this)" class="payment-method-btn p-3 rounded-lg border border-gray-200 hover:bg-gray-50 text-gray-700 text-xs font-medium flex flex-col items-center gap-1.5">
                        <x-icon name="currency-dollar" class="w-5 h-5 text-emerald-600" />
                        <span>Cash</span>
                    </button>
                    <button type="button" onclick="selectPaymentMethod('Split', this)" class="payment-method-btn p-3 rounded-lg border border-gray-200 hover:bg-gray-50 text-gray-700 text-xs font-medium flex flex-col items-center gap-1.5">
                        <x-icon name="workflows" class="w-5 h-5 text-indigo-600" />
                        <span>Split Tender</span>
                    </button>
                </div>
            </div>

            <!-- Cash Tender Calculator (hidden by default unless cash is selected) -->
            <div id="cash-tender-calculator" class="hidden p-3 bg-emerald-50/60 border border-emerald-200 rounded-lg space-y-2 text-xs">
                <div class="flex items-center justify-between">
                    <span class="font-medium text-emerald-900">Cash Received:</span>
                    <input type="number" id="cash-received-input" value="" placeholder="0.00" oninput="calculateChange()"
                           class="w-28 text-right font-mono font-bold text-sm border border-emerald-300 rounded p-1 bg-white">
                </div>
                <div class="flex items-center justify-between font-bold text-emerald-950 pt-1 border-t border-emerald-200">
                    <span>Change Due to Client:</span>
                    <span id="cash-change-due" class="font-mono text-base text-emerald-700">$0.00</span>
                </div>
            </div>

            <!-- Split Payment Details (hidden by default unless split is selected) -->
            <div id="split-tender-calculator" class="hidden p-3 bg-indigo-50/60 border border-indigo-200 rounded-lg space-y-2 text-xs">
                <div class="flex items-center justify-between">
                    <span class="font-medium text-indigo-900">Amount via Card ($):</span>
                    <input type="number" id="split-card-amount" placeholder="0.00" oninput="calculateSplit()" class="w-28 text-right font-mono font-bold border border-indigo-300 rounded p-1 bg-white">
                </div>
                <div class="flex items-center justify-between">
                    <span class="font-medium text-indigo-900">Remaining via Cash ($):</span>
                    <span id="split-cash-amount" class="font-mono font-bold text-indigo-950">$0.00</span>
                </div>
            </div>

            <!-- Staff Attribution -->
            <div>
                <label class="block text-xs font-semibold text-gray-700 mb-1">Commission Attributed Stylist</label>
                <select id="checkout-staff-select" class="w-full text-xs border border-gray-300 rounded-lg p-2 bg-white">
                    @foreach($staff as $s)
                        <option value="{{ $s['name'] }}">{{ $s['name'] }} ({{ $s['role'] }})</option>
                    @endforeach
                </select>
            </div>
        </div>

        <x-slot name="footer">
            <button type="button" onclick="window.closeModal('pos-checkout-modal')" class="btn-secondary text-xs">Back</button>
            <button type="button" onclick="confirmPaymentAndPrint()" class="btn-primary text-xs">
                Confirm Payment & Generate Invoice →
            </button>
        </x-slot>
    </x-modal>

    <!-- ========================================== -->
    <!-- PRINTABLE RECEIPT / INVOICE PREVIEW MODAL -->
    <!-- ========================================== -->
    <x-modal id="pos-receipt-modal" title="Sale Invoice & Printable Receipt" maxWidth="max-w-md" subtitle="Transaction verified & logged">
        <div id="printable-receipt-content" class="bg-white p-4 border border-dashed border-gray-300 rounded-lg text-xs space-y-3 font-mono text-gray-800">
            <!-- Header -->
            <div class="text-center pb-2 border-b border-gray-200">
                <h3 class="font-bold text-sm text-gray-900">{{ $currentTenant['name'] }}</h3>
                <p class="text-[11px] text-gray-500">{{ $currentBranch['name'] }}</p>
                <p class="text-[10px] text-gray-400">{{ $currentBranch['address'] }}</p>
                <p class="text-[10px] text-gray-400">Tel: {{ $currentBranch['phone'] }}</p>
            </div>

            <!-- Metadata -->
            <div class="text-[11px] space-y-0.5 text-gray-600">
                <div class="flex justify-between"><span>Invoice:</span> <strong id="receipt-invoice-no">INV-2026-0892</strong></div>
                <div class="flex justify-between"><span>Date/Time:</span> <span id="receipt-date-time">{{ now()->format('Y-m-d h:i A') }}</span></div>
                <div class="flex justify-between"><span>Customer:</span> <span id="receipt-customer-name">Walk-in Guest</span></div>
                <div class="flex justify-between"><span>Staff:</span> <span id="receipt-staff-name">Elena Rostova</span></div>
                <div class="flex justify-between"><span>Tender:</span> <span id="receipt-tender-type">Credit Card (Visa)</span></div>
            </div>

            <!-- Table of Items -->
            <div class="border-t border-b border-gray-200 py-2">
                <div class="flex justify-between font-bold text-[11px] mb-1">
                    <span>ITEM</span>
                    <span>TOTAL</span>
                </div>
                <div id="receipt-items-container" class="space-y-1 text-[11px]">
                    <!-- Injected via JS -->
                </div>
            </div>

            <!-- Totals -->
            <div class="space-y-1 text-right text-[11px]">
                <div class="flex justify-between"><span>Subtotal:</span> <span id="receipt-subtotal">$0.00</span></div>
                <div class="flex justify-between"><span>Discount:</span> <span id="receipt-discount">-$0.00</span></div>
                <div class="flex justify-between"><span>VAT (10%):</span> <span id="receipt-tax">$0.00</span></div>
                <div class="flex justify-between text-xs font-bold text-gray-900 pt-1 border-t border-gray-200">
                    <span>AMOUNT PAID:</span> <span id="receipt-grand-total">$0.00</span>
                </div>
            </div>

            <!-- Footer Message -->
            <div class="text-center pt-2 border-t border-gray-200 text-[10px] text-gray-400">
                <p>Thank you for letting us pamper you!</p>
                <p class="mt-0.5">salonflow.io/verify • Proprietary SaaS Demo</p>
            </div>
        </div>

        <x-slot name="footer">
            <button type="button" onclick="window.print()" class="btn-secondary text-xs">
                <x-icon name="printer" class="w-3.5 h-3.5" /> Print Receipt
            </button>
            <button type="button" onclick="finishSaleAndReset()" class="btn-primary text-xs">
                New Transaction
            </button>
        </x-slot>
    </x-modal>

    <!-- ========================================== -->
    <!-- PARKED TICKETS MODAL -->
    <!-- ========================================== -->
    <x-modal id="pos-parked-modal" title="Parked Sales Tickets" maxWidth="max-w-md" subtitle="Resume or discard paused checkout orders">
        <div id="parked-tickets-list" class="space-y-2 text-xs">
            <p class="text-gray-400 text-center py-4">No parked orders at this moment.</p>
        </div>
        <x-slot name="footer">
            <button type="button" onclick="window.closeModal('pos-parked-modal')" class="btn-secondary text-xs">Close</button>
        </x-slot>
    </x-modal>

    <!-- POS Client Logic -->
    @push('scripts')
    <script>
        let cart = [];
        let parkedSales = [];
        let selectedPaymentMethod = 'Card';

        function addToCart(item) {
            const existing = cart.find(i => i.id === item.id);
            if (existing) {
                existing.qty++;
            } else {
                cart.push({ ...item, qty: 1, staff: 'Elena Rostova' });
            }
            renderCart();
            window.showToast(`Added ${item.name} to cart`, 'info', 1500);
        }

        function updateItemQty(id, delta) {
            const item = cart.find(i => i.id === id);
            if (!item) return;
            item.qty += delta;
            if (item.qty <= 0) {
                cart = cart.filter(i => i.id !== id);
            }
            renderCart();
        }

        function removeItem(id) {
            cart = cart.filter(i => i.id !== id);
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
            const checkoutBtn = document.getElementById('pos-checkout-btn');
            const parkBtn = document.getElementById('park-sale-btn');

            if (!list) return;

            if (cart.length === 0) {
                empty.classList.remove('hidden');
                list.innerHTML = '';
                checkoutBtn.disabled = true;
                parkBtn.disabled = true;
                countBadge.innerText = '0';
                updateTotals(0, 0, 0, 0);
                return;
            }

            empty.classList.add('hidden');
            checkoutBtn.disabled = false;
            parkBtn.disabled = false;
            countBadge.innerText = cart.reduce((acc, i) => acc + i.qty, 0);

            list.innerHTML = cart.map(item => `
                <div class="p-2.5 rounded-lg border border-gray-200 bg-gray-50 flex flex-col gap-1.5">
                    <div class="flex items-start justify-between gap-2">
                        <div class="min-w-0">
                            <span class="font-bold text-gray-900 truncate block text-xs">${item.name}</span>
                            <span class="text-[10px] text-gray-400 font-mono">$${item.price.toFixed(2)} each • ${item.type}</span>
                        </div>
                        <button type="button" onclick="removeItem('${item.id}')" class="text-gray-400 hover:text-rose-600 text-xs">✕</button>
                    </div>
                    <div class="flex items-center justify-between pt-1 border-t border-gray-100">
                        <div class="flex items-center gap-1.5 bg-white border border-gray-200 rounded px-1.5 py-0.5">
                            <button type="button" onclick="updateItemQty('${item.id}', -1)" class="text-gray-500 font-bold px-1 hover:text-navy">-</button>
                            <span class="font-mono font-bold text-gray-900 text-xs w-4 text-center">${item.qty}</span>
                            <button type="button" onclick="updateItemQty('${item.id}', 1)" class="text-gray-500 font-bold px-1 hover:text-navy">+</button>
                        </div>
                        <span class="font-bold font-mono text-gray-900 text-xs">$${(item.price * item.qty).toFixed(2)}</span>
                    </div>
                </div>
            `).join('');

            recalculateCart();
        }

        function recalculateCart() {
            const subtotal = cart.reduce((acc, i) => acc + (i.price * i.qty), 0);
            const discountSelect = document.getElementById('pos-discount-select');
            let discountVal = 0;

            if (discountSelect) {
                const val = discountSelect.value;
                if (val === '10') discountVal = subtotal * 0.10;
                else if (val === '20') discountVal = subtotal * 0.20;
                else if (val === 'fixed_25') discountVal = Math.min(25, subtotal);
            }

            const afterDiscount = Math.max(0, subtotal - discountVal);
            const tax = afterDiscount * 0.10; // 10% VAT
            const total = afterDiscount + tax;

            updateTotals(subtotal, discountVal, tax, total);
        }

        function updateTotals(subtotal, discount, tax, total) {
            document.getElementById('cart-subtotal').innerText = '$' + subtotal.toFixed(2);
            document.getElementById('cart-discount-val').innerText = '-$' + discount.toFixed(2);
            document.getElementById('cart-tax').innerText = '$' + tax.toFixed(2);
            document.getElementById('cart-grand-total').innerText = '$' + total.toFixed(2);
            document.getElementById('btn-total-label').innerText = '$' + total.toFixed(2);
            document.getElementById('modal-checkout-amount').innerText = '$' + total.toFixed(2);
        }

        function toggleWalkInCustomer() {
            const select = document.getElementById('pos-customer-select');
            const btn = document.getElementById('walkin-toggle-btn');
            if (select.value === 'walkin') {
                select.value = '1';
                btn.innerText = 'Switch to Walk-in';
            } else {
                select.value = 'walkin';
                btn.innerText = 'Select VIP Client';
            }
            onCustomerSelected(select);
        }

        function onCustomerSelected(select) {
            const banner = document.getElementById('customer-loyalty-banner');
            const pointsVal = document.getElementById('customer-points-val');
            const selectedOpt = select.options[select.selectedIndex];

            if (select.value !== 'walkin') {
                banner.classList.remove('hidden');
                pointsVal.innerText = selectedOpt.getAttribute('data-points') || '0';
            } else {
                banner.classList.add('hidden');
            }
        }

        function filterPosCatalog() {
            const query = document.getElementById('pos-search-input').value.toLowerCase().trim();
            document.querySelectorAll('.pos-item-card').forEach(card => {
                const title = card.getAttribute('data-title').toLowerCase();
                const match = !query || title.includes(query);
                card.style.display = match ? '' : 'none';
            });
        }

        function setCatalogType(type, btn) {
            document.querySelectorAll('.pos-type-tab').forEach(b => {
                b.classList.remove('bg-white', 'text-gray-900', 'shadow-2xs', 'font-semibold');
                b.classList.add('text-gray-500');
            });
            btn.classList.add('bg-white', 'text-gray-900', 'shadow-2xs', 'font-semibold');
            btn.classList.remove('text-gray-500');

            document.querySelectorAll('.pos-item-card').forEach(card => {
                const cardType = card.getAttribute('data-type');
                if (type === 'all' || cardType === type) {
                    card.style.display = '';
                } else {
                    card.style.display = 'none';
                }
            });
        }

        function setPosCategory(cat, btn) {
            document.querySelectorAll('.pos-cat-pill').forEach(b => {
                b.classList.remove('bg-navy', 'text-white');
                b.classList.add('bg-gray-100', 'text-gray-600');
            });
            btn.classList.add('bg-navy', 'text-white');
            btn.classList.remove('bg-gray-100', 'text-gray-600');

            document.querySelectorAll('.pos-item-card').forEach(card => {
                const cardCat = card.getAttribute('data-category');
                if (cat === 'all' || cardCat.includes(cat)) {
                    card.style.display = '';
                } else {
                    card.style.display = 'none';
                }
            });
        }

        function openCheckoutModal() {
            window.openModal('pos-checkout-modal');
        }

        function selectPaymentMethod(method, btn) {
            selectedPaymentMethod = method;
            document.querySelectorAll('.payment-method-btn').forEach(b => {
                b.classList.remove('border-2', 'border-navy', 'bg-indigo-50/50', 'text-navy', 'font-bold');
                b.classList.add('border', 'border-gray-200', 'text-gray-700', 'font-medium');
            });
            btn.classList.add('border-2', 'border-navy', 'bg-indigo-50/50', 'text-navy', 'font-bold');
            btn.classList.remove('border', 'border-gray-200', 'text-gray-700', 'font-medium');

            const cashBox = document.getElementById('cash-tender-calculator');
            const splitBox = document.getElementById('split-tender-calculator');

            cashBox.classList.add('hidden');
            splitBox.classList.add('hidden');

            if (method === 'Cash') {
                cashBox.classList.remove('hidden');
            } else if (method === 'Split') {
                splitBox.classList.remove('hidden');
            }
        }

        function calculateChange() {
            const input = parseFloat(document.getElementById('cash-received-input').value) || 0;
            const subtotal = cart.reduce((acc, i) => acc + (i.price * i.qty), 0);
            const total = subtotal * 1.10;
            const change = Math.max(0, input - total);
            document.getElementById('cash-change-due').innerText = '$' + change.toFixed(2);
        }

        function calculateSplit() {
            const cardAmt = parseFloat(document.getElementById('split-card-amount').value) || 0;
            const subtotal = cart.reduce((acc, i) => acc + (i.price * i.qty), 0);
            const total = subtotal * 1.10;
            const cashRemaining = Math.max(0, total - cardAmt);
            document.getElementById('split-cash-amount').innerText = '$' + cashRemaining.toFixed(2);
        }

        function confirmPaymentAndPrint() {
            window.closeModal('pos-checkout-modal');

            // Populate receipt
            const invNo = 'INV-2026-0' + Math.floor(1000 + Math.random() * 9000);
            document.getElementById('receipt-invoice-no').innerText = invNo;
            document.getElementById('receipt-tender-type').innerText = selectedPaymentMethod;

            const custSelect = document.getElementById('pos-customer-select');
            document.getElementById('receipt-customer-name').innerText = custSelect.options[custSelect.selectedIndex].text.split('(')[0].trim();

            const staffSelect = document.getElementById('checkout-staff-select');
            document.getElementById('receipt-staff-name').innerText = staffSelect.value;

            const subtotal = cart.reduce((acc, i) => acc + (i.price * i.qty), 0);
            const discountSelect = document.getElementById('pos-discount-select');
            let discountVal = 0;
            if (discountSelect) {
                if (discountSelect.value === '10') discountVal = subtotal * 0.10;
                else if (discountSelect.value === '20') discountVal = subtotal * 0.20;
                else if (discountSelect.value === 'fixed_25') discountVal = Math.min(25, subtotal);
            }
            const tax = (subtotal - discountVal) * 0.10;
            const total = (subtotal - discountVal) + tax;

            document.getElementById('receipt-subtotal').innerText = '$' + subtotal.toFixed(2);
            document.getElementById('receipt-discount').innerText = '-$' + discountVal.toFixed(2);
            document.getElementById('receipt-tax').innerText = '$' + tax.toFixed(2);
            document.getElementById('receipt-grand-total').innerText = '$' + total.toFixed(2);

            document.getElementById('receipt-items-container').innerHTML = cart.map(i => `
                <div class="flex justify-between">
                    <span>${i.qty}x ${i.name}</span>
                    <span>$${(i.price * i.qty).toFixed(2)}</span>
                </div>
            `).join('');

            window.showToast(`Sale recorded successfully! Total: $${total.toFixed(2)}`, 'success');
            window.openModal('pos-receipt-modal');
        }

        function finishSaleAndReset() {
            window.closeModal('pos-receipt-modal');
            clearCart();
        }

        function parkCurrentSale() {
            if (cart.length === 0) return;
            const ticket = {
                id: 'PARK-' + Date.now(),
                items: [...cart],
                time: new Date().toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' }),
                total: document.getElementById('cart-grand-total').innerText
            };
            parkedSales.push(ticket);
            clearCart();
            updateParkedBadge();
            window.showToast('Ticket parked successfully!', 'info');
        }

        function updateParkedBadge() {
            const badge = document.getElementById('parked-count-badge');
            if (parkedSales.length > 0) {
                badge.innerText = parkedSales.length;
                badge.classList.remove('hidden');
            } else {
                badge.classList.add('hidden');
            }
        }

        function openParkedSalesModal() {
            const list = document.getElementById('parked-tickets-list');
            if (parkedSales.length === 0) {
                list.innerHTML = '<p class="text-gray-400 text-center py-4">No parked tickets at this moment.</p>';
            } else {
                list.innerHTML = parkedSales.map((t, idx) => `
                    <div class="p-3 bg-gray-50 border border-gray-200 rounded-lg flex items-center justify-between">
                        <div>
                            <span class="font-bold text-gray-900">Ticket #${idx + 1} (${t.items.length} items)</span>
                            <p class="text-[11px] text-gray-500">Parked at ${t.time} • Total: ${t.total}</p>
                        </div>
                        <button type="button" onclick="resumeParkedSale(${idx})" class="btn-primary text-xs px-2.5 py-1">
                            Resume
                        </button>
                    </div>
                `).join('');
            }
            window.openModal('pos-parked-modal');
        }

        function resumeParkedSale(index) {
            const ticket = parkedSales.splice(index, 1)[0];
            cart = ticket.items;
            renderCart();
            updateParkedBadge();
            window.closeModal('pos-parked-modal');
            window.showToast('Parked ticket resumed in cart!', 'success');
        }

        function initiateRefundModal() {
            window.showToast('Navigating to Refunds module...', 'info');
            window.location.href = '{{ route("finance.refunds") }}';
        }
    </script>
    @endpush
</x-layouts.app>
