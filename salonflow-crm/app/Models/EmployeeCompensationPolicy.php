<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * App\Models\EmployeeCompensationPolicy
 *
 * @property int $id
 * @property int $tenant_id
 * @property int $staff_id
 * @property int|null $job_position_id
 * @property string $salary_method
 * @property float $basic_salary
 * @property bool $commission_enabled
 * @property float $commission_rate
 * @property string $commission_basis
 * @property float $monthly_allowance
 * @property bool $overtime_eligible
 * @property float $overtime_rate
 * @property float $overtime_multiplier
 * @property \Carbon\Carbon|null $effective_date
 * @property bool $epf_eligible
 * @property bool $etf_eligible
 * @property string|null $notes
 * @property bool $is_active
 * @property \Carbon\Carbon|null $created_at
 * @property \Carbon\Carbon|null $updated_at
 *
 * @property-read \App\Models\Tenant $tenant
 * @property-read \App\Models\Staff $staff
 * @property-read \App\Models\EmployeeJobPosition|null $jobPosition
 */
class EmployeeCompensationPolicy extends Model
{
    use HasFactory, BelongsToTenant;

    protected $table = 'employee_compensation_policies';

    protected $fillable = [
        'tenant_id',
        'staff_id',
        'job_position_id',
        'salary_method',
        'basic_salary',
        'commission_enabled',
        'commission_rate',
        'commission_basis',
        'monthly_allowance',
        'overtime_eligible',
        'overtime_rate',
        'overtime_multiplier',
        'effective_date',
        'epf_eligible',
        'etf_eligible',
        'notes',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'basic_salary' => 'decimal:2',
            'commission_enabled' => 'boolean',
            'commission_rate' => 'decimal:2',
            'monthly_allowance' => 'decimal:2',
            'overtime_eligible' => 'boolean',
            'overtime_rate' => 'decimal:2',
            'overtime_multiplier' => 'decimal:2',
            'effective_date' => 'date',
            'epf_eligible' => 'boolean',
            'etf_eligible' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function staff(): BelongsTo
    {
        return $this->belongsTo(Staff::class, 'staff_id');
    }

    public function jobPosition(): BelongsTo
    {
        return $this->belongsTo(EmployeeJobPosition::class, 'job_position_id');
    }
}
