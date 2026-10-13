<?php

namespace App\Http\Middleware;

use App\Services\TenantContext;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckPermissionMiddleware
{
    /**
     * Enforce granular company-level permission checks on protected operations.
     */
    public function handle(Request $request, Closure $next, string $permission): Response
    {
        $user = $request->user();

        if (!$user) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Unauthenticated.'], 401);
            }
            return redirect()->guest(route('login'));
        }

        // Super Admin bypasses all tenant permissions
        if ($user->isSuperAdmin()) {
            return $next($request);
        }

        $tenantId = TenantContext::getTenantId();

        if (!$tenantId || !$user->hasPermission($permission, $tenantId)) {
            if ($request->expectsJson()) {
                return response()->json(['message' => "Permission denied: Requires {$permission}."], 403);
            }
            abort(403, "Access denied: Your role does not grant permission to '{$permission}' in this company.");
        }

        return $next($request);
    }
}
