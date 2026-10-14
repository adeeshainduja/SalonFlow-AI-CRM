<?php

namespace App\Services;

use App\Models\Customer;
use App\Models\CustomerPackage;
use App\Models\LoyaltyMovement;
use App\Models\Package;
use App\Models\Payment;
use App\Models\Product;
use App\Models\Refund;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\SaleItemCharge;
use App\Models\SaleItemOption;
use App\Models\Service;
use App\Models\PosSession;
use App\Models\PosSessionItem;
use App\Models\RentalTransaction;
use App\Models\SessionChangeLog;
use App\Models\Staff;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use RuntimeException;

class PosService
{
    public function __construct(
        protected ServicePricingService $pricingService = new ServicePricingService(),
        protected PackageService $packageService = new PackageService(),
        protected InventoryService $inventoryService = new InventoryService(),
        protected CompanyFinanceSettingsService $financeSettingsService = new CompanyFinanceSettingsService(),
        protected CommissionCalculationService $commissionService = new CommissionCalculationService()
    ) {}

    /**
     * Process full POS checkout transaction with complete pricing recalculation,
     * options snapshotting, custom charges logging, inventory deductions,
     * prepaid package handling, commissions, and payment recording.
     */
    public function processCheckout(array $payload): Sale
    {
        return DB::transaction(function () use ($payload) {
            $tenantId = (int) $payload['tenant_id'];
            $branchId = (int) $payload['branch_id'];
            $customerId = !empty($payload['customer_id']) ? (int) $payload['customer_id'] : null;
            $cashierId = $payload['cashier_id'] ?? auth()->id();

            if (empty($payload['items']) || !is_array($payload['items'])) {
                throw new InvalidArgumentException("Cannot checkout with an empty cart.");
            }

            // Customer verification
            $customer = null;
            if ($customerId) {
                $customer = Customer::withoutGlobalScopes()
                    ->where('id', $customerId)
                    ->where('tenant_id', $tenantId)
                    ->firstOrFail();
            }

            // 1. Generate unique invoice number within tenant
            $year = date('Y');
            $latestSale = Sale::withoutGlobalScopes()
                ->where('tenant_id', $tenantId)
                ->where('invoice_number', 'like', "INV-{$year}-%")
                ->latest('id')
                ->lockForUpdate()
                ->first();

            $nextSeq = 1001;
            if ($latestSale && preg_match('/INV-\d{4}-(\d+)/', $latestSale->invoice_number, $matches)) {
                $nextSeq = ((int) $matches[1]) + 1;
            }
            $invoiceNumber = "INV-{$year}-" . str_pad((string) $nextSeq, 4, '0', STR_PAD_LEFT);

            // 2. Validate and recalculate all cart line items on the server
            $validatedItems = [];
            $financeSettings = $this->financeSettingsService->getSettings($tenantId);
            $isTaxInclusive = (bool) ($financeSettings['tax_inclusive_pricing'] ?? true);
            $taxRateDefault = isset($payload['tax_rate']) && $payload['tax_rate'] !== null && $payload['tax_rate'] !== ''
                ? (float) $payload['tax_rate']
                : (float) $this->financeSettingsService->getTaxRate($tenantId);

            foreach ($payload['items'] as $item) {
                $type = $item['type'] ?? 'service'; // service, product, package, package_redemption
                $rawId = (int) ($item['id'] ?? 0);
                $qty = max(1.0, (float) ($item['quantity'] ?? 1.0));

                if ($type === 'service') {
                    $service = Service::withoutGlobalScopes()
                        ->where('id', $rawId)
                        ->where('tenant_id', $tenantId)
                        ->where('is_active', true)
                        ->firstOrFail();

                    $methodId = !empty($item['method_id']) ? (int) $item['method_id'] : null;
                    $optionValueIds = !empty($item['option_value_ids']) && is_array($item['option_value_ids']) ? $item['option_value_ids'] : [];
                    $staffId = !empty($item['staff_id']) ? (int) $item['staff_id'] : null;
                    $customCharges = !empty($item['custom_charges']) && is_array($item['custom_charges']) ? $item['custom_charges'] : [];

                    // Run ServicePricingService for exact calculation
                    $breakdown = $this->pricingService->calculate(
                        tenantId: $tenantId,
                        service: $service,
                        methodId: $methodId,
                        optionValueIds: $optionValueIds,
                        staffId: $staffId,
                        customCharges: $customCharges,
                        taxRate: $taxRateDefault
                    );

                    $itemUnitPrice = $breakdown['final_service_price'];
                    $itemDiscount = max(0.0, (float) ($item['discount_amount'] ?? 0.0));
                    $lineGross = round(($itemUnitPrice * $qty) - $itemDiscount, 2);

                    if ($isTaxInclusive) {
                        $itemTax = ($taxRateDefault > 0) ? round($lineGross - ($lineGross / (1 + ($taxRateDefault / 100))), 2) : 0.0;
                        $itemSubtotal = round($lineGross - $itemTax, 2);
                        $itemTotal = $lineGross;
                    } else {
                        $itemSubtotal = $lineGross;
                        $itemTax = ($taxRateDefault > 0) ? round($itemSubtotal * ($taxRateDefault / 100), 2) : 0.0;
                        $itemTotal = round($itemSubtotal + $itemTax, 2);
                    }

                    $validatedItems[] = [
                        'type' => 'service',
                        'service' => $service,
                        'name' => $service->name,
                        'quantity' => $qty,
                        'unit_price' => $itemUnitPrice,
                        'discount_amount' => $itemDiscount,
                        'tax_rate' => $taxRateDefault,
                        'tax_amount' => $itemTax,
                        'subtotal' => $itemSubtotal,
                        'total_amount' => $itemTotal,
                        'staff_id' => $staffId,
                        'staff_name' => $breakdown['stylist']['name'] ?? null,
                        'stylist_premium' => $breakdown['stylist_premium'],
                        'method_name' => $breakdown['method']['name'] ?? null,
                        'breakdown' => $breakdown,
                        'options' => $breakdown['options'],
                        'charges' => $breakdown['custom_charges'],
                    ];
                } elseif ($type === 'product') {
                    $product = Product::withoutGlobalScopes()
                        ->where('id', $rawId)
                        ->where('tenant_id', $tenantId)
                        ->where('is_active', true)
                        ->firstOrFail();

                    $itemUnitPrice = (float) $product->unit_price;
                    $itemDiscount = max(0.0, (float) ($item['discount_amount'] ?? 0.0));
                    $lineGross = round(($itemUnitPrice * $qty) - $itemDiscount, 2);

                    if ($isTaxInclusive) {
                        $itemTax = ($taxRateDefault > 0) ? round($lineGross - ($lineGross / (1 + ($taxRateDefault / 100))), 2) : 0.0;
                        $itemSubtotal = round($lineGross - $itemTax, 2);
                        $itemTotal = $lineGross;
                    } else {
                        $itemSubtotal = $lineGross;
                        $itemTax = ($taxRateDefault > 0) ? round($itemSubtotal * ($taxRateDefault / 100), 2) : 0.0;
                        $itemTotal = round($itemSubtotal + $itemTax, 2);
                    }

                    $validatedItems[] = [
                        'type' => 'product',
                        'product' => $product,
                        'name' => $product->name,
                        'quantity' => $qty,
                        'unit_price' => $itemUnitPrice,
                        'discount_amount' => $itemDiscount,
                        'tax_rate' => $taxRateDefault,
                        'tax_amount' => $itemTax,
                        'subtotal' => $itemSubtotal,
                        'total_amount' => $itemTotal,
                        'staff_id' => !empty($item['staff_id']) ? (int) $item['staff_id'] : null,
                    ];
                } elseif ($type === 'package') {
                    $package = Package::withoutGlobalScopes()
                        ->where('id', $rawId)
                        ->where('tenant_id', $tenantId)
                        ->where('is_active', true)
                        ->firstOrFail();

                    $itemUnitPrice = (float) $package->price;
                    $itemDiscount = max(0.0, (float) ($item['discount_amount'] ?? 0.0));
                    $lineGross = round(($itemUnitPrice * $qty) - $itemDiscount, 2);

                    if ($isTaxInclusive) {
                        $itemTax = ($taxRateDefault > 0) ? round($lineGross - ($lineGross / (1 + ($taxRateDefault / 100))), 2) : 0.0;
                        $itemSubtotal = round($lineGross - $itemTax, 2);
                        $itemTotal = $lineGross;
                    } else {
                        $itemSubtotal = $lineGross;
                        $itemTax = ($taxRateDefault > 0) ? round($itemSubtotal * ($taxRateDefault / 100), 2) : 0.0;
                        $itemTotal = round($itemSubtotal + $itemTax, 2);
                    }

                    $validatedItems[] = [
                        'type' => 'package',
                        'package' => $package,
                        'name' => $package->name,
                        'quantity' => $qty,
                        'unit_price' => $itemUnitPrice,
                        'discount_amount' => $itemDiscount,
                        'tax_rate' => $taxRateDefault,
                        'tax_amount' => $itemTax,
                        'subtotal' => $itemSubtotal,
                        'total_amount' => $itemTotal,
                        'staff_id' => !empty($item['staff_id']) ? (int) $item['staff_id'] : null,
                    ];
                } elseif ($type === 'package_redemption') {
                    // Prepaid package session redemption (charges 0 for covered service)
                    $customerPackageId = (int) ($item['customer_package_id'] ?? 0);
                    $serviceId = (int) ($item['service_id'] ?? $rawId);

                    $service = Service::withoutGlobalScopes()
                        ->where('id', $serviceId)
                        ->where('tenant_id', $tenantId)
                        ->firstOrFail();

                    // Optional manual extra charges on a redeemed session
                    $customCharges = !empty($item['custom_charges']) && is_array($item['custom_charges']) ? $item['custom_charges'] : [];
                    $extraTotal = 0.0;
                    $chargesList = [];
                    foreach ($customCharges as $chg) {
                        $amt = max(0.0, (float) ($chg['amount'] ?? 0.0));
                        if ($amt > 0) {
                            $extraTotal += $amt;
                            $chargesList[] = [
                                'description' => $chg['description'] ?? 'Extra Add-on',
                                'amount' => $amt,
                                'quantity' => 1.0,
                                'total_amount' => $amt,
                            ];
                        }
                    }

                    $itemUnitPrice = $extraTotal;
                    $lineGross = $extraTotal;

                    if ($isTaxInclusive) {
                        $itemTax = ($taxRateDefault > 0) ? round($lineGross - ($lineGross / (1 + ($taxRateDefault / 100))), 2) : 0.0;
                        $itemSubtotal = round($lineGross - $itemTax, 2);
                        $itemTotal = $lineGross;
                    } else {
                        $itemSubtotal = $lineGross;
                        $itemTax = ($taxRateDefault > 0) ? round($itemSubtotal * ($taxRateDefault / 100), 2) : 0.0;
                        $itemTotal = round($itemSubtotal + $itemTax, 2);
                    }

                    $validatedItems[] = [
                        'type' => 'package_redemption',
                        'customer_package_id' => $customerPackageId,
                        'service' => $service,
                        'name' => "{$service->name} (Prepaid Package Redemption)",
                        'quantity' => 1.0,
                        'unit_price' => $itemUnitPrice,
                        'discount_amount' => 0.0,
                        'tax_rate' => $taxRateDefault,
                        'tax_amount' => $itemTax,
                        'subtotal' => $itemSubtotal,
                        'total_amount' => $itemTotal,
                        'staff_id' => !empty($item['staff_id']) ? (int) $item['staff_id'] : null,
                        'charges' => $chargesList,
                    ];
                }
            }

            // Cart-level discount and tax calculation order
            $globalDiscount = max(0.0, (float) ($payload['discount_amount'] ?? 0.0));

            if ($isTaxInclusive) {
                // In tax-inclusive mode, subtotal represents the gross total of items before cart discount
                $itemsGross = array_sum(array_column($validatedItems, 'total_amount'));
                $finalTotal = max(0.0, round($itemsGross - $globalDiscount, 2));
                // Tax is calculated on the discounted final payable amount
                $finalTaxAmount = ($taxRateDefault > 0) ? round($finalTotal - ($finalTotal / (1 + ($taxRateDefault / 100))), 2) : 0.0;
                $saleSubtotal = $itemsGross;
                $saleTotalAmount = $finalTotal;
            } else {
                // In tax-exclusive mode, discount is subtracted from the pre-tax subtotal first, then tax is calculated on the discounted base
                $itemsPreTax = array_sum(array_column($validatedItems, 'subtotal'));
                $taxableBase = max(0.0, round($itemsPreTax - $globalDiscount, 2));
                $finalTaxAmount = ($taxRateDefault > 0) ? round($taxableBase * ($taxRateDefault / 100), 2) : 0.0;
                $saleSubtotal = $itemsPreTax;
                $saleTotalAmount = round($taxableBase + $finalTaxAmount, 2);
            }

            // 3. Create Sale Record
            $sale = Sale::create([
                'tenant_id' => $tenantId,
                'branch_id' => $branchId,
                'customer_id' => $customerId,
                'appointment_id' => !empty($payload['appointment_id']) ? (int) $payload['appointment_id'] : null,
                'invoice_number' => $invoiceNumber,
                'subtotal' => $saleSubtotal,
                'discount_amount' => $globalDiscount,
                'tax_amount' => $finalTaxAmount,
                'total_amount' => $saleTotalAmount,
                'paid_amount' => 0.0,
                'change_amount' => 0.0,
                'status' => 'completed',
                'payment_status' => 'unpaid',
                'notes' => $payload['notes'] ?? null,
                'cashier_id' => $cashierId,
                'sale_date' => now(),
            ]);

            // 4. Save Sale Items, Snapshots, Options & Charges
            foreach ($validatedItems as $vItem) {
                $snapshot = [
                    'item_type' => $vItem['type'],
                    'name' => $vItem['name'],
                    'breakdown' => $vItem['breakdown'] ?? null,
                    'method_name' => $vItem['method_name'] ?? null,
                    'stylist_name' => $vItem['staff_name'] ?? null,
                    'stylist_premium' => $vItem['stylist_premium'] ?? 0.0,
                ];

                $saleItem = $sale->items()->create([
                    'tenant_id' => $tenantId,
                    'item_type' => $vItem['type'],
                    'item_id' => $vItem['service']->id ?? $vItem['product']->id ?? $vItem['package']->id ?? null,
                    'name' => $vItem['name'],
                    'method_name' => $vItem['method_name'] ?? null,
                    'stylist_name' => $vItem['staff_name'] ?? null,
                    'stylist_premium' => $vItem['stylist_premium'] ?? 0.0,
                    'quantity' => $vItem['quantity'],
                    'unit_price' => $vItem['unit_price'],
                    'discount_amount' => $vItem['discount_amount'],
                    'tax_rate' => $vItem['tax_rate'],
                    'tax_amount' => $vItem['tax_amount'],
                    'subtotal' => $vItem['subtotal'],
                    'total_amount' => $vItem['total_amount'],
                    'staff_id' => $vItem['staff_id'] ?? null,
                    'snapshot_details' => $snapshot,
                ]);

                // Save options snapshot
                if (!empty($vItem['options'])) {
                    foreach ($vItem['options'] as $opt) {
                        SaleItemOption::create([
                            'tenant_id' => $tenantId,
                            'sale_item_id' => $saleItem->id,
                            'group_name' => $opt['group_name'],
                            'option_name' => $opt['value_name'],
                            'price_adjustment' => $opt['adjustment'],
                        ]);
                    }
                }

                // Save manual charges
                if (!empty($vItem['charges'])) {
                    foreach ($vItem['charges'] as $chg) {
                        SaleItemCharge::create([
                            'tenant_id' => $tenantId,
                            'sale_item_id' => $saleItem->id,
                            'description' => $chg['description'],
                            'amount' => $chg['amount'],
                            'quantity' => $chg['quantity'],
                            'total_amount' => $chg['total_amount'],
                            'created_by' => $cashierId,
                        ]);
                    }
                }

                // Inventory stock deduction for retail products
                if ($vItem['type'] === 'product' && !empty($vItem['product'])) {
                    $this->inventoryService->recordMovement(
                        tenantId: $tenantId,
                        branchId: $branchId,
                        productId: $vItem['product']->id,
                        type: 'sale',
                        quantity: -1 * ((int) $vItem['quantity']),
                        unitCost: (float) $vItem['product']->cost_price,
                        referenceType: 'sale',
                        referenceId: $sale->id,
                        notes: "POS Sale: {$sale->invoice_number}",
                        userId: $cashierId,
                        allowNegative: true
                    );
                }

                // Package purchase provisioning
                if ($vItem['type'] === 'package' && $customerId && !empty($vItem['package'])) {
                    $this->packageService->purchasePackage(
                        tenantId: $tenantId,
                        customerId: $customerId,
                        package: $vItem['package'],
                        sale: $sale
                    );
                }

                // Package redemption session deduction
                if ($vItem['type'] === 'package_redemption' && !empty($vItem['customer_package_id'])) {
                    $this->packageService->redeemSession(
                        tenantId: $tenantId,
                        customerPackageId: $vItem['customer_package_id'],
                        serviceId: $vItem['service']->id,
                        staffId: $vItem['staff_id'] ?? null,
                        sale: $sale,
                        notes: "Redeemed via POS invoice {$sale->invoice_number}"
                    );
                }
            }

            // Tenant-isolated dynamic commission calculation with immutable snapshotting
            $sale->load('items');
            $this->commissionService->recordCommissionForSale($sale);

            // 5. Record Payments & Tender Allocations
            $configuredMethods = $this->financeSettingsService->getPaymentMethods($tenantId);
            if (empty($configuredMethods)) {
                throw new InvalidArgumentException("No payment methods are configured for this company. Please configure payment methods in Finance Settings before checkout.");
            }

            $paidTotal = 0.0;
            $paymentMethod = $payload['payment_method'] ?? ($configuredMethods[0] ?? 'Cash');
            $tenders = $payload['tenders'] ?? [];

            // If single payment method supplied
            if (empty($tenders)) {
                $amountToPay = (float) ($payload['paid_amount'] ?? $totalAmount);
                $tenders = [
                    [
                        'method' => $paymentMethod,
                        'amount' => $amountToPay,
                        'reference' => $payload['transaction_reference'] ?? null,
                    ]
                ];
            }

            foreach ($tenders as $tender) {
                $tAmt = max(0.0, (float) ($tender['amount'] ?? 0.0));
                if ($tAmt > 0) {
                    $mName = $tender['method'] ?? $paymentMethod;
                    $isCard = in_array(strtolower($mName), ['card', 'credit_card', 'debit_card'], true);
                    $accCode = $isCard ? '1030' : '1010';
                    $finAccId = \App\Models\FinanceAccount::where('tenant_id', $tenantId)->where('code', $accCode)->value('id');

                    $payment = $sale->payments()->create([
                        'tenant_id' => $tenantId,
                        'branch_id' => $branchId,
                        'payment_number' => 'PAY-POS-' . $sale->id . '-' . rand(100, 999),
                        'direction' => 'IN',
                        'finance_account_id' => $finAccId,
                        'payment_method' => $mName,
                        'amount' => $tAmt,
                        'source_type' => 'SALE',
                        'source_id' => $sale->id,
                        'payee_payer' => $customer?->full_name ?? 'Walk-in Guest',
                        'status' => 'COMPLETED',
                        'transaction_reference' => $tender['reference'] ?? null,
                        'notes' => $tender['notes'] ?? "Processed by user #{$cashierId}",
                        'processed_by' => $cashierId,
                        'payment_date' => now(),
                    ]);

                    $paidTotal += $tAmt;
                }
            }

            // 6. Update Sale Status & Change
            $changeAmount = max(0.0, round($paidTotal - $totalAmount, 2));
            $paymentStatus = $paidTotal >= $totalAmount ? 'paid' : ($paidTotal > 0 ? 'partially_paid' : 'unpaid');

            $sale->update([
                'paid_amount' => $paidTotal,
                'change_amount' => $changeAmount,
                'payment_status' => $paymentStatus,
            ]);

            // Post to Double-Entry Finance Engine
            if ($paidTotal > 0) {
                try {
                    app(\App\Services\FinancePostingService::class)->postSale($sale, [
                        'payment_method' => $paymentMethod,
                        'paid_amount' => $paidTotal,
                        'transaction_reference' => $payload['transaction_reference'] ?? null,
                    ]);
                } catch (\Throwable $e) {
                    \Illuminate\Support\Facades\Log::warning("Finance postSale failed: " . $e->getMessage());
                }
            }

            // 7. Loyalty Points (Earn 1 point per $10 spent)
            if ($customerId && $totalAmount > 0) {
                $pointsEarned = (int) floor($totalAmount / 10);
                if ($pointsEarned > 0) {
                    $currBalance = (int) LoyaltyMovement::withoutGlobalScopes()
                        ->where('tenant_id', $tenantId)
                        ->where('customer_id', $customerId)
                        ->sum('points');

                    LoyaltyMovement::create([
                        'tenant_id' => $tenantId,
                        'customer_id' => $customerId,
                        'points' => $pointsEarned,
                        'type' => 'earn',
                        'balance_after' => $currBalance + $pointsEarned,
                        'reference_type' => 'sale',
                        'reference_id' => $sale->id,
                        'notes' => "Points earned on sale {$sale->invoice_number}",
                    ]);
                }
            }

            // 8. Audit Log
            AuditService::log(
                action: 'pos_sale_completed',
                entityType: 'Sale',
                entityId: $sale->id,
                oldValues: null,
                newValues: [
                    'invoice_number' => $sale->invoice_number,
                    'total_amount' => $totalAmount,
                    'paid_amount' => $paidTotal,
                    'items_count' => count($validatedItems),
                    'customer_id' => $customerId,
                ],
                tenantId: $tenantId,
                userId: $cashierId
            );

            // Return freshly loaded sale with all relationships
            return $sale->load(['items.options', 'items.charges', 'payments', 'customer', 'branch']);
        });
    }

