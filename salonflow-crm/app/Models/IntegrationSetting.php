<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Crypt;

class IntegrationSetting extends Model
{
    use HasFactory, BelongsToTenant;

    protected $fillable = [
        'tenant_id',
        'provider',
        'credentials_encrypted',
        'webhook_secret_encrypted',
        'settings',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'settings' => 'array',
            'is_active' => 'boolean',
        ];
    }

    public function setCredentialsAttribute(?array $value): void
    {
        $this->attributes['credentials_encrypted'] = $value ? Crypt::encryptString(json_encode($value)) : null;
    }

    public function getCredentialsAttribute(): ?array
    {
        if (empty($this->attributes['credentials_encrypted'])) {
            return null;
        }

        try {
            return json_decode(Crypt::decryptString($this->attributes['credentials_encrypted']), true);
        } catch (\Exception) {
            return null;
        }
    }

    public function setWebhookSecretAttribute(?string $value): void
    {
        $this->attributes['webhook_secret_encrypted'] = $value ? Crypt::encryptString($value) : null;
    }

    public function getWebhookSecretAttribute(): ?string
    {
        if (empty($this->attributes['webhook_secret_encrypted'])) {
            return null;
        }

        try {
            return Crypt::decryptString($this->attributes['webhook_secret_encrypted']);
        } catch (\Exception) {
            return null;
        }
    }
}
