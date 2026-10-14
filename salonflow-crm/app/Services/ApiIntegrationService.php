<?php

namespace App\Services;

use App\Models\ApiAccessLog;
use App\Models\ApiCredential;
use Illuminate\Support\Str;

class ApiIntegrationService
{
    /**
     * Generate a new scoped API credential for third-party integrations.
     */
    public function generateCredential(
        int $tenantId,
        string $name,
        array $scopes = ['salon:read', 'services:read', 'staff:read', 'reviews:read'],
        ?array $allowedOrigins = null,
        int $rateLimit = 60,
        ?int $userId = null
    ): array {
        $clientId = 'sf_client_' . Str::random(24);
        $plainSecret = 'sf_sec_' . Str::random(48);
        $tokenHash = hash('sha256', $plainSecret);

        $credential = ApiCredential::create([
            'tenant_id' => $tenantId,
            'name' => $name,
            'client_id' => $clientId,
            'token_hash' => $tokenHash,
            'scopes' => $scopes,
            'allowed_origins' => $allowedOrigins,
            'rate_limit_per_minute' => $rateLimit,
            'is_active' => true,
            'created_by' => $userId,
        ]);

        return [
            'credential' => $credential,
            'client_id' => $clientId,
            'plain_token' => $plainSecret,
        ];
    }

    /**
     * Validate an incoming Bearer token and check required scopes.
     */
    public function validateToken(string $bearerToken, ?string $requiredScope = null): ?ApiCredential
    {
        $token = trim(str_replace('Bearer ', '', $bearerToken));
        if (empty($token)) {
            return null;
        }

        $hash = hash('sha256', $token);
        $credential = ApiCredential::where('token_hash', $hash)->first();

        if (!$credential || !$credential->isValid()) {
            return null;
        }

        if ($requiredScope && !$credential->hasScope($requiredScope)) {
            return null;
        }

        $credential->update(['last_used_at' => now()]);

        return $credential;
    }

    /**
     * Log API access for security audit trail.
     */
    public function logAccess(
        int $tenantId,
        ?int $credentialId,
        string $endpoint,
        string $method,
        string $ip,
        ?string $userAgent,
        int $responseCode
    ): void {
        try {
            ApiAccessLog::create([
                'tenant_id' => $tenantId,
                'api_credential_id' => $credentialId,
                'endpoint' => $endpoint,
                'method' => strtoupper($method),
                'ip_address' => $ip,
                'user_agent' => substr((string) $userAgent, 0, 255),
                'response_code' => $responseCode,
                'created_at' => now(),
            ]);
        } catch (\Throwable $e) {
            // Fail silent on logging error to prevent interrupting valid requests
        }
    }
}
