<?php

namespace App\Services;

use App\Models\AiConversation;
use App\Models\Appointment;
use App\Models\Customer;
use App\Models\Expense;
use App\Models\Product;
use App\Models\Refund;
use App\Models\Sale;
use App\Models\Staff;
use App\Models\StaffAttendance;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class DashboardMetricService
{
    public static function getMetrics(int $tenantId, ?int $branchId = null, string $period = 'today'): array
    {
        $cacheKey = "metrics_t{$tenantId}_b" . ($branchId ?? 'all') . "_{$period}";

        return cache()->remember($cacheKey, 60, function () use ($tenantId, $branchId, $period) {
            $now = Carbon::now();
            switch ($period) {
                case 'week':
                    $startDate = $now->copy()->startOfWeek();
                    $endDate = $now->copy()->endOfWeek();
                    $prevStart = $now->copy()->subWeek()->startOfWeek();
                    $prevEnd = $now->copy()->subWeek()->endOfWeek();
                    $periodLabel = 'this week';
                    break;
                case 'month':
                    $startDate = $now->copy()->startOfMonth();
                    $endDate = $now->copy()->endOfMonth();
                    $prevStart = $now->copy()->subMonth()->startOfMonth();
                    $prevEnd = $now->copy()->subMonth()->endOfMonth();
                    $periodLabel = 'this month';
                    break;
                case 'today':
                default:
                    $startDate = $now->copy()->startOfDay();
                    $endDate = $now->copy()->endOfDay();
                    $prevStart = $now->copy()->subDay()->startOfDay();
                    $prevEnd = $now->copy()->subDay()->endOfDay();
                    $periodLabel = 'yesterday';
                    break;
            }

            // 1. Sales Calculation (Net Sales)
            $salesQuery = Sale::where('tenant_id', $tenantId)->where('status', 'completed');
            if ($branchId) {
                $salesQuery->where('branch_id', $branchId);
            }

            $currentSales = (float) (clone $salesQuery)->whereBetween('sale_date', [$startDate, $endDate])->sum('total_amount');
            $refundQuery = Refund::where('tenant_id', $tenantId);
            if ($branchId) {
                $refundQuery->whereHas('sale', fn($q) => $q->where('branch_id', $branchId));
            }
            $currentRefunds = (float) (clone $refundQuery)->whereBetween('refund_date', [$startDate, $endDate])->sum('amount');
            $netSales = max(0.0, $currentSales - $currentRefunds);

            $prevSales = (float) (clone $salesQuery)->whereBetween('sale_date', [$prevStart, $prevEnd])->sum('total_amount');
            $salesChange = $prevSales > 0 ? round((($netSales - $prevSales) / $prevSales) * 100, 1) : 0.0;

            // 2. Operating Profit
            $expensesQuery = Expense::where('tenant_id', $tenantId);
            if ($branchId) {
                $expensesQuery->where('branch_id', $branchId);
            }
            $currentExpenses = (float) (clone $expensesQuery)->whereBetween('expense_date', [$startDate, $endDate])->sum('amount');
            $operatingProfit = $netSales - $currentExpenses;

            // 3. Consolidated Single-Query Appointment Aggregations & Chair Utilization
            $aptStats = DB::table('appointments')
                ->where('tenant_id', $tenantId)
                ->when($branchId, fn($q) => $q->where('branch_id', $branchId))
                ->whereBetween('starts_at', [$startDate, $endDate])
                ->selectRaw("
                    COUNT(*) as total,
                    SUM(CASE WHEN LOWER(status) IN ('completed') THEN 1 ELSE 0 END) as completed,
                    SUM(CASE WHEN LOWER(status) IN ('in_service', 'in service') THEN 1 ELSE 0 END) as in_progress,
                    SUM(CASE WHEN LOWER(status) IN ('confirmed', 'booked') THEN 1 ELSE 0 END) as upcoming,
                    SUM(CASE WHEN LOWER(status) IN ('cancelled') THEN 1 ELSE 0 END) as cancelled,
                    SUM(CASE WHEN LOWER(status) IN ('confirmed', 'in_service', 'in service', 'completed') THEN 
                        CASE WHEN ends_at IS NOT NULL THEN TIMESTAMPDIFF(MINUTE, starts_at, ends_at) ELSE 60 END
                    ELSE 0 END) as booked_minutes
                ")
                ->first();

            $totalApts = (int) ($aptStats?->total ?? 0);
            $completedApts = (int) ($aptStats?->completed ?? 0);
            $inProgressApts = (int) ($aptStats?->in_progress ?? 0);
            $upcomingApts = (int) ($aptStats?->upcoming ?? 0);
            $cancelledCount = (int) ($aptStats?->cancelled ?? 0);
            $bookedMinutes = (int) ($aptStats?->booked_minutes ?? 0);

            // 4. New Customers
            $newCustCount = Customer::where('tenant_id', $tenantId)->whereBetween('created_at', [$startDate, $endDate])->count();

            // 5. Average Sale Value
            $completedCount = (clone $salesQuery)->whereBetween('sale_date', [$startDate, $endDate])->count();
            $avgSale = $completedCount > 0 ? round($netSales / $completedCount, 2) : 0.00;

            // 6. Chair Utilization
            $capacityMinutes = 4800; // Standard daily chair capacity
            $chairUtil = $capacityMinutes > 0 ? min(100, round(($bookedMinutes / $capacityMinutes) * 100)) : 0;

            // 7. Staff on Duty
            $activeStaffCount = Staff::where('tenant_id', $tenantId)->where('is_active', true)->count();
            $onDutyCount = StaffAttendance::where('tenant_id', $tenantId)->whereDate('work_date', $now->toDateString())->where('status', 'present')->count();

            // 8. Low Stock Items (Direct table count using composite index)
            $lowStockCount = DB::table('branch_stock')
                ->where('tenant_id', $tenantId)
                ->when($branchId, fn($q) => $q->where('branch_id', $branchId))
                ->whereColumn('current_stock', '<=', 'alert_threshold')
                ->count();

            // 9. AI Calls Handled
            $aiCallsCount = AiConversation::where('tenant_id', $tenantId)
                ->where('channel', 'Voice Call')
                ->whereBetween('created_at', [$startDate, $endDate])
                ->count();

            // 10. Cancellation Rate
            $cancRate = $totalApts > 0 ? round(($cancelledCount / $totalApts) * 100, 1) : 0.0;

        return [
            [
                'id' => 'sales',
                'label' => "Today's Sales",
                'value' => '$' . number_format($netSales, 2),
                'rawValue' => $netSales,
                'icon' => 'currency-dollar',
                'change' => ($salesChange >= 0 ? '+' : '') . $salesChange . '%',
                'trend' => $salesChange >= 0 ? 'up' : 'down',
                'trend_positive' => $salesChange >= 0,
                'period_text' => "vs {$periodLabel} ($" . number_format($prevSales, 0) . ')',
                'tooltip' => 'Completed net sale value net of discounts and refunds, excluding tax.',
                'sparkline' => [0, 0, 0, 0, 0, (int)$prevSales, (int)$netSales],
            ],
            [
                'id' => 'profit',
                'label' => 'Operating Profit',
                'value' => '$' . number_format($operatingProfit, 2),
                'rawValue' => $operatingProfit,
                'icon' => 'trending-up',
                'change' => '0%',
                'trend' => $operatingProfit >= 0 ? 'up' : 'down',
                'trend_positive' => $operatingProfit >= 0,
                'period_text' => 'Revenue minus expenses',
                'tooltip' => 'Revenue minus direct product costs and daily scheduled operating expenses.',
                'sparkline' => [0, 0, 0, 0, 0, 0, (int)$operatingProfit],
            ],
            [
                'id' => 'appointments',
                'label' => 'Total Appointments',
                'value' => (string) $totalApts,
                'rawValue' => $totalApts,
                'icon' => 'calendar',
                'change' => (string) $totalApts,
                'trend' => 'up',
                'trend_positive' => true,
                'period_text' => $totalApts > 0 ? "{$completedApts} Completed • {$inProgressApts} In Progress • {$upcomingApts} Upcoming" : '0 Completed • 0 In Progress • 0 Upcoming',
                'tooltip' => 'Count of booked customer appointments in the selected period.',
                'sparkline' => [0, 0, 0, 0, 0, 0, $totalApts],
            ],
            [
                'id' => 'new_customers',
                'label' => 'New Customers',
                'value' => (string) $newCustCount,
                'rawValue' => $newCustCount,
                'icon' => 'user-plus',
                'change' => (string) $newCustCount,
                'trend' => 'up',
                'trend_positive' => true,
                'period_text' => "Registered {$periodLabel}",
                'tooltip' => 'Clients registered or who completed their first appointment in this period.',
                'sparkline' => [0, 0, 0, 0, 0, 0, $newCustCount],
            ],
            [
                'id' => 'avg_sale',
                'label' => 'Average Sale Value',
                'value' => '$' . number_format($avgSale, 2),
                'rawValue' => $avgSale,
                'icon' => 'shopping-bag',
                'change' => '0%',
                'trend' => 'neutral',
                'trend_positive' => true,
                'period_text' => "{$completedCount} transactions",
                'tooltip' => 'Net sales value divided by completed transactions.',
                'sparkline' => [0, 0, 0, 0, 0, 0, (int)$avgSale],
            ],
            [
                'id' => 'chair_utilization',
                'label' => 'Chair Utilization',
                'value' => $chairUtil . '%',
                'rawValue' => $chairUtil,
                'icon' => 'armchair',
                'change' => '0%',
                'trend' => 'neutral',
                'trend_positive' => true,
                'period_text' => 'Capacity target: 80%',
                'tooltip' => 'Occupied service minutes divided by total available capacity minutes.',
                'sparkline' => [0, 0, 0, 0, 0, 0, $chairUtil],
            ],
            [
                'id' => 'staff_on_duty',
                'label' => 'Staff on Duty',
                'value' => "{$onDutyCount} / {$activeStaffCount}",
                'rawValue' => $onDutyCount,
                'icon' => 'users',
                'change' => $activeStaffCount > 0 ? round(($onDutyCount / $activeStaffCount) * 100) . '%' : '0%',
                'trend' => 'neutral',
                'trend_positive' => true,
                'period_text' => "{$onDutyCount} Active on floor",
                'tooltip' => 'Employees currently scheduled and on duty for the salon.',
                'sparkline' => [0, 0, 0, 0, 0, 0, $onDutyCount],
            ],
            [
                'id' => 'low_stock',
                'label' => 'Low Stock Items',
                'value' => "{$lowStockCount} Items",
                'rawValue' => $lowStockCount,
                'icon' => 'alert-triangle',
                'change' => (string) $lowStockCount,
                'trend' => $lowStockCount > 0 ? 'down' : 'neutral',
                'trend_positive' => $lowStockCount === 0,
                'period_text' => 'Reorder threshold reached',
                'tooltip' => 'Products currently below their configured minimum alert threshold.',
                'sparkline' => [0, 0, 0, 0, 0, 0, $lowStockCount],
            ],
            [
                'id' => 'ai_calls',
                'label' => 'AI Calls Handled',
                'value' => (string) $aiCallsCount,
                'rawValue' => $aiCallsCount,
                'icon' => 'phone-call',
                'change' => $aiCallsCount > 0 ? 'Active' : 'Not Connected',
                'trend' => $aiCallsCount > 0 ? 'up' : 'neutral',
                'trend_positive' => $aiCallsCount > 0,
                'period_text' => $aiCallsCount > 0 ? "{$aiCallsCount} Inbound calls" : 'Not Connected',
                'tooltip' => 'Inbound phone calls answered and handled by Voice AI agent.',
                'sparkline' => [0, 0, 0, 0, 0, 0, $aiCallsCount],
            ],
            [
                'id' => 'cancellation_rate',
                'label' => 'Cancellation Rate',
                'value' => $cancRate . '%',
                'rawValue' => $cancRate,
                'icon' => 'calendar-x',
                'change' => '0%',
                'trend' => 'neutral',
                'trend_positive' => true,
                'period_text' => "{$cancelledCount} cancelled",
                'tooltip' => 'Cancelled appointments divided by total scheduled bookings.',
                'sparkline' => [0, 0, 0, 0, 0, 0, (float)$cancRate],
            ],
        ];
        });
    }
}
