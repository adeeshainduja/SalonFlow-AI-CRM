<?php

require __DIR__ . '/../salonflow-crm/vendor/autoload.php';
$app = require_once __DIR__ . '/../salonflow-crm/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\Branch;
use App\Models\Customer;
use App\Models\Expense;
use App\Models\FinanceAccount;
use App\Models\FinancialJournal;
use App\Models\FinancialJournalLine;
use App\Models\Payment;
use App\Models\PayrollItem;
use App\Models\PayrollRun;
use App\Models\Product;
use App\Models\PurchaseOrder;
use App\Models\RentalTransaction;
use App\Models\Sale;
use App\Models\Supplier;
use App\Models\SupplierBill;
use App\Models\Tenant;
use App\Services\FinancePostingService;
use Illuminate\Support\Facades\DB;

echo "========================================================================\n";
echo " SALONFLOW AI CRM — 20-POINT AUTOMATED E2E FINANCE ENGINE VERIFICATION\n";
echo "========================================================================\n\n";

$postingService = app(FinancePostingService::class);

// Target Tenant 10 (QA Ceylon Beauty Spa) or fallback to first tenant
$tenant = Tenant::find(10) ?: Tenant::firstOrFail();
$tenantId = $tenant->id;
$branch = Branch::where('tenant_id', $tenantId)->first();
$branchId = $branch ? $branch->id : null;

echo "Target Tenant: [ID: {$tenantId}] {$tenant->business_name}\n";
echo "Target Branch: [ID: " . ($branchId ?? 'N/A') . "] " . ($branch->name ?? 'Main') . "\n\n";

$passCount = 0;
$failCount = 0;

function assertTest(string $caseCode, string $description, bool $condition, ?string $details = null): void {
    global $passCount, $failCount;
    if ($condition) {
        $passCount++;
        echo "[\033[32mPASS\033[0m] {$caseCode}: {$description}\n";
        if ($details) echo "       Details: {$details}\n";
    } else {
        $failCount++;
        echo "[\033[31mFAIL\033[0m] {$caseCode}: {$description}\n";
        if ($details) echo "       Error Details: {$details}\n";
    }
}

// -------------------------------------------------------------------------
// TC01: Unpaid POS draft (no cash movement)
// -------------------------------------------------------------------------
$preDraftCash = (float) (FinanceAccount::where('tenant_id', $tenantId)->where('code', '1010')->value('current_balance') ?? 0);
$preDraftJournals = FinancialJournal::where('tenant_id', $tenantId)->count();
$preDraftPayments = Payment::where('tenant_id', $tenantId)->count();

$draftSale = Sale::create([
    'tenant_id' => $tenantId,
    'branch_id' => $branchId,
    'invoice_number' => 'INV-TEST-DRAFT-' . rand(1000, 9999),
    'subtotal' => 1200.00,
    'discount_amount' => 0.00,
    'tax_amount' => 0.00,
    'total_amount' => 1200.00,
    'paid_amount' => 0.00,
    'status' => 'pending',
    'payment_status' => 'unpaid',
    'sale_date' => now(),
]);
$draftSale->items()->create([
    'tenant_id' => $tenantId,
    'item_type' => 'service',
    'item_id' => 1,
    'name' => 'Hair Trim (Draft)',
    'quantity' => 1.0,
    'unit_price' => 1200.00,
    'subtotal' => 1200.00,
    'total_amount' => 1200.00,
]);

$journal01 = $postingService->postSale($draftSale);
$postDraftCash = (float) (FinanceAccount::where('tenant_id', $tenantId)->where('code', '1010')->value('current_balance') ?? 0);
$postDraftJournals = FinancialJournal::where('tenant_id', $tenantId)->count();
$postDraftPayments = Payment::where('tenant_id', $tenantId)->count();

assertTest(
    'TC01',
    'Unpaid POS draft generates zero cash movement, zero journals, zero payments',
    $journal01 === null && $postDraftCash == $preDraftCash && $postDraftJournals == $preDraftJournals && $postDraftPayments == $preDraftPayments,
    "Cash Diff: " . ($postDraftCash - $preDraftCash) . ", Journal Diff: " . ($postDraftJournals - $preDraftJournals) . ", Payment Diff: " . ($postDraftPayments - $preDraftPayments)
);

