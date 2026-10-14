<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Review extends Model
{
    use HasFactory, BelongsToTenant;

    protected $fillable = [
        'tenant_id',
        'branch_id',
        'customer_id',
        'visit_type',
        'visit_id',
        'review_type', // 'company', 'staff'
        'target_staff_id',
        'service_id',
        'rating',
        'criteria_ratings',
        'review_text',
        'verification_status', // 'verified_service', 'unverified'
        'moderation_status', // 'published', 'flagged', 'hidden', 'archived'
        'is_public',
        'response_text',
        'response_by',
        'responded_at',
    ];

    protected function casts(): array
    {
        return [
            'rating' => 'decimal:1',
            'criteria_ratings' => 'array',
            'is_public' => 'boolean',
            'responded_at' => 'datetime',
        ];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function staff(): BelongsTo
    {
        return $this->belongsTo(Staff::class, 'target_staff_id');
    }

    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }

    public function responder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'response_by');
    }

    public function scopeCompany($query)
    {
        return $query->where('review_type', 'company');
    }

    public function scopeStaffReview($query)
    {
        return $query->where('review_type', 'staff');
    }

    public function scopePublished($query)
    {
        return $query->where('moderation_status', 'published');
    }

    public function scopePublicViewable($query)
    {
        return $query->where('moderation_status', 'published')->where('is_public', true);
    }
}
