<?php

namespace App\Services;

use App\Models\Customer;
use App\Models\CustomerPackage;
use App\Models\LoyaltyMovement;
use App\Models\Sale;
use Illuminate\Database\Eloquent\Collection;

class CustomerLookupService
{
    /**
     * Normalize a phone number string using Sri Lankan standard (+94XXXXXXXXX).
     */
    public function normalizePhone(?string $phone): string
    {
        if (!$phone) {
            return '';
        }
        $normalized = \App\Services\SriLankanLocalizationService::normalizePhoneNumber($phone);
        return $normalized ?? preg_replace('/[^0-9]/', '', $phone);
    }

    /**
     * Find customers by normalized phone number or name strictly within the given tenant.
     * Supports matching Sri Lankan local (07X) and international (+947X) numbers interchangeably.
     */
    public function search(int $tenantId, string $query): Collection
    {
        $cleanQuery = trim($query);
        $phoneVariants = \App\Services\SriLankanLocalizationService::phoneSearchVariants($query);

        return Customer::withoutGlobalScopes()
            ->where('tenant_id', $tenantId)
            ->where(function ($q) use ($cleanQuery, $phoneVariants) {
                if (!empty($phoneVariants)) {
                    $q->where(function ($pq) use ($phoneVariants) {
                        foreach ($phoneVariants as $pv) {
                            $pq->orWhere('phone', 'like', "%{$pv}%")
                               ->orWhere('alt_phone', 'like', "%{$pv}%")
                               ->orWhereRaw("REPLACE(REPLACE(REPLACE(REPLACE(phone, ' ', ''), '-', ''), '(', ''), ')', '') LIKE ?", ["%{$pv}%"]);
                        }
                    });
                }

                if ($cleanQuery !== '') {
                    $q->orWhere('first_name', 'like', "%{$cleanQuery}%")
                      ->orWhere('last_name', 'like', "%{$cleanQuery}%")
                      ->orWhere('email', 'like', "%{$cleanQuery}%")
                      ->orWhereRaw("CONCAT(first_name, ' ', last_name) LIKE ?", ["%{$cleanQuery}%"]);
                }
            })
            ->limit(10)
            ->get();
    }

    /**
     * Register a new customer within the tenant with Sri Lankan fields and phone normalization.
     */
    public function registerCustomer(int $tenantId, array $data): Customer
    {
        $fullName = trim($data['name'] ?? '');
        $parts = explode(' ', $fullName, 2);
        $firstName = $data['first_name'] ?? ($parts[0] ?: 'Valued');
        $lastName = $data['last_name'] ?? ($parts[1] ?? 'Client');

        $phone = !empty($data['phone']) ? \App\Services\SriLankanLocalizationService::normalizePhoneNumber($data['phone']) : null;
        $altPhone = !empty($data['alt_phone']) ? \App\Services\SriLankanLocalizationService::normalizePhoneNumber($data['alt_phone']) : null;

        return Customer::create([
            'tenant_id' => $tenantId,
            'first_name' => $firstName,
            'last_name' => $lastName,
            'phone' => $phone,
            'alt_phone' => $altPhone,
            'email' => $data['email'] ?? null,
            'address' => $data['address'] ?? null,
            'city' => $data['city'] ?? null,
            'district' => $data['district'] ?? null,
            'province' => $data['province'] ?? null,
            'postal_code' => $data['postal_code'] ?? null,
            'gender' => $data['gender'] ?? null,
            'birth_date' => !empty($data['birth_date']) ? $data['birth_date'] : null,
            'notes' => $data['notes'] ?? null,
            'status' => 'active',
        ]);
    }

    /**
     * Fast summary profile for instant POS autocomplete and cart selection.
     */
    public function formatCustomerSummary(int $tenantId, Customer $customer): array
    {
        $customerPackages = CustomerPackage::withoutGlobalScopes()
            ->where('tenant_id', $tenantId)
            ->where('customer_id', $customer->id)
            ->where('status', 'active')
            ->where('remaining_sessions', '>', 0)
            ->with(['package.items.service'])
            ->get()
            ->map(function ($cp) {
                $pkg = $cp->package;
                return [
                    'id' => $cp->id,
                    'package_id' => $cp->package_id,
                    'package_name' => $pkg?->name ?? 'Prepaid Package',
                    'type' => $pkg?->type ?? 'prepaid',
                    'total_sessions' => $cp->total_sessions,
                    'used_sessions' => $cp->used_sessions,
                    'remaining_sessions' => $cp->remaining_sessions,
                    'expires_at' => $cp->expires_at ? $cp->expires_at->format('Y-m-d') : 'No Expiry',
                    'included_services' => $pkg?->items->map(fn($it) => [
                        'service_id' => $it->service_id,
                        'service_name' => $it->service?->name ?? 'Covered Service',
                        'quantity' => $it->quantity,
                    ])->toArray() ?? [],
                ];
            });

        $loyaltyPoints = (int) LoyaltyMovement::withoutGlobalScopes()
            ->where('tenant_id', $tenantId)
            ->where('customer_id', $customer->id)
            ->sum('points');

        return [
            'id' => $customer->id,
            'name' => $customer->full_name,
            'first_name' => $customer->first_name,
            'last_name' => $customer->last_name,
            'phone' => $customer->phone,
            'email' => $customer->email,
            'loyalty_points' => max(0, $loyaltyPoints),
            'active_packages' => $customerPackages->toArray(),
            'notes' => $customer->notes ?? '',
            'appointments' => [],
            'sales' => [],
            'previous_services' => [],
            'purchased_products' => [],
        ];
    }

