<?php

namespace Tests\Feature;

use Tests\TestCase;

class FrontendRoutesTest extends TestCase
{
    public function test_dashboard_renders(): void
    {
        $response = $this->get('/');
        $response->assertStatus(200);
        $response->assertSee('Salon Dashboard');
        $response->assertSee('Open POS Register');
        $response->assertSee("Today's Sales");
    }

    public function test_pos_terminal_renders(): void
    {
        $response = $this->get('/pos');
        $response->assertStatus(200);
        $response->assertSee('Register #01 Active');
        $response->assertSee('Order Items');
    }

    public function test_operations_calendar_renders(): void
    {
        $response = $this->get('/operations/calendar');
        $response->assertStatus(200);
        $response->assertSee('Appointment Calendar');
    }

    public function test_operations_appointments_renders(): void
    {
        $response = $this->get('/operations/appointments');
        $response->assertStatus(200);
        $response->assertSee('Appointments Management');
    }

    public function test_operations_customers_renders(): void
    {
        $response = $this->get('/operations/customers');
        $response->assertStatus(200);
        $response->assertSee('Customer Directory');
    }

    public function test_operations_services_renders(): void
    {
        $response = $this->get('/operations/services');
        $response->assertStatus(200);
        $response->assertSee('Services & Treatment Menu');
    }

    public function test_operations_staff_renders(): void
    {
        $response = $this->get('/operations/staff');
        $response->assertStatus(200);
        $response->assertSee('Staff & Stylist Management');
    }

    public function test_operations_branches_renders(): void
    {
        $response = $this->get('/operations/branches');
        $response->assertStatus(200);
        $response->assertSee('Branch Locations');
    }

    public function test_operations_rooms_resources_renders(): void
    {
        $response = $this->get('/operations/rooms-resources');
        $response->assertStatus(200);
        $response->assertSee('Treatment Rooms & Equipment');
    }

    public function test_operations_waitlist_renders(): void
    {
        $response = $this->get('/operations/waitlist');
        $response->assertStatus(200);
        $response->assertSee('Waitlist Queue Management');
    }

    public function test_finance_overview_renders(): void
    {
        $response = $this->get('/finance/overview');
        $response->assertStatus(200);
        $response->assertSee('Financial Overview');
    }

    public function test_finance_sales_renders(): void
    {
        $response = $this->get('/finance/sales');
        $response->assertStatus(200);
        $response->assertSee('Sales & Invoice Ledger');
    }

    public function test_finance_payroll_renders(): void
    {
        $response = $this->get('/finance/payroll');
        $response->assertStatus(200);
        $response->assertSee('Staff Payroll & Payslips');
    }

    public function test_finance_expenses_renders(): void
    {
        $response = $this->get('/finance/expenses');
        $response->assertStatus(200);
        $response->assertSee('Expenses & Operational Costs');
    }

    public function test_finance_commissions_renders(): void
    {
        $response = $this->get('/finance/commissions');
        $response->assertStatus(200);
        $response->assertSee('Commissions & Incentive Tiers');
    }

    public function test_finance_refunds_renders(): void
    {
        $response = $this->get('/finance/refunds');
        $response->assertStatus(200);
        $response->assertSee('Refunds & Returns');
    }

    public function test_inventory_products_renders(): void
    {
        $response = $this->get('/inventory/products');
        $response->assertStatus(200);
        $response->assertSee('Product Catalog & SKUs');
    }

    public function test_inventory_stock_renders(): void
    {
        $response = $this->get('/inventory/stock');
        $response->assertStatus(200);
        $response->assertSee('Stock Levels & Inventory Movements');
    }

    public function test_inventory_suppliers_renders(): void
    {
        $response = $this->get('/inventory/suppliers');
        $response->assertStatus(200);
        $response->assertSee('Supplier Directory');
    }

    public function test_inventory_purchase_orders_renders(): void
    {
        $response = $this->get('/inventory/purchase-orders');
        $response->assertStatus(200);
        $response->assertSee('Purchase Orders & Receiving');
    }

