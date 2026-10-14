<?php

namespace App\Http\Controllers;

use App\Models\Branch;
use App\Models\Commission;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\FinanceAccount;
use App\Models\FinancialJournal;
use App\Models\Income;
use App\Models\Payment;
use App\Models\PaymentMethod;
use App\Models\PayrollItem;
use App\Models\PayrollRun;
use App\Models\Refund;
use App\Models\RentalTransaction;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\Staff;
use App\Models\SupplierBill;
use App\Models\Tenant;
use App\Services\AuditService;
use App\Services\CommissionCalculationService;
use App\Services\CompanyFinanceSettingsService;
use App\Services\DemoDataProvider;
use App\Services\FinancePostingService;
use App\Services\TenantContext;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class FinanceController extends Controller
{
    public function __construct(
        protected CompanyFinanceSettingsService $financeService = new CompanyFinanceSettingsService(),
        protected CommissionCalculationService $commissionService = new CommissionCalculationService(),
        protected FinancePostingService $postingService = new FinancePostingService()
    ) {}
    protected function getContext(Request $request): array
    {
        $tenant = TenantContext::getTenant();

        if (!$tenant) {
            $tenantId = session('active_tenant_id') ?? session('impersonated_tenant_id') ?? $request->query('tenant_id');
            if ($tenantId) {
                $tenant = Tenant::find($tenantId);
            }
        }

        if (!$tenant && auth()->check() && !auth()->user()->isSuperAdmin()) {
            $tenant = auth()->user()->tenants()->wherePivot('status', 'active')->first();
        }

        if (!$tenant && auth()->check() && auth()->user()->isSuperAdmin()) {
            $tenant = Tenant::first();
        }

        if (!$tenant) {
            abort(403, 'No company context selected or available.');
        }

        TenantContext::setTenant($tenant);

        $currentTenant = [
            'id' => $tenant->id,
            'slug' => $tenant->name,
            'name' => $tenant->business_name,
            'domain' => $tenant->name . '.salonflow.io',
            'currency' => $tenant->currency === 'EUR' ? '€' : ($tenant->currency === 'GBP' ? '£' : ($tenant->currency === 'USD' ? '$' : 'Rs.')),
            'currency_code' => $tenant->currency ?: 'LKR',
            'timezone' => $tenant->timezone ?: 'Asia/Colombo',
            'phone' => $tenant->phone ?? '',
            'email' => $tenant->email,
            'address' => $tenant->address ?? '',
            'logo' => $tenant->logo ?? '/images/logo-alpha.png',
            'branches_count' => 0,
            'status' => $tenant->status,
            'created_at' => $tenant->created_at->format('Y-m-d'),
        ];

        $branchModels = $tenant->branches()->withCount('staff')->get();
        $currentTenant['branches_count'] = $branchModels->count();

        $branches = $branchModels->map(function (Branch $b): array {
            return [
                'id' => $b->id,
                'tenant_id' => $b->tenant_id,
                'name' => $b->name,
                'code' => 'BR-' . $b->id,
                'address' => $b->address ?? '',
                'phone' => $b->phone ?? '',
                'email' => $b->email ?? '',
                'is_main' => (bool) $b->is_main_branch,
                'staff_count' => (int) ($b->staff_count ?? 0),
                'chairs' => 8,
                'status' => $b->status,
                'hours' => '08:30 AM - 08:30 PM',
            ];
        })->toArray();

        $activeBranchId = session('active_branch_id');
        $currentBranch = null;
        if ($activeBranchId) {
            foreach ($branches as $b) {
                if ($b['id'] == $activeBranchId) {
                    $currentBranch = $b;
                    break;
                }
            }
        }
        if (!$currentBranch && !empty($branches)) {
            $currentBranch = $branches[0];
        }

        return compact('currentTenant', 'branches', 'currentBranch');
    }

    protected function applyDateFilter($query, Request $request, string $dateColumn = 'created_at')
    {
        $range = $request->query('range', 'this_month');
        return match ($range) {
            'today' => $query->whereDate($dateColumn, now()->toDateString()),
            'yesterday' => $query->whereDate($dateColumn, now()->subDay()->toDateString()),
            'this_week' => $query->whereBetween($dateColumn, [now()->startOfWeek(), now()->endOfWeek()]),
            'this_month' => $query->whereBetween($dateColumn, [now()->startOfMonth(), now()->endOfMonth()]),
            'custom' => ($request->filled('start_date') && $request->filled('end_date'))
                ? $query->whereBetween($dateColumn, [$request->query('start_date'), $request->query('end_date')])
                : $query,
            'all' => $query,
            default => $query->whereBetween($dateColumn, [now()->startOfMonth(), now()->endOfMonth()]),
        };
    }

    public function overview(Request $request)
    {
        $ctx = $this->getContext($request);
        $tenantId = $ctx['currentTenant']['id'];
        $branchFilter = $request->query('branch_id');
        $range = $request->query('range', 'this_month');

        $financeSettings = $this->financeService->getSettings($tenantId);

        // Base sales query
        $salesQuery = Sale::where('tenant_id', $tenantId);
        if ($branchFilter) {
            $salesQuery->where('branch_id', $branchFilter);
        }
        $salesQuery = $this->applyDateFilter($salesQuery, $request, 'sale_date');

        // Total revenue
        $totalRevenue = (float) (clone $salesQuery)->where('status', 'completed')->sum('total_amount');

        // Filtered sale IDs
        $filteredSaleIds = (clone $salesQuery)->pluck('id');

        // Payments query
        $paymentsQuery = Payment::where('tenant_id', $tenantId);
        if ($filteredSaleIds->isNotEmpty()) {
            $paymentsQuery->whereIn('sale_id', $filteredSaleIds);
        } else {
            $paymentsQuery = $this->applyDateFilter($paymentsQuery, $request, 'payment_date');
        }
        $collectedPayments = (float) (clone $paymentsQuery)->sum('amount');

        // Outstanding receivables
        $outstandingReceivables = (float) (clone $salesQuery)
            ->whereIn('payment_status', ['unpaid', 'partially_paid'])
            ->selectRaw('COALESCE(SUM(total_amount - paid_amount), 0) as balance')
            ->value('balance');

        // Expenses query
        $expensesQuery = Expense::where('tenant_id', $tenantId);
        if ($branchFilter) {
            $expensesQuery->where('branch_id', $branchFilter);
        }
        $expensesQuery = $this->applyDateFilter($expensesQuery, $request, 'expense_date');
        $totalExpenses = (float) (clone $expensesQuery)->sum('amount');

        // COGS (estimated from product sale items or direct catalog costs)
        $cogs = 0.0;
        if ($filteredSaleIds->isNotEmpty()) {
            $cogs = (float) SaleItem::whereIn('sale_id', $filteredSaleIds)
                ->where('item_type', 'product')
                ->sum('subtotal') * 0.40;
        }

        // Staff commissions
        $commissionsQuery = Commission::where('tenant_id', $tenantId);
        if ($filteredSaleIds->isNotEmpty()) {
            $commissionsQuery->whereIn('sale_id', $filteredSaleIds);
        }
        $commissionExpense = (float) (clone $commissionsQuery)->sum('total_commission');

        // Payroll expense
        $payrollRunsQuery = PayrollRun::where('tenant_id', $tenantId)->whereIn('status', ['approved', 'finalized', 'paid']);
        $payrollRunsQuery = $this->applyDateFilter($payrollRunsQuery, $request, 'period_end');
        $payrollExpense = (float) (clone $payrollRunsQuery)->sum('total_net');

        // Refunds query
        $refundsQuery = Refund::where('tenant_id', $tenantId);
        $refundsQuery = $this->applyDateFilter($refundsQuery, $request, 'refund_date');
        $refundsTotal = (float) (clone $refundsQuery)->sum('amount');

        // Net Operating Profit
        $netProfit = $totalRevenue - ($totalExpenses + $cogs + $commissionExpense + $refundsTotal);

        // Cash vs Card breakdown
        $cashDrawer = (float) (clone $paymentsQuery)->where('payment_method', 'Cash')->sum('amount');
        $cardTotal = (float) (clone $paymentsQuery)->whereIn('payment_method', ['Card', 'credit_card', 'debit_card'])->sum('amount');

        // Central Double-Entry Ledger Account Balances
        $this->postingService->ensureDefaultAccounts($tenantId);
        $cashAccountBal = (float) FinanceAccount::where('tenant_id', $tenantId)->where('code', '1010')->value('current_balance');
        $bankAccountBal = (float) FinanceAccount::where('tenant_id', $tenantId)->where('code', '1020')->value('current_balance');
        $cardClearingBal = (float) FinanceAccount::where('tenant_id', $tenantId)->where('code', '1030')->value('current_balance');

        $totalPaymentsReceived = (float) Payment::where('tenant_id', $tenantId)->where('direction', 'IN')->sum('amount');
        $totalPaymentsMade = (float) Payment::where('tenant_id', $tenantId)->where('direction', 'OUT')->sum('amount');
        $netCashFlow = round($totalPaymentsReceived - $totalPaymentsMade, 2);

        $supplierPayables = (float) SupplierBill::where('tenant_id', $tenantId)->whereIn('status', ['UNPAID', 'PARTIALLY_PAID'])->sum('balance_amount');
        $payrollPayables = (float) PayrollRun::where('tenant_id', $tenantId)->where('status', 'approved')->sum('total_net');
        $rentalDepositsHeld = (float) RentalTransaction::where('tenant_id', $tenantId)->where('status', 'rented_out')->sum('deposit_amount');
        $rentalRevenue = (float) RentalTransaction::where('tenant_id', $tenantId)->whereIn('status', ['rented_out', 'returned'])->sum(DB::raw('daily_rate * total_days + late_fee + damage_fee'));
        $outstandingBills = (float) Expense::where('tenant_id', $tenantId)->where('status', 'unpaid')->sum('amount');

        $metrics = [
            'total_revenue' => $totalRevenue,
            'collected_payments' => $collectedPayments,
            'outstanding_receivables' => $outstandingReceivables,
            'total_expenses' => $totalExpenses,
            'cogs' => $cogs,
            'commission_expense' => $commissionExpense,
            'payroll_expense' => $payrollExpense,
            'refunds_total' => $refundsTotal,
            'net_profit' => $netProfit,
            'cash_drawer' => $cashDrawer,
            'card_total' => $cardTotal,
            'cash_balance' => $cashAccountBal,
            'bank_balance' => $bankAccountBal,
            'card_clearing_balance' => $cardClearingBal,
            'payments_received' => $totalPaymentsReceived,
            'payments_made' => $totalPaymentsMade,
            'net_cash_flow' => $netCashFlow,
            'supplier_payables' => $supplierPayables,
            'payroll_payables' => $payrollPayables,
            'rental_deposits_held' => $rentalDepositsHeld,
            'rental_revenue' => $rentalRevenue,
            'outstanding_bills' => $outstandingBills,
            'company_default_commission' => $financeSettings['default_commission_rate'] ?? 25.0,
            'currency' => $financeSettings['currency'] ?? 'LKR',
        ];

        // Sales table
        $dbSales = (clone $salesQuery)->with(['customer', 'payments', 'items'])->latest('sale_date')->take(10)->get();
        $sales = $dbSales->map(function ($s) {
            return [
                'id' => $s->id,
                'invoice_no' => $s->invoice_number,
                'customer' => $s->customer?->full_name ?? 'Walk-in Guest',
                'total' => (float) $s->total_amount,
                'payment_method' => $s->payments->pluck('payment_method')->unique()->implode(', ') ?: 'Cash',
                'status' => ucfirst($s->status),
            ];
        })->toArray();

        // Expenses table
        $dbExpenses = (clone $expensesQuery)->with(['category', 'branch'])->latest('expense_date')->take(10)->get();
        $expenses = $dbExpenses->map(function ($e) {
            return [
                'id' => $e->id,
                'title' => $e->description ?: ($e->category?->name ?? 'Operating Expense'),
                'category' => $e->category?->name ?? 'Supplies',
                'vendor' => 'Authorized Vendor',
                'branch' => $e->branch?->name ?? 'Main Branch',
                'date' => $e->expense_date?->format('Y-m-d') ?? now()->format('Y-m-d'),
                'amount' => (float) $e->amount,
                'status' => ucfirst($e->status ?? 'Approved'),
                'receipt' => $e->receipt_path,
            ];
        })->toArray();

        // Branch Performance
        $branchPerformance = Branch::where('tenant_id', $tenantId)->get()->map(function ($b) use ($salesQuery) {
            $branchSales = Sale::where('tenant_id', $b->tenant_id)->where('branch_id', $b->id)->where('status', 'completed')->sum('total_amount');
            return [
                'name' => $b->name,
                'sales_count' => Sale::where('tenant_id', $b->tenant_id)->where('branch_id', $b->id)->count(),
                'revenue' => (float) $branchSales,
            ];
        })->toArray();

        // Sales by Service & Product
        $salesByService = SaleItem::where('tenant_id', $tenantId)
            ->where('item_type', 'service')
            ->select('name', DB::raw('SUM(total_amount) as revenue'), DB::raw('COUNT(*) as volume'))
            ->groupBy('name')
            ->orderByDesc('revenue')
            ->take(5)
            ->get()
            ->toArray();

        $salesByProduct = SaleItem::where('tenant_id', $tenantId)
            ->where('item_type', 'product')
            ->select('name', DB::raw('SUM(total_amount) as revenue'), DB::raw('COUNT(*) as volume'))
            ->groupBy('name')
            ->orderByDesc('revenue')
            ->take(5)
            ->get()
            ->toArray();

        return view('finance.overview', array_merge($ctx, compact(
            'sales', 'expenses', 'metrics', 'branchPerformance', 'salesByService', 'salesByProduct', 'range', 'branchFilter'
        )));
    }

    public function sales(Request $request)
    {
        $ctx = $this->getContext($request);
        $tenantId = $ctx['currentTenant']['id'];

        $dbSales = Sale::where('tenant_id', $tenantId)
            ->with(['customer', 'payments', 'items', 'cashier'])
            ->latest('sale_date')
            ->get();

        $sales = $dbSales->map(function ($s) {
            $itemsSummary = $s->items->map(fn($it) => ($it->stylist_name ? "{$it->name} ({$it->stylist_name})" : $it->name))->implode(', ');
            return [
                'id' => $s->id,
                'invoice_no' => $s->invoice_number,
                'customer' => $s->customer?->full_name ?? 'Walk-in Guest',
                'customer_phone' => $s->customer?->phone ?? 'N/A',
                'items_summary' => $itemsSummary ?: 'Salon Services & Products',
                'subtotal' => (float) $s->subtotal,
                'discount' => (float) $s->discount_amount,
                'tax' => (float) $s->tax_amount,
                'total' => (float) $s->total_amount,
                'paid_amount' => (float) $s->paid_amount,
                'outstanding' => max(0, (float) $s->total_amount - (float) $s->paid_amount),
                'payment_method' => $s->payments->pluck('payment_method')->unique()->implode(', ') ?: 'Cash',
                'payment_status' => ucfirst(str_replace('_', ' ', $s->payment_status ?? 'paid')),
                'status' => ucfirst($s->status),
                'date' => $s->sale_date?->format('Y-m-d H:i') ?? $s->created_at->format('Y-m-d H:i'),
                'cashier' => $s->cashier?->name ?? 'Front Desk',
                'items' => $s->items->map(fn($it) => [
                    'name' => $it->name,
                    'type' => $it->item_type,
                    'stylist' => $it->stylist_name,
                    'quantity' => $it->quantity,
                    'price' => (float) $it->unit_price,
                    'total' => (float) $it->total_amount,
                ])->toArray(),
                'payments' => $s->payments->map(fn($p) => [
                    'method' => $p->payment_method,
                    'amount' => (float) $p->amount,
                    'date' => $p->payment_date?->format('Y-m-d H:i') ?? '',
                ])->toArray(),
            ];
        })->toArray();

        return view('finance.sales', array_merge($ctx, compact('sales')));
    }

    public function expenses(Request $request)
    {
        $ctx = $this->getContext($request);
        $tenantId = $ctx['currentTenant']['id'];

        $dbExpenses = Expense::where('tenant_id', $tenantId)
            ->with(['category', 'branch', 'approver'])
            ->latest('expense_date')
            ->get();

        $expenses = $dbExpenses->map(function ($e) {
            return [
                'id' => $e->id,
                'title' => $e->title ?: ($e->description ?: ($e->category?->name ?? 'Operating Expense')),
                'category' => $e->category?->name ?? 'General Supplies',
                'vendor' => $e->supplier?->name ?? 'Direct Vendor',
                'branch' => $e->branch?->name ?? 'Main Branch',
                'date' => $e->expense_date?->format('Y-m-d') ?? now()->format('Y-m-d'),
                'amount' => (float) $e->amount,
                'vat_amount' => (float) $e->vat_amount,
                'payment_method' => $e->payment_method ?? 'Cash',
                'recorded_by' => $e->approver?->name ?? 'Manager',
                'status' => ucfirst($e->status ?? 'Approved'),
                'raw_status' => strtolower($e->status ?? 'approved'),
                'receipt' => $e->receipt_path,
            ];
        })->toArray();

        $categories = ExpenseCategory::where('tenant_id', $tenantId)->get();
        $this->postingService->ensureDefaultAccounts($tenantId);
        $accounts = FinanceAccount::where('tenant_id', $tenantId)->whereIn('type', ['ASSET'])->get();

        return view('finance.expenses', array_merge($ctx, compact('expenses', 'categories', 'accounts')));
    }

    public function storeExpense(Request $request)
    {
        $ctx = $this->getContext($request);
        $tenantId = $ctx['currentTenant']['id'];
        $financeSettings = $this->financeService->getSettings($tenantId);

        $validated = $request->validate([
            'description' => ['required', 'string', 'max:500'],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'category_id' => ['nullable', 'exists:expense_categories,id'],
            'payment_method' => ['required', 'string', 'max:50'],
            'expense_date' => ['required', 'date'],
            'receipt' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
            'vat_enabled' => ['nullable', 'boolean'],
            'vat_percentage' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'payment_timing' => ['nullable', 'in:PAID,UNPAID'],
            'due_date' => ['nullable', 'date'],
            'reference' => ['nullable', 'string', 'max:255'],
        ]);

        if (empty($validated['category_id'])) {
            $cat = ExpenseCategory::firstOrCreate(
                ['tenant_id' => $tenantId, 'name' => 'General Salon Supplies'],
                ['description' => 'Standard operating expenses', 'is_active' => true]
            );
            $validated['category_id'] = $cat->id;
        }

        $receiptPath = null;
        if ($request->hasFile('receipt')) {
            $receiptPath = $request->file('receipt')->store("expenses/{$tenantId}", 'local');
        }

        $baseAmount = (float) $validated['amount'];
        $hasVat = $request->boolean('vat_enabled');
        $vatRate = $hasVat ? (float) ($validated['vat_percentage'] ?? 0) : null;
        $vatAmount = $hasVat ? round(($baseAmount * ($vatRate ?: 0)) / 100, 2) : 0.00;
        $totalAmount = round($baseAmount + $vatAmount, 2);

        $timing = $request->input('payment_timing', 'PAID');
        $initialStatus = ($timing === 'UNPAID') ? 'unpaid' : 'paid';

        $branchId = $request->input('branch_id') ?: ($ctx['currentBranch']['id'] ?? null);
        if (!$branchId || !Branch::where('tenant_id', $tenantId)->where('id', $branchId)->exists()) {
            $branchId = Branch::where('tenant_id', $tenantId)->value('id');
        }

        $expense = Expense::create([
            'tenant_id' => $tenantId,
            'branch_id' => $branchId,
            'expense_category_id' => $validated['category_id'],
            'title' => $validated['description'],
            'net_amount' => $baseAmount,
            'amount' => $totalAmount,
            'vat_enabled' => $hasVat,
            'vat_percentage' => $vatRate,
            'vat_amount' => $vatAmount,
            'status' => $initialStatus,
            'payment_method' => $validated['payment_method'],
            'expense_date' => $validated['expense_date'],
            'due_date' => $validated['due_date'] ?? $validated['expense_date'],
            'description' => $validated['description'],
            'reference' => $validated['reference'] ?? null,
            'receipt_path' => $receiptPath,
            'approved_by' => auth()->id(),
            'created_by' => auth()->id(),
        ]);

        // If paid immediately, create outgoing payment and post to financial engine
        if ($initialStatus === 'paid') {
            $method = $validated['payment_method'];
            $settleAcc = in_array(strtolower($method), ['card', 'credit card'], true)
                ? $this->postingService->getAccount($tenantId, '1030')
                : (in_array(strtolower($method), ['bank transfer', 'bank'], true)
                    ? $this->postingService->getAccount($tenantId, '1020')
                    : $this->postingService->getAccount($tenantId, '1010'));

            $payment = Payment::create([
                'tenant_id' => $tenantId,
                'branch_id' => $branchId,
                'payment_number' => 'PAY-EXP-' . str_pad($expense->id, 5, '0', STR_PAD_LEFT),
                'direction' => 'OUT',
                'finance_account_id' => $settleAcc->id,
                'payment_method' => $method,
                'amount' => $totalAmount,
                'source_type' => 'EXPENSE',
                'source_id' => $expense->id,
                'payee_payer' => 'Operational Vendor',
                'transaction_reference' => $validated['reference'] ?? null,
                'notes' => $expense->description,
                'status' => 'COMPLETED',
                'processed_by' => auth()->id(),
                'payment_date' => $expense->expense_date,
            ]);

            $this->postingService->postExpensePayment($expense, $payment);
        }

        AuditService::log(
            action: 'expense_logged',
            entityType: 'Expense',
            entityId: $expense->id,
            oldValues: null,
            newValues: $expense->toArray(),
            tenantId: $tenantId,
            userId: auth()->id()
        );

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => "Operating expense of Rs. " . number_format($totalAmount, 2) . " recorded (Status: " . ucfirst($initialStatus) . ").",
                'expense' => $expense,
            ]);
        }

        return back()->with('success', "Operating expense of Rs. " . number_format($totalAmount, 2) . " recorded (Status: " . ucfirst($initialStatus) . ").");
    }

    public function updateExpenseStatus(Request $request, Expense $expense)
    {
        $ctx = $this->getContext($request);
        $tenantId = $ctx['currentTenant']['id'];
        if ($expense->tenant_id !== $tenantId) {
            abort(403, 'Unauthorized expense access attempt.');
        }

        $validated = $request->validate([
            'status' => ['required', 'in:approved,paid,rejected,cancelled'],
        ]);

        $oldStatus = $expense->status;
        $expense->update([
            'status' => $validated['status'],
            'approved_by' => auth()->id(),
        ]);

        AuditService::log(
            action: 'expense_status_updated',
            entityType: 'Expense',
            entityId: $expense->id,
            oldValues: ['status' => $oldStatus],
            newValues: ['status' => $validated['status']],
            tenantId: $expense->tenant_id,
            userId: auth()->id()
        );

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => "Expense marked as " . ucfirst($validated['status']) . ".",
                'status' => $validated['status'],
            ]);
        }

        return back()->with('success', "Expense marked as " . ucfirst($validated['status']) . ".");
    }

    public function commissions(Request $request)
    {
        $ctx = $this->getContext($request);
        $tenantId = $ctx['currentTenant']['id'];

        $financeSettings = $this->financeService->getSettings($tenantId);
        $companyDefaultRate = (float) ($financeSettings['default_commission_rate'] ?? 25.0);
        $rules = $this->commissionService->getRules($tenantId);

        $dbStaff = Staff::where('tenant_id', $tenantId)->with(['commissions'])->get();

        $staff = $dbStaff->map(function ($s) use ($companyDefaultRate) {
            $assignedRate = (float) ($s->commission_rate > 0 ? $s->commission_rate : $companyDefaultRate);
            $totalEarned = (float) $s->commissions->sum('total_commission');
            $pending = (float) $s->commissions->where('status', 'pending')->sum('total_commission');
            $paid = (float) $s->commissions->where('status', 'paid')->sum('total_commission');

            return [
                'id' => $s->id,
                'name' => $s->full_name,
                'category' => $s->job_title ?? 'Stylist',
                'commission_rate' => $assignedRate,
                'is_company_default' => empty($s->commission_rate) || (float) $s->commission_rate === $companyDefaultRate,
                'total_earned' => $totalEarned,
                'pending' => $pending,
                'paid' => $paid,
            ];
        })->toArray();

        // Commission metrics
        $metrics = [
            'total_earned' => (float) Commission::where('tenant_id', $tenantId)->sum('total_commission'),
            'pending_approval' => (float) Commission::where('tenant_id', $tenantId)->where('status', 'pending')->sum('total_commission'),
            'approved_for_payout' => (float) Commission::where('tenant_id', $tenantId)->where('status', 'approved')->sum('total_commission'),
            'total_paid' => (float) Commission::where('tenant_id', $tenantId)->where('status', 'paid')->sum('total_commission'),
            'company_default_rate' => $companyDefaultRate,
            'rules_count' => count($rules),
        ];

        // Recent transaction history
        $transactions = Commission::where('tenant_id', $tenantId)
            ->with(['staff', 'sale', 'saleItem'])
            ->latest()
            ->take(25)
            ->get()
            ->map(function ($c) {
                return [
                    'id' => $c->id,
                    'staff_name' => $c->staff?->full_name ?? 'Stylist',
                    'invoice_no' => $c->sale?->invoice_number ?? 'INV-N/A',
                    'item_name' => $c->saleItem?->name ?? 'Salon Service',
                    'rate' => (float) $c->rate_percentage,
                    'fixed_amount' => (float) $c->fixed_amount,
                    'earned' => (float) $c->total_commission,
                    'status' => ucfirst($c->status),
                    'raw_status' => strtolower($c->status),
                    'date' => $c->created_at->format('Y-m-d H:i'),
                ];
            })->toArray();

        return view('finance.commissions', array_merge($ctx, compact('staff', 'rules', 'metrics', 'transactions', 'financeSettings')));
    }

    public function storeCommissionRule(Request $request)
    {
        $ctx = $this->getContext($request);
        $tenantId = $ctx['currentTenant']['id'];

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'rule_type' => ['required', 'in:service,staff,tiered,staff_service'],
            'target_id' => ['nullable', 'string', 'max:255'],
            'staff_id' => ['nullable', 'exists:staff,id'],
            'method' => ['required', 'in:percentage,fixed,tiered'],
            'rate' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'fixed_amount' => ['nullable', 'numeric', 'min:0'],
            'min_threshold' => ['nullable', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $rules = $this->commissionService->getRules($tenantId);
        $newId = count($rules) ? (max(array_column($rules, 'id')) + 1) : 1;

        $newRule = [
            'id' => $newId,
            'name' => $validated['name'],
            'rule_type' => $validated['rule_type'],
            'target_id' => $validated['target_id'] ?? '',
            'staff_id' => $validated['staff_id'] ?? null,
            'method' => $validated['method'],
            'rate' => (float) ($validated['rate'] ?? 0),
            'fixed_amount' => (float) ($validated['fixed_amount'] ?? 0),
            'min_threshold' => (float) ($validated['min_threshold'] ?? 0),
            'notes' => $validated['notes'] ?? '',
        ];

        $rules[] = $newRule;
        $this->commissionService->saveRules($tenantId, $rules);

        return back()->with('success', "Commission rule '{$newRule['name']}' saved.");
    }

    public function updateCommissionStatus(Request $request, Commission $commission)
    {
        $ctx = $this->getContext($request);
        $tenantId = $ctx['currentTenant']['id'];
        if ($commission->tenant_id !== $tenantId) {
            abort(403, 'Unauthorized commission access.');
        }

        $validated = $request->validate([
            'status' => ['required', 'in:approved,paid,cancelled'],
        ]);

        $updateData = ['status' => $validated['status']];
        if ($validated['status'] === 'approved') {
            $updateData['approved_by'] = auth()->id() ?? 1;
        } elseif ($validated['status'] === 'paid') {
            $updateData['paid_at'] = now();
        }

        $commission->update($updateData);

        return back()->with('success', "Commission status updated to " . ucfirst($validated['status']) . ".");
    }

    public function payoutCommissions(Request $request)
    {
        $ctx = $this->getContext($request);
        $tenantId = $ctx['currentTenant']['id'];

        $staffId = $request->input('staff_id');

        $query = Commission::where('tenant_id', $tenantId)->whereIn('status', ['pending', 'approved']);
        if ($staffId) {
            $query->where('staff_id', $staffId);
        }

        $count = $query->count();
        $query->update([
            'status' => 'paid',
            'paid_at' => now(),
            'approved_by' => auth()->id() ?? 1,
        ]);

        return back()->with('success', "Successfully settled and marked {$count} commissions as Paid.");
    }

    public function payroll(Request $request)
    {
        $ctx = $this->getContext($request);
        $tenantId = $ctx['currentTenant']['id'];

        $financeSettings = $this->financeService->getSettings($tenantId);
        $standardDeductionBase = (float) ($financeSettings['standard_deduction'] ?? 0.00);

        $dbStaff = Staff::where('tenant_id', $tenantId)
            ->with(['commissions', 'jobPosition', 'activeCompensationPolicy.jobPosition', 'branches'])
            ->get();
        $payrollPeriod = now()->startOfMonth()->format('M 01, Y') . ' - ' . now()->format('M t, Y');

        $payrollList = $dbStaff->map(function ($s) use ($standardDeductionBase) {
            $comp = $s->getEffectiveCompensationPolicy();
            $salaryMethod = $comp['salary_method'] ?? 'fixed_salary';

            $baseSalary = match ($salaryMethod) {
                'commission_only' => 0.00,
                default => (float) ($comp['basic_salary'] ?? 0.00),
            };

            // Commission calculation: approved commissions preferred, fallback to non-cancelled
            $approvedComm = (float) $s->commissions->where('status', 'approved')->sum('total_commission');
            $commissions = $approvedComm > 0
                ? $approvedComm
                : (float) $s->commissions->where('status', '!=', 'cancelled')->sum('total_commission');

            if ($salaryMethod === 'fixed_salary' && empty($comp['commission_enabled'])) {
                $commissions = 0.00;
            }

            $allowances = (float) ($comp['monthly_allowance'] ?? 0.00);
            $overtimeAmount = 0.00;

            // Gross Pay = Basic Salary + Approved Commission + Allowances + Approved Overtime
            $gross = round($baseSalary + $commissions + $allowances + $overtimeAmount, 2);

            // Sri Lankan Statutory Payroll Obligations
            // EPF: Employee 8%, Employer 12% on eligible earnings (Basic)
            $epfEmployee = ($comp['epf_eligible'] && $baseSalary > 0) ? round($baseSalary * 0.08, 2) : 0.00;
            $epfEmployer = ($comp['epf_eligible'] && $baseSalary > 0) ? round($baseSalary * 0.12, 2) : 0.00;

            // ETF: Employer 3% on eligible earnings (not deducted from employee)
            $etfEmployer = ($comp['etf_eligible'] && $baseSalary > 0) ? round($baseSalary * 0.03, 2) : 0.00;

            $totalDeductions = round($standardDeductionBase + $epfEmployee, 2);
            $net = round(max(0.00, $gross - $totalDeductions), 2);

            // Month to date commissionable sales
            $commissionableSales = (float) \App\Models\SaleItem::where('staff_id', $s->id)
                ->whereHas('sale', fn($q) => $q->where('status', 'completed')->whereBetween('sale_date', [now()->startOfMonth(), now()->endOfMonth()]))
                ->sum('total_amount');

            $primaryBranch = $s->branches->where('pivot.is_primary', 1)->first() ?: $s->branches->first();

            return [
                'id' => $s->id,
                'staff' => $s->full_name,
                'role' => $comp['job_position_name'],
                'job_position' => $comp['job_position_name'],
                'branch' => $primaryBranch?->name ?? 'Main Branch',
                'salary_method' => $salaryMethod,
                'salary_method_label' => match ($salaryMethod) {
                    'fixed_salary' => 'Fixed Salary',
                    'commission_only' => 'Commission Only',
                    'basic_plus_commission' => 'Basic Salary + Commission',
                    default => ucfirst(str_replace('_', ' ', $salaryMethod)),
                },
                'base' => $baseSalary,
                'commissionable_sales' => $commissionableSales,
                'commission_rate' => (float) $comp['commission_rate'],
                'commission_basis' => $comp['commission_basis'],
                'commissions' => $commissions,
                'allowances' => $allowances,
                'bonuses' => $allowances,
                'overtime' => $overtimeAmount,
                'epf_employee' => $epfEmployee,
                'epf_employer' => $epfEmployer,
                'etf_employer' => $etfEmployer,
                'deductions' => $totalDeductions,
                'gross' => $gross,
                'net' => $net,
                'policy_source' => $comp['source'],
                'is_configured' => $comp['is_configured'],
                'status' => 'Ready for Review',
            ];
        })->toArray();

        $runs = PayrollRun::where('tenant_id', $tenantId)->with(['processor', 'items.staff'])->latest()->take(10)->get();

        return view('finance.payroll', array_merge($ctx, compact('payrollPeriod', 'payrollList', 'runs', 'financeSettings')));
    }

    public function runPayroll(Request $request)
    {
        $ctx = $this->getContext($request);
        $tenantId = $ctx['currentTenant']['id'];
        $financeSettings = $this->financeService->getSettings($tenantId);

        $dbStaff = Staff::where('tenant_id', $tenantId)
            ->with(['commissions', 'jobPosition', 'activeCompensationPolicy.jobPosition', 'branches'])
            ->get();

        if ($dbStaff->isEmpty()) {
            return back()->with('error', 'No staff found for this salon to process payroll.');
        }

        $standardDeductionBase = (float) ($financeSettings['standard_deduction'] ?? 0.00);

        DB::transaction(function () use ($tenantId, $dbStaff, $standardDeductionBase) {
            $run = PayrollRun::create([
                'tenant_id' => $tenantId,
                'period_start' => now()->startOfMonth(),
                'period_end' => now()->endOfMonth(),
                'total_gross' => 0.00,
                'total_net' => 0.00,
                'total_deductions' => 0.00,
                'status' => 'finalized',
                'processed_by' => auth()->id() ?? 1,
                'processed_at' => now(),
            ]);

            $totalGross = 0;
            $totalNet = 0;
            $totalDed = 0;

            foreach ($dbStaff as $st) {
                $comp = $st->getEffectiveCompensationPolicy();
                $salaryMethod = $comp['salary_method'] ?? 'fixed_salary';

                $baseSalary = match ($salaryMethod) {
                    'commission_only' => 0.00,
                    default => (float) ($comp['basic_salary'] ?? 0.00),
                };

                $approvedComm = (float) $st->commissions->where('status', 'approved')->sum('total_commission');
                $comm = $approvedComm > 0 ? $approvedComm : (float) $st->commissions->where('status', '!=', 'cancelled')->sum('total_commission');

                if ($salaryMethod === 'fixed_salary' && empty($comp['commission_enabled'])) {
                    $comm = 0.00;
                }

                $allowance = (float) ($comp['monthly_allowance'] ?? 0.00);
                $overtime = 0.00;
                $gross = round($baseSalary + $comm + $allowance + $overtime, 2);

                $epfEmployee = ($comp['epf_eligible'] && $baseSalary > 0) ? round($baseSalary * 0.08, 2) : 0.00;
                $epfEmployer = ($comp['epf_eligible'] && $baseSalary > 0) ? round($baseSalary * 0.12, 2) : 0.00;
                $etfEmployer = ($comp['etf_eligible'] && $baseSalary > 0) ? round($baseSalary * 0.03, 2) : 0.00;

                $totalDeductions = round($standardDeductionBase + $epfEmployee, 2);
                $net = round(max(0.00, $gross - $totalDeductions), 2);

                PayrollItem::create([
                    'payroll_run_id' => $run->id,
                    'staff_id' => $st->id,
                    'job_position_name' => $comp['job_position_name'],
                    'salary_method' => $salaryMethod,
                    'base_salary' => $baseSalary,
                    'commission_amount' => $comm,
                    'allowances' => $allowance,
                    'overtime_amount' => $overtime,
                    'gross_salary' => $gross,
                    'bonuses' => $allowance,
                    'deductions' => $totalDeductions,
                    'epf_employee_amount' => $epfEmployee,
                    'epf_employer_amount' => $epfEmployer,
                    'etf_employer_amount' => $etfEmployer,
                    'net_salary' => $net,
                    'status' => 'finalized',
                    'notes' => "Calculated via {$comp['source']} for {$comp['job_position_name']}",
                ]);

                Commission::where('staff_id', $st->id)->whereIn('status', ['approved', 'pending'])->update([
                    'status' => 'paid',
                    'paid_at' => now(),
                ]);

                $totalGross += $gross;
                $totalNet += $net;
                $totalDed += $totalDeductions;
            }

            $run->update([
                'total_gross' => $totalGross,
                'total_net' => $totalNet,
                'total_deductions' => $totalDed,
            ]);

            AuditService::log(
                action: 'payroll_executed',
                entityType: 'PayrollRun',
                entityId: $run->id,
                oldValues: null,
                newValues: ['total_net' => $totalNet, 'total_gross' => $totalGross, 'staff_count' => $dbStaff->count()],
                tenantId: $tenantId,
                userId: auth()->id()
            );
        });

        return back()->with('success', 'Payroll batch run finalized and settled successfully.');
    }

    public function approvePayroll(Request $request)
    {
        $ctx = $this->getContext($request);
        $tenantId = $ctx['currentTenant']['id'];

        $runId = $request->input('payroll_run_id');
        $run = PayrollRun::where('tenant_id', $tenantId)->findOrFail($runId);

        $run->update([
            'status' => 'approved',
            'processed_at' => now(),
            'processed_by' => auth()->id() ?? 1,
        ]);

        // Auto-post to central financial engine (Accrue Salary Expense + EPF/ETF Liabilities)
        $this->postingService->postPayrollApproval($run);

        return back()->with('success', "Payroll batch for period {$run->period_start?->format('M d')} - {$run->period_end?->format('M d')} marked as Approved and posted to financial ledger.");
    }

    public function refunds(Request $request)
    {
        $ctx = $this->getContext($request);
        $tenantId = $ctx['currentTenant']['id'];

        $financeSettings = $this->financeService->getSettings($tenantId);

        $dbRefunds = Refund::where('tenant_id', $tenantId)
            ->with(['sale.customer', 'payment', 'processor'])
            ->latest('refund_date')
            ->get();

        $refunds = $dbRefunds->map(function ($r) {
            return [
                'id' => $r->id,
                'refund_no' => 'REF-' . str_pad($r->id, 5, '0', STR_PAD_LEFT),
                'invoice_no' => $r->sale?->invoice_number ?? 'INV-N/A',
                'customer' => $r->sale?->customer?->full_name ?? 'Walk-in Guest',
                'amount' => (float) $r->amount,
                'reason' => $r->reason ?? 'Customer return / adjustment',
                'payment_method' => $r->payment?->payment_method ?? 'Original Tender',
                'processed_by' => $r->processor?->name ?? 'Front Desk',
                'status' => 'Completed',
                'date' => $r->refund_date?->format('Y-m-d') ?? now()->format('Y-m-d'),
            ];
        })->toArray();

        $totalRefundAmount = collect($refunds)->sum('amount');
        $recentSales = Sale::where('tenant_id', $tenantId)
            ->whereIn('payment_status', ['paid', 'partially_refunded'])
            ->with(['customer', 'payments'])
            ->latest()
            ->limit(50)
            ->get();

        return view('finance.refunds', array_merge($ctx, compact('refunds', 'financeSettings', 'totalRefundAmount', 'recentSales')));
    }

    public function storeRefund(Request $request)
    {
        $ctx = $this->getContext($request);
        $tenantId = $ctx['currentTenant']['id'];
        $financeSettings = $this->financeService->getSettings($tenantId);

        $validated = $request->validate([
            'invoice_number' => ['required', 'string'],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'payment_method' => ['required', 'string'],
            'reason' => ['required', 'string', 'max:500'],
        ]);

        $sale = Sale::where('tenant_id', $tenantId)
            ->where('invoice_number', trim($validated['invoice_number']))
            ->with(['payments', 'refunds', 'commissions'])
            ->first();

        if (!$sale) {
            return back()->with('error', "Invoice '{$validated['invoice_number']}' not found for this salon.");
        }

        $totalPaid = (float) $sale->payments->sum('amount');
        $alreadyRefunded = (float) $sale->refunds->sum('amount');
        $eligibleRefund = max(0.0, $totalPaid - $alreadyRefunded);

        if ((float) $validated['amount'] > $eligibleRefund) {
            return back()->with('error', "Refund of \${$validated['amount']} exceeds maximum eligible balance of \${$eligibleRefund} on this invoice.");
        }

        DB::transaction(function () use ($tenantId, $sale, $validated, $alreadyRefunded, $financeSettings) {
            $payment = $sale->payments->first();

            $refund = Refund::create([
                'tenant_id' => $tenantId,
                'sale_id' => $sale->id,
                'payment_id' => $payment?->id,
                'amount' => $validated['amount'],
                'reason' => $validated['reason'],
                'processed_by' => auth()->id(),
                'refund_date' => now(),
            ]);

            $newTotalRefunded = $alreadyRefunded + (float) $validated['amount'];
            if ($newTotalRefunded >= (float) $sale->total_amount) {
                $sale->payment_status = 'refunded';
            } else {
                $sale->payment_status = 'partially_refunded';
            }
            $sale->save();

            // Commission Clawback adjustment if configured by company
            $clawbackPolicy = $financeSettings['refund_adjustment_policy'] ?? 'clawback_full';
            if ($clawbackPolicy !== 'no_clawback') {
                foreach ($sale->commissions as $comm) {
                    if ($comm->status !== 'paid') {
                        $comm->update(['status' => 'cancelled']);
                    }
                }
            }

            AuditService::log(
                action: 'refund_processed',
                entityType: 'Refund',
                entityId: $refund->id,
                oldValues: ['previous_refunded' => $alreadyRefunded],
                newValues: ['refund_amount' => $validated['amount'], 'status' => $sale->payment_status],
                tenantId: $tenantId,
                userId: auth()->id()
            );
        });

        return back()->with('success', "Refund of \${$validated['amount']} for invoice '{$sale->invoice_number}' recorded successfully.");
    }

    public function settings(Request $request, AdminController $adminController)
    {
        return $adminController->financeSettings($request, $this->financeService);
    }

    public function updateSettings(Request $request, AdminController $adminController)
    {
        return $adminController->updateFinanceSettings($request, $this->financeService);
    }

    /**
     * Unified Payments Registry (Module 4)
     */
    public function payments(Request $request)
    {
        $ctx = $this->getContext($request);
        $tenantId = $ctx['currentTenant']['id'];

        $this->postingService->ensureDefaultAccounts($tenantId);

        $baseQuery = Payment::where('tenant_id', $tenantId);

        $stats = [
            'total_received' => (float) (clone $baseQuery)->where('direction', 'IN')->sum('amount'),
            'count_in' => (int) (clone $baseQuery)->where('direction', 'IN')->count(),
            'total_paid' => (float) (clone $baseQuery)->where('direction', 'OUT')->sum('amount'),
            'count_out' => (int) (clone $baseQuery)->where('direction', 'OUT')->count(),
            'total_count' => (int) (clone $baseQuery)->count(),
        ];
        $stats['net_cash_flow'] = round($stats['total_received'] - $stats['total_paid'], 2);

        $paymentMethods = PaymentMethod::where('tenant_id', $tenantId)->where('is_active', true)->get();
        $accounts = FinanceAccount::where('tenant_id', $tenantId)->whereIn('type', ['ASSET'])->get();

        $payments = Payment::with(['account', 'branch', 'sale.customer', 'processor'])
            ->where('tenant_id', $tenantId)
            ->when($request->filled('direction'), fn($q) => $q->where('direction', $request->direction))
            ->when($request->filled('payment_method'), fn($q) => $q->where('payment_method', $request->payment_method))
            ->when($request->filled('account_id'), fn($q) => $q->where('finance_account_id', $request->integer('account_id')))
            ->when($request->filled('search'), function ($q) use ($request) {
                $term = trim($request->search);
                $q->where(function ($sq) use ($term) {
                    $sq->where('payment_number', 'like', "%{$term}%")
                        ->orWhere('payee_payer', 'like', "%{$term}%")
                        ->orWhere('transaction_reference', 'like', "%{$term}%")
                        ->orWhere('notes', 'like', "%{$term}%");
                });
            })
            ->orderByDesc('payment_date')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        return view('finance.payments', array_merge($ctx, compact('stats', 'paymentMethods', 'accounts', 'payments')));
    }

    /**
     * Supplier Bills / Payables (Module 6)
     */
    public function supplierBills(Request $request)
    {
        $ctx = $this->getContext($request);
        $tenantId = $ctx['currentTenant']['id'];

        $this->postingService->ensureDefaultAccounts($tenantId);

        $bills = SupplierBill::with(['supplier', 'purchaseOrder', 'branch'])
            ->where('tenant_id', $tenantId)
            ->orderByDesc('bill_date')
            ->orderByDesc('id')
            ->get();

        $outstandingPayables = (float) SupplierBill::where('tenant_id', $tenantId)
            ->whereIn('status', ['UNPAID', 'PARTIALLY_PAID'])
            ->sum('balance_amount');

        $unpaidCount = (int) SupplierBill::where('tenant_id', $tenantId)
            ->whereIn('status', ['UNPAID', 'PARTIALLY_PAID'])
            ->count();

        $settledAmount = (float) SupplierBill::where('tenant_id', $tenantId)->sum('amount_paid');
        $totalInvoiced = (float) SupplierBill::where('tenant_id', $tenantId)->sum('total_amount');

        $accounts = FinanceAccount::where('tenant_id', $tenantId)
            ->whereIn('type', ['ASSET'])
            ->whereIn('sub_type', ['CASH', 'BANK'])
            ->where('is_active', true)
            ->get();

        return view('finance.supplier_bills', array_merge($ctx, compact(
            'bills', 'outstandingPayables', 'unpaidCount', 'settledAmount', 'totalInvoiced', 'accounts'
        )));
    }

    /**
     * Settle Supplier Bill (Full or Partial Outgoing Payment)
     */
    public function paySupplierBill(Request $request, SupplierBill $bill)
    {
        $ctx = $this->getContext($request);
        $tenantId = $ctx['currentTenant']['id'];

        if ($bill->tenant_id !== $tenantId) {
            abort(403, 'Unauthorized supplier bill access.');
        }

        $validated = $request->validate([
            'amount' => ['required', 'numeric', 'min:0.01', "max:{$bill->balance_amount}"],
            'finance_account_id' => ['required', 'integer', 'exists:finance_accounts,id'],
            'payment_method' => ['required', 'string', 'max:50'],
            'payment_date' => ['required', 'date'],
            'transaction_reference' => ['nullable', 'string', 'max:255'],
        ]);

        $amount = (float) $validated['amount'];

        DB::transaction(function () use ($bill, $tenantId, $amount, $validated) {
            $bill = SupplierBill::where('id', $bill->id)->lockForUpdate()->firstOrFail();

            $newPaid = round((float) $bill->amount_paid + $amount, 2);
            $newBalance = max(0.00, round((float) $bill->total_amount - $newPaid, 2));
            $newStatus = ($newBalance <= 0) ? 'PAID' : 'PARTIALLY_PAID';

            $bill->update([
                'amount_paid' => $newPaid,
                'balance_amount' => $newBalance,
                'status' => $newStatus,
            ]);

            // Create Outgoing Payment
            $count = Payment::where('tenant_id', $tenantId)->count() + 1;
            $paymentNumber = 'PAY-SUP-' . date('Ymd') . '-' . str_pad($count, 4, '0', STR_PAD_LEFT);

            $payment = Payment::create([
                'tenant_id' => $tenantId,
                'branch_id' => $bill->branch_id,
                'payment_number' => $paymentNumber,
                'direction' => 'OUT',
                'finance_account_id' => $validated['finance_account_id'],
                'payment_method' => $validated['payment_method'],
                'amount' => $amount,
                'source_type' => 'SUPPLIER_BILL',
                'source_id' => $bill->id,
                'payee_payer' => $bill->supplier?->name ?? 'Supplier',
                'transaction_reference' => $validated['transaction_reference'] ?? null,
                'notes' => "Payment for Bill #{$bill->bill_number}",
                'status' => 'COMPLETED',
                'processed_by' => auth()->id(),
                'payment_date' => $validated['payment_date'],
            ]);

            // Post to central double-entry financial engine
            $this->postingService->postSupplierPayment($bill, $payment);
        });

        return back()->with('success', "Payment of Rs. " . number_format($amount, 2) . " disbursed for Bill #{$bill->bill_number} successfully.");
    }

    /**
     * Settle Unpaid Operating Expense Bill (Module 10)
     */
    public function payExpense(Request $request, Expense $expense)
    {
        $ctx = $this->getContext($request);
        $tenantId = $ctx['currentTenant']['id'];

        if ($expense->tenant_id !== $tenantId) {
            abort(403, 'Unauthorized expense access.');
        }

        $validated = $request->validate([
            'finance_account_id' => ['nullable', 'integer', 'exists:finance_accounts,id'],
            'payment_method' => ['required', 'string', 'max:50'],
            'payment_date' => ['required', 'date'],
        ]);

        $account = !empty($validated['finance_account_id'])
            ? FinanceAccount::where('tenant_id', $tenantId)->find($validated['finance_account_id'])
            : $this->postingService->getAccount($tenantId, '1010');

        DB::transaction(function () use ($expense, $tenantId, $account, $validated) {
            $expense->update(['status' => 'paid']);

            $payment = Payment::create([
                'tenant_id' => $tenantId,
                'branch_id' => $expense->branch_id,
                'payment_number' => 'PAY-EXP-' . str_pad($expense->id, 5, '0', STR_PAD_LEFT),
                'direction' => 'OUT',
                'finance_account_id' => $account->id,
                'payment_method' => $validated['payment_method'],
                'amount' => $expense->amount,
                'source_type' => 'EXPENSE',
                'source_id' => $expense->id,
                'payee_payer' => $expense->supplier?->name ?? 'Operational Vendor',
                'notes' => $expense->description,
                'status' => 'COMPLETED',
                'processed_by' => auth()->id(),
                'payment_date' => $validated['payment_date'],
            ]);

            $this->postingService->postExpensePayment($expense, $payment);
        });

        return back()->with('success', "Expense Bill #{$expense->id} paid and statement ledger updated successfully.");
    }

    /**
     * Disburse Approved Net Salaries (Module 7)
     */
    public function disbursePayroll(Request $request, PayrollRun $run)
    {
        $ctx = $this->getContext($request);
        $tenantId = $ctx['currentTenant']['id'];

        if ($run->tenant_id !== $tenantId) {
            abort(403, 'Unauthorized payroll access.');
        }

        $validated = $request->validate([
            'finance_account_id' => ['nullable', 'integer', 'exists:finance_accounts,id'],
            'payment_method' => ['required', 'string', 'max:50'],
            'payment_date' => ['required', 'date'],
            'transaction_reference' => ['nullable', 'string', 'max:255'],
        ]);

        DB::transaction(function () use ($run, $validated) {
            $this->postingService->postPayrollDisbursement($run, [
                'finance_account_id' => $validated['finance_account_id'] ?? null,
                'payment_method' => $validated['payment_method'],
                'amount' => (float) $run->total_net,
                'payment_date' => $validated['payment_date'],
                'transaction_reference' => $validated['transaction_reference'] ?? null,
                'user_id' => auth()->id(),
            ]);

            $run->update(['status' => 'paid']);
        });

        return back()->with('success', "Net staff salaries of Rs. " . number_format($run->total_net, 2) . " disbursed and statement updated successfully.");
    }

    /**
     * Stream Expense Receipt File Privately & Securely
     */
    public function downloadReceipt(Request $request, Expense $expense)
    {
        $ctx = $this->getContext($request);
        $tenantId = $ctx['currentTenant']['id'];

        if ($expense->tenant_id !== $tenantId) {
            abort(403, 'Unauthorized receipt access.');
        }

        if (!$expense->receipt_path || !Storage::disk('local')->exists($expense->receipt_path)) {
            abort(404, 'Receipt file not found.');
        }

        return Storage::disk('local')->response($expense->receipt_path);
    }
}

