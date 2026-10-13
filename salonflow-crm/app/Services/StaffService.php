<?php

namespace App\Services;

use App\Models\Branch;
use App\Models\Staff;
use App\Models\StylistLevel;
use Illuminate\Support\Collection;

class StaffService
{
    /**
     * Retrieve and format the complete staff roster for a tenant.
     *
     * @param int $tenantId
     * @return array<int, array<string, mixed>>
     */
    public function getStaffRoster(int $tenantId): array
    {
        $dbStaff = Staff::where('tenant_id', $tenantId)
            ->with(['branches', 'stylistLevel', 'services', 'schedules', 'leaves', 'priceRules'])
            ->get();

        return $dbStaff->map(function (Staff $st): array {
            return $this->formatStaffProfile($st);
        })->toArray();
    }

    /**
     * Format an individual staff member model into a comprehensive array structure.
     *
     * @param Staff $st
     * @return array<string, mixed>
     */
    public function formatStaffProfile(Staff $st): array
    {
        $initials = strtoupper(substr($st->first_name, 0, 1) . substr($st->last_name, 0, 1));
        $primaryBranch = $st->branches->where('pivot.is_primary', 1)->first() ?: $st->branches->first();
        $level = $st->stylistLevel;
        $levelPremium = (float) ($level?->default_premium ?? 0.00);
        $indPremium = (float) ($st->individual_premium ?? 0.00);
        $activePremium = $indPremium > 0 ? $indPremium : $levelPremium;

        return [
            'id' => $st->id,
            'name' => $st->full_name,
            'first_name' => $st->first_name,
            'last_name' => $st->last_name,
            'email' => $st->email ?? '',
            'phone' => $st->phone ?? '',
            'employee_code' => $st->employee_code ?: ('EMP-' . str_pad((string)$st->id, 4, '0', STR_PAD_LEFT)),
            'address' => $st->address ?? '',
            'profile_photo' => $st->profile_photo ?? null,
            'role' => $level?->name ?? ($st->job_title ?: 'Stylist'),
            'job_title' => $st->job_title ?: 'Stylist',
            'stylist_level_id' => $st->stylist_level_id,
            'stylist_level_name' => $level?->name ?? 'Standard Stylist',
            'stylist_level_premium' => $levelPremium,
            'individual_premium' => $indPremium,
            'effective_premium' => $activePremium,
            'employment_type' => $st->employment_type ?: 'Full-Time',
            'joining_date' => $st->joining_date ?: ($st->created_at ? $st->created_at->format('Y-m-d') : date('Y-m-d')),
            'working_status' => $st->working_status ?: ($st->is_active ? 'Active' : 'Inactive'),
            'category' => 'Hair',
            'branches' => $st->branches->pluck('name')->toArray() ?: ['Main Branch'],
            'branch_ids' => $st->branches->pluck('id')->toArray(),
            'primary_branch_id' => $primaryBranch ? $primaryBranch->id : 1,
            'branch_id' => $primaryBranch ? $primaryBranch->id : 1,
            'branch_name' => $primaryBranch ? $primaryBranch->name : 'Main Branch',
            'avatar' => $st->profile_photo,
            'initials' => $initials ?: 'ST',
            'color' => $st->color_code ?? '#4F46E5',
            'color_code' => $st->color_code ?? '#4F46E5',
            'is_active' => (bool) $st->is_active,
            'status' => $st->is_active ? 'On Duty' : 'Inactive',
            'status_class' => $st->is_active ? 'success' : 'neutral',
            'rating' => 0.00,
            'reviews_count' => 0,
            'weekly_hours' => 40,
            'commission_type' => $st->commission_type ?: 'percentage',
            'commission_rate' => (float) ($st->commission_rate ?: 35.00),
            'commission_amount' => (float) ($st->commission_amount ?: 0.00),
            'today_appointments' => 0,
            'today_revenue' => 0.00,
            'utilization' => 0,
            'bio' => $st->bio ?? '',
            'assigned_service_ids' => $st->services->pluck('id')->toArray(),
            'assigned_services' => $st->services->map(fn($svc) => [
                'id' => $svc->id,
                'name' => $svc->name,
                'base_price' => (float) $svc->price,
                'custom_price' => $svc->pivot->custom_price !== null ? (float) $svc->pivot->custom_price : null,
                'custom_duration_minutes' => $svc->pivot->custom_duration_minutes,
            ])->toArray(),
            'service_prices' => $st->services->pluck('pivot.custom_price', 'id')->toArray(),
            'service_durations' => $st->services->pluck('pivot.custom_duration_minutes', 'id')->toArray(),
            'service_premiums' => $st->priceRules->whereNotNull('premium_override')->pluck('premium_override', 'service_id')->toArray(),
            'schedules' => $st->schedules->keyBy('day_of_week')->toArray(),
        ];
    }

    /**
     * Retrieve stylist levels formatted for display.
     *
     * @param int $tenantId
     * @return array<int, array<string, mixed>>
     */
    public function getStylistLevels(int $tenantId): array
    {
        return StylistLevel::where('tenant_id', $tenantId)
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->get()
            ->map(fn(StylistLevel $l): array => [
                'id' => $l->id,
                'name' => $l->name,
                'code' => $l->code,
                'default_premium' => (float) $l->default_premium,
                'description' => $l->description,
            ])->toArray();
    }
}
