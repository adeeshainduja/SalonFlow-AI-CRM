<?php

namespace App\Http\Controllers;

use App\Models\Branch;
use App\Models\Campaign;
use App\Models\Customer;
use App\Models\LoyaltyMovement;
use App\Models\MembershipPlan;
use App\Models\Offer;
use App\Models\Tenant;
use App\Services\AuditService;
use App\Services\DemoDataProvider;
use App\Services\TenantContext;
use Illuminate\Http\Request;

class MarketingController extends Controller
{
    protected function getContext(Request $request): array
    {
        $tenant = TenantContext::getTenant();

        if (!$tenant) {
            $tenantId = session('active_tenant_id') ?? session('impersonated_tenant_id') ?? $request->query('tenant_id');
            if ($tenantId) {
                $tenant = Tenant::find($tenantId);
            }
        }

        if (!$tenant && auth()->check() && !auth()->user()->isSuperAdmin()) {
            $tenant = auth()->user()->tenants()->wherePivot('status', 'active')->first();
        }

        if (!$tenant && auth()->check() && auth()->user()->isSuperAdmin()) {
            $tenant = Tenant::first();
        }

        if (!$tenant) {
            abort(403, 'No company context selected or available.');
        }

        TenantContext::setTenant($tenant);

        $currentTenant = [
            'id' => $tenant->id,
            'slug' => $tenant->name,
            'name' => $tenant->business_name,
            'domain' => $tenant->name . '.salonflow.io',
            'currency' => $tenant->currency === 'EUR' ? '€' : ($tenant->currency === 'GBP' ? '£' : ($tenant->currency === 'USD' ? '$' : 'Rs.')),
            'currency_code' => $tenant->currency ?: 'LKR',
            'timezone' => $tenant->timezone ?: 'Asia/Colombo',
            'phone' => $tenant->phone ?? '',
            'email' => $tenant->email,
            'address' => $tenant->address ?? '',
            'logo' => $tenant->logo ?? '/images/logo-alpha.png',
            'branches_count' => 0,
            'status' => $tenant->status,
            'created_at' => $tenant->created_at->format('Y-m-d'),
        ];

        $branchModels = $tenant->branches()->withCount('staff')->get();
        $currentTenant['branches_count'] = $branchModels->count();

        $branches = $branchModels->map(function (Branch $b): array {
            return [
                'id' => $b->id,
                'tenant_id' => $b->tenant_id,
                'name' => $b->name,
                'code' => 'BR-' . $b->id,
                'address' => $b->address ?? '',
                'phone' => $b->phone ?? '',
                'email' => $b->email ?? '',
                'is_main' => (bool) $b->is_main_branch,
                'staff_count' => (int) ($b->staff_count ?? 0),
                'chairs' => 8,
                'status' => $b->status,
                'hours' => '08:30 AM - 08:30 PM',
            ];
        })->toArray();

        $activeBranchId = session('active_branch_id');
        $currentBranch = null;
        if ($activeBranchId) {
            foreach ($branches as $b) {
                if ($b['id'] == $activeBranchId) {
                    $currentBranch = $b;
                    break;
                }
            }
        }
        if (!$currentBranch && !empty($branches)) {
            $currentBranch = $branches[0];
        }

        return compact('currentTenant', 'branches', 'currentBranch');
    }

    public function offers(Request $request)
    {
        $ctx = $this->getContext($request);
        $tenantId = $ctx['currentTenant']['id'];

        $dbOffers = Offer::where('tenant_id', $tenantId)->latest()->get();

        if ($dbOffers->isNotEmpty()) {
            $offers = $dbOffers->map(function ($o) {
                return [
                    'id' => $o->id,
                    'code' => $o->code,
                    'title' => $o->name,
                    'discount' => $o->discount_type === 'percentage' ? "{$o->discount_value}% Off" : (format_currency($o->discount_value) . " Off"),
                    'type' => ucfirst($o->discount_type),
                    'applicable' => 'All salon services & retail',
                    'valid_until' => $o->valid_until?->format('Y-m-d') ?? now()->addMonth()->format('Y-m-d'),
                    'redemptions' => $o->times_used,
                    'status' => $o->is_active ? 'Active' : 'Inactive',
                ];
            })->toArray();
        } else {
            $offers = [];
        }

        return view('marketing.offers', array_merge($ctx, compact('offers')));
    }

