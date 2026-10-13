<x-layouts.app :currentTenant="$currentTenant" :currentBranch="$currentBranch">
    <x-slot name="title">Staff Payroll & Compensation</x-slot>

    <x-page-header title="Staff Payroll & Payslips" subtitle="Semi-monthly payroll calculation, service commissions, product sales bonuses, and deductions">
        <x-slot name="actions">
            <button type="button" onclick="window.exportTableToCSV('payroll-table', 'payroll-october.csv')" class="btn-secondary text-xs">
                <x-icon name="download" class="w-3.5 h-3.5" /> Export Payroll Sheet
            </button>
            <form method="POST" action="{{ route('finance.payroll.run') }}" class="inline" onsubmit="return confirm('Finalize and process this payroll batch for active staff?');">
                @csrf
                <button type="submit" class="btn-primary text-xs">
                    Run Payroll Batch
                </button>
            </form>
        </x-slot>
    </x-page-header>

    <!-- Period Selector Banner -->
    <div class="salon-card p-4 mb-6 flex flex-col sm:flex-row sm:items-center justify-between gap-3 text-xs">
        <div>
            <span class="text-gray-400 uppercase text-[10px] font-bold">Active Payroll Cycle</span>
            <div class="text-sm font-bold text-gray-900 mt-0.5">{{ $payrollPeriod }}</div>
        </div>
        <div class="flex items-center gap-2">
            <span class="text-emerald-700 bg-emerald-50 border border-emerald-200 px-2.5 py-1 rounded-full font-bold">
                Total Net Payroll: $11,775.00
            </span>
        </div>
    </div>

    <!-- Payroll Table -->
    <div class="salon-card overflow-hidden">
        <div class="overflow-x-auto">
            <table id="payroll-table" class="w-full text-left text-xs">
                <thead class="bg-gray-50/75 border-b border-gray-200 text-gray-500 uppercase tracking-wider font-semibold text-[11px]">
                    <tr>
                        <th class="px-5 py-3.5">Employee</th>
                        <th class="px-5 py-3.5">Role</th>
                        <th class="px-5 py-3.5">Base Salary</th>
                        <th class="px-5 py-3.5">Service Commissions</th>
                        <th class="px-5 py-3.5">Retail Bonuses</th>
                        <th class="px-5 py-3.5">Deductions / Taxes</th>
                        <th class="px-5 py-3.5 font-bold text-gray-900">Net Pay</th>
                        <th class="px-5 py-3.5">Status</th>
                        <th class="px-5 py-3.5 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 text-gray-700 font-mono">
                    @foreach($payrollList as $p)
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
                            <td class="px-5 py-3.5 whitespace-nowrap text-rose-600">
                                -${{ number_format($p['deductions'], 2) }}
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap font-bold text-sm text-navy">
                                ${{ number_format($p['net'], 2) }}
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap font-sans">
                                <x-status-badge :status="$p['status']" />
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap text-right font-sans">
                                <button type="button" onclick="previewPayslipDemo('{{ $p['staff'] }}', '{{ $p['role'] }}', '{{ $p['net'] }}')"
                                        class="btn-secondary text-[11px] px-2.5 py-1">
                                    Payslip →
                                </button>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <!-- Payslip Preview Modal -->
    <x-modal id="payslip-modal" title="Employee Payslip" maxWidth="max-w-md" subtitle="Period: Oct 01 - Oct 15, 2026">
        <div class="space-y-3 text-xs font-mono p-2">
            <div class="border-b border-gray-200 pb-2">
                <h4 id="payslip-name" class="font-bold text-sm text-gray-900 font-sans">Elena Rostova</h4>
                <p id="payslip-role" class="text-gray-500 font-sans">Master Stylist</p>
                <p class="text-[10px] text-gray-400 mt-0.5">Salon Alpha Downtown Flagship</p>
            </div>
            <div class="space-y-1.5 pt-1">
                <div class="flex justify-between"><span>Base Salary:</span> <span>$1,800.00</span></div>
                <div class="flex justify-between text-emerald-700"><span>Service Commissions (35% tier):</span> <span>+$1,240.00</span></div>
                <div class="flex justify-between text-indigo-700"><span>Retail Sales Bonus:</span> <span>+$200.00</span></div>
                <div class="flex justify-between text-rose-600"><span>Tax Withholding & Social:</span> <span>-$150.00</span></div>
                <div class="border-t border-gray-300 pt-2 flex justify-between font-bold text-sm text-navy font-sans">
                    <span>NET DIRECT DEPOSIT:</span>
                    <span id="payslip-net" class="font-mono text-base">$3,090.00</span>
                </div>
            </div>
        </div>
        <x-slot name="footer">
            <button type="button" onclick="window.closeModal('payslip-modal')" class="btn-secondary text-xs">Close</button>
            <button type="button" onclick="window.print()" class="btn-primary text-xs">
                <x-icon name="printer" class="w-3.5 h-3.5" /> Print Payslip
            </button>
        </x-slot>
    </x-modal>

    @push('scripts')
    <script>
        function previewPayslipDemo(name, role, net) {
            document.getElementById('payslip-name').innerText = name;
            document.getElementById('payslip-role').innerText = role;
            document.getElementById('payslip-net').innerText = '$' + Number(net).toLocaleString('en-US', { minimumFractionDigits: 2 });
            window.openModal('payslip-modal');
        }
    </script>
    @endpush
</x-layouts.app>
