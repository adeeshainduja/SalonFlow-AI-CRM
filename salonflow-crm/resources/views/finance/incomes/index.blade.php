<x-layouts.app :currentTenant="$currentTenant" :currentBranch="$currentBranch">
    <x-slot name="title">Income Management & Revenue Ledger</x-slot>

    <x-page-header title="Income & Collections" subtitle="Manage direct income, operational revenue, customer settlements, and tax breakdowns for {{ $currentTenant['name'] }}">
        <x-slot name="actions">
            <a href="{{ route('finance.incomes.categories') }}" class="btn-secondary text-xs">
                <x-icon name="folder" class="w-3.5 h-3.5" /> Income Categories
            </a>
            <button type="button" onclick="window.exportTableToCSV('incomes-table', 'incomes.csv')" class="btn-secondary text-xs">
                <x-icon name="download" class="w-3.5 h-3.5" /> Export Income
            </button>
            <button type="button" onclick="window.openModal('modal-add-income')" class="btn-primary text-xs">
                <x-icon name="plus" class="w-3.5 h-3.5" /> Record Direct Income
            </button>
        </x-slot>
    </x-page-header>

    @if(session('success'))
        <div class="mb-4 p-3 bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs rounded-lg flex items-center justify-between">
            <div class="flex items-center gap-2">
                <span>✓</span>
                <span>{{ session('success') }}</span>
            </div>
            <button type="button" onclick="this.parentElement.remove()" class="text-emerald-500 hover:text-emerald-800">✕</button>
        </div>
    @endif
    @if(session('error'))
        <div class="mb-4 p-3 bg-rose-50 border border-rose-200 text-rose-800 text-xs rounded-lg flex items-center justify-between">
            <span>{{ session('error') }}</span>
            <button type="button" onclick="this.parentElement.remove()" class="text-rose-500 hover:text-rose-800">✕</button>
        </div>
    @endif

    <!-- Statistics KPI Strip (Adapted from projectBill) -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
        <div class="salon-card p-4 flex items-center justify-between border-l-4 border-emerald-500">
            <div>
                <span class="text-[11px] font-semibold text-gray-500 uppercase tracking-wider">Today's Income</span>
                <div class="text-lg font-bold text-gray-900 font-mono mt-0.5">Rs. {{ number_format($stats['today_total'], 2) }}</div>
                <span class="text-[10px] text-gray-400 font-mono">{{ $stats['today_count'] }} transactions today</span>
            </div>
            <div class="w-10 h-10 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center font-bold">
                ↓
            </div>
        </div>

        <div class="salon-card p-4 flex items-center justify-between border-l-4 border-indigo-500">
            <div>
                <span class="text-[11px] font-semibold text-gray-500 uppercase tracking-wider">This Month Total</span>
                <div class="text-lg font-bold text-gray-900 font-mono mt-0.5">Rs. {{ number_format($stats['month_total'], 2) }}</div>
                <span class="text-[10px] text-gray-400 font-mono">{{ $stats['month_count'] }} recorded this month</span>
            </div>
            <div class="w-10 h-10 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center">
                <x-icon name="finance" class="w-5 h-5" />
            </div>
        </div>

        <div class="salon-card p-4 flex items-center justify-between border-l-4 border-blue-500">
            <div>
                <span class="text-[11px] font-semibold text-gray-500 uppercase tracking-wider">Direct / Other Income</span>
                <div class="text-lg font-bold text-gray-900 font-mono mt-0.5">Rs. {{ number_format($stats['direct_total'], 2) }}</div>
                <span class="text-[10px] text-gray-400">Non-POS miscellaneous</span>
            </div>
            <div class="w-10 h-10 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center">
                <x-icon name="sparkles" class="w-5 h-5" />
            </div>
        </div>

        <div class="salon-card p-4 flex items-center justify-between border-l-4 border-amber-500">
            <div>
                <span class="text-[11px] font-semibold text-gray-500 uppercase tracking-wider">Grand Total Incomes</span>
                <div class="text-lg font-bold text-gray-900 font-mono mt-0.5">Rs. {{ number_format($stats['grand_total'], 2) }}</div>
                <span class="text-[10px] text-gray-400">All-time revenue recognition</span>
            </div>
            <div class="w-10 h-10 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center">
                <x-icon name="dashboard" class="w-5 h-5" />
            </div>
        </div>
    </div>

    <!-- Filters & Search Bar -->
    <div class="salon-card p-4 mb-6">
        <form method="GET" action="{{ route('finance.incomes.index') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-3">
            <div>
                <label class="block text-[11px] font-medium text-gray-500 uppercase mb-1">Search</label>
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Title, reference..." class="input-field text-xs py-1.5 w-full">
            </div>
            <div>
                <label class="block text-[11px] font-medium text-gray-500 uppercase mb-1">Category</label>
                <select name="category_id" class="input-field text-xs py-1.5 w-full">
                    <option value="">All Categories</option>
                    @foreach($categories as $cat)
                        <option value="{{ $cat->id }}" {{ request('category_id') == $cat->id ? 'selected' : '' }}>{{ $cat->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-[11px] font-medium text-gray-500 uppercase mb-1">Payment Method</label>
                <select name="payment_method" class="input-field text-xs py-1.5 w-full">
                    <option value="">All Methods</option>
                    @foreach($paymentMethods as $pm)
                        <option value="{{ $pm->name }}" {{ request('payment_method') == $pm->name ? 'selected' : '' }}>{{ $pm->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-[11px] font-medium text-gray-500 uppercase mb-1">From Date</label>
                <input type="date" name="from_date" value="{{ request('from_date') }}" class="input-field text-xs py-1.5 w-full">
            </div>
            <div>
                <label class="block text-[11px] font-medium text-gray-500 uppercase mb-1">To Date</label>
                <input type="date" name="to_date" value="{{ request('to_date') }}" class="input-field text-xs py-1.5 w-full">
            </div>
            <div class="flex items-end gap-2">
                <button type="submit" class="btn-primary text-xs py-2 w-full justify-center">Filter</button>
                <a href="{{ route('finance.incomes.index') }}" class="btn-secondary text-xs py-2 px-3">Reset</a>
            </div>
        </form>
    </div>

    <!-- Income Records Table -->
    <div class="salon-card overflow-hidden">
        <div class="overflow-x-auto">
            <table id="incomes-table" class="w-full text-left text-xs">
                <thead class="bg-gray-50/75 border-b border-gray-200 text-gray-500 uppercase tracking-wider font-semibold text-[11px]">
                    <tr>
                        <th class="px-5 py-3.5">Date</th>
                        <th class="px-5 py-3.5">Income Title / Description</th>
                        <th class="px-5 py-3.5">Category</th>
                        <th class="px-5 py-3.5">Source Type</th>
                        <th class="px-5 py-3.5">Payment Method</th>
                        <th class="px-5 py-3.5">Tax (VAT)</th>
                        <th class="px-5 py-3.5 font-mono text-right">Net Amount</th>
                        <th class="px-5 py-3.5 font-mono text-right">Total Amount</th>
                        <th class="px-5 py-3.5 text-center">Settlement Status</th>
                        <th class="px-5 py-3.5 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 text-gray-700">
                    @forelse($incomes as $inc)
                        <tr class="hover:bg-gray-50/75 transition-colors">
                            <td class="px-5 py-3.5 whitespace-nowrap font-mono text-gray-500 text-[11px]">
                                {{ $inc->income_date?->format('Y-m-d') }}
                            </td>
                            <td class="px-5 py-3.5">
                                <div class="font-bold text-gray-900">{{ $inc->title }}</div>
                                @if($inc->reference)
                                    <div class="text-[10px] text-gray-400 font-mono">Ref: {{ $inc->reference }}</div>
                                @endif
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap">
                                <span class="bg-gray-100 text-gray-700 px-2 py-0.5 rounded font-medium text-[11px] border border-gray-200">
                                    {{ $inc->category?->name ?? 'General Income' }}
                                </span>
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap text-[11px]">
                                <span class="font-mono text-gray-600 bg-blue-50/60 px-1.5 py-0.5 rounded text-[10px] border border-blue-200/50">
                                    {{ str_replace('_', ' ', $inc->source_type) }}
                                </span>
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap font-mono text-gray-600">
                                {{ $inc->payment_method }}
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap text-[11px]">
                                @if($inc->vat_enabled && $inc->vat_amount > 0)
                                    <span class="text-amber-700 font-mono font-medium">Rs. {{ number_format($inc->vat_amount, 2) }}</span>
                                    <span class="text-[10px] text-gray-400">({{ (float)$inc->vat_percentage }}%)</span>
                                @else
                                    <span class="text-gray-400 text-[10px]">No Tax</span>
                                @endif
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap font-mono text-right text-gray-600">
                                Rs. {{ number_format($inc->amount, 2) }}
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap font-mono text-right font-bold text-emerald-700 text-xs">
                                Rs. {{ number_format($inc->total_amount, 2) }}
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap text-center">
                                @if($inc->payment_id)
                                    <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-emerald-50 text-emerald-800 border border-emerald-300">
                                        ✓ Settled
                                    </span>
                                @else
                                    <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-amber-50 text-amber-800 border border-amber-300">
                                        Pending Payment
                                    </span>
                                @endif
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap text-right">
                                @if($inc->source_type === 'DIRECT_INCOME')
                                    <form method="POST" action="{{ route('finance.incomes.destroy', $inc->id) }}" onsubmit="return confirm('Are you sure you want to reverse this income entry?');" class="inline">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="text-rose-600 hover:text-rose-800 text-[11px] font-medium hover:underline">
                                            Reverse
                                        </button>
                                    </form>
                                @else
                                    <span class="text-gray-400 text-[10px] italic">Auto-generated</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="10" class="px-5 py-12 text-center text-gray-400">
                                <x-icon name="finance" class="w-8 h-8 text-gray-300 mx-auto mb-2" />
                                <p class="font-medium text-gray-600">No income records found</p>
                                <p class="text-[11px] text-gray-400 mt-1">Record miscellaneous income or complete a POS checkout to populate this view.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($incomes->hasPages())
            <div class="px-5 py-3 border-t border-gray-100">
                {{ $incomes->links() }}
            </div>
        @endif
    </div>

    <!-- Record Direct Income Modal -->
    <x-modal id="modal-add-income" title="Record Direct Income" maxWidth="max-w-xl" subtitle="Add miscellaneous or non-POS operational income">
        <form method="POST" action="{{ route('finance.incomes.store') }}" class="space-y-4">
            @csrf
            <div>
                <label class="block text-xs font-semibold text-gray-700 mb-1">Income Title / Description *</label>
                <input type="text" name="title" required placeholder="e.g. Visiting Stylist Chair Rental, Vendor Rebate, Workshop Fee" class="input-field text-xs w-full">
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-semibold text-gray-700 mb-1">Category *</label>
                    <select name="category_id" required class="input-field text-xs w-full">
                        @foreach($categories as $cat)
                            <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-700 mb-1">Branch</label>
                    <select name="branch_id" class="input-field text-xs w-full">
                        @foreach($branches as $b)
                            <option value="{{ $b['id'] }}" {{ ($currentBranch['id'] ?? null) == $b['id'] ? 'selected' : '' }}>{{ $b['name'] }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-semibold text-gray-700 mb-1">Base Amount (Rs.) *</label>
                    <input type="number" step="0.01" min="0.01" id="inc-base-amount" name="amount" required placeholder="0.00" oninput="calculateIncomeTotal()" class="input-field text-xs w-full font-mono font-bold">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-700 mb-1">Payment Method *</label>
                    <select name="payment_method" required class="input-field text-xs w-full">
                        @foreach($paymentMethods as $pm)
                            <option value="{{ $pm->name }}">{{ $pm->name }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <!-- Tax Section (adapted from projectBill) -->
            <div class="p-3 bg-gray-50 border border-gray-200 rounded-lg space-y-2">
                <div class="flex items-center justify-between">
                    <label class="flex items-center gap-2 cursor-pointer text-xs font-medium text-gray-700">
                        <input type="checkbox" name="vat_enabled" id="inc-vat-toggle" value="1" onchange="toggleIncomeVat(this)" class="rounded border-gray-300 text-navy focus:ring-navy">
                        <span>Apply Output VAT to this Income</span>
                    </label>
                    <span id="inc-vat-pct-badge" class="text-[11px] font-mono text-gray-500 hidden">VAT Rate: 18%</span>
                </div>

                <div id="inc-vat-fields" class="hidden grid grid-cols-2 gap-3 pt-2 border-t border-gray-200/60">
                    <div>
                        <label class="block text-[11px] text-gray-500 mb-1">VAT Percentage (%)</label>
                        <input type="number" step="0.01" min="0" max="100" name="vat_percentage" id="inc-vat-rate" value="18" oninput="calculateIncomeTotal()" class="input-field text-xs w-full font-mono">
                    </div>
                    <div>
                        <label class="block text-[11px] text-gray-500 mb-1">VAT Amount (Rs.)</label>
                        <input type="text" id="inc-vat-amount-display" readonly class="input-field text-xs w-full bg-gray-100 font-mono text-amber-700 font-bold" value="0.00">
                    </div>
                </div>

                <div class="flex items-center justify-between pt-2 border-t border-gray-200/60 font-semibold text-xs text-gray-900">
                    <span>Total Income Receivable:</span>
                    <span id="inc-total-display" class="font-mono text-emerald-700 text-sm font-bold">Rs. 0.00</span>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-semibold text-gray-700 mb-1">Reference / Cheque / Slip #</label>
                    <input type="text" name="reference" placeholder="e.g. CHQ-99021, TXN-88102" class="input-field text-xs w-full">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-700 mb-1">Income Date *</label>
                    <input type="date" name="income_date" required value="{{ date('Y-m-d') }}" class="input-field text-xs w-full">
                </div>
            </div>

            <div class="pt-2 flex items-center justify-end gap-2">
                <button type="button" onclick="window.closeModal('modal-add-income')" class="btn-secondary text-xs">Cancel</button>
                <button type="submit" class="btn-primary text-xs">Record & Post Income</button>
            </div>
        </form>
    </x-modal>

    <script>
        function toggleIncomeVat(checkbox) {
            const fields = document.getElementById('inc-vat-fields');
            const badge = document.getElementById('inc-vat-pct-badge');
            if (checkbox.checked) {
                fields.classList.remove('hidden');
                badge.classList.remove('hidden');
            } else {
                fields.classList.add('hidden');
                badge.classList.add('hidden');
            }
            calculateIncomeTotal();
        }

        function calculateIncomeTotal() {
            const base = parseFloat(document.getElementById('inc-base-amount').value) || 0;
            const vatEnabled = document.getElementById('inc-vat-toggle').checked;
            let vatRate = 0;
            if (vatEnabled) {
                vatRate = parseFloat(document.getElementById('inc-vat-rate').value) || 0;
            }
            const vatAmount = vatEnabled ? Math.round((base * (vatRate / 100)) * 100) / 100 : 0;
            const total = Math.round((base + vatAmount) * 100) / 100;

            document.getElementById('inc-vat-amount-display').value = vatAmount.toFixed(2);
            document.getElementById('inc-total-display').innerText = 'Rs. ' + total.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        }
    </script>
</x-layouts.app>
