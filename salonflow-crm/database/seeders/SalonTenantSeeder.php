<?php

namespace Database\Seeders;

use App\Models\Appointment;
use App\Models\Branch;
use App\Models\Customer;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\Role;
use App\Models\Service;
use App\Models\ServiceCategory;
use App\Models\Staff;
use App\Models\Tenant;
use App\Models\User;
use App\Services\BookingService;
use App\Services\InventoryService;
use App\Services\TenantContext;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class SalonTenantSeeder extends Seeder
{
    public function run(): void
    {
        $bookingService = app(BookingService::class);
        $inventoryService = app(InventoryService::class);

        // ==========================================
        // 1. TENANT ALPHA
        // ==========================================
        $tenantAlpha = Tenant::updateOrCreate(
            ['name' => 'salon-alpha'],
            [
                'business_name' => 'Salon Alpha Luxury Spa',
                'email' => 'contact@salonalpha.fake',
                'phone' => '+15551112222',
                'address' => '100 Glamour Boulevard, Metropolis',
                'country' => 'US',
                'currency' => 'USD',
                'timezone' => 'America/New_York',
                'status' => 'active',
            ]
        );

        // Branches for Salon Alpha
        $branchAlphaDowntown = Branch::updateOrCreate(
            ['tenant_id' => $tenantAlpha->id, 'name' => 'Alpha Downtown'],
            [
                'address' => '100 Glamour Blvd, Suite 101, Metropolis',
                'phone' => '+15551112223',
                'email' => 'downtown@salonalpha.fake',
                'is_main_branch' => true,
                'status' => 'active',
            ]
        );

        $branchAlphaUptown = Branch::updateOrCreate(
            ['tenant_id' => $tenantAlpha->id, 'name' => 'Alpha Uptown'],
            [
                'address' => '450 North Avenue, Uptown',
                'phone' => '+15551112224',
                'email' => 'uptown@salonalpha.fake',
                'is_main_branch' => false,
                'status' => 'active',
            ]
        );

        // Owner User for Alpha
        $ownerAlpha = User::updateOrCreate(
            ['email' => 'owner@salonalpha.fake'],
            [
                'name' => 'Alice Alpha (Owner)',
                'password' => Hash::make('SecretPass123!'),
                'phone' => '+15551110001',
                'status' => 'active',
                'is_super_admin' => false,
            ]
        );
        $tenantAlpha->users()->syncWithoutDetaching([$ownerAlpha->id => ['is_owner' => true, 'status' => 'active']]);

        // Assign Salon Owner Role
        $ownerRole = Role::whereNull('tenant_id')->where('name', 'Salon Owner')->first();
        if ($ownerRole) {
            $ownerAlpha->roles()->syncWithoutDetaching([$ownerRole->id => ['tenant_id' => $tenantAlpha->id]]);
        }

        // Staff for Alpha
        $stylistUserAlpha = User::updateOrCreate(
            ['email' => 'stylist@salonalpha.fake'],
            [
                'name' => 'Sarah Stylist',
                'password' => Hash::make('SecretPass123!'),
                'phone' => '+15551110002',
                'status' => 'active',
                'is_super_admin' => false,
            ]
        );
        $tenantAlpha->users()->syncWithoutDetaching([$stylistUserAlpha->id => ['is_owner' => false, 'status' => 'active']]);

        $stylistAlpha = Staff::updateOrCreate(
            ['tenant_id' => $tenantAlpha->id, 'email' => 'stylist@salonalpha.fake'],
            [
                'user_id' => $stylistUserAlpha->id,
                'first_name' => 'Sarah',
                'last_name' => 'Stylist',
                'phone' => '+15551110002',
                'job_title' => 'Master Hair Stylist',
                'color_code' => '#10B981',
                'is_active' => true,
            ]
        );
        $stylistAlpha->branches()->syncWithoutDetaching([$branchAlphaDowntown->id => ['is_primary' => true]]);

        // Categories & Services for Alpha
        $hairCategoryAlpha = ServiceCategory::updateOrCreate(
            ['tenant_id' => $tenantAlpha->id, 'name' => 'Hair Treatments'],
            ['description' => 'Precision cuts, color, and styling', 'sort_order' => 1, 'is_active' => true]
        );

        $haircutServiceAlpha = Service::updateOrCreate(
            ['tenant_id' => $tenantAlpha->id, 'name' => 'Signature Haircut & Blowdry'],
            [
                'category_id' => $hairCategoryAlpha->id,
                'description' => 'Shampoo, cut, and signature blowout',
                'duration_minutes' => 60,
                'price' => 75.00,
                'cost' => 15.00,
                'is_active' => true,
            ]
        );
        $stylistAlpha->services()->syncWithoutDetaching([$haircutServiceAlpha->id]);

        // Customer for Alpha
        $customerAlpha = Customer::updateOrCreate(
            ['tenant_id' => $tenantAlpha->id, 'email' => 'emma.alpha@fakeclient.com'],
            [
                'first_name' => 'Emma',
                'last_name' => 'Watson',
                'phone' => '+15559991111',
                'gender' => 'female',
                'status' => 'active',
            ]
        );

        // Product & Stock for Alpha
        $prodCatAlpha = ProductCategory::updateOrCreate(
            ['tenant_id' => $tenantAlpha->id, 'name' => 'Hair Care'],
            ['description' => 'Organic shampoos and serums', 'is_active' => true]
        );

        $shampooAlpha = Product::updateOrCreate(
            ['tenant_id' => $tenantAlpha->id, 'name' => 'Organic Argan Shampoo 250ml'],
            [
                'category_id' => $prodCatAlpha->id,
                'sku' => 'ALPHA-SHAMP-001',
                'type' => 'retail',
                'unit_price' => 28.00,
                'cost_price' => 12.00,
                'min_stock_alert' => 5,
                'is_active' => true,
            ]
        );

        // Record Initial Stock
        $inventoryService->recordMovement(
            $tenantAlpha->id,
            $branchAlphaDowntown->id,
            $shampooAlpha->id,
            'purchase_receipt',
            50,
            12.00,
            'initial_seed',
            1,
            'Initial warehouse batch'
        );

        // Create Sample Confirmed Appointment for Alpha
        $existingAptAlpha = Appointment::withoutGlobalScopes()
            ->where('tenant_id', $tenantAlpha->id)
            ->where('customer_id', $customerAlpha->id)
            ->first();

        if (!$existingAptAlpha) {
            $aptTime = now()->addDays(2)->setHour(14)->setMinute(0)->setSecond(0);
            $bookingService->createAppointment([
                'tenant_id' => $tenantAlpha->id,
                'branch_id' => $branchAlphaDowntown->id,
                'customer_id' => $customerAlpha->id,
                'starts_at' => $aptTime->toDateTimeString(),
                'ends_at' => $aptTime->copy()->addMinutes(60)->toDateTimeString(),
                'booking_source' => 'Reception',
                'notes' => 'Customer requested organic shampoo prep.',
                'created_by' => $ownerAlpha->id,
                'services' => [
                    [
                        'service_id' => $haircutServiceAlpha->id,
                        'staff_id' => $stylistAlpha->id,
                        'start_time' => $aptTime->toDateTimeString(),
                        'end_time' => $aptTime->copy()->addMinutes(60)->toDateTimeString(),
                        'price' => 75.00,
                        'duration_minutes' => 60,
                    ],
                ],
            ]);
        }

        // ==========================================
        // 2. TENANT BETA
        // ==========================================
        $tenantBeta = Tenant::updateOrCreate(
            ['name' => 'salon-beta'],
            [
                'business_name' => 'Salon Beta Serenity Wellness',
                'email' => 'info@salonbeta.fake',
                'phone' => '+15553334444',
                'address' => '77 Tranquil Way, Coastal Bay',
                'country' => 'US',
                'currency' => 'USD',
                'timezone' => 'America/Los_Angeles',
                'status' => 'active',
            ]
        );

        $branchBetaMain = Branch::updateOrCreate(
            ['tenant_id' => $tenantBeta->id, 'name' => 'Beta Main Wellness Center'],
            [
                'address' => '77 Tranquil Way, Coastal Bay',
                'phone' => '+15553334445',
                'email' => 'main@salonbeta.fake',
                'is_main_branch' => true,
                'status' => 'active',
            ]
        );

        $ownerBeta = User::updateOrCreate(
            ['email' => 'owner@salonbeta.fake'],
            [
                'name' => 'Bob Beta (Owner)',
                'password' => Hash::make('SecretPass123!'),
                'phone' => '+15553330001',
                'status' => 'active',
                'is_super_admin' => false,
            ]
        );
        $tenantBeta->users()->syncWithoutDetaching([$ownerBeta->id => ['is_owner' => true, 'status' => 'active']]);

        if ($ownerRole) {
            $ownerBeta->roles()->syncWithoutDetaching([$ownerRole->id => ['tenant_id' => $tenantBeta->id]]);
        }

        // Staff for Beta
        $therapistBeta = Staff::updateOrCreate(
            ['tenant_id' => $tenantBeta->id, 'email' => 'therapist@salonbeta.fake'],
            [
                'first_name' => 'Tom',
                'last_name' => 'Therapist',
                'phone' => '+15553330002',
                'job_title' => 'Licensed Massage Therapist',
                'color_code' => '#6366F1',
                'is_active' => true,
            ]
        );
        $therapistBeta->branches()->syncWithoutDetaching([$branchBetaMain->id => ['is_primary' => true]]);

        $spaCatBeta = ServiceCategory::updateOrCreate(
            ['tenant_id' => $tenantBeta->id, 'name' => 'Massage Therapies'],
            ['description' => 'Holistic and therapeutic massages', 'sort_order' => 1, 'is_active' => true]
        );

        $massageServiceBeta = Service::updateOrCreate(
            ['tenant_id' => $tenantBeta->id, 'name' => 'Deep Tissue Aromatherapy Massage'],
            [
                'category_id' => $spaCatBeta->id,
                'description' => '90-minute therapeutic massage with lavender oils',
                'duration_minutes' => 90,
                'price' => 130.00,
                'cost' => 30.00,
                'is_active' => true,
            ]
        );
        $therapistBeta->services()->syncWithoutDetaching([$massageServiceBeta->id]);

        $customerBeta = Customer::updateOrCreate(
            ['tenant_id' => $tenantBeta->id, 'email' => 'charlotte.beta@fakeclient.com'],
            [
                'first_name' => 'Charlotte',
                'last_name' => 'Davis',
                'phone' => '+15558882222',
                'gender' => 'female',
                'status' => 'active',
            ]
        );

        $prodCatBeta = ProductCategory::updateOrCreate(
            ['tenant_id' => $tenantBeta->id, 'name' => 'Essential Oils'],
            ['description' => 'Pure lavender and eucalyptus extracts', 'is_active' => true]
        );

        $oilBeta = Product::updateOrCreate(
            ['tenant_id' => $tenantBeta->id, 'name' => 'Lavender Calming Oil 100ml'],
            [
                'category_id' => $prodCatBeta->id,
                'sku' => 'BETA-OIL-001',
                'type' => 'both',
                'unit_price' => 45.00,
                'cost_price' => 18.00,
                'min_stock_alert' => 5,
                'is_active' => true,
            ]
        );

        $inventoryService->recordMovement(
            $tenantBeta->id,
            $branchBetaMain->id,
            $oilBeta->id,
            'purchase_receipt',
            30,
            18.00,
            'initial_seed',
            1,
            'Initial spa stock'
        );
    }
}