    /**
     * Load comprehensive customer profile and transaction history.
     */
    public function getCustomerHistory(int $tenantId, Customer $customer): array
    {
        // 1. Appointments
        $appointments = $customer->appointments()
            ->withoutGlobalScopes()
            ->where('tenant_id', $tenantId)
            ->with(['branch', 'services.staff'])
            ->latest('starts_at')
            ->limit(10)
            ->get()
            ->map(function ($apt) {
                $staff = $apt->services->first()?->staff;
                return [
                    'id' => $apt->id,
                    'date' => $apt->starts_at ? $apt->starts_at->format('Y-m-d') : ($apt->created_at ? $apt->created_at->format('Y-m-d') : 'Recent'),
                    'time' => $apt->starts_at ? $apt->starts_at->format('h:i A') : '10:00 AM',
                    'status' => ucfirst($apt->status),
                    'branch' => $apt->branch?->name ?? 'Main Branch',
                    'staff' => $staff?->full_name ?? 'Any Specialist',
                ];
            });

        // 2. Sales and Invoices
        $sales = Sale::withoutGlobalScopes()
            ->where('tenant_id', $tenantId)
            ->where('customer_id', $customer->id)
            ->with(['items'])
            ->latest('sale_date')
            ->limit(10)
            ->get();

        $previousServices = [];
        $purchasedProducts = [];
        $salesHistory = [];

        foreach ($sales as $sale) {
            $salesHistory[] = [
                'id' => $sale->id,
                'invoice_number' => $sale->invoice_number,
                'date' => $sale->sale_date ? $sale->sale_date->format('Y-m-d h:i A') : '',
                'total' => (float) $sale->total_amount,
                'payment_status' => ucfirst($sale->payment_status),
                'items_count' => $sale->items->count(),
            ];

            foreach ($sale->items as $item) {
                if ($item->item_type === 'service') {
                    $previousServices[] = [
                        'name' => $item->name,
                        'method' => $item->method_name,
                        'stylist' => $item->stylist_name,
                        'date' => $sale->sale_date ? $sale->sale_date->format('M d, Y') : '',
                    ];
                } elseif ($item->item_type === 'product') {
                    $purchasedProducts[] = [
                        'name' => $item->name,
                        'quantity' => (float) $item->quantity,
                        'date' => $sale->sale_date ? $sale->sale_date->format('M d, Y') : '',
                    ];
                }
            }
        }

        // 3. Active Packages and Prepaid Sessions
        $customerPackages = CustomerPackage::withoutGlobalScopes()
            ->where('tenant_id', $tenantId)
            ->where('customer_id', $customer->id)
            ->where('status', 'active')
            ->where('remaining_sessions', '>', 0)
            ->with(['package.items.service'])
            ->get()
            ->map(function ($cp) {
                $pkg = $cp->package;
                return [
                    'id' => $cp->id,
                    'package_id' => $cp->package_id,
                    'package_name' => $pkg?->name ?? 'Prepaid Package',
                    'type' => $pkg?->type ?? 'prepaid',
                    'total_sessions' => $cp->total_sessions,
                    'used_sessions' => $cp->used_sessions,
                    'remaining_sessions' => $cp->remaining_sessions,
                    'expires_at' => $cp->expires_at ? $cp->expires_at->format('Y-m-d') : 'No Expiry',
                    'included_services' => $pkg?->items->map(fn($it) => [
                        'service_id' => $it->service_id,
                        'service_name' => $it->service?->name ?? 'Covered Service',
                        'quantity' => $it->quantity,
                    ])->toArray() ?? [],
                ];
            });

        // 4. Loyalty Points Balance
        $loyaltyPoints = (int) LoyaltyMovement::withoutGlobalScopes()
            ->where('tenant_id', $tenantId)
            ->where('customer_id', $customer->id)
            ->sum('points');

        if ($loyaltyPoints < 0) {
            $loyaltyPoints = 0;
        }

        return [
            'id' => $customer->id,
            'name' => $customer->full_name,
            'first_name' => $customer->first_name,
            'last_name' => $customer->last_name,
            'phone' => $customer->phone,
            'email' => $customer->email,
            'loyalty_points' => $loyaltyPoints,
            'appointments' => $appointments->toArray(),
            'sales' => $salesHistory,
            'previous_services' => array_slice($previousServices, 0, 8),
            'purchased_products' => array_slice($purchasedProducts, 0, 8),
            'active_packages' => $customerPackages->toArray(),
            'notes' => $customer->notes ?? '',
        ];
    }
}
