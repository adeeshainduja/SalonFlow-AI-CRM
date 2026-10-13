<?php

namespace App\Services;

use App\Models\CustomerPackage;
use App\Models\Package;
use App\Models\PackageRedemption;
use App\Models\Sale;
use App\Models\Service;
use App\Models\Staff;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class PackageService
{
    /**
     * Provision a package purchase for a customer.
     */
    public function purchasePackage(int $tenantId, int $customerId, Package $package, ?Sale $sale = null): CustomerPackage
    {
        if ($package->tenant_id !== $tenantId) {
            throw new InvalidArgumentException("Package does not belong to active company.");
        }

        $expiresAt = null;
        if ($package->validity_days > 0) {
            $expiresAt = now()->addDays($package->validity_days);
        }

        return CustomerPackage::create([
            'tenant_id' => $tenantId,
            'customer_id' => $customerId,
            'package_id' => $package->id,
            'sale_id' => $sale?->id,
            'total_sessions' => $package->sessions_count ?: 1,
            'used_sessions' => 0,
            'remaining_sessions' => $package->sessions_count ?: 1,
            'expires_at' => $expiresAt,
            'status' => 'active',
        ]);
    }

    /**
     * Redeem a prepaid treatment session from an active customer package.
     */
    public function redeemSession(
        int $tenantId,
        int $customerPackageId,
        int $serviceId,
        ?int $staffId = null,
        ?Sale $sale = null,
        ?string $notes = null
    ): PackageRedemption {
        return DB::transaction(function () use ($tenantId, $customerPackageId, $serviceId, $staffId, $sale, $notes) {
            $customerPackage = CustomerPackage::withoutGlobalScopes()
                ->where('id', $customerPackageId)
                ->where('tenant_id', $tenantId)
                ->lockForUpdate()
                ->firstOrFail();

            if ($customerPackage->status !== 'active' || $customerPackage->remaining_sessions <= 0) {
                throw new InvalidArgumentException("This package has no remaining sessions available for redemption.");
            }

            if ($customerPackage->expires_at && $customerPackage->expires_at->isPast()) {
                $customerPackage->update(['status' => 'expired']);
                throw new InvalidArgumentException("This prepaid package has expired.");
            }

            // Decrement session
            $newRemaining = $customerPackage->remaining_sessions - 1;
            $newUsed = $customerPackage->used_sessions + 1;
            $newStatus = $newRemaining <= 0 ? 'fully_redeemed' : 'active';

            $customerPackage->update([
                'used_sessions' => $newUsed,
                'remaining_sessions' => $newRemaining,
                'status' => $newStatus,
            ]);

            return PackageRedemption::create([
                'tenant_id' => $tenantId,
                'customer_package_id' => $customerPackage->id,
                'sale_id' => $sale?->id,
                'service_id' => $serviceId,
                'staff_id' => $staffId,
                'redeemed_at' => now(),
                'notes' => $notes,
            ]);
        });
    }
}
