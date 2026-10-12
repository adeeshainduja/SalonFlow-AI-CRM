<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\AuditLog;
use App\Models\Branch;
use App\Models\Customer;
use App\Models\Payment;
use App\Models\Product;
use App\Models\Role;
use App\Models\Sale;
use App\Models\Service;
use App\Models\Staff;
use App\Models\Tenant;
use App\Models\User;
use App\Services\AuditService;
use App\Services\BookingService;
use App\Services\InventoryService;
use App\Services\PosService;
use App\Services\TenantContext;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use InvalidArgumentException;
use Tests\TestCase;

class SalonDatabaseFeatureTest extends TestCase
{
    use DatabaseTransactions;

    protected Tenant $tenantAlpha;
    protected Tenant $tenantBeta;
    protected Branch $branchAlpha;
    protected Branch $branchBeta;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tenantAlpha = Tenant::where('name', 'salon-alpha')->firstOrFail();
        $this->tenantBeta = Tenant::where('name', 'salon-beta')->firstOrFail();
        $this->branchAlpha = Branch::where('tenant_id', $this->tenantAlpha->id)->firstOrFail();
        $this->branchBeta = Branch::where('tenant_id', $this->tenantBeta->id)->firstOrFail();

        TenantContext::clear();
    }

    protected function tearDown(): void
    {
        TenantContext::clear();
        parent::tearDown();
    }

    /**
     * Test 1: Migrations execute successfully on MySQL and expected tables exist.
     */
    public function test_01_migrations_execute_successfully_on_mysql(): void
    {
        $requiredTables = [
            'tenants', 'branches', 'users', 'tenant_user', 'roles', 'permissions', 'role_user', 'role_permission',
            'customers', 'service_categories', 'services', 'staff', 'staff_services', 'staff_schedules', 'staff_leave',
            'rooms', 'resources', 'appointments', 'appointment_services', 'appointment_status_history', 'waitlist_entries',
            'sales', 'sale_items', 'payments', 'refunds', 'cash_register_sessions', 'expenses', 'expense_categories',
            'commissions', 'payroll_runs', 'payroll_items', 'products', 'product_categories', 'suppliers',
            'purchase_orders', 'purchase_order_items', 'goods_receipts', 'stock_movements', 'branch_stock',
            'ai_agents', 'ai_conversations', 'ai_messages', 'ai_tool_calls', 'ai_usage', 'campaigns',
            'campaign_deliveries', 'offers', 'loyalty_movements', 'membership_plans', 'customer_memberships',
            'notifications', 'files', 'audit_logs', 'integration_settings', 'webhook_events', 'failed_jobs',
            // Supporting tables
            'tenant_settings', 'staff_branches', 'staff_attendance', 'appointment_resources', 'service_products',
            'customer_consents', 'treatment_records', 'tax_rates', 'stock_reservations', 'payment_allocations'
        ];

        foreach ($requiredTables as $table) {
            $this->assertTrue(Schema::hasTable($table), "Table '{$table}' is missing from the database.");
        }
    }

    /**
     * Test 2: Foreign keys work and enforce integrity.
     */
    public function test_02_foreign_keys_work(): void
    {
        $this->expectException(\Illuminate\Database\QueryException::class);

        // Attempting to insert a branch with a non-existent tenant_id must violate foreign key constraint
        DB::table('branches')->insert([
            'tenant_id' => 999999999,
            'name' => 'Invalid Branch',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    /**
     * Test 3: Users can belong to authorized tenants and cross-tenant access is rejected.
     */
    public function test_03_users_can_belong_to_authorized_tenants(): void
    {
        $user = User::factory()->create();

        $this->assertFalse($user->belongsToTenant($this->tenantAlpha->id));

        $this->tenantAlpha->users()->attach($user->id, ['is_owner' => false, 'status' => 'active']);

        $this->assertTrue($user->belongsToTenant($this->tenantAlpha->id));
        $this->assertFalse($user->belongsToTenant($this->tenantBeta->id));
    }

    /**
     * Test 4: Salon Alpha cannot access Salon Beta's data.
     */
    public function test_04_salon_alpha_cannot_access_salon_beta_data(): void
    {
        // Set context to Salon Alpha
        TenantContext::setTenant($this->tenantAlpha);

        $customerBeta = Customer::withoutGlobalScopes()
            ->where('tenant_id', $this->tenantBeta->id)
            ->first();

        $this->assertNotNull($customerBeta);

        // Under Tenant Alpha scope, querying Customer::find($customerBeta->id) must return null
        $queried = Customer::find($customerBeta->id);
        $this->assertNull($queried, "Tenant Alpha should not be able to retrieve Tenant Beta's customer.");

        // Customer count for Alpha should only include Alpha's customers
        $alphaCount = Customer::count();
        $actualAlpha = Customer::withoutGlobalScopes()->where('tenant_id', $this->tenantAlpha->id)->count();
        $this->assertEquals($actualAlpha, $alphaCount);
    }

    /**
     * Test 5: Branch data is correctly isolated.
     */
    public function test_05_branch_data_is_correctly_isolated(): void
    {
        TenantContext::setTenant($this->tenantAlpha);

        $branches = Branch::all();
        foreach ($branches as $branch) {
            $this->assertEquals($this->tenantAlpha->id, $branch->tenant_id);
        }

        $betaBranch = Branch::find($this->branchBeta->id);
        $this->assertNull($betaBranch);
    }

    /**
     * Test 6: Customers can be created.
     */
    public function test_06_customers_can_be_created(): void
    {
        TenantContext::setTenant($this->tenantAlpha);

        $customer = Customer::create([
            'first_name' => 'John',
            'last_name' => 'Doe',
            'email' => 'john.doe.test@example.com',
            'phone' => '+15550001234',
            'gender' => 'male',
            'status' => 'active',
        ]);

        $this->assertNotNull($customer->id);
        $this->assertEquals($this->tenantAlpha->id, $customer->tenant_id);
        $this->assertEquals('John Doe', $customer->full_name);
    }

    /**
     * Test 7: Services can be assigned to staff.
     */
    public function test_07_services_can_be_assigned_to_staff(): void
    {
        TenantContext::setTenant($this->tenantAlpha);

        $staff = Staff::firstOrCreate(
            ['tenant_id' => $this->tenantAlpha->id, 'email' => 'teststaff@salonalpha.fake'],
            ['first_name' => 'Test', 'last_name' => 'Staff', 'is_active' => true]
        );

        $service = Service::firstOrCreate(
            ['tenant_id' => $this->tenantAlpha->id, 'name' => 'Test Service'],
            ['duration_minutes' => 45, 'price' => 50.00, 'cost' => 10.00, 'is_active' => true]
        );

        $staff->services()->syncWithoutDetaching([
            $service->id => ['custom_price' => 60.00, 'custom_duration_minutes' => 50],
        ]);

        $pivot = $staff->services()->where('services.id', $service->id)->first()->pivot;
        $this->assertEquals('60.00', $pivot->custom_price);
        $this->assertEquals(50, $pivot->custom_duration_minutes);
    }

    /**
     * Test 8: Appointments can be created.
     */
    public function test_08_appointments_can_be_created(): void
    {
        TenantContext::setTenant($this->tenantAlpha);

        $customer = Customer::firstOrCreate(
            ['tenant_id' => $this->tenantAlpha->id, 'email' => 'apt_test@salonalpha.fake'],
            ['first_name' => 'Appointment', 'last_name' => 'Tester']
        );

        $service = Service::where('tenant_id', $this->tenantAlpha->id)->firstOrFail();
        $staff = Staff::where('tenant_id', $this->tenantAlpha->id)->firstOrFail();

        $bookingService = app(BookingService::class);
        $startTime = now()->addDays(10)->setHour(10)->setMinute(0)->setSecond(0);
        $endTime = $startTime->copy()->addMinutes(45);

        $appointment = $bookingService->createAppointment([
            'tenant_id' => $this->tenantAlpha->id,
            'branch_id' => $this->branchAlpha->id,
            'customer_id' => $customer->id,
            'starts_at' => $startTime->toDateTimeString(),
            'ends_at' => $endTime->toDateTimeString(),
            'booking_source' => 'Reception',
            'services' => [
                [
                    'service_id' => $service->id,
                    'staff_id' => $staff->id,
                    'start_time' => $startTime->toDateTimeString(),
                    'end_time' => $endTime->toDateTimeString(),
                ],
            ],
        ]);

        $this->assertNotNull($appointment->id);
        $this->assertEquals('Confirmed', $appointment->status);
        $this->assertCount(1, $appointment->appointmentServices);
    }

    /**
     * Test 9: Conflicting appointments are rejected.
     */
    public function test_09_conflicting_appointments_are_rejected(): void
    {
        TenantContext::setTenant($this->tenantAlpha);

        $customer1 = Customer::firstOrCreate(
            ['tenant_id' => $this->tenantAlpha->id, 'email' => 'c1@test.com'],
            ['first_name' => 'Cust', 'last_name' => 'One']
        );
        $customer2 = Customer::firstOrCreate(
            ['tenant_id' => $this->tenantAlpha->id, 'email' => 'c2@test.com'],
            ['first_name' => 'Cust', 'last_name' => 'Two']
        );

        $service = Service::where('tenant_id', $this->tenantAlpha->id)->firstOrFail();
        $staff = Staff::where('tenant_id', $this->tenantAlpha->id)->firstOrFail();

        $bookingService = app(BookingService::class);
        $startTime = now()->addDays(15)->setHour(11)->setMinute(0)->setSecond(0);
        $endTime = $startTime->copy()->addMinutes(60);

        // 1. Create first booking
        $bookingService->createAppointment([
            'tenant_id' => $this->tenantAlpha->id,
            'branch_id' => $this->branchAlpha->id,
            'customer_id' => $customer1->id,
            'starts_at' => $startTime->toDateTimeString(),
            'ends_at' => $endTime->toDateTimeString(),
            'services' => [
                [
                    'service_id' => $service->id,
                    'staff_id' => $staff->id,
                    'start_time' => $startTime->toDateTimeString(),
                    'end_time' => $endTime->toDateTimeString(),
                ],
            ],
        ]);

        // 2. Attempt overlapping booking for same staff (starts 30 mins into the first booking)
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Staff member is already booked for an overlapping appointment.');

        $overlapStart = $startTime->copy()->addMinutes(30);
        $overlapEnd = $overlapStart->copy()->addMinutes(60);

        $bookingService->createAppointment([
            'tenant_id' => $this->tenantAlpha->id,
            'branch_id' => $this->branchAlpha->id,
            'customer_id' => $customer2->id,
            'starts_at' => $overlapStart->toDateTimeString(),
            'ends_at' => $overlapEnd->toDateTimeString(),
            'services' => [
                [
                    'service_id' => $service->id,
                    'staff_id' => $staff->id,
                    'start_time' => $overlapStart->toDateTimeString(),
                    'end_time' => $overlapEnd->toDateTimeString(),
                ],
            ],
        ]);
    }

    /**
     * Test 10: Cancelled appointments preserve history.
     */
    public function test_10_cancelled_appointments_preserve_history(): void
    {
        TenantContext::setTenant($this->tenantAlpha);

        $customer = Customer::firstOrCreate(
            ['tenant_id' => $this->tenantAlpha->id, 'email' => 'cancel_test@test.com'],
            ['first_name' => 'Cancel', 'last_name' => 'Tester']
        );
        $service = Service::where('tenant_id', $this->tenantAlpha->id)->firstOrFail();

        $bookingService = app(BookingService::class);
        $startTime = now()->addDays(20)->setHour(9)->setMinute(0)->setSecond(0);

        $appointment = $bookingService->createAppointment([
            'tenant_id' => $this->tenantAlpha->id,
            'branch_id' => $this->branchAlpha->id,
            'customer_id' => $customer->id,
            'starts_at' => $startTime->toDateTimeString(),
            'ends_at' => $startTime->copy()->addMinutes(30)->toDateTimeString(),
            'services' => [
                [
                    'service_id' => $service->id,
                    'start_time' => $startTime->toDateTimeString(),
                    'end_time' => $startTime->copy()->addMinutes(30)->toDateTimeString(),
                ],
            ],
        ]);

        // Cancel appointment
        $appointment->updateStatus('Cancelled', null, 'Customer requested cancellation via phone');

        $this->assertEquals('Cancelled', $appointment->fresh()->status);

        $history = $appointment->statusHistory()->orderBy('id')->get();
        $this->assertCount(2, $history);
        $this->assertEquals('Confirmed', $history[0]->status_to);
        $this->assertEquals('Cancelled', $history[1]->status_to);
        $this->assertEquals('Customer requested cancellation via phone', $history[1]->reason);
    }

    /**
     * Test 11: POS sales and payments are saved correctly.
     */
    public function test_11_pos_sales_and_payments_are_saved_correctly(): void
    {
        TenantContext::setTenant($this->tenantAlpha);

        $posService = app(PosService::class);

        $sale = $posService->createSale([
            'tenant_id' => $this->tenantAlpha->id,
            'branch_id' => $this->branchAlpha->id,
            'discount_amount' => 5.00,
            'items' => [
                [
                    'item_type' => 'product',
                    'name' => 'Test Shampoo',
                    'quantity' => 2,
                    'unit_price' => 25.00,
                    'tax_rate' => 10.0, // 10% tax = $5.00
                ],
            ],
        ]);

        // subtotal = $50.00, discount = $5.00, tax = $5.00, total = $50.00
        $this->assertEquals('50.00', $sale->subtotal);
        $this->assertEquals('5.00', $sale->discount_amount);
        $this->assertEquals('5.00', $sale->tax_amount);
        $this->assertEquals('50.00', $sale->total_amount);
        $this->assertEquals('unpaid', $sale->payment_status);

        // Record partial payment
        $payment = $posService->recordPayment($sale, [
            'payment_method' => 'Cash',
            'amount' => 20.00,
        ]);

        $this->assertEquals('partially_paid', $sale->fresh()->payment_status);
        $this->assertEquals('20.00', $sale->fresh()->paid_amount);

        // Record final payment
        $posService->recordPayment($sale, [
            'payment_method' => 'Card',
            'amount' => 30.00,
        ]);

        $this->assertEquals('paid', $sale->fresh()->payment_status);
        $this->assertEquals('50.00', $sale->fresh()->paid_amount);
    }

    /**
     * Test 12: Refunds cannot exceed eligible payments.
     */
    public function test_12_refunds_cannot_exceed_eligible_payments(): void
    {
        TenantContext::setTenant($this->tenantAlpha);
        $posService = app(PosService::class);

        $sale = $posService->createSale([
            'tenant_id' => $this->tenantAlpha->id,
            'branch_id' => $this->branchAlpha->id,
            'items' => [
                ['item_type' => 'service', 'name' => 'Hair Trim', 'quantity' => 1, 'unit_price' => 40.00],
            ],
        ]);

        $posService->recordPayment($sale, [
            'payment_method' => 'Card',
            'amount' => 40.00,
        ]);

        // Attempt refund of $50.00 on a $40.00 sale
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Refund amount exceeds eligible paid amount.');

        $posService->processRefund($sale, [
            'amount' => 50.00,
            'reason' => 'Customer unsatisfied',
        ]);
    }

    /**
     * Test 13: Stock movements update stock correctly.
     */
    public function test_13_stock_movements_update_stock_correctly(): void
    {
        TenantContext::setTenant($this->tenantAlpha);
        $inventoryService = app(InventoryService::class);

        $product = Product::firstOrCreate(
            ['tenant_id' => $this->tenantAlpha->id, 'name' => 'Stock Test Serum'],
            ['unit_price' => 20.00, 'cost_price' => 10.00, 'is_active' => true]
        );

        $movementIn = $inventoryService->recordMovement(
            $this->tenantAlpha->id,
            $this->branchAlpha->id,
            $product->id,
            'purchase_receipt',
            25,
            10.00,
            'purchase_order',
            101,
            'Initial batch'
        );

        $this->assertEquals(25, $movementIn->quantity);
        $this->assertEquals(25, $product->getStockAtBranch($this->branchAlpha->id));

        // Consume 5 units in salon
        $inventoryService->recordMovement(
            $this->tenantAlpha->id,
            $this->branchAlpha->id,
            $product->id,
            'salon_consumption',
            -5,
            10.00
        );

        $this->assertEquals(20, $product->getStockAtBranch($this->branchAlpha->id));
    }

    /**
     * Test 14: Concurrent updates and negative stock protection.
     */
    public function test_14_negative_stock_prevention(): void
    {
        TenantContext::setTenant($this->tenantAlpha);
        $inventoryService = app(InventoryService::class);

        $product = Product::firstOrCreate(
            ['tenant_id' => $this->tenantAlpha->id, 'name' => 'Low Stock Product'],
            ['unit_price' => 15.00, 'cost_price' => 5.00, 'is_active' => true]
        );

        // Ensure stock is 3
        $inventoryService->recordMovement(
            $this->tenantAlpha->id,
            $this->branchAlpha->id,
            $product->id,
            'adjustment',
            3,
            5.00
        );

        // Attempting to sell/consume 10 units must fail
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Insufficient stock');

        $inventoryService->recordMovement(
            $this->tenantAlpha->id,
            $this->branchAlpha->id,
            $product->id,
            'sale',
            -10
        );
    }

    /**
     * Test 15: AI-created appointments follow the same booking rules.
     */
    public function test_15_ai_created_appointments_follow_the_same_booking_rules(): void
    {
        TenantContext::setTenant($this->tenantAlpha);

        $customer = Customer::firstOrCreate(
            ['tenant_id' => $this->tenantAlpha->id, 'email' => 'ai_client@test.com'],
            ['first_name' => 'AI', 'last_name' => 'User']
        );
        $service = Service::where('tenant_id', $this->tenantAlpha->id)->firstOrFail();
        $staff = Staff::where('tenant_id', $this->tenantAlpha->id)->firstOrFail();

        $bookingService = app(BookingService::class);
        $time = now()->addDays(25)->setHour(14)->setMinute(0);

        $appointment = $bookingService->createAppointment([
            'tenant_id' => $this->tenantAlpha->id,
            'branch_id' => $this->branchAlpha->id,
            'customer_id' => $customer->id,
            'starts_at' => $time->toDateTimeString(),
            'ends_at' => $time->copy()->addMinutes(60)->toDateTimeString(),
            'booking_source' => 'AI Call Agent',
            'services' => [
                [
                    'service_id' => $service->id,
                    'staff_id' => $staff->id,
                    'start_time' => $time->toDateTimeString(),
                    'end_time' => $time->copy()->addMinutes(60)->toDateTimeString(),
                ],
            ],
        ]);

        $this->assertEquals('AI Call Agent', $appointment->booking_source);
        $this->assertEquals('Confirmed', $appointment->status);
    }

    /**
     * Test 16: Permissions restrict access to sensitive modules.
     */
    public function test_16_permissions_restrict_access_to_sensitive_modules(): void
    {
        $user = User::factory()->create(['is_super_admin' => false]);
        $this->tenantAlpha->users()->attach($user->id, ['status' => 'active']);

        $role = Role::whereNull('tenant_id')->where('name', 'Stylist')->firstOrFail();
        $user->roles()->attach($role->id, ['tenant_id' => $this->tenantAlpha->id]);

        // Stylist should have appointments.view, but NOT finance.payroll
        $this->assertTrue($user->hasPermission('appointments.view', $this->tenantAlpha->id));
        $this->assertFalse($user->hasPermission('finance.payroll', $this->tenantAlpha->id));

        // Cross tenant: Stylist has no permissions for Beta
        $this->assertFalse($user->hasPermission('appointments.view', $this->tenantBeta->id));
    }

    /**
     * Test 17: Audit records are created for sensitive changes.
     */
    public function test_17_audit_records_are_created_for_sensitive_changes(): void
    {
        $log = AuditService::log(
            action: 'payroll_finalized',
            entityType: 'PayrollRun',
            entityId: 42,
            oldValues: ['status' => 'draft'],
            newValues: ['status' => 'finalized'],
            tenantId: $this->tenantAlpha->id
        );

        $this->assertNotNull($log->id);
        $this->assertEquals($this->tenantAlpha->id, $log->tenant_id);
        $this->assertEquals('payroll_finalized', $log->action);
        $this->assertEquals('PayrollRun', $log->entity_type);
        $this->assertEquals(42, $log->entity_id);
        $this->assertEquals('draft', $log->old_values['status']);
        $this->assertEquals('finalized', $log->new_values['status']);
    }

    /**
     * Test 18: No subscription tables exist.
     */
    public function test_18_no_subscription_tables_exist(): void
    {
        $forbiddenTables = [
            'plans',
            'plan_features',
            'subscriptions',
            'subscription_items',
            'subscription_invoices',
            'saas_subscriptions',
        ];

        foreach ($forbiddenTables as $table) {
            $this->assertFalse(Schema::hasTable($table), "Forbidden SaaS subscription table '{$table}' exists!");
        }
    }
}
