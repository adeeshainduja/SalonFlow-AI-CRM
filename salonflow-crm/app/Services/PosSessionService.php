<?php

namespace App\Services;

use App\Models\Branch;
use App\Models\Customer;
use App\Models\Package;
use App\Models\PosSession;
use App\Models\PosSessionItem;
use App\Models\Product;
use App\Models\RentalTransaction;
use App\Models\Service;
use App\Models\ServiceTask;
use App\Models\SessionChangeLog;
use App\Models\Staff;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use RuntimeException;

class PosSessionService
{
    public function __construct(
        protected ServicePricingService $pricingService = new ServicePricingService(),
        protected CompanyFinanceSettingsService $financeSettingsService = new CompanyFinanceSettingsService(),
        protected StaffTaskService $staffTaskService = new StaffTaskService(),
        protected RentalService $rentalService = new RentalService()
    ) {}

    /**
     * Get next sequential session number (e.g., POS-2026-1001)
     */
    public function generateSessionNumber(int $tenantId): string
    {
        $year = date('Y');
        $latest = PosSession::withoutGlobalScopes()
            ->where('tenant_id', $tenantId)
            ->where('session_number', 'like', "POS-{$year}-%")
            ->latest('id')
            ->lockForUpdate()
            ->first();

        $nextSeq = 1001;
        if ($latest && preg_match('/POS-\d{4}-(\d+)/', $latest->session_number, $matches)) {
            $nextSeq = ((int) $matches[1]) + 1;
        }

        return "POS-{$year}-" . str_pad((string) $nextSeq, 4, '0', STR_PAD_LEFT);
    }

    /**
     * List all active, open sessions for a branch
     */
    public function getActiveSessions(int $tenantId, int $branchId): Collection
    {
        return PosSession::withoutGlobalScopes()
            ->where('tenant_id', $tenantId)
            ->where('branch_id', $branchId)
            ->whereIn('status', ['draft', 'confirmed', 'in_service', 'ready_for_payment'])
            ->with([
                'customer',
                'branch',
                'items.staff',
                'tasks.staff',
                'creator',
                'cashier'
            ])
            ->latest('updated_at')
            ->get()
            ->map(function (PosSession $session) {
                $assignedStaff = $session->tasks
                    ->filter(fn($t) => $t->staff !== null)
                    ->map(fn($t) => $t->staff->full_name)
                    ->unique()
                    ->values()
                    ->all();

                return [
                    'id' => $session->id,
                    'session_number' => $session->session_number,
                    'customer_id' => $session->customer_id,
                    'customer_name' => $session->customer?->full_name ?? 'Walk-in Guest',
                    'customer_phone' => $session->customer?->phone ?? '',
                    'status' => $session->status,
                    'payment_status' => $session->payment_status,
                    'items_count' => $session->items->where('status', '!=', 'cancelled')->count(),
                    'services_count' => $session->items->where('item_type', 'service')->where('status', '!=', 'cancelled')->count(),
                    'tasks_count' => $session->tasks->where('status', '!=', 'cancelled')->count(),
                    'tasks_completed' => $session->tasks->where('status', 'completed')->count(),
                    'assigned_staff' => $assignedStaff,
                    'subtotal' => (float) $session->subtotal,
                    'discount_amount' => (float) $session->discount_amount,
                    'tax_amount' => (float) $session->tax_amount,
                    'total_amount' => (float) $session->total_amount,
                    'total_formatted' => format_currency($session->total_amount),
                    'lock_version' => $session->lock_version,
                    'created_at' => $session->created_at?->setTimezone(sl_timezone())->format('d/m/Y h:i A'),
                    'updated_at' => $session->updated_at?->setTimezone(sl_timezone())->format('d/m/Y h:i A'),
                    'last_updated_human' => $session->updated_at?->diffForHumans() ?? 'Just now',
                ];
            });
    }

    /**
     * Load an open POS session by ID scoped strictly to tenant.
     */
    public function loadSession(int $sessionId, int $tenantId): PosSession
    {
        return PosSession::withoutGlobalScopes()
            ->where('id', $sessionId)
            ->where('tenant_id', $tenantId)
            ->with(['items.staff', 'tasks.staff', 'customer', 'branch'])
            ->firstOrFail();
    }

