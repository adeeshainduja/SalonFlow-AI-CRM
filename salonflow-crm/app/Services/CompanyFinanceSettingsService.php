<?php

namespace App\Services;

use App\Models\Tenant;
use App\Models\TenantSetting;
use Illuminate\Support\Facades\Cache;

class CompanyFinanceSettingsService
{
    /**
     * Cache key prefix for tenant finance settings
     */
    protected const CACHE_PREFIX = 'tenant_finance_settings_';

    /**
     * Get default finance settings tailored per tenant (Salon Alpha: 25%, Salon Beta: 34%, etc.)
     */
    public function getDefaults(int $tenantId): array
    {
        $tenant = Tenant::find($tenantId);

        return [
            // Configuration state indicator
            'is_configured' => false,
            // General Settings
            'currency' => $tenant?->currency ?? 'LKR',
            'financial_year_start' => 4, // April (Sri Lankan Financial Year typically April 1 - March 31, or configurable)
            'default_tax_rate' => 0.0, // Configurable by Company Admin based on VAT/SSCL registration status
            'tax_inclusive_pricing' => true,
            'tax_calculation_basis' => 'item_level',
            'tax_number' => '',
            'tin_number' => '',
            'vat_number' => '',
            'tax_status' => 'not_registered',
            'invoice_prefix' => 'INV-' . date('Y') . '-',
            'payment_terms_days' => 0, // Due on receipt
            'decimal_precision' => 2,
            'rounding_policy' => 'half_up',
            'payment_methods' => ['Cash', 'Credit Card', 'Debit Card', 'Bank Transfer', 'LankaQR'],
            'default_payment_status' => 'paid',
            'expense_approval_threshold' => 50000.00,

            // Commission Settings
            'commission_enabled' => true,
            'default_commission_method' => 'percentage', // percentage, fixed, tiered, salary_plus_commission
            'default_commission_rate' => null,
            'commission_calculation_basis' => 'after_discount', // before_discount, after_discount, net_tax, profit_margin
            'commission_trigger' => 'payment_collected', // service_completed, sale_finalized, payment_collected
            'commission_approval_required' => true,
            'commission_payout_frequency' => 'semi_monthly', // weekly, bi_weekly, semi_monthly, monthly
            'refund_adjustment_policy' => 'clawback_full', // clawback_full, clawback_pro_rata, no_clawback
            'treatment_of_discounts' => 'deduct_from_basis', // deduct_from_basis, salon_absorbs
            'treatment_of_charges' => 'commissionable', // commissionable, excluded
            'treatment_of_taxes' => 'excluded_from_basis', // excluded_from_basis, included
            'treatment_of_tips' => 'pass_through_100', // pass_through_100, pooled
            'treatment_of_packages' => 'on_redemption', // on_sale, on_redemption, split

            // Payroll Settings
            'payroll_method' => 'salary_plus_commission', // fixed_monthly, hourly, daily, commission_only, salary_plus_commission
            'payroll_frequency' => 'monthly', // weekly, bi_weekly, semi_monthly, monthly
            'default_salary_type' => 'fixed_monthly',
            'attendance_required' => true,
            'working_days_per_month' => 26,
            'overtime_multiplier' => 1.5,
            'standard_monthly_base' => 75000.00,
            'standard_allowance' => 10000.00,
            'standard_deduction' => 0.00,
            'include_paid_commissions' => true,
            'payroll_approval_levels' => 2,

            // Profit Calculation Settings
            'revenue_recognition_basis' => 'accrual', // cash, accrual
            'cogs_method' => 'fifo', // fifo, weighted_average
            'service_consumable_cost_treatment' => 'deduct_from_service_margin',
            'operational_expense_allocation' => 'pro_rata_revenue',
            'labor_cost_treatment' => 'include_in_gross_profit',
            'refund_profit_treatment' => 'reverse_in_current_period',
            'tax_profit_treatment' => 'exclude_taxes',

            // Permissions
            'role_approve_discounts' => 'Company Admin',
            'role_override_prices' => 'Company Admin',
            'role_edit_commissions' => 'Company Admin',
            'role_approve_refunds' => 'Company Admin',
            'role_finalize_payroll' => 'Company Admin',
            'role_approve_expenses' => 'Company Admin',
            'role_change_finance_settings' => 'Company Admin',

            // Audit
            'last_updated_at' => now()->toIso8601String(),
            'effective_date' => now()->format('Y-m-d'),
        ];
    }