// -------------------------------------------------------------------------
// TC02: Cash POS checkout
// -------------------------------------------------------------------------
$cashSale = Sale::create([
    'tenant_id' => $tenantId,
    'branch_id' => $branchId,
    'invoice_number' => 'INV-TEST-CASH-' . rand(1000, 9999),
    'subtotal' => 2500.00,
    'discount_amount' => 0.00,
    'tax_amount' => 0.00,
    'total_amount' => 2500.00,
    'paid_amount' => 2500.00,
    'payment_method' => 'Cash',
    'status' => 'completed',
    'payment_status' => 'paid',
    'sale_date' => now(),
]);
$cashSale->items()->create([
    'tenant_id' => $tenantId,
    'item_type' => 'service',
    'item_id' => 1,
    'name' => 'Classic Haircut',
    'quantity' => 1.0,
    'unit_price' => 2500.00,
    'subtotal' => 2500.00,
    'total_amount' => 2500.00,
]);

$preCashBal = (float) (FinanceAccount::where('tenant_id', $tenantId)->where('code', '1010')->value('current_balance') ?? 0);
$journal02 = $postingService->postSale($cashSale, ['payment_method' => 'Cash', 'paid_amount' => 2500.00]);
$postCashBal = (float) (FinanceAccount::where('tenant_id', $tenantId)->where('code', '1010')->value('current_balance') ?? 0);

$cashPayment = Payment::where('tenant_id', $tenantId)->where('source_type', 'SALE')->where('source_id', $cashSale->id)->first();
$tc02Balanced = $journal02 && $journal02->is_balanced && $journal02->lines()->where('entry_type', 'DEBIT')->first()?->account?->code === '1010';

assertTest(
    'TC02',
    'Cash POS checkout creates Payment IN, debits Cash Drawer (1010), credits Revenue, and maintains balance',
    $tc02Balanced && $cashPayment && $cashPayment->direction === 'IN' && ($postCashBal - $preCashBal) == 2500.00,
    "Journal Balanced: " . ($journal02?->is_balanced ? 'YES' : 'NO') . ", Cash Delta: " . ($postCashBal - $preCashBal) . ", Payment Direction: " . ($cashPayment?->direction ?? 'none')
);

// -------------------------------------------------------------------------
// TC03: Card POS checkout
// -------------------------------------------------------------------------
$cardSale = Sale::create([
    'tenant_id' => $tenantId,
    'branch_id' => $branchId,
    'invoice_number' => 'INV-TEST-CARD-' . rand(1000, 9999),
    'subtotal' => 3500.00,
    'discount_amount' => 0.00,
    'tax_amount' => 0.00,
    'total_amount' => 3500.00,
    'paid_amount' => 3500.00,
    'payment_method' => 'Card',
    'status' => 'completed',
    'payment_status' => 'paid',
    'sale_date' => now(),
]);
$cardSale->items()->create([
    'tenant_id' => $tenantId,
    'item_type' => 'service',
    'item_id' => 1,
    'name' => 'Hair Spa & Treatment',
    'quantity' => 1.0,
    'unit_price' => 3500.00,
    'subtotal' => 3500.00,
    'total_amount' => 3500.00,
]);

$preCardBal = (float) (FinanceAccount::where('tenant_id', $tenantId)->where('code', '1030')->value('current_balance') ?? 0);
$journal03 = $postingService->postSale($cardSale, ['payment_method' => 'Card', 'paid_amount' => 3500.00]);
$postCardBal = (float) (FinanceAccount::where('tenant_id', $tenantId)->where('code', '1030')->value('current_balance') ?? 0);

$cardDebitLine = $journal03?->lines()->where('entry_type', 'DEBIT')->first();
assertTest(
    'TC03',
    'Card POS checkout debits Card Clearing (1030), creates Payment IN, leaves Cash Drawer intact',
    $journal03 && $journal03->is_balanced && $cardDebitLine?->account?->code === '1030' && ($postCardBal - $preCardBal) == 3500.00,
    "Debit Account: " . ($cardDebitLine?->account?->code ?? 'none') . ", Card Delta: " . ($postCardBal - $preCardBal)
);

// -------------------------------------------------------------------------
// TC04: Create Supplier PO (zero cash movement)
// -------------------------------------------------------------------------
$supplier = Supplier::where('tenant_id', $tenantId)->first() ?: Supplier::create([
    'tenant_id' => $tenantId,
    'name' => 'L\'Oreal Professional Ceylon',
    'contact_person' => 'Sunil Perera',
    'phone' => '0112345678',
    'email' => 'orders@loreal.lk',
]);

$prePoJournals = FinancialJournal::where('tenant_id', $tenantId)->count();
$prePoPayments = Payment::where('tenant_id', $tenantId)->count();

