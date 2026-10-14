<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RentalVerification extends Model
{
    use HasFactory, BelongsToTenant;

    protected $table = 'rental_verifications';

    protected $fillable = [
        'tenant_id',
        'customer_id',
        'rental_transaction_id',
        'id_type', // nic, passport, driving_license
        'id_number',
        'id_photo_path',
        'privacy_acknowledged',
        'verified_by',
        'verified_at',
        'status', // pending, verified, rejected, expired
    ];

    protected function casts(): array
    {
        return [
            'privacy_acknowledged' => 'boolean',
            'verified_at' => 'datetime',
        ];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function rentalTransaction(): BelongsTo
    {
        return $this->belongsTo(RentalTransaction::class);
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }
}