    /**
     * Auto-save or update a POS session with optimistic concurrency control.
     */
    public function autoSaveSession(array $payload, int $userId): PosSession
    {
        return DB::transaction(function () use ($payload, $userId) {
            $tenantId = (int) $payload['tenant_id'];
            $branchId = (int) $payload['branch_id'];
            $customerId = !empty($payload['customer_id']) ? (int) $payload['customer_id'] : null;
            $sessionId = !empty($payload['session_id']) ? (int) $payload['session_id'] : null;
            $clientLockVersion = isset($payload['lock_version']) ? (int) $payload['lock_version'] : null;

            $financeSettings = $this->financeSettingsService->getSettings($tenantId);
            $isTaxInclusive = (bool) ($financeSettings['tax_inclusive_pricing'] ?? true);
            $taxRateDefault = (float) $this->financeSettingsService->getTaxRate($tenantId);

            if ($sessionId) {
                $session = PosSession::withoutGlobalScopes()
                    ->where('id', $sessionId)
                    ->where('tenant_id', $tenantId)
                    ->lockForUpdate()
                    ->firstOrFail();

                // Optimistic concurrency check
                if ($clientLockVersion !== null && $session->lock_version !== $clientLockVersion) {
                    throw new RuntimeException("Concurrent edit conflict: this session was modified on another terminal. Please reload before saving.");
                }

                if (in_array($session->status, ['completed', 'cancelled'])) {
                    throw new RuntimeException("Cannot edit a {$session->status} session.");
                }

                $session->customer_id = $customerId;
                $session->branch_id = $branchId;
                $session->notes = $payload['notes'] ?? $session->notes;
                $session->discount_amount = max(0.0, (float) ($payload['discount_amount'] ?? $session->discount_amount));
                $session->lock_version += 1;
                $session->save();
            } else {
                $sessionNumber = $this->generateSessionNumber($tenantId);
                $session = PosSession::create([
                    'tenant_id' => $tenantId,
                    'branch_id' => $branchId,
                    'customer_id' => $customerId,
                    'session_number' => $sessionNumber,
                    'status' => 'draft',
                    'payment_status' => 'unpaid',
                    'subtotal' => 0.00,
                    'discount_amount' => max(0.0, (float) ($payload['discount_amount'] ?? 0.0)),
                    'tax_amount' => 0.00,
                    'total_amount' => 0.00,
                    'notes' => $payload['notes'] ?? null,
                    'lock_version' => 1,
                    'created_by' => $userId,
                    'cashier_id' => $userId,
                    'session_metadata' => $payload['metadata'] ?? [],
                    'started_at' => now(),
                ]);

                SessionChangeLog::create([
                    'tenant_id' => $tenantId,
                    'pos_session_id' => $session->id,
                    'user_id' => $userId,
                    'action' => 'created',
                    'description' => "Session {$session->session_number} initialized as Draft.",
                    'new_values' => ['customer_id' => $customerId, 'branch_id' => $branchId],
                    'created_at' => now(),
                ]);
            }

            // Sync items if provided
            if (isset($payload['items']) && is_array($payload['items'])) {
                $this->syncSessionItems($session, $payload['items'], $userId, $isTaxInclusive, $taxRateDefault);
            }

            $session->recalculateTotals($isTaxInclusive, $taxRateDefault);

            return $session->fresh(['items.staff', 'tasks.staff', 'customer', 'branch']);
        });
    }

