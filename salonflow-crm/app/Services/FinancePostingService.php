<?php

namespace App\Services;

use App\Models\BankTransfer;
use App\Models\Expense;
use App\Models\FinanceAccount;
use App\Models\FinancialJournal;
use App\Models\FinancialJournalLine;
use App\Models\Income;
use App\Models\IncomeCategory;
use App\Models\Payment;
use App\Models\PaymentMethod;
use App\Models\PayrollRun;
use App\Models\RentalTransaction;
use App\Models\Sale;
use App\Models\SupplierBill;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class FinancePostingService
{
    /**
     * Ensure standard Chart of Accounts exists for a tenant.
     */
    public function ensureDefaultAccounts(int $tenantId, ?int $branchId = null): array
    {
        $standardAccounts = [
            // Assets
            ['code' => '1010', 'name' => 'Cash Drawer', 'type' => 'ASSET', 'sub_type' => 'CASH'],
            ['code' => '1020', 'name' => 'Commercial Bank Account', 'type' => 'ASSET', 'sub_type' => 'BANK'],
            ['code' => '1030', 'name' => 'Card Clearing / Settlement', 'type' => 'ASSET', 'sub_type' => 'CLEARING'],
            ['code' => '1050', 'name' => 'Inventory Asset', 'type' => 'ASSET', 'sub_type' => 'INVENTORY'],
            ['code' => '1200', 'name' => 'Accounts Receivable', 'type' => 'ASSET', 'sub_type' => 'RECEIVABLE'],

            // Liabilities
            ['code' => '2010', 'name' => 'Accounts Payable (Suppliers)', 'type' => 'LIABILITY', 'sub_type' => 'PAYABLE'],
            ['code' => '2020', 'name' => 'EPF Payable (Statutory)', 'type' => 'LIABILITY', 'sub_type' => 'STATUTORY'],
            ['code' => '2021', 'name' => 'ETF Payable (Statutory)', 'type' => 'LIABILITY', 'sub_type' => 'STATUTORY'],
            ['code' => '2030', 'name' => 'Staff Net Salary Payable', 'type' => 'LIABILITY', 'sub_type' => 'PAYABLE'],
            ['code' => '2040', 'name' => 'Customer Rental Deposit Liability', 'type' => 'LIABILITY', 'sub_type' => 'DEPOSIT'],
            ['code' => '2050', 'name' => 'Tax / VAT Payable', 'type' => 'LIABILITY', 'sub_type' => 'TAX'],

            // Revenue
            ['code' => '4010', 'name' => 'Salon Service Revenue', 'type' => 'REVENUE', 'sub_type' => 'SERVICE'],
            ['code' => '4020', 'name' => 'Retail Product Revenue', 'type' => 'REVENUE', 'sub_type' => 'PRODUCT'],
            ['code' => '4030', 'name' => 'Rental Fee Revenue', 'type' => 'REVENUE', 'sub_type' => 'RENTAL'],
            ['code' => '4040', 'name' => 'Direct / Miscellaneous Income', 'type' => 'REVENUE', 'sub_type' => 'OTHER'],

            // Expenses
            ['code' => '5010', 'name' => 'Cost of Goods Sold (COGS)', 'type' => 'EXPENSE', 'sub_type' => 'COGS'],
            ['code' => '6010', 'name' => 'Staff Salaries & Wages Expense', 'type' => 'EXPENSE', 'sub_type' => 'PAYROLL'],
            ['code' => '6020', 'name' => 'Employer EPF/ETF Expense', 'type' => 'EXPENSE', 'sub_type' => 'PAYROLL'],
            ['code' => '6030', 'name' => 'Operating & Consumable Expenses', 'type' => 'EXPENSE', 'sub_type' => 'OPERATING'],
            ['code' => '6040', 'name' => 'Rent & Utilities Expense', 'type' => 'EXPENSE', 'sub_type' => 'UTILITIES'],
        ];

        $accountMap = [];
        foreach ($standardAccounts as $def) {
            $account = FinanceAccount::firstOrCreate(
                ['tenant_id' => $tenantId, 'code' => $def['code']],
                [
                    'branch_id' => $branchId,
                    'name' => $def['name'],
                    'type' => $def['type'],
                    'sub_type' => $def['sub_type'],
                    'currency' => 'LKR',
                    'opening_balance' => 0.00,
                    'current_balance' => 0.00,
                    'is_system' => true,
                    'is_active' => true,
                ]
            );
            $accountMap[$def['code']] = $account;
        }

        $this->ensureDefaultPaymentMethods($tenantId, $accountMap);
        $this->ensureDefaultIncomeCategories($tenantId);

        return $accountMap;
    }

    /**
     * Ensure default payment methods exist for a tenant.
     */
    public function ensureDefaultPaymentMethods(int $tenantId, array $accounts = []): void
    {
        $cashAccId = $accounts['1010']->id ?? FinanceAccount::where('tenant_id', $tenantId)->where('code', '1010')->value('id');
        $bankAccId = $accounts['1020']->id ?? FinanceAccount::where('tenant_id', $tenantId)->where('code', '1020')->value('id');
        $cardAccId = $accounts['1030']->id ?? FinanceAccount::where('tenant_id', $tenantId)->where('code', '1030')->value('id');

        $methods = [
            ['name' => 'Cash', 'code' => 'CASH', 'allowed_in_pos' => true, 'requires_reference' => false, 'default_account_id' => $cashAccId],
            ['name' => 'Card', 'code' => 'CARD', 'allowed_in_pos' => true, 'requires_reference' => true, 'default_account_id' => $cardAccId],
            ['name' => 'Bank Transfer', 'code' => 'BANK_TRANSFER', 'allowed_in_pos' => false, 'requires_reference' => true, 'default_account_id' => $bankAccId],
            ['name' => 'Cheque', 'code' => 'CHEQUE', 'allowed_in_pos' => false, 'requires_reference' => true, 'default_account_id' => $bankAccId],
        ];

        foreach ($methods as $m) {
            PaymentMethod::firstOrCreate(
                ['tenant_id' => $tenantId, 'code' => $m['code']],
                [
                    'name' => $m['name'],
                    'is_active' => true,
                    'is_system' => true,
                    'requires_reference' => $m['requires_reference'],
                    'allowed_in_pos' => $m['allowed_in_pos'],
                    'default_account_id' => $m['default_account_id'],
                ]
            );
        }
    }

    /**
     * Ensure default income categories exist.
     */
    public function ensureDefaultIncomeCategories(int $tenantId): void
    {
        $cats = [
            ['name' => 'Salon Services', 'code' => 'SERVICE', 'is_system' => true],
            ['name' => 'Retail Products', 'code' => 'RETAIL', 'is_system' => true],
            ['name' => 'Rental Income', 'code' => 'RENTAL', 'is_system' => true],
            ['name' => 'Direct / Miscellaneous Income', 'code' => 'DIRECT', 'is_system' => false],
        ];

        foreach ($cats as $c) {
            IncomeCategory::firstOrCreate(
                ['tenant_id' => $tenantId, 'name' => $c['name']],
                [
                    'code' => $c['code'],
                    'is_system' => $c['is_system'],
                    'status' => 'ACTIVE',
                ]
            );
        }
    }

    /**
     * Get account by code or throw exception.
     */
    public function getAccount(int $tenantId, string $code): FinanceAccount
    {
        $account = FinanceAccount::where('tenant_id', $tenantId)->where('code', $code)->first();
        if (!$account) {
            $this->ensureDefaultAccounts($tenantId);
            $account = FinanceAccount::where('tenant_id', $tenantId)->where('code', $code)->firstOrFail();
        }
        return $account;
    }

    /**
     * Authoritative double-entry posting method.
     * Guaranteed atomic, balanced, and idempotent.
     */
    public function postJournal(
        int $tenantId,
        ?int $branchId,
        string $sourceType,
        ?int $sourceId,
        string $sourceReference,
        string $description,
        string $date,
        array $lines,
        ?int $userId = null
    ): FinancialJournal {
        // 1. Idempotency Check: Return existing journal if already posted
        $existing = FinancialJournal::where('tenant_id', $tenantId)
            ->where('source_reference', $sourceReference)
            ->with('lines')
            ->first();

        if ($existing) {
            return $existing;
        }

        // 2. Mathematical Validation: Sum of Debits MUST equal Sum of Credits
        $totalDebit = 0.00;
        $totalCredit = 0.00;

        foreach ($lines as $line) {
            $amount = round((float) $line['amount'], 2);
            if ($amount <= 0) {
                continue;
            }
            if ($line['entry_type'] === 'DEBIT') {
                $totalDebit += $amount;
            } elseif ($line['entry_type'] === 'CREDIT') {
                $totalCredit += $amount;
            } else {
                throw new InvalidArgumentException("Invalid entry_type: {$line['entry_type']}");
            }
        }

        $totalDebit = round($totalDebit, 2);
        $totalCredit = round($totalCredit, 2);

        if (abs($totalDebit - $totalCredit) > 0.01) {
            throw new InvalidArgumentException("Journal does not balance! Total Debits: {$totalDebit}, Total Credits: {$totalCredit}");
        }

        // 3. Atomic Execution
        return DB::transaction(function () use ($tenantId, $branchId, $sourceType, $sourceId, $sourceReference, $description, $date, $lines, $totalDebit, $userId) {
            $count = FinancialJournal::where('tenant_id', $tenantId)->count() + 1;
            $journalNumber = 'JRN-' . date('Ymd') . '-' . str_pad($count, 4, '0', STR_PAD_LEFT);

            $journal = FinancialJournal::create([
                'tenant_id' => $tenantId,
                'branch_id' => $branchId,
                'journal_number' => $journalNumber,
                'source_type' => $sourceType,
                'source_id' => $sourceId,
                'source_reference' => $sourceReference,
                'description' => $description,
                'transaction_date' => $date,
                'total_amount' => $totalDebit,
                'created_by' => $userId,
            ]);

            foreach ($lines as $line) {
                $amount = round((float) $line['amount'], 2);
                if ($amount <= 0) {
                    continue;
                }

                $accountId = is_object($line['account']) ? $line['account']->id : (int) $line['account'];

                FinancialJournalLine::create([
                    'journal_id' => $journal->id,
                    'account_id' => $accountId,
                    'entry_type' => $line['entry_type'],
                    'amount' => $amount,
                    'description' => $line['description'] ?? $description,
                ]);

                // Update account running balance atomically with row lock
                $account = FinanceAccount::where('id', $accountId)->lockForUpdate()->first();
                if ($account) {
                    $change = 0.00;
                    if (in_array($account->type, ['ASSET', 'EXPENSE'], true)) {
                        $change = ($line['entry_type'] === 'DEBIT') ? $amount : -$amount;
                    } else {
                        // LIABILITY, EQUITY, REVENUE
                        $change = ($line['entry_type'] === 'CREDIT') ? $amount : -$amount;
                    }
                    $account->current_balance = round((float) $account->current_balance + $change, 2);
                    $account->save();
                }
            }

            return $journal->load('lines.account');
        });
    }

    /**
     * Workflow: Post Completed POS Sale
     */
    public function postSale(Sale $sale, array $paymentData = []): ?FinancialJournal
    {
        $tenantId = $sale->tenant_id;
        $branchId = $sale->branch_id;
        $ref = 'POS-SALE-' . $sale->id;

        $paidAmount = (float) ($paymentData['paid_amount'] ?? $sale->paid_amount ?? 0.0);
        if ($paidAmount <= 0 && $sale->payment_status === 'unpaid') {
            return null;
        }

        $existing = FinancialJournal::where('tenant_id', $tenantId)->where('source_reference', $ref)->first();
        if ($existing) {
            return $existing;
        }

        $this->ensureDefaultAccounts($tenantId, $branchId);

        $method = $paymentData['payment_method'] ?? $sale->payment_method ?? 'Cash';
        $isCard = in_array(strtolower($method), ['card', 'credit_card', 'debit_card'], true);

        $settlementAccount = $isCard
            ? $this->getAccount($tenantId, '1030') // Card Clearing
            : $this->getAccount($tenantId, '1010'); // Cash Drawer

        $serviceRevAccount = $this->getAccount($tenantId, '4010');
        $productRevAccount = $this->getAccount($tenantId, '4020');
        $taxAccount = $this->getAccount($tenantId, '2050');
        $cogsAccount = $this->getAccount($tenantId, '5010');
        $inventoryAccount = $this->getAccount($tenantId, '1050');

        $totalAmount = (float) $sale->total_amount;
        $taxAmount = (float) $sale->tax_amount;
        $netSubtotal = max(0.00, $totalAmount - $taxAmount);

        // Separate service vs product revenue if items exist
        $serviceAmount = 0.00;
        $productAmount = 0.00;
        $totalCogs = 0.00;

        $items = $sale->items()->get();
        if ($items->isNotEmpty()) {
            foreach ($items as $item) {
                if ($item->item_type === 'product') {
                    $productAmount += (float) $item->subtotal;
                    // Product COGS estimate or tracked cost
                    $unitCost = (float) DB::table('products')->where('id', $item->item_id)->value('cost_price') ?: ((float) $item->unit_price * 0.50);
                    $totalCogs += ($unitCost * (float) $item->quantity);
                } else {
                    $serviceAmount += (float) $item->subtotal;
                }
            }
        } else {
            $serviceAmount = $netSubtotal;
        }

        $lines = [];
        // 1. Debit Cash Drawer or Card Clearing
        $lines[] = [
            'account' => $settlementAccount,
            'entry_type' => 'DEBIT',
            'amount' => $totalAmount,
            'description' => "POS Sale #{$sale->invoice_number} ({$method})",
        ];

        // 2. Credit Service Revenue
        if ($serviceAmount > 0) {
            $lines[] = [
                'account' => $serviceRevAccount,
                'entry_type' => 'CREDIT',
                'amount' => $serviceAmount,
                'description' => "Service revenue for Sale #{$sale->invoice_number}",
            ];
        }

        // 3. Credit Product Revenue
        if ($productAmount > 0) {
            $lines[] = [
                'account' => $productRevAccount,
                'entry_type' => 'CREDIT',
                'amount' => $productAmount,
                'description' => "Product retail revenue for Sale #{$sale->invoice_number}",
            ];
        }

        // 4. Credit Tax/VAT Payable
        if ($taxAmount > 0) {
            $lines[] = [
                'account' => $taxAccount,
                'entry_type' => 'CREDIT',
                'amount' => $taxAmount,
                'description' => "VAT collected on Sale #{$sale->invoice_number}",
            ];
        }

        // 5. Product COGS & Inventory Deduction
        if ($totalCogs > 0) {
            $lines[] = [
                'account' => $cogsAccount,
                'entry_type' => 'DEBIT',
                'amount' => $totalCogs,
                'description' => "COGS for retail items in Sale #{$sale->invoice_number}",
            ];
            $lines[] = [
                'account' => $inventoryAccount,
                'entry_type' => 'CREDIT',
                'amount' => $totalCogs,
                'description' => "Inventory asset reduction for Sale #{$sale->invoice_number}",
            ];
        }

        $journal = $this->postJournal(
            $tenantId,
            $branchId,
            'POS_SALE',
            $sale->id,
            $ref,
            "Completed POS Sale #{$sale->invoice_number}",
            Carbon::parse($sale->sale_date)->toDateString(),
            $lines,
            $sale->cashier_id
        );

        // Ensure 1 authoritative payment record is saved
        $existingPayment = Payment::where('tenant_id', $tenantId)
            ->where('source_type', 'SALE')
            ->where('source_id', $sale->id)
            ->first();

        if (!$existingPayment) {
            $pNumber = 'PAY-' . date('Ymd') . '-' . str_pad($sale->id, 4, '0', STR_PAD_LEFT);
            Payment::create([
                'tenant_id' => $tenantId,
                'branch_id' => $branchId,
                'payment_number' => $pNumber,
                'direction' => 'IN',
                'sale_id' => $sale->id,
                'finance_account_id' => $settlementAccount->id,
                'payment_method' => $method,
                'amount' => $totalAmount,
                'source_type' => 'SALE',
                'source_id' => $sale->id,
                'payee_payer' => $sale->customer?->full_name ?? 'Walk-in Guest',
                'transaction_reference' => $paymentData['transaction_reference'] ?? null,
                'notes' => $paymentData['notes'] ?? 'POS Checkout Settlement',
                'status' => 'COMPLETED',
                'processed_by' => $sale->cashier_id,
                'payment_date' => $sale->sale_date ?? now(),
            ]);
        }

        return $journal;
    }

    /**
     * Workflow: Post Supplier Bill (Accrual Stage: Debit Inventory, Credit Accounts Payable)
     */
    public function postSupplierBill(SupplierBill $bill): FinancialJournal
    {
        $tenantId = $bill->tenant_id;
        $branchId = $bill->branch_id;
        $ref = 'SUPPLIER-BILL-' . $bill->id;

        $this->ensureDefaultAccounts($tenantId, $branchId);

        $inventoryAccount = $this->getAccount($tenantId, '1050');
        $apAccount = $this->getAccount($tenantId, '2010');

        $lines = [
            [
                'account' => $inventoryAccount,
                'entry_type' => 'DEBIT',
                'amount' => (float) $bill->total_amount,
                'description' => "Inventory capitalized from Supplier Bill #{$bill->bill_number}",
            ],
            [
                'account' => $apAccount,
                'entry_type' => 'CREDIT',
                'amount' => (float) $bill->total_amount,
                'description' => "Supplier Payable accrued for Bill #{$bill->bill_number}",
            ],
        ];

        return $this->postJournal(
            $tenantId,
            $branchId,
            'SUPPLIER_BILL',
            $bill->id,
            $ref,
            "Supplier Bill #{$bill->bill_number} ({$bill->supplier?->name})",
            Carbon::parse($bill->bill_date)->toDateString(),
            $lines,
            $bill->created_by
        );
    }

    /**
     * Workflow: Settle Supplier Bill (Payment Stage: Debit Accounts Payable, Credit Bank/Cash)
     */
    public function postSupplierPayment(SupplierBill $bill, Payment|float $paymentOrAmount, array $paymentData = []): FinancialJournal
    {
        $tenantId = $bill->tenant_id;
        $branchId = $bill->branch_id;

        if ($paymentOrAmount instanceof Payment) {
            $payment = $paymentOrAmount;
        } else {
            $amount = (float) $paymentOrAmount;
            $newPaid = round((float) $bill->amount_paid + $amount, 2);
            $newBalance = max(0.00, round((float) $bill->total_amount - $newPaid, 2));
            $newStatus = ($newBalance <= 0) ? 'PAID' : 'PARTIALLY_PAID';

            $bill->update([
                'amount_paid' => $newPaid,
                'balance_amount' => $newBalance,
                'status' => $newStatus,
            ]);

            $settleAcc = !empty($paymentData['finance_account_id'])
                ? FinanceAccount::find($paymentData['finance_account_id'])
                : $this->getAccount($tenantId, '1020');

            $count = Payment::where('tenant_id', $tenantId)->count() + 1;
            $payment = Payment::create([
                'tenant_id' => $tenantId,
                'branch_id' => $branchId,
                'payment_number' => 'PAY-SUP-' . date('Ymd') . '-' . str_pad($count, 4, '0', STR_PAD_LEFT),
                'direction' => 'OUT',
                'finance_account_id' => $settleAcc->id,
                'payment_method' => $paymentData['payment_method'] ?? 'Bank Transfer',
                'amount' => $amount,
                'source_type' => 'SUPPLIER_BILL',
                'source_id' => $bill->id,
                'payee_payer' => $bill->supplier?->name ?? 'Supplier',
                'transaction_reference' => $paymentData['reference'] ?? null,
                'notes' => $paymentData['notes'] ?? "Payment for Bill #{$bill->bill_number}",
                'status' => 'COMPLETED',
                'processed_by' => $paymentData['user_id'] ?? auth()->id(),
                'payment_date' => $paymentData['payment_date'] ?? now(),
            ]);
        }

        $ref = 'SUPPLIER-PAYMENT-' . $payment->id;

        $this->ensureDefaultAccounts($tenantId, $branchId);

        $apAccount = $this->getAccount($tenantId, '2010');
        $settleAccount = $payment->finance_account_id
            ? FinanceAccount::find($payment->finance_account_id)
            : $this->getAccount($tenantId, '1020'); // Default to Bank

        $lines = [
            [
                'account' => $apAccount,
                'entry_type' => 'DEBIT',
                'amount' => (float) $payment->amount,
                'description' => "Clear Accounts Payable for Bill #{$bill->bill_number}",
            ],
            [
                'account' => $settleAccount,
                'entry_type' => 'CREDIT',
                'amount' => (float) $payment->amount,
                'description' => "Payment outflow from {$settleAccount->name} for Bill #{$bill->bill_number}",
            ],
        ];

        return $this->postJournal(
            $tenantId,
            $branchId,
            'SUPPLIER_PAYMENT',
            $payment->id,
            $ref,
            "Supplier Payment #{$payment->payment_number} for Bill #{$bill->bill_number}",
            Carbon::parse($payment->payment_date)->toDateString(),
            $lines,
            $payment->processed_by
        );
    }

    /**
     * Workflow: Approve Monthly Payroll Run (Accrual Stage: Recognize Salaries & EPF/ETF Liabilities)
     */
    public function postPayrollApproval(PayrollRun $run): FinancialJournal
    {
        $tenantId = $run->tenant_id;
        $ref = 'PAYROLL-RUN-' . $run->id;

        $this->ensureDefaultAccounts($tenantId);

        $salaryExpAccount = $this->getAccount($tenantId, '6010');
        $epfExpAccount = $this->getAccount($tenantId, '6020');
        $salaryPayableAccount = $this->getAccount($tenantId, '2030');
        $epfPayableAccount = $this->getAccount($tenantId, '2020');
        $etfPayableAccount = $this->getAccount($tenantId, '2021');

        // Sum items for this payroll run
        $items = $run->items()->get();
        $totalGross = (float) $run->total_gross;
        $totalNet = (float) $run->total_net;
        $totalEpfEmployee = (float) $items->sum('epf_employee_amount');
        $totalEpfEmployer = (float) $items->sum('epf_employer_amount');
        $totalEtfEmployer = (float) $items->sum('etf_employer_amount');

        $totalEmployerStatutory = $totalEpfEmployer + $totalEtfEmployer;
        $totalEpfRemittanceLiability = $totalEpfEmployee + $totalEpfEmployer; // 8% + 12% = 20%

        $lines = [
            // Debits (Expenses in P&L)
            [
                'account' => $salaryExpAccount,
                'entry_type' => 'DEBIT',
                'amount' => $totalGross,
                'description' => "Staff Gross Salary expense for period {$run->period_start} to {$run->period_end}",
            ],
            [
                'account' => $epfExpAccount,
                'entry_type' => 'DEBIT',
                'amount' => $totalEmployerStatutory,
                'description' => "Employer EPF (12%) & ETF (3%) statutory expense",
            ],

            // Credits (Liabilities on Balance Sheet)
            [
                'account' => $salaryPayableAccount,
                'entry_type' => 'CREDIT',
                'amount' => $totalNet,
                'description' => "Net staff salaries payable",
            ],
            [
                'account' => $epfPayableAccount,
                'entry_type' => 'CREDIT',
                'amount' => $totalEpfRemittanceLiability,
                'description' => "Total EPF liability (20%) due to CBSL",
            ],
            [
                'account' => $etfPayableAccount,
                'entry_type' => 'CREDIT',
                'amount' => $totalEtfEmployer,
                'description' => "ETF liability (3%) due to CBSL",
            ],
        ];

        $otherDeductions = round($totalGross - ($totalNet + $totalEpfEmployee), 2);
        if ($otherDeductions > 0.009) {
            $otherDeductionsAccount = $this->getAccount($tenantId, '2010');
            $lines[] = [
                'account' => $otherDeductionsAccount,
                'entry_type' => 'CREDIT',
                'amount' => $otherDeductions,
                'description' => "Other payroll deductions / advance recovery",
            ];
        }

        return $this->postJournal(
            $tenantId,
            null,
            'PAYROLL_RUN',
            $run->id,
            $ref,
            "Payroll Run approval for period {$run->period_start} to {$run->period_end}",
            Carbon::parse($run->period_end)->toDateString(),
            $lines,
            $run->processed_by
        );
    }

    /**
     * Workflow: Disburse Employee Net Salaries (Payment Stage: Debit Salary Payable, Credit Bank)
     */
    public function postPayrollDisbursement(PayrollRun $run, array $payoutData): FinancialJournal
    {
        $tenantId = $run->tenant_id;
        $ref = 'PAYROLL-DISBURSE-' . $run->id;

        $this->ensureDefaultAccounts($tenantId);

        $salaryPayableAccount = $this->getAccount($tenantId, '2030');
        $bankAccount = !empty($payoutData['finance_account_id'])
            ? FinanceAccount::find($payoutData['finance_account_id'])
            : $this->getAccount($tenantId, '1020');

        $amount = (float) ($payoutData['amount'] ?? $run->total_net);

        $lines = [
            [
                'account' => $salaryPayableAccount,
                'entry_type' => 'DEBIT',
                'amount' => $amount,
                'description' => "Disburse net salaries payable for Payroll Run #{$run->id}",
            ],
            [
                'account' => $bankAccount,
                'entry_type' => 'CREDIT',
                'amount' => $amount,
                'description' => "Bank salary transfer from {$bankAccount->name}",
            ],
        ];

        $journal = $this->postJournal(
            $tenantId,
            null,
            'PAYROLL_DISBURSEMENT',
            $run->id,
            $ref,
            "Net salary disbursement for Payroll Run #{$run->id}",
            $payoutData['payment_date'] ?? now()->toDateString(),
            $lines,
            $payoutData['user_id'] ?? auth()->id()
        );

        // Record outgoing payment record
        Payment::create([
            'tenant_id' => $tenantId,
            'payment_number' => 'PAY-SALARY-' . $run->id,
            'direction' => 'OUT',
            'finance_account_id' => $bankAccount->id,
            'payment_method' => $payoutData['payment_method'] ?? 'Bank Transfer',
            'amount' => $amount,
            'source_type' => 'PAYROLL_RUN',
            'source_id' => $run->id,
            'payee_payer' => 'All Salaried Staff',
            'transaction_reference' => $payoutData['transaction_reference'] ?? ('SALARY-RUN-' . $run->id),
            'notes' => 'Net salary disbursement',
            'status' => 'COMPLETED',
            'processed_by' => $payoutData['user_id'] ?? auth()->id(),
            'payment_date' => $payoutData['payment_date'] ?? now(),
        ]);

        return $journal;
    }

    /**
     * Workflow: Record & Pay General Expense (e.g. Electricity, Maintenance)
     * Supports both UNPAID accrual (Debit Expense, Credit AP) and PAID settlement (Credit Cash/Bank).
     */
    public function postExpensePayment(Expense $expense, Payment|array|null $paymentOrOptions = null): FinancialJournal
    {
        $tenantId = $expense->tenant_id;
        $branchId = $expense->branch_id;

        $this->ensureDefaultAccounts($tenantId, $branchId);

        $catName = strtolower($expense->category?->name ?? $expense->title ?? '');
        $isUtility = str_contains($catName, 'rent') || str_contains($catName, 'utility') || str_contains($catName, 'electric');
        $expenseAccount = $isUtility
            ? $this->getAccount($tenantId, '6040') // Rent & Utilities
            : $this->getAccount($tenantId, '6030'); // Operating Expenses

        $netAmount = (float) ($expense->net_amount ?: $expense->amount);
        $vatAmount = (float) ($expense->vat_amount ?: 0.00);
        $totalAmount = (float) $expense->amount;

        // If UNPAID: Accrue expense to Accounts Payable (Zero Cash Movement)
        if (in_array(strtolower($expense->status), ['unpaid', 'pending', 'draft'], true)) {
            $ref = 'EXPENSE-ACCRUAL-' . $expense->id;
            $apAccount = $this->getAccount($tenantId, '2010');

            $lines = [];
            $lines[] = [
                'account' => $expenseAccount,
                'entry_type' => 'DEBIT',
                'amount' => $netAmount,
                'description' => "Accrued Expense: {$expense->title}",
            ];

            if ($vatAmount > 0) {
                $vatAccount = $this->getAccount($tenantId, '2050');
                $lines[] = [
                    'account' => $vatAccount,
                    'entry_type' => 'DEBIT',
                    'amount' => $vatAmount,
                    'description' => "Input VAT for Expense #{$expense->id}",
                ];
            }

            $lines[] = [
                'account' => $apAccount,
                'entry_type' => 'CREDIT',
                'amount' => $totalAmount,
                'description' => "Payable accrued for Expense #{$expense->id}",
            ];

            return $this->postJournal(
                $tenantId,
                $branchId,
                'EXPENSE_ACCRUAL',
                $expense->id,
                $ref,
                "Accrued Expense: {$expense->title}",
                Carbon::parse($expense->expense_date)->toDateString(),
                $lines,
                $expense->created_by
            );
        }

        // If PAID: Settlement stage
        $payment = null;
        if ($paymentOrOptions instanceof Payment) {
            $payment = $paymentOrOptions;
        } else {
            $options = is_array($paymentOrOptions) ? $paymentOrOptions : [];
            $method = $expense->payment_method ?: ($options['payment_method'] ?? 'Bank Transfer');
            $isBank = in_array(strtolower($method), ['bank transfer', 'bank', 'cheque'], true);
            $isCard = in_array(strtolower($method), ['card', 'credit card'], true);

            $settleAcc = $isCard
                ? $this->getAccount($tenantId, '1030')
                : ($isBank ? $this->getAccount($tenantId, '1020') : $this->getAccount($tenantId, '1010'));

            $count = Payment::where('tenant_id', $tenantId)->count() + 1;
            $payment = Payment::create([
                'tenant_id' => $tenantId,
                'branch_id' => $branchId,
                'payment_number' => 'PAY-EXP-' . str_pad($count, 5, '0', STR_PAD_LEFT),
                'direction' => 'OUT',
                'finance_account_id' => $settleAcc->id,
                'payment_method' => $method,
                'amount' => $totalAmount,
                'source_type' => 'EXPENSE',
                'source_id' => $expense->id,
                'payee_payer' => 'Operational Vendor',
                'transaction_reference' => $expense->reference ?? ($options['reference'] ?? null),
                'notes' => $expense->description ?? $expense->title,
                'status' => 'COMPLETED',
                'processed_by' => $expense->approved_by ?: $expense->created_by,
                'payment_date' => $expense->expense_date ?? now(),
            ]);
        }

        $ref = 'EXPENSE-PAYMENT-' . $expense->id . '-' . $payment->id;
        $settleAccount = $payment->finance_account_id
            ? FinanceAccount::find($payment->finance_account_id)
            : $this->getAccount($tenantId, '1020');

        $options = is_array($paymentOrOptions) ? $paymentOrOptions : [];
        $liabilityAccountCode = $options['liability_account_code'] ?? null;

        $debitAccount = $liabilityAccountCode
            ? $this->getAccount($tenantId, $liabilityAccountCode)
            : $expenseAccount;

        $lines = [];
        $lines[] = [
            'account' => $debitAccount,
            'entry_type' => 'DEBIT',
            'amount' => $netAmount,
            'description' => "Expense: {$expense->title} ({$expense->description})",
        ];

        if ($vatAmount > 0) {
            $vatAccount = $this->getAccount($tenantId, '2050');
            $lines[] = [
                'account' => $vatAccount,
                'entry_type' => 'DEBIT',
                'amount' => $vatAmount,
                'description' => "Input VAT for Expense #{$expense->id}",
            ];
        }

        $lines[] = [
            'account' => $settleAccount,
            'entry_type' => 'CREDIT',
            'amount' => $totalAmount,
            'description' => "Payment outflow from {$settleAccount->name} for Expense #{$expense->id}",
        ];

        return $this->postJournal(
            $tenantId,
            $branchId,
            'EXPENSE_PAYMENT',
            $expense->id,
            $ref,
            "Expense Payment: {$expense->title}",
            Carbon::parse($expense->expense_date)->toDateString(),
            $lines,
            $expense->approved_by ?: $expense->created_by
        );
    }

    /**
     * Workflow: Inter-Account Transfer (e.g. Bank to Cash Drawer)
     * Balances move between accounts with ZERO revenue or expense impact.
     */
    public function postBankTransfer(BankTransfer $transfer): FinancialJournal
    {
        $tenantId = $transfer->tenant_id;
        $ref = 'BANK-TRANSFER-' . $transfer->id;

        $lines = [
            [
                'account' => $transfer->to_account_id,
                'entry_type' => 'DEBIT',
                'amount' => (float) $transfer->amount,
                'description' => "Funds received into {$transfer->toAccount?->name}",
            ],
            [
                'account' => $transfer->from_account_id,
                'entry_type' => 'CREDIT',
                'amount' => (float) $transfer->amount,
                'description' => "Funds transferred out from {$transfer->fromAccount?->name}",
            ],
        ];

        $journal = $this->postJournal(
            $tenantId,
            null,
            'BANK_TRANSFER',
            $transfer->id,
            $ref,
            "Inter-Account Transfer #{$transfer->transfer_number}",
            Carbon::parse($transfer->transfer_date)->toDateString(),
            $lines,
            $transfer->created_by
        );

        // Outgoing payment record from source account
        Payment::create([
            'tenant_id' => $tenantId,
            'payment_number' => 'PAY-TRF-OUT-' . $transfer->id,
            'direction' => 'OUT',
            'finance_account_id' => $transfer->from_account_id,
            'payment_method' => 'Bank Transfer',
            'amount' => $transfer->amount,
            'source_type' => 'BANK_TRANSFER',
            'source_id' => $transfer->id,
            'payee_payer' => $transfer->toAccount?->name ?? 'Internal Account',
            'transaction_reference' => $transfer->reference,
            'notes' => 'Inter-account transfer debit',
            'status' => 'COMPLETED',
            'processed_by' => $transfer->created_by,
            'payment_date' => $transfer->transfer_date,
        ]);

        // Incoming payment record into destination account
        Payment::create([
            'tenant_id' => $tenantId,
            'payment_number' => 'PAY-TRF-IN-' . $transfer->id,
            'direction' => 'IN',
            'finance_account_id' => $transfer->to_account_id,
            'payment_method' => 'Bank Transfer',
            'amount' => $transfer->amount,
            'source_type' => 'BANK_TRANSFER',
            'source_id' => $transfer->id,
            'payee_payer' => $transfer->fromAccount?->name ?? 'Internal Account',
            'transaction_reference' => $transfer->reference,
            'notes' => 'Inter-account transfer credit',
            'status' => 'COMPLETED',
            'processed_by' => $transfer->created_by,
            'payment_date' => $transfer->transfer_date,
        ]);

        return $journal;
    }

    /**
     * Workflow: Rental Checkout (Fee recognized as Revenue, Deposit recognized as Liability)
     */
    public function postRentalCheckout(RentalTransaction $rental, array $paymentData): FinancialJournal
    {
        $tenantId = $rental->tenant_id;
        $branchId = $rental->branch_id;
        $ref = 'RENTAL-CHECKOUT-' . $rental->id;

        $this->ensureDefaultAccounts($tenantId, $branchId);

        $settleAccount = !empty($paymentData['finance_account_id'])
            ? FinanceAccount::find($paymentData['finance_account_id'])
            : $this->getAccount($tenantId, '1010'); // Cash

        $rentalRevAccount = $this->getAccount($tenantId, '4030'); // Rental Revenue
        $depositLiabilityAccount = $this->getAccount($tenantId, '2040'); // Rental Deposit Liability

        $dailyRate = (float) $rental->daily_rate;
        $days = (int) $rental->total_days;
        $rentalFee = round($dailyRate * $days, 2);
        $depositAmount = (float) $rental->deposit_amount;
        $totalCollected = round($rentalFee + $depositAmount, 2);

        $lines = [
            [
                'account' => $settleAccount,
                'entry_type' => 'DEBIT',
                'amount' => $totalCollected,
                'description' => "Total money collected for Rental #{$rental->rental_number}",
            ],
            [
                'account' => $rentalRevAccount,
                'entry_type' => 'CREDIT',
                'amount' => $rentalFee,
                'description' => "Earned rental fee for Rental #{$rental->rental_number}",
            ],
            [
                'account' => $depositLiabilityAccount,
                'entry_type' => 'CREDIT',
                'amount' => $depositAmount,
                'description' => "Refundable customer deposit held for Rental #{$rental->rental_number}",
            ],
        ];

        $journal = $this->postJournal(
            $tenantId,
            $branchId,
            'RENTAL_CHECKOUT',
            $rental->id,
            $ref,
            "Rental Checkout #{$rental->rental_number} ({$rental->customer?->full_name})",
            Carbon::parse($rental->start_date)->toDateString(),
            $lines,
            $rental->handover_by
        );

        Payment::create([
            'tenant_id' => $tenantId,
            'branch_id' => $branchId,
            'payment_number' => 'PAY-RENTAL-' . $rental->id,
            'direction' => 'IN',
            'finance_account_id' => $settleAccount->id,
            'payment_method' => $paymentData['payment_method'] ?? 'Cash',
            'amount' => $totalCollected,
            'source_type' => 'RENTAL',
            'source_id' => $rental->id,
            'payee_payer' => $rental->customer?->full_name ?? 'Rental Customer',
            'transaction_reference' => $paymentData['reference'] ?? null,
            'notes' => 'Rental fee + refundable deposit',
            'status' => 'COMPLETED',
            'processed_by' => $rental->handover_by,
            'payment_date' => $rental->start_date,
        ]);

        return $journal;
    }

    /**
     * Workflow: Rental Return & Deposit Settlement
     */
    public function postRentalReturn(RentalTransaction $rental, float $depositRefundAmount, float $damageFee = 0.00): FinancialJournal
    {
        $tenantId = $rental->tenant_id;
        $branchId = $rental->branch_id;
        $ref = 'RENTAL-RETURN-' . $rental->id;

        $this->ensureDefaultAccounts($tenantId, $branchId);

        $depositLiabilityAccount = $this->getAccount($tenantId, '2040');
        $cashAccount = $this->getAccount($tenantId, '1010');
        $rentalRevAccount = $this->getAccount($tenantId, '4030');

        $totalDepositHeld = (float) $rental->deposit_amount;

        $lines = [];
        // Clear full deposit liability
        $lines[] = [
            'account' => $depositLiabilityAccount,
            'entry_type' => 'DEBIT',
            'amount' => $totalDepositHeld,
            'description' => "Release deposit liability for Rental #{$rental->rental_number}",
        ];

        // Refund portion paid out to customer
        if ($depositRefundAmount > 0) {
            $lines[] = [
                'account' => $cashAccount,
                'entry_type' => 'CREDIT',
                'amount' => $depositRefundAmount,
                'description' => "Deposit refunded in cash to customer",
            ];
        }

        // Damage/overdue fee retained as revenue
        if ($damageFee > 0) {
            $lines[] = [
                'account' => $rentalRevAccount,
                'entry_type' => 'CREDIT',
                'amount' => $damageFee,
                'description' => "Damage/Late fee retained from deposit for Rental #{$rental->rental_number}",
            ];
        }

        $journal = $this->postJournal(
            $tenantId,
            $branchId,
            'RENTAL_RETURN',
            $rental->id,
            $ref,
            "Rental Return #{$rental->rental_number} Settlement",
            Carbon::parse($rental->actual_return_date ?? now())->toDateString(),
            $lines,
            $rental->received_by
        );

        if ($depositRefundAmount > 0) {
            Payment::create([
                'tenant_id' => $tenantId,
                'branch_id' => $branchId,
                'payment_number' => 'PAY-REFUND-RENTAL-' . $rental->id,
                'direction' => 'OUT',
                'finance_account_id' => $cashAccount->id,
                'payment_method' => 'Cash',
                'amount' => $depositRefundAmount,
                'source_type' => 'RENTAL',
                'source_id' => $rental->id,
                'payee_payer' => $rental->customer?->full_name ?? 'Rental Customer',
                'notes' => 'Rental deposit refunded',
                'status' => 'COMPLETED',
                'processed_by' => $rental->received_by,
                'payment_date' => now(),
            ]);
        }

        return $journal;
    }

    /**
     * Workflow: Direct Miscellaneous Income
     */
    public function postDirectIncome(Income $income): FinancialJournal
    {
        $tenantId = $income->tenant_id;
        $branchId = $income->branch_id;
        $ref = 'DIRECT-INCOME-' . $income->id;

        $this->ensureDefaultAccounts($tenantId, $branchId);

        $method = $income->payment_method ?? 'Cash';
        $settleAccount = in_array(strtolower($method), ['card', 'credit_card'], true)
            ? $this->getAccount($tenantId, '1030')
            : (in_array(strtolower($method), ['bank transfer', 'bank'], true)
                ? $this->getAccount($tenantId, '1020')
                : $this->getAccount($tenantId, '1010'));

        $incomeRevAccount = $this->getAccount($tenantId, '4040');
        $taxAccount = $this->getAccount($tenantId, '2050');

        $netAmount = (float) $income->amount;
        $vatAmount = (float) $income->vat_amount;
        $totalAmount = (float) $income->total_amount;

        $lines = [];
        $lines[] = [
            'account' => $settleAccount,
            'entry_type' => 'DEBIT',
            'amount' => $totalAmount,
            'description' => "Direct income received: {$income->title}",
        ];

        $lines[] = [
            'account' => $incomeRevAccount,
            'entry_type' => 'CREDIT',
            'amount' => $netAmount,
            'description' => "Direct revenue recognized: {$income->title}",
        ];

        if ($vatAmount > 0) {
            $lines[] = [
                'account' => $taxAccount,
                'entry_type' => 'CREDIT',
                'amount' => $vatAmount,
                'description' => "Output VAT on direct income #{$income->id}",
            ];
        }

        $journal = $this->postJournal(
            $tenantId,
            $branchId,
            'DIRECT_INCOME',
            $income->id,
            $ref,
            "Direct Income: {$income->title}",
            Carbon::parse($income->income_date)->toDateString(),
            $lines,
            $income->created_by
        );

        $payment = Payment::create([
            'tenant_id' => $tenantId,
            'branch_id' => $branchId,
            'payment_number' => 'PAY-INC-' . $income->id,
            'direction' => 'IN',
            'finance_account_id' => $settleAccount->id,
            'payment_method' => $method,
            'amount' => $totalAmount,
            'source_type' => 'DIRECT_INCOME',
            'source_id' => $income->id,
            'payee_payer' => 'Miscellaneous Income',
            'transaction_reference' => $income->reference,
            'notes' => $income->title,
            'status' => 'COMPLETED',
            'processed_by' => $income->created_by,
            'payment_date' => $income->income_date,
        ]);

        $income->update(['payment_id' => $payment->id]);

        return $journal;
    }
}