    public function test_inventory_stock_transfers_renders(): void
    {
        $response = $this->get('/inventory/stock-transfers');
        $response->assertStatus(200);
        $response->assertSee('Inter-Branch Stock Transfers');
    }

    public function test_ai_command_center_renders(): void
    {
        $response = $this->get('/ai/command-center');
        $response->assertStatus(200);
        $response->assertSee('AI Command Center & Agent Fleet');
    }

    public function test_ai_receptionist_renders(): void
    {
        $response = $this->get('/ai/receptionist');
        $response->assertStatus(200);
        $response->assertSee('AI Voice Receptionist Settings');
    }

    public function test_ai_call_agent_renders(): void
    {
        $response = $this->get('/ai/call-agent');
        $response->assertStatus(200);
        $response->assertSee('Telephony Voice Calls & Logs');
    }

    public function test_ai_chat_agent_renders(): void
    {
        $response = $this->get('/ai/chat-agent');
        $response->assertStatus(200);
        $response->assertSee('AI Omnichannel Chat Agent');
    }

    public function test_ai_conversations_renders(): void
    {
        $response = $this->get('/ai/conversations');
        $response->assertStatus(200);
        $response->assertSee('Unified Conversations & Communications Inbox');
    }

    public function test_ai_workflows_renders(): void
    {
        $response = $this->get('/ai/workflows');
        $response->assertStatus(200);
        $response->assertSee('Smart Automation Workflows');
    }

    public function test_marketing_offers_renders(): void
    {
        $response = $this->get('/marketing/offers');
        $response->assertStatus(200);
        $response->assertSee('Offers & Promotions');
    }

    public function test_marketing_loyalty_renders(): void
    {
        $response = $this->get('/marketing/loyalty');
        $response->assertStatus(200);
        $response->assertSee('Loyalty & VIP Rewards');
    }

    public function test_marketing_memberships_renders(): void
    {
        $response = $this->get('/marketing/memberships');
        $response->assertStatus(200);
        $response->assertSee('Treatment Packages & Series');
    }

    public function test_marketing_campaigns_renders(): void
    {
        $response = $this->get('/marketing/campaigns');
        $response->assertStatus(200);
        $response->assertSee('Marketing Campaigns & Messaging Blasts');
    }

    public function test_marketing_reviews_renders(): void
    {
        $response = $this->get('/marketing/reviews');
        $response->assertStatus(200);
        $response->assertSee('Reviews & Salon Reputation');
    }

    public function test_reports_business_renders(): void
    {
        $response = $this->get('/reports/business');
        $response->assertStatus(200);
        $response->assertSee('Executive Business Reports');
    }

    public function test_reports_ai_renders(): void
    {
        $response = $this->get('/reports/ai');
        $response->assertStatus(200);
        $response->assertSee('AI Operational Analytics & Call Metrics');
    }

    public function test_reports_export_renders(): void
    {
        $response = $this->get('/reports/export');
        $response->assertStatus(200);
        $response->assertSee('Export Data & Fiscal Reports');
    }

    public function test_admin_users_renders(): void
    {
        $response = $this->get('/admin/users');
        $response->assertStatus(200);
        $response->assertSee('System Users & Credentials');
    }

    public function test_admin_roles_renders(): void
    {
        $response = $this->get('/admin/roles');
        $response->assertStatus(200);
        $response->assertSee('Roles & Permission Matrix');
    }

    public function test_admin_activity_log_renders(): void
    {
        $response = $this->get('/admin/activity-log');
        $response->assertStatus(200);
        $response->assertSee('Activity Log & Audit Trail');
    }

    public function test_admin_settings_renders(): void
    {
        $response = $this->get('/admin/settings');
        $response->assertStatus(200);
        $response->assertSee('Salon Configuration & Business Settings');
    }

    public function test_super_admin_tenants_renders(): void
    {
        $response = $this->get('/super-admin/tenants');
        $response->assertStatus(200);
        $response->assertSee('Platform Tenant Management');
    }

    public function test_customer_booking_portal_renders(): void
    {
        $response = $this->get('/booking');
        $response->assertStatus(200);
        $response->assertSee('Choose Treatment Service');
    }
}