    /**
     * Sync items in a session safely
     */
    protected function syncSessionItems(PosSession $session, array $itemsData, int $userId, bool $isTaxInclusive, float $taxRateDefault): void
    {
        $existingItems = $session->items()->where('status', '!=', 'cancelled')->get()->keyBy('id');
        $processedItemIds = [];

        foreach ($itemsData as $itemData) {
            $itemId = !empty($itemData['id']) && $existingItems->has($itemData['id'])
                ? (int) $itemData['id']
                : (!empty($itemData['session_item_id']) && $existingItems->has($itemData['session_item_id']) ? (int) $itemData['session_item_id'] : null);
            $type = $itemData['type'] ?? $itemData['item_type'] ?? 'service'; // service, product, package, rental
            $rawId = (int) ($itemData['item_id'] ?? $itemData['service_id'] ?? $itemData['product_id'] ?? $itemData['package_id'] ?? 0);
            if ($rawId <= 0 && !empty($itemData['id']) && !$existingItems->has($itemData['id'])) {
                $rawId = (int) $itemData['id'];
            }
            $qty = max(1.0, (float) ($itemData['quantity'] ?? $itemData['qty'] ?? 1.0));
            $staffId = !empty($itemData['staff_id']) ? (int) $itemData['staff_id'] : null;
            $methodId = !empty($itemData['method_id']) ? (int) $itemData['method_id'] : null;

            $itemName = (!empty($itemData['name']) && $itemData['name'] !== 'undefined')
                ? $itemData['name']
                : ((!empty($itemData['item_name']) && $itemData['item_name'] !== 'undefined') ? $itemData['item_name'] : 'Item');
            $unitPrice = (float) ($itemData['unit_price'] ?? $itemData['price'] ?? 0.0);
            $stylistName = $itemData['stylist_name'] ?? $itemData['staff_name'] ?? null;
            $stylistPremium = (float) ($itemData['stylist_premium'] ?? 0.0);
            $methodName = $itemData['method_name'] ?? null;
            $optionsSnapshot = $itemData['options'] ?? $itemData['options_snapshot'] ?? null;
            $chargesSnapshot = $itemData['charges'] ?? $itemData['charges_snapshot'] ?? null;
            $rentalMeta = $itemData['rental_metadata'] ?? null;

            // Preserve existing item attributes if incoming payload has missing/default values
            if ($itemId && $existingItems->has($itemId)) {
                $prev = $existingItems->get($itemId);
                if ($rawId <= 0 && $prev->item_id > 0) $rawId = $prev->item_id;
                if ($itemName === 'Item' && $prev->name && $prev->name !== 'Item' && $prev->name !== 'undefined') $itemName = $prev->name;
                if ($unitPrice <= 0.0 && $prev->unit_price > 0.0) $unitPrice = (float) $prev->unit_price;
                if (!$staffId && $prev->staff_id) $staffId = $prev->staff_id;
                if (!$stylistName && $prev->stylist_name) $stylistName = $prev->stylist_name;
                if (!$optionsSnapshot && $prev->options_snapshot) $optionsSnapshot = $prev->options_snapshot;
                if (!$chargesSnapshot && $prev->charges_snapshot) $chargesSnapshot = $prev->charges_snapshot;
                if (!$rentalMeta && $prev->rental_metadata) $rentalMeta = $prev->rental_metadata;
                if (!$methodId && $prev->method_id) $methodId = $prev->method_id;
                if (!$methodName && $prev->method_name) $methodName = $prev->method_name;
            }

            if ($staffId && empty($stylistName)) {
                $st = Staff::withoutGlobalScopes()->find($staffId);
                if ($st) $stylistName = $st->full_name;
            }

            if ($type === 'service' && $rawId > 0) {
                $service = Service::withoutGlobalScopes()
                    ->where('id', $rawId)
                    ->where('tenant_id', $session->tenant_id)
                    ->first();

                if ($service) {
                    $itemName = $service->name;
                    $breakdown = $this->pricingService->calculate(
                        tenantId: $session->tenant_id,
                        service: $service,
                        methodId: $methodId,
                        optionValueIds: $itemData['option_value_ids'] ?? [],
                        staffId: $staffId,
                        customCharges: $itemData['custom_charges'] ?? [],
                        taxRate: $taxRateDefault
                    );

                    $unitPrice = (float) $breakdown['final_service_price'];
                    $stylistName = $breakdown['stylist']['name'] ?? $stylistName;
                    $stylistPremium = (float) $breakdown['stylist_premium'];
                    $methodName = $breakdown['method']['name'] ?? $methodName;
                    $optionsSnapshot = $breakdown['options'] ?? $optionsSnapshot;
                    $chargesSnapshot = $breakdown['custom_charges'] ?? $chargesSnapshot;
                }
            } elseif ($type === 'product' && $rawId > 0) {
                $product = Product::withoutGlobalScopes()
                    ->where('id', $rawId)
                    ->where('tenant_id', $session->tenant_id)
                    ->first();
                if ($product) {
                    $itemName = $product->name;
                    $unitPrice = (float) $product->unit_price;
                }
            } elseif ($type === 'package' && $rawId > 0) {
                $package = Package::withoutGlobalScopes()
                    ->where('id', $rawId)
                    ->where('tenant_id', $session->tenant_id)
                    ->first();
                if ($package) {
                    $itemName = $package->name;
                    $unitPrice = (float) $package->price;
                }
            } elseif ($type === 'rental' && $rawId > 0) {
                $product = Product::withoutGlobalScopes()
                    ->where('id', $rawId)
                    ->where('tenant_id', $session->tenant_id)
                    ->first();
                if ($product) {
                    $itemName = "[Rental] " . $product->name;
                    $dailyRate = (float) ($rentalMeta['daily_rate'] ?? $product->unit_price);
                    $days = max(1, (int) ($rentalMeta['total_days'] ?? 1));
                    $unitPrice = $dailyRate * $days;
                }
            }

            $lineDiscount = max(0.0, (float) ($itemData['discount_amount'] ?? 0.0));
            $lineGross = round(($unitPrice * $qty) - $lineDiscount, 2);

            if ($isTaxInclusive) {
                $lineTax = ($taxRateDefault > 0) ? round($lineGross - ($lineGross / (1 + ($taxRateDefault / 100))), 2) : 0.0;
                $lineSubtotal = round($lineGross - $lineTax, 2);
                $lineTotal = $lineGross;
            } else {
                $lineSubtotal = $lineGross;
                $lineTax = ($taxRateDefault > 0) ? round($lineSubtotal * ($taxRateDefault / 100), 2) : 0.0;
                $lineTotal = round($lineSubtotal + $lineTax, 2);
            }

            $itemFields = [
                'tenant_id' => $session->tenant_id,
                'item_type' => $type,
                'item_id' => $rawId,
                'name' => $itemName,
                'quantity' => $qty,
                'unit_price' => $unitPrice,
                'discount_amount' => $lineDiscount,
                'tax_rate' => $taxRateDefault,
                'tax_amount' => $lineTax,
                'subtotal' => $lineSubtotal,
                'total_amount' => $lineTotal,
                'staff_id' => $staffId,
                'stylist_name' => $stylistName,
                'stylist_premium' => $stylistPremium,
                'method_id' => $methodId,
                'method_name' => $methodName,
                'options_snapshot' => $optionsSnapshot,
                'charges_snapshot' => $chargesSnapshot,
                'rental_metadata' => $rentalMeta,
            ];

            if ($itemId) {
                $existingItem = $existingItems->get($itemId);
                $existingItem->update($itemFields);
                $processedItemIds[] = $itemId;
            } else {
                $newItem = $session->items()->create($itemFields);
                $processedItemIds[] = $newItem->id;

                SessionChangeLog::create([
                    'tenant_id' => $session->tenant_id,
                    'pos_session_id' => $session->id,
                    'user_id' => $userId,
                    'action' => 'item_added',
                    'description' => "Added {$type}: {$itemName} (x{$qty}) for " . format_currency($lineTotal),
                    'new_values' => $itemFields,
                    'created_at' => now(),
                ]);
            }
        }

        // Cancel items that were removed from the active cart if they haven't been started
        foreach ($existingItems as $oldId => $oldItem) {
            if (!in_array($oldId, $processedItemIds)) {
                // If service task is already in-progress or completed, don't silently remove
                $task = $oldItem->serviceTask;
                if ($task && in_array($task->status, ['in_progress', 'completed'])) {
                    throw new RuntimeException("Cannot remove item '{$oldItem->name}' because its service task is already {$task->status}. Manager authorization is required.");
                }

                $oldItem->update(['status' => 'cancelled']);
                if ($task) {
                    $task->update(['status' => 'cancelled']);
                }

                SessionChangeLog::create([
                    'tenant_id' => $session->tenant_id,
                    'pos_session_id' => $session->id,
                    'user_id' => $userId,
                    'action' => 'item_removed',
                    'description' => "Removed {$oldItem->item_type}: {$oldItem->name}",
                    'old_values' => $oldItem->toArray(),
                    'created_at' => now(),
                ]);
            }
        }
    }

