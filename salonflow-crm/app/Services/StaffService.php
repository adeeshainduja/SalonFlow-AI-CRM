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
            ->with(['branches', 'stylistLevel', 'services', 'schedules', 'leaves', 'priceRules', 'jobPosition', 'activeCompensationPolicy'])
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
            'rating' => $st->average_rating ?: 5.0,
            'reviews_count' => $st->reviews_count,
            'weekly_hours' => 40,
            'commission_type' => $st->commission_type ?: 'percentage',
            'commission_rate' => (float) ($st->commission_rate ?: 35.00),
            'commission_amount' => (float) ($st->commission_amount ?: 0.00),
            'job_position_id' => $st->job_position_id,
            'job_position_name' => $st->jobPosition?->name ?? ($st->job_title ?: 'Stylist'),
            'job_position_department' => $st->jobPosition?->department ?? 'Hair Services',
            'compensation' => $st->getEffectiveCompensationPolicy(),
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

    /**
     * Retrieve job positions for tenant with assigned staff counts
     *
     * @param int $tenantId
     * @return array<int, array<string, mixed>>
     */
    public function getJobPositions(int $tenantId): array
    {
        return \App\Models\EmployeeJobPosition::where('tenant_id', $tenantId)
            ->withCount('staff')
            ->orderBy('department')
            ->orderBy('name')
            ->get()
            ->map(fn(\App\Models\EmployeeJobPosition $jp) => [
                'id' => $jp->id,
                'name' => $jp->name,
                'department' => $jp->department,
                'description' => $jp->description,
                'salary_method' => $jp->salary_method,
                'salary_method_label' => match($jp->salary_method) {
                    'fixed_salary' => 'Fixed Salary',
                    'commission_only' => 'Commission Only',
                    'basic_plus_commission' => 'Basic Salary + Commission',
                    default => ucfirst(str_replace('_', ' ', $jp->salary_method)),
                },
                'default_basic_salary' => (float) $jp->default_basic_salary,
                'commission_enabled' => (bool) $jp->commission_enabled,
                'default_commission_rate' => (float) $jp->default_commission_rate,
                'commission_basis' => $jp->commission_basis,
                'commission_basis_label' => match($jp->commission_basis) {
                    'personal_service' => 'Personal Service Commission',
                    'personal_product' => 'Personal Product Sales Commission',
                    'branch_sales' => 'Branch Sales Commission',
                    'fixed_per_service' => 'Fixed Per Service',
                    'tiered' => 'Tiered Commission',
                    default => ucfirst(str_replace('_', ' ', $jp->commission_basis)),
                },
                'overtime_eligible' => (bool) $jp->overtime_eligible,
                'overtime_rate_multiplier' => (float) $jp->overtime_rate_multiplier,
                'status' => $jp->status,
                'is_active' => $jp->status === 'active',
                'staff_count' => (int) $jp->staff_count,
            ])->toArray();
    }

    /**
     * Instantiate an optional curated position template into current company
     *
     * @param int $tenantId
     * @param string $templateName
     * @return \App\Models\EmployeeJobPosition
     */
    public function instantiateTemplate(int $tenantId, string $templateName): \App\Models\EmployeeJobPosition
    {
        $templates = \App\Models\EmployeeJobPosition::getTemplates();
        $found = collect($templates)->firstWhere('name', $templateName);

        if (!$found) {
            throw new \InvalidArgumentException("Template '{$templateName}' does not exist in standard templates library.");
        }

        // Prevent duplicate positions within same tenant
        $existing = \App\Models\EmployeeJobPosition::where('tenant_id', $tenantId)
            ->where('name', $found['name'])
            ->first();

        if ($existing) {
            return $existing;
        }

        $position = \App\Models\EmployeeJobPosition::create(array_merge($found, [
            'tenant_id' => $tenantId,
            'status' => 'active',
        ]));

        \App\Services\AuditService::log(
            action: 'job_position_template_instantiated',
            entityType: 'EmployeeJobPosition',
            entityId: $position->id,
            oldValues: null,
            newValues: $position->toArray(),
            tenantId: $tenantId,
            userId: auth()->id()
        );

        return $position;
    }

    /**
     * Save or update a company job position
     *
     * @param int $tenantId
     * @param array<string, mixed> $data
     * @param int|null $positionId
     * @return \App\Models\EmployeeJobPosition
     */
    public function saveJobPosition(int $tenantId, array $data, ?int $positionId = null): \App\Models\EmployeeJobPosition
    {
        if ($positionId) {
            $position = \App\Models\EmployeeJobPosition::where('tenant_id', $tenantId)->findOrFail($positionId);
            $oldValues = $position->toArray();
            $position->update($data);

            \App\Services\AuditService::log(
                action: 'job_position_updated',
                entityType: 'EmployeeJobPosition',
                entityId: $position->id,
                oldValues: $oldValues,
                newValues: $position->fresh()->toArray(),
                tenantId: $tenantId,
                userId: auth()->id()
            );

            return $position;
        }

        $position = \App\Models\EmployeeJobPosition::create(array_merge($data, [
            'tenant_id' => $tenantId,
        ]));

        \App\Services\AuditService::log(
            action: 'job_position_created',
            entityType: 'EmployeeJobPosition',
            entityId: $position->id,
            oldValues: null,
            newValues: $position->toArray(),
            tenantId: $tenantId,
            userId: auth()->id()
        );

        return $position;
    }

    /**
     * Delete an unused custom job position safely
     *
     * @param int $tenantId
     * @param int $positionId
     * @return bool
     */
    public function deleteJobPosition(int $tenantId, int $positionId): bool
    {
        $position = \App\Models\EmployeeJobPosition::where('tenant_id', $tenantId)->findOrFail($positionId);

        if ($position->staff()->exists()) {
            throw new \RuntimeException("Cannot delete position '{$position->name}' because employees are currently assigned to it. Reassign employees first.");
        }

        $oldValues = $position->toArray();
        $position->delete();

        \App\Services\AuditService::log(
            action: 'job_position_deleted',
            entityType: 'EmployeeJobPosition',
            entityId: $positionId,
            oldValues: $oldValues,
            newValues: null,
            tenantId: $tenantId,
            userId: auth()->id()
        );

        return true;
    }

    /**
     * Save employee-specific compensation policy override (effective dated)
     *
     * @param int $tenantId
     * @param int $staffId
     * @param array<string, mixed> $data
     * @return \App\Models\EmployeeCompensationPolicy
     */
    public function saveEmployeeCompensation(int $tenantId, int $staffId, array $data): \App\Models\EmployeeCompensationPolicy
    {
        $staff = Staff::where('tenant_id', $tenantId)->findOrFail($staffId);

        // Deactivate previous active policies for this staff if effective date is today or prior
        \App\Models\EmployeeCompensationPolicy::where('tenant_id', $tenantId)
            ->where('staff_id', $staffId)
            ->where('is_active', true)
            ->update(['is_active' => false]);

        $policy = \App\Models\EmployeeCompensationPolicy::create([
            'tenant_id' => $tenantId,
            'staff_id' => $staffId,
            'job_position_id' => $data['job_position_id'] ?? $staff->job_position_id,
            'salary_method' => $data['salary_method'] ?? 'fixed_salary',
            'basic_salary' => (float) ($data['basic_salary'] ?? 0.00),
            'commission_enabled' => (bool) ($data['commission_enabled'] ?? false),
            'commission_rate' => (float) ($data['commission_rate'] ?? 0.00),
            'commission_basis' => $data['commission_basis'] ?? 'personal_service',
            'monthly_allowance' => (float) ($data['monthly_allowance'] ?? 0.00),
            'overtime_eligible' => (bool) ($data['overtime_eligible'] ?? false),
            'overtime_rate' => (float) ($data['overtime_rate'] ?? 0.00),
            'overtime_multiplier' => (float) ($data['overtime_multiplier'] ?? 1.50),
            'effective_date' => $data['effective_date'] ?? now()->toDateString(),
            'epf_eligible' => isset($data['epf_eligible']) ? (bool) $data['epf_eligible'] : true,
            'etf_eligible' => isset($data['etf_eligible']) ? (bool) $data['etf_eligible'] : true,
            'notes' => $data['notes'] ?? null,
            'is_active' => true,
        ]);

        \App\Services\AuditService::log(
            action: 'employee_compensation_policy_updated',
            entityType: 'EmployeeCompensationPolicy',
            entityId: $policy->id,
            oldValues: null,
            newValues: $policy->toArray(),
            tenantId: $tenantId,
            userId: auth()->id()
        );

        return $policy;
    }
}
