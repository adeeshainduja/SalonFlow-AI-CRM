<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class FinancialJournal extends Model
{
    use HasFactory, BelongsToTenant;

    protected $fillable = [
        'tenant_id',
        'branch_id',
        'journal_number',
        'source_type',
        'source_id',
        'source_reference',
        'description',
        'transaction_date',
        'total_amount',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'transaction_date' => 'date',
            'total_amount' => 'decimal:2',
        ];
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function lines(): HasMany
    {
        return $this->hasMany(FinancialJournalLine::class, 'journal_id');
    }

    public function getIsBalancedAttribute(): bool
    {
        $debits = (float) $this->lines()->where('entry_type', 'DEBIT')->sum('amount');
        $credits = (float) $this->lines()->where('entry_type', 'CREDIT')->sum('amount');
        return abs($debits - $credits) < 0.01;
    }
}
