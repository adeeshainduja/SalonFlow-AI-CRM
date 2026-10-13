<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * App\Models\WaitlistEntry
 *
 * @property int $id
 * @property int $tenant_id
 * @property int $branch_id
 * @property int $customer_id
 * @property int $service_id
 * @property int|null $preferred_staff_id
 * @property \Carbon\Carbon|null $requested_date
 * @property string|null $preferred_time_range
 * @property string|null $notes
 * @property string $status
 * @property \Carbon\Carbon|null $created_at
 * @property \Carbon\Carbon|null $updated_at
 *
 * @property-read \App\Models\Branch|null $branch
 * @property-read \App\Models\Customer|null $customer
 * @property-read \App\Models\Service|null $service
 * @property-read \App\Models\Staff|null $preferredStaff
 */
class WaitlistEntry extends Model
{
    use HasFactory, BelongsToTenant;

    protected $fillable = [
        'tenant_id',
        'branch_id',
        'customer_id',
        'service_id',
        'preferred_staff_id',
        'requested_date',
        'preferred_time_range',
        'notes',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'requested_date' => 'date',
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

    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }

    public function preferredStaff(): BelongsTo
    {
        return $this->belongsTo(Staff::class, 'preferred_staff_id');
    }
}
