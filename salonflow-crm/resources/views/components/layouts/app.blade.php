<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ $title ?? 'Dashboard' }} - SalonFlow AI CRM</title>

    <!-- Meta Description for SEO & SaaS best practice -->
    <meta name="description" content="SalonFlow AI CRM - Complete Multi-tenant Salon & Spa Management SaaS Platform">

    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=instrument-sans:400,500,600,700" rel="stylesheet" />

    <!-- Vite Scripts & Styles -->
    @vite(['resources/css/app.css', 'resources/js/app.js'])

    @stack('styles')
</head>
<body class="h-full bg-[#F7F8FB] text-[#111827] antialiased overflow-x-hidden">

    <div class="min-h-full flex flex-col">
        <!-- Sidebar Navigation -->
        <x-sidebar :currentTenant="$currentTenant ?? null" />

        <!-- Main Content Area Wrapper -->
        <div class="lg:pl-64 flex flex-col min-h-screen">

            <!-- Top Navigation Bar -->
            <x-topbar :currentTenant="$currentTenant ?? null" :currentBranch="$currentBranch ?? null" />

            @if(auth()->check() && auth()->user()->must_change_password)
                <div class="bg-amber-50 border-b border-amber-200 px-4 py-2.5 text-xs font-semibold text-amber-900 flex items-center justify-between">
                    <div class="flex items-center gap-2">
                        <span>⚠️ <strong>SECURITY NOTICE:</strong> You are currently using an initial bootstrap password. Please update your password to secure this account.</span>
                    </div>
                    <button type="button" onclick="window.openModal('change-password-modal')" class="btn-primary text-xs py-1 px-3">
                        Change Password Now
                    </button>
                </div>
            @endif

            <!-- Page Main Body -->
            <main class="flex-1 p-4 sm:p-6 lg:p-8 max-w-7xl w-full mx-auto">
                {{ $slot }}
            </main>

            <!-- Footer -->
            <footer class="border-t border-gray-200 bg-white py-3 px-6 text-center text-xs text-gray-500">
                <div class="max-w-7xl mx-auto flex flex-col sm:flex-row items-center justify-between gap-2">
                    <p>© {{ date('Y') }} SalonFlow AI CRM. All rights reserved.</p>
                    <div class="flex items-center gap-4 text-[11px] text-gray-400">
                        <span>Multi-Tenant Architecture</span>
                        <span>•</span>
                        <span>MySQL SaaS</span>
                        <span>•</span>
                        <span>v1.0.0</span>
                    </div>
                </div>
            </footer>
        </div>
    </div>

    <!-- ========================================== -->
    <!-- GLOBAL SEARCH MODAL -->
    <!-- ========================================== -->
    <x-modal id="global-search-modal" title="Search Salon Records" maxWidth="max-w-2xl" subtitle="Quick lookup for clients, appointments, and services">
        <div class="space-y-4">
            <div class="relative">
                <x-icon name="search" class="w-5 h-5 text-gray-400 absolute left-3.5 top-3" />
                <input type="text"
                       id="global-search-input"
                       placeholder="Type a customer name, phone, service, or booking code..."
                       oninput="filterGlobalSearch(this.value)"
                       class="w-full pl-11 pr-4 py-2.5 text-sm bg-gray-50 border border-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-navy focus:bg-white"
                       autofocus>
            </div>

            <!-- Suggested / Quick Results List -->
            <div id="global-search-results" class="divide-y divide-gray-100 max-h-72 overflow-y-auto text-xs">
                <!-- Sample result items -->
                <div class="py-2.5 px-3 hover:bg-gray-50 rounded-lg flex items-center justify-between cursor-pointer" onclick="window.location.href='{{ route('operations.customers') }}'">
                    <div class="flex items-center gap-3">
                        <span class="w-7 h-7 rounded-full bg-indigo-100 text-indigo-700 flex items-center justify-center font-bold text-[11px]">SJ</span>
                        <div>
                            <p class="font-semibold text-gray-900">Sarah Jenkins <span class="text-[10px] bg-indigo-50 text-indigo-700 px-1 py-0.2 rounded border border-indigo-200 ml-1">VIP Diamond</span></p>
                            <p class="text-gray-500 text-[11px]">+1 (555) 892-1201 • 18 visits</p>
                        </div>
                    </div>
                    <span class="text-[10px] text-gray-400">Customer</span>
                </div>

                <div class="py-2.5 px-3 hover:bg-gray-50 rounded-lg flex items-center justify-between cursor-pointer" onclick="window.location.href='{{ route('operations.appointments') }}'">
                    <div class="flex items-center gap-3">
                        <span class="w-7 h-7 rounded-full bg-emerald-100 text-emerald-700 flex items-center justify-center font-bold text-[11px]">APT</span>
                        <div>
                            <p class="font-semibold text-gray-900">APT-2026-101 • Signature Balayage</p>
                            <p class="text-gray-500 text-[11px]">Marcus Vance • Today 10:00 AM • In Progress</p>
                        </div>
                    </div>
                    <span class="text-[10px] text-gray-400">Appointment</span>
                </div>

                <div class="py-2.5 px-3 hover:bg-gray-50 rounded-lg flex items-center justify-between cursor-pointer" onclick="window.location.href='{{ route('operations.services') }}'">
                    <div class="flex items-center gap-3">
                        <span class="w-7 h-7 rounded-full bg-purple-100 text-purple-700 flex items-center justify-center font-bold text-[11px]">SVC</span>
                        <div>
                            <p class="font-semibold text-gray-900">Hydra-Radiance Oxygen Facial</p>
                            <p class="text-gray-500 text-[11px]">75 mins • $165.00 • Chloe Bennett</p>
                        </div>
                    </div>
                    <span class="text-[10px] text-gray-400">Service</span>
                </div>

                <div class="py-2.5 px-3 hover:bg-gray-50 rounded-lg flex items-center justify-between cursor-pointer" onclick="window.location.href='{{ route('inventory.products') }}'">
                    <div class="flex items-center gap-3">
                        <span class="w-7 h-7 rounded-full bg-amber-100 text-amber-700 flex items-center justify-center font-bold text-[11px]">PRD</span>
                        <div>
                            <p class="font-semibold text-gray-900">Moroccan Argan Elixir Serum 100ml</p>
                            <p class="text-gray-500 text-[11px]">SKU-HA-101 • $48.00 • 24 in stock</p>
                        </div>
                    </div>
                    <span class="text-[10px] text-gray-400">Product</span>
                </div>
            </div>
        </div>
        <x-slot name="footer">
            <span class="text-[11px] text-gray-400 mr-auto">Press ESC to dismiss</span>
            <button type="button" onclick="window.closeModal('global-search-modal')" class="btn-secondary text-xs">Close</button>
        </x-slot>
    </x-modal>

    <!-- ========================================== -->
    <!-- AI ASSISTANT QUICK DRAWER / MODAL -->
    <!-- ========================================== -->
    <x-modal id="ai-quick-drawer" title="SalonFlow AI Business Assistant" maxWidth="max-w-xl" subtitle="Live Intelligence & Salon Floor Co-pilot">
        <div class="space-y-4">
            <!-- AI Header card -->
            <div class="p-3.5 rounded-lg text-white" style="background: linear-gradient(135deg, #161E54 0%, #0F153B 100%);">
                <div class="flex items-center justify-between mb-2">
                    <span class="flex items-center gap-2 text-xs font-semibold text-indigo-200">
                        <x-icon name="sparkles" class="w-4 h-4 text-indigo-400" />
                        Neural Voice & Operations Assistant
                    </span>
                    <span class="text-[10px] font-mono bg-emerald-500/20 text-emerald-300 border border-emerald-500/30 px-1.5 py-0.5 rounded">Active</span>
                </div>
                <p class="text-xs text-gray-300 leading-relaxed">
                    "Today we answered 42 calls with 92.8% automatic resolution and booked 18 new appointments without front-desk manual effort."
                </p>
            </div>

            <!-- Quick Action Prompts -->
            <div class="space-y-1.5">
                <span class="text-[11px] font-semibold text-gray-500 uppercase tracking-wider">Suggested Queries</span>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2 text-xs">
                    <button type="button" onclick="askAiAssistant('Show me chair utilization bottlenecks for today')"
                            class="p-2.5 rounded-lg border border-gray-200 bg-gray-50 hover:bg-gray-100 text-left text-gray-700 transition-colors">
                        📊 Chair utilization bottlenecks
                    </button>
                    <button type="button" onclick="askAiAssistant('Draft low stock order for Rosehip Cleanser')"
                            class="p-2.5 rounded-lg border border-gray-200 bg-gray-50 hover:bg-gray-100 text-left text-gray-700 transition-colors">
                        📦 Auto-generate supplier PO
                    </button>
                    <button type="button" onclick="askAiAssistant('Recommend VIP promotion for inactive clients')"
                            class="p-2.5 rounded-lg border border-gray-200 bg-gray-50 hover:bg-gray-100 text-left text-gray-700 transition-colors">
                        💌 Re-engagement SMS blast
                    </button>
                    <button type="button" onclick="askAiAssistant('Forecast revenue for next weekend based on waitlist')"
                            class="p-2.5 rounded-lg border border-gray-200 bg-gray-50 hover:bg-gray-100 text-left text-gray-700 transition-colors">
                        📈 Revenue forecast & staff shifts
                    </button>
                </div>
            </div>

            <!-- AI Response Box -->
            <div id="ai-response-box" class="hidden p-3.5 rounded-lg bg-indigo-50 border border-indigo-200 text-xs text-gray-800 space-y-2">
                <div class="flex items-center gap-1.5 font-bold text-indigo-950">
                    <x-icon name="sparkles" class="w-3.5 h-3.5 text-indigo-600" />
                    <span>AI Assistant Status:</span>
                </div>
                <p id="ai-response-text" class="leading-relaxed"></p>
            </div>
        </div>
        <x-slot name="footer">
            <a href="{{ route('ai.command-center') }}" class="btn-primary text-xs mr-auto">
                <x-icon name="ai" class="w-3.5 h-3.5" /> Open Full AI Command Center
            </a>
            <button type="button" onclick="window.closeModal('ai-quick-drawer')" class="btn-secondary text-xs">Close</button>
        </x-slot>
    </x-modal>

    <!-- ========================================== -->
    <!-- ========================================== -->
    <!-- QUICK MODAL: NEW APPOINTMENT -->
    <!-- ========================================== -->
    @php
        $layoutTenantId = $currentTenant['id'] ?? (auth()->check() ? auth()->user()->tenant_id : null);
        $quickStaff = $layoutTenantId ? \App\Models\Staff::withoutGlobalScopes()->where('tenant_id', $layoutTenantId)->where('is_active', true)->get() : collect();
        $quickServices = $layoutTenantId ? \App\Models\Service::withoutGlobalScopes()->where('tenant_id', $layoutTenantId)->where('is_active', true)->get() : collect();
        $quickCustomers = $layoutTenantId ? \App\Models\Customer::withoutGlobalScopes()->where('tenant_id', $layoutTenantId)->orderBy('first_name')->limit(100)->get() : collect();
        $quickCategories = $layoutTenantId ? \App\Models\ProductCategory::withoutGlobalScopes()->where('tenant_id', $layoutTenantId)->get() : collect();
    @endphp
    <x-modal id="quick-modal-appointment" title="Quick Book Appointment" maxWidth="max-w-lg" subtitle="Create an appointment with instant conflict check">
        <form method="POST" action="{{ route('operations.appointments.store') }}" class="space-y-3.5">
            @csrf
            <div>
                <label class="block text-xs font-semibold text-gray-700 mb-1">Customer</label>
                <select name="customer_id" class="w-full text-xs border border-gray-300 rounded-lg p-2 focus:ring-1 focus:ring-navy" required>
                    <option value="">Select customer...</option>
                    @foreach($quickCustomers as $c)
                        <option value="{{ $c->id }}">{{ $c->first_name }} {{ $c->last_name }} ({{ $c->phone }})</option>
                    @endforeach
                </select>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-semibold text-gray-700 mb-1">Service</label>
                    <select name="service_id" class="w-full text-xs border border-gray-300 rounded-lg p-2 focus:ring-1 focus:ring-navy" required>
                        <option value="">Select service...</option>
                        @foreach($quickServices as $s)
                            <option value="{{ $s->id }}">{{ $s->name }} (${{ number_format($s->price, 2) }}, {{ $s->duration_minutes }}m)</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-700 mb-1">Stylist / Specialist</label>
                    <select name="staff_id" class="w-full text-xs border border-gray-300 rounded-lg p-2 focus:ring-1 focus:ring-navy">
                        <option value="">Any Available Stylist</option>
                        @foreach($quickStaff as $st)
                            <option value="{{ $st->id }}">{{ $st->first_name }} {{ $st->last_name }} ({{ $st->job_title ?? 'Stylist' }})</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-semibold text-gray-700 mb-1">Date</label>
                    <input type="date" name="date" value="{{ date('Y-m-d') }}" class="w-full text-xs border border-gray-300 rounded-lg p-2 focus:ring-1 focus:ring-navy" required>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-700 mb-1">Time Slot</label>
                    <input type="time" name="time" value="14:00" class="w-full text-xs border border-gray-300 rounded-lg p-2 focus:ring-1 focus:ring-navy" required>
                </div>
            </div>

            <div>
                <label class="block text-xs font-semibold text-gray-700 mb-1">Special Notes / Allergies</label>
                <textarea name="notes" rows="2" placeholder="e.g. Sensitive scalp, organic shampoo requested" class="w-full text-xs border border-gray-300 rounded-lg p-2 focus:ring-1 focus:ring-navy"></textarea>
            </div>

            <div class="pt-2 flex justify-end gap-2">
                <button type="button" onclick="window.closeModal('quick-modal-appointment')" class="btn-secondary text-xs">Cancel</button>
                <button type="submit" class="btn-primary text-xs">Confirm Booking</button>
            </div>
        </form>
    </x-modal>

    <!-- ========================================== -->
    <!-- QUICK MODAL: ADD CUSTOMER -->
    <!-- ========================================== -->
    <x-modal id="quick-modal-customer" title="Add New Customer" maxWidth="max-w-md" subtitle="Create customer profile with VIP tier and preferences">
        <form method="POST" action="{{ route('operations.customers.store') }}" class="space-y-3">
            @csrf
            <div class="grid grid-cols-2 gap-2">
                <div>
                    <label class="block text-xs font-semibold text-gray-700 mb-1">First Name</label>
                    <input type="text" name="first_name" placeholder="Jane" class="w-full text-xs border border-gray-300 rounded-lg p-2 focus:ring-1 focus:ring-navy" required>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-700 mb-1">Last Name</label>
                    <input type="text" name="last_name" placeholder="Doe" class="w-full text-xs border border-gray-300 rounded-lg p-2 focus:ring-1 focus:ring-navy">
                </div>
            </div>
            <div>
                <label class="block text-xs font-semibold text-gray-700 mb-1">Phone Number</label>
                <input type="tel" name="phone" placeholder="+1 (555) 000-0000" class="w-full text-xs border border-gray-300 rounded-lg p-2 focus:ring-1 focus:ring-navy" required>
            </div>
            <div>
                <label class="block text-xs font-semibold text-gray-700 mb-1">Email Address</label>
                <input type="email" name="email" placeholder="jane.doe@example.com" class="w-full text-xs border border-gray-300 rounded-lg p-2 focus:ring-1 focus:ring-navy">
            </div>
            <div>
                <label class="block text-xs font-semibold text-gray-700 mb-1">Customer Notes</label>
                <textarea name="notes" rows="2" placeholder="Preferences, style history, remarks..." class="w-full text-xs border border-gray-300 rounded-lg p-2 focus:ring-1 focus:ring-navy"></textarea>
            </div>
            <div class="pt-2 flex justify-end gap-2">
                <button type="button" onclick="window.closeModal('quick-modal-customer')" class="btn-secondary text-xs">Cancel</button>
                <button type="submit" class="btn-primary text-xs">Save Customer</button>
            </div>
        </form>
    </x-modal>

    <!-- ========================================== -->
    <!-- QUICK MODAL: RECORD EXPENSE -->
    <!-- ========================================== -->
    <x-modal id="quick-modal-expense" title="Record Operating Expense" maxWidth="max-w-md" subtitle="Track supplies, maintenance or utilities">
        <form method="POST" action="{{ route('finance.expenses.store') }}" enctype="multipart/form-data" class="space-y-3">
            @csrf
            <div>
                <label class="block text-xs font-semibold text-gray-700 mb-1">Expense Description / Title</label>
                <input type="text" name="description" placeholder="e.g. Shampoo bar re-stock, salon utilities" class="w-full text-xs border border-gray-300 rounded-lg p-2 focus:ring-1 focus:ring-navy" required>
            </div>
            <div class="grid grid-cols-2 gap-2">
                <div>
                    <label class="block text-xs font-semibold text-gray-700 mb-1">Payment Method</label>
                    <select name="payment_method" class="w-full text-xs border border-gray-300 rounded-lg p-2 focus:ring-1 focus:ring-navy">
                        <option value="Cash">Cash from Drawer</option>
                        <option value="Company Card">Company Card</option>
                        <option value="Bank Transfer">Bank Transfer</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-700 mb-1">Amount ($)</label>
                    <input type="number" step="0.01" name="amount" placeholder="150.00" class="w-full text-xs border border-gray-300 rounded-lg p-2 focus:ring-1 focus:ring-navy" required>
                </div>
            </div>
            <div>
                <label class="block text-xs font-semibold text-gray-700 mb-1">Expense Date</label>
                <input type="date" name="expense_date" value="{{ date('Y-m-d') }}" class="w-full text-xs border border-gray-300 rounded-lg p-2 focus:ring-1 focus:ring-navy" required>
            </div>
            <div>
                <label class="block text-xs font-semibold text-gray-700 mb-1">Attach Receipt</label>
                <input type="file" name="receipt" class="w-full text-xs text-gray-500 file:mr-2 file:py-1 file:px-2 file:rounded-md file:border-0 file:text-xs file:bg-gray-100 file:text-gray-700 hover:file:bg-gray-200">
            </div>
            <div class="pt-2 flex justify-end gap-2">
                <button type="button" onclick="window.closeModal('quick-modal-expense')" class="btn-secondary text-xs">Cancel</button>
                <button type="submit" class="btn-primary text-xs">Record Expense</button>
            </div>
        </form>
    </x-modal>

    <!-- ========================================== -->
    <!-- QUICK MODAL: DAILY CLOSING SHEET -->
    <!-- ========================================== -->
    <x-modal id="quick-modal-closing" title="Daily Register Closing Sheet" maxWidth="max-w-md" subtitle="Reconcile daily cash register drawer and card batches">
        <div class="space-y-3 text-xs">
            <div class="p-3 bg-gray-50 rounded-lg border border-gray-200 space-y-2">
                <div class="flex justify-between font-medium"><span>Register Opening Float:</span> <span>$250.00</span></div>
                <div class="flex justify-between font-medium"><span>Total Cash Collected Today:</span> <span class="text-emerald-700 font-bold">$1,120.00</span></div>
                <div class="flex justify-between font-medium"><span>Total Card / Electronic:</span> <span>$3,730.00</span></div>
                <div class="border-t border-gray-200 pt-1 flex justify-between font-bold text-gray-900 text-sm">
                    <span>Expected Cash in Drawer:</span> <span>$1,370.00</span>
                </div>
            </div>
            <div>
                <label class="block font-semibold text-gray-700 mb-1">Actual Physical Cash Counted ($)</label>
                <input type="number" step="0.01" value="1370.00" class="w-full text-xs border border-gray-300 rounded-lg p-2 focus:ring-1 focus:ring-navy font-mono font-bold">
            </div>
            <div>
                <label class="block font-semibold text-gray-700 mb-1">Closing Notes / Discrepancies</label>
                <textarea rows="2" placeholder="e.g. Perfect match, all receipts verified" class="w-full text-xs border border-gray-300 rounded-lg p-2"></textarea>
            </div>
        </div>
        <x-slot name="footer">
            <button type="button" onclick="window.closeModal('quick-modal-closing')" class="btn-secondary text-xs">Cancel</button>
            <button type="button" onclick="window.closeModal('quick-modal-closing'); window.showToast('Daily closing sheet finalized & exported!', 'success');" class="btn-primary text-xs">
                Close Register & Finalize
            </button>
        </x-slot>
    </x-modal>

    <!-- ========================================== -->
    <!-- QUICK MODAL: ADD PRODUCT -->
    <!-- ========================================== -->
    <x-modal id="quick-modal-product" title="Add Retail Product" maxWidth="max-w-md" subtitle="Create product SKU and set reorder alert thresholds">
        <form method="POST" action="{{ route('inventory.products.store') }}" class="space-y-3">
            @csrf
            <div>
                <label class="block text-xs font-semibold text-gray-700 mb-1">Product Name</label>
                <input type="text" name="name" placeholder="e.g. Silk Protein Leave-In Conditioner" class="w-full text-xs border border-gray-300 rounded-lg p-2 focus:ring-1 focus:ring-navy" required>
            </div>
            <div class="grid grid-cols-2 gap-2">
                <div>
                    <label class="block text-xs font-semibold text-gray-700 mb-1">Category</label>
                    <select name="category_id" class="w-full text-xs border border-gray-300 rounded-lg p-2">
                        <option value="">Select category...</option>
                        @foreach($quickCategories as $qc)
                            <option value="{{ $qc->id }}">{{ $qc->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-700 mb-1">SKU Code</label>
                    <input type="text" name="sku" placeholder="SKU-PRD-105" class="w-full text-xs border border-gray-300 rounded-lg p-2 font-mono">
                </div>
            </div>
            <div class="grid grid-cols-2 gap-2">
                <div>
                    <label class="block text-xs font-semibold text-gray-700 mb-1">Cost Price ($)</label>
                    <input type="number" step="0.01" name="cost_price" placeholder="12.00" class="w-full text-xs border border-gray-300 rounded-lg p-2" required>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-700 mb-1">Retail Price ($)</label>
                    <input type="number" step="0.01" name="retail_price" placeholder="32.00" class="w-full text-xs border border-gray-300 rounded-lg p-2" required>
                </div>
            </div>
            <div class="grid grid-cols-2 gap-2">
                <div>
                    <label class="block text-xs font-semibold text-gray-700 mb-1">Initial Stock</label>
                    <input type="number" name="stock_quantity" placeholder="20" class="w-full text-xs border border-gray-300 rounded-lg p-2">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-700 mb-1">Min Alert Level</label>
                    <input type="number" name="low_stock_threshold" placeholder="5" class="w-full text-xs border border-gray-300 rounded-lg p-2">
                </div>
            </div>
            <div class="pt-2 flex justify-end gap-2">
                <button type="button" onclick="window.closeModal('quick-modal-product')" class="btn-secondary text-xs">Cancel</button>
                <button type="submit" class="btn-primary text-xs">Save Product</button>
            </div>
        </form>
    </x-modal>

    <!-- ========================================== -->
    <!-- CHANGE PASSWORD MODAL -->
    <!-- ========================================== -->
    <x-modal id="change-password-modal" title="Change Account Password" maxWidth="max-w-md" subtitle="Ensure your new password contains at least 8 characters">
        <form method="POST" action="{{ route('change-password') }}" class="space-y-4 text-xs">
            @csrf
            <div>
                <label class="block font-semibold text-gray-700 mb-1">Current Password</label>
                <input type="password" name="current_password" required placeholder="••••••••••••"
                       class="w-full px-3 py-2 bg-gray-50 border border-gray-200 rounded-lg text-gray-900 focus:outline-none focus:ring-1 focus:ring-navy focus:bg-white text-xs">
            </div>

            <div>
                <label class="block font-semibold text-gray-700 mb-1">New Password (Min 8 characters)</label>
                <input type="password" name="password" required placeholder="••••••••••••"
                       class="w-full px-3 py-2 bg-gray-50 border border-gray-200 rounded-lg text-gray-900 focus:outline-none focus:ring-1 focus:ring-navy focus:bg-white text-xs">
            </div>

            <div>
                <label class="block font-semibold text-gray-700 mb-1">Confirm New Password</label>
                <input type="password" name="password_confirmation" required placeholder="••••••••••••"
                       class="w-full px-3 py-2 bg-gray-50 border border-gray-200 rounded-lg text-gray-900 focus:outline-none focus:ring-1 focus:ring-navy focus:bg-white text-xs">
            </div>

            <div class="pt-2 flex items-center justify-end gap-2">
                <button type="button" onclick="window.closeModal('change-password-modal')" class="btn-secondary text-xs">Cancel</button>
                <button type="submit" class="btn-primary text-xs">Update Password</button>
            </div>
        </form>
    </x-modal>

    <!-- Inline scripts for live clock and demo search -->
    <script>
        function updateClock() {
            const el = document.getElementById('live-time-display');
            if (el) {
                const now = new Date();
                el.innerText = now.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });
            }
        }
        setInterval(updateClock, 1000);

        function filterGlobalSearch(term) {
            const results = document.getElementById('global-search-results');
            if (!results) return;
            const items = results.children;
            const lower = term.toLowerCase().trim();
            for (let i = 0; i < items.length; i++) {
                if (!lower || items[i].innerText.toLowerCase().includes(lower)) {
                    items[i].style.display = '';
                } else {
                    items[i].style.display = 'none';
                }
            }
        }

        function askAiAssistant(query) {
            const box = document.getElementById('ai-response-box');
            const text = document.getElementById('ai-response-text');
            if (box && text) {
                box.classList.remove('hidden');
                text.innerText = 'AI Telephony & Reasoning Engine is currently Not Connected. Configure your AI provider credentials in AI Settings to enable automated assistant queries.';
            }
        }
    </script>

    @stack('scripts')
</body>
</html>