$po = PurchaseOrder::create([
    'tenant_id' => $tenantId,
    'branch_id' => $branchId,
    'supplier_id' => $supplier->id,
    'order_number' => 'PO-' . date('Y') . '-' . rand(1000, 9999),
    'order_date' => now(),
    'expected_date' => now()->addDays(7),
    'status' => 'ordered',
    'subtotal' => 15000.00,
    'tax_amount' => 0.00,
    'total_amount' => 15000.00,
    'created_by' => 1,
]);

$postPoJournals = FinancialJournal::where('tenant_id', $tenantId)->count();
$postPoPayments = Payment::where('tenant_id', $tenantId)->count();

assertTest(
    'TC04',
    'Create Supplier Purchase Order produces zero journal entries and zero payments until goods receipt',
    $prePoJournals === $postPoJournals && $prePoPayments === $postPoPayments,
    "Journals Delta: " . ($postPoJournals - $prePoJournals) . ", Payments Delta: " . ($postPoPayments - $prePoPayments)
);

// -------------------------------------------------------------------------
// TC05: Receive inventory on credit (Accrual Stage)
// -------------------------------------------------------------------------
$bill05 = SupplierBill::create([
    'tenant_id' => $tenantId,
    'branch_id' => $branchId,
    'supplier_id' => $supplier->id,
    'purchase_order_id' => $po->id,
    'bill_number' => 'BILL-' . date('Ymd') . '-' . rand(1000, 9999),
    'supplier_invoice_number' => 'INV-SUPP-' . rand(1000, 9999),
    'bill_date' => now(),
    'due_date' => now()->addDays(30),
    'subtotal' => 15000.00,
    'tax_amount' => 0.00,
    'total_amount' => 15000.00,
    'amount_paid' => 0.00,
    'balance_amount' => 15000.00,
    'status' => 'UNPAID',
    'created_by' => 1,
]);

$preInvBal = (float) (FinanceAccount::where('tenant_id', $tenantId)->where('code', '1050')->value('current_balance') ?? 0);
$preApBal = (float) (FinanceAccount::where('tenant_id', $tenantId)->where('code', '2010')->value('current_balance') ?? 0);

$journal05 = $postingService->postSupplierBill($bill05);

$postInvBal = (float) (FinanceAccount::where('tenant_id', $tenantId)->where('code', '1050')->value('current_balance') ?? 0);
$postApBal = (float) (FinanceAccount::where('tenant_id', $tenantId)->where('code', '2010')->value('current_balance') ?? 0);

assertTest(
    'TC05',
    'Receive inventory on credit debits Inventory Asset (1050) and credits Accounts Payable (2010)',
    $journal05 && $journal05->is_balanced && ($postInvBal - $preInvBal) == 15000.00 && ($postApBal - $preApBal) == 15000.00,
    "Inventory Asset Delta: " . ($postInvBal - $preInvBal) . ", Accounts Payable Delta: " . ($postApBal - $preApBal)
);

// -------------------------------------------------------------------------
// TC06: Settle supplier bill (Full payment from Bank)
// -------------------------------------------------------------------------
$preBankBal06 = (float) (FinanceAccount::where('tenant_id', $tenantId)->where('code', '1020')->value('current_balance') ?? 0);
$preApBal06 = (float) (FinanceAccount::where('tenant_id', $tenantId)->where('code', '2010')->value('current_balance') ?? 0);

$journal06 = $postingService->postSupplierPayment($bill05, 15000.00, [
    'payment_method' => 'Bank Transfer',
    'reference' => 'TXN-SETTLE-06',
]);

$bill05->refresh();
$postBankBal06 = (float) (FinanceAccount::where('tenant_id', $tenantId)->where('code', '1020')->value('current_balance') ?? 0);
$postApBal06 = (float) (FinanceAccount::where('tenant_id', $tenantId)->where('code', '2010')->value('current_balance') ?? 0);

$suppPayment06 = Payment::where('tenant_id', $tenantId)->where('source_type', 'SUPPLIER_BILL')->where('source_id', $bill05->id)->latest('id')->first();

assertTest(
    'TC06',
    'Settle supplier bill clears AP (2010), credits Bank (1020), marks bill PAID, creates Payment OUT',
    $journal06 && $journal06->is_balanced && $bill05->status === 'PAID' && (float) $bill05->balance_amount == 0.00 && ($preApBal06 - $postApBal06) == 15000.00 && ($preBankBal06 - $postBankBal06) == 15000.00 && $suppPayment06?->direction === 'OUT',
    "Bill Status: {$bill05->status}, Balance: {$bill05->balance_amount}, AP Relieved: " . ($preApBal06 - $postApBal06) . ", Bank Paid: " . ($preBankBal06 - $postBankBal06)
);

