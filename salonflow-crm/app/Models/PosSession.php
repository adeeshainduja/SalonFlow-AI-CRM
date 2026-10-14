<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PosSession extends Model
{
    use HasFactory, BelongsToTenant;

    protected $table = 'pos_sessions';

    protected $fillable = [
        'tenant_id',
        'branch_id',
        'customer_id',
        'appointment_id',
        'sale_id',
        'session_number',
        'status', // draft, confirmed, in_service, ready_for_payment, completed, cancelled
        'payment_status', // unpaid, paid, voided
        'subtotal',
        'discount_amount',
        'tax_amount',
        'total_amount',
        'notes',
        'lock_version',
        'created_by',
        'cashier_id',
        'session_metadata',
        'started_at',
        'completed_at',
    ];

    protected function casts(): array
    {
        return [
            'subtotal' => 'decimal:2',
            'discount_amount' => 'decimal:2',
            'tax_amount' => 'decimal:2',
            'total_amount' => 'decimal:2',
            'lock_version' => 'integer',
            'session_metadata' => 'array',
            'started_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function appointment(): BelongsTo
    {
        return $this->belongsTo(Appointment::class);
    }

    public function sale(): BelongsTo
    {
        return $this->belongsTo(Sale::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function cashier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cashier_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(PosSessionItem::class);
    }

    public function tasks(): HasMany
    {
        return $this->hasMany(ServiceTask::class);
    }

    public function changeLogs(): HasMany
    {
        return $this->hasMany(SessionChangeLog::class);
    }

    public function rentalTransactions(): HasMany
    {
        return $this->hasMany(RentalTransaction::class);
    }

    /**
     * Check if all required service tasks are completed.
     */
    public function areAllServicesCompleted(): bool
    {
        $serviceItemCount = $this->items()->where('item_type', 'service')->count();
        if ($serviceItemCount === 0) {
            return true;
        }

        // Must have tasks and all non-cancelled tasks must be completed
        $tasks = $this->tasks()->where('status', '!=', 'cancelled')->get();
        if ($tasks->isEmpty()) {
            return false;
        }

        return $tasks->every(fn($t) => $t->status === 'completed');
    }

    /**
     * Recalculate session financial running totals from its items.
     */
    public function recalculateTotals(bool $isTaxInclusive = true, float $taxRate = 15.0): void
    {
        $items = $this->items()->where('status', '!=', 'cancelled')->get();
        $totalDiscount = (float) $this->discount_amount;

        $itemsTotal = 0.0;
        foreach ($items as $item) {
            $itemsTotal += ((float) $item->unit_price * (float) $item->quantity);
        }

        $afterDiscount = max(0.0, $itemsTotal - $totalDiscount);

        if ($isTaxInclusive) {
            $totalTax = ($taxRate > 0) ? round($afterDiscount - ($afterDiscount / (1 + ($taxRate / 100))), 2) : 0.0;
            $subtotal = round($afterDiscount - $totalTax, 2);
            $grandTotal = $afterDiscount;
        } else {
            $totalTax = ($taxRate > 0) ? round($afterDiscount * ($taxRate / 100), 2) : 0.0;
            $subtotal = $afterDiscount;
            $grandTotal = round($afterDiscount + $totalTax, 2);
        }

        $this->update([
            'subtotal' => $subtotal,
            'tax_amount' => $totalTax,
            'total_amount' => $grandTotal,
        ]);
    }
}
