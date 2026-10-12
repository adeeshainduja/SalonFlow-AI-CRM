<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ServiceProduct extends Model
{
    use HasFactory;

    protected $fillable = [
        'service_id',
        'product_id',
        'quantity_required',
        'unit_of_measure',
        'is_mandatory',
    ];

    protected function casts(): array
    {
        return [
            'quantity_required' => 'decimal:2',
            'is_mandatory' => 'boolean',
        ];
    }

    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}