    /**
     * Get all finance settings for a specific company tenant
     */
    public function getSettings(int $tenantId): array
    {
        $defaults = $this->getDefaults($tenantId);

        // Enrich defaults with individual tenant settings if present
        $individual = TenantSetting::where('tenant_id', $tenantId)->pluck('value', 'key');
        if ($individual->isNotEmpty()) {
            if (isset($individual['tax_inclusive_pricing'])) {
                $defaults['tax_inclusive_pricing'] = filter_var($individual['tax_inclusive_pricing'], FILTER_VALIDATE_BOOLEAN);
            }
            if (isset($individual['tax_rate'])) {
                $defaults['default_tax_rate'] = (float) $individual['tax_rate'];
            }
            if (isset($individual['default_commission_rate'])) {
                $defaults['default_commission_rate'] = (float) $individual['default_commission_rate'];
            }
            if (isset($individual['currency_code'])) {
                $defaults['currency'] = $individual['currency_code'];
            }
        }

        $record = TenantSetting::where('tenant_id', $tenantId)
            ->where('key', 'finance_policy_configuration')
            ->first();

        if (!$record || empty($record->value)) {
            return $defaults;
        }

        $decoded = json_decode($record->value, true);
        if (!is_array($decoded)) {
            return $defaults;
        }

        $decoded['is_configured'] = true;
        return array_merge($defaults, $decoded);
    }

    /**
     * Update and persist company finance settings
     */
    public function saveSettings(int $tenantId, array $newSettings, ?int $userId = null, ?string $reason = null): array
    {
        $current = $this->getSettings($tenantId);

        // Track history/audit of rate changes
        $oldRate = $current['default_commission_rate'] ?? null;
        $newRate = isset($newSettings['default_commission_rate']) ? (float) $newSettings['default_commission_rate'] : $oldRate;

        $historyEntry = null;
        if ($oldRate !== null && $newRate !== null && abs((float)$oldRate - (float)$newRate) > 0.001) {
            $historyEntry = [
                'type' => 'commission_rate_change',
                'old_rate' => $oldRate,
                'new_rate' => $newRate,
                'effective_date' => $newSettings['effective_date'] ?? now()->format('Y-m-d'),
                'changed_by' => $userId ?? auth()->id() ?? 1,
                'reason' => $reason ?: 'Finance policy adjustment by Company Admin',
                'timestamp' => now()->toIso8601String(),
            ];
        }

        $merged = array_merge($current, $newSettings);
        $merged['last_updated_at'] = now()->toIso8601String();

        // Maintain rate change history log in settings
        $history = $merged['rate_change_history'] ?? [];
        if ($historyEntry) {
            array_unshift($history, $historyEntry);
            $merged['rate_change_history'] = array_slice($history, 0, 50); // Keep last 50
        }

        TenantSetting::updateOrCreate(
            ['tenant_id' => $tenantId, 'key' => 'finance_policy_configuration'],
            [
                'group' => 'finance',
                'value' => json_encode($merged),
            ]
        );

        AuditService::log(
            action: 'finance_settings_updated',
            entityType: 'TenantSetting',
            entityId: $tenantId,
            oldValues: $current,
            newValues: $merged,
            tenantId: $tenantId,
            userId: $userId ?? auth()->id()
        );

        return $merged;
    }

