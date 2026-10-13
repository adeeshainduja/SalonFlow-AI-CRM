<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\Branch;
use App\Models\Product;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\Service;
use App\Models\ServiceCategory;
use App\Models\Staff;
use App\Models\Tenant;
use App\Models\TenantSetting;
use App\Models\WaitlistEntry;
use App\Services\DashboardMetricService;
use App\Services\TenantContext;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $user = Auth::user();

        // 1. Unauthenticated users must sign in
        if (!$user) {
            return redirect()->route('login');
        }

        // 2. Platform Super Admin without selected company gets Platform Overview
        if ($user->isSuperAdmin() && !session('impersonated_tenant_id')) {
            $totalSalons = Tenant::count();
            $activeSalons = Tenant::where('status', 'active')->count();
            $suspendedSalons = Tenant::where('status', '!=', 'active')->count();
            $totalBranches = Branch::count();
            $companyAdminsCount = \App\Models\User::whereHas('tenants', fn($q) => $q->where('is_owner', true))->count();
            $companyUsersCount = \App\Models\User::where('is_super_admin', false)->whereDoesntHave('tenants', fn($q) => $q->where('is_owner', true))->count();

            $stats = [
                'total_salons' => $totalSalons,
                'active_salons' => $activeSalons,
                'suspended_salons' => $suspendedSalons,
                'active_branches' => $totalBranches,
                'company_admins' => $companyAdminsCount,
                'company_users' => $companyUsersCount,
                'system_health' => '100% Operational',
            ];

            $tenants = Tenant::with(['branches', 'users'])->latest()->get();
            $recentTenants = $tenants->take(6);
            $recentLogs = \App\Models\AuditLog::withoutGlobalScopes()
                ->with(['user', 'tenant'])
                ->latest('id')
                ->take(8)
                ->get();

            return view('super-admin.dashboard', compact('stats', 'tenants', 'recentTenants', 'recentLogs'));
        }

        // 3. Resolve active tenant context
        if ($user->isSuperAdmin()) {
            $tenant = Tenant::find(session('impersonated_tenant_id'));
            if (!$tenant) {
                session()->forget('impersonated_tenant_id');
                return redirect()->route('dashboard');
            }
        } else {
            $tenant = TenantContext::getTenant();

            if (!$tenant) {
                $tenantId = session('active_tenant_id');
                if ($tenantId) {
                    $tenant = Tenant::find($tenantId);
                }
            }

            if (!$tenant) {
                $tenant = $user->tenants()->wherePivot('status', 'active')->first();
            }

            // If no company exists yet for Company Admin/User
            if (!$tenant) {
                abort(403, 'Access denied: No company is assigned to your account. Contact your administrator.');
            }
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

        // 4. Load real branches with staff count (single query)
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

        $tenantId = $tenant->id;
        $branchId = $currentBranch['id'] ?? null;
        $period = $request->query('period', 'today');

        // 5. Real 10 KPIs
        $kpis = DashboardMetricService::getMetrics($tenantId, $branchId, $period);

        // 6. Real Upcoming Appointments
        $dbAppointments = Appointment::where('tenant_id', $tenantId)
            ->with(['customer', 'services.service', 'services.staff'])
            ->whereDate('starts_at', '>=', now()->toDateString())
            ->orderBy('starts_at')
            ->take(8)
            ->get();

        $appointments = $dbAppointments->map(function ($apt) {
            $serviceItem = $apt->services->first();
            $dur = ($apt->starts_at && $apt->ends_at) ? $apt->starts_at->diffInMinutes($apt->ends_at) : 60;
            $name = $apt->customer?->full_name ?? 'Walk-in Guest';
            $words = explode(' ', trim($name));
            $avatar = strtoupper(substr($words[0] ?? 'W', 0, 1) . substr($words[1] ?? '', 0, 1));
            if (!$avatar) $avatar = 'WG';

            return [
                'id' => $apt->id,
                'code' => $apt->appointment_number ?? ('APT-' . str_pad($apt->id, 5, '0', STR_PAD_LEFT)),
                'customer' => $name,
                'customer_name' => $name,
                'customer_avatar' => $avatar,
                'customer_phone' => $apt->customer?->phone ?? 'Walk-in',
                'service' => $serviceItem?->service?->name ?? 'General Service',
                'staff' => $serviceItem?->staff?->full_name ?? 'Specialist',
                'room' => 'Styling Suite',
                'time' => $apt->starts_at?->format('h:i A') ?? '10:00 AM',
                'date' => $apt->starts_at?->format('Y-m-d') ?? now()->format('Y-m-d'),
                'duration' => $dur . ' min',
                'price' => (float) ($serviceItem?->price ?? 0.00),
                'booking_source' => ucfirst($apt->booking_source ?? 'Direct'),
                'status' => ucfirst(str_replace('_', ' ', $apt->status)),
            ];
        })->toArray();

        // 7. Real Staff
        $dbStaff = Staff::where('tenant_id', $tenantId)->get();
        $staff = $dbStaff->map(function ($s) {
            $words = explode(' ', trim($s->full_name));
            $initials = strtoupper(substr($words[0] ?? 'S', 0, 1) . substr($words[1] ?? '', 0, 1));
            if (!$initials) $initials = 'ST';
            return [
                'id' => $s->id,
                'name' => $s->full_name,
                'initials' => $initials,
                'category' => $s->job_title ?? 'Stylist',
                'today_appointments' => 0,
                'rating' => 0.0,
                'status' => $s->is_active ? 'Available' : 'Inactive',
                'today_revenue' => 0.00,
                'utilization' => 0,
                'commission_rate' => (float)($s->commission_rate ?? 0.0),
            ];
        })->toArray();

        // 8. Real Products & Low Stock
        $dbProducts = Product::where('tenant_id', $tenantId)
            ->select(['id', 'tenant_id', 'name', 'sku', 'min_stock_alert'])
            ->with(['branchStocks' => function ($q) use ($branchId) {
                if ($branchId) {
                    $q->where('branch_id', $branchId);
                }
                $q->select(['id', 'tenant_id', 'branch_id', 'product_id', 'current_stock', 'alert_threshold']);
            }])
            ->take(50)
            ->get();
        $products = $dbProducts->map(function ($p) use ($branchId) {
            $bs = $branchId ? $p->branchStocks->firstWhere('branch_id', $branchId) : $p->branchStocks->first();
            $stock = $bs ? $bs->current_stock : 0;
            $isLow = $stock <= $p->min_stock_alert;

            return [
                'id' => $p->id,
                'name' => $p->name,
                'sku' => $p->sku,
                'stock' => $stock,
                'reorder_level' => $p->min_stock_alert,
                'status' => $isLow ? 'Low Stock' : 'In Stock',
            ];
        })->toArray();
        $stockAlerts = array_values(array_filter($products, fn($p) => $p['status'] === 'Low Stock'));

        // 9. Real Top Services
        $dbTopServices = SaleItem::whereHas('sale', fn($q) => $q->where('tenant_id', $tenantId)->where('status', 'completed'))
            ->where('item_type', 'service')
            ->select('name', DB::raw('SUM(total_amount) as revenue'), DB::raw('COUNT(*) as count'))
            ->groupBy('name')
            ->orderByDesc('revenue')
            ->take(6)
            ->get();

        $totalSvcRevenue = $dbTopServices->sum('revenue') ?: 1;
        $topServices = $dbTopServices->map(function ($ts) use ($totalSvcRevenue) {
            return [
                'name' => $ts->name,
                'category' => 'Services',
                'revenue' => (float) $ts->revenue,
                'count' => (int) $ts->count,
                'percent' => round(($ts->revenue / $totalSvcRevenue) * 100),
            ];
        })->toArray();

        // 10. Real Live Operations
        $chairsInService = Appointment::where('tenant_id', $tenantId)
            ->whereIn('status', ['in_service', 'In Service'])
            ->whereDate('starts_at', now()->toDateString())
            ->with(['customer', 'services.service', 'services.staff'])
            ->get()
            ->map(function ($apt, $idx) {
                return [
                    'chair' => 'Station #' . ($idx + 1),
                    'client' => $apt->customer?->full_name ?? 'Client',
                    'service' => $apt->services->first()?->service?->name ?? 'Service',
                    'staff' => $apt->services->first()?->staff?->full_name ?? 'Staff',
                    'ends_in' => '20 min',
                    'progress' => 65,
                ];
            })->toArray();

        $waitingQueue = WaitlistEntry::where('tenant_id', $tenantId)
            ->where('status', 'waiting')
            ->get()
            ->map(function ($w) {
                return [
                    'name' => $w->customer_name,
                    'service' => 'Requested Service',
                    'wait_time' => $w->created_at->diffForHumans(null, true),
                ];
            })->toArray();

        $upcomingArrivals = Appointment::where('tenant_id', $tenantId)
            ->whereIn('status', ['confirmed', 'booked'])
            ->whereDate('starts_at', now()->toDateString())
            ->whereTime('starts_at', '>=', now()->toTimeString())
            ->orderBy('starts_at')
            ->take(4)
            ->get()
            ->map(function ($apt) {
                return [
                    'name' => $apt->customer?->full_name ?? 'Client',
                    'service' => $apt->services->first()?->service?->name ?? 'Appointment',
                    'time' => $apt->starts_at?->format('h:i A') ?? 'Scheduled',
                ];
            })->toArray();

        $liveOps = [
            'chairs_in_service' => $chairsInService,
            'waiting_queue' => $waitingQueue,
            'upcoming_arrivals' => $upcomingArrivals,
        ];

        // 11. Real AI Integration status
        $aiData = [
            'agent_status' => 'Not Connected',
            'inbound_calls_today' => 0,
            'resolution_rate' => 0,
            'bookings_created' => 0,
            'missed_calls_recovered' => 0,
            'insights' => [
                'AI Telephony & chat services are currently Not Connected. Configure credentials in Settings.',
            ],
        ];

        // 12. Onboarding Status Checklist (cached for 3 minutes per tenant)
        $onboardingCounts = cache()->remember("tenant_{$tenantId}_onboarding_counts", 180, function () use ($tenantId) {
            return [
                'services_cat' => ServiceCategory::where('tenant_id', $tenantId)->count(),
                'services' => Service::where('tenant_id', $tenantId)->count(),
                'appointments' => Appointment::where('tenant_id', $tenantId)->count(),
                'sales' => Sale::where('tenant_id', $tenantId)->count(),
                'finance_settings' => TenantSetting::where('tenant_id', $tenantId)->where('key', 'tax_rate')->exists(),
            ];
        });

        $branchesCount = count($branches);
        $staffCount = count($staff);
        $serviceCatCount = $onboardingCounts['services_cat'];
        $servicesCount = $onboardingCounts['services'];
        $productsCount = count($products);
        $appointmentsCount = $onboardingCounts['appointments'];
        $salesCount = $onboardingCounts['sales'];
        $financeSettingsConfigured = $onboardingCounts['finance_settings'];

        $onboardingSteps = [
            [
                'id' => 'profile',
                'title' => 'Configure Company Profile',
                'desc' => 'Set up business details, currency, address and contacts',
                'completed' => !empty($tenant->business_name) && !empty($tenant->phone),
                'route' => route('admin.settings'),
                'icon' => 'settings',
            ],
            [
                'id' => 'branch',
                'title' => 'Create First Branch',
                'desc' => 'Set up salon location, physical stations and operating hours',
                'completed' => $branchesCount > 0,
                'route' => route('operations.branches'),
                'icon' => 'branches',
            ],
            [
                'id' => 'staff',
                'title' => 'Add Staff Members',
                'desc' => 'Register stylists, colorists, therapists and assign branches',
                'completed' => $staffCount > 0,
                'route' => route('operations.staff'),
                'icon' => 'users',
            ],
            [
                'id' => 'categories',
                'title' => 'Add Service Categories',
                'desc' => 'Organize your service menu (Hair, Spa, Skincare, Nails)',
                'completed' => $serviceCatCount > 0,
                'route' => route('operations.services'),
                'icon' => 'catalog',
            ],
            [
                'id' => 'services',
                'title' => 'Add Services',
                'desc' => 'Create salon services with duration, pricing and stylist levels',
                'completed' => $servicesCount > 0,
                'route' => route('operations.services'),
                'icon' => 'scissors',
            ],
            [
                'id' => 'products',
                'title' => 'Add Products',
                'desc' => 'Add retail inventory items, suppliers and stock thresholds',
                'completed' => $productsCount > 0,
                'route' => route('inventory.products'),
                'icon' => 'products',
            ],
            [
                'id' => 'finance',
                'title' => 'Configure Finance Settings',
                'desc' => 'Configure tax rates, payment options and commission rates',
                'completed' => $financeSettingsConfigured,
                'route' => route('admin.finance-settings'),
                'icon' => 'currency-dollar',
            ],
            [
                'id' => 'appointments',
                'title' => 'Start Booking Appointments',
                'desc' => 'Schedule customer appointments on the interactive calendar',
                'completed' => $appointmentsCount > 0,
                'route' => route('operations.appointments'),
                'icon' => 'calendar',
            ],
            [
                'id' => 'pos',
                'title' => 'Start POS Sales',
                'desc' => 'Process cash, card, and package transactions at the register',
                'completed' => $salesCount > 0,
                'route' => route('pos.index'),
                'icon' => 'pos',
            ],
        ];

        $completedStepsCount = count(array_filter($onboardingSteps, fn($s) => $s['completed']));
        $isOnboarding = $completedStepsCount < count($onboardingSteps);

        return view('dashboard.index', compact(
            'currentTenant',
            'branches',
            'currentBranch',
            'kpis',
            'liveOps',
            'aiData',
            'appointments',
            'staff',
            'topServices',
            'stockAlerts',
            'onboardingSteps',
            'completedStepsCount',
            'isOnboarding'
        ));
    }
}
