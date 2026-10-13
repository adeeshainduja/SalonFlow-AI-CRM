<?php

namespace App\Http\Middleware;

use App\Models\Branch;
use App\Services\TenantContext;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class BranchAccessMiddleware
{
    /**
     * Ensure the user has verified access to the requested branch.
     * Branch-restricted users can access only their assigned branches.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        // Guest / unauthenticated allowed for demo/public routes
        if (!$user) {
            return $next($request);
        }

        // Super Admin bypasses branch restrictions
        if ($user->isSuperAdmin()) {
            return $next($request);
        }

        $tenantId = TenantContext::getTenantId();
        if (!$tenantId) {
            return $next($request);
        }

        // Extract branch ID from route or query parameter or header
        $branchId = $request->route('branch')
            ?? $request->route('branch_id')
            ?? $request->input('branch_id')
            ?? $request->query('branch_id')
            ?? session('active_branch_id');

        if ($branchId instanceof Branch) {
            $branchId = $branchId->id;
        }

        if ($branchId) {
            $branchId = (int) $branchId;
            if (!$user->hasBranchAccess($branchId, $tenantId)) {
                if ($request->expectsJson()) {
                    return response()->json(['message' => 'Unauthorized: You are not assigned to this branch location.'], 403);
                }
                abort(403, 'Branch Access Restricted: You do not have permission to view or manage this branch location.');
            }
        }

        return $next($request);
    }
}
