<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Expense extends Model
{
    use HasFactory, BelongsToTenant;

    protected $fillable = [
        'tenant_id',
        'branch_id',
        'expense_category_id',
        'title',
        'net_amount',
        'amount',
        'vat_enabled',
        'vat_percentage',
        'vat_amount',
        'status', // PAID, UNPAID, PARTIALLY_PAID
        'payment_method',
        'expense_date',
        'due_date',
        'description',
        'receipt_path',
        'supplier_id',
        'reference',
        'approved_by',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'net_amount' => 'decimal:2',
            'amount' => 'decimal:2',
            'vat_enabled' => 'boolean',
            'vat_percentage' => 'decimal:2',
            'vat_amount' => 'decimal:2',
            'expense_date' => 'date',
            'due_date' => 'date',
        ];
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(ExpenseCategory::class, 'expense_category_id');
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
