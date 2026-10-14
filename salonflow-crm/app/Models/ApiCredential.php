<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ApiCredential extends Model
{
    use HasFactory, BelongsToTenant;

    protected $fillable = [
        'tenant_id',
        'name',
        'client_id',
        'token_hash',
        'scopes',
        'allowed_origins',
        'rate_limit_per_minute',
        'is_active',
        'last_used_at',
        'expires_at',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'scopes' => 'array',
            'allowed_origins' => 'array',
            'is_active' => 'boolean',
            'last_used_at' => 'datetime',
            'expires_at' => 'datetime',
        ];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function accessLogs(): HasMany
    {
        return $this->hasMany(ApiAccessLog::class);
    }

    public function hasScope(string $scope): bool
    {
        if (!$this->scopes) {
            return false;
        }
        return in_array('*', $this->scopes, true) || in_array($scope, $this->scopes, true);
    }

    public function isValid(): bool
    {
        if (!$this->is_active) {
            return false;
        }
        if ($this->expires_at && $this->expires_at->isPast()) {
            return false;
        }
        return true;
    }
}