    /**
     * Get specific setting value for tenant
     */
    public function get(int $tenantId, string $key, mixed $default = null): mixed
    {
        $settings = $this->getSettings($tenantId);
        return $settings[$key] ?? $default;
    }

    /**
     * Helper to get default commission percentage rate
     */
    public function getCommissionRate(int $tenantId): float
    {
        return (float) $this->get($tenantId, 'default_commission_rate', 25.0);
    }

    /**
     * Helper to get commission rate change audit history
     */
    public function getRateHistory(int $tenantId): array
    {
        return $this->get($tenantId, 'rate_change_history', []);
    }

    /**
     * Get enabled payment methods for tenant from persisted company finance settings
     *
     * @param int $tenantId
     * @return array<string>
     */
    public function getPaymentMethods(int $tenantId): array
    {
        $record = TenantSetting::where('tenant_id', $tenantId)
            ->where('key', 'finance_policy_configuration')
            ->first();

        if ($record && !empty($record->value)) {
            $decoded = json_decode($record->value, true);
            if (is_array($decoded) && isset($decoded['payment_methods']) && is_array($decoded['payment_methods'])) {
                return array_values(array_filter($decoded['payment_methods']));
            }
        }

        // Check if stored individually in tenant_settings under 'payment_methods'
        $individual = TenantSetting::where('tenant_id', $tenantId)
            ->where('key', 'payment_methods')
            ->value('value');

        if ($individual) {
            $decoded = json_decode($individual, true);
            if (is_array($decoded)) {
                return array_values(array_filter($decoded));
            }
        }

        return [];
    }

    /**
     * Get effective tax rate percentage for tenant based on actual persisted company finance policy
     *
     * @param int $tenantId
     * @return float
     */
    public function getTaxRate(int $tenantId): float
    {
        $record = TenantSetting::where('tenant_id', $tenantId)
            ->where('key', 'finance_policy_configuration')
            ->first();

        if ($record && !empty($record->value)) {
            $decoded = json_decode($record->value, true);
            if (is_array($decoded)) {
                if (isset($decoded['tax_status']) && in_array($decoded['tax_status'], ['not_registered', 'exempt', 'disabled'], true) && empty($decoded['default_tax_rate'])) {
                    return 0.0;
                }

                if (isset($decoded['default_tax_rate']) && $decoded['default_tax_rate'] !== null && $decoded['default_tax_rate'] !== '') {
                    return (float) $decoded['default_tax_rate'];
                }
            }
        }

        // Check fallback tax_rate from tenant_settings
        $taxSetting = TenantSetting::where('tenant_id', $tenantId)
            ->where('key', 'tax_rate')
            ->value('value');

        if ($taxSetting !== null && $taxSetting !== '') {
            return (float) $taxSetting;
        }

        return 0.0;
    }

    /**
     * Get full tax configuration details for tenant
     *
     * @param int $tenantId
     * @return array<string, mixed>
     */
    public function getTaxConfiguration(int $tenantId): array
    {
        $settings = $this->getSettings($tenantId);
        $rate = $this->getTaxRate($tenantId);
        $taxEnabled = ($rate > 0);

        return [
            'rate' => $rate,
            'is_enabled' => $taxEnabled,
            'tax_status' => $settings['tax_status'] ?? ($taxEnabled ? 'registered' : 'not_registered'),
            'tax_number' => $settings['tax_number'] ?? '',
            'tax_inclusive_pricing' => (bool) ($settings['tax_inclusive_pricing'] ?? false),
            'tax_calculation_basis' => $settings['tax_calculation_basis'] ?? 'item_level',
            'is_configured' => (bool) ($settings['is_configured'] ?? false),
        ];
    }

    /**
     * Alias for saveSettings
     */
    public function updateSettings(int $tenantId, array $newSettings, ?int $userId = null, ?string $reason = null): array
    {
        return $this->saveSettings($tenantId, $newSettings, $userId, $reason);
    }
}
