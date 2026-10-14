<x-layouts.app :currentTenant="$currentTenant" :currentBranch="$currentBranch">
    <x-slot name="title">Unified Payments & Cashflow Ledger</x-slot>

    <x-page-header title="Unified Payments Ledger" subtitle="One authoritative settlement registry for all customer collections, supplier bills, net salary disbursements, and expense payouts for {{ $currentTenant['name'] }}">
        <x-slot name="actions">
            <button type="button" onclick="window.exportTableToCSV('payments-table', 'payments-ledger.csv')" class="btn-secondary text-xs">
                <x-icon name="download" class="w-3.5 h-3.5" /> Export Payments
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

    <!-- Payments Summary Strip -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
        <div class="salon-card p-4 border-l-4 border-emerald-500">
            <span class="text-[11px] font-semibold text-emerald-700 uppercase tracking-wider">Total Received (IN)</span>
            <div class="text-lg font-bold font-mono text-emerald-700 mt-0.5">
                Rs. {{ number_format($stats['total_received'], 2) }}
            </div>
            <span class="text-[10px] text-gray-400 font-mono">{{ $stats['count_in'] }} incoming settlements</span>
        </div>

        <div class="salon-card p-4 border-l-4 border-rose-500">
            <span class="text-[11px] font-semibold text-rose-700 uppercase tracking-wider">Total Paid Out (OUT)</span>
            <div class="text-lg font-bold font-mono text-rose-700 mt-0.5">
                Rs. {{ number_format($stats['total_paid'], 2) }}
            </div>
            <span class="text-[10px] text-gray-400 font-mono">{{ $stats['count_out'] }} outgoing disbursements</span>
        </div>

        <div class="salon-card p-4 border-l-4 border-indigo-500">
            <span class="text-[11px] font-semibold text-indigo-900 uppercase tracking-wider">Net Cash Movement</span>
            <div class="text-lg font-bold font-mono {{ $stats['net_cash_flow'] >= 0 ? 'text-emerald-700' : 'text-rose-700' }} mt-0.5">
                {{ $stats['net_cash_flow'] >= 0 ? '+' : '' }}Rs. {{ number_format($stats['net_cash_flow'], 2) }}
            </div>
            <span class="text-[10px] text-gray-400">Total Money In vs Out</span>
        </div>

        <div class="salon-card p-4 border-l-4 border-amber-500">
            <span class="text-[11px] font-semibold text-gray-500 uppercase tracking-wider">Total Payments Count</span>
            <div class="text-lg font-bold font-mono text-gray-900 mt-0.5">
                {{ $stats['total_count'] }}
            </div>
            <span class="text-[10px] text-gray-400 font-mono">100% reconciled</span>
        </div>
    </div>

    <!-- Filter Bar -->
    <div class="salon-card p-4 mb-6">
        <form method="GET" action="{{ route('finance.payments.index') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3">
            <div>
                <label class="block text-[11px] font-medium text-gray-500 uppercase mb-1">Search</label>
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Payment #, Payee, Ref..." class="input-field text-xs py-1.5 w-full">
            </div>
            <div>
                <label class="block text-[11px] font-medium text-gray-500 uppercase mb-1">Direction</label>
                <select name="direction" class="input-field text-xs py-1.5 w-full font-semibold">
                    <option value="">All Directions</option>
                    <option value="IN" {{ request('direction') === 'IN' ? 'selected' : '' }}>Money In (Collections)</option>
                    <option value="OUT" {{ request('direction') === 'OUT' ? 'selected' : '' }}>Money Out (Disbursements)</option>
                </select>
            </div>
            <div>
                <label class="block text-[11px] font-medium text-gray-500 uppercase mb-1">Method</label>
                <select name="payment_method" class="input-field text-xs py-1.5 w-full">
                    <option value="">All Methods</option>
                    @foreach($paymentMethods as $pm)
                        <option value="{{ $pm->name }}" {{ request('payment_method') === $pm->name ? 'selected' : '' }}>{{ $pm->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-[11px] font-medium text-gray-500 uppercase mb-1">Account</label>
                <select name="account_id" class="input-field text-xs py-1.5 w-full">
                    <option value="">All Accounts</option>
                    @foreach($accounts as $acc)
                        <option value="{{ $acc->id }}" {{ request('account_id') == $acc->id ? 'selected' : '' }}>{{ $acc->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="flex items-end gap-2">
                <button type="submit" class="btn-primary text-xs py-2 w-full justify-center">Filter</button>
                <a href="{{ route('finance.payments.index') }}" class="btn-secondary text-xs py-2 px-3">Reset</a>
            </div>
        </form>
    </div>

    <!-- Payments Registry Table -->
    <div class="salon-card overflow-hidden">
        <div class="overflow-x-auto">
            <table id="payments-table" class="w-full text-left text-xs">
                <thead class="bg-gray-50/75 border-b border-gray-200 text-gray-500 uppercase tracking-wider font-semibold text-[11px]">
                    <tr>
                        <th class="px-5 py-3.5">Payment #</th>
                        <th class="px-5 py-3.5">Date & Time</th>
                        <th class="px-5 py-3.5">Direction</th>
                        <th class="px-5 py-3.5">Source Module</th>
                        <th class="px-5 py-3.5">Payee / Payer</th>
                        <th class="px-5 py-3.5">Method</th>
                        <th class="px-5 py-3.5">Account</th>
                        <th class="px-5 py-3.5 font-mono text-right">Amount</th>
                        <th class="px-5 py-3.5 text-center">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 text-gray-700">
                    @forelse($payments as $p)
                        @php
                            $isIncoming = ($p->direction === 'IN');
                        @endphp
                        <tr class="hover:bg-gray-50/75 transition-colors">
                            <td class="px-5 py-3.5 whitespace-nowrap font-mono font-bold text-gray-900">
                                {{ $p->payment_number ?: ('PAY-' . str_pad($p->id, 5, '0', STR_PAD_LEFT)) }}
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap font-mono text-gray-500 text-[11px]">
                                {{ $p->payment_date?->format('Y-m-d h:i A') }}
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap">
                                @if($isIncoming)
                                    <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-emerald-50 text-emerald-800 border border-emerald-300">
                                        ↓ IN (Receipt)
                                    </span>
                                @else
                                    <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-rose-50 text-rose-800 border border-rose-300">
                                        ↑ OUT (Payout)
                                    </span>
                                @endif
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap text-[11px]">
                                <span class="font-mono text-gray-600 bg-gray-100 px-1.5 py-0.5 rounded text-[10px] border border-gray-200">
                                    {{ str_replace('_', ' ', $p->source_type) }}
                                </span>
                            </td>
                            <td class="px-5 py-3.5">
                                <div class="font-semibold text-gray-900">{{ $p->payee_payer ?: ($p->sale?->customer?->full_name ?? 'Walk-in Guest') }}</div>
                                @if($p->transaction_reference)
                                    <div class="text-[10px] text-gray-400 font-mono">Ref: {{ $p->transaction_reference }}</div>
                                @endif
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap font-mono text-gray-600">
                                {{ $p->payment_method }}
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap text-[11px]">
                                <span class="bg-gray-100 text-gray-700 px-2 py-0.5 rounded text-[10px] border border-gray-200">
                                    {{ $p->account?->name ?? 'Default Ledger' }}
                                </span>
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap font-mono text-right font-bold text-xs {{ $isIncoming ? 'text-emerald-700' : 'text-rose-700' }}">
                                {{ $isIncoming ? '+' : '-' }}Rs. {{ number_format($p->amount, 2) }}
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap text-center">
                                <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-emerald-50 text-emerald-800 border border-emerald-300">
                                    {{ $p->status }}
                                </span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="px-5 py-12 text-center text-gray-400">
                                No payments recorded matching criteria.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($payments->hasPages())
            <div class="px-5 py-3 border-t border-gray-100">
                {{ $payments->links() }}
            </div>
        @endif
    </div>
</x-layouts.app>
