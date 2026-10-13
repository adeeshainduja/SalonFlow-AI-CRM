<?php

namespace App\Services;

use App\Models\Commission;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\Staff;
use App\Models\TenantSetting;
use Illuminate\Support\Facades\DB;

class CommissionCalculationService
{
    public function __construct(
        protected CompanyFinanceSettingsService $settingsService = new CompanyFinanceSettingsService()
    ) {}

    /**
     * Get configured commission rules for tenant (from tenant_settings)
     */
    public function getRules(int $tenantId): array
    {
        $setting = TenantSetting::where('tenant_id', $tenantId)
            ->where('key', 'custom_commission_rules')
            ->first();

        if ($setting && !empty($setting->value)) {
            $rules = json_decode($setting->value, true);
            if (is_array($rules)) {
                return $rules;
            }
        }

        // Default initial rule seeds
        return [
            [
                'id' => 1,
                'name' => 'Hair Colouring & Balayage Specialist',
                'rule_type' => 'service',
                'target_id' => 'Hair Colouring',
                'method' => 'percentage',
                'rate' => 35.0,
                'fixed_amount' => 0.0,
                'min_threshold' => 0,
                'notes' => 'Advanced balayage technical work incentive',
            ],
            [
                'id' => 2,
                'name' => 'Facials & Skin Treatment Premium',
                'rule_type' => 'service',
                'target_id' => 'Facials',
                'method' => 'percentage',
                'rate' => 30.0,
                'fixed_amount' => 0.0,
                'min_threshold' => 0,
                'notes' => 'Clinical aesthetician incentive',
            ],
            [
                'id' => 3,
                'name' => 'Retail Merchandise Commission',
                'rule_type' => 'service',
                'target_id' => 'Retail',
                'method' => 'percentage',
                'rate' => 15.0,
                'fixed_amount' => 0.0,
                'min_threshold' => 0,
                'notes' => 'Bonus incentive on retail counter sales',
            ],
        ];
    }

    /**
     * Save custom commission rules for tenant
     */
    public function saveRules(int $tenantId, array $rules): void
    {
        TenantSetting::updateOrCreate(
            ['tenant_id' => $tenantId, 'key' => 'custom_commission_rules'],
            [
                'group' => 'finance',
                'value' => json_encode(array_values($rules)),
            ]
        );
    }

    /**
     * Resolve applicable commission rate and rule for a sale item and staff member
     */
    public function resolveCommissionRule(int $tenantId, ?int $staffId, ?SaleItem $saleItem = null): array
    {
        $financeSettings = $this->settingsService->getSettings($tenantId);
        $companyDefaultRate = (float) ($financeSettings['default_commission_rate'] ?? 25.0);

        if (!$staffId) {
            return [
                'rule_name' => 'No Staff Assigned',
                'priority' => 0,
                'rate' => 0.0,
                'fixed_amount' => 0.0,
                'method' => 'percentage',
            ];
        }

        $rules = $this->getRules($tenantId);
        $staff = Staff::find($staffId);
        $itemName = $saleItem?->name ?? '';
        $itemType = $saleItem?->item_type ?? 'service';

        // 1. Staff + Service Specific Rule
        foreach ($rules as $r) {
            if ($r['rule_type'] === 'staff_service' && ($r['staff_id'] ?? null) == $staffId && str_contains(strtolower($itemName), strtolower($r['target_id'] ?? ''))) {
                return [
                    'rule_name' => $r['name'],
                    'priority' => 5,
                    'rate' => (float) ($r['rate'] ?? $companyDefaultRate),
                    'fixed_amount' => (float) ($r['fixed_amount'] ?? 0.0),
                    'method' => $r['method'] ?? 'percentage',
                ];
            }
        }

        // 2. Explicit Staff Custom Rule / Assignment
        foreach ($rules as $r) {
            if ($r['rule_type'] === 'staff' && ($r['staff_id'] ?? null) == $staffId) {
                return [
                    'rule_name' => $r['name'],
                    'priority' => 4,
                    'rate' => (float) ($r['rate'] ?? $companyDefaultRate),
                    'fixed_amount' => (float) ($r['fixed_amount'] ?? 0.0),
                    'method' => $r['method'] ?? 'percentage',
                ];
            }
        }

        // 3. Service Category / Specific Rule
        foreach ($rules as $r) {
            if ($r['rule_type'] === 'service' && !empty($r['target_id']) && str_contains(strtolower($itemName), strtolower($r['target_id']))) {
                return [
                    'rule_name' => $r['name'],
                    'priority' => 3,
                    'rate' => (float) ($r['rate'] ?? $companyDefaultRate),
                    'fixed_amount' => (float) ($r['fixed_amount'] ?? 0.0),
                    'method' => $r['method'] ?? 'percentage',
                ];
            }
        }

        // 4. Staff Level Rule (if individual commission_rate set on staff model)
        if ($staff && !empty($staff->commission_rate) && (float) $staff->commission_rate > 0) {
            return [
                'rule_name' => "Staff Profile Override ({$staff->full_name})",
                'priority' => 2,
                'rate' => (float) $staff->commission_rate,
                'fixed_amount' => 0.0,
                'method' => 'percentage',
            ];
        }

        // 5. Company Default Rule (From Company Finance Settings)
        return [
            'rule_name' => "Company Default Policy ({$companyDefaultRate}%)",
            'priority' => 1,
            'rate' => $companyDefaultRate,
            'fixed_amount' => 0.0,
            'method' => $financeSettings['default_commission_method'] ?? 'percentage',
        ];
    }

