<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * App\Models\Appointment
 *
 * @property int $id
 * @property int $tenant_id
 * @property int $branch_id
 * @property int $customer_id
 * @property string $appointment_number
 * @property \Carbon\Carbon|null $starts_at
 * @property \Carbon\Carbon|null $ends_at
 * @property string $status
 * @property string $booking_source
 * @property string|null $notes
 * @property int|null $created_by
 * @property \Carbon\Carbon|null $created_at
 * @property \Carbon\Carbon|null $updated_at
 *
 * @property-read \App\Models\Branch|null $branch
 * @property-read \App\Models\Customer|null $customer
 * @property-read \App\Models\User|null $creator
 * @property-read \App\Models\Staff|null $staff
 * @property-read \App\Models\TreatmentRecord|null $treatmentRecord
 * @property-read \App\Models\Sale|null $sale
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\AppointmentService> $services
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\AppointmentService> $appointmentServices
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\AppointmentStatusHistory> $statusHistory
 */
class Appointment extends Model
{
    use HasFactory, BelongsToTenant;

    protected $fillable = [
        'tenant_id',
        'branch_id',
        'customer_id',
        'appointment_number',
        'starts_at',
        'ends_at',
        'status',
        'booking_source',
        'notes',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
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

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * @return HasMany<AppointmentService>
     */
    public function appointmentServices(): HasMany
    {
        return $this->hasMany(AppointmentService::class);
    }

    public function staff(): \Illuminate\Database\Eloquent\Relations\HasOneThrough
    {
        return $this->hasOneThrough(Staff::class, AppointmentService::class, 'appointment_id', 'id', 'id', 'staff_id');
    }

    /**
     * @return HasMany<AppointmentService>
     */
    public function services(): HasMany
    {
        return $this->hasMany(AppointmentService::class);
    }

    public function statusHistory(): HasMany
    {
        return $this->hasMany(AppointmentStatusHistory::class);
    }

    public function treatmentRecord(): HasOne
    {
        return $this->hasOne(TreatmentRecord::class);
    }

    public function sale(): HasOne
    {
        return $this->hasOne(Sale::class);
    }

    public function updateStatus(string $newStatus, ?int $userId = null, ?string $reason = null): void
    {
        $oldStatus = $this->status;
        $this->update(['status' => $newStatus]);

        $this->statusHistory()->create([
            'status_from' => $oldStatus,
            'status_to' => $newStatus,
            'changed_by' => $userId,
            'reason' => $reason,
        ]);
    }
}
