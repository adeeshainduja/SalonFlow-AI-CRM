<?php

namespace App\Http\Middleware;

use App\Models\Tenant;
use App\Services\ApiIntegrationService;
use App\Services\TenantContext;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class VerifyIntegrationApiKey
{
    public function __construct(
        protected ApiIntegrationService $apiService
    ) {}

    public function handle(Request $request, Closure $next, ?string $scope = null): Response
    {
        $authHeader = $request->header('Authorization') ?? $request->header('X-API-KEY');

        if (!$authHeader) {
            return response()->json([
                'success' => false,
                'error' => 'UNAUTHORIZED',
                'message' => 'Missing Authorization header. Expected Bearer token.',
            ], 401);
        }

        $credential = $this->apiService->validateToken($authHeader, $scope);

        if (!$credential) {
            return response()->json([
                'success' => false,
                'error' => 'FORBIDDEN',
                'message' => $scope
                    ? "Invalid or revoked API credentials, or missing required scope [{$scope}]."
                    : 'Invalid, expired, or revoked API credentials.',
            ], 403);
        }

        // Strictly bind tenant context from credential
        $tenant = Tenant::find($credential->tenant_id);
        if (!$tenant || $tenant->status === 'inactive') {
            return response()->json([
                'success' => false,
                'error' => 'TENANT_INACTIVE',
                'message' => 'The company associated with these API credentials is suspended or inactive.',
            ], 403);
        }

        TenantContext::setTenant($tenant);
        $request->merge(['active_tenant' => $tenant, 'api_credential' => $credential]);

        $response = $next($request);

        // Log API access
        $this->apiService->logAccess(
            $tenant->id,
            $credential->id,
            $request->path(),
            $request->method(),
            $request->ip(),
            $request->userAgent(),
            $response->getStatusCode()
        );

        return $response;
    }
}