    /**
     * Calculate eligible commission amount on a sale item
     */
    public function calculateEligibleBasis(SaleItem $item, array $financeSettings): float
    {
        $basisType = $financeSettings['commission_calculation_basis'] ?? 'after_discount';

        $total = (float) $item->total_amount;
        $subtotal = (float) $item->subtotal;
        $tax = (float) ($item->tax_amount ?? 0.0);
        $discount = (float) ($item->discount_amount ?? 0.0);

        return match ($basisType) {
            'before_discount' => max(0.0, $subtotal),
            'net_tax' => max(0.0, $total - $tax),
            'after_discount' => max(0.0, $total),
            default => max(0.0, $total),
        };
    }

    /**
     * Record commission for a sale transaction with historical rate snapshots
     */
    public function recordCommissionForSale(Sale $sale): array
    {
        $tenantId = $sale->tenant_id;
        $financeSettings = $this->settingsService->getSettings($tenantId);

        if (empty($financeSettings['commission_enabled'])) {
            return [];
        }

        $recordedCommissions = [];

        foreach ($sale->items as $item) {
            $staffId = $item->staff_id;
            if (!$staffId) {
                continue;
            }

            $rule = $this->resolveCommissionRule($tenantId, $staffId, $item);
            $basis = $this->calculateEligibleBasis($item, $financeSettings);

            $earnedCommission = 0.0;
            if ($rule['method'] === 'fixed') {
                $earnedCommission = (float) $rule['fixed_amount'];
            } else {
                $earnedCommission = round(($basis * ($rule['rate'] / 100.0)), 2);
            }

            // Create commission record with immutable snapshot
            $commission = Commission::create([
                'tenant_id' => $tenantId,
                'staff_id' => $staffId,
                'sale_id' => $sale->id,
                'sale_item_id' => $item->id,
                'rate_percentage' => $rule['rate'],
                'fixed_amount' => $rule['fixed_amount'] ?? 0.0,
                'total_commission' => $earnedCommission,
                'status' => ($financeSettings['commission_approval_required'] ?? true) ? 'pending' : 'approved',
                'created_at' => now(),
            ]);

            $recordedCommissions[] = $commission;
        }

        return $recordedCommissions;
    }

    /**
     * Compute simulated or standalone commission calculation for a given amount and tenant
     */
    public function calculateCommission(int $tenantId, float $amount, ?int $staffId = null, ?int $serviceId = null): array
    {
        $rule = $this->resolveCommissionRule($tenantId, $staffId);
        $rate = (float) $rule['rate'];
        $earned = $rule['method'] === 'fixed' ? (float) $rule['fixed_amount'] : round($amount * ($rate / 100.0), 2);

        return [
            'tenant_id' => $tenantId,
            'amount' => $amount,
            'applied_rule_name' => $rule['rule_name'],
            'applied_rate' => $rate,
            'method' => $rule['method'],
            'earned_amount' => $earned,
        ];
    }
}