    /**
     * Stage A: Confirm order & send customer to service.
     * Generates service tasks, sets staff availability, reserves time slots.
     * Customer proceeds to receive services without paying yet!
     */
    public function confirmAndSendToService(PosSession $session, int $userId): PosSession
    {
        return DB::transaction(function () use ($session, $userId) {
            $session = PosSession::withoutGlobalScopes()
                ->where('id', $session->id)
                ->where('tenant_id', $session->tenant_id)
                ->lockForUpdate()
                ->firstOrFail();

            if (in_array($session->status, ['completed', 'cancelled'])) {
                throw new RuntimeException("Cannot confirm a {$session->status} session.");
            }

            $activeItems = $session->items()->where('status', '!=', 'cancelled')->get();
            if ($activeItems->isEmpty()) {
                throw new InvalidArgumentException("Cannot confirm an empty session. Please add services or products.");
            }

            $serviceItems = $activeItems->where('item_type', 'service');
            $packageItems = $activeItems->where('item_type', 'package');
            $rentalItems = $activeItems->where('item_type', 'rental');

            $taskIndex = 1;
            $hasImmediateService = false;

            // 1. Create tasks for individual service items
            foreach ($serviceItems as $sItem) {
                $service = Service::withoutGlobalScopes()->find($sItem->item_id);
                $duration = $service ? $service->duration_minutes : 45;
                $scheduledStart = $sItem->scheduled_start_time ?: now();
                $scheduledEnd = $sItem->scheduled_end_time ?: (clone $scheduledStart)->addMinutes($duration);

                // Prevent double booking conflict if staff assigned
                if ($sItem->staff_id) {
                    $this->staffTaskService->validateNoConflict(
                        tenantId: $session->tenant_id,
                        staffId: $sItem->staff_id,
                        start: $scheduledStart,
                        end: $scheduledEnd
                    );
                }

                $taskNumber = "TSK-{$session->session_number}-" . str_pad((string) $taskIndex++, 2, '0', STR_PAD_LEFT);

                // Check if task already exists for this item
                $task = ServiceTask::withoutGlobalScopes()
                    ->where('pos_session_item_id', $sItem->id)
                    ->first();

                if (!$task) {
                    $task = ServiceTask::create([
                        'tenant_id' => $session->tenant_id,
                        'branch_id' => $session->branch_id,
                        'pos_session_id' => $session->id,
                        'pos_session_item_id' => $sItem->id,
                        'customer_id' => $session->customer_id,
                        'service_id' => $sItem->item_id,
                        'staff_id' => $sItem->staff_id,
                        'task_number' => $taskNumber,
                        'status' => 'scheduled',
                        'scheduled_start' => $scheduledStart,
                        'scheduled_end' => $scheduledEnd,
                        'duration_minutes' => $duration,
                        'created_by' => $userId,
                    ]);
                }

                $sItem->update(['status' => 'pending']);
                $hasImmediateService = true;
            }

            // 2. Explode Packages into individual Service Tasks
            foreach ($packageItems as $pkgItem) {
                $package = Package::withoutGlobalScopes()
                    ->with('items.service')
                    ->find($pkgItem->item_id);

                if ($package && $package->items->isNotEmpty()) {
                    foreach ($package->items as $pSubItem) {
                        $subService = $pSubItem->service;
                        if (!$subService) continue;

                        $duration = $subService->duration_minutes ?: 45;
                        $taskNumber = "TSK-PKG-{$session->session_number}-" . str_pad((string) $taskIndex++, 2, '0', STR_PAD_LEFT);

                        // Create dummy session child item for tracking task
                        $childItem = PosSessionItem::create([
                            'pos_session_id' => $session->id,
                            'tenant_id' => $session->tenant_id,
                            'item_type' => 'service',
                            'item_id' => $subService->id,
                            'name' => "{$subService->name} (Part of {$package->name})",
                            'quantity' => 1.0,
                            'unit_price' => 0.00, // bundled in package price
                            'discount_amount' => 0.00,
                            'tax_rate' => 0.00,
                            'tax_amount' => 0.00,
                            'subtotal' => 0.00,
                            'total_amount' => 0.00,
                            'staff_id' => $pkgItem->staff_id,
                            'status' => 'pending',
                            'package_parent_id' => $pkgItem->id,
                        ]);

                        ServiceTask::create([
                            'tenant_id' => $session->tenant_id,
                            'branch_id' => $session->branch_id,
                            'pos_session_id' => $session->id,
                            'pos_session_item_id' => $childItem->id,
                            'customer_id' => $session->customer_id,
                            'service_id' => $subService->id,
                            'staff_id' => $pkgItem->staff_id,
                            'task_number' => $taskNumber,
                            'status' => 'scheduled',
                            'scheduled_start' => now(),
                            'scheduled_end' => now()->addMinutes($duration),
                            'duration_minutes' => $duration,
                            'created_by' => $userId,
                        ]);

                        $hasImmediateService = true;
                    }
                }
            }

            // 3. Register Rental Reservations
            foreach ($rentalItems as $rItem) {
                $rentalMeta = $rItem->rental_metadata ?? [];
                $startDate = !empty($rentalMeta['start_date']) ? Carbon::parse($rentalMeta['start_date']) : now();
                $days = max(1, (int) ($rentalMeta['total_days'] ?? 1));
                $dueDate = !empty($rentalMeta['due_date']) ? Carbon::parse($rentalMeta['due_date']) : (clone $startDate)->addDays($days);

                RentalTransaction::create([
                    'tenant_id' => $session->tenant_id,
                    'branch_id' => $session->branch_id,
                    'pos_session_id' => $session->id,
                    'pos_session_item_id' => $rItem->id,
                    'customer_id' => $session->customer_id,
                    'product_id' => $rItem->item_id,
                    'rental_number' => "RNT-" . date('Y') . "-" . rand(10000, 99999),
                    'status' => 'reserved',
                    'start_date' => $startDate,
                    'due_date' => $dueDate,
                    'daily_rate' => (float) ($rentalMeta['daily_rate'] ?? 0.0),
                    'total_days' => $days,
                    'deposit_amount' => (float) ($rentalMeta['deposit_amount'] ?? 0.0),
                    'condition_out' => $rentalMeta['condition'] ?? 'Good',
                    'notes' => $rentalMeta['notes'] ?? null,
                ]);
            }

            // Update session status: if services are queued, in_service; if only retail, ready_for_payment
            $newStatus = $hasImmediateService ? 'in_service' : 'ready_for_payment';

            $session->update([
                'status' => $newStatus,
                'started_at' => $session->started_at ?: now(),
                'lock_version' => $session->lock_version + 1,
            ]);

            SessionChangeLog::create([
                'tenant_id' => $session->tenant_id,
                'pos_session_id' => $session->id,
                'user_id' => $userId,
                'action' => 'status_changed',
                'description' => "Order confirmed. Customer sent to service (Status: {$newStatus}). Unpaid bill maintained.",
                'new_values' => ['status' => $newStatus, 'payment_status' => 'unpaid'],
                'created_at' => now(),
            ]);

            return $session->fresh(['items.staff', 'tasks.staff', 'customer', 'branch']);
        });
    }

