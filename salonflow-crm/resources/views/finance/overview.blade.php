<x-layouts.app :currentTenant="$currentTenant" :currentBranch="$currentBranch">
    <x-slot name="title">Company Financial Performance & Overview</x-slot>

    <x-page-header title="Finance Dashboard & Profitability Overview" subtitle="Real-time financial performance calculated from live MySQL transaction ledgers based on {{ $currentTenant['name'] }} policies">
        <x-slot name="actions">
            <button type="button" onclick="window.exportTableToCSV('overview-sales-table', 'finance-sales-summary.csv')" class="btn-secondary text-xs">
                <x-icon name="download" class="w-3.5 h-3.5" /> Export Ledger
            </button>
            <a href="{{ route('finance.expenses') }}" class="btn-primary text-xs">
                <x-icon name="plus" class="w-3.5 h-3.5" /> Manage Expenses
            </a>
        </x-slot>
    </x-page-header>

    <!-- Real Financial Filters Bar -->
    <div class="salon-card p-4 mb-6 bg-white border border-gray-200">
        <form method="GET" action="{{ route('finance.overview') }}" class="flex flex-col md:flex-row md:items-center justify-between gap-3 text-xs">
            <div class="flex flex-wrap items-center gap-1.5">
                <span class="text-gray-500 font-bold uppercase tracking-wider text-[10px] mr-1">Period:</span>
                @php
                    $activeRange = $range ?? 'this_month';
                @endphp
                <a href="{{ route('finance.overview', array_merge(request()->query(), ['range' => 'today'])) }}"
                   class="px-2.5 py-1 rounded-md text-xs font-semibold transition-all {{ $activeRange === 'today' ? 'bg-[#161E54] text-white' : 'bg-gray-100 text-gray-600 hover:bg-gray-200' }}">
                    Today
                </a>
                <a href="{{ route('finance.overview', array_merge(request()->query(), ['range' => 'yesterday'])) }}"
                   class="px-2.5 py-1 rounded-md text-xs font-semibold transition-all {{ $activeRange === 'yesterday' ? 'bg-[#161E54] text-white' : 'bg-gray-100 text-gray-600 hover:bg-gray-200' }}">
                    Yesterday
                </a>
                <a href="{{ route('finance.overview', array_merge(request()->query(), ['range' => 'this_week'])) }}"
                   class="px-2.5 py-1 rounded-md text-xs font-semibold transition-all {{ $activeRange === 'this_week' ? 'bg-[#161E54] text-white' : 'bg-gray-100 text-gray-600 hover:bg-gray-200' }}">
                    This Week
                </a>
                <a href="{{ route('finance.overview', array_merge(request()->query(), ['range' => 'this_month'])) }}"
                   class="px-2.5 py-1 rounded-md text-xs font-semibold transition-all {{ $activeRange === 'this_month' ? 'bg-[#161E54] text-white' : 'bg-gray-100 text-gray-600 hover:bg-gray-200' }}">
                    This Month
                </a>
                <a href="{{ route('finance.overview', array_merge(request()->query(), ['range' => 'all'])) }}"
                   class="px-2.5 py-1 rounded-md text-xs font-semibold transition-all {{ $activeRange === 'all' ? 'bg-[#161E54] text-white' : 'bg-gray-100 text-gray-600 hover:bg-gray-200' }}">
                    All Time
                </a>
            </div>

            <div class="flex items-center gap-2">
                <label class="text-[11px] font-semibold text-gray-600 whitespace-nowrap">Filter Branch:</label>
                <select name="branch_id" onchange="this.form.submit()" class="text-xs border border-gray-300 rounded p-1.5 bg-white">
                    <option value="">All Company Branches</option>
                    @foreach($branches as $b)
                        <option value="{{ $b['id'] }}" {{ ($branchFilter ?? '') == $b['id'] ? 'selected' : '' }}>
                            {{ $b['name'] }}
                        </option>
                    @endforeach
                </select>
                <input type="hidden" name="range" value="{{ $activeRange }}">
            </div>
        </form>
    <!-- Central Financial Liquidity & Subledger Reconciliation Strip -->
    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3 mb-6">
        <div class="salon-card p-3 border-l-4 border-emerald-500 bg-white">
            <span class="text-[10px] font-semibold text-gray-500 uppercase tracking-wider block">Cash Balance</span>
            <div class="text-base font-bold font-mono text-emerald-700 mt-0.5">Rs. {{ number_format($metrics['cash_balance'] ?? 0, 2) }}</div>
            <span class="text-[9px] text-gray-400">Cash Drawer (1010)</span>
        </div>
        <div class="salon-card p-3 border-l-4 border-blue-500 bg-white">
            <span class="text-[10px] font-semibold text-gray-500 uppercase tracking-wider block">Bank Balance</span>
            <div class="text-base font-bold font-mono text-blue-700 mt-0.5">Rs. {{ number_format($metrics['bank_balance'] ?? 0, 2) }}</div>
            <span class="text-[9px] text-gray-400">Commercial Bank (1020)</span>
        </div>
        <div class="salon-card p-3 border-l-4 border-indigo-500 bg-white">
            <span class="text-[10px] font-semibold text-gray-500 uppercase tracking-wider block">Net Cash Flow</span>
            <div class="text-base font-bold font-mono {{ ($metrics['net_cash_flow'] ?? 0) >= 0 ? 'text-emerald-700' : 'text-rose-700' }} mt-0.5">
                {{ ($metrics['net_cash_flow'] ?? 0) >= 0 ? '+' : '' }}Rs. {{ number_format($metrics['net_cash_flow'] ?? 0, 2) }}
            </div>
            <span class="text-[9px] text-gray-400">Money In vs Money Out</span>
        </div>
        <div class="salon-card p-3 border-l-4 border-amber-500 bg-white">
            <span class="text-[10px] font-semibold text-gray-500 uppercase tracking-wider block">Supplier Payables</span>
            <div class="text-base font-bold font-mono text-amber-700 mt-0.5">Rs. {{ number_format($metrics['supplier_payables'] ?? 0, 2) }}</div>
            <span class="text-[9px] text-gray-400">Pending PO Bills</span>
        </div>
        <div class="salon-card p-3 border-l-4 border-purple-500 bg-white">
            <span class="text-[10px] font-semibold text-gray-500 uppercase tracking-wider block">Payroll Payables</span>
            <div class="text-base font-bold font-mono text-purple-700 mt-0.5">Rs. {{ number_format($metrics['payroll_payables'] ?? 0, 2) }}</div>
            <span class="text-[9px] text-gray-400">Approved Net Salaries</span>
        </div>
        <div class="salon-card p-3 border-l-4 border-cyan-500 bg-white">
            <span class="text-[10px] font-semibold text-gray-500 uppercase tracking-wider block">Rental Deposits</span>
            <div class="text-base font-bold font-mono text-cyan-700 mt-0.5">Rs. {{ number_format($metrics['rental_deposits_held'] ?? 0, 2) }}</div>
            <span class="text-[9px] text-gray-400">Refundable Liabilities</span>
        </div>
    </div>

    <!-- 10 Required Performance Metrics Tiles -->
    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-3.5 mb-6">
        <!-- 1. Total Revenue -->
        <div class="salon-card p-3.5 border-t-2 border-indigo-600">
            <span class="text-[11px] font-semibold text-gray-500 block truncate">1. Total Revenue</span>
            <div class="text-xl font-bold text-gray-900 font-mono mt-0.5">@currency($metrics['total_revenue'])</div>
            <span class="text-[10px] text-gray-400 mt-1 block">Completed sales</span>
        </div>

        <!-- 2. Collected Payments -->
        <div class="salon-card p-3.5 border-t-2 border-emerald-600">
            <span class="text-[11px] font-semibold text-gray-500 block truncate">2. Collected Cash & Card</span>
            <div class="text-xl font-bold text-emerald-700 font-mono mt-0.5">@currency($metrics['collected_payments'])</div>
            <span class="text-[10px] text-emerald-600 mt-1 block">Realized payments</span>
        </div>

        <!-- 3. Outstanding Receivables -->
        <div class="salon-card p-3.5 border-t-2 border-amber-500">
            <span class="text-[11px] font-semibold text-gray-500 block truncate">3. Outstanding Receivables</span>
            <div class="text-xl font-bold text-amber-700 font-mono mt-0.5">@currency($metrics['outstanding_receivables'])</div>
            <span class="text-[10px] text-gray-400 mt-1 block">Unpaid customer tabs</span>
        </div>

        <!-- 4. Operating Expenses -->
        <div class="salon-card p-3.5 border-t-2 border-rose-500">
            <span class="text-[11px] font-semibold text-gray-500 block truncate">4. Operating Expenses</span>
            <div class="text-xl font-bold text-rose-700 font-mono mt-0.5">@currency($metrics['total_expenses'])</div>
            <span class="text-[10px] text-gray-400 mt-1 block">Approved vendor expenses</span>
        </div>

        <!-- 5. Cost of Goods Sold (COGS) -->
        <div class="salon-card p-3.5 border-t-2 border-orange-500">
            <span class="text-[11px] font-semibold text-gray-500 block truncate">5. Cost of Goods (COGS)</span>
            <div class="text-xl font-bold text-orange-700 font-mono mt-0.5">@currency($metrics['cogs'])</div>
            <span class="text-[10px] text-gray-400 mt-1 block">Retail & backbar cost</span>
        </div>

        <!-- 6. Staff Commission Expense -->
        <div class="salon-card p-3.5 border-t-2 border-purple-500">
            <span class="text-[11px] font-semibold text-gray-500 block truncate">6. Staff Commissions</span>
            <div class="text-xl font-bold text-purple-700 font-mono mt-0.5">@currency($metrics['commission_expense'])</div>
            <span class="text-[10px] text-purple-600 mt-1 block">Rate: {{ $metrics['company_default_commission'] }}% standard</span>
        </div>

        <!-- 7. Payroll Expense -->
        <div class="salon-card p-3.5 border-t-2 border-blue-500">
            <span class="text-[11px] font-semibold text-gray-500 block truncate">7. Payroll Expense</span>
            <div class="text-xl font-bold text-blue-700 font-mono mt-0.5">@currency($metrics['payroll_expense'])</div>
            <span class="text-[10px] text-gray-400 mt-1 block">Base + allowances disbursed</span>
        </div>

        <!-- 8. Operating Profit -->
        <div class="salon-card p-3.5 border-t-2 {{ $metrics['net_profit'] >= 0 ? 'border-emerald-600 bg-emerald-50/20' : 'border-rose-600 bg-rose-50/20' }}">
            <span class="text-[11px] font-semibold text-gray-700 block truncate">8. Operating Net Profit</span>
            <div class="text-xl font-bold {{ $metrics['net_profit'] >= 0 ? 'text-emerald-700' : 'text-rose-700' }} font-mono mt-0.5">
                @currency($metrics['net_profit'])
            </div>
            @php
                $margin = $metrics['total_revenue'] > 0 ? round(($metrics['net_profit'] / $metrics['total_revenue']) * 100, 1) : 0;
            @endphp
            <span class="text-[10px] font-bold {{ $margin >= 0 ? 'text-emerald-700' : 'text-rose-700' }} mt-1 block">
                {{ $margin }}% Net Margin
            </span>
        </div>

        <!-- 9. Customer Refunds -->
        <div class="salon-card p-3.5 border-t-2 border-red-500">
            <span class="text-[11px] font-semibold text-gray-500 block truncate">9. Customer Refunds</span>
            <div class="text-xl font-bold text-red-700 font-mono mt-0.5">@currency($metrics['refunds_total'])</div>
            <span class="text-[10px] text-gray-400 mt-1 block">Authorized adjustments</span>
        </div>

        <!-- 10. Cash Balance & Float -->
        <div class="salon-card p-3.5 border-t-2 border-navy">
            <span class="text-[11px] font-semibold text-gray-500 block truncate">10. Cash Drawer Tender</span>
            <div class="text-xl font-bold text-navy font-mono mt-0.5">@currency($metrics['cash_drawer'])</div>
            <span class="text-[10px] text-gray-500 mt-1 block">Card tender: @currency($metrics['card_total'])</span>
        </div>
    </div>

    <!-- Middle Section: Branch Performance & Breakdown -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-6">
        <!-- Branch Financial Performance -->
        <div class="salon-card p-5">
            <h3 class="text-sm font-bold text-gray-900 tracking-tight mb-3">Branch Financial Performance</h3>
            <div class="space-y-3">
                @forelse($branchPerformance as $bp)
                    <div class="p-3 bg-gray-50 rounded-lg border border-gray-100 flex items-center justify-between">
                        <div>
                            <strong class="text-xs text-gray-900 block">{{ $bp['name'] }}</strong>
                            <span class="text-[11px] text-gray-400 font-mono">{{ $bp['sales_count'] }} recorded orders</span>
                        </div>
                        <span class="text-sm font-bold text-navy font-mono">@currency($bp['revenue'])</span>
                    </div>
                @empty
                    <div class="text-gray-400 text-xs py-4 text-center">No branch sales recorded yet for this period.</div>
                @endforelse
            </div>
        </div>

        <!-- Top Services Revenue Breakdown -->
        <div class="salon-card p-5">
            <h3 class="text-sm font-bold text-gray-900 tracking-tight mb-3">Top Services by Revenue</h3>
            <div class="space-y-2.5">
                @forelse($salesByService as $ss)
                    <div class="flex items-center justify-between text-xs py-1.5 border-b border-gray-50">
                        <span class="font-medium text-gray-800 truncate max-w-[180px]">{{ $ss['name'] }}</span>
                        <div class="text-right">
                            <span class="font-bold text-gray-900 font-mono">@currency($ss['revenue'])</span>
                            <span class="text-[10px] text-gray-400 block font-mono">({{ $ss['volume'] }} bookings)</span>
                        </div>
                    </div>
                @empty
                    <div class="text-gray-400 text-xs py-4 text-center">No service transactions in this date filter.</div>
                @endforelse
            </div>
        </div>

        <!-- Top Products Retail Inflow -->
        <div class="salon-card p-5">
            <h3 class="text-sm font-bold text-gray-900 tracking-tight mb-3">Top Retail Merchandise Sales</h3>
            <div class="space-y-2.5">
                @forelse($salesByProduct as $sp)
                    <div class="flex items-center justify-between text-xs py-1.5 border-b border-gray-50">
                        <span class="font-medium text-gray-800 truncate max-w-[180px]">{{ $sp['name'] }}</span>
                        <div class="text-right">
                            <span class="font-bold text-gray-900 font-mono">@currency($sp['revenue'])</span>
                            <span class="text-[10px] text-gray-400 block font-mono">({{ $sp['volume'] }} sold)</span>
                        </div>
                    </div>
                @empty
                    <div class="text-gray-400 text-xs py-4 text-center">No product merchandise sales in this filter.</div>
                @endforelse
            </div>
        </div>
    </div>

    <!-- Lower Section: Recent Invoices & Recent Operating Expenses -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <!-- Recent Invoices Table -->
        <div class="salon-card p-5">
            <div class="flex items-center justify-between mb-3">
                <h3 class="text-sm font-bold text-gray-900 tracking-tight">Recent Sales Invoices</h3>
                <a href="{{ route('finance.sales') }}" class="text-xs text-navy font-semibold hover:underline">View All Sales →</a>
            </div>

            <div class="overflow-x-auto">
                <table id="overview-sales-table" class="w-full text-left text-xs">
                    <thead class="bg-gray-50 border-b border-gray-100 text-gray-400 uppercase text-[10px] font-semibold">
                        <tr>
                            <th class="py-2 px-3">Invoice</th>
                            <th class="py-2 px-3">Customer</th>
                            <th class="py-2 px-3">Total</th>
                            <th class="py-2 px-3">Tender</th>
                            <th class="py-2 px-3">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 text-gray-700">
                        @forelse($sales as $s)
                            <tr class="hover:bg-gray-50/75 transition-colors">
                                <td class="py-2 px-3 font-mono font-bold text-navy">{{ $s['invoice_no'] }}</td>
                                <td class="py-2 px-3 font-medium">{{ $s['customer'] }}</td>
                                <td class="py-2 px-3 font-mono font-bold">@currency($s['total'])</td>
                                <td class="py-2 px-3 text-gray-500 font-mono">{{ $s['payment_method'] }}</td>
                                <td class="py-2 px-3">
                                    <x-status-badge :status="$s['status']" />
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="py-4 text-center text-gray-400">No sales transactions found.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Recent Operating Expenses Table -->
        <div class="salon-card p-5">
            <div class="flex items-center justify-between mb-3">
                <h3 class="text-sm font-bold text-gray-900 tracking-tight">Recent Operating Expenses</h3>
                <a href="{{ route('finance.expenses') }}" class="text-xs text-navy font-semibold hover:underline">Manage Expenses →</a>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="bg-gray-50 border-b border-gray-100 text-gray-400 uppercase text-[10px] font-semibold">
                        <tr>
                            <th class="py-2 px-3">Expense Item</th>
                            <th class="py-2 px-3">Category</th>
                            <th class="py-2 px-3">Date</th>
                            <th class="py-2 px-3">Amount</th>
                            <th class="py-2 px-3">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 text-gray-700">
                        @forelse($expenses as $e)
                            <tr class="hover:bg-gray-50/75 transition-colors">
                                <td class="py-2 px-3 font-medium truncate max-w-[160px]">{{ $e['title'] }}</td>
                                <td class="py-2 px-3 text-gray-500">{{ $e['category'] }}</td>
                                <td class="py-2 px-3 font-mono text-[11px] text-gray-400">{{ $e['date'] }}</td>
                                <td class="py-2 px-3 font-mono font-bold text-rose-600">@currency($e['amount'])</td>
                                <td class="py-2 px-3">
                                    <x-status-badge :status="$e['status']" />
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="py-4 text-center text-gray-400">No operating expenses recorded.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</x-layouts.app>
