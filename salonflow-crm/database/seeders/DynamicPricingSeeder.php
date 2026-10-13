<?php

namespace Database\Seeders;

use App\Models\Branch;
use App\Models\Customer;
use App\Models\CustomerPackage;
use App\Models\Package;
use App\Models\PackageItem;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\Service;
use App\Models\ServiceCategory;
use App\Models\ServiceMethod;
use App\Models\ServiceOptionGroup;
use App\Models\ServiceOptionValue;
use App\Models\Staff;
use App\Models\StylistLevel;
use App\Models\Tenant;
use Illuminate\Database\Seeder;

class DynamicPricingSeeder extends Seeder
{
    public function run(): void
    {
        $tenants = Tenant::all();
        if ($tenants->isEmpty()) {
            return;
        }

        foreach ($tenants as $tenant) {
            $currency = $tenant->currency ?: 'USD';
            $mult = ($currency === 'LKR') ? 100 : 1;

            // 1. Stylist Levels
            $juniorLevel = StylistLevel::updateOrCreate(
                ['tenant_id' => $tenant->id, 'name' => 'Junior Stylist'],
                [
                    'code' => 'JUNIOR',
                    'default_premium' => 0.00,
                    'description' => 'Entry-level licensed stylist / technician',
                    'sort_order' => 1,
                    'is_active' => true,
                ]
            );

            $seniorLevel = StylistLevel::updateOrCreate(
                ['tenant_id' => $tenant->id, 'name' => 'Senior Stylist'],
                [
                    'code' => 'SENIOR',
                    'default_premium' => round(15.00 * $mult, 2),
                    'description' => '5+ years experience, expert in complex balayage & cuts',
                    'sort_order' => 2,
                    'is_active' => true,
                ]
            );

            $masterLevel = StylistLevel::updateOrCreate(
                ['tenant_id' => $tenant->id, 'name' => 'Master Stylist'],
                [
                    'code' => 'MASTER',
                    'default_premium' => round(30.00 * $mult, 2),
                    'description' => 'Celebrity hair artisan & international styling director',
                    'sort_order' => 3,
                    'is_active' => true,
                ]
            );

            // 2. Staff members
            $branch = Branch::where('tenant_id', $tenant->id)->first();
            $branchId = $branch?->id;

            $staffData = [
                [
                    'first_name' => 'Nishani',
                    'last_name' => 'Perera',
                    'email' => "nishani.perera@{$tenant->name}.fake",
                    'job_title' => 'Senior Stylist',
                    'stylist_level_id' => $seniorLevel->id,
                    'individual_premium' => round(15.00 * $mult, 2),
                    'color_code' => '#6366F1',
                ],
                [
                    'first_name' => 'Chamodi',
                    'last_name' => 'Silva',
                    'email' => "chamodi.silva@{$tenant->name}.fake",
                    'job_title' => 'Junior Stylist',
                    'stylist_level_id' => $juniorLevel->id,
                    'individual_premium' => 0.00,
                    'color_code' => '#10B981',
                ],
                [
                    'first_name' => 'Ruwani',
                    'last_name' => 'Fernando',
                    'email' => "ruwani.fernando@{$tenant->name}.fake",
                    'job_title' => 'Master Stylist',
                    'stylist_level_id' => $masterLevel->id,
                    'individual_premium' => round(30.00 * $mult, 2),
                    'color_code' => '#F59E0B',
                ],
                [
                    'first_name' => 'Elena',
                    'last_name' => 'Rostova',
                    'email' => "elena.rostova@{$tenant->name}.fake",
                    'job_title' => 'Senior Stylist',
                    'stylist_level_id' => $seniorLevel->id,
                    'individual_premium' => round(15.00 * $mult, 2),
                    'color_code' => '#EC4899',
                ],
            ];

            foreach ($staffData as $s) {
                $stf = Staff::updateOrCreate(
                    ['tenant_id' => $tenant->id, 'email' => $s['email']],
                    array_merge($s, ['phone' => '+1555900' . rand(1000, 9999), 'is_active' => true])
                );

                if ($branchId) {
                    $stf->branches()->syncWithoutDetaching([$branchId => ['is_primary' => true]]);
                }
            }

            // 3. Service Categories
            $hairCat = ServiceCategory::updateOrCreate(
                ['tenant_id' => $tenant->id, 'name' => 'Hair Services'],
                ['description' => 'Precision cuts, balayage, colours and blow-drys', 'sort_order' => 1, 'is_active' => true]
            );

            $skinCat = ServiceCategory::updateOrCreate(
                ['tenant_id' => $tenant->id, 'name' => 'Skin & Facials'],
                ['description' => 'Hydra-radiance facials and botanical peels', 'sort_order' => 2, 'is_active' => true]
            );

            // 4. Service: Hair Colour (with Methods & Options)
            $hairColour = Service::updateOrCreate(
                ['tenant_id' => $tenant->id, 'name' => 'Hair Colour'],
                [
                    'category_id' => $hairCat->id,
                    'description' => 'Full-spectrum organic salon colour treatment tailored to your tone.',
                    'duration_minutes' => 90,
                    'price' => round(60.00 * $mult, 2),
                    'cost' => round(15.00 * $mult, 2),
                    'is_active' => true,
                ]
            );

            // Service Methods for Hair Colour
            $methods = [
                ['name' => 'Full Hair Colour', 'price' => round(60.00 * $mult, 2), 'duration_minutes' => 90, 'sort_order' => 1],
                ['name' => 'Root Touch-Up', 'price' => round(40.00 * $mult, 2), 'duration_minutes' => 60, 'sort_order' => 2],
                ['name' => 'Highlights', 'price' => round(75.00 * $mult, 2), 'duration_minutes' => 105, 'sort_order' => 3],
                ['name' => 'Balayage', 'price' => round(100.00 * $mult, 2), 'duration_minutes' => 120, 'sort_order' => 4],
            ];

            foreach ($methods as $m) {
                ServiceMethod::updateOrCreate(
                    ['tenant_id' => $tenant->id, 'service_id' => $hairColour->id, 'name' => $m['name']],
                    $m
                );
            }

            // Service Option Groups: Hair Length
            $hairLengthGroup = ServiceOptionGroup::updateOrCreate(
                ['tenant_id' => $tenant->id, 'service_id' => $hairColour->id, 'name' => 'Hair Length'],
                ['is_required' => true, 'sort_order' => 1, 'is_active' => true]
            );

            $hairLengthValues = [
                ['name' => 'Short Hair', 'price_adjustment' => 0.00, 'sort_order' => 1],
                ['name' => 'Medium Hair', 'price_adjustment' => round(12.00 * $mult, 2), 'sort_order' => 2],
                ['name' => 'Long Hair', 'price_adjustment' => round(25.00 * $mult, 2), 'sort_order' => 3],
                ['name' => 'Extra Long Hair', 'price_adjustment' => round(40.00 * $mult, 2), 'sort_order' => 4],
            ];

            foreach ($hairLengthValues as $val) {
                ServiceOptionValue::updateOrCreate(
                    ['tenant_id' => $tenant->id, 'group_id' => $hairLengthGroup->id, 'name' => $val['name']],
                    $val
                );
            }

            // Hair Density
            $densityGroup = ServiceOptionGroup::updateOrCreate(
                ['tenant_id' => $tenant->id, 'service_id' => $hairColour->id, 'name' => 'Hair Density'],
                ['is_required' => false, 'sort_order' => 2, 'is_active' => true]
            );

            $densityValues = [
                ['name' => 'Normal Density', 'price_adjustment' => 0.00, 'sort_order' => 1],
                ['name' => 'Thick / Dense (+Extra Product)', 'price_adjustment' => round(10.00 * $mult, 2), 'sort_order' => 2],
            ];

            foreach ($densityValues as $val) {
                ServiceOptionValue::updateOrCreate(
                    ['tenant_id' => $tenant->id, 'group_id' => $densityGroup->id, 'name' => $val['name']],
                    $val
                );
            }

            // Additional Services
            $haircut = Service::updateOrCreate(
                ['tenant_id' => $tenant->id, 'name' => 'Precision Haircut & Style'],
                [
                    'category_id' => $hairCat->id,
                    'description' => 'Customized tailored cut, scalp cleanse and professional blow-dry finish.',
                    'duration_minutes' => 45,
                    'price' => round(35.00 * $mult, 2),
                    'cost' => round(5.00 * $mult, 2),
                    'is_active' => true,
                ]
            );

            $facial = Service::updateOrCreate(
                ['tenant_id' => $tenant->id, 'name' => 'Hydra-Radiance Facial'],
                [
                    'category_id' => $skinCat->id,
                    'description' => 'Deep pore infusion, medical-grade antioxidant hydration and LED therapy.',
                    'duration_minutes' => 60,
                    'price' => round(65.00 * $mult, 2),
                    'cost' => round(15.00 * $mult, 2),
                    'is_active' => true,
                ]
            );

            // Facial Methods
            $facialMethods = [
                ['name' => 'Express Glow Facial', 'price' => round(45.00 * $mult, 2), 'duration_minutes' => 30, 'sort_order' => 1],
                ['name' => 'Signature Deep Cleanse', 'price' => round(65.00 * $mult, 2), 'duration_minutes' => 60, 'sort_order' => 2],
                ['name' => '24K Gold Luxury Infusion', 'price' => round(95.00 * $mult, 2), 'duration_minutes' => 75, 'sort_order' => 3],
            ];
            foreach ($facialMethods as $fm) {
                ServiceMethod::updateOrCreate(
                    ['tenant_id' => $tenant->id, 'service_id' => $facial->id, 'name' => $fm['name']],
                    $fm
                );
            }

            // 5. Packages: Type A (Bundle) & Type B (Prepaid)
            $bridalPackage = Package::updateOrCreate(
                ['tenant_id' => $tenant->id, 'name' => 'Bridal Glow Luxury Package'],
                [
                    'type' => 'bundle',
                    'price' => round(180.00 * $mult, 2),
                    'sessions_count' => 1,
                    'validity_days' => 60,
                    'description' => 'Complete bridal bundle: Balayage, Precision Cut, Hydra-Facial and Gel Nails.',
                    'is_active' => true,
                ]
            );

            PackageItem::updateOrCreate(
                ['tenant_id' => $tenant->id, 'package_id' => $bridalPackage->id, 'service_id' => $hairColour->id],
                ['quantity' => 1]
            );
            PackageItem::updateOrCreate(
                ['tenant_id' => $tenant->id, 'package_id' => $bridalPackage->id, 'service_id' => $facial->id],
                ['quantity' => 1]
            );

            $prepaidFacialPackage = Package::updateOrCreate(
                ['tenant_id' => $tenant->id, 'name' => 'Prepaid 5-Session Hydra-Facial Treatment Package'],
                [
                    'type' => 'prepaid',
                    'price' => round(250.00 * $mult, 2),
                    'sessions_count' => 5,
                    'validity_days' => 180,
                    'description' => 'Five prepaid luxury facial treatments. Save 25% with prepaid treatment passport.',
                    'is_active' => true,
                ]
            );

            PackageItem::updateOrCreate(
                ['tenant_id' => $tenant->id, 'package_id' => $prepaidFacialPackage->id, 'service_id' => $facial->id],
                ['quantity' => 5]
            );

            // 6. Retail Products
            $prodCat = ProductCategory::updateOrCreate(
                ['tenant_id' => $tenant->id, 'name' => 'Hair Care Retail'],
                ['description' => 'Premium professional salon formulas', 'is_active' => true]
            );

            $products = [
                ['name' => 'Botanical Keratin Shampoo', 'sku' => 'BKS-100', 'unit_price' => round(28.00 * $mult, 2), 'cost_price' => round(10.00 * $mult, 2)],
                ['name' => 'Moroccan Argan Hair Serum', 'sku' => 'MAHS-200', 'unit_price' => round(36.00 * $mult, 2), 'cost_price' => round(12.00 * $mult, 2)],
                ['name' => 'Illuminating Vitamin C Elixir', 'sku' => 'IVCE-300', 'unit_price' => round(48.00 * $mult, 2), 'cost_price' => round(16.00 * $mult, 2)],
                ['name' => 'Silk Smoothing Conditioner', 'sku' => 'SSC-400', 'unit_price' => round(26.00 * $mult, 2), 'cost_price' => round(9.00 * $mult, 2)],
            ];

            foreach ($products as $p) {
                $prod = Product::updateOrCreate(
                    ['tenant_id' => $tenant->id, 'sku' => $p['sku']],
                    array_merge($p, ['category_id' => $prodCat->id, 'type' => 'retail', 'is_active' => true])
                );

                if ($branchId) {
                    \App\Models\BranchStock::updateOrCreate(
                        ['tenant_id' => $tenant->id, 'branch_id' => $branchId, 'product_id' => $prod->id],
                        ['current_stock' => 25, 'reserved_stock' => 0, 'alert_threshold' => 5]
                    );
                }
            }

            // 7. Customers and Sample Prepaid Balance
            $customer = Customer::where('tenant_id', $tenant->id)->first();
            if ($customer) {
                // Ensure customer has a sample prepaid package balance for redemption testing
                CustomerPackage::updateOrCreate(
                    ['tenant_id' => $tenant->id, 'customer_id' => $customer->id, 'package_id' => $prepaidFacialPackage->id],
                    [
                        'total_sessions' => 5,
                        'used_sessions' => 1,
                        'remaining_sessions' => 4,
                        'expires_at' => now()->addDays(120),
                        'status' => 'active',
                    ]
                );
            }
        }
    }
}