    /**
     * Add an item to an open unpaid session mid-visit.
     * If session was already 'ready_for_payment', reverts it to 'in_service' if service added!
     */
    public function addItemToSession(PosSession $session, array $itemData, int $userId): PosSessionItem
    {
        return DB::transaction(function () use ($session, $itemData, $userId) {
            $session = PosSession::withoutGlobalScopes()
                ->where('id', $session->id)
                ->where('tenant_id', $session->tenant_id)
                ->lockForUpdate()
                ->firstOrFail();

            if (in_array($session->status, ['completed', 'cancelled'])) {
                throw new RuntimeException("Cannot add items to a {$session->status} session.");
            }

            $financeSettings = $this->financeSettingsService->getSettings($session->tenant_id);
            $isTaxInclusive = (bool) ($financeSettings['tax_inclusive_pricing'] ?? true);
            $taxRateDefault = (float) $this->financeSettingsService->getTaxRate($session->tenant_id);

            $type = $itemData['type'] ?? 'service';
            $rawId = (int) ($itemData['item_id'] ?? 0);
            $qty = max(1.0, (float) ($itemData['quantity'] ?? 1.0));
            $staffId = !empty($itemData['staff_id']) ? (int) $itemData['staff_id'] : null;
            $methodId = !empty($itemData['method_id']) ? (int) $itemData['method_id'] : null;

            $itemName = $itemData['name'] ?? 'Add-on Item';
            $unitPrice = (float) ($itemData['unit_price'] ?? 0.0);
            $stylistName = null;
            $stylistPremium = 0.0;
            $methodName = null;
            $duration = 45;

            if ($type === 'service' && $rawId > 0) {
                $service = Service::withoutGlobalScopes()
                    ->where('id', $rawId)
                    ->where('tenant_id', $session->tenant_id)
                    ->firstOrFail();

                $itemName = $service->name;
                $duration = $service->duration_minutes;

                $breakdown = $this->pricingService->calculate(
                    tenantId: $session->tenant_id,
                    service: $service,
                    methodId: $methodId,
                    optionValueIds: $itemData['option_value_ids'] ?? [],
                    staffId: $staffId,
                    customCharges: $itemData['custom_charges'] ?? [],
                    taxRate: $taxRateDefault
                );

                $unitPrice = (float) $breakdown['final_service_price'];
                $stylistName = $breakdown['stylist']['name'] ?? null;
                $stylistPremium = (float) $breakdown['stylist_premium'];
                $methodName = $breakdown['method']['name'] ?? null;
            } elseif ($type === 'product' && $rawId > 0) {
                $product = Product::withoutGlobalScopes()
                    ->where('id', $rawId)
                    ->where('tenant_id', $session->tenant_id)
                    ->firstOrFail();

                $itemName = $product->name;
                $unitPrice = (float) $product->unit_price;
            } elseif ($type === 'package' && $rawId > 0) {
                $pkg = Package::withoutGlobalScopes()
                    ->where('id', $rawId)
                    ->where('tenant_id', $session->tenant_id)
                    ->firstOrFail();

                $itemName = $pkg->name;
                $unitPrice = (float) $pkg->price;
            } elseif ($type === 'rental' && $rawId > 0) {
                $product = Product::withoutGlobalScopes()
                    ->where('id', $rawId)
                    ->where('tenant_id', $session->tenant_id)
                    ->firstOrFail();

                $rentalMeta = $itemData['rental_metadata'] ?? [];
                $itemName = "[Rental] " . $product->name;
                $dailyRate = (float) ($rentalMeta['daily_rate'] ?? $product->unit_price);
                $days = max(1, (int) ($rentalMeta['total_days'] ?? 1));
                $unitPrice = $dailyRate * $days;
            }

            $lineDiscount = max(0.0, (float) ($itemData['discount_amount'] ?? 0.0));
            $lineGross = round(($unitPrice * $qty) - $lineDiscount, 2);

            if ($isTaxInclusive) {
                $lineTax = ($taxRateDefault > 0) ? round($lineGross - ($lineGross / (1 + ($taxRateDefault / 100))), 2) : 0.0;
                $lineSubtotal = round($lineGross - $lineTax, 2);
                $lineTotal = $lineGross;
            } else {
                $lineSubtotal = $lineGross;
                $lineTax = ($taxRateDefault > 0) ? round($lineSubtotal * ($taxRateDefault / 100), 2) : 0.0;
                $lineTotal = round($lineSubtotal + $lineTax, 2);
            }

            $item = $session->items()->create([
                'tenant_id' => $session->tenant_id,
                'item_type' => $type,
                'item_id' => $rawId,
                'name' => $itemName,
                'quantity' => $qty,
                'unit_price' => $unitPrice,
                'discount_amount' => $lineDiscount,
                'tax_rate' => $taxRateDefault,
                'tax_amount' => $lineTax,
                'subtotal' => $lineSubtotal,
                'total_amount' => $lineTotal,
                'staff_id' => $staffId,
                'stylist_name' => $stylistName,
                'stylist_premium' => $stylistPremium,
                'method_id' => $methodId,
                'method_name' => $methodName,
                'status' => 'pending',
                'options_snapshot' => $itemData['options'] ?? null,
                'charges_snapshot' => $itemData['charges'] ?? null,
                'rental_metadata' => $itemData['rental_metadata'] ?? null,
            ]);

            // If session is already confirmed or in service, and item is service, spawn a ServiceTask immediately!
            if ($type === 'service' && in_array($session->status, ['confirmed', 'in_service', 'ready_for_payment'])) {
                $taskCount = $session->tasks()->count() + 1;
                $taskNumber = "TSK-{$session->session_number}-" . str_pad((string) $taskCount, 2, '0', STR_PAD_LEFT);

                $schedStart = !empty($itemData['scheduled_start']) ? Carbon::parse($itemData['scheduled_start']) : now();
                $schedEnd = (clone $schedStart)->addMinutes($duration);

                if ($staffId) {
                    $this->staffTaskService->validateNoConflict(
                        tenantId: $session->tenant_id,
                        staffId: $staffId,
                        start: $schedStart,
                        end: $schedEnd
                    );
                }

                ServiceTask::create([
                    'tenant_id' => $session->tenant_id,
                    'branch_id' => $session->branch_id,
                    'pos_session_id' => $session->id,
                    'pos_session_item_id' => $item->id,
                    'customer_id' => $session->customer_id,
                    'service_id' => $rawId,
                    'staff_id' => $staffId,
                    'task_number' => $taskNumber,
                    'status' => 'scheduled',
                    'scheduled_start' => $schedStart,
                    'scheduled_end' => $schedEnd,
                    'duration_minutes' => $duration,
                    'created_by' => $userId,
                ]);

                // Crucial requirement: Adding a service after Ready for Payment MUST return it to In Service!
                if ($session->status === 'ready_for_payment') {
                    $session->update(['status' => 'in_service']);
                }
            }

            $session->recalculateTotals($isTaxInclusive, $taxRateDefault);
            $session->increment('lock_version');

            SessionChangeLog::create([
                'tenant_id' => $session->tenant_id,
                'pos_session_id' => $session->id,
                'user_id' => $userId,
                'action' => 'item_added',
                'description' => "Mid-visit add-on: {$itemName} added. Running total updated to " . format_currency($session->total_amount),
                'new_values' => $item->toArray(),
                'created_at' => now(),
            ]);

            return $item;
        });
    }

