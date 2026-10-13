<x-layouts.app :currentTenant="$currentTenant" :currentBranch="$currentBranch">
    <x-slot name="title">Company Finance Settings & Calculation Policies</x-slot>

    <x-page-header title="Company Finance Policies & Rules" subtitle="Configure tenant-isolated calculation policies for commissions, payroll runs, profit recognition, and approval thresholds">
        <x-slot name="actions">
            <a href="{{ route('admin.settings') }}" class="btn-secondary text-xs">
                ← Salon Profile Settings
            </a>
            <button type="submit" form="finance-settings-form" class="btn-primary text-xs">
                <x-icon name="check" class="w-3.5 h-3.5" /> Save Company Policies
            </button>
        </x-slot>
    </x-page-header>

    @if(session('success'))
        <div class="mb-4 p-3 bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs rounded-lg flex items-center justify-between">
            <span class="flex items-center gap-2">
                <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                {{ session('success') }}
            </span>
            <button type="button" onclick="this.parentElement.remove()" class="text-emerald-500 hover:text-emerald-800">✕</button>
        </div>
    @endif
    @if(session('error'))
        <div class="mb-4 p-3 bg-rose-50 border border-rose-200 text-rose-800 text-xs rounded-lg flex items-center justify-between">
            <span>{{ session('error') }}</span>
            <button type="button" onclick="this.parentElement.remove()" class="text-rose-500 hover:text-rose-800">✕</button>
        </div>
    @endif

    <!-- Company Badge Banner -->
    <div class="salon-card p-4 mb-6 bg-gradient-to-r from-[#161E54] to-indigo-900 text-white flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div class="flex items-center gap-3">
            <div class="w-10 h-10 rounded-xl bg-white/10 flex items-center justify-center font-bold text-sm border border-white/20">
                🏦
            </div>
            <div>
                <h3 class="text-sm font-bold tracking-wide">{{ $currentTenant['name'] }} — Finance Architecture</h3>
                <p class="text-xs text-white/70">Tenant ID: #{{ $currentTenant['id'] }} • Changes saved here only affect this company and are strictly isolated.</p>
            </div>
        </div>
        <div class="flex items-center gap-3 text-xs">
            <div class="px-3 py-1 bg-white/10 rounded-lg border border-white/20 font-mono">
                Current Default Commission: <strong class="text-amber-300 font-bold text-sm">{{ $settings['default_commission_rate'] ?? 25 }}%</strong>
            </div>
        </div>
    </div>

    <!-- Main Navigation Tabs for Finance Groups -->
    <div class="salon-card mb-6 p-1.5 flex items-center gap-1 overflow-x-auto text-xs font-semibold">
        <button type="button" onclick="switchFinanceTab('tab-general', this)" class="finance-tab-btn px-4 py-2 rounded-lg bg-[#161E54] text-white transition-all whitespace-nowrap">
            1. General Finance
        </button>
        <button type="button" onclick="switchFinanceTab('tab-commission', this)" class="finance-tab-btn px-4 py-2 rounded-lg text-gray-600 hover:text-gray-900 hover:bg-gray-100 transition-all whitespace-nowrap">
            2. Commission Engine
        </button>
        <button type="button" onclick="switchFinanceTab('tab-payroll', this)" class="finance-tab-btn px-4 py-2 rounded-lg text-gray-600 hover:text-gray-900 hover:bg-gray-100 transition-all whitespace-nowrap">
            3. Staff Payroll
        </button>
        <button type="button" onclick="switchFinanceTab('tab-profit', this)" class="finance-tab-btn px-4 py-2 rounded-lg text-gray-600 hover:text-gray-900 hover:bg-gray-100 transition-all whitespace-nowrap">
            4. Profit Calculation
        </button>
        <button type="button" onclick="switchFinanceTab('tab-permissions', this)" class="finance-tab-btn px-4 py-2 rounded-lg text-gray-600 hover:text-gray-900 hover:bg-gray-100 transition-all whitespace-nowrap">
            5. Financial Approvals
        </button>
        <button type="button" onclick="switchFinanceTab('tab-history', this)" class="finance-tab-btn px-4 py-2 rounded-lg text-gray-600 hover:text-gray-900 hover:bg-gray-100 transition-all whitespace-nowrap">
            6. Rate Change History
        </button>
    </div>

    <form id="finance-settings-form" action="{{ route('admin.finance-settings.update') }}" method="POST">
        @csrf

        <!-- ========================================== -->
        <!-- TAB 1: GENERAL FINANCE SETTINGS            -->
        <!-- ========================================== -->
        <div id="tab-general" class="finance-tab-pane space-y-6">
            <div class="salon-card p-5 space-y-4">
                <h3 class="text-sm font-bold text-gray-900 tracking-tight pb-2 border-b border-gray-100 flex items-center justify-between">
                    <span>A. Company Fiscal & Invoicing Configuration</span>
                    <span class="text-[11px] text-gray-400 font-normal">Base company accounting standards</span>
                </h3>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 mb-1">Company Currency Code</label>
                        <select name="currency" class="w-full text-xs border border-gray-300 rounded-lg p-2.5 bg-white font-mono">
                            <option value="USD" {{ ($settings['currency'] ?? '') === 'USD' ? 'selected' : '' }}>USD ($) - US Dollar</option>
                            <option value="LKR" {{ ($settings['currency'] ?? '') === 'LKR' ? 'selected' : '' }}>LKR (Rs) - Sri Lankan Rupee</option>
                            <option value="EUR" {{ ($settings['currency'] ?? '') === 'EUR' ? 'selected' : '' }}>EUR (€) - Euro</option>
                            <option value="GBP" {{ ($settings['currency'] ?? '') === 'GBP' ? 'selected' : '' }}>GBP (£) - British Pound</option>
                            <option value="AUD" {{ ($settings['currency'] ?? '') === 'AUD' ? 'selected' : '' }}>AUD ($) - Australian Dollar</option>
                            <option value="CAD" {{ ($settings['currency'] ?? '') === 'CAD' ? 'selected' : '' }}>CAD ($) - Canadian Dollar</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-gray-700 mb-1">Financial Year Starting Month</label>
                        <select name="financial_year_start" class="w-full text-xs border border-gray-300 rounded-lg p-2.5 bg-white">
                            @foreach(['January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December'] as $idx => $month)
                                <option value="{{ $idx + 1 }}" {{ ($settings['financial_year_start'] ?? 1) == ($idx + 1) ? 'selected' : '' }}>
                                    {{ $month }} (Month {{ $idx + 1 }})
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-gray-700 mb-1">Default Tax / VAT Rate (%)</label>
                        <input type="number" step="0.01" min="0" max="100" name="default_tax_rate" value="{{ $settings['default_tax_rate'] ?? 8.5 }}" class="w-full text-xs border border-gray-300 rounded-lg p-2.5 font-mono">
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 mb-1">Invoice Numbering Prefix</label>
                        <input type="text" name="invoice_prefix" value="{{ $settings['invoice_prefix'] ?? 'INV-' . date('Y') . '-' }}" class="w-full text-xs border border-gray-300 rounded-lg p-2.5 font-mono">
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-gray-700 mb-1">Invoice Payment Terms (Days)</label>
                        <input type="number" min="0" name="payment_terms_days" value="{{ $settings['payment_terms_days'] ?? 0 }}" class="w-full text-xs border border-gray-300 rounded-lg p-2.5 font-mono">
                        <p class="text-[10px] text-gray-400 mt-0.5">0 = Due on receipt / POS checkout</p>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-gray-700 mb-1">Decimal Precision & Rounding</label>
                        <div class="grid grid-cols-2 gap-2">
                            <select name="decimal_precision" class="w-full text-xs border border-gray-300 rounded-lg p-2.5 bg-white font-mono">
                                <option value="2" {{ ($settings['decimal_precision'] ?? 2) == 2 ? 'selected' : '' }}>2 Decimals</option>
                                <option value="0" {{ ($settings['decimal_precision'] ?? 2) == 0 ? 'selected' : '' }}>0 Decimals</option>
                            </select>
                            <select name="rounding_policy" class="w-full text-xs border border-gray-300 rounded-lg p-2.5 bg-white">
                                <option value="half_up" {{ ($settings['rounding_policy'] ?? '') === 'half_up' ? 'selected' : '' }}>Half-Up</option>
                                <option value="floor" {{ ($settings['rounding_policy'] ?? '') === 'floor' ? 'selected' : '' }}>Floor</option>
                                <option value="ceil" {{ ($settings['rounding_policy'] ?? '') === 'ceil' ? 'selected' : '' }}>Ceil</option>
                            </select>
                        </div>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 pt-2">
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 mb-1">Default Payment Status on New Sale</label>
                        <select name="default_payment_status" class="w-full text-xs border border-gray-300 rounded-lg p-2.5 bg-white">
                            <option value="paid" {{ ($settings['default_payment_status'] ?? '') === 'paid' ? 'selected' : '' }}>Paid in Full</option>
                            <option value="unpaid" {{ ($settings['default_payment_status'] ?? '') === 'unpaid' ? 'selected' : '' }}>Unpaid / Invoice Sent</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 mb-1">Expense Auto-Approval Threshold ($)</label>
                        <input type="number" step="1" min="0" name="expense_approval_threshold" value="{{ $settings['expense_approval_threshold'] ?? 250 }}" class="w-full text-xs border border-gray-300 rounded-lg p-2.5 font-mono">
                        <p class="text-[10px] text-gray-400 mt-0.5">Operating expenses above this amount require authorized Manager approval</p>
                    </div>
                </div>

                <div class="pt-2">
                    <label class="flex items-center gap-2 cursor-pointer text-xs text-gray-700">
                        <input type="checkbox" name="tax_inclusive_pricing" value="1" {{ !empty($settings['tax_inclusive_pricing']) ? 'checked' : '' }} class="rounded text-navy">
                        <span class="font-semibold">Catalog menu prices already include tax / VAT (Tax-inclusive pricing)</span>
                    </label>
                </div>
            </div>
        </div>

        <!-- ========================================== -->
        <!-- TAB 2: COMMISSION ENGINE SETTINGS          -->
        <!-- ========================================== -->
        <div id="tab-commission" class="finance-tab-pane hidden space-y-6">
            <div class="salon-card p-5 space-y-4">
                <div class="pb-2 border-b border-gray-100 flex items-center justify-between">
                    <div>
                        <h3 class="text-sm font-bold text-gray-900 tracking-tight">B. Company Commission Calculation Policies</h3>
                        <p class="text-xs text-gray-500">Every salon company determines its commission rate independently.</p>
                    </div>
                    <label class="flex items-center gap-2 cursor-pointer text-xs font-bold text-navy">
                        <input type="checkbox" name="commission_enabled" value="1" {{ !empty($settings['commission_enabled']) ? 'checked' : '' }} class="rounded text-navy">
                        <span>Enable Commission Engine</span>
                    </label>
                </div>

                <!-- Highlight Box: Company Default Commission Rate -->
                <div class="p-4 rounded-xl bg-amber-50/70 border border-amber-200 grid grid-cols-1 sm:grid-cols-3 gap-4 items-center">
                    <div class="sm:col-span-2">
                        <span class="text-xs font-bold text-amber-950 uppercase tracking-wide">Company Default Staff Commission Rate</span>
                        <p class="text-xs text-amber-900/80 mt-0.5">
                            This is the standard rate applied to all eligible services unless an explicit staff or service rule overrides it.
                            <br><em>(Example: Salon Alpha configured at 25%, Salon Beta at 34%, etc.)</em>
                        </p>
                    </div>
                    <div>
                        <div class="relative">
                            <input type="number" step="0.1" min="0" max="100" name="default_commission_rate" value="{{ $settings['default_commission_rate'] ?? 25.0 }}" class="w-full text-base font-bold text-navy border-2 border-amber-300 rounded-lg p-2.5 font-mono pr-8 focus:ring-2 focus:ring-navy" required>
                            <span class="absolute right-3 top-3 font-bold text-gray-500 text-sm">%</span>
                        </div>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 mb-1">Default Calculation Method</label>
                        <select name="default_commission_method" class="w-full text-xs border border-gray-300 rounded-lg p-2.5 bg-white">
                            <option value="percentage" {{ ($settings['default_commission_method'] ?? '') === 'percentage' ? 'selected' : '' }}>Method 1: Percentage of Service Sales</option>
                            <option value="fixed" {{ ($settings['default_commission_method'] ?? '') === 'fixed' ? 'selected' : '' }}>Method 2: Fixed Amount Per Service Completed</option>
                            <option value="tiered" {{ ($settings['default_commission_method'] ?? '') === 'tiered' ? 'selected' : '' }}>Method 5: Tiered Sales Volume Accelerators</option>
                            <option value="salary_plus_commission" {{ ($settings['default_commission_method'] ?? '') === 'salary_plus_commission' ? 'selected' : '' }}>Method 6: Base Salary + Commission</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-gray-700 mb-1">Commission Calculation Basis</label>
                        <select name="commission_calculation_basis" class="w-full text-xs border border-gray-300 rounded-lg p-2.5 bg-white">
                            <option value="after_discount" {{ ($settings['commission_calculation_basis'] ?? '') === 'after_discount' ? 'selected' : '' }}>Service Price After Discount</option>
                            <option value="before_discount" {{ ($settings['commission_calculation_basis'] ?? '') === 'before_discount' ? 'selected' : '' }}>Service Price Before Discount (Gross Catalog Price)</option>
                            <option value="net_tax" {{ ($settings['commission_calculation_basis'] ?? '') === 'net_tax' ? 'selected' : '' }}>Price Excluding Tax / VAT</option>
                            <option value="profit_margin" {{ ($settings['commission_calculation_basis'] ?? '') === 'profit_margin' ? 'selected' : '' }}>Price Less Direct Consumable Product Cost</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-gray-700 mb-1">Commission Eligibility Trigger</label>
                        <select name="commission_trigger" class="w-full text-xs border border-gray-300 rounded-lg p-2.5 bg-white">
                            <option value="payment_collected" {{ ($settings['commission_trigger'] ?? '') === 'payment_collected' ? 'selected' : '' }}>When Payment is Successfully Collected</option>
                            <option value="service_completed" {{ ($settings['commission_trigger'] ?? '') === 'service_completed' ? 'selected' : '' }}>When Appointment / Service is Marked Completed</option>
                            <option value="sale_finalized" {{ ($settings['commission_trigger'] ?? '') === 'sale_finalized' ? 'selected' : '' }}>When Sale Invoice is Finalized</option>
                        </select>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 mb-1">Payout Frequency</label>
                        <select name="commission_payout_frequency" class="w-full text-xs border border-gray-300 rounded-lg p-2.5 bg-white">
                            <option value="semi_monthly" {{ ($settings['commission_payout_frequency'] ?? '') === 'semi_monthly' ? 'selected' : '' }}>Semi-Monthly (Twice a month)</option>
                            <option value="monthly" {{ ($settings['commission_payout_frequency'] ?? '') === 'monthly' ? 'selected' : '' }}>Monthly (With Regular Payroll)</option>
                            <option value="bi_weekly" {{ ($settings['commission_payout_frequency'] ?? '') === 'bi_weekly' ? 'selected' : '' }}>Bi-Weekly (Every 2 weeks)</option>
                            <option value="weekly" {{ ($settings['commission_payout_frequency'] ?? '') === 'weekly' ? 'selected' : '' }}>Weekly</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-gray-700 mb-1">Refund Adjustment Policy</label>
                        <select name="refund_adjustment_policy" class="w-full text-xs border border-gray-300 rounded-lg p-2.5 bg-white">
                            <option value="clawback_full" {{ ($settings['refund_adjustment_policy'] ?? '') === 'clawback_full' ? 'selected' : '' }}>Clawback: Cancel unpaid commission on refunded sales</option>
                            <option value="clawback_pro_rata" {{ ($settings['refund_adjustment_policy'] ?? '') === 'clawback_pro_rata' ? 'selected' : '' }}>Clawback: Pro-rata reduction based on refund amount</option>
                            <option value="no_clawback" {{ ($settings['refund_adjustment_policy'] ?? '') === 'no_clawback' ? 'selected' : '' }}>No clawback: Salon absorbs refund adjustment</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-gray-700 mb-1">Approval Requirement</label>
                        <div class="pt-2">
                            <label class="flex items-center gap-2 cursor-pointer text-xs text-gray-700">
                                <input type="checkbox" name="commission_approval_required" value="1" {{ !empty($settings['commission_approval_required']) ? 'checked' : '' }} class="rounded text-navy">
                                <span>Require Manager approval before commission payout</span>
                            </label>
                        </div>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 pt-2">
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 mb-1">Discounts Treatment</label>
                        <select name="treatment_of_discounts" class="w-full text-xs border border-gray-300 rounded-lg p-2 bg-white">
                            <option value="deduct_from_basis" {{ ($settings['treatment_of_discounts'] ?? '') === 'deduct_from_basis' ? 'selected' : '' }}>Deduct from commissionable basis</option>
                            <option value="salon_absorbs" {{ ($settings['treatment_of_discounts'] ?? '') === 'salon_absorbs' ? 'selected' : '' }}>Salon absorbs discount entirely</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-gray-700 mb-1">Additional Charges</label>
                        <select name="treatment_of_charges" class="w-full text-xs border border-gray-300 rounded-lg p-2 bg-white">
                            <option value="commissionable" {{ ($settings['treatment_of_charges'] ?? '') === 'commissionable' ? 'selected' : '' }}>Eligible for staff commission</option>
                            <option value="excluded" {{ ($settings['treatment_of_charges'] ?? '') === 'excluded' ? 'selected' : '' }}>Excluded from commission</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-gray-700 mb-1">Taxes Treatment</label>
                        <select name="treatment_of_taxes" class="w-full text-xs border border-gray-300 rounded-lg p-2 bg-white">
                            <option value="excluded_from_basis" {{ ($settings['treatment_of_taxes'] ?? '') === 'excluded_from_basis' ? 'selected' : '' }}>Exclude taxes from commission</option>
                            <option value="included" {{ ($settings['treatment_of_taxes'] ?? '') === 'included' ? 'selected' : '' }}>Calculate commission including taxes</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-gray-700 mb-1">Gratuity / Tips</label>
                        <select name="treatment_of_tips" class="w-full text-xs border border-gray-300 rounded-lg p-2 bg-white">
                            <option value="pass_through_100" {{ ($settings['treatment_of_tips'] ?? '') === 'pass_through_100' ? 'selected' : '' }}>100% Pass-through to stylist</option>
                            <option value="pooled" {{ ($settings['treatment_of_tips'] ?? '') === 'pooled' ? 'selected' : '' }}>Pooled salon staff tip jar</option>
                        </select>
                    </div>
                </div>

                <div class="pt-1">
                    <label class="block text-xs font-semibold text-gray-700 mb-1">Prepaid Package Sessions Redemption</label>
                    <select name="treatment_of_packages" class="w-full sm:w-1/2 text-xs border border-gray-300 rounded-lg p-2 bg-white">
                        <option value="on_redemption" {{ ($settings['treatment_of_packages'] ?? '') === 'on_redemption' ? 'selected' : '' }}>Award commission when session is redeemed by client</option>
                        <option value="on_sale" {{ ($settings['treatment_of_packages'] ?? '') === 'on_sale' ? 'selected' : '' }}>Award full commission at time of package sale</option>
                        <option value="split" {{ ($settings['treatment_of_packages'] ?? '') === 'split' ? 'selected' : '' }}>50% at sale, 50% pro-rata upon service redemptions</option>
                    </select>
                </div>
            </div>
        </div>

        <!-- ========================================== -->
        <!-- TAB 3: PAYROLL SETTINGS                    -->
        <!-- ========================================== -->
        <div id="tab-payroll" class="finance-tab-pane hidden space-y-6">
            <div class="salon-card p-5 space-y-4">
                <h3 class="text-sm font-bold text-gray-900 tracking-tight pb-2 border-b border-gray-100">
                    C. Staff Payroll Calculation & Compensation Policies
                </h3>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 mb-1">Default Salary Method</label>
                        <select name="payroll_method" class="w-full text-xs border border-gray-300 rounded-lg p-2.5 bg-white">
                            <option value="salary_plus_commission" {{ ($settings['payroll_method'] ?? '') === 'salary_plus_commission' ? 'selected' : '' }}>Fixed Base Salary + Earned Commission</option>
                            <option value="fixed_monthly" {{ ($settings['payroll_method'] ?? '') === 'fixed_monthly' ? 'selected' : '' }}>Fixed Monthly Salary Only</option>
                            <option value="commission_only" {{ ($settings['payroll_method'] ?? '') === 'commission_only' ? 'selected' : '' }}>Commission Only (100% Performance)</option>
                            <option value="hourly" {{ ($settings['payroll_method'] ?? '') === 'hourly' ? 'selected' : '' }}>Hourly Pay</option>
                            <option value="daily" {{ ($settings['payroll_method'] ?? '') === 'daily' ? 'selected' : '' }}>Daily Rate</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-gray-700 mb-1">Payroll Cycle Frequency</label>
                        <select name="payroll_frequency" class="w-full text-xs border border-gray-300 rounded-lg p-2.5 bg-white">
                            <option value="monthly" {{ ($settings['payroll_frequency'] ?? '') === 'monthly' ? 'selected' : '' }}>Monthly (End of calendar month)</option>
                            <option value="semi_monthly" {{ ($settings['payroll_frequency'] ?? '') === 'semi_monthly' ? 'selected' : '' }}>Semi-Monthly (15th and End of month)</option>
                            <option value="bi_weekly" {{ ($settings['payroll_frequency'] ?? '') === 'bi_weekly' ? 'selected' : '' }}>Bi-Weekly (Every 2 weeks)</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-gray-700 mb-1">Default Staff Salary Type</label>
                        <select name="default_salary_type" class="w-full text-xs border border-gray-300 rounded-lg p-2.5 bg-white">
                            <option value="fixed_monthly" selected>Full-Time Regular</option>
                            <option value="part_time">Part-Time Contractor</option>
                        </select>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-4 gap-4">
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 mb-1">Standard Base Monthly ($)</label>
                        <input type="number" step="10" min="0" name="standard_monthly_base" value="{{ $settings['standard_monthly_base'] ?? 1500 }}" class="w-full text-xs border border-gray-300 rounded-lg p-2 font-mono">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 mb-1">Standard Allowance ($)</label>
                        <input type="number" step="5" min="0" name="standard_allowance" value="{{ $settings['standard_allowance'] ?? 100 }}" class="w-full text-xs border border-gray-300 rounded-lg p-2 font-mono">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 mb-1">Standard Deductions ($)</label>
                        <input type="number" step="5" min="0" name="standard_deduction" value="{{ $settings['standard_deduction'] ?? 50 }}" class="w-full text-xs border border-gray-300 rounded-lg p-2 font-mono">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 mb-1">Overtime Multiplier</label>
                        <input type="number" step="0.1" min="1" max="3" name="overtime_multiplier" value="{{ $settings['overtime_multiplier'] ?? 1.5 }}" class="w-full text-xs border border-gray-300 rounded-lg p-2 font-mono">
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 pt-1">
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 mb-1">Working Days Per Month Benchmark</label>
                        <input type="number" min="1" max="31" name="working_days_per_month" value="{{ $settings['working_days_per_month'] ?? 26 }}" class="w-full text-xs border border-gray-300 rounded-lg p-2 font-mono">
                    </div>
                    <div class="space-y-2 pt-4">
                        <label class="flex items-center gap-2 cursor-pointer text-xs text-gray-700">
                            <input type="checkbox" name="attendance_required" value="1" {{ !empty($settings['attendance_required']) ? 'checked' : '' }} class="rounded text-navy">
                            <span>Require verified shift attendance before processing full monthly base</span>
                        </label>
                        <label class="flex items-center gap-2 cursor-pointer text-xs text-gray-700">
                            <input type="checkbox" name="include_paid_commissions" value="1" {{ !empty($settings['include_paid_commissions']) ? 'checked' : '' }} class="rounded text-navy">
                            <span>Consolidate approved commissions into net payslip payout</span>
                        </label>
                    </div>
                </div>
            </div>
        </div>

        <!-- ========================================== -->
        <!-- TAB 4: PROFIT CALCULATION SETTINGS         -->
        <!-- ========================================== -->
        <div id="tab-profit" class="finance-tab-pane hidden space-y-6">
            <div class="salon-card p-5 space-y-4">
                <h3 class="text-sm font-bold text-gray-900 tracking-tight pb-2 border-b border-gray-100">
                    D. Operating Margin & Profit Recognition Rules
                </h3>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 mb-1">Revenue Recognition Basis</label>
                        <select name="revenue_recognition_basis" class="w-full text-xs border border-gray-300 rounded-lg p-2.5 bg-white">
                            <option value="accrual" {{ ($settings['revenue_recognition_basis'] ?? '') === 'accrual' ? 'selected' : '' }}>Accrual Basis (Recognize upon invoice generation)</option>
                            <option value="cash" {{ ($settings['revenue_recognition_basis'] ?? '') === 'cash' ? 'selected' : '' }}>Cash Basis (Recognize only upon collected payments)</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-gray-700 mb-1">Cost of Goods (COGS) Valuation Method</label>
                        <select name="cogs_method" class="w-full text-xs border border-gray-300 rounded-lg p-2.5 bg-white">
                            <option value="fifo" {{ ($settings['cogs_method'] ?? '') === 'fifo' ? 'selected' : '' }}>FIFO (First In, First Out)</option>
                            <option value="weighted_average" {{ ($settings['cogs_method'] ?? '') === 'weighted_average' ? 'selected' : '' }}>Weighted Average Cost</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-gray-700 mb-1">Service Consumables Treatment</label>
                        <select name="service_consumable_cost_treatment" class="w-full text-xs border border-gray-300 rounded-lg p-2.5 bg-white">
                            <option value="deduct_from_service_margin" {{ ($settings['service_consumable_cost_treatment'] ?? '') === 'deduct_from_service_margin' ? 'selected' : '' }}>Deduct backbar consumables from service gross profit</option>
                            <option value="overhead_expense" {{ ($settings['service_consumable_cost_treatment'] ?? '') === 'overhead_expense' ? 'selected' : '' }}>Categorize as general salon operating supply expense</option>
                        </select>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 mb-1">Operational Expense Allocation</label>
                        <select name="operational_expense_allocation" class="w-full text-xs border border-gray-300 rounded-lg p-2.5 bg-white">
                            <option value="pro_rata_revenue" {{ ($settings['operational_expense_allocation'] ?? '') === 'pro_rata_revenue' ? 'selected' : '' }}>Allocate to branches pro-rata by revenue</option>
                            <option value="direct_branch" {{ ($settings['operational_expense_allocation'] ?? '') === 'direct_branch' ? 'selected' : '' }}>Directly by assigned branch expense tag</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-gray-700 mb-1">Employee Labour Cost in Gross Profit</label>
                        <select name="labor_cost_treatment" class="w-full text-xs border border-gray-300 rounded-lg p-2.5 bg-white">
                            <option value="include_in_gross_profit" {{ ($settings['labor_cost_treatment'] ?? '') === 'include_in_gross_profit' ? 'selected' : '' }}>Deduct direct stylist commission from Gross Profit</option>
                            <option value="operating_expense" {{ ($settings['labor_cost_treatment'] ?? '') === 'operating_expense' ? 'selected' : '' }}>Treat all labour as Operating Expense below Gross Profit</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-gray-700 mb-1">Refund Accounting Impact</label>
                        <select name="refund_profit_treatment" class="w-full text-xs border border-gray-300 rounded-lg p-2.5 bg-white">
                            <option value="reverse_in_current_period" {{ ($settings['refund_profit_treatment'] ?? '') === 'reverse_in_current_period' ? 'selected' : '' }}>Reverse in current reporting period</option>
                            <option value="adjust_original_invoice" {{ ($settings['refund_profit_treatment'] ?? '') === 'adjust_original_invoice' ? 'selected' : '' }}>Adjust against original invoice date</option>
                        </select>
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-gray-700 mb-1">Tax Inclusion in Net Profit</label>
                    <select name="tax_profit_treatment" class="w-full sm:w-1/2 text-xs border border-gray-300 rounded-lg p-2.5 bg-white">
                        <option value="exclude_taxes" {{ ($settings['tax_profit_treatment'] ?? '') === 'exclude_taxes' ? 'selected' : '' }}>Exclude sales tax collections from company revenues and profits</option>
                        <option value="include_as_liability" {{ ($settings['tax_profit_treatment'] ?? '') === 'include_as_liability' ? 'selected' : '' }}>Include as pass-through tax fiduciary liability</option>
                    </select>
                </div>
            </div>
        </div>

        <!-- ========================================== -->
        <!-- TAB 5: FINANCIAL PERMISSIONS & APPROVALS   -->
        <!-- ========================================== -->
        <div id="tab-permissions" class="finance-tab-pane hidden space-y-6">
            <div class="salon-card p-5 space-y-4">
                <h3 class="text-sm font-bold text-gray-900 tracking-tight pb-2 border-b border-gray-100">
                    E. Granular Financial Approvals & Authority Matrix
                </h3>

                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 mb-1">Approve Checkout Discounts</label>
                        <select name="role_approve_discounts" class="w-full text-xs border border-gray-300 rounded-lg p-2 bg-white">
                            <option value="Company Admin" {{ ($settings['role_approve_discounts'] ?? '') === 'Company Admin' ? 'selected' : '' }}>Company Admin Only</option>
                            <option value="Branch Manager" {{ ($settings['role_approve_discounts'] ?? '') === 'Branch Manager' ? 'selected' : '' }}>Branch Manager & Admin</option>
                            <option value="Front Desk" {{ ($settings['role_approve_discounts'] ?? '') === 'Front Desk' ? 'selected' : '' }}>All Cashiers</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-gray-700 mb-1">Override Catalog Service Prices</label>
                        <select name="role_override_prices" class="w-full text-xs border border-gray-300 rounded-lg p-2 bg-white">
                            <option value="Company Admin" selected>Company Admin Only</option>
                            <option value="Branch Manager">Branch Manager & Admin</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-gray-700 mb-1">Edit / Adjust Staff Commissions</label>
                        <select name="role_edit_commissions" class="w-full text-xs border border-gray-300 rounded-lg p-2 bg-white">
                            <option value="Company Admin" selected>Company Admin Only</option>
                            <option value="Finance Manager">Finance Manager & Admin</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-gray-700 mb-1">Authorize Customer Refunds</label>
                        <select name="role_approve_refunds" class="w-full text-xs border border-gray-300 rounded-lg p-2 bg-white">
                            <option value="Company Admin" selected>Company Admin Only</option>
                            <option value="Branch Manager">Branch Manager & Admin</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-gray-700 mb-1">Finalize & Disburse Payroll</label>
                        <select name="role_finalize_payroll" class="w-full text-xs border border-gray-300 rounded-lg p-2 bg-white">
                            <option value="Company Admin" selected>Company Admin Only</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-gray-700 mb-1">Approve Operating Expenses</label>
                        <select name="role_approve_expenses" class="w-full text-xs border border-gray-300 rounded-lg p-2 bg-white">
                            <option value="Company Admin" selected>Company Admin & Branch Managers</option>
                        </select>
                    </div>
                </div>

                <div class="pt-2">
                    <label class="block text-xs font-semibold text-gray-700 mb-1">Who Can Modify Finance Configuration</label>
                    <input type="text" name="role_change_finance_settings" value="Company Admin (Primary Account Holder Only)" disabled class="w-full sm:w-1/2 text-xs border border-gray-200 rounded-lg p-2 bg-gray-50 text-gray-500 font-semibold">
                </div>
            </div>
        </div>

        <!-- ========================================== -->
        <!-- TAB 6: RATE CHANGE AUDIT HISTORY           -->
        <!-- ========================================== -->
        <div id="tab-history" class="finance-tab-pane hidden space-y-6">
            <div class="salon-card p-5 space-y-4">
                <div class="pb-2 border-b border-gray-100 flex items-center justify-between">
                    <div>
                        <h3 class="text-sm font-bold text-gray-900 tracking-tight">F. Historical Rate Change & Audit Trail</h3>
                        <p class="text-xs text-gray-500">Every commission rate adjustment records historical integrity snapshots.</p>
                    </div>
                </div>

                <div class="overflow-x-auto border border-gray-200 rounded-lg">
                    <table class="w-full text-left text-xs">
                        <thead class="bg-gray-50 text-gray-600 font-semibold border-b border-gray-200 text-[11px]">
                            <tr>
                                <th class="p-3">Policy Event</th>
                                <th class="p-3">Previous Rate</th>
                                <th class="p-3">New Commission Rate</th>
                                <th class="p-3">Effective Date</th>
                                <th class="p-3">Recorded At</th>
                                <th class="p-3">Authorized Reason</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 text-gray-700">
                            @php
                                $history = $settings['rate_change_history'] ?? [];
                            @endphp
                            @forelse($history as $item)
                                <tr>
                                    <td class="p-3 font-semibold text-navy">Default Commission Adjusted</td>
                                    <td class="p-3 font-mono font-bold text-gray-500">{{ $item['old_rate'] }}%</td>
                                    <td class="p-3 font-mono font-bold text-emerald-700">{{ $item['new_rate'] }}%</td>
                                    <td class="p-3 font-mono text-gray-900">{{ $item['effective_date'] ?? 'Immediate' }}</td>
                                    <td class="p-3 font-mono text-gray-400 text-[11px]">{{ \Carbon\Carbon::parse($item['timestamp'])->format('Y-m-d H:i') }}</td>
                                    <td class="p-3 text-gray-600">{{ $item['reason'] ?? 'Standard Company Admin adjustment' }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td class="p-3 font-semibold text-navy">Initial System Tenant Default</td>
                                    <td class="p-3 font-mono text-gray-400">N/A</td>
                                    <td class="p-3 font-mono font-bold text-emerald-700">{{ $settings['default_commission_rate'] ?? 25 }}%</td>
                                    <td class="p-3 font-mono text-gray-900">{{ $settings['effective_date'] ?? date('Y-m-d') }}</td>
                                    <td class="p-3 font-mono text-gray-400 text-[11px]">{{ date('Y-m-d H:i') }}</td>
                                    <td class="p-3 text-gray-500">Company registration policy setup</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Footer Bar with Effective Date and Submit Action -->
        <div class="salon-card p-4 mt-6 bg-gray-50 border border-gray-200 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div class="flex flex-col sm:flex-row sm:items-center gap-3 text-xs">
                <div>
                    <label class="block text-[11px] font-semibold text-gray-700 mb-0.5">Effective Date for Policy Updates</label>
                    <input type="date" name="effective_date" value="{{ date('Y-m-d') }}" class="text-xs border border-gray-300 rounded p-1.5 bg-white font-mono" required>
                </div>
                <div class="flex-1">
                    <label class="block text-[11px] font-semibold text-gray-700 mb-0.5">Audit Note / Change Reason</label>
                    <input type="text" name="change_reason" placeholder="e.g. Q4 Company commission and payroll revision..." class="w-full text-xs border border-gray-300 rounded p-1.5 bg-white">
                </div>
            </div>

            <div class="flex items-center gap-2 justify-end">
                <a href="{{ route('admin.settings') }}" class="btn-secondary text-xs">Cancel</a>
                <button type="submit" class="btn-primary text-xs">
                    Save All Company Policies
                </button>
            </div>
        </div>
    </form>

    <script>
        function switchFinanceTab(tabId, btn) {
            document.querySelectorAll('.finance-tab-pane').forEach(el => el.classList.add('hidden'));
            document.getElementById(tabId).classList.remove('hidden');

            document.querySelectorAll('.finance-tab-btn').forEach(b => {
                b.classList.remove('bg-[#161E54]', 'text-white');
                b.classList.add('text-gray-600', 'hover:text-gray-900', 'hover:bg-gray-100');
            });

            btn.classList.add('bg-[#161E54]', 'text-white');
            btn.classList.remove('text-gray-600', 'hover:text-gray-900', 'hover:bg-gray-100');
        }
    </script>
</x-layouts.app>
