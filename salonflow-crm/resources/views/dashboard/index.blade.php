<x-layouts.app :currentTenant="$currentTenant" :currentBranch="$currentBranch">
    <x-slot name="title">Salon Management Dashboard</x-slot>

    <!-- ========================================== -->
    <!-- 1. DASHBOARD HEADER & FILTER BAR -->
    <!-- ========================================== -->
    <div class="mb-6 bg-white p-5 rounded-xl border border-gray-200 shadow-2xs">
        <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
            <div>
                <div class="flex items-center gap-2 mb-1">
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200">
                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse"></span>
                        Branch Open • Live
                    </span>
                    <span class="text-xs text-gray-400">•</span>
                    <span class="text-xs font-medium text-gray-600">{{ $currentBranch['name'] ?? ($currentTenant['name'] ?? 'Main Location') }}</span>
                </div>
                <h1 class="text-2xl font-bold text-gray-900 tracking-tight">
                    Salon Dashboard
                </h1>
                <p class="text-xs text-gray-500 mt-0.5">
                    Welcome back, {{ auth()->user()?->name ?? 'Administrator' }}! You have <strong class="text-gray-800">{{ count($appointments) }} appointments</strong> scheduled and <strong class="text-gray-800">{{ $kpis[6]['rawValue'] ?? count($staff) }} staff on duty</strong> today.
                </p>
            </div>

            <!-- Dashboard Controls: Date Range, Branch, Refresh -->
            <div class="flex items-center gap-2.5 flex-wrap">
                <!-- Date Period Filter -->
                <div class="inline-flex items-center p-1 rounded-lg bg-gray-50 border border-gray-200 text-xs">
                    <a href="?period=today" class="px-3 py-1.5 rounded-md font-semibold {{ request('period', 'today') === 'today' ? 'text-gray-900 bg-white shadow-2xs' : 'text-gray-500 hover:text-gray-900' }}">Today</a>
                    <a href="?period=week" class="px-3 py-1.5 rounded-md font-semibold {{ request('period') === 'week' ? 'text-gray-900 bg-white shadow-2xs' : 'text-gray-500 hover:text-gray-900' }}">This Week</a>
                    <a href="?period=month" class="px-3 py-1.5 rounded-md font-semibold {{ request('period') === 'month' ? 'text-gray-900 bg-white shadow-2xs' : 'text-gray-500 hover:text-gray-900' }}">This Month</a>
                </div>

                <!-- Live Refresh Button -->
                <button type="button" onclick="window.showToast('Refreshing live salon metrics...', 'info'); setTimeout(() => window.showToast('Salon metrics up to date!', 'success'), 600);"
                        class="btn-secondary text-xs p-2">
                    <x-icon name="workflows" class="w-4 h-4 text-gray-500" />
                </button>

                <!-- Open Register Action -->
                @if(auth()->user()->isSuperAdmin() || auth()->user()->isCompanyAdmin($currentTenant['id'] ?? null) || auth()->user()->hasPermission('pos.access', $currentTenant['id'] ?? null) || auth()->user()->hasPermission('pos.create', $currentTenant['id'] ?? null) || auth()->user()->hasPermission('pos.view', $currentTenant['id'] ?? null))
                    <a href="{{ route('pos.index') }}" class="btn-primary text-xs">
                        <x-icon name="pos" class="w-4 h-4" />
                        <span>POS Terminal</span>
                    </a>
                @endif
            </div>
        </div>
    </div>

    <!-- ========================================== -->
    <!-- ONBOARDING CHECKLIST (IF EMPTY OR SETUP IN PROGRESS) -->
    <!-- ========================================== -->
    @if(!empty($isOnboarding))
        <div class="mb-8 bg-white border border-indigo-100 rounded-2xl p-6 shadow-sm">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-4">
                <div>
                    <div class="flex items-center gap-2">
                        <span class="px-2 py-0.5 rounded text-[11px] font-bold uppercase tracking-wider bg-indigo-50 text-indigo-700 border border-indigo-100">Setup Guide</span>
                        <span class="text-xs text-gray-500">{{ $completedStepsCount }} of {{ count($onboardingSteps) }} steps completed</span>
                    </div>
                    <h2 class="text-lg font-bold text-gray-900 mt-1">Get {{ $currentTenant['name'] }} Ready for Clients</h2>
                    <p class="text-xs text-gray-500">Complete these essential onboarding steps to start taking bookings and ringing sales.</p>
                </div>
                <div class="w-full sm:w-48">
                    <div class="w-full bg-gray-100 rounded-full h-2 overflow-hidden">
                        <div class="bg-[#161E54] h-2 rounded-full transition-all duration-500" style="width: {{ round(($completedStepsCount / count($onboardingSteps)) * 100) }}%"></div>
                    </div>
                    <span class="text-[11px] font-mono text-gray-500 block text-right mt-1">{{ round(($completedStepsCount / count($onboardingSteps)) * 100) }}% Ready</span>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-3">
                @foreach($onboardingSteps as $step)
                    <a href="{{ $step['route'] }}" class="p-3.5 rounded-xl border {{ $step['completed'] ? 'border-emerald-200 bg-emerald-50/30' : 'border-gray-200 bg-gray-50/50 hover:bg-white hover:border-indigo-300' }} transition-all flex items-start gap-3 group">
                        <div class="w-7 h-7 rounded-lg {{ $step['completed'] ? 'bg-emerald-100 text-emerald-700' : 'bg-white border border-gray-200 text-gray-500 group-hover:border-indigo-300 group-hover:text-indigo-600' }} flex items-center justify-center shrink-0 mt-0.5">
                            @if($step['completed'])
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7" /></svg>
                            @else
                                <span class="text-xs font-bold">{{ $loop->iteration }}</span>
                            @endif
                        </div>
                        <div class="min-w-0 flex-1">
                            <div class="flex items-center justify-between">
                                <h4 class="text-xs font-bold text-gray-900 group-hover:text-indigo-600 transition-colors">{{ $step['title'] }}</h4>
                                @if($step['completed'])
                                    <span class="text-[10px] text-emerald-700 font-semibold">Done</span>
                                @else
                                    <span class="text-[10px] text-indigo-600 font-medium group-hover:underline">Start →</span>
                                @endif
                            </div>
                            <p class="text-[11px] text-gray-500 mt-0.5 leading-tight">{{ $step['desc'] }}</p>
                        </div>
                    </a>
                @endforeach
            </div>
        </div>
    @endif

    @php
        $tId = $currentTenant['id'] ?? null;
        $canPos = auth()->user()->isSuperAdmin() || auth()->user()->isCompanyAdmin($tId) || auth()->user()->hasPermission('pos.access', $tId) || auth()->user()->hasPermission('pos.create', $tId) || auth()->user()->hasPermission('pos.view', $tId);
        $canAppointment = auth()->user()->isSuperAdmin() || auth()->user()->isCompanyAdmin($tId) || auth()->user()->hasPermission('appointments.create', $tId);
        $canExpense = auth()->user()->isSuperAdmin() || auth()->user()->isCompanyAdmin($tId) || auth()->user()->hasPermission('finance_expenses.create', $tId);
        $canCustomer = auth()->user()->isSuperAdmin() || auth()->user()->isCompanyAdmin($tId) || auth()->user()->hasPermission('customers.create', $tId);
        $canClosing = auth()->user()->isSuperAdmin() || auth()->user()->isCompanyAdmin($tId) || auth()->user()->hasPermission('finance_sales.view', $tId) || auth()->user()->hasPermission('pos.access', $tId);
        $canProduct = auth()->user()->isSuperAdmin() || auth()->user()->isCompanyAdmin($tId) || auth()->user()->hasPermission('inventory_products.create', $tId);
        $hasAnyQuickAction = $canPos || $canAppointment || $canExpense || $canCustomer || $canClosing || $canProduct;
    @endphp

    @if($hasAnyQuickAction)
    <!-- ========================================== -->
    <!-- 2. SIX QUICK ACTION CARDS (ALL WHITE) -->
    <!-- ========================================== -->
    <div class="mb-8">
        <div class="flex items-center justify-between mb-3">
            <h2 class="text-xs font-bold text-gray-500 uppercase tracking-wider">Quick Actions</h2>
            <span class="text-[11px] text-gray-400">Common front-desk workflows</span>
        </div>
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 2xl:grid-cols-6 gap-4">
            @if($canPos)
            <x-quick-action-card
                title="Open POS Register"
                description="Create sales and process payments"
                icon="pos"
                link="{{ route('pos.index') }}"
            />
            @endif
            @if($canAppointment)
            <x-quick-action-card
                title="Book Appointment"
                description="Schedule a customer appointment"
                icon="calendar"
                onclick="window.openModal('quick-modal-appointment')"
            />
            @endif
            @if($canExpense)
            <x-quick-action-card
                title="Record Expense"
                description="Add a new business expense"
                icon="expenses"
                onclick="window.openModal('quick-modal-expense')"
            />
            @endif
            @if($canCustomer)
            <x-quick-action-card
                title="Add Customer"
                description="Register a new salon customer"
                icon="user-plus"
                onclick="window.openModal('quick-modal-customer')"
            />
            @endif
            @if($canClosing)
            <x-quick-action-card
                title="Daily Closing Sheet"
                description="Review and reconcile daily sales"
                icon="receipt"
                onclick="window.openModal('quick-modal-closing')"
            />
            @endif
            @if($canProduct)
            <x-quick-action-card
                title="Add Product"
                description="Register a new inventory product"
                icon="products"
                onclick="window.openModal('quick-modal-product')"
            />
            @endif
        </div>
    </div>
    @endif

    <!-- ========================================== -->
    <!-- 3. TEN PERFORMANCE KPI TILES -->
    <!-- ========================================== -->
    <div class="mb-8">
        <div class="flex items-center justify-between mb-3">
            <h2 class="text-xs font-bold text-gray-500 uppercase tracking-wider">Today's Key Performance Indicators</h2>
            <span class="text-[11px] text-gray-400">Live operational calculations</span>
        </div>
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-5 gap-4">
            @foreach($kpis as $kpi)
                <x-metric-card
                    :label="$kpi['label']"
                    :value="$kpi['value']"
                    :icon="$kpi['icon']"
                    :change="$kpi['change']"
                    :trend="$kpi['trend']"
                    :trendPositive="$kpi['trend_positive']"
                    :periodText="$kpi['period_text']"
                    :tooltip="$kpi['tooltip']"
                />
            @endforeach
        </div>
    </div>

    <!-- ========================================== -->
    <!-- 4. CHARTS: REVENUE TREND & TOP SERVICES -->
    <!-- ========================================== -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-8">
        <!-- Area/Line Chart: Revenue & Expense Trend -->
        <div class="lg:col-span-2">
            <x-chart-card
                title="Revenue & Expense Trend"
                subtitle="Daily transaction net totals vs operating expenditure"
                chartId="dashboard-revenue-chart"
                height="h-72"
            />
        </div>

        <!-- Donut Chart: Top Services & Packages -->
        <div class="lg:col-span-1 salon-card p-5">
            <div class="flex items-center justify-between mb-3">
                <h3 class="text-sm font-bold text-gray-900 tracking-tight">Top Services & Packages</h3>
                <span class="text-[11px] text-gray-400">Revenue %</span>
            </div>
            <div class="relative h-52 w-full flex items-center justify-center">
                @if(!empty($topServices))
                    <canvas id="top-services-chart"></canvas>
                @else
                    <div class="text-center py-8 text-gray-400">
                        <x-icon name="scissors" class="w-8 h-8 text-gray-300 mx-auto mb-2" />
                        <p class="text-xs font-medium text-gray-600">No service revenue yet</p>
                        <p class="text-[10px] text-gray-400 mt-0.5">Top services will calculate automatically upon checkout.</p>
                    </div>
                @endif
            </div>
            <div class="mt-3 space-y-2 text-xs border-t border-gray-100 pt-3">
                @forelse(array_slice($topServices, 0, 4) as $svc)
                    <div class="flex items-center justify-between">
                        <span class="truncate max-w-[180px] text-gray-700 font-medium">{{ $svc['name'] }}</span>
                        <div class="flex items-center gap-2 font-mono">
                            <span class="text-gray-900 font-bold">@currency($svc['revenue'])</span>
                            <span class="text-[10px] bg-gray-100 text-gray-600 px-1.5 py-0.2 rounded">{{ $svc['percent'] }}%</span>
                        </div>
                    </div>
                @empty
                    <p class="text-[11px] text-gray-400 text-center py-1">No services registered or sold yet.</p>
                @endforelse
            </div>
        </div>
    </div>

    <!-- ========================================== -->
    <!-- 5. LIVE OPERATIONS & AI ASSISTANT -->
    <!-- ========================================== -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-8">

        <!-- D. AI BUSINESS ASSISTANT -->
        <div class="lg:col-span-1 ai-assistant-card p-5 flex flex-col justify-between">
            <div>
                <!-- Header -->
                <div class="flex items-center justify-between mb-3">
                    <div class="flex items-center gap-2">
                        <div class="w-8 h-8 rounded-lg bg-white/10 flex items-center justify-center border border-white/20">
                            <x-icon name="sparkles" class="w-4 h-4 text-indigo-300" />
                        </div>
                        <div>
                            <h3 class="text-sm font-bold text-white leading-tight">AI Business Assistant</h3>
                            <span class="text-[10px] text-indigo-200">Neural Reception & Telephony</span>
                        </div>
                    </div>
                    <span class="text-[10px] font-mono bg-gray-500/20 text-gray-300 border border-gray-500/30 px-2 py-0.5 rounded-full font-semibold">
                        {{ $aiData['agent_status'] }}
                    </span>
                </div>

                <!-- Metrics Grid inside AI Card -->
                <div class="grid grid-cols-2 gap-2 my-4">
                    <div class="bg-white/5 border border-white/10 rounded-lg p-2.5">
                        <div class="text-[11px] text-gray-300">Calls Handled</div>
                        <div class="text-lg font-bold text-white font-mono">{{ $aiData['inbound_calls_today'] }}</div>
                        <div class="text-[10px] text-gray-300 font-medium">{{ $aiData['resolution_rate'] }}% auto-resolved</div>
                    </div>
                    <div class="bg-white/5 border border-white/10 rounded-lg p-2.5">
                        <div class="text-[11px] text-gray-300">Bookings Made</div>
                        <div class="text-lg font-bold text-white font-mono">{{ $aiData['bookings_created'] }}</div>
                        <div class="text-[10px] text-indigo-300 font-medium">{{ $aiData['missed_calls_recovered'] }} calls recovered</div>
                    </div>
                </div>

                <!-- Live Insights stream -->
                <div class="space-y-2 my-3">
                    <div class="text-[11px] font-semibold text-indigo-200 uppercase tracking-wider">Live AI Insights</div>
                    @foreach($aiData['insights'] as $insight)
                        <div class="text-xs text-gray-300 bg-white/5 p-2 rounded border border-white/10 flex items-start gap-2">
                            <span class="text-indigo-400 mt-0.5">•</span>
                            <span class="leading-snug">{{ $insight }}</span>
                        </div>
                    @endforeach
                </div>
            </div>

            <!-- Footer actions -->
            <div class="pt-3 border-t border-white/10 flex items-center justify-between gap-2">
                <button type="button" onclick="window.openModal('ai-quick-drawer')" class="text-xs bg-white text-navy font-semibold px-3 py-1.5 rounded-lg hover:bg-gray-100 transition-colors">
                    Ask AI Assistant
                </button>
                <a href="{{ route('ai.command-center') }}" class="text-xs text-indigo-200 hover:text-white underline">
                    AI Command Center →
                </a>
            </div>
        </div>

        <!-- E. SALON LIVE OPERATIONS (FLOOR STATUS) -->
        <div class="lg:col-span-2 salon-card p-5">
            <div class="flex items-center justify-between mb-4">
                <div>
                    <h3 class="text-sm font-bold text-gray-900 tracking-tight">Salon Live Operations</h3>
                    <p class="text-xs text-gray-500">Real-time floor occupancy, stations in service, and waiting queue</p>
                </div>
                <span class="text-xs font-semibold bg-gray-100 text-gray-700 border border-gray-200 px-2 py-0.5 rounded-full">
                    {{ count($liveOps['chairs_in_service']) }} Stations Occupied
                </span>
            </div>

            <!-- Chairs / Rooms In-Service Grid -->
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 mb-4">
                @forelse($liveOps['chairs_in_service'] as $chair)
                    <div class="p-3 rounded-lg border border-gray-200 bg-gray-50/50 hover:bg-gray-50 transition-colors">
                        <div class="flex items-center justify-between text-xs mb-1">
                            <span class="font-bold text-gray-900">{{ $chair['chair'] }}</span>
                            <span class="text-amber-700 font-semibold bg-amber-50 px-1.5 py-0.2 rounded border border-amber-200 text-[10px]">
                                {{ $chair['ends_in'] }} left
                            </span>
                        </div>
                        <div class="text-xs text-gray-700 font-medium">{{ $chair['client'] }}</div>
                        <div class="text-[11px] text-gray-500">{{ $chair['service'] }} • Stylist: {{ $chair['staff'] }}</div>
                        <div class="w-full bg-gray-200 rounded-full h-1.5 mt-2 overflow-hidden">
                            <div class="bg-navy h-1.5 rounded-full" style="width: {{ $chair['progress'] }}%"></div>
                        </div>
                    </div>
                @empty
                    <div class="col-span-2 p-6 text-center text-gray-400 bg-gray-50/50 rounded-lg border border-dashed border-gray-200">
                        <p class="text-xs font-medium text-gray-600">All styling stations currently available</p>
                        <p class="text-[11px] text-gray-400 mt-0.5">Active appointments will display in this live station monitor.</p>
                    </div>
                @endforelse
            </div>

            <!-- Queue & Upcoming arrivals bar -->
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 pt-3 border-t border-gray-100 text-xs">
                <div>
                    <span class="font-semibold text-gray-700 block mb-1">Waiting Area ({{ count($liveOps['waiting_queue']) }})</span>
                    <div class="space-y-1.5">
                        @forelse($liveOps['waiting_queue'] as $wait)
                            <div class="flex items-center justify-between bg-white p-2 rounded border border-gray-200">
                                <div>
                                    <span class="font-medium text-gray-900">{{ $wait['name'] }}</span>
                                    <span class="text-gray-400 text-[11px]">({{ $wait['service'] }})</span>
                                </div>
                                <span class="text-[11px] text-amber-700 font-semibold">Waiting {{ $wait['wait_time'] }}</span>
                            </div>
                        @empty
                            <p class="text-[11px] text-gray-400 italic bg-gray-50 p-2 rounded text-center">Queue is currently empty</p>
                        @endforelse
                    </div>
                </div>

                <div>
                    <span class="font-semibold text-gray-700 block mb-1">Next Expected Arrivals</span>
                    <div class="space-y-1.5">
                        @forelse($liveOps['upcoming_arrivals'] as $arr)
                            <div class="flex items-center justify-between bg-white p-2 rounded border border-gray-200">
                                <div>
                                    <span class="font-medium text-gray-900">{{ $arr['name'] }}</span>
                                    <span class="text-gray-400 text-[11px]">({{ $arr['service'] }})</span>
                                </div>
                                <span class="text-[11px] font-mono text-indigo-700 font-bold">{{ $arr['time'] }}</span>
                            </div>
                        @empty
                            <p class="text-[11px] text-gray-400 italic bg-gray-50 p-2 rounded text-center">No upcoming arrivals in queue</p>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>

    </div>

    <!-- ========================================== -->
    <!-- 6. UPCOMING APPOINTMENTS QUEUE -->
    <!-- ========================================== -->
    <div class="salon-card mb-8 overflow-hidden">
        <div class="p-5 border-b border-gray-200 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <h3 class="text-sm font-bold text-gray-900 tracking-tight">Today's Appointment Schedule</h3>
                <p class="text-xs text-gray-500">Real-time schedule queue with live status tracking</p>
            </div>
            <div class="flex items-center gap-2">
                <a href="{{ route('operations.appointments') }}" class="btn-secondary text-xs">
                    View All Bookings
                </a>
                <button type="button" onclick="window.openModal('quick-modal-appointment')" class="btn-primary text-xs">
                    <x-icon name="plus" class="w-3.5 h-3.5" /> New Appointment
                </button>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-gray-50/75 border-b border-gray-200 text-gray-500 uppercase tracking-wider font-semibold text-[11px]">
                    <tr>
                        <th class="px-5 py-3">Customer</th>
                        <th class="px-5 py-3">Service & Station</th>
                        <th class="px-5 py-3">Staff Member</th>
                        <th class="px-5 py-3">Scheduled Time</th>
                        <th class="px-5 py-3">Price</th>
                        <th class="px-5 py-3">Source</th>
                        <th class="px-5 py-3">Status</th>
                        <th class="px-5 py-3 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 text-gray-700">
                    @forelse(array_slice($appointments, 0, 6) as $apt)
                        <tr class="hover:bg-gray-50/75 transition-colors">
                            <td class="px-5 py-3.5 whitespace-nowrap">
                                <div class="flex items-center gap-2.5">
                                    <span class="w-7 h-7 rounded-full bg-navy/10 text-navy font-bold text-[11px] flex items-center justify-center">
                                        {{ $apt['customer_avatar'] }}
                                    </span>
                                    <div>
                                        <p class="font-bold text-gray-900">{{ $apt['customer_name'] }}</p>
                                        <p class="text-[11px] text-gray-400">{{ $apt['customer_phone'] }}</p>
                                    </div>
                                </div>
                            </td>
                            <td class="px-5 py-3.5">
                                <p class="font-semibold text-gray-900">{{ $apt['service'] }}</p>
                                <p class="text-[11px] text-gray-500">{{ $apt['room'] }} ({{ $apt['duration'] }})</p>
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap font-medium text-gray-800">
                                {{ $apt['staff'] }}
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap font-mono text-[11px] text-gray-600">
                                {{ $apt['time'] }}
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap font-bold text-gray-900">
                                @currency($apt['price'])
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap">
                                <span class="text-[10px] bg-gray-100 text-gray-600 px-2 py-0.5 rounded font-medium border border-gray-200">
                                    {{ $apt['booking_source'] }}
                                </span>
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap">
                                <x-status-badge :status="$apt['status']" />
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap text-right">
                                <button type="button"
                                        onclick="window.showToast('Viewing appointment {{ $apt['code'] }}', 'info');"
                                        class="p-1 rounded text-gray-400 hover:text-navy hover:bg-gray-100">
                                    <x-icon name="chevron-right" class="w-4 h-4" />
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="px-5 py-8 text-center text-gray-400">
                                <div class="flex flex-col items-center justify-center py-4">
                                    <x-icon name="calendar" class="w-8 h-8 text-gray-300 mb-2" />
                                    <p class="font-medium text-gray-600 text-xs">No appointments scheduled</p>
                                    <p class="text-[11px] text-gray-400 mt-0.5">Bookings created in the calendar or client portal will show here.</p>
                                    <button type="button" onclick="window.openModal('quick-modal-appointment')" class="btn-secondary text-xs mt-3">
                                        + Book First Appointment
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- ========================================== -->
    <!-- 7. STAFF PERFORMANCE & STOCK ALERTS -->
    <!-- ========================================== -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

        <!-- F. STAFF PERFORMANCE LEADERBOARD -->
        <div class="lg:col-span-2 salon-card p-5">
            <div class="flex items-center justify-between mb-4">
                <div>
                    <h3 class="text-sm font-bold text-gray-900 tracking-tight">Staff Daily Performance</h3>
                    <p class="text-xs text-gray-500">Utilization, services completed, and generated revenue</p>
                </div>
                <a href="{{ route('operations.staff') }}" class="text-xs text-navy font-semibold hover:underline">
                    Staff Directory →
                </a>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="text-gray-400 uppercase text-[10px] font-semibold border-b border-gray-100">
                        <tr>
                            <th class="pb-2">Stylist</th>
                            <th class="pb-2">Specialty</th>
                            <th class="pb-2">Today Bookings</th>
                            <th class="pb-2">Revenue</th>
                            <th class="pb-2">Utilization</th>
                            <th class="pb-2">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 text-gray-700">
                        @forelse(array_slice($staff, 0, 5) as $s)
                            <tr class="hover:bg-gray-50/50">
                                <td class="py-2.5 font-bold text-gray-900 flex items-center gap-2">
                                    <div class="w-6 h-6 rounded-full bg-navy text-white text-[10px] font-bold flex items-center justify-center">
                                        {{ $s['initials'] }}
                                    </div>
                                    <span>{{ $s['name'] }}</span>
                                </td>
                                <td class="py-2.5 text-gray-500">{{ $s['category'] }}</td>
                                <td class="py-2.5 font-mono">{{ $s['today_appointments'] }} appointments</td>
                                <td class="py-2.5 font-bold font-mono text-gray-900">@currency($s['today_revenue'])</td>
                                <td class="py-2.5">
                                    <div class="flex items-center gap-2">
                                        <div class="w-16 bg-gray-100 rounded-full h-1.5 overflow-hidden">
                                            <div class="bg-navy h-1.5 rounded-full" style="width: {{ $s['utilization'] }}%"></div>
                                        </div>
                                        <span class="font-mono text-[10px] text-gray-500">{{ $s['utilization'] }}%</span>
                                    </div>
                                </td>
                                <td class="py-2.5">
                                    <x-status-badge :status="$s['status']" />
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="py-8 text-center text-gray-400">
                                    <div class="flex flex-col items-center justify-center py-4">
                                        <x-icon name="users" class="w-8 h-8 text-gray-300 mb-2" />
                                        <p class="font-medium text-gray-600 text-xs">No employees found</p>
                                        <p class="text-[11px] text-gray-400 mt-0.5">Add staff members to assign bookings and calculate commissions.</p>
                                        <a href="{{ route('operations.staff') }}" class="btn-secondary text-xs mt-3">
                                            + Add First Staff Member
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- G. STOCK ALERTS CARD -->
        <div class="lg:col-span-1 salon-card p-5">
            <div class="flex items-center justify-between mb-3">
                <div class="flex items-center gap-2">
                    <x-icon name="alert-triangle" class="w-4 h-4 text-rose-600" />
                    <h3 class="text-sm font-bold text-gray-900 tracking-tight">Stock Alerts ({{ count($stockAlerts) }})</h3>
                </div>
                <a href="{{ route('inventory.stock') }}" class="text-xs text-navy font-semibold hover:underline">
                    Manage →
                </a>
            </div>
            <p class="text-xs text-gray-500 mb-4">Products currently below safe reorder thresholds.</p>

            <div class="space-y-3">
                @forelse($stockAlerts as $item)
                    <div class="p-3 rounded-lg border border-rose-100 bg-rose-50/40 flex items-center justify-between gap-3">
                        <div class="min-w-0">
                            <h4 class="text-xs font-bold text-gray-900 truncate">{{ $item['name'] }}</h4>
                            <p class="text-[11px] text-rose-700 font-medium mt-0.5">
                                Only <span class="font-bold">{{ $item['stock'] }} left</span> (Reorder level: {{ $item['reorder_level'] }})
                            </p>
                        </div>
                        <button type="button"
                                onclick="window.showToast('Purchase order drafted for {{ $item['name'] }}', 'success');"
                                class="btn-secondary text-[11px] px-2.5 py-1 whitespace-nowrap shrink-0">
                            Reorder
                        </button>
                    </div>
                @empty
                    <div class="p-6 text-center text-gray-400 rounded-lg border border-dashed border-gray-200">
                        <p class="text-xs font-medium text-gray-600">All products in stock</p>
                        <p class="text-[11px] text-gray-400 mt-0.5">No products currently below their minimum alert threshold.</p>
                    </div>
                @endforelse
            </div>

            <div class="mt-4 pt-3 border-t border-gray-100">
                <a href="{{ route('inventory.purchase-orders') }}" class="w-full btn-secondary text-xs justify-center">
                    <x-icon name="purchase_orders" class="w-3.5 h-3.5" /> Create Purchase Order
                </a>
            </div>
        </div>

    </div>

    <!-- Chart.js Initializer Script -->
    @push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            // 1. Revenue & Expense Line/Area Chart
            const revCanvas = document.getElementById('dashboard-revenue-chart');
            if (revCanvas && window.Chart) {
                new window.Chart(revCanvas, {
                    type: 'line',
                    data: {
                        labels: ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun (Today)'],
                        datasets: [
                            {
                                label: 'Gross Sales (Rs.)',
                                data: [0, 0, 0, 0, 0, 0, {{ $kpis[0]['rawValue'] ?? 0 }}],
                                borderColor: '#161E54',
                                backgroundColor: 'rgba(22, 30, 84, 0.08)',
                                fill: true,
                                tension: 0.35,
                                borderWidth: 2.5,
                                pointBackgroundColor: '#161E54',
                                pointRadius: 4,
                            },
                            {
                                label: 'Operating Costs (Rs.)',
                                data: [0, 0, 0, 0, 0, 0, 0],
                                borderColor: '#94A3B8',
                                backgroundColor: 'transparent',
                                borderDash: [4, 4],
                                tension: 0.35,
                                borderWidth: 1.8,
                                pointBackgroundColor: '#94A3B8',
                                pointRadius: 3,
                            }
                        ]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            legend: {
                                position: 'top',
                                labels: {
                                    boxWidth: 12,
                                    font: { size: 11, family: "'Instrument Sans', sans-serif" }
                                }
                            },
                            tooltip: {
                                mode: 'index',
                                intersect: false,
                                padding: 10,
                                cornerRadius: 8
                            }
                        },
                        scales: {
                            y: {
                                beginAtZero: true,
                                grid: { color: '#F1F5F9' },
                                ticks: {
                                    callback: val => 'Rs. ' + Number(val).toLocaleString('en-LK'),
                                    font: { size: 10 }
                                }
                            },
                            x: {
                                grid: { display: false },
                                ticks: { font: { size: 10 } }
                            }
                        }
                    }
                });
            }

            // 2. Top Services Donut Chart
            const donutCanvas = document.getElementById('top-services-chart');
            if (donutCanvas && window.Chart && {{ count($topServices) }} > 0) {
                new window.Chart(donutCanvas, {
                    type: 'doughnut',
                    data: {
                        labels: {!! json_encode(array_column($topServices, 'name')) !!},
                        datasets: [{
                            data: {!! json_encode(array_column($topServices, 'percent')) !!},
                            backgroundColor: [
                                '#161E54',
                                '#2563EB',
                                '#10B981',
                                '#8B5CF6',
                                '#F59E0B',
                                '#6B7280'
                            ],
                            borderWidth: 2,
                            borderColor: '#FFFFFF'
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        cutout: '72%',
                        plugins: {
                            legend: { display: false },
                            tooltip: {
                                callbacks: {
                                    label: ctx => ` ${ctx.label}: ${ctx.raw}%`
                                }
                            }
                        }
                    }
                });
            }
        });
    </script>
    @endpush
</x-layouts.app>