    /**
     * Remove or cancel an item from an open unpaid session with role-based checks.
     */
    public function removeItemFromSession(PosSession $session, int $itemId, ?string $reason, User $user): void
    {
        DB::transaction(function () use ($session, $itemId, $reason, $user) {
            $session = PosSession::withoutGlobalScopes()
                ->where('id', $session->id)
                ->where('tenant_id', $session->tenant_id)
                ->lockForUpdate()
                ->firstOrFail();

            if (in_array($session->status, ['completed', 'cancelled'])) {
                throw new RuntimeException("Cannot modify items in a {$session->status} session.");
            }

            $item = $session->items()
                ->where('id', $itemId)
                ->firstOrFail();

            $task = $item->serviceTask;

            if ($task && $task->status === 'completed') {
                // Must be manager or owner to void completed work
                if (!$user->isSuperAdmin() && !$user->hasRole('Branch Manager') && !$user->hasRole('Salon Owner')) {
                    throw new RuntimeException("Completed service tasks cannot be removed without Manager authorization.");
                }
                if (empty($reason)) {
                    throw new InvalidArgumentException("A valid reason is required to void completed work.");
                }
            }

            if ($task && $task->status === 'in_progress') {
                if (!$user->isSuperAdmin() && !$user->hasRole('Branch Manager') && !$user->hasRole('Salon Owner')) {
                    throw new RuntimeException("In-progress service tasks require manager approval to cancel.");
                }
            }

            $oldItemData = $item->toArray();

            // Cancel the task if exists
            if ($task) {
                $task->update(['status' => 'cancelled']);
                // If staff was busy on this task, recalculate their availability
                if ($task->staff_id) {
                    $this->staffTaskService->recalculateStaffAvailability($task->staff_id);
                }
            }

            // Cancel the item
            $item->update(['status' => 'cancelled']);

            $financeSettings = $this->financeSettingsService->getSettings($session->tenant_id);
            $isTaxInclusive = (bool) ($financeSettings['tax_inclusive_pricing'] ?? true);
            $taxRateDefault = (float) $this->financeSettingsService->getTaxRate($session->tenant_id);

            $session->recalculateTotals($isTaxInclusive, $taxRateDefault);
            $session->increment('lock_version');

            // If session was in_service and now all remaining tasks are completed, set ready_for_payment
            if ($session->areAllServicesCompleted() && $session->status === 'in_service') {
                $session->update(['status' => 'ready_for_payment']);
            }

            SessionChangeLog::create([
                'tenant_id' => $session->tenant_id,
                'pos_session_id' => $session->id,
                'user_id' => $user->id,
                'action' => 'item_removed',
                'description' => "Item '{$item->name}' cancelled/removed. Reason: " . ($reason ?: 'Not specified'),
                'old_values' => $oldItemData,
                'reason' => $reason,
                'created_at' => now(),
            ]);
        });
    }

