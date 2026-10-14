<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PayrollItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'payroll_run_id',
        'staff_id',
        'job_position_name',
        'salary_method',
        'base_salary',
        'commission_amount',
        'allowances',
        'overtime_amount',
        'gross_salary',
        'bonuses',
        'deductions',
        'epf_employee_amount',
        'epf_employer_amount',
        'etf_employer_amount',
        'net_salary',
        'status',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'base_salary' => 'decimal:2',
            'commission_amount' => 'decimal:2',
            'allowances' => 'decimal:2',
            'overtime_amount' => 'decimal:2',
            'gross_salary' => 'decimal:2',
            'bonuses' => 'decimal:2',
            'deductions' => 'decimal:2',
            'epf_employee_amount' => 'decimal:2',
            'epf_employer_amount' => 'decimal:2',
            'etf_employer_amount' => 'decimal:2',
            'net_salary' => 'decimal:2',
        ];
    }

    public function payrollRun(): BelongsTo
    {
        return $this->belongsTo(PayrollRun::class);
    }

    public function staff(): BelongsTo
    {
        return $this->belongsTo(Staff::class);
    }
}
