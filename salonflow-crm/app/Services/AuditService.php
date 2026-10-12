<?php

namespace App\Services;

use App\Models\AuditLog;

class AuditService
{
    /**
     * Record an audit log entry for sensitive changes.
     */
    public static function log(
        string $action,
        string $entityType,
        ?int $entityId = null,
        ?array $oldValues = null,
        ?array $newValues = null,
        ?int $tenantId = null,
        ?int $userId = null
    ): AuditLog {
        return AuditLog::create([
            'tenant_id' => $tenantId ?? TenantContext::getTenantId(),
            'user_id' => $userId ?? auth()->id(),
            'action' => $action,
            'entity_type' => $entityType,
            'entity_id' => $entityId,
            'old_values' => $oldValues,
            'new_values' => $newValues,
            'ip_address' => request()->ip() ?? '127.0.0.1',
            'user_agent' => request()->userAgent() ?? 'CLI/System',
            'created_at' => now(),
        ]);
    }
}