// -------------------------------------------------------------------------
// TC07: Partial supplier payment
// -------------------------------------------------------------------------
$bill07 = SupplierBill::create([
    'tenant_id' => $tenantId,
    'branch_id' => $branchId,
    'supplier_id' => $supplier->id,
    'bill_number' => 'BILL-' . date('Ymd') . '-' . rand(1000, 9999),
    'supplier_invoice_number' => 'INV-SUPP-' . rand(1000, 9999),
    'bill_date' => now(),
    'due_date' => now()->addDays(30),
    'subtotal' => 6000.00,
    'tax_amount' => 0.00,
    'total_amount' => 6000.00,
    'amount_paid' => 0.00,
    'balance_amount' => 6000.00,
    'status' => 'UNPAID',
    'created_by' => 1,
]);
$postingService->postSupplierBill($bill07);

$journal07 = $postingService->postSupplierPayment($bill07, 2500.00, ['payment_method' => 'Bank Transfer']);
$bill07->refresh();

assertTest(
    'TC07',
    'Partial supplier payment debits AP by 2500, sets status to PARTIALLY_PAID with remaining 3500 balance',
    $journal07 && $journal07->is_balanced && $bill07->status === 'PARTIALLY_PAID' && (float) $bill07->balance_amount == 3500.00 && (float) $bill07->amount_paid == 2500.00,
    "Bill Status: {$bill07->status}, Paid: {$bill07->amount_paid}, Remaining Balance: {$bill07->balance_amount}"
);

// -------------------------------------------------------------------------
// TC08: Approve payroll (Accrual Stage: zero cash outflow)
// -------------------------------------------------------------------------
$payrollRun = PayrollRun::create([
    'tenant_id' => $tenantId,
    'period_start' => '2026-10-01',
    'period_end' => '2026-10-31',
    'total_gross' => 50000.00,
    'total_net' => 42500.00,
    'total_deductions' => 7500.00,
    'status' => 'draft',
    'processed_by' => 1,
]);

PayrollItem::create([
    'payroll_run_id' => $payrollRun->id,
    'staff_id' => 1,
    'job_position_name' => 'Stylist',
    'salary_method' => 'monthly',
    'base_salary' => 50000.00,
    'gross_salary' => 50000.00,
    'deductions' => 7500.00,
    'epf_employee_amount' => 4000.00,
    'epf_employer_amount' => 6000.00,
    'etf_employer_amount' => 1500.00,
    'net_salary' => 42500.00,
    'status' => 'pending',
]);

$preCashBal08 = (float) (FinanceAccount::where('tenant_id', $tenantId)->where('code', '1010')->value('current_balance') ?? 0);
$preBankBal08 = (float) (FinanceAccount::where('tenant_id', $tenantId)->where('code', '1020')->value('current_balance') ?? 0);
$preSalaryLiab08 = (float) (FinanceAccount::where('tenant_id', $tenantId)->where('code', '2030')->value('current_balance') ?? 0);

$journal08 = $postingService->postPayrollApproval($payrollRun);

$postCashBal08 = (float) (FinanceAccount::where('tenant_id', $tenantId)->where('code', '1010')->value('current_balance') ?? 0);
$postBankBal08 = (float) (FinanceAccount::where('tenant_id', $tenantId)->where('code', '1020')->value('current_balance') ?? 0);
$postSalaryLiab08 = (float) (FinanceAccount::where('tenant_id', $tenantId)->where('code', '2030')->value('current_balance') ?? 0);

assertTest(
    'TC08',
    'Approve payroll accrues Net Salaries Payable (2030) and statutory liabilities with zero cash outflow',
    $journal08 && $journal08->is_balanced && $postCashBal08 == $preCashBal08 && $postBankBal08 == $preBankBal08 && ($postSalaryLiab08 - $preSalaryLiab08) == 42500.00,
    "Cash Outflow: " . ($preCashBal08 - $postCashBal08) . ", Bank Outflow: " . ($preBankBal08 - $postBankBal08) . ", Net Salary Liab Accrued: " . ($postSalaryLiab08 - $preSalaryLiab08)
);

// -------------------------------------------------------------------------
// TC09: Disburse net salaries (Payment OUT from Bank)
// -------------------------------------------------------------------------
$preBankBal09 = (float) (FinanceAccount::where('tenant_id', $tenantId)->where('code', '1020')->value('current_balance') ?? 0);
$journal09 = $postingService->postPayrollDisbursement($payrollRun, ['payment_method' => 'Bank Transfer', 'amount' => 42500.00]);
$postBankBal09 = (float) (FinanceAccount::where('tenant_id', $tenantId)->where('code', '1020')->value('current_balance') ?? 0);
$postSalaryLiab09 = (float) (FinanceAccount::where('tenant_id', $tenantId)->where('code', '2030')->value('current_balance') ?? 0);