    /**
     * Process a refund with eligibility verification.
     */
    public function processRefund(Sale $sale, array $refundData): Refund
    {
        return DB::transaction(function () use ($sale, $refundData) {
            $sale = Sale::withoutGlobalScopes()
                ->where('id', $sale->id)
                ->where('tenant_id', $sale->tenant_id)
                ->lockForUpdate()
                ->firstOrFail();

            $amount = (float) $refundData['amount'];
            if ($amount <= 0) {
                throw new InvalidArgumentException("Refund amount must be greater than zero.");
            }

            $totalRefundedAlready = (float) $sale->refunds()->sum('amount');
            $maxRefundable = (float) $sale->paid_amount - $totalRefundedAlready;

            if ($amount > $maxRefundable) {
                throw new InvalidArgumentException("Refund amount exceeds eligible paid amount. Maximum refundable is: {$maxRefundable}");
            }

            $refund = $sale->refunds()->create([
                'tenant_id' => $sale->tenant_id,
                'payment_id' => $refundData['payment_id'] ?? null,
                'amount' => $amount,
                'reason' => $refundData['reason'] ?? 'Customer request',
                'processed_by' => auth()->id(),
                'refund_date' => now(),
            ]);

            if (($totalRefundedAlready + $amount) >= (float) $sale->paid_amount) {
                $sale->update(['payment_status' => 'refunded', 'status' => 'refunded']);
            }

            return $refund;
        });
    }

