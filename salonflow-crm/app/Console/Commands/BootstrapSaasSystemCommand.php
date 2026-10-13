<?php

namespace App\Console\Commands;

use App\Models\AuditLog;
use App\Models\Role;
use App\Models\User;
use App\Services\AuditService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

class BootstrapSaasSystemCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'saas:bootstrap-system {--force : Force execution without confirmation}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Clean demo data and bootstrap initial Super Admin account for real SaaS operation';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $dbName = config('database.connections.mysql.database');
        $this->info("Target database: {$dbName}");

        if ($dbName !== 'salon_crm_saas') {
            $this->error("Safety violation: Connected database is '{$dbName}', not 'salon_crm_saas'. Aborting.");
            return 1;
        }

        $this->info("Starting SaaS conversion: removing demonstration records and creating initial Super Admin...");

        try {
            DB::statement('SET FOREIGN_KEY_CHECKS=0;');

            // List of demo business tables to clean
            $businessTables = [
                'treatment_records',
                'customer_consents',
                'customer_memberships',
                'customer_packages',
                'package_redemptions',
                'package_items',
                'packages',
                'loyalty_movements',
                'appointment_services',
                'appointment_resources',
                'appointment_status_history',
                'appointments',
                'waitlist_entries',
                'sale_item_charges',
                'sale_item_options',
                'sale_items',
                'payment_allocations',
                'payments',
                'refunds',
                'sales',
                'cash_register_sessions',
                'commissions',
                'payroll_items',
                'payroll_runs',
                'expenses',
                'stock_reservations',
                'stock_movements',
                'branch_stock',
                'goods_receipts',
                'purchase_order_items',
                'purchase_orders',
                'products',
                'product_categories',
                'service_products',
                'service_price_rules',
                'service_option_values',
                'service_option_groups',
                'service_methods',
                'services',
                'service_categories',
                'staff_schedules',
                'staff_leave',
                'staff_attendance',
                'staff_services',
                'staff_branches',
                'staff',
                'stylist_levels',
                'rooms',
                'resources',
                'customers',
                'suppliers',
                'ai_tool_calls',
                'ai_messages',
                'ai_conversations',
                'ai_usage',
                'ai_agents',
                'campaign_deliveries',
                'campaigns',
                'offers',
                'membership_plans',
                'branches',
                'tenant_settings',
                'tenant_user',
                'role_user',
                'sessions',
                'password_reset_tokens',
                'users',
                'tenants',
            ];

            foreach ($businessTables as $table) {
                if (Schema::hasTable($table)) {
                    DB::table($table)->truncate();
                    $this->line("Truncated demo table: {$table}");
                }
            }

            DB::statement('SET FOREIGN_KEY_CHECKS=1;');

            // 1. Ensure Super Admin role exists
            $superAdminRole = Role::firstOrCreate(
                ['name' => 'super_admin'],
                [
                    'display_name' => 'Platform Super Admin',
                    'description' => 'Full administrative access across all SaaS companies and platform settings.',
                    'is_system' => true,
                    'tenant_id' => null,
                ]
            );

            // 2. Provision exactly one initial Super Admin idempotently
            $adminEmail = env('INITIAL_SUPER_ADMIN_EMAIL', 'Admin@1234.com');
            $adminPassword = env('INITIAL_SUPER_ADMIN_PASSWORD', 'Ironman@123');

            $superAdmin = User::where('email', $adminEmail)->first();
            if (!$superAdmin) {
                $superAdmin = User::create([
                    'name' => 'Platform Super Admin',
                    'email' => $adminEmail,
                    'password' => Hash::make($adminPassword),
                    'phone' => '+1 (555) 010-0000',
                    'status' => 'active',
                    'is_super_admin' => true,
                    'must_change_password' => true,
                    'email_verified_at' => now(),
                ]);
            } else {
                $superAdmin->update([
                    'name' => 'Platform Super Admin',
                    'password' => Hash::make($adminPassword),
                    'status' => 'active',
                    'is_super_admin' => true,
                    'must_change_password' => true,
                    'email_verified_at' => now(),
                ]);
            }

            AuditLog::create([
                'tenant_id' => null,
                'user_id' => $superAdmin->id,
                'action' => 'saas_system_bootstrapped',
                'entity_type' => 'Platform',
                'entity_id' => $superAdmin->id,
                'new_values' => [
                    'super_admin_email' => $adminEmail,
                    'initial_companies' => 0,
                    'timestamp' => now()->toIso8601String(),
                ],
                'ip_address' => '127.0.0.1',
                'user_agent' => 'CLI / Artisan Bootstrapper',
            ]);

            $this->info("==========================================");
            $this->info("SaaS System Successfully Bootstrapped!");
            $this->info("Initial State:");
            $this->info("  Super Admin User : {$superAdmin->email} (ID: {$superAdmin->id})");
            $this->info("  Companies        : 0");
            $this->info("  Company Admins   : 0");
            $this->info("  Company Users    : 0");
            $this->info("  Branches         : 0");
            $this->info("  Customers        : 0");
            $this->info("  Staff            : 0");
            $this->info("  Services         : 0");
            $this->info("  Products         : 0");
            $this->info("  Sales            : 0");
            $this->info("==========================================");

            return 0;
        } catch (\Throwable $e) {
            DB::statement('SET FOREIGN_KEY_CHECKS=1;');
            $this->error("Failed to bootstrap SaaS system: " . $e->getMessage());
            return 1;
        }
    }
}
