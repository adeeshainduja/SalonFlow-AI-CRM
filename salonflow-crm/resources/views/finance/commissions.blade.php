<x-layouts.app :currentTenant="$currentTenant" :currentBranch="$currentBranch">
    <x-slot name="title">Staff Commissions & Rules</x-slot>

    <x-page-header title="Staff Commissions & Performance Incentives" subtitle="Company-specific commission policies, tiered service multipliers, staff rate overrides, and immutable historical transaction audit logs">
        <x-slot name="actions">
            <a href="{{ route('admin.finance-settings') }}" class="btn-secondary text-xs">
                ⚙ Company Finance Rules
            </a>
            <button type="button" onclick="window.openModal('modal-add-commission-rule')" class="btn-secondary text-xs">
                <x-icon name="plus" class="w-3.5 h-3.5" /> Add Commission Rule
            </button>
            <form method="POST" action="{{ route('finance.commissions.payout') }}" class="inline" onsubmit="return confirm('Settle all currently approved commissions?')">
                @csrf
                <button type="submit" class="btn-primary text-xs bg-emerald-600 hover:bg-emerald-700 text-white">
                    Disburse Approved Commissions
                </button>
            </form>
        </x-slot>
    </x-page-header>

    @if(session('success'))
        <div class="mb-4 p-3 bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs rounded-lg flex items-center justify-between">
            <span>{{ session('success') }}</span>
            <button type="button" onclick="this.parentElement.remove()" class="text-emerald-500 hover:text-emerald-800">✕</button>
        </div>
    @endif

    <!-- Company Policy Callout Banner -->
    <div class="salon-card p-4 mb-6 bg-gradient-to-r from-[#161E54] to-indigo-900 text-white flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <span class="text-[10px] uppercase font-bold tracking-wider text-amber-300">Tenant Policy Active</span>
            <h3 class="text-sm font-bold mt-0.5">{{ $currentTenant['name'] }} — Standard Commission Rate: {{ $metrics['company_default_rate'] }}%</h3>
            <p class="text-xs text-white/70 mt-0.5">Calculation basis: {{ ucwords(str_replace('_', ' ', $financeSettings['commission_calculation_basis'] ?? 'After Discount')) }} • Eligibility trigger: {{ ucwords(str_replace('_', ' ', $financeSettings['commission_trigger'] ?? 'Payment Collected')) }}</p>
        </div>
        <div class="flex items-center gap-2">
            <a href="{{ route('admin.finance-settings') }}" class="px-3 py-1.5 bg-white/10 hover:bg-white/20 text-white rounded-lg text-xs font-semibold border border-white/20 transition-colors">
                Configure Company Rates →
            </a>
        </div>
    </div>

    <!-- Performance Metric Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
        <div class="salon-card p-4">
            <span class="text-xs font-semibold text-gray-500 block">Total Accrued Commissions</span>
            <div class="text-2xl font-bold text-gray-900 font-mono mt-1">${{ number_format($metrics['total_earned'] ?? 0, 2) }}</div>
            <span class="text-[10px] text-gray-400 mt-1 block">All-time tracked incentives</span>
        </div>
        <div class="salon-card p-4 border-l-4 border-amber-500">
            <span class="text-xs font-semibold text-amber-800 block">Pending Manager Approval</span>
            <div class="text-2xl font-bold text-amber-700 font-mono mt-1">${{ number_format($metrics['pending_approval'] ?? 0, 2) }}</div>
            <span class="text-[10px] text-gray-400 mt-1 block">Awaiting review before payout</span>
        </div>
        <div class="salon-card p-4 border-l-4 border-blue-500">
            <span class="text-xs font-semibold text-blue-800 block">Approved For Payout</span>
            <div class="text-2xl font-bold text-blue-700 font-mono mt-1">${{ number_format($metrics['approved_for_payout'] ?? 0, 2) }}</div>
            <span class="text-[10px] text-gray-400 mt-1 block">Ready for payroll batch disbursement</span>
        </div>
        <div class="salon-card p-4 border-l-4 border-emerald-500">
            <span class="text-xs font-semibold text-emerald-800 block">Total Settled & Paid</span>
            <div class="text-2xl font-bold text-emerald-700 font-mono mt-1">${{ number_format($metrics['total_paid'] ?? 0, 2) }}</div>
            <span class="text-[10px] text-gray-400 mt-1 block">Disbursed to stylists</span>
        </div>
    </div>

    <!-- Active Commission Rules Grid -->
    <div class="mb-6">
        <div class="flex items-center justify-between mb-3">
            <h3 class="text-xs font-bold text-gray-700 uppercase tracking-wider">Configured Commission Hierarchy Rules ({{ count($rules) }})</h3>
            <span class="text-[11px] text-gray-400">Priority order: Staff+Service > Staff > Service Category > Company Default ({{ $metrics['company_default_rate'] }}%)</span>
        </div>
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
            @foreach($rules as $rule)
                <div class="salon-card p-4 flex flex-col justify-between">
                    <div>
                        <div class="flex items-center justify-between text-[10px] mb-1">
                            <span class="px-2 py-0.5 rounded font-bold uppercase tracking-wider bg-gray-100 text-gray-700 border border-gray-200">
                                Rule #{{ $rule['id'] ?? 1 }} • {{ ucfirst($rule['rule_type'] ?? 'service') }}
                            </span>
                            <span class="text-gray-400 font-mono">{{ ucfirst($rule['method'] ?? 'percentage') }}</span>
                        </div>
                        <h4 class="text-xs font-bold text-gray-900 mt-1">{{ $rule['name'] }}</h4>
                        @if(!empty($rule['target_id']))
                            <p class="text-[11px] text-gray-500 mt-0.5">Target: <strong class="text-gray-700">{{ $rule['target_id'] }}</strong></p>
                        @endif
                        @if(!empty($rule['notes']))
                            <p class="text-[10px] text-gray-400 mt-1 italic">{{ $rule['notes'] }}</p>
                        @endif
                    </div>
                    <div class="mt-3 pt-2 border-t border-gray-100 flex items-center justify-between">
                        <span class="text-lg font-bold text-emerald-700 font-mono">
                            {{ $rule['method'] === 'fixed' ? '$' . number_format($rule['fixed_amount'] ?? 0, 2) : ($rule['rate'] ?? 25) . '%' }}
                        </span>
                        <span class="text-[10px] bg-emerald-50 text-emerald-800 border border-emerald-200 px-1.5 py-0.5 rounded font-semibold">
                            Active
                        </span>
                    </div>
                </div>
            @endforeach
        </div>
    </div>

    <!-- Staff Commission Assignments Table -->
    <div class="salon-card overflow-hidden mb-6">
        <div class="p-4 border-b border-gray-200 flex items-center justify-between">
            <h3 class="text-xs font-bold text-gray-700 uppercase tracking-wider">Stylist Roster Commission Assignments</h3>
            <span class="text-xs text-gray-400">Company Rate: {{ $metrics['company_default_rate'] }}%</span>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-gray-50/75 border-b border-gray-200 text-gray-500 uppercase tracking-wider font-semibold text-[11px]">
                    <tr>
                        <th class="px-5 py-3.5">Stylist</th>
                        <th class="px-5 py-3.5">Job Role</th>
                        <th class="px-5 py-3.5">Assigned Rate</th>
                        <th class="px-5 py-3.5">Rate Source</th>
                        <th class="px-5 py-3.5">Total Accrued</th>
                        <th class="px-5 py-3.5">Pending Approval</th>
                        <th class="px-5 py-3.5">Paid Out</th>
                        <th class="px-5 py-3.5 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 text-gray-700 font-mono">
                    @forelse($staff as $s)
                        <tr class="hover:bg-gray-50/75 transition-colors">
                            <td class="px-5 py-3.5 whitespace-nowrap font-sans font-bold text-gray-900">
                                {{ $s['name'] }}
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap font-sans text-gray-500">
                                {{ $s['category'] }}
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap font-bold text-gray-900 text-xs">
                                {{ $s['commission_rate'] }}%
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap font-sans">
                                @if($s['is_company_default'])
                                    <span class="bg-blue-50 text-blue-700 border border-blue-200 px-2 py-0.5 rounded text-[10px] font-semibold">
                                        Company Default Policy ({{ $metrics['company_default_rate'] }}%)
                                    </span>
                                @else
                                    <span class="bg-purple-50 text-purple-700 border border-purple-200 px-2 py-0.5 rounded text-[10px] font-semibold">
                                        Individual Staff Override
                                    </span>
                                @endif
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap font-bold text-emerald-700 text-xs">
                                ${{ number_format($s['total_earned'], 2) }}
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap text-amber-700 font-bold">
                                ${{ number_format($s['pending'], 2) }}
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap text-gray-500">
                                ${{ number_format($s['paid'], 2) }}
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap text-right font-sans">
                                <form method="POST" action="{{ route('finance.commissions.payout') }}" class="inline">
                                    @csrf
                                    <input type="hidden" name="staff_id" value="{{ $s['id'] }}">
                                    <button type="submit" class="btn-secondary text-[11px] px-2 py-1">
                                        Settle Stylist →
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-center py-6 text-gray-400 font-sans">
                                No staff members configured for this salon.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- Commission Transactions History & Pending Approvals -->
    <div class="salon-card overflow-hidden">
        <div class="p-4 border-b border-gray-200 flex items-center justify-between">
            <h3 class="text-xs font-bold text-gray-700 uppercase tracking-wider">Historical Commission Transactions & Rate Snapshots</h3>
            <span class="text-xs text-gray-400">Showing recent 25 transactions</span>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-gray-50/75 border-b border-gray-200 text-gray-500 uppercase tracking-wider font-semibold text-[11px]">
                    <tr>
                        <th class="px-5 py-3.5">Invoice #</th>
                        <th class="px-5 py-3.5">Recipient Staff</th>
                        <th class="px-5 py-3.5">Service / Product Item</th>
                        <th class="px-5 py-3.5">Rate Snapshot</th>
                        <th class="px-5 py-3.5">Commission Earned</th>
                        <th class="px-5 py-3.5">Status</th>
                        <th class="px-5 py-3.5">Date</th>
                        <th class="px-5 py-3.5 text-right">Approval Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 text-gray-700">
                    @forelse($transactions as $tx)
                        @php
                            $st = $tx['raw_status'];
                            $badge = match($st) {
                                'approved' => 'bg-blue-50 text-blue-700 border-blue-200',
                                'paid' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                                'cancelled' => 'bg-rose-50 text-rose-700 border-rose-200',
                                default => 'bg-amber-50 text-amber-700 border-amber-200',
                            };
                        @endphp
                        <tr class="hover:bg-gray-50/75 transition-colors">
                            <td class="px-5 py-3.5 whitespace-nowrap font-mono font-bold text-navy">
                                {{ $tx['invoice_no'] }}
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap font-bold text-gray-900">
                                {{ $tx['staff_name'] }}
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap text-gray-600">
                                {{ $tx['item_name'] }}
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap font-mono font-bold text-gray-800">
                                {{ $tx['rate'] > 0 ? $tx['rate'] . '%' : '$' . number_format($tx['fixed_amount'], 2) }}
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap font-mono font-bold text-emerald-700 text-xs">
                                ${{ number_format($tx['earned'], 2) }}
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap">
                                <span class="px-2 py-0.5 rounded text-[10px] font-bold border {{ $badge }}">
                                    {{ $tx['status'] }}
                                </span>
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap font-mono text-gray-400 text-[11px]">
                                {{ $tx['date'] }}
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap text-right space-x-1">
                                @if($st === 'pending')
                                    <form method="POST" action="{{ route('finance.commissions.status', $tx['id']) }}" class="inline">
                                        @csrf
                                        <input type="hidden" name="status" value="approved">
                                        <button type="submit" class="btn-primary text-[10px] px-2 py-0.5 bg-blue-600 hover:bg-blue-700 text-white">
                                            Approve ✓
                                        </button>
                                    </form>
                                @elseif($st === 'approved')
                                    <form method="POST" action="{{ route('finance.commissions.status', $tx['id']) }}" class="inline">
                                        @csrf
                                        <input type="hidden" name="status" value="paid">
                                        <button type="submit" class="btn-primary text-[10px] px-2 py-0.5 bg-emerald-600 hover:bg-emerald-700 text-white">
                                            Mark Paid 💰
                                        </button>
                                    </form>
                                @else
                                    <span class="text-[10px] text-gray-400 font-mono">Settled</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-center py-6 text-gray-400">
                                No commission records logged yet. Checkout service appointments in the POS to generate commission records!
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- ======================================================== -->
    <!-- MODAL: ADD CUSTOM COMMISSION RULE                       -->
    <!-- ======================================================== -->
    <x-modal id="modal-add-commission-rule" title="Create Commission Rule" maxWidth="max-w-lg" subtitle="Configure service or staff-specific incentive overrides with rate thresholds">
        <form method="POST" action="{{ route('finance.commissions.rules.store') }}" class="space-y-3">
            @csrf
            <div>
                <label class="block text-xs font-semibold text-gray-700 mb-1">Rule Name <span class="text-rose-500">*</span></label>
                <input type="text" name="name" placeholder="e.g. Master Balayage Accelerator" class="w-full text-xs border border-gray-300 rounded-lg p-2 focus:ring-1 focus:ring-navy" required>
            </div>

            <div class="grid grid-cols-2 gap-2">
                <div>
                    <label class="block text-xs font-semibold text-gray-700 mb-1">Rule Type</label>
                    <select name="rule_type" class="w-full text-xs border border-gray-300 rounded-lg p-2 bg-white">
                        <option value="service">Service Category Specific</option>
                        <option value="staff">Staff Member Specific</option>
                        <option value="staff_service">Staff + Service Combination</option>
                        <option value="tiered">Tiered Sales Volume</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-700 mb-1">Calculation Method</label>
                    <select name="method" class="w-full text-xs border border-gray-300 rounded-lg p-2 bg-white">
                        <option value="percentage">Percentage Rate (%)</option>
                        <option value="fixed">Fixed Dollar Amount ($)</option>
                    </select>
                </div>
            </div>

            <div class="grid grid-cols-2 gap-2">
                <div>
                    <label class="block text-xs font-semibold text-gray-700 mb-1">Target Service / Keyword</label>
                    <input type="text" name="target_id" placeholder="e.g. Hair Colouring, Facial, Retail" class="w-full text-xs border border-gray-300 rounded-lg p-2">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-700 mb-1">Commission Rate (%)</label>
                    <input type="number" step="0.1" min="0" max="100" name="rate" value="30.0" class="w-full text-xs border border-gray-300 rounded-lg p-2 font-mono">
                </div>
            </div>

            <div>
                <label class="block text-xs font-semibold text-gray-700 mb-1">Rule Description & Notes</label>
                <textarea name="notes" rows="2" placeholder="Policy justification or requirements..." class="w-full text-xs border border-gray-300 rounded-lg p-2"></textarea>
            </div>

            <div class="pt-2 flex justify-end gap-2">
                <button type="button" onclick="window.closeModal('modal-add-commission-rule')" class="btn-secondary text-xs">Cancel</button>
                <button type="submit" class="btn-primary text-xs">Save Commission Rule</button>
            </div>
        </form>
    </x-modal>
</x-layouts.app>
