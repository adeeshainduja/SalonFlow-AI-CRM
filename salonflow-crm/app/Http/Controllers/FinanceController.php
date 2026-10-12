<?php

namespace App\Http\Controllers;

use App\Services\DemoDataProvider;
use Illuminate\Http\Request;

class FinanceController extends Controller
{
    protected function getContext(Request $request): array
    {
        $tenantId = $request->query('tenant_id', 1);
        $currentTenant = DemoDataProvider::getCurrentTenant($tenantId);
        $branches = DemoDataProvider::getBranches($currentTenant['id']);
        $currentBranch = $branches[0];

        return compact('currentTenant', 'branches', 'currentBranch');
    }

    public function overview(Request $request)
    {
        $ctx = $this->getContext($request);
        $sales = DemoDataProvider::getSales();
        $expenses = DemoDataProvider::getExpenses();

        $metrics = [
            'total_revenue' => 4850.00,
            'total_expenses' => 1640.00,
            'net_profit' => 3210.00,
            'cash_drawer' => 1370.00,
            'card_total' => 3480.00,
            'uncollected' => 0.00,
        ];

        return view('finance.overview', array_merge($ctx, compact('sales', 'expenses', 'metrics')));
    }

    public function sales(Request $request)
    {
        $ctx = $this->getContext($request);
        $sales = DemoDataProvider::getSales();

        return view('finance.sales', array_merge($ctx, compact('sales')));
    }

    public function payroll(Request $request)
    {
        $ctx = $this->getContext($request);
        $staff = DemoDataProvider::getStaff($ctx['currentTenant']['id']);

        $payrollPeriod = 'Oct 01, 2026 - Oct 15, 2026';
        $payrollList = [
            ['staff' => 'Elena Rostova', 'role' => 'Master Stylist', 'base' => 1800.00, 'commissions' => 1240.00, 'bonuses' => 200.00, 'deductions' => 150.00, 'net' => 3090.00, 'status' => 'Pending Review'],
            ['staff' => 'Marcus Vance', 'role' => 'Senior Colorist', 'base' => 1600.00, 'commissions' => 980.00, 'bonuses' => 150.00, 'deductions' => 120.00, 'net' => 2610.00, 'status' => 'Pending Review'],
            ['staff' => 'Chloe Bennett', 'role' => 'Lead Esthetician', 'base' => 1500.00, 'commissions' => 840.00, 'bonuses' => 100.00, 'deductions' => 110.00, 'net' => 2330.00, 'status' => 'Pending Review'],
            ['staff' => 'Liam Chen', 'role' => 'Nail Artisan', 'base' => 1400.00, 'commissions' => 620.00, 'bonuses' => 50.00, 'deductions' => 95.00, 'net' => 1975.00, 'status' => 'Pending Review'],
            ['staff' => 'David Miller', 'role' => 'Barber', 'base' => 1400.00, 'commissions' => 450.00, 'bonuses' => 0.00, 'deductions' => 80.00, 'net' => 1770.00, 'status' => 'Pending Review'],
        ];

        return view('finance.payroll', array_merge($ctx, compact('staff', 'payrollPeriod', 'payrollList')));
    }

    public function expenses(Request $request)
    {
        $ctx = $this->getContext($request);
        $expenses = DemoDataProvider::getExpenses();

        return view('finance.expenses', array_merge($ctx, compact('expenses')));
    }

    public function commissions(Request $request)
    {
        $ctx = $this->getContext($request);
        $staff = DemoDataProvider::getStaff($ctx['currentTenant']['id']);

        $rules = [
            ['service_tier' => 'Hair Coloring & Balayage', 'commission_rate' => '35%', 'min_threshold' => '$2,000 / period', 'accelerator' => '+5% over $5,000'],
            ['service_tier' => 'Facials & Skin Treatments', 'commission_rate' => '30%', 'min_threshold' => '$1,500 / period', 'accelerator' => '+3% over $4,000'],
            ['service_tier' => 'Nails & Pedicures', 'commission_rate' => '28%', 'min_threshold' => '$1,000 / period', 'accelerator' => '+4% over $3,000'],
            ['service_tier' => 'Retail Product Sales', 'commission_rate' => '15%', 'min_threshold' => '$0', 'accelerator' => '+5% over $1,000 retail'],
        ];

        return view('finance.commissions', array_merge($ctx, compact('staff', 'rules')));
    }

    public function refunds(Request $request)
    {
        $ctx = $this->getContext($request);

        $refunds = [
            ['id' => 1, 'refund_no' => 'REF-2026-004', 'invoice_no' => 'INV-2026-0812', 'customer' => 'Amanda Brooks', 'amount' => 48.00, 'reason' => 'Product unopened return (Allergy to fragrance)', 'payment_method' => 'Original Card', 'processed_by' => 'Alice Alpha', 'status' => 'Completed', 'date' => '2026-10-08'],
            ['id' => 2, 'refund_no' => 'REF-2026-003', 'invoice_no' => 'INV-2026-0795', 'customer' => 'Rachel Green', 'amount' => 35.00, 'reason' => 'Service satisfaction guarantee adjustment', 'payment_method' => 'Store Credit', 'processed_by' => 'Alice Alpha', 'status' => 'Completed', 'date' => '2026-10-04'],
            ['id' => 3, 'refund_no' => 'REF-2026-005', 'invoice_no' => 'INV-2026-0880', 'customer' => 'Victoria Hayes', 'amount' => 65.00, 'reason' => 'Deposit refund for rescheduled wedding trial', 'payment_method' => 'Pending Card', 'processed_by' => 'Alice Alpha', 'status' => 'Pending Approval', 'date' => '2026-10-11'],
        ];

        return view('finance.refunds', array_merge($ctx, compact('refunds')));
    }
}