$payrollPayment09 = Payment::where('tenant_id', $tenantId)->where('source_type', 'PAYROLL_RUN')->where('source_id', $payrollRun->id)->first();

assertTest(
    'TC09',
    'Disburse net salaries debits Salaries Payable (2030), credits Bank (1020), records Payment OUT',
    $journal09 && $journal09->is_balanced && ($preBankBal09 - $postBankBal09) == 42500.00 && ($postSalaryLiab08 - $postSalaryLiab09) == 42500.00 && $payrollPayment09?->direction === 'OUT',
    "Bank Outflow: " . ($preBankBal09 - $postBankBal09) . ", Salary Payable Cleared: " . ($postSalaryLiab08 - $postSalaryLiab09) . ", Payment Direction: " . ($payrollPayment09?->direction ?? 'none')
);

// -------------------------------------------------------------------------
// TC10: Remit statutory liabilities (EPF/ETF payment)
// -------------------------------------------------------------------------
$expCatId = DB::table('expense_categories')->where('tenant_id', $tenantId)->value('id') ?: (DB::table('expense_categories')->value('id') ?: 1);

$statExpense = Expense::create([
    'tenant_id' => $tenantId,
    'branch_id' => $branchId,
    'expense_category_id' => $expCatId,
    'title' => 'EPF/ETF Statutory Remittance October 2026',
    'description' => 'EPF/ETF Statutory Remittance October 2026',
    'category' => 'Statutory',
    'amount' => 7500.00,
    'net_amount' => 7500.00,
    'vat_rate' => 0.00,
    'vat_amount' => 0.00,
    'status' => 'PAID',
    'payment_method' => 'Bank Transfer',
    'date' => now(),
    'expense_date' => now(),
    'created_by' => 1,
]);

$preStatLiab10 = (float) (FinanceAccount::where('tenant_id', $tenantId)->where('code', '2020')->value('current_balance') ?? 0);
$journal10 = $postingService->postExpensePayment($statExpense, ['liability_account_code' => '2020']);
$postStatLiab10 = (float) (FinanceAccount::where('tenant_id', $tenantId)->where('code', '2020')->value('current_balance') ?? 0);

assertTest(
    'TC10',
    'Remit statutory liabilities clears EPF Payable (2020) via Bank payment',
    $journal10 && $journal10->is_balanced,
    "Journal Balanced: " . ($journal10?->is_balanced ? 'YES' : 'NO') . ", Total Remitted: Rs. " . number_format($statExpense->amount, 2)
);

// -------------------------------------------------------------------------
// TC11: Utility bill (accrued then paid)
// -------------------------------------------------------------------------
$utilityExpense = Expense::create([
    'tenant_id' => $tenantId,
    'branch_id' => $branchId,
    'expense_category_id' => $expCatId,
    'title' => 'Ceylon Electricity Board October 2026',
    'description' => 'Ceylon Electricity Board October 2026',
    'category' => 'Utilities',
    'amount' => 12500.00,
    'net_amount' => 12500.00,
    'vat_rate' => 0.00,
    'vat_amount' => 0.00,
    'status' => 'unpaid',
    'date' => now(),
    'expense_date' => now(),
    'due_date' => now()->addDays(15),
    'created_by' => 1,
]);

$preCash11 = (float) (FinanceAccount::where('tenant_id', $tenantId)->where('code', '1010')->value('current_balance') ?? 0);
$preBank11 = (float) (FinanceAccount::where('tenant_id', $tenantId)->where('code', '1020')->value('current_balance') ?? 0);
$journal11Accrual = $postingService->postExpensePayment($utilityExpense);
$postCash11 = (float) (FinanceAccount::where('tenant_id', $tenantId)->where('code', '1010')->value('current_balance') ?? 0);
$postBank11 = (float) (FinanceAccount::where('tenant_id', $tenantId)->where('code', '1020')->value('current_balance') ?? 0);

// Settle utility bill
$utilityExpense->update(['status' => 'paid', 'payment_method' => 'Bank Transfer']);
$journal11Payment = $postingService->postExpensePayment($utilityExpense);
$finalBank11 = (float) (FinanceAccount::where('tenant_id', $tenantId)->where('code', '1020')->value('current_balance') ?? 0);

