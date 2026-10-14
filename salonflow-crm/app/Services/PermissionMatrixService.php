<?php

namespace App\Services;

use App\Models\Permission;
use App\Models\Role;
use App\Models\Tenant;
use Illuminate\Support\Facades\DB;

class PermissionMatrixService
{
    /**
     * Define the complete module permission schema for SalonFlow CRM.
     * Actions: view, create, edit, delete, export, approve
     */
    public static function getMatrix(): array
    {
        return [
            'MAIN' => [
                'dashboard' => [
                    'label' => 'Dashboard',
                    'actions' => ['view'],
                ],
                'pos' => [
                    'label' => 'POS Terminal',
                    'actions' => ['view', 'create', 'edit', 'delete', 'export', 'approve'],
                ],
            ],
            'OPERATIONS' => [
                'calendar' => [
                    'label' => 'Calendar',
                    'actions' => ['view', 'create', 'edit'],
                ],
                'appointments' => [
                    'label' => 'Appointments',
                    'actions' => ['view', 'create', 'edit', 'delete', 'export', 'approve'],
                ],
                'customers' => [
                    'label' => 'Customers',
                    'actions' => ['view', 'create', 'edit', 'delete', 'export'],
                ],
                'services' => [
                    'label' => 'Services',
                    'actions' => ['view', 'create', 'edit', 'delete', 'export'],
                ],
                'packages' => [
                    'label' => 'Packages',
                    'actions' => ['view', 'create', 'edit', 'delete', 'export'],
                ],
                'staff' => [
                    'label' => 'Staff',
                    'actions' => ['view', 'create', 'edit', 'delete', 'export'],
                ],
                'stylist_levels' => [
                    'label' => 'Stylist Levels',
                    'actions' => ['view', 'create', 'edit', 'delete'],
                ],
                'branches' => [
                    'label' => 'Branches',
                    'actions' => ['view', 'create', 'edit', 'delete'],
                ],
                'rooms_resources' => [
                    'label' => 'Rooms & Resources',
                    'actions' => ['view', 'create', 'edit', 'delete'],
                ],
                'waitlist' => [
                    'label' => 'Waitlist',
                    'actions' => ['view', 'create', 'edit', 'delete'],
                ],
            ],
            'FINANCE' => [
                'finance_overview' => [
                    'label' => 'Overview',
                    'actions' => ['view', 'export'],
                ],
                'finance_sales' => [
                    'label' => 'Sales',
                    'actions' => ['view', 'export'],
                ],
                'finance_payroll' => [
                    'label' => 'Payroll',
                    'actions' => ['view', 'create', 'edit', 'export', 'approve'],
                ],
                'finance_expenses' => [
                    'label' => 'Expenses',
                    'actions' => ['view', 'create', 'edit', 'delete', 'export', 'approve'],
                ],
                'finance_commissions' => [
                    'label' => 'Commissions',
                    'actions' => ['view', 'edit', 'export', 'approve'],
                ],
                'finance_refunds' => [
                    'label' => 'Refunds',
                    'actions' => ['view', 'create', 'approve'],
                ],
            ],
            'INVENTORY' => [
                'inventory_products' => [
                    'label' => 'Products',
                    'actions' => ['view', 'create', 'edit', 'delete', 'export'],
                ],
                'inventory_stock' => [
                    'label' => 'Stock',
                    'actions' => ['view', 'edit', 'export'],
                ],
                'inventory_suppliers' => [
                    'label' => 'Suppliers',
                    'actions' => ['view', 'create', 'edit', 'delete'],
                ],
                'inventory_purchase_orders' => [
                    'label' => 'Purchase Orders',
                    'actions' => ['view', 'create', 'edit', 'delete', 'approve'],
                ],
                'inventory_transfers' => [
                    'label' => 'Stock Transfers',
                    'actions' => ['view', 'create', 'edit', 'approve'],
                ],
            ],
            'AI AUTOMATION' => [
                'ai_command_center' => [
                    'label' => 'AI Command Center',
                    'actions' => ['view', 'edit'],
                ],
                'ai_receptionist' => [
                    'label' => 'AI Receptionist',
                    'actions' => ['view', 'edit'],
                ],
                'ai_call_agent' => [
                    'label' => 'AI Call Agent',
                    'actions' => ['view', 'edit'],
                ],
                'ai_chat_agent' => [
                    'label' => 'AI Chat Agent',
                    'actions' => ['view', 'edit'],
                ],
                'ai_conversations' => [
                    'label' => 'AI Conversations',
                    'actions' => ['view', 'export'],
                ],
            ],
            'MARKETING' => [
                'marketing_offers' => [
                    'label' => 'Offers',
                    'actions' => ['view', 'create', 'edit', 'delete'],
                ],
                'marketing_campaigns' => [
                    'label' => 'Campaigns',
                    'actions' => ['view', 'create', 'edit', 'delete'],
                ],
                'marketing_loyalty' => [
                    'label' => 'Loyalty',
                    'actions' => ['view', 'edit'],
                ],
                'marketing_memberships' => [
                    'label' => 'Memberships',
                    'actions' => ['view', 'create', 'edit', 'delete'],
                ],
                'marketing_reviews' => [
                    'label' => 'Reviews',
                    'actions' => ['view', 'edit'],
                ],
            ],
            'REPORTS' => [
                'reports_business' => [
                    'label' => 'Business Reports',
                    'actions' => ['view', 'export'],
                ],
                'reports_ai' => [
                    'label' => 'AI Reports',
                    'actions' => ['view', 'export'],
                ],
                'reports_export' => [
                    'label' => 'Export Reports',
                    'actions' => ['view', 'export'],
                ],
            ],
            'ADMINISTRATION' => [
                'admin_users' => [
                    'label' => 'Users',
                    'actions' => ['view', 'create', 'edit', 'delete'],
                ],
                'admin_roles' => [
                    'label' => 'Roles & Permissions',
                    'actions' => ['view', 'create', 'edit', 'delete'],
                ],
                'admin_activity_log' => [
                    'label' => 'Activity Log',
                    'actions' => ['view', 'export'],
                ],
                'admin_finance_rules' => [
                    'label' => 'Finance Rules & Settings',
                    'actions' => ['view', 'edit'],
                ],
                'admin_settings' => [
                    'label' => 'Settings',
                    'actions' => ['view', 'edit'],
                ],
                'admin_website_settings' => [
                    'label' => 'Website Settings',
                    'actions' => ['view', 'edit'],
                ],
            ],
        ];
    }

