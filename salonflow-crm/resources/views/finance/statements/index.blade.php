<x-layouts.app :currentTenant="$currentTenant" :currentBranch="$currentBranch">
    <x-slot name="title">Company Statements & Financial Cashbook</x-slot>

    <x-page-header title="Statements & Cashbook" subtitle="Multi-account ledger, physical cash drawer movements, verified bank balances, and running cashflow for {{ $currentTenant['name'] }}">
        <x-slot name="actions">
            <button type="button" onclick="window.exportTableToCSV('statement-table', 'financial-statement.csv')" class="btn-secondary text-xs">
                <x-icon name="download" class="w-3.5 h-3.5" /> Export Statement
            </button>
            <button type="button" onclick="window.openModal('modal-account-transfer')" class="btn-primary text-xs bg-indigo-700 hover:bg-indigo-800">
                ⇄ Inter-Account Transfer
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

    <!-- Period Selection Tabs (Adapted from projectBill StatementController) -->
    <div class="salon-card p-4 mb-6">
        <form method="GET" action="{{ route('finance.statements.index') }}" class="space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-4 border-b border-gray-100 pb-3">
                <!-- Year selector -->
                <div class="flex items-center gap-2">
                    <span class="text-xs font-semibold text-gray-500 uppercase">Year:</span>
                    <select name="year" onchange="this.form.submit()" class="input-field text-xs py-1 px-3 font-semibold text-navy bg-white">
                        @foreach($availableYears as $yr)
                            <option value="{{ $yr }}" {{ $selectedYear == $yr ? 'selected' : '' }}>{{ $yr }}</option>
                        @endforeach
                    </select>
                </div>

                <!-- Account Filter -->
                <div class="flex items-center gap-2">
                    <span class="text-xs font-semibold text-gray-500 uppercase">Account:</span>
                    <select name="account_id" onchange="this.form.submit()" class="input-field text-xs py-1 px-3 font-medium bg-white">
                        <option value="">All Cash & Bank Accounts</option>
                        @foreach($accounts as $acc)
                            <option value="{{ $acc->id }}" {{ $selectedAccountId == $acc->id ? 'selected' : '' }}>
                                {{ $acc->name }} ({{ $acc->code }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <!-- Search -->
                <div class="flex items-center gap-2">
                    <input type="text" name="search" value="{{ $search }}" placeholder="Search description, reference..." class="input-field text-xs py-1 px-3 w-56">
                    <button type="submit" class="btn-primary text-xs py-1.5 px-3">Filter</button>
                </div>
            </div>

            <!-- Month Quick Filter Pills -->
            <div class="flex flex-wrap items-center gap-1.5 text-xs">
                <span class="text-[11px] font-semibold text-gray-400 uppercase mr-1">Period:</span>
                <button type="submit" name="month" value="all" class="px-3 py-1 rounded-full text-xs font-medium transition-colors {{ $isAllMonths ? 'bg-navy text-white' : 'bg-gray-100 text-gray-600 hover:bg-gray-200' }}">
                    Full Year
                </button>
                @for($m = 1; $m <= 12; $m++)
                    @php
                        $mName = date('M', mktime(0, 0, 0, $m, 1));
                    @endphp
                    <button type="submit" name="month" value="{{ $m }}" class="px-2.5 py-1 rounded-full text-xs font-medium transition-colors {{ (!$isAllMonths && $selectedMonth == $m) ? 'bg-navy text-white' : 'bg-gray-100 text-gray-600 hover:bg-gray-200' }}">
                        {{ $mName }}
                    </button>
                @endfor
            </div>
        </form>
    </div>

    <!-- Running Balance Summary Strip -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
        <div class="salon-card p-4 border-l-4 border-gray-400">
            <span class="text-[11px] font-semibold text-gray-500 uppercase tracking-wider">Opening Balance</span>
            <div class="text-lg font-bold font-mono text-gray-900 mt-0.5">
                Rs. {{ number_format($openingBalance, 2) }}
            </div>
            <span class="text-[10px] text-gray-400">Prior to period start</span>
        </div>

        <div class="salon-card p-4 border-l-4 border-emerald-500">
            <span class="text-[11px] font-semibold text-emerald-700 uppercase tracking-wider">Total Money In (+)</span>
            <div class="text-lg font-bold font-mono text-emerald-700 mt-0.5">
                +Rs. {{ number_format($totalMoneyIn, 2) }}
            </div>
            <span class="text-[10px] text-gray-400">Collections, sales & transfers</span>
        </div>

        <div class="salon-card p-4 border-l-4 border-rose-500">
            <span class="text-[11px] font-semibold text-rose-700 uppercase tracking-wider">Total Money Out (-)</span>
            <div class="text-lg font-bold font-mono text-rose-700 mt-0.5">
                -Rs. {{ number_format($totalMoneyOut, 2) }}
            </div>
            <span class="text-[10px] text-gray-400">Disbursements & expenses</span>
        </div>

        <div class="salon-card p-4 border-l-4 border-indigo-600 bg-indigo-50/20">
            <span class="text-[11px] font-semibold text-indigo-900 uppercase tracking-wider">Closing Balance</span>
            <div class="text-lg font-bold font-mono text-indigo-950 mt-0.5">
                Rs. {{ number_format($closingBalance, 2) }}
            </div>
            <span class="text-[10px] text-gray-400">Reconciled running balance</span>
        </div>
    </div>

    <!-- Statement Transactions Table -->
    <div class="salon-card overflow-hidden">
        <div class="overflow-x-auto">
            <table id="statement-table" class="w-full text-left text-xs">
                <thead class="bg-gray-50/75 border-b border-gray-200 text-gray-500 uppercase tracking-wider font-semibold text-[11px]">
                    <tr>
                        <th class="px-5 py-3.5">Date</th>
                        <th class="px-5 py-3.5">Account</th>
                        <th class="px-5 py-3.5">Transaction Details / Description</th>
                        <th class="px-5 py-3.5">Audit Reference</th>
                        <th class="px-5 py-3.5 text-right font-mono text-emerald-700">Money In (+)</th>
                        <th class="px-5 py-3.5 text-right font-mono text-rose-700">Money Out (-)</th>
                        <th class="px-5 py-3.5 text-right font-mono text-gray-900">Running Balance</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 text-gray-700">
                    <!-- Opening Balance Row -->
                    <tr class="bg-gray-50/50 font-medium text-gray-500 italic">
                        <td class="px-5 py-2.5 font-mono text-[11px]">—</td>
                        <td class="px-5 py-2.5">Beginning Period</td>
                        <td class="px-5 py-2.5 font-semibold text-gray-700">Opening Balance Carried Forward</td>
                        <td class="px-5 py-2.5 font-mono text-[10px]">—</td>
                        <td class="px-5 py-2.5 text-right font-mono">—</td>
                        <td class="px-5 py-2.5 text-right font-mono">—</td>
                        <td class="px-5 py-2.5 text-right font-mono font-bold text-gray-900">
                            Rs. {{ number_format($openingBalance, 2) }}
                        </td>
                    </tr>

                    @forelse($transactions as $t)
                        <tr class="hover:bg-gray-50/75 transition-colors">
                            <td class="px-5 py-3 whitespace-nowrap font-mono text-gray-500 text-[11px]">
                                {{ $t['date'] }}
                            </td>
                            <td class="px-5 py-3 whitespace-nowrap">
                                <span class="bg-gray-100 text-gray-700 border border-gray-200 px-2 py-0.5 rounded text-[10px] font-medium">
                                    {{ $t['account_name'] }}
                                </span>
                            </td>
                            <td class="px-5 py-3">
                                <div class="font-bold text-gray-900">{{ $t['description'] }}</div>
                                <span class="text-[10px] text-gray-400 font-mono">{{ str_replace('_', ' ', $t['source_type']) }}</span>
                            </td>
                            <td class="px-5 py-3 whitespace-nowrap font-mono text-[10px] text-gray-500">
                                {{ $t['source_reference'] }}
                            </td>
                            <td class="px-5 py-3 whitespace-nowrap text-right font-mono text-emerald-700 font-bold">
                                @if($t['money_in'] > 0)
                                    +Rs. {{ number_format($t['money_in'], 2) }}
                                @else
                                    <span class="text-gray-300">—</span>
                                @endif
                            </td>
                            <td class="px-5 py-3 whitespace-nowrap text-right font-mono text-rose-700 font-bold">
                                @if($t['money_out'] > 0)
                                    -Rs. {{ number_format($t['money_out'], 2) }}
                                @else
                                    <span class="text-gray-300">—</span>
                                @endif
                            </td>
                            <td class="px-5 py-3 whitespace-nowrap text-right font-mono font-bold text-gray-900">
                                Rs. {{ number_format($t['running_balance'], 2) }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-5 py-10 text-center text-gray-400">
                                No financial movements recorded for this period.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- Inter-Account Transfer Modal -->
    <x-modal id="modal-account-transfer" title="Inter-Account Transfer" maxWidth="max-w-lg" subtitle="Move funds between cash drawers and bank accounts without affecting P&L">
        <form method="POST" action="{{ route('finance.statements.transfer') }}" class="space-y-4">
            @csrf
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-semibold text-gray-700 mb-1">From Account (Source) *</label>
                    <select name="from_account_id" required class="input-field text-xs w-full">
                        @foreach($accounts as $acc)
                            <option value="{{ $acc->id }}">{{ $acc->name }} (Rs. {{ number_format($acc->current_balance, 2) }})</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-700 mb-1">To Account (Destination) *</label>
                    <select name="to_account_id" required class="input-field text-xs w-full">
                        @foreach($accounts as $acc)
                            <option value="{{ $acc->id }}">{{ $acc->name }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-semibold text-gray-700 mb-1">Transfer Amount (Rs.) *</label>
                    <input type="number" step="0.01" min="0.01" name="amount" required placeholder="0.00" class="input-field text-xs w-full font-mono font-bold">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-700 mb-1">Transfer Date *</label>
                    <input type="date" name="transfer_date" required value="{{ date('Y-m-d') }}" class="input-field text-xs w-full">
                </div>
            </div>

            <div>
                <label class="block text-xs font-semibold text-gray-700 mb-1">Bank Slip / Reference #</label>
                <input type="text" name="reference" placeholder="e.g. SLIP-99021, ATM-DROP-102" class="input-field text-xs w-full">
            </div>

            <div>
                <label class="block text-xs font-semibold text-gray-700 mb-1">Notes / Reason</label>
                <textarea name="notes" rows="2" placeholder="e.g. Cash drawer daily drop to Commercial Bank" class="input-field text-xs w-full"></textarea>
            </div>

            <div class="p-2.5 bg-amber-50 border border-amber-200 text-amber-900 rounded-lg text-[11px]">
                ℹ️ <strong>Accounting Notice:</strong> Transfers move money between asset accounts. They do not increase revenue or create expenses.
            </div>

            <div class="pt-2 flex items-center justify-end gap-2">
                <button type="button" onclick="window.closeModal('modal-account-transfer')" class="btn-secondary text-xs">Cancel</button>
                <button type="submit" class="btn-primary text-xs">Confirm Transfer</button>
            </div>
        </form>
    </x-modal>
</x-layouts.app>
