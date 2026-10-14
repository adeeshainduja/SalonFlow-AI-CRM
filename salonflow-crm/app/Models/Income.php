<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Income extends Model
{
    use HasFactory, BelongsToTenant;

    protected $fillable = [
        'tenant_id',
        'branch_id',
        'category_id',
        'source_type', // DIRECT_INCOME, POS_SALE, INVOICE_PAYMENT, RENTAL
        'source_id',
        'payment_id',
        'title',
        'amount',
        'vat_enabled',
        'vat_percentage',
        'vat_amount',
        'sscl_enabled',
        'sscl_percentage',
        'sscl_amount',
        'total_amount',
        'payment_method',
        'reference',
        'income_date',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'vat_enabled' => 'boolean',
            'vat_percentage' => 'decimal:2',
            'vat_amount' => 'decimal:2',
            'sscl_enabled' => 'boolean',
            'sscl_percentage' => 'decimal:2',
            'sscl_amount' => 'decimal:2',
            'total_amount' => 'decimal:2',
            'income_date' => 'date',
        ];
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(IncomeCategory::class, 'category_id');
    }

    public function payment(): BelongsTo
    {
        return $this->belongsTo(Payment::class, 'payment_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
