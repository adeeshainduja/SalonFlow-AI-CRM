<?php

namespace App\Http\Controllers;

use App\Models\ApiAccessLog;
use App\Models\ApiCredential;
use App\Models\Branch;
use App\Models\Tenant;
use App\Services\ApiIntegrationService;
use App\Services\TenantContext;
use Illuminate\Http\Request;

class ApiCredentialController extends Controller
{
    public function __construct(
        protected ApiIntegrationService $apiService
    ) {}

    protected function getContext(Request $request): array
    {
        $tenant = TenantContext::getTenant();
        if (!$tenant) {
            $tenantId = session('active_tenant_id') ?? session('impersonated_tenant_id') ?? $request->query('tenant_id');
            if ($tenantId) {
                $tenant = \App\Models\Tenant::find($tenantId);
            }
            if (!$tenant && auth()->check() && !auth()->user()->isSuperAdmin()) {
                $tenant = auth()->user()->tenants()->wherePivot('status', 'active')->first();
            }
            if (!$tenant) {
                $tenant = \App\Models\Tenant::find(10) ?? \App\Models\Tenant::first();
            }
        }

        $currentTenant = [
            'id' => $tenant?->id ?? 10,
            'slug' => $tenant?->name ?? 'ceylon-beauty',
            'name' => $tenant?->business_name ?? 'Ceylon Beauty Spa',
            'currency' => $tenant?->currency ?? 'LKR',
        ];

        $branch = TenantContext::getBranch();
        if (!$branch && $tenant) {
            $branchId = session('active_branch_id');
            $branch = $branchId ? Branch::find($branchId) : Branch::where('tenant_id', $tenant->id)->first();
        }

        $currentBranch = [
            'id' => $branch?->id ?? 1,
            'name' => $branch?->name ?? 'Colombo Flagship',
        ];

        return compact('currentTenant', 'currentBranch');
    }

    public function index(Request $request)
    {
        $ctx = $this->getContext($request);
        $tenantId = is_array($ctx['currentTenant']) ? $ctx['currentTenant']['id'] : $ctx['currentTenant']->id;

        $credentials = ApiCredential::where('tenant_id', $tenantId)->latest()->get();
        $recentLogs = ApiAccessLog::where('tenant_id', $tenantId)->latest('created_at')->take(15)->get();

        return view('settings.api_credentials', array_merge($ctx, [
            'credentials' => $credentials,
            'recentLogs' => $recentLogs,
            'availableScopes' => [
                'salon:read' => 'Read Salon Profile & Branch Locations',
                'services:read' => 'Read Public Services & Pricing Catalog',
                'packages:read' => 'Read Packages & Membership Tiers',
                'staff:read' => 'Read Staff Specialist Directory & Ratings',
                'reviews:read' => 'Export & Read Customer Reviews',
                'appointments:read' => 'Synchronize Appointment Bookings',
                'customers:read' => 'Synchronize Customer Data (Requires strict privacy agreement)',
            ],
        ]));
    }

    public function store(Request $request)
    {
        $ctx = $this->getContext($request);
        $tenantId = is_array($ctx['currentTenant']) ? $ctx['currentTenant']['id'] : $ctx['currentTenant']->id;

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'scopes' => ['required', 'array', 'min:1'],
            'rate_limit_per_minute' => ['nullable', 'integer', 'min:10', 'max:300'],
            'allowed_origins' => ['nullable', 'string'],
        ]);

        $origins = null;
        if (!empty($validated['allowed_origins'])) {
            $origins = array_map('trim', explode(',', $validated['allowed_origins']));
        }

        $result = $this->apiService->generateCredential(
            $tenantId,
            $validated['name'],
            $validated['scopes'],
            $origins,
            $validated['rate_limit_per_minute'] ?? 60,
            auth()->id() ?? 1
        );

        return redirect()->back()->with([
            'success' => "API Credential '{$validated['name']}' created successfully.",
            'new_token' => $result['plain_token'],
            'new_client_id' => $result['client_id'],
        ]);
    }

    public function destroy(Request $request, int $id)
    {
        $ctx = $this->getContext($request);
        $tenantId = is_array($ctx['currentTenant']) ? $ctx['currentTenant']['id'] : $ctx['currentTenant']->id;

        $credential = ApiCredential::where('tenant_id', $tenantId)->findOrFail($id);
        $credential->delete();

        return redirect()->back()->with('success', 'API Credential revoked and deleted.');
    }
}