    /**
     * Finalize POS session payment, generate official Sale, record Cash/Card payment,
     * decrement retail inventory, generate commissions, update Finance, and close session.
     */
    public function finalizePosSession(PosSession $session, array $payload): Sale
    {
        return DB::transaction(function () use ($session, $payload) {
            $session = PosSession::withoutGlobalScopes()
                ->where('id', $session->id)
                ->where('tenant_id', $session->tenant_id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($session->status === 'completed' || $session->payment_status === 'paid') {
                throw new RuntimeException("This session has already been completed and paid (Invoice #{$session->sale?->invoice_number}).");
            }

            if ($session->status === 'cancelled') {
                throw new RuntimeException("Cannot checkout a cancelled session.");
            }

            // Verify if there are services, that tasks are completed
            if (!$session->areAllServicesCompleted()) {
                throw new RuntimeException("Cannot finalize payment: Customer still has incomplete service tasks.");
            }

            $tenantId = $session->tenant_id;
            $branchId = $session->branch_id;
            $customerId = $session->customer_id;
            $cashierId = $payload['cashier_id'] ?? auth()->id() ?? $session->created_by;

            // Recalculate totals to be 100% accurate
            $financeSettings = $this->financeSettingsService->getSettings($tenantId);
            $isTaxInclusive = (bool) ($financeSettings['tax_inclusive_pricing'] ?? true);
            $taxRateDefault = (float) $this->financeSettingsService->getTaxRate($tenantId);
            $session->recalculateTotals($isTaxInclusive, $taxRateDefault);

            $totalAmount = (float) $session->total_amount;
            $paymentMethod = $payload['payment_method'] ?? 'Cash'; // Cash or Card only

            if (!in_array(strtoupper($paymentMethod), ['CASH', 'CARD'])) {
                throw new InvalidArgumentException("Final payment supports Cash or Card only.");
            }

            $paidAmount = 0.0;
            $changeAmount = 0.0;
            $tenderReference = $payload['transaction_reference'] ?? null;

            if (strtoupper($paymentMethod) === 'CASH') {
                $paidAmount = max(0.0, (float) ($payload['paid_amount'] ?? $totalAmount));
                if ($paidAmount < $totalAmount) {
                    throw new InvalidArgumentException("Insufficient cash tendered. Total due is " . format_currency($totalAmount) . ", but " . format_currency($paidAmount) . " was provided.");
                }
                $changeAmount = round($paidAmount - $totalAmount, 2);
            } else { // CARD
                // Card paid through external terminal - exact total recorded, no card details stored
                $paidAmount = $totalAmount;
                $changeAmount = 0.0;
                $tenderReference = $tenderReference ?: 'EXT-POS-TERM';
            }

            // Generate unique invoice number within tenant
            $year = date('Y');
            $latestSale = Sale::withoutGlobalScopes()
                ->where('tenant_id', $tenantId)
                ->where('invoice_number', 'like', "INV-{$year}-%")
                ->latest('id')
                ->lockForUpdate()
                ->first();

            $nextSeq = 1001;
            if ($latestSale && preg_match('/INV-\d{4}-(\d+)/', $latestSale->invoice_number, $matches)) {
                $nextSeq = ((int) $matches[1]) + 1;
            }
            $invoiceNumber = "INV-{$year}-" . str_pad((string) $nextSeq, 4, '0', STR_PAD_LEFT);

            // Create completed Sale record
            $sale = Sale::create([
                'tenant_id' => $tenantId,
                'branch_id' => $branchId,
                'customer_id' => $customerId,
                'appointment_id' => $session->appointment_id,
                'invoice_number' => $invoiceNumber,
                'subtotal' => $session->subtotal,
                'discount_amount' => $session->discount_amount,
                'tax_amount' => $session->tax_amount,
                'total_amount' => $totalAmount,
                'paid_amount' => $totalAmount, // revenue collected
                'change_amount' => $changeAmount,
                'status' => 'completed',
                'payment_status' => 'paid',
                'notes' => "Closed from POS Session {$session->session_number}. " . ($session->notes ?? ''),
                'cashier_id' => $cashierId,
                'sale_date' => now(),
            ]);

            // Migrate session items to sale items
            $activeItems = $session->items()->where('status', '!=', 'cancelled')->get();
            foreach ($activeItems as $item) {
                $saleItem = $sale->items()->create([
                    'tenant_id' => $tenantId,
                    'item_type' => $item->item_type,
                    'item_id' => $item->item_id,
                    'name' => $item->name,
                    'method_name' => $item->method_name,
                    'stylist_name' => $item->stylist_name,
                    'stylist_premium' => $item->stylist_premium,
                    'quantity' => $item->quantity,
                    'unit_price' => $item->unit_price,
                    'discount_amount' => $item->discount_amount,
                    'tax_rate' => $item->tax_rate,
                    'tax_amount' => $item->tax_amount,
                    'subtotal' => $item->subtotal,
                    'total_amount' => $item->total_amount,
                    'staff_id' => $item->staff_id,
                    'snapshot_details' => [
                        'session_item_id' => $item->id,
                        'options_snapshot' => $item->options_snapshot,
                        'charges_snapshot' => $item->charges_snapshot,
                        'rental_metadata' => $item->rental_metadata,
                    ],
                ]);

                // Inventory deduction for retail products
                if ($item->item_type === 'product' && $item->item_id) {
                    $product = Product::withoutGlobalScopes()->find($item->item_id);
                    if ($product) {
                        $this->inventoryService->recordMovement(
                            tenantId: $tenantId,
                            branchId: $branchId,
                            productId: $product->id,
                            type: 'sale',
                            quantity: -1 * ((int) $item->quantity),
                            unitCost: (float) $product->cost_price,
                            referenceType: 'sale',
                            referenceId: $sale->id,
                            notes: "POS Sale: {$sale->invoice_number} from {$session->session_number}",
                            userId: $cashierId,
                            allowNegative: true
                        );
                    }
                }

                // If package, provision
                if ($item->item_type === 'package' && $customerId && $item->item_id) {
                    $package = Package::withoutGlobalScopes()->find($item->item_id);
                    if ($package) {
                        $this->packageService->purchasePackage(
                            tenantId: $tenantId,
                            customerId: $customerId,
                            package: $package,
                            sale: $sale
                        );
                    }
                }
            }

            // Record single payment
            $sale->payments()->create([
                'tenant_id' => $tenantId,
                'payment_method' => ucfirst(strtolower($paymentMethod)),
                'amount' => $totalAmount,
                'transaction_reference' => $tenderReference,
                'notes' => "Full payment for {$session->session_number} via " . ucfirst(strtolower($paymentMethod)),
                'processed_by' => $cashierId,
                'payment_date' => now(),
            ]);

            // Calculate Commissions
            $sale->load('items');
            $this->commissionService->recordCommissionForSale($sale);

            // Close POS Session
            $session->update([
                'sale_id' => $sale->id,
                'status' => 'completed',
                'payment_status' => 'paid',
                'cashier_id' => $cashierId,
                'completed_at' => now(),
                'lock_version' => $session->lock_version + 1,
            ]);

            // Link rentals
            $session->rentalTransactions()->update([
                'sale_id' => $sale->id,
            ]);

            // Audit Log
            AuditService::log(
                action: 'pos_session_finalized',
                entityType: 'PosSession',
                entityId: $session->id,
                oldValues: ['status' => 'ready_for_payment', 'payment_status' => 'unpaid'],
                newValues: [
                    'status' => 'completed',
                    'payment_status' => 'paid',
                    'sale_id' => $sale->id,
                    'invoice_number' => $sale->invoice_number,
                    'total_amount' => $totalAmount,
                    'payment_method' => $paymentMethod,
                ],
                tenantId: $tenantId,
                userId: $cashierId
            );

            SessionChangeLog::create([
                'tenant_id' => $tenantId,
                'pos_session_id' => $session->id,
                'user_id' => $cashierId,
                'action' => 'status_changed',
                'description' => "Session finalized with payment ({$paymentMethod}). Invoice {$sale->invoice_number} created. Session closed.",
                'new_values' => ['sale_id' => $sale->id, 'invoice_number' => $sale->invoice_number, 'payment_status' => 'paid'],
                'created_at' => now(),
            ]);

            return $sale->load(['items', 'payments', 'customer', 'branch']);
        });
    }
}
