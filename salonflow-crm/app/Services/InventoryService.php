<?php

namespace App\Services;

use App\Models\BranchStock;
use App\Models\Product;
use App\Models\StockMovement;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class InventoryService
{
    /**
     * Adjust or update stock with row-level locking and audit trail.
     */
    public function recordMovement(
        int $tenantId,
        int $branchId,
        int $productId,
        string $type,
        int $quantity, // positive to increase, negative to decrease
        float $unitCost = 0.0,
        ?string $referenceType = null,
        ?int $referenceId = null,
        ?string $notes = null,
        ?int $userId = null,
        bool $allowNegative = false
    ): StockMovement {
        return DB::transaction(function () use (
            $tenantId,
            $branchId,
            $productId,
            $type,
            $quantity,
            $unitCost,
            $referenceType,
            $referenceId,
            $notes,
            $userId,
            $allowNegative
        ) {
            // Find or create branch stock row and lock it for update
            $branchStock = BranchStock::withoutGlobalScopes()
                ->where('tenant_id', $tenantId)
                ->where('branch_id', $branchId)
                ->where('product_id', $productId)
                ->lockForUpdate()
                ->first();

            if (!$branchStock) {
                // Ensure product exists and belongs to tenant
                Product::withoutGlobalScopes()
                    ->where('id', $productId)
                    ->where('tenant_id', $tenantId)
                    ->firstOrFail();

                $branchStock = BranchStock::create([
                    'tenant_id' => $tenantId,
                    'branch_id' => $branchId,
                    'product_id' => $productId,
                    'current_stock' => 0,
                    'reserved_stock' => 0,
                    'alert_threshold' => 5,
                ]);

                // Re-lock the newly created row
                $branchStock = BranchStock::withoutGlobalScopes()
                    ->where('id', $branchStock->id)
                    ->lockForUpdate()
                    ->first();
            }

            $newStock = $branchStock->current_stock + $quantity;

            if ($newStock < 0 && !$allowNegative) {
                throw new InvalidArgumentException(
                    "Insufficient stock for product #{$productId} at branch #{$branchId}. Available: {$branchStock->current_stock}, Requested reduction: " . abs($quantity)
                );
            }

            // Update branch stock
            $branchStock->update([
                'current_stock' => $newStock,
            ]);

            // Create immutable stock movement record
            return StockMovement::create([
                'tenant_id' => $tenantId,
                'branch_id' => $branchId,
                'product_id' => $productId,
                'type' => $type,
                'quantity' => $quantity,
                'unit_cost' => $unitCost,
                'reference_type' => $referenceType,
                'reference_id' => $referenceId,
                'notes' => $notes,
                'user_id' => $userId,
            ]);
        });
    }
}