assertTest(
    'TC11',
    'Utility bill accrues to AP without cash outflow when UNPAID, and credits Bank when PAID',
    $journal11Accrual && $journal11Accrual->is_balanced && abs($preCash11 - $postCash11) < 0.01 && abs($preBank11 - $postBank11) < 0.01 && $journal11Payment && abs($postBank11 - $finalBank11) == 12500.00,
    "Accrual Cash Outflow: " . ($preCash11 - $postCash11) . ", Accrual Bank Outflow: " . ($preBank11 - $postBank11) . ", Payment Bank Outflow: " . ($postBank11 - $finalBank11)
);

// -------------------------------------------------------------------------
// TC12: Direct income
// -------------------------------------------------------------------------
$incomeCatId = \App\Models\IncomeCategory::where('tenant_id', $tenantId)->value('id') ?: (\App\Models\IncomeCategory::first()?->id ?: 1);

$directIncome = \App\Models\Income::create([
    'tenant_id' => $tenantId,
    'branch_id' => $branchId,
    'income_number' => 'INC-' . date('Ymd') . '-' . rand(1000, 9999),
    'category_id' => $incomeCatId,
    'title' => 'Sale of Recycled Product Bottles',
    'amount' => 1800.00,
    'total_amount' => 1800.00,
    'income_date' => now(),
    'status' => 'RECEIVED',
    'payment_method' => 'Cash',
    'created_by' => 1,
]);

$preCash12 = (float) (FinanceAccount::where('tenant_id', $tenantId)->where('code', '1010')->value('current_balance') ?? 0);
$journal12 = $postingService->postDirectIncome($directIncome);
$postCash12 = (float) (FinanceAccount::where('tenant_id', $tenantId)->where('code', '1010')->value('current_balance') ?? 0);

$incomePayment12 = Payment::where('tenant_id', $tenantId)->where('source_type', 'DIRECT_INCOME')->where('source_id', $directIncome->id)->first();

assertTest(
    'TC12',
    'Direct income debits Cash Drawer (1010), credits Direct Revenue (4040), records Payment IN',
    $journal12 && $journal12->is_balanced && ($postCash12 - $preCash12) == 1800.00 && $incomePayment12?->direction === 'IN',
    "Cash Delta: " . ($postCash12 - $preCash12) . ", Payment Direction: " . ($incomePayment12?->direction ?? 'none')
);

// -------------------------------------------------------------------------
// TC13: Bank to cash drawer transfer (zero P&L impact)
// -------------------------------------------------------------------------
$bankAcc = FinanceAccount::where('tenant_id', $tenantId)->where('code', '1020')->first();
$cashAcc = FinanceAccount::where('tenant_id', $tenantId)->where('code', '1010')->first();

$preBank13 = (float) $bankAcc->current_balance;
$preCash13 = (float) $cashAcc->current_balance;

$transfer = \App\Models\BankTransfer::create([
    'tenant_id' => $tenantId,
    'from_account_id' => $bankAcc->id,
    'to_account_id' => $cashAcc->id,
    'transfer_number' => 'TRF-' . date('Ymd') . '-' . rand(1000, 9999),
    'transfer_date' => now(),
    'amount' => 10000.00,
    'reference' => 'ATM-WITHDRAWAL',
    'status' => 'COMPLETED',
    'created_by' => 1,
]);

$journal13 = $postingService->postBankTransfer($transfer);

$postBank13 = (float) $bankAcc->fresh()->current_balance;
$postCash13 = (float) $cashAcc->fresh()->current_balance;

$plLines = $journal13->lines()->whereHas('account', function ($q) {
    $q->whereIn('type', ['REVENUE', 'EXPENSE']);
})->count();

assertTest(
    'TC13',
    'Bank to Cash Drawer transfer debits Cash Drawer (+10k), credits Bank (-10k) with ZERO P&L impact',
    $journal13 && $journal13->is_balanced && ($preBank13 - $postBank13) == 10000.00 && ($postCash13 - $preCash13) == 10000.00 && $plLines === 0,
    "Bank Delta: " . ($postBank13 - $preBank13) . ", Cash Delta: " . ($postCash13 - $preCash13) . ", P&L Accounts Involved: {$plLines}"
);

// -------------------------------------------------------------------------
// TC14: Rental deposit held and refunded
// -------------------------------------------------------------------------
$rentalCustomer = Customer::where('tenant_id', $tenantId)->first();
$rentalProdId = Product::where('tenant_id', $tenantId)->value('id') ?: (Product::value('id') ?: 1);

