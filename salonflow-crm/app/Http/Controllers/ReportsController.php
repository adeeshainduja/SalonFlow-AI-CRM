<?php

namespace App\Http\Controllers;

use App\Models\AiConversation;
use App\Models\Appointment;
use App\Models\Branch;
use App\Models\Customer;
use App\Models\Expense;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\Staff;
use App\Models\Tenant;
use App\Services\TenantContext;
use Illuminate\Http\Request;

class ReportsController extends Controller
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

    public function business(Request $request)
    {
        $ctx = $this->getContext($request);
        $tenantId = $ctx['currentTenant']['id'];
        $branchId = $request->filled('branch_id') ? (int) $request->branch_id : ($ctx['currentBranch']['id'] ?? null);
        $curr = $ctx['currentTenant']['currency'] ?? 'Rs.';

        $salesQuery = Sale::where('tenant_id', $tenantId)->whereIn('status', ['completed', 'finalized']);
        $expenseQuery = Expense::where('tenant_id', $tenantId);
        $aptQuery = Appointment::where('tenant_id', $tenantId);

        if ($branchId) {
            $salesQuery->where('branch_id', $branchId);
            $expenseQuery->where('branch_id', $branchId);
            $aptQuery->where('branch_id', $branchId);
        }

        $grossRevenue = (float) (clone $salesQuery)->sum('total_amount');
        $expenses = (float) (clone $expenseQuery)->sum('amount');
        // Real operating differential (sales minus recorded operating expenses).
        // Note: Disclosed as Operating Cash Margin, not full accounting net profit.
        $operatingMargin = $grossRevenue - $expenses;

        $completedApts = (clone $aptQuery)->whereIn('status', ['completed', 'Completed'])->count();
        $totalSalesCount = (clone $salesQuery)->count();
        $avgTicket = $totalSalesCount > 0 ? ($grossRevenue / $totalSalesCount) : 0.00;

        $serviceSales = (float) SaleItem::whereHas('sale', function ($q) use ($tenantId, $branchId) {
            $q->where('tenant_id', $tenantId)->whereIn('status', ['completed', 'finalized']);
            if ($branchId) $q->where('branch_id', $branchId);
        })->where('item_type', 'service')->sum('total_amount');

        $productSales = (float) SaleItem::whereHas('sale', function ($q) use ($tenantId, $branchId) {
            $q->where('tenant_id', $tenantId)->whereIn('status', ['completed', 'finalized']);
            if ($branchId) $q->where('branch_id', $branchId);
        })->where('item_type', 'product')->sum('total_amount');

        $retailRatio = $serviceSales > 0 ? round(($productSales / $serviceSales) * 100, 1) : 0.0;

        $summary = [
            'gross_revenue' => $curr . ' ' . number_format($grossRevenue, 2),
            'net_operating_margin' => $curr . ' ' . number_format($operatingMargin, 2),
            'net_profit' => $curr . ' ' . number_format($operatingMargin, 2),
            'completed_appointments' => $completedApts,
            'client_retention_rate' => '0.0%',
            'average_ticket_value' => $curr . ' ' . number_format($avgTicket, 2),
            'retail_to_service_ratio' => $retailRatio . '%',
        ];

        // 6-Month Real Velocity Calculation
        $chartLabels = [];
        $chartRevenue = [];
        $chartExpenses = [];
        $hasData = false;

        for ($i = 5; $i >= 0; $i--) {
            $monthDate = now()->subMonths($i);
            $yearMonth = $monthDate->format('Y-m');
            $label = $monthDate->format('M Y');
            $chartLabels[] = $label;

            $mRev = (float) (clone $salesQuery)->whereRaw("DATE_FORMAT(created_at, '%Y-%m') = ?", [$yearMonth])->sum('total_amount');
            $mExp = (float) (clone $expenseQuery)->whereRaw("DATE_FORMAT(expense_date, '%Y-%m') = ?", [$yearMonth])->sum('amount');

            $chartRevenue[] = round($mRev, 2);
            $chartExpenses[] = round($mExp, 2);

            if ($mRev > 0 || $mExp > 0) {
                $hasData = true;
            }
        }

        return view('reports.business', array_merge($ctx, compact(
            'summary',
            'chartLabels',
            'chartRevenue',
            'chartExpenses',
            'hasData',
            'curr',
            'branchId'
        )));
    }

    public function ai(Request $request)
    {
        $ctx = $this->getContext($request);
        $tenantId = $ctx['currentTenant']['id'];

        $voiceCallsQuery = AiConversation::where('tenant_id', $tenantId)->where('channel', 'Voice Call');
        $totalCalls = (clone $voiceCallsQuery)->count();
        $completedCalls = (clone $voiceCallsQuery)->where('status', 'completed')->count();
        $humanTransfers = (clone $voiceCallsQuery)->where('status', 'transferred')->count();

        $aiBookings = Appointment::where('tenant_id', $tenantId)
            ->where(function ($q) {
                $q->where('booking_source', 'like', '%AI%')
                  ->orWhere('notes', 'like', '%AI Receptionist%');
            })
            ->count();

        $isConnected = false; // No third-party telephony webhook connected by default
        $resolutionRate = $totalCalls > 0 ? round(($completedCalls / $totalCalls) * 100, 1) . '%' : 'Not Available';
        $escalationRate = $totalCalls > 0 ? round(($humanTransfers / $totalCalls) * 100, 1) . '%' : 'Not Available';
        $hoursSaved = $totalCalls > 0 ? round(($totalCalls * 4.5) / 60, 1) . ' hrs' : '0.0 hrs';
        $csat = $totalCalls > 0 ? 'Not Rated' : 'Not Available';

        $aiMetrics = [
            'total_calls_month' => $totalCalls,
            'auto_booked_appointments' => $aiBookings,
            'first_contact_resolution' => $resolutionRate,
            'human_escalation_rate' => $escalationRate,
            'estimated_labor_hours_saved' => $hoursSaved,
            'client_satisfaction_ai' => $csat,
            'is_connected' => $isConnected,
            'completed_calls' => $completedCalls,
            'human_transfers' => $humanTransfers,
        ];

        $hourlyLabels = ['08:00 AM', '10:00 AM', '12:00 PM', '02:00 PM', '04:00 PM', '06:00 PM', '08:00 PM'];
        $hourlyCalls = [0, 0, 0, 0, 0, 0, 0];
        $hourlyBookings = [0, 0, 0, 0, 0, 0, 0];
        $hasAiData = ($totalCalls > 0 || $aiBookings > 0);

        return view('reports.ai', array_merge($ctx, compact('aiMetrics', 'hourlyLabels', 'hourlyCalls', 'hourlyBookings', 'hasAiData')));
    }

    public function export(Request $request)
    {
        $ctx = $this->getContext($request);
        return view('reports.export', $ctx);
    }
}
