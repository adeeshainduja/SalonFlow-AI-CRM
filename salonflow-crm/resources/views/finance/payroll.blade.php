<x-layouts.app :currentTenant="$currentTenant" :currentBranch="$currentBranch">
    <x-slot name="title">Staff Payroll & Compensation</x-slot>

    <x-page-header title="Staff Payroll & Compensation Processing" subtitle="Effective-dated salary calculations, service commissions, allowances, deductions, and auditable payslips for {{ $currentTenant['name'] }}">
        <x-slot name="actions">
            <a href="{{ route('admin.finance-settings') }}" class="btn-secondary text-xs">
                ⚙ Payroll Rules
            </a>
            <button type="button" onclick="window.exportTableToCSV('payroll-table', 'payroll-batch.csv')" class="btn-secondary text-xs">
                <x-icon name="download" class="w-3.5 h-3.5" /> Export Payroll Sheet
            </button>
            <form method="POST" action="{{ route('finance.payroll.run') }}" class="inline" onsubmit="return confirm('Finalize and settle this payroll batch calculation?');">
                @csrf
                <button type="submit" class="btn-primary text-xs bg-emerald-600 hover:bg-emerald-700 text-white">
                    Finalize & Run Payroll Batch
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
    @if(session('error'))
        <div class="mb-4 p-3 bg-rose-50 border border-rose-200 text-rose-800 text-xs rounded-lg flex items-center justify-between">
            <span>{{ session('error') }}</span>
            <button type="button" onclick="this.parentElement.remove()" class="text-rose-500 hover:text-rose-800">✕</button>
        </div>
    @endif

    @php
        $totalBase = collect($payrollList)->sum('base');
        $totalCommissions = collect($payrollList)->sum('commissions');
        $totalGross = collect($payrollList)->sum('gross');
        $totalNet = collect($payrollList)->sum('net');
        $totalDeductions = collect($payrollList)->sum('deductions');
    @endphp

    <!-- Payroll Cycle Summary Banner -->
    <div class="salon-card p-4 mb-6 bg-gradient-to-r from-[#161E54] to-indigo-900 text-white flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <span class="text-amber-300 uppercase text-[10px] font-bold tracking-wider">Current Cycle • {{ ucwords(str_replace('_', ' ', $financeSettings['payroll_frequency'] ?? 'Monthly')) }}</span>
            <h3 class="text-sm font-bold mt-0.5">{{ $payrollPeriod }}</h3>
            <p class="text-xs text-white/70 mt-0.5">Calculation method: {{ ucwords(str_replace('_', ' ', $financeSettings['payroll_method'] ?? 'Salary + Commission')) }}</p>
        </div>
        <div class="flex flex-wrap items-center gap-3 text-xs">
            <div class="px-3 py-1.5 bg-white/10 rounded-lg border border-white/20">
                <span class="text-white/70 block text-[10px]">Total Gross Pay</span>
                <strong class="font-mono text-sm">${{ number_format($totalGross, 2) }}</strong>
            </div>
            <div class="px-3 py-1.5 bg-emerald-500/20 text-emerald-300 rounded-lg border border-emerald-400/30">
                <span class="text-white/70 block text-[10px]">Total Net Disbursed</span>
                <strong class="font-mono text-sm font-bold text-white">${{ number_format($totalNet, 2) }}</strong>
            </div>
        </div>
    </div>

    <!-- Live Calculation Payroll Table -->
    <div class="salon-card overflow-hidden mb-6">
        <div class="p-4 border-b border-gray-200 flex items-center justify-between">
            <h3 class="text-xs font-bold text-gray-700 uppercase tracking-wider">Employee Compensation Calculation Roster</h3>
            <span class="text-xs text-gray-400 font-mono">{{ count($payrollList) }} Active Employees</span>
        </div>
        <div class="overflow-x-auto">
            <table id="payroll-table" class="w-full text-left text-xs">
                <thead class="bg-gray-50/75 border-b border-gray-200 text-gray-500 uppercase tracking-wider font-semibold text-[11px]">
                    <tr>
                        <th class="px-5 py-3.5">Employee</th>
                        <th class="px-5 py-3.5">Role</th>
                        <th class="px-5 py-3.5">Base Salary</th>
                        <th class="px-5 py-3.5">Earned Commissions</th>
                        <th class="px-5 py-3.5">Allowances / Bonuses</th>
                        <th class="px-5 py-3.5">Gross Pay</th>
                        <th class="px-5 py-3.5">Authorized Deductions</th>
                        <th class="px-5 py-3.5 font-bold text-navy">Net Payout</th>
                        <th class="px-5 py-3.5 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 text-gray-700 font-mono">
                    @forelse($payrollList as $p)
                        <tr class="hover:bg-gray-50/75 transition-colors">
                            <td class="px-5 py-3.5 whitespace-nowrap font-sans font-bold text-gray-900">
                                {{ $p['staff'] }}
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap font-sans text-gray-500">
                                {{ $p['role'] }}
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap text-gray-700">
                                ${{ number_format($p['base'], 2) }}
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap text-emerald-700 font-bold">
                                +${{ number_format($p['commissions'], 2) }}
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap text-indigo-700">
                                +${{ number_format($p['bonuses'], 2) }}
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap font-bold text-gray-900">
                                ${{ number_format($p['gross'], 2) }}
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap text-rose-600">
                                -${{ number_format($p['deductions'], 2) }}
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap font-bold text-sm text-navy">
                                ${{ number_format($p['net'], 2) }}
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap text-right font-sans">
                                <button type="button" onclick="openPayslipModal({{ json_encode($p) }})"
                                        class="btn-secondary text-[11px] px-2.5 py-1">
                                    Payslip Details →
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="text-center py-8 text-gray-400 font-sans">
                                No staff records available for payroll processing.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- Finalized Payroll Batches History -->
    <div class="salon-card overflow-hidden">
        <div class="p-4 border-b border-gray-200 flex items-center justify-between">
            <h3 class="text-xs font-bold text-gray-700 uppercase tracking-wider">Payroll Run History & Audit Records</h3>
            <span class="text-xs text-gray-400">Past finalized payroll batches</span>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-gray-50/75 border-b border-gray-200 text-gray-500 uppercase tracking-wider font-semibold text-[11px]">
                    <tr>
                        <th class="px-5 py-3.5">Batch Run #</th>
                        <th class="px-5 py-3.5">Period Dates</th>
                        <th class="px-5 py-3.5">Total Gross</th>
                        <th class="px-5 py-3.5">Total Deductions</th>
                        <th class="px-5 py-3.5">Total Net Disbursed</th>
                        <th class="px-5 py-3.5">Processed By</th>
                        <th class="px-5 py-3.5">Status</th>
                        <th class="px-5 py-3.5 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 text-gray-700 font-mono">
                    @forelse($runs as $r)
                        <tr class="hover:bg-gray-50/75 transition-colors">
                            <td class="px-5 py-3.5 whitespace-nowrap font-bold text-navy">
                                RUN-{{ str_pad($r->id, 4, '0', STR_PAD_LEFT) }}
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap font-sans">
                                {{ $r->period_start?->format('M d, Y') }} - {{ $r->period_end?->format('M d, Y') }}
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap">
                                ${{ number_format($r->total_gross, 2) }}
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap text-rose-600">
                                -${{ number_format($r->total_deductions, 2) }}
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap font-bold text-emerald-700">
                                ${{ number_format($r->total_net, 2) }}
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap font-sans text-gray-500">
                                {{ $r->processor?->name ?? 'Company Admin' }}
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap font-sans">
                                <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-emerald-50 text-emerald-800 border border-emerald-200">
                                    {{ ucfirst($r->status) }}
                                </span>
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap text-right font-sans">
                                @if($r->status === 'finalized')
                                    <form method="POST" action="{{ route('finance.payroll.approve') }}" class="inline">
                                        @csrf
                                        <input type="hidden" name="payroll_run_id" value="{{ $r->id }}">
                                        <button type="submit" class="btn-primary text-[10px] px-2 py-1 bg-emerald-600 hover:bg-emerald-700 text-white">
                                            Mark Paid ✓
                                        </button>
                                    </form>
                                @else
                                    <span class="text-[10px] text-gray-400 font-mono">Settled</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-center py-6 text-gray-400 font-sans">
                                No previous payroll run batches on record. Run the first batch using the button above.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- Payslip Preview Modal -->
    <x-modal id="payslip-modal" title="Employee Payslip Voucher" maxWidth="max-w-md">
        <div class="space-y-3 text-xs font-mono p-2">
            <div class="border-b border-gray-200 pb-2">
                <h4 id="payslip-name" class="font-bold text-sm text-gray-900 font-sans">Elena Rostova</h4>
                <p id="payslip-role" class="text-gray-500 font-sans">Master Stylist</p>
                <p class="text-[10px] text-gray-400 mt-0.5">{{ $currentTenant['name'] }} • {{ $currentBranch['name'] ?? 'Main Branch' }}</p>
                <p class="text-[10px] text-indigo-700 font-semibold mt-0.5">Period: {{ $payrollPeriod }}</p>
            </div>
            <div class="space-y-1.5 pt-1">
                <div class="flex justify-between"><span>Base Salary:</span> <span id="payslip-base">$0.00</span></div>
                <div class="flex justify-between text-emerald-700"><span>Earned Commissions:</span> <span id="payslip-comm">+$0.00</span></div>
                <div class="flex justify-between text-indigo-700"><span>Standard Allowances / Bonuses:</span> <span id="payslip-bonus">+$0.00</span></div>
                <div class="flex justify-between font-bold text-gray-800 pt-1 border-t border-gray-100">
                    <span>Total Gross Earnings:</span> <span id="payslip-gross">$0.00</span>
                </div>
                <div class="flex justify-between text-rose-600"><span>Authorized Deductions:</span> <span id="payslip-deduct">-$0.00</span></div>
                <div class="flex justify-between font-bold text-navy text-sm pt-2 border-t-2 border-gray-200">
                    <span>Net Disbursed Pay:</span> <span id="payslip-net" class="text-base text-emerald-700">$0.00</span>
                </div>
            </div>
            <p class="text-center text-gray-400 text-[10px] pt-2">Generated under company calculation rules. Immutable audit voucher.</p>
        </div>
        <div class="pt-3 border-t border-gray-200 flex justify-end gap-2">
            <button type="button" onclick="window.closeModal('payslip-modal')" class="btn-secondary text-xs">Close</button>
            <button type="button" onclick="window.print()" class="btn-primary text-xs">Print Voucher</button>
        </div>
    </x-modal>

    @push('scripts')
    <script>
        function openPayslipModal(p) {
            document.getElementById('payslip-name').innerText = p.staff;
            document.getElementById('payslip-role').innerText = p.role;
            document.getElementById('payslip-base').innerText = '$' + Number(p.base).toFixed(2);
            document.getElementById('payslip-comm').innerText = '+$' + Number(p.commissions).toFixed(2);
            document.getElementById('payslip-bonus').innerText = '+$' + Number(p.bonuses).toFixed(2);
            document.getElementById('payslip-gross').innerText = '$' + Number(p.gross).toFixed(2);
            document.getElementById('payslip-deduct').innerText = '-$' + Number(p.deductions).toFixed(2);
            document.getElementById('payslip-net').innerText = '$' + Number(p.net).toFixed(2);

            window.openModal('payslip-modal');
        }
    </script>
    @endpush
</x-layouts.app>