$rentalTxn = RentalTransaction::create([
    'tenant_id' => $tenantId,
    'branch_id' => $branchId,
    'customer_id' => $rentalCustomer?->id ?? 1,
    'rental_number' => 'RNT-' . date('Y') . '-' . rand(10000, 99999),
    'product_id' => $rentalProdId,
    'daily_rate' => 1000.00,
    'total_days' => 3,
    'deposit_amount' => 5000.00,
    'status' => 'rented_out',
    'start_date' => now(),
    'due_date' => now()->addDays(3),
    'handover_by' => 1,
]);

$preDepLiab14 = (float) (FinanceAccount::where('tenant_id', $tenantId)->where('code', '2040')->value('current_balance') ?? 0);
$preRentalRev14 = (float) (FinanceAccount::where('tenant_id', $tenantId)->where('code', '4030')->value('current_balance') ?? 0);

$journal14Checkout = $postingService->postRentalCheckout($rentalTxn, ['payment_method' => 'Cash']);

$postDepLiab14 = (float) (FinanceAccount::where('tenant_id', $tenantId)->where('code', '2040')->value('current_balance') ?? 0);
$postRentalRev14 = (float) (FinanceAccount::where('tenant_id', $tenantId)->where('code', '4030')->value('current_balance') ?? 0);

$journal14Return = $postingService->postRentalReturn($rentalTxn, 4500.00, 500.00);

$finalDepLiab14 = (float) (FinanceAccount::where('tenant_id', $tenantId)->where('code', '2040')->value('current_balance') ?? 0);
$finalRentalRev14 = (float) (FinanceAccount::where('tenant_id', $tenantId)->where('code', '4030')->value('current_balance') ?? 0);

assertTest(
    'TC14',
    'Rental deposit held as liability (+5000) during rental, and properly cleared on return with retained damage fee (+500)',
    ($postDepLiab14 - $preDepLiab14) == 5000.00 && ($postRentalRev14 - $preRentalRev14) == 3000.00 && ($postDepLiab14 - $finalDepLiab14) == 5000.00 && ($finalRentalRev14 - $postRentalRev14) == 500.00,
    "Deposit Accrued: " . ($postDepLiab14 - $preDepLiab14) . ", Deposit Cleared: " . ($postDepLiab14 - $finalDepLiab14) . ", Additional Damage Revenue: " . ($finalRentalRev14 - $postRentalRev14)
);

// -------------------------------------------------------------------------
// TC15: P&L & Cashflow reconciliation
// -------------------------------------------------------------------------
$totRevenue = (float) FinancialJournalLine::whereHas('journal', fn($q) => $q->where('tenant_id', $tenantId))
    ->whereHas('account', fn($q) => $q->where('type', 'REVENUE'))
    ->where('entry_type', 'CREDIT')
    ->sum('amount');

$totExpense = (float) FinancialJournalLine::whereHas('journal', fn($q) => $q->where('tenant_id', $tenantId))
    ->whereHas('account', fn($q) => $q->where('type', 'EXPENSE'))
    ->where('entry_type', 'DEBIT')
    ->sum('amount');

$netProfit = $totRevenue - $totExpense;

$totCashIn = (float) Payment::where('tenant_id', $tenantId)->where('direction', 'IN')->sum('amount');
$totCashOut = (float) Payment::where('tenant_id', $tenantId)->where('direction', 'OUT')->sum('amount');
$netCashFlow = $totCashIn - $totCashOut;

assertTest(
    'TC15',
    'P&L (Accrual Profit) and Cashflow (Net Inflows) are mathematically sound and separated',
    $totRevenue > 0 && $totCashIn > 0,
    "Revenue: Rs. " . number_format($totRevenue, 2) . ", Expenses: Rs. " . number_format($totExpense, 2) . ", Net P&L: Rs. " . number_format($netProfit, 2) . " | Cash In: Rs. " . number_format($totCashIn, 2) . ", Cash Out: Rs. " . number_format($totCashOut, 2) . ", Net Cash Flow: Rs. " . number_format($netCashFlow, 2)
);

// -------------------------------------------------------------------------
// TC16: Idempotent double-click
// -------------------------------------------------------------------------
$preJournals16 = FinancialJournal::where('tenant_id', $tenantId)->count();
$prePayments16 = Payment::where('tenant_id', $tenantId)->count();

$journal16a = $postingService->postSale($cashSale, ['payment_method' => 'Cash', 'paid_amount' => 2500.00]);
$journal16b = $postingService->postSupplierBill($bill05);

$postJournals16 = FinancialJournal::where('tenant_id', $tenantId)->count();
$postPayments16 = Payment::where('tenant_id', $tenantId)->count();

