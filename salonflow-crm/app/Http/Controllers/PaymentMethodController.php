<?php

namespace App\Http\Controllers;

use App\Models\FinanceAccount;
use App\Models\PaymentMethod;
use App\Services\FinancePostingService;
use App\Services\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PaymentMethodController extends Controller
{
    public function __construct(
        protected FinancePostingService $postingService = new FinancePostingService()
    ) {}

    protected function getContext(Request $request): array
    {
        $tenant = TenantContext::getTenant();

        if (!$tenant) {
            $tenantId = session('active_tenant_id') ?? session('impersonated_tenant_id') ?? $request->query('tenant_id');
            if ($tenantId) {
                $tenant = \App\Models\Tenant::find($tenantId);
            }
        }

        if (!$tenant && auth()->check() && !auth()->user()->isSuperAdmin()) {
            $tenant = auth()->user()->tenants()->wherePivot('status', 'active')->first();
        }

        if (!$tenant && auth()->check() && auth()->user()->isSuperAdmin()) {
            $tenant = \App\Models\Tenant::first();
        }

        if (!$tenant) {
            abort(403, 'No company context selected or available.');
        }

        TenantContext::setTenant($tenant);

        $currentTenant = [
            'id' => $tenant->id,
            'slug' => $tenant->name,
            'name' => $tenant->business_name,
            'currency' => $tenant->currency ?: 'LKR',
            'status' => $tenant->status,
        ];

        return compact('currentTenant');
    }

    public function index(Request $request): View
    {
        $ctx = $this->getContext($request);
        $tenantId = $ctx['currentTenant']['id'];

        $this->postingService->ensureDefaultAccounts($tenantId);

        $methods = PaymentMethod::with('defaultAccount')
            ->where(function ($q) use ($tenantId) {
                $q->whereNull('tenant_id')->orWhere('tenant_id', $tenantId);
            })
            ->orderBy('id')
            ->get();

        $accounts = FinanceAccount::where('tenant_id', $tenantId)
            ->whereIn('type', ['ASSET'])
            ->where('is_active', true)
            ->get();

        return view('finance.settings.payment_methods', array_merge($ctx, compact('methods', 'accounts')));
    }

    public function store(Request $request): RedirectResponse
    {
        $ctx = $this->getContext($request);
        $tenantId = $ctx['currentTenant']['id'];

        $validated = $request->validate([
            'name' => 'required|string|max:100',
            'code' => 'required|string|max:50',
            'requires_reference' => 'nullable|boolean',
            'allowed_in_pos' => 'nullable|boolean',
            'default_account_id' => 'nullable|integer|exists:finance_accounts,id',
        ]);

        PaymentMethod::create([
            'tenant_id' => $tenantId,
            'name' => $validated['name'],
            'code' => strtoupper($validated['code']),
            'requires_reference' => $request->boolean('requires_reference'),
            'allowed_in_pos' => $request->boolean('allowed_in_pos'),
            'default_account_id' => $validated['default_account_id'] ?? null,
            'is_active' => true,
            'is_system' => false,
        ]);

        return redirect()->route('finance.payment-methods.index')
            ->with('success', 'Payment method created successfully.');
    }

    public function toggle(Request $request, PaymentMethod $method): RedirectResponse
    {
        $ctx = $this->getContext($request);
        $tenantId = $ctx['currentTenant']['id'];

        if ($method->tenant_id && $method->tenant_id !== $tenantId) {
            abort(403, 'Unauthorized access.');
        }

        $method->update(['is_active' => !$method->is_active]);

        return redirect()->route('finance.payment-methods.index')
            ->with('success', "Payment method '{$method->name}' status updated.");
    }
}
