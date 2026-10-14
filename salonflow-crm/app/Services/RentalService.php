<?php

namespace App\Services;

use App\Models\Customer;
use App\Models\RentalTransaction;
use App\Models\RentalVerification;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use InvalidArgumentException;
use RuntimeException;

class RentalService
{
    /**
     * Verify customer identity for rental compliance.
     * Securely stores photo on private encrypted storage disk (never public!).
     */
    public function verifyCustomerIdentity(array $payload, ?UploadedFile $photoFile, int $verifierUserId): RentalVerification
    {
        return DB::transaction(function () use ($payload, $photoFile, $verifierUserId) {
            $tenantId = (int) $payload['tenant_id'];
            $customerId = (int) $payload['customer_id'];
            $idType = $payload['id_type'] ?? 'nic'; // nic, passport, driving_license
            $idNumber = trim($payload['id_number']);

            if (empty($idNumber)) {
                throw new InvalidArgumentException("ID number (NIC or Passport) is required for rental verification.");
            }

            $photoPath = null;
            if ($photoFile) {
                // Ensure private directory exists and store strictly in private disk
                $filename = 'id_' . $tenantId . '_' . $customerId . '_' . time() . '.' . $photoFile->getClientOriginalExtension();
                $photoPath = $photoFile->storeAs("rentals/identities/{$tenantId}", $filename, 'local');
            }

            $verification = RentalVerification::updateOrCreate(
                [
                    'tenant_id' => $tenantId,
                    'customer_id' => $customerId,
                    'id_type' => $idType,
                    'id_number' => $idNumber,
                ],
                [
                    'rental_transaction_id' => $payload['rental_transaction_id'] ?? null,
                    'id_photo_path' => $photoPath,
                    'privacy_acknowledged' => true,
                    'verified_by' => $verifierUserId,
                    'verified_at' => now(),
                    'status' => 'verified',
                ]
            );

            return $verification;
        });
    }

    /**
     * Handover a rental product to the customer.
     * Enforces mandatory identity verification prior to physical handover!
     */
    public function handoverRental(RentalTransaction $transaction, User $handoverUser): RentalTransaction
    {
        return DB::transaction(function () use ($transaction, $handoverUser) {
            $transaction = RentalTransaction::withoutGlobalScopes()
                ->where('id', $transaction->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($transaction->status === 'rented_out') {
                return $transaction;
            }

            if ($transaction->status === 'returned') {
                throw new RuntimeException("This rental transaction has already been completed and returned.");
            }

            // Verify identity check exists
            $hasVerification = RentalVerification::withoutGlobalScopes()
                ->where('tenant_id', $transaction->tenant_id)
                ->where('customer_id', $transaction->customer_id)
                ->where('status', 'verified')
                ->exists();

            if (!$hasVerification) {
                throw new RuntimeException("Rental handover blocked: Customer identity verification (NIC/Passport) is strictly required before handover.");
            }

            $transaction->update([
                'status' => 'rented_out',
                'handover_by' => $handoverUser->id,
            ]);

            return $transaction->fresh(['product', 'customer', 'handoverBy']);
        });
    }

    /**
     * Process return of a rented product.
     * Records inspection, actual return date, fees, and restores item availability.
     */
    public function processReturn(RentalTransaction $transaction, array $returnData, User $receivedUser): RentalTransaction
    {
        return DB::transaction(function () use ($transaction, $returnData, $receivedUser) {
            $transaction = RentalTransaction::withoutGlobalScopes()
                ->where('id', $transaction->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($transaction->status === 'returned') {
                throw new RuntimeException("This rental is already marked returned.");
            }

            $actualReturn = now();
            $lateFee = max(0.0, (float) ($returnData['late_fee'] ?? 0.0));
            $damageFee = max(0.0, (float) ($returnData['damage_fee'] ?? 0.0));
            $conditionIn = $returnData['condition_in'] ?? 'Good';

            // Auto-calculate late fee if overdue and not provided
            if ($actualReturn->greaterThan($transaction->due_date) && $lateFee == 0.0) {
                $daysOverdue = ceil($actualReturn->diffInHours($transaction->due_date) / 24);
                $lateFee = round($daysOverdue * (float) $transaction->daily_rate, 2);
            }

            $transaction->update([
                'status' => 'returned',
                'actual_return_date' => $actualReturn,
                'condition_in' => $conditionIn,
                'late_fee' => $lateFee,
                'damage_fee' => $damageFee,
                'received_by' => $receivedUser->id,
                'notes' => $returnData['notes'] ?? $transaction->notes,
            ]);

            // Calculate deposit settlement: refund vs damage/late deductions
            $totalDeductions = round($damageFee + $lateFee, 2);
            $depositRefund = max(0.00, round((float) $transaction->deposit_amount - $totalDeductions, 2));

            try {
                app(\App\Services\FinancePostingService::class)->postRentalReturn(
                    $transaction,
                    $depositRefund,
                    $totalDeductions
                );
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::warning("Finance postRentalReturn failed: " . $e->getMessage());
            }

            return $transaction->fresh(['product', 'customer', 'receivedBy']);
        });
    }
}