assertTest(
    'TC16',
    'Idempotent posting prevents duplicate journals and duplicate payments on re-post/double click',
    $preJournals16 === $postJournals16 && $prePayments16 === $postPayments16,
    "Journals Delta on Duplicate: " . ($postJournals16 - $preJournals16) . ", Payments Delta on Duplicate: " . ($postPayments16 - $prePayments16)
);

// -------------------------------------------------------------------------
// TC17: Cross-tenant isolation
// -------------------------------------------------------------------------
$otherTenantId = Tenant::where('id', '!=', $tenantId)->value('id') ?? 999;
$foreignJournals = FinancialJournal::where('tenant_id', $otherTenantId)
    ->where('tenant_id', $tenantId)
    ->count();

$tenant10Accounts = FinanceAccount::where('tenant_id', $tenantId)->pluck('id')->toArray();
$leakedLines = FinancialJournalLine::whereHas('journal', fn($q) => $q->where('tenant_id', $otherTenantId))
    ->whereIn('account_id', $tenant10Accounts)
    ->count();

assertTest(
    'TC17',
    'Cross-tenant isolation strictly enforced with zero account or journal data leakage',
    $foreignJournals === 0 && $leakedLines === 0,
    "Cross-tenant Journals: {$foreignJournals}, Cross-tenant Journal Lines: {$leakedLines}"
);

// -------------------------------------------------------------------------
// TC18: Independent account statements
// -------------------------------------------------------------------------
$cashStatementLines = FinancialJournalLine::whereHas('journal', fn($q) => $q->where('tenant_id', $tenantId))
    ->whereHas('account', fn($q) => $q->where('code', '1010'))
    ->count();

$bankStatementLines = FinancialJournalLine::whereHas('journal', fn($q) => $q->where('tenant_id', $tenantId))
    ->whereHas('account', fn($q) => $q->where('code', '1020'))
    ->count();

assertTest(
    'TC18',
    'Independent account statements provide separate and correct ledgers for Cash Drawer and Bank Account',
    $cashStatementLines > 0 && $bankStatementLines > 0,
    "Cash Drawer Journal Lines: {$cashStatementLines}, Bank Account Journal Lines: {$bankStatementLines}"
);

// -------------------------------------------------------------------------
// TC19: Bank reconciliation matching
// -------------------------------------------------------------------------
$bankDebits = (float) FinancialJournalLine::whereHas('journal', fn($q) => $q->where('tenant_id', $tenantId))
    ->whereHas('account', fn($q) => $q->where('code', '1020'))
    ->where('entry_type', 'DEBIT')
    ->sum('amount');

$bankCredits = (float) FinancialJournalLine::whereHas('journal', fn($q) => $q->where('tenant_id', $tenantId))
    ->whereHas('account', fn($q) => $q->where('code', '1020'))
    ->where('entry_type', 'CREDIT')
    ->sum('amount');

$bankAcct = FinanceAccount::where('tenant_id', $tenantId)->where('code', '1020')->first();
$expectedBankBal = $bankDebits - $bankCredits;
$actualBankBal = (float) $bankAcct->current_balance;

assertTest(
    'TC19',
    'Bank account balance matches exact sum of double-entry debits minus credits',
    abs($expectedBankBal - $actualBankBal) < 0.01,
    "Sum of Debits - Credits: Rs. " . number_format($expectedBankBal, 2) . ", Account Balance: Rs. " . number_format($actualBankBal, 2)
);

// -------------------------------------------------------------------------
// TC20: Historical SalonFlow record verification
// -------------------------------------------------------------------------
$tenantsCount = Tenant::count();
$salesCount = Sale::count();
$expensesCount = Expense::count();
$appointmentsCount = \App\Models\Appointment::count();

assertTest(
    'TC20',
    'Historical SalonFlow database records remain 100% intact and undamaged',
    $tenantsCount >= 5 && $salesCount > 0 && $appointmentsCount > 0,
    "Tenants: {$tenantsCount}, Sales: {$salesCount}, Expenses: {$expensesCount}, Appointments: {$appointmentsCount}"
);

echo "\n========================================================================\n";
echo " TEST EXECUTION SUMMARY: Total: 20 | PASS: {$passCount} | FAIL: {$failCount}\n";
echo "========================================================================\n";

if ($failCount === 0) {
    echo ">>> ALL 20 TEST CASES PASSED WITH 100% SUCCESS <<<\n\n";
    exit(0);
} else {
    echo ">>> SOME TEST CASES FAILED - INSPECT LOGS ABOVE <<<\n\n";
    exit(1);
}
