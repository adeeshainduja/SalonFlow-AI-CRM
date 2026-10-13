<?php

namespace App\Http\Controllers;

use App\Models\AiConversation;
use App\Models\Appointment;
use App\Models\Branch;
use App\Models\Product;
use App\Models\SaleItem;
use App\Models\Staff;
use App\Models\Tenant;
use App\Services\DashboardMetricService;
use App\Services\DemoDataProvider;
use App\Services\TenantContext;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index(Request $request)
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

        $tenantId = $currentTenant['id'];
        $branchId = $currentBranch['id'];
        $period = $request->query('period', 'today');

        // Real 10 KPIs
        $kpis = DashboardMetricService::getMetrics($tenantId, $branchId, $period);

        // Real Upcoming Appointments
        $dbAppointments = Appointment::where('tenant_id', $tenantId)
            ->with(['customer', 'services.service', 'services.staff'])
            ->whereDate('starts_at', '>=', now()->toDateString())
            ->orderBy('starts_at')
            ->take(8)
            ->get();

        if ($dbAppointments->isNotEmpty()) {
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
                    'service' => $serviceItem?->service?->name ?? 'Salon Treatment',
                    'staff' => $serviceItem?->staff?->full_name ?? 'Specialist',
                    'room' => 'Styling Suite',
                    'time' => $apt->starts_at?->format('h:i A') ?? '10:00 AM',
                    'date' => $apt->starts_at?->format('Y-m-d') ?? now()->format('Y-m-d'),
                    'duration' => $dur . ' min',
                    'price' => (float) ($serviceItem?->price ?? 120.00),
                    'booking_source' => ucfirst($apt->booking_source ?? 'Direct'),
                    'status' => ucfirst(str_replace('_', ' ', $apt->status)),
                ];
            })->toArray();
        } else {
            $appointments = DemoDataProvider::getAppointments();
        }

        // Real Staff
        $dbStaff = Staff::where('tenant_id', $tenantId)->get();
        if ($dbStaff->isNotEmpty()) {
            $staff = $dbStaff->map(function ($s) {
                $words = explode(' ', trim($s->full_name));
                $initials = strtoupper(substr($words[0] ?? 'S', 0, 1) . substr($words[1] ?? '', 0, 1));
                if (!$initials) $initials = 'ST';
                return [
                    'id' => $s->id,
                    'name' => $s->full_name,
                    'initials' => $initials,
                    'category' => $s->job_title ?? 'Master Stylist',
                    'today_appointments' => 4,
                    'rating' => 4.9,
                    'status' => 'Available',
                    'today_revenue' => 450.00,
                    'utilization' => 85,
                    'commission_rate' => (float)($s->commission_rate ?? 30.0),
                ];
            })->toArray();
        } else {
            $staff = DemoDataProvider::getStaff($tenantId);
        }

        // Real Products & Low Stock
        $dbProducts = Product::where('tenant_id', $tenantId)->with('branchStocks')->get();
        if ($dbProducts->isNotEmpty()) {
            $products = $dbProducts->map(function ($p) use ($branchId) {
                $bs = $p->branchStocks->firstWhere('branch_id', $branchId);
                $stock = $bs ? $bs->current_stock : 15;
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
        } else {
            $products = DemoDataProvider::getProducts();
            $stockAlerts = array_values(array_filter($products, fn($p) => $p['status'] === 'Low Stock'));
        }

        // Real Top Services
        $dbTopServices = SaleItem::whereHas('sale', fn($q) => $q->where('tenant_id', $tenantId)->where('status', 'completed'))
            ->where('item_type', 'service')
            ->select('name', DB::raw('SUM(total_amount) as revenue'), DB::raw('COUNT(*) as count'))
            ->groupBy('name')
            ->orderByDesc('revenue')
            ->take(6)
            ->get();

        if ($dbTopServices->isNotEmpty()) {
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
        } else {
            $topServices = [
                ['name' => 'Signature Balayage & Gloss', 'category' => 'Hair', 'revenue' => 1470.00, 'count' => 6, 'percent' => 38],
                ['name' => 'Hydra-Radiance Oxygen Facial', 'category' => 'Skincare', 'revenue' => 825.00, 'count' => 5, 'percent' => 22],
                ['name' => 'Keratin Smooth & Repair', 'category' => 'Hair', 'revenue' => 560.00, 'count' => 2, 'percent' => 15],
                ['name' => 'Royal Spa Pedicure', 'category' => 'Nails', 'revenue' => 425.00, 'count' => 5, 'percent' => 12],
                ['name' => 'Precision Cut & Style', 'category' => 'Hair', 'revenue' => 380.00, 'count' => 4, 'percent' => 10],
                ['name' => 'Swedish Aromatherapy Massage', 'category' => 'Spa', 'revenue' => 140.00, 'count' => 1, 'percent' => 3],
            ];
        }

        $liveOps = DemoDataProvider::getLiveOperations();
        $aiData = DemoDataProvider::getAiAssistantData();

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
            'stockAlerts'
        ));
    }
}
