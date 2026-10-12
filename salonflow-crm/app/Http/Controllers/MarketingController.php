<?php

namespace App\Http\Controllers;

use App\Services\DemoDataProvider;
use Illuminate\Http\Request;

class MarketingController extends Controller
{
    protected function getContext(Request $request): array
    {
        $tenantId = $request->query('tenant_id', 1);
        $currentTenant = DemoDataProvider::getCurrentTenant($tenantId);
        $branches = DemoDataProvider::getBranches($currentTenant['id']);
        $currentBranch = $branches[0];

        return compact('currentTenant', 'branches', 'currentBranch');
    }

    public function offers(Request $request)
    {
        $ctx = $this->getContext($request);

        $offers = [
            ['id' => 1, 'code' => 'AUTUMNGLOW20', 'title' => 'Autumn Radiance Special', 'discount' => '20% Off', 'type' => 'Percentage', 'applicable' => 'All Facial & Skincare Treatments', 'valid_until' => '2026-11-15', 'redemptions' => 45, 'status' => 'Active'],
            ['id' => 2, 'code' => 'BALAYAGE50', 'title' => 'Signature Balayage New Client Promo', 'discount' => '$50.00 Off', 'type' => 'Fixed Amount', 'applicable' => 'Signature Balayage & Gloss', 'valid_until' => '2026-10-31', 'redemptions' => 28, 'status' => 'Active'],
            ['id' => 3, 'code' => 'VIPMANI10', 'title' => 'Complimentary Cuticle Treatment with Gel Mani', 'discount' => 'Free Add-on', 'type' => 'Service Perk', 'applicable' => 'Deluxe Gel Couture Manicure', 'valid_until' => '2026-10-25', 'redemptions' => 62, 'status' => 'Active'],
        ];

        return view('marketing.offers', array_merge($ctx, compact('offers')));
    }

    public function loyalty(Request $request)
    {
        $ctx = $this->getContext($request);
        $customers = DemoDataProvider::getCustomers();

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

        $packages = [
            ['id' => 1, 'name' => '5x Luxury Blowout & Treatment Pass', 'price' => 380.00, 'value' => 475.00, 'savings' => '$95.00 (20%)', 'sessions' => 5, 'validity' => '6 Months', 'subscribers_count' => 34, 'status' => 'Active'],
            ['id' => 2, 'name' => 'Annual Pure Glow Skincare Series', 'price' => 1250.00, 'value' => 1650.00, 'savings' => '$400.00 (24%)', 'sessions' => 10, 'validity' => '12 Months', 'subscribers_count' => 18, 'status' => 'Active'],
            ['id' => 3, 'name' => 'Monthly Nail Couture Unlimited Access', 'price' => 160.00, 'value' => 210.00, 'savings' => '$50.00 / mo', 'sessions' => '2 Mani + 1 Pedi / mo', 'validity' => 'Monthly Auto-renew', 'subscribers_count' => 42, 'status' => 'Active'],
            ['id' => 4, 'name' => 'Royal Bridal Suite Prep Package', 'price' => 850.00, 'value' => 1100.00, 'savings' => '$250.00 (23%)', 'sessions' => '4 Pre-wedding visits', 'validity' => '3 Months', 'subscribers_count' => 9, 'status' => 'Active'],
        ];

        return view('marketing.memberships', array_merge($ctx, compact('packages')));
    }

    public function campaigns(Request $request)
    {
        $ctx = $this->getContext($request);

        $campaigns = [
            ['id' => 1, 'name' => 'Autumn Radiance Launch Blast', 'channel' => 'SMS & Email', 'recipients' => 640, 'delivered' => '99.2%', 'clicks' => '34.8%', 'bookings_attributed' => 29, 'revenue_generated' => '$4,640.00', 'status' => 'Completed', 'date' => '2026-10-05'],
            ['id' => 2, 'name' => 'VIP Secret Balayage Weekend', 'channel' => 'WhatsApp Private Invite', 'recipients' => 120, 'delivered' => '100%', 'clicks' => '58.4%', 'bookings_attributed' => 22, 'revenue_generated' => '$5,390.00', 'status' => 'Completed', 'date' => '2026-09-28'],
            ['id' => 3, 'name' => 'Inactive Client 60-Day Re-engagement', 'channel' => 'Smart SMS AI', 'recipients' => 88, 'delivered' => '98.5%', 'clicks' => '24.1%', 'bookings_attributed' => 14, 'revenue_generated' => '$1,820.00', 'status' => 'Running', 'date' => '2026-10-10'],
        ];

        return view('marketing.campaigns', array_merge($ctx, compact('campaigns')));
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