    /**
     * Cancel an entire unpaid session safely.
     */
    public function cancelSession(PosSession $session, ?string $reason, User $user): void
    {
        DB::transaction(function () use ($session, $reason, $user) {
            $session = PosSession::withoutGlobalScopes()
                ->where('id', $session->id)
                ->where('tenant_id', $session->tenant_id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($session->status === 'completed') {
                throw new RuntimeException("Cannot cancel an already completed and paid session.");
            }

            // Release any scheduled or active tasks
            $tasks = $session->tasks()->whereIn('status', ['scheduled', 'in_progress'])->get();
            foreach ($tasks as $task) {
                $task->update(['status' => 'cancelled']);
                if ($task->staff_id) {
                    $this->staffTaskService->recalculateStaffAvailability($task->staff_id);
                }
            }

            // Release rental reservations
            $session->rentalTransactions()
                ->where('status', 'reserved')
                ->update(['status' => 'cancelled']);

            $session->update([
                'status' => 'cancelled',
                'lock_version' => $session->lock_version + 1,
            ]);

            SessionChangeLog::create([
                'tenant_id' => $session->tenant_id,
                'pos_session_id' => $session->id,
                'user_id' => $user->id,
                'action' => 'cancelled',
                'description' => "Session {$session->session_number} cancelled. Reason: " . ($reason ?: 'Cashier cancelled'),
                'reason' => $reason,
                'created_at' => now(),
            ]);
        });
    }
}
