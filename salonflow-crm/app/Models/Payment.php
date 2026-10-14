<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Payment extends Model
{
    use HasFactory, BelongsToTenant;

    protected $fillable = [
        'tenant_id',
        'branch_id',
        'payment_number',
        'direction', // IN, OUT
        'sale_id',
        'finance_account_id',
        'payment_method',
        'amount',
        'source_type', // SALE, SUPPLIER_BILL, PAYROLL_RUN, EXPENSE, RENTAL, DIRECT_INCOME, BANK_TRANSFER
        'source_id',
        'payee_payer',
        'transaction_reference',
        'notes',
        'status', // COMPLETED, PENDING, CANCELLED, RECONCILED
        'processed_by',
        'payment_date',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'payment_date' => 'datetime',
        ];
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(FinanceAccount::class, 'finance_account_id');
    }

    public function sale(): BelongsTo
    {
        return $this->belongsTo(Sale::class);
    }

    public function processor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'processed_by');
    }

    public function refunds(): HasMany
    {
        return $this->hasMany(Refund::class);
    }

    public function allocations(): HasMany
    {
        return $this->hasMany(PaymentAllocation::class);
    }

    public function getRefundedAmountAttribute(): float
    {
        return (float) $this->refunds()->sum('amount');
    }

    public function getEligibleRefundAmountAttribute(): float
    {
        return max(0.00, (float) $this->amount - $this->refunded_amount);
    }
}
