<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class PosSessionItem extends Model
{
    use HasFactory, BelongsToTenant;

    protected $table = 'pos_session_items';

    protected $fillable = [
        'pos_session_id',
        'tenant_id',
        'item_type', // service, package, product, rental
        'item_id',
        'name',
        'quantity',
        'unit_price',
        'discount_amount',
        'tax_rate',
        'tax_amount',
        'subtotal',
        'total_amount',
        'staff_id',
        'stylist_name',
        'stylist_premium',
        'method_id',
        'method_name',
        'scheduled_start_time',
        'scheduled_end_time',
        'status', // pending, in_progress, completed, cancelled
        'options_snapshot',
        'charges_snapshot',
        'rental_metadata',
        'package_parent_id',
    ];

    protected function casts(): array
    {
        return [
            'quantity' => 'decimal:2',
            'unit_price' => 'decimal:2',
            'discount_amount' => 'decimal:2',
            'tax_rate' => 'decimal:2',
            'tax_amount' => 'decimal:2',
            'subtotal' => 'decimal:2',
            'total_amount' => 'decimal:2',
            'stylist_premium' => 'decimal:2',
            'scheduled_start_time' => 'datetime',
            'scheduled_end_time' => 'datetime',
            'options_snapshot' => 'array',
            'charges_snapshot' => 'array',
            'rental_metadata' => 'array',
        ];
    }

    public function posSession(): BelongsTo
    {
        return $this->belongsTo(PosSession::class);
    }

    public function staff(): BelongsTo
    {
        return $this->belongsTo(Staff::class);
    }

    public function serviceTask(): HasOne
    {
        return $this->hasOne(ServiceTask::class, 'pos_session_item_id');
    }

    public function rentalTransaction(): HasOne
    {
        return $this->hasOne(RentalTransaction::class, 'pos_session_item_id');
    }

    public function packageParent(): BelongsTo
    {
        return $this->belongsTo(PosSessionItem::class, 'package_parent_id');
    }

    public function packageChildren(): HasMany
    {
        return $this->hasMany(PosSessionItem::class, 'package_parent_id');
    }
}
