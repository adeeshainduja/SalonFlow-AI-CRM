<?php

namespace App\Http\Controllers;

use App\Services\DemoDataProvider;
use Illuminate\Http\Request;

class AdminController extends Controller
{
    protected function getContext(Request $request): array
    {
        $tenantId = $request->query('tenant_id', 1);
        $currentTenant = DemoDataProvider::getCurrentTenant($tenantId);
        $branches = DemoDataProvider::getBranches($currentTenant['id']);
        $currentBranch = $branches[0];

        return compact('currentTenant', 'branches', 'currentBranch');
    }

    public function users(Request $request)
    {
        $ctx = $this->getContext($request);

        $users = [
            ['id' => 1, 'name' => 'Alice Alpha', 'email' => 'owner@salonalpha.fake', 'role' => 'Salon Owner', 'branch' => 'All Branches', 'status' => 'Active', 'last_active' => 'Active Now', 'avatar' => 'AA'],
            ['id' => 2, 'name' => 'Sarah Stylist', 'email' => 'stylist@salonalpha.fake', 'role' => 'Master Stylist', 'branch' => 'Alpha Downtown Flagship', 'status' => 'Active', 'last_active' => '12m ago', 'avatar' => 'SS'],
            ['id' => 3, 'name' => 'Marcus Vance', 'email' => 'marcus.v@salonalpha.fake', 'role' => 'Senior Colorist', 'branch' => 'Alpha Downtown Flagship', 'status' => 'Active', 'last_active' => '30m ago', 'avatar' => 'MV'],
            ['id' => 4, 'name' => 'Chloe Bennett', 'email' => 'chloe.b@salonalpha.fake', 'role' => 'Lead Esthetician', 'branch' => 'Alpha Downtown Flagship', 'status' => 'Active', 'last_active' => '1h ago', 'avatar' => 'CB'],
            ['id' => 5, 'name' => 'Reception Desk Alpha', 'email' => 'frontdesk@salonalpha.fake', 'role' => 'Receptionist', 'branch' => 'Alpha Downtown Flagship', 'status' => 'Active', 'last_active' => 'Active Now', 'avatar' => 'RD'],
        ];

        return view('admin.users', array_merge($ctx, compact('users')));
    }

    public function roles(Request $request)
    {
        $ctx = $this->getContext($request);

        $roles = [
            ['id' => 1, 'name' => 'Salon Owner', 'users_count' => 1, 'description' => 'Full unconstrained tenant access, financial reports, payroll, and configuration.'],
            ['id' => 2, 'name' => 'Branch Manager', 'users_count' => 2, 'description' => 'Branch operations, staff schedule management, inventory ordering, daily closing.'],
            ['id' => 3, 'name' => 'Senior Stylist / Specialist', 'users_count' => 6, 'description' => 'Personal calendar, customer appointment management, commission tracking.'],
            ['id' => 4, 'name' => 'Receptionist / Front Desk', 'users_count' => 3, 'description' => 'Appointment bookings, POS register checkout, walk-in client queue.'],
        ];

        $modules = [
            'POS & Checkout' => ['view', 'create_sale', 'void_sale', 'apply_discount', 'refund'],
            'Appointments & Calendar' => ['view_all', 'create', 'edit', 'cancel', 'reschedule'],
            'Customers' => ['view', 'create', 'edit', 'view_loyalty', 'export'],
            'Finance & Payroll' => ['view_overview', 'view_payroll', 'approve_expenses', 'edit_commissions'],
            'Inventory' => ['view_stock', 'adjust_stock', 'create_po', 'transfer_stock'],
            'AI Telephony & Chat' => ['view_conversations', 'edit_prompts', 'override_ai', 'view_reports'],
        ];

        return view('admin.roles', array_merge($ctx, compact('roles', 'modules')));
    }

    public function activityLog(Request $request)
    {
        $ctx = $this->getContext($request);

        $logs = [
            ['id' => 1, 'user' => 'Alice Alpha (Owner)', 'action' => 'Approved Expense', 'entity' => 'EXP-2026-089 (Professional Organic Color Bar)', 'ip' => '192.168.1.42', 'date' => 'Today at 01:15 PM'],
            ['id' => 2, 'user' => 'AI Voice Receptionist', 'action' => 'Created Appointment', 'entity' => 'APT-2026-101 (Sarah Jenkins - Balayage)', 'ip' => '10.0.4.12 (Internal Telephony)', 'date' => 'Today at 09:14 AM'],
            ['id' => 3, 'user' => 'Marcus Vance', 'action' => 'Completed Sale Checkout', 'entity' => 'INV-2026-0891 ($300.30 via Card)', 'ip' => '192.168.1.101', 'date' => 'Today at 12:45 PM'],
            ['id' => 4, 'user' => 'Elena Rostova', 'action' => 'Updated Client Profile', 'entity' => 'Customer #4 (Emily Zhang allergy notes)', 'ip' => '192.168.1.104', 'date' => 'Yesterday at 04:20 PM'],
            ['id' => 5, 'user' => 'Alice Alpha (Owner)', 'action' => 'Modified AI Prompt', 'entity' => 'AI Receptionist greeting message', 'ip' => '192.168.1.42', 'date' => 'Yesterday at 02:00 PM'],
        ];

        return view('admin.activity-log', array_merge($ctx, compact('logs')));
    }

    public function settings(Request $request)
    {
        $ctx = $this->getContext($request);

        return view('admin.settings', $ctx);
    }
}
