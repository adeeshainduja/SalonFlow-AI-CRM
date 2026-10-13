<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Product extends Model
{
    use HasFactory, BelongsToTenant;

    protected $fillable = [
        'tenant_id',
        'category_id',
        'supplier_id',
        'name',
        'sku',
        'barcode',
        'description',
        'image_path',
        'type',
        'unit_price',
        'cost_price',
        'min_stock_alert',
        'is_active',
    ];

    protected $appends = ['image_url'];

    public function getImagePathAttribute(): ?string
    {
        if (array_key_exists('image_path', $this->attributes) && !empty($this->attributes['image_path'])) {
            return $this->attributes['image_path'];
        }

        $desc = $this->attributes['description'] ?? '';
        if (is_string($desc) && str_starts_with($desc, '__IMG__:')) {
            $parts = explode("\n", $desc, 2);
            return trim(substr($parts[0], 8));
        }

        return null;
    }

    public function getCleanDescriptionAttribute(): string
    {
        $desc = $this->attributes['description'] ?? '';
        if (is_string($desc) && str_starts_with($desc, '__IMG__:')) {
            $parts = explode("\n", $desc, 2);
            return trim($parts[1] ?? '');
        }
        return (string) $desc;
    }

    public function getImageUrlAttribute(): string
    {
        $path = $this->image_path;
        if ($path) {
            if (\Illuminate\Support\Facades\Storage::disk('public')->exists($path)) {
                return \Illuminate\Support\Facades\Storage::url($path);
            }
            if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://') || str_starts_with($path, '/')) {
                return $path;
            }
        }

        return asset('images/product-placeholder.svg');
    }

    protected function casts(): array
    {
        return [
            'unit_price' => 'decimal:2',
            'cost_price' => 'decimal:2',
            'min_stock_alert' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(ProductCategory::class, 'category_id');
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    public function branchStocks(): HasMany
    {
        return $this->hasMany(BranchStock::class);
    }

    public function branchStock(): HasMany
    {
        return $this->branchStocks();
    }

    public function stockMovements(): HasMany
    {
        return $this->hasMany(StockMovement::class);
    }

    public function stockReservations(): HasMany
    {
        return $this->hasMany(StockReservation::class);
    }

    public function services(): BelongsToMany
    {
        return $this->belongsToMany(Service::class, 'service_products')
            ->withPivot(['quantity_required', 'unit_of_measure', 'is_mandatory'])
            ->withTimestamps();
    }

    public function getStockAtBranch(int $branchId): int
    {
        return $this->branchStocks()->where('branch_id', $branchId)->value('current_stock') ?? 0;
    }
}
