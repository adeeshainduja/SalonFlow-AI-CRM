<x-layouts.app :currentTenant="$currentTenant" :currentBranch="$currentBranch">
    <x-slot name="title">Finance Rules & Settings — {{ $currentTenant['name'] }}</x-slot>

    <x-page-header title="Finance Rules & Settings" subtitle="Company-specific financial calculation policies, commission rates, payroll methods, profit models, and approval rules" :breadcrumbs="['Administration' => (auth()->check() && auth()->user()->isSuperAdmin() && !session('impersonated_tenant_id') ? route('super-admin.settings') : route('admin.settings')), 'Finance Rules & Settings' => null]">
        <x-slot name="actions">
            <a href="{{ route('finance.overview') }}" class="btn-secondary text-xs">
                ← Finance Overview
            </a>
            @if(empty($requiresCompanySelection) && ($canEdit ?? true))
                <button type="submit" form="finance-settings-form" class="btn-primary text-xs bg-[#161E54] text-white hover:bg-[#111840]">
                    <x-icon name="check" class="w-3.5 h-3.5" /> Save Company Rules
                </button>
            @elseif(empty($requiresCompanySelection))
                <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-semibold bg-gray-100 text-gray-600 border border-gray-200">
                    <x-icon name="shield" class="w-3.5 h-3.5 text-gray-500" /> Read-Only Access
                </span>
            @endif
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

    @if(!empty($requiresCompanySelection))
        <!-- Super Admin in Platform Workspace: Company Selection Required -->
        <div class="salon-card p-6 mb-6 bg-white border border-[#E5E7EB] rounded-xl shadow-xs text-left">
            <div class="flex items-start gap-4">
                <div class="w-12 h-12 rounded-xl bg-amber-50 border border-amber-200 flex items-center justify-center text-2xl shrink-0">
                    🏛️
                </div>
                <div class="flex-1">
                    <h3 class="text-base font-bold text-[#161E54] tracking-tight">Select a Company to Manage Finance Rules</h3>
                    <p class="text-xs text-[#4A4A4A] mt-1 leading-relaxed">
                        Finance Rules & Settings are tenant-specific. You are currently in the <strong>Platform Workspace (All Companies)</strong>. To view or configure company-specific commission rates, tax policies, payroll rules, profit calculations, and approval thresholds, please choose a company below.
                    </p>
                    
                    <div class="mt-4 flex flex-wrap items-center gap-3">
                        <form method="GET" action="{{ route('finance.settings') }}" class="flex items-center gap-2.5">
                            <select name="tenant_id" onchange="this.form.submit()" class="text-xs font-semibold text-[#111111] bg-white border border-gray-300 rounded-lg px-3 py-2 focus:ring-1 focus:ring-[#161E54] focus:outline-none cursor-pointer min-w-[280px]">
                                <option value="">-- Choose a Company to Configure --</option>
                                @foreach($allCompanies as $comp)
                                    <option value="{{ $comp->id }}">{{ $comp->business_name }} (ID #{{ $comp->id }})</option>
                                @endforeach
                            </select>
                            <noscript>
                                <button type="submit" class="px-3.5 py-2 bg-[#161E54] text-white rounded-lg text-xs font-semibold">Load Rules</button>
                            </noscript>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    @else
        @if(!($canEdit ?? true))
            <div class="mb-4 p-3 bg-amber-50 border border-amber-200 text-amber-900 text-xs rounded-lg flex items-center gap-2">
                <span class="font-bold">Notice:</span> You have read-only access to this company's financial rules. Only authorized Company Admins and Super Admins in selected company context may modify policies.
            </div>
        @endif

        <!-- Company Information Card (Pure White Background, Black Primary Text, Grey Descriptions, Navy Headings, Clear Status Badges) -->
        <div class="salon-card p-5 mb-6 bg-white border border-[#E5E7EB] rounded-xl flex flex-col md:flex-row md:items-center justify-between gap-4 shadow-xs">
            <div class="flex items-center gap-3.5">
                <div class="w-12 h-12 rounded-xl bg-gray-50 border border-gray-200 flex items-center justify-center text-2xl shrink-0">
                    🏦
                </div>
                <div>
                    <div class="flex items-center gap-2 flex-wrap">
                        <h2 class="text-base font-bold text-[#161E54] tracking-tight">{{ $currentTenant['name'] }}</h2>
                        <span class="inline-flex items-center px-2 py-0.5 rounded text-[11px] font-semibold bg-gray-100 text-gray-700 border border-gray-200">
                            Company ID: #{{ $currentTenant['id'] }}
                        </span>
                        <span class="inline-flex items-center px-2 py-0.5 rounded text-[11px] font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200">
                            Active Tenant
                        </span>
                    </div>
                    <p class="text-xs text-[#4A4A4A] mt-0.5">
                        Current Company Finance Configuration • Financial calculation policies configured here apply exclusively to this company.
                    </p>
                </div>
            </div>
            <div class="flex items-center gap-3 text-xs flex-wrap">
                <div class="px-3.5 py-2 bg-gray-50 rounded-lg border border-gray-200">
                    <span class="text-gray-500 block text-[10px] uppercase font-bold tracking-wider">Default Commission Rate</span>
                    <span class="text-[#111111] font-bold text-sm font-mono">
                        {{ (isset($settings['default_commission_rate']) && $settings['default_commission_rate'] !== null) ? $settings['default_commission_rate'] . '%' : 'Not Configured' }}
                    </span>
                </div>
                <div class="px-3.5 py-2 bg-gray-50 rounded-lg border border-gray-200">
                    <span class="text-gray-500 block text-[10px] uppercase font-bold tracking-wider">Current Tax Rate</span>
                    <span class="text-[#111111] font-bold text-sm font-mono">{{ $settings['default_tax_rate'] ?? 8.5 }}%</span>
                </div>
                @if(auth()->check() && auth()->user()->isSuperAdmin() && !empty($allCompanies) && $allCompanies->count() > 1)
                    <div class="ml-1">
                        <select onchange="window.location.href = '{{ route('finance.settings') }}?tenant_id=' + this.value" class="text-xs font-semibold text-[#111111] bg-white border border-gray-300 rounded-lg px-2.5 py-2 focus:ring-1 focus:ring-[#161E54] focus:outline-none cursor-pointer">
                            @foreach($allCompanies as $comp)
                                <option value="{{ $comp->id }}" {{ $comp->id == $currentTenant['id'] ? 'selected' : '' }}>
                                    Switch: {{ $comp->business_name }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                @endif
            </div>
        </div>
    @endif

    @if(empty($requiresCompanySelection))
    <!-- Main Navigation Tabs for 7 Finance Groups -->
    <div class="salon-card mb-6 p-1.5 flex items-center gap-1 overflow-x-auto text-xs font-semibold bg-white border border-gray-200">
        <button type="button" onclick="switchFinanceTab('tab-general', this)" class="finance-tab-btn px-4 py-2 rounded-lg bg-[#161E54] text-white transition-all whitespace-nowrap">
            1. General Settings
        </button>
        <button type="button" onclick="switchFinanceTab('tab-commission', this)" class="finance-tab-btn px-4 py-2 rounded-lg text-gray-600 hover:text-gray-900 hover:bg-gray-100 transition-all whitespace-nowrap">
            2. Commission Rules
        </button>
        <button type="button" onclick="switchFinanceTab('tab-payroll', this)" class="finance-tab-btn px-4 py-2 rounded-lg text-gray-600 hover:text-gray-900 hover:bg-gray-100 transition-all whitespace-nowrap">
            3. Payroll Rules
        </button>
        <button type="button" onclick="switchFinanceTab('tab-profit', this)" class="finance-tab-btn px-4 py-2 rounded-lg text-gray-600 hover:text-gray-900 hover:bg-gray-100 transition-all whitespace-nowrap">
            4. Profit Calculation
        </button>
        <button type="button" onclick="switchFinanceTab('tab-tax', this)" class="finance-tab-btn px-4 py-2 rounded-lg text-gray-600 hover:text-gray-900 hover:bg-gray-100 transition-all whitespace-nowrap">
            5. Tax Settings
        </button>
        <button type="button" onclick="switchFinanceTab('tab-approvals', this)" class="finance-tab-btn px-4 py-2 rounded-lg text-gray-600 hover:text-gray-900 hover:bg-gray-100 transition-all whitespace-nowrap">
            6. Approval Rules
        </button>
        <button type="button" onclick="switchFinanceTab('tab-history', this)" class="finance-tab-btn px-4 py-2 rounded-lg text-gray-600 hover:text-gray-900 hover:bg-gray-100 transition-all whitespace-nowrap">
            7. Change History
        </button>
    </div>

    <form id="finance-settings-form" action="{{ route('finance.settings.update') }}" method="POST">
        @csrf

        <!-- ========================================== -->
        <!-- TAB 1: GENERAL SETTINGS                    -->
        <!-- ========================================== -->
        <div id="tab-general" class="finance-tab-pane space-y-6">
            <div class="salon-card p-5 space-y-4 bg-white border border-gray-200">
                <div class="pb-2 border-b border-gray-100 flex items-center justify-between">
                    <div>
                        <h3 class="text-sm font-bold text-gray-900 tracking-tight">1. General Fiscal & Invoicing Standards</h3>
                        <p class="text-xs text-gray-500">Base company currency, accounting year and standard invoice numbering</p>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 mb-1">Company Currency</label>
                        <select name="currency" {{ !($canEdit ?? true) ? 'disabled' : '' }} class="w-full text-xs border border-gray-300 rounded-lg p-2.5 bg-white font-mono">
                            <option value="LKR" {{ ($settings['currency'] ?? 'LKR') === 'LKR' ? 'selected' : '' }}>LKR (Rs.) — Sri Lankan Rupee</option>
                            <option value="USD" {{ ($settings['currency'] ?? '') === 'USD' ? 'selected' : '' }}>USD ($) — US Dollar</option>
                            <option value="EUR" {{ ($settings['currency'] ?? '') === 'EUR' ? 'selected' : '' }}>EUR (€) — Euro</option>
                            <option value="GBP" {{ ($settings['currency'] ?? '') === 'GBP' ? 'selected' : '' }}>GBP (£) — British Pound</option>
                            <option value="AUD" {{ ($settings['currency'] ?? '') === 'AUD' ? 'selected' : '' }}>AUD ($) — Australian Dollar</option>
                            <option value="CAD" {{ ($settings['currency'] ?? '') === 'CAD' ? 'selected' : '' }}>CAD ($) — Canadian Dollar</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-gray-700 mb-1">Financial Year Start Month</label>
                        <select name="financial_year_start" {{ !($canEdit ?? true) ? 'disabled' : '' }} class="w-full text-xs border border-gray-300 rounded-lg p-2.5 bg-white">
                            @foreach(['January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December'] as $idx => $month)
                                <option value="{{ $idx + 1 }}" {{ ($settings['financial_year_start'] ?? 1) == ($idx + 1) ? 'selected' : '' }}>
                                    {{ $month }} (Month {{ $idx + 1 }})
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-gray-700 mb-1">Invoice Prefix</label>
                        <input type="text" name="invoice_prefix" value="{{ $settings['invoice_prefix'] ?? 'INV-' . date('Y') . '-' }}" {{ !($canEdit ?? true) ? 'disabled' : '' }} class="w-full text-xs border border-gray-300 rounded-lg p-2.5 font-mono" required>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 mb-1">Invoice Payment Terms (Days)</label>
                        <input type="number" min="0" name="payment_terms_days" value="{{ $settings['payment_terms_days'] ?? 0 }}" {{ !($canEdit ?? true) ? 'disabled' : '' }} class="w-full text-xs border border-gray-300 rounded-lg p-2.5 font-mono" required>
                        <p class="text-[10px] text-gray-400 mt-0.5">0 = Due on receipt / POS checkout</p>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-gray-700 mb-1">Decimal Precision</label>
                        <select name="decimal_precision" {{ !($canEdit ?? true) ? 'disabled' : '' }} class="w-full text-xs border border-gray-300 rounded-lg p-2.5 bg-white font-mono">
                            <option value="2" {{ ($settings['decimal_precision'] ?? 2) == 2 ? 'selected' : '' }}>2 Decimals (0.00)</option>
                            <option value="0" {{ ($settings['decimal_precision'] ?? 2) == 0 ? 'selected' : '' }}>0 Decimals (Whole units)</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-gray-700 mb-1">Rounding Policy</label>
                        <select name="rounding_policy" {{ !($canEdit ?? true) ? 'disabled' : '' }} class="w-full text-xs border border-gray-300 rounded-lg p-2.5 bg-white">
                            <option value="half_up" {{ ($settings['rounding_policy'] ?? '') === 'half_up' ? 'selected' : '' }}>Half-Up (Standard Math)</option>
                            <option value="floor" {{ ($settings['rounding_policy'] ?? '') === 'floor' ? 'selected' : '' }}>Floor (Always Round Down)</option>
                            <option value="ceil" {{ ($settings['rounding_policy'] ?? '') === 'ceil' ? 'selected' : '' }}>Ceil (Always Round Up)</option>
                        </select>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 pt-2">
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 mb-1">Default Payment Status on New Sale</label>
                        <select name="default_payment_status" {{ !($canEdit ?? true) ? 'disabled' : '' }} class="w-full text-xs border border-gray-300 rounded-lg p-2.5 bg-white">
                            <option value="paid" {{ ($settings['default_payment_status'] ?? '') === 'paid' ? 'selected' : '' }}>Paid in Full (POS Default)</option>
                            <option value="unpaid" {{ ($settings['default_payment_status'] ?? '') === 'unpaid' ? 'selected' : '' }}>Unpaid / Invoice Sent</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 mb-1">Base Supported Payment Methods</label>
                        <div class="text-xs text-gray-600 bg-gray-50 border border-gray-200 rounded-lg p-2.5 font-mono">
                            Cash, Credit Card, Debit Card, Bank Transfer, Store Credit, Prepaid Voucher
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- ========================================== -->
        <!-- TAB 2: COMMISSION RULES                    -->
        <!-- ========================================== -->
        <div id="tab-commission" class="finance-tab-pane hidden space-y-6">
            <div class="salon-card p-5 space-y-4 bg-white border border-gray-200">
                <div class="pb-2 border-b border-gray-100 flex items-center justify-between">
                    <div>
                        <h3 class="text-sm font-bold text-gray-900 tracking-tight">2. Company-Specific Commission Engine</h3>
                        <p class="text-xs text-gray-500">Every salon company determines its own commission rate independently.</p>
                    </div>
                    <label class="flex items-center gap-2 cursor-pointer text-xs font-bold text-gray-900">
                        <input type="checkbox" name="commission_enabled" value="1" {{ !empty($settings['commission_enabled']) ? 'checked' : '' }} {{ !($canEdit ?? true) ? 'disabled' : '' }} class="rounded text-[#161E54]">
                        <span>Enable Commission Engine</span>
                    </label>
                </div>

                <!-- Highlight Box: Company Default Commission Rate -->
                <div class="p-4 rounded-xl bg-amber-50 border border-amber-200 grid grid-cols-1 sm:grid-cols-3 gap-4 items-center">
                    <div class="sm:col-span-2">
                        <span class="text-xs font-bold text-amber-950 uppercase tracking-wide">Company Default Staff Commission Rate</span>
                        <p class="text-xs text-amber-900/80 mt-0.5">
                            This baseline rate applies across all sales unless an employee or service rule overrides it.
                            <br><span class="font-semibold text-amber-950">Example: Salon Alpha configured at 25%, Salon Beta at 34%. Updating this company will never alter another salon.</span>
                        </p>
                    </div>
                    <div>
                        <div class="relative">
                            <input type="number" step="0.1" min="0" max="100" name="default_commission_rate" value="{{ $settings['default_commission_rate'] ?? 25.0 }}" {{ !($canEdit ?? true) ? 'disabled' : '' }} class="w-full text-lg font-bold text-[#161E54] border-2 border-amber-300 rounded-lg p-2.5 font-mono pr-8 focus:ring-2 focus:ring-[#161E54]" required>
                            <span class="absolute right-3 top-3 font-bold text-gray-500 text-sm">%</span>
                        </div>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 mb-1">Default Commission Method</label>
                        <select name="default_commission_method" {{ !($canEdit ?? true) ? 'disabled' : '' }} class="w-full text-xs border border-gray-300 rounded-lg p-2.5 bg-white">
                            <option value="percentage" {{ ($settings['default_commission_method'] ?? '') === 'percentage' ? 'selected' : '' }}>Percentage of Service Sales</option>
                            <option value="fixed" {{ ($settings['default_commission_method'] ?? '') === 'fixed' ? 'selected' : '' }}>Fixed Amount Per Completed Service</option>
                            <option value="tiered" {{ ($settings['default_commission_method'] ?? '') === 'tiered' ? 'selected' : '' }}>Tiered Sales Volume Accelerators</option>
                            <option value="salary_plus_commission" {{ ($settings['default_commission_method'] ?? '') === 'salary_plus_commission' ? 'selected' : '' }}>Base Salary + Commission</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-gray-700 mb-1">Commission Calculation Basis</label>
                        <select name="commission_calculation_basis" {{ !($canEdit ?? true) ? 'disabled' : '' }} class="w-full text-xs border border-gray-300 rounded-lg p-2.5 bg-white">
                            <option value="after_discount" {{ ($settings['commission_calculation_basis'] ?? '') === 'after_discount' ? 'selected' : '' }}>Service Price After Discount</option>
                            <option value="before_discount" {{ ($settings['commission_calculation_basis'] ?? '') === 'before_discount' ? 'selected' : '' }}>Service Price Before Discount (Gross Price)</option>
                            <option value="net_tax" {{ ($settings['commission_calculation_basis'] ?? '') === 'net_tax' ? 'selected' : '' }}>Price Net of Tax / VAT</option>
                            <option value="profit_margin" {{ ($settings['commission_calculation_basis'] ?? '') === 'profit_margin' ? 'selected' : '' }}>Price Less Consumables Product Cost</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-gray-700 mb-1">Commission Eligibility Conditions / Trigger</label>
                        <select name="commission_trigger" {{ !($canEdit ?? true) ? 'disabled' : '' }} class="w-full text-xs border border-gray-300 rounded-lg p-2.5 bg-white">
                            <option value="payment_collected" {{ ($settings['commission_trigger'] ?? '') === 'payment_collected' ? 'selected' : '' }}>When Payment is Collected (Recommended)</option>
                            <option value="service_completed" {{ ($settings['commission_trigger'] ?? '') === 'service_completed' ? 'selected' : '' }}>When Service is Marked Completed</option>
                            <option value="sale_finalized" {{ ($settings['commission_trigger'] ?? '') === 'sale_finalized' ? 'selected' : '' }}>When Sale Invoice is Finalized</option>
                        </select>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 mb-1">Payout Cycle Frequency</label>
                        <select name="commission_payout_frequency" {{ !($canEdit ?? true) ? 'disabled' : '' }} class="w-full text-xs border border-gray-300 rounded-lg p-2.5 bg-white">
                            <option value="semi_monthly" {{ ($settings['commission_payout_frequency'] ?? '') === 'semi_monthly' ? 'selected' : '' }}>Semi-Monthly (Twice Monthly)</option>
                            <option value="monthly" {{ ($settings['commission_payout_frequency'] ?? '') === 'monthly' ? 'selected' : '' }}>Monthly (With Regular Payroll)</option>
                            <option value="bi_weekly" {{ ($settings['commission_payout_frequency'] ?? '') === 'bi_weekly' ? 'selected' : '' }}>Bi-Weekly (Every 2 Weeks)</option>
                            <option value="weekly" {{ ($settings['commission_payout_frequency'] ?? '') === 'weekly' ? 'selected' : '' }}>Weekly</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-gray-700 mb-1">Refund Adjustment Policy</label>
                        <select name="refund_adjustment_policy" {{ !($canEdit ?? true) ? 'disabled' : '' }} class="w-full text-xs border border-gray-300 rounded-lg p-2.5 bg-white">
                            <option value="clawback_full" {{ ($settings['refund_adjustment_policy'] ?? '') === 'clawback_full' ? 'selected' : '' }}>Clawback: Cancel unpaid commission on refunded items</option>
                            <option value="clawback_pro_rata" {{ ($settings['refund_adjustment_policy'] ?? '') === 'clawback_pro_rata' ? 'selected' : '' }}>Clawback: Pro-rata reduction based on refund portion</option>
                            <option value="no_clawback" {{ ($settings['refund_adjustment_policy'] ?? '') === 'no_clawback' ? 'selected' : '' }}>No clawback: Salon absorbs refund completely</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-gray-700 mb-1">Approval Requirement</label>
                        <div class="pt-2">
                            <label class="flex items-center gap-2 cursor-pointer text-xs text-gray-700">
                                <input type="checkbox" name="commission_approval_required" value="1" {{ !empty($settings['commission_approval_required']) ? 'checked' : '' }} {{ !($canEdit ?? true) ? 'disabled' : '' }} class="rounded text-[#161E54]">
                                <span>Require Manager approval before commission payout</span>
                            </label>
                        </div>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 pt-2">
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 mb-1">Discounts Treatment</label>
                        <select name="treatment_of_discounts" {{ !($canEdit ?? true) ? 'disabled' : '' }} class="w-full text-xs border border-gray-300 rounded-lg p-2 bg-white">
                            <option value="deduct_from_basis" {{ ($settings['treatment_of_discounts'] ?? '') === 'deduct_from_basis' ? 'selected' : '' }}>Deduct from commissionable basis</option>
                            <option value="salon_absorbs" {{ ($settings['treatment_of_discounts'] ?? '') === 'salon_absorbs' ? 'selected' : '' }}>Salon absorbs discount entirely</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-gray-700 mb-1">Additional Charges</label>
                        <select name="treatment_of_charges" {{ !($canEdit ?? true) ? 'disabled' : '' }} class="w-full text-xs border border-gray-300 rounded-lg p-2 bg-white">
                            <option value="commissionable" {{ ($settings['treatment_of_charges'] ?? '') === 'commissionable' ? 'selected' : '' }}>Eligible for staff commission</option>
                            <option value="excluded" {{ ($settings['treatment_of_charges'] ?? '') === 'excluded' ? 'selected' : '' }}>Excluded from commission</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-gray-700 mb-1">Taxes Treatment</label>
                        <select name="treatment_of_taxes" {{ !($canEdit ?? true) ? 'disabled' : '' }} class="w-full text-xs border border-gray-300 rounded-lg p-2 bg-white">
                            <option value="excluded_from_basis" {{ ($settings['treatment_of_taxes'] ?? '') === 'excluded_from_basis' ? 'selected' : '' }}>Exclude taxes from commission</option>
                            <option value="included" {{ ($settings['treatment_of_taxes'] ?? '') === 'included' ? 'selected' : '' }}>Calculate commission on gross including taxes</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-gray-700 mb-1">Gratuity / Tips</label>
                        <select name="treatment_of_tips" {{ !($canEdit ?? true) ? 'disabled' : '' }} class="w-full text-xs border border-gray-300 rounded-lg p-2 bg-white">
                            <option value="pass_through_100" {{ ($settings['treatment_of_tips'] ?? '') === 'pass_through_100' ? 'selected' : '' }}>100% Pass-through to stylist</option>
                            <option value="pooled" {{ ($settings['treatment_of_tips'] ?? '') === 'pooled' ? 'selected' : '' }}>Pooled salon staff tip jar</option>
                        </select>
                    </div>
                </div>

                <div class="pt-1">
                    <label class="block text-xs font-semibold text-gray-700 mb-1">Prepaid Package Sessions Redemption</label>
                    <select name="treatment_of_packages" {{ !($canEdit ?? true) ? 'disabled' : '' }} class="w-full sm:w-1/2 text-xs border border-gray-300 rounded-lg p-2 bg-white">
                        <option value="on_redemption" {{ ($settings['treatment_of_packages'] ?? '') === 'on_redemption' ? 'selected' : '' }}>Award commission when session is redeemed by client</option>
                        <option value="on_sale" {{ ($settings['treatment_of_packages'] ?? '') === 'on_sale' ? 'selected' : '' }}>Award full commission at time of package sale</option>
                        <option value="split" {{ ($settings['treatment_of_packages'] ?? '') === 'split' ? 'selected' : '' }}>50% at sale, 50% pro-rata upon service redemptions</option>
                    </select>
                </div>
            </div>

            <!-- Service-Specific & Individual Staff Commission Rates Tables -->
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                <!-- Service Specific Rules -->
                <div class="salon-card p-4 bg-white border border-gray-200 space-y-3">
                    <div class="flex items-center justify-between pb-2 border-b border-gray-100">
                        <div>
                            <h4 class="text-xs font-bold text-gray-900">Service-Specific Commission Rules</h4>
                            <p class="text-[11px] text-gray-500">Overrides company default for specialized services</p>
                        </div>
                        <a href="{{ route('finance.commissions') }}" class="text-[11px] font-semibold text-[#161E54] hover:underline">
                            Manage Rules →
                        </a>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-xs">
                            <thead class="bg-gray-50 text-gray-600 font-semibold text-[11px]">
                                <tr>
                                    <th class="p-2">Rule Name</th>
                                    <th class="p-2">Target Service</th>
                                    <th class="p-2">Assigned Rate</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100 text-gray-700">
                                @forelse($commissionRules ?? [] as $rule)
                                    <tr>
                                        <td class="p-2 font-semibold text-gray-900">{{ $rule['name'] ?? 'Custom Rule' }}</td>
                                        <td class="p-2">{{ $rule['target_id'] ?? 'Service' }}</td>
                                        <td class="p-2 font-mono font-bold text-[#161E54]">
                                            {{ $rule['rate'] ?? $settings['default_commission_rate'] ?? 25 }}%
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="3" class="p-3 text-center text-gray-400">No service-specific rules defined. All services inherit {{ $settings['default_commission_rate'] ?? 25 }}%.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Individual Employee Rates -->
                <div class="salon-card p-4 bg-white border border-gray-200 space-y-3">
                    <div class="flex items-center justify-between pb-2 border-b border-gray-100">
                        <div>
                            <h4 class="text-xs font-bold text-gray-900">Individual Employee Commission Rates</h4>
                            <p class="text-[11px] text-gray-500">Stylist-specific commission overrides</p>
                        </div>
                        <a href="{{ route('operations.staff') }}" class="text-[11px] font-semibold text-[#161E54] hover:underline">
                            Staff Profiles →
                        </a>
                    </div>
                    <div class="overflow-x-auto max-h-52">
                        <table class="w-full text-left text-xs">
                            <thead class="bg-gray-50 text-gray-600 font-semibold text-[11px] sticky top-0">
                                <tr>
                                    <th class="p-2">Staff Member</th>
                                    <th class="p-2">Role</th>
                                    <th class="p-2">Effective Rate</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100 text-gray-700">
                                @forelse($staffMembers ?? [] as $st)
                                    @php /** @var \App\Models\Staff $st */ @endphp
                                    <tr>
                                        <td class="p-2 font-semibold text-gray-900">{{ $st?->full_name }}</td>
                                        <td class="p-2">{{ $st?->job_title ?? 'Stylist' }}</td>
                                        <td class="p-2 font-mono font-bold {{ !empty($st?->commission_rate) ? 'text-emerald-700' : 'text-gray-500' }}">
                                            {{ !empty($st?->commission_rate) ? $st->commission_rate . '%' : ($settings['default_commission_rate'] ?? 25) . '% (Default)' }}
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="3" class="p-3 text-center text-gray-400">No staff members enrolled yet.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- ========================================== -->
        <!-- TAB 3: PAYROLL RULES                       -->
        <!-- ========================================== -->
        <div id="tab-payroll" class="finance-tab-pane hidden space-y-6">
            <div class="salon-card p-5 space-y-4 bg-white border border-gray-200">
                <div class="pb-2 border-b border-gray-100">
                    <h3 class="text-sm font-bold text-gray-900 tracking-tight">3. Staff Payroll Calculation & Compensation Policies</h3>
                    <p class="text-xs text-gray-500">Formulas for monthly salary generation, overtime, allowances, and commission consolidation</p>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 mb-1">Default Salary & Commission Method</label>
                        <select name="payroll_method" {{ !($canEdit ?? true) ? 'disabled' : '' }} class="w-full text-xs border border-gray-300 rounded-lg p-2.5 bg-white">
                            <option value="salary_plus_commission" {{ ($settings['payroll_method'] ?? '') === 'salary_plus_commission' ? 'selected' : '' }}>Method 1: Fixed Base Salary + Earned Commission</option>
                            <option value="fixed_monthly" {{ ($settings['payroll_method'] ?? '') === 'fixed_monthly' ? 'selected' : '' }}>Method 2: Fixed Monthly Salary Only</option>
                            <option value="commission_only" {{ ($settings['payroll_method'] ?? '') === 'commission_only' ? 'selected' : '' }}>Method 3: Commission Only (100% Performance)</option>
                            <option value="hourly" {{ ($settings['payroll_method'] ?? '') === 'hourly' ? 'selected' : '' }}>Method 4: Hourly Pay</option>
                            <option value="daily" {{ ($settings['payroll_method'] ?? '') === 'daily' ? 'selected' : '' }}>Method 5: Daily Shift Rate</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-gray-700 mb-1">Payroll Cycle Frequency</label>
                        <select name="payroll_frequency" {{ !($canEdit ?? true) ? 'disabled' : '' }} class="w-full text-xs border border-gray-300 rounded-lg p-2.5 bg-white">
                            <option value="monthly" {{ ($settings['payroll_frequency'] ?? '') === 'monthly' ? 'selected' : '' }}>Monthly (End of calendar month)</option>
                            <option value="semi_monthly" {{ ($settings['payroll_frequency'] ?? '') === 'semi_monthly' ? 'selected' : '' }}>Semi-Monthly (15th and End of month)</option>
                            <option value="bi_weekly" {{ ($settings['payroll_frequency'] ?? '') === 'bi_weekly' ? 'selected' : '' }}>Bi-Weekly (Every 2 weeks)</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-gray-700 mb-1">Default Staff Salary Type</label>
                        <select name="default_salary_type" {{ !($canEdit ?? true) ? 'disabled' : '' }} class="w-full text-xs border border-gray-300 rounded-lg p-2.5 bg-white">
                            <option value="fixed_monthly" selected>Full-Time Regular</option>
                            <option value="part_time">Part-Time Contractor</option>
                        </select>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-4 gap-4">
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 mb-1">Standard Base Monthly (Rs.)</label>
                        <input type="number" step="100" min="0" name="standard_monthly_base" value="{{ $settings['standard_monthly_base'] ?? 65000 }}" {{ !($canEdit ?? true) ? 'disabled' : '' }} class="w-full text-xs border border-gray-300 rounded-lg p-2 font-mono" required>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 mb-1">Standard Allowance (Rs.)</label>
                        <input type="number" step="50" min="0" name="standard_allowance" value="{{ $settings['standard_allowance'] ?? 5000 }}" {{ !($canEdit ?? true) ? 'disabled' : '' }} class="w-full text-xs border border-gray-300 rounded-lg p-2 font-mono" required>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 mb-1">Standard Deductions (Rs.)</label>
                        <input type="number" step="50" min="0" name="standard_deduction" value="{{ $settings['standard_deduction'] ?? 2500 }}" {{ !($canEdit ?? true) ? 'disabled' : '' }} class="w-full text-xs border border-gray-300 rounded-lg p-2 font-mono" required>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 mb-1">Overtime Multiplier</label>
                        <input type="number" step="0.1" min="1" max="3" name="overtime_multiplier" value="{{ $settings['overtime_multiplier'] ?? 1.5 }}" {{ !($canEdit ?? true) ? 'disabled' : '' }} class="w-full text-xs border border-gray-300 rounded-lg p-2 font-mono" required>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 pt-1">
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 mb-1">Working Days Per Month Benchmark</label>
                        <input type="number" min="1" max="31" name="working_days_per_month" value="{{ $settings['working_days_per_month'] ?? 26 }}" {{ !($canEdit ?? true) ? 'disabled' : '' }} class="w-full text-xs border border-gray-300 rounded-lg p-2 font-mono" required>
                    </div>
                    <div class="space-y-2 pt-4">
                        <label class="flex items-center gap-2 cursor-pointer text-xs text-gray-700">
                            <input type="checkbox" name="attendance_required" value="1" {{ !empty($settings['attendance_required']) ? 'checked' : '' }} {{ !($canEdit ?? true) ? 'disabled' : '' }} class="rounded text-[#161E54]">
                            <span>Require verified shift attendance before processing full monthly base</span>
                        </label>
                        <label class="flex items-center gap-2 cursor-pointer text-xs text-gray-700">
                            <input type="checkbox" name="include_paid_commissions" value="1" {{ !empty($settings['include_paid_commissions']) ? 'checked' : '' }} {{ !($canEdit ?? true) ? 'disabled' : '' }} class="rounded text-[#161E54]">
                            <span>Consolidate approved commissions into net payslip payout</span>
                        </label>
                    </div>
                </div>
            </div>
        </div>

        <!-- ========================================== -->
        <!-- TAB 4: PROFIT CALCULATION                  -->
        <!-- ========================================== -->
        <div id="tab-profit" class="finance-tab-pane hidden space-y-6">
            <div class="salon-card p-5 space-y-4 bg-white border border-gray-200">
                <div class="pb-2 border-b border-gray-100">
                    <h3 class="text-sm font-bold text-gray-900 tracking-tight">4. Operating Margin & Profit Calculation Policies</h3>
                    <p class="text-xs text-gray-500">Rules determining gross profit, revenue recognition, COGS valuation and expense allocation</p>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 mb-1">Revenue Recognition Basis</label>
                        <select name="revenue_recognition_basis" {{ !($canEdit ?? true) ? 'disabled' : '' }} class="w-full text-xs border border-gray-300 rounded-lg p-2.5 bg-white">
                            <option value="accrual" {{ ($settings['revenue_recognition_basis'] ?? '') === 'accrual' ? 'selected' : '' }}>Accrual Basis (Recognize upon invoice generation)</option>
                            <option value="cash" {{ ($settings['revenue_recognition_basis'] ?? '') === 'cash' ? 'selected' : '' }}>Cash Basis (Recognize only upon collected payments)</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-gray-700 mb-1">COGS Valuation Method</label>
                        <select name="cogs_method" {{ !($canEdit ?? true) ? 'disabled' : '' }} class="w-full text-xs border border-gray-300 rounded-lg p-2.5 bg-white">
                            <option value="fifo" {{ ($settings['cogs_method'] ?? '') === 'fifo' ? 'selected' : '' }}>FIFO (First In, First Out)</option>
                            <option value="weighted_average" {{ ($settings['cogs_method'] ?? '') === 'weighted_average' ? 'selected' : '' }}>Weighted Average Cost</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-gray-700 mb-1">Service Consumables Treatment</label>
                        <select name="service_consumable_cost_treatment" {{ !($canEdit ?? true) ? 'disabled' : '' }} class="w-full text-xs border border-gray-300 rounded-lg p-2.5 bg-white">
                            <option value="deduct_from_service_margin" {{ ($settings['service_consumable_cost_treatment'] ?? '') === 'deduct_from_service_margin' ? 'selected' : '' }}>Deduct backbar consumables from service gross profit</option>
                            <option value="overhead_expense" {{ ($settings['service_consumable_cost_treatment'] ?? '') === 'overhead_expense' ? 'selected' : '' }}>Categorize as general salon operating supply expense</option>
                        </select>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 mb-1">Operational Expense Allocation</label>
                        <select name="operational_expense_allocation" {{ !($canEdit ?? true) ? 'disabled' : '' }} class="w-full text-xs border border-gray-300 rounded-lg p-2.5 bg-white">
                            <option value="pro_rata_revenue" {{ ($settings['operational_expense_allocation'] ?? '') === 'pro_rata_revenue' ? 'selected' : '' }}>Allocate to branches pro-rata by revenue</option>
                            <option value="direct_branch" {{ ($settings['operational_expense_allocation'] ?? '') === 'direct_branch' ? 'selected' : '' }}>Directly by assigned branch expense tag</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-gray-700 mb-1">Employee Labour Cost in Gross Profit</label>
                        <select name="labor_cost_treatment" {{ !($canEdit ?? true) ? 'disabled' : '' }} class="w-full text-xs border border-gray-300 rounded-lg p-2.5 bg-white">
                            <option value="include_in_gross_profit" {{ ($settings['labor_cost_treatment'] ?? '') === 'include_in_gross_profit' ? 'selected' : '' }}>Deduct direct stylist commission from Gross Profit</option>
                            <option value="operating_expense" {{ ($settings['labor_cost_treatment'] ?? '') === 'operating_expense' ? 'selected' : '' }}>Treat all labour as Operating Expense below Gross Profit</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-gray-700 mb-1">Refund Accounting Impact</label>
                        <select name="refund_profit_treatment" {{ !($canEdit ?? true) ? 'disabled' : '' }} class="w-full text-xs border border-gray-300 rounded-lg p-2.5 bg-white">
                            <option value="reverse_in_current_period" {{ ($settings['refund_profit_treatment'] ?? '') === 'reverse_in_current_period' ? 'selected' : '' }}>Reverse in current reporting period</option>
                            <option value="adjust_original_invoice" {{ ($settings['refund_profit_treatment'] ?? '') === 'adjust_original_invoice' ? 'selected' : '' }}>Adjust against original invoice date</option>
                        </select>
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-gray-700 mb-1">Tax Inclusion in Net Profit</label>
                    <select name="tax_profit_treatment" {{ !($canEdit ?? true) ? 'disabled' : '' }} class="w-full sm:w-1/2 text-xs border border-gray-300 rounded-lg p-2.5 bg-white">
                        <option value="exclude_taxes" {{ ($settings['tax_profit_treatment'] ?? '') === 'exclude_taxes' ? 'selected' : '' }}>Exclude sales tax collections from company revenues and profits</option>
                        <option value="include_as_liability" {{ ($settings['tax_profit_treatment'] ?? '') === 'include_as_liability' ? 'selected' : '' }}>Include as pass-through tax fiduciary liability</option>
                    </select>
                </div>
            </div>
        </div>

        <!-- ========================================== -->
        <!-- TAB 5: TAX SETTINGS                        -->
        <!-- ========================================== -->
        <div id="tab-tax" class="finance-tab-pane hidden space-y-6">
            <div class="salon-card p-5 space-y-4 bg-white border border-gray-200">
                <div class="pb-2 border-b border-gray-100 flex items-center justify-between">
                    <div>
                        <h3 class="text-sm font-bold text-gray-900 tracking-tight">5. Tax & VAT Configuration</h3>
                        <p class="text-xs text-gray-500">Applicable tax rates, inclusive pricing, tax identification, and reporting policies</p>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 mb-1">Default Tax / VAT Rate (%)</label>
                        <div class="relative">
                            <input type="number" step="0.01" min="0" max="100" name="default_tax_rate" value="{{ $settings['default_tax_rate'] ?? 8.5 }}" {{ !($canEdit ?? true) ? 'disabled' : '' }} class="w-full text-xs border border-gray-300 rounded-lg p-2.5 font-mono pr-8" required>
                            <span class="absolute right-3 top-2.5 font-bold text-gray-500 text-xs">%</span>
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-gray-700 mb-1">Tax / VAT Registration Number</label>
                        <input type="text" name="tax_number" value="{{ $settings['tax_number'] ?? '' }}" placeholder="e.g. TIN: 123456789 or VAT: 123456789-7000" {{ !($canEdit ?? true) ? 'disabled' : '' }} class="w-full text-xs border border-gray-300 rounded-lg p-2.5 font-mono">
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-gray-700 mb-1">Tax Calculation Basis</label>
                        <select name="tax_calculation_basis" {{ !($canEdit ?? true) ? 'disabled' : '' }} class="w-full text-xs border border-gray-300 rounded-lg p-2.5 bg-white">
                            <option value="item_level" {{ ($settings['tax_calculation_basis'] ?? '') === 'item_level' ? 'selected' : '' }}>Line-item level calculation</option>
                            <option value="transaction_level" {{ ($settings['tax_calculation_basis'] ?? '') === 'transaction_level' ? 'selected' : '' }}>Invoice subtotal level calculation</option>
                        </select>
                    </div>
                </div>

                <div class="pt-2">
                    <label class="flex items-center gap-2 cursor-pointer text-xs text-gray-700">
                        <input type="checkbox" name="tax_inclusive_pricing" value="1" {{ !empty($settings['tax_inclusive_pricing']) ? 'checked' : '' }} {{ !($canEdit ?? true) ? 'disabled' : '' }} class="rounded text-[#161E54]">
                        <span class="font-semibold text-gray-900">Catalog menu prices already include tax / VAT (Tax-inclusive pricing)</span>
                    </label>
                    <p class="text-[11px] text-gray-400 pl-6 mt-0.5">When checked, checkout items will extract tax from the displayed price rather than adding extra tax on top.</p>
                </div>
            </div>
        </div>

        <!-- ========================================== -->
        <!-- TAB 6: APPROVAL RULES                      -->
        <!-- ========================================== -->
        <div id="tab-approvals" class="finance-tab-pane hidden space-y-6">
            <div class="salon-card p-5 space-y-4 bg-white border border-gray-200">
                <div class="pb-2 border-b border-gray-100 flex items-center justify-between">
                    <div>
                        <h3 class="text-sm font-bold text-gray-900 tracking-tight">6. Financial Approvals & Authority Matrix</h3>
                        <p class="text-xs text-gray-500">Thresholds and user role requirements for discounts, refunds, payroll, and expenses</p>
                    </div>
                </div>

                <div class="p-4 rounded-xl bg-gray-50 border border-gray-200 mb-4">
                    <label class="block text-xs font-semibold text-gray-900 mb-1">Operating Expense Auto-Approval Threshold (Rs.)</label>
                    <div class="relative w-full sm:w-1/3">
                        <span class="absolute left-3 top-2.5 text-gray-400 text-xs font-bold">Rs.</span>
                        <input type="number" step="100" min="0" name="expense_approval_threshold" value="{{ $settings['expense_approval_threshold'] ?? 10000 }}" {{ !($canEdit ?? true) ? 'disabled' : '' }} class="w-full text-xs border border-gray-300 rounded-lg p-2.5 pl-9 font-mono font-bold text-gray-900" required>
                    </div>
                    <p class="text-[10px] text-gray-500 mt-1">Operating expenses above this amount automatically require authorized Manager approval before disbursement.</p>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 mb-1">Approve Checkout Discounts</label>
                        <select name="role_approve_discounts" {{ !($canEdit ?? true) ? 'disabled' : '' }} class="w-full text-xs border border-gray-300 rounded-lg p-2 bg-white">
                            <option value="Company Admin" {{ ($settings['role_approve_discounts'] ?? '') === 'Company Admin' ? 'selected' : '' }}>Company Admin Only</option>
                            <option value="Branch Manager" {{ ($settings['role_approve_discounts'] ?? '') === 'Branch Manager' ? 'selected' : '' }}>Branch Manager & Admin</option>
                            <option value="Front Desk" {{ ($settings['role_approve_discounts'] ?? '') === 'Front Desk' ? 'selected' : '' }}>All Cashiers</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-gray-700 mb-1">Override Catalog Service Prices</label>
                        <select name="role_override_prices" {{ !($canEdit ?? true) ? 'disabled' : '' }} class="w-full text-xs border border-gray-300 rounded-lg p-2 bg-white">
                            <option value="Company Admin" selected>Company Admin Only</option>
                            <option value="Branch Manager">Branch Manager & Admin</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-gray-700 mb-1">Edit / Adjust Staff Commissions</label>
                        <select name="role_edit_commissions" {{ !($canEdit ?? true) ? 'disabled' : '' }} class="w-full text-xs border border-gray-300 rounded-lg p-2 bg-white">
                            <option value="Company Admin" selected>Company Admin Only</option>
                            <option value="Finance Manager">Finance Manager & Admin</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-gray-700 mb-1">Authorize Customer Refunds</label>
                        <select name="role_approve_refunds" {{ !($canEdit ?? true) ? 'disabled' : '' }} class="w-full text-xs border border-gray-300 rounded-lg p-2 bg-white">
                            <option value="Company Admin" selected>Company Admin Only</option>
                            <option value="Branch Manager">Branch Manager & Admin</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-gray-700 mb-1">Finalize & Disburse Payroll</label>
                        <select name="role_finalize_payroll" {{ !($canEdit ?? true) ? 'disabled' : '' }} class="w-full text-xs border border-gray-300 rounded-lg p-2 bg-white">
                            <option value="Company Admin" selected>Company Admin Only</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-gray-700 mb-1">Approve Operating Expenses</label>
                        <select name="role_approve_expenses" {{ !($canEdit ?? true) ? 'disabled' : '' }} class="w-full text-xs border border-gray-300 rounded-lg p-2 bg-white">
                            <option value="Company Admin" selected>Company Admin & Branch Managers</option>
                        </select>
                    </div>
                </div>

                <div class="pt-2">
                    <label class="block text-xs font-semibold text-gray-700 mb-1">Who Can Modify Finance Configuration</label>
                    <input type="text" name="role_change_finance_settings" value="Company Admin & Authorized Super Admin Context" disabled class="w-full sm:w-1/2 text-xs border border-gray-200 rounded-lg p-2 bg-gray-50 text-gray-500 font-semibold">
                </div>
            </div>
        </div>

        <!-- ========================================== -->
        <!-- TAB 7: CHANGE HISTORY                      -->
        <!-- ========================================== -->
        <div id="tab-history" class="finance-tab-pane hidden space-y-6">
            <div class="salon-card p-5 space-y-4 bg-white border border-gray-200">
                <div class="pb-2 border-b border-gray-100 flex items-center justify-between">
                    <div>
                        <h3 class="text-sm font-bold text-gray-900 tracking-tight">7. Historical Policy Revisions & Rate Change Audit Trail</h3>
                        <p class="text-xs text-gray-500">Every rate revision is recorded with immutable effective dates and audit context</p>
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
                                    <td class="p-3 font-semibold text-[#161E54]">Commission Policy Revision</td>
                                    <td class="p-3 font-mono font-bold text-gray-500">{{ $item['old_rate'] }}%</td>
                                    <td class="p-3 font-mono font-bold text-emerald-700">{{ $item['new_rate'] }}%</td>
                                    <td class="p-3 font-mono text-gray-900">{{ $item['effective_date'] ?? 'Immediate' }}</td>
                                    <td class="p-3 font-mono text-gray-400 text-[11px]">{{ \Carbon\Carbon::parse($item['timestamp'])->format('Y-m-d H:i') }}</td>
                                    <td class="p-3 text-gray-600">{{ $item['reason'] ?? 'Company Admin policy revision' }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td class="p-3 font-semibold text-[#161E54]">Initial Company Enrollment Baseline</td>
                                    <td class="p-3 font-mono text-gray-400">N/A</td>
                                    <td class="p-3 font-mono font-bold text-emerald-700">{{ $settings['default_commission_rate'] ?? 25 }}%</td>
                                    <td class="p-3 font-mono text-gray-900">{{ $settings['effective_date'] ?? date('Y-m-d') }}</td>
                                    <td class="p-3 font-mono text-gray-400 text-[11px]">{{ date('Y-m-d H:i') }}</td>
                                    <td class="p-3 text-gray-500">Company registration baseline configuration</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Footer Bar with Effective Date and Submit Action -->
        <div class="salon-card p-4 mt-6 bg-gray-50 border border-gray-200 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div class="flex flex-col sm:flex-row sm:items-center gap-3 text-xs flex-1">
                <div>
                    <label class="block text-[11px] font-semibold text-gray-700 mb-0.5">Financial Calculation Effective Date</label>
                    <input type="date" name="effective_date" value="{{ date('Y-m-d') }}" {{ !($canEdit ?? true) ? 'disabled' : '' }} class="text-xs border border-gray-300 rounded p-1.5 bg-white font-mono" required>
                </div>
                <div class="flex-1">
                    <label class="block text-[11px] font-semibold text-gray-700 mb-0.5">Audit Note / Change Reason</label>
                    <input type="text" name="change_reason" placeholder="e.g. Q4 company financial policy adjustment..." {{ !($canEdit ?? true) ? 'disabled' : '' }} class="w-full text-xs border border-gray-300 rounded p-1.5 bg-white">
                </div>
            </div>

            <div class="flex items-center gap-2 justify-end">
                <a href="{{ route('finance.overview') }}" class="btn-secondary text-xs">Cancel</a>
                @if($canEdit ?? true)
                    <button type="submit" class="btn-primary text-xs bg-[#161E54] text-white hover:bg-[#111840]">
                        Save All Company Policies
                    </button>
                @endif
            </div>
        </div>
    </form>
    @endif

    <script>
        function switchFinanceTab(tabId, btn) {
            document.querySelectorAll('.finance-tab-pane').forEach(el => el.classList.add('hidden'));
            const target = document.getElementById(tabId);
            if (target) {
                target.classList.remove('hidden');
            }

            document.querySelectorAll('.finance-tab-btn').forEach(b => {
                b.classList.remove('bg-[#161E54]', 'text-white');
                b.classList.add('text-gray-600', 'hover:text-gray-900', 'hover:bg-gray-100');
            });

            btn.classList.add('bg-[#161E54]', 'text-white');
            btn.classList.remove('text-gray-600', 'hover:text-gray-900', 'hover:bg-gray-100');
        }
    </script>
</x-layouts.app>