    /**
     * Build the standard permission key, e.g. "appointments.create" or "inventory_products.view".
     */
    public static function permissionKey(string $moduleKey, string $action): string
    {
        return "{$moduleKey}.{$action}";
    }

    /**
     * Ensure all permissions in the matrix exist in the database.
     */
    public static function syncPermissionsToDatabase(): void
    {
        $matrix = static::getMatrix();

        foreach ($matrix as $category => $modules) {
            foreach ($modules as $moduleKey => $info) {
                foreach ($info['actions'] as $action) {
                    $key = static::permissionKey($moduleKey, $action);
                    $displayName = ucfirst($action) . ' ' . $info['label'];

                    Permission::firstOrCreate(
                        ['name' => $key],
                        [
                            'display_name' => $displayName,
                            'module' => $moduleKey,
                            'description' => "Allows authorized user to {$action} {$info['label']}",
                        ]
                    );
                }
            }
        }
    }

    /**
     * Default permissions granted per role template.
     */
    public static function getDefaultRolePermissions(string $roleName): array
    {
        $allPermissions = [];
        foreach (static::getMatrix() as $modules) {
            foreach ($modules as $modKey => $info) {
                foreach ($info['actions'] as $act) {
                    $allPermissions[] = static::permissionKey($modKey, $act);
                }
            }
        }

        return match ($roleName) {
            'Salon Owner' => $allPermissions,

            'Branch Manager' => [
                'dashboard.view',
                'pos.view', 'pos.create', 'pos.edit', 'pos.approve',
                'calendar.view', 'calendar.create', 'calendar.edit',
                'appointments.view', 'appointments.create', 'appointments.edit', 'appointments.delete', 'appointments.export', 'appointments.approve',
                'customers.view', 'customers.create', 'customers.edit', 'customers.export',
                'services.view', 'services.create', 'services.edit',
                'packages.view', 'packages.create', 'packages.edit',
                'staff.view', 'staff.create', 'staff.edit',
                'stylist_levels.view',
                'branches.view',
                'rooms_resources.view', 'rooms_resources.create', 'rooms_resources.edit',
                'waitlist.view', 'waitlist.create', 'waitlist.edit',
                'finance_overview.view',
                'finance_sales.view',
                'finance_expenses.view', 'finance_expenses.create',
                'inventory_products.view', 'inventory_products.create', 'inventory_products.edit',
                'inventory_stock.view', 'inventory_stock.edit',
                'inventory_suppliers.view',
                'inventory_purchase_orders.view', 'inventory_purchase_orders.create', 'inventory_purchase_orders.edit',
                'inventory_transfers.view', 'inventory_transfers.create',
                'marketing_offers.view', 'marketing_offers.create',
                'marketing_campaigns.view',
                'marketing_loyalty.view',
                'marketing_memberships.view',
                'marketing_reviews.view',
                'reports_business.view',
                'reports_export.view',
                'admin_users.view',
            ],

            'Senior Stylist' => [
                'dashboard.view',
                'calendar.view', 'calendar.create', 'calendar.edit',
                'appointments.view', 'appointments.create', 'appointments.edit',
                'customers.view', 'customers.create',
                'services.view',
                'waitlist.view', 'waitlist.create',
                'inventory_products.view',
            ],

            'Receptionist' => [
                'dashboard.view',
                'pos.view', 'pos.create',
                'calendar.view', 'calendar.create', 'calendar.edit',
                'appointments.view', 'appointments.create', 'appointments.edit',
                'customers.view', 'customers.create', 'customers.edit',
                'services.view',
                'packages.view',
                'waitlist.view', 'waitlist.create', 'waitlist.edit',
                'rooms_resources.view',
            ],

            default => [
                'dashboard.view',
                'calendar.view',
                'appointments.view',
            ],
        };
    }

