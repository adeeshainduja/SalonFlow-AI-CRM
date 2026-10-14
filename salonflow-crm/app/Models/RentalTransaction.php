<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class RentalTransaction extends Model
{
    use HasFactory, BelongsToTenant;

    protected $table = 'rental_transactions';

    protected $fillable = [
        'tenant_id',
        'branch_id',
        'pos_session_id',
        'pos_session_item_id',
        'sale_id',
        'customer_id',
        'product_id',
        'rental_number',
        'status', // reserved, rented_out, overdue, returned, cancelled
        'start_date',
        'due_date',
        'actual_return_date',
        'daily_rate',
        'total_days',
        'deposit_amount',
        'late_fee',
        'damage_fee',
        'condition_out',
        'condition_in',
        'handover_by',
        'received_by',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'start_date' => 'datetime',
            'due_date' => 'datetime',
            'actual_return_date' => 'datetime',
            'daily_rate' => 'decimal:2',
            'total_days' => 'integer',
            'deposit_amount' => 'decimal:2',
            'late_fee' => 'decimal:2',
            'damage_fee' => 'decimal:2',
        ];
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function posSession(): BelongsTo
    {
        return $this->belongsTo(PosSession::class);
    }

    public function posSessionItem(): BelongsTo
    {
        return $this->belongsTo(PosSessionItem::class);
    }

    public function sale(): BelongsTo
    {
        return $this->belongsTo(Sale::class);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function handoverBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'handover_by');
    }

    public function receivedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'received_by');
    }

    public function verification(): HasOne
    {
        return $this->hasOne(RentalVerification::class);
    }
}
