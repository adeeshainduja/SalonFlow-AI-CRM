<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Service extends Model
{
    use HasFactory, BelongsToTenant;

    protected $fillable = [
        'tenant_id',
        'category_id',
        'name',
        'description',
        'duration_minutes',
        'buffer_time_before',
        'buffer_time_after',
        'price',
        'cost',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'cost' => 'decimal:2',
            'duration_minutes' => 'integer',
            'buffer_time_before' => 'integer',
            'buffer_time_after' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(ServiceCategory::class, 'category_id');
    }

    public function staff(): BelongsToMany
    {
        return $this->belongsToMany(Staff::class, 'staff_services')
            ->withPivot(['custom_duration_minutes', 'custom_price'])
            ->withTimestamps();
    }

    public function serviceProducts(): HasMany
    {
        return $this->hasMany(ServiceProduct::class);
    }

    public function products(): BelongsToMany
    {
        return $this->belongsToMany(Product::class, 'service_products')
            ->withPivot(['quantity_required', 'unit_of_measure', 'is_mandatory'])
            ->withTimestamps();
    }

    public function appointmentServices(): HasMany
    {
        return $this->hasMany(AppointmentService::class);
    }

    public function methods(): HasMany
    {
        return $this->hasMany(ServiceMethod::class)->orderBy('sort_order')->orderBy('id');
    }

    public function optionGroups(): HasMany
    {
        return $this->hasMany(ServiceOptionGroup::class)->orderBy('sort_order')->orderBy('id');
    }

    public function priceRules(): HasMany
    {
        return $this->hasMany(ServicePriceRule::class);
    }
}