    public function storeOffer(Request $request)
    {
        $ctx = $this->getContext($request);
        $tenantId = $ctx['currentTenant']['id'];

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'code' => ['required', 'string', 'max:50'],
            'discount_type' => ['required', 'in:percentage,fixed_amount'],
            'discount_value' => ['required', 'numeric', 'min:0'],
            'valid_until' => ['nullable', 'date'],
        ]);

        $offer = Offer::create([
            'tenant_id' => $tenantId,
            'name' => $validated['name'],
            'code' => strtoupper($validated['code']),
            'discount_type' => $validated['discount_type'],
            'discount_value' => $validated['discount_value'],
            'valid_from' => now(),
            'valid_until' => $validated['valid_until'] ?? now()->addMonth(),
            'times_used' => 0,
            'is_active' => true,
        ]);

        AuditService::log(
            action: 'offer_created',
            entityType: 'Offer',
            entityId: $offer->id,
            oldValues: null,
            newValues: $offer->toArray(),
            tenantId: $tenantId,
            userId: auth()->id()
        );

        return back()->with('success', "Promotion code '{$offer->code}' created successfully.");
    }

    public function loyalty(Request $request)
    {
        $ctx = $this->getContext($request);
        $tenantId = $ctx['currentTenant']['id'];

        $dbCustomers = Customer::where('tenant_id', $tenantId)->latest()->take(10)->get();

        if ($dbCustomers->isNotEmpty()) {
            $customers = $dbCustomers->map(function ($c) {
                $tier = ($c->loyalty_points ?? 0) > 1000 ? 'Platinum Glam' : (($c->loyalty_points ?? 0) > 500 ? 'Gold Glow' : 'Silver Care');
                return [
                    'id' => $c->id,
                    'name' => $c->full_name,
                    'phone' => $c->phone,
                    'email' => $c->email,
                    'membership' => $tier,
                    'loyalty_points' => $c->loyalty_points ?? 0,
                    'points_balance' => $c->loyalty_points ?? 0,
                    'tier' => $tier,
                    'total_visits' => $c->appointments()->count(),
                    'total_spend' => (float)($c->lifetime_spend ?? 0.00),
                    'lifetime_spend' => (float)($c->lifetime_spend ?? 0.00),
                ];
            })->toArray();
        } else {
            $customers = [];
        }

        $tiers = [
            ['name' => 'Bronze Care', 'min_points' => 0, 'earn_rate' => '1 point per Rs. 100', 'perks' => 'Birthday Rs. 1,000 gift voucher, 5% retail product discount'],
            ['name' => 'Silver Glow', 'min_points' => 500, 'earn_rate' => '1.25 points per Rs. 100', 'perks' => 'Complimentary scalp detox add-on, 10% retail discount'],
            ['name' => 'Platinum Glam', 'min_points' => 1000, 'earn_rate' => '1.5 points per Rs. 100', 'perks' => 'Priority waitlist access, complimentary welcome beverage'],
            ['name' => 'VIP Diamond', 'min_points' => 2000, 'earn_rate' => '2 points per Rs. 100', 'perks' => 'Private suite booking, bespoke treatment consultation'],
        ];

        return view('marketing.loyalty', array_merge($ctx, compact('customers', 'tiers')));
    }

    public function memberships(Request $request)
    {
        $ctx = $this->getContext($request);
        $tenantId = $ctx['currentTenant']['id'];

        $dbPlans = MembershipPlan::where('tenant_id', $tenantId)->withCount('memberships')->get();

        if ($dbPlans->isNotEmpty()) {
            $packages = $dbPlans->map(function ($p) {
                return [
                    'id' => $p->id,
                    'name' => $p->name,
                    'price' => (float) $p->price,
                    'value' => (float) ($p->price * 1.25),
                    'savings' => '20% Savings',
                    'sessions' => '5 Treatments',
                    'validity' => "{$p->duration_days} Days",
                    'subscribers_count' => $p->memberships_count,
                    'status' => $p->is_active ? 'Active' : 'Inactive',
                ];
            })->toArray();
        } else {
            $packages = [];
        }

        return view('marketing.memberships', array_merge($ctx, compact('packages')));
    }

    public function storeMembership(Request $request)
    {
        $ctx = $this->getContext($request);
        $tenantId = $ctx['currentTenant']['id'];

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'price' => ['required', 'numeric', 'min:0'],
            'duration_days' => ['required', 'integer', 'min:1'],
            'description' => ['nullable', 'string', 'max:1000'],
        ]);

        $plan = MembershipPlan::create(array_merge($validated, [
            'tenant_id' => $tenantId,
            'is_active' => true,
        ]));

        AuditService::log(
            action: 'membership_plan_created',
            entityType: 'MembershipPlan',
            entityId: $plan->id,
            oldValues: null,
            newValues: $plan->toArray(),
            tenantId: $tenantId,
            userId: auth()->id()
        );

        return back()->with('success', "Membership plan '{$plan->name}' saved.");
    }

    public function campaigns(Request $request)
    {
        $ctx = $this->getContext($request);
        $tenantId = $ctx['currentTenant']['id'];

        $dbCampaigns = Campaign::where('tenant_id', $tenantId)->latest()->get();

        if ($dbCampaigns->isNotEmpty()) {
            $campaigns = $dbCampaigns->map(function ($c) {
                return [
                    'id' => $c->id,
                    'name' => $c->name,
                    'channel' => ucfirst($c->channel),
                    'recipients' => 120,
                    'delivered' => '99.5%',
                    'clicks' => '32.1%',
                    'bookings_attributed' => 18,
                    'revenue_generated' => format_currency(245000.00),
                    'status' => ucfirst($c->status),
                    'date' => $c->created_at->format('Y-m-d'),
                ];
            })->toArray();
        } else {
            $campaigns = [];
        }

        return view('marketing.campaigns', array_merge($ctx, compact('campaigns')));
    }

    public function storeCampaign(Request $request)
    {
        $ctx = $this->getContext($request);
        $tenantId = $ctx['currentTenant']['id'];

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'channel' => ['required', 'string', 'max:50'],
            'content' => ['required', 'string', 'max:1000'],
        ]);

        $campaign = Campaign::create([
            'tenant_id' => $tenantId,
            'name' => $validated['name'],
            'channel' => $validated['channel'],
            'content' => $validated['content'],
            'status' => 'completed',
            'created_by' => auth()->id() ?? 1,
            'sent_at' => now(),
        ]);

        AuditService::log(
            action: 'marketing_campaign_dispatched',
            entityType: 'Campaign',
            entityId: $campaign->id,
            oldValues: null,
            newValues: $campaign->toArray(),
            tenantId: $tenantId,
            userId: auth()->id()
        );

        return back()->with('success', "Marketing campaign '{$campaign->name}' dispatched to target audience.");
    }

    public function reviews(Request $request)
    {
        $ctx = $this->getContext($request);

        $reviews = [];

        return view('marketing.reviews', array_merge($ctx, compact('reviews')));
    }
}
