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
        $totalAllowances = collect($payrollList)->sum('allowances');
        $totalGross = collect($payrollList)->sum('gross');
        $totalNet = collect($payrollList)->sum('net');
        $totalDeductions = collect($payrollList)->sum('deductions');
        $totalEpfEmployee = collect($payrollList)->sum('epf_employee');
        $totalEpfEmployer = collect($payrollList)->sum('epf_employer');
        $totalEtfEmployer = collect($payrollList)->sum('etf_employer');
    @endphp

    <!-- Payroll Cycle Summary Banner -->
    <div class="salon-card p-5 mb-6 bg-gradient-to-r from-[#161E54] via-indigo-900 to-[#161E54] text-white">
        <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
            <div>
                <span class="text-amber-300 uppercase text-[10px] font-bold tracking-wider">Current Cycle • {{ ucwords(str_replace('_', ' ', $financeSettings['payroll_frequency'] ?? 'Monthly')) }}</span>
                <h3 class="text-base font-bold mt-0.5">{{ $payrollPeriod }}</h3>
                <p class="text-xs text-white/70 mt-0.5">Calculation method: {{ ucwords(str_replace('_', ' ', $financeSettings['payroll_method'] ?? 'Salary + Commission')) }} • Sri Lankan EPF / ETF Compliant</p>
            </div>
            <div class="flex flex-wrap items-center gap-3 text-xs">
                <div class="px-3.5 py-2 bg-white/10 rounded-xl border border-white/20">
                    <span class="text-white/70 block text-[10px]">Total Basic Salaries</span>
                    <strong class="font-mono text-sm">@currency($totalBase)</strong>
                </div>
                <div class="px-3.5 py-2 bg-white/10 rounded-xl border border-white/20">
                    <span class="text-white/70 block text-[10px]">Total Commissions</span>
                    <strong class="font-mono text-sm text-emerald-300">+@currency($totalCommissions)</strong>
                </div>
                <div class="px-3.5 py-2 bg-white/10 rounded-xl border border-white/20">
                    <span class="text-white/70 block text-[10px]">Total Gross Pay</span>
                    <strong class="font-mono text-sm">@currency($totalGross)</strong>
                </div>
                <div class="px-3.5 py-2 bg-emerald-500/20 text-emerald-300 rounded-xl border border-emerald-400/40">
                    <span class="text-white/70 block text-[10px]">Total Net Disbursed</span>
                    <strong class="font-mono text-base font-bold text-white">@currency($totalNet)</strong>
                </div>
            </div>
        </div>

        <!-- Statutory Overview Sub-strip -->
        <div class="mt-4 pt-3 border-t border-white/15 flex flex-wrap items-center justify-between gap-3 text-[11px] text-white/80">
            <div class="flex items-center gap-4">
                <span>Employee EPF (8%): <strong class="font-mono text-white">@currency($totalEpfEmployee)</strong></span>
                <span>Employer EPF (12%): <strong class="font-mono text-white">@currency($totalEpfEmployer)</strong></span>
                <span>Employer ETF (3%): <strong class="font-mono text-white">@currency($totalEtfEmployer)</strong></span>
            </div>
            <div class="text-[10px] text-amber-200">
                Employer Statutory Burden: <strong class="font-mono text-white">@currency($totalEpfEmployer + $totalEtfEmployer)</strong> (Tracked separately from net pay)
            </div>
        </div>
    </div>

    <!-- Live Calculation Payroll Table -->
    <div class="salon-card overflow-hidden mb-6">
        <div class="p-4 border-b border-gray-200 flex items-center justify-between">
            <div>
                <h3 class="text-xs font-bold text-gray-700 uppercase tracking-wider">Employee Compensation Calculation Roster</h3>
                <p class="text-[11px] text-gray-500">Live payroll computed from individual employee salary overrides, job position defaults, and approved commissions</p>
            </div>
            <span class="text-xs text-gray-400 font-mono">{{ count($payrollList) }} Staff Listed</span>
        </div>
        <div class="overflow-x-auto">
            <table id="payroll-table" class="w-full text-left text-xs">
                <thead class="bg-gray-50/75 border-b border-gray-200 text-gray-500 uppercase tracking-wider font-semibold text-[11px]">
                    <tr>
                        <th class="px-4 py-3.5">Employee & Job Position</th>
                        <th class="px-4 py-3.5">Branch</th>
                        <th class="px-4 py-3.5">Scheme & Base Salary</th>
                        <th class="px-4 py-3.5">Commissionable Sales</th>
                        <th class="px-4 py-3.5">Commissions</th>
                        <th class="px-4 py-3.5">Allowances / OT</th>
                        <th class="px-4 py-3.5">Statutory (EPF)</th>
                        <th class="px-4 py-3.5">Gross Pay</th>
                        <th class="px-4 py-3.5">Deductions</th>
                        <th class="px-4 py-3.5 font-bold text-navy">Net Payout</th>
                        <th class="px-4 py-3.5">Status</th>
                        <th class="px-4 py-3.5 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 text-gray-700 font-mono">
                    @forelse($payrollList as $p)
                        <tr class="hover:bg-gray-50/75 transition-colors">
                            <td class="px-4 py-3.5 whitespace-nowrap font-sans">
                                <div class="font-bold text-gray-900">{{ $p['staff'] }}</div>
                                <div class="flex items-center gap-1.5 mt-0.5">
                                    <span class="text-[11px] text-gray-500 font-medium">{{ $p['job_position'] }}</span>
                                    @if($p['policy_source'] === 'employee_policy')
                                        <span class="px-1.5 py-0.5 rounded text-[9px] font-semibold bg-indigo-50 text-indigo-700 border border-indigo-200">
                                            Custom Override
                                        </span>
                                    @elseif($p['policy_source'] === 'job_position_default')
                                        <span class="px-1.5 py-0.5 rounded text-[9px] font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                            Position Default
                                        </span>
                                    @else
                                        <span class="px-1.5 py-0.5 rounded text-[9px] font-semibold bg-amber-50 text-amber-700 border border-amber-200">
                                            Company Default
                                        </span>
                                    @endif
                                </div>
                            </td>
                            <td class="px-4 py-3.5 whitespace-nowrap font-sans text-gray-600">
                                {{ $p['branch'] }}
                            </td>
                            <td class="px-4 py-3.5 whitespace-nowrap">
                                <div class="font-bold text-gray-800">@currency($p['base'])</div>
                                <span class="text-[10px] text-gray-400 font-sans block">{{ $p['salary_method_label'] }}</span>
                            </td>
                            <td class="px-4 py-3.5 whitespace-nowrap text-gray-600">
                                <div>@currency($p['commissionable_sales'])</div>
                                <span class="text-[10px] text-gray-400 font-sans block">
                                    {{ $p['commission_rate'] }}% ({{ str_replace('_', ' ', $p['commission_basis']) }})
                                </span>
                            </td>
                            <td class="px-4 py-3.5 whitespace-nowrap text-emerald-700 font-bold">
                                +@currency($p['commissions'])
                            </td>
                            <td class="px-4 py-3.5 whitespace-nowrap text-indigo-700">
                                <div>+@currency($p['allowances'])</div>
                                @if($p['overtime'] > 0)
                                    <span class="text-[10px] text-indigo-500 font-sans block">OT: +@currency($p['overtime'])</span>
                                @endif
                            </td>
                            <td class="px-4 py-3.5 whitespace-nowrap">
                                @if($p['epf_employee'] > 0)
                                    <div class="text-rose-600 text-[11px]">EPF 8%: -@currency($p['epf_employee'])</div>
                                    <div class="text-[10px] text-gray-400 font-sans">Empr 15%: @currency($p['epf_employer'] + $p['etf_employer'])</div>
                                @else
                                    <span class="text-[11px] text-gray-400 font-sans">Exempt / N/A</span>
                                @endif
                            </td>
                            <td class="px-4 py-3.5 whitespace-nowrap font-bold text-gray-900">
                                @currency($p['gross'])
                            </td>
                            <td class="px-4 py-3.5 whitespace-nowrap text-rose-600">
                                -@currency($p['deductions'])
                            </td>
                            <td class="px-4 py-3.5 whitespace-nowrap font-bold text-sm text-navy">
                                @currency($p['net'])
                            </td>
                            <td class="px-4 py-3.5 whitespace-nowrap font-sans">
                                <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-blue-50 text-blue-700 border border-blue-200">
                                    {{ $p['status'] ?? 'Ready' }}
                                </span>
                            </td>
                            <td class="px-4 py-3.5 whitespace-nowrap text-right font-sans">
                                <button type="button" onclick="openPayslipModal({{ json_encode($p) }})"
                                        class="btn-secondary text-[11px] px-2.5 py-1">
                                    Payslip Details →
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="12" class="text-center py-8 text-gray-400 font-sans">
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
                                @date($r->period_start) - @date($r->period_end)
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap">
                                @currency($r->total_gross)
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap text-rose-600">
                                -@currency($r->total_deductions)
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap font-bold text-emerald-700">
                                @currency($r->total_net)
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
    <x-modal id="payslip-modal" title="Employee Payslip Voucher" maxWidth="max-w-lg">
        <div class="space-y-4 text-xs font-mono p-3">
            <div class="border-b border-gray-200 pb-3 flex items-start justify-between">
                <div>
                    <h4 id="payslip-name" class="font-bold text-base text-gray-900 font-sans">Employee Name</h4>
                    <p id="payslip-role" class="text-gray-600 font-sans font-medium">Job Position</p>
                    <p id="payslip-branch" class="text-[10px] text-gray-400 mt-0.5">{{ $currentTenant['name'] }} • Main Branch</p>
                    <p class="text-[10px] text-indigo-700 font-semibold mt-0.5">Cycle: {{ $payrollPeriod }}</p>
                </div>
                <div class="text-right">
                    <span id="payslip-policy-pill" class="inline-block px-2 py-0.5 rounded text-[9px] font-bold bg-indigo-50 text-indigo-700 border border-indigo-200 font-sans">
                        Policy
                    </span>
                    <p id="payslip-method" class="text-[10px] text-gray-400 font-sans mt-1">Payment Method</p>
                </div>
            </div>

            <!-- Earnings Section -->
            <div class="space-y-1.5">
                <span class="text-[10px] font-bold uppercase tracking-wider text-gray-400 font-sans block">Earnings Breakdown</span>
                <div class="flex justify-between"><span>Basic Monthly Salary:</span> <span id="payslip-base" class="font-bold">Rs. 0.00</span></div>
                <div class="flex justify-between text-emerald-700">
                    <div>
                        <span>Earned Commission:</span>
                        <span id="payslip-comm-details" class="text-[10px] text-gray-400 block font-sans"></span>
                    </div>
                    <span id="payslip-comm" class="font-bold">+Rs. 0.00</span>
                </div>
                <div class="flex justify-between text-indigo-700"><span>Monthly Allowances & Stipends:</span> <span id="payslip-bonus">+Rs. 0.00</span></div>
                <div class="flex justify-between text-indigo-700"><span>Approved Overtime Pay:</span> <span id="payslip-ot">+Rs. 0.00</span></div>
                <div class="flex justify-between font-bold text-gray-900 pt-1 border-t border-gray-200">
                    <span>Total Gross Earnings:</span> <span id="payslip-gross">Rs. 0.00</span>
                </div>
            </div>

            <!-- Employee Deductions Section -->
            <div class="space-y-1.5 pt-2 border-t border-gray-100">
                <span class="text-[10px] font-bold uppercase tracking-wider text-gray-400 font-sans block">Employee Deductions</span>
                <div class="flex justify-between text-rose-600"><span>Employee EPF Contribution (8%):</span> <span id="payslip-epf-emp">-Rs. 0.00</span></div>
                <div class="flex justify-between text-rose-600"><span>Other Authorized Deductions:</span> <span id="payslip-deduct">-Rs. 0.00</span></div>
                <div class="flex justify-between font-bold text-rose-700 pt-1 border-t border-gray-100">
                    <span>Total Employee Deductions:</span> <span id="payslip-total-deduct">-Rs. 0.00</span>
                </div>
            </div>

            <!-- Net Disbursed Salary -->
            <div class="p-3 bg-emerald-50 rounded-xl border border-emerald-200 flex justify-between items-center">
                <div>
                    <span class="text-emerald-900 font-bold font-sans text-xs block">Net Disbursed Take-Home Pay</span>
                    <span class="text-[10px] text-emerald-700 font-sans">Payable to employee bank account</span>
                </div>
                <span id="payslip-net" class="text-lg font-bold text-emerald-800 font-mono">Rs. 0.00</span>
            </div>

            <!-- Employer Statutory Contributions (Separate Accounting) -->
            <div class="p-3 bg-gray-50 rounded-xl border border-gray-200 space-y-1 text-[11px]">
                <div class="flex justify-between font-sans text-gray-700 font-semibold border-b border-gray-200 pb-1">
                    <span>Employer Statutory Remittances (Separate Burden):</span>
                </div>
                <div class="flex justify-between text-gray-600"><span>Employer EPF (12%):</span> <span id="payslip-epf-empr">+Rs. 0.00</span></div>
                <div class="flex justify-between text-gray-600"><span>Employer ETF (3%):</span> <span id="payslip-etf-empr">+Rs. 0.00</span></div>
                <div class="flex justify-between font-bold text-gray-800 pt-1 border-t border-gray-200">
                    <span>Total Employer Statutory Contribution:</span> <span id="payslip-statutory-total">+Rs. 0.00</span>
                </div>
                <p class="text-[10px] text-gray-400 pt-1 font-sans">These amounts are remitted directly to the Central Bank of Sri Lanka EPF & ETF Boards and are not deducted from employee pay.</p>
            </div>
        </div>
        <div class="pt-3 border-t border-gray-200 flex justify-end gap-2">
            <button type="button" onclick="window.closeModal('payslip-modal')" class="btn-secondary text-xs">Close</button>
            <button type="button" onclick="window.print()" class="btn-primary text-xs">
                <x-icon name="printer" class="w-3.5 h-3.5" /> Print Payslip
            </button>
        </div>
    </x-modal>

    @push('scripts')
    <script>
        function openPayslipModal(p) {
            const fmt = (num) => 'Rs. ' + Number(num || 0).toLocaleString('en-LK', {minimumFractionDigits: 2, maximumFractionDigits: 2});
            document.getElementById('payslip-name').innerText = p.staff;
            document.getElementById('payslip-role').innerText = p.job_position || p.role;
            document.getElementById('payslip-branch').innerText = (p.branch || 'Main Branch') + ' • ' + "{{ $currentTenant['name'] }}";

            // Policy pill
            const pill = document.getElementById('payslip-policy-pill');
            if (pill) {
                if (p.policy_source === 'employee_policy') {
                    pill.innerText = 'Employee Override';
                    pill.className = 'inline-block px-2 py-0.5 rounded text-[9px] font-bold bg-indigo-50 text-indigo-700 border border-indigo-200 font-sans';
                } else if (p.policy_source === 'job_position_default') {
                    pill.innerText = 'Position Default';
                    pill.className = 'inline-block px-2 py-0.5 rounded text-[9px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200 font-sans';
                } else {
                    pill.innerText = 'Company Default';
                    pill.className = 'inline-block px-2 py-0.5 rounded text-[9px] font-bold bg-amber-50 text-amber-700 border border-amber-200 font-sans';
                }
            }

            document.getElementById('payslip-method').innerText = p.salary_method_label || 'Fixed Salary';
            document.getElementById('payslip-base').innerText = fmt(p.base);
            document.getElementById('payslip-comm').innerText = '+' + fmt(p.commissions);

            const commDetails = document.getElementById('payslip-comm-details');
            if (commDetails) {
                commDetails.innerText = 'Sales: ' + fmt(p.commissionable_sales) + ' @ ' + p.commission_rate + '% (' + (p.commission_basis ? p.commission_basis.replace('_', ' ') : 'services') + ')';
            }

            document.getElementById('payslip-bonus').innerText = '+' + fmt(p.allowances || p.bonuses);
            document.getElementById('payslip-ot').innerText = '+' + fmt(p.overtime || 0);
            document.getElementById('payslip-gross').innerText = fmt(p.gross);

            // Deductions
            document.getElementById('payslip-epf-emp').innerText = '-' + fmt(p.epf_employee || 0);
            const otherDeduct = Math.max(0, (p.deductions || 0) - (p.epf_employee || 0));
            document.getElementById('payslip-deduct').innerText = '-' + fmt(otherDeduct);
            document.getElementById('payslip-total-deduct').innerText = '-' + fmt(p.deductions || 0);

            // Net
            document.getElementById('payslip-net').innerText = fmt(p.net);

            // Employer statutory
            const epfEmpr = Number(p.epf_employer || 0);
            const etfEmpr = Number(p.etf_employer || 0);
            document.getElementById('payslip-epf-empr').innerText = '+' + fmt(epfEmpr);
            document.getElementById('payslip-etf-empr').innerText = '+' + fmt(etfEmpr);
            document.getElementById('payslip-statutory-total').innerText = '+' + fmt(epfEmpr + etfEmpr);

            window.openModal('payslip-modal');
        }
    </script>
    @endpush
</x-layouts.app>
