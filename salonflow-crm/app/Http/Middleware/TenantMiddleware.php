<?php

namespace App\Http\Middleware;

use App\Models\Tenant;
use App\Services\AuditService;
use App\Services\TenantContext;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class TenantMiddleware
{
    /**
     * Resolve the active tenant context safely and strictly enforce tenant isolation.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        $tenant = null;

        if ($user) {
            if ($user->isSuperAdmin()) {
                // 1. Super Admin Context
                $impersonatedId = session('impersonated_tenant_id');
                $requestedId = $request->query('tenant_id');

                if ($requestedId) {
                    $tenant = Tenant::find($requestedId);
                    if ($tenant && $tenant->id !== $impersonatedId) {
                        session(['impersonated_tenant_id' => $tenant->id]);
                        AuditService::log(
                            action: 'impersonate_context_switched',
                            entityType: 'Tenant',
                            entityId: $tenant->id,
                            oldValues: ['previous_impersonated_id' => $impersonatedId],
                            newValues: ['new_impersonated_id' => $tenant->id],
                            tenantId: $tenant->id,
                            userId: $user->id
                        );
                    }
                } elseif ($impersonatedId) {
                    $tenant = Tenant::find($impersonatedId);
                }

                // If super admin is accessing a CRM route without explicit impersonation,
                // do NOT fallback to Tenant::first() for platform-wide workspace routes (like /admin/users, /admin/settings/finance, /dashboard).
                if (!$tenant && !$request->is('super-admin*', 'admin/users*', 'admin/settings/finance*', 'dashboard*')) {
                    $tenant = Tenant::first();
                }
            } else {
                // 2. Regular Company Admin / Company User Context
                // Strict check: Never trust arbitrary tenant_id from frontend request
                if ($request->has('tenant_id')) {
                    $requestedId = (int) $request->input('tenant_id');
                    if (!$user->belongsToTenant($requestedId)) {
                        abort(403, 'Cross-tenant access rejected: You do not have active membership in this company.');
                    }
                    session(['active_tenant_id' => $requestedId]);
                    $tenant = Tenant::find($requestedId);
                } else {
                    $sessionTenantId = session('active_tenant_id');
                    if ($sessionTenantId && $user->belongsToTenant($sessionTenantId)) {
                        $tenant = Tenant::find($sessionTenantId);
                    } else {
                        $tenant = $user->tenants()->wherePivot('status', 'active')->first();
                        if ($tenant) {
                            session(['active_tenant_id' => $tenant->id]);
                        }
                    }
                }

                // If user is accessing CRM routes but has no active tenant membership
                if (!$tenant && !$request->is('login', 'logout', 'invitation*')) {
                    abort(403, 'Access denied: No active company membership found for your account.');
                }
            }
        } else {
            // 3. Unauthenticated guest (demo / public booking portal)
            if ($request->has('tenant_id')) {
                $tenant = Tenant::find($request->input('tenant_id'));
            }
            if (!$tenant) {
                $tenant = Tenant::first();
            }
        }

        // Validate tenant status if tenant resolved and user is not super admin
        if ($tenant && (!$user || !$user->isSuperAdmin()) && $tenant->status !== 'active') {
            abort(403, "The company '{$tenant->business_name}' account is currently {$tenant->status}. Please contact platform support.");
        }

        // Set globally scoped tenant
        if ($tenant) {
            TenantContext::setTenant($tenant);
        } else {
            TenantContext::clear();
        }

        return $next($request);
    }

    /**
     * Clean up tenant context when the request cycle terminates.
     */
    public function terminate(Request $request, Response $response): void
    {
        TenantContext::clear();
    }
}
