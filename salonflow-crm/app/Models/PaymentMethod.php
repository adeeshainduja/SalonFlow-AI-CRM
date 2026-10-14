<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PaymentMethod extends Model
{
    use HasFactory, BelongsToTenant;

    protected $fillable = [
        'tenant_id',
        'name',
        'code',
        'is_active',
        'is_system',
        'requires_reference',
        'allowed_in_pos',
        'default_account_id',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'is_system' => 'boolean',
            'requires_reference' => 'boolean',
            'allowed_in_pos' => 'boolean',
        ];
    }

    public function defaultAccount(): BelongsTo
    {
        return $this->belongsTo(FinanceAccount::class, 'default_account_id');
    }
}