    /**
     * Ensure the 4 initial company roles exist for a tenant with proper permissions.
     */
    public static function ensureTenantRoles(int|Tenant $tenant): void
    {
        $tenantId = $tenant instanceof Tenant ? $tenant->id : $tenant;

        $templates = [
            'Salon Owner' => [
                'display_name' => 'Salon Owner',
                'description' => 'Complete administrative access to all salon operations, finance, and settings.',
                'is_system' => true,
            ],
            'Branch Manager' => [
                'display_name' => 'Branch Manager',
                'description' => 'Manage branch operations, appointments, staff schedules, and permitted inventory.',
                'is_system' => true,
            ],
            'Senior Stylist' => [
                'display_name' => 'Senior Stylist',
                'description' => 'Access assigned schedules, appointments, customers, and services.',
                'is_system' => true,
            ],
            'Receptionist' => [
                'display_name' => 'Receptionist',
                'description' => 'Manages customers, bookings, calendar check-ins, and permitted POS transactions.',
                'is_system' => true,
            ],
        ];

        // Fast path: If all 4 tenant template roles already exist, skip redundant queries
        $existingCount = Role::where('tenant_id', $tenantId)->whereIn('name', array_keys($templates))->count();
        if ($existingCount === count($templates)) {
            return;
        }

        // Only sync permissions if permissions table is unseeded
        if (Permission::count() < 100) {
            static::syncPermissionsToDatabase();
        }

        foreach ($templates as $name => $data) {
            $role = Role::firstOrCreate(
                [
                    'tenant_id' => $tenantId,
                    'name' => $name,
                ],
                [
                    'display_name' => $data['display_name'],
                    'description' => $data['description'],
                    'is_system' => $data['is_system'],
                    'status' => 'active',
                ]
            );

            // If the role was just created or has 0 permissions, populate defaults
            if ($role->permissions()->count() === 0) {
                $defaultPermKeys = static::getDefaultRolePermissions($name);
                $permIds = Permission::whereIn('name', $defaultPermKeys)->pluck('id');
                $role->permissions()->sync($permIds);
            }
        }
    }
}
