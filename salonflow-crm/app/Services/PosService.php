<?php

namespace App\Services;

use App\Models\Payment;
use App\Models\Refund;
use App\Models\Sale;
use App\Models\SaleItem;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class PosService
{
    /**
     * Create a new POS sale with line items.
     */
    public function createSale(array $data): Sale
    {
        return DB::transaction(function () use ($data) {
            $invoiceNumber = 'INV-' . strtoupper(bin2hex(random_bytes(4)));

            $subtotal = 0.0;
            $taxAmount = 0.0;
            $discountAmount = $data['discount_amount'] ?? 0.0;

            foreach ($data['items'] as $item) {
                $itemSubtotal = ($item['unit_price'] * $item['quantity']) - ($item['discount_amount'] ?? 0.0);
                $itemTax = $item['tax_amount'] ?? ($itemSubtotal * (($item['tax_rate'] ?? 0.0) / 100));
                $subtotal += $itemSubtotal;
                $taxAmount += $itemTax;
            }

            $totalAmount = max(0.0, ($subtotal - $discountAmount) + $taxAmount);

            $sale = Sale::create([
                'tenant_id' => $data['tenant_id'],
                'branch_id' => $data['branch_id'],
                'customer_id' => $data['customer_id'] ?? null,
                'appointment_id' => $data['appointment_id'] ?? null,
                'invoice_number' => $invoiceNumber,
                'subtotal' => $subtotal,
                'discount_amount' => $discountAmount,
                'tax_amount' => $taxAmount,
                'total_amount' => $totalAmount,
                'paid_amount' => 0.0,
                'change_amount' => 0.0,
                'status' => 'completed',
                'payment_status' => 'unpaid',
                'notes' => $data['notes'] ?? null,
                'cashier_id' => $data['cashier_id'] ?? null,
                'sale_date' => $data['sale_date'] ?? now(),
            ]);

            foreach ($data['items'] as $item) {
                $itemSubtotal = ($item['unit_price'] * $item['quantity']) - ($item['discount_amount'] ?? 0.0);
                $itemTax = $item['tax_amount'] ?? ($itemSubtotal * (($item['tax_rate'] ?? 0.0) / 100));
                $itemTotal = $itemSubtotal + $itemTax;

                $saleItem = $sale->items()->create([
                    'item_type' => $item['item_type'],
                    'item_id' => $item['item_id'] ?? null,
                    'name' => $item['name'],
                    'quantity' => $item['quantity'],
                    'unit_price' => $item['unit_price'],
                    'discount_amount' => $item['discount_amount'] ?? 0.0,
                    'tax_rate' => $item['tax_rate'] ?? 0.0,
                    'tax_amount' => $itemTax,
                    'subtotal' => $itemSubtotal,
                    'total_amount' => $itemTotal,
                    'staff_id' => $item['staff_id'] ?? null,
                ]);

                // Record commission if staff_id is present
                if (!empty($item['staff_id'])) {
                    $commissionRate = $item['commission_rate'] ?? 10.0; // default 10%
                    $commissionAmount = $itemSubtotal * ($commissionRate / 100);

                    $sale->commissions()->create([
                        'tenant_id' => $data['tenant_id'],
                        'staff_id' => $item['staff_id'],
                        'sale_item_id' => $saleItem->id,
                        'rate_percentage' => $commissionRate,
                        'total_commission' => $commissionAmount,
                        'status' => 'pending',
                    ]);
                }
            }

            return $sale;
        });
    }

    /**
     * Record a payment against a sale.
     */
    public function recordPayment(Sale $sale, array $paymentData): Payment
    {
        return DB::transaction(function () use ($sale, $paymentData) {
            // Lock sale record to prevent race conditions
            $sale = Sale::withoutGlobalScopes()
                ->where('id', $sale->id)
                ->where('tenant_id', $sale->tenant_id)
                ->lockForUpdate()
                ->firstOrFail();

            $amount = (float) $paymentData['amount'];

            if ($amount <= 0) {
                throw new InvalidArgumentException("Payment amount must be greater than zero.");
            }

            // Check duplicate reference if provided
            if (!empty($paymentData['transaction_reference'])) {
                $exists = Payment::withoutGlobalScopes()
                    ->where('tenant_id', $sale->tenant_id)
                    ->where('transaction_reference', $paymentData['transaction_reference'])
                    ->exists();

                if ($exists) {
                    throw new InvalidArgumentException("A payment with this transaction reference has already been processed.");
                }
            }

            $payment = $sale->payments()->create([
                'tenant_id' => $sale->tenant_id,
                'payment_method' => $paymentData['payment_method'],
                'amount' => $amount,
                'transaction_reference' => $paymentData['transaction_reference'] ?? null,
                'notes' => $paymentData['notes'] ?? null,
                'processed_by' => $paymentData['processed_by'] ?? null,
                'payment_date' => $paymentData['payment_date'] ?? now(),
            ]);

            $newPaidAmount = (float) $sale->paid_amount + $amount;
            $paymentStatus = 'partially_paid';

            if ($newPaidAmount >= (float) $sale->total_amount) {
                $paymentStatus = 'paid';
            }

            $changeAmount = max(0.0, $newPaidAmount - (float) $sale->total_amount);

            $sale->update([
                'paid_amount' => $newPaidAmount,
                'change_amount' => $changeAmount,
                'payment_status' => $paymentStatus,
            ]);

            return $payment;
        });
    }

    /**
     * Process a refund with strict eligibility checks.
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

            // If specific payment_id is targeted, check payment eligible balance
            $paymentId = $refundData['payment_id'] ?? null;
            if ($paymentId) {
                $payment = Payment::withoutGlobalScopes()
                    ->where('id', $paymentId)
                    ->where('tenant_id', $sale->tenant_id)
                    ->where('sale_id', $sale->id)
                    ->lockForUpdate()
                    ->firstOrFail();

                $paymentRefundedAlready = (float) $payment->refunds()->sum('amount');
                $paymentEligible = (float) $payment->amount - $paymentRefundedAlready;

                if ($amount > $paymentEligible) {
                    throw new InvalidArgumentException("Refund amount exceeds the eligible balance of this specific payment.");
                }
            }

            $refund = $sale->refunds()->create([
                'tenant_id' => $sale->tenant_id,
                'payment_id' => $paymentId,
                'amount' => $amount,
                'reason' => $refundData['reason'] ?? null,
                'processed_by' => $refundData['processed_by'] ?? null,
                'refund_date' => $refundData['refund_date'] ?? now(),
            ]);

            if (($totalRefundedAlready + $amount) >= (float) $sale->paid_amount) {
                $sale->update(['payment_status' => 'refunded', 'status' => 'refunded']);
            }

            return $refund;
        });
    }
}
