<?php

namespace App\Http\Controllers;

use App\Services\DemoDataProvider;
use Illuminate\Http\Request;

class ReportsController extends Controller
{
    protected function getContext(Request $request): array
    {
        $tenantId = $request->query('tenant_id', 1);
        $currentTenant = DemoDataProvider::getCurrentTenant($tenantId);
        $branches = DemoDataProvider::getBranches($currentTenant['id']);
        $currentBranch = $branches[0];

        return compact('currentTenant', 'branches', 'currentBranch');
    }

    public function business(Request $request)
    {
        $ctx = $this->getContext($request);

        $summary = [
            'gross_revenue' => '$142,500.00',
            'net_profit' => '$94,200.00',
            'completed_appointments' => 542,
            'client_retention_rate' => '84.6%',
            'average_ticket_value' => '$154.20',
            'retail_to_service_ratio' => '18.4%',
        ];

        return view('reports.business', array_merge($ctx, compact('summary')));
    }

    public function ai(Request $request)
    {
        $ctx = $this->getContext($request);
        $aiData = DemoDataProvider::getAiAssistantData();

        $aiMetrics = [
            'total_calls_month' => 1140,
            'auto_booked_appointments' => 482,
            'first_contact_resolution' => '93.2%',
            'human_escalation_rate' => '6.8%',
            'estimated_labor_hours_saved' => '98.5 hrs',
            'client_satisfaction_ai' => '4.88 / 5.0',
        ];

        return view('reports.ai', array_merge($ctx, compact('aiData', 'aiMetrics')));
    }

    public function export(Request $request)
    {
        $ctx = $this->getContext($request);

        $availableReports = [
            ['id' => 'sales_ledger', 'name' => 'Complete Sales & Transactions Ledger', 'format' => 'CSV, PDF', 'desc' => 'Itemized sales, tax collections, payment methods and tips.'],
            ['id' => 'appointment_schedule', 'name' => 'Historical Appointments & Utilization Log', 'format' => 'CSV, PDF', 'desc' => 'Staff booking history, show-up rates, cancellation reasons.'],
            ['id' => 'staff_payroll', 'name' => 'Staff Payroll & Commission Breakdown', 'format' => 'CSV, PDF', 'desc' => 'Base compensation, tiered service and retail commission calculations.'],
            ['id' => 'inventory_valuation', 'name' => 'Inventory Valuation & Movement Audit', 'format' => 'CSV, PDF', 'desc' => 'Current stock on hand, COGS valuation, supplier movements.'],
            ['id' => 'ai_audit', 'name' => 'AI Automated Calls & Telephony Audit', 'format' => 'CSV', 'desc' => 'Inbound call durations, AI transcripts, booking conversions.'],
        ];

        return view('reports.export', array_merge($ctx, compact('availableReports')));
    }
}
