<?php

namespace App\Services;

use App\Models\Service;
use App\Models\ServiceMethod;
use App\Models\ServiceOptionValue;
use App\Models\ServicePriceRule;
use App\Models\Staff;
use InvalidArgumentException;

class ServicePricingService
{
    /**
     * Calculate itemized pricing breakdown for a configured service.
     *
     * Rules:
     * 1. Starting Price = Method price if selected; otherwise Service base price.
     * 2. Options Adjustments = Sum of selected option value price adjustments.
     * 3. Stylist Premium precedence:
     *    - Level 1: Specific ServicePriceRule override (staff_id + service_id).
     *    - Level 2: Specific ServicePriceRule override (stylist_level_id + service_id).
     *    - Level 3: Individual staff premium (if > 0).
     *    - Level 4: Stylist level default premium.
     *    - Level 5: 0.00.
     * 4. Manual Additional Charges = Sum of custom charges added by cashier/admin.
     * 5. Configured Price = Starting Price + Option Adjustments + Stylist Premium.
     * 6. Final Service Price = Configured Price + Manual Additional Charges.
     */
    public function calculate(
        int $tenantId,
        Service $service,
        ?int $methodId = null,
        array $optionValueIds = [],
        ?int $staffId = null,
        array $customCharges = [],
        float $taxRate = 0.0
    ): array {
        // Ensure service belongs to tenant
        if ($service->tenant_id !== $tenantId) {
            throw new InvalidArgumentException("Unauthorized: Service does not belong to the active company.");
        }

        // 1. Starting Price
        $selectedMethod = null;
        $startingPrice = (float) $service->price;

        if ($methodId) {
            $selectedMethod = ServiceMethod::withoutGlobalScopes()
                ->where('id', $methodId)
                ->where('tenant_id', $tenantId)
                ->where('service_id', $service->id)
                ->where('is_active', true)
                ->first();

            if ($selectedMethod) {
                $startingPrice = (float) $selectedMethod->price;
            }
        }

        // 2. Options Breakdown
        $optionsBreakdown = [];
        $optionsTotal = 0.0;

        if (!empty($optionValueIds)) {
            $optionValues = ServiceOptionValue::withoutGlobalScopes()
                ->whereIn('id', $optionValueIds)
                ->where('tenant_id', $tenantId)
                ->where('is_active', true)
                ->with('group')
                ->get();

            foreach ($optionValues as $ov) {
                $adj = (float) $ov->price_adjustment;
                $optionsTotal += $adj;
                $optionsBreakdown[] = [
                    'group_id' => $ov->group_id,
                    'group_name' => $ov->group?->name ?? 'Option',
                    'value_id' => $ov->id,
                    'value_name' => $ov->name,
                    'adjustment' => $adj,
                ];
            }
        }

        // 3. Stylist Premium Resolution
        $selectedStaff = null;
        $stylistPremium = 0.0;
        $stylistRuleApplied = 'None';
        $stylistLevelName = 'Standard';

        if ($staffId) {
            $selectedStaff = Staff::withoutGlobalScopes()
                ->where('id', $staffId)
                ->where('tenant_id', $tenantId)
                ->where('is_active', true)
                ->with('stylistLevel')
                ->first();

            if ($selectedStaff) {
                $stylistLevel = $selectedStaff->stylistLevel;
                $stylistLevelName = $stylistLevel?->name ?? ($selectedStaff->job_title ?: 'Stylist');

                // Priority 1: Service-specific override for this exact staff member
                $staffOverride = ServicePriceRule::withoutGlobalScopes()
                    ->where('tenant_id', $tenantId)
                    ->where('service_id', $service->id)
                    ->where('staff_id', $selectedStaff->id)
                    ->where('is_active', true)
                    ->first();

                // Priority 2: Service-specific override for this staff's stylist level
                $levelOverride = null;
                if (!$staffOverride && $stylistLevel) {
                    $levelOverride = ServicePriceRule::withoutGlobalScopes()
                        ->where('tenant_id', $tenantId)
                        ->where('service_id', $service->id)
                        ->where('stylist_level_id', $stylistLevel->id)
                        ->where('is_active', true)
                        ->first();
                }

                if ($staffOverride && $staffOverride->premium_override !== null) {
                    $stylistPremium = (float) $staffOverride->premium_override;
                    $stylistRuleApplied = 'Staff Service Override';
                } elseif ($levelOverride && $levelOverride->premium_override !== null) {
                    $stylistPremium = (float) $levelOverride->premium_override;
                    $stylistRuleApplied = 'Level Service Override';
                } elseif ((float) $selectedStaff->individual_premium > 0) {
                    $stylistPremium = (float) $selectedStaff->individual_premium;
                    $stylistRuleApplied = 'Individual Staff Premium';
                } elseif ($stylistLevel && (float) $stylistLevel->default_premium > 0) {
                    $stylistPremium = (float) $stylistLevel->default_premium;
                    $stylistRuleApplied = 'Stylist Level Default';
                }
            }
        }

        // 4. Manual Additional Charges
        $chargesBreakdown = [];
        $chargesTotal = 0.0;

        foreach ($customCharges as $chg) {
            $desc = trim((string) ($chg['description'] ?? ''));
            $amt = max(0.0, (float) ($chg['amount'] ?? 0.0));
            $qty = max(1.0, (float) ($chg['quantity'] ?? 1.0));
            $totalChg = round($amt * $qty, 2);

            if ($desc !== '' && $totalChg > 0) {
                $chargesTotal += $totalChg;
                $chargesBreakdown[] = [
                    'description' => $desc,
                    'amount' => $amt,
                    'quantity' => $qty,
                    'total_amount' => $totalChg,
                ];
            }
        }

        // 5. Calculate Final Service Price
        $configuredPrice = round($startingPrice + $optionsTotal + $stylistPremium, 2);
        $finalServicePrice = round($configuredPrice + $chargesTotal, 2);

        // Tax calculation for this item respecting company settings
        $financeSettings = (new CompanyFinanceSettingsService())->getSettings($tenantId);
        $isTaxInclusive = (bool) ($financeSettings['tax_inclusive_pricing'] ?? true);

        if ($isTaxInclusive) {
            $taxAmount = ($taxRate > 0) ? round($finalServicePrice - ($finalServicePrice / (1 + ($taxRate / 100))), 2) : 0.0;
            $grandTotal = $finalServicePrice;
            $netPrice = round($finalServicePrice - $taxAmount, 2);
        } else {
            $taxAmount = ($taxRate > 0) ? round($finalServicePrice * ($taxRate / 100), 2) : 0.0;
            $grandTotal = round($finalServicePrice + $taxAmount, 2);
            $netPrice = $finalServicePrice;
        }

        return [
            'service_id' => $service->id,
            'service_name' => $service->name,
            'method' => $selectedMethod ? [
                'id' => $selectedMethod->id,
                'name' => $selectedMethod->name,
                'price' => (float) $selectedMethod->price,
                'duration' => $selectedMethod->duration_minutes,
            ] : null,
            'starting_price' => $startingPrice,
            'options' => $optionsBreakdown,
            'options_total' => $optionsTotal,
            'stylist' => $selectedStaff ? [
                'id' => $selectedStaff->id,
                'name' => $selectedStaff->full_name,
                'level' => $stylistLevelName,
                'premium' => $stylistPremium,
                'rule_applied' => $stylistRuleApplied,
            ] : null,
            'stylist_premium' => $stylistPremium,
            'custom_charges' => $chargesBreakdown,
            'custom_charges_total' => $chargesTotal,
            'configured_price' => $configuredPrice,
            'final_service_price' => $finalServicePrice,
            'tax_rate' => $taxRate,
            'tax_amount' => $taxAmount,
            'grand_total' => $grandTotal,
        ];
    }
}
