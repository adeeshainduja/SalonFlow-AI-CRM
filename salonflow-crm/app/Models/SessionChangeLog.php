<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SessionChangeLog extends Model
{
    use HasFactory, BelongsToTenant;

    public $timestamps = false;

    protected $table = 'session_change_logs';

    protected $fillable = [
        'tenant_id',
        'pos_session_id',
        'user_id',
        'action', // created, item_added, item_removed, status_changed, price_adjusted, cancelled
        'description',
        'old_values',
        'new_values',
        'reason',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'old_values' => 'array',
            'new_values' => 'array',
            'created_at' => 'datetime',
        ];
    }

    public function posSession(): BelongsTo
    {
        return $this->belongsTo(PosSession::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
