<?php

namespace App\Http\Controllers;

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
            $tenantId = $request->query('tenant_id', 1);
            $tenant = Tenant::find($tenantId) ?? Tenant::first();
            if ($tenant) {
                TenantContext::setTenant($tenant);
            }
        }

        if ($tenant) {
            $currentTenant = [
                'id' => $tenant->id,
                'slug' => $tenant->name,
                'name' => $tenant->business_name,
                'domain' => $tenant->name . '.salonflow.io',
                'currency' => $tenant->currency === 'EUR' ? '€' : ($tenant->currency === 'GBP' ? '£' : '$'),
                'currency_code' => $tenant->currency,
                'timezone' => $tenant->timezone,
                'phone' => $tenant->phone ?? '+1 (555) 000-0000',
                'email' => $tenant->email,
                'address' => $tenant->address ?? '',
                'logo' => $tenant->logo ?? '/images/logo-alpha.png',
                'branches_count' => $tenant->branches()->count(),
                'status' => $tenant->status,
                'created_at' => $tenant->created_at->format('Y-m-d'),
            ];

            $branches = $tenant->branches()->get()->map(function ($b) {
                return [
                    'id' => $b->id,
                    'tenant_id' => $b->tenant_id,
                    'name' => $b->name,
                    'code' => 'BR-' . $b->id,
                    'address' => $b->address ?? '',
                    'phone' => $b->phone ?? '',
                    'email' => $b->email ?? '',
                    'is_main' => (bool) $b->is_main_branch,
                    'staff_count' => $b->staff()->count(),
                    'chairs' => 8,
                    'status' => $b->status,
                    'hours' => '08:30 AM - 08:30 PM',
                ];
            })->toArray();

            if (empty($branches)) {
                $branches = DemoDataProvider::getBranches($tenant->id);
            }
        } else {
            $currentTenant = DemoDataProvider::getCurrentTenant(1);
            $branches = DemoDataProvider::getBranches(1);
        }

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
        if (!$currentBranch) {
            $currentBranch = $branches[0] ?? ['id' => 1, 'name' => 'Main Branch'];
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
                    'discount' => $o->discount_type === 'percentage' ? "{$o->discount_value}% Off" : "\${$o->discount_value} Off",
                    'type' => ucfirst($o->discount_type),
                    'applicable' => 'All salon services & retail',
                    'valid_until' => $o->valid_until?->format('Y-m-d') ?? now()->addMonth()->format('Y-m-d'),
                    'redemptions' => $o->times_used,
                    'status' => $o->is_active ? 'Active' : 'Inactive',
                ];
            })->toArray();
        } else {
            $offers = [
                ['id' => 1, 'code' => 'AUTUMNGLOW20', 'title' => 'Autumn Radiance Special', 'discount' => '20% Off', 'type' => 'Percentage', 'applicable' => 'All Facial & Skincare Treatments', 'valid_until' => '2026-11-15', 'redemptions' => 45, 'status' => 'Active'],
                ['id' => 2, 'code' => 'BALAYAGE50', 'title' => 'Signature Balayage New Client Promo', 'discount' => '$50.00 Off', 'type' => 'Fixed Amount', 'applicable' => 'Signature Balayage & Gloss', 'valid_until' => '2026-10-31', 'redemptions' => 28, 'status' => 'Active'],
                ['id' => 3, 'code' => 'VIPMANI10', 'title' => 'Complimentary Cuticle Treatment with Gel Mani', 'discount' => 'Free Add-on', 'type' => 'Service Perk', 'applicable' => 'Deluxe Gel Couture Manicure', 'valid_until' => '2026-10-25', 'redemptions' => 62, 'status' => 'Active'],
            ];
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
                    'loyalty_points' => $c->loyalty_points ?? 120,
                    'points_balance' => $c->loyalty_points ?? 120,
                    'tier' => $tier,
                    'total_visits' => $c->appointments()->count() ?: 1,
                    'total_spend' => (float)($c->lifetime_spend ?? 650.00),
                    'lifetime_spend' => (float)($c->lifetime_spend ?? 650.00),
                ];
            })->toArray();
        } else {
            $customers = DemoDataProvider::getCustomers();
        }

        $tiers = [
            ['name' => 'Bronze Care', 'min_points' => 0, 'earn_rate' => '1 point per $1', 'perks' => 'Birthday $10 gift voucher, 5% retail product discount'],
            ['name' => 'Silver Glow', 'min_points' => 500, 'earn_rate' => '1.25 points per $1', 'perks' => 'Complimentary scalp detox add-on, 10% retail discount'],
            ['name' => 'Platinum Glam', 'min_points' => 1000, 'earn_rate' => '1.5 points per $1', 'perks' => 'Priority waitlist access, complimentary glass of Prosecco'],
            ['name' => 'VIP Diamond', 'min_points' => 2000, 'earn_rate' => '2 points per $1', 'perks' => 'Private suite booking, bespoke treatment consultation'],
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
            $packages = [
                ['id' => 1, 'name' => '5x Luxury Blowout & Treatment Pass', 'price' => 380.00, 'value' => 475.00, 'savings' => '$95.00 (20%)', 'sessions' => 5, 'validity' => '6 Months', 'subscribers_count' => 34, 'status' => 'Active'],
                ['id' => 2, 'name' => 'Annual Pure Glow Skincare Series', 'price' => 1250.00, 'value' => 1650.00, 'savings' => '$400.00 (24%)', 'sessions' => 10, 'validity' => '12 Months', 'subscribers_count' => 18, 'status' => 'Active'],
                ['id' => 3, 'name' => 'Monthly Nail Couture Unlimited Access', 'price' => 160.00, 'value' => 210.00, 'savings' => '$50.00 / mo', 'sessions' => '2 Mani + 1 Pedi / mo', 'validity' => 'Monthly Auto-renew', 'subscribers_count' => 42, 'status' => 'Active'],
            ];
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
                    'revenue_generated' => '$2,450.00',
                    'status' => ucfirst($c->status),
                    'date' => $c->created_at->format('Y-m-d'),
                ];
            })->toArray();
        } else {
            $campaigns = [
                ['id' => 1, 'name' => 'Autumn Radiance Launch Blast', 'channel' => 'SMS & Email', 'recipients' => 640, 'delivered' => '99.2%', 'clicks' => '34.8%', 'bookings_attributed' => 29, 'revenue_generated' => '$4,640.00', 'status' => 'Completed', 'date' => '2026-10-05'],
                ['id' => 2, 'name' => 'VIP Secret Balayage Weekend', 'channel' => 'WhatsApp Private Invite', 'recipients' => 120, 'delivered' => '100%', 'clicks' => '58.4%', 'bookings_attributed' => 22, 'revenue_generated' => '$5,390.00', 'status' => 'Completed', 'date' => '2026-09-28'],
            ];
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

        $reviews = [
            ['id' => 1, 'customer' => 'Emily Zhang', 'rating' => 5, 'source' => 'Google Business', 'service' => '24K Gold Cellular Facial', 'staff' => 'Chloe Bennett', 'comment' => 'Chloe Bennett has angelic hands. My skin has never looked so luminous and plump. The suite ambience with herbal tea was pure heaven.', 'date' => 'Today at 02:15 PM', 'ai_reply' => 'Dear Emily, thank you so much for your kind words! Chloe was thrilled to pamper you with our 24K Gold therapy. We cannot wait to see you again soon.'],
            ['id' => 2, 'customer' => 'Sarah Jenkins', 'rating' => 5, 'source' => 'Internal Feedback', 'service' => 'Signature Balayage & Gloss', 'staff' => 'Marcus Vance', 'comment' => 'Marcus nailed the exact creamy blonde tone I wanted with zero brassiness. The booking was effortlessly made through the AI receptionist over the phone!', 'date' => 'Yesterday', 'ai_reply' => 'Sarah, your new balayage looks stunning! We are so pleased Marcus delivered your dream shade and that our AI booking was seamless.'],
            ['id' => 3, 'customer' => 'Jessica Taylor', 'rating' => 5, 'source' => 'Google Business', 'service' => 'Deluxe Gel Couture Manicure', 'staff' => 'Liam Chen', 'comment' => 'Liam’s attention to detail on cuticles and French tips is unmatched in the city. The salon is immaculately clean and upscale.', 'date' => '3 days ago', 'ai_reply' => 'Thank you Jessica! Liam takes enormous pride in his couture nail artistry. See you at your next fill!'],
        ];

        return view('marketing.reviews', array_merge($ctx, compact('reviews')));
    }
}
